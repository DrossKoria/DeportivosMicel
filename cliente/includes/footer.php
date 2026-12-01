</main>

<footer class="bg-[#2D3339] dark:bg-[#0e1112] pt-16 pb-24 md:pb-16 mt-auto"> <!-- en oscuro, el pie sigue siendo la parte mas oscura -->
    <div class="container mx-auto px-8 max-w-7xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-12 gap-y-10 mb-12">
            <div>
                <div class="mb-6 flex items-center">
                    <img alt="Deportivos MICEL" class="w-20 h-20 object-contain rounded-lg p-1" src="<?php echo $ruta_raiz; ?>img/logo 2.png">
                </div>
                <p class="text-white/70 text-sm mb-6">Rendimiento de precisión para atletas de élite. Diseñado para la velocidad.</p>
            </div>
            <div>
                <h2 class="text-white font-bold tracking-wide text-sm mb-6 uppercase">Navegación</h2>
                <ul class="space-y-3">
                    <li><a class="text-white/70 hover:text-[#21FEFF] text-sm transition-colors" href="<?php echo $ruta_cliente; ?>inicio.php">Inicio</a></li>
                    <li><a class="text-white/70 hover:text-[#21FEFF] text-sm transition-colors" href="<?php echo $ruta_cliente; ?>catalogo.php">Catálogo</a></li>
                    <?php if ($logueado): ?>
                    <li><a class="text-white/70 hover:text-[#21FEFF] text-sm transition-colors" href="<?php echo $ruta_cliente; ?>pedidos.php">Personalización y Pedidos</a></li>
                    <?php endif; ?>
                    <li><a class="text-white/70 hover:text-[#21FEFF] text-sm transition-colors" href="<?php echo $ruta_cliente; ?>soporte.php">Soporte</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-white font-bold tracking-wide text-sm mb-6 uppercase">Mi cuenta</h2>
                <ul class="space-y-3">
                    <li><a class="text-white/70 hover:text-[#21FEFF] text-sm transition-colors" href="<?php echo $ruta_cliente; ?>perfil.php">Mi perfil</a></li>
                    <?php if ($logueado): ?>
                    <li><a class="text-white/70 hover:text-[#21FEFF] text-sm transition-colors" href="<?php echo $ruta_cliente; ?>rastreo.php">Rastreo de pedido</a></li>
                    <?php endif; ?>
                    <li><a class="text-white/70 hover:text-[#21FEFF] text-sm transition-colors" href="<?php echo $ruta_cliente; ?>mis-pedidos.php">Mis compras</a></li>
                    <li><a class="text-white/70 hover:text-[#21FEFF] text-sm transition-colors" href="<?php echo $ruta_cliente; ?>pagos.php">Mis pagos</a></li>
                </ul>
            </div>
            <?php require_once __DIR__ . '/../../modelo/contacto.php'; ?>
            <div>
                <h2 class="text-white font-bold tracking-wide text-sm mb-6 uppercase">Contacto</h2>
                <ul class="flex flex-col gap-3">
                    <?php foreach (legal_redes() as [$red, $url]): ?>
                    <li><a class="inline-flex items-center gap-2 text-white/70 hover:text-[#21FEFF] text-sm transition-colors" href="<?php echo htmlspecialchars($url); ?>" target="_blank" rel="noopener"><?php echo logo_marca_html($red, $ruta_raiz, 'h-4 w-4', 'link', 'blanco'); ?><?php echo $red; ?></a></li>
                    <?php endforeach; ?>
                    <li><a class="text-white/70 hover:text-[#21FEFF] text-sm transition-colors [overflow-wrap:anywhere]" href="mailto:<?php echo htmlspecialchars(LEGAL_CORREO); ?>"><?php echo htmlspecialchars(LEGAL_CORREO); ?></a></li>
                </ul>
            </div>
        </div>
        <?php require_once __DIR__ . '/../../modelo/contacto.php'; ?>
        <!-- Enlaces legales e identificacion del vendedor (Ley 1480, art. 50; Ley 1581) -->
        <div class="border-t border-white/10 pt-8 flex flex-col items-center gap-3 text-center">
            <nav aria-label="Información legal" class="flex flex-wrap justify-center gap-x-5 gap-y-1 text-xs">
                <a class="inline-block py-1 text-white/70 hover:text-[#21FEFF] transition-colors" href="<?php echo $ruta_cliente; ?>terminos.php">Términos y condiciones</a>
                <a class="inline-block py-1 text-white/70 hover:text-[#21FEFF] transition-colors" href="<?php echo $ruta_cliente; ?>privacidad.php">Política de tratamiento de datos</a>
                <a class="inline-block py-1 text-white/70 hover:text-[#21FEFF] transition-colors" href="<?php echo $ruta_cliente; ?>terminos.php#retracto">Derecho de retracto</a>
                <a class="inline-block py-1 text-white/70 hover:text-[#21FEFF] transition-colors" href="<?php echo $ruta_cliente; ?>terminos.php#garantia">Garantías</a>
                <a class="inline-block py-1 text-white/70 hover:text-[#21FEFF] transition-colors" href="<?php echo $ruta_cliente; ?>pqrs.php">PQRS</a>
                <a class="inline-block py-1 text-white/70 hover:text-[#21FEFF] transition-colors" href="https://www.sic.gov.co" target="_blank" rel="noopener">Superintendencia de Industria y Comercio</a>
            </nav>
            <p class="text-white/60 text-xs">&copy; <?php echo htmlspecialchars(implode(' · ', array_filter([LEGAL_RESPONSABLE . ' 2026', legal_dato(LEGAL_IDENTIFICACION), legal_dato(LEGAL_DIRECCION), LEGAL_CORREO, LEGAL_TELEFONO]))); ?></p>
        </div>
    </div>
</footer>

<script src="<?php echo $ruta_raiz; ?>js/esqueleto.js?v=1"></script>
<script src="<?php echo $ruta_raiz; ?>js/validacion.js?v=8"></script>
<script src="<?php echo $ruta_raiz; ?>js/ofertas.js?v=1"></script>
</body>
</html>
