<?php
/**
 * Variables que llegan desde ofertas.php.
 * @var array $ofertas
 * @var array $productos_oferta
 * @var array $categorias_oferta
 * @var array|null $flash
 * @var array|null $form
 * @var string $def_inicio
 * @var string $def_fin
 * @var array $reglas_envio
 * @var array|null $form_envio
 */
require_once "layout_top.php";
$elegidos = array_flip($form['productos'] ?? []);
$ESTADOS = [
    'VIGENTE' => ['Vigente', 'bg-tertiary-container text-on-tertiary-container'],
    'PROGRAMADA' => ['Programada', 'bg-secondary-container text-on-secondary-container'],
    'TERMINADA' => ['Terminada', 'bg-surface-variant text-on-surface-variant'],
];
$campo = 'w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none';
?>
    <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
        <h1 class="text-2xl font-extrabold text-on-surface">Ofertas y envío</h1>
        <a href="temporadas.php" class="flex items-center gap-1 text-sm font-bold text-primary hover:underline">
            <span class="material-symbols-outlined text-lg">celebration</span> Diseño de temporada
        </a>
    </div>
    <p class="text-sm text-on-surface-variant mb-6 max-w-3xl">Pon un descuento a productos que ya existen. La tienda muestra el precio normal tachado y el nuevo precio, y lo cobra solo entre la fecha de inicio y la de fin. Al terminar, el producto vuelve solo a su precio normal.</p>

    <?php if (!empty($flash)):
        $icono = strpos($flash['clase'], 'bg-error-container') !== false ? 'error' : (strpos($flash['clase'], 'bg-secondary-container') !== false ? 'warning' : 'check_circle'); ?>
        <div id="avisoControlador" role="status" class="max-w-xl mb-6 <?php echo $flash['clase']; ?> rounded-xl shadow-sm px-4 py-3 text-sm flex items-center gap-2">
            <span class="material-symbols-outlined text-lg"><?php echo $icono; ?></span>
            <?php echo htmlspecialchars($flash['texto']); ?>
        </div>
    <?php endif; ?>

    <!-- Envio gratis (lo que llena la barra del carrito de la tienda) -->
    <form method="POST" class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-5 mb-6 flex flex-col lg:flex-row lg:items-end gap-4" novalidate>
        <?php echo csrf_campo(); ?>
        <div class="lg:w-72">
            <h2 class="font-bold text-on-surface flex items-center gap-2"><span class="material-symbols-outlined text-primary">local_shipping</span> Envío gratis</h2>
            <p class="text-xs text-on-surface-variant mt-1">La barra del carrito se llena hasta este valor. Escribe <b>0</b> para que el envío sea gratis siempre.</p>
        </div>
        <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="envioGratisDesde" class="block text-sm font-medium text-on-surface-variant mb-1">Gratis cuando los productos suman ($)</label>
                <input type="text" inputmode="numeric" id="envioGratisDesde" name="envio_gratis_desde" required maxlength="10" data-regla="entero" data-etiqueta="El valor para envío gratis"
                       value="<?php echo htmlspecialchars((string)($form_envio['desde'] ?? $reglas_envio['gratis_desde'])); ?>" class="<?php echo $campo; ?>">
            </div>
            <div>
                <label for="envioCosto" class="block text-sm font-medium text-on-surface-variant mb-1">Si no llega, el envío cuesta ($)</label>
                <input type="text" inputmode="numeric" id="envioCosto" name="envio_costo" required maxlength="10" data-regla="entero" data-etiqueta="El costo del envío"
                       value="<?php echo htmlspecialchars((string)($form_envio['costo'] ?? $reglas_envio['costo'])); ?>" class="<?php echo $campo; ?>">
            </div>
        </div>
        <button type="submit" name="btnguardar_envio" value="1" class="self-start lg:self-auto flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
            <span class="material-symbols-outlined text-lg">save</span> Guardar envío
        </button>
    </form>

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6 items-start">
        <!-- Formulario: nueva oferta -->
        <form method="POST" id="formOferta" class="xl:col-span-2 bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-5 flex flex-col gap-4">
            <?php echo csrf_campo(); ?>
            <h2 class="font-bold text-on-surface">Nueva oferta</h2>

            <fieldset>
                <legend class="block text-sm font-medium text-on-surface-variant mb-1">Productos</legend>
                <div class="flex gap-2 mb-2">
                    <input type="search" id="buscarProductoOferta" placeholder="Buscar producto o marca" aria-label="Buscar producto o marca" class="<?php echo $campo; ?>">
                    <select id="categoriaOferta" aria-label="Filtrar por categoría" class="border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <option value="">Todas</option>
                        <?php foreach ($categorias_oferta as $c): ?><option value="<?php echo htmlspecialchars($c); ?>"><?php echo htmlspecialchars($c); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-center justify-between text-xs mb-1">
                    <label class="flex items-center gap-2 font-bold text-on-surface-variant cursor-pointer">
                        <input type="checkbox" id="marcarVisibles" class="rounded border-outline text-primary focus:ring-primary"> Marcar los que se ven
                    </label>
                    <span id="contadorOferta" class="text-on-surface-variant" aria-live="polite">0 elegidos</span>
                </div>
                <div class="border border-surface-variant rounded-lg max-h-72 overflow-y-auto divide-y divide-surface-variant" id="listaProductosOferta">
                    <?php foreach ($productos_oferta as $p):
                        $rango = (float)$p['PRECIO_MIN'] === (float)$p['PRECIO_MAX'] ? '$' . number_format((float)$p['PRECIO_MIN'], 0, ',', '.')
                            : '$' . number_format((float)$p['PRECIO_MIN'], 0, ',', '.') . ' – $' . number_format((float)$p['PRECIO_MAX'], 0, ',', '.'); ?>
                        <label class="fila-producto flex items-start gap-3 px-3 py-2 cursor-pointer hover:bg-surface-container-low"
                               data-texto="<?php echo htmlspecialchars(mb_strtolower($p['NOMBRE'] . ' ' . $p['MARCA'])); ?>"
                               data-categoria="<?php echo htmlspecialchars($p['CATEGORIA']); ?>" data-precio="<?php echo (float)$p['PRECIO_MIN']; ?>">
                            <input type="checkbox" name="productos[]" value="<?php echo (int)$p['ID']; ?>" <?php echo isset($elegidos[(int)$p['ID']]) ? 'checked' : ''; ?>
                                   class="mt-0.5 rounded border-outline text-primary focus:ring-primary">
                            <span class="flex-1 min-w-0">
                                <span class="block text-sm font-medium text-on-surface truncate"><?php echo htmlspecialchars($p['NOMBRE']); ?></span>
                                <span class="block text-xs text-on-surface-variant"><?php echo htmlspecialchars($p['MARCA']); ?> · <?php echo htmlspecialchars($p['CATEGORIA']); ?> · <?php echo $rango; ?></span>
                                <?php if ($p['PORCENTAJE']): ?>
                                    <span class="block text-xs font-bold text-secondary">Ya tiene -<?php echo (int)$p['PORCENTAJE']; ?> % hasta <?php echo formatear_fecha($p['FIN'], 'd/m/Y H:i'); ?>: se reemplaza</span>
                                <?php endif; ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                    <p id="sinResultadosOferta" class="hidden px-3 py-4 text-sm text-on-surface-variant text-center">Ningún producto coincide con la búsqueda.</p>
                </div>
                <p id="avisoProductosOferta" class="hidden text-xs text-error mt-1" role="alert"></p>
            </fieldset>

            <div>
                <label for="porcentajeOferta" class="block text-sm font-medium text-on-surface-variant mb-1">Descuento (%)</label>
                <input type="number" id="porcentajeOferta" name="porcentaje" required min="<?php echo OFERTA_PORCENTAJE_MIN; ?>" max="<?php echo OFERTA_PORCENTAJE_MAX; ?>" step="1" inputmode="numeric"
                       value="<?php echo htmlspecialchars($form['porcentaje'] ?? '20'); ?>" data-regla="entero" data-etiqueta="El descuento" class="<?php echo $campo; ?>">
                <p id="ejemploOferta" class="text-xs text-on-surface-variant mt-1" aria-live="polite"></p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="inicioOferta" class="block text-sm font-medium text-on-surface-variant mb-1">Empieza</label>
                    <input type="datetime-local" id="inicioOferta" name="inicio" required value="<?php echo htmlspecialchars($form['inicio'] ?? $def_inicio); ?>" data-etiqueta="La fecha de inicio" class="<?php echo $campo; ?>">
                </div>
                <div>
                    <label for="finOferta" class="block text-sm font-medium text-on-surface-variant mb-1">Termina</label>
                    <input type="datetime-local" id="finOferta" name="fin" required value="<?php echo htmlspecialchars($form['fin'] ?? $def_fin); ?>" data-regla="fecha-fin" data-desde="inicioOferta" data-etiqueta="La fecha de fin" class="<?php echo $campo; ?>">
                </div>
            </div>
            <p class="text-xs text-on-surface-variant">El precio con descuento se redondea hacia abajo a centenas. Si un producto ya tenía oferta, la nueva la reemplaza.</p>
            <button type="submit" name="btnguardar_oferta" value="1" class="self-start flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
                <span class="material-symbols-outlined text-lg">percent</span> Guardar oferta
            </button>
        </form>

        <!-- Lista de ofertas -->
        <div class="xl:col-span-3 bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-surface-variant"><h2 class="font-bold text-on-surface">Ofertas guardadas</h2></div>
            <?php if (!$ofertas): ?>
                <p class="px-5 py-8 text-sm text-on-surface-variant text-center">Todavía no hay ofertas. Crea la primera con el formulario.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                            <th class="px-4 py-2 font-medium">Producto</th><th class="px-4 py-2 font-medium">Precio</th>
                            <th class="px-4 py-2 font-medium">Fechas</th><th class="px-4 py-2 font-medium">Estado</th><th class="px-4 py-2"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-variant">
                    <?php foreach ($ofertas as $o): [$txt_estado, $cls_estado] = $ESTADOS[$o['ESTADO']]; $sin_producto = !(int)$o['VARIANTES_ACTIVAS']; ?>
                        <tr class="<?php echo $o['ESTADO'] === 'TERMINADA' || $sin_producto ? 'opacity-60' : ''; ?>">
                            <td class="px-4 py-2">
                                <div class="font-medium text-on-surface"><?php echo htmlspecialchars($o['NOMBRE']); ?></div>
                                <div class="text-xs text-on-surface-variant"><?php echo htmlspecialchars($o['MARCA']); ?><?php echo $sin_producto ? ' · producto dado de baja' : ''; ?></div>
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap">
                                <span class="font-extrabold text-secondary">-<?php echo (int)$o['PORCENTAJE']; ?> %</span>
                                <?php if ($o['PRECIO_MIN'] !== null): ?>
                                <div class="text-xs text-on-surface-variant"><span class="line-through">$<?php echo number_format((float)$o['PRECIO_MIN'], 0, ',', '.'); ?></span>
                                    → <b class="text-on-surface">$<?php echo number_format(oferta_precio((float)$o['PRECIO_MIN'], (int)$o['PORCENTAJE']), 0, ',', '.'); ?></b></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2 text-xs text-on-surface-variant whitespace-nowrap"><?php echo formatear_fecha($o['INICIO'], 'd/m/Y H:i'); ?><br><?php echo formatear_fecha($o['FIN'], 'd/m/Y H:i'); ?></td>
                            <td class="px-4 py-2"><span class="<?php echo $cls_estado; ?> text-xs font-bold px-2 py-1 rounded-full whitespace-nowrap"><?php echo $txt_estado; ?></span></td>
                            <td class="px-4 py-2 whitespace-nowrap">
                                <form method="POST" class="inline" onsubmit="return confirm('<?php echo $o['ESTADO'] === 'TERMINADA' ? '¿Quitar esta oferta de la lista?' : '¿Terminar esta oferta ahora? El producto vuelve a su precio normal.'; ?>')">
                                    <?php echo csrf_campo(); ?>
                                    <button type="submit" name="terminar_oferta" value="<?php echo (int)$o['ID']; ?>" title="<?php echo $o['ESTADO'] === 'TERMINADA' ? 'Quitar de la lista' : 'Terminar ahora'; ?>"
                                            aria-label="<?php echo ($o['ESTADO'] === 'TERMINADA' ? 'Quitar de la lista la oferta de ' : 'Terminar la oferta de ') . htmlspecialchars($o['NOMBRE']); ?>"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-error-container text-on-error-container hover:opacity-80">
                                        <span class="material-symbols-outlined text-lg"><?php echo $o['ESTADO'] === 'TERMINADA' ? 'delete' : 'block'; ?></span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

