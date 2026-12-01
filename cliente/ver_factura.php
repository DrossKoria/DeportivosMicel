<?php
// cliente/ver_factura.php
// Entrada de la TIENDA a la pagina compartida de la raiz (ver_factura.php). Existe para que
// esta pagina, cuando la usa un cliente, corra dentro del area "cliente" y use
// su sesion (cookie MICEL_CLIENTE) en vez de la del panel: la area de sesion se
// decide por la carpeta de la pagina que pide el navegador (ver
// config/seguridad.php). El resto de la logica sigue siendo la MISMA de la
// pagina de la raiz -- aqui no se duplica nada.
define('MICEL_ENVUELTO', true);
chdir(__DIR__ . '/..');
require __DIR__ . '/../ver_factura.php';
