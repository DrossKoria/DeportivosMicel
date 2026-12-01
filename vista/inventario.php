<?php
/**
 * Variables que llegan desde inventario.php antes del require de esta vista.
 * @var array $historial
 * @var array $productos
 * @var array|null $flash
 */
require_once "layout_top.php";
?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-extrabold text-on-surface">Inventario</h1>
        <button onclick="abrirModal('modalEntrada')" class="flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
            <span class="material-symbols-outlined text-lg">add</span> Registrar entrada
        </button>
    </div>

    <?php if (!empty($flash)):
        $icono = 'check_circle';
        if (strpos($flash['clase'], 'bg-error-container') !== false) $icono = 'error';
        elseif (strpos($flash['clase'], 'bg-secondary-container') !== false) $icono = 'warning';
    ?>
        <div id="avisoControlador" class="max-w-xl mb-6 <?php echo $flash['clase']; ?> rounded-xl shadow-sm px-4 py-3 text-sm flex items-center gap-2">
            <span class="material-symbols-outlined text-lg"><?php echo $icono; ?></span>
            <?php echo htmlspecialchars($flash['texto']); ?>
        </div>
        <script>
        setTimeout(function() {
            var aviso = document.getElementById('avisoControlador');
            if (aviso) { aviso.style.transition = 'opacity .4s ease'; aviso.style.opacity = '0'; setTimeout(function(){ aviso.remove(); }, 400); }
        }, 4000);
        </script>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-surface-variant"><h2 class="font-bold text-on-surface">Disponibilidad actual</h2></div>
            <div class="overflow-y-auto max-h-[420px] focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary" tabindex="0" role="region" aria-label="Disponibilidad actual">
                <table class="w-full text-sm">
                    <thead class="sticky top-0 bg-surface-container-lowest">
                        <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                            <th class="px-5 py-2 font-medium">Producto</th><th class="px-5 py-2 font-medium">Atributos</th><th class="px-5 py-2 font-medium">Stock</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-variant">
                    <?php foreach ($productos as $p): ?>
                        <?php $stock_clase = $p['STOCK_ACTUAL'] > 5 ? 'bg-tertiary-container text-on-tertiary-container' : ($p['STOCK_ACTUAL'] > 0 ? 'bg-secondary-container text-on-secondary-container' : 'bg-error-container text-on-error-container'); ?>
                        <tr>
                            <td class="px-5 py-2">
                                <div class="text-on-surface"><?php echo htmlspecialchars($p['NOMBRE']); ?></div>
                                <div class="text-xs text-on-surface-variant"><?php echo htmlspecialchars($p['CATEGORIA']); ?></div>
                            </td>
                            <td class="px-5 py-2 text-on-surface-variant"><?php echo htmlspecialchars($p['TAMAÑOS']); ?> / <?php echo htmlspecialchars($p['COLOR']); ?></td>
                            <td class="px-5 py-2"><span class="<?php echo $stock_clase; ?> text-xs font-bold px-2 py-1 rounded-full"><?php echo $p['STOCK_ACTUAL']; ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-surface-variant"><h2 class="font-bold text-on-surface">Historial de entradas (últimas 30)</h2></div>
            <div class="overflow-y-auto max-h-[420px] focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary" tabindex="0" role="region" aria-label="Historial de entradas">
                <table class="w-full text-sm">
                    <thead class="sticky top-0 bg-surface-container-lowest">
                        <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                            <th class="px-5 py-2 font-medium">Fecha</th><th class="px-5 py-2 font-medium">Producto</th><th class="px-5 py-2 font-medium">Cant.</th><th class="px-5 py-2 font-medium">Motivo</th><th class="px-5 py-2 font-medium">Por</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-variant">
                    <?php foreach ($historial as $h): ?>
                        <tr>
                            <td class="px-5 py-2 text-xs text-on-surface-variant"><?php echo formatear_fecha($h['FECHA_DE_CREACION']); ?></td>
                            <td class="px-5 py-2 text-on-surface"><?php echo htmlspecialchars($h['PRODUCTO']); ?></td>
                            <td class="px-5 py-2"><span class="bg-tertiary-container text-on-tertiary-container text-xs font-bold px-2 py-1 rounded-full"><?php echo $h['CANTIDAD']; ?></span></td>
                            <td class="px-5 py-2 text-xs text-on-surface-variant"><?php echo htmlspecialchars($h['MOTIVO']); ?></td>
                            <td class="px-5 py-2 text-xs text-on-surface-variant"><?php echo htmlspecialchars($h['USUARIO'] ?? '—'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($historial) === 0): ?>
                        <tr><td colspan="5" class="px-5 py-6 text-center text-on-surface-variant">Sin entradas todavía.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal: registrar entrada -->
    <div id="modalEntrada" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <form method="POST" class="bg-surface-container-lowest rounded-xl shadow-lg w-full max-w-md"><?php echo csrf_campo(); ?>
            <div class="flex items-center justify-between px-5 py-4 border-b border-surface-variant">
                <h3 class="font-bold text-on-surface">Registrar entrada de mercancía</h3>
                <button type="button" onclick="cerrarModal('modalEntrada')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-5 flex flex-col gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Producto</label>
                    <select name="id_producto" data-etiqueta="El producto" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <?php foreach ($productos as $p): ?>
                            <option value="<?php echo $p['ID']; ?>"><?php echo htmlspecialchars($p['NOMBRE']); ?> (<?php echo htmlspecialchars($p['TAMAÑOS']); ?>/<?php echo htmlspecialchars($p['COLOR']); ?>) — stock: <?php echo $p['STOCK_ACTUAL']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Cantidad</label>
                    <input type="number" name="cantidad" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" min="1" max="100000" step="1" inputmode="numeric" data-regla="entero" data-etiqueta="La cantidad">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Motivo</label>
                    <input type="text" name="motivo" placeholder="Ej. Compra a proveedor" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="150" data-regla="texto" data-etiqueta="El motivo" data-min-texto="3" data-letras="2">
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 border-t border-surface-variant">
                <button type="button" onclick="cerrarModal('modalEntrada')" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cancelar</button>
                <button type="submit" name="btnregistrar_entrada" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Registrar</button>
            </div>
        </form>
    </div>

<?php require_once "layout_bottom.php"; ?>
