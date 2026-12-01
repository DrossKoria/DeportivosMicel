<?php
// cliente/includes/rastreo_vista.php
// Vista SOLO ESTÉTICA para clientes de la página raíz rastreo.php.
// Usa exactamente los mismos datos ($envio, $historial, $error_busqueda, $ETAPAS)
// que ya calculó rastreo.php; no se inventan datos que la BD no tiene
// (no hay GPS en vivo, ni conductor/vehículo asignado, así que esta vista no los muestra).

// Servida desde la raiz ('' / 'cliente/') o "envuelta" desde cliente/ ('../' / '')
$ruta_raiz = defined('MICEL_ENVUELTO') ? '../' : '';
$ruta_cliente = defined('MICEL_ENVUELTO') ? '' : 'cliente/';
require __DIR__ . '/header.php';

$ETIQUETAS_ESTADO = [
    'Preparacion' => ['En preparación', 'bg-secondary-container text-on-secondary-container'],
    'Despacho' => ['Despachado', 'bg-primary-container text-on-primary-container'],
    'En Ruta' => ['En tránsito', 'bg-primary-container text-on-primary-container'],
    'Entregado' => ['Entregado', 'bg-tertiary-container text-on-tertiary-container'],
    'Cancelado' => ['Cancelado', 'bg-surface-container-highest text-on-surface-variant'],
];
$ICONOS_ETAPA = ['deployed_code', 'inventory_2', 'local_shipping', 'task_alt'];

if ($envio) {
    $indice_actual = array_search($envio['ESTADO_ACTUAL'], $ETAPAS);
    $indice_actual = $indice_actual === false ? 0 : $indice_actual;
    $etiqueta_actual = $ETIQUETAS_ESTADO[$envio['ESTADO_ACTUAL']] ?? [$envio['ESTADO_ACTUAL'], 'bg-surface-container-highest text-on-surface-variant'];

    // Empareja cada etapa con su fecha real (de seguimiento_envios) si ya se registró.
    $fecha_por_etapa = [];
    foreach ($historial as $h) {
        $fecha_por_etapa[$h['ESTADO']] = $h['REGISTRADO_EN'];
    }
}
?>

<section class="max-w-5xl mx-auto px-4 md:px-8 pt-14 pb-6 text-center">
    <h1 class="text-3xl md:text-4xl font-extrabold text-on-surface tracking-tight">RASTREO DE <span class="text-primary">PEDIDOS</span></h1>
    <p class="text-on-surface-variant mt-2 max-w-xl mx-auto">Consulta el estado y la ubicación de tu equipamiento deportivo MICEL con tu número de guía.</p>
</section>

<section class="max-w-3xl mx-auto px-4 md:px-8 pb-10">
    <form method="GET" class="flex flex-col sm:flex-row gap-3 bg-surface-container-lowest border border-outline-variant rounded-xl p-2 shadow-sm">
        <div class="flex items-center gap-2 flex-grow px-3">
            <span class="material-symbols-outlined text-outline" data-icon="package_2">package_2</span>
            <input type="text" name="guia" value="<?php echo htmlspecialchars($numero_guia); ?>" required
                   placeholder="Ej. GU-2026-0002"
                   class="w-full border-0 focus:ring-0 py-3 text-on-surface placeholder:text-outline" maxlength="50" autocomplete="off" data-regla="guia">
        </div>
        <button type="submit" class="bg-primary text-on-primary px-6 py-3 rounded-lg font-bold uppercase tracking-wide text-sm hover:bg-surface-tint transition-colors flex items-center justify-center gap-2 flex-shrink-0">
            Rastrear pedido
            <span class="material-symbols-outlined text-lg" data-icon="arrow_forward">arrow_forward</span>
        </button>
    </form>
</section>

<?php if ($error_busqueda): ?>
<section class="max-w-3xl mx-auto px-4 md:px-8 pb-10">
    <div class="bg-error-container text-on-error-container rounded-lg p-4 text-sm font-medium flex items-center gap-2">
        <span class="material-symbols-outlined" data-icon="error">error</span>
        <?php echo htmlspecialchars($error_busqueda); ?>
    </div>
