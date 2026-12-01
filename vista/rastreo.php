<?php
/**
 * Variables que llegan desde rastreo.php antes del require de esta vista.
 * @var array $ETAPAS
 * @var array|null $envio
 * @var array $envios_activos
 * @var string|null $error_busqueda
 * @var bool $es_cliente
 * @var array $historial
 * @var string|null $numero_guia
 * @var array $pedidos_sin_envio
 * @var array|null $flash
 */
require_once "layout_top.php";
?>
    <h1 class="text-2xl font-extrabold text-on-surface mb-6">Rastreo de Pedido</h1>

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

    <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-5 mb-6">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[220px]">
                <label class="block text-sm font-medium text-on-surface-variant mb-1">Número de guía</label>
                <input type="text" name="guia" value="<?php echo htmlspecialchars($numero_guia); ?>" placeholder="Ej. GU-2026-0002" required
                       class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="50" autocomplete="off" data-regla="guia">
            </div>
            <button type="submit" class="flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
                <span class="material-symbols-outlined text-lg">search</span> Consultar
            </button>
        </form>
    </div>

    <?php if ($error_busqueda): ?>
        <div class="bg-error-container text-on-error-container rounded-lg px-4 py-3 mb-6 text-sm"><?php echo htmlspecialchars($error_busqueda); ?></div>
    <?php endif; ?>

    <?php if ($envio): ?>
        <?php $indice_actual = array_search($envio['ESTADO_ACTUAL'], $ETAPAS); $indice_actual = $indice_actual === false ? 0 : $indice_actual; ?>
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-5 mb-6">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <h2 class="font-bold text-on-surface">Guía <?php echo htmlspecialchars($envio['NUMERO_GUIA']); ?> (pedido #<?php echo $envio['ID_PEDIDO']; ?>)</h2>
                <span class="text-xs text-on-surface-variant">Cliente: <?php echo htmlspecialchars($envio['CLIENTE']); ?> · <?php echo htmlspecialchars($envio['TRANSPORTISTA']); ?> → <?php echo htmlspecialchars($envio['CIUDAD_DESTINO']); ?></span>
            </div>
            <div class="grid grid-cols-4 gap-2 text-center mb-6">
                <?php $iconos = ['inventory_2', 'local_shipping', 'directions_car', 'task_alt']; ?>
                <?php foreach ($ETAPAS as $i => $etapa): ?>
                    <?php $completada = $i <= $indice_actual; ?>
                    <div>
                        <span class="material-symbols-outlined text-3xl <?php echo $completada ? 'text-primary' : 'text-surface-variant'; ?>"><?php echo $iconos[$i]; ?></span>
                        <div class="text-xs font-bold mt-1 <?php echo $completada ? 'text-on-surface' : 'text-on-surface-variant'; ?>"><?php echo htmlspecialchars($etapa); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($envio['ESTADO_ACTUAL'] === 'Cancelado'): ?>
                <div class="bg-surface-variant text-on-surface-variant rounded-lg px-4 py-3 mb-4 text-sm">Este pedido fue cancelado.</div>
            <?php endif; ?>
            <h3 class="font-bold text-on-surface mb-2">Historial</h3>
            <ul class="divide-y divide-surface-variant border border-surface-variant rounded-lg overflow-hidden">
                <?php foreach ($historial as $h): ?>
                    <li class="flex items-center justify-between px-4 py-3">
                        <div>
                            <span class="font-bold text-on-surface"><?php echo htmlspecialchars(texto_estado($h['ESTADO'])); ?></span>
                            <?php if ($h['DESCRIPCION']): ?><div class="text-xs text-on-surface-variant"><?php echo htmlspecialchars($h['DESCRIPCION']); ?></div><?php endif; ?>
                        </div>
                        <span class="text-xs text-on-surface-variant"><?php echo formatear_fecha($h['REGISTRADO_EN']); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!$es_cliente): ?>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-5">
            <h2 class="font-bold text-on-surface mb-4">Generar guía para un pedido</h2>
            <?php if (count($pedidos_sin_envio) === 0): ?>
                <p class="text-on-surface-variant text-sm">Todos los pedidos ya tienen envío generado.</p>
            <?php else: ?>
                <form method="POST" class="flex flex-col gap-4"><?php echo csrf_campo(); ?>
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Pedido</label>
                        <select name="id_pedido" data-etiqueta="El pedido" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                            <?php foreach ($pedidos_sin_envio as $p): ?>
                                <option value="<?php echo $p['ID']; ?>">#<?php echo $p['ID']; ?> — <?php echo htmlspecialchars($p['CLIENTE']); ?> ($<?php echo number_format($p['TOTAL'], 0, ',', '.'); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Número de guía</label>
                        <input type="text" name="numero_guia" placeholder="Ej. GU-2026-0010" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="50" autocomplete="off" data-regla="guia">
                    </div>
                    <div>
                        <label for="selectTransportistaEnvio" class="block text-sm font-medium text-on-surface-variant mb-1">Transportista</label>
                        <select id="selectTransportistaEnvio" name="transportista" required data-etiqueta="El transportista" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                            <?php foreach (VAL_TRANSPORTISTAS as $tr): ?><option value="<?php echo htmlspecialchars($tr); ?>"><?php echo htmlspecialchars($tr); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Dirección destino</label>
                        <input type="text" name="direccion_destino" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="255" autocomplete="street-address" data-regla="direccion">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-on-surface-variant mb-1">Ciudad destino</label>
                            <input type="text" name="ciudad_destino" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="ciudad" data-etiqueta="La ciudad de destino">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-on-surface-variant mb-1">Fecha estimada</label>
                            <input type="date" name="fecha_estimada" data-etiqueta="La fecha estimada de entrega" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" min="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d', strtotime('+1 year')); ?>">
                        </div>
                    </div>
                    <button type="submit" name="btnregistrar_envio" value="1" class="self-start bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint">Generar guía</button>
                </form>
            <?php endif; ?>
        </div>
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-5">
            <h2 class="font-bold text-on-surface mb-4">Avanzar etapa de un envío activo<?php echo count($envios_activos) ? ' <span class="text-on-surface-variant font-medium">(' . count($envios_activos) . ')</span>' : ''; ?></h2>
            <?php if (count($envios_activos) === 0): ?>
                <p class="text-on-surface-variant text-sm">No hay envíos activos pendientes.</p>
            <?php else: ?>
                <div class="divide-y divide-surface-variant max-h-[34rem] overflow-y-auto -mx-5 px-5">
                <?php foreach ($envios_activos as $en): ?>
                    <?php
                        $idx = array_search($en['ESTADO_ACTUAL'], $ETAPAS);
                        $idx = $idx === false ? 0 : $idx;
                        $siguiente = $ETAPAS[$idx + 1] ?? null;
                    ?>
                    <form method="POST" class="flex items-center justify-between gap-3 py-3"><?php echo csrf_campo(); ?>
                        <div class="text-sm">
                            <div class="font-bold text-on-surface"><?php echo htmlspecialchars($en['NUMERO_GUIA']); ?> — <?php echo htmlspecialchars($en['CLIENTE']); ?></div>
                            <span class="bg-surface-variant text-on-surface-variant text-xs font-bold px-2 py-1 rounded-full"><?php echo htmlspecialchars(texto_estado($en['ESTADO_ACTUAL'])); ?></span>
                        </div>
                        <div>
                            <input type="hidden" name="id_envio" value="<?php echo $en['ID']; ?>">
                            <?php if ($siguiente && $en['ESTADO_PAGO'] !== 'APROBADO'): ?>
                                <span class="text-xs font-bold text-on-surface-variant">Esperando pago</span>
                            <?php elseif ($siguiente): ?>
                                <input type="hidden" name="etapa" value="<?php echo $siguiente; ?>">
                                <button type="submit" name="btnavanzar_envio" value="1" class="text-xs font-bold border border-primary text-primary px-3 py-1.5 rounded-lg hover:bg-primary hover:text-on-primary transition-colors">Marcar "<?php echo htmlspecialchars(texto_estado($siguiente)); ?>"</button>
                            <?php endif; ?>
                        </div>
                    </form>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

<?php require_once "layout_bottom.php"; ?>
