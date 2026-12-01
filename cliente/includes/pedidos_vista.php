<?php
// cliente/includes/pedidos_vista.php
// Vista SOLO ESTÉTICA para clientes de la página raíz pedidos.php.
// La incluye pedidos.php cuando $es_cliente es true, después de haber corrido
// exactamente la misma lógica (controlador/crear_pedido.php, consultas, etc.)
// que usa la vista de staff. Los nombres de los campos de cada <form> son
// IDÉNTICOS a los de la vista de staff para no romper controlador/crear_pedido.php.

// Servida desde la raiz ('' / 'cliente/') o "envuelta" desde cliente/ ('../' / '')
$ruta_raiz = defined('MICEL_ENVUELTO') ? '../' : '';
$ruta_cliente = defined('MICEL_ENVUELTO') ? '' : 'cliente/';
require __DIR__ . '/header.php';
require_once __DIR__ . '/helpers.php';

// Si el intento de "Confirmar pedido" vino de un invitado sin sesion (ver el
// respaldo del lado del servidor en controlador/crear_pedido.php), se abre
// el mismo aviso de "necesitas iniciar sesion" que ya existe en header.php,
// en vez de dejarlo pasar silenciosamente.
$mostrar_aviso_login = !empty($_SESSION['mostrar_aviso_login']);
unset($_SESSION['mostrar_aviso_login']);

// Si el intento de pago anterior fallo (o esta pendiente), se vuelve a abrir
// la seccion de pago sola en vez de esconderla de nuevo -- si no, se perderia
// de vista el mensaje de error que dejo el controlador.
$abrir_pago_de_entrada = !empty($_SESSION['mostrar_pago']) && count($carrito) > 0;
// 'carrito' = volver a la pantalla del carrito (cambio de cantidad o se quito algo); si no, a "Finaliza tu compra".
$paso_pago_de_entrada = ($_SESSION['mostrar_pago'] ?? null) === 'carrito' ? 'carrito' : 'finalizar';
unset($_SESSION['mostrar_pago']);

// El selector de "1. Personaliza tu artículo" debe abrir mostrando el
// producto que el cliente acaba de agregar (no siempre el primero de la
// lista) -- ver controlador/crear_pedido.php, bloque de agregar al carrito.
$ultimo_producto_seleccionado = $_SESSION['ultimo_producto_seleccionado'] ?? null;
unset($_SESSION['ultimo_producto_seleccionado']);
?>

<?php if (!empty($flash)):
    $icono_flash = 'check_circle';
    if (strpos($flash['clase'], 'bg-error-container') !== false) $icono_flash = 'error';
    elseif (strpos($flash['clase'], 'bg-secondary-container') !== false) $icono_flash = 'warning';
?>
    <div id="avisoControlador" class="max-w-3xl mx-auto mt-6 <?php echo $flash['clase']; ?> rounded-xl shadow-sm px-4 py-3 text-sm flex items-center gap-2">
        <span class="material-symbols-outlined text-lg"><?php echo $icono_flash; ?></span>
        <?php echo htmlspecialchars($flash['texto']); ?>
    </div>
    <script>
    setTimeout(function() {
        var aviso = document.getElementById('avisoControlador');
        if (aviso) { aviso.style.transition = 'opacity .4s ease'; aviso.style.opacity = '0'; setTimeout(function(){ aviso.remove(); }, 5000); }
    }, 5000);
    </script>
<?php endif; ?>
<?php

// Agrupar las variantes (talla/color) de un mismo producto para poder mostrar
// un selector visual (imagen + swatches de color + botones de talla), tal como
// en la plantilla de personalización, sin cambiar el modelo de datos: cada fila
// de "productos" sigue siendo una variante concreta con su propio ID.
$grupos_producto = [];
// Unidades de cada variante que ya estan en el carrito: se descuentan de lo que aun se puede agregar.
$en_carrito_por_id = [];
foreach ($carrito as $item_c) {
    $id_c = (int)$item_c['id_producto'];
    $en_carrito_por_id[$id_c] = ($en_carrito_por_id[$id_c] ?? 0) + (int)$item_c['cantidad'];
}
foreach ($productos_disponibles as $p) {
    $clave = $p['NOMBRE'];
    if (!isset($grupos_producto[$clave])) {
        $grupos_producto[$clave] = [
            'nombre' => $p['NOMBRE'],
            'descripcion' => $p['DESCRIPCION'] ?: 'Sin descripción disponible.',
            'marca' => $p['MARCA'],
            'categoria' => $p['CATEGORIA'],
            'id_categoria' => (int)$p['ID_CATEGORIA'],
            'icono' => icono_producto($p['CATEGORIA'], $p['NOMBRE']),
            'imagen' => !empty($p['IMAGEN_URL']) ? imagen_version_web($p['IMAGEN_URL']) : null,
            'id_muestra' => (int)$p['ID'],
            'variantes' => [],
        ];
    }
    $grupos_producto[$clave]['variantes'][] = [
        'id' => (int)$p['ID'],
        'id_color' => (int)$p['ID_COLOR'],
        'id_talla' => (int)$p['ID_TAMAÑOS'],
        'talla' => $p['TAMAÑOS'],
        'color' => $p['COLOR'],
        'hex' => $p['CODIGO_HEX'],
        'precio' => (float)$p['PRECIO'],
        'precio_normal' => (float)$p['PRECIO_NORMAL'],
        'oferta' => (int)($p['OFERTA_PCT'] ?? 0),
        'stock' => (int)$p['STOCK_ACTUAL'],
        'en_carrito' => $en_carrito_por_id[(int)$p['ID']] ?? 0,
        'personalizable' => (bool)$p['PERMITE_PERSONALIZAR'],
        'imagen' => !empty($p['IMAGEN_URL']) ? imagen_version_web($p['IMAGEN_URL']) : null, // galeria: una foto por variante si las hay
    ];
}
$grupos_producto = array_values($grupos_producto);

