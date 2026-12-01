<?php
// cliente/pago_qr.php
// Pantalla de pago: se llega aqui justo despues de confirmar un pedido cuyo
// metodo se cobra por pasarela (Nequi, Daviplata, PSE, Bre-B). QUE se muestra lo decide la
// pasarela activa (FabricaPasarelas::activa(), segun PASARELA_ACTIVA del .env):
//   - wompi    -> el widget de pago de Wompi (checkout alojado; la tienda nunca ve datos de tarjeta)
//   - simulada -> un QR de demostracion (solo APP_ENV=local)
// Esta pagina NUNCA cambia el estado del pago: solo lo consulta (sondeo a
// ajax_estado_pago.php). El unico que lo cambia es el webhook firmado de la pasarela.

// Todas las validaciones (sesion, dueño del pedido, metodo, estado) se hacen
// ANTES de incluir header.php -- header.php ya imprime HTML, y una
// redireccion despues de eso llega demasiado tarde.
require_once __DIR__ . '/../config/seguridad.php';
require_once __DIR__ . '/../modelo/conexion.php';
require_once __DIR__ . '/../modelo/sesion.php';
require_once __DIR__ . '/../modelo/pasarelas/FabricaPasarelas.php';

if (!sesion_cliente_opcional($conexion)) {
    header('Location: ../login.php');
    exit();
}

$id_pedido = (int)($_GET['pedido'] ?? 0);
if ($id_pedido <= 0) {
    header('Location: inicio.php');
    exit();
}

// El pedido debe ser del cliente logueado y pagarse por pasarela.
$stmt = $conexion->prepare(
    "SELECT pe.ID, pe.TOTAL, pg.ESTADO_PAGO, pg.REFERENCIA_EXTERNA, mp.NOMBRE AS METODO
     FROM pedidos pe
     JOIN pagos pg ON pg.ID_PEDIDO = pe.ID
     JOIN metodo_pagos mp ON pe.ID_METODO_PAGO = mp.ID
     WHERE pe.ID = ? AND pe.ID_USUARIO = ?"
);
$stmt->bind_param("ii", $id_pedido, $_SESSION['usuario_id']);
$stmt->execute();
$pedido = $stmt->get_result()->fetch_assoc();

if (!$pedido || !FabricaPasarelas::metodoUsaPasarela($pedido['METODO'])) {
    header('Location: inicio.php');
    exit();
}

// Si el webhook ya confirmo (aprobado o rechazado), no tiene sentido seguir
// mostrando el pago: se va directo a la pantalla final.
if ($pedido['ESTADO_PAGO'] !== 'PENDIENTE') {
    header('Location: pedido-exitoso.php?pedido=' . $id_pedido);
    exit();
}

// La pasarela activa inicia el cobro con el monto y la referencia del SERVIDOR.
$error_pasarela = null;
$inicio = ['html' => ''];
try {
    $inicio = FabricaPasarelas::activa()->iniciarPago([
        'id_pedido'      => (int)$pedido['ID'],
        'metodo'         => $pedido['METODO'],
        'referencia'     => $pedido['REFERENCIA_EXTERNA'],
        'total'          => (float)$pedido['TOTAL'],
        'cliente_nombre' => $_SESSION['nombre'] ?? '',
        'cliente_email'  => $_SESSION['correo'] ?? '',
    ]);
    if (isset($inicio['redirect'])) {
        header('Location: ' . $inicio['redirect']);
        exit();
    }
} catch (Throwable $e) {
    error_log('[pago] no se pudo iniciar el pago del pedido ' . $id_pedido . ': ' . $e->getMessage());
    $error_pasarela = 'No pudimos iniciar el pago en este momento. Intenta de nuevo en unos minutos o contáctanos por WhatsApp.';
}

// Solo ahora, con todas las validaciones ya pasadas, se incluye el layout (que si imprime HTML).
$ruta_raiz = '../';
$ruta_cliente = '';
require __DIR__ . '/includes/header.php';
?>

<main class="flex-grow bg-surface flex items-center justify-center px-4 py-12">
    <div class="max-w-md w-full bg-white border border-outline-variant rounded-2xl p-6 md:p-8 text-center shadow-lg">
        <p class="text-xs font-bold uppercase tracking-widest text-primary mb-1">Pedido #<?php echo (int)$pedido['ID']; ?></p>

        <?php if ($error_pasarela): ?>
            <h1 class="text-2xl font-bold text-on-surface mb-2">Pago no disponible</h1>
            <p class="text-on-surface-variant text-sm mb-6"><?php echo htmlspecialchars($error_pasarela); ?></p>
        <?php else: ?>
            <?php echo $inicio['html']; /* HTML generado por la pasarela, con datos ya escapados */ ?>

            <div id="estadoEspera" class="flex items-center justify-center gap-2 text-sm text-on-surface-variant mt-6 mb-4">
                <span class="inline-block w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                Esperando confirmación del pago...
            </div>
        <?php endif; ?>

        <a href="<?php echo $ruta_cliente; ?>pedidos.php" class="text-primary text-sm font-bold hover:underline">
            Volver a mis pedidos
        </a>
    </div>
</main>

<script>
    var ID_PEDIDO_QR = <?php echo (int)$pedido['ID']; ?>;
    var RUTA_RAIZ_QR = <?php echo json_encode($ruta_raiz); ?>;

    function irAPantallaFinal() {
        window.location.href = micelUrl('pedido-exitoso.php?pedido=' + ID_PEDIDO_QR);
    }

    // Cada 3 segundos se pregunta al servidor (solo lectura) si el webhook de la
    // pasarela ya cambio el estado del pago; en cuanto deja de ser PENDIENTE, se redirige.
    var intervalo = setInterval(function () {
        fetch(RUTA_RAIZ_QR + 'ajax_estado_pago.php?pedido=' + ID_PEDIDO_QR)
            .then(function (r) { return r.json(); })
            .then(function (d) {
                // La sesion vencio por inactividad (15 min): se deja de preguntar y se avisa, en vez
                // de quedarse en "esperando" para siempre. El pago igual se procesa en el servidor.
                if (d.error === 'sesion_invalida') {
                    clearInterval(intervalo);
                    var aviso = document.getElementById('estadoEspera');
                    if (aviso) {
                        aviso.innerHTML = 'Tu sesión se cerró por inactividad. <a class="text-primary font-bold underline" href="'
                            + RUTA_RAIZ_QR + 'login.php">Inicia sesión</a> para ver el resultado de tu pago en "Mis pagos".';
                    }
                    return;
                }
                if (d.estado && d.estado !== 'PENDIENTE') {
                    clearInterval(intervalo);
                    var e = document.getElementById('estadoEspera');
                    if (e) { e.innerHTML = '<span class="font-bold">¡Listo! Redirigiendo...</span>'; }
                    setTimeout(irAPantallaFinal, 900);
                }
            })
            .catch(function () { /* si falla una consulta, se reintenta en el siguiente ciclo */ });
    }, 3000);
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
