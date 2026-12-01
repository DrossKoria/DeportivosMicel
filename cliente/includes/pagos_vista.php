<?php
// cliente/includes/pagos_vista.php
// Vista SOLO ESTÉTICA para clientes de la página raíz pagos.php. Usa el mismo
// array $pagos que ya calculó pagos.php (filtrado a los pagos de este usuario).
//
// Nota: el mockup original mostraba tarjetas guardadas y un formulario para
// "agregar método de pago" (número de tarjeta, CVV, etc.). Este proyecto no
// guarda tarjetas ni procesa pagos reales -> replicar ese formulario hubiera
// sido una pantalla de captura de datos de tarjeta que no lleva a ningún lado,
// así que en su lugar se muestran los métodos de pago reales (tabla
// metodo_pagos) que ya se eligen al confirmar un pedido en Personalización y Pedidos.

// Servida desde la raiz ('' / 'cliente/') o "envuelta" desde cliente/ ('../' / '')
$ruta_raiz = defined('MICEL_ENVUELTO') ? '../' : '';
$ruta_cliente = defined('MICEL_ENVUELTO') ? '' : 'cliente/';
require __DIR__ . '/header.php';

require_once __DIR__ . '/../../modelo/pasarelas/FabricaPasarelas.php';
$metodos_disponibles = FabricaPasarelas::metodosOfrecidos($conexion->query("SELECT ID, NOMBRE FROM metodo_pagos WHERE ACTIVO = 1 ORDER BY NOMBRE")->fetch_all(MYSQLI_ASSOC));

function icono_metodo_pago(string $nombre): string {
    $n = mb_strtolower($nombre);
    if (str_contains($n, 'nequi')) return 'smartphone';
    if (str_contains($n, 'pse') || str_contains($n, 'bancolombia') || str_contains($n, 'banco')) return 'account_balance';
    if (str_contains($n, 'tarjeta') || str_contains($n, 'visa') || str_contains($n, 'master')) return 'credit_card';
    if (str_contains($n, 'efectivo') || str_contains($n, 'contraentrega')) return 'payments';
    return 'account_balance_wallet';
}

function badge_pago_vista_cls(?string $estado): string {
    $mapa = [
        'APROBADO' => 'bg-tertiary-container text-on-tertiary-container',
        'PENDIENTE' => 'bg-secondary-container text-on-secondary-container',
        'RECHAZADO' => 'bg-error-container text-on-error-container',
    ];
    return $mapa[$estado] ?? 'bg-surface-container-highest text-on-surface-variant';
}

$total_aprobado = 0;
$n_aprobados = 0;
$n_pendientes = 0;
foreach ($pagos as $p) {
    if ($p['ESTADO_PAGO'] === 'APROBADO') { $total_aprobado += $p['MONTO']; $n_aprobados++; }
    if ($p['ESTADO_PAGO'] === 'PENDIENTE') { $n_pendientes++; }
}
?>

<section class="max-w-7xl mx-auto px-4 md:px-8 pt-10 pb-2">
    <h1 class="text-3xl font-extrabold text-on-surface tracking-tight">Mis Pagos</h1>
    <p class="text-on-surface-variant max-w-2xl mt-1">Consulta el historial de tus pagos, su estado y el comprobante de cada pedido.</p>
</section>

