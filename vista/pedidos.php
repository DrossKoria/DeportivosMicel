<?php
/**
 * Variables que llegan desde pedidos.php antes del require de esta vista.
 * @var array $badges_estado
 * @var array $badges_pago
 * @var array $carrito
 * @var float|int $carrito_total
 * @var bool $es_cliente
 * @var array $estampados
 * @var array $metodos_pago
 * @var array $pedidos
 * @var array $productos_disponibles
 * @var array|null $flash
 */
require_once "layout_top.php";
?>
    <h1 class="text-2xl font-extrabold text-on-surface mb-6">Personalización y Pedidos</h1>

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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- RF4: selector de atributos -->
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-5">
            <h2 class="font-bold text-on-surface mb-4">1. Personaliza tu artículo</h2>
            <form method="POST" class="flex flex-col gap-4"><?php echo csrf_campo(); ?>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Producto (talla / color)</label>
                    <select name="id_producto" id="pedidoProducto" data-etiqueta="El producto" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <?php foreach ($productos_disponibles as $p): ?>
                            <option value="<?php echo $p['ID']; ?>" data-stock="<?php echo (int)$p['STOCK_ACTUAL']; ?>">
                                <?php echo htmlspecialchars($p['NOMBRE']); ?> — Talla: <?php echo htmlspecialchars($p['TAMAÑOS']); ?>, Color: <?php echo htmlspecialchars($p['COLOR']); ?>
                                ($<?php echo number_format($p['PRECIO'], 0, ',', '.'); ?>, disp. <?php echo $p['STOCK_ACTUAL']; ?>)
                                <?php echo $p['PERMITE_PERSONALIZAR'] ? '· admite estampado' : ''; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Estampado (opcional)</label>
                    <select name="id_estampado" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <option value="">Sin estampado</option>
                        <?php foreach ($estampados as $e): ?>
                            <option value="<?php echo $e['ID']; ?>"><?php echo htmlspecialchars($e['NOMBRE']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Cantidad</label>
                    <input type="number" name="cantidad" value="1" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" min="1" max="999" step="1" inputmode="numeric" data-regla="entero" data-etiqueta="La cantidad" id="pedidoCantidad" data-aviso-max="Solo hay {max} unidades disponibles de ese producto.">
                    <p id="pedidoStock" class="text-xs text-on-surface-variant mt-1"></p>
                </div>
                <script>
                // El maximo de la cantidad es el stock del producto elegido (el servidor vuelve a comprobarlo).
                (function () {
                    var sel = document.getElementById('pedidoProducto');
                    var cant = document.getElementById('pedidoCantidad');
                    var info = document.getElementById('pedidoStock');
                    if (!sel || !cant) return;
                    function actualizar() {
                        var op = sel.options[sel.selectedIndex];
                        var stock = op ? parseInt(op.getAttribute('data-stock'), 10) || 0 : 0;
                        cant.max = Math.max(1, Math.min(stock, 999));
                        if (info) info.textContent = stock > 0 ? 'Disponibles: ' + stock + '.' : 'Producto agotado: no se puede agregar.';
                        if (window.MicelValidacion && MicelValidacion.revisar) MicelValidacion.revisar(cant);
                    }
                    sel.addEventListener('change', actualizar);
                    actualizar();
                })();
                </script>
                <button type="submit" name="btnagregar_item" value="1" class="self-start flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
                    <span class="material-symbols-outlined text-lg">add</span> Agregar al pedido
                </button>
            </form>
        </div>

        <!-- Confirmar pedido -->
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-5">
            <h2 class="font-bold text-on-surface mb-4">2. Confirmar pedido</h2>
            <?php if (count($carrito) === 0): ?>
                <p class="text-on-surface-variant text-sm">Todavía no has agregado artículos.</p>
            <?php else: ?>
                <table class="w-full text-sm mb-4">
                    <thead><tr class="text-left text-on-surface-variant border-b border-surface-variant">
                        <th class="py-2 font-medium">Artículo</th><th class="py-2 font-medium">Cant.</th><th class="py-2 font-medium">Subtotal</th><th class="relative"><span class="sr-only">Quitar</span></th>
                    </tr></thead>
                    <tbody class="divide-y divide-surface-variant">
                    <?php foreach ($carrito as $i => $item): ?>
                        <tr>
                            <td class="py-2">
                                <div class="text-on-surface"><?php echo htmlspecialchars($item['nombre']); ?></div>
                                <div class="text-xs text-on-surface-variant">
                                    <?php echo htmlspecialchars($item['talla'] . ' / ' . $item['color']); ?>
                                    <?php if ($item['estampado_nombre']): ?> · <?php echo htmlspecialchars($item['estampado_nombre']); ?><?php endif; ?>
                                </div>
                            </td>
                            <td class="py-2 text-on-surface"><?php echo $item['cantidad']; ?></td>
                            <td class="py-2 text-on-surface font-medium">$<?php echo number_format($item['precio'] * $item['cantidad'], 0, ',', '.'); ?></td>
                            <td class="py-2">
                                <form method="POST" class="inline"><?php echo csrf_campo(); ?>
                                    <button type="submit" name="quitar_item" value="<?php echo $i; ?>" class="text-error hover:opacity-70"><span class="material-symbols-outlined text-lg">close</span></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="text-right text-lg font-bold text-on-surface mb-4">Total: $<?php echo number_format($carrito_total, 0, ',', '.'); ?></div>
                <form method="POST" class="flex flex-col gap-4"><?php echo csrf_campo(); ?>
                    <div>
                        <label for="pedidoCliente" class="block text-sm font-medium text-on-surface-variant mb-1">Cliente</label>
                        <select id="pedidoCliente" name="id_cliente" data-etiqueta="El cliente" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                            <option value="">Elige a nombre de quién va el pedido</option>
                            <?php foreach ($clientes as $cl): ?>
                                <option value="<?php echo (int)$cl['ID']; ?>"><?php echo htmlspecialchars($cl['NOMBRE'] . ' · ' . $cl['CORREO']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-on-surface-variant mt-1">El pedido, el correo de confirmación y la factura salen a nombre de este cliente.</p>
                    </div>
                    <div>
                        <label for="pedidoMetodoPago" class="block text-sm font-medium text-on-surface-variant mb-1">Método de pago</label>
                        <select id="pedidoMetodoPago" name="id_metodo_pago" data-etiqueta="El método de pago" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                            <?php foreach ($metodos_pago as $mp): ?>
                                <option value="<?php echo $mp['ID']; ?>"><?php echo htmlspecialchars($mp['NOMBRE']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="pedidoReferencia" class="block text-sm font-medium text-on-surface-variant mb-1">Referencia de pago (opcional)</label>
                        <input id="pedidoReferencia" type="text" name="referencia_pago" placeholder="Si no la conoces, se genera automáticamente" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="50" autocomplete="off" data-regla="referencia-pago">
                    </div>
                    <hr class="border-surface-variant">
                    <div class="text-xs font-bold uppercase tracking-wide text-on-surface-variant">Datos de envío</div>
                    <div>
                        <label for="pedidoDireccion" class="block text-sm font-medium text-on-surface-variant mb-1">Dirección de destino</label>
                        <input id="pedidoDireccion" type="text" name="direccion_destino" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="255" autocomplete="street-address" data-regla="direccion">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="pedidoCiudad" class="block text-sm font-medium text-on-surface-variant mb-1">Ciudad destino</label>
                            <input id="pedidoCiudad" type="text" name="ciudad_destino" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="ciudad" data-etiqueta="La ciudad de destino">
                        </div>
                        <div>
                            <label for="selectTransportistaPanel" class="block text-sm font-medium text-on-surface-variant mb-1">Transportista</label>
                            <select id="selectTransportistaPanel" name="transportista" required data-etiqueta="El transportista" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                                <?php foreach (VAL_TRANSPORTISTAS as $tr): ?><option value="<?php echo htmlspecialchars($tr); ?>"><?php echo htmlspecialchars($tr); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="pedidoNotas" class="block text-sm font-medium text-on-surface-variant mb-1">Notas (opcional)</label>
                        <input id="pedidoNotas" type="text" name="notas" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="500" autocomplete="off" data-regla="texto" data-etiqueta="Las notas" data-letras="2">
                    </div>
                    <button type="submit" name="btnconfirmar_pedido" value="1" class="self-end flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
                        <span class="material-symbols-outlined text-lg">check</span> Pagar y confirmar pedido
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-3 border-b border-surface-variant"><h2 class="font-bold text-on-surface"><?php echo $es_cliente ? 'Mis pedidos' : 'Pedidos recientes'; ?></h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                        <th class="px-5 py-3 font-medium">#</th>
                        <?php if (!$es_cliente): ?><th class="px-5 py-3 font-medium">Cliente</th><?php endif; ?>
                        <th class="px-5 py-3 font-medium">Total</th><th class="px-5 py-3 font-medium">Estado</th><th class="px-5 py-3 font-medium">Pago</th><th class="px-5 py-3 font-medium">Guía</th><th class="px-5 py-3 font-medium">Fecha</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-variant">
                <?php foreach ($pedidos as $p): ?>
                    <?php
                        $badge = $badges_estado[$p['ESTADO']] ?? 'bg-surface-variant text-on-surface-variant';
                        $badge_pago = $badges_pago[$p['ESTADO_PAGO']] ?? 'bg-surface-variant text-on-surface-variant';
                    ?>
                    <tr>
                        <td class="px-5 py-3 text-on-surface">#<?php echo $p['ID']; ?></td>
                        <?php if (!$es_cliente): ?><td class="px-5 py-3 text-on-surface"><?php echo htmlspecialchars($p['CLIENTE']); ?></td><?php endif; ?>
                        <td class="px-5 py-3 text-on-surface font-medium">$<?php echo number_format($p['TOTAL'], 0, ',', '.'); ?></td>
                        <td class="px-5 py-3"><span class="<?php echo $badge; ?> text-xs font-bold px-2 py-1 rounded-full"><?php echo htmlspecialchars(texto_estado($p['ESTADO'])); ?></span></td>
                        <td class="px-5 py-3"><span class="<?php echo $badge_pago; ?> text-xs font-bold px-2 py-1 rounded-full"><?php echo htmlspecialchars($p['ESTADO_PAGO'] ?? 'Sin pago'); ?></span></td>
                        <td class="px-5 py-3 text-xs text-on-surface-variant"><?php echo $p['NUMERO_GUIA'] ? htmlspecialchars($p['NUMERO_GUIA']) : 'Sin envío'; ?></td>
                        <td class="px-5 py-3 text-xs text-on-surface-variant"><?php echo formatear_fecha($p['FECHA_DE_CREACION']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($pedidos) === 0): ?>
                    <tr><td colspan="7" class="px-5 py-6 text-center text-on-surface-variant">Sin pedidos todavía.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="text-xs text-on-surface-variant px-5 py-3">Para generar la guía de envío o mover la etapa de un pedido, ve a <a href="rastreo.php" class="text-primary font-medium hover:underline">Rastreo de Pedido</a>.</p>
    </div>

<?php require_once "layout_bottom.php"; ?>
