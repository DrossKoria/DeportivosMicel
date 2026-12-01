<?php
/**
 * Variables que llegan desde modificar_producto.php antes del require de esta vista.
 * @var array $categorias
 * @var array $colores
 * @var array $marcas
 * @var array|null $producto
 * @var array $tamanos
 * @var array|null $flash
 * @var array $galeria
 * @var array $variantes    todas las tallas/colores activas del producto (se editan juntas)
 * @var array $nombres_cat
 */
require_once "layout_top.php";
?>
    <h1 class="text-2xl font-extrabold text-on-surface mb-1">Editar producto</h1>
    <p class="text-sm text-on-surface-variant mb-6">Los cambios se aplican a todas las tallas y colores de este producto.</p>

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

    <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-6 max-w-2xl">
        <form method="POST" enctype="multipart/form-data" class="flex flex-col gap-4" onsubmit="return MicelVariantes.revisar(this)"
              data-existentes='<?php echo htmlspecialchars(json_encode(array_map(fn($v) => [(string)$v['ID_TAMAÑOS'], (string)$v['ID_COLOR']], $variantes)), ENT_QUOTES); ?>'><?php echo csrf_campo(); ?>
            <input type="hidden" name="id" value="<?php echo $producto['ID']; ?>">
            <div>
                <label class="block text-sm font-medium text-on-surface-variant mb-1">Nombre</label>
                <input type="text" name="nombre" value="<?php echo htmlspecialchars($producto['NOMBRE']); ?>" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="150" autocomplete="off" data-regla="producto">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Categoría</label>
                    <select name="id_categoria" data-etiqueta="La categoría" id="selectCategoriaEditar" required onchange="actualizarBloqueEstampado('selectCategoriaEditar','bloqueEstampadoEditar')" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <?php foreach ($categorias as $c): ?>
                            <option value="<?php echo $c['ID']; ?>" data-nombre="<?php echo htmlspecialchars($c['NOMBRE']); ?>" <?php echo $c['ID'] == $producto['ID_CATEGORIA'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['NOMBRE']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Marca</label>
                    <select name="id_marca" data-etiqueta="La marca" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <?php foreach ($marcas as $m): ?>
                            <option value="<?php echo $m['ID']; ?>" <?php echo $m['ID'] == $producto['ID_MARCA'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($m['NOMBRE']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php $tallas_marcadas = array_values(array_unique(array_map(fn($v) => (int)$v['ID_TAMAÑOS'], $variantes)));
                  $colores_marcados = array_values(array_unique(array_map(fn($v) => (int)$v['ID_COLOR'], $variantes)));
                  $texto_resumen = 'Marca o desmarca tallas y colores: las combinaciones nuevas se agregan y las desmarcadas se quitan de la tienda.';
                  require __DIR__ . '/parciales/variantes_campos.php'; ?>

            <?php if ($variantes): ?>
            <fieldset>
                <legend class="block text-sm font-medium text-on-surface-variant mb-1">Stock y SKU de cada combinación</legend>
                <div class="overflow-x-auto border border-surface-variant rounded-lg">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-on-surface-variant uppercase tracking-wide bg-surface-container-low">
                                <th class="px-3 py-2 font-bold">Talla<span class="sm:hidden"> y color</span></th><th class="hidden sm:table-cell px-3 py-2 font-bold">Color</th>
                                <th class="px-3 py-2 font-bold">SKU</th><th class="px-3 py-2 font-bold">Stock</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-surface-variant">
                        <?php foreach ($variantes as $v): $vid = (int)$v['ID']; $etq = $v['TAMAÑOS'] . ' ' . $v['COLOR']; ?>
                            <tr data-talla="<?php echo (int)$v['ID_TAMAÑOS']; ?>" data-color="<?php echo (int)$v['ID_COLOR']; ?>" class="transition-opacity">
                                <td class="px-3 py-2 text-on-surface">
                                    <span class="font-bold"><?php echo htmlspecialchars($v['TAMAÑOS']); ?></span><span class="sm:hidden"> · <?php echo htmlspecialchars($v['COLOR']); ?></span>
                                    <span data-sale class="hidden sm:ml-1 mt-1 sm:mt-0 w-fit whitespace-nowrap bg-error-container text-on-error-container text-xs font-bold px-2 py-0.5 rounded-full [&:not(.hidden)]:block sm:[&:not(.hidden)]:inline">Se quitará</span>
                                </td>
                                <td class="hidden sm:table-cell px-3 py-2 text-on-surface whitespace-nowrap"><?php echo htmlspecialchars($v['COLOR']); ?></td>
                                <td class="px-2 sm:px-3 py-1.5 min-w-[6.5rem] sm:min-w-[11rem]">
                                    <input type="text" name="sku_v[<?php echo $vid; ?>]" value="<?php echo htmlspecialchars($v['SKU_CODIGO'] ?? ''); ?>" aria-label="SKU de <?php echo htmlspecialchars($etq); ?>"
                                           class="w-full border border-surface-variant rounded-lg px-2.5 py-1.5 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="50" autocomplete="off" placeholder="Opcional" data-regla="sku">
                                </td>
                                <td class="px-2 sm:px-3 py-1.5 w-20 sm:w-28">
                                    <input type="hidden" name="stock_original_v[<?php echo $vid; ?>]" value="<?php echo (int)$v['STOCK_ACTUAL']; ?>">
                                    <input type="number" name="stock_v[<?php echo $vid; ?>]" value="<?php echo (int)$v['STOCK_ACTUAL']; ?>" required aria-label="Stock de <?php echo htmlspecialchars($etq); ?>"
                                           class="w-full border border-surface-variant rounded-lg px-2.5 py-1.5 text-sm focus:ring-2 focus:ring-primary focus:outline-none" min="0" max="1000000" step="1" inputmode="numeric" data-regla="entero" data-etiqueta="El stock">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </fieldset>
            <?php endif; ?>
            <div data-stock-nuevas class="<?php echo $variantes ? 'hidden' : ''; ?>">
                <label for="stockNuevas" class="block text-sm font-medium text-on-surface-variant mb-1">Stock de cada combinación nueva</label>
                <input type="number" id="stockNuevas" name="stock" value="0" required class="w-full sm:w-48 border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" min="0" max="1000000" step="1" inputmode="numeric" data-regla="entero" data-etiqueta="El stock">
            </div>
            <div>
                <label class="block text-sm font-medium text-on-surface-variant mb-1">Descripción</label>
                <textarea name="descripcion" rows="2" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="1000" data-regla="texto" data-etiqueta="La descripción" data-min-texto="3" data-letras="2"><?php echo htmlspecialchars($producto['DESCRIPCION'] ?? ''); ?></textarea>
            </div>
            <div>
                <label for="imagenProducto" class="block text-sm font-medium text-on-surface-variant mb-1">Foto del producto</label>
                <div class="flex items-center gap-3 mb-2">
                    <div class="rounded-lg overflow-hidden flex-shrink-0 bg-surface-container-high" style="width:64px;height:64px">
                        <?php echo producto_imagen_html($producto['IMAGEN_URL'] ?? null, '', $producto['CATEGORIA'] ?? '', $producto['NOMBRE'], (int)$producto['ID']); ?>
                    </div>
                    <?php if (!empty($producto['IMAGEN_URL'])): ?>
                        <label class="text-xs text-on-surface-variant flex items-center gap-1.5">
                            <input type="checkbox" name="quitar_imagen" value="1"> Quitar la foto actual
                        </label>
                    <?php endif; ?>
                </div>
                <input type="file" id="imagenProducto" name="imagen" aria-describedby="ayudaImagen" accept=".jpg,.jpeg,.png,.webp" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                <p id="ayudaImagen" class="text-xs text-on-surface-variant mt-1">JPG, PNG o WEBP, máximo 3 MB. Sube una nueva para reemplazar la actual: cambia en todas las tallas y colores que usan esta misma foto.</p>
            </div>
            <fieldset>
                <legend class="block text-sm font-medium text-on-surface-variant mb-1">Más fotos y videos</legend>
                <p class="text-xs text-on-surface-variant mb-2">Se ven debajo de la foto principal en la tienda y los comparten todas las tallas y colores de este producto.</p>
                <?php if ($galeria): ?>
                    <ul class="grid grid-cols-3 sm:grid-cols-4 gap-3 mb-3">
                        <?php foreach ($galeria as $k => $m): ?>
                            <li class="flex flex-col gap-1.5">
                                <div class="relative aspect-square rounded-lg overflow-hidden border border-surface-variant bg-[#fff]">
                                    <?php if ($m['TIPO'] === 'video'): ?>
                                        <video src="<?php echo htmlspecialchars($m['URL']); ?>#t=0.5" preload="metadata" muted playsinline class="w-full h-full object-cover"></video>
                                        <span class="absolute inset-0 flex items-center justify-center pointer-events-none"><span class="material-symbols-outlined text-[#fff] text-4xl drop-shadow" aria-hidden="true">play_circle</span></span>
                                    <?php else: ?>
                                        <img src="<?php echo htmlspecialchars($m['URL']); ?>" alt="" loading="lazy" class="w-full h-full object-contain p-1">
                                    <?php endif; ?>
                                </div>
                                <label class="text-xs text-on-surface-variant flex items-center gap-1.5">
                                    <input type="checkbox" name="quitar_medio[]" value="<?php echo (int)$m['ID']; ?>"> Quitar <?php echo $m['TIPO'] === 'video' ? 'video' : 'foto'; ?> <?php echo $k + 1; ?>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <label for="galeriaProducto" class="sr-only">Agregar fotos o videos</label>
                <input type="file" id="galeriaProducto" name="galeria[]" multiple accept=".jpg,.jpeg,.png,.webp,.mp4,.webm" aria-describedby="ayudaGaleria" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                <p id="ayudaGaleria" class="text-xs text-on-surface-variant mt-1">Hasta <?php echo MEDIOS_MAXIMO; ?> en total: fotos JPG, PNG o WEBP (3 MB) y videos MP4 o WEBM (20 MB).</p>
            </fieldset>
            <div>
                <label for="precioProducto" class="block text-sm font-medium text-on-surface-variant mb-1">Precio</label>
                <input type="number" id="precioProducto" name="precio" value="<?php echo $producto['PRECIO']; ?>" required class="w-full sm:w-48 border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" min="1" max="99999999" step="0.01" inputmode="decimal" data-regla="dinero" data-etiqueta="El precio">
            </div>
            <label id="bloqueEstampadoEditar" class="hidden items-center gap-2 text-sm text-on-surface">
                <input type="checkbox" name="permite_personalizar" <?php echo $producto['PERMITE_PERSONALIZAR'] ? 'checked' : ''; ?> class="rounded border-surface-variant text-primary focus:ring-primary">
                Permite personalización (estampado)
            </label>
            <p id="notaEstampadoEditar" class="hidden text-xs text-on-surface-variant">El estampado solo aplica a productos de la categoría "Ropa".</p>
            <div class="flex justify-end gap-2 pt-2">
                <a href="productos.php" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cancelar</a>
                <button type="submit" name="btnactualizar_producto" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Guardar cambios</button>
            </div>
        </form>
    </div>


    <script>
    document.addEventListener('DOMContentLoaded', function () {
        actualizarBloqueEstampado('selectCategoriaEditar', 'bloqueEstampadoEditar');
    });
    </script>

<?php require_once "layout_bottom.php"; ?>
