<?php
// modelo/correo_diagnostico.php
// Configura el envio SMTP, guarda la respuesta exacta de Gmail cuando un correo falla y la explica en
// Configuracion -> Correo. Vive en modelo/ (no en config/) para que funcione aunque conserves un
// config/correo.php de una version anterior: de config/ solo se usan las constantes SMTP_*.
require_once __DIR__ . '/../config/correo.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

// Archivo donde queda cada fallo de envio con la respuesta EXACTA de Gmail (bloqueado al navegador por .htaccess).
const CORREO_LOG = __DIR__ . '/../storage/logs/correo.log';

/** Configura el SMTP y guarda en $respuestas lo que contesta el servidor (nunca la clave: PHPMailer la oculta). */
function correo_nuevo_mailer(array &$respuestas): PHPMailer {
    $mail = new PHPMailer(true); // true = lanzar excepciones si algo falla
    $mail->Timeout = 10; // por defecto espera 300 s: con el SMTP bloqueado la pagina se quedaba colgada
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    // Google muestra la contraseña de aplicación en 4 bloques ("abcd efgh ijkl mnop"); copiada asi, con espacios,
    // Gmail la rechaza. Una contraseña de aplicación nunca tiene espacios: se quitan siempre.
    $mail->Password = correo_clave_limpia();
    $mail->SMTPSecure = SMTP_PORT === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;
    $mail->CharSet = 'UTF-8';
    // Sin esto PHPMailer solo dice "Could not authenticate" y se pierde el codigo de Gmail (535, 534, 550...)
    // que es lo unico que explica POR QUE fallo. Solo se guardan las lineas del servidor.
    $mail->SMTPDebug = SMTP::DEBUG_SERVER;
    $mail->Debugoutput = function ($linea) use (&$respuestas) {
        if (strpos($linea, 'SERVER -> CLIENT:') === 0) {
            $respuestas[] = trim(substr($linea, 17));
        }
    };
    return $mail;
}

/** La contraseña de aplicación sin espacios ni comillas sobrantes (asi la copia la gente desde Google). */
function correo_clave_limpia(): string {
    // Solo con Gmail: el correo del hosting (mail.tudominio.com) puede tener una clave con espacios o comillas.
    return correo_es_gmail() ? preg_replace('/[\s"\']+/u', '', (string)SMTP_PASS) : (string)SMTP_PASS;
}

/** true si el .env usa el SMTP de Google (las reglas de la contraseña de aplicación solo valen ahi). */
function correo_es_gmail(): bool {
    return (bool)preg_match('/(gmail|google)/i', (string)SMTP_HOST);
}

/**
 * Problemas del archivo .env que hacen fallar el correo SIN que Gmail llegue a responder (por eso el error de
 * PHPMailer no los explica). Devuelve el texto para el administrador, o null si la configuracion se ve bien.
 */
function correo_problema_configuracion(): ?string {
    $ruta = __DIR__ . '/../.env';
    // Sin archivo .env vale si el servidor da las variables de entorno (Render, Docker).
    if (!is_file($ruta) && SMTP_USER === '') {
        return 'No existe el archivo .env en la carpeta del proyecto (ni variables de entorno SMTP_*): sin él no hay usuario ni contraseña del correo.';
    }
    $inicio = is_file($ruta) ? (string)file_get_contents($ruta, false, null, 0, 4) : '';
    if (strncmp($inicio, "\xFF\xFE", 2) === 0 || strncmp($inicio, "\xFE\xFF", 2) === 0) {
        return 'El archivo .env está guardado en UTF-16 (Unicode) y la tienda no lo puede leer. Ábrelo con el Bloc de notas, '
             . 'Archivo > Guardar como > Codificación: UTF-8, y guárdalo con el mismo nombre.';
    }
    if (SMTP_USER === '') {
        return 'Falta SMTP_USER en el archivo .env (el correo de Gmail que envía, por ejemplo tienda@gmail.com).';
    }
    if (stripos(SMTP_USER, 'tu_correo@') === 0 || !filter_var(SMTP_USER, FILTER_VALIDATE_EMAIL)) {
        return 'SMTP_USER del .env no es un correo válido ("' . SMTP_USER . '"). Escribe el Gmail real que envía los correos.';
    }
    $clave = correo_clave_limpia();
    if ($clave === '') {
        return 'Falta SMTP_PASS en el archivo .env (la contraseña de aplicación de 16 letras).';
    }
    if (correo_es_gmail() && (strlen($clave) !== 16 || !ctype_alpha($clave))) {
        return 'SMTP_PASS no parece una contraseña de aplicación de Google: esas tienen exactamente 16 letras (sin números). '
             . 'La contraseña normal de la cuenta no sirve; créala en myaccount.google.com/apppasswords con la MISMA cuenta de SMTP_USER.';
    }
    return null;
}

/** Errores del servidor (codigos 4xx/5xx) + el error de PHPMailer, en una sola linea. */
function correo_detalle_error(PHPMailer $mail, array $respuestas, ?Throwable $e = null): string {
    $errores = array_filter($respuestas, fn($r) => preg_match('/^[45]\d\d/', $r));
    $detalle = trim(implode(' | ', array_map(fn($r) => preg_replace('/\s+/', ' ', $r), $errores)) . ' ' . ($mail->ErrorInfo ?: ($e ? $e->getMessage() : '')));
    return $detalle !== '' ? $detalle : 'Error desconocido';
}

/**
 * Traduce la respuesta de Gmail a que paso y que hacer. Solo el primer caso se arregla cambiando la clave.
 * @return array [string titulo, string que_hacer, bool cambiar_clave]
 */
