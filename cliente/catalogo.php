<?php
$page_title = "Catálogo";
$active_page = "catalogo";
require_once __DIR__ . "/includes/header.php";
require_once __DIR__ . "/includes/helpers.php";
mostrar_flash_cliente(); // aviso del controlador (agregar al pedido, stock, validacion)

$categorias = $conexion->query("SELECT ID, NOMBRE FROM categoria WHERE ACTIVA = 1 ORDER BY NOMBRE")->fetch_all(MYSQLI_ASSOC);

// Todos los colores y tallas del catálogo (tablas "colores" y "tamaños"), para que el
// filtro los muestre TODOS aunque, por ahora, ningún producto use esa combinación.
// "Predefinido" no es un color que el cliente busque: marca los productos que vienen en un solo color de fabrica.
$todos_los_colores = $conexion->query("SELECT ID, NOMBRE, CODIGO_HEX FROM colores WHERE NOMBRE <> 'Predefinido' ORDER BY ID")->fetch_all(MYSQLI_ASSOC);

$filtro_cat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$filtro_color = isset($_GET['color']) ? (int)$_GET['color'] : 0;
$filtro_talla = isset($_GET['talla']) ? (int)$_GET['talla'] : 0;
$buscar = trim($_GET['q'] ?? '');
$solo_ofertas = !empty($_GET['ofertas']); // ?ofertas=1: solo productos con descuento vigente

// Ordenamiento, contra una lista blanca de columnas validas (nunca se
// concatena directamente lo que venga en ?orden= a la consulta SQL).
$ORDENES_VALIDOS = [
    'relevancia'  => 'c.NOMBRE ASC, p.NOMBRE ASC',
    'nombre_asc'  => 'p.NOMBRE ASC',
    'nombre_desc' => 'p.NOMBRE DESC',
    'precio_asc'  => 'PRECIO ASC',   // el precio que se cobra hoy (con oferta si la hay)
    'precio_desc' => 'PRECIO DESC',
    'descuento'   => 'OFERTA_PCT DESC, p.NOMBRE ASC',
];
$orden = $_GET['orden'] ?? 'relevancia';
if (!isset($ORDENES_VALIDOS[$orden])) { $orden = 'relevancia'; }

// Paginacion
$POR_PAGINA = 12;
$pagina = max(1, (int)($_GET['pagina'] ?? 1));

// Las tallas dependen de la categoría (letras para ropa, números para calzado, etc.).
// Si hay categoría elegida se listan las suyas; si no, se listan todas sin repetir el
// mismo texto (p. ej. "M" no debe salir duplicado si dos categorías lo comparten).
if ($filtro_cat > 0) {
    $stmtTallas = $conexion->prepare("SELECT ID, TAMAÑOS FROM tamaños WHERE ID_CATEGORIA = ? ORDER BY ID");
    $stmtTallas->bind_param("i", $filtro_cat);
    $stmtTallas->execute();
    $tallas_filtro = $stmtTallas->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $tallas_filtro = $conexion->query("SELECT MIN(ID) AS ID, TAMAÑOS FROM tamaños GROUP BY TAMAÑOS ORDER BY MIN(ID)")->fetch_all(MYSQLI_ASSOC);
}

function query_catalogo(array $cambios) {
    $actual = $_GET;
    foreach ($cambios as $k => $v) {
        if ($v === null || $v === 0 || $v === '') { unset($actual[$k]); } else { $actual[$k] = $v; }
    }
    return 'catalogo.php' . (count($actual) ? '?' . http_build_query($actual) : '');
}

$where = "WHERE p.PRODUCTO_ACTIVO = 1";
$params = [];
$tipos = "";
if ($filtro_cat > 0) { $where .= " AND p.ID_CATEGORIA = ?"; $params[] = $filtro_cat; $tipos .= "i"; }
if ($filtro_color > 0) { $where .= " AND p.ID_COLOR = ?"; $params[] = $filtro_color; $tipos .= "i"; }
if ($filtro_talla > 0) { $where .= " AND p.ID_TAMAÑOS = ?"; $params[] = $filtro_talla; $tipos .= "i"; }
if ($solo_ofertas) { $where .= " AND o.ID IS NOT NULL"; }
if ($buscar !== '') {
    $where .= " AND (p.NOMBRE LIKE ? OR m.NOMBRE LIKE ?)";
    $like = '%' . $buscar . '%';
    $params[] = $like; $params[] = $like; $tipos .= "ss";
}

