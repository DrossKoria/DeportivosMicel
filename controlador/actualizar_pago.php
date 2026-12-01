<?php
/** @var mysqli $conexion */
// controlador/actualizar_pago.php
// RF5: gestion manual de un pago PENDIENTE desde el panel -- Aprobar o Cancelar
// (por ejemplo, un pago por transferencia o contra-entrega que el personal
// verifica a mano). Los cambios los aplica modelo/pagos_resultado.php, el MISMO
// codigo que usan los webhooks de las pasarelas:
//   - Aprobar  -> factura + ingreso contable + correo con el PDF.
//   - Cancelar -> el stock vuelve, el pedido queda Cancelado y se avisa al cliente.
// Un pago APROBADO o RECHAZADO es un estado FINAL y no se puede reabrir.

require_once __DIR__ . '/../modelo/pagos_resultado.php';

if (!empty($_POST["btnactualizar_pago"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    // Sin este chequeo, un cliente podria armar la peticion a mano y aprobar su propio pago.
    exigir_personal_interno('pagos.php');

    $id_pago = (int)($_POST["id_pago"] ?? 0);

    // Lista blanca de acciones: nunca se confia directamente en el texto del formulario.
    $ACCIONES_VALIDAS = [
        'aprobar'  => 'APROBADO',
        'cancelar' => 'RECHAZADO',
    ];
    $accion_pedida = $_POST["accion"] ?? '';
    if (!isset($ACCIONES_VALIDAS[$accion_pedida])) {
        $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Acción de pago inválida.'];
        header("Location: pagos.php");
        exit();
    }

    // Aprobar exige validar contra la factura: el personal escribe lo que recibio de verdad.
    $nota_validacion = '';
    if ($accion_pedida === 'aprobar') {
        require_once __DIR__ . '/../modelo/validaciones.php';
        $monto_recibido = null;
        $referencia_recibida = val_limpiar($_POST['referencia_recibida'] ?? '');
        $error = primer_error(
            val_dinero((string)($_POST['monto_recibido'] ?? ''), 1, 999999999, 'El monto recibido', $monto_recibido),
            validar_referencia_pago($referencia_recibida)
        ) ?? pagos_validar_contra_factura($conexion, $id_pago, (float)$monto_recibido);
        if ($error !== null) {
            flash_validacion($error);
            header("Location: pagos.php");
            exit();
        }
        $nota_validacion = "\n[Validación] Pago revisado contra la factura por " . ($_SESSION['nombre'] ?? 'el personal')
            . ': recibido $' . number_format((float)$monto_recibido, 0, ',', '.')
            . ($referencia_recibida !== '' ? ' (ref. ' . $referencia_recibida . ')' : '') . ' el ' . (new DateTime('now', new DateTimeZone('America/Bogota')))->format('d/m/Y H:i') . '.'; // hora de Bogota, como el resto del sistema
    }

    try {
        $r = pagos_cambiar_estado_manual($conexion, $id_pago, $ACCIONES_VALIDAS[$accion_pedida]);
        if ($r['resultado'] === 'aplicado' && $nota_validacion !== '') {
            // Queda constancia en el pedido de quien valido, cuanto recibio y con que referencia.
            $sql = $conexion->prepare("UPDATE pedidos SET NOTAS = CONCAT(COALESCE(NOTAS, ''), ?) WHERE ID = (SELECT ID_PEDIDO FROM pagos WHERE ID = ?)");
            $sql->bind_param("si", $nota_validacion, $id_pago);
            $sql->execute();
        }
        if ($r['resultado'] === 'aplicado') {

            auditar($conexion, $accion_pedida === 'aprobar' ? 'APROBAR' : 'RECHAZAR', 'pagos', $id_pago, trim($nota_validacion) ?: 'Pago cancelado por el personal');            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container',
                'texto' => 'Pago ' . ($accion_pedida === 'aprobar' ? 'validado contra la factura y aprobado' : 'cancelado') . '. Se avisó al cliente por correo.'];
        } elseif ($r['resultado'] === 'ya_procesado') {
            $_SESSION['flash'] = ['clase' => 'bg-secondary-container text-on-secondary-container',
                'texto' => 'Ese pago ya estaba aprobado o cancelado: un pago finalizado no se puede reabrir.'];
        } else {
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'El pago no existe.'];
        }
    } catch (Throwable $e) {
        error_log('[pagos] error en el cambio manual del pago ' . $id_pago . ': ' . $e->getMessage());
        $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'No se pudo actualizar el pago. Intenta de nuevo.'];
    }

    header("Location: pagos.php");
    exit();
}
