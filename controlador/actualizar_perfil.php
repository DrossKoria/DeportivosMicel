<?php
/** @var mysqli $conexion */
// controlador/actualizar_perfil.php
// Cada usuario edita SU PROPIO perfil (no el de otros, a diferencia de
// actualizar_usuario.php que es para que el staff gestione otras cuentas).

require_once __DIR__ . '/../modelo/validaciones.php';

if (!empty($_POST["btnactualizar_perfil"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD

    $nombre = val_limpiar($_POST["nombre"] ?? '');
    $correo = val_limpiar($_POST["correo"] ?? '');
    $ciudad = val_limpiar($_POST["ciudad"] ?? '');
    $telefono = val_limpiar($_POST["telefono"] ?? '');
    $avatar_url = val_limpiar($_POST["avatar_url"] ?? '');
    $enlace_publico = val_limpiar($_POST["enlace_publico"] ?? '');

    if ($nombre === '' || $correo === '') {
        flash_validacion('Nombre y correo son obligatorios.');
    } elseif (($error = primer_error(
            validar_nombre_usuario($nombre),
            validar_correo($correo) ?? validar_correo_dominio($correo),
            validar_ciudad($ciudad),
            validar_telefono($telefono),
            validar_url($avatar_url, 'La foto de perfil (URL)'),
            validar_url($enlace_publico, 'El enlace público'),
            validar_usuario_unico($conexion, $correo, null, (int)$_SESSION['usuario_id'])
        )) !== null) {
        flash_validacion($error);
    } else {
        $ciudad = $ciudad !== '' ? $ciudad : null;
        $telefono = $telefono !== '' ? $telefono : null;
        $avatar_url = $avatar_url !== '' ? $avatar_url : null;
        $enlace_publico = $enlace_publico !== '' ? $enlace_publico : null;

        try {
            $sql = $conexion->prepare(
                "UPDATE usuarios SET NOMBRE=?, CORREO=?, CIUDAD=?, TELEFONO=?, AVATAR_URL=?, ENLACE_PUBLICO=? WHERE ID=?"
            );
            $sql->bind_param("ssssssi", $nombre, $correo, $ciudad, $telefono, $avatar_url, $enlace_publico, $_SESSION['usuario_id']);
            $sql->execute();

            $_SESSION['nombre'] = $nombre;
            $_SESSION['correo'] = $correo;
            $_SESSION['avatar_url'] = $avatar_url;
            $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Perfil actualizado.'];

        } catch (mysqli_sql_exception $e) {
            if ($conexion->errno == 1062) {
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Ese correo ya está en uso por otra cuenta.'];
            } else {
                error_log($e->getMessage());
                $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'Error al actualizar el perfil.'];
            }
        }
    }

    header("Location: perfil.php");
    exit();
}