$sqlBase = "FROM productos p
        JOIN categoria c ON p.ID_CATEGORIA = c.ID
        JOIN marcas m ON p.ID_MARCA = m.ID
        JOIN colores co ON p.ID_COLOR = co.ID
        JOIN tamaños t ON p.ID_TAMAÑOS = t.ID
        " . oferta_sql_join() . "
        $where";

// Una tarjeta por producto, no por variante: las filas (tallas/colores) con el mismo nombre y marca se agrupan.
// La tarjeta lleva a la primera variante que cumple los filtros y suma el stock de todas.
$stmtTotal = $conexion->prepare("SELECT COUNT(*) AS N FROM (SELECT 1 $sqlBase GROUP BY p.NOMBRE, p.ID_MARCA) g");
if ($params) { $stmtTotal->bind_param($tipos, ...$params); }
$stmtTotal->execute();
$total_productos = (int)$stmtTotal->get_result()->fetch_assoc()['N'];
$total_paginas = max(1, (int)ceil($total_productos / $POR_PAGINA));
$pagina = min($pagina, $total_paginas);
$offset = ($pagina - 1) * $POR_PAGINA;

$sql = "SELECT p.ID, p.NOMBRE, p.DESCRIPCION, " . oferta_sql_columnas() . ", g.STOCK_ACTUAL, p.PERMITE_PERSONALIZAR, p.IMAGEN_URL,
               c.NOMBRE AS CATEGORIA, m.NOMBRE AS MARCA, g.COLORES, g.N_COLORES, g.TALLAS
        FROM (SELECT MIN(p.ID) AS ID_REP, SUM(p.STOCK_ACTUAL) AS STOCK_ACTUAL, COUNT(DISTINCT p.ID_COLOR) AS N_COLORES,
                     GROUP_CONCAT(DISTINCT co.NOMBRE ORDER BY co.ID SEPARATOR ', ') AS COLORES,
                     GROUP_CONCAT(DISTINCT t.TAMAÑOS ORDER BY t.ID SEPARATOR ', ') AS TALLAS
              $sqlBase GROUP BY p.NOMBRE, p.ID_MARCA) g
        JOIN productos p ON p.ID = g.ID_REP
        JOIN categoria c ON p.ID_CATEGORIA = c.ID
        JOIN marcas m ON p.ID_MARCA = m.ID
        " . oferta_sql_join() . "
        ORDER BY {$ORDENES_VALIDOS[$orden]}
        LIMIT ? OFFSET ?";
$paramsPag = array_merge($params, [$POR_PAGINA, $offset]);
$tiposPag = $tipos . "ii";
$stmt = $conexion->prepare($sql);
$stmt->bind_param($tiposPag, ...$paramsPag);
$stmt->execute();
$productos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
// $hay_ofertas viene de includes/header.php: el boton "Ver solo ofertas" solo aparece si hay alguna vigente.
?>

<!-- El menu ya marca "Catalogo": el titulo no se muestra, pero queda para lectores de pantalla y buscadores. -->
<h1 class="sr-only">Catálogo</h1>

