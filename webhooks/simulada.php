<?php
// webhooks/simulada.php  --  URL que se registra en el panel de la pasarela (evento/webhook).
require __DIR__ . '/procesar.php';

[$codigo, $texto] = manejar_webhook('simulada', (string)file_get_contents('php://input'), array_change_key_case(getallheaders(), CASE_LOWER), $_GET + $_POST);
http_response_code($codigo);
echo $texto;
