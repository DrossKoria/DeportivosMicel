<?php
// modelo/contacto.php
// Enlaces de contacto de la tienda (WhatsApp y redes) armados con los datos de config/legal.php.
// Las funciones viven aqui y no en config/: asi, si conservas tu config/legal.php de una version anterior
// (con tus datos ya llenos), la tienda sigue funcionando; lo que falte se toma vacio.
require_once __DIR__ . '/../config/legal.php';

defined('LEGAL_TELEFONO') || define('LEGAL_TELEFONO', '');
defined('LEGAL_CORREO') || define('LEGAL_CORREO', '');
defined('LEGAL_INSTAGRAM') || define('LEGAL_INSTAGRAM', '');
defined('LEGAL_FACEBOOK') || define('LEGAL_FACEBOOK', '');

/** Enlace de WhatsApp armado con LEGAL_TELEFONO (solo digitos; '' si el numero no es valido). */
function legal_whatsapp_url(): string {
    $numero = preg_replace('/\D/', '', LEGAL_TELEFONO);
    return strlen($numero) >= 10 ? 'https://wa.me/' . $numero : '';
}

/** Canales de contacto configurados: [[nombre, url, icono], ...] (solo los que tienen enlace). */
function legal_redes(): array {
    return array_values(array_filter([
        ['WhatsApp', legal_whatsapp_url(), 'forum'],
        ['Instagram', LEGAL_INSTAGRAM, 'photo_camera'],
        ['Facebook', LEGAL_FACEBOOK, 'thumb_up'],
    ], fn($r) => $r[1] !== ''));
}

/**
 * Dato legal listo para mostrar: si en config/legal.php sigue el texto de relleno "[COMPLETAR ...]", se quita
 * (antes salia "NIT / C.C. [COMPLETAR]" en el pie de pagina de toda la tienda). Asi la tienda nunca muestra el
 * relleno, y el Panel Principal le avisa al administrador que falta llenarlo (legal_datos_pendientes()).
 */
function legal_dato(string $valor): string {
    $limpio = trim((string)preg_replace('/\[COMPLETAR[^\]]*\]\s*,?\s*/iu', '', $valor), " ,·");
    // "NIT / C.C." sin numero tampoco dice nada: se omite.
    return preg_match('/\d/', $limpio) || !preg_match('/^(NIT|C\.?C\.?|\/|\s)*$/i', $limpio) ? $limpio : '';
}

/** Datos del vendedor que el administrador aun debe llenar en config/legal.php (Estatuto del Consumidor, art. 50). */
function legal_datos_pendientes(): array {
    $faltan = [];
    if (legal_dato(LEGAL_IDENTIFICACION) === '') { $faltan[] = 'el NIT o la cédula'; }
    if (stripos(LEGAL_DIRECCION, 'COMPLETAR') !== false) { $faltan[] = 'la dirección física'; }
    // El numero de ejemplo con el que viene el proyecto: el boton de WhatsApp llevaria a un desconocido.
    if (preg_replace('/\D/', '', LEGAL_TELEFONO) === '573001234567') { $faltan[] = 'el teléfono / WhatsApp real (LEGAL_TELEFONO)'; }
    return $faltan;
}