<script>
(function () {
    var filas = Array.prototype.slice.call(document.querySelectorAll('#listaProductosOferta .fila-producto'));
    var buscar = document.getElementById('buscarProductoOferta'), categoria = document.getElementById('categoriaOferta');
    var marcar = document.getElementById('marcarVisibles'), contador = document.getElementById('contadorOferta');
    var porcentaje = document.getElementById('porcentajeOferta'), ejemplo = document.getElementById('ejemploOferta');
    var aviso = document.getElementById('avisoProductosOferta');
    function visibles() { return filas.filter(function (f) { return !f.classList.contains('hidden'); }); }
    function marcados() { return filas.filter(function (f) { return f.querySelector('input').checked; }); }
    function pesos(n) { return '$' + Math.round(n).toLocaleString('es-CO'); }
    function actualizar() {
        var m = marcados();
        contador.textContent = m.length + (m.length === 1 ? ' elegido' : ' elegidos');
        var v = visibles();
        marcar.checked = v.length > 0 && v.every(function (f) { return f.querySelector('input').checked; });
        var pct = parseInt(porcentaje.value, 10);
        if (m.length && pct >= <?php echo OFERTA_PORCENTAJE_MIN; ?> && pct <= <?php echo OFERTA_PORCENTAJE_MAX; ?>) {
            var precio = parseFloat(m[0].getAttribute('data-precio'));
            ejemplo.textContent = 'Ejemplo: ' + pesos(precio) + ' queda en ' + pesos(Math.min(precio, Math.max(100, Math.floor(precio * (100 - pct) / 10000) * 100))) + '.';
        } else { ejemplo.textContent = ''; }
        if (m.length) aviso.classList.add('hidden');
    }
    function filtrar() {
        var q = buscar.value.trim().toLowerCase(), c = categoria.value;
        filas.forEach(function (f) {
            var ok = (!q || f.getAttribute('data-texto').indexOf(q) !== -1) && (!c || f.getAttribute('data-categoria') === c);
            f.classList.toggle('hidden', !ok);
        });
        document.getElementById('sinResultadosOferta').classList.toggle('hidden', visibles().length > 0);
        actualizar();
    }
    buscar.addEventListener('input', filtrar);
    categoria.addEventListener('change', filtrar);
    marcar.addEventListener('change', function () { visibles().forEach(function (f) { f.querySelector('input').checked = marcar.checked; }); actualizar(); });
    filas.forEach(function (f) { f.querySelector('input').addEventListener('change', actualizar); });
    porcentaje.addEventListener('input', actualizar);
    document.getElementById('formOferta').addEventListener('submit', function (e) {
        if (!marcados().length) { e.preventDefault(); aviso.textContent = 'Elige al menos un producto.'; aviso.classList.remove('hidden'); buscar.focus(); }
    });
    actualizar();
})();
</script>
<?php require_once "layout_bottom.php"; ?>
