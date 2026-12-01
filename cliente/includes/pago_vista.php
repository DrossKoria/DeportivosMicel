<?php
/**
 * cliente/includes/pago_vista.php -- paso de pago del cliente, en dos pantallas (como Mercado Libre, con el diseño de la tienda):
 *   1) Carrito: elegir que productos pagar, cambiar cantidades, quitar; resumen con descuentos.
 *   2) Finaliza tu compra: entrega (direccion y transportadora), medio de pago y facturacion.
 * Las dos viven dentro del mismo <form> de confirmar (controlador/crear_pedido.php, btnconfirmar_pedido); los botones
 * de cantidad y quitar usan otro formulario (#formAccionesCarrito) porque un <form> no puede ir dentro de otro.
 * Lo incluye pedidos_vista.php. Usa: $carrito, $metodos_pago, $conexion, $ruta_raiz, $ruta_cliente, $logueado.
 */

// Datos actuales de cada producto del carrito: foto, stock, precio normal y oferta (para tachados y descuentos).
$info_carrito = [];
if ($carrito) {
    $ids = array_values(array_unique(array_map(fn($it) => (int)$it['id_producto'], $carrito)));
    $s = $conexion->prepare("SELECT p.ID, p.IMAGEN_URL, p.STOCK_ACTUAL, c.NOMBRE AS CATEGORIA, " . oferta_sql_columnas() . "
                             FROM productos p JOIN categoria c ON c.ID = p.ID_CATEGORIA " . oferta_sql_join() . "
                             WHERE p.ID IN (" . implode(',', array_fill(0, count($ids), '?')) . ")");
    $s->bind_param(str_repeat('i', count($ids)), ...$ids);
    $s->execute();
    foreach ($s->get_result()->fetch_all(MYSQLI_ASSOC) as $f) { $info_carrito[(int)$f['ID']] = $f; }
}
$pesos = fn($v) => '$' . number_format((float)$v, 0, ',', '.');

// Facturacion y ultima direccion usada (para no tener que escribirla en cada compra).
$facturacion = null;
$ultima_dir = null;
if (!empty($_SESSION['usuario_id'])) {
    $uid = (int)$_SESSION['usuario_id'];
    $s = $conexion->prepare("SELECT NOMBRE, TIPO_DOC, DOCUMENTO, CORREO FROM usuarios WHERE ID = ?");
    $s->bind_param('i', $uid); $s->execute();
    $facturacion = $s->get_result()->fetch_assoc();
    $s = $conexion->prepare("SELECT e.DIRECCION_DESTINO, e.CIUDAD_DESTINO, e.TRANSPORTISTA FROM envios e JOIN pedidos p ON p.ID = e.ID_PEDIDO
                             WHERE p.ID_USUARIO = ? ORDER BY e.ID DESC LIMIT 1");
    $s->bind_param('i', $uid); $s->execute();
    $ultima_dir = $s->get_result()->fetch_assoc();
}
// Si el intento anterior de pagar fallo, se recupera lo que la persona habia marcado y escrito.
$previo = $_SESSION['form_pago'] ?? null;
unset($_SESSION['form_pago']);
if ($previo && trim($previo['direccion_destino']) !== '') {
    $ultima_dir = ['DIRECCION_DESTINO' => $previo['direccion_destino'], 'CIUDAD_DESTINO' => $previo['ciudad_destino'], 'TRANSPORTISTA' => $previo['transportista']];
    $mostrar_campos_dir = true; // se dejan los campos a la vista para corregir
}
$marcado = fn(int $i) => !$previo || $previo['items'] === null || in_array($i, $previo['items'], true);
$reglas_envio = envio_reglas($conexion); // envio gratis desde X pesos (se cambia en el panel, Ofertas > Envío)
$caja = 'bg-surface-container-lowest border border-outline-variant rounded-xl shadow-sm';
$campo = 'w-full px-4 py-3 bg-white border border-outline-variant rounded-lg text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors';
?>
<!-- Botones de cantidad y quitar del carrito (se asocian con form="formAccionesCarrito") -->
<form method="POST" id="formAccionesCarrito" class="hidden"><?php echo csrf_campo(); ?><input type="hidden" name="desde_pago" value="1"><input type="hidden" name="delta" value="1"></form>

<section id="carritoActual" class="hidden max-w-7xl mx-auto px-4 md:px-8 pt-8 pb-10">
<?php if (count($carrito) === 0): ?>
    <div class="<?php echo $caja; ?> p-10 text-center max-w-xl mx-auto">
        <span class="material-symbols-outlined text-5xl text-outline" aria-hidden="true">shopping_cart</span>
        <p class="font-bold text-on-surface mt-2">Tu carrito está vacío</p>
        <button type="button" onclick="volverAVistaCompra()" class="mt-4 text-primary font-bold hover:underline">Seguir comprando</button>
    </div>
<?php else: ?>
<form method="POST" id="formPago"><?php echo csrf_campo(); ?>
    <input type="hidden" name="seleccion_carrito" value="1">
    <!-- Migas: Carrito > Finalizar -->
    <ol class="flex items-center gap-2 text-sm mb-6" aria-label="Pasos de la compra">
        <li><button type="button" onclick="volverAVistaCompra()" class="flex items-center gap-1 font-bold text-on-surface-variant hover:text-primary">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">arrow_back</span> Seguir comprando</button></li>
        <li class="text-outline" aria-hidden="true">·</li>
        <li><button type="button" data-ir-paso="carrito" class="paso-miga font-bold">1. Carrito</button></li>
        <li class="text-outline" aria-hidden="true">›</li>
        <li><button type="button" data-ir-paso="finalizar" class="paso-miga font-bold">2. Finaliza tu compra</button></li>
    </ol>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 flex flex-col gap-4">

            <!-- ===================== PASO 1: CARRITO ===================== -->
            <div id="pasoCarrito" class="flex flex-col gap-4">
                <div class="<?php echo $caja; ?> px-5 py-4 flex items-center justify-between gap-3">
                    <label class="flex items-center gap-3 font-bold text-on-surface cursor-pointer">
                        <input type="checkbox" id="marcarTodos" checked class="w-5 h-5 rounded border-outline text-primary focus:ring-primary"> Todos los productos
                    </label>
                    <span id="contadorCarrito" class="text-sm text-on-surface-variant"></span>
                </div>

                <div class="<?php echo $caja; ?> overflow-hidden">
                    <div class="px-5 py-4 border-b border-outline-variant flex items-center gap-2 font-bold text-on-surface">
                        <span class="material-symbols-outlined text-primary" aria-hidden="true">storefront</span> Productos de Deportivos MICEL
                    </div>
                    <ul class="divide-y divide-outline-variant">
                    <?php foreach ($carrito as $i => $item):
                        $inf = $info_carrito[(int)$item['id_producto']] ?? null;
                        $cant = (int)$item['cantidad'];
                        $unit = (float)$item['precio'];
                        $normal = $inf ? max((float)$inf['PRECIO_NORMAL'], $unit) : $unit;
                        $pct = $normal > $unit ? (int)round(100 - $unit * 100 / $normal) : 0;
                        $otras = 0; foreach ($carrito as $j => $it) { if ($j !== $i && (int)$it['id_producto'] === (int)$item['id_producto']) $otras += (int)$it['cantidad']; }
                        $disponibles = $inf ? max(0, (int)$inf['STOCK_ACTUAL'] - $otras) : $cant; ?>
                        <li class="fila-carrito px-5 py-4 flex gap-4" data-indice="<?php echo $i; ?>" data-normal="<?php echo $normal * $cant; ?>" data-pagar="<?php echo $unit * $cant; ?>" data-cantidad="<?php echo $cant; ?>"
                            data-unidad-normal="<?php echo $normal; ?>" data-unidad-pagar="<?php echo $unit; ?>">
                            <input type="checkbox" name="items[]" value="<?php echo $i; ?>" <?php echo $marcado($i) ? 'checked' : ''; ?> aria-label="Pagar <?php echo htmlspecialchars($item['nombre']); ?>"
                                   class="marca-item mt-8 w-5 h-5 rounded border-outline text-primary focus:ring-primary flex-shrink-0">
                            <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-lg border border-outline-variant bg-white flex items-center justify-center overflow-hidden flex-shrink-0">
                                <?php if ($inf && !empty($inf['IMAGEN_URL'])): echo producto_imagen_html($inf['IMAGEN_URL'], $ruta_raiz, $inf['CATEGORIA'], $item['nombre'], (int)$item['id_producto'], 'w-full h-full object-contain p-1');
                                else: ?><span class="material-symbols-outlined text-4xl text-primary/70" aria-hidden="true">checkroom</span><?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-0 flex flex-col sm:flex-row sm:items-start gap-3">
                                <div class="flex-1 min-w-0">
                                    <p class="font-medium text-on-surface flex items-start gap-2"><span><?php echo htmlspecialchars($item['nombre']); ?></span>
                                        <button type="submit" form="formAccionesCarrito" name="quitar_item" value="<?php echo $i; ?>" title="Eliminar" aria-label="Eliminar <?php echo htmlspecialchars($item['nombre']); ?> del carrito"
                                                class="text-on-surface-variant hover:text-error flex-shrink-0"><span class="material-symbols-outlined text-lg" aria-hidden="true">delete</span></button></p>
                                    <p class="text-xs text-on-surface-variant mt-0.5">Talla <?php echo htmlspecialchars($item['talla']); ?> · Color <?php echo htmlspecialchars($item['color']); ?>
                                        <?php if ($item['estampado_nombre']): ?> · Estampado: <?php echo htmlspecialchars($item['estampado_nombre']); ?><?php endif; ?></p>
                                    <div class="flex items-center gap-3 mt-3">
                                        <div class="inline-flex items-center border border-outline-variant rounded-lg overflow-hidden" role="group" aria-label="Cantidad">
                                            <button type="submit" form="formAccionesCarrito" name="cambiar_cantidad" value="<?php echo $i; ?>" onclick="this.form.delta.value=-1" data-delta="-1"
                                                    <?php echo $cant <= 1 ? 'disabled' : ''; ?> aria-label="Quitar una unidad"
                                                    class="boton-cantidad w-9 h-9 flex items-center justify-center text-primary hover:bg-surface-container-high disabled:text-outline disabled:hover:bg-transparent">
                                                <span class="material-symbols-outlined text-lg" aria-hidden="true">remove</span></button>
                                            <span class="cant-valor w-10 text-center font-bold text-on-surface tabular-nums" aria-live="polite"><?php echo $cant; ?></span>
                                            <button type="submit" form="formAccionesCarrito" name="cambiar_cantidad" value="<?php echo $i; ?>" onclick="this.form.delta.value=1" data-delta="1"
                                                    <?php echo $cant >= $disponibles ? 'disabled' : ''; ?> aria-label="Agregar una unidad"
                                                    class="boton-cantidad w-9 h-9 flex items-center justify-center text-primary hover:bg-surface-container-high disabled:text-outline disabled:hover:bg-transparent">
                                                <span class="material-symbols-outlined text-lg" aria-hidden="true">add</span></button>
                                        </div>
                                        <span class="texto-disponibles text-xs text-on-surface-variant" data-disponibles="<?php echo $disponibles; ?>"><?php echo $disponibles; ?> disponible<?php echo $disponibles === 1 ? '' : 's'; ?></span>
                                    </div>
                                    <p class="aviso-linea text-xs text-error mt-2 hidden" role="alert"></p>
                                </div>
                                <div class="sm:text-right flex-shrink-0">
                                    <?php if ($pct > 0): ?>
                                        <p class="text-xs text-on-surface-variant flex sm:justify-end items-center gap-2"><span class="linea-normal line-through"><?php echo $pesos($normal * $cant); ?></span>
                                            <span class="bg-tertiary-container text-on-tertiary-container font-extrabold px-1.5 py-0.5 rounded"><?php echo $pct; ?>% OFF</span></p>
                                    <?php endif; ?>
                                    <p class="linea-pagar text-xl font-bold text-on-surface"><?php echo $pesos($unit * $cant); ?></p>
                                    <p class="linea-cu text-xs text-on-surface-variant<?php echo $cant > 1 ? '' : ' hidden'; ?>"><?php echo $pesos($unit); ?> c/u</p>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                    <!-- Barra de envio gratis: se llena con lo que suman los productos marcados (JS de abajo) -->
                    <div class="px-5 py-4 border-t border-outline-variant">
                        <div class="flex items-center justify-between text-sm"><span class="text-on-surface">Envío</span>
                            <span class="text-right"><span class="envio-tachado text-xs text-on-surface-variant line-through mr-1 tabular-nums"></span><span class="envio-valor font-bold"></span></span></div>
                        <div class="mt-2 h-2 rounded-full bg-surface-container-high overflow-hidden" role="progressbar" aria-label="Avance hacia el envío gratis"
                             aria-valuemin="0" aria-valuemax="100" id="progresoEnvio"><div class="barra-envio h-full rounded-full transition-all duration-500" style="width:0"></div></div>
                        <p class="text-xs text-on-surface-variant mt-2" id="textoEnvio" aria-live="polite"></p>
                    </div>
                </div>
            </div>

            <!-- ===================== PASO 2: FINALIZA TU COMPRA ===================== -->
            <div id="pasoFinalizar" class="hidden flex flex-col gap-4">
                <h2 class="text-2xl font-bold text-on-surface">Finaliza tu compra</h2>
                <!-- Lo que se va a pagar -->
                <ul class="flex flex-col gap-2" id="resumenProductos">
                    <?php foreach ($carrito as $i => $item): $inf = $info_carrito[(int)$item['id_producto']] ?? null; ?>
                        <li class="mini-producto flex items-center gap-3" data-indice="<?php echo $i; ?>">
                            <span class="w-14 h-14 rounded-lg border border-outline-variant bg-white flex items-center justify-center overflow-hidden flex-shrink-0">
                                <?php if ($inf && !empty($inf['IMAGEN_URL'])): echo producto_imagen_html($inf['IMAGEN_URL'], $ruta_raiz, $inf['CATEGORIA'], $item['nombre'], (int)$item['id_producto'], 'w-full h-full object-contain p-0.5', '');
                                else: ?><span class="material-symbols-outlined text-2xl text-primary/70" aria-hidden="true">checkroom</span><?php endif; ?>
                            </span>
                            <span class="min-w-0">
                                <?php if (!empty($inf['OFERTA_PCT'])): ?><span class="insignia-oferta px-1.5 py-0.5 rounded text-[10px] font-extrabold uppercase">Oferta -<?php echo (int)$inf['OFERTA_PCT']; ?> %</span><?php endif; ?>
                                <span class="block text-sm text-on-surface truncate"><?php echo htmlspecialchars($item['nombre']); ?> <span class="mini-cant text-on-surface-variant">× <?php echo (int)$item['cantidad']; ?></span></span>
                                <span class="block text-xs text-on-surface-variant">Talla <?php echo htmlspecialchars($item['talla']); ?> · Color <?php echo htmlspecialchars($item['color']); ?></span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <!-- Forma de entrega -->
                <div class="<?php echo $caja; ?> p-5 sm:p-6">
                    <h3 class="font-bold text-lg text-on-surface mb-4">Forma de entrega</h3>
                    <div class="inline-flex rounded-lg bg-surface-container-high p-1 mb-4">
                        <span class="px-6 py-1.5 rounded-md bg-white border-2 border-primary text-center text-sm font-bold text-on-surface">Envío a domicilio<span class="envio-valor block text-xs font-bold"></span></span>
                    </div>
                    <?php $tiene_dir = $ultima_dir && $ultima_dir['DIRECCION_DESTINO'] !== '' && empty($mostrar_campos_dir); ?>
                    <div id="tarjetaDireccion" class="<?php echo $tiene_dir ? '' : 'hidden'; ?> flex items-start gap-3 rounded-xl border-2 border-primary bg-primary/5 p-4">
                        <span class="material-symbols-outlined text-3xl text-primary" aria-hidden="true">home_pin</span>
                        <div class="min-w-0">
                            <p class="font-bold text-on-surface" id="textoDireccion"><?php echo htmlspecialchars($ultima_dir['DIRECCION_DESTINO'] ?? ''); ?></p>
                            <p class="text-sm text-on-surface-variant" id="textoCiudad"><?php echo htmlspecialchars($ultima_dir['CIUDAD_DESTINO'] ?? ''); ?></p>
                            <button type="button" id="cambiarDireccion" class="text-sm font-bold text-primary hover:underline mt-1">Cambiar dirección</button>
                        </div>
                    </div>
                    <div id="camposDireccion" class="<?php echo $tiene_dir ? 'hidden' : ''; ?> grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label for="direccionDestino" class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Dirección de destino</label>
                            <input type="text" id="direccionDestino" name="direccion_destino" required value="<?php echo htmlspecialchars($ultima_dir['DIRECCION_DESTINO'] ?? ''); ?>"
                                   placeholder="Ej. Calle 45 # 12-34, apto 301" class="<?php echo $campo; ?>" maxlength="255" autocomplete="street-address" data-regla="direccion">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="ciudadDestino" class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Ciudad destino</label>
                            <input type="text" id="ciudadDestino" name="ciudad_destino" required value="<?php echo htmlspecialchars($ultima_dir['CIUDAD_DESTINO'] ?? ''); ?>"
                                   class="<?php echo $campo; ?>" maxlength="100" autocomplete="off" data-regla="ciudad" data-etiqueta="La ciudad de destino">
                        </div>
                    </div>

                    <p class="text-sm font-bold text-on-surface mt-5 mb-2">Transportadora</p>
                    <div class="flex flex-col divide-y divide-outline-variant border border-outline-variant rounded-lg">
                        <?php foreach (VAL_TRANSPORTISTAS as $k => $tr): $marcar = ($ultima_dir['TRANSPORTISTA'] ?? VAL_TRANSPORTISTAS[0]) === $tr || (!in_array($ultima_dir['TRANSPORTISTA'] ?? '', VAL_TRANSPORTISTAS, true) && $k === 0); ?>
                            <label class="flex items-center gap-3 px-4 py-3 cursor-pointer hover:bg-surface-container-low">
                                <input type="radio" name="transportista" value="<?php echo htmlspecialchars($tr); ?>" <?php echo $marcar ? 'checked' : ''; ?> required data-etiqueta="El transportista"
                                       class="w-4 h-4 text-primary focus:ring-primary">
                                <span class="flex-1 text-sm text-on-surface"><b><?php echo htmlspecialchars($tr); ?></b> <span class="text-on-surface-variant">· llega en 2 a 5 días hábiles</span></span>
                                <span class="envio-valor text-sm font-bold"></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <details class="mt-4 group">
                        <summary class="text-sm font-bold text-primary cursor-pointer hover:underline">Agregar indicaciones para la entrega (opcional)</summary>
                        <input type="text" name="notas" value="<?php echo htmlspecialchars($previo['notas'] ?? ''); ?>" aria-label="Indicaciones para la entrega" placeholder="Ej. Dejar en portería, timbre 3"
                               class="<?php echo $campo; ?> mt-2" maxlength="500" autocomplete="off" data-regla="texto" data-etiqueta="Las notas" data-letras="2">
                    </details>
                </div>

                <!-- Medios de pago -->
                <div class="<?php echo $caja; ?> p-5 sm:p-6">
                    <h3 class="font-bold text-lg text-on-surface mb-2">Medios de pago</h3>
                    <fieldset>
                        <legend class="sr-only">Elige cómo pagar</legend>
                        <div class="flex flex-col" id="listaMediosPago">
                        <?php foreach ($metodos_pago as $k => $mp): ?>
                            <?php $elegido_previo = $previo && (int)$previo['id_metodo_pago'] === (int)$mp['ID']; ?>
                            <label class="medio-pago flex items-center gap-4 py-3.5 border-b border-outline-variant last:border-b-0 cursor-pointer <?php echo $k >= 3 && !$elegido_previo ? 'medio-extra hidden' : ''; ?>">
                                <?php $elegido = $previo && $previo['id_metodo_pago'] ? (int)$previo['id_metodo_pago'] === (int)$mp['ID'] : $k === 0; ?>
                                <input type="radio" name="id_metodo_pago" value="<?php echo (int)$mp['ID']; ?>" required data-etiqueta="El método de pago" <?php echo $elegido ? 'checked' : ''; ?>
                                       class="w-4 h-4 text-primary focus:ring-primary">
                                <span class="w-12 h-12 rounded-full border border-outline-variant bg-white flex items-center justify-center overflow-hidden flex-shrink-0 text-primary">
                                    <?php echo logo_marca_html($mp['NOMBRE'], $ruta_raiz, 'w-8 h-8', icono_pago_respaldo($mp['NOMBRE'])); ?>
                                </span>
                                <span class="min-w-0">
                                    <span class="block font-medium text-on-surface"><?php echo htmlspecialchars($mp['NOMBRE']); ?></span>
                                    <span class="block text-xs text-on-surface-variant"><?php echo htmlspecialchars(descripcion_metodo_pago($mp['NOMBRE'])); ?></span>
                                </span>
                            </label>
                        <?php endforeach; ?>
                        </div>
                        <?php if (count($metodos_pago) > 3): ?>
                            <button type="button" id="mostrarTodosPagos" class="mt-3 text-sm font-bold text-primary hover:underline">Mostrar todos (<?php echo count($metodos_pago); ?>)</button>
                        <?php endif; ?>
                    </fieldset>
                    <details class="mt-4">
                        <summary class="text-sm font-bold text-primary cursor-pointer hover:underline">¿Ya tienes una referencia de pago? (opcional)</summary>
                        <input type="text" name="referencia_pago" value="<?php echo htmlspecialchars($previo['referencia_pago'] ?? ''); ?>" aria-label="Referencia de pago" placeholder="Si no la tienes, se genera automáticamente"
                               class="<?php echo $campo; ?> mt-2" maxlength="50" autocomplete="off" data-regla="referencia-pago">
                    </details>
                </div>

                <!-- Facturacion -->
                <div class="<?php echo $caja; ?> p-5 sm:p-6">
                    <h3 class="font-bold text-lg text-on-surface mb-2">Facturación</h3>
                    <?php if ($facturacion): ?>
                        <p class="text-on-surface"><?php echo htmlspecialchars($facturacion['NOMBRE']); ?> — <?php echo htmlspecialchars($facturacion['TIPO_DOC'] . ' ' . $facturacion['DOCUMENTO']); ?></p>
                        <p class="text-sm text-on-surface-variant">La factura llega a <?php echo htmlspecialchars($facturacion['CORREO']); ?> cuando se confirme el pago.</p>
                        <a href="<?php echo $ruta_cliente; ?>perfil.php" class="inline-block mt-2 text-sm font-bold text-primary hover:underline">Modificar</a>
                    <?php else: ?>
                        <p class="text-sm text-on-surface-variant">Inicia sesión para usar tus datos de facturación.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ===================== RESUMEN (los dos pasos) ===================== -->
        <aside class="lg:col-span-4 lg:sticky lg:top-24">
            <div class="<?php echo $caja; ?> p-5 sm:p-6">
                <h2 class="font-bold text-lg text-on-surface mb-4 pb-3 border-b border-outline-variant">Resumen de compra</h2>
                <dl class="flex flex-col gap-2 text-sm">
                    <div class="flex justify-between"><dt id="rotuloProductos" class="text-on-surface">Productos</dt><dd id="resProductos" class="text-on-surface tabular-nums"></dd></div>
                    <div class="flex justify-between" id="filaDescuento"><dt class="text-on-surface">Descuento de productos</dt><dd id="resDescuento" class="text-tertiary font-bold tabular-nums"></dd></div>
                    <div class="flex justify-between"><dt class="text-on-surface">Envío</dt><dd class="envio-valor font-bold tabular-nums"></dd></div>
                </dl>
                <div class="flex justify-between items-end mt-4 pt-4 border-t border-outline-variant">
                    <span class="text-lg font-bold text-on-surface">Total</span>
                    <span class="text-right"><span id="resTotalAntes" class="block text-xs text-on-surface-variant line-through tabular-nums"></span>
                        <span id="resTotal" class="text-2xl font-bold text-on-surface tabular-nums"></span></span>
                </div>
                <p id="resAhorro" class="text-right text-xs font-bold text-tertiary mt-1"></p>

                <!-- Paso 1 -->
                <button type="button" id="btnContinuar" class="mt-5 w-full bg-primary text-on-primary py-3.5 rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors disabled:opacity-50 disabled:cursor-not-allowed">Continuar</button>

                <!-- Paso 2 -->
                <div id="cierrePago" class="hidden">
                    <label class="mt-5 flex items-start gap-2 text-xs text-on-surface-variant cursor-pointer">
                        <input type="checkbox" name="acepto_terminos" value="1" required class="mt-0.5 rounded border-outline-variant text-primary focus:ring-primary"
                               data-etiqueta="La aceptación de los Términos y Condiciones">
                        <span>Acepto los <a href="<?php echo $ruta_cliente; ?>terminos.php" target="_blank" class="text-primary font-bold hover:underline">Términos y Condiciones</a>
                            (envíos, <a href="<?php echo $ruta_cliente; ?>terminos.php#retracto" target="_blank" class="text-primary font-bold hover:underline">retracto</a> y garantías) y la
                            <a href="<?php echo $ruta_cliente; ?>privacidad.php" target="_blank" class="text-primary font-bold hover:underline">Política de Tratamiento de Datos</a>.
                            Los productos personalizados no tienen derecho de retracto.</span>
                    </label>
                    <button type="submit" name="btnconfirmar_pedido" value="1" id="btnPagar"
                            onclick="if (typeof USUARIO_LOGUEADO_JS !== 'undefined' && !USUARIO_LOGUEADO_JS) { event.preventDefault(); avisarLoginRequerido(); }"
                            class="mt-4 w-full bg-primary text-on-primary py-3.5 rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors flex items-center justify-center gap-2 shadow-md">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">lock</span> Pagar y finalizar
                    </button>
                </div>
                <p class="mt-4 flex items-start gap-2 text-xs text-on-surface-variant">
                    <span class="material-symbols-outlined text-base text-primary" aria-hidden="true">verified_user</span>
                    <span>Pago protegido. Después de confirmar, sigue tu envío en <a href="<?php echo $ruta_cliente; ?>rastreo.php" class="text-primary font-bold hover:underline">Rastreo</a>.</span>
                </p>
            </div>
        </aside>
    </div>
</form>

<!-- Pantalla de carga al pagar -->
<div id="cargandoCompra" class="hidden fixed inset-0 z-[100] flex items-center justify-center bg-surface/90 backdrop-blur-sm" role="alertdialog" aria-modal="true" aria-labelledby="textoCargando">
    <div class="flex flex-col items-center gap-5 text-center px-6">
        <div class="cargando-compra" aria-hidden="true"><span class="material-symbols-outlined">shopping_bag</span></div>
        <p id="textoCargando" class="text-xl font-bold text-on-surface">Preparando tu compra…</p>
        <p class="text-sm text-on-surface-variant max-w-xs" id="subtextoCargando">Estamos reservando tus productos. No cierres ni recargues esta página.</p>
        <div class="w-56 h-1.5 rounded-full bg-surface-container-high overflow-hidden"><div class="cargando-barra h-full rounded-full"></div></div>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('formPago');
    if (!form) return;
    var filas = Array.prototype.slice.call(document.querySelectorAll('.fila-carrito'));
    var todos = document.getElementById('marcarTodos');
    var pesos = function (n) { return '$' + Math.round(n).toLocaleString('es-CO'); };
    // Mismas reglas que el servidor (modelo/envio_costo.php): gratis desde GRATIS_DESDE; si no, se cobra COSTO_ENVIO.
    var GRATIS_DESDE = <?php echo (int)$reglas_envio['gratis_desde']; ?>, COSTO_ENVIO = <?php echo (int)$reglas_envio['costo']; ?>;
    var paso = 'carrito';

    function marcadas() { return filas.filter(function (f) { return f.querySelector('.marca-item').checked; }); }
    function recalcular() {
        var m = marcadas(), normal = 0, pagar = 0, unidades = 0;
        m.forEach(function (f) { normal += +f.dataset.normal; pagar += +f.dataset.pagar; unidades += +f.dataset.cantidad; });
        document.getElementById('rotuloProductos').textContent = 'Productos (' + unidades + ')';
        document.getElementById('resProductos').textContent = pesos(normal);
        document.getElementById('filaDescuento').classList.toggle('hidden', normal - pagar <= 0);
        document.getElementById('resDescuento').textContent = '-' + pesos(normal - pagar);
        // Envio: la barra se llena con lo que se paga por los productos marcados.
        var gratis = GRATIS_DESDE <= 0 || pagar >= GRATIS_DESDE;
        var envio = (gratis || !m.length) ? 0 : COSTO_ENVIO;
        var avance = GRATIS_DESDE <= 0 ? 100 : Math.min(100, Math.round(pagar * 100 / GRATIS_DESDE));
        document.querySelector('.barra-envio').style.width = avance + '%';
        document.getElementById('progresoEnvio').setAttribute('aria-valuenow', avance);
        document.querySelectorAll('.envio-valor').forEach(function (el) {
            el.textContent = gratis ? 'Gratis' : pesos(COSTO_ENVIO);
            el.classList.toggle('text-tertiary', gratis); el.classList.toggle('text-on-surface', !gratis);
        });
        document.querySelector('.envio-tachado').textContent = gratis && GRATIS_DESDE > 0 ? pesos(COSTO_ENVIO) : '';
        document.getElementById('textoEnvio').innerHTML = !m.length ? 'Marca los productos que vas a pagar.'
            : gratis ? '<b class="text-tertiary">¡Tu envío es gratis!</b>' + (GRATIS_DESDE > 0 ? ' Tus productos llegan a ' + pesos(GRATIS_DESDE) + '.' : '')
            : 'Agrega <b class="text-on-surface">' + pesos(GRATIS_DESDE - pagar) + '</b> más en productos y tu envío es gratis. '
              + '<a href="<?php echo $ruta_cliente; ?>catalogo.php" class="text-primary font-bold hover:underline">Ver productos</a>';
        document.getElementById('resTotal').textContent = pesos(pagar + envio);
        document.getElementById('resTotalAntes').textContent = normal > pagar ? pesos(normal + envio) : '';
        document.getElementById('resAhorro').textContent = [normal > pagar ? 'Ahorras ' + pesos(normal - pagar) : '', gratis && m.length ? 'Envío gratis' : ''].filter(Boolean).join(' · ');
        document.getElementById('contadorCarrito').textContent = m.length + ' de ' + filas.length + ' seleccionado' + (filas.length === 1 ? '' : 's');
        todos.checked = m.length === filas.length;
        todos.indeterminate = m.length > 0 && m.length < filas.length;
        var b = document.getElementById('btnContinuar');
        b.disabled = m.length === 0;
        b.textContent = m.length ? 'Continuar (' + m.length + ')' : 'Marca al menos un producto';
        document.querySelectorAll('.mini-producto').forEach(function (li) {
            var fila = filas.find(function (f) { return f.dataset.indice === li.dataset.indice; });
            li.classList.toggle('hidden', !fila.querySelector('.marca-item').checked);
        });
    }
    // Cambia entre "Carrito" y "Finaliza tu compra" sin recargar.
    window.irAPasoPago = function (p) {
        if (p === 'finalizar' && !marcadas().length) p = 'carrito';
        paso = p;
        document.getElementById('pasoCarrito').classList.toggle('hidden', p !== 'carrito');
        document.getElementById('pasoFinalizar').classList.toggle('hidden', p !== 'finalizar');
        document.getElementById('btnContinuar').classList.toggle('hidden', p !== 'carrito');
        document.getElementById('cierrePago').classList.toggle('hidden', p !== 'finalizar');
        document.querySelectorAll('.paso-miga').forEach(function (b) {
            var activo = b.dataset.irPaso === p;
            b.classList.toggle('text-primary', activo); b.classList.toggle('text-on-surface-variant', !activo);
            if (activo) b.setAttribute('aria-current', 'step'); else b.removeAttribute('aria-current');
        });
    };
    filas.forEach(function (f) { f.querySelector('.marca-item').addEventListener('change', recalcular); });
    todos.addEventListener('change', function () { filas.forEach(function (f) { f.querySelector('.marca-item').checked = todos.checked; }); recalcular(); });
    document.getElementById('btnContinuar').addEventListener('click', function () {
        irAPasoPago('finalizar');
        window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    });
    document.querySelectorAll('.paso-miga').forEach(function (b) { b.addEventListener('click', function () { irAPasoPago(b.dataset.irPaso); }); });
    var cambiar = document.getElementById('cambiarDireccion');
    if (cambiar) cambiar.addEventListener('click', function () {
        document.getElementById('tarjetaDireccion').classList.add('hidden');
        document.getElementById('camposDireccion').classList.remove('hidden');
        document.getElementById('direccionDestino').focus();
    });
    var todosPagos = document.getElementById('mostrarTodosPagos');
    if (todosPagos) todosPagos.addEventListener('click', function () {
        document.querySelectorAll('.medio-extra').forEach(function (m) { m.classList.remove('hidden'); });
        todosPagos.remove();
    });
    // Si la direccion guardada no pasa la validacion, se muestran los campos (un campo escondido no se puede corregir).
    document.getElementById('btnPagar').addEventListener('click', function () {
        var malos = Array.prototype.some.call(document.querySelectorAll('#camposDireccion input'), function (c) {
            return !c.checkValidity() || (window.MicelValidacion && MicelValidacion.revisar && MicelValidacion.revisar(c));
        });
        if (malos) { document.getElementById('tarjetaDireccion').classList.add('hidden'); document.getElementById('camposDireccion').classList.remove('hidden'); }
    }, true);
    // Botones - , + y eliminar: se envian sin recargar la pagina (antes la pagina parpadeaba en cada clic).
    // El servidor responde el estado del carrito (controlador/crear_pedido.php, responder_carrito); sin JS siguen
    // funcionando como formulario normal.
    var acciones = document.getElementById('formAccionesCarrito');
    var ocupado = false;
    function enviarAccion(boton, extra) {
        var datos = new FormData(acciones);
        datos.set(boton.name, boton.value);
        datos.set('ajax', '1');
        Object.keys(extra || {}).forEach(function (k) { datos.set(k, extra[k]); });
        return fetch(window.location.pathname + window.location.search, { method: 'POST', body: datos, credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
    }
    function actualizarCabecera(res) {
        document.querySelectorAll('.insignia-carrito').forEach(function (b) { b.textContent = res.unidades; b.classList.toggle('hidden', !res.unidades); });
        document.querySelectorAll('.texto-articulos-carrito').forEach(function (t) { t.textContent = res.unidades + ' artículo' + (res.unidades === 1 ? '' : 's'); });
        document.querySelectorAll('.total-carrito-header').forEach(function (t) { t.textContent = pesos(res.total); });
    }
    function pintarFila(f, cant, disp) {
        var un = +f.dataset.unidadNormal, up = +f.dataset.unidadPagar;
        f.dataset.cantidad = cant; f.dataset.normal = un * cant; f.dataset.pagar = up * cant;
        f.querySelector('.cant-valor').textContent = cant;
        var normal = f.querySelector('.linea-normal'); if (normal) normal.textContent = pesos(un * cant);
        f.querySelector('.linea-pagar').textContent = pesos(up * cant);
        var cu = f.querySelector('.linea-cu'); cu.textContent = pesos(up) + ' c/u'; cu.classList.toggle('hidden', cant < 2);
        if (disp !== null && disp !== undefined) {
            var d = f.querySelector('.texto-disponibles'); d.dataset.disponibles = disp; d.textContent = disp + ' disponible' + (disp === 1 ? '' : 's');
        }
        var max = +f.querySelector('.texto-disponibles').dataset.disponibles;
        f.querySelector('.boton-cantidad[data-delta="-1"]').disabled = cant <= 1;
        f.querySelector('.boton-cantidad[data-delta="1"]').disabled = cant >= max;
        var mini = document.querySelector('.mini-producto[data-indice="' + f.dataset.indice + '"] .mini-cant');
        if (mini) mini.textContent = '× ' + cant;
    }
    function avisarFila(f, texto) {
        var a = f.querySelector('.aviso-linea'); a.textContent = texto || ''; a.classList.toggle('hidden', !texto);
    }
    document.querySelectorAll('.boton-cantidad').forEach(function (b) {
        b.addEventListener('click', function (e) {
            e.preventDefault();
            if (ocupado || b.disabled) return;
            var f = b.closest('.fila-carrito'), delta = +b.dataset.delta, antes = +f.dataset.cantidad;
            ocupado = true;
            pintarFila(f, antes + delta, null); // se ve al instante; si el servidor dice que no, se devuelve
            recalcular(); avisarFila(f, '');
            enviarAccion(b, { delta: delta }).then(function (res) {
                if (res.cantidad !== null) pintarFila(f, res.cantidad, res.disponibles);
                if (!res.ok) { if (res.cantidad === null) pintarFila(f, antes, res.disponibles); avisarFila(f, res.mensaje); }
                actualizarCabecera(res); recalcular();
            }).catch(function () { pintarFila(f, antes, null); recalcular(); avisarFila(f, 'No se pudo actualizar. Revisa tu conexión e intenta de nuevo.'); })
              .then(function () { ocupado = false; });
        });
    });
    document.querySelectorAll('button[name="quitar_item"][form="formAccionesCarrito"]').forEach(function (b) {
        b.addEventListener('click', function (e) {
            e.preventDefault();
            if (ocupado) return;
            var f = b.closest('.fila-carrito'), idx = +f.dataset.indice;
            ocupado = true; f.style.opacity = '.4';
            enviarAccion(b).then(function (res) {
                if (!res.lineas) { window.location.reload(); return; } // carrito vacio: se muestra el aviso de carrito vacio
                // El servidor saca la linea y corre las demas un puesto (array_splice): aqui se hace lo mismo.
                f.remove(); filas.splice(filas.indexOf(f), 1);
                var mini = document.querySelector('.mini-producto[data-indice="' + idx + '"]'); if (mini) mini.remove();
                filas.forEach(function (o) {
                    var i = +o.dataset.indice; if (i <= idx) return;
                    var m = document.querySelector('.mini-producto[data-indice="' + i + '"]'); if (m) m.dataset.indice = i - 1;
                    o.dataset.indice = i - 1;
                    o.querySelector('.marca-item').value = i - 1;
                    o.querySelectorAll('button[form="formAccionesCarrito"]').forEach(function (x) { x.value = i - 1; });
                });
                actualizarCabecera(res); recalcular();
            }).catch(function () { f.style.opacity = ''; avisarFila(f, 'No se pudo quitar. Revisa tu conexión e intenta de nuevo.'); })
              .then(function () { ocupado = false; });
        });
    });
    // Pantalla de carga: solo si el envio sigue adelante (la validacion o el aviso de iniciar sesion pueden frenarlo).
    form.addEventListener('submit', function (e) {
        setTimeout(function () {
            if (e.defaultPrevented) {
                // Si un campo de la entrega quedo con error y estaba escondido tras la tarjeta de direccion, se muestra.
                var malo = form.querySelector('[aria-invalid="true"]');
                if (malo && malo.closest('#camposDireccion')) { document.getElementById('tarjetaDireccion').classList.add('hidden'); document.getElementById('camposDireccion').classList.remove('hidden'); }
                return;
            }
            document.getElementById('cargandoCompra').classList.remove('hidden');
            var textos = ['Preparando tu compra…', 'Reservando tus productos…', 'Generando tu pago…'], k = 0;
            setInterval(function () { k = (k + 1) % textos.length; document.getElementById('textoCargando').textContent = textos[k]; }, 1600);
        }, 0);
    });
    // Si el navegador vuelve atras a esta pagina desde la memoria, que no quede la pantalla de carga puesta.
    window.addEventListener('pageshow', function () { document.getElementById('cargandoCompra').classList.add('hidden'); });
    recalcular();
    irAPasoPago('carrito');
})();
</script>
<?php endif; ?>
</section>
