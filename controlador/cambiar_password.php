<?php
/** @var mysqli $conexion */
// controlador/cambiar_password.php
// RF Seguridad y Acceso: cambio de contraseña, exige la contraseña actual
// correcta antes de permitir guardar la nueva (igual de estricto que login.php).
// La politica de la contraseña nueva es la misma de todo el sitio (validar_password()).
//
// Usa Post/Redirect/Get: en vez de imprimir el resultado en la misma
// respuesta del POST, lo guarda en sesion como "flash" y deja que
// configuracion.php redirija. Asi el navegador nunca guarda un POST en el
// historial, y no aparece el aviso de "reenviar formulario" al navegar
// hacia atras (por ejemplo despues de cerrar sesion).

require_once __DIR__ . '/../modelo/validaciones.php';

if (!empty($_POST["btncambiar_password"])) {
    validar_csrf(); // RNF 5.3: token CSRF obligatorio antes de tocar la BD
    $error = cambiar_password_usuario($conexion, (string)($_POST["password_actual"] ?? ''),
        (string)($_POST["password_nueva"] ?? ''), (string)($_POST["password_confirmar"] ?? ''));
    if ($error !== null) {
        flash_validacion($error);
    } else {
        $_SESSION['flash'] = ['clase' => 'bg-tertiary-container text-on-tertiary-container', 'texto' => 'Contraseña actualizada. Se cerraron tus demás sesiones abiertas.'];
    }

    header("Location: configuracion.php");
    exit();
}
