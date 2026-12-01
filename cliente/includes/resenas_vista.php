<?php
// cliente/includes/resenas_vista.php
// Vista SOLO ESTÉTICA para clientes de la página raíz resenas.php. Reutiliza el
// mismo controlador (controlador/registrar_resena.php) y los mismos nombres de
// campo del formulario (id_producto, calificacion, comentario, btnregistrar_resena).
//
// Nota de honestidad: el mockup original mostraba métricas fabricadas que esta
// BD no guarda (badge "Compra Verificada", % de recomendación, calidad de
// materiales/comodidad/durabilidad, votos de "¿te fue útil?", ajuste de talla,
// título de reseña, subida de fotos). Esos elementos NO se incluyen porque
// serían datos inventados mostrados como si fueran reales. En su lugar se
// muestran el promedio y el desglose por estrellas calculados de verdad.

// Servida desde la raiz ('' / 'cliente/') o "envuelta" desde cliente/ ('../' / '')
$ruta_raiz = defined('MICEL_ENVUELTO') ? '../' : '';
$ruta_cliente = defined('MICEL_ENVUELTO') ? '' : 'cliente/';
$page_title = 'Reseñas';
$active_page = 'resenas';
require __DIR__ . '/header.php';
require_once __DIR__ . '/helpers.php';

// Si un invitado intento publicar una reseña sin sesion, controlador/registrar_resena.php
// dejo esta señal para abrir el mismo aviso de header.php al cargar la pagina.
$mostrar_aviso_login = !empty($_SESSION['mostrar_aviso_login']);
unset($_SESSION['mostrar_aviso_login']);

// --- Filtros desde la URL (todos con valores por defecto seguros) ---
$filtro_producto = (int)($_GET['producto'] ?? 0);
$orden = in_array($_GET['orden'] ?? '', ['recientes', 'mejor', 'peor'], true) ? $_GET['orden'] : 'recientes';
$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$por_pagina = 6;

$orden_sql = match ($orden) {
    'mejor' => 'r.CALIFICACION DESC, r.FECHA_DE_CREACION DESC',
    'peor' => 'r.CALIFICACION ASC, r.FECHA_DE_CREACION DESC',
    default => 'r.FECHA_DE_CREACION DESC',
};

$where = "r.VISIBLE = 1";
if ($filtro_producto > 0) {
    $where .= " AND r.ID_PRODUCTO = " . $filtro_producto;
}

// --- Estadísticas globales (no cambian con el filtro de producto) ---
$stats = $conexion->query("SELECT COUNT(*) AS N, AVG(CALIFICACION) AS PROMEDIO FROM `reseñas` WHERE VISIBLE = 1")->fetch_assoc();
$total_global = (int)$stats['N'];
$promedio_global = $stats['PROMEDIO'] ? round((float)$stats['PROMEDIO'], 1) : 0;

$desglose = array_fill(1, 5, 0);
foreach ($conexion->query("SELECT CALIFICACION, COUNT(*) AS N FROM `reseñas` WHERE VISIBLE = 1 GROUP BY CALIFICACION") as $fd) {
    $desglose[(int)$fd['CALIFICACION']] = (int)$fd['N'];
}

// --- Productos con más reseñas, para los chips de filtro rápido ---
$top_productos = $conexion->query(
    "SELECT p.ID, p.NOMBRE, COUNT(*) AS N
     FROM `reseñas` r JOIN productos p ON p.ID = r.ID_PRODUCTO
     WHERE r.VISIBLE = 1
     GROUP BY p.ID, p.NOMBRE
     ORDER BY N DESC, p.NOMBRE
     LIMIT 6"
)->fetch_all(MYSQLI_ASSOC);

// --- Total filtrado + paginación ---
$total_filtradas = (int)$conexion->query("SELECT COUNT(*) AS N FROM `reseñas` r WHERE $where")->fetch_assoc()['N'];
$total_paginas = max(1, (int)ceil($total_filtradas / $por_pagina));
$pagina = min($pagina, $total_paginas);
$offset = ($pagina - 1) * $por_pagina;

