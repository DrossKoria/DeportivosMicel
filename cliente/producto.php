<?php
$page_title = "Producto";
$active_page = "catalogo";
require_once __DIR__ . "/includes/header.php";
require_once __DIR__ . "/includes/helpers.php";
mostrar_flash_cliente(); // aviso del controlador (agregar al pedido, stock, validacion)

$id = (int)($_GET['id'] ?? 0);

$stmt = $conexion->prepare(
    "SELECT p.ID, p.NOMBRE, p.DESCRIPCION, p.SKU_CODIGO, " . oferta_sql_columnas() . ", p.STOCK_ACTUAL, p.PERMITE_PERSONALIZAR, p.IMAGEN_URL,
            p.ID_MARCA, p.ID_COLOR, p.ID_TAMAÑOS, p.ID_CATEGORIA,
            c.NOMBRE AS CATEGORIA, m.NOMBRE AS MARCA, co.NOMBRE AS COLOR, co.CODIGO_HEX, t.TAMAÑOS
     FROM productos p
     JOIN categoria c ON p.ID_CATEGORIA = c.ID
     JOIN marcas m ON p.ID_MARCA = m.ID
     JOIN colores co ON p.ID_COLOR = co.ID
     JOIN tamaños t ON p.ID_TAMAÑOS = t.ID
     " . oferta_sql_join() . "
     WHERE p.ID = ? AND p.PRODUCTO_ACTIVO = 1"
);
$stmt->bind_param("i", $id);
$stmt->execute();
$producto = $stmt->get_result()->fetch_assoc();