// RF: coherencia por categoría — un producto solo ofrece elegir color/talla si
// realmente viene en más de una opción; si es de fábrica en una sola, se
// muestra como dato fijo. El estampado solo aplica a la categoría "Ropa".
foreach ($grupos_producto as &$g) {
    $colores_variantes = [];
    $tallas_variantes = [];
    $tiene_personalizable = false;
    foreach ($g['variantes'] as $v) {
        $colores_variantes[] = ['id' => $v['id_color'], 'nombre' => $v['color'], 'hex' => $v['hex']];
        $tallas_variantes[] = ['id' => $v['id_talla'], 'nombre' => $v['talla']];
        if ($v['personalizable']) { $tiene_personalizable = true; }
    }
    $op_color = evaluar_opciones_color($colores_variantes);
    $op_talla = evaluar_opciones_talla($tallas_variantes);

    $g['color_unico'] = $op_color['elegible'] ? null : ($colores_variantes[0] ?? null);
    $g['color_personalizado'] = $op_color['personalizado'];
    $g['colores_disponibles'] = $op_color['elegible'] && !$op_color['personalizado'] ? $op_color['distintos'] : [];
    $g['talla_unica'] = $op_talla['elegible'] ? null : ($tallas_variantes[0] ?? null);
    $g['tallas_disponibles'] = $op_talla['elegible'] ? $op_talla['distintos'] : [];
    $g['mostrar_estampado'] = permite_estampado($tiene_personalizable, $g['categoria']);
}
unset($g);

// Galeria extra (fotos y videos subidos en el panel), compartida por todas las variantes del producto.
require_once __DIR__ . '/../../modelo/medios.php';
$medios_por_nombre = [];
foreach (medios_producto($conexion) as $m) {
    $medios_por_nombre[$m['NOMBRE']][] = ['tipo' => $m['TIPO'], 'url' => $m['URL']];
}
foreach ($grupos_producto as &$g) { $g['medios'] = $medios_por_nombre[$g['nombre']] ?? []; }
unset($g);

// Calificacion promedio agregada por producto (suma de todas sus variantes),
// para mostrar estrellas y numero de reseñas junto al precio, como en la plantilla.
$ratings_por_id = [];
$rs = $conexion->query("SELECT ID_PRODUCTO, AVG(CALIFICACION) AS PROMEDIO, COUNT(*) AS TOTAL FROM `reseñas` WHERE VISIBLE = 1 GROUP BY ID_PRODUCTO");
while ($fila = $rs->fetch_assoc()) {
    $ratings_por_id[(int)$fila['ID_PRODUCTO']] = ['promedio' => (float)$fila['PROMEDIO'], 'total' => (int)$fila['TOTAL']];
}
foreach ($grupos_producto as &$g) {
    $suma = 0; $cnt = 0;
    foreach ($g['variantes'] as $v) {
        if (isset($ratings_por_id[$v['id']])) {
            $suma += $ratings_por_id[$v['id']]['promedio'] * $ratings_por_id[$v['id']]['total'];
            $cnt += $ratings_por_id[$v['id']]['total'];
        }
    }
    $g['rating_promedio'] = $cnt > 0 ? round($suma / $cnt, 1) : 0;
    $g['rating_total'] = $cnt;
}
unset($g);

?>

<section id="vistaCompra1">
    <!-- El menu ya marca "Personalizacion y Pedidos": el titulo queda para lectores de pantalla (como en el catalogo). -->
    <h1 class="sr-only">Personalización y Pedidos</h1>
</section>