$resenas_pagina = $conexion->query(
    "SELECT r.ID, r.CALIFICACION, r.COMENTARIO, r.FECHA_DE_CREACION,
            p.ID AS ID_PRODUCTO, p.NOMBRE AS PRODUCTO, t.TAMAÑOS, co.NOMBRE AS COLOR,
            u.NOMBRE AS USUARIO, u.CIUDAD
     FROM `reseñas` r
     JOIN productos p ON p.ID = r.ID_PRODUCTO
     JOIN tamaños t ON p.ID_TAMAÑOS = t.ID
     JOIN colores co ON p.ID_COLOR = co.ID
     JOIN usuarios u ON u.ID = r.ID_USUARIO
     WHERE $where
     ORDER BY $orden_sql
     LIMIT $por_pagina OFFSET $offset"
)->fetch_all(MYSQLI_ASSOC);

function tiempo_relativo(string $fecha): string {
    $segundos = time() - strtotime($fecha);
    if ($segundos < 3600) return max(1, (int)round($segundos / 60)) . ' min';
    if ($segundos < 86400) return (int)round($segundos / 3600) . ' h';
    if ($segundos < 2592000) return (int)round($segundos / 86400) . ' días';
    return date('d/m/Y', strtotime($fecha));
}

function query_con(array $cambios) {
    $actual = $_GET;
    foreach ($cambios as $k => $v) {
        if ($v === null) { unset($actual[$k]); } else { $actual[$k] = $v; }
    }
    return 'resenas.php?' . http_build_query($actual);
}

$colores_avatar = ['bg-primary text-on-primary', 'bg-secondary text-on-secondary', 'bg-tertiary text-on-tertiary', 'bg-inverse-surface text-inverse-on-surface'];
?>

<?php /* Aviso del controlador (validacion o exito). Antes esta pagina NO lo mostraba: una reseña
         rechazada o publicada no daba ninguna señal al cliente. */ ?>
<?php if (!empty($flash)):
    $icono_flash = 'check_circle';
    if (strpos($flash['clase'], 'bg-error-container') !== false) $icono_flash = 'error';
    elseif (strpos($flash['clase'], 'bg-secondary-container') !== false) $icono_flash = 'warning';
?>
    <div id="avisoControlador" role="alert" class="max-w-3xl mx-auto mt-6 mx-4 <?php echo $flash['clase']; ?> rounded-xl shadow-sm px-4 py-3 text-sm flex items-center gap-2">
        <span class="material-symbols-outlined text-lg"><?php echo $icono_flash; ?></span>
        <?php echo htmlspecialchars($flash['texto']); ?>
    </div>
    <script>
    setTimeout(function() {
        var aviso = document.getElementById('avisoControlador');
        if (aviso) { aviso.style.transition = 'opacity .4s ease'; aviso.style.opacity = '0'; setTimeout(function(){ aviso.remove(); }, 400); }
    }, 6000);
    </script>
<?php endif; ?>

<section class="max-w-5xl mx-auto px-4 md:px-8 pt-14 pb-6 text-center">
    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-primary-container/30 text-on-primary-container text-xs font-bold uppercase tracking-wider mb-4">
        <span class="w-2 h-2 rounded-full bg-primary"></span>
        Comunidad MICEL
    </div>
    <h1 class="text-3xl md:text-4xl font-extrabold text-on-surface tracking-tight">RESEÑAS DE LA COMUNIDAD <span class="text-primary">MICEL</span></h1>
    <p class="text-on-surface-variant mt-3 max-w-2xl mx-auto">Opiniones reales de clientes sobre nuestro equipamiento e indumentaria deportiva.</p>
</section>

