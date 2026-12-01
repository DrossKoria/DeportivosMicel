<?php
// cliente/detalle-compra.php?id=N -- detalle de una compra del cliente (estilo Mercado Libre, con el diseño de la tienda):
// estado, acciones (volver a comprar, rastrear, factura, retracto, pagar), opinion del producto, direccion, productos,
// pago, factura, seguimiento del envio y, a la derecha, el detalle de la operacion.
$page_title = "Detalle de la compra";
$active_page = "mis_pedidos";
$requiere_sesion = true;
require_once __DIR__ . "/includes/header.php";
require_once __DIR__ . "/includes/helpers.php";
require_once __DIR__ . "/../modelo/fecha.php";
require_once __DIR__ . "/../modelo/pasarelas/FabricaPasarelas.php";

$uid = (int)$_SESSION['usuario_id'];
$id = (int)($_GET['id'] ?? 0);
// Solo compras del propio cliente: si el pedido no es suyo se responde igual que si no existiera.
$s = $conexion->prepare(
    "SELECT pe.ID, pe.TOTAL, pe.FECHA_DE_CREACION, pe.FECHA_DE_ENTREGA, pe.NOTAS, ep.NOMBRE AS ESTADO, mp.NOMBRE AS METODO
     FROM pedidos pe JOIN estados_pedidos ep ON ep.ID = pe.ID_ESTADO JOIN metodo_pagos mp ON mp.ID = pe.ID_METODO_PAGO
     WHERE pe.ID = ? AND pe.ID_USUARIO = ?");
$s->bind_param("ii", $id, $uid); $s->execute();
$pedido = $s->get_result()->fetch_assoc();

if (!$pedido) { ?>
    <section class="max-w-xl mx-auto px-4 py-20 text-center">
        <span class="material-symbols-outlined text-5xl text-outline" aria-hidden="true">search_off</span>
        <h1 class="text-xl font-bold text-on-surface mt-3">No encontramos esa compra</h1>
        <a href="mis-pedidos.php" class="inline-block mt-4 text-primary font-bold hover:underline">Volver a Mis compras</a>
    </section>
<?php require_once __DIR__ . "/includes/footer.php"; exit(); }

$s = $conexion->prepare(
    "SELECT d.CANTIDAD, d.PRECIO, d.SUBTOTAL, p.ID, p.NOMBRE, p.IMAGEN_URL, p.PRODUCTO_ACTIVO, c.NOMBRE AS CATEGORIA,
            t.TAMAÑOS AS TALLA, co.NOMBRE AS COLOR, es.NOMBRE AS ESTAMPADO,
            EXISTS (SELECT 1 FROM `reseñas` r WHERE r.ID_USUARIO = ? AND r.ID_PRODUCTO = p.ID) AS OPINO
     FROM detalle_pedido d JOIN productos p ON p.ID = d.ID_PRODUCTOS JOIN categoria c ON c.ID = p.ID_CATEGORIA
     JOIN `tamaños` t ON t.ID = p.ID_TAMAÑOS JOIN colores co ON co.ID = p.ID_COLOR LEFT JOIN estampado es ON es.ID = d.ID_ESTAMPADO
     WHERE d.ID_PEDIDO = ? ORDER BY d.ID");
$s->bind_param("ii", $uid, $id); $s->execute();
$lineas = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$s = $conexion->prepare("SELECT ID, NUMERO_GUIA, TRANSPORTISTA, DIRECCION_DESTINO, CIUDAD_DESTINO, ESTADO_ACTUAL, FECHA_ESTIMADA FROM envios WHERE ID_PEDIDO = ? LIMIT 1");
$s->bind_param("i", $id); $s->execute();
$envio = $s->get_result()->fetch_assoc();
$seguimiento = [];
if ($envio) {
    $s = $conexion->prepare("SELECT ESTADO, DESCRIPCION, REGISTRADO_EN FROM seguimiento_envios WHERE ID_ENVIO = ? ORDER BY REGISTRADO_EN DESC, ID DESC");
    $s->bind_param("i", $envio['ID']); $s->execute();
    $seguimiento = $s->get_result()->fetch_all(MYSQLI_ASSOC);
}
$s = $conexion->prepare("SELECT MONTO, REFERENCIA_EXTERNA, ESTADO_PAGO, FECHA_PAGO FROM pagos WHERE ID_PEDIDO = ? ORDER BY ID DESC LIMIT 1");
$s->bind_param("i", $id); $s->execute();
$pago = $s->get_result()->fetch_assoc();
$s = $conexion->prepare("SELECT FECHA_DE_CREACION FROM comprobantes WHERE ID_PEDIDO = ? ORDER BY ID DESC LIMIT 1");
$s->bind_param("i", $id); $s->execute();
$factura = $s->get_result()->fetch_assoc();

// ---------- Datos que se muestran ----------
$ESTADO_VISTA = [
    'Preparacion' => ['En preparación', '#f59e0b', 'Estamos preparando tu pedido. Llega en 2 a 5 días hábiles desde el despacho.'],
    'Despacho' => ['Despachado', '#0ea5e9', 'Tu pedido ya salió de la tienda. Llega en 2 a 5 días hábiles.'],
    'En Ruta' => ['En camino', '#0ea5e9', 'La transportadora está llevando tu pedido.'],
    'Entregado' => ['Entregado', '#16a34a', ''],
    'Cancelado' => ['Cancelado', '#9ca3af', 'Esta compra fue cancelada. Si se había descontado stock, ya volvió a la tienda y no se cobró nada.'],
];
[$txt_estado, $color_estado, $mensaje_estado] = $ESTADO_VISTA[$pedido['ESTADO']] ?? [$pedido['ESTADO'], '#9ca3af', ''];
$MESES = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$DIAS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
$fecha_larga = fn($f) => (int)date('j', strtotime($f)) . ' de ' . $MESES[(int)date('n', strtotime($f))];
$pesos = fn($v) => '$' . number_format((float)$v, 0, ',', '.');

// Retracto (Ley 1480, art. 47): 5 dias habiles desde la entrega; no aplica a productos personalizados.
$personalizado = (bool)array_filter($lineas, fn($l) => $l['ESTAMPADO'] && mb_strtolower(trim($l['ESTAMPADO'])) !== 'sin estampado');
$limite_retracto = null;
if ($pedido['ESTADO'] === 'Entregado') {
    $entrega = $pedido['FECHA_DE_ENTREGA'];
    foreach ($seguimiento as $ev) { if (!$entrega && $ev['ESTADO'] === 'Entregado') $entrega = $ev['REGISTRADO_EN']; }
    if ($entrega) {
        $d = new DateTime(substr($entrega, 0, 10)); $habiles = 0;
        while ($habiles < 5) { $d->modify('+1 day'); if ((int)$d->format('N') < 6) $habiles++; } // sin contar sabados ni domingos
        $limite_retracto = $d;
    }
    $mensaje_estado = $personalizado ? 'Los productos personalizados no tienen derecho de retracto. Si algo llegó mal, usa la garantía.'
        : ($limite_retracto && $limite_retracto >= new DateTime('today')
            ? 'Puedes pedir el retracto hasta el ' . $DIAS[(int)$limite_retracto->format('w')] . ' ' . $fecha_larga($limite_retracto->format('Y-m-d')) . '.'
            : 'El plazo de retracto ya terminó. Si tienes un problema con el producto, puedes usar la garantía.');
}
$puede_retracto = !$personalizado && $limite_retracto && $limite_retracto >= new DateTime('today');
$pago_pendiente_pasarela = $pago && $pago['ESTADO_PAGO'] === 'PENDIENTE' && $pedido['ESTADO'] !== 'Cancelado' && FabricaPasarelas::metodoUsaPasarela($pedido['METODO']);
$principal = $lineas[0] ?? null;
$por_opinar = $pedido['ESTADO'] === 'Entregado' ? array_values(array_filter($lineas, fn($l) => !$l['OPINO'] && (int)$l['PRODUCTO_ACTIVO'] === 1)) : [];
$caja = 'bg-surface-container-lowest border border-outline-variant rounded-xl shadow-sm';
$BADGE_PAGO = ['APROBADO' => ['Aprobado', 'bg-tertiary-container text-on-tertiary-container'], 'PENDIENTE' => ['Pendiente', 'bg-secondary-container text-on-secondary-container'],
    'RECHAZADO' => ['Rechazado', 'bg-error-container text-on-error-container']];
?>

<section class="max-w-6xl mx-auto px-4 md:px-8 py-8 md:py-10">
    <a href="mis-pedidos.php" class="inline-flex items-center gap-1 text-sm font-bold text-primary hover:underline mb-5">
        <span class="material-symbols-outlined text-lg" aria-hidden="true">arrow_back</span> Mis compras</a>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 flex flex-col gap-4">

            <?php if ($por_opinar): $op = $por_opinar[0]; ?>
            <div class="<?php echo $caja; ?> px-5 py-4 flex flex-wrap items-center justify-between gap-3">
                <span class="text-sm text-on-surface">¿Qué te pareció <?php echo count($por_opinar) > 1 ? htmlspecialchars($op['NOMBRE']) : 'tu producto'; ?>?</span>
                <span class="flex gap-1" role="group" aria-label="Califica de 1 a 5 estrellas">
                    <?php for ($e = 1; $e <= 5; $e++): ?>
                        <a href="resenas.php?opinar=<?php echo (int)$op['ID']; ?>&amp;estrellas=<?php echo $e; ?>#dejar-opinion" class="estrella-opinion text-[#f5a524] hover:scale-110 transition-transform"
                           aria-label="<?php echo $e; ?> de 5 estrellas"><span class="material-symbols-outlined text-3xl" aria-hidden="true">star</span></a>
                    <?php endfor; ?>
                </span>
            </div>
            <?php endif; ?>

            <!-- Estado y acciones -->
            <div class="<?php echo $caja; ?> p-5 sm:p-6">
                <div class="flex gap-4 justify-between">
                    <div class="min-w-0">
                        <p class="text-sm flex flex-wrap items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full inline-block" style="background:<?php echo $color_estado; ?>" aria-hidden="true"></span>
                            <b class="text-on-surface"><?php echo $txt_estado; ?></b>
                            <span class="text-on-surface-variant"><?php echo formatear_fecha($pedido['FECHA_DE_CREACION'], 'd/m/Y - H:i'); ?></span>
                        </p>
                        <h1 class="text-xl md:text-2xl font-bold text-on-surface mt-1"><?php echo htmlspecialchars($principal['NOMBRE'] ?? 'Pedido #' . $pedido['ID']); ?>
                            <?php if (count($lineas) > 1): ?><span class="text-on-surface-variant font-medium text-lg">y <?php echo count($lineas) - 1; ?> producto<?php echo count($lineas) > 2 ? 's' : ''; ?> más</span><?php endif; ?></h1>
                        <?php if ($mensaje_estado): ?><p class="text-on-surface-variant mt-1"><?php echo htmlspecialchars($mensaje_estado); ?></p><?php endif; ?>
                    </div>
                    <?php if ($principal && !empty($principal['IMAGEN_URL'])): ?>
                        <span class="hidden sm:flex w-24 h-24 rounded-lg border border-outline-variant bg-white items-center justify-center overflow-hidden flex-shrink-0">
                            <?php echo producto_imagen_html($principal['IMAGEN_URL'], $ruta_raiz, $principal['CATEGORIA'], $principal['NOMBRE'], (int)$principal['ID'], 'w-full h-full object-contain p-1', ''); ?></span>
                    <?php endif; ?>
                </div>
                <!-- Acciones en circulos -->
                <div class="flex flex-wrap gap-5 mt-5">
                    <?php $acciones = [];
                    if ($pago_pendiente_pasarela) $acciones[] = ['pago_qr.php?pedido=' . $pedido['ID'], 'qr_code_2', 'Pagar ahora'];
                    if ($principal && (int)$principal['PRODUCTO_ACTIVO'] === 1) $acciones[] = ['producto.php?id=' . $principal['ID'], 'add_shopping_cart', 'Volver a comprar'];
                    if ($envio && $pedido['ESTADO'] !== 'Cancelado') $acciones[] = ['rastreo.php?guia=' . urlencode($envio['NUMERO_GUIA']), 'local_shipping', 'Rastrear envío'];
                    if ($pago && $pago['ESTADO_PAGO'] === 'APROBADO') $acciones[] = ['ver_factura.php?pedido=' . $pedido['ID'], 'receipt_long', 'Ver factura'];
                    if ($puede_retracto) $acciones[] = ['pqrs.php?tipo=Retracto&pedido=' . $pedido['ID'], 'undo', 'Pedir retracto'];
                    foreach ($acciones as [$url, $icono, $texto]): ?>
                        <a href="<?php echo htmlspecialchars($url); ?>" class="accion-compra flex flex-col items-center gap-1.5 w-20 text-center group"<?php echo $icono === 'receipt_long' ? ' target="_blank" rel="noopener"' : ''; ?>>
                            <span class="w-14 h-14 rounded-full bg-primary-container/40 text-on-primary-container flex items-center justify-center group-hover:bg-primary-container transition-colors">
                                <span class="material-symbols-outlined" aria-hidden="true"><?php echo $icono; ?></span></span>
                            <span class="text-xs font-medium text-on-surface leading-tight"><?php echo $texto; ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <a href="soporte.php" class="<?php echo $caja; ?> px-5 py-3.5 flex items-center gap-3 text-primary font-bold hover:bg-surface-container-low transition-colors">
                <span class="material-symbols-outlined" aria-hidden="true">support_agent</span><span class="flex-1">¿Necesitas ayuda con esta compra?</span>
                <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></a>

            <!-- Detalle de la compra -->
            <div class="<?php echo $caja; ?> overflow-hidden">
                <h2 class="px-5 py-4 border-b border-outline-variant font-bold text-on-surface">Detalle de la compra</h2>
                <ul class="divide-y divide-outline-variant">
                    <?php if ($envio): ?>
                    <li class="px-5 py-4 flex items-center gap-4">
                        <span class="w-11 h-11 rounded-lg border border-outline-variant flex items-center justify-center text-on-surface-variant flex-shrink-0"><span class="material-symbols-outlined" aria-hidden="true">home</span></span>
                        <span class="text-sm text-on-surface"><?php echo htmlspecialchars($envio['DIRECCION_DESTINO'] . ', ' . $envio['CIUDAD_DESTINO']); ?>
                            <span class="block text-xs text-on-surface-variant"><?php echo htmlspecialchars($envio['TRANSPORTISTA']); ?> · Guía <?php echo htmlspecialchars($envio['NUMERO_GUIA']); ?><?php echo $pedido['NOTAS'] ? ' · ' . htmlspecialchars($pedido['NOTAS']) : ''; ?></span></span>
                    </li>
                    <?php endif; ?>
                    <?php foreach ($lineas as $l): ?>
                    <li>
                        <a href="producto.php?id=<?php echo (int)$l['ID']; ?>" class="px-5 py-4 flex items-center gap-4 hover:bg-surface-container-low transition-colors">
                            <span class="w-11 h-11 rounded-lg border border-outline-variant bg-white flex items-center justify-center overflow-hidden flex-shrink-0">
                                <?php echo !empty($l['IMAGEN_URL']) ? producto_imagen_html($l['IMAGEN_URL'], $ruta_raiz, $l['CATEGORIA'], $l['NOMBRE'], (int)$l['ID'], 'w-full h-full object-contain', '') : '<span class="material-symbols-outlined text-outline" aria-hidden="true">checkroom</span>'; ?></span>
                            <span class="flex-1 min-w-0 text-sm text-on-surface"><?php echo htmlspecialchars($l['NOMBRE']); ?>
                                <span class="block text-xs text-on-surface-variant"><?php echo (int)$l['CANTIDAD']; ?> unidad<?php echo (int)$l['CANTIDAD'] === 1 ? '' : 'es'; ?> · Talla <?php echo htmlspecialchars($l['TALLA']); ?> · <?php echo htmlspecialchars($l['COLOR']); ?>
                                    <?php if ($l['ESTAMPADO']): ?> · Estampado: <?php echo htmlspecialchars($l['ESTAMPADO']); ?><?php endif; ?></span></span>
                            <span class="material-symbols-outlined text-on-surface-variant" aria-hidden="true">chevron_right</span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                    <?php if ($pago): ?>
                    <li class="px-5 py-4 flex items-center gap-4">
                        <span class="w-11 h-11 rounded-lg border border-outline-variant bg-white flex items-center justify-center overflow-hidden flex-shrink-0 text-primary">
                            <?php echo logo_marca_html($pedido['METODO'], $ruta_raiz, 'w-8 h-8', icono_pago_respaldo($pedido['METODO'])); ?></span>
                        <span class="flex-1 text-sm text-on-surface"><?php echo $pesos($pago['MONTO']); ?>
                            <span class="block text-xs text-on-surface-variant"><?php echo htmlspecialchars($pedido['METODO']); ?> · <?php echo $fecha_larga($pago['FECHA_PAGO'] ?: $pedido['FECHA_DE_CREACION']); ?></span></span>
                        <?php [$tp, $cp] = $BADGE_PAGO[$pago['ESTADO_PAGO']] ?? [$pago['ESTADO_PAGO'], 'bg-surface-variant text-on-surface-variant']; ?>
                        <span class="<?php echo $cp; ?> text-xs font-bold px-2.5 py-1 rounded-full">Pago <?php echo mb_strtolower($tp); ?></span>
                    </li>
                    <?php endif; ?>
                    <?php if ($pago && $pago['ESTADO_PAGO'] === 'APROBADO'): ?>
                    <li>
                        <a href="ver_factura.php?pedido=<?php echo (int)$pedido['ID']; ?>" target="_blank" rel="noopener" class="px-5 py-4 flex items-center gap-4 hover:bg-surface-container-low transition-colors">
                            <span class="w-11 h-11 rounded-lg border border-outline-variant flex items-center justify-center text-on-surface-variant flex-shrink-0"><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span></span>
                            <span class="flex-1 text-sm text-on-surface">Factura de la compra
                                <span class="block text-xs text-on-surface-variant"><?php echo $factura ? 'Generada el ' . $fecha_larga($factura['FECHA_DE_CREACION']) : 'Se genera al abrirla'; ?> · PDF</span></span>
                            <span class="material-symbols-outlined text-on-surface-variant" aria-hidden="true">chevron_right</span>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>

            <?php if ($seguimiento): ?>
            <!-- Seguimiento del envio -->
            <div class="<?php echo $caja; ?> p-5 sm:p-6">
                <h2 class="font-bold text-on-surface mb-4">Seguimiento del envío</h2>
                <ol class="relative border-l-2 border-outline-variant ml-2 flex flex-col gap-5">
                    <?php foreach ($seguimiento as $k => $ev): ?>
                        <li class="pl-5 relative">
                            <span class="absolute -left-[9px] top-1 w-4 h-4 rounded-full border-2 <?php echo $k === 0 ? 'bg-primary border-primary' : 'bg-surface-container-lowest border-outline'; ?>" aria-hidden="true"></span>
                            <p class="text-sm font-bold text-on-surface"><?php echo htmlspecialchars($ESTADO_VISTA[$ev['ESTADO']][0] ?? $ev['ESTADO']); ?></p>
                            <?php if ($ev['DESCRIPCION']): ?><p class="text-sm text-on-surface-variant"><?php echo htmlspecialchars($ev['DESCRIPCION']); ?></p><?php endif; ?>
                            <p class="text-xs text-on-surface-variant"><?php echo formatear_fecha($ev['REGISTRADO_EN']); ?></p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
            <?php endif; ?>
        </div>

        <!-- Detalle de la operacion -->
        <aside class="lg:col-span-4 lg:sticky lg:top-24 flex flex-col gap-4">
            <div class="<?php echo $caja; ?> p-5">
                <h2 class="font-bold text-lg text-on-surface">Detalle de la operación</h2>
                <p class="text-sm text-on-surface-variant mb-4"><?php echo $fecha_larga($pedido['FECHA_DE_CREACION']); ?> | <span class="text-primary font-bold">Pedido #<?php echo (int)$pedido['ID']; ?></span></p>
                <dl class="flex flex-col gap-3 text-sm">
                    <?php foreach ($lineas as $l): ?>
                        <div class="flex justify-between gap-3"><dt class="min-w-0"><span class="block truncate text-on-surface"><?php echo htmlspecialchars($l['NOMBRE']); ?></span>
                            <span class="text-xs text-on-surface-variant"><?php echo (int)$l['CANTIDAD']; ?> × <?php echo $pesos($l['PRECIO']); ?></span></dt>
                            <dd class="text-on-surface tabular-nums whitespace-nowrap"><?php echo $pesos($l['SUBTOTAL']); ?></dd></div>
                    <?php endforeach; ?>
                    <?php $envio_cobrado = envio_costo_pedido($conexion, (int)$pedido['ID']); ?>
                    <div class="flex justify-between"><dt class="text-on-surface">Envío</dt>
                        <dd class="<?php echo $envio_cobrado > 0 ? 'text-on-surface tabular-nums' : 'text-tertiary font-bold'; ?>"><?php echo $envio_cobrado > 0 ? $pesos($envio_cobrado) : 'Gratis'; ?></dd></div>
                </dl>
                <div class="flex justify-between mt-4 pt-4 border-t border-outline-variant font-bold text-on-surface">
                    <span><?php echo $pago && $pago['ESTADO_PAGO'] === 'APROBADO' ? 'Total pagado' : 'Total'; ?></span><span class="tabular-nums"><?php echo $pesos($pedido['TOTAL']); ?></span>
                </div>
            </div>
            <?php if ($pago): ?>
            <div class="<?php echo $caja; ?> p-5 flex gap-4">
                <span class="w-12 h-12 rounded-full border border-outline-variant bg-white flex items-center justify-center overflow-hidden flex-shrink-0 text-primary">
                    <?php echo logo_marca_html($pedido['METODO'], $ruta_raiz, 'w-8 h-8', icono_pago_respaldo($pedido['METODO'])); ?></span>
                <div class="min-w-0 text-sm">
                    <p class="font-bold text-on-surface"><?php echo $pesos($pago['MONTO']); ?></p>
                    <p class="text-on-surface"><?php echo htmlspecialchars($pedido['METODO']); ?></p>
                    <p class="text-on-surface-variant break-all">Ref. <?php echo htmlspecialchars($pago['REFERENCIA_EXTERNA']); ?></p>
                    <?php if ($pago_pendiente_pasarela): ?><a href="pago_qr.php?pedido=<?php echo (int)$pedido['ID']; ?>" class="inline-block mt-2 font-bold text-primary hover:underline">Terminar el pago</a><?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </aside>
    </div>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