if ($producto) {
    $page_title = $producto['NOMBRE'];

    $estampados = [];
    if ((int)$producto['PERMITE_PERSONALIZAR'] === 1) {
        $estampados = $conexion->query("SELECT ID, NOMBRE FROM estampado WHERE ACTIVO = 1 AND LOWER(TRIM(NOMBRE)) <> 'sin estampado' ORDER BY ID")->fetch_all(MYSQLI_ASSOC);
    }

    // Reseñas: comentarios visibles + promedio de calificación para las estrellas de arriba.
    $stmtR = $conexion->prepare(
        "SELECT r.CALIFICACION, r.COMENTARIO, r.FECHA_DE_CREACION, u.NOMBRE AS USUARIO
         FROM `reseñas` r JOIN usuarios u ON u.ID = r.ID_USUARIO
         WHERE r.ID_PRODUCTO = ? AND r.VISIBLE = 1
         ORDER BY r.FECHA_DE_CREACION DESC LIMIT 6"
    );
    $stmtR->bind_param("i", $id);
    $stmtR->execute();
    $resenas_producto = $stmtR->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmtProm = $conexion->prepare("SELECT COUNT(*) AS N, AVG(CALIFICACION) AS PROMEDIO FROM `reseñas` WHERE ID_PRODUCTO = ? AND VISIBLE = 1");
    $stmtProm->bind_param("i", $id);
    $stmtProm->execute();
    $resumen_resenas = $stmtProm->get_result()->fetch_assoc();
    $total_resenas = (int)$resumen_resenas['N'];
    $promedio_resenas = $resumen_resenas['PROMEDIO'] ? round((float)$resumen_resenas['PROMEDIO']) : 0;

    // Variantes del mismo producto (mismo nombre y marca, distinta talla/color): con esto se arma
    // el selector de color y de talla real, en vez de inventar opciones que no existen en la BD.
    $stmtV = $conexion->prepare(
        "SELECT p.ID, p.STOCK_ACTUAL, p.ID_COLOR, p.ID_TAMAÑOS, co.NOMBRE AS COLOR_NOMBRE, co.CODIGO_HEX, t.TAMAÑOS
         FROM productos p
         JOIN colores co ON p.ID_COLOR = co.ID
         JOIN tamaños t ON p.ID_TAMAÑOS = t.ID
         WHERE p.NOMBRE = ? AND p.ID_MARCA = ? AND p.PRODUCTO_ACTIVO = 1
         ORDER BY co.ID, t.ID"
    );
    $stmtV->bind_param("si", $producto['NOMBRE'], $producto['ID_MARCA']);
    $stmtV->execute();
    $variantes = $stmtV->get_result()->fetch_all(MYSQLI_ASSOC);

    // Todos los colores del catálogo (tabla "colores"): se muestran TODOS habilitados;
    // el que no tenga variante real de este producto usa el producto actual como
    // destino, en vez de deshabilitarse.
    $todos_los_colores = $conexion->query("SELECT ID, NOMBRE, CODIGO_HEX FROM colores ORDER BY ID")->fetch_all(MYSQLI_ASSOC);

    $colores = [];
    $tallas_color_actual = [];
    foreach ($variantes as $v) {
        $cid = (int)$v['ID_COLOR'];
        if (!isset($colores[$cid])) {
            $colores[$cid] = ['nombre' => $v['COLOR_NOMBRE'], 'hex' => $v['CODIGO_HEX'], 'id_producto' => $v['ID']];
        }
        // si hay una variante de este color con la misma talla que se esta viendo, esa es la
        // representante del swatch (asi cambiar de color no te saca de la talla elegida)
        if ((int)$v['ID_TAMAÑOS'] === (int)$producto['ID_TAMAÑOS']) {
            $colores[$cid]['id_producto'] = $v['ID'];
        }
        if ($cid === (int)$producto['ID_COLOR']) {
            $tallas_color_actual[(int)$v['ID_TAMAÑOS']] = ['tamaños' => $v['TAMAÑOS'], 'id_producto' => $v['ID'], 'stock' => (int)$v['STOCK_ACTUAL']];
        }
    }
    ksort($tallas_color_actual);

    // Respaldo para tallas que no existen en el color actual: la primera variante de
    // esa talla en CUALQUIER color del mismo producto. Así ninguna talla queda sin
    // una opción real a la que apuntar cuando se habilita libremente.
    $tallas_cualquier_color = [];
    foreach ($variantes as $v) {
        $tid = (int)$v['ID_TAMAÑOS'];
        if (!isset($tallas_cualquier_color[$tid])) {
            $tallas_cualquier_color[$tid] = ['id_producto' => $v['ID'], 'stock' => (int)$v['STOCK_ACTUAL']];
        }
    }

    // Todas las tallas que existen para la categoria de este producto (tabla "tamaños"),
    // para que el desplegable muestre el rango completo (ej. 15 a 41 en calzado) y no
    // solo las que ya tienen una variante cargada.
    $stmtT = $conexion->prepare("SELECT ID, TAMAÑOS FROM tamaños WHERE ID_CATEGORIA = ? ORDER BY ID");
    $stmtT->bind_param("i", $producto['ID_CATEGORIA']);
    $stmtT->execute();
    $tallas_categoria = $stmtT->get_result()->fetch_all(MYSQLI_ASSOC);
    $tallas_categoria_idx = [];
    foreach ($tallas_categoria as $tc) { $tallas_categoria_idx[(int)$tc['ID']] = $tc['TAMAÑOS']; }

    $agotado = (int)$producto['STOCK_ACTUAL'] <= 0;

    // Galeria debajo de la foto: la foto principal y luego las fotos y videos subidos en el panel (modelo/medios.php).
    require_once __DIR__ . '/../modelo/medios.php';
    $galeria = [];
    if (!empty($producto['IMAGEN_URL'])) { $galeria[] = ['tipo' => 'imagen', 'url' => imagen_version_web($producto['IMAGEN_URL'])]; }
    foreach (medios_producto($conexion, $producto['NOMBRE'], (int)$producto['ID_MARCA']) as $m) {
        $galeria[] = ['tipo' => $m['TIPO'], 'url' => $m['URL']];
    }
    // Sin foto principal se usa la primera foto de la galeria (si hay) en vez del icono.
    $foto_principal = $producto['IMAGEN_URL'] ?: (array_values(array_filter($galeria, fn($g) => $g['tipo'] === 'imagen'))[0]['url'] ?? null);
    $src_medio = fn($url) => preg_match('#^https?://#i', $url) ? $url : $ruta_raiz . ltrim($url, '/');
}
?>