<!-- Buscador + orden -->
<section class="max-w-7xl mx-auto px-4 md:px-8 pt-8 mb-6">
    <form method="GET" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-center">
        <div class="relative w-full sm:max-w-2xl">
            <span class="material-symbols-outlined absolute left-4 top-1/2 transform -translate-y-1/2 text-outline">search</span>
            <input type="text" name="q" value="<?php echo htmlspecialchars($buscar); ?>"
                   class="w-full pl-12 pr-4 py-3 bg-surface-container-lowest border border-outline-variant rounded-full text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors"
                   placeholder="Buscar productos o marcas..." maxlength="100">
        </div>
        <select name="orden" aria-label="Ordenar por" onchange="this.form.submit()"
                class="w-full sm:w-auto px-4 py-3 bg-surface-container-lowest border border-outline-variant rounded-full text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors">
            <option value="relevancia" <?php echo $orden === 'relevancia' ? 'selected' : ''; ?>>Más relevantes</option>
            <option value="nombre_asc" <?php echo $orden === 'nombre_asc' ? 'selected' : ''; ?>>Nombre (A-Z)</option>
            <option value="nombre_desc" <?php echo $orden === 'nombre_desc' ? 'selected' : ''; ?>>Nombre (Z-A)</option>
            <option value="precio_asc" <?php echo $orden === 'precio_asc' ? 'selected' : ''; ?>>Precio: menor a mayor</option>
            <option value="precio_desc" <?php echo $orden === 'precio_desc' ? 'selected' : ''; ?>>Precio: mayor a menor</option>
            <option value="descuento" <?php echo $orden === 'descuento' ? 'selected' : ''; ?>>Mayor descuento</option>
        </select>
        <?php if ($filtro_cat > 0): ?><input type="hidden" name="cat" value="<?php echo $filtro_cat; ?>"><?php endif; ?>
        <?php if ($filtro_color > 0): ?><input type="hidden" name="color" value="<?php echo $filtro_color; ?>"><?php endif; ?>
        <?php if ($filtro_talla > 0): ?><input type="hidden" name="talla" value="<?php echo $filtro_talla; ?>"><?php endif; ?>
        <?php if ($solo_ofertas): ?><input type="hidden" name="ofertas" value="1"><?php endif; ?>
    </form>
    <?php if ($hay_ofertas || $solo_ofertas): ?>
    <div class="flex justify-center mt-4">
        <a href="<?php echo query_catalogo(['ofertas' => $solo_ofertas ? null : 1, 'pagina' => null]); ?>"
           class="chip-ofertas inline-flex items-center gap-2 px-4 py-2 rounded-full font-bold text-sm border-2 transition-colors <?php echo $solo_ofertas ? 'activo' : ''; ?>"
           <?php echo $solo_ofertas ? 'aria-pressed="true"' : 'aria-pressed="false"'; ?>>
            <span class="material-symbols-outlined text-lg" aria-hidden="true">sell</span>
            <?php echo $solo_ofertas ? 'Viendo solo ofertas · quitar' : 'Ver solo ofertas'; ?>
        </a>
    </div>
    <?php endif; ?>
</section>

<?php $filtros_activos = ($filtro_cat ? 1 : 0) + ($filtro_color ? 1 : 0) + ($filtro_talla ? 1 : 0) + ($solo_ofertas ? 1 : 0); ?>
<!-- En celular los filtros (mas de 40 botones) se pliegan tras "Filtrar" para que los productos se vean de una vez. -->
<div class="max-w-7xl mx-auto px-4 mb-6 md:hidden">
    <button type="button" id="btnFiltros" aria-expanded="false" aria-controls="filtrosCatalogo"
            class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-lowest text-on-surface font-bold text-sm">
        <span class="flex items-center gap-2"><span class="material-symbols-outlined text-xl" aria-hidden="true">tune</span>Filtrar
            <?php if ($filtros_activos): ?><span class="bg-primary text-on-primary text-xs rounded-full px-2 py-0.5"><?php echo $filtros_activos; ?> <?php echo $filtros_activos === 1 ? 'activo' : 'activos'; ?></span><?php endif; ?></span>
        <span class="material-symbols-outlined transition-transform" aria-hidden="true" id="iconoFiltros">expand_more</span>
    </button>
</div>
<div id="filtrosCatalogo" class="hidden md:block">
<!-- Filtro por categoría -->
<section class="max-w-7xl mx-auto px-4 md:px-8 mb-4">
    <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-2 text-center">Categoría</p>
    <div class="flex flex-wrap justify-center gap-2">
        <a href="<?php echo query_catalogo(['cat' => null, 'pagina' => null]); ?>"
           class="px-4 py-2 rounded-full font-bold text-sm transition-colors <?php echo $filtro_cat === 0 ? 'bg-primary-container text-on-primary-container' : 'bg-surface-container text-on-surface-variant border border-outline-variant hover:bg-surface-variant'; ?>">
            Todos
        </a>
        <?php foreach ($categorias as $cat): ?>
            <a href="<?php echo query_catalogo(['cat' => $cat['ID'], 'talla' => null, 'pagina' => null]); ?>"
               class="px-4 py-2 rounded-full font-bold text-sm transition-colors <?php echo $filtro_cat === (int)$cat['ID'] ? 'bg-primary-container text-on-primary-container' : 'bg-surface-container text-on-surface-variant border border-outline-variant hover:bg-surface-variant'; ?>">
                <?php echo htmlspecialchars(mb_strtoupper(mb_substr($cat['NOMBRE'], 0, 1)) . mb_substr($cat['NOMBRE'], 1)); // "mixta" -> "Mixta" ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Filtro por color: se muestran TODOS los colores del catálogo, aunque hoy ningún
     producto los tenga cargados; simplemente ese filtro no devolverá resultados. -->
