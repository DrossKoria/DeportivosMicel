<?php
/**
 * cron/respaldar_bd.php -- copia de seguridad de la base de datos (ISO/IEC 25010: fiabilidad > recuperabilidad).
 *
 * Guarda un volcado comprimido en storage/respaldos/ (bloqueado al navegador) y deja solo los ultimos
 * RESPALDOS_A_CONSERVAR (7 por defecto). Si en .env esta RESPALDO_COPIA_DIR (por ejemplo una carpeta de
 * OneDrive, Google Drive o una USB), tambien deja una copia alli, para tenerla fuera del equipo.
 *
 * COMO SE EJECUTA: solo por linea de comandos, con el Programador de tareas de Windows una vez al dia:
 *   C:\xampp\php\php.exe C:\xampp\htdocs\DeportivosMicel\cron\respaldar_bd.php
 * Restaurar: descomprimir el .sql.gz (7-Zip) e importarlo en phpMyAdmin, pestaña Importar.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once __DIR__ . '/../config/entorno.php';

$dir = __DIR__ . '/../storage/respaldos';
if (!is_dir($dir) && !mkdir($dir, 0750, true)) { fwrite(STDERR, "No se pudo crear $dir\n"); exit(1); }
if (!is_file("$dir/.htaccess")) { file_put_contents("$dir/.htaccess", "Require all denied\n"); }

// mysqldump: el de .env, el de XAMPP en Windows o el que este en el PATH.
$mysqldump = env('MYSQLDUMP_RUTA') ?: (is_file('C:\\xampp\\mysql\\bin\\mysqldump.exe') ? 'C:\\xampp\\mysql\\bin\\mysqldump.exe' : 'mysqldump');
$base = (string)env('DB_NAME', 'deportivos_micel');
$archivo = "$dir/" . $base . '_' . (new DateTime('now', new DateTimeZone('America/Bogota')))->format('Y-m-d_His') . '.sql.gz';

$cmd = [$mysqldump, '--host=' . env('DB_HOST', '127.0.0.1'), '--port=' . (int)env('DB_PORT', 3306), '--user=' . env('DB_USER', 'root'),
    '--single-transaction', '--routines', '--triggers', '--default-character-set=utf8mb4', '--skip-add-locks', '--no-tablespaces'];
if (db_usa_ssl() && ($ca = db_ssl_ca())) {
    $cmd[] = '--ssl-ca=' . $ca; // base en la nube: conexion cifrada (vale para mysqldump de MySQL y de MariaDB)
}
$cmd[] = $base;
// La clave va por variable de entorno, no en la linea de comandos (no queda visible en la lista de procesos).
$entorno = getenv() + ['MYSQL_PWD' => (string)env('DB_PASS', '')];
$proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tubos, null, $entorno);
if (!is_resource($proc)) { fwrite(STDERR, "No se pudo ejecutar $mysqldump\n"); exit(1); }

$gz = gzopen($archivo, 'wb6');
while (!feof($tubos[1])) { gzwrite($gz, (string)fread($tubos[1], 1 << 16)); }
gzclose($gz);
$errores = stream_get_contents($tubos[2]);
fclose($tubos[1]); fclose($tubos[2]);
$codigo = proc_close($proc);

// Un volcado que fallo o quedo vacio no cuenta como respaldo: se borra y se avisa.
if ($codigo !== 0 || filesize($archivo) < 200) {
    @unlink($archivo);
    error_log('[respaldo] fallo (codigo ' . $codigo . '): ' . trim($errores));
    fwrite(STDERR, "El respaldo fallo: " . trim($errores) . "\n");
    exit(1);
}

$copia = env('RESPALDO_COPIA_DIR');
if ($copia && (!is_dir($copia) || !copy($archivo, rtrim($copia, '/\\') . DIRECTORY_SEPARATOR . basename($archivo)))) {
    fwrite(STDERR, "Aviso: no se pudo copiar el respaldo a $copia\n");
}

// Rotacion: se conservan los mas recientes.
$conservar = max(1, (int)env('RESPALDOS_A_CONSERVAR', 7));
$todos = glob("$dir/{$base}_*.sql.gz");
rsort($todos); // el nombre lleva la fecha, asi que el orden alfabetico es el cronologico
foreach (array_slice($todos, $conservar) as $viejo) { unlink($viejo); }

echo 'Respaldo creado: ' . basename($archivo) . ' (' . round(filesize($archivo) / 1024) . " KB)\n";
