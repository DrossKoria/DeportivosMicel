<?php
// cliente/privacidad.php -- Politica de Tratamiento de Datos Personales y Aviso de Privacidad
// (Ley 1581 de 2012 y Decreto 1074 de 2015, capitulo 25). Los datos del responsable estan en config/legal.php.
$page_title = "Política de Tratamiento de Datos";
$active_page = "";
require_once __DIR__ . "/includes/header.php";
require_once __DIR__ . "/../modelo/contacto.php"; // datos del responsable (config/legal.php) sin textos de relleno
$e = fn($t) => htmlspecialchars($t);
?>
<article class="legal max-w-3xl mx-auto px-4 md:px-8 py-12 text-on-surface">
    <h1 class="text-3xl md:text-4xl font-extrabold tracking-tight mb-2">Política de Tratamiento de Datos Personales</h1>
    <p class="text-on-surface-variant mb-8">Versión <?php echo $e(LEGAL_VERSION); ?>, vigente desde el <?php echo $e(LEGAL_VIGENCIA); ?>. Cumple la Ley 1581 de 2012 y el Decreto 1074 de 2015 (capítulo 25).</p>

    <nav class="bg-surface-container-low border border-outline-variant rounded-xl p-4 mb-10 text-sm">
        <p class="font-bold mb-2">Contenido</p>
        <ol class="list-decimal pl-5 space-y-1 text-primary">
            <li><a href="#responsable" class="hover:underline">Responsable del tratamiento</a></li>
            <li><a href="#datos" class="hover:underline">Datos que recolectamos</a></li>
            <li><a href="#finalidades" class="hover:underline">Para qué los usamos</a></li>
            <li><a href="#terceros" class="hover:underline">Con quién los compartimos</a></li>
            <li><a href="#menores" class="hover:underline">Datos de menores de edad</a></li>
            <li><a href="#derechos" class="hover:underline">Tus derechos</a></li>
            <li><a href="#procedimiento" class="hover:underline">Cómo ejercerlos y plazos</a></li>
            <li><a href="#seguridad" class="hover:underline">Seguridad y conservación</a></li>
            <li><a href="#cookies" class="hover:underline">Cookies</a></li>
            <li><a href="#aviso" class="hover:underline">Aviso de privacidad</a></li>
        </ol>
    </nav>

    <h2 id="responsable">1. Responsable del tratamiento</h2>
    <ul>
        <li><strong>Responsable:</strong> <?php echo $e(LEGAL_RESPONSABLE); ?><?php echo legal_dato(LEGAL_IDENTIFICACION) !== '' ? ' (' . $e(legal_dato(LEGAL_IDENTIFICACION)) . ')' : ''; ?></li>
        <li><strong>Dirección:</strong> <?php echo $e(legal_dato(LEGAL_DIRECCION)); ?></li>
        <li><strong>Correo:</strong> <?php echo $e(LEGAL_CORREO); ?> · <strong>Teléfono / WhatsApp:</strong> <?php echo $e(LEGAL_TELEFONO); ?></li>
        <li><strong>Área que atiende tus solicitudes:</strong> Atención al cliente, por el canal <a href="pqrs.php">PQRS</a> o al correo anterior.</li>
    </ul>

    <h2 id="datos">2. Datos que recolectamos</h2>
    <ul>
        <li><strong>De identificación y contacto:</strong> nombre, tipo y número de documento, correo, teléfono y ciudad.</li>
        <li><strong>De tus compras:</strong> productos, tallas, colores y estampados elegidos; dirección y ciudad de entrega; historial de pedidos, envíos y pagos (método, referencia, monto y estado).</li>
        <li><strong>Lo que publicas:</strong> reseñas y calificaciones de productos, y las solicitudes que nos envías por PQRS.</li>
        <li><strong>Técnicos y de seguridad:</strong> dirección IP, tipo de navegador o dispositivo y fecha de tus inicios de sesión.</li>
    </ul>
    <p><strong>No guardamos los datos de tus tarjetas ni de tus cuentas bancarias.</strong> Los pagos por Nequi, Daviplata, PSE, Bre-B o tarjeta los procesa directamente la pasarela de pagos; nosotros solo recibimos el resultado y la referencia de la transacción.</p>
    <p>No te pedimos datos sensibles (salud, origen étnico, orientación política o sexual, datos biométricos, etc.). Si alguna vez te los pidiéramos, responder sería siempre opcional.</p>

    <h2 id="finalidades">3. Para qué usamos tus datos</h2>
    <ol>
        <li>Crear y administrar tu cuenta, e iniciar sesión de forma segura.</li>
        <li>Procesar tus pedidos y personalizaciones, cobrar, emitir la factura y entregarte los productos.</li>
        <li>Informarte por correo del estado de tu pedido, tu pago y tu envío.</li>
        <li>Atender tus peticiones, quejas, reclamos, garantías, retractos y solicitudes sobre tus datos.</li>
        <li>Mostrar tus reseñas en la tienda con tu nombre y ciudad, si decides publicarlas.</li>
        <li>Proteger tu cuenta y la tienda: detectar accesos no autorizados, bloquear intentos fallidos y prevenir fraude.</li>
        <li>Cumplir obligaciones legales, contables y tributarias, y atender requerimientos de autoridades.</li>
    </ol>
    <p>No vendemos tus datos ni los usamos para publicidad de terceros. Si en el futuro quisiéramos enviarte promociones, te pediríamos una autorización aparte que podrás negar o retirar.</p>

    <h2 id="terceros">4. Con quién compartimos tus datos</h2>
    <p>Solo con quienes los necesitan para cumplir las finalidades anteriores, como <em>encargados</em> del tratamiento y con las mismas obligaciones de confidencialidad:</p>
    <ul>
        <li><strong>Pasarela de pagos</strong> (por ejemplo, Wompi): para procesar tu pago.</li>
        <li><strong>Empresa transportadora</strong>: tu nombre, dirección, ciudad y teléfono, para la entrega.</li>
        <li><strong>Proveedores de correo electrónico y de alojamiento web</strong>: para enviarte notificaciones y mantener la tienda en funcionamiento.</li>
        <li><strong>Autoridades</strong>: cuando una ley o una orden judicial o administrativa lo exija.</li>
    </ul>

    <h2 id="menores">5. Datos de niños, niñas y adolescentes</h2>
    <p>Si te registras con tarjeta de identidad, necesitamos que tu padre, madre o representante legal conozca y autorice el tratamiento de tus datos. Así te lo pedimos en el registro. Siempre respetaremos tu interés superior y tus derechos fundamentales.</p>

    <h2 id="derechos">6. Tus derechos como titular</h2>
    <ul>
        <li><strong>Conocer, actualizar y rectificar</strong> tus datos.</li>
        <li><strong>Pedir prueba de la autorización</strong> que nos diste.</li>
        <li><strong>Ser informado</strong> del uso que les hemos dado.</li>
        <li><strong>Revocar la autorización o pedir que los eliminemos</strong>, cuando no exista un deber legal o contractual de conservarlos (por ejemplo, las facturas).</li>
        <li><strong>Acceder gratis</strong> a tus datos.</li>
        <li><strong>Presentar quejas ante la Superintendencia de Industria y Comercio</strong> (<a href="https://www.sic.gov.co" target="_blank" rel="noopener">www.sic.gov.co</a>), después de haber hecho tu consulta o reclamo ante nosotros.</li>
    </ul>

    <h2 id="procedimiento">7. Cómo ejercer tus derechos y en cuánto tiempo respondemos</h2>
    <p>Envía tu solicitud por el canal <a href="pqrs.php">PQRS</a> eligiendo el tipo <strong>"Datos personales"</strong>, o escribe a <?php echo $e(LEGAL_CORREO); ?>. Indica tu nombre, documento, lo que solicitas y un correo de respuesta. Recibirás un número de radicado para hacer seguimiento.</p>
    <ul>
        <li><strong>Consultas</strong> (saber qué datos tenemos y cómo los usamos): respuesta en máximo <?php echo LEGAL_DIAS_CONSULTA_DATOS; ?> días hábiles, prorrogables hasta 5 días hábiles más si te avisamos el motivo.</li>
        <li><strong>Reclamos</strong> (corregir, actualizar, eliminar o revocar): respuesta en máximo <?php echo LEGAL_DIAS_RECLAMO; ?> días hábiles, prorrogables hasta 8 días hábiles más si te avisamos el motivo. Si falta información, te la pediremos dentro de los 5 días siguientes.</li>
    </ul>
    <p>Puedes actualizar tu ciudad y teléfono en cualquier momento desde <a href="configuracion.php">Configuración</a> de tu cuenta.</p>

    <h2 id="seguridad">8. Seguridad y tiempo de conservación</h2>
    <p>Protegemos tus datos con conexión cifrada (HTTPS), contraseñas guardadas de forma irreversible, cierre automático de sesión por inactividad, bloqueo por intentos fallidos y acceso del personal limitado según su cargo.</p>
    <p>Conservamos tus datos mientras tengas una cuenta o relación comercial con nosotros. Las facturas y los registros contables se conservan por el tiempo que exige la ley (10 años, según el Código de Comercio).</p>

    <h2 id="cookies">9. Cookies</h2>
    <p>La tienda usa solo <strong>cookies técnicas</strong>, indispensables para funcionar: mantener tu sesión iniciada, tu carrito de compras y la lista de cuentas abiertas en tu navegador. No usamos cookies de publicidad ni de analítica de terceros. Si las bloqueas desde tu navegador, no podrás iniciar sesión ni comprar.</p>

    <h2 id="aviso">10. Aviso de privacidad</h2>
    <div class="bg-surface-container-low border border-outline-variant rounded-xl p-5 text-sm">
        <?php echo $e(LEGAL_RESPONSABLE); ?>, con domicilio en <?php echo $e(legal_dato(LEGAL_DIRECCION)); ?>, es responsable de tus datos personales.
        Los usamos para administrar tu cuenta, procesar y entregar tus pedidos, cobrar, facturar, atenderte y proteger la tienda.
        Tienes derecho a conocer, actualizar, rectificar y suprimir tus datos, y a revocar tu autorización, por el canal
        <a href="pqrs.php">PQRS</a> o al correo <?php echo $e(LEGAL_CORREO); ?>. Las preguntas sobre datos sensibles o de menores
        de edad son de respuesta opcional. Esta política completa está publicada en esta misma página.
    </div>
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
