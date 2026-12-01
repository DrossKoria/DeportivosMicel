<?php
/**
 * Variables que llegan desde usuarios.php antes del require de esta vista.
 * @var float|int $filtro_rol
 * @var array $roles
 * @var array $usuarios
 * @var array|null $flash
 * @var string $buscar
 * @var string $orden
 * @var int $pagina
 * @var int $total_paginas
 * @var int $total_usuarios
 */
require_once "layout_top.php";

function usuarios_url(array $overrides = []): string {
    global $filtro_rol, $buscar, $orden, $pagina;
    $qs = array_filter(array_merge([
        'rol' => $filtro_rol ?: null,
        'q' => $buscar ?: null,
        'orden' => $orden !== 'activo_desc' ? $orden : null,
        'pagina' => $pagina > 1 ? $pagina : null,
    ], $overrides), fn($v) => $v !== null && $v !== '');
    $query = http_build_query($qs);
    return 'usuarios.php' . ($query ? ('?' . $query) : '');
}
?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-extrabold text-on-surface">Usuarios y Roles</h1>
        <button onclick="abrirModal('modalUsuario')" class="flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
            <span class="material-symbols-outlined text-lg">add</span> Nuevo usuario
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
        <?php if ($filtro_rol): ?><input type="hidden" name="rol" value="<?php echo (int)$filtro_rol; ?>"><?php endif; ?>
        <div class="flex-1 min-w-[220px]">
            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wide mb-1">Buscar</label>
            <input type="text" name="q" value="<?php echo htmlspecialchars($buscar); ?>" placeholder="Nombre o correo..."
                   class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100">
        </div>
        <div>
            <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wide mb-1">Ordenar por</label>
            <select name="orden" aria-label="Ordenar por" onchange="this.form.submit()" class="border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                <option value="activo_desc" <?php echo $orden === 'activo_desc' ? 'selected' : ''; ?>>Activos primero</option>
                <option value="nombre_asc" <?php echo $orden === 'nombre_asc' ? 'selected' : ''; ?>>Nombre (A-Z)</option>
                <option value="nombre_desc" <?php echo $orden === 'nombre_desc' ? 'selected' : ''; ?>>Nombre (Z-A)</option>
                <option value="correo_asc" <?php echo $orden === 'correo_asc' ? 'selected' : ''; ?>>Correo (A-Z)</option>
                <option value="correo_desc" <?php echo $orden === 'correo_desc' ? 'selected' : ''; ?>>Correo (Z-A)</option>
            </select>
        </div>
        <button type="submit" class="bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">Buscar</button>
        <?php if ($buscar !== ''): ?><a href="<?php echo usuarios_url(['q' => null]); ?>" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Quitar búsqueda</a><?php endif; ?>
    </form>

    <div class="flex flex-wrap gap-2 mb-6">
        <a href="<?php echo usuarios_url(['rol' => null, 'pagina' => null]); ?>" class="px-4 py-2 rounded-full text-sm font-medium <?php echo $filtro_rol === 0 ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-surface-variant text-on-surface-variant hover:bg-surface-container-high'; ?>">Todos</a>
        <?php foreach ($roles as $r): ?>
            <a href="<?php echo usuarios_url(['rol' => $r['ID'], 'pagina' => null]); ?>" class="px-4 py-2 rounded-full text-sm font-medium <?php echo $filtro_rol === (int)$r['ID'] ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-surface-variant text-on-surface-variant hover:bg-surface-container-high'; ?>">
                <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $r['NOMBRE_ROL']))); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                        <th class="px-5 py-3 font-medium">Nombre</th>
                        <th class="px-5 py-3 font-medium">Documento</th>
                        <th class="px-5 py-3 font-medium">Correo</th>
                        <th class="px-5 py-3 font-medium">Ciudad</th>
                        <th class="px-5 py-3 font-medium">Rol</th>
                        <th class="px-5 py-3 font-medium">Estado</th>
                        <th class="px-5 py-3 font-medium relative"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-surface-variant">
                <?php foreach ($usuarios as $u): ?>
                    <tr class="<?php echo $u['ACTIVO'] ? '' : 'bg-surface-container-low'; /* inactivo: fondo gris y etiqueta "Inactivo" (antes opacity-50 dejaba el texto ilegible, 3,3:1) */ ?>">
                        <td class="px-5 py-3 text-on-surface font-medium"><?php echo htmlspecialchars($u['NOMBRE']); ?></td>
                        <td class="px-5 py-3 text-on-surface"><?php echo htmlspecialchars($u['TIPO_DOC'] . ' ' . $u['DOCUMENTO']); ?></td>
                        <td class="px-5 py-3 text-on-surface"><?php echo htmlspecialchars($u['CORREO']); ?></td>
                        <td class="px-5 py-3 text-on-surface"><?php echo htmlspecialchars($u['CIUDAD'] ?? '—'); ?></td>
                        <td class="px-5 py-3"><span class="bg-primary-container text-on-primary-container text-xs font-bold px-2 py-1 rounded-full"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $u['NOMBRE_ROL']))); ?></span></td>
                        <td class="px-5 py-3">
                            <?php if ($u['ACTIVO']): ?>
                                <span class="bg-tertiary-container text-on-tertiary-container text-xs font-bold px-2 py-1 rounded-full">Activo</span>
                            <?php else: ?>
                                <span class="bg-error-container text-on-error-container text-xs font-bold px-2 py-1 rounded-full">Inactivo</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3 whitespace-nowrap">
                            <a href="modificar_usuario.php?id=<?php echo $u['ID']; ?>" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-secondary-container text-on-secondary-container hover:opacity-80" title="Editar">
                                <span class="material-symbols-outlined text-lg">edit</span>
                            </a>
                            <?php if ($u['ACTIVO']): ?>
                                <form method="POST" class="inline" onsubmit="return confirm('¿Dar de baja a este usuario?')"><?php echo csrf_campo(); ?>
                                    <input type="hidden" name="eliminar_usuario" value="<?php echo $u['ID']; ?>">
                                    <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-error-container text-on-error-container hover:opacity-80" title="Dar de baja">
                                        <span class="material-symbols-outlined text-lg">person_off</span>
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" class="inline"><?php echo csrf_campo(); ?>
                                    <input type="hidden" name="reactivar_usuario" value="<?php echo $u['ID']; ?>">
                                    <button type="submit" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-tertiary-container text-on-tertiary-container hover:opacity-80" title="Reactivar">
                                        <span class="material-symbols-outlined text-lg">person_check</span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($usuarios) === 0): ?>
                    <tr><td colspan="7" class="px-5 py-6 text-center text-on-surface-variant">No hay usuarios con ese filtro.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- RNF 3.2: paginacion -->
    <?php if ($total_paginas > 1): ?>
    <div class="flex items-center justify-between mt-4 text-sm text-on-surface-variant">
        <span><?php echo $total_usuarios; ?> usuario<?php echo $total_usuarios === 1 ? '' : 's'; ?> · página <?php echo $pagina; ?> de <?php echo $total_paginas; ?></span>
        <div class="flex gap-2">
            <?php if ($pagina <= 1): ?><span aria-disabled="true" class="px-3 py-1.5 rounded-lg border border-surface-variant opacity-40 cursor-not-allowed">‹ Anterior</span><?php else: ?><a href="<?php echo usuarios_url(['pagina' => max(1, $pagina - 1)]); ?>" class="px-3 py-1.5 rounded-lg border border-surface-variant hover:bg-surface-container-high">‹ Anterior</a><?php endif; ?>
            <?php for ($i = max(1, $pagina - 2); $i <= min($total_paginas, $pagina + 2); $i++): ?>
                <a href="<?php echo usuarios_url(['pagina' => $i]); ?>"
                   class="px-3 py-1.5 rounded-lg border <?php echo $i === $pagina ? 'bg-primary text-on-primary border-primary' : 'border-surface-variant hover:bg-surface-container-high'; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
            <?php if ($pagina >= $total_paginas): ?><span aria-disabled="true" class="px-3 py-1.5 rounded-lg border border-surface-variant opacity-40 cursor-not-allowed">Siguiente ›</span><?php else: ?><a href="<?php echo usuarios_url(['pagina' => min($total_paginas, $pagina + 1)]); ?>" class="px-3 py-1.5 rounded-lg border border-surface-variant hover:bg-surface-container-high">Siguiente ›</a><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal: nuevo usuario -->
    <div id="modalUsuario" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <form method="POST" class="bg-surface-container-lowest rounded-xl shadow-lg w-full max-w-lg max-h-[90vh] overflow-y-auto"><?php echo csrf_campo(); ?>
            <div class="flex items-center justify-between px-5 py-4 border-b border-surface-variant">
                <h2 class="font-bold text-on-surface">Nuevo usuario</h2>
                <button type="button" onclick="cerrarModal('modalUsuario')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-5 flex flex-col gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Nombre completo</label>
                    <input type="text" name="nombre" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="nombre-persona">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Tipo de documento</label>
                        <select name="tipo_doc" data-etiqueta="El tipo de documento" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" id="tipoDocCrear">
                            <option value="CC">Cédula de Ciudadanía</option>
                            <option value="TI">Tarjeta de Identidad</option>
                            <option value="CE">Cédula de Extranjería</option>
                            <option value="PPT">Permiso por Protección Temporal</option>
                            <option value="PA">Pasaporte</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Número de documento</label>
                        <input type="text" name="documento" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" id="docCrear" maxlength="12" autocomplete="off" data-regla="documento" data-tipo="tipoDocCrear">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Correo</label>
                    <input type="email" name="correo" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="correo">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Contraseña</label>
                    <input type="password" name="password" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" minlength="8" maxlength="72" autocomplete="new-password" data-regla="password">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Ciudad</label>
                        <input type="text" name="ciudad" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="ciudad">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-on-surface-variant mb-1">Teléfono</label>
                        <input type="text" name="telefono" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="20" inputmode="tel" autocomplete="off" data-regla="telefono">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Rol</label>
                    <select name="id_rol" data-etiqueta="El rol" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <?php foreach ($roles as $r): ?>
                            <option value="<?php echo $r['ID']; ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $r['NOMBRE_ROL']))); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 border-t border-surface-variant">
                <button type="button" onclick="cerrarModal('modalUsuario')" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cancelar</button>
                <button type="submit" name="btnregistrar_usuario" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Guardar</button>
            </div>
        </form>
    </div>

<?php require_once "layout_bottom.php"; ?>
