<?php
require_once __DIR__ . '/../../modelo/imagenes.php'; // imagen_version_web()
// cliente/includes/helpers.php
// La tabla "productos" ahora tiene la columna IMAGEN_URL (ver
// producto_imagen_html mas abajo). Si un producto todavia no tiene foto
// cargada desde el panel, se sigue usando el icono representativo de
// respaldo segun su categoria/nombre, para que nunca se vea una tarjeta rota.
function icono_producto(string $categoria, string $nombre = ''): string {
    $texto = mb_strtolower($categoria . ' ' . $nombre);
    $mapa = [
        'futbol' => 'sports_soccer',
        'fútbol' => 'sports_soccer',
        'baloncesto' => 'sports_basketball',
        'basquet' => 'sports_basketball',
        'basket' => 'sports_basketball',
        'running' => 'directions_run',
        'correr' => 'directions_run',
        'tenis' => 'sports_tennis',
        'voleibol' => 'sports_volleyball',
        'natacion' => 'pool',
        'natación' => 'pool',
        'ciclismo' => 'directions_bike',
        'bicicleta' => 'directions_bike',
        'gimnasio' => 'fitness_center',
        'pesas' => 'fitness_center',
        'entrenamiento' => 'fitness_center',
        'chaqueta' => 'checkroom',
        'camiseta' => 'checkroom',
        'conjunto' => 'checkroom',
        'ropa' => 'checkroom',
        'zapat' => 'footprint',
        'calzado' => 'footprint',
        'gorra' => 'sports_motorsports',
        'accesorio' => 'sports_score',
    ];
    foreach ($mapa as $clave => $icono) {
        if (str_contains($texto, $clave)) {
            return $icono;
        }
    }
    return 'sports';
}

// Color/degradado de fondo para la tarjeta del producto, variado segun su ID
// para que el catalogo no se vea monotono aun sin fotos reales.
function fondo_producto(int $id): string {
    $paletas = [
        'from-primary/15 to-primary-container/30',
        'from-secondary/15 to-secondary-container/30',
        'from-tertiary/15 to-tertiary-container/30',
        'from-inverse-surface/10 to-surface-container-high',
    ];
    return $paletas[$id % count($paletas)];
}

function badge_stock(int $stock): array {
    if ($stock <= 0) return ['Agotado', 'bg-error-container text-on-error-container'];
    if ($stock <= 5) return ['Pocas unidades', 'bg-secondary-container text-on-secondary-container'];
    return ['Disponible', 'bg-tertiary-container text-on-tertiary-container'];
}

// Devuelve el HTML para mostrar la foto de un producto (si IMAGEN_URL esta
// lleno) o, si no tiene, el icono representativo de siempre sobre el fondo
// degradado. $ruta_raiz es '' o '../' segun desde donde se llame (mismo
// patron que $ruta_raiz/$ruta_cliente en el resto del proyecto).
// $alt = '' cuando el nombre ya esta escrito al lado (miniatura de una tabla): la foto es decorativa y no se repite.
function producto_imagen_html(?string $imagen_url, string $ruta_raiz, string $categoria, string $nombre, int $id, string $clases = 'w-full h-full object-cover', ?string $alt = null): string {
    if (!empty($imagen_url)) {
        // Una URL absoluta (http...) se deja tal cual; una relativa (subida
        // desde el panel, ej. "img/productos/archivo.jpg") se le antepone
        // $ruta_raiz para que funcione igual en cliente/ que en la raiz.
        // Las fotos subidas se sirven en su version liviana .webp (ver modelo/imagenes.php).
        $src = preg_match('#^https?://#i', $imagen_url) ? $imagen_url : ($ruta_raiz . ltrim(imagen_version_web($imagen_url), '/'));
        return '<img src="' . htmlspecialchars($src) . '" alt="' . htmlspecialchars($alt ?? $nombre) . '" loading="lazy" data-esqueleto class="' . $clases . '">';
    }
    $icono = icono_producto($categoria, $nombre);
    $fondo = fondo_producto($id);
    return '<div class="w-full h-full flex items-center justify-center bg-gradient-to-br ' . $fondo . '">'
        . '<span class="material-symbols-outlined text-4xl text-on-surface/40" data-icon="' . $icono . '">' . $icono . '</span>'
        . '</div>';
}

// Determina cómo mostrar el COLOR de un producto según sus variantes reales
// (RF: coherencia por categoría — un balón no debe ofrecer "elegir color" si
// de fábrica solo viene en uno).
//   - Si todas las variantes comparten un mismo color real: no hay nada que elegir.
//   - Si existe una variante en color "Personalizado": el cliente elige su color
//     a gusto, pero queda entendido que es bajo pedido.
//   - Si hay más de un color real distinto entre las variantes: sí hay una
//     elección real, pero limitada a esos colores (no a todo el catálogo).
// $colores_variantes = array de ['id'=>int, 'nombre'=>string, 'hex'=>string]
function evaluar_opciones_color(array $colores_variantes): array {
    $distintos = [];
    foreach ($colores_variantes as $c) {
        $distintos[$c['id']] = $c;
    }
    $personalizado = null;
    foreach ($distintos as $c) {
        if (mb_strtolower(trim($c['nombre'])) === 'personalizado') { $personalizado = $c; }
    }
    return [
        'personalizado' => $personalizado,
        'distintos' => array_values($distintos),
        'elegible' => $personalizado !== null || count($distintos) > 1,
    ];
}