function correo_explicar_error(string $detalle): array {
    $d = strtolower($detalle);
    if (preg_match('/archivo \.env|smtp_user|smtp_pass/', $d)) {
        return ['Falta configurar el correo en el archivo .env',
            'Corrige lo que dice el detalle y vuelve a probar con este mismo botón. No hace falta reiniciar XAMPP: la tienda lee el .env en cada página.', false];
    }
    if (preg_match('/\b534\b|5\.7\.9|application-specific password required/', $d)) {
        return ['Gmail exige una contraseña de aplicación',
            'SMTP_PASS tiene la contraseña normal de la cuenta, o se apagó la verificación en 2 pasos. Activa la verificación en 2 pasos, crea una contraseña de aplicación en myaccount.google.com/apppasswords y ponla en SMTP_PASS del .env.', true];
    }
    if (preg_match('/invalid address|\(from\)/', $d)) {
        return ['Falta el correo que envía (SMTP_USER)',
            'El archivo .env no tiene SMTP_USER, o la tienda no lo pudo leer. Escribe el Gmail real en SMTP_USER y guarda el .env en UTF-8.', false];
    }
    if (preg_match('/\b535\b|5\.7\.8|username and password not accepted|badcredentials|could not authenticate/', $d)) {
        return ['Gmail rechazó el usuario o la contraseña de aplicación',
            'Revisa tres cosas: 1) que la contraseña de aplicación se haya creado con la MISMA cuenta que está en SMTP_USER; 2) que sea la más reciente (al cambiar la contraseña de Google se borran las anteriores); 3) que esté en SMTP_PASS del .env y guardaste el archivo. Google borra las contraseñas de aplicación cuando cambias la contraseña de tu cuenta de Google, cuando la recuperas, cuando apagas la verificación en 2 pasos o si alguien la elimina en myaccount.google.com/apppasswords. Crea una nueva y ponla en SMTP_PASS del .env. Para que no se repita: no cambies la contraseña de esa cuenta de Gmail, o usa una cuenta de Gmail solo para la tienda.', true];
    }
    if (preg_match('/5\.4\.5|sending limit|limit exceeded|5\.4\.6/', $d)) {
        return ['Se alcanzó el límite diario de envíos de Gmail',
            'Una cuenta personal de Gmail puede enviar unos 500 correos al día. Se desbloquea sola en máximo 24 horas: cambiar la clave NO sirve. Si pasa seguido, usa un servicio de correo para tiendas (Brevo, Mailgun, Amazon SES) o el SMTP de tu hosting.', false];
    }
    if (preg_match('/\b(421|450|451|454)\b|4\.7\.0|try again later|temporar/', $d)) {
        return ['Gmail frenó la conexión por un rato',
            'Es un bloqueo temporal (muchos intentos seguidos o actividad que Google vio rara). Espera unos minutos u horas y prueba de nuevo: cambiar la clave NO sirve. Si Google te mandó una alerta de seguridad a ese Gmail, ábrela y confirma que fuiste tú.', false];
    }
    if (preg_match('/certificate|ssl|tls|crypto|starttls/', $d)) {
        return ['Falló la conexión cifrada con Gmail',
            'El PHP de XAMPP no pudo verificar el certificado de Gmail (archivo cacert.pem viejo o mal configurado en php.ini) o un antivirus está revisando el correo saliente. Cambiar la clave NO sirve.', false];
    }
    if (preg_match('/could not connect|failed to connect|timed out|connection refused|getaddrinfo|network is unreachable|no route/', $d)) {
        return ['No se pudo conectar con smtp.gmail.com',
            'El computador no tiene internet o algo bloquea el puerto ' . SMTP_PORT . ' (firewall de Windows, antivirus, o la red WiFi, por ejemplo la de una universidad). Prueba con otra red. Cambiar la clave NO sirve.', false];
    }
    return ['Error de correo no reconocido', 'Revisa el detalle técnico de abajo.', false];
}

function correo_registrar_fallo(string $destino, string $detalle): void {
    error_log('Error enviando correo a ' . $destino . ': ' . $detalle);
    $hora = (new DateTime('now', new DateTimeZone('America/Bogota')))->format('Y-m-d H:i:s');
    if (!is_dir(dirname(CORREO_LOG))) {
        @mkdir(dirname(CORREO_LOG), 0775, true);
    }
    @file_put_contents(CORREO_LOG, $hora . "\t" . $destino . "\t" . str_replace(["\t", "\n", "\r"], ' ', $detalle) . "\n", FILE_APPEND | LOCK_EX);
}

/** Ultimos fallos guardados, el mas reciente primero: [['hora','destino','detalle'], ...] */
function correo_ultimos_fallos(int $n = 5): array {
    if (!is_file(CORREO_LOG)) {
        return [];
    }
    $lineas = array_slice(file(CORREO_LOG, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), -$n);
    return array_reverse(array_map(fn($l) => array_combine(['hora', 'destino', 'detalle'], array_pad(explode("\t", $l, 3), 3, '')), $lineas));
}

/**
 * Prueba la conexion y el inicio de sesion con Gmail SIN enviar ningun correo.
 * @return array [bool ok, string detalle]
 */
function correo_probar_conexion(): array {
    $problema = correo_problema_configuracion();
    if ($problema !== null) {
        return [false, $problema];
    }
    $respuestas = [];
    $mail = correo_nuevo_mailer($respuestas);
    try {
        $ok = $mail->smtpConnect();
        $mail->smtpClose();
        return $ok ? [true, 'Conexión e inicio de sesión correctos con ' . SMTP_USER . '.'] : [false, correo_detalle_error($mail, $respuestas)];
    } catch (Throwable $e) {
        return [false, correo_detalle_error($mail, $respuestas, $e)];
    }
}