<!-- Resumen de calificación -->
<section class="max-w-6xl mx-auto px-4 md:px-8 mb-8">
    <div class="bg-surface-container-lowest border border-outline-variant rounded-2xl p-6 md:p-8">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
            <div class="lg:col-span-3 text-center lg:text-left lg:border-r border-outline-variant lg:pr-6">
                <span class="text-5xl font-black tracking-tighter text-on-surface"><?php echo number_format($promedio_global, 1); ?></span>
                <span class="text-xl font-bold text-outline">/5</span>
                <div class="flex justify-center lg:justify-start gap-0.5 my-2 text-secondary-container">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <span class="material-symbols-outlined <?php echo $i <= round($promedio_global) ? 'filled' : 'text-outline-variant opacity-50'; ?>" data-icon="star">star</span>
                    <?php endfor; ?>
                </div>
                <p class="text-sm font-bold text-on-surface"><?php echo number_format($total_global, 0, ',', '.'); ?> reseñas</p>
            </div>
            <div class="lg:col-span-6 space-y-2">
                <?php for ($estrella = 5; $estrella >= 1; $estrella--): $n = $desglose[$estrella]; $pct = $total_global > 0 ? round($n * 100 / $total_global) : 0; ?>
                    <div class="flex items-center gap-3 text-xs font-medium">
                        <span class="w-16 text-on-surface-variant flex-shrink-0"><?php echo $estrella; ?> estrella<?php echo $estrella > 1 ? 's' : ''; ?></span>
                        <div class="flex-1 bg-surface-container rounded-full h-2.5 overflow-hidden">
                            <div class="bg-primary h-2.5 rounded-full" style="width: <?php echo $pct; ?>%"></div>
                        </div>
                        <span class="w-16 text-right text-on-surface-variant flex-shrink-0"><?php echo $n; ?> (<?php echo $pct; ?>%)</span>
                    </div>
                <?php endfor; ?>
            </div>
            <div class="lg:col-span-3 bg-surface-container-low rounded-xl p-5 text-center">
                <p class="text-sm text-on-surface-variant mb-3">¿Ya compraste en MICEL?<br>Cuéntanos tu experiencia.</p>
                <a href="#dejar-opinion" class="inline-flex items-center justify-center gap-2 bg-primary text-on-primary font-bold text-sm py-2.5 px-5 rounded-lg hover:bg-surface-tint transition-colors">
                    <span class="material-symbols-outlined text-lg" data-icon="edit">edit</span>
                    Escribir una reseña
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Filtros y orden -->
<section class="max-w-6xl mx-auto px-4 md:px-8 mb-6">
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 pb-4 border-b border-outline-variant">
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?php echo query_con(['producto' => null, 'pagina' => null]); ?>"
               class="px-4 py-2 rounded-lg text-xs font-bold transition-colors <?php echo $filtro_producto === 0 ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-outline-variant text-on-surface-variant hover:border-outline'; ?>">
                Todas (<?php echo number_format($total_global, 0, ',', '.'); ?>)
            </a>
            <?php foreach ($top_productos as $tp): ?>
                <a href="<?php echo query_con(['producto' => $tp['ID'], 'pagina' => null]); ?>"
                   class="px-4 py-2 rounded-lg text-xs font-bold transition-colors <?php echo $filtro_producto === (int)$tp['ID'] ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-outline-variant text-on-surface-variant hover:border-outline'; ?>">
                    <?php echo htmlspecialchars($tp['NOMBRE']); ?> (<?php echo $tp['N']; ?>)
                </a>
            <?php endforeach; ?>
        </div>
        <form method="GET" class="flex items-center gap-2 text-xs text-on-surface-variant flex-shrink-0">
            <?php if ($filtro_producto > 0): ?><input type="hidden" name="producto" value="<?php echo $filtro_producto; ?>"><?php endif; ?>
            <span>Ordenar por:</span>
            <select name="orden" aria-label="Ordenar reseñas" onchange="this.form.submit()"
                    class="text-xs font-bold text-on-surface bg-white border border-outline-variant rounded-lg py-1.5 pl-3 pr-8 focus:ring-1 focus:ring-primary focus:border-primary">
                <option value="recientes" <?php echo $orden === 'recientes' ? 'selected' : ''; ?>>Más recientes primero</option>
                <option value="mejor" <?php echo $orden === 'mejor' ? 'selected' : ''; ?>>Mejor calificadas</option>
                <option value="peor" <?php echo $orden === 'peor' ? 'selected' : ''; ?>>Peor calificadas</option>
            </select>
        </form>
    </div>
</section>

