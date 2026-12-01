<?php
$page_title = "Soporte";
$active_page = "soporte";
require_once __DIR__ . "/includes/header.php";
require_once __DIR__ . "/../modelo/contacto.php"; // telefono, correo y redes de la tienda

$faqs = [
    [
        '¿Cómo rastreo mi pedido?',
        'Ingresa a "Rastreo" en el menú y escribe el número de guía que recibiste al confirmar tu compra. Ahí verás cada etapa: preparación, despacho, en ruta y entregado.'
    ],
    [
        '¿Cuánto tarda el envío?',
        'Los tiempos dependen de la ciudad de destino. En general, calcula entre 2 y 5 días hábiles desde que el pedido pasa a "Despacho".'
    ],
    [
        '¿Puedo personalizar cualquier producto?',
        'Solo los productos marcados como "Personalizable" en el catálogo admiten estampado. Puedes elegirlo al momento de agregar el artículo a tu pedido.'
    ],
    [
        '¿Cómo consulto mis pagos y comprobantes?',
        'En la sección "Mis pagos" encuentras el historial de tus transacciones junto con el comprobante de cada compra aprobada.'
    ],
    [
        '¿Qué hago si mi producto llegó dañado o falla?',
        'Tiene garantía legal (si el producto no indica otro término, es de un año desde la entrega). Radica una PQRS de tipo "Garantía" con fotos del producto y del empaque y te diremos si lo reparamos, lo cambiamos o te devolvemos el dinero.'
    ],
    [
        '¿Puedo devolver un producto si me arrepentí?',
        'Sí: tienes 5 días hábiles desde la entrega para ejercer el derecho de retracto, con el producto sin usar y con etiquetas. No aplica a productos personalizados (con estampado elegido por ti). Pídelo por PQRS de tipo "Retracto"; te devolvemos el dinero en máximo 15 días calendario.'
    ],
];
?>

<section class="max-w-5xl mx-auto px-4 md:px-8 py-16 text-center">
    <h1 class="text-4xl md:text-5xl font-extrabold text-primary tracking-tighter mb-4">Centro de Soporte</h1>
    <p class="text-lg text-on-surface-variant max-w-2xl mx-auto">
        ¿Tienes dudas sobre tu pedido, un pago o una personalización? Aquí encuentras respuesta rápida.
    </p>
</section>

<section class="max-w-5xl mx-auto px-4 md:px-8 pb-20 grid grid-cols-1 md:grid-cols-2 gap-8">
    <!-- Contacto directo -->
    <div class="flex flex-col gap-4">
        <div class="bg-surface-container-lowest rounded-xl border border-outline-variant p-6 hover:border-primary transition-colors">
            <h2 class="text-xl font-bold text-primary mb-2 flex items-center gap-2">
                <span class="material-symbols-outlined" data-icon="support_agent">support_agent</span>
                Contacto directo
            </h2>
            <p class="text-on-surface-variant mb-6">Escríbenos y nuestro equipo te responde a la brevedad.</p>
            <?php if (legal_whatsapp_url()): ?>
            <a href="<?php echo htmlspecialchars(legal_whatsapp_url()); ?>" target="_blank" rel="noopener"
               class="boton-whatsapp w-full font-bold py-4 px-6 rounded-lg transition-colors flex items-center justify-center gap-3 shadow-md">
                <?php echo logo_marca_html('WhatsApp', $ruta_raiz, 'h-6 w-6', 'chat', 'blanco'); ?>
                ESCRIBIR POR WHATSAPP
            </a>
            <?php endif; ?>
            <p class="text-sm text-on-surface-variant mt-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-base" data-icon="mail">mail</span>
                <a class="inline-block py-1 hover:text-primary hover:underline" href="mailto:<?php echo htmlspecialchars(LEGAL_CORREO); ?>"><?php echo htmlspecialchars(LEGAL_CORREO); ?></a>
            </p>
        </div>
        <a href="pqrs.php" class="bg-surface-container-lowest rounded-xl border border-outline-variant p-6 hover:border-primary transition-colors block">
            <h2 class="text-xl font-bold text-primary mb-2 flex items-center gap-2">
                <span class="material-symbols-outlined" data-icon="assignment">assignment</span>
                Peticiones, quejas y reclamos (PQRS)
            </h2>
            <p class="text-on-surface-variant text-sm">Garantías, retractos, reclamos o solicitudes sobre tus datos personales. Recibes un número de radicado para seguir tu caso.</p>
        </a>
        <?php $redes_sociales = array_filter(legal_redes(), fn($r) => $r[0] !== 'WhatsApp'); // WhatsApp ya tiene su boton arriba
        if ($redes_sociales): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <?php foreach ($redes_sociales as [$red, $url, $icono]): ?>
            <a class="bg-surface-container-lowest border border-outline-variant rounded-lg p-4 flex items-center justify-center gap-2 hover:border-primary hover:bg-surface-container-low transition-colors group" href="<?php echo htmlspecialchars($url); ?>" target="_blank" rel="noopener">
                <?php echo logo_marca_html($red, $ruta_raiz, 'h-6 w-6', $icono); ?>
                <span class="font-bold text-sm text-on-surface"><?php echo $red; ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- FAQ -->
    <div class="bg-surface-container-lowest rounded-xl border border-outline-variant p-6">
        <h2 class="text-xl font-bold text-primary mb-6 flex items-center gap-2">
            <span class="material-symbols-outlined" data-icon="help_center">help_center</span>
            Preguntas frecuentes
        </h2>
        <div class="divide-y divide-outline-variant border-y border-outline-variant">
            <?php foreach ($faqs as $f): ?>
                <div>
                    <button type="button" aria-expanded="false" class="w-full text-left py-4 px-1 flex justify-between items-center gap-4 rounded hover:text-primary focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary transition-colors"
                            onclick="var abierto = this.nextElementSibling.classList.toggle('hidden') === false; this.setAttribute('aria-expanded', String(abierto)); this.querySelector('.icon-chevron').classList.toggle('rotate-180')">
                        <span class="font-bold text-sm text-on-surface"><?php echo htmlspecialchars($f[0]); ?></span>
                        <span class="material-symbols-outlined text-on-surface-variant icon-chevron transition-transform duration-200 flex-shrink-0" data-icon="expand_more">expand_more</span>
                    </button>
                    <div class="pb-4 px-1 text-on-surface-variant text-sm leading-relaxed max-w-prose hidden">
                        <?php echo htmlspecialchars($f[1]); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