<section class="max-w-7xl mx-auto px-4 md:px-8 mb-4">
    <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-2 text-center">Color</p>
    <div class="flex flex-wrap justify-center gap-2">
        <?php foreach ($todos_los_colores as $c): $activo = $filtro_color === (int)$c['ID']; ?>
            <a href="<?php echo query_catalogo(['color' => $activo ? null : $c['ID'], 'pagina' => null]); ?>" title="<?php echo htmlspecialchars($c['NOMBRE']); ?>"
               class="flex items-center gap-2 pl-1.5 pr-3 py-1.5 rounded-full border-2 transition-colors <?php echo $activo ? 'border-primary bg-primary-container/20' : 'border-outline-variant bg-surface-container-lowest hover:border-outline'; ?>">
                <span class="w-5 h-5 rounded-full border border-outline-variant flex-shrink-0" style="<?php echo hex_valido($c['CODIGO_HEX']) ? 'background-color:' . htmlspecialchars($c['CODIGO_HEX']) . ';' : estilo_swatch_color($c['CODIGO_HEX']); ?>"></span>
                <span class="text-xs font-bold text-on-surface"><?php echo htmlspecialchars($c['NOMBRE']); ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- Filtro por talla: solo las de la categoría elegida. Sin categoría se mostraban ~40 botones mezclando tallas de
     ropa (XS...XXL) y de calzado (34...41): ahora se pide elegir la categoría primero. -->
<section class="max-w-7xl mx-auto px-4 md:px-8 mb-8">
    <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-2 text-center">Talla</p>
    <?php if ($filtro_cat <= 0 && $filtro_talla <= 0): ?>
    <p class="text-sm text-on-surface-variant text-center">Elige una categoría para filtrar por talla.</p>
    <?php else: ?>
    <div class="flex flex-wrap justify-center gap-2">
        <?php foreach ($tallas_filtro as $t): $activo = $filtro_talla === (int)$t['ID']; ?>
            <a href="<?php echo query_catalogo(['talla' => $activo ? null : $t['ID'], 'pagina' => null]); ?>"
               class="px-4 py-1.5 rounded-full font-bold text-xs transition-colors <?php echo $activo ? 'bg-primary-container text-on-primary-container' : 'bg-surface-container text-on-surface-variant border border-outline-variant hover:bg-surface-variant'; ?>">
                <?php echo htmlspecialchars($t['TAMAÑOS']); ?>
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</section>

</div>
<script>
document.getElementById('btnFiltros').addEventListener('click', function () {
    var abierto = this.getAttribute('aria-expanded') === 'true';
    this.setAttribute('aria-expanded', String(!abierto));
    document.getElementById('filtrosCatalogo').classList.toggle('hidden', abierto);
    document.getElementById('iconoFiltros').style.transform = abierto ? '' : 'rotate(180deg)';
});
</script>

