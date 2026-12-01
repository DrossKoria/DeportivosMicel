<?php
// cliente/pqrs.php -- Canal de Peticiones, Quejas, Reclamos y Sugerencias (ver modelo/pqrs.php).
// Radicar una solicitud (con o sin cuenta), consultar su estado por radicado + correo, y ver
// "Mis solicitudes" si hay sesion. Se procesa ANTES de imprimir HTML para poder redirigir
// (Post/Redirect/Get): recargar la pagina no vuelve a radicar.
require_once __DIR__ . '/../config/seguridad.php';
require_once __DIR__ . '/../modelo/conexion.php';
require_once __DIR__ . '/../modelo/sesion.php';
require_once __DIR__ . '/../modelo/pqrs.php';

$con_sesion = sesion_cliente_opcional($conexion) && es_cliente();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validar_csrf();
    if (!empty($_POST['btnradicar'])) {
        [$error, $pqrs] = pqrs_crear($conexion, $_POST, $con_sesion ? (int)$_SESSION['usuario_id'] : null);
        if ($error !== null) {
            $_SESSION['pqrs_error'] = $error;
            $_SESSION['pqrs_form'] = array_intersect_key($_POST, array_flip(['nombre', 'correo', 'telefono', 'tipo', 'id_pedido', 'mensaje']));
        } else {
            $_SESSION['pqrs_creada'] = $pqrs;
        }
    } elseif (!empty($_POST['btnconsultar'])) {
        $correo = val_limpiar($_POST['correo_consulta'] ?? '');
        try {
            $encontrada = pqrs_buscar($conexion, (string)($_POST['radicado'] ?? ''), $correo);
            $_SESSION['pqrs_consulta'] = $encontrada ?: 'No encontramos una solicitud con ese radicado y ese correo. Revisa que estén escritos igual que en el correo de confirmación.';
        } catch (mysqli_sql_exception $e) {
            $_SESSION['pqrs_consulta'] = PQRS_MSG_SIN_TABLA;
        }
    }
    header('Location: pqrs.php' . (!empty($_POST['btnconsultar']) ? '#consultar' : ''));
    exit();
}

$creada = $_SESSION['pqrs_creada'] ?? null;
$error = $_SESSION['pqrs_error'] ?? null;
$form = $_SESSION['pqrs_form'] ?? [];
$consulta = $_SESSION['pqrs_consulta'] ?? null;
unset($_SESSION['pqrs_creada'], $_SESSION['pqrs_error'], $_SESSION['pqrs_form'], $_SESSION['pqrs_consulta']);

$mis_pqrs = [];
if ($con_sesion) {
    try {
        $sql = $conexion->prepare('SELECT RADICADO, TIPO, ID_PEDIDO, ESTADO, RESPUESTA, CREADO_EN FROM pqrs WHERE ID_USUARIO = ? ORDER BY ID DESC LIMIT 20');
        $sql->bind_param('i', $_SESSION['usuario_id']);
        $sql->execute();
        $mis_pqrs = $sql->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $e) {
        $mis_pqrs = []; // tabla aun no creada: el formulario mostrara el aviso al radicar
    }
    $form += ['nombre' => $_SESSION['nombre'] ?? '', 'correo' => $_SESSION['correo'] ?? ''];
    // Desde el detalle de una compra (?tipo=Retracto&pedido=N) el formulario llega ya con el tipo y el pedido.
    $form += ['tipo' => (string)($_GET['tipo'] ?? ''), 'id_pedido' => (string)(int)($_GET['pedido'] ?? 0) ?: ''];
}

$page_title = 'PQRS';
$active_page = 'soporte';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../modelo/fecha.php';

$v = fn($k) => htmlspecialchars((string)($form[$k] ?? ''));
$badge = ['Recibida' => 'bg-secondary-container text-on-secondary-container', 'En trámite' => 'bg-primary-container text-on-primary-container', 'Resuelta' => 'bg-tertiary-container text-on-tertiary-container'];
$campo = 'w-full px-4 py-2.5 bg-white border border-outline-variant rounded-lg text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary';
?>

