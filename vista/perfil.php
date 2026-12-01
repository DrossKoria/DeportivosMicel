<?php
/**
 * Variables que llegan desde perfil.php antes del require de esta vista.
 * @var array|null $yo
 * @var array|null $flash
 */
require_once "layout_top.php";
?>
    <h1 class="text-2xl font-extrabold text-on-surface mb-6">Mi Perfil</h1>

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
        <div class="flex items-center gap-4 mb-6">
            <div class="w-20 h-20 rounded-full bg-primary-container flex items-center justify-center text-on-primary-container font-bold text-3xl overflow-hidden flex-shrink-0" id="avatarPreviewWrap">
                <?php if (!empty($yo['AVATAR_URL'])): ?>
                    <img src="<?php echo htmlspecialchars($yo['AVATAR_URL']); ?>" alt="Avatar" class="w-full h-full object-cover" id="avatarPreviewImg">
                <?php else: ?>
                    <span id="avatarPreviewInicial"><?php echo htmlspecialchars(mb_strtoupper(mb_substr($yo['NOMBRE'], 0, 1))); ?></span>
                <?php endif; ?>
            </div>
            <div>
                <div class="font-bold text-on-surface text-lg"><?php echo htmlspecialchars($yo['NOMBRE']); ?></div>
                <div class="text-sm text-on-surface-variant"><?php echo htmlspecialchars($yo['TIPO_DOC'] . ' ' . $yo['DOCUMENTO']); ?></div>
            </div>
        </div>

        <form method="POST" class="flex flex-col gap-4"><?php echo csrf_campo(); ?>
            <div>
                <label class="block text-sm font-medium text-on-surface-variant mb-1">Nombre completo</label>
                <input type="text" name="nombre" value="<?php echo htmlspecialchars($yo['NOMBRE']); ?>" required class="w-full border border-surface-variant rounded px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="nombre-persona">
            </div>
            <div>
                <label class="block text-sm font-medium text-on-surface-variant mb-1">Correo</label>
                <input type="email" name="correo" value="<?php echo htmlspecialchars($yo['CORREO']); ?>" required class="w-full border border-surface-variant rounded px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="correo">
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Ciudad</label>
                    <input type="text" name="ciudad" value="<?php echo htmlspecialchars($yo['CIUDAD'] ?? ''); ?>" class="w-full border border-surface-variant rounded px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="100" autocomplete="off" data-regla="ciudad">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Teléfono</label>
                    <input type="text" name="telefono" value="<?php echo htmlspecialchars($yo['TELEFONO'] ?? ''); ?>" class="w-full border border-surface-variant rounded px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="20" inputmode="tel" autocomplete="off" data-regla="telefono">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-on-surface-variant mb-1">URL del avatar (opcional)</label>
                <input type="url" name="avatar_url" id="avatarUrlInput" value="<?php echo htmlspecialchars($yo['AVATAR_URL'] ?? ''); ?>" placeholder="https://..." class="w-full border border-surface-variant rounded px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="255" data-regla="url" data-etiqueta="La foto de perfil (URL)">
                <p class="text-xs text-on-surface-variant mt-1">Pega el enlace directo a una imagen. No se suben archivos desde aquí todavía.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-on-surface-variant mb-1">Enlace público (opcional)</label>
                <input type="url" name="enlace_publico" value="<?php echo htmlspecialchars($yo['ENLACE_PUBLICO'] ?? ''); ?>" placeholder="Tu Instagram, sitio web, etc." class="w-full border border-surface-variant rounded px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="255" data-regla="url" data-etiqueta="El enlace público">
            </div>
            <div class="flex justify-end pt-2">
                <button type="submit" name="btnactualizar_perfil" value="1" class="px-4 py-2 rounded text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Guardar cambios</button>
            </div>
        </form>
    </div>

    <script>
    document.getElementById('avatarUrlInput').addEventListener('change', function() {
        var url = this.value.trim();
        var wrap = document.getElementById('avatarPreviewWrap');
        if (url) {
            // Se arma el <img> con el DOM (no con innerHTML): lo que se escriba en el campo nunca se interpreta como HTML.
            var img = document.createElement('img');
            img.src = url; img.alt = 'Avatar'; img.className = 'w-full h-full object-cover';
            wrap.replaceChildren(img);
        }
    });
    </script>

<?php require_once "layout_bottom.php"; ?>
