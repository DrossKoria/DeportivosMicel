<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once 'modelo/conexion.php';
require_once 'modelo/sesion.php';
validar_sesion_segura($conexion);
require_once 'modelo/fecha.php';
$page_title = "Pagos y Comprobantes";
$active_page = "pagos";

include 'controlador/actualizar_pago.php';

// mensaje de exito/error dejado por algun controlador anterior
// (patron flash: se muestra una sola vez y se borra de la sesion al leerlo)
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$es_cliente = ($_SESSION['id_rol'] ?? null) == 1;

$sqlBase = "SELECT pg.ID AS ID_PAGO, pg.ID_PEDIDO, pg.MONTO, pe.TOTAL, pe.NOTAS, pg.REFERENCIA_EXTERNA, pg.ESTADO_PAGO, pg.FECHA_PAGO,
                   mp.NOMBRE AS METODO, c.NUMERO_DOC, c.URL_DOCUMENTO, c.ENVIADO_CORREO, u.NOMBRE AS CLIENTE
            FROM pagos pg
            JOIN pedidos pe ON pg.ID_PEDIDO = pe.ID
            JOIN usuarios u ON pe.ID_USUARIO = u.ID
            JOIN metodo_pagos mp ON pg.ID_METODO_PAGO = mp.ID
            LEFT JOIN comprobantes c ON c.ID_PAGO = pg.ID";

if ($es_cliente) {
    $sqlBase .= " WHERE pe.ID_USUARIO = ? ORDER BY pg.FECHA_PAGO DESC, pg.ID DESC";
    $stmt = $conexion->prepare($sqlBase);
    $stmt->bind_param("i", $_SESSION['usuario_id']);
    $stmt->execute();
    $pagos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    // Pendientes primero: con mas de 40 pagos, uno pendiente viejo no debe salirse de la lista (perderia su boton Validar).
    $sqlBase .= " ORDER BY pg.ESTADO_PAGO = 'PENDIENTE' DESC, pg.FECHA_PAGO DESC, pg.ID DESC LIMIT 40";
    $pagos = $conexion->query($sqlBase)->fetch_all(MYSQLI_ASSOC);
}

// Detalle de la factura de cada pago PENDIENTE, para que el personal lo valide antes de aprobar
// (una sola consulta para todos, no una por pago).
$factura_por_pedido = [];
$pendientes = array_map('intval', array_column(array_filter($pagos, fn($p) => $p['ESTADO_PAGO'] === 'PENDIENTE'), 'ID_PEDIDO'));
if (!$es_cliente && $pendientes) {
    $filas = $conexion->query(
        "SELECT dp.ID_PEDIDO, pr.NOMBRE, t.TAMAÑOS AS TALLA, co.NOMBRE AS COLOR, es.NOMBRE AS ESTAMPADO,
                dp.CANTIDAD, dp.PRECIO, dp.SUBTOTAL
         FROM detalle_pedido dp
         JOIN productos pr ON pr.ID = dp.ID_PRODUCTOS
         JOIN tamaños t ON t.ID = pr.ID_TAMAÑOS
         JOIN colores co ON co.ID = pr.ID_COLOR
         LEFT JOIN estampado es ON es.ID = dp.ID_ESTAMPADO
         WHERE dp.ID_PEDIDO IN (" . implode(',', $pendientes) . ")
         ORDER BY dp.ID"
    )->fetch_all(MYSQLI_ASSOC);
    foreach ($filas as $f) {
        $factura_por_pedido[(int)$f['ID_PEDIDO']][] = $f;
    }
}

$badges_pago = [
    'APROBADO'  => 'bg-tertiary-container text-on-tertiary-container',
    'PENDIENTE' => 'bg-secondary-container text-on-secondary-container',
    'RECHAZADO' => 'bg-error-container text-on-error-container',
];

// El cliente ve el diseño original de la tienda (mismos datos de arriba, solo cambia el HTML).
if ($es_cliente) {
    require __DIR__ . '/cliente/includes/pagos_vista.php';
    exit();
}

require 'vista/pagos.php';
