<?php
// modelo/pagos_resultado.php
// UNICO lugar donde un pago cambia de estado. Lo usan:
//   - los webhooks de las pasarelas (webhooks/procesar.php), y
//   - el panel del administrador (controlador/actualizar_pago.php).
//
// Reglas (las mismas del OVA de pasarelas de pago):
//   * Estados finales: un pago APROBADO o RECHAZADO NUNCA vuelve a PENDIENTE
//     ni cambia de nuevo. El UPDATE lleva "WHERE ESTADO_PAGO = 'PENDIENTE'".
//   * Idempotencia: cada aviso de la pasarela queda registrado en pagos_eventos
//     con un indice UNICO (pasarela, evento_id); si llega repetido, se descarta.
//   * El monto que reporta la pasarela debe ser igual al total del pedido.
//   * Todo (evento + pago + factura + stock) ocurre en UNA transaccion, con el
//     pago bloqueado (FOR UPDATE) DENTRO de ella: dos avisos simultaneos no
//     pueden aprobarlo dos veces.
//   * Correo y PDF van despues del commit: si fallan, el pago ya quedo bien.

require_once __DIR__ . '/../config/entorno.php';
require_once __DIR__ . '/zona_horaria.php';

// Con errores de MySQL como excepciones, un INSERT repetido (indice unico) se
// puede detectar con seguridad (errno 1062).
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/**
 * Traduce el estado que reporta una pasarela al estado de la base de datos.
 * Devuelve null si el estado es "todavia pendiente" (no cambia nada).
 */
function pagos_estado_bd(string $estado_pasarela): ?string {
    switch ($estado_pasarela) {
        case 'APROBADA':  return 'APROBADO';
        case 'RECHAZADA':
        case 'ERROR':     return 'RECHAZADO';
        default:          return null; // PENDIENTE u otro: se espera el resultado final
    }
}

/**
 * Procesa un aviso (webhook) ya VERIFICADO (firma valida) de una pasarela.
 *
 * @param array $ev  pasarela, evento_id, referencia, estado (APROBADA|RECHAZADA|ERROR|PENDIENTE),
 *                   transaccion_id, monto_centavos, payload
 * @return array     ['resultado' => aplicado|duplicado|ya_procesado|monto_invalido|
 *                                   referencia_desconocida|sin_cambio]
 */
function procesar_resultado_pasarela(mysqli $conexion, array $ev): array {
    $conexion->begin_transaction();
    try {
        // 1) Idempotencia: el indice unico rechaza un evento ya recibido.
        try {
            $sql = $conexion->prepare(
                "INSERT INTO pagos_eventos (PASARELA, EVENTO_ID, REFERENCIA, TRANSACCION_ID, ESTADO_RECIBIDO, MONTO_CENTAVOS, RESULTADO, PAYLOAD)
                 VALUES (?, ?, ?, ?, ?, ?, 'procesando', ?)"
            );
            $monto = (int)$ev['monto_centavos'];
            $sql->bind_param(
                "sssssis",
                $ev['pasarela'], $ev['evento_id'], $ev['referencia'], $ev['transaccion_id'],
                $ev['estado'], $monto, $ev['payload']
            );
            $sql->execute();
            $id_evento = $sql->insert_id;
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === 1062) {
                $conexion->rollback();
                return ['resultado' => 'duplicado'];
            }
            throw $e;
        }

        // 2) Se bloquea el pago (y su pedido) DENTRO de la transaccion.
        $sql = $conexion->prepare(
            "SELECT pg.ID AS ID_PAGO, pg.ESTADO_PAGO, pe.ID AS ID_PEDIDO, pe.TOTAL, u.NOMBRE, u.CORREO
             FROM pagos pg
             JOIN pedidos pe ON pg.ID_PEDIDO = pe.ID
             JOIN usuarios u ON pe.ID_USUARIO = u.ID
             WHERE pg.REFERENCIA_EXTERNA = ? FOR UPDATE"
        );
        $sql->bind_param("s", $ev['referencia']);
        $sql->execute();
        $fila = $sql->get_result()->fetch_assoc();

        $estado_bd = pagos_estado_bd($ev['estado']);
        $aplicar = false;

        if (!$fila) {
            $resultado = 'referencia_desconocida';
        } elseif ($estado_bd === null) {
            $resultado = 'sin_cambio';
        } elseif ($fila['ESTADO_PAGO'] !== 'PENDIENTE') {
            $resultado = 'ya_procesado'; // estado final: no se toca
        } elseif ((int)round((float)$fila['TOTAL'] * 100) !== (int)$ev['monto_centavos']) {
            $resultado = 'monto_invalido'; // alguien pago (o dice haber pagado) otra cantidad
            error_log('[pagos] monto no coincide en ' . $ev['referencia'] . ': la pasarela reporta '
                . (int)$ev['monto_centavos'] . ' centavos y el pedido vale ' . (int)round((float)$fila['TOTAL'] * 100));
        } else {
            pagos_aplicar_estado($conexion, $fila, $estado_bd, '[Pasarela ' . $ev['pasarela'] . '] pago rechazado.');
            $resultado = 'aplicado';
            $aplicar = true;
        }

        $sql = $conexion->prepare("UPDATE pagos_eventos SET RESULTADO = ? WHERE ID = ?");
        $sql->bind_param("si", $resultado, $id_evento);
        $sql->execute();

        $conexion->commit();
    } catch (Throwable $e) {
        $conexion->rollback();
        throw $e;
    }

    if ($aplicar) {
        pagos_notificar($conexion, $fila, $estado_bd);
    }
    return ['resultado' => $resultado];
}

