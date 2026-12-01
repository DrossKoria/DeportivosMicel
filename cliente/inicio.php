<?php
$page_title = "Inicio";
$active_page = "inicio";
require_once __DIR__ . "/includes/header.php";
require_once __DIR__ . "/includes/helpers.php";

$destacados = $conexion->query(
    // Los 4 productos mas nuevos (uno por producto aunque venga en varias tallas/colores; stock sumado).
    "SELECT p.ID, p.NOMBRE, " . oferta_sql_columnas() . ", g.STOCK_ACTUAL, p.PERMITE_PERSONALIZAR, p.IMAGEN_URL,
            c.NOMBRE AS CATEGORIA, m.NOMBRE AS MARCA
     FROM (SELECT MIN(ID) AS ID_REP, MAX(ID) AS ULTIMO, SUM(STOCK_ACTUAL) AS STOCK_ACTUAL
           FROM productos WHERE PRODUCTO_ACTIVO = 1 GROUP BY NOMBRE, ID_MARCA) g
     JOIN productos p ON p.ID = g.ID_REP
     JOIN categoria c ON p.ID_CATEGORIA = c.ID
     JOIN marcas m ON p.ID_MARCA = m.ID
     " . oferta_sql_join() . "
     ORDER BY g.ULTIMO DESC
     LIMIT 4"
)->fetch_all(MYSQLI_ASSOC);

// Productos con descuento vigente (los de mayor descuento primero), para la seccion "En oferta".
$en_oferta = $conexion->query(
    "SELECT p.ID, p.NOMBRE, " . oferta_sql_columnas() . ", g.STOCK_ACTUAL, p.PERMITE_PERSONALIZAR, p.IMAGEN_URL,
            c.NOMBRE AS CATEGORIA, m.NOMBRE AS MARCA
     FROM (SELECT MIN(ID) AS ID_REP, SUM(STOCK_ACTUAL) AS STOCK_ACTUAL
           FROM productos WHERE PRODUCTO_ACTIVO = 1 GROUP BY NOMBRE, ID_MARCA) g
     JOIN productos p ON p.ID = g.ID_REP
     JOIN categoria c ON p.ID_CATEGORIA = c.ID
     JOIN marcas m ON p.ID_MARCA = m.ID
     JOIN ofertas o ON o.NOMBRE = p.NOMBRE AND o.ID_MARCA = p.ID_MARCA AND o.INICIO <= NOW() AND o.FIN > NOW()
     ORDER BY o.PORCENTAJE DESC, g.STOCK_ACTUAL DESC
     LIMIT 4"
)->fetch_all(MYSQLI_ASSOC);

// Banner de temporada: fotos reales de la tienda (primero las que estan en oferta, luego las mas nuevas), sin repetir.
$hero_productos = [];
if ($temporada) {
    foreach (array_merge($en_oferta, $destacados) as $p) {
        if (!empty($p['IMAGEN_URL']) && !isset($hero_productos[$p['ID']])) $hero_productos[$p['ID']] = $p;
    }
    $hero_productos = array_slice(array_values($hero_productos), 0, 3);
}
// Particulas animadas del banner (nieve, confeti, corazones...). Posiciones fijas por semilla: la pagina no "salta" al recargar.
$particulas = '';
if ($temporada) {
    mt_srand(2026);
    for ($i = 0; $i < 22; $i++) {
        $particulas .= sprintf('<span class="particula" style="--x:%d%%;--dur:%.1fs;--ret:-%.1fs;--tam:%.2f;--giro:%ddeg"></span>',
            mt_rand(0, 100), mt_rand(70, 160) / 10, mt_rand(0, 150) / 10, mt_rand(60, 140) / 100, mt_rand(-180, 180));
    }
    mt_srand();
}

