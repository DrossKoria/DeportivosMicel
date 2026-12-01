<?php
/**
 * Variables que llegan desde resenas.php antes del require de esta vista.
 * @var bool $es_cliente
 * @var float|int $filtro_producto
 * @var array $productos
 * @var array $promedio
 * @var array $resenas
 * @var array|null $flash
 */
require_once "layout_top.php";
?>
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-extrabold text-on-surface">Reseñas</h1>
        <button onclick="abrirModal('modalResena')" class="flex items-center gap-1 bg-primary text-on-primary px-4 py-2 rounded-lg text-sm font-bold hover:bg-surface-tint transition-colors">
            <span class="material-symbols-outlined text-lg">add</span> Nueva reseña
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

    <div class="bg-surface-container-lowest border border-surface-variant rounded-xl p-5 shadow-sm flex items-center gap-4 mb-6 max-w-sm">
        <span class="material-symbols-outlined text-4xl text-secondary">star</span>
        <div>
            <div class="text-xl font-bold text-on-surface"><?php echo $promedio['PROMEDIO'] ?? '—'; ?> / 5</div>
            <div class="text-xs text-on-surface-variant"><?php echo (int)$promedio['TOTAL']; ?> reseñas visibles en total</div>
        </div>
    </div>

    <div class="flex flex-wrap gap-2 mb-6">
        <a href="resenas.php" class="px-4 py-2 rounded-full text-sm font-medium <?php echo $filtro_producto === 0 ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-surface-variant text-on-surface-variant hover:bg-surface-container-high'; ?>">Todos los productos</a>
        <?php foreach ($productos as $p): ?>
            <a href="resenas.php?producto=<?php echo $p['ID']; ?>" class="px-4 py-2 rounded-full text-sm font-medium <?php echo $filtro_producto === (int)$p['ID'] ? 'bg-primary text-on-primary' : 'bg-surface-container-lowest border border-surface-variant text-on-surface-variant hover:bg-surface-container-high'; ?>">
                <?php echo htmlspecialchars($p['NOMBRE']); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <?php foreach ($resenas as $r): ?>
            <?php $es_autor = (int)$r['ID_USUARIO'] === (int)$_SESSION['usuario_id']; ?>
            <div class="bg-surface-container-lowest border border-surface-variant rounded-xl p-5 shadow-sm <?php echo $r['VISIBLE'] ? '' : 'opacity-60'; ?>">
                <div class="flex items-start justify-between mb-2">
                    <div>
                        <div class="font-bold text-on-surface"><?php echo htmlspecialchars($r['PRODUCTO']); ?></div>
                        <div class="text-xs text-on-surface-variant"><?php echo htmlspecialchars($r['CLIENTE']); ?> · <?php echo formatear_fecha($r['FECHA_DE_CREACION'], 'd/m/Y'); ?></div>
                    </div>
                    <div class="flex">
                        <?php for ($i = 1; $i <= 5; $i++): $lleno = $i <= $r['CALIFICACION']; ?>
                            <span class="material-symbols-outlined text-lg <?php echo $lleno ? 'text-secondary' : 'text-outline-variant opacity-50'; ?>" style="font-variation-settings: 'FILL' <?php echo $lleno ? 1 : 0; ?>;">star</span>
                        <?php endfor; ?>
                    </div>
                </div>
                <p class="text-sm text-on-surface mb-3"><?php echo nl2br(htmlspecialchars($r['COMENTARIO'] ?? '')); ?></p>
                <div class="flex items-center gap-2">
                    <?php if (!$r['VISIBLE']): ?>
                        <span class="bg-error-container text-on-error-container text-xs font-bold px-2 py-1 rounded-full">Oculta</span>
                    <?php endif; ?>
                    <?php if (!$es_cliente): ?>
                        <?php if ($r['VISIBLE']): ?>
                            <form method="POST" class="inline"><?php echo csrf_campo(); ?>
                                <input type="hidden" name="ocultar_resena" value="<?php echo $r['ID']; ?>">
                                <button type="submit" class="bg-transparent border-0 px-1 py-1 -my-1 rounded cursor-pointer text-xs font-bold text-on-surface-variant hover:text-error">Ocultar</button>
                            </form>
                        <?php else: ?>
                            <form method="POST" class="inline"><?php echo csrf_campo(); ?>
                                <input type="hidden" name="mostrar_resena" value="<?php echo $r['ID']; ?>">
                                <button type="submit" class="bg-transparent border-0 px-1 py-1 -my-1 rounded cursor-pointer text-xs font-bold text-on-surface-variant hover:text-tertiary">Mostrar</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                    <?php if (!$es_cliente || $es_autor): ?>
                        <form method="POST" class="inline" onsubmit="return confirm('¿Eliminar esta reseña?')"><?php echo csrf_campo(); ?>
                            <input type="hidden" name="eliminar_resena" value="<?php echo $r['ID']; ?>">
                            <button type="submit" class="bg-transparent border-0 px-1 py-1 -my-1 rounded cursor-pointer text-xs font-bold text-on-surface-variant hover:text-error">Eliminar</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (count($resenas) === 0): ?>
            <p class="text-on-surface-variant text-sm col-span-full">No hay reseñas todavía.</p>
        <?php endif; ?>
    </div>

    <!-- Modal: nueva reseña -->
    <div id="modalResena" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
        <form method="POST" class="bg-surface-container-lowest rounded-xl shadow-lg w-full max-w-md"><?php echo csrf_campo(); ?>
            <div class="flex items-center justify-between px-5 py-4 border-b border-surface-variant">
                <h2 class="font-bold text-on-surface">Nueva reseña</h2>
                <button type="button" onclick="cerrarModal('modalResena')" class="text-on-surface-variant hover:text-on-surface"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="p-5 flex flex-col gap-4">
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Producto</label>
                    <select name="id_producto" data-etiqueta="El producto" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <?php foreach ($productos as $p): ?>
                            <option value="<?php echo $p['ID']; ?>"><?php echo htmlspecialchars($p['NOMBRE']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Calificación</label>
                    <select name="calificacion" data-etiqueta="La calificación" required class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <option value="5">★★★★★ (5)</option>
                        <option value="4">★★★★ (4)</option>
                        <option value="3">★★★ (3)</option>
                        <option value="2">★★ (2)</option>
                        <option value="1">★ (1)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Comentario</label>
                    <textarea name="comentario" rows="3" class="w-full border border-surface-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" required maxlength="1000" data-regla="texto" data-etiqueta="El comentario" data-min-texto="5" data-letras="3"></textarea>
                </div>
            </div>
            <div class="flex justify-end gap-2 px-5 py-4 border-t border-surface-variant">
                <button type="button" onclick="cerrarModal('modalResena')" class="px-4 py-2 rounded-lg text-sm font-medium text-on-surface-variant hover:bg-surface-container-high">Cancelar</button>
                <button type="submit" name="btnregistrar_resena" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Publicar</button>
            </div>
        </form>
    </div>

<?php require_once "layout_bottom.php"; ?>