<!-- Listado de reseñas -->
<section class="max-w-6xl mx-auto px-4 md:px-8">
    <?php if (count($resenas_pagina) === 0): ?>
        <p class="text-on-surface-variant text-sm text-center py-16">
            <?php echo $filtro_producto > 0 ? 'Este producto todavía no tiene reseñas.' : 'Todavía no hay reseñas visibles.'; ?>
        </p>
    <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <?php foreach ($resenas_pagina as $i => $r): ?>
            <article id="resena-<?php echo (int)$r['ID']; ?>" class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6 flex flex-col gap-3 hover:border-primary/50 transition-colors">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-11 h-11 rounded-full <?php echo $colores_avatar[$i % count($colores_avatar)]; ?> font-bold flex items-center justify-center text-sm flex-shrink-0">
                            <?php echo htmlspecialchars(mb_strtoupper(mb_substr($r['USUARIO'], 0, 1))); ?>
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-on-surface leading-tight truncate"><?php echo htmlspecialchars($r['USUARIO']); ?></h2>
                            <?php if (!empty($r['CIUDAD'])): ?><p class="text-xs text-on-surface-variant"><?php echo htmlspecialchars($r['CIUDAD']); ?></p><?php endif; ?>
                        </div>
                    </div>
                    <time class="text-xs text-outline flex-shrink-0" title="<?php echo htmlspecialchars($r['FECHA_DE_CREACION']); ?>">Hace <?php echo tiempo_relativo($r['FECHA_DE_CREACION']); ?></time>
                </div>

                <div class="flex text-secondary-container">
                    <?php for ($e = 1; $e <= 5; $e++): ?>
                        <span class="material-symbols-outlined text-base <?php echo $e <= (int)$r['CALIFICACION'] ? 'filled' : 'text-outline-variant opacity-50'; ?>" data-icon="star">star</span>
                    <?php endfor; ?>
                </div>

                <p class="text-sm text-on-surface-variant leading-relaxed"><?php echo nl2br(htmlspecialchars($r['COMENTARIO'])); ?></p>

                <a href="<?php echo $ruta_cliente; ?>producto.php?id=<?php echo (int)$r['ID_PRODUCTO']; ?>" class="flex items-center gap-3 p-2.5 bg-surface-container-low rounded-lg border border-outline-variant text-xs hover:border-primary transition-colors">
                    <div class="w-9 h-9 bg-primary-container/40 text-on-primary-container rounded flex items-center justify-center font-bold flex-shrink-0">
                        <?php echo htmlspecialchars(mb_strtoupper(mb_substr($r['PRODUCTO'], 0, 2))); ?>
                    </div>
                    <div class="min-w-0">
                        <p class="font-semibold text-on-surface truncate"><?php echo htmlspecialchars($r['PRODUCTO']); ?></p>
                        <p class="text-on-surface-variant">Talla <?php echo htmlspecialchars($r['TAMAÑOS']); ?> · Color <?php echo htmlspecialchars($r['COLOR']); ?></p>
                    </div>
                </a>

                <div class="pt-3 border-t border-outline-variant flex items-center justify-end text-xs">
                    <button type="button" onclick="compartirResena(<?php echo (int)$r['ID']; ?>, this)" class="flex items-center gap-1 text-on-surface-variant hover:text-primary font-medium transition-colors">
                        <span class="material-symbols-outlined text-base" data-icon="share">share</span>
                        <span>Compartir</span>
                    </button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <!-- Paginación -->
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-8 pb-4">
        <p class="text-xs text-on-surface-variant">
            Mostrando <span class="font-bold text-on-surface"><?php echo count($resenas_pagina); ?></span>
            de <span class="font-bold text-on-surface"><?php echo number_format($total_filtradas, 0, ',', '.'); ?></span> opiniones
        </p>
        <div class="flex gap-2">
            <?php if ($pagina > 1): ?>
                <a href="<?php echo query_con(['pagina' => $pagina - 1]); ?>" class="px-4 py-2 text-xs font-bold rounded-lg border border-outline-variant bg-white text-on-surface hover:border-primary">Anterior</a>
            <?php else: ?>
                <span class="px-4 py-2 text-xs font-bold rounded-lg border border-outline-variant bg-surface-container text-outline cursor-not-allowed">Anterior</span>
            <?php endif; ?>

            <?php for ($p = 1; $p <= $total_paginas; $p++):
                if ($total_paginas > 7 && abs($p - $pagina) > 2 && $p !== 1 && $p !== $total_paginas) {
                    if ($p === 2 || $p === $total_paginas - 1) echo '<span class="px-1 py-2 text-xs text-outline">…</span>';
                    continue;
                }
            ?>
                <a href="<?php echo query_con(['pagina' => $p]); ?>"
                   class="px-3.5 py-2 text-xs font-bold rounded-lg <?php echo $p === $pagina ? 'bg-primary text-on-primary' : 'border border-outline-variant bg-white text-on-surface hover:border-primary'; ?>"><?php echo $p; ?></a>
            <?php endfor; ?>

            <?php if ($pagina < $total_paginas): ?>
                <a href="<?php echo query_con(['pagina' => $pagina + 1]); ?>" class="px-4 py-2 text-xs font-bold rounded-lg border border-outline-variant bg-white text-on-surface hover:border-primary">Siguiente</a>
            <?php else: ?>
                <span class="px-4 py-2 text-xs font-bold rounded-lg border border-outline-variant bg-surface-container text-outline cursor-not-allowed">Siguiente</span>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</section>