/** Tarjeta de producto de inicio (la usan "En oferta" y "Recien llegados"). */
function tarjeta_inicio(array $p, string $ruta_raiz): void {
    [$etiqueta, $clase_badge] = badge_stock((int)$p['STOCK_ACTUAL']); ?>
    <a href="producto.php?id=<?php echo (int)$p['ID']; ?>" class="glass-card rounded-xl p-4 flex flex-col group hover:border-primary/50 transition-all duration-300 hover:-translate-y-1">
        <div class="relative w-full h-48 <?php echo empty($p['IMAGEN_URL']) ? 'bg-gradient-to-br ' . fondo_producto((int)$p['ID']) : 'bg-[#fff]'; ?> rounded-lg mb-4 overflow-hidden flex items-center justify-center">
            <?php if (!empty($p['IMAGEN_URL'])): ?>
                <?php echo producto_imagen_html($p['IMAGEN_URL'], $ruta_raiz, $p['CATEGORIA'], $p['NOMBRE'], (int)$p['ID'], 'w-full h-full object-contain p-2'); ?>
            <?php else: ?>
                <span class="material-symbols-outlined text-6xl text-primary/70" data-icon="<?php echo icono_producto($p['CATEGORIA'], $p['NOMBRE']); ?>"><?php echo icono_producto($p['CATEGORIA'], $p['NOMBRE']); ?></span>
            <?php endif; ?>
            <div class="absolute top-2 left-2"><?php echo insignia_oferta($p); ?></div>
            <div class="absolute top-2 right-2 <?php echo $clase_badge; ?> text-xs font-bold px-2 py-1 rounded uppercase"><?php echo $etiqueta; ?></div>
        </div>
        <div class="flex flex-col flex-grow">
            <p class="text-xs text-outline uppercase tracking-widest mb-1"><?php echo htmlspecialchars($p['MARCA']); ?></p>
            <h3 class="text-lg font-bold text-on-surface mb-2 leading-tight group-hover:text-primary transition-colors"><?php echo htmlspecialchars($p['NOMBRE']); ?></h3>
            <div class="mt-auto flex justify-between items-center">
                <?php echo precio_html($p, 'text-xl font-bold text-on-surface'); ?>
                <span class="w-8 h-8 rounded-full bg-surface-variant flex items-center justify-center group-hover:bg-primary group-hover:text-white transition-colors">
                    <span class="material-symbols-outlined text-sm" data-icon="arrow_forward">arrow_forward</span>
                </span>
            </div>
        </div>
    </a>
<?php }
?>

