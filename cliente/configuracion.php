<?php
$page_title = "Configuración";
$active_page = "perfil";
// Esta pagina SI exige sesion. Tiene que ir ANTES del include, por la misma
// razon explicada en perfil.php (header.php ya imprime HTML).
$requiere_sesion = true;
require_once __DIR__ . "/includes/header.php";

$mensaje = $_SESSION['tema_guardado'] ?? null; // aviso que deja cliente/tema.php al guardar el tema
unset($_SESSION['tema_guardado']);
$error = null;
$tema_actual = ($_SESSION['tema'] ?? 'claro') === 'oscuro' ? 'oscuro' : 'claro';

require_once __DIR__ . '/../modelo/validaciones.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_datos'])) {
    validar_csrf(); // este formulario no lo exigia: ahora igual que el resto de formularios POST
    $ciudad = val_limpiar($_POST['ciudad'] ?? '');
    $telefono = val_limpiar($_POST['telefono'] ?? '');

    $error = primer_error(validar_ciudad($ciudad), validar_telefono($telefono));
    if ($error === null) {
        $ciudad_bd = $ciudad !== '' ? $ciudad : null;
        $telefono_bd = $telefono !== '' ? $telefono : null;
        $stmt = $conexion->prepare("UPDATE usuarios SET CIUDAD = ?, TELEFONO = ? WHERE ID = ?");
        $stmt->bind_param("ssi", $ciudad_bd, $telefono_bd, $_SESSION['usuario_id']);
        $stmt->execute();
        $mensaje = "Tus datos de contacto se actualizaron correctamente.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_password'])) {
    validar_csrf();
    $error = cambiar_password_usuario($conexion, (string)($_POST['password_actual'] ?? ''),
        (string)($_POST['password_nueva'] ?? ''), (string)($_POST['password_confirmar'] ?? ''));
    if ($error === null) {
        $mensaje = "Tu contraseña se actualizó correctamente. Se cerraron tus demás sesiones abiertas.";
    }
}

$stmt = $conexion->prepare("SELECT NOMBRE, CORREO, CIUDAD, TELEFONO FROM usuarios WHERE ID = ?");
$stmt->bind_param("i", $_SESSION['usuario_id']);
$stmt->execute();
$cuenta = $stmt->get_result()->fetch_assoc();
?>

<section class="max-w-3xl mx-auto px-4 md:px-8 py-16">
    <h1 class="text-2xl font-bold text-on-surface mb-1">Configuración</h1>
    <p class="text-on-surface-variant mb-8">Actualiza tus datos de contacto, la apariencia de la tienda y tu contraseña.</p>

    <?php if ($mensaje): ?>
        <div class="mb-6 p-4 bg-tertiary-container text-on-tertiary-container rounded-lg text-sm font-medium"><?php echo htmlspecialchars($mensaje); ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="mb-6 p-4 bg-error-container text-on-error-container rounded-lg text-sm font-medium"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <!-- Datos de contacto -->
    <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6 mb-8">
        <h2 class="font-bold text-on-surface mb-1">Datos de contacto</h2>
        <p class="text-on-surface-variant text-sm mb-2">Nombre y correo se gestionan con soporte; puedes actualizar ciudad y teléfono aquí.</p>
        <form method="POST" class="mt-4 flex flex-col gap-4"><?php echo csrf_campo(); ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Nombre</label>
                    <input type="text" value="<?php echo htmlspecialchars($cuenta['NOMBRE'] ?? ''); ?>" disabled
                           class="w-full px-4 py-2.5 bg-surface-container border border-outline-variant rounded-lg text-on-surface-variant">
                </div>
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Correo</label>
                    <input type="text" value="<?php echo htmlspecialchars($cuenta['CORREO'] ?? ''); ?>" disabled
                           class="w-full px-4 py-2.5 bg-surface-container border border-outline-variant rounded-lg text-on-surface-variant">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Ciudad</label>
                    <input type="text" name="ciudad" value="<?php echo htmlspecialchars($cuenta['CIUDAD'] ?? ''); ?>"
                           class="w-full px-4 py-2.5 bg-white border border-outline-variant rounded-lg text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" maxlength="100" autocomplete="off" data-regla="ciudad">
                </div>
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Teléfono</label>
                    <input type="text" name="telefono" value="<?php echo htmlspecialchars($cuenta['TELEFONO'] ?? ''); ?>"
                           class="w-full px-4 py-2.5 bg-white border border-outline-variant rounded-lg text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" maxlength="20" inputmode="tel" autocomplete="off" data-regla="telefono">
                </div>
            </div>
            <div>
                <button type="submit" name="guardar_datos" value="1" class="bg-primary text-on-primary px-6 py-2.5 rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors">
                    Guardar datos
                </button>
            </div>
        </form>
    </div>

    <!-- Apariencia: la misma preferencia de tema que tiene el personal en el panel -->
    <div id="apariencia" class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6 mb-8 scroll-mt-24">
        <h2 class="font-bold text-on-surface mb-1">Apariencia</h2>
        <p class="text-on-surface-variant text-sm mb-4">Elige cómo quieres ver la tienda. Se guarda en tu cuenta y se aplica en todas las páginas.</p>
        <form method="POST" action="tema.php" class="flex flex-col gap-4"><?php echo csrf_campo(); ?>
            <fieldset class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <legend class="sr-only">Tema</legend>
                <?php foreach (['claro' => ['light_mode', 'Claro', 'Fondo blanco, ideal con buena luz.'], 'oscuro' => ['dark_mode', 'Oscuro', 'Fondo oscuro, más cómodo de noche.']] as $valor => [$icono, $nombre, $ayuda]): ?>
                <label class="flex items-start gap-3 p-4 border-2 border-outline-variant rounded-lg cursor-pointer hover:border-primary transition-colors has-[:checked]:border-primary has-[:checked]:bg-primary-container/10 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary">
                    <input type="radio" name="tema" value="<?php echo $valor; ?>" <?php echo $tema_actual === $valor ? 'checked' : ''; ?> class="mt-1 text-primary focus:ring-primary">
                    <span>
                        <span class="flex items-center gap-2 font-bold text-on-surface"><span class="material-symbols-outlined text-xl" aria-hidden="true"><?php echo $icono; ?></span><?php echo $nombre; ?></span>
                        <span class="block text-sm text-on-surface-variant mt-0.5"><?php echo $ayuda; ?></span>
                    </span>
                </label>
                <?php endforeach; ?>
            </fieldset>
            <div>
                <button type="submit" class="bg-primary text-on-primary px-6 py-2.5 rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors">
                    Guardar apariencia
                </button>
            </div>
        </form>
    </div>

    <!-- Cambiar contraseña -->
    <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6">
        <h2 class="font-bold text-on-surface mb-1">Cambiar contraseña</h2>
        <p class="text-on-surface-variant text-sm mb-4">Usa entre 8 y 72 caracteres, con al menos una letra y un número.</p>
        <form method="POST" class="flex flex-col gap-4"><?php echo csrf_campo(); ?>
            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Contraseña actual</label>
                <input type="password" name="password_actual" data-etiqueta="La contraseña actual" required
                       class="w-full px-4 py-2.5 bg-white border border-outline-variant rounded-lg text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" maxlength="72" autocomplete="current-password">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Nueva contraseña</label>
                    <input type="password" name="password_nueva" data-etiqueta="La contraseña nueva" required
                           class="w-full px-4 py-2.5 bg-white border border-outline-variant rounded-lg text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" id="pwNueva" minlength="8" maxlength="72" autocomplete="new-password" data-regla="password">
                </div>
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Confirmar nueva contraseña</label>
                    <input type="password" name="password_confirmar" data-etiqueta="La confirmación de la contraseña" required
                           class="w-full px-4 py-2.5 bg-white border border-outline-variant rounded-lg text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" minlength="8" maxlength="72" autocomplete="new-password" data-regla="password-confirmar" data-igual="pwNueva">
                </div>
            </div>
            <div>
                <button type="submit" name="cambiar_password" value="1" class="border-2 border-primary text-primary px-6 py-2.5 rounded-lg font-bold text-sm hover:bg-primary hover:text-on-primary transition-colors">
                    Actualizar contraseña
                </button>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
