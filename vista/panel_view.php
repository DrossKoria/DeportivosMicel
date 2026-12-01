<?php
/**
 * Variables que llegan desde index.php antes del require de esta vista.
 * @var array $badges_estado
 * @var float|int $pedidos_activos
 * @var array $pedidos_recientes
 * @var float|int $pedidos_totales
 * @var array $productos_stock_bajo
 * @var array $stock_por_categoria
 * @var float|int $usuarios_registrados
 * @var float|int $ventas_confirmadas
 *
 * El menu lateral, la barra superior, el buscador y las notificaciones vienen de
 * layout_top.php / layout_bottom.php, igual que en el resto del panel.
 */
$page_title = 'Panel Principal';
$active_page = 'dashboard';
require __DIR__ . '/layout_top.php';
?>
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-extrabold text-on-surface">Panel de Deportivos MICEL</h1>
                <a href="productos.php" class="hidden sm:flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
                    <span class="material-symbols-outlined text-lg">add</span> Nuevo producto
                </a>
            </div>

            <?php require_once __DIR__ . '/../modelo/pasarelas/FabricaPasarelas.php';
            $problema_pasarela = es_administrador() ? FabricaPasarelas::problemaDeConfiguracion() : null;
            if ($problema_pasarela): // los clientes solo verian "Pago no disponible": el administrador ve la causa ?>
            <div role="alert" class="mb-4 flex items-start gap-3 rounded-xl border border-error/40 bg-error-container/50 px-4 py-3 text-sm text-on-surface">
                <span class="material-symbols-outlined text-error" aria-hidden="true">credit_card_off</span>
                <p><b>Los pagos con Nequi, Daviplata, PSE y Bre-B están apagados.</b> <?php echo htmlspecialchars($problema_pasarela); ?>
                   Mientras tanto la tienda solo ofrece <b>Efectivo</b> (contra entrega).</p>
            </div>
            <?php endif; ?>

            <?php require_once __DIR__ . '/../modelo/contacto.php';
            // Solo avisa si faltan por olvido; con DB_PROCEDIMIENTOS=no o en TiDB es a proposito.
            if (es_administrador() && db_avisar_sin_procedimientos($conn)): $procs = db_procedimientos_instalados($conn); // sin ellos la tienda usa el modo compatibilidad (mismo SQL desde PHP) ?>
            <div role="status" class="mb-4 flex items-start gap-3 rounded-xl border border-secondary/40 bg-secondary-container/40 px-4 py-3 text-sm text-on-surface">
                <span class="material-symbols-outlined text-secondary" aria-hidden="true">database</span>
                <p><b>Modo compatibilidad:</b> la base de datos no tiene los procedimientos almacenados (hay <?php echo (int)$procs; ?> de <?php echo DB_PROCEDIMIENTOS_ESPERADOS; ?>).
                   Es lo normal en TiDB Cloud, que no los admite: la tienda funciona igual ejecutando las mismas consultas desde PHP.
                   En MySQL o XAMPP importa <code class="font-mono text-xs">sql/2026-12-procedimientos.sql</code> para usarlos.</p>
            </div>
            <?php endif;
            $legal_pendiente = es_administrador() ? legal_datos_pendientes() : [];
            if ($legal_pendiente): // la tienda no muestra el relleno "[COMPLETAR]": solo se le avisa aqui al administrador ?>
            <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-secondary/40 bg-secondary-container/40 px-4 py-3 text-sm text-on-surface">
                <span class="material-symbols-outlined text-secondary" aria-hidden="true">gavel</span>
                <p>Antes de publicar la tienda falta escribir <?php $ult = array_pop($legal_pendiente); echo htmlspecialchars(($legal_pendiente ? implode(', ', $legal_pendiente) . ' y ' : '') . $ult); ?> del vendedor en <code class="font-mono text-xs">config/legal.php</code>.
                   La ley del consumidor exige que el comprador pueda identificar y contactar a la tienda.</p>
            </div>
            <?php endif; ?>

            <!-- Tarjetas de estadisticas -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="bg-surface-container-lowest border border-surface-variant rounded-xl p-5 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wide text-primary mb-1">Ventas confirmadas</div>
                        <div class="text-xl font-bold text-on-surface" id="statVentasConfirmadas">$<?php echo number_format($ventas_confirmadas, 0, ',', '.'); ?></div>
                    </div>
                    <span class="material-symbols-outlined text-3xl text-primary/40">payments</span>
                </div>
                <div class="bg-surface-container-lowest border border-surface-variant rounded-xl p-5 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wide text-secondary mb-1">Pedidos activos</div>
                        <div class="text-xl font-bold text-on-surface" id="statPedidosActivos"><?php echo $pedidos_activos; ?> de <?php echo $pedidos_totales; ?></div>
                    </div>
                    <span class="material-symbols-outlined text-3xl text-secondary/40">shopping_cart</span>
                </div>
                <div class="bg-surface-container-lowest border border-surface-variant rounded-xl p-5 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wide text-error mb-1">Stock bajo</div>
                        <div class="text-xl font-bold text-on-surface" id="statStockBajo"><?php echo count($productos_stock_bajo); ?> artículo<?php echo count($productos_stock_bajo) === 1 ? '' : 's'; ?></div>
                    </div>
                    <span class="material-symbols-outlined text-3xl text-error/40">warning</span>
                </div>
                <div class="bg-surface-container-lowest border border-surface-variant rounded-xl p-5 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold uppercase tracking-wide text-tertiary mb-1">Usuarios registrados</div>
                        <div class="text-xl font-bold text-on-surface"><?php echo $usuarios_registrados; ?></div>
                    </div>
                    <span class="material-symbols-outlined text-3xl text-tertiary/40">group</span>
                </div>
            </div>

            <!-- Pedidos recientes + grafica -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                <div class="lg:col-span-2 bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-3 border-b border-surface-variant">
                        <h2 class="font-bold text-on-surface">Pedidos recientes</h2>
                        <a href="pedidos.php" class="inline-block py-1 -my-1 text-sm text-primary font-medium hover:underline">Ver todos</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                                    <th class="px-5 py-2 font-medium">#</th>
                                    <th class="px-5 py-2 font-medium">Cliente</th>
                                    <th class="px-5 py-2 font-medium">Estado</th>
                                    <th class="px-5 py-2 font-medium">Total</th>
                                </tr>
                            </thead>
                            <tbody id="pedidosRecientesBody" class="divide-y divide-surface-variant">
                                <?php foreach ($pedidos_recientes as $pr): $badge = $badges_estado[$pr['ESTADO']] ?? 'bg-surface-variant text-on-surface-variant'; ?>
                                <tr>
                                    <td class="px-5 py-3 text-on-surface">#<?php echo $pr['ID']; ?></td>
                                    <td class="px-5 py-3 text-on-surface"><?php echo htmlspecialchars($pr['CLIENTE']); ?></td>
                                    <td class="px-5 py-3"><span class="<?php echo $badge; ?> text-xs font-bold px-2 py-1 rounded-full"><?php echo htmlspecialchars(texto_estado($pr['ESTADO'])); ?></span></td>
                                    <td class="px-5 py-3 text-on-surface font-medium">$<?php echo number_format($pr['TOTAL'], 0, ',', '.'); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (count($pedidos_recientes) === 0): ?>
                                <tr><td colspan="4" class="px-5 py-6 text-center text-on-surface-variant">Sin pedidos todavía.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-5">
                    <h2 class="font-bold text-on-surface mb-3">Stock por categoría</h2>
                    <div class="relative h-64">
                        <canvas id="stockPieChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Alertas de inventario -->
            <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-5">
                <h2 class="font-bold text-on-surface mb-4">Alertas de inventario</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3" id="alertasInventarioRow">
                    <?php foreach ($productos_stock_bajo as $psb): ?>
                    <div class="flex items-center gap-3 p-3 rounded-lg bg-error-container/40">
                        <span class="material-symbols-outlined text-error" aria-hidden="true">warning</span>
                        <div>
                            <div class="font-bold text-on-surface text-sm"><?php echo htmlspecialchars($psb['NOMBRE']); ?></div>
                            <div class="text-xs text-on-error-container">Stock actual: <?php echo $psb['STOCK_ACTUAL']; ?> uds.</div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (count($productos_stock_bajo) === 0): ?>
                    <p class="text-on-surface-variant text-sm col-span-full">No hay productos con stock bajo por ahora.</p>
                    <?php endif; ?>
                </div>
            </div>