<!-- Hero -->
<?php $con_escena = $temporada && !$temporada['foto'] && is_file(__DIR__ . '/includes/escenas/' . $temporada['clave'] . '.svg'); ?>
<section class="hero-inicio<?php echo $con_escena ? ' con-escena' : ''; ?><?php echo !empty($temporada['sin_ofertas_activas']) ? ' sin-ofertas' : ''; ?> relative w-full min-h-[70vh] flex items-center overflow-hidden bg-[#0b1120]">
    <!-- 1. A la imagen le damos z-10 y aseguramos que esté visible -->
    <?php if ($temporada && $temporada['foto']): // foto que subio el administrador para esta temporada ?>
    <img src="<?php echo htmlspecialchars('../' . $temporada['foto']); ?>" alt="" fetchpriority="high" class="hero-foto-temporada absolute inset-0 w-full h-full object-cover z-10">
    <?php elseif ($con_escena): // ilustracion de la temporada (cliente/includes/escenas/, SVG animado con CSS) ?>
    <div class="hero-escena absolute inset-0 z-10"><?php echo file_get_contents(__DIR__ . '/includes/escenas/' . $temporada['clave'] . '.svg'); ?></div>
    <?php else: ?>
    <img src="../img/malla_retro.jpeg" alt="" fetchpriority="high" class="absolute inset-0 w-full h-full object-cover opacity-50 z-10">
    <?php endif; ?>
    
    <!-- 2. El degradado pasa a un z-20 para quedar ENCIMA de la imagen y oscurecerla con estilo -->
    <div class="hero-velo absolute inset-0 bg-gradient-to-br from-[#0b1120]/90 via-[#111827]/80 to-[#0b1120]/90 z-20"></div>
    <?php if ($temporada): ?><div class="hero-adorno absolute inset-0 z-30 pointer-events-none overflow-hidden" aria-hidden="true"><?php echo $particulas; ?></div><?php endif; ?>
    
    <!-- 4. Tu contenido principal con z-40 para que esté siempre al frente -->
    <div class="container mx-auto px-4 md:px-8 max-w-7xl relative z-40 py-16">
        <div class="flex flex-col gap-6 max-w-2xl">
            <?php // La etiqueta solo va si dice algo distinto del titulo (en Black Friday repetia "BLACK FRIDAY" dos veces seguidas).
            if ($temporada && mb_strtolower($temporada['nombre']) !== mb_strtolower(implode(' ', $temporada['titulo']))): ?>
            <p class="hero-temporada-etiqueta inline-flex self-start items-center gap-2 text-xs font-extrabold uppercase tracking-[0.2em] px-3 py-1 rounded-full">
                <span class="material-symbols-outlined text-base" aria-hidden="true"><?php echo $temporada['icono']; ?></span><?php echo htmlspecialchars($temporada['nombre']); ?>
            </p>
            <?php endif; ?>
            <h1 class="titulo-hero text-4xl md:text-[56px] leading-tight font-extrabold tracking-tighter text-white">
                <?php echo $temporada ? htmlspecialchars($temporada['titulo'][0]) : 'RINDE AL'; ?> <br>
                <span class="text-primary-fixed kinetic-accent inline-block"><?php echo $temporada ? htmlspecialchars($temporada['titulo'][1]) : 'MÁXIMO'; ?></span>
            </h1>
            <p class="text-lg text-white/80 max-w-md">
                <?php if ($nombre_sesion !== ''): ?><strong class="font-semibold text-white">Hola, <?php echo htmlspecialchars(explode(' ', trim($nombre_sesion))[0]); ?>.</strong> <?php endif; ?><?php echo $temporada ? htmlspecialchars($temporada['subtitulo']) : 'Equipamiento deportivo de alto rendimiento, personalizable y con envío rastreable en todo el país.'; ?>
            </p>
            <div class="flex flex-col sm:flex-row gap-4 mt-4">
                <a href="<?php echo count($en_oferta) ? 'catalogo.php?ofertas=1' : 'catalogo.php'; ?>" class="boton-hero bg-primary-fixed text-[#0b1120] px-8 py-4 rounded font-bold uppercase tracking-wider hover:bg-white transition-colors duration-300 text-center">
                    <?php echo count($en_oferta) ? 'Ver ofertas' : 'Ver catálogo'; ?>
                </a>
                <a href="../rastreo.php" class="border-2 border-white/30 text-white px-8 py-4 rounded font-bold uppercase tracking-wider hover:border-primary-fixed hover:text-primary-fixed transition-colors duration-300 text-center">
                    Rastrear mi pedido
                </a>
            </div>
        </div>
        <?php if ($hero_productos): ?>
        <!-- Collage con fotos reales de productos de la tienda (en pantallas grandes) -->
        <div class="hero-collage" aria-label="Productos destacados de la temporada">
            <?php foreach ($hero_productos as $i => $p): ?>
            <a href="producto.php?id=<?php echo (int)$p['ID']; ?>" class="hc hc-<?php echo $i + 1; ?>">
                <span class="hc-foto"><?php echo producto_imagen_html($p['IMAGEN_URL'], $ruta_raiz, $p['CATEGORIA'], $p['NOMBRE'], (int)$p['ID'], 'w-full h-full object-contain'); ?></span>
                <?php echo insignia_oferta($p); ?>
                <span class="hc-nombre"><?php echo htmlspecialchars($p['NOMBRE']); ?></span>
                <span class="hc-precio<?php echo !empty($p['OFERTA_PCT']) ? ' hc-precio-oferta' : ''; ?>">$<?php echo number_format((float)$p['PRECIO'], 0, ',', '.'); ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Accesos rápidos -->
<section class="py-10 bg-surface-container-lowest border-b border-surface-variant">
    <div class="container mx-auto px-4 md:px-8 max-w-7xl grid grid-cols-2 md:grid-cols-4 gap-4">
        <a href="catalogo.php" class="glass-card rounded-xl p-4 flex flex-col items-center gap-2 text-center hover:border-primary/60 transition-colors">
            <span class="material-symbols-outlined text-primary text-3xl" data-icon="inventory_2">inventory_2</span>
            <span class="text-sm font-bold text-on-surface">Catálogo</span>
        </a>
        <a href="../pedidos.php" class="glass-card rounded-xl p-4 flex flex-col items-center gap-2 text-center hover:border-primary/60 transition-colors">
            <span class="material-symbols-outlined text-primary text-3xl" data-icon="dashboard_customize">dashboard_customize</span>
            <span class="text-sm font-bold text-on-surface">Personalizar y pedir</span>
        </a>
        <a href="../rastreo.php" class="glass-card rounded-xl p-4 flex flex-col items-center gap-2 text-center hover:border-primary/60 transition-colors">
            <span class="material-symbols-outlined text-primary text-3xl" data-icon="local_shipping">local_shipping</span>
            <span class="text-sm font-bold text-on-surface">Rastreo</span>
        </a>
        <a href="soporte.php" class="glass-card rounded-xl p-4 flex flex-col items-center gap-2 text-center hover:border-primary/60 transition-colors">
            <span class="material-symbols-outlined text-primary text-3xl" data-icon="contact_support">contact_support</span>
            <span class="text-sm font-bold text-on-surface">Soporte</span>
        </a>
    </div>
</section>