</section>
<?php endif; ?>

<?php if ($envio): ?>
<section class="max-w-5xl mx-auto px-4 md:px-8 pb-10">

    <!-- Resumen del envio -->
    <div class="bg-inverse-surface text-inverse-on-surface rounded-xl p-6 md:p-8 mb-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <p class="text-xs uppercase tracking-widest text-primary-fixed flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-primary-fixed animate-pulse"></span>
                    Envío nacional · <?php echo htmlspecialchars($envio['TRANSPORTISTA']); ?>
                </p>
                <p class="text-2xl font-bold mt-1">Guía: #<?php echo htmlspecialchars($envio['NUMERO_GUIA']); ?></p>
                <p class="text-sm text-inverse-on-surface/70">Pedido #<?php echo (int)$envio['ID_PEDIDO']; ?></p>
            </div>
            <div class="text-left md:text-right">
                <p class="text-xs uppercase tracking-widest text-inverse-on-surface/60">Entrega estimada</p>
                <p class="font-bold"><?php echo $envio['FECHA_ESTIMADA'] ? date('d/m/Y', strtotime($envio['FECHA_ESTIMADA'])) : 'Por confirmar'; ?></p>
                <span class="inline-block mt-2 <?php echo $etiqueta_actual[1]; ?> text-xs font-bold px-3 py-1 rounded-full"><?php echo htmlspecialchars($etiqueta_actual[0]); ?></span>
            </div>
        </div>
    </div>

    <!-- Origen / destino / destinatario -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4">
            <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Punto de origen</p>
            <p class="font-bold text-on-surface">Centro de distribución MICEL</p>
            <p class="text-sm text-on-surface-variant">Bogotá D.C.</p>
        </div>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4">
            <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Destino final</p>
            <p class="font-bold text-on-surface"><?php echo htmlspecialchars($envio['CIUDAD_DESTINO']); ?></p>
            <p class="text-sm text-on-surface-variant"><?php echo htmlspecialchars($envio['DIRECCION_DESTINO']); ?></p>
        </div>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4">
            <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Destinatario</p>
            <p class="font-bold text-on-surface"><?php echo htmlspecialchars($envio['CLIENTE']); ?></p>
            <?php if (!empty($envio['TELEFONO'])): ?><p class="text-sm text-on-surface-variant"><?php echo htmlspecialchars($envio['TELEFONO']); ?></p><?php endif; ?>
        </div>
    </div>

    <!-- Progreso del envio -->
    <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6 mb-8">
        <p class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-6">Progreso del envío</p>
        <?php if ($envio['ESTADO_ACTUAL'] === 'Cancelado'): ?>
            <div class="bg-surface-container text-on-surface-variant rounded-lg p-4 text-sm font-medium">Este pedido fue cancelado.</div>
        <?php else: ?>
        <div class="flex items-center">
            <?php foreach ($ETAPAS as $i => $etapa): ?>
                <?php $completada = $i <= $indice_actual; $actual = $i === $indice_actual; ?>
                <div class="flex flex-col items-center flex-1 min-w-0">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 <?php echo $completada ? 'bg-primary text-on-primary' : 'bg-surface-container-highest text-outline'; ?> <?php echo $actual ? 'ring-4 ring-primary-container' : ''; ?>">
                        <span class="material-symbols-outlined text-lg" data-icon="<?php echo $completada && !$actual ? 'check' : $ICONOS_ETAPA[$i]; ?>"><?php echo $completada && !$actual ? 'check' : $ICONOS_ETAPA[$i]; ?></span>
                    </div>
                    <p class="text-xs font-bold mt-2 text-center <?php echo $completada ? 'text-on-surface' : 'text-outline'; ?>"><?php echo htmlspecialchars($etapa); ?></p>
                    <p class="text-[10px] text-on-surface-variant text-center"><?php echo isset($fecha_por_etapa[$etapa]) ? date('d/m H:i', strtotime($fecha_por_etapa[$etapa])) : 'Pendiente'; ?></p>
                </div>
                <?php if ($i < count($ETAPAS) - 1): ?>
                    <div class="h-0.5 flex-1 <?php echo $i < $indice_actual ? 'bg-primary' : 'bg-surface-container-highest'; ?> -mt-6"></div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Historial -->
        <div class="lg:col-span-2 bg-surface-container-lowest border border-outline-variant rounded-xl p-6">
            <h2 class="font-bold text-on-surface mb-4">Historial</h2>
            <?php if (count($historial) === 0): ?>
                <p class="text-on-surface-variant text-sm">Todavía no hay eventos registrados para este envío.</p>
            <?php else: ?>
                <ol class="relative border-l-2 border-outline-variant ml-2">
                    <?php foreach ($historial as $h): ?>
                        <li class="mb-6 ml-5">
                            <span class="absolute -left-[7px] w-3 h-3 rounded-full bg-primary"></span>
                            <p class="font-bold text-sm text-on-surface"><?php echo htmlspecialchars($h['ESTADO']); ?></p>
                            <?php if ($h['DESCRIPCION']): ?><p class="text-sm text-on-surface-variant"><?php echo htmlspecialchars($h['DESCRIPCION']); ?></p><?php endif; ?>
                            <p class="text-xs text-outline mt-0.5"><?php echo date('d/m/Y H:i', strtotime($h['REGISTRADO_EN'])); ?></p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>

        <!-- Resumen del pedido -->
        <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6 flex flex-col gap-3 h-fit">
            <h2 class="font-bold text-on-surface mb-1">Resumen del pedido</h2>
            <div class="flex justify-between text-sm"><span class="text-on-surface-variant">Total</span><span class="font-bold text-on-surface">$<?php echo number_format($envio['TOTAL'], 0, ',', '.'); ?></span></div>
            <div class="flex justify-between text-sm"><span class="text-on-surface-variant">Unidades</span><span class="font-bold text-on-surface"><?php echo (int)$envio['UNIDADES']; ?></span></div>
            <div class="flex justify-between text-sm"><span class="text-on-surface-variant">Transportista</span><span class="font-bold text-on-surface"><?php echo htmlspecialchars($envio['TRANSPORTISTA']); ?></span></div>
            <a href="<?php echo $ruta_cliente; ?>soporte.php" class="mt-3 text-center bg-primary text-on-primary py-2.5 rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors flex items-center justify-center gap-2">
                <span class="material-symbols-outlined text-base" data-icon="support_agent">support_agent</span>
                Contactar soporte
            </a>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Ayuda general -->
<section class="max-w-5xl mx-auto px-4 md:px-8 pb-20 grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-5">
        <span class="material-symbols-outlined text-primary text-2xl block mb-2" data-icon="inventory_2">inventory_2</span>
        <h2 class="font-bold text-on-surface mb-1">Empaque seguro</h2>
        <p class="text-sm text-on-surface-variant">Tu equipamiento viaja protegido desde nuestro centro de distribución.</p>
    </div>
    <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-5">
        <span class="material-symbols-outlined text-primary text-2xl block mb-2" data-icon="sync">sync</span>
        <h2 class="font-bold text-on-surface mb-1">Rastreo actualizado</h2>
        <p class="text-sm text-on-surface-variant">El estado se actualiza en cada etapa del envío: preparación, despacho, ruta y entrega.</p>
    </div>
    <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-5">
        <span class="material-symbols-outlined text-primary text-2xl block mb-2" data-icon="contact_support">contact_support</span>
        <h2 class="font-bold text-on-surface mb-1">¿Dudas con tu pedido?</h2>
        <p class="text-sm text-on-surface-variant">Escríbenos desde <a href="<?php echo $ruta_cliente; ?>soporte.php" class="text-primary font-bold hover:underline">Soporte</a> y te ayudamos.</p>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