<!-- Formulario para escribir una reseña -->
<section id="dejar-opinion" class="max-w-4xl mx-auto px-4 md:px-8 py-16">
    <div class="bg-surface-container-lowest border border-outline-variant rounded-2xl p-6 md:p-10">
        <div class="text-center mb-8">
            <h2 class="text-2xl font-extrabold text-on-surface">¿Ya usaste tu equipo MICEL?</h2>
            <p class="text-on-surface-variant text-sm mt-1">Tu opinión ayuda a otros atletas a elegir mejor.</p>
        </div>

        <form method="POST" class="flex flex-col gap-6"><?php echo csrf_campo(); ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-2">Producto adquirido *</label>
                    <select name="id_producto" data-etiqueta="El producto" required
                            class="w-full px-4 py-3 bg-white border border-outline-variant rounded-lg text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors">
                        <option value="">Selecciona un producto</option>
                        <?php foreach ($productos as $p): ?>
                            <option value="<?php echo $p['ID']; ?>" <?php echo (int)($_GET['opinar'] ?? 0) === (int)$p['ID'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['NOMBRE']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-2">Calificación global *</label>
                    <div class="flex items-center gap-1 pt-1">
                        <div id="estrellasInput" class="flex text-3xl text-secondary-container cursor-pointer">
                            <?php for ($e = 1; $e <= 5; $e++): ?>
                                <button type="button" data-valor="<?php echo $e; ?>" class="estrella-btn material-symbols-outlined filled hover:scale-110 transition-transform" data-icon="star">star</button>
                            <?php endfor; ?>
                        </div>
                        <span id="calificacionTexto" class="text-xs font-bold text-on-surface-variant ml-2">5 de 5 estrellas</span>
                    </div>
                    <input type="hidden" name="calificacion" id="calificacionInput" value="5" required>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-2">Tu opinión detallada *</label>
                <textarea name="comentario" rows="4" required placeholder="Cuéntanos cómo se comportó el producto en tus entrenamientos o en el día a día..."
                          class="w-full px-4 py-3 bg-white border border-outline-variant rounded-lg text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors" maxlength="1000" data-regla="texto" data-etiqueta="El comentario" data-min-texto="5" data-letras="3"></textarea>
            </div>

            <div class="text-right">
                <button type="submit" name="btnregistrar_resena" value="1"
                        onclick="if (typeof USUARIO_LOGUEADO_JS !== 'undefined' && !USUARIO_LOGUEADO_JS) { event.preventDefault(); avisarLoginRequerido('Para poder escribir una reseña necesitas iniciar sesión primero. Tu opinión ayuda a otros atletas a elegir mejor.'); }"
                        class="bg-primary text-on-primary font-bold text-sm py-3 px-8 rounded-lg hover:bg-surface-tint transition-colors shadow-md">
                    Publicar reseña
                </button>
            </div>
        </form>
    </div>
</section>

<script>
(function () {
    var botones = document.querySelectorAll('#estrellasInput .estrella-btn');
    var input = document.getElementById('calificacionInput');
    var texto = document.getElementById('calificacionTexto');
    function pintar(valor) {
        botones.forEach(function (b) {
            var v = parseInt(b.getAttribute('data-valor'), 10);
            b.style.opacity = v <= valor ? '1' : '0.3';
        });
        texto.textContent = valor + ' de 5 estrellas';
        input.value = valor;
    }
    botones.forEach(function (b) {
        b.addEventListener('click', function () { pintar(parseInt(b.getAttribute('data-valor'), 10)); });
    });
    pintar(<?php echo min(5, max(1, (int)($_GET['estrellas'] ?? 5))); // ?estrellas=N desde "Mis compras" ?>);
})();

function compartirResena(id, btn) {
    var url = window.location.origin + window.location.pathname + '?pagina=<?php echo $pagina; ?>#resena-' + id;
    navigator.clipboard.writeText(url).then(function () {
        var span = btn.querySelector('span:last-child');
        var original = span.textContent;
        span.textContent = '¡Enlace copiado!';
        setTimeout(function () { span.textContent = original; }, 1800);
    });
}
<?php if ($mostrar_aviso_login): ?>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof avisarLoginRequerido === 'function') { avisarLoginRequerido('Para poder escribir una reseña necesitas iniciar sesión primero. Tu opinión ayuda a otros atletas a elegir mejor.'); }
});
<?php endif; ?>
</script>

<?php require __DIR__ . '/footer.php'; ?>
