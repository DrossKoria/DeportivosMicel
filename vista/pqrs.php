<?php
/**
 * Variables que llegan desde pqrs.php antes del require de esta vista.
 * @var array $pqrs
 * @var string $filtro
 * @var bool $sin_tabla
 * @var array|null $flash
 */
require_once "layout_top.php";

// Fecha limite de respuesta: se suman dias habiles saltando sabados y domingos. Los festivos no se
// descuentan, asi que la fecha que se muestra es igual o ANTERIOR al plazo legal real (nunca se pasa).
function pqrs_vence(string $creado, int $dias): string {
    $f = new DateTime($creado);
    while ($dias > 0) {
        $f->modify('+1 day');
        if ((int)$f->format('N') < 6) { $dias--; }
    }
    return $f->format('Y-m-d');
}
$badge = ['Recibida' => 'bg-secondary-container text-on-secondary-container', 'En trámite' => 'bg-primary-container text-on-primary-container', 'Resuelta' => 'bg-tertiary-container text-on-tertiary-container'];
$hoy = (new DateTime('now', new DateTimeZone('America/Bogota')))->format('Y-m-d'); // hoy en Bogota, como el resto del sistema
?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-extrabold text-on-surface">PQRS</h1>
    </div>

    <?php if (!empty($flash)): ?>
        <div id="avisoControlador" class="max-w-xl mb-6 <?php echo $flash['clase']; ?> rounded-xl shadow-sm px-4 py-3 text-sm"><?php echo htmlspecialchars($flash['texto']); ?></div>
    <?php endif; ?>

    <?php if ($sin_tabla): ?>
        <div class="max-w-xl bg-error-container text-on-error-container rounded-xl px-4 py-3 text-sm mb-6"><?php echo htmlspecialchars(PQRS_MSG_SIN_TABLA); ?></div>
    <?php endif; ?>

    <div class="flex flex-wrap gap-2 mb-6">
        <a href="pqrs.php" class="px-4 py-2 rounded-full text-sm font-medium <?php echo $filtro === '' ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-surface-variant text-on-surface-variant hover:bg-surface-container-high'; ?>">Todas</a>
        <?php foreach (PQRS_ESTADOS as $est): ?>
            <a href="pqrs.php?estado=<?php echo urlencode($est); ?>" class="px-4 py-2 rounded-full text-sm font-medium <?php echo $filtro === $est ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-surface-variant text-on-surface-variant hover:bg-surface-container-high'; ?>"><?php echo htmlspecialchars($est); ?></a>
        <?php endforeach; ?>
    </div>

    <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                        <th class="px-3 py-3 font-medium">Radicado</th><th class="px-3 py-3 font-medium">Cliente</th>
                        <th class="px-3 py-3 font-medium">Tipo</th><th class="px-3 py-3 font-medium">Pedido</th>
                        <th class="px-3 py-3 font-medium">Radicada</th><th class="px-3 py-3 font-medium">Responder antes del</th>
                        <th class="px-3 py-3 font-medium">Estado</th><th class="px-3 py-3 font-medium relative"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-variant">
                <?php foreach ($pqrs as $q):
                    $vence = pqrs_vence($q['CREADO_EN'], pqrs_dias_respuesta($q['TIPO']));
                    $vencida = $q['ESTADO'] !== 'Resuelta' && $vence < $hoy;
                ?>
                    <tr>
                        <td class="px-3 py-3 font-bold text-on-surface whitespace-nowrap"><?php echo htmlspecialchars($q['RADICADO']); ?></td>
                        <td class="px-3 py-3 text-on-surface"><?php echo htmlspecialchars($q['NOMBRE']); ?><div class="text-xs text-on-surface-variant"><?php echo htmlspecialchars($q['CORREO']); ?></div></td>
                        <td class="px-3 py-3 text-on-surface"><?php echo htmlspecialchars($q['TIPO']); ?></td>
                        <td class="px-3 py-3 text-on-surface"><?php echo $q['ID_PEDIDO'] ? '#' . (int)$q['ID_PEDIDO'] : '—'; ?></td>
                        <td class="px-3 py-3 text-xs text-on-surface-variant whitespace-nowrap"><?php echo formatear_fecha($q['CREADO_EN']); ?></td>
                        <td class="px-3 py-3 text-xs whitespace-nowrap <?php echo $vencida ? 'text-error font-bold' : 'text-on-surface-variant'; ?>">
                            <?php echo $q['ESTADO'] === 'Resuelta' ? '—' : date('d/m/Y', strtotime($vence)) . ($vencida ? ' (vencida)' : ''); ?>
                        </td>
                        <td class="px-3 py-3"><span class="<?php echo $badge[$q['ESTADO']] ?? ''; ?> text-xs font-bold px-2 py-1 rounded-full whitespace-nowrap"><?php echo htmlspecialchars($q['ESTADO']); ?></span></td>
                        <td class="px-3 py-3"><button type="button" onclick="abrirModal('modalPqrs<?php echo (int)$q['ID']; ?>')" class="text-xs font-bold border border-primary text-primary px-2 py-1 rounded-lg hover:bg-primary hover:text-on-primary transition-colors"><?php echo $q['ESTADO'] === 'Resuelta' ? 'Ver' : 'Responder'; ?></button></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$pqrs): ?>
                    <tr><td colspan="8" class="px-5 py-6 text-center text-on-surface-variant">No hay PQRS<?php echo $filtro ? ' en estado "' . htmlspecialchars($filtro) . '"' : ''; ?>.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="text-xs text-on-surface-variant px-5 py-3">Plazos: <?php echo LEGAL_DIAS_RECLAMO; ?> días hábiles (<?php echo LEGAL_DIAS_CONSULTA_DATOS; ?> para consultas de datos personales). La fecha límite no descuenta festivos, así que siempre queda igual o antes del plazo legal.</p>
    </div>

    <?php foreach ($pqrs as $q): $id_modal = 'modalPqrs' . (int)$q['ID']; ?>
    <div id="<?php echo $id_modal; ?>" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <form method="POST" class="bg-surface-container-lowest rounded-xl shadow-lg w-full max-w-2xl max-h-[90vh] overflow-y-auto"><?php echo csrf_campo(); ?>
            <input type="hidden" name="id_pqrs" value="<?php echo (int)$q['ID']; ?>">
            <div class="flex items-center justify-between px-5 py-4 border-b border-surface-variant">
                <h2 class="font-bold text-on-surface"><?php echo htmlspecialchars($q['RADICADO'] . ' · ' . $q['TIPO']); ?></h2>
                <button type="button" onclick="cerrarModal('<?php echo $id_modal; ?>')" class="text-on-surface-variant hover:text-on-surface" aria-label="Cerrar"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-5 flex flex-col gap-4 text-sm">
                <div class="grid grid-cols-2 gap-x-4 gap-y-1 text-on-surface-variant">
                    <div>Cliente: <span class="text-on-surface font-medium"><?php echo htmlspecialchars($q['NOMBRE']); ?></span></div>
                    <div>Correo: <span class="text-on-surface font-medium"><?php echo htmlspecialchars($q['CORREO']); ?></span></div>
                    <div>Teléfono: <span class="text-on-surface font-medium"><?php echo htmlspecialchars($q['TELEFONO'] ?? '—'); ?></span></div>
                    <div>Pedido: <span class="text-on-surface font-medium"><?php echo $q['ID_PEDIDO'] ? '#' . (int)$q['ID_PEDIDO'] : '—'; ?></span></div>
                </div>
                <div class="bg-surface-container-low rounded-lg p-3 text-on-surface whitespace-pre-line"><?php echo htmlspecialchars($q['MENSAJE']); ?></div>
                <?php if ($q['RESPUESTA']): ?>
                    <div class="text-xs text-on-surface-variant">Última respuesta<?php echo $q['RESPONDIO'] ? ' de ' . htmlspecialchars($q['RESPONDIO']) : ''; ?>:</div>
                    <div class="border border-surface-variant rounded-lg p-3 text-on-surface whitespace-pre-line"><?php echo htmlspecialchars($q['RESPUESTA']); ?></div>
                <?php endif; ?>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Estado</label>
                    <select name="estado" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" data-etiqueta="El estado">
                        <?php foreach (PQRS_ESTADOS as $est): ?>
                            <option value="<?php echo htmlspecialchars($est); ?>" <?php echo $q['ESTADO'] === $est ? 'selected' : ''; ?>><?php echo htmlspecialchars($est); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Respuesta al cliente <?php echo $q['RESPUESTA'] ? '(déjala vacía para no cambiarla)' : ''; ?></label>
                    <textarea name="respuesta" rows="4" maxlength="2000" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none"
                              data-regla="texto" data-etiqueta="La respuesta" data-min-texto="5" data-letras="3" placeholder="Se le enviará por correo y la verá al consultar su radicado."></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 border-t border-surface-variant">
                <button type="button" onclick="cerrarModal('<?php echo $id_modal; ?>')" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cerrar</button>
                <button type="submit" name="btnresponder_pqrs" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Guardar y avisar al cliente</button>
            </div>
        </form>
    </div>
    <?php endforeach; ?>

<?php require_once "layout_bottom.php"; ?>
