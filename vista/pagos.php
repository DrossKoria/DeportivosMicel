<?php
/**
 * Variables que llegan desde pagos.php antes del require de esta vista.
 * @var array $badges_pago
 * @var bool $es_cliente
 * @var array $pagos
 * @var array|null $flash
 * @var array $factura_por_pedido  lineas de la factura de cada pedido con pago PENDIENTE
 */
require_once "layout_top.php";
?>
    <h1 class="text-2xl font-extrabold text-on-surface mb-6">Pagos y Comprobantes</h1>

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

    <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-surface-variant"><h2 class="font-bold text-on-surface"><?php echo $es_cliente ? 'Mis pagos' : 'Pagos recientes'; ?></h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                        <th class="px-3 py-3 font-medium">Pedido</th>
                        <?php if (!$es_cliente): ?><th class="px-3 py-3 font-medium">Cliente</th><?php endif; ?>
                        <th class="px-3 py-3 font-medium">Método</th><th class="px-3 py-3 font-medium">Monto</th><th class="px-3 py-3 font-medium">Referencia</th>
                        <th class="px-3 py-3 font-medium">Estado</th><th class="px-3 py-3 font-medium">Comprobante</th><th class="px-3 py-3 font-medium">Fecha</th>
                        <?php if (!$es_cliente): ?><th class="px-3 py-3 font-medium relative"><span class="sr-only">Acciones</span></th><?php endif; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-variant">
                <?php foreach ($pagos as $p): ?>
                    <?php $badge = $badges_pago[$p['ESTADO_PAGO']] ?? 'bg-surface-variant text-on-surface-variant'; ?>
                    <tr>
                        <td class="px-3 py-3 text-on-surface">#<?php echo $p['ID_PEDIDO']; ?></td>
                        <?php if (!$es_cliente): ?><td class="px-3 py-3 text-on-surface"><?php echo htmlspecialchars($p['CLIENTE']); ?></td><?php endif; ?>
                        <td class="px-3 py-3 text-on-surface"><?php echo htmlspecialchars($p['METODO']); ?></td>
                        <td class="px-3 py-3 text-on-surface font-medium">$<?php echo number_format($p['MONTO'], 0, ',', '.'); ?></td>
                        <td class="px-3 py-3 text-xs text-on-surface-variant"><?php echo htmlspecialchars($p['REFERENCIA_EXTERNA'] ?? '—'); ?></td>
                        <td class="px-3 py-3"><span class="<?php echo $badge; ?> text-xs font-bold px-2 py-1 rounded-full"><?php echo htmlspecialchars($p['ESTADO_PAGO']); ?></span></td>
                        <td class="px-3 py-3 text-xs">
                            <?php if ($p['NUMERO_DOC']): ?>
                                <span class="text-on-surface"><?php echo htmlspecialchars($p['NUMERO_DOC']); ?></span>
                                · <a href="ver_factura.php?pedido=<?php echo (int)$p['ID_PEDIDO']; ?>" target="_blank" class="inline-block py-1 -my-1 text-primary hover:underline font-medium">Ver factura</a>
                                <?php if (!empty($p['ENVIADO_CORREO'])): ?><span class="text-tertiary" title="Enviada por correo"> ✓ correo</span><?php endif; ?>
                            <?php else: ?>
                                <span class="text-on-surface-variant">Sin emitir</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-3 py-3 text-xs text-on-surface-variant"><?php echo $p['FECHA_PAGO'] ? formatear_fecha($p['FECHA_PAGO']) : '—'; ?></td>
                        <?php if (!$es_cliente): ?>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <?php if ($p['ESTADO_PAGO'] === 'PENDIENTE'): /* aprobado y cancelado son estados finales: no hay acciones */ ?>
                            <form method="POST" class="inline-flex gap-1" onsubmit="return confirm('¿Cancelar este pago? El pedido se cancela y los productos vuelven al inventario.')"><?php echo csrf_campo(); ?>
                                <input type="hidden" name="id_pago" value="<?php echo $p['ID_PAGO']; ?>">
                                <input type="hidden" name="accion" value="cancelar">
                                <!-- Aprobar solo desde "Validar": hay que comparar lo recibido contra la factura -->
                                <button type="button" onclick="abrirModal('modalValidar<?php echo (int)$p['ID_PAGO']; ?>')" class="text-xs font-bold border border-tertiary text-tertiary px-2 py-1 rounded-lg hover:bg-tertiary hover:text-on-tertiary transition-colors">Validar</button>
                                <button type="submit" name="btnactualizar_pago" value="1" class="text-xs font-bold border border-error text-error px-2 py-1 rounded-lg hover:bg-error hover:text-on-error transition-colors">Cancelar</button>
                            </form>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($pagos) === 0): ?>
                    <tr><td colspan="9" class="px-5 py-6 text-center text-on-surface-variant">Sin pagos todavía.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="text-xs text-on-surface-variant px-5 py-3">Los pagos por pasarela (Nequi, Daviplata, PSE, Bre-B) se aprueban solos cuando la pasarela confirma. Los demás quedan pendientes: usa <strong>Validar</strong> para compararlos contra la factura antes de aprobarlos.</p>
    </div>

    <?php foreach ($pagos as $p): if ($p['ESTADO_PAGO'] !== 'PENDIENTE') continue;
        $lineas = $factura_por_pedido[(int)$p['ID_PEDIDO']] ?? [];
        $suma = array_sum(array_column($lineas, 'SUBTOTAL'));
        $cuadra = round($suma, 2) === round((float)$p['TOTAL'], 2) && round((float)$p['MONTO'], 2) === round((float)$p['TOTAL'], 2);
        $id_modal = 'modalValidar' . (int)$p['ID_PAGO'];
    ?>
    <!-- Modal: validar el pago contra la factura del pedido -->
    <div id="<?php echo $id_modal; ?>" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <form method="POST" class="bg-surface-container-lowest rounded-xl shadow-lg w-full max-w-2xl max-h-[90vh] overflow-y-auto"><?php echo csrf_campo(); ?>
            <input type="hidden" name="id_pago" value="<?php echo (int)$p['ID_PAGO']; ?>">
            <input type="hidden" name="accion" value="aprobar">
            <div class="flex items-center justify-between px-5 py-4 border-b border-surface-variant">
                <h3 class="font-bold text-on-surface">Validar pago · Pedido #<?php echo (int)$p['ID_PEDIDO']; ?></h3>
                <button type="button" onclick="cerrarModal('<?php echo $id_modal; ?>')" class="text-on-surface-variant hover:text-on-surface" aria-label="Cerrar"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-5 flex flex-col gap-4 text-sm">
                <div class="grid grid-cols-2 gap-x-4 gap-y-1 text-on-surface-variant">
                    <div>Cliente: <span class="text-on-surface font-medium"><?php echo htmlspecialchars($p['CLIENTE']); ?></span></div>
                    <div>Método: <span class="text-on-surface font-medium"><?php echo htmlspecialchars($p['METODO']); ?></span></div>
                    <div>Referencia del pago: <span class="text-on-surface font-medium"><?php echo htmlspecialchars($p['REFERENCIA_EXTERNA'] ?? '—'); ?></span></div>
                    <div>Fecha: <span class="text-on-surface font-medium"><?php echo $p['FECHA_PAGO'] ? formatear_fecha($p['FECHA_PAGO']) : '—'; ?></span></div>
                </div>

                <div class="border border-surface-variant rounded-lg overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead><tr class="text-left text-on-surface-variant border-b border-surface-variant">
                            <th class="px-3 py-2 font-medium">Producto</th><th class="px-3 py-2 font-medium text-right">Cant.</th>
                            <th class="px-3 py-2 font-medium text-right">Precio</th><th class="px-3 py-2 font-medium text-right">Subtotal</th>
                        </tr></thead>
                        <tbody class="divide-y divide-surface-variant">
                        <?php foreach ($lineas as $l): ?>
                            <tr>
                                <td class="px-3 py-2 text-on-surface"><?php echo htmlspecialchars($l['NOMBRE']); ?>
                                    <span class="text-on-surface-variant">· <?php echo htmlspecialchars($l['TALLA'] . ' / ' . $l['COLOR']); ?><?php echo $l['ESTAMPADO'] ? ' · ' . htmlspecialchars($l['ESTAMPADO']) : ''; ?></span></td>
                                <td class="px-3 py-2 text-right text-on-surface"><?php echo (int)$l['CANTIDAD']; ?></td>
                                <td class="px-3 py-2 text-right text-on-surface">$<?php echo number_format($l['PRECIO'], 0, ',', '.'); ?></td>
                                <td class="px-3 py-2 text-right text-on-surface">$<?php echo number_format($l['SUBTOTAL'], 0, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$lineas): ?>
                            <tr><td colspan="4" class="px-3 py-3 text-center text-on-surface-variant">Este pedido no tiene productos registrados.</td></tr>
                        <?php endif; ?>
                        </tbody>
                        <tfoot class="border-t border-surface-variant">
                            <tr><td colspan="3" class="px-3 py-1.5 text-right text-on-surface-variant">Suma de productos</td><td class="px-3 py-1.5 text-right text-on-surface">$<?php echo number_format($suma, 0, ',', '.'); ?></td></tr>
                            <tr><td colspan="3" class="px-3 py-1.5 text-right text-on-surface-variant">Total de la factura</td><td class="px-3 py-1.5 text-right font-bold text-on-surface">$<?php echo number_format($p['TOTAL'], 0, ',', '.'); ?></td></tr>
                            <tr><td colspan="3" class="px-3 py-1.5 text-right text-on-surface-variant">Monto del pago registrado</td><td class="px-3 py-1.5 text-right text-on-surface">$<?php echo number_format($p['MONTO'], 0, ',', '.'); ?></td></tr>
                        </tfoot>
                    </table>
                </div>

                <?php if (!$cuadra): ?>
                    <p class="bg-error-container text-on-error-container rounded-lg px-3 py-2 text-xs font-medium">La factura no cuadra (los productos, el total o el pago registrado no coinciden). No se puede aprobar: revisa el pedido o cancela el pago.</p>
                <?php endif; ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Monto recibido</label>
                        <input type="number" name="monto_recibido" required min="1" max="999999999" step="0.01" inputmode="decimal" placeholder="Lo que ves en el banco, Nequi o caja"
                               class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" data-regla="dinero" data-etiqueta="El monto recibido">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Referencia de la transacción (opcional)</label>
                        <input type="text" name="referencia_recibida" maxlength="50" autocomplete="off" placeholder="Número del comprobante recibido"
                               class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" data-regla="referencia-pago" data-etiqueta="La referencia de la transacción">
                    </div>
                </div>
                <p class="text-xs text-on-surface-variant">Escribe el monto que realmente llegó. Solo se aprueba si es exactamente $<?php echo number_format($p['TOTAL'], 0, ',', '.'); ?>; quedará anotado en el pedido quién lo validó.</p>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 border-t border-surface-variant">
                <button type="button" onclick="cerrarModal('<?php echo $id_modal; ?>')" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cerrar</button>
                <button type="submit" name="btnactualizar_pago" value="1" <?php echo $cuadra ? '' : 'disabled'; ?> class="px-4 py-2 rounded-lg text-sm font-bold bg-tertiary text-on-tertiary hover:opacity-90 disabled:opacity-40 disabled:cursor-not-allowed">Validar y aprobar</button>
            </div>
        </form>
    </div>
    <?php endforeach; ?>

<?php require_once "layout_bottom.php"; ?>