<section class="max-w-5xl mx-auto px-4 md:px-8 pt-12 pb-6 text-center">
    <h1 class="text-3xl md:text-4xl font-extrabold text-primary tracking-tight mb-3">Peticiones, quejas, reclamos y sugerencias</h1>
    <p class="text-on-surface-variant max-w-2xl mx-auto">Garantías, retractos, reclamos o solicitudes sobre tus datos personales. Al enviarla recibes un número de radicado con fecha y hora para hacer seguimiento.</p>
</section>

<section class="max-w-5xl mx-auto px-4 md:px-8 pb-16 flex flex-col gap-8">
    <?php if ($creada): ?>
        <div class="bg-tertiary-container text-on-tertiary-container rounded-xl p-5 flex gap-3 items-start" role="status">
            <span class="material-symbols-outlined">check_circle</span>
            <div>
                <p class="font-bold">Recibimos tu solicitud. Radicado: <span class="font-extrabold"><?php echo htmlspecialchars($creada['radicado']); ?></span></p>
                <p class="text-sm">Fecha y hora: <?php echo formatear_fecha($creada['creado_en']); ?> · Tipo: <?php echo htmlspecialchars($creada['tipo']); ?>.
                    Te responderemos en máximo <?php echo pqrs_dias_respuesta($creada['tipo']); ?> días hábiles. Guarda el radicado: con él y tu correo puedes consultar el estado aquí mismo.</p>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">
        <!-- Radicar -->
        <form method="POST" class="lg:col-span-3 bg-surface-container-lowest border border-outline-variant rounded-xl p-6 flex flex-col gap-4"><?php echo csrf_campo(); ?>
            <h2 class="text-xl font-bold text-on-surface">Radicar una solicitud</h2>
            <?php if ($error): ?>
                <div class="bg-error-container text-on-error-container rounded-lg px-4 py-3 text-sm" role="alert"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Nombre completo</label>
                    <input type="text" name="nombre" value="<?php echo $v('nombre'); ?>" required maxlength="100" autocomplete="name" class="<?php echo $campo; ?>" data-regla="nombre-persona">
                </div>
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Correo</label>
                    <input type="email" name="correo" value="<?php echo $v('correo'); ?>" required maxlength="100" autocomplete="email" class="<?php echo $campo; ?>" data-regla="correo">
                </div>
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Tipo de solicitud</label>
                    <select name="tipo" required class="<?php echo $campo; ?>" data-etiqueta="El tipo de solicitud">
                        <option value="">Selecciona...</option>
                        <?php foreach (PQRS_TIPOS as $t): ?>
                            <option value="<?php echo htmlspecialchars($t); ?>" <?php echo ($form['tipo'] ?? '') === $t ? 'selected' : ''; ?>><?php echo htmlspecialchars($t); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">N.º de pedido (si aplica)</label>
                    <input type="number" name="id_pedido" value="<?php echo $v('id_pedido'); ?>" min="1" max="999999999" step="1" inputmode="numeric" placeholder="Ej. 62" class="<?php echo $campo; ?>" data-regla="entero" data-etiqueta="El número de pedido">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Teléfono (opcional)</label>
                    <input type="text" name="telefono" value="<?php echo $v('telefono'); ?>" maxlength="20" inputmode="tel" autocomplete="tel" class="<?php echo $campo; ?>" data-regla="telefono">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Mensaje</label>
                <textarea name="mensaje" rows="5" required maxlength="2000" placeholder="Cuéntanos qué pasó y qué solicitas. Para garantías, describe la falla; para retractos, el producto que devuelves."
                          class="<?php echo $campo; ?>" data-regla="texto" data-etiqueta="El mensaje" data-min-texto="10" data-letras="5"><?php echo $v('mensaje'); ?></textarea>
            </div>
            <p class="text-xs text-on-surface-variant max-w-prose">Usamos estos datos solo para atender tu solicitud, según la <a href="privacidad.php" class="text-primary font-bold hover:underline">Política de Tratamiento de Datos</a>. Respondemos en máximo <?php echo LEGAL_DIAS_RECLAMO; ?> días hábiles (<?php echo LEGAL_DIAS_CONSULTA_DATOS; ?> si es una consulta sobre tus datos).</p>
            <button type="submit" name="btnradicar" value="1" class="self-start bg-primary text-on-primary px-6 py-3 rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors flex items-center gap-2">
                <span class="material-symbols-outlined text-lg">send</span> Radicar solicitud
            </button>
        </form>

        <!-- Consultar -->
        <div id="consultar" class="lg:col-span-2 flex flex-col gap-4">
            <form method="POST" class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6 flex flex-col gap-4"><?php echo csrf_campo(); ?>
                <h2 class="text-xl font-bold text-on-surface">Consultar estado</h2>
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Radicado</label>
                    <input type="text" name="radicado" required maxlength="20" placeholder="PQRS-2026-00001" autocomplete="off" class="<?php echo $campo; ?> uppercase" data-etiqueta="El radicado">
                </div>
                <div>
                    <label class="block text-xs font-bold text-on-surface-variant uppercase tracking-wider mb-1">Correo con el que la radicaste</label>
                    <input type="email" name="correo_consulta" required maxlength="100" class="<?php echo $campo; ?>" data-regla="correo">
                </div>
                <button type="submit" name="btnconsultar" value="1" class="bg-surface-container-high text-on-surface px-6 py-3 rounded-lg font-bold text-sm hover:bg-surface-container-highest transition-colors">Consultar</button>
            </form>

            <?php if (is_string($consulta)): ?>
                <div class="bg-secondary-container text-on-secondary-container rounded-xl p-4 text-sm" role="alert"><?php echo htmlspecialchars($consulta); ?></div>
            <?php elseif (is_array($consulta)): ?>
                <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-5 text-sm flex flex-col gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-on-surface"><?php echo htmlspecialchars($consulta['RADICADO']); ?></span>
                        <span class="<?php echo $badge[$consulta['ESTADO']] ?? ''; ?> text-xs font-bold px-2.5 py-1 rounded-full"><?php echo htmlspecialchars($consulta['ESTADO']); ?></span>
                    </div>
                    <p class="text-on-surface-variant"><?php echo htmlspecialchars($consulta['TIPO']); ?> · radicada el <?php echo formatear_fecha($consulta['CREADO_EN']); ?></p>
                    <p class="text-on-surface whitespace-pre-line"><?php echo htmlspecialchars($consulta['MENSAJE']); ?></p>
                    <?php if ($consulta['RESPUESTA']): ?>
                        <div class="bg-surface-container-low rounded-lg p-3"><p class="font-bold text-on-surface mb-1">Respuesta</p><p class="text-on-surface whitespace-pre-line"><?php echo htmlspecialchars($consulta['RESPUESTA']); ?></p></div>
                    <?php else: ?>
                        <p class="text-on-surface-variant">Aún no hay respuesta. Te avisaremos por correo.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($con_sesion && $mis_pqrs): ?>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-xl overflow-hidden">
            <h2 class="px-6 py-4 border-b border-outline-variant font-bold text-lg text-on-surface">Mis solicitudes</h2>
            <div class="divide-y divide-outline-variant">
                <?php foreach ($mis_pqrs as $m): ?>
                    <div class="px-6 py-4 text-sm flex flex-col gap-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-on-surface"><?php echo htmlspecialchars($m['RADICADO']); ?> · <?php echo htmlspecialchars($m['TIPO']); ?><?php echo $m['ID_PEDIDO'] ? ' · Pedido #' . (int)$m['ID_PEDIDO'] : ''; ?></span>
                            <span class="<?php echo $badge[$m['ESTADO']] ?? ''; ?> text-xs font-bold px-2.5 py-1 rounded-full"><?php echo htmlspecialchars($m['ESTADO']); ?></span>
                        </div>
                        <span class="text-on-surface-variant text-xs">Radicada el <?php echo formatear_fecha($m['CREADO_EN']); ?></span>
                        <?php if ($m['RESPUESTA']): ?><p class="text-on-surface whitespace-pre-line mt-1"><span class="font-bold">Respuesta:</span> <?php echo htmlspecialchars($m['RESPUESTA']); ?></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
