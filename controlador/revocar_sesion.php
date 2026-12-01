<?php
/** @var mysqli $conexion */
// controlador/revocar_sesion.php
// RF Seguridad y Acceso: permite cerrar remotamente una sesion activa
// propia (por ejemplo si quedo abierta en otro dispositivo), o todas las
// demas de una sola vez sin tocar la sesion actual.
// Redirige despues de actuar (Post/Redirect/Get) para que refrescar la
// pagina no vuelva a intentar revocar la misma sesion.

// Cerrar UNA sesion concreta lo hace cerrar_sesion_remota.php (mismo lugar que el menu de la cuenta).
if (!empty($_POST["revocar_otras_sesiones"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $sql = $conexion->prepare("UPDATE sesiones SET ACTIVA = 0 WHERE ID_USUARIO = ? AND TOKEN != ?");
    $sql->bind_param("is", $_SESSION['usuario_id'], $_SESSION['token']);
    $sql->execute();
    $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Se cerraron todas las demás sesiones.'];
    header("Location: configuracion.php");
    exit();
}
