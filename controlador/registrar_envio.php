<?php
/** @var mysqli $conexion */
// controlador/registrar_envio.php
// RF2: crea el envio (con numero de guia) para un pedido ya confirmado,
// y arranca su historial de seguimiento en "Preparacion".
require_once __DIR__ . '/../modelo/validaciones.php';

if (!empty($_POST["btnregistrar_envio"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    exigir_personal_interno('rastreo.php'); // solo el personal interno (un cliente no puede armar esta peticion a mano)
    $id_pedido = val_id($_POST["id_pedido"] ?? '');
    $numero_guia = val_codigo_normalizar($_POST["numero_guia"] ?? '');
    $transportista = val_limpiar($_POST["transportista"] ?? '');
    $direccion = val_limpiar($_POST["direccion_destino"] ?? '');
    $ciudad = val_limpiar($_POST["ciudad_destino"] ?? '');
    $fecha_estimada = val_limpiar($_POST["fecha_estimada"] ?? '');

    $error = primer_error(
        validar_id_existe($conexion, 'pedidos', $id_pedido, 'el pedido'),
        validar_numero_guia($numero_guia),
        validar_transportista($transportista),
        validar_direccion($direccion),
        validar_ciudad($ciudad, true, 'La ciudad de destino'),
        // la fecha estimada de entrega no puede estar en el pasado ni a mas de un año
        validar_fecha($fecha_estimada, 'La fecha estimada', false, date('Y-m-d'), date('Y-m-d', strtotime('+1 year')))
    );
    // La BD no tiene UNIQUE en NUMERO_GUIA ni en ID_PEDIDO: ambos duplicados se comprueban aqui.
    if ($error === null && val_existe_duplicado($conexion, 'envios', 'NUMERO_GUIA', $numero_guia)) {
        $error = 'Ese número de guía ya está en uso.';
    }
    if ($error === null) {
        $chk = $conexion->prepare("SELECT 1 FROM envios WHERE ID_PEDIDO = ? LIMIT 1");
        $chk->bind_param("i", $id_pedido);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) { $error = 'Ese pedido ya tiene un envío registrado.'; }
        $chk->close();
    }

    if ($error === null) {
        $fecha_estimada = $fecha_estimada !== '' ? $fecha_estimada : null;

        $conexion->begin_transaction();
        try {
            $id_envio = db_llamar_id($conexion, 'sp_envio_insertar', [(int)$id_pedido, $numero_guia, $transportista, $direccion,
                $ciudad, $fecha_estimada, 'Pedido confirmado y en alistamiento']);

            $conexion->commit();
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Envío registrado con guía ' . $numero_guia . '.'];
            auditar($conexion, 'CREAR', 'envios', $id_envio, 'Guía ' . $numero_guia . ', pedido ' . $id_pedido);

        } catch (mysqli_sql_exception $e) {
            $conexion->rollback();
            if ($e->getCode() === 1062) {
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Ese número de guía ya está en uso.'];
            } else {
                error_log($e->getMessage());
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al registrar el envío.'];
            }
        }

    } else {
        flash_validacion($error);
    }

    header("Location: rastreo.php");
    exit();
}
