<?php
// reset-password.php — pantalla a la que llega el enlace del correo, para
// escribir la contraseña nueva.

require_once __DIR__ . '/config/seguridad.php';
require_once "modelo/sesion.php";
require_once "config/db.php";
require_once "modelo/validaciones.php";

// $token = string. Viaja en la URL que se mandó por correo (?token=...).
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');

$error = "";
$exito = false;
$token_valido = false;
$reset = null;

if ($token !== '') {
    $stmt = $conn->prepare(
        "SELECT rp.ID, rp.ID_USUARIO, u.NOMBRE, u.CORREO
         FROM restablecimientos_password rp
         JOIN usuarios u ON rp.ID_USUARIO = u.ID
         WHERE rp.TOKEN = ? AND rp.USADO = 0 AND rp.EXPIRA_EN > NOW()"
    );
    $token_hash = hash('sha256', $token); // la BD guarda el hash del token (forgot-password.php)
    $stmt->bind_param("s", $token_hash);
    $stmt->execute();
    $reset = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $token_valido = (bool)$reset;
}

if (!$token_valido) {
    $error = "Este enlace ya no es válido: puede que ya lo hayas usado, o que hayan pasado más de 30 minutos desde que lo pediste.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && $token_valido) {
    validar_csrf();
    $nueva = (string)($_POST['password'] ?? '');
    $repetir = (string)($_POST['repeat_password'] ?? '');

    if (($error_pass = validar_password($nueva)) !== null) {
        $error = $error_pass; // misma politica que en el registro y en cambiar contraseña
    } elseif ($nueva !== $repetir) {
        $error = "Las contraseñas no coinciden.";
    } else {
        $hash = password_hash($nueva, PASSWORD_DEFAULT);

        $upd = $conn->prepare("UPDATE usuarios SET PASSWORD = ?, INTENTOS_FALLIDOS = 0, BLOQUEADO_HASTA = NULL WHERE ID = ?");
        $upd->bind_param("si", $hash, $reset['ID_USUARIO']);
        $upd->execute();
        $upd->close();

        // El token es de un solo uso.
        // Se anulan TODOS los enlaces pendientes de la cuenta, no solo el que se uso.
        $marcar = $conn->prepare("UPDATE restablecimientos_password SET USADO = 1 WHERE ID_USUARIO = ? AND USADO = 0");
        $marcar->bind_param("i", $reset['ID_USUARIO']);
        $marcar->execute();
        $marcar->close();

        // Por seguridad, se cierra cualquier sesión que haya quedado abierta
        // con la contraseña anterior (por si alguien más la tenía).
        $cerrar = $conn->prepare("UPDATE sesiones SET ACTIVA = 0 WHERE ID_USUARIO = ?");
        $cerrar->bind_param("i", $reset['ID_USUARIO']);
        $cerrar->execute();
        $cerrar->close();

        $exito = true;
    }
}

require 'vista/reset-password.php';
