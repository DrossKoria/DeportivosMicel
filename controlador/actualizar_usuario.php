<?php
/** @var mysqli $conexion */
// controlador/actualizar_usuario.php
// Edicion de un usuario existente. La contraseña solo se actualiza si se
// llena el campo "password_nueva"; si se deja vacío, conserva la actual.
// Los errores se dejan como "flash" y se vuelve al formulario (antes se
// imprimian con echo ANTES de que existiera el <html> de la pagina).

require_once __DIR__ . '/../modelo/validaciones.php';

if (!empty($_POST["btnactualizar_usuario"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD

    $id = val_id($_POST["id"] ?? '');
    $nombre = val_limpiar($_POST["nombre"] ?? '');
    $tipo_doc = trim($_POST["tipo_doc"] ?? '');
    $documento = val_documento_normalizar($_POST["documento"] ?? '', $tipo_doc);
    $correo = val_limpiar($_POST["correo"] ?? '');
    $password_nueva = (string)($_POST["password_nueva"] ?? '');
    $ciudad = val_limpiar($_POST["ciudad"] ?? '');
    $telefono = val_limpiar($_POST["telefono"] ?? '');
    $id_rol = val_id($_POST["id_rol"] ?? '');
    $activo = isset($_POST["activo"]) ? 1 : 0;
    $volver = "modificar_usuario.php?id=" . $id;

    if ($id === 0) {
        flash_validacion('El usuario a modificar no es válido.');
        header("Location: usuarios.php");
        exit();
    }

    if ($nombre === '' || $documento === '' || $tipo_doc === '' || $correo === '' || $id_rol === 0) {
        flash_validacion('Nombre, documento, tipo de documento, correo y rol son obligatorios.');
        header("Location: " . $volver);
        exit();
    }

    $error = primer_error(
        validar_nombre_usuario($nombre),
        validar_tipo_doc($tipo_doc),
        validar_documento($documento, $tipo_doc),
        validar_correo($correo) ?? validar_correo_dominio($correo),
        $password_nueva !== '' ? validar_password($password_nueva) : null, // vacia = no cambiarla
        validar_ciudad($ciudad),
        validar_telefono($telefono),
        validar_id_existe($conexion, 'roles', $id_rol, 'el rol'),
        validar_usuario_unico($conexion, $correo, $documento, $id)
    );
    if ($error !== null) {
        flash_validacion($error);
        header("Location: " . $volver);
        exit();
    }

    // Nadie puede darse de baja ni cambiarse el rol a si mismo: con la revision de sesion por
    // clic quedaria fuera al instante, y si es el unico administrador nadie podria arreglarlo.
    if ($id === (int)($_SESSION['usuario_id'] ?? 0) && ($activo !== 1 || $id_rol !== (int)($_SESSION['id_rol'] ?? 0))) {
        flash_validacion('No puedes darte de baja ni cambiar tu propio rol. Pídeselo a otro administrador.');
        header("Location: " . $volver);
        exit();
    }

    $ciudad = $ciudad !== '' ? $ciudad : null;
    $telefono = $telefono !== '' ? $telefono : null;

    try {
        // Contrasena NULL = no cambia; si cambia, el procedimiento tambien quita el bloqueo por intentos fallidos.
        $password = $password_nueva !== '' ? password_hash($password_nueva, PASSWORD_BCRYPT) : null;
        db_llamar($conexion, 'sp_usuario_actualizar',
            [(int)$id, (int)$id_rol, $nombre, $documento, $tipo_doc, $correo, $ciudad, $telefono, (int)$activo, $password]);
        if ($password_nueva !== '') {
            // Igual que al cambiarla uno mismo o al restablecerla: con la clave nueva se cierran las sesiones abiertas
            // de esa cuenta (si alguien tenia la sesion robada, queda fuera). La sesion de quien edita no se toca.
            $cerrar = $conexion->prepare("UPDATE sesiones SET ACTIVA = 0 WHERE ID_USUARIO = ? AND TOKEN <> ?");
            $cerrar->bind_param("is", $id, $_SESSION['token']);
            $cerrar->execute();
        }

        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Usuario actualizado.'];
        auditar($conexion, 'EDITAR', 'usuarios', $id, $correo . ' (rol ' . $id_rol . ($activo ? ', activo' : ', inactivo') . ($password_nueva !== '' ? ', cambio de contraseña' : '') . ')');
        header("Location: usuarios.php");
        exit();

    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Ese correo o documento ya está registrado en otro usuario.'];
        } else {
            error_log($e->getMessage());
            $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al modificar el usuario.'];
        }
        header("Location: " . $volver);
        exit();
    }
}