/**
 * Cambio manual hecho por el administrador desde el panel (solo Aprobar o
 * Cancelar un pago PENDIENTE; los estados finales no se pueden reabrir).
 *
 * @return array ['resultado' => aplicado|ya_procesado|no_encontrado]
 */
function pagos_cambiar_estado_manual(mysqli $conexion, int $id_pago, string $estado_bd,
                                     string $nota_rechazo = '[Admin] Pago cancelado manualmente desde el panel.'): array {
    $conexion->begin_transaction();
    try {
        $sql = $conexion->prepare(
            "SELECT pg.ID AS ID_PAGO, pg.ESTADO_PAGO, pe.ID AS ID_PEDIDO, pe.TOTAL, u.NOMBRE, u.CORREO
             FROM pagos pg
             JOIN pedidos pe ON pg.ID_PEDIDO = pe.ID
             JOIN usuarios u ON pe.ID_USUARIO = u.ID
             WHERE pg.ID = ? FOR UPDATE"
        );
        $sql->bind_param("i", $id_pago);
        $sql->execute();
        $fila = $sql->get_result()->fetch_assoc();

        if (!$fila) {
            $conexion->rollback();
            return ['resultado' => 'no_encontrado'];
        }
        if ($fila['ESTADO_PAGO'] !== 'PENDIENTE') {
            $conexion->rollback();
            return ['resultado' => 'ya_procesado'];
        }

        pagos_aplicar_estado($conexion, $fila, $estado_bd, $nota_rechazo);
        $conexion->commit();
    } catch (Throwable $e) {
        $conexion->rollback();
        throw $e;
    }

    pagos_notificar($conexion, $fila, $estado_bd);
    return ['resultado' => 'aplicado'];
}

/**
 * Efectos en la base de datos de aprobar o rechazar un pago. Se llama SIEMPRE
 * dentro de una transaccion abierta y con la fila del pago ya bloqueada.
 */
