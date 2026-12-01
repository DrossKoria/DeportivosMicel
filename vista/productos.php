<?php
/**
 * Variables que llegan desde productos.php antes del require de esta vista.
 * @var array $categorias
 * @var array $colores
 * @var float|int $filtro_cat
 * @var array $marcas
 * @var array $productos
 * @var array $tamanos
 * @var array|null $flash
 * @var string $buscar
 * @var string $orden
 * @var int $pagina
 * @var int $total_paginas
 * @var int $total_productos
 */
require_once "layout_top.php";

// Construye la URL de productos.php combinando los filtros activos con los
// que se le indiquen en $overrides (para no perder el filtro de categoria al
// cambiar de pagina, ni la pagina al cambiar el orden, etc.).
function productos_url(array $overrides = []): string {
    global $filtro_cat, $buscar, $orden, $pagina;
    $qs = array_filter(array_merge([
        'cat' => $filtro_cat ?: null,
        'q' => $buscar ?: null,
        'orden' => $orden !== 'nombre_asc' ? $orden : null,
        'pagina' => $pagina > 1 ? $pagina : null,
    ], $overrides), fn($v) => $v !== null && $v !== '');
    $query = http_build_query($qs);
    return 'productos.php' . ($query ? ('?' . $query) : '');
}
?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-extrabold text-on-surface">Catálogo de Productos</h1>
        <button onclick="abrirModal('modalProducto')" class="flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
            <span class="material-symbols-outlined text-lg">add</span> Nuevo producto
        </button>
    </div>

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

    <!-- RNF 3.2: busqueda por texto + ordenamiento -->
    <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
        <?php if ($filtro_cat): ?><input type="hidden" name="cat" value="<?php echo (int)$filtro_cat; ?>"><?php endif; ?>
        <div class="flex-1 min-w-[220px]">
            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wide mb-1">Buscar</label>
            <input type="text" name="q" value="<?php echo htmlspecialchars($buscar); ?>" placeholder="Nombre o SKU..."
                   class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100">
        </div>
        <div>
            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wide mb-1">Ordenar por</label>
            <select name="orden" aria-label="Ordenar por" onchange="this.form.submit()" class="border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                <option value="nombre_asc" <?php echo $orden === 'nombre_asc' ? 'selected' : ''; ?>>Nombre (A-Z)</option>
                <option value="nombre_desc" <?php echo $orden === 'nombre_desc' ? 'selected' : ''; ?>>Nombre (Z-A)</option>
                <option value="precio_asc" <?php echo $orden === 'precio_asc' ? 'selected' : ''; ?>>Precio (menor a mayor)</option>
                <option value="precio_desc" <?php echo $orden === 'precio_desc' ? 'selected' : ''; ?>>Precio (mayor a menor)</option>
                <option value="stock_asc" <?php echo $orden === 'stock_asc' ? 'selected' : ''; ?>>Stock (menor a mayor)</option>
                <option value="stock_desc" <?php echo $orden === 'stock_desc' ? 'selected' : ''; ?>>Stock (mayor a menor)</option>
            </select>
        </div>
        <button type="submit" class="bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">Buscar</button>
        <?php if ($buscar !== ''): ?><a href="<?php echo productos_url(['q' => null]); ?>" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Quitar búsqueda</a><?php endif; ?>
    </form>

    <div class="flex flex-wrap gap-2 mb-6">
        <a href="<?php echo productos_url(['cat' => null, 'pagina' => null]); ?>" class="px-4 py-2 rounded-full text-sm font-medium <?php echo $filtro_cat === 0 ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-surface-variant text-on-surface-variant hover:bg-surface-container-high'; ?>">Todas</a>
        <?php foreach ($categorias as $cat): ?>
            <a href="<?php echo productos_url(['cat' => $cat['ID'], 'pagina' => null]); ?>" class="px-4 py-2 rounded-full text-sm font-medium <?php echo $filtro_cat === (int)$cat['ID'] ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-surface-variant text-on-surface-variant hover:bg-surface-container-high'; ?>">
                <?php echo htmlspecialchars($cat['NOMBRE']); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                        <th class="px-5 py-3 font-medium">Producto</th>
                        <th class="px-5 py-3 font-medium">Categoría</th>
                        <th class="px-5 py-3 font-medium">Tallas</th>
                        <th class="px-5 py-3 font-medium">Colores</th>
                        <th class="px-5 py-3 font-medium">Marca</th>
                        <th class="px-5 py-3 font-medium">Personaliz.</th>
                        <th class="px-5 py-3 font-medium">Stock</th>
                        <th class="px-5 py-3 font-medium">Precio</th>
                        <th class="px-5 py-3 font-medium relative"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-variant">
                <?php foreach ($productos as $p): ?>
                    <?php
                        $stock_clase = $p['STOCK_ACTUAL'] > 5 ? 'bg-tertiary-container text-on-tertiary-container' : ($p['STOCK_ACTUAL'] > 0 ? 'bg-secondary-container text-on-secondary-container' : 'bg-error-container text-on-error-container');
                    ?>
                    <tr>
                        <td class="px-5 py-3">
                            <div class="flex items-center gap-3">
                                <div class="rounded-lg overflow-hidden flex-shrink-0 bg-surface-container-high" style="width:40px;height:40px">
                                    <?php echo producto_imagen_html($p['IMAGEN_URL'] ?? null, '', $p['CATEGORIA'], $p['NOMBRE'], (int)$p['ID'], 'w-full h-full object-cover', ''); ?>
                                </div>
                                <div>
                                    <div class="text-on-surface font-medium"><?php echo htmlspecialchars($p['NOMBRE']); ?></div>
                                    <div class="text-xs text-on-surface-variant"><?php echo (int)$p['VARIANTES'] > 1 ? (int)$p['VARIANTES'] . ' combinaciones de talla y color' : htmlspecialchars($p['SKU_CODIGO'] ?? ''); ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-5 py-3 text-on-surface"><?php echo htmlspecialchars($p['CATEGORIA']); ?></td>
                        <td class="px-5 py-3 text-on-surface max-w-[12rem]"><?php echo htmlspecialchars($p['TALLAS']); ?></td>
                        <td class="px-5 py-3 text-on-surface max-w-[12rem]" title="<?php echo htmlspecialchars($p['COLORES']); ?>"><?php echo (int)$p['N_COLORES'] > 3 ? (int)$p['N_COLORES'] . ' colores' : htmlspecialchars($p['COLORES']); ?></td>
                        <td class="px-5 py-3 text-on-surface"><?php echo htmlspecialchars($p['MARCA']); ?></td>
                        <td class="px-5 py-3">
                            <?php if ($p['PERMITE_PERSONALIZAR']): ?>
                                <span class="bg-primary-container text-on-primary-container text-xs font-bold px-2 py-1 rounded-full">Sí</span>
                            <?php else: ?>
                                <span class="bg-surface-variant text-on-surface-variant text-xs font-bold px-2 py-1 rounded-full">No</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <span class="<?php echo $stock_clase; ?> text-xs font-bold px-2 py-1 rounded-full"><?php echo (int)$p['STOCK_ACTUAL']; ?></span>
                            <?php if ((int)$p['VARIANTES'] > 1 && (int)$p['AGOTADAS'] > 0): ?>
                                <span class="block text-xs text-on-surface-variant mt-1"><?php echo (int)$p['AGOTADAS']; ?> sin stock</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3 text-on-surface font-medium whitespace-nowrap">$<?php echo number_format($p['PRECIO_MIN'], 0, ',', '.'); ?><?php if ($p['PRECIO_MAX'] != $p['PRECIO_MIN']): ?> – $<?php echo number_format($p['PRECIO_MAX'], 0, ',', '.'); ?><?php endif; ?></td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <a href="modificar_producto.php?id=<?php echo $p['ID']; ?>" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-secondary-container text-on-secondary-container hover:opacity-80" title="Editar">
                                <span class="material-symbols-outlined text-lg">edit</span>
                            </a>
                            <form method="POST" class="inline" onsubmit="return confirm(<?php echo (int)$p['VARIANTES'] > 1 ? "'¿Dar de baja este producto con todas sus tallas y colores?'" : "'¿Dar de baja este producto?'"; ?>)"><?php echo csrf_campo(); ?>
                                <input type="hidden" name="eliminar_producto" value="<?php echo $p['ID']; ?>">
                                <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-error-container text-on-error-container hover:opacity-80" title="Dar de baja">
                                    <span class="material-symbols-outlined text-lg">delete</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($productos) === 0): ?>
                    <tr><td colspan="9" class="px-5 py-6 text-center text-on-surface-variant">No hay productos que coincidan con el filtro.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RNF 3.2: paginacion -->
    <?php if ($total_paginas > 1): ?>
    <div class="flex items-center justify-between mt-4 text-sm text-on-surface-variant">
        <span><?php echo $total_productos; ?> producto<?php echo $total_productos === 1 ? '' : 's'; ?> · página <?php echo $pagina; ?> de <?php echo $total_paginas; ?></span>
        <div class="flex gap-2">
            <?php if ($pagina <= 1): ?><span aria-disabled="true" class="px-3 py-1.5 rounded-lg border border-surface-variant opacity-40 cursor-not-allowed">‹ Anterior</span><?php else: ?><a href="<?php echo productos_url(['pagina' => max(1, $pagina - 1)]); ?>" class="px-3 py-1.5 rounded-lg border border-surface-variant hover:bg-surface-container-high">‹ Anterior</a><?php endif; ?>
            <?php for ($i = max(1, $pagina - 2); $i <= min($total_paginas, $pagina + 2); $i++): ?>
                <a href="<?php echo productos_url(['pagina' => $i]); ?>"
                   class="px-3 py-1.5 rounded-lg border <?php echo $i === $pagina ? 'bg-primary text-on-primary border-primary' : 'border-surface-variant hover:bg-surface-container-high'; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
            <?php if ($pagina >= $total_paginas): ?><span aria-disabled="true" class="px-3 py-1.5 rounded-lg border border-surface-variant opacity-40 cursor-not-allowed">Siguiente ›</span><?php else: ?><a href="<?php echo productos_url(['pagina' => min($total_paginas, $pagina + 1)]); ?>" class="px-3 py-1.5 rounded-lg border border-surface-variant hover:bg-surface-container-high">Siguiente ›</a><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal: nuevo producto -->
    <div id="modalProducto" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <form method="POST" enctype="multipart/form-data" onsubmit="return MicelVariantes.revisar(this)" class="bg-surface-container-lowest rounded-xl shadow-lg w-full max-w-2xl max-h-[90vh] overflow-y-auto"><?php echo csrf_campo(); ?>
            <div class="flex items-center justify-between px-5 py-4 border-b border-surface-variant">
                <h2 class="font-bold text-on-surface">Nuevo producto</h2>
                <button type="button" onclick="cerrarModal('modalProducto')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-5 flex flex-col gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Nombre</label>
                    <input type="text" name="nombre" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="150" autocomplete="off" data-regla="producto">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Categoría</label>
                        <select name="id_categoria" data-etiqueta="La categoría" id="selectCategoriaCrear" required onchange="actualizarBloqueEstampado('selectCategoriaCrear','bloqueEstampadoCrear')" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                            <?php foreach ($categorias as $c): ?><option value="<?php echo $c['ID']; ?>" data-nombre="<?php echo htmlspecialchars($c['NOMBRE']); ?>"><?php echo htmlspecialchars($c['NOMBRE']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Marca</label>
                        <select name="id_marca" data-etiqueta="La marca" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                            <?php foreach ($marcas as $m): ?><option value="<?php echo $m['ID']; ?>"><?php echo htmlspecialchars($m['NOMBRE']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <!-- Tallas y colores: se crea una variante por cada combinacion marcada -->
                <?php $tallas_marcadas = $colores_marcados = [];
                      $texto_resumen = 'Marca al menos una talla y un color. ¿El producto ya existe? Escribe el mismo nombre y marca, y marca solo las tallas o colores nuevos.';
                      require __DIR__ . '/parciales/variantes_campos.php'; ?>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">SKU (opcional)</label>
                    <input type="text" name="sku" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="50" autocomplete="off" placeholder="Ej. CONJ-VEST-XXL-AZUL" data-regla="sku">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Descripción</label>
                    <textarea name="descripcion" rows="2" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="1000" data-regla="texto" data-etiqueta="La descripción" data-min-texto="3" data-letras="2"></textarea>
                </div>
                <div>
                    <label for="imagenNuevoProducto" class="block text-sm font-medium text-on-surface-variant mb-1">Foto del producto (opcional)</label>
                    <input type="file" id="imagenNuevoProducto" name="imagen" accept=".jpg,.jpeg,.png,.webp" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    <p class="text-xs text-on-surface-variant mt-1">JPG, PNG o WEBP, máximo 3 MB. Si no subes una, se muestra un ícono según la categoría.</p>
                </div>
                <div>
                    <label for="galeriaNuevoProducto" class="block text-sm font-medium text-on-surface-variant mb-1">Más fotos y videos (opcional)</label>
                    <input type="file" id="galeriaNuevoProducto" name="galeria[]" multiple accept=".jpg,.jpeg,.png,.webp,.mp4,.webm" aria-describedby="ayudaGaleriaNuevo" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    <p id="ayudaGaleriaNuevo" class="text-xs text-on-surface-variant mt-1">Se ven debajo de la foto principal en la tienda. Hasta <?php echo MEDIOS_MAXIMO; ?> archivos: fotos JPG, PNG o WEBP (3 MB) y videos MP4 o WEBM (20 MB).</p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Stock de cada talla y color</label>
                        <input type="number" name="stock" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" min="0" max="1000000" step="1" inputmode="numeric" data-regla="entero" data-etiqueta="El stock">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Precio</label>
                        <input type="number" name="precio" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" min="1" max="99999999" step="0.01" inputmode="decimal" data-regla="dinero" data-etiqueta="El precio">
                    </div>
                </div>
                <label id="bloqueEstampadoCrear" class="hidden items-center gap-2 text-sm text-on-surface">
                    <input type="checkbox" name="permite_personalizar" class="rounded border-surface-variant text-primary focus:ring-primary">
                    Permite personalización (estampado)
                </label>
                <p id="notaEstampadoCrear" class="hidden text-xs text-on-surface-variant">El estampado solo aplica a productos de la categoría "Ropa".</p>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 border-t border-surface-variant">
                <button type="button" onclick="cerrarModal('modalProducto')" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cancelar</button>
                <button type="submit" name="btnregistrar_producto" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Guardar</button>
            </div>
        </form>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        actualizarBloqueEstampado('selectCategoriaCrear', 'bloqueEstampadoCrear');
    });
    </script>

<?php require_once "layout_bottom.php"; ?>
