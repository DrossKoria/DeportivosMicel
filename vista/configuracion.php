<?php
/**
 * Variables que llegan desde configuracion.php antes del require de esta vista.
 * @var array $badges_pago
 * @var array|null $flash
 * @var array $mis_pagos
 * @var array|null $prefs
 * @var array $sesiones_activas
 * @var array|null $prueba_correo
 * @var array $fallos_correo
 */
require_once "layout_top.php";
?>
    <h1 class="text-2xl font-extrabold text-on-surface mb-6">Configuración</h1>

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

    <div class="flex gap-2 mb-6 border-b border-surface-variant">
        <button onclick="cambiarTab('seguridad')" id="tabBtn-seguridad" class="tab-btn px-4 py-2 text-sm font-bold border-b-4 border-primary text-on-surface">Seguridad y Acceso</button>
        <button onclick="cambiarTab('preferencias')" id="tabBtn-preferencias" class="tab-btn px-4 py-2 text-sm font-bold border-b-4 border-transparent text-on-surface-variant">Preferencias</button>
        <button onclick="cambiarTab('facturacion')" id="tabBtn-facturacion" class="tab-btn px-4 py-2 text-sm font-bold border-b-4 border-transparent text-on-surface-variant">Facturación</button>
        <?php if (es_administrador()): ?>
        <button onclick="cambiarTab('correo')" id="tabBtn-correo" class="tab-btn px-4 py-2 text-sm font-bold border-b-4 border-transparent text-on-surface-variant">Correo</button>
        <?php endif; ?>
    </div>

    <!-- Seguridad y Acceso -->
    <div id="tab-seguridad" class="tab-panel grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-6">
            <h2 class="font-bold text-on-surface mb-4">Cambiar contraseña</h2>
            <form method="POST" class="flex flex-col gap-4"><?php echo csrf_campo(); ?>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Contraseña actual</label>
                    <input type="password" name="password_actual" data-etiqueta="La contraseña actual" required class="w-full border border-surface-variant rounded px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" maxlength="72" autocomplete="current-password">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Nueva contraseña</label>
                    <input type="password" name="password_nueva" data-etiqueta="La contraseña nueva" required class="w-full border border-surface-variant rounded px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" id="pwNueva" minlength="8" maxlength="72" autocomplete="new-password" data-regla="password">
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Confirmar nueva contraseña</label>
                    <input type="password" name="password_confirmar" data-etiqueta="La confirmación de la contraseña" required class="w-full border border-surface-variant rounded px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none" minlength="8" maxlength="72" autocomplete="new-password" data-regla="password-confirmar" data-igual="pwNueva">
                </div>
                <button type="submit" name="btncambiar_password" value="1" class="self-start px-4 py-2 rounded text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Actualizar contraseña</button>
            </form>
        </div>
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-bold text-on-surface">Sesiones activas</h2>
                <form method="POST" class="inline" onsubmit="return confirm('¿Cerrar todas las demás sesiones activas?')"><?php echo csrf_campo(); ?>
                    <input type="hidden" name="revocar_otras_sesiones" value="1">
                    <button type="submit" class="bg-transparent border-0 px-1 py-1 -my-1 rounded cursor-pointer text-xs font-bold text-error hover:underline">Cerrar todas las demás</button>
                </form>
            </div>
            <div class="flex flex-col divide-y divide-surface-variant max-h-80 overflow-y-auto" id="sesionesActivasList">
                <?php foreach ($sesiones_activas as $s): ?>
                    <?php $es_actual = $s['TOKEN'] === ($_SESSION['token'] ?? ''); ?>
                    <div class="flex items-center justify-between gap-3 py-2.5">
                        <div class="text-xs">
                            <div class="font-bold text-on-surface flex items-center gap-1">
                                <?php echo htmlspecialchars($s['IP_ORIGEN'] ?? 'IP desconocida'); ?>
                                <?php if ($es_actual): ?><span class="bg-tertiary-container text-on-tertiary-container px-1.5 py-0.5 rounded-full text-[11px]">Esta sesión</span><?php endif; ?>
                            </div>
                            <div class="text-on-surface-variant truncate max-w-[220px]"><?php echo htmlspecialchars($s['DISPOSITIVO'] ?? '—'); ?></div>
                            <div class="text-on-surface-variant">Desde <?php echo formatear_fecha($s['FECHA_DE_CREACION']); ?></div>
                        </div>
                        <?php if (!$es_actual): ?>
                            <form method="POST" action="cerrar_sesion_remota.php" class="flex-shrink-0"><?php echo csrf_campo(); ?>
                                <input type="hidden" name="cerrar_sesion_id" value="<?php echo $s['ID']; ?>">
                                <input type="hidden" name="volver" value="configuracion.php">
                                <button type="submit" class="bg-transparent border-0 px-1 py-1 -my-1 rounded cursor-pointer text-xs font-bold text-error hover:underline">Cerrar</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (count($sesiones_activas) === 0): ?>
                    <p class="text-sm text-on-surface-variant">No hay sesiones activas.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Preferencias -->
    <div id="tab-preferencias" class="tab-panel hidden">
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-6 max-w-lg">
            <form method="POST" class="flex flex-col gap-4"><?php echo csrf_campo(); ?>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Idioma</label>
                    <select name="idioma" class="w-full border border-surface-variant rounded px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <option value="es" <?php echo $prefs['IDIOMA'] === 'es' ? 'selected' : ''; ?>>Español</option>
                        <option value="en" <?php echo $prefs['IDIOMA'] === 'en' ? 'selected' : ''; ?>>English</option>
                    </select>
                    <p class="text-xs text-on-surface-variant mt-1">La interfaz por ahora solo está construida en español; esto guarda tu preferencia para cuando se agregue soporte multi-idioma.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Zona horaria</label>
                    <select name="zona_horaria" class="w-full border border-surface-variant rounded px-3 py-2 text-sm focus:ring-2 focus:ring-primary focus:outline-none">
                        <?php foreach (VAL_ZONAS_HORARIAS as $val => $label): ?>
                            <option value="<?php echo $val; ?>" <?php echo $prefs['ZONA_HORARIA'] === $val ? 'selected' : ''; ?>><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-on-surface-variant mb-1">Tema</label>
                    <div class="flex gap-3">
                        <label class="flex items-center gap-2 border border-surface-variant rounded-lg px-3 py-2 cursor-pointer flex-1">
                            <input type="radio" name="tema" value="claro" <?php echo $prefs['TEMA'] === 'claro' ? 'checked' : ''; ?> class="text-primary focus:ring-primary">
                            <span class="material-symbols-outlined text-lg">light_mode</span> Claro
                        </label>
                        <label class="flex items-center gap-2 border border-surface-variant rounded-lg px-3 py-2 cursor-pointer flex-1">
                            <input type="radio" name="tema" value="oscuro" <?php echo $prefs['TEMA'] === 'oscuro' ? 'checked' : ''; ?> class="text-primary focus:ring-primary">
                            <span class="material-symbols-outlined text-lg">dark_mode</span> Oscuro
                        </label>
                    </div>
                    <p class="text-xs text-on-surface-variant mt-1">El tema se aplica a toda la plataforma al guardar (recarga la página si no lo ves de inmediato).</p>
                </div>
                <button type="submit" name="btnactualizar_preferencias" value="1" class="self-start px-4 py-2 rounded text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint">Guardar preferencias</button>
            </form>
        </div>
    </div>

    <!-- Facturacion -->
    <div id="tab-facturacion" class="tab-panel hidden">
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-3 border-b border-surface-variant"><h2 class="font-bold text-on-surface">Historial de pagos</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-on-surface-variant border-b border-surface-variant">
                            <th class="px-5 py-3 font-medium">Pedido</th><th class="px-5 py-3 font-medium">Método</th><th class="px-5 py-3 font-medium">Monto</th><th class="px-5 py-3 font-medium">Estado</th><th class="px-5 py-3 font-medium">Comprobante</th><th class="px-5 py-3 font-medium">Fecha</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-surface-variant">
                    <?php foreach ($mis_pagos as $p): ?>
                        <?php $badge = $badges_pago[$p['ESTADO_PAGO']] ?? 'bg-surface-variant text-on-surface-variant'; ?>
                        <tr>
                            <td class="px-5 py-3 text-on-surface">#<?php echo $p['ID_PEDIDO']; ?></td>
                            <td class="px-5 py-3 text-on-surface"><?php echo htmlspecialchars($p['METODO']); ?></td>
                            <td class="px-5 py-3 text-on-surface font-medium">$<?php echo number_format($p['MONTO'], 0, ',', '.'); ?></td>
                            <td class="px-5 py-3"><span class="<?php echo $badge; ?> text-xs font-bold px-2 py-1 rounded-full"><?php echo htmlspecialchars($p['ESTADO_PAGO']); ?></span></td>
                            <td class="px-5 py-3 text-xs text-on-surface-variant"><?php echo $p['NUMERO_DOC'] ? htmlspecialchars($p['NUMERO_DOC']) : 'Sin emitir'; ?></td>
                            <td class="px-5 py-3 text-xs text-on-surface-variant"><?php echo $p['FECHA_PAGO'] ? formatear_fecha($p['FECHA_PAGO']) : '—'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($mis_pagos) === 0): ?>
                        <tr><td colspan="6" class="px-5 py-6 text-center text-on-surface-variant">No tienes pagos registrados todavía.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (es_administrador()): ?>
    <!-- Correo: diagnostico del SMTP (Gmail, Brevo o el del hosting) -->
    <div id="tab-correo" class="tab-panel hidden">
        <div class="bg-surface-container-lowest border border-surface-variant rounded-xl shadow-sm p-6 max-w-2xl flex flex-col gap-4">
            <div>
                <h2 class="font-bold text-on-surface">Envío de correos (<?php echo htmlspecialchars(correo_servicio()); ?>)</h2>
                <p class="text-sm text-on-surface-variant mt-1">Cuenta: <span class="font-medium text-on-surface"><?php echo htmlspecialchars(SMTP_USER ?: 'sin configurar'); ?></span> · <?php echo htmlspecialchars(SMTP_HOST . ':' . SMTP_PORT); ?>.
                    Si los correos dejan de llegar, prueba aquí antes de cambiar la clave: te dice qué respondió el servidor de correo y si cambiar la clave sirve o no.</p>
            </div>
            <form method="POST"><?php echo csrf_campo(); ?>
                <button type="submit" name="btnprobar_correo" value="1" class="px-4 py-2 rounded-lg text-sm font-bold bg-primary text-on-primary hover:bg-surface-tint inline-flex items-center gap-2">
                    <span class="material-symbols-outlined text-lg">outgoing_mail</span> Probar conexión del correo</button>
                <span class="text-xs text-on-surface-variant ml-2">Inicia sesión en <?php echo htmlspecialchars(correo_servicio()); ?> sin enviar ningún correo.</span>
            </form>
            <?php if ($prueba_correo):
                [$titulo, $que_hacer, $cambiar] = $prueba_correo['ok'] ? ['', '', false] : correo_explicar_error($prueba_correo['detalle']); ?>
                <div id="resultadoCorreo" class="rounded-xl px-4 py-3 text-sm <?php echo $prueba_correo['ok'] ? 'bg-tertiary-container text-on-tertiary-container' : 'bg-error-container text-on-error-container'; ?>">
                    <?php if ($prueba_correo['ok']): ?>
                        <p class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-lg">check_circle</span>El correo funciona.</p>
                        <p class="mt-1"><?php echo htmlspecialchars($prueba_correo['detalle']); ?></p>
                    <?php else: ?>
                        <p class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-lg">error</span><?php echo htmlspecialchars($titulo); ?></p>
                        <p class="mt-1"><?php echo htmlspecialchars($que_hacer); ?></p>
                        <p class="mt-2 text-xs opacity-80">Detalle técnico: <?php echo htmlspecialchars($prueba_correo['detalle']); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div>
                <h3 class="text-sm font-bold text-on-surface mb-2">Últimos fallos de envío</h3>
                <?php if (!$fallos_correo): ?>
                    <p class="text-sm text-on-surface-variant">No hay fallos registrados.</p>
                <?php else: ?>
                    <ul class="divide-y divide-surface-variant border border-surface-variant rounded-lg">
                    <?php foreach ($fallos_correo as $f): [$titulo, $que_hacer, $cambiar] = correo_explicar_error($f['detalle']); ?>
                        <li class="px-4 py-3 text-sm">
                            <div class="flex flex-wrap justify-between gap-2">
                                <span class="font-bold text-on-surface"><?php echo htmlspecialchars($titulo); ?></span>
                                <span class="text-xs text-on-surface-variant"><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($f['hora']))); ?> · <?php echo htmlspecialchars($f['destino']); ?></span>
                            </div>
                            <p class="text-xs mt-1 <?php echo $cambiar ? 'text-error font-bold' : 'text-on-surface-variant'; ?>"><?php echo $cambiar ? 'Este sí se arregla con una contraseña de aplicación nueva.' : 'Cambiar la clave no lo arregla.'; ?></p>
                            <p class="text-xs text-on-surface-variant mt-1 break-all"><?php echo htmlspecialchars($f['detalle']); ?></p>
                        </li>
                    <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
    var CSRF_TOKEN_JS = <?php echo json_encode(csrf_token()); ?>;

    function cambiarTab(nombre) {
        document.querySelectorAll('.tab-panel').forEach(function(p) { p.classList.add('hidden'); });
        document.querySelectorAll('.tab-btn').forEach(function(b) { b.classList.remove('border-primary', 'text-on-surface'); b.classList.add('border-transparent', 'text-on-surface-variant'); });
        document.getElementById('tab-' + nombre).classList.remove('hidden');
        var btn = document.getElementById('tabBtn-' + nombre);
        btn.classList.remove('border-transparent', 'text-on-surface-variant');
        btn.classList.add('border-primary', 'text-on-surface');
    }
    if (location.hash === '#correo' && document.getElementById('tab-correo')) { cambiarTab('correo'); }

    // --- Sesiones activas en tiempo real: se refresca sola cada 10s ---
    function actualizarSesionesActivas() {
        fetch('ajax_panel.php?accion=mis_sesiones').then(r => r.json()).then(d => {
            if (d.error) return;
            var cont = document.getElementById('sesionesActivasList');
            if (d.sesiones.length === 0) {
                cont.innerHTML = '<p class="text-sm text-on-surface-variant">No hay sesiones activas.</p>';
                return;
            }
            cont.innerHTML = d.sesiones.map(function(s) {
                var etiqueta = s.es_actual ? '<span class="bg-tertiary-container text-on-tertiary-container px-1.5 py-0.5 rounded-full text-[11px]">Esta sesión</span>' : '';
                var boton = s.es_actual ? '' : '<form method="POST" action="' + micelUrl('cerrar_sesion_remota.php') + '" style="display:inline">'
                    + '<input type="hidden" name="cerrar_sesion_id" value="' + esc(s.id) + '">'
                    + '<input type="hidden" name="volver" value="configuracion.php">'
                    + '<input type="hidden" name="csrf_token" value="' + CSRF_TOKEN_JS + '">'
                    + '<button type="submit" class="bg-transparent border-0 px-1 py-1 -my-1 rounded cursor-pointer text-xs font-bold text-error hover:underline flex-shrink-0">Cerrar</button>'
                    + '</form>';
                return '<div class="flex items-center justify-between gap-3 py-2.5">'
                    + '<div class="text-xs"><div class="font-bold text-on-surface flex items-center gap-1">' + esc(s.ip) + ' ' + etiqueta + '</div>'
                    + '<div class="text-on-surface-variant truncate max-w-[220px]">' + esc(s.dispositivo) + '</div>'
                    + '<div class="text-on-surface-variant">Desde ' + esc(s.fecha) + '</div></div>' + boton + '</div>';
            }).join('');
        }).catch(function(){});
    }
    setInterval(actualizarSesionesActivas, 10000);
    </script>

<?php require_once "layout_bottom.php"; ?>
