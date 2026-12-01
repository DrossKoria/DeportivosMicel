<?php
// Conexion centralizada a la base de datos
// Mismo patron usado en Pruebas/sesiones: mysqli + host local

require_once __DIR__ . '/entorno.php';

// Credenciales desde .env (por defecto las de XAMPP en local)

// DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME y, para bases en la nube, DB_SSL=true (ver db_conectar()).

// En PHP 8 una conexion fallida lanza una excepcion al conectar: el detalle va al log de PHP
// y la persona ve un aviso sin rutas ni datos del servidor.
try {
    $conn = db_conectar();
} catch (mysqli_sql_exception $e) {
    error_log('[db] conexion fallida: ' . $e->getMessage());
    if (PHP_SAPI === 'cli') { fwrite(STDERR, "No se pudo conectar a la base de datos.\n"); exit(1); }
    http_response_code(503);
    header('Retry-After: 120');
    exit('<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Servicio no disponible · Deportivos MICEL</title></head>'
        . '<body style="font-family:system-ui,sans-serif;background:#f4f6fb;color:#1A2B56;display:grid;place-items:center;min-height:100vh;margin:0;padding:16px">'
        . '<main style="max-width:420px;text-align:center"><h1 style="font-size:1.4rem">Volvemos en un momento</h1>'
        . '<p style="color:#4a5675">La tienda no está disponible ahora mismo. Intenta de nuevo en unos minutos.</p></main></body></html>');
}

// Fuerza utf8mb4 en la conexion (no solo en la tabla) para que tildes, ñ y
// emojis viajen bien sin depender del charset por defecto del servidor MySQL.
$conn->set_charset("utf8mb4");

// Procedimientos almacenados del CRUD (CALL): db_llamar(), db_llamar_id(), db_llamar_afectadas().
require_once __DIR__ . '/../modelo/procedimientos.php';