<section class="max-w-7xl mx-auto px-4 md:px-8 py-8">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

        <!-- Columna izquierda -->
        <div class="lg:col-span-5 flex flex-col gap-6">

            <!-- Resumen -->
            <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6">
                <h2 class="font-bold text-on-surface mb-4">Resumen</h2>
                <!-- El total va en su propia fila: en tres columnas iguales "$340.000" no cabia en un celular. -->
                <dl class="divide-y divide-outline-variant text-sm">
                    <div class="flex items-baseline justify-between gap-4 pb-3">
                        <dt class="text-on-surface-variant">Total pagado</dt>
                        <dd class="text-2xl font-bold text-on-surface tabular-nums">$<?php echo number_format($total_aprobado, 0, ',', '.'); ?></dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 py-2.5">
                        <dt class="text-on-surface-variant">Pagos aprobados</dt>
                        <dd class="font-bold text-on-surface tabular-nums"><?php echo $n_aprobados; ?></dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-4 pt-2.5">
                        <dt class="text-on-surface-variant">Pendientes de confirmar</dt>
                        <dd class="font-bold tabular-nums <?php echo $n_pendientes ? 'text-secondary' : 'text-on-surface'; ?>"><?php echo $n_pendientes; ?></dd>
                    </div>
                </dl>
            </div>

            <!-- Métodos de pago disponibles -->
            <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6">
                <h2 class="font-bold text-on-surface mb-1">Métodos de pago disponibles</h2>
                <p class="text-xs text-on-surface-variant mb-4">Eliges uno de estos al confirmar tu pedido en Personalización y Pedidos.</p>
                <ul class="divide-y divide-outline-variant">
                    <?php foreach ($metodos_disponibles as $m): ?>
                        <li class="flex items-center gap-3 py-2.5">
                            <div class="w-14 h-10 rounded-lg <?php echo logo_marca_ruta($m['NOMBRE']) ? 'bg-white border border-outline-variant' : 'bg-primary-container/40 text-on-primary-container'; ?> flex items-center justify-center flex-shrink-0 p-1">
                                <?php echo logo_marca_html($m['NOMBRE'], $ruta_raiz, 'h-7 max-w-[48px]', icono_metodo_pago($m['NOMBRE'])); ?>
                            </div>
                            <p class="text-sm font-semibold text-on-surface"><?php echo htmlspecialchars($m['NOMBRE']); ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="<?php echo $ruta_cliente; ?>pedidos.php" class="mt-5 block text-center bg-primary text-on-primary py-2.5 rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors">
                    Ir a pagar un pedido
                </a>
            </div>

            <!-- Soporte -->
            <div class="bg-inverse-surface text-inverse-on-surface rounded-xl p-6">
                <h3 class="font-bold mb-1">¿Dudas con un cobro o factura?</h3>
                <p class="text-sm text-inverse-on-surface/70 mb-4">Escríbenos y te ayudamos a revisar tu pago o tu comprobante.</p>
                <a href="<?php echo $ruta_cliente; ?>soporte.php" class="inline-block bg-primary-fixed text-on-primary-fixed px-5 py-2.5 rounded-lg font-bold text-sm hover:brightness-95 transition-all">
                    Contactar a soporte
                </a>
            </div>
        </div>

        <!-- Columna derecha: historial -->
        <div class="lg:col-span-7">
            <div class="bg-surface-container-lowest border border-outline-variant rounded-xl overflow-hidden">
                <div class="p-6 border-b border-outline-variant">
                    <h2 class="font-bold text-on-surface">Historial de transacciones</h2>
                    <p class="text-xs text-on-surface-variant">Todos los pagos asociados a tus pedidos.</p>
                </div>
                <?php if (count($pagos) === 0): ?>
                    <p class="text-on-surface-variant text-sm px-6 py-10 text-center">Todavía no tienes pagos registrados.</p>
                <?php else: ?>
                    <div class="divide-y divide-outline-variant">
                        <?php foreach ($pagos as $p): ?>
                            <div class="p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-on-surface">Pedido #<?php echo (int)$p['ID_PEDIDO']; ?></p>
                                    <p class="text-xs text-on-surface-variant">
                                        <?php echo htmlspecialchars($p['METODO']); ?>
                                        <?php if ($p['REFERENCIA_EXTERNA']): ?> · Ref. <?php echo htmlspecialchars($p['REFERENCIA_EXTERNA']); ?><?php endif; ?>
                                        · <?php echo $p['FECHA_PAGO'] ? date('d/m/Y H:i', strtotime($p['FECHA_PAGO'])) : '—'; ?>
                                    </p>
                                </div>
                                <div class="flex items-center gap-4 flex-shrink-0">
                                    <span class="<?php echo badge_pago_vista_cls($p['ESTADO_PAGO']); ?> text-xs font-bold px-2.5 py-1 rounded-full"><?php echo htmlspecialchars($p['ESTADO_PAGO']); ?></span>
                                    <span class="font-bold text-on-surface w-28 text-right">$<?php echo number_format($p['MONTO'], 0, ',', '.'); ?></span>
                                    <span class="text-sm w-20 text-right">
                                        <?php if ($p['NUMERO_DOC']): ?>
                                            <a href="<?php echo $ruta_cliente; ?>ver_factura.php?pedido=<?php echo (int)$p['ID_PEDIDO']; ?>" target="_blank" class="text-primary font-bold hover:underline flex items-center justify-end gap-1">
                                                <span class="material-symbols-outlined text-base" data-icon="description">description</span> Ver
                                            </a>
                                        <?php else: ?>
                                            <span class="text-outline">Sin emitir</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <p class="text-xs text-on-surface-variant px-6 py-4 border-t border-outline-variant">Los pagos se aprueban automáticamente al confirmar tu pedido.</p>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/footer.php'; ?>