<!-- Grid de productos -->
<section class="max-w-7xl mx-auto px-4 md:px-8 pb-20">
    <?php if (count($productos) === 0): ?>
        <div class="text-center py-16">
            <span class="material-symbols-outlined text-5xl text-outline mb-4" data-icon="search_off">search_off</span>
            <p class="text-on-surface-variant mb-4">No encontramos productos con esos filtros.</p>
            <?php if ($filtro_cat || $filtro_color || $filtro_talla || $solo_ofertas || $buscar !== ''): ?>
                <a href="catalogo.php" class="inline-block text-primary font-bold text-sm hover:underline">Quitar todos los filtros</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php foreach ($productos as $p): [$etiqueta, $clase_badge] = badge_stock((int)$p['STOCK_ACTUAL']); ?>
            <article onclick="window.location='producto.php?id=<?php echo (int)$p['ID']; ?>'"
                     class="bg-surface-container-lowest border border-outline-variant rounded-xl overflow-hidden flex flex-col group hover:border-primary transition-colors duration-300 relative cursor-pointer">
                <div class="absolute top-3 left-3 z-10 flex flex-col gap-1 items-start">
                    <?php echo insignia_oferta($p); ?>
                    <span class="<?php echo $clase_badge; ?> px-2 py-1 rounded text-xs font-bold uppercase"><?php echo $etiqueta; ?></span>
                    <?php if ($p['PERMITE_PERSONALIZAR']): ?>
                        <span class="bg-inverse-surface text-inverse-on-surface px-2 py-1 rounded text-xs font-bold uppercase">Personalizable</span>
                    <?php endif; ?>
                </div>
                <a href="producto.php?id=<?php echo (int)$p['ID']; ?>" class="aspect-square <?php echo empty($p['IMAGEN_URL']) ? 'bg-gradient-to-br ' . fondo_producto((int)$p['ID']) . ' p-4' : 'bg-[#fff]'; ?> relative overflow-hidden flex items-center justify-center">
                    <?php if (!empty($p['IMAGEN_URL'])): ?>
                        <?php echo producto_imagen_html($p['IMAGEN_URL'], $ruta_raiz, $p['CATEGORIA'], $p['NOMBRE'], (int)$p['ID'], 'w-full h-full object-contain p-3 group-hover:scale-105 transition-transform duration-500'); ?>
                    <?php else: ?>
                        <span class="material-symbols-outlined text-7xl text-primary/70 group-hover:scale-110 transition-transform duration-500" data-icon="<?php echo icono_producto($p['CATEGORIA'], $p['NOMBRE']); ?>"><?php echo icono_producto($p['CATEGORIA'], $p['NOMBRE']); ?></span>
                    <?php endif; ?>
                </a>
                <div class="p-4 flex flex-col flex-grow gap-2">
                    <p class="text-xs text-outline uppercase tracking-widest"><?php echo htmlspecialchars($p['MARCA']); ?> · <?php echo htmlspecialchars($p['CATEGORIA']); ?></p>
                    <h2 class="font-bold text-lg text-on-surface leading-tight">
                        <a href="producto.php?id=<?php echo (int)$p['ID']; ?>" class="hover:text-primary transition-colors"><?php echo htmlspecialchars($p['NOMBRE']); ?></a>
                    </h2>
                    <p class="text-sm text-on-surface-variant line-clamp-2"><?php echo htmlspecialchars($p['DESCRIPCION'] ?? ''); ?></p>
                    <p class="text-xs text-on-surface-variant line-clamp-1"><?php echo htmlspecialchars(texto_tallas_colores($p['TALLAS'], (int)$p['N_COLORES'], (string)$p['COLORES'])); ?></p>
                    <div class="mt-auto pt-3 flex items-center justify-between border-t border-surface-container-highest">
                        <?php echo precio_html($p); ?>
                        <a href="producto.php?id=<?php echo (int)$p['ID']; ?>" aria-label="Ver detalle" class="bg-primary text-on-primary p-2 rounded-full hover:bg-surface-tint transition-colors">
                            <span class="material-symbols-outlined text-base" data-icon="arrow_forward">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Paginación -->
    <?php if ($total_paginas > 1): ?>
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3 mt-8 text-sm text-on-surface-variant">
        <span><?php echo $total_productos; ?> producto<?php echo $total_productos === 1 ? '' : 's'; ?> · página <?php echo $pagina; ?> de <?php echo $total_paginas; ?></span>
        <div class="flex flex-wrap justify-center gap-2">
            <?php if ($pagina <= 1): ?><span aria-disabled="true" class="px-3 py-1.5 rounded-lg border border-outline-variant opacity-40 cursor-not-allowed">‹ Anterior</span><?php else: ?><a href="<?php echo query_catalogo(['pagina' => max(1, $pagina - 1)]); ?>" class="px-3 py-1.5 rounded-lg border border-outline-variant hover:bg-surface-container-high">‹ Anterior</a><?php endif; ?>
            <?php for ($i = max(1, $pagina - 2); $i <= min($total_paginas, $pagina + 2); $i++): ?>
                <a href="<?php echo query_catalogo(['pagina' => $i]); ?>"
                   class="px-3 py-1.5 rounded-lg border <?php echo $i === $pagina ? 'bg-primary text-on-primary border-primary' : 'border-outline-variant hover:bg-surface-container-high'; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
            <?php if ($pagina >= $total_paginas): ?><span aria-disabled="true" class="px-3 py-1.5 rounded-lg border border-outline-variant opacity-40 cursor-not-allowed">Siguiente ›</span><?php else: ?><a href="<?php echo query_catalogo(['pagina' => min($total_paginas, $pagina + 1)]); ?>" class="px-3 py-1.5 rounded-lg border border-outline-variant hover:bg-surface-container-high">Siguiente ›</a><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
