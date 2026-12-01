<?php
/**
 * Variables que llegan desde categorias_marcas.php antes del require de esta vista.
 * @var array $categorias
 * @var array $marcas
 * @var array|null $flash
 */
require_once "layout_top.php";
?>
    <h1 class="text-2xl font-extrabold text-on-surface mb-6">Categorías y Marcas</h1>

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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Categorias -->
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3 border-b border-surface-variant">
                <h2 class="font-bold text-on-surface">Categorías</h2>
                <button onclick="abrirModal('modalCategoria')" class="flex items-center gap-1 bg-primary text-on-primary px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-surface-tint transition-colors">
                    <span class="material-symbols-outlined text-base">add</span> Nueva
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                            <th class="px-5 py-2 font-medium">Nombre</th><th class="px-5 py-2 font-medium">Productos</th><th class="px-5 py-2 font-medium">Estado</th><th class="px-5 py-2 font-medium relative"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-variant">
                    <?php foreach ($categorias as $c): ?>
                        <tr class="<?php echo $c['ACTIVA'] ? '' : 'opacity-50'; ?>">
                            <td class="px-5 py-2">
                                <div class="text-on-surface font-medium"><?php echo htmlspecialchars($c['NOMBRE']); ?></div>
                                <?php if ($c['DESCRIPCION']): ?><div class="text-xs text-on-surface-variant"><?php echo htmlspecialchars($c['DESCRIPCION']); ?></div><?php endif; ?>
                            </td>
                            <td class="px-5 py-2 text-on-surface"><?php echo $c['TOTAL_PRODUCTOS']; ?></td>
                            <td class="px-5 py-2">
                                <?php if ($c['ACTIVA']): ?>
                                    <span class="bg-tertiary-container text-on-tertiary-container text-xs font-bold px-2 py-1 rounded-full">Activa</span>
                                <?php else: ?>
                                    <span class="bg-error-container text-on-error-container text-xs font-bold px-2 py-1 rounded-full">Inactiva</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-2 whitespace-nowrap">
                                <button onclick='abrirEdicionCategoria(<?php echo json_encode($c); ?>)' class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-secondary-container text-on-secondary-container hover:opacity-80" title="Editar">
                                    <span class="material-symbols-outlined text-lg">edit</span>
                                </button>
                                <?php if ($c['ACTIVA']): ?>
                                    <form method="POST" class="inline" onsubmit="return confirm('¿Desactivar esta categoría?')"><?php echo csrf_campo(); ?>
                                        <input type="hidden" name="desactivar_categoria" value="<?php echo $c['ID']; ?>">
                                        <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-error-container text-on-error-container hover:opacity-80" title="Desactivar">
                                            <span class="material-symbols-outlined text-lg">visibility_off</span>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" class="inline"><?php echo csrf_campo(); ?>
                                        <input type="hidden" name="activar_categoria" value="<?php echo $c['ID']; ?>">
                                        <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-tertiary-container text-on-tertiary-container hover:opacity-80" title="Activar">
                                            <span class="material-symbols-outlined text-lg">visibility</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($categorias) === 0): ?>
                        <tr><td colspan="4" class="px-5 py-6 text-center text-on-surface-variant">Sin categorías todavía.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Marcas -->
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3 border-b border-surface-variant">
                <h2 class="font-bold text-on-surface">Marcas</h2>
                <button onclick="abrirModal('modalMarca')" class="flex items-center gap-1 bg-primary text-on-primary px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-surface-tint transition-colors">
                    <span class="material-symbols-outlined text-base">add</span> Nueva
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                            <th class="px-5 py-2 font-medium">Nombre</th><th class="px-5 py-2 font-medium">País</th><th class="px-5 py-2 font-medium">Productos</th><th class="px-5 py-2 font-medium relative"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-variant">
                    <?php foreach ($marcas as $m): ?>
                        <tr>
                            <td class="px-5 py-2 text-on-surface font-medium"><?php echo htmlspecialchars($m['NOMBRE']); ?></td>
                            <td class="px-5 py-2 text-on-surface"><?php echo htmlspecialchars($m['PAIS_ORIGEN'] ?? '—'); ?></td>
                            <td class="px-5 py-2 text-on-surface"><?php echo $m['TOTAL_PRODUCTOS']; ?></td>
                            <td class="px-5 py-2 whitespace-nowrap">
                                <button onclick='abrirEdicionMarca(<?php echo json_encode($m); ?>)' class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-secondary-container text-on-secondary-container hover:opacity-80" title="Editar">
                                    <span class="material-symbols-outlined text-lg">edit</span>
                                </button>
                                <form method="POST" class="inline" onsubmit="return confirm('¿Eliminar esta marca?')"><?php echo csrf_campo(); ?>
                                    <input type="hidden" name="eliminar_marca" value="<?php echo $m['ID']; ?>">
                                    <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-error-container text-on-error-container hover:opacity-80" title="Eliminar">
                                        <span class="material-symbols-outlined text-lg">delete</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($marcas) === 0): ?>
                        <tr><td colspan="4" class="px-5 py-6 text-center text-on-surface-variant">Sin marcas todavía.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal: nueva categoria -->
    <div id="modalCategoria" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <form method="POST" class="bg-surface-container-lowest rounded-xl shadow-lg w-full max-w-md"><?php echo csrf_campo(); ?>
            <div class="flex items-center justify-between px-5 py-4 border-b border-surface-variant">
                <h3 class="font-bold text-on-surface">Nueva categoría</h3>
                <button type="button" onclick="cerrarModal('modalCategoria')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-5 flex flex-col gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Nombre</label>
                    <input type="text" name="nombre_categoria" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="categoria">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Descripción (opcional)</label>
                    <textarea name="descripcion_categoria" rows="2" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="255" data-regla="texto" data-etiqueta="La descripción" data-min-texto="3" data-letras="2"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 border-t border-surface-variant">
                <button type="button" onclick="cerrarModal('modalCategoria')" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cancelar</button>
                <button type="submit" name="btnregistrar_categoria" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Guardar</button>
            </div>
        </form>
    </div>

    <!-- Modal: editar categoria -->
    <div id="modalEditarCategoria" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <form method="POST" class="bg-surface-container-lowest rounded-xl shadow-lg w-full max-w-md"><?php echo csrf_campo(); ?>
            <input type="hidden" name="id_categoria_edit" id="editCategoriaId">
            <div class="flex items-center justify-between px-5 py-4 border-b border-surface-variant">
                <h3 class="font-bold text-on-surface">Editar categoría</h3>
                <button type="button" onclick="cerrarModal('modalEditarCategoria')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-5 flex flex-col gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Nombre</label>
                    <input type="text" name="nombre_categoria" id="editCategoriaNombre" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="categoria">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Descripción (opcional)</label>
                    <textarea name="descripcion_categoria" id="editCategoriaDescripcion" rows="2" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="255" data-regla="texto" data-etiqueta="La descripción" data-min-texto="3" data-letras="2"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 border-t border-surface-variant">
                <button type="button" onclick="cerrarModal('modalEditarCategoria')" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cancelar</button>
                <button type="submit" name="btnactualizar_categoria" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Guardar cambios</button>
            </div>
        </form>
    </div>

    <!-- Modal: nueva marca -->
    <div id="modalMarca" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <form method="POST" class="bg-surface-container-lowest rounded-xl shadow-lg w-full max-w-md"><?php echo csrf_campo(); ?>
            <div class="flex items-center justify-between px-5 py-4 border-b border-surface-variant">
                <h3 class="font-bold text-on-surface">Nueva marca</h3>
                <button type="button" onclick="cerrarModal('modalMarca')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-5 flex flex-col gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Nombre</label>
                    <input type="text" name="nombre_marca" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="marca">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">País de origen (opcional)</label>
                    <input type="text" name="pais_origen" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="50" autocomplete="off" data-regla="pais">
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 border-t border-surface-variant">
                <button type="button" onclick="cerrarModal('modalMarca')" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cancelar</button>
                <button type="submit" name="btnregistrar_marca" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Guardar</button>
            </div>
        </form>
    </div>

    <!-- Modal: editar marca -->
    <div id="modalEditarMarca" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <form method="POST" class="bg-surface-container-lowest rounded-xl shadow-lg w-full max-w-md"><?php echo csrf_campo(); ?>
            <input type="hidden" name="id_marca_edit" id="editMarcaId">
            <div class="flex items-center justify-between px-5 py-4 border-b border-surface-variant">
                <h3 class="font-bold text-on-surface">Editar marca</h3>
                <button type="button" onclick="cerrarModal('modalEditarMarca')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-5 flex flex-col gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Nombre</label>
                    <input type="text" name="nombre_marca" id="editMarcaNombre" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="marca">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">País de origen (opcional)</label>
                    <input type="text" name="pais_origen" id="editMarcaPais" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="50" autocomplete="off" data-regla="pais">
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 border-t border-surface-variant">
                <button type="button" onclick="cerrarModal('modalEditarMarca')" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cancelar</button>
                <button type="submit" name="btnactualizar_marca" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Guardar cambios</button>
            </div>
        </form>
    </div>

    <script>
    function abrirEdicionCategoria(c) {
        document.getElementById('editCategoriaId').value = c.ID;
        document.getElementById('editCategoriaNombre').value = c.NOMBRE;
        document.getElementById('editCategoriaDescripcion').value = c.DESCRIPCION || '';
        abrirModal('modalEditarCategoria');
    }
    function abrirEdicionMarca(m) {
        document.getElementById('editMarcaId').value = m.ID;
        document.getElementById('editMarcaNombre').value = m.NOMBRE;
        document.getElementById('editMarcaPais').value = m.PAIS_ORIGEN || '';
        abrirModal('modalEditarMarca');
    }
    </script>

<?php require_once "layout_bottom.php"; ?>
