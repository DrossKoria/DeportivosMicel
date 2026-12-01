<?php
// modelo/logos.php
// Logos de marcas (metodos de pago y redes sociales) guardados en img/marcas/. Ver img/marcas/LEEME.txt.
// Si el archivo de una marca no esta, se muestra un icono generico: la pagina nunca queda con una imagen rota.

/** Nombre de archivo (sin extension) de la marca que corresponde a un nombre como "Nequi" o "Tarjeta Crédito". */
function logo_marca_clave(string $nombre): ?string {
    $n = mb_strtolower($nombre);
    foreach (['nequi' => 'nequi', 'daviplata' => 'daviplata', 'bre-b' => 'bre-b', 'breb' => 'bre-b', 'pse' => 'pse',
              'whatsapp' => 'whatsapp', 'instagram' => 'instagram', 'facebook' => 'facebook',
              'visa' => 'visa', 'master' => 'mastercard', 'tarjeta' => 'visa'] as $buscar => $clave) {
        if (str_contains($n, $buscar)) return $clave;
    }
    return null;
}

/** Ruta relativa (img/marcas/x.svg) del logo si el archivo existe, o null. $variante: '' o 'blanco'. */
function logo_marca_ruta(string $nombre, string $variante = ''): ?string {
    $clave = logo_marca_clave($nombre);
    if ($clave === null) return null;
    $nombres = $variante !== '' ? [$clave . '-' . $variante, $clave] : [$clave];
    foreach ($nombres as $archivo) {
        foreach (['svg', 'png', 'webp'] as $ext) {
            if (is_file(__DIR__ . "/../img/marcas/$archivo.$ext")) return "img/marcas/$archivo.$ext";
        }
    }
    return null;
}

/**
 * <img> del logo, o el icono de respaldo si el logo no esta. $ruta_raiz: prefijo hasta la raiz del proyecto ('../' desde cliente/).
 * $con_texto_al_lado = false cuando el logo va solo: entonces el nombre queda como texto alternativo.
 */
function logo_marca_html(string $nombre, string $ruta_raiz, string $clases = 'h-6 w-auto', string $icono = 'account_balance_wallet', string $variante = '', bool $con_texto_al_lado = true): string {
    $ruta = logo_marca_ruta($nombre, $variante);
    if ($ruta !== null) {
        // Si el nombre ya esta escrito al lado, el logo es decorativo (alt vacio) para no leerlo dos veces.
        return '<img src="' . htmlspecialchars($ruta_raiz . $ruta) . '" alt="' . ($con_texto_al_lado ? '' : htmlspecialchars($nombre)) . '" class="logo-marca object-contain ' . $clases . '" loading="lazy">';
    }
    return '<span class="material-symbols-outlined" aria-hidden="true" data-icon="' . $icono . '">' . $icono . '</span>';
}

/** Icono generico para un metodo de pago sin logo (el mismo criterio de "Mis pagos"). */
function icono_pago_respaldo(string $nombre): string {
    $n = mb_strtolower($nombre);
    if (str_contains($n, 'nequi') || str_contains($n, 'daviplata')) return 'smartphone';
    if (str_contains($n, 'bre-b') || str_contains($n, 'breb')) return 'qr_code_2';
    if (str_contains($n, 'pse') || str_contains($n, 'banco')) return 'account_balance';
    if (str_contains($n, 'tarjeta')) return 'credit_card';
    if (str_contains($n, 'efectivo') || str_contains($n, 'contraentrega')) return 'payments';
    return 'account_balance_wallet';
}

/** Texto corto debajo de cada medio de pago en "Finaliza tu compra". */
function descripcion_metodo_pago(string $nombre): string {
    $n = mb_strtolower($nombre);
    if (str_contains($n, 'nequi')) return 'Escanea un código QR desde tu app Nequi.';
    if (str_contains($n, 'daviplata')) return 'Escanea un código QR desde tu app Daviplata.';
    if (str_contains($n, 'bre-b') || str_contains($n, 'breb')) return 'Transferencia inmediata desde la app de tu banco.';
    if (str_contains($n, 'pse')) return 'Débito directo desde tu cuenta bancaria.';
    if (str_contains($n, 'tarjeta')) return 'Tarjeta de crédito o débito.';
    if (str_contains($n, 'efectivo') || str_contains($n, 'contraentrega')) return 'Pagas en efectivo cuando recibes el pedido.';
    return '';
}
