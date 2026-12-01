<?php
/**
 * Botones de "Tallas en que viene" y "Colores en que viene", compartidos por Nuevo producto y Editar producto.
 * Cada combinacion marcada (talla x color) es una variante: una fila de "productos" con su propio stock.
 * Variables que llegan de la vista que lo incluye:
 * @var array $tamanos          ID, ID_CATEGORIA, TAMAÑOS
 * @var array $colores          ID, NOMBRE, CODIGO_HEX
 * @var array $nombres_cat      ID de categoria => nombre (para agrupar las tallas: Ropa, Calzado...)
 * @var array $tallas_marcadas  ids que salen ya marcados (editar)
 * @var array $colores_marcados
 * @var string $texto_resumen   texto inicial bajo los botones
 * El <form> que lo contiene llama MicelVariantes.revisar(this) al enviar. En Editar, el form lleva
 * data-existentes='[[idTalla, idColor], ...]' y una tabla con <tr data-talla data-color> por variante.
 */
$tallas_por_grupo = [];
foreach ($tamanos as $t) {
    $tallas_por_grupo[mb_convert_case($nombres_cat[$t['ID_CATEGORIA']] ?? 'Otras', MB_CASE_TITLE)][] = $t;
}
$chip = 'peer-checked:border-primary peer-checked:border-2 peer-checked:bg-primary-container/20 peer-checked:font-bold peer-focus-visible:ring-2 peer-focus-visible:ring-primary';
?>
<fieldset>
    <legend class="block text-sm font-medium text-on-surface-variant mb-1">Tallas en que viene</legend>
    <div class="flex flex-col gap-3 border border-surface-variant rounded-lg p-3">
        <?php foreach ($tallas_por_grupo as $grupo => $lista): ?>
            <div data-grupo-tallas>
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-bold text-on-surface-variant uppercase tracking-wide"><?php echo htmlspecialchars($grupo); ?></span>
                    <?php if (count($lista) > 2): ?>
                        <button type="button" onclick="MicelVariantes.marcarTodas(this)" class="text-xs font-bold text-primary hover:underline">Marcar todas</button>
                    <?php endif; ?>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    <?php foreach ($lista as $t): ?>
                        <label class="cursor-pointer">
                            <input type="checkbox" name="tallas[]" value="<?php echo (int)$t['ID']; ?>" class="peer sr-only" onchange="MicelVariantes.contar(this)" <?php echo in_array((int)$t['ID'], $tallas_marcadas, true) ? 'checked' : ''; ?>>
                            <span class="inline-flex min-w-[2.75rem] h-9 px-2 items-center justify-center rounded-lg border border-surface-variant text-sm text-on-surface <?php echo $chip; ?>"><?php echo htmlspecialchars($t['TAMAÑOS']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</fieldset>
<fieldset>
    <legend class="block text-sm font-medium text-on-surface-variant mb-1">Colores en que viene</legend>
    <div class="flex flex-wrap gap-1.5 border border-surface-variant rounded-lg p-3">
        <?php foreach ($colores as $co):
            $hex = preg_match('/^#[0-9A-Fa-f]{3,6}$/', (string)$co['CODIGO_HEX']) ? $co['CODIGO_HEX'] : null; ?>
            <label class="cursor-pointer">
                <input type="checkbox" name="colores[]" value="<?php echo (int)$co['ID']; ?>" class="peer sr-only" onchange="MicelVariantes.contar(this)" <?php echo in_array((int)$co['ID'], $colores_marcados, true) ? 'checked' : ''; ?>>
                <span class="inline-flex h-9 pl-1.5 pr-3 gap-2 items-center rounded-full border border-surface-variant text-sm text-on-surface <?php echo $chip; ?>">
                    <span class="w-6 h-6 rounded-full border border-black/10" style="<?php echo $hex ? 'background-color:' . $hex : 'background:conic-gradient(from 90deg,#f00,#ffa500,#ff0,#008000,#036,#800080,#f00)'; ?>" aria-hidden="true"></span>
                    <?php echo htmlspecialchars($co['NOMBRE']); ?>
                </span>
            </label>
        <?php endforeach; ?>
    </div>
</fieldset>
<p data-resumen-variantes class="text-xs text-on-surface-variant -mt-2" aria-live="polite"><?php echo htmlspecialchars($texto_resumen); ?></p>

<?php if (!defined('MICEL_VARIANTES_JS')): define('MICEL_VARIANTES_JS', true); ?>
<script>
window.MicelVariantes = (function () {
    function ids(form, nombre) {
        return Array.prototype.map.call(form.querySelectorAll('input[name="' + nombre + '[]"]:checked'), function (c) { return c.value; });
    }
    function plural(n, uno, varios) { return n + ' ' + (n === 1 ? uno : varios); }
    // Resume lo que va a pasar al guardar. En Editar ademas atenua las filas que se van a quitar y muestra el stock
    // para las combinaciones nuevas solo si las hay.
    function contar(el) {
        var form = el.closest('form'), t = ids(form, 'tallas'), c = ids(form, 'colores');
        var p = form.querySelector('[data-resumen-variantes]');
        p.classList.remove('text-error');
        var existentes = JSON.parse(form.getAttribute('data-existentes') || 'null');
        if (!existentes) {
            p.textContent = t.length && c.length
                ? (t.length * c.length === 1 ? 'Se creará 1 variante.' : 'Se crearán ' + (t.length * c.length) + ' variantes (' + plural(t.length, 'talla', 'tallas') + ' × ' + plural(c.length, 'color', 'colores') + '). Cada una con su propio stock.')
                : 'Marca al menos una talla y un color.';
            return;
        }
        var hay = {};
        existentes.forEach(function (e) { hay[e[0] + '-' + e[1]] = true; });
        var nuevas = 0, quitadas = 0;
        t.forEach(function (x) { c.forEach(function (y) { if (!hay[x + '-' + y]) nuevas++; }); });
        form.querySelectorAll('tr[data-talla]').forEach(function (tr) {
            var sale = t.indexOf(tr.getAttribute('data-talla')) < 0 || c.indexOf(tr.getAttribute('data-color')) < 0;
            if (sale) quitadas++;
            tr.classList.toggle('opacity-50', sale);
            tr.querySelector('[data-sale]').classList.toggle('hidden', !sale);
            tr.querySelectorAll('input').forEach(function (i) { i.disabled = sale; }); // lo que sale no se envia
        });
        var bloque = form.querySelector('[data-stock-nuevas]');
        if (bloque) bloque.classList.toggle('hidden', !nuevas);
        if (!t.length || !c.length) { p.textContent = 'Marca al menos una talla y un color.'; return; }
        var partes = [];
        if (nuevas) partes.push('Se agregarán ' + plural(nuevas, 'combinación nueva', 'combinaciones nuevas') + '.');
        if (quitadas) partes.push('Se quitarán de la tienda ' + plural(quitadas, 'combinación', 'combinaciones') + ' (las marcadas abajo).');
        p.textContent = partes.length ? partes.join(' ') : 'Cada combinación de talla y color tiene su propio stock (tabla de abajo).';
    }
    function marcarTodas(boton) {
        var cajas = boton.closest('[data-grupo-tallas]').querySelectorAll('input[type=checkbox]');
        var todas = Array.prototype.every.call(cajas, function (c) { return c.checked; });
        cajas.forEach(function (c) { c.checked = !todas; });
        boton.textContent = todas ? 'Marcar todas' : 'Quitar todas';
        contar(boton);
    }
    function revisar(form) {
        var t = ids(form, 'tallas').length, c = ids(form, 'colores').length;
        if (t && c) return true;
        var p = form.querySelector('[data-resumen-variantes]');
        p.textContent = t ? 'Marca al menos un color.' : 'Marca al menos una talla.';
        p.classList.add('text-error');
        p.scrollIntoView({ block: 'center', behavior: 'smooth' });
        return false;
    }
    return { contar: contar, marcarTodas: marcarTodas, revisar: revisar };
})();
</script>
<?php endif; ?>