<!-- Vitrina + configurador (diseño de ficha de producto: galeria a la izquierda, opciones a la derecha) -->
<section id="vistaCompra2" class="max-w-7xl mx-auto px-4 md:px-8 py-8 lg:py-12">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

        <!-- Galeria -->
        <div class="lg:col-span-7 flex flex-col gap-3">
            <div id="heroMarco" class="relative bg-[#fff] border border-outline-variant rounded-2xl overflow-hidden flex items-center justify-center aspect-square lg:aspect-[6/5] shadow-sm">
                <span id="heroBadge" class="absolute z-10 top-4 left-4 bg-tertiary-container text-on-tertiary-container text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">Disponible</span>
                <img id="heroImagen" src="" alt="" data-esqueleto class="absolute inset-0 w-full h-full object-contain p-6 md:p-10 hidden">
                <video id="heroVideo" controls playsinline preload="metadata" class="absolute inset-0 w-full h-full object-contain bg-[#000] hidden"></video>
                <span id="heroIcono" class="material-symbols-outlined text-primary/70" style="font-size:180px" aria-hidden="true" data-icon="sports">sports</span>
            </div>
            <div id="miniaturas" class="hidden grid grid-cols-4 gap-3" role="group" aria-label="Fotos y videos del producto"></div>
        </div>

        <!-- Configurador -->
        <div class="lg:col-span-5 lg:sticky lg:top-24">
            <div class="bg-surface-container-lowest border border-outline-variant rounded-2xl p-6 md:p-7 shadow-sm">
                <form method="POST" class="flex flex-col gap-6"><?php echo csrf_campo(); ?>
                    <div>
                        <label for="selectGrupo" class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1.5">Producto</label>
                        <div class="relative">
                            <select id="selectGrupo"
                                    class="w-full appearance-none px-4 py-3 pr-10 bg-white border border-outline-variant rounded-lg text-on-surface font-medium focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors"></select>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3">
                        <div class="flex justify-between items-start gap-4">
                            <h2 id="nombreProducto" class="text-2xl md:text-[1.75rem] font-bold text-on-surface leading-tight tracking-tight">—</h2>
                            <span class="flex flex-col items-end flex-shrink-0 leading-tight">
                                <span id="precioNormalProducto" class="text-sm text-on-surface-variant line-through tabular-nums hidden"></span>
                                <span id="precioProducto" class="text-2xl font-bold text-primary tabular-nums">$0</span>
                                <span id="ofertaProducto" class="insignia-oferta mt-1 px-2 py-0.5 rounded text-xs font-extrabold hidden"></span>
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <div id="ratingEstrellas" class="flex text-[#f5a524]" aria-hidden="true"></div>
                            <a id="ratingTexto" href="#" class="text-sm text-on-surface-variant underline underline-offset-2 hover:text-primary"></a>
                        </div>
                        <p id="descripcionProducto" class="text-[0.95rem] text-on-surface-variant leading-relaxed max-w-prose">Selecciona un producto para ver el detalle.</p>
                    </div>

                    <hr class="border-outline-variant">

                    <!-- Color -->
                    <div>
                        <div class="flex justify-between items-baseline gap-3 mb-3">
                            <span id="etiquetaColor" class="text-xs font-bold text-on-surface uppercase tracking-wider">Color</span>
                            <span id="colorNombre" class="text-sm text-on-surface-variant"></span>
                        </div>
                        <p id="colorNota" class="hidden text-xs text-on-surface-variant mb-3"></p>
                        <div id="colorSwatches" class="flex gap-3 flex-wrap" role="group" aria-labelledby="etiquetaColor"></div>
                    </div>

                    <!-- Talla -->
                    <div>
                        <div class="flex justify-between items-baseline gap-3 mb-3">
                            <span id="etiquetaTalla" class="text-xs font-bold text-on-surface uppercase tracking-wider">Talla</span>
                            <button type="button" id="btnGuiaTallas" onclick="document.getElementById('modalTallas').classList.remove('hidden')"
                                    class="hidden text-sm text-primary underline underline-offset-2 hover:text-on-primary-container py-1">Guía de tallas</button>
                        </div>
                        <div id="tallaGrid" class="grid grid-cols-4 gap-2" role="group" aria-labelledby="etiquetaTalla"></div>
                        <p id="tallaNota" class="hidden text-xs text-on-surface-variant mt-2"></p>
                    </div>

                    <input type="hidden" name="id_producto" id="inputIdProducto" required>

                    <!-- Estampado: tarjetas seleccionables (solo prendas personalizables) -->
                    <fieldset id="bloqueEstampado">
                        <legend class="text-xs font-bold text-on-surface uppercase tracking-wider mb-3">Estampado <span class="font-medium normal-case tracking-normal text-on-surface-variant">(opcional)</span></legend>
                        <div class="flex flex-col gap-2">
                            <?php foreach (array_merge([['ID' => '', 'NOMBRE' => 'Sin estampado']], $estampados) as $k => $e): ?>
                            <label class="flex items-center gap-3 px-4 py-3.5 border border-outline-variant rounded-lg cursor-pointer hover:border-primary transition-colors has-[:checked]:border-2 has-[:checked]:border-primary has-[:checked]:bg-primary-container/10 has-[:checked]:px-[15px] has-[:checked]:py-[13px] has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary group/estampado">
                                <input type="radio" name="id_estampado" value="<?php echo htmlspecialchars((string)$e['ID']); ?>" <?php echo $k === 0 ? 'checked' : ''; ?> class="text-primary focus:ring-primary">
                                <span class="flex-1 text-sm text-on-surface"><?php echo htmlspecialchars($e['NOMBRE']); ?></span>
                                <span class="material-symbols-outlined text-lg text-primary hidden group-has-[:checked]/estampado:inline" aria-hidden="true">check_circle</span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>

                    <!-- Cantidad -->
                    <div>
                        <label for="inputCantidad" class="block text-xs font-bold text-on-surface uppercase tracking-wider mb-3">Cantidad</label>
                        <div class="flex items-center gap-2 w-40">
                            <button type="button" onclick="ajustarCantidad(-1)" aria-label="Quitar una unidad"
                                    class="w-11 h-11 flex-shrink-0 flex items-center justify-center border border-outline-variant rounded-lg text-on-surface hover:border-primary hover:text-primary transition-colors">−</button>
                            <input type="number" id="inputCantidad" name="cantidad" value="1" required
                                   class="w-full h-11 text-center px-2 bg-white border border-outline-variant rounded-lg text-on-surface tabular-nums focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" min="1" max="999" step="1" inputmode="numeric" data-regla="entero" data-etiqueta="La cantidad" data-aviso-max="Puedes agregar como máximo {max} de esta talla y color (según las unidades disponibles).">
                            <button type="button" onclick="ajustarCantidad(1)" aria-label="Agregar una unidad"
                                    class="w-11 h-11 flex-shrink-0 flex items-center justify-center border border-outline-variant rounded-lg text-on-surface hover:border-primary hover:text-primary transition-colors">+</button>
                        </div>
                        <p id="stockDisponible" class="text-xs text-on-surface-variant mt-2" aria-live="polite"></p>
                    </div>

                    <div class="flex flex-col gap-3">
                        <button type="submit" name="btnagregar_item" value="1" id="btnAgregarCarrito"
                                class="w-full py-3.5 bg-primary text-on-primary font-bold uppercase tracking-widest text-sm rounded-lg hover:bg-surface-tint active:scale-[0.98] transition-all flex justify-center items-center gap-2 shadow-md disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-primary disabled:active:scale-100">
                            <span class="material-symbols-outlined" aria-hidden="true">add_shopping_cart</span>
                            <span id="textoBtnAgregar">Agregar al carrito</span>
                        </button>
                        <button type="submit" name="btnagregar_item" value="2" id="btnComprarAhora"
                                onclick="if (typeof USUARIO_LOGUEADO_JS !== 'undefined' && !USUARIO_LOGUEADO_JS) { event.preventDefault(); avisarLoginRequerido(); }"
                                class="w-full py-3.5 border-2 border-primary text-primary font-bold uppercase tracking-widest text-sm rounded-lg hover:bg-primary hover:text-on-primary transition-colors disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-transparent disabled:hover:text-primary">
                            Comprar ahora
                        </button>
                        <?php if (count($carrito) > 0): ?>
                        <button type="button" onclick="mostrarSeccionPago()" class="self-center inline-flex items-center gap-1.5 text-sm font-bold text-primary hover:underline py-1">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">shopping_cart</span>
                            Ver mi carrito (<?php $u = array_sum(array_column($carrito, 'cantidad')); echo $u === 1 ? '1 artículo' : $u . ' artículos'; ?>)
                        </button>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="mt-6 bg-surface-container-low px-4 py-3 rounded-lg flex items-start gap-3 text-sm text-on-surface-variant">
                    <span class="material-symbols-outlined text-primary mt-0.5" aria-hidden="true">local_shipping</span>
                    <span>El total que verás al confirmar es el valor final, sin cobros adicionales. Entrega en 2 a 5 días hábiles desde el despacho; síguela en <a href="<?php echo $ruta_cliente; ?>rastreo.php" class="text-primary font-bold hover:underline">Rastreo de pedido</a>.</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Guia de tallas (mismo contenido que la ficha de producto) -->
