<?php
// cliente/terminos.php -- Terminos y Condiciones de compra (Estatuto del Consumidor, Ley 1480 de 2011,
// con las reglas de comercio electronico de la Ley 2439 de 2024). Datos del vendedor en config/legal.php.
$page_title = "Términos y Condiciones";
$active_page = "";
require_once __DIR__ . "/includes/header.php";
require_once __DIR__ . "/../modelo/contacto.php"; // datos del vendedor (config/legal.php) sin textos de relleno
$e = fn($t) => htmlspecialchars($t);
?>
<article class="legal max-w-3xl mx-auto px-4 md:px-8 py-12 text-on-surface">
    <h1 class="text-3xl md:text-4xl font-extrabold tracking-tight mb-2">Términos y Condiciones</h1>
    <p class="text-on-surface-variant mb-8">Versión <?php echo $e(LEGAL_VERSION); ?>, vigentes desde el <?php echo $e(LEGAL_VIGENCIA); ?>. Al crear una cuenta o confirmar un pedido aceptas estas condiciones. Nada de lo aquí escrito limita los derechos que te da el Estatuto del Consumidor (Ley 1480 de 2011).</p>

    <nav class="bg-surface-container-low border border-outline-variant rounded-xl p-4 mb-10 text-sm">
        <p class="font-bold mb-2">Contenido</p>
        <ol class="list-decimal pl-5 space-y-1 text-primary">
            <li><a href="#vendedor" class="hover:underline">Quién vende</a></li>
            <li><a href="#cuenta" class="hover:underline">Tu cuenta</a></li>
            <li><a href="#precios" class="hover:underline">Productos y precios</a></li>
            <li><a href="#personalizados" class="hover:underline">Productos personalizados</a></li>
            <li><a href="#pagos" class="hover:underline">Pagos</a></li>
            <li><a href="#envios" class="hover:underline">Envíos y entrega</a></li>
            <li><a href="#retracto" class="hover:underline">Derecho de retracto</a></li>
            <li><a href="#reversion" class="hover:underline">Reversión del pago</a></li>
            <li><a href="#garantia" class="hover:underline">Garantía</a></li>
            <li><a href="#pqrs" class="hover:underline">Atención al cliente (PQRS)</a></li>
            <li><a href="#resenas" class="hover:underline">Reseñas</a></li>
            <li><a href="#ley" class="hover:underline">Ley aplicable y cambios</a></li>
        </ol>
    </nav>

    <h2 id="vendedor">1. Quién vende</h2>
    <p><?php echo $e(LEGAL_RESPONSABLE); ?><?php echo legal_dato(LEGAL_IDENTIFICACION) !== '' ? ' (' . $e(legal_dato(LEGAL_IDENTIFICACION)) . ')' : ''; ?>, con domicilio en <?php echo $e(legal_dato(LEGAL_DIRECCION)); ?>.
        Correo: <?php echo $e(LEGAL_CORREO); ?> · Teléfono / WhatsApp: <?php echo $e(LEGAL_TELEFONO); ?>.</p>

    <h2 id="cuenta">2. Tu cuenta</h2>
    <ul>
        <li>Para comprar necesitas una cuenta con datos reales. Eres responsable de mantener tu contraseña en secreto.</li>
        <li>Si eres menor de edad (te registras con tarjeta de identidad), tu padre, madre o representante legal debe autorizar el registro y las compras.</li>
        <li>Tus datos se tratan según nuestra <a href="privacidad.php">Política de Tratamiento de Datos</a>.</li>
    </ul>

    <h2 id="precios">3. Productos y precios</h2>
    <ul>
        <li>Los precios están en pesos colombianos e incluyen los impuestos aplicables.</li>
        <li>El total que ves al confirmar tu pedido es el valor final que pagas: no hay cobros adicionales.</li>
        <li>Las fotos son de referencia. La talla, el color y la disponibilidad que ves al comprar son los que te entregamos.</li>
        <li>El precio y la disponibilidad pueden cambiar. Si un precio cambia mientras el producto está en tu carrito, te avisamos antes de cobrar y debes confirmar de nuevo.</li>
    </ul>

    <h2 id="personalizados">4. Productos personalizados</h2>
    <p>Las prendas con <strong>estampado elegido por ti</strong>, o con color personalizado bajo pedido, se fabrican según tus indicaciones. Por eso <strong>no tienen derecho de retracto</strong> (artículo 47 de la Ley 1480). Sí tienen <a href="#garantia">garantía</a> por defectos de calidad o de fabricación.</p>

    <h2 id="pagos">5. Pagos</h2>
    <ul>
        <li>Puedes pagar con los métodos que ves al confirmar el pedido. Los pagos electrónicos (Nequi, Daviplata, PSE, Bre-B, tarjeta) los procesa una pasarela de pagos segura. Nosotros no vemos ni guardamos los datos de tu tarjeta o de tu cuenta.</li>
        <li>Tu pedido se confirma cuando el pago queda <strong>aprobado</strong>. En ese momento te enviamos la factura por correo.</li>
        <li>Si un pago queda pendiente por más de 5 días, el pedido se cancela automáticamente y los productos vuelven a estar disponibles.</li>
    </ul>

    <h2 id="envios">6. Envíos y entrega</h2>
    <ul>
        <li>Enviamos a todo Colombia con empresas transportadoras. El tiempo estimado es de 2 a 5 días hábiles desde el despacho, según la ciudad. Puedes seguir tu pedido en <a href="rastreo.php">Rastreo</a> con tu número de guía.</li>
        <?php $reglas_envio = envio_reglas($conexion); // valores actuales del panel (Ofertas y envío) ?>
        <li><strong>Costo del envío:</strong> <?php echo $reglas_envio['gratis_desde'] <= 0 ? 'el envío es gratis en todos los pedidos.'
            : 'es gratis cuando los productos del pedido suman $' . number_format($reglas_envio['gratis_desde'], 0, ',', '.') . ' o más; si suman menos, el envío cuesta $'
              . number_format($reglas_envio['costo'], 0, ',', '.') . '. Antes de pagar ves el valor del envío y el total final en el resumen de compra.'; ?></li>
        <li>Si no acordamos otro plazo, la entrega no superará <strong>30 días calendario</strong> desde la compra. Si no cumplimos, o el producto deja de estar disponible, puedes terminar la compra y te devolvemos el dinero, sin descuentos, en máximo <strong>15 días calendario</strong> (Ley 2439 de 2024).</li>
    </ul>

    <h2 id="retracto">7. Derecho de retracto</h2>
    <p>Como compraste a distancia, puedes <strong>arrepentirte de la compra dentro de los 5 días hábiles siguientes a la entrega</strong>, sin dar explicaciones (artículo 47 de la Ley 1480).</p>
    <ul>
        <li>Pídelo por el canal <a href="pqrs.php">PQRS</a>, eligiendo el tipo <strong>"Retracto"</strong> e indicando tu número de pedido.</li>
        <li>Debes devolver el producto en el mismo estado en que lo recibiste: sin uso, con etiquetas y empaque. Los costos de transporte de la devolución corren por tu cuenta.</li>
        <li>Te devolvemos el valor pagado, sin descuentos ni retenciones, en máximo <strong>15 días calendario</strong> y por el medio de pago que prefieras (Ley 2439 de 2024).</li>
        <li><strong>No aplica</strong> a productos personalizados o fabricados según tus indicaciones (ver punto 4).</li>
    </ul>

    <h2 id="reversion">8. Reversión del pago</h2>
    <p>Si pagaste con tarjeta, PSE u otro medio electrónico, puedes pedir que se reverse el pago (artículo 51 de la Ley 1480) en estos casos:</p>
    <ul>
        <li>fuiste víctima de fraude;</li>
        <li>la compra no fue solicitada por ti;</li>
        <li>el producto no te llegó;</li>
        <li>el producto no corresponde a lo que pediste, o es defectuoso.</li>
    </ul>
    <p>Debes presentar la queja ante nosotros (por <a href="pqrs.php">PQRS</a>) y avisar a la entidad emisora de tu medio de pago, dentro de los <strong>5 días hábiles</strong> siguientes a cuando te diste cuenta del problema. Si corresponde, debes devolver el producto.</p>

    <h2 id="garantia">9. Garantía</h2>
    <ul>
        <li>Todos nuestros productos tienen garantía legal de calidad, idoneidad y seguridad. Si el producto no indica otro término, la garantía es de <strong>un (1) año desde la entrega</strong>.</li>
        <li>Si un producto llega dañado o falla, escríbenos por <a href="pqrs.php">PQRS</a> (tipo "Garantía") con fotos del producto y del empaque. Según el caso, lo reparamos, lo cambiamos por uno igual o te devolvemos el dinero.</li>
        <li>La garantía no cubre el desgaste normal por uso ni los daños por mal uso, lavado inadecuado o modificaciones hechas por terceros.</li>
    </ul>

    <h2 id="pqrs">10. Atención al cliente (PQRS)</h2>
    <p>Para peticiones, quejas, reclamos, sugerencias, garantías, retractos y solicitudes sobre tus datos, usa el canal <a href="pqrs.php">PQRS</a>.
        Al enviarla recibes un <strong>número de radicado</strong>, con fecha y hora, y en la misma página puedes consultar su estado y nuestra respuesta.
        Respondemos en máximo <?php echo LEGAL_DIAS_RECLAMO; ?> días hábiles.</p>

    <h2 id="resenas">11. Reseñas</h2>
    <p>Las reseñas deben ser sobre tu experiencia real con el producto y no pueden tener contenido ofensivo, discriminatorio ni datos personales de otras personas. Podemos ocultar las que no cumplan estas reglas. Tu reseña se publica con tu nombre y ciudad.</p>

    <h2 id="ley">12. Ley aplicable y cambios</h2>
    <p>Estos términos se rigen por las leyes de Colombia. Puedes acudir a la Superintendencia de Industria y Comercio (<a href="https://www.sic.gov.co" target="_blank" rel="noopener">www.sic.gov.co</a>) para la protección de tus derechos como consumidor.
        Si cambiamos estos términos, publicaremos la nueva versión con su fecha. Las compras ya hechas se rigen por la versión vigente al momento de la compra.</p>
</article>

<style>
    .legal h2 { font-size: 1.25rem; font-weight: 800; margin: 2.25rem 0 .75rem; scroll-margin-top: 6rem; }
    .legal p { margin: .75rem 0; line-height: 1.65; color: rgb(var(--c-on-surface-variant)); }
    .legal ul, .legal ol { margin: .75rem 0; padding-left: 1.25rem; line-height: 1.65; color: rgb(var(--c-on-surface-variant)); }
    .legal ul { list-style: disc; } .legal ol { list-style: decimal; }
    .legal li { margin: .3rem 0; }
    .legal > p, .legal > ul, .legal > ol, .legal > div { max-width: 60ch; } /* ~75 caracteres en Inter (1ch es el ancho del "0", mas ancho que la letra media): se leen sin perder el renglon */
    .legal a { color: rgb(var(--c-primary)); font-weight: 600; } .legal a:hover { text-decoration: underline; }
    .legal strong { color: rgb(var(--c-on-surface)); }
</style>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
