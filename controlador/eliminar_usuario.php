<?php
/** @var mysqli $conexion */
// controlador/eliminar_usuario.php
// Baja logica de un usuario (ACTIVO=0), no se borra en duro porque tiene
// pedidos/pagos/sesiones asociados por FK.

if (!empty($_POST["eliminar_usuario"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $id = (int)$_POST["eliminar_usuario"];

    if ($id === (int)($_SESSION['usuario_id'] ?? 0)) {
        $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'No puedes dar de baja tu propio usuario.'];
    } else {
        db_llamar($conexion, 'sp_usuario_cambiar_estado', [$id, 0]);
        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Usuario dado de baja.'];
        auditar($conexion, 'ELIMINAR', 'usuarios', $id, 'Baja del usuario');
    }

    header("Location: usuarios.php");
    exit();
}

if (!empty($_POST["reactivar_usuario"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $id = (int)$_POST["reactivar_usuario"];
    db_llamar($conexion, 'sp_usuario_cambiar_estado', [$id, 1]);
    $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Usuario reactivado.'];
    auditar($conexion, 'REACTIVAR', 'usuarios', $id, 'Usuario reactivado');
    header("Location: usuarios.php");
    exit();
}