<div id="modalTallas" class="hidden fixed inset-0 bg-black/50 z-[60] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="tituloGuiaTallas"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="bg-surface-container-lowest rounded-xl shadow-xl max-w-md w-full p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 id="tituloGuiaTallas" class="font-bold text-on-surface">Guía de tallas</h2>
            <button type="button" onclick="document.getElementById('modalTallas').classList.add('hidden')" class="w-9 h-9 flex items-center justify-center rounded-full text-on-surface-variant hover:bg-surface-container-high" aria-label="Cerrar">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>
        <p class="text-sm text-on-surface-variant leading-relaxed">
            Las tallas mostradas corresponden a la referencia estándar de cada producto. Si tienes dudas sobre cuál elegir para tu talla habitual,
            escríbenos desde <a href="<?php echo $ruta_cliente; ?>soporte.php" class="text-primary font-bold hover:underline">Soporte</a> y te ayudamos antes de que confirmes tu pedido.
        </p>
    </div>
</div>

<script id="grupos-producto-data" type="application/json"><?php echo json_encode($grupos_producto, JSON_UNESCAPED_UNICODE); ?></script>
<script id="todos-colores-data" type="application/json"><?php echo json_encode($todos_los_colores, JSON_UNESCAPED_UNICODE); ?></script>
<script>
(function () {
    var RUTA_RAIZ_JS = <?php echo json_encode($ruta_raiz); ?>;
    var RUTA_CLIENTE_JS = <?php echo json_encode($ruta_cliente); ?>;
    var grupos = JSON.parse(document.getElementById('grupos-producto-data').textContent || '[]');
    var todosColores = JSON.parse(document.getElementById('todos-colores-data').textContent || '[]');
    var grupoActual = null;
    var idColorActual = null;
    var idTallaActual = null;

    function $(id) { return document.getElementById(id); }
    function fmtPrecio(n) { return '$' + Math.round(n).toLocaleString('es-CO'); }
    function hexValido(hex) { return typeof hex === 'string' && /^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/.test(hex); }
    function rutaImagen(img) { return /^https?:\/\//i.test(img) ? img : (RUTA_RAIZ_JS + img.replace(/^\//, '')); }
    function buscarGrupo(nombre) {
        for (var i = 0; i < grupos.length; i++) { if (grupos[i].nombre === nombre) return grupos[i]; }
        return null;
    }

    // ---------- foto grande y miniaturas ----------
    // tipo: 'imagen' (por defecto) o 'video'. El video se muestra con sus controles; al cambiar de miniatura se pausa.
    function mostrarFoto(src, tipo) {
        var imgEl = $('heroImagen'), iconoEl = $('heroIcono'), videoEl = $('heroVideo');
        var esVideo = tipo === 'video';
        videoEl.pause();
        videoEl.classList.toggle('hidden', !(src && esVideo));
        if (src && esVideo) {
            videoEl.src = rutaImagen(src);
            videoEl.setAttribute('aria-label', 'Video de ' + grupoActual.nombre);
            var r = videoEl.play(); if (r) r.catch(function () {}); // se pide al tocar la miniatura
            imgEl.classList.add('hidden');
            iconoEl.classList.add('hidden');
        } else if (src) {
            videoEl.removeAttribute('src');
            imgEl.src = rutaImagen(src);
            imgEl.alt = grupoActual.nombre;
            imgEl.classList.remove('hidden');
            iconoEl.classList.add('hidden');
            if (window.MicelEsqueleto) MicelEsqueleto.vigilar(imgEl); // esqueleto mientras llega la foto
        } else {
            imgEl.classList.add('hidden');
            iconoEl.classList.remove('hidden');
            iconoEl.textContent = grupoActual.icono;
        }
        Array.prototype.forEach.call($('miniaturas').children, function (b) {
            var activa = b.getAttribute('data-src') === src;
            b.setAttribute('aria-pressed', String(activa));
            b.classList.toggle('border-primary', activa);
            b.classList.toggle('border-2', activa);
            b.classList.toggle('border-outline-variant', !activa);
        });
    }

    // Miniaturas: una por cada foto distinta de las variantes (p. ej. una por color) y luego las fotos y videos de
    // la galeria del panel. Con un solo elemento no se muestran.
    function pintarMiniaturas() {
        var cont = $('miniaturas'), vistas = {}, items = [];
        grupoActual.variantes.forEach(function (v) {
            if (v.imagen && !vistas[v.imagen]) { vistas[v.imagen] = true; items.push({ src: v.imagen, tipo: 'imagen', color: v.id_color, nombre: v.color }); }
        });
        (grupoActual.medios || []).forEach(function (m) {
            if (!vistas[m.url]) { vistas[m.url] = true; items.push({ src: m.url, tipo: m.tipo, color: null, nombre: '' }); }
        });
        cont.innerHTML = '';
        cont.classList.toggle('hidden', items.length < 2);
        if (items.length < 2) return;
        var nFoto = 0, nVideo = 0;
        items.slice(0, 12).forEach(function (f) {
            var b = document.createElement('button');
            b.type = 'button';
            b.setAttribute('data-src', f.src);
            b.setAttribute('aria-label', f.tipo === 'video' ? 'Video ' + (++nVideo) : 'Foto ' + (++nFoto) + (f.nombre ? ' (' + f.nombre + ')' : ''));
            b.className = 'relative aspect-square bg-[#fff] border border-outline-variant rounded-xl overflow-hidden hover:border-primary transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary';
            if (f.tipo === 'video') {
                var vid = document.createElement('video');
                vid.src = rutaImagen(f.src) + '#t=0.5'; vid.muted = true; vid.preload = 'metadata'; vid.setAttribute('playsinline', '');
                vid.className = 'w-full h-full object-cover pointer-events-none';
                var play = document.createElement('span');
                play.className = 'absolute inset-0 flex items-center justify-center bg-[#000]/25';
                play.innerHTML = '<span class="material-symbols-outlined filled text-[#fff] text-4xl" aria-hidden="true">play_circle</span>';
                b.appendChild(vid); b.appendChild(play);
            } else {
                var im = document.createElement('img');
                im.src = rutaImagen(f.src); im.alt = ''; im.loading = 'lazy'; im.className = 'w-full h-full object-contain p-2';
                b.appendChild(im);
            }
            b.addEventListener('click', function () {
                var cambiaColor = f.color !== null && f.color !== idColorActual && grupoActual.variantes.some(function (v) { return v.id_color === f.color; });
                if (cambiaColor) { idColorActual = f.color; pintarSwatches(); pintarTallas(); }
                mostrarFoto(f.src, f.tipo);
            });
            cont.appendChild(b);
        });
    }

    // ---------- calificacion ----------
    function pintarEstrellas(promedio, total) {
        var cont = $('ratingEstrellas');
        cont.innerHTML = '';
        for (var i = 1; i <= 5; i++) {
            var span = document.createElement('span');
            span.className = 'material-symbols-outlined text-xl' + (i <= Math.round(promedio) ? ' filled' : '');
            span.textContent = 'star';
            cont.appendChild(span);
        }
        var enlace = $('ratingTexto');
        enlace.textContent = total > 0 ? '(' + total + (total === 1 ? ' reseña' : ' reseñas') + ')' : 'Sin reseñas todavía';
        enlace.href = RUTA_CLIENTE_JS + 'resenas.php?producto=' + grupoActual.id_muestra;
        enlace.setAttribute('aria-label', (total > 0 ? 'Calificación ' + promedio + ' de 5, ' + total + ' reseñas' : 'Sin reseñas todavía') + ': ver o escribir reseñas');
    }

    // ---------- color ----------
    // Solo se puede elegir color si el producto viene en mas de uno real, o si es personalizado (a gusto, bajo pedido).
    // Con un solo color de fabrica se muestra su muestra fija, sin boton.
    function pintarSwatches() {
        var cont = $('colorSwatches'), nota = $('colorNota');
        cont.innerHTML = '';
        if (grupoActual.color_personalizado) {
            nota.textContent = 'Producto personalizado: elige el color que prefieras (queda bajo pedido).';
            nota.classList.remove('hidden');
            todosColores.forEach(function (c) {
                if (String(c.NOMBRE).toLowerCase() === 'personalizado' || String(c.NOMBRE).toLowerCase() === 'predefinido') return;
                pintarUnSwatch(cont, c.ID, c.NOMBRE, c.CODIGO_HEX, true);
            });
        } else if (grupoActual.colores_disponibles.length > 1) {
            nota.classList.add('hidden');
            grupoActual.colores_disponibles.forEach(function (c) { pintarUnSwatch(cont, c.id, c.nombre, c.hex, true); });
        } else {
            nota.classList.add('hidden');
            var unico = grupoActual.color_unico;
            if (unico) { idColorActual = unico.id; pintarUnSwatch(cont, unico.id, unico.nombre, unico.hex, false); }
        }
        var nombre = '';
        if (grupoActual.color_personalizado) {
            var elegido = todosColores.find(function (c) { return c.ID === idColorActual; });
            nombre = elegido ? elegido.NOMBRE : 'A elección';
        } else if (grupoActual.color_unico) { nombre = grupoActual.color_unico.nombre + ' (color de fábrica)'; }
        else { var sel = grupoActual.colores_disponibles.find(function (c) { return c.id === idColorActual; }); nombre = sel ? sel.nombre : ''; }
        $('colorNombre').textContent = nombre;
    }

    function pintarUnSwatch(cont, idColor, nombre, hex, elegible) {
        var activo = idColor === idColorActual;
        var el = document.createElement(elegible ? 'button' : 'span');
        if (elegible) {
            el.type = 'button';
            el.setAttribute('aria-pressed', String(activo));
            el.addEventListener('click', function () { idColorActual = idColor; pintarSwatches(); pintarTallas(); fotoDelColor(); });
        } else {
            el.setAttribute('role', 'img');
        }
        el.setAttribute('aria-label', 'Color ' + nombre);
        el.title = nombre;
        el.className = 'w-10 h-10 rounded-full flex-shrink-0 border border-black/10 transition-shadow ' +
            (activo ? 'ring-2 ring-primary ring-offset-2 ring-offset-surface-container-lowest' : (elegible ? 'hover:ring-2 hover:ring-outline-variant hover:ring-offset-2 hover:ring-offset-surface-container-lowest' : ''));
        el.style.cssText = hexValido(hex) ? 'background-color:' + hex + ';' : 'background:conic-gradient(from 90deg,#ff0000,#ffa500,#ffff00,#008000,#003366,#800080,#ff0000);';
        cont.appendChild(el);
    }

    // Al cambiar de color, si ese color tiene su propia foto, se muestra.
    function fotoDelColor() {
        var v = grupoActual.variantes.find(function (x) { return x.id_color === idColorActual && x.imagen; });
        if (v) mostrarFoto(v.imagen);
    }

    // ---------- talla ----------
    // Cuadricula con todas las tallas del producto; las agotadas quedan tachadas y deshabilitadas. Con una sola
    // talla (incluida "Talla unica") se muestra como dato fijo.
    function varianteDeTalla(idTalla) {
        return grupoActual.variantes.find(function (v) { return v.id_talla === idTalla && v.id_color === idColorActual; })
            || grupoActual.variantes.find(function (v) { return v.id_talla === idTalla; });
    }

    function pintarTallas() {
        var grid = $('tallaGrid'), nota = $('tallaNota');
        grid.innerHTML = '';
        var tallas = grupoActual.tallas_disponibles.length > 1 ? grupoActual.tallas_disponibles : [];
        $('btnGuiaTallas').classList.toggle('hidden', tallas.length === 0);

        if (tallas.length === 0) {
            var unica = grupoActual.talla_unica;
            var chip = document.createElement('span');
            chip.className = 'col-span-2 h-11 px-3 flex items-center justify-center rounded-lg border-2 border-primary bg-primary-container/10 text-sm font-bold text-on-surface';
            chip.textContent = unica ? unica.nombre : '—';
            grid.appendChild(chip);
            nota.classList.add('hidden');
            var v0 = grupoActual.variantes.find(function (v) { return v.id_color === idColorActual; }) || grupoActual.variantes[0];
            idTallaActual = v0 ? v0.id_talla : null;
            if (v0) elegirVariante(v0.id);
            return;
        }

        // Talla a dejar elegida: la misma de antes si sigue con unidades; si no, la primera con unidades.
        var actual = tallas.find(function (t) { var v = varianteDeTalla(t.id); return t.id === idTallaActual && v && v.stock > 0; });
        var primeraConStock = tallas.find(function (t) { var v = varianteDeTalla(t.id); return v && v.stock > 0; });
        var elegida = actual || primeraConStock || tallas[0];
        var agotadas = 0;

        tallas.forEach(function (t) {
            var v = varianteDeTalla(t.id);
            var agotada = !v || v.stock <= 0;
            if (agotada) agotadas++;
            var b = document.createElement('button');
            b.type = 'button';
            b.textContent = t.nombre;
            var esElegida = t.id === elegida.id;
            b.setAttribute('aria-pressed', String(esElegida && !agotada));
            b.setAttribute('aria-label', 'Talla ' + t.nombre + (agotada ? ', agotada' : ''));
            b.className = 'h-11 px-2 rounded-lg text-sm transition-colors ' + (agotada
                ? 'border border-outline-variant bg-surface-container text-outline line-through cursor-not-allowed'
                : esElegida ? 'border-2 border-primary bg-primary-container/15 font-bold text-on-surface'
                            : 'border border-outline-variant text-on-surface hover:border-primary');
            if (agotada) { b.disabled = true; }
            else { b.addEventListener('click', function () { idTallaActual = t.id; pintarTallas(); }); }
            grid.appendChild(b);
        });
        nota.textContent = agotadas ? 'Las tallas tachadas están agotadas por ahora.' : '';
        nota.classList.toggle('hidden', !agotadas);

        idTallaActual = elegida.id;
        var ve = varianteDeTalla(elegida.id);
        // Si esa talla solo existe en otro color, el color elegido pasa a ser ese (lo que se compra es la variante).
        if (ve && ve.id_color !== idColorActual && !grupoActual.color_personalizado) { idColorActual = ve.id_color; pintarSwatches(); fotoDelColor(); }
        if (ve) elegirVariante(ve.id);
    }

    // ---------- variante elegida: precio, estado, stock y botones ----------
    function elegirVariante(id) {
        var v = grupoActual.variantes.find(function (x) { return x.id === id; });
        if (!v) return;
        $('inputIdProducto').value = v.id;
        $('precioProducto').textContent = fmtPrecio(v.precio);
        // Oferta vigente: precio normal tachado y la insignia con el porcentaje.
        $('precioNormalProducto').textContent = v.oferta ? 'Antes ' + fmtPrecio(v.precio_normal) : '';
        $('precioNormalProducto').classList.toggle('hidden', !v.oferta);
        $('ofertaProducto').textContent = v.oferta ? '-' + v.oferta + ' %' : '';
        $('ofertaProducto').classList.toggle('hidden', !v.oferta);
        $('precioProducto').classList.toggle('precio-oferta-valor', !!v.oferta);
        var badge = $('heroBadge');
        badge.className = badge.className.replace(/bg-\S+-container|text-on-\S+-container/g, '').trim();
        if (v.stock <= 0) { badge.textContent = 'Agotado'; badge.classList.add('bg-error-container', 'text-on-error-container'); }
        else if (v.stock <= 5) { badge.textContent = 'Pocas unidades'; badge.classList.add('bg-secondary-container', 'text-on-secondary-container'); }
        else { badge.textContent = v.personalizable ? 'Personalizable' : 'Disponible'; badge.classList.add('bg-tertiary-container', 'text-on-tertiary-container'); }

        // Sin unidades libres no se deja agregar ni comprar (el servidor igual lo revisa al confirmar).
        var btn = $('btnAgregarCarrito'), comprar = $('btnComprarAhora'), texto = $('textoBtnAgregar');
        var inputCantidad = $('inputCantidad'), infoStock = $('stockDisponible');
        var enCarrito = v.en_carrito || 0;
        var libre = Math.max(0, v.stock - enCarrito);
        var sinStock = v.stock <= 0;
        btn.disabled = comprar.disabled = libre === 0;
        texto.textContent = sinStock ? 'Agotado por el momento' : (libre === 0 ? 'Ya está todo en tu carrito' : 'Agregar al carrito');
        // El maximo es lo que aun se puede agregar de ESTA variante (tope 999, igual que el servidor); sin unidades
        // el campo conserva un maximo valido (1) porque los botones ya quedan deshabilitados.
        var maximo = Math.max(1, Math.min(libre, 999));
        inputCantidad.max = maximo;
        var cant = parseInt(inputCantidad.value, 10);
        if (!(cant >= 1)) { inputCantidad.value = 1; } else if (cant > maximo) { inputCantidad.value = maximo; }
        if (window.MicelValidacion && MicelValidacion.revisar) { MicelValidacion.revisar(inputCantidad); }
        if (sinStock) { infoStock.textContent = 'Sin unidades disponibles en esta talla y color.'; }
        else if (enCarrito > 0 && libre === 0) { infoStock.textContent = 'Ya tienes en el carrito todas las unidades disponibles (' + v.stock + ').'; }
        else if (enCarrito > 0) { infoStock.textContent = 'Disponibles: ' + v.stock + ' (ya tienes ' + enCarrito + ' en el carrito; puedes agregar ' + libre + ').'; }
        else { infoStock.textContent = v.stock === 1 ? 'Queda 1 unidad disponible.' : 'Disponibles: ' + v.stock + ' unidades.'; }
    }

    // ---------- producto ----------
    function seleccionarGrupo(nombre) {
        grupoActual = buscarGrupo(nombre);
        if (!grupoActual) return;
        $('selectGrupo').value = nombre;
        $('nombreProducto').textContent = grupoActual.nombre;
        $('descripcionProducto').textContent = grupoActual.descripcion;
        pintarEstrellas(grupoActual.rating_promedio, grupoActual.rating_total);

        // Estampado: solo prendas de ropa personalizables (permite_estampado()). Al ocultarlo se vuelve a
        // "Sin estampado" para no enviar uno elegido antes en otro producto.
        var bloque = $('bloqueEstampado');
        bloque.classList.toggle('hidden', !grupoActual.mostrar_estampado);
        if (!grupoActual.mostrar_estampado) { bloque.querySelector('input[name="id_estampado"][value=""]').checked = true; }

        // Se prefiere un color que tenga unidades.
        var conStock = grupoActual.variantes.find(function (v) { return v.stock > 0; });
        idColorActual = conStock ? conStock.id_color : (grupoActual.variantes[0] ? grupoActual.variantes[0].id_color : null);
        idTallaActual = null;

        pintarMiniaturas();
        var conFoto = grupoActual.variantes.find(function (v) { return v.id_color === idColorActual && v.imagen; });
        // Sin foto principal, se abre con la primera foto de la galeria (si la hay) en vez del icono.
        var primeraGaleria = (grupoActual.medios || []).filter(function (m) { return m.tipo === 'imagen'; })[0];
        mostrarFoto(conFoto ? conFoto.imagen : (grupoActual.imagen || (primeraGaleria ? primeraGaleria.url : null)));
        pintarSwatches();
        pintarTallas();
    }

    var selectGrupo = $('selectGrupo');
    selectGrupo.innerHTML = grupos.map(function (g) {
        return '<option value="' + g.nombre.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;') + '">'
            + g.nombre.replace(/&/g, '&amp;').replace(/</g, '&lt;') + ' · ' + String(g.marca).replace(/&/g, '&amp;').replace(/</g, '&lt;') + '</option>';
    }).join('');
    selectGrupo.addEventListener('change', function (e) { seleccionarGrupo(e.target.value); });

    if (grupos.length) {
        var nombreInicial = <?php echo json_encode($ultimo_producto_seleccionado); ?>;
        var grupoInicial = nombreInicial ? buscarGrupo(nombreInicial) : null;
        // Sin uno elegido antes, se abre el primero que tenga unidades (no "AGOTADO" como primera impresion).
        var conStock = grupos.find(function (g) { return g.variantes.some(function (v) { return v.stock - v.en_carrito > 0; }); });
        seleccionarGrupo(grupoInicial ? grupoInicial.nombre : (conStock || grupos[0]).nombre);
    }
})();
</script>

<?php require __DIR__ . '/pago_vista.php'; // carrito y "Finaliza tu compra" (estilo Mercado Libre) ?>


<script>
    // Botones - y +: la cantidad se queda entre 1 y las unidades disponibles de la variante elegida,
    // y se vuelve a validar el campo (antes quedaba pegado el aviso calculado con el valor anterior).
    function ajustarCantidad(delta) {
        var input = document.getElementById('inputCantidad');
        var maximo = parseInt(input.max, 10) || 999;
        var actual = parseInt(input.value, 10);
        if (!(actual >= 1)) { actual = 1; delta = 0; }
        var valor = Math.min(maximo, Math.max(1, actual + delta));
        input.value = valor;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        if (window.MicelValidacion && MicelValidacion.avisar) {
            if (delta > 0 && actual + delta > maximo) {
                MicelValidacion.avisar(input, 'Puedes agregar como máximo ' + maximo + ' de esta talla y color (según las unidades disponibles).');
            } else if (delta < 0 && actual + delta < 1) {
                MicelValidacion.avisar(input, 'La cantidad mínima es 1.');
            }
        }
    }
</script>
<!-- Vista de pago como paso aparte: la seccion de "Confirmar pedido" empieza
     oculta (ver clase "hidden" en <section id="carritoActual">) y solo se
     muestra -- sola, sin lo demas -- cuando el cliente le da clic a "Ir a
     pagar" (desde el carrito de la cabecera o desde el boton de esta pagina). -->
<script>
function mostrarSeccionPago(paso) {
    ['vistaCompra1', 'vistaCompra2'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) { el.classList.add('hidden'); }
    });
    var carrito = document.getElementById('carritoActual');
    if (carrito) { carrito.classList.remove('hidden'); }
    if (window.irAPasoPago) { window.irAPasoPago(paso || 'carrito'); }
    window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}