<script src="vendor/chart.js/Chart.min.js"></script>
<script>
// --- Panel en vivo: tarjetas, pedidos, alertas y grafica se refrescan solos cada 20s ---
// (las notificaciones las refresca layout_bottom.php para todo el panel)
var BADGE_CLASSES = {
    secondary: 'bg-surface-variant text-on-surface-variant',
    info: 'bg-primary-container text-on-primary-container',
    warning: 'bg-secondary-container text-on-secondary-container',
    success: 'bg-tertiary-container text-on-tertiary-container',
    dark: 'bg-error-container text-on-error-container'
};
var COLORES_CATEGORIA = ["#006a6a", "#21feff", "#865300", "#246d00", "#ba1a1a", "#ffa522"];

function pintarStats(d) {
    document.getElementById('statVentasConfirmadas').textContent = '$' + d.ventas_confirmadas;
    document.getElementById('statPedidosActivos').textContent = d.pedidos_activos + ' de ' + d.pedidos_totales;
    var art = document.getElementById('statStockBajo');
    art.textContent = d.stock_bajo + (d.stock_bajo === 1 ? ' artículo' : ' artículos');
}

function pintarPedidosRecientes(d) {
    var body = document.getElementById('pedidosRecientesBody');
    if (d.pedidos.length === 0) {
        body.innerHTML = '<tr><td colspan="4" class="px-5 py-6 text-center text-on-surface-variant">Sin pedidos todavía.</td></tr>';
        return;
    }
    body.innerHTML = d.pedidos.map(function(p) {
        var clases = BADGE_CLASSES[p.badge] || BADGE_CLASSES.secondary;
        return '<tr><td class="px-5 py-3 text-on-surface">#' + esc(p.id) + '</td><td class="px-5 py-3 text-on-surface">' + esc(p.cliente) + '</td>'
            + '<td class="px-5 py-3"><span class="' + clases + ' text-xs font-bold px-2 py-1 rounded-full">' + esc(p.estado) + '</span></td>'
            + '<td class="px-5 py-3 text-on-surface font-medium">$' + esc(p.total) + '</td></tr>';
    }).join('');
}