<?php if (!$producto): ?>
    <section class="max-w-3xl mx-auto px-4 py-24 text-center">
        <span class="material-symbols-outlined text-6xl text-outline mb-4" data-icon="search_off">search_off</span>
        <h1 class="text-2xl font-bold text-on-surface mb-2">Producto no encontrado</h1>
        <p class="text-on-surface-variant mb-6">Puede que ya no esté disponible o el enlace sea incorrecto.</p>
        <a href="catalogo.php" class="inline-block bg-primary text-on-primary px-6 py-3 rounded-full font-bold hover:bg-surface-tint transition-colors">Volver al catálogo</a>
    </section>
<?php else: ?>

<section class="max-w-7xl mx-auto px-4 md:px-8 py-8">
    <nav class="text-sm text-on-surface-variant mb-6">
        <a href="catalogo.php" class="hover:text-primary">Catálogo</a>
        <span class="mx-1">/</span>
        <a href="catalogo.php?cat=<?php echo urlencode($producto['CATEGORIA']); ?>" class="hover:text-primary"><?php echo htmlspecialchars($producto['CATEGORIA']); ?></a>
        <span class="mx-1">/</span>
        <span class="text-on-surface font-medium"><?php echo htmlspecialchars($producto['NOMBRE']); ?></span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

        <!-- Columna izquierda: galería (sin colores aquí; los colores solo se eligen dentro del cuadro de personalización) -->
        <div class="lg:col-span-7 flex flex-col gap-3">
            <div id="fichaMarco" class="relative <?php echo empty($foto_principal) ? 'bg-surface-container-lowest' : 'bg-[#fff]'; ?> border border-outline-variant rounded-xl overflow-hidden shadow-sm flex items-center justify-center aspect-square lg:aspect-auto lg:h-[560px]">
                <span class="absolute top-4 left-4 <?php echo $agotado ? 'bg-error text-on-error' : 'bg-tertiary-container text-on-tertiary-container'; ?> text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider z-10 shadow-sm">
                    <?php echo $agotado ? 'Agotado' : 'Nuevo'; ?>
                </span>
                <?php if (!empty($foto_principal)): ?>
                    <?php echo producto_imagen_html($foto_principal, $ruta_raiz, $producto['CATEGORIA'], $producto['NOMBRE'], (int)$producto['ID'], 'absolute inset-0 w-full h-full object-contain p-4'); ?>
                <?php else: ?>
                    <span class="material-symbols-outlined text-[220px] text-primary/70" data-icon="<?php echo icono_producto($producto['CATEGORIA'], $producto['NOMBRE']); ?>"><?php echo icono_producto($producto['CATEGORIA'], $producto['NOMBRE']); ?></span>
                <?php endif; ?>
                <video id="fichaVideo" controls playsinline preload="metadata" aria-label="Video de <?php echo htmlspecialchars($producto['NOMBRE']); ?>" class="absolute inset-0 w-full h-full object-contain bg-[#000] hidden"></video>
            </div>
            <?php if (count($galeria) > 1): $n_foto = $n_video = 0; ?>
                <div id="fichaMiniaturas" class="grid grid-cols-4 gap-3" role="group" aria-label="Fotos y videos del producto">
                    <?php foreach (array_slice($galeria, 0, 12) as $k => $g): $src = $src_medio($g['url']); $es_video = $g['tipo'] === 'video'; ?>
                        <button type="button" data-src="<?php echo htmlspecialchars($src); ?>" data-tipo="<?php echo $g['tipo']; ?>" aria-pressed="<?php echo $k === 0 ? 'true' : 'false'; ?>"
                                aria-label="<?php echo $es_video ? 'Video ' . (++$n_video) : 'Foto ' . (++$n_foto); ?>"
                                class="relative aspect-square bg-[#fff] rounded-xl overflow-hidden hover:border-primary transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary <?php echo $k === 0 ? 'border-2 border-primary' : 'border border-outline-variant'; ?>">
                            <?php if ($es_video): ?>
                                <video src="<?php echo htmlspecialchars($src); ?>#t=0.5" muted preload="metadata" playsinline class="w-full h-full object-cover pointer-events-none"></video>
                                <span class="absolute inset-0 flex items-center justify-center bg-[#000]/25"><span class="material-symbols-outlined filled text-[#fff] text-4xl" aria-hidden="true">play_circle</span></span>
                            <?php else: ?>
                                <img src="<?php echo htmlspecialchars($src); ?>" alt="" loading="lazy" class="w-full h-full object-contain p-2">
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <script>
                // Al tocar una miniatura se muestra en grande: la foto en el marco o el video con sus controles.
                (function () {
                    var marco = document.getElementById('fichaMarco'), img = marco.querySelector('img'), vid = document.getElementById('fichaVideo');
                    var icono = marco.querySelector('span.material-symbols-outlined[data-icon]');
                    var botones = document.querySelectorAll('#fichaMiniaturas button');
                    botones.forEach(function (b) {
                        b.addEventListener('click', function () {
                            var video = b.getAttribute('data-tipo') === 'video';
                            vid.pause();
                            vid.classList.toggle('hidden', !video);
                            if (icono) icono.classList.toggle('hidden', video);
                            if (video) { vid.src = b.getAttribute('data-src'); var r = vid.play(); if (r) r.catch(function () {}); }
                            else if (img) { img.src = b.getAttribute('data-src'); img.classList.remove('hidden'); }
                            if (img && video) img.classList.add('hidden');
                            botones.forEach(function (o) {
                                var activa = o === b;
                                o.setAttribute('aria-pressed', String(activa));
                                o.classList.toggle('border-primary', activa);
                                o.classList.toggle('border-2', activa);
                                o.classList.toggle('border-outline-variant', !activa);
                                o.classList.toggle('border', !activa);
                            });
                        });
                    });
                })();
                </script>
            <?php endif; ?>
        </div>

        <!-- Columna derecha: panel de personalización (sticky, como en el mockup) -->
        <div class="lg:col-span-5 relative">
        <div class="sticky top-24 bg-surface-container-lowest border border-outline-variant rounded-xl p-6 shadow-sm flex flex-col gap-5">

            <div>
                <div class="flex justify-between items-start gap-4">
                    <h1 class="text-2xl font-bold text-on-surface leading-tight"><?php echo htmlspecialchars($producto['NOMBRE']); ?></h1>
                    <span class="flex-shrink-0 text-right"><?php echo precio_html($producto, 'text-xl font-bold text-primary'); ?></span>
                </div>
                <p class="text-xs text-outline uppercase tracking-widest mt-1"><?php echo htmlspecialchars($producto['MARCA']); ?> · <?php echo htmlspecialchars($producto['CATEGORIA']); ?></p>
                <?php if (!empty($producto['OFERTA_PCT'])): require_once __DIR__ . '/../modelo/fecha.php'; ?>
                    <p class="aviso-oferta mt-2 inline-flex flex-wrap items-center gap-2 rounded-lg px-3 py-1.5 text-xs font-bold">
                        <?php echo insignia_oferta($producto); ?> Oferta hasta el <?php echo formatear_fecha($producto['OFERTA_FIN'], 'd/m/Y \a \l\a\s g:i a'); ?>
                        <span class="cuenta-atras" data-segundos="<?php echo (int)$producto['OFERTA_SEG']; ?>">· quedan <span class="cuenta-atras-caja">…</span></span>
                    </p>
                <?php endif; ?>
                <div class="flex items-center gap-2 mt-2">
                    <div class="flex text-[#f5a524]">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span class="material-symbols-outlined <?php echo $i <= $promedio_resenas ? 'filled' : 'text-outline-variant opacity-50'; ?>" data-icon="star">star</span>
                        <?php endfor; ?>
                    </div>
                    <a href="#resenas" class="text-on-surface-variant text-sm underline hover:text-primary">(<?php echo $total_resenas; ?> Reseñas)</a>
                </div>
                <p class="text-on-surface-variant text-sm leading-relaxed mt-4"><?php echo nl2br(htmlspecialchars($producto['DESCRIPCION'] ?? 'Sin descripción disponible.')); ?></p>
            </div>

            <hr class="border-outline-variant opacity-50">

            <form method="POST" action="<?php echo $ruta_cliente; ?>pedidos.php" class="flex flex-col gap-5"><?php echo csrf_campo(); ?>
                <input type="hidden" name="id_producto" value="<?php echo (int)$producto['ID']; ?>">
                <input type="hidden" name="cantidad" value="1">

                <?php
                // RF: coherencia por categoría — solo se ofrece elegir color/talla
                // si el producto realmente viene en más de una opción real.
                $opciones_color = evaluar_opciones_color(array_map(
                    fn($cid, $c) => ['id' => $cid, 'nombre' => $c['nombre'], 'hex' => $c['hex']],
                    array_keys($colores), $colores
                ));
                ?>
                <div>
                    <div class="flex justify-between items-end mb-2">
                        <h2 class="text-xs font-bold text-on-surface uppercase tracking-wider">Color</h2>
                        <?php if (!$opciones_color['elegible']): ?>
                            <span class="text-sm font-medium text-on-surface-variant flex items-center gap-1.5">
                                <span class="inline-block w-3 h-3 rounded-full border border-outline-variant" style="<?php echo estilo_swatch_color($producto['CODIGO_HEX']); ?>"></span>
                                <?php echo htmlspecialchars($producto['COLOR']); ?>
                                <span class="text-xs text-on-surface-variant">(color de fábrica)</span>
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if ($opciones_color['personalizado']): ?>
                        <p class="text-xs text-on-surface-variant mb-2">Este producto es <strong>personalizado</strong>: elige el color que prefieras (queda bajo pedido).</p>
                        <div class="flex gap-3 flex-wrap">
                            <?php foreach ($todos_los_colores as $tc):
                                $cid = (int)$tc['ID'];
                                if (mb_strtolower(trim($tc['NOMBRE'])) === 'personalizado') { continue; } // no tiene sentido "elegir" personalizado
                                $c = $colores[$cid] ?? null;
                                $id_destino = $c['id_producto'] ?? $producto['ID'];
                            ?>
                                <a href="producto.php?id=<?php echo (int)$id_destino; ?>" aria-label="<?php echo htmlspecialchars($tc['NOMBRE']); ?>" title="<?php echo htmlspecialchars($tc['NOMBRE']); ?> (bajo pedido)"
                                   class="w-10 h-10 rounded-full border-2 border-outline-variant hover:border-outline p-0.5 transition-colors">
                                    <span class="block w-full h-full rounded-full" style="<?php echo estilo_swatch_color($tc['CODIGO_HEX']); ?>"></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php elseif ($opciones_color['elegible']): ?>
                        <div class="flex gap-3 flex-wrap">
                            <?php foreach ($opciones_color['distintos'] as $c): $cid = (int)$c['id']; $id_destino = $c['id_producto'] ?? $producto['ID']; ?>
                                <a href="producto.php?id=<?php echo (int)$id_destino; ?>" aria-label="<?php echo htmlspecialchars($c['nombre']); ?>" title="<?php echo htmlspecialchars($c['nombre']); ?>"
                                   class="w-10 h-10 rounded-full border-2 <?php echo $cid === (int)$producto['ID_COLOR'] ? 'border-primary' : 'border-outline-variant hover:border-outline'; ?> p-0.5 transition-colors">
                                    <span class="block w-full h-full rounded-full" style="<?php echo estilo_swatch_color($c['hex']); ?>"></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php
                // Tallas realmente disponibles para este producto (no todo el rango
                // de la categoría) — si solo hay una, se muestra como dato fijo.
                $tallas_reales = [];
                foreach ($tallas_color_actual as $tid => $t) { $tallas_reales[] = ['id' => $tid, 'nombre' => $t['tamaños']]; }
                foreach ($tallas_cualquier_color as $tid => $t) {
                    if (!isset($tallas_color_actual[$tid])) { $tallas_reales[] = ['id' => $tid, 'nombre' => $tallas_categoria_idx[$tid] ?? '']; }
                }
                $opciones_talla = evaluar_opciones_talla($tallas_reales);
                ?>
                <div>
                    <div class="flex justify-between items-end mb-2">
                        <h2 class="text-xs font-bold text-on-surface uppercase tracking-wider">Talla</h2>
                        <?php if (count($tallas_categoria) > 0): ?>
                            <button type="button" onclick="document.getElementById('modalTallas').classList.remove('hidden')" class="text-sm text-primary underline hover:text-on-primary-container">Guía de tallas</button>
                        <?php endif; ?>
                    </div>
                    <?php if ($opciones_talla['elegible']): ?>
                    <div class="relative">
                        <select aria-label="Talla" onchange="if(this.value) window.location.href=micelUrl(this.value);"
                                class="w-full appearance-none px-4 py-3 pr-10 bg-white border border-outline-variant rounded-lg text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors">
                            <?php foreach ($opciones_talla['distintos'] as $t):
                                $tid = (int)$t['id'];
                                $variante = $tallas_color_actual[$tid] ?? $tallas_cualquier_color[$tid] ?? null;
                                $es_actual = $tid === (int)$producto['ID_TAMAÑOS'];
                                $agotada = $variante && (int)$variante['stock'] <= 0;
                                $bajo_pedido = !isset($tallas_color_actual[$tid]);
                                $id_destino = $variante['id_producto'] ?? $producto['ID'];
                            ?>
                                <option value="producto.php?id=<?php echo (int)$id_destino; ?>" <?php echo $es_actual ? 'selected' : ''; ?>>
                                    Talla <?php echo htmlspecialchars($t['nombre']); ?><?php echo $agotada ? ' — Agotada' : ''; ?><?php echo $bajo_pedido ? ' — Bajo pedido' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-on-surface-variant" data-icon="expand_more">expand_more</span>
                    </div>
                    <?php else: ?>
                        <span class="text-sm font-medium text-on-surface"><?php echo htmlspecialchars($producto['TAMAÑOS']); ?></span>
                    <?php endif; ?>
                </div>

                <?php if (permite_estampado((bool)$producto['PERMITE_PERSONALIZAR'], $producto['CATEGORIA'])): ?>
                <div>
                    <h2 class="text-xs font-bold text-on-surface uppercase tracking-wider mb-2">Estampado</h2>
                    <div class="flex flex-col gap-2">
                        <!-- El resaltado sigue a la opcion marcada (has-[:checked]); antes quedaba fijo en "Sin estampado". -->
                        <label class="flex items-center justify-between p-3 border-2 border-outline-variant rounded-lg cursor-pointer hover:border-primary transition-colors has-[:checked]:border-primary has-[:checked]:bg-primary-container/10 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary">
                            <span class="flex items-center gap-2 text-sm text-on-surface">
                                <input type="radio" name="id_estampado" value="" checked class="text-primary focus:ring-primary">
                                Sin estampado
                            </span>
                        </label>
                        <?php foreach ($estampados as $e): ?>
                            <label class="flex items-center justify-between p-3 border-2 border-outline-variant rounded-lg cursor-pointer hover:border-primary transition-colors has-[:checked]:border-primary has-[:checked]:bg-primary-container/10 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary">
                                <span class="flex items-center gap-2 text-sm text-on-surface">
                                    <input type="radio" name="id_estampado" value="<?php echo (int)$e['ID']; ?>" class="text-primary focus:ring-primary">
                                    <?php echo htmlspecialchars($e['NOMBRE']); ?>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($agotado): ?>
                    <p class="text-sm text-error font-medium">Este producto está agotado por ahora; vuelve a consultarlo más adelante.</p>
                <?php else: ?>
                <div class="flex flex-col gap-3">
                    <button type="submit" name="btnagregar_item" value="1"
                            class="w-full bg-primary text-on-primary px-6 py-3.5 rounded-lg font-bold uppercase tracking-wider hover:bg-surface-tint transition-colors shadow-md flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined" data-icon="shopping_cart">shopping_cart</span>
                        Agregar al carrito
                    </button>
                    <button type="submit" name="btnagregar_item" value="2"
                            onclick="if (typeof USUARIO_LOGUEADO_JS !== 'undefined' && !USUARIO_LOGUEADO_JS) { event.preventDefault(); avisarLoginRequerido(); }"
                            class="w-full border-2 border-primary text-primary px-6 py-3.5 rounded-lg font-bold uppercase tracking-wider hover:bg-primary hover:text-on-primary transition-colors">
                        Comprar ahora
                    </button>
                </div>
                <?php endif; ?>
            </form>

            <div class="flex items-start gap-2 bg-surface-container-low rounded-lg p-3">
                <span class="material-symbols-outlined text-primary text-base" data-icon="local_shipping">local_shipping</span>
                <p class="text-xs text-on-surface-variant">El total que verás al confirmar es el valor final, sin cobros adicionales. Entrega estimada: 2 a 5 días hábiles desde el despacho.</p>
            </div>
        </div>
        </div>
    </div>

    <!-- Reseñas del producto -->
    <div id="resenas" class="mt-16 border-t border-surface-variant pt-10">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-bold text-on-surface">Reseñas de clientes</h2>
            <a href="<?php echo $ruta_cliente; ?>resenas.php" class="text-primary font-bold text-sm hover:underline">Ver todas / Escribir reseña</a>
        </div>
        <?php if (count($resenas_producto) === 0): ?>
            <p class="text-on-surface-variant text-sm">Este producto todavía no tiene reseñas. ¡Sé el primero en comentar!</p>
        <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php foreach ($resenas_producto as $r): ?>
                <div class="p-4 border border-outline-variant rounded-lg bg-surface-container-lowest">
                    <div class="text-secondary mb-1"><?php for ($i = 0; $i < (int)$r['CALIFICACION']; $i++) echo '★'; ?></div>
                    <p class="text-sm text-on-surface-variant mb-2">&ldquo;<?php echo nl2br(htmlspecialchars($r['COMENTARIO'])); ?>&rdquo;</p>
                    <p class="text-xs text-outline"><?php echo htmlspecialchars($r['USUARIO']); ?> · <?php echo date('d/m/Y', strtotime($r['FECHA_DE_CREACION'])); ?></p>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Modal simple de guía de tallas -->
<div id="modalTallas" class="hidden fixed inset-0 bg-black/50 z-[60] flex items-center justify-center p-4" onclick="if(event.target===this) this.classList.add('hidden')">
    <div class="bg-white rounded-xl max-w-sm w-full p-6">
        <div class="flex justify-between items-center mb-3">
            <h3 class="font-bold text-on-surface">Guía de tallas</h3>
            <button type="button" onclick="document.getElementById('modalTallas').classList.add('hidden')" class="text-on-surface-variant hover:text-error">
                <span class="material-symbols-outlined" data-icon="close">close</span>
            </button>
        </div>
        <p class="text-sm text-on-surface-variant leading-relaxed">
            Las tallas mostradas corresponden a la referencia estándar de cada producto. Si tienes dudas sobre cuál elegir para tu talla habitual,
            escríbenos desde <a href="<?php echo $ruta_cliente; ?>soporte.php" class="text-primary font-bold hover:underline">Soporte</a> y te ayudamos antes de que confirmes tu pedido.
        </p>
    </div>
</div>

<?php endif; ?>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
