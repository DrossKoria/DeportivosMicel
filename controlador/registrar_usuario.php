<?php
/** @var mysqli $conexion */
// controlador/registrar_usuario.php
// Alta de un usuario desde el panel de gestion (create). La contraseña se
// hashea con password_hash(), igual que la valida login.php con password_verify().
// Los datos se validan con modelo/validaciones.php (misma regla que el registro publico).

require_once __DIR__ . '/../modelo/validaciones.php';

if (!empty($_POST["btnregistrar_usuario"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD

    $nombre = val_limpiar($_POST["nombre"] ?? '');
    $tipo_doc = trim($_POST["tipo_doc"] ?? '');
    $documento = val_documento_normalizar($_POST["documento"] ?? '', $tipo_doc);
    $correo = val_limpiar($_POST["correo"] ?? '');
    $password_plano = (string)($_POST["password"] ?? '');
    $ciudad = val_limpiar($_POST["ciudad"] ?? '');
    $telefono = val_limpiar($_POST["telefono"] ?? '');
    $id_rol = val_id($_POST["id_rol"] ?? '');

    if ($nombre === '' || $documento === '' || $tipo_doc === '' || $correo === '' || $password_plano === '' || $id_rol === 0) {
        flash_validacion('Nombre, documento, tipo de documento, correo, contraseña y rol son obligatorios.');
    } elseif (($error = primer_error(
            validar_nombre_usuario($nombre),
            validar_tipo_doc($tipo_doc),
            validar_documento($documento, $tipo_doc),
            validar_correo($correo) ?? validar_correo_dominio($correo),
            validar_password($password_plano),
            validar_ciudad($ciudad),
            validar_telefono($telefono),
            validar_id_existe($conexion, 'roles', $id_rol, 'el rol'),
            validar_usuario_unico($conexion, $correo, $documento)
        )) !== null) {
        flash_validacion($error);
    } else {
        $password = password_hash($password_plano, PASSWORD_BCRYPT);
        $ciudad = $ciudad !== '' ? $ciudad : null;
        $telefono = $telefono !== '' ? $telefono : null;

        try {
            $id_nuevo = db_llamar_id($conexion, 'sp_usuario_insertar',
                [(int)$id_rol, $nombre, $documento, $tipo_doc, $correo, $password, $ciudad, $telefono, 1]);
            auditar($conexion, 'CREAR', 'usuarios', $id_nuevo, $correo . ' (rol ' . $id_rol . ')');
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Usuario registrado correctamente.'];

        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Ese correo o documento ya está registrado.'];
            } else {
                error_log($e->getMessage());
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al registrar el usuario.'];
            }
        }
    }

    header("Location: usuarios.php");
    exit();
}