function pintarAlertasInventario(d) {
    var row = document.getElementById('alertasInventarioRow');
    if (d.productos.length === 0) {
        row.innerHTML = '<p class="text-on-surface-variant text-sm col-span-full">No hay productos con stock bajo por ahora.</p>';
        return;
    }
    row.innerHTML = d.productos.map(function(p) {
        return '<div class="flex items-center gap-3 p-3 rounded-lg bg-error-container/40">'
            + '<span class="material-symbols-outlined text-error" aria-hidden="true">warning</span>'
            + '<div><div class="font-bold text-on-surface text-sm">' + esc(p.NOMBRE) + '</div>'
            + '<div class="text-xs text-on-error-container">Stock actual: ' + esc(p.STOCK_ACTUAL) + ' uds.</div></div></div>';
    }).join('');
}

function pintarStockCategoria(d) {
    if (!window.stockChart) return;
    window.stockChart.data.labels = d.labels;
    window.stockChart.data.datasets[0].data = d.data;
    window.stockChart.update();
}

// Bordes y leyenda toman los colores del tema (claro u oscuro), no el blanco fijo de Chart.js.
function colorTema(nombre) { return 'rgb(' + getComputedStyle(document.documentElement).getPropertyValue('--c-' + nombre).trim() + ')'; }
window.stockChart = new Chart(document.getElementById("stockPieChart"), {
    type: "doughnut",
    data: {
        labels: <?php echo json_encode(array_column($stock_por_categoria, 'CATEGORIA')); ?>,
        datasets: [{
            data: <?php echo json_encode(array_map('intval', array_column($stock_por_categoria, 'STOCK'))); ?>,
            backgroundColor: COLORES_CATEGORIA,
            borderColor: colorTema('surface-container-lowest'),
            hoverBorderColor: colorTema('surface-container-lowest')
        }]
    },
    options: { maintainAspectRatio: false, plugins: { legend: { position: "bottom", labels: { boxWidth: 12, color: colorTema('on-surface-variant'), font: { family: 'Inter' } } } } }
});

function actualizarPanelCompleto() {
    fetch('ajax_panel.php?accion=dashboard_completo').then(r => r.json()).then(d => {
        if (d.error) return;
        pintarStats(d.stats);
        pintarPedidosRecientes(d.pedidos_recientes);
        pintarAlertasInventario(d.alertas_inventario);
        pintarStockCategoria(d.stock_categoria);
    }).catch(function(){});
}

setInterval(actualizarPanelCompleto, 20000); // todo el panel se refresca solo cada 20s
</script>
<?php require __DIR__ . '/layout_bottom.php'; ?>