<?php if (count($en_oferta)): ?>
<!-- En oferta: solo aparece si hay descuentos vigentes -->
<section class="seccion-ofertas py-16 relative">
    <div class="container mx-auto px-4 md:px-8 max-w-7xl">
        <div class="flex justify-between items-end mb-10">
            <div>
                <h2 class="text-3xl font-bold text-on-surface mb-2"><?php echo $temporada ? 'Ofertas de ' . htmlspecialchars($temporada['nombre']) : 'En oferta'; ?></h2>
                <?php $seg_oferta = min(array_map(fn($p) => (int)$p['OFERTA_SEG'], $en_oferta)); ?>
                <p class="text-on-surface-variant text-base flex flex-wrap items-center gap-2">Descuentos por tiempo limitado ·
                    <span class="cuenta-atras" data-segundos="<?php echo $seg_oferta; ?>">la primera termina en <span class="cuenta-atras-caja">…</span></span></p>
            </div>
            <a class="hidden md:flex items-center gap-2 text-primary font-bold uppercase tracking-wider text-sm hover:text-primary-container transition-colors" href="catalogo.php?ofertas=1">
                Ver todas <span class="material-symbols-outlined" data-icon="arrow_forward">arrow_forward</span>
            </a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($en_oferta as $p) { tarjeta_inicio($p, $ruta_raiz); } ?>
        </div>
        <a class="md:hidden mt-6 flex justify-center items-center gap-2 text-primary font-bold uppercase tracking-wider text-sm" href="catalogo.php?ofertas=1">
            Ver todas las ofertas <span class="material-symbols-outlined" data-icon="arrow_forward">arrow_forward</span>
        </a>
    </div>
</section>
<?php endif; ?>

<!-- Destacados -->
<section class="py-20 bg-surface relative">
    <div class="container mx-auto px-4 md:px-8 max-w-7xl">
        <div class="flex justify-between items-end mb-10">
            <div>
                <h2 class="text-3xl font-bold text-on-surface mb-2">Recién llegados</h2>
                <p class="text-on-surface-variant text-base">Lo último en nuestro catálogo</p>
            </div>
            <a class="hidden md:flex items-center gap-2 text-primary font-bold uppercase tracking-wider text-sm hover:text-primary-container transition-colors" href="catalogo.php">
                Ver todo <span class="material-symbols-outlined" data-icon="arrow_forward">arrow_forward</span>
            </a>
        </div>

        <?php if (count($destacados) === 0): ?>
            <p class="text-on-surface-variant">Todavía no hay productos publicados en el catálogo.</p>
        <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($destacados as $p) { tarjeta_inicio($p, $ruta_raiz); } ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Filosofia de marca -->
<section class="py-20 bg-surface-container-lowest relative overflow-hidden border-t border-surface-variant">
    <div class="container mx-auto px-4 md:px-8 max-w-4xl relative z-10 text-center">
        <span class="material-symbols-outlined text-4xl text-primary mb-6" data-icon="speed">speed</span>
        <h2 class="text-3xl md:text-4xl font-extrabold text-on-surface mb-6 tracking-tighter uppercase">
            Rendimiento <span class="text-primary">sin límites</span>
        </h2>
        <p class="text-lg text-on-surface-variant leading-relaxed mb-12 max-w-2xl">
            En Deportivos MICEL fusionamos equipamiento de alto rendimiento con un proceso de compra simple: elige tu producto,
            personalízalo con tu estampado favorito y haz seguimiento a tu envío en tiempo real hasta que llegue a tu puerta.
        </p>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-left border-t border-surface-variant pt-12">
            <div class="p-6 bg-surface rounded-xl border border-outline-variant">
                <h3 class="font-bold text-on-surface mb-2 uppercase tracking-wide">Personalización</h3>
                <p class="text-on-surface-variant text-sm">Elige talla, color y estampado antes de confirmar tu pedido.</p>
            </div>
            <div class="p-6 bg-surface rounded-xl border border-outline-variant">
                <h3 class="font-bold text-on-surface mb-2 uppercase tracking-wide">Rastreo en tiempo real</h3>
                <p class="text-on-surface-variant text-sm">Consulta el estado de tu envío con tu número de guía cuando quieras.</p>
            </div>
            <div class="p-6 bg-surface rounded-xl border border-outline-variant">
                <h3 class="font-bold text-on-surface mb-2 uppercase tracking-wide">Pagos y comprobantes</h3>
                <p class="text-on-surface-variant text-sm">Revisa tus pagos y descarga el comprobante de cada compra.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
