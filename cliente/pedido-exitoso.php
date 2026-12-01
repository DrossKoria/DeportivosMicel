<?php
// cliente/pedido-exitoso.php
// Pagina EXCLUSIVA de confirmacion de compra -- separada por completo de
// "Personalizacion y Pedidos" (no comparte layout ni secciones con ella).
// Solo se llega aqui justo despues de confirmar un pedido (ver el redirect
// en controlador/crear_pedido.php); si alguien entra sin haber comprado nada
// en este momento, se le manda de vuelta a la tienda.

$ruta_raiz = '../';
$ruta_cliente = '';
require __DIR__ . '/includes/header.php';

$pedido = $_SESSION['pedido_recien_confirmado'] ?? null;
unset($_SESSION['pedido_recien_confirmado']); // de un solo uso: un refresh no debe repetir la pantalla

if (!$pedido) {
    header('Location: ' . $ruta_raiz . 'cliente/inicio.php');
    exit();
}

// El estado real se consulta de nuevo aqui (no se confia solo en lo que
// habia al confirmar), porque si el metodo fue Nequi, el cliente pudo pasar
// por cliente/pago_qr.php y el pago ya puede estar APROBADO o RECHAZADO para
// cuando llega a esta pantalla, no solo PENDIENTE.
$stmt = $conexion->prepare(
    "SELECT pg.ESTADO_PAGO, c.NUMERO_DOC, mp.NOMBRE AS METODO
     FROM pagos pg
     JOIN pedidos pe ON pe.ID = pg.ID_PEDIDO
     LEFT JOIN metodo_pagos mp ON mp.ID = pe.ID_METODO_PAGO
     LEFT JOIN comprobantes c ON c.ID_PAGO = pg.ID
     WHERE pg.ID_PEDIDO = ?"
);
$stmt->bind_param("i", $pedido['id']);
$stmt->execute();
$estado_actual = $stmt->get_result()->fetch_assoc();
$estado_pago = $estado_actual['ESTADO_PAGO'] ?? 'PENDIENTE';
$numero_doc = $estado_actual['NUMERO_DOC'] ?? null;
require_once __DIR__ . '/../modelo/pasarelas/FabricaPasarelas.php';
$contra_entrega = FabricaPasarelas::esContraEntrega((string)($estado_actual['METODO'] ?? ''));
?>

<main class="flex-grow bg-surface flex items-center justify-center px-4 py-16">
    <div class="max-w-lg w-full bg-white border border-outline-variant rounded-2xl p-8 md:p-10 text-center shadow-lg">
    <?php if ($estado_pago === 'APROBADO'): ?>
        <div class="w-20 h-20 rounded-full bg-tertiary-container text-on-tertiary-container flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-5xl" data-icon="check_circle">check_circle</span>
        </div>
        <h1 class="text-3xl font-bold text-on-surface mb-2">¡Pago exitoso!</h1>
        <p class="text-on-surface-variant mb-8">
            Tu pedido <strong>#<?php echo (int)$pedido['id']; ?></strong> quedó confirmado por
            <strong>$<?php echo number_format((float)$pedido['total'], 0, ',', '.'); ?></strong>.
            <?php if ($numero_doc): ?>Te enviamos la factura (<?php echo htmlspecialchars($numero_doc); ?>) a tu correo.<?php endif; ?>
        </p>
        <div class="flex flex-col gap-3">
            <a href="<?php echo $ruta_cliente; ?>rastreo.php?guia=<?php echo urlencode($pedido['numero_guia']); ?>"
               class="w-full py-3 bg-primary text-on-primary rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors flex items-center justify-center gap-2">
                <span class="material-symbols-outlined text-lg" data-icon="local_shipping">local_shipping</span>
                Rastrear mi pedido
            </a>
            <a href="<?php echo $ruta_cliente; ?>ver_factura.php?pedido=<?php echo (int)$pedido['id']; ?>" target="_blank"
               class="w-full py-3 border border-outline-variant text-on-surface rounded-lg font-bold text-sm hover:bg-surface-container-high transition-colors flex items-center justify-center gap-2">
                <span class="material-symbols-outlined text-lg" data-icon="description">description</span>
                Ver factura
            </a>
            <a href="catalogo.php" class="w-full py-3 text-primary font-bold text-sm hover:underline flex items-center justify-center">
                Seguir comprando
            </a>
        </div>

    <?php elseif ($estado_pago === 'RECHAZADO'): ?>
        <div class="w-20 h-20 rounded-full bg-error-container text-on-error-container flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-5xl" data-icon="cancel">cancel</span>
        </div>
        <h1 class="text-3xl font-bold text-on-surface mb-2">Pago no exitoso</h1>
        <p class="text-on-surface-variant mb-8">
            El pago de tu pedido <strong>#<?php echo (int)$pedido['id']; ?></strong> no pudo confirmarse.
            Los productos ya volvieron a estar disponibles en la tienda. Si crees que esto es un error,
            contáctanos por WhatsApp.
        </p>
        <div class="flex flex-col gap-3">
            <a href="pedidos.php" class="w-full py-3 bg-primary text-on-primary rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors">
                Intentar de nuevo
            </a>
            <a href="catalogo.php" class="w-full py-3 text-primary font-bold text-sm hover:underline flex items-center justify-center">
                Seguir comprando
            </a>
        </div>

    <?php else: /* PENDIENTE */ ?>
        <div class="w-20 h-20 rounded-full bg-secondary-container text-on-secondary-container flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-5xl" data-icon="hourglass_top">hourglass_top</span>
        </div>
        <h1 class="text-3xl font-bold text-on-surface mb-2">¡Pedido creado!</h1>
        <p class="text-on-surface-variant mb-8">
            Tu pedido <strong>#<?php echo (int)$pedido['id']; ?></strong> por
            <strong>$<?php echo number_format((float)$pedido['total'], 0, ',', '.'); ?></strong>
            <?php if ($contra_entrega): ?>
            quedó registrado. Pagas <strong>en efectivo cuando lo recibas</strong>: te avisaremos por correo
            cuando salga hacia tu dirección, y la factura te llega cuando se confirme el pago.
            <?php else: ?>
            quedó registrado con el pago <strong>pendiente de confirmación</strong>. Normalmente esto tarda
            menos de 15 minutos; te avisaremos por correo apenas se confirme (ahí llegará también tu
            factura). Si no se confirma en 5 días, el pedido se cancela solo y no se cobra nada.
            <?php endif; ?>
        </p>
        <div class="flex flex-col gap-3">
            <a href="<?php echo $ruta_cliente; ?>rastreo.php?guia=<?php echo urlencode($pedido['numero_guia']); ?>"
               class="w-full py-3 bg-primary text-on-primary rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors flex items-center justify-center gap-2">
                <span class="material-symbols-outlined text-lg" data-icon="local_shipping">local_shipping</span>
                Rastrear mi pedido
            </a>
            <a href="<?php echo $ruta_cliente; ?>pagos.php" target="_blank"
               class="w-full py-3 border border-outline-variant text-on-surface rounded-lg font-bold text-sm hover:bg-surface-container-high transition-colors flex items-center justify-center gap-2">
                <span class="material-symbols-outlined text-lg" data-icon="payments">payments</span>
                Ver estado de mi pago
            </a>
            <a href="catalogo.php" class="w-full py-3 text-primary font-bold text-sm hover:underline flex items-center justify-center">
                Seguir comprando
            </a>
        </div>
    <?php endif; ?>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