function pagos_aplicar_estado(mysqli $conexion, array $fila, string $estado_bd, string $nota_rechazo): void {
    $id_pago = (int)$fila['ID_PAGO'];
    $id_pedido = (int)$fila['ID_PEDIDO'];

    // La condicion "WHERE ... = 'PENDIENTE'" es la barrera contra el doble
    // procesamiento: si otro proceso ya lo cambio, no se afecta ninguna fila.
    $sql = $conexion->prepare("UPDATE pagos SET ESTADO_PAGO = ?, FECHA_PAGO = NOW() WHERE ID = ? AND ESTADO_PAGO = 'PENDIENTE'");
    $sql->bind_param("si", $estado_bd, $id_pago);
    $sql->execute();
    if ($sql->affected_rows !== 1) {
        throw new RuntimeException('El pago ' . $id_pago . ' ya no estaba pendiente.');
    }

    if ($estado_bd === 'APROBADO') {
        $numero_doc = 'FAC-' . date('Y') . '-' . str_pad((string)$id_pedido, 4, '0', STR_PAD_LEFT);
        $sql = $conexion->prepare("INSERT INTO comprobantes (ID_PAGO, ID_PEDIDO, TIPO, NUMERO_DOC) VALUES (?, ?, 'FACTURA', ?)");
        $sql->bind_param("iis", $id_pago, $id_pedido, $numero_doc);
        $sql->execute();

        $total = (float)$fila['TOTAL'];
        $sql = $conexion->prepare("INSERT INTO contabilidad (ID_PEDIDO, ID_PAGO, TIPO_MOVIMIENTO, MONTO) VALUES (?, ?, 'INGRESO', ?)");
        $sql->bind_param("iid", $id_pedido, $id_pago, $total);
        $sql->execute();
    } else { // RECHAZADO: el stock reservado vuelve y el pedido se cancela
        pagos_cancelar_pedido($conexion, $id_pedido, $nota_rechazo);
    }
}

/**
 * Cancela el pedido y devuelve al inventario las unidades que reservo. Unico lugar donde se hace,
 * para que el rechazo de un pago, el vencimiento y la cancelacion de un envio no se dupliquen.
 * Se llama dentro de una transaccion abierta. Si el pedido ya estaba cancelado no hace nada
 * (asi el stock nunca se devuelve dos veces).
 */
function pagos_cancelar_pedido(mysqli $conexion, int $id_pedido, string $nota): void {
    $sql = $conexion->prepare("UPDATE pedidos SET ID_ESTADO = 5, NOTAS = CONCAT(COALESCE(NOTAS, ''), ?) WHERE ID = ? AND ID_ESTADO <> 5");
    $nota = "\n" . $nota;
    $sql->bind_param("si", $nota, $id_pedido);
    $sql->execute();
    if ($sql->affected_rows !== 1) {
        return;
    }
    $detalle = $conexion->prepare("SELECT ID_PRODUCTOS, CANTIDAD FROM detalle_pedido WHERE ID_PEDIDO = ?");
    $detalle->bind_param("i", $id_pedido);
    $detalle->execute();
    foreach ($detalle->get_result()->fetch_all(MYSQLI_ASSOC) as $it) {
        $upd = $conexion->prepare("UPDATE productos SET STOCK_ACTUAL = STOCK_ACTUAL + ? WHERE ID = ?");
        $upd->bind_param("ii", $it['CANTIDAD'], $it['ID_PRODUCTOS']);
        $upd->execute();
    }
}

/**
 * Correo (y PDF de la factura si se aprobo) al cliente. Va DESPUES del commit
 * y con su propio try/catch: si el correo falla, el pago ya quedo procesado.
 */
