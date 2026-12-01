<?php
// config/seguridad.php
// Se incluye en vez de llamar session_start() directamente en cada pagina, para
// que TODAS las paginas del sitio arranquen la sesion con la misma configuracion
// segura. No cambia ningun flujo de negocio: solo endurece el transporte.

if (session_status() === PHP_SESSION_ACTIVE) {
    return; // ya se arranco la sesion en este request (p. ej. un include repetido)
}

$host = $_SERVER['HTTP_HOST'] ?? '';
$es_local = (php_sapi_name() === 'cli')
    || in_array($host, ['localhost', '127.0.0.1'], true)
    || str_starts_with($host, 'localhost:')
    || str_starts_with($host, '127.0.0.1:')
    || str_ends_with($host, '.local')
    || str_ends_with($host, '.test');

$es_https = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || (($_SERVER['SERVER_PORT'] ?? '') == 443);

// 1) Fuera del entorno local, si alguien entra por HTTP se manda a la version HTTPS
//    del mismo enlace antes de que se procese ningun dato de sesion o de login.
if (!$es_local && !$es_https && php_sapi_name() !== 'cli') {
    $destino = 'https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/');
    header('Location: ' . $destino, true, 301);
    exit();
}

// 2) Cabeceras basicas de seguridad (no afectan la logica de ninguna pagina).
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
if ($es_https) {
    // Le dice al navegador que recuerde usar siempre HTTPS en este dominio.
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
// 2a) Content-Security-Policy: de donde puede cargar la pagina scripts, estilos, imagenes y marcos.
//     Solo este sitio y Wompi (widget de pago). Bloquea scripts de otros dominios, plugins (object),
//     cambiar la URL base, enviar formularios a sitios ajenos y que otro sitio meta la tienda en un iframe.
//     shortcut: permite 'unsafe-inline' porque las vistas usan <script> y onclick="" en linea;
//     para quitarlo hay que pasar ese codigo a archivos .js y usar nonces.
header("Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' 'unsafe-inline' https://*.wompi.co; "
    . "style-src 'self' 'unsafe-inline' https://*.wompi.co; "
    . "img-src 'self' data: blob: https:; "   // https: por las fotos de perfil (URL externa que pone cada usuario)
    . "font-src 'self' data:; "
    . "connect-src 'self' https://*.wompi.co; "
    . "frame-src 'self' https://*.wompi.co; "
    . "media-src 'self' blob:; "
    . "object-src 'none'; base-uri 'self'; "
    . "form-action 'self' https://*.wompi.co; "
    . "frame-ancestors 'self'"
    . ($es_https ? '; upgrade-insecure-requests' : ''));

// 2b) CUENTAS SIMULTANEAS. Cada inicio de sesion tiene su propia cookie de
//     sesion (MICEL_S_<slot>) y cada pestana indica con ?s=<slot> de cual es,
//     asi que puede haber varios clientes y varios miembros del personal
//     logueados a la vez en el mismo navegador sin bloquearse (ver
//     config/cuentas.php, que tambien explica el detalle). Las paginas de
//     entrada (login, registro, recuperar contraseña) y cualquier visita sin
//     cuenta corren como INVITADO (cookie MICEL_INVITADO, con su carrito).
require_once __DIR__ . '/cuentas.php';

$micel_archivo = basename(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''));
$micel_es_entrada = in_array($micel_archivo, ['login.php', 'register.php', 'forgot-password.php', 'reset-password.php'], true);
micel_fijar_slot($micel_es_entrada ? '' : micel_slot_solicitado());
session_name(micel_slot() !== '' ? MICEL_PREFIJO_COOKIE . micel_slot() : 'MICEL_INVITADO');

// 3) Cookie de sesion segura: solo viaja por HTTPS (cuando hay HTTPS disponible),
//    no es accesible desde JavaScript, y no se envia en peticiones de otros sitios.
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $es_https,
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();

// 4) Mantener el slot en redirecciones y reescribir enlaces/formularios de las
//    paginas HTML. No se aplica a descargas ni endpoints sin pantalla (PDF,
//    CSV, JSON, webhooks, cron), que el filtro de salida tampoco tocaria.
$micel_script_ruta = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$micel_sin_html = preg_match('~/(webhooks|cron)/|/reportes_exportar_|/ver_factura\.php$|/ajax_[a-z_]+\.php$~', $micel_script_ruta) === 1;
header_register_callback('micel_antes_de_cabeceras');
if (!$micel_sin_html && php_sapi_name() !== 'cli') {
    ob_start('micel_filtro_salida');
}
