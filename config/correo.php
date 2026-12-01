<?php
// config/correo.php
// Configuracion del servidor SMTP y funcion central para enviar correos
// (recuperacion de contraseña, factura automatica al confirmar un pedido).
//
// IMPORTANTE: hay que completar estas 5 constantes con las credenciales SMTP
// reales antes de pasar a produccion (Gmail, Outlook, o el SMTP que dé el
// hosting). Con Gmail, SMTP_PASS debe ser una "contraseña de aplicación",
// no la contraseña normal de la cuenta.
require_once __DIR__ . '/entorno.php';
// Las credenciales SMTP viven en el archivo .env (nunca en el codigo). Con
// Gmail, SMTP_PASS debe ser una "contraseña de aplicación".
define('SMTP_HOST', env('SMTP_HOST', 'smtp.gmail.com'));
define('SMTP_PORT', (int)env('SMTP_PORT', 587)); // 587 = STARTTLS, 465 = SSL directo
define('SMTP_USER', env('SMTP_USER', ''));
define('SMTP_PASS', env('SMTP_PASS', ''));
// Remitente que ve el cliente. Con Gmail es el mismo SMTP_USER; con Brevo u otro relay, SMTP_USER es un
// usuario tecnico (ej. 9a1b2c001@smtp-brevo.com) y aqui va el correo verificado de la tienda.
define('SMTP_FROM', env('SMTP_FROM', SMTP_USER));
const SMTP_FROM_NOMBRE = 'Deportivos MICEL';




// URL base publica del sitio (sin / al final), para armar enlaces absolutos
// dentro de los correos (ej. el enlace de "restablecer contraseña"). Cambiar
// por el dominio real al desplegar; en localhost no hace falta tocarlo.
define('SITIO_URL_BASE', env('APP_URL', 'http://localhost/DeportivosMicel'));
 
require_once __DIR__ . '/../vendor/phpmailer/Exception.php';
require_once __DIR__ . '/../vendor/phpmailer/PHPMailer.php';
require_once __DIR__ . '/../vendor/phpmailer/SMTP.php';
 
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
// Configuracion del mailer, registro de fallos y diagnostico (Configuracion -> Correo).
require_once __DIR__ . '/../modelo/correo_diagnostico.php';

/**
 * Envia un correo HTML usando el SMTP configurado arriba.
 *
 * @param string $destino_correo  correo del destinatario
 * @param string $destino_nombre  nombre del destinatario (para el "Para:")
 * @param string $asunto          asunto del correo
 * @param string $html            cuerpo en HTML (ya armado, ver correo_plantilla())
 * @param array  $adjuntos        lista de ['ruta' => string, 'nombre' => string] (opcional)
 * @return bool  true si el correo se envio sin errores, false si algo fallo
 */
function enviar_correo(string $destino_correo, string $destino_nombre, string $asunto, string $html, array $adjuntos = []): bool {
    $respuestas = [];
    $mail = correo_nuevo_mailer($respuestas);
    try {
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NOMBRE);
        // Las respuestas de los clientes van al correo de la tienda, aunque Brevo cambie el remitente visible
        // (lo hace con remitentes @gmail.com: los reemplaza por una direccion @brevosend.com).
        $mail->addReplyTo(SMTP_FROM, SMTP_FROM_NOMBRE);
        $mail->addAddress($destino_correo, $destino_nombre);
 
        foreach ($adjuntos as $adj) {
            if (!empty($adj['ruta']) && file_exists($adj['ruta'])) {
                $mail->addAttachment($adj['ruta'], $adj['nombre'] ?? basename($adj['ruta']));
            }
        }
 
        // El logo se adjunta DENTRO del correo (cid:logo_micel) en vez de
        // usar una URL externa o un data-URI: Gmail bloquea las imagenes en
        // base64 incrustadas en el HTML por seguridad (se ven rotas), asi
        // que la unica forma confiable de que el logo SI se vea en Gmail es
        // como adjunto embebido. El "logo.png" que Gmail muestra en la lista
        // de la bandeja de entrada es solo como Gmail marca cualquier imagen
        // interna de un correo -- no es un archivo aparte para el destinatario,
        // ni aparece como adjunto dentro del correo ya abierto.
        $logo = __DIR__ . '/../img/logo.png';
        if (file_exists($logo)) {
            $mail->addEmbeddedImage($logo, 'logo_micel');
        }
 
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body = $html;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $html));
 
        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        // No se interrumpe el flujo del pedido/registro si el correo falla;
        // solo queda registrado en el log del servidor para revisarlo despues.
        correo_registrar_fallo($destino_correo, correo_detalle_error($mail, $respuestas, $e));
        return false;
    }
}
 
/**
 * Envuelve el contenido de un correo en una plantilla HTML simple con el
 * logo y los colores de la marca, para que todos los correos se vean iguales.
 */
/**
 * Envuelve el contenido de un correo en una plantilla HTML con el mismo estilo
 * visual del login (fondo oscuro, ondas azul/violeta, logo), pero usando solo
 * técnicas seguras para clientes de correo (nada de SVG ni fondos con imagen,
 * que Outlook/Gmail suelen bloquear).
 */
function correo_plantilla(string $titulo, string $contenido_html): string {
    // "cid:logo_micel" apunta al archivo que enviar_correo() adjunta dentro
    // del propio correo (ver addEmbeddedImage arriba) -- no es una URL
    // externa ni un data-URI, asi que se ve tanto en Gmail como en cualquier
    // otro cliente, y funciona igual aunque el sitio siga en localhost.
    return '
    <div style="font-family: Arial, Helvetica, sans-serif; background:#f1f4f6; padding:24px;">
        <div style="max-width:520px; margin:0 auto; background:#ffffff; border-radius:14px; overflow:hidden; border:1px solid #e0e3e5; box-shadow:0 4px 16px rgba(0,0,0,0.08);">
 
            <!-- Cabecera oscura, mismo fondo y logo del login -->
            <div style="background:#100c1d; padding:28px 24px 22px; text-align:center;">
                <img src="cid:logo_micel" alt="Deportivos MICEL" style="height:100px; display:block; margin:0 auto;">
            </div>
 
            <!-- Franja de "olas" azul/violeta, mismo acento del login (sin SVG,
                 para que se vea igual en Gmail, Outlook y clientes moviles) -->
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; line-height:0;">
                <tr>
                    <td width="50%" style="background-color:#4e73df; height:6px; font-size:0; line-height:0;">&nbsp;</td>
                    <td width="50%" style="background-color:#7c5cff; height:6px; font-size:0; line-height:0;">&nbsp;</td>
                </tr>
            </table>
 
            <div style="padding:30px 28px;">
                <h1 style="font-size:19px; color:#100c1d; margin:0 0 16px; font-weight:700;">' . htmlspecialchars($titulo) . '</h1>
                <div style="font-size:14px; line-height:1.65; color:#3a4a49;">' . $contenido_html . '</div>
            </div>
 
            <div style="background:#f7fafc; padding:18px 24px; text-align:center; font-size:12px; color:#8fb8b8; border-top:1px solid #e0e3e5;">
                Deportivos MICEL · Bogotá, Colombia<br>
                ¿Dudas? Escríbenos desde la sección Soporte del sitio.
            </div>
        </div>
    </div>';
}
 