<?php
// forgot-password.php — solicitud de enlace para restablecer la contraseña

require_once __DIR__ . '/config/seguridad.php';
require_once "modelo/sesion.php";

if (isset($_SESSION['usuario_id'])) {
    header("Location: " . (es_cliente() ? "cliente/inicio.php" : "index.php"));
    exit();
}

require_once "config/db.php";
require_once "config/correo.php";
require_once "modelo/validaciones.php";

// El enlace de restablecimiento vive 30 minutos.
const MINUTOS_VIGENCIA_RESET = 30;

$mensaje = "";      // texto a mostrar (siempre positivo, ver nota abajo)
$mostrar_form = true;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    validar_csrf();
    $correo = val_limpiar($_POST['correo'] ?? '');

    if ($correo === '') {
        $mensaje = "Escribe tu correo electrónico.";
    } elseif (($error_correo = validar_correo($correo)) !== null) {
        $mensaje = $error_correo; // formato invalido: se avisa (no revela si la cuenta existe)
    } else {
        $stmt = $conn->prepare("SELECT ID, NOMBRE FROM usuarios WHERE CORREO = ? AND ACTIVO = 1");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Maximo 3 enlaces por cuenta en una hora: cada uno es un correo desde la cuenta de la tienda (Gmail
        // permite unos 500 al dia) y sin limite alguien podia llenar la bandeja de otra persona o gastar ese cupo.
        // El mensaje en pantalla es el mismo, para no revelar si la cuenta existe.
        $recientes = 0;
        if ($user) {
            $c = $conn->prepare("SELECT COUNT(*) FROM restablecimientos_password WHERE ID_USUARIO = ? AND FECHA_DE_CREACION > NOW() - INTERVAL 1 HOUR");
            $c->bind_param("i", $user['ID']);
            $c->execute();
            $recientes = (int)$c->get_result()->fetch_row()[0];
            $c->close();
        }

        if ($user && $recientes < 3) {
            // Token aleatorio de un solo uso, igual de robusto que el de sesion.
            $token = bin2hex(random_bytes(32));

            $ins = $conn->prepare(
                "INSERT INTO restablecimientos_password (ID_USUARIO, TOKEN, EXPIRA_EN)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))"
            );
            $minutos = MINUTOS_VIGENCIA_RESET;
            $token_hash = hash('sha256', $token); // en la BD solo queda el hash: quien lea la tabla no puede usar el enlace
            $ins->bind_param("isi", $user['ID'], $token_hash, $minutos);
            $ins->execute();
            $ins->close();

            $enlace = SITIO_URL_BASE . '/reset-password.php?token=' . $token;
            $cuerpo = correo_plantilla(
                "Restablece tu contraseña",
                '<p>Hola ' . htmlspecialchars($user['NOMBRE']) . ',</p>'
                . '<p>Recibimos una solicitud para restablecer la contraseña de tu cuenta en Deportivos MICEL. '
                . 'Este enlace es válido por ' . MINUTOS_VIGENCIA_RESET . ' minutos:</p>'
                . '<p style="text-align:center; margin:24px 0;">'
                . '<a href="' . htmlspecialchars($enlace) . '" style="background:#4e73df;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;">Restablecer contraseña</a>'
                . '</p>'
                . '<p style="font-size:12px;color:#8fb8b8;">Si tú no pediste esto, ignora este correo: tu contraseña actual sigue funcionando.</p>'
            );
            enviar_correo($correo, $user['NOMBRE'], 'Restablece tu contraseña · Deportivos MICEL', $cuerpo);
        }

        // Se muestra el MISMO mensaje exista o no la cuenta, para no revelar
        // qué correos están registrados (misma idea que el mensaje de login).
        $mensaje = "Si ese correo está registrado, te enviamos un enlace para restablecer tu contraseña. Revisa también la carpeta de spam.";
        $mostrar_form = false;
    }
}

require 'vista/forgot-password.php';
