<?php
$page_title = "Mi perfil";
$active_page = "perfil";
// Esta pagina SI exige sesion (a diferencia de inicio/catalogo/producto, que
// ahora son publicas). Tiene que ir ANTES del include: header.php ya imprime
// HTML, asi que una redireccion despues de incluirlo llega demasiado tarde.
$requiere_sesion = true;
require_once __DIR__ . "/includes/header.php";

$stmt = $conexion->prepare(
    "SELECT u.NOMBRE, u.DOCUMENTO, u.TIPO_DOC, u.CORREO, u.CIUDAD, u.TELEFONO, r.NOMBRE_ROL
     FROM usuarios u JOIN roles r ON r.ID = u.ID_ROL
     WHERE u.ID = ?"
);
$stmt->bind_param("i", $_SESSION['usuario_id']);
$stmt->execute();
$cuenta = $stmt->get_result()->fetch_assoc();
?>

<section class="max-w-3xl mx-auto px-4 md:px-8 py-16">
    <div class="flex items-center gap-4 mb-10">
        <div class="w-16 h-16 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-bold text-2xl flex-shrink-0">
            <?php echo htmlspecialchars(mb_strtoupper(mb_substr($cuenta['NOMBRE'] ?? '?', 0, 1))); ?>
        </div>
        <div>
            <h1 class="text-2xl font-bold text-on-surface"><?php echo htmlspecialchars($cuenta['NOMBRE'] ?? ''); ?></h1>
            <p class="text-on-surface-variant text-sm"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $cuenta['NOMBRE_ROL'] ?? ''))); ?></p>
        </div>
    </div>

    <div class="bg-surface-container-lowest border border-outline-variant rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-outline-variant flex justify-between items-center">
            <h2 class="font-bold text-on-surface">Información de la cuenta</h2>
            <a href="configuracion.php" class="inline-block py-1 -my-1 text-primary text-sm font-bold hover:underline">Editar</a>
        </div>
        <dl class="divide-y divide-outline-variant">
            <div class="px-6 py-4 flex justify-between gap-4">
                <dt class="text-sm text-on-surface-variant">Correo</dt>
                <dd class="text-sm font-medium text-on-surface text-right"><?php echo htmlspecialchars($cuenta['CORREO'] ?? ''); ?></dd>
            </div>
            <div class="px-6 py-4 flex justify-between gap-4">
                <dt class="text-sm text-on-surface-variant">Documento</dt>
                <dd class="text-sm font-medium text-on-surface text-right"><?php echo htmlspecialchars(($cuenta['TIPO_DOC'] ?? '') . ' ' . ($cuenta['DOCUMENTO'] ?? '')); ?></dd>
            </div>
            <div class="px-6 py-4 flex justify-between gap-4">
                <dt class="text-sm text-on-surface-variant">Teléfono</dt>
                <dd class="text-sm font-medium text-on-surface text-right"><?php echo htmlspecialchars($cuenta['TELEFONO'] ?: 'Sin registrar'); ?></dd>
            </div>
            <div class="px-6 py-4 flex justify-between gap-4">
                <dt class="text-sm text-on-surface-variant">Ciudad</dt>
                <dd class="text-sm font-medium text-on-surface text-right"><?php echo htmlspecialchars($cuenta['CIUDAD'] ?: 'Sin registrar'); ?></dd>
            </div>
        </dl>
    </div>

    <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="mis-pedidos.php" class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 text-center hover:border-primary transition-colors">
            <span class="material-symbols-outlined text-primary text-2xl block mb-1" data-icon="dashboard_customize">dashboard_customize</span>
            <span class="text-sm font-bold text-on-surface">Mis compras</span>
        </a>
        <a href="../rastreo.php" class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 text-center hover:border-primary transition-colors">
            <span class="material-symbols-outlined text-primary text-2xl block mb-1" data-icon="local_shipping">local_shipping</span>
            <span class="text-sm font-bold text-on-surface">Rastreo</span>
        </a>
        <a href="../pagos.php" class="bg-surface-container-lowest border border-outline-variant rounded-xl p-4 text-center hover:border-primary transition-colors">
            <span class="material-symbols-outlined text-primary text-2xl block mb-1" data-icon="payments">payments</span>
            <span class="text-sm font-bold text-on-surface">Mis pagos</span>
        </a>
    </div>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
