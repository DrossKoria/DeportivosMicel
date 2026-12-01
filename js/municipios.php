<?php
// js/municipios.php
// Lista de municipios de Colombia para js/validacion.js (sugerencias y revision del campo "ciudad").
// Sale de modelo/municipios_co.php, la misma lista que usa el servidor, asi las dos nunca se separan.
require_once __DIR__ . '/../modelo/municipios_co.php';
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: public, max-age=604800'); // cambia muy poco: el navegador la guarda una semana
echo 'window.MICEL_MUNICIPIOS=' . json_encode(array_merge(MUNICIPIOS_CO, MUNICIPIOS_ALIAS), JSON_UNESCAPED_UNICODE) . ';';
