<?php
require_once __DIR__ . '/config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
require_once "config/db.php";
require_once "modelo/sesion.php";

// RF7: invalida el token en la tabla sesiones ademas de destruir la sesion de PHP
cerrar_sesion_segura($conn);

// La tienda del cliente (como invitado) es ahora la pagina principal del
// sitio -- al cerrar sesion, sin importar si era cliente o personal interno,
// se vuelve ahi en vez de al login.
header("Location: " . micel_raiz() . "cliente/inicio.php");
exit();
