<?php
/**
 * Variables que llegan desde modificar_usuario.php antes del require de esta vista.
 * @var array $roles
 * @var array|null $usuario
 * @var array|null $flash
 */
require_once "layout_top.php";
?>
    <h1 class="text-2xl font-extrabold text-on-surface mb-6">Editar usuario</h1>

    <?php if (!empty($flash)):
        $icono = 'check_circle';
        if (strpos($flash['clase'], 'bg-error-container') !== false) $icono = 'error';
        elseif (strpos($flash['clase'], 'bg-secondary-container') !== false) $icono = 'warning';
    ?>
        <div id="avisoControlador" class="max-w-2xl mb-6 <?php echo $flash['clase']; ?> rounded-xl shadow-sm px-4 py-3 text-sm flex items-center gap-2">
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
        <form method="POST" class="flex flex-col gap-4"><?php echo csrf_campo(); ?>
            <input type="hidden" name="id" value="<?php echo $usuario['ID']; ?>">
            <div>
                <label class="block text-sm font-medium text-on-surface-variant mb-1">Nombre completo</label>
                <input type="text" name="nombre" value="<?php echo htmlspecialchars($usuario['NOMBRE']); ?>" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="nombre-persona">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Tipo de documento</label>
                    <select name="tipo_doc" data-etiqueta="El tipo de documento" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" id="tipoDocEditar">
                        <?php foreach (['CC' => 'Cédula de Ciudadanía', 'TI' => 'Tarjeta de Identidad', 'CE' => 'Cédula de Extranjería', 'PPT' => 'Permiso por Protección Temporal', 'PA' => 'Pasaporte'] as $val => $label): ?>
                            <option value="<?php echo $val; ?>" <?php echo $usuario['TIPO_DOC'] === $val ? 'selected' : ''; ?>><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Número de documento</label>
                    <input type="text" name="documento" value="<?php echo htmlspecialchars($usuario['DOCUMENTO']); ?>" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" id="docEditar" maxlength="12" autocomplete="off" data-regla="documento" data-tipo="tipoDocEditar">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-on-surface-variant mb-1">Correo</label>
                <input type="email" name="correo" value="<?php echo htmlspecialchars($usuario['CORREO']); ?>" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="correo">
            </div>
            <div>
                <label class="block text-sm font-medium text-on-surface-variant mb-1">Nueva contraseña (opcional)</label>
                <input type="password" name="password_nueva" placeholder="Déjalo vacío para no cambiarla" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" minlength="8" maxlength="72" autocomplete="new-password" data-regla="password">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Ciudad</label>
                    <input type="text" name="ciudad" value="<?php echo htmlspecialchars($usuario['CIUDAD'] ?? ''); ?>" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="ciudad">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Teléfono</label>
                    <input type="text" name="telefono" value="<?php echo htmlspecialchars($usuario['TELEFONO'] ?? ''); ?>" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="20" inputmode="tel" autocomplete="off" data-regla="telefono">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-on-surface-variant mb-1">Rol</label>
                <select name="id_rol" data-etiqueta="El rol" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                    <?php foreach ($roles as $r): ?>
                        <option value="<?php echo $r['ID']; ?>" <?php echo $r['ID'] == $usuario['ID_ROL'] ? 'selected' : ''; ?>><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $r['NOMBRE_ROL']))); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm text-on-surface">
                <input type="checkbox" name="activo" <?php echo $usuario['ACTIVO'] ? 'checked' : ''; ?> class="rounded border-surface-variant text-primary focus:ring-primary">
                Usuario activo
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <a href="usuarios.php" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cancelar</a>
                <button type="submit" name="btnactualizar_usuario" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Guardar cambios</button>
            </div>
        </form>
    </div>

<?php require_once "layout_bottom.php"; ?>
