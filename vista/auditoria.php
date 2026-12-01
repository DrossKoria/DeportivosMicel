<?php
/**
 * Variables que llegan desde auditoria.php.
 * @var array $registros
 * @var array $TABLAS
 * @var string $tabla
 */
require_once "layout_top.php";
?>
    <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
        <h1 class="text-2xl font-extrabold text-on-surface">Auditoría</h1>
    </div>
    <p class="text-sm text-on-surface-variant mb-6">Quién creó, cambió o dio de baja algo en el panel. Se muestran los últimos 200 registros.</p>

    <form method="GET" class="bg-surface-container-lowest border border-surface-variant rounded-xl p-4 mb-6 flex flex-wrap items-end gap-3">
        <div>
            <label for="filtroTabla" class="block text-xs font-bold text-on-surface-variant uppercase tracking-wide mb-1">Sección</label>
            <select id="filtroTabla" name="tabla" class="border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                <option value="">Todas</option>
                <?php foreach ($TABLAS as $clave => $nombre): ?>
                    <option value="<?php echo htmlspecialchars($clave); ?>" <?php echo $tabla === $clave ? 'selected' : ''; ?>><?php echo htmlspecialchars($nombre); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">Filtrar</button>
    </form>

    <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto max-h-[600px] overflow-y-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary" tabindex="0" role="region" aria-label="Registro de auditoría">
            <table class="w-full text-sm">
                <thead class="sticky top-0 bg-surface-container-lowest">
                    <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                        <th class="px-5 py-3 font-medium">Fecha</th><th class="px-5 py-3 font-medium">Quién</th><th class="px-5 py-3 font-medium">Acción</th><th class="px-5 py-3 font-medium">Sección</th><th class="px-5 py-3 font-medium">Detalle</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-variant">
                <?php foreach ($registros as $r): ?>
                    <tr>
                        <td class="px-5 py-3 text-xs text-on-surface-variant whitespace-nowrap"><?php echo formatear_fecha($r['FECHA']); ?></td>
                        <td class="px-5 py-3 text-on-surface"><?php echo htmlspecialchars($r['NOMBRE'] ?? 'Sistema'); ?><div class="text-xs text-on-surface-variant"><?php echo htmlspecialchars(($r['CORREO'] ?? '') . ($r['IP'] ? ' · ' . $r['IP'] : '')); ?></div></td>
                        <td class="px-5 py-3"><span class="bg-surface-container-high text-on-surface px-2 py-0.5 rounded-full text-xs font-bold"><?php echo htmlspecialchars($r['ACCION']); ?></span></td>
                        <td class="px-5 py-3 text-on-surface whitespace-nowrap"><?php echo htmlspecialchars($TABLAS[$r['TABLA']] ?? $r['TABLA']); ?><?php echo $r['ID_REGISTRO'] ? ' #' . (int)$r['ID_REGISTRO'] : ''; ?></td>
                        <td class="px-5 py-3 text-on-surface"><?php echo nl2br(htmlspecialchars($r['DETALLE'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$registros): ?>
                    <tr><td colspan="5" class="px-5 py-6 text-center text-on-surface-variant">Todavía no hay cambios registrados.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php require_once "layout_bottom.php"; ?>
