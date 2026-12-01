<?php
require_once __DIR__ . '/../modelo/pasarelas/FabricaPasarelas.php'; // esContraEntrega()
/** @var mysqli $conexion */
// controlador/avanzar_envio.php
// RF2: agrega una nueva etapa al historial de seguimiento_envios y sincroniza
// envios.ESTADO_ACTUAL y pedidos.ID_ESTADO con la nueva etapa.

$ETAPAS_VALIDAS = ['Preparacion', 'Despacho', 'En Ruta', 'Entregado', 'Cancelado'];

if (!empty($_POST["btnavanzar_envio"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    exigir_personal_interno('rastreo.php'); // solo el personal interno (un cliente no puede armar esta peticion a mano)
    $id_envio = (int)($_POST["id_envio"] ?? 0);
    $etapa = (string)($_POST["etapa"] ?? '');

    if (!in_array($etapa, $ETAPAS_VALIDAS, true)) {
        $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Etapa inválida.'];
    } else {
        require_once __DIR__ . '/../modelo/pagos_resultado.php';
        $rechazar_pago = null; // fila del pago pendiente que se rechaza al cancelar (para avisar al cliente)
        $conexion->begin_transaction();
        try {
            // Se bloquea el pedido y su pago: un webhook o el vencimiento automatico no pueden
            // cambiarlo mientras tanto.
            $sql = $conexion->prepare(
                "SELECT e.ID_PEDIDO, pe.ID_ESTADO, pe.TOTAL, pg.ID AS ID_PAGO, pg.ESTADO_PAGO, u.NOMBRE, u.CORREO, mp.NOMBRE AS METODO
                 FROM envios e
                 JOIN pedidos pe ON pe.ID = e.ID_PEDIDO
                 JOIN usuarios u ON u.ID = pe.ID_USUARIO
                 LEFT JOIN metodo_pagos mp ON mp.ID = pe.ID_METODO_PAGO
                 LEFT JOIN pagos pg ON pg.ID_PEDIDO = pe.ID
                 WHERE e.ID = ?
                 ORDER BY pg.ID DESC LIMIT 1 FOR UPDATE"
            );
            $sql->bind_param("i", $id_envio);
            $sql->execute();
            $envio = $sql->get_result()->fetch_assoc();
            if (!$envio) {
                throw new Exception("El envío no existe.");
            }
            if ((int)$envio['ID_ESTADO'] === 5) {
                throw new Exception("Ese pedido ya está cancelado: su envío no se puede mover.");
            }
            // Sin pago aprobado no sale mercancia: si luego el pago se rechaza o vence, el sistema
            // cancelaria un pedido ya enviado y devolveria al inventario unidades que ya no estan.
            // Excepcion: EFECTIVO es contra entrega (el cliente paga al recibir), asi que puede salir y viajar con el
            // pago pendiente; para marcarlo "Entregado" primero hay que aprobar el pago en Pagos (ya se recibio el dinero).
            $contra_entrega = FabricaPasarelas::esContraEntrega((string)($envio['METODO'] ?? ''));
            $exige_pago = $contra_entrega ? ['Entregado'] : ['Despacho', 'En Ruta', 'Entregado'];
            if (in_array($etapa, $exige_pago, true) && ($envio['ESTADO_PAGO'] ?? '') !== 'APROBADO') {
                throw new Exception($contra_entrega
                    ? "Antes de marcarlo \"Entregado\", aprueba el pago en efectivo en Pagos y Comprobantes (confirma que se recibió el dinero)."
                    : "No se puede pasar a \"$etapa\": el pago del pedido aún no está aprobado.");
            }
            if ($etapa === 'Cancelado') {
                if (($envio['ESTADO_PAGO'] ?? '') === 'PENDIENTE') {
                    // El pago pendiente se rechaza (si no, el vencimiento lo cancelaria otra vez dentro de 5 dias).
                    $rechazar_pago = $envio;
                    pagos_aplicar_estado($conexion, $envio, 'RECHAZADO', '[Envío] Pedido cancelado desde Rastreo.');
                } else {
                    pagos_cancelar_pedido($conexion, (int)$envio['ID_PEDIDO'], '[Envío] Pedido cancelado desde Rastreo.');
                }
            }

            // Seguimiento + etapa del envio + estado del pedido (procedimiento almacenado).
            db_llamar($conexion, 'sp_envio_avanzar', [(int)$id_envio, $etapa]);

            $conexion->commit();
            if ($rechazar_pago) {
                pagos_notificar($conexion, $rechazar_pago, 'RECHAZADO');
            }
            auditar($conexion, 'EDITAR', 'envios', $id_envio, 'Etapa: ' . $etapa);
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Envío actualizado a "' . $etapa . '".'
                . ($etapa === 'Cancelado' ? ' El pedido se canceló y sus productos volvieron al inventario.' : '')];

        } catch (Exception $e) {
            $conexion->rollback();
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => $e->getMessage()];
        }
    }

    header("Location: rastreo.php");
    exit();
}