function pagos_notificar(mysqli $conexion, array $fila, string $estado_bd): void {
    try {
        require_once __DIR__ . '/../config/correo.php';
        $id_pedido = (int)$fila['ID_PEDIDO'];
        $adjuntos = [];

        if ($estado_bd === 'APROBADO') {
            require_once __DIR__ . '/factura.php';
            $carpeta = __DIR__ . '/../storage/facturas';
            if (!is_dir($carpeta)) { mkdir($carpeta, 0755, true); }
            $ruta_pdf = $carpeta . '/factura_pedido_' . $id_pedido . '.pdf';
            generar_factura_pdf($conexion, $id_pedido, $ruta_pdf);
            if (file_exists($ruta_pdf)) {
                $adjuntos[] = ['ruta' => $ruta_pdf, 'nombre' => basename($ruta_pdf)];
            }
            $titulo = 'Tu pago fue aprobado';
            $html = '<p>Hola ' . htmlspecialchars($fila['NOMBRE']) . ',</p>'
                . '<p>El pago de tu pedido <strong>#' . $id_pedido . '</strong> fue <strong>aprobado</strong>. '
                . 'Adjuntamos tu factura en PDF.</p>';
            $asunto = 'Pago aprobado · Pedido #' . $id_pedido . ' · Deportivos MICEL';
        } else {
            $titulo = 'Tu pago fue cancelado';
            $html = '<p>Hola ' . htmlspecialchars($fila['NOMBRE']) . ',</p>'
                . '<p>El pago de tu pedido <strong>#' . $id_pedido . '</strong> no pudo confirmarse y el pedido '
                . 'fue <strong>cancelado</strong>. Los productos ya volvieron a estar disponibles en la tienda. '
                . 'Si crees que esto es un error, contáctanos por WhatsApp y con gusto lo revisamos.</p>';
            $asunto = 'Pago cancelado · Pedido #' . $id_pedido . ' · Deportivos MICEL';
        }

        $enviado = enviar_correo($fila['CORREO'], $fila['NOMBRE'], $asunto, correo_plantilla($titulo, $html), $adjuntos);
        if ($enviado && $estado_bd === 'APROBADO') {
            $conexion->query("UPDATE comprobantes SET ENVIADO_CORREO = 1, FECHA_ENVIO_CORREO = NOW() WHERE ID_PEDIDO = " . $id_pedido);
        }
    } catch (Throwable $e) {
        error_log('[pagos] no se pudo notificar el pago del pedido ' . ($fila['ID_PEDIDO'] ?? '?') . ': ' . $e->getMessage());
    }
}

/**
 * Validacion del personal ANTES de aprobar un pago a mano: lo que dice haber recibido tiene que
 * coincidir con la factura. Se revisa en cadena: los productos del pedido suman el total del pedido,
 * el pago registrado es por ese total, y el monto recibido es exactamente ese total.
 * Devuelve null si todo cuadra, o el mensaje que explica la diferencia (y no se aprueba nada).
 */
function pagos_validar_contra_factura(mysqli $conexion, int $id_pago, float $monto_recibido): ?string {
    $sql = $conexion->prepare(
        "SELECT pg.MONTO, pe.ID AS ID_PEDIDO, pe.TOTAL,
                (SELECT COALESCE(SUM(dp.SUBTOTAL), 0) FROM detalle_pedido dp WHERE dp.ID_PEDIDO = pe.ID) AS SUMA_PRODUCTOS
         FROM pagos pg JOIN pedidos pe ON pe.ID = pg.ID_PEDIDO
         WHERE pg.ID = ?"
    );
    $sql->bind_param("i", $id_pago);
    $sql->execute();
    $f = $sql->get_result()->fetch_assoc();
    if (!$f) {
        return 'El pago no existe.';
    }
    $centavos = fn($v) => (int)round((float)$v * 100); // en centavos: 150000.00 y 150000 son lo mismo
    $plata = fn($v) => '$' . number_format((float)$v, 0, ',', '.');
    $pedido = '#' . (int)$f['ID_PEDIDO'];

    if ($centavos($f['SUMA_PRODUCTOS']) !== $centavos($f['TOTAL'])) {
        return "La factura del pedido $pedido no cuadra: los productos suman " . $plata($f['SUMA_PRODUCTOS'])
            . ' pero el total es ' . $plata($f['TOTAL']) . '. Revisa el pedido antes de aprobar.';
    }
    if ($centavos($f['MONTO']) !== $centavos($f['TOTAL'])) {
        return "El pago registrado del pedido $pedido es por " . $plata($f['MONTO'])
            . ' y la factura es por ' . $plata($f['TOTAL']) . '. Revisa el pago antes de aprobar.';
    }
    $diferencia = $centavos($monto_recibido) - $centavos($f['TOTAL']);
    if ($diferencia !== 0) {
        return 'El monto recibido (' . $plata($monto_recibido) . ") no coincide con la factura del pedido $pedido ("
            . $plata($f['TOTAL']) . '): ' . ($diferencia < 0 ? 'faltan ' : 'sobran ') . $plata(abs($diferencia) / 100)
            . '. El pago NO se aprobó.';
    }
    return null;
}
