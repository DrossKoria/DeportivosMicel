<?php
// modelo/conexion.php
// Reutiliza la conexion central del proyecto (config/db.php) para no duplicarla,
// y expone la variable $conexion para seguir la misma convencion del CRUD de ejemplo.
require_once __DIR__ . "/../config/db.php";
$conexion = $conn;
require_once __DIR__ . '/zona_horaria.php';
zona_horaria_bd($conexion); // NOW() de la base en la misma hora que PHP
require_once __DIR__ . '/auditoria.php'; // auditar(): registro de quien cambia que en el panel
require_once __DIR__ . '/ofertas.php';     // precios con descuento (las consultas de la tienda hacen JOIN a "ofertas")
require_once __DIR__ . '/temporadas.php';  // diseño de temporada de la tienda (Black Friday, Navidad...)
ofertas_crear_tabla($conexion);            // en una base existente la crea la primera vez; despues no hace nada
require_once __DIR__ . '/logos.php';      // logos de metodos de pago y redes (img/marcas/)
require_once __DIR__ . '/envio_costo.php'; // envio gratis desde cierto valor (se configura en el panel)
// Tablas que el sistema crea solo la primera vez. Se crean aqui, al conectar y FUERA de cualquier transaccion:
// un CREATE TABLE en medio de una transaccion hace que MySQL la confirme antes de tiempo.
envio_crear_tabla($conexion);
ajustes_crear_tabla($conexion);