function volverAVistaCompra() {
    ['vistaCompra1', 'vistaCompra2'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) { el.classList.remove('hidden'); }
    });
    var carrito = document.getElementById('carritoActual');
    if (carrito) { carrito.classList.add('hidden'); }
    window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
}

// Si se llega desde el enlace "Ir a pagar" del carrito en la cabecera
// (pedidos.php#pagar), o si el intento de pago anterior fallo y hay que
// volver a mostrar el error, la vista de pago se abre sola al cargar.
// OJO: el hash #pagar por si solo NO alcanza -- tiene que haber ademas algo
// en el carrito, si no (ej. justo despues de completar una compra, cuando
// el carrito ya quedo vacio) se limpia la URL en vez de abrir un paso de
// pago vacio y confuso.
var HAY_CARRITO_JS = <?php echo count($carrito) > 0 ? 'true' : 'false'; ?>;

function evaluarHashPago() {
    if (window.location.hash !== '#pagar') { return; }
    if (HAY_CARRITO_JS && document.getElementById('carritoActual')) {
        mostrarSeccionPago();
    } else {
        history.replaceState(null, '', window.location.pathname + window.location.search);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    <?php if ($mostrar_aviso_login): ?>
    if (typeof avisarLoginRequerido === 'function') { avisarLoginRequerido(); }
    <?php endif; ?>
    if (<?php echo $abrir_pago_de_entrada ? 'true' : 'false'; ?> && document.getElementById('carritoActual')) {
        mostrarSeccionPago(<?php echo json_encode($paso_pago_de_entrada); ?>);
    } else {
        evaluarHashPago();
    }
});
// ...y tambien si el hash cambia SIN recargar la pagina (ej. si ya estabas
// en pedidos.php y le diste clic a "Ir a pagar" desde el menu del carrito:
// el navegador no recarga porque es la misma pagina, solo cambia el hash).
window.addEventListener('hashchange', evaluarHashPago);
</script>

<?php require __DIR__ . '/footer.php'; ?>