// Igual que evaluar_opciones_color() pero para TALLA: solo se ofrece elegir
// si el producto realmente tiene más de una talla cargada; si solo tiene una
// (incluida "Talla única"), se muestra como dato informativo, no como selector.
// $tallas_variantes = array de ['id'=>int, 'nombre'=>string]
function evaluar_opciones_talla(array $tallas_variantes): array {
    $distintos = [];
    foreach ($tallas_variantes as $t) {
        $distintos[$t['id']] = $t;
    }
    return [
        'distintos' => array_values($distintos),
        'elegible' => count($distintos) > 1,
    ];
}

// El estampado (personalización con logo/diseño) solo aplica a prendas de
// vestir; un balón, un guante o un par de guayos no se estampan.
function permite_estampado(bool $flag_producto, string $categoria): bool {
    return $flag_producto && mb_strtolower(trim($categoria)) === 'ropa';
}

// La tabla "colores" trae un color especial "Personalizado" con CODIGO_HEX = '#CUSTOM',
// que no es un color CSS valido (a proposito: significa "lo define el cliente").
// Esta funcion evita romper el swatch en ese caso y en cualquier otro valor invalido.
function hex_valido(?string $hex): bool {
    return $hex !== null && preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $hex) === 1;
}

// Estilo inline para un swatch de color: si el hex es valido se usa tal cual;
// si no (p. ej. "Personalizado"), se usa un degradado arcoíris que representa
// "color a definir" en vez de dejar el circulo transparente/roto.
function estilo_swatch_color(?string $hex): string {
    if (hex_valido($hex)) {
        return 'background-color: ' . htmlspecialchars($hex) . ';';
    }
    return 'background: conic-gradient(from 90deg, #ff0000, #ffa500, #ffff00, #008000, #003366, #800080, #ff0000);';
}

/**
 * Muestra (una sola vez) el aviso que dejo un controlador en $_SESSION['flash'] -- validacion,
 * error o exito -- como una notificacion flotante. La ficha de producto y el catalogo envian su
 * formulario a pedidos.php y vuelven aqui, pero antes no consumian el aviso: un "Stock
 * insuficiente" no se veia y reaparecia, desfasado, al abrir Pedidos.
 */
function mostrar_flash_cliente(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $icono = 'check_circle';
    if (strpos($flash['clase'], 'bg-error-container') !== false) $icono = 'error';
    elseif (strpos($flash['clase'], 'bg-secondary-container') !== false) $icono = 'warning';
    ?>
    <div id="avisoControlador" role="alert" class="fixed top-20 left-1/2 -translate-x-1/2 z-50 w-[calc(100%-2rem)] max-w-md <?php echo htmlspecialchars($flash['clase']); ?> rounded-xl shadow-lg px-4 py-3 text-sm flex items-center gap-2">
        <span class="material-symbols-outlined text-lg"><?php echo $icono; ?></span>
        <?php echo htmlspecialchars($flash['texto']); ?>
    </div>
    <script>
    setTimeout(function () {
        var aviso = document.getElementById('avisoControlador');
        if (aviso) { aviso.style.transition = 'opacity .4s ease'; aviso.style.opacity = '0'; setTimeout(function () { aviso.remove(); }, 400); }
    }, 6000);
    </script>
    <?php
}

/**
 * Precio de una tarjeta o ficha. Con oferta vigente muestra el precio normal tachado y el de oferta resaltado.
 * $fila trae PRECIO (el que se cobra), PRECIO_NORMAL y OFERTA_PCT (de oferta_sql_columnas()).
 */
function precio_html(array $fila, string $clases = 'font-bold text-lg text-on-surface'): string {
    $precio = '$' . number_format((float)$fila['PRECIO'], 0, ',', '.');
    if (empty($fila['OFERTA_PCT'])) {
        return '<span class="' . $clases . '">' . $precio . '</span>';
    }
    return '<span class="precio-oferta flex flex-col leading-tight">'
        . '<span class="text-xs text-on-surface-variant line-through"><span class="sr-only">Antes </span>$' . number_format((float)$fila['PRECIO_NORMAL'], 0, ',', '.') . '</span>'
        . '<span class="' . $clases . ' precio-oferta-valor"><span class="sr-only">Ahora </span>' . $precio . '</span></span>';
}

/** Insignia "-20 %" para las fotos de los productos en oferta (vacia si no hay oferta). */
function insignia_oferta(array $fila): string {
    if (empty($fila['OFERTA_PCT'])) return '';
    return '<span class="insignia-oferta px-2 py-1 rounded text-xs font-extrabold uppercase">-' . (int)$fila['OFERTA_PCT'] . ' %</span>';
}

/**
 * Texto corto de tallas y colores para las tarjetas del catalogo, en palabras del cliente. Antes salian los valores
 * internos tal cual: "Talla TALLA ÚNICA · Color Predefinido" o "Color Personalizado".
 */
function texto_tallas_colores(string $tallas, int $n_colores, string $colores): string {
    $lista = array_values(array_filter(array_map('trim', explode(',', $tallas)), 'strlen'));
    if (count($lista) === 1 && mb_strtoupper($lista[0]) === 'TALLA ÚNICA') {
        $t = 'Talla única';
    } else {
        $t = (count($lista) === 1 ? 'Talla ' : 'Tallas ') . implode(', ', $lista);
    }
    if ($n_colores > 1) {
        $c = $n_colores . ' colores';
    } elseif ($colores === 'Predefinido') {
        $c = 'Color único';
    } elseif ($colores === 'Personalizado') {
        $c = 'Color a tu elección';
    } else {
        $c = 'Color ' . mb_strtolower($colores);
    }
    return $t . ' · ' . $c;
}
