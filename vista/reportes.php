<?php
/**
 * Variables que llegan desde reportes.php antes del require de esta vista.
 * @var float|int $balance
 * @var array $movimientos
 * @var float|int $total_ingresos
 * @var float|int $total_salidas
 * @var array|null $flash
 * @var string $desde
 * @var string $hasta
 */
require_once "layout_top.php";
$qs = http_build_query(array_filter(['desde' => $desde, 'hasta' => $hasta]));
$qs_sufijo = $qs ? ('?' . $qs) : '';
?>
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h1 class="text-2xl font-extrabold text-on-surface">Reportes</h1>
        <div class="flex flex-wrap gap-2">
            <a href="reportes_exportar_pdf.php<?php echo $qs_sufijo; ?>" class="flex items-center gap-1 bg-surface-container-lowest border border-surface-variant text-on-surface px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-container-high transition-colors">
                <span class="material-symbols-outlined text-lg">picture_as_pdf</span> Descargar PDF
            </a>
            <a href="reportes_exportar_csv.php<?php echo $qs_sufijo; ?>" class="flex items-center gap-1 bg-surface-container-lowest border border-surface-variant text-on-surface px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-container-high transition-colors">
                <span class="material-symbols-outlined text-lg">description</span> Descargar CSV
            </a>
            <a href="reportes_exportar_excel.php<?php echo $qs_sufijo; ?>" class="flex items-center gap-1 bg-surface-container-lowest border border-surface-variant text-on-surface px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-container-high transition-colors">
                <span class="material-symbols-outlined text-lg">download</span> Descargar Excel
            </a>
            <button onclick="abrirModal('modalMovimiento')" class="flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
                <span class="material-symbols-outlined text-lg">add</span> Registrar movimiento
            </button>
        </div>
    </div>

    <!-- RNF 4.1: filtro por rango de fechas. Los 3 botones de descarga de arriba
         ya llevan el mismo rango en la URL (?desde=...&hasta=...) para exportar
         exactamente lo que se esta viendo en pantalla. -->
    <form method="GET" class="bg-surface-container-lowest border border-surface-variant rounded-xl p-4 mb-6 flex flex-wrap items-end gap-3">
        <div>
            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wide mb-1">Desde</label>
            <input type="date" name="desde" data-etiqueta="La fecha &quot;Desde&quot;" value="<?php echo htmlspecialchars($desde); ?>" class="border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" id="fechaDesde">
        </div>
        <div>
            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wide mb-1">Hasta</label>
            <input type="date" name="hasta" value="<?php echo htmlspecialchars($hasta); ?>" class="border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" id="fechaHasta" data-regla="fecha-hasta" data-desde="fechaDesde">
        </div>
        <button type="submit" class="bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">Filtrar</button>
        <?php if ($desde || $hasta): ?>
            <a href="reportes.php" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Quitar filtro</a>
        <?php endif; ?>
    </form>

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

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-bold uppercase tracking-wide text-tertiary mb-1">Total ingresos</div>
                <div class="text-xl font-bold text-on-surface">$<?php echo number_format($total_ingresos, 0, ',', '.'); ?></div>
            </div>
            <span class="material-symbols-outlined text-3xl text-tertiary/40">trending_up</span>
        </div>
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-bold uppercase tracking-wide text-error mb-1">Total salidas</div>
                <div class="text-xl font-bold text-on-surface">$<?php echo number_format($total_salidas, 0, ',', '.'); ?></div>
            </div>
            <span class="material-symbols-outlined text-3xl text-error/40">trending_down</span>
        </div>
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl p-5 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs font-bold uppercase tracking-wide text-primary mb-1">Balance</div>
                <div class="text-xl font-bold text-on-surface">$<?php echo number_format($balance, 0, ',', '.'); ?></div>
            </div>
            <span class="material-symbols-outlined text-3xl text-primary/40">account_balance</span>
        </div>
    </div>

    <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-surface-variant"><h2 class="font-bold text-on-surface">Movimientos contables <?php echo ($desde || $hasta) ? '(periodo filtrado)' : '(últimos 100)'; ?></h2></div>
        <div class="overflow-x-auto max-h-[480px] overflow-y-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary" tabindex="0" role="region" aria-label="Movimientos contables">
            <table class="w-full text-sm">
                <thead class="sticky top-0 bg-surface-container-lowest">
                    <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                        <th class="px-5 py-3 font-medium">Fecha</th><th class="px-5 py-3 font-medium">Tipo</th><th class="px-5 py-3 font-medium">Concepto</th><th class="px-5 py-3 font-medium">Monto</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-variant">
                <?php foreach ($movimientos as $m): ?>
                    <?php
                        $es_ingreso = $m['TIPO_MOVIMIENTO'] === 'INGRESO';
                        $concepto = $m['CONCEPTO'] ?: ($m['ID_PEDIDO'] ? 'Venta — Pedido #' . $m['ID_PEDIDO'] : 'Movimiento sin concepto');
                    ?>
                    <tr>
                        <td class="px-5 py-3 text-xs text-on-surface-variant"><?php echo formatear_fecha($m['FECHA_DE_CREACION']); ?></td>
                        <td class="px-5 py-3">
                            <span class="<?php echo $es_ingreso ? 'bg-tertiary-container text-on-tertiary-container' : 'bg-error-container text-on-error-container'; ?> text-xs font-bold px-2 py-1 rounded-full">
                                <?php echo $es_ingreso ? 'Entrada' : 'Salida'; ?>
                            </span>
                        </td>
                        <td class="px-5 py-3 text-on-surface"><?php echo htmlspecialchars($concepto); ?></td>
                        <td class="px-5 py-3 font-medium <?php echo $es_ingreso ? 'text-tertiary' : 'text-error'; ?>">
                            <?php echo $es_ingreso ? '+' : '-'; ?>$<?php echo number_format($m['MONTO'], 0, ',', '.'); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($movimientos) === 0): ?>
                    <tr><td colspan="4" class="px-5 py-6 text-center text-on-surface-variant">Sin movimientos todavía.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: registrar movimiento contable manual -->
    <div id="modalMovimiento" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <form method="POST" class="bg-surface-container-lowest rounded-xl shadow-lg w-full max-w-md"><?php echo csrf_campo(); ?>
            <div class="flex items-center justify-between px-5 py-4 border-b border-surface-variant">
                <h3 class="font-bold text-on-surface">Registrar movimiento contable</h3>
                <button type="button" onclick="cerrarModal('modalMovimiento')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-5 flex flex-col gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Tipo</label>
                    <select name="tipo" data-etiqueta="El tipo de movimiento" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <option value="INGRESO">Entrada (ingreso)</option>
                        <option value="SALIDA">Salida (gasto)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Concepto</label>
                    <input type="text" name="concepto" required placeholder="Ej. Compra de tela, arriendo del local..." class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="150" autocomplete="off" data-regla="texto" data-etiqueta="El concepto" data-min-texto="3" data-letras="3">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Monto</label>
                    <input type="number" name="monto" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" min="0.01" max="999999999" step="0.01" inputmode="decimal" data-regla="dinero" data-etiqueta="El monto">
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 border-t border-surface-variant">
                <button type="button" onclick="cerrarModal('modalMovimiento')" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cancelar</button>
                <button type="submit" name="btnregistrar_movimiento" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Registrar</button>
            </div>
        </form>
    </div>

<?php require_once "layout_bottom.php"; ?>
