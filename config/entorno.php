<?php
// config/entorno.php
// Lee el archivo .env (en la raiz del proyecto) y deja cada valor disponible con
// env('CLAVE', 'valor por defecto'). Asi las llaves de las pasarelas, la clave
// del correo y las credenciales de la base de datos NO viajan dentro del codigo
// ni se suben a Git (.env esta en .gitignore y bloqueado por .htaccess).

if (!function_exists('env')) {
    (function () {
        $ruta = __DIR__ . '/../.env';
        if (!is_file($ruta)) {
            return; // sin .env se usan los valores por defecto de cada env()
        }
        foreach (file($ruta, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
            $linea = trim($linea);
            if ($linea === '' || $linea[0] === '#' || strpos($linea, '=') === false) {
                continue;
            }
            [$clave, $valor] = explode('=', $linea, 2);
            $clave = trim($clave);
            $valor = trim($valor);
            if (strlen($valor) >= 2 && (($valor[0] === '"' && substr($valor, -1) === '"') || ($valor[0] === "'" && substr($valor, -1) === "'"))) {
                $valor = substr($valor, 1, -1);
            }
            $_ENV[$clave] = $valor;
        }
    })();

    // Primero el .env; si no esta ahi, las variables de entorno del servidor (Render, Docker y otros
    // hostings las configuran en su panel en vez de un archivo .env).
    function env(string $clave, $defecto = null) {
        if (array_key_exists($clave, $_ENV) && $_ENV[$clave] !== '') {
            return $_ENV[$clave];
        }
        $v = getenv($clave);
        return ($v !== false && $v !== '') ? $v : $defecto;
    }
}

if (!function_exists('db_conectar')) {
    function db_usa_ssl(): bool {
        return filter_var(env('DB_SSL', 'false'), FILTER_VALIDATE_BOOLEAN);
    }

    /** Certificado raiz para verificar al servidor de la base: DB_SSL_CA o el del sistema operativo. */
    function db_ssl_ca(): ?string {
        $ca = env('DB_SSL_CA');
        if ($ca) {
            return $ca;
        }
        foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/cert.pem',
                  'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt', 'C:\\xampp\\php\\extras\\ssl\\cacert.pem'] as $r) {
            if (is_file($r)) {
                return $r;
            }
        }
        return null;
    }

    /**
     * Abre una conexion mysqli con los datos de .env. Con DB_SSL=true va cifrada (TLS) y verifica el
     * certificado del servidor: lo exigen las bases en la nube (TiDB Cloud, Aiven, Azure, etc.).
     * DB_SSL_CA es opcional: la ruta del certificado raiz; si falta se usa el del sistema.
     * $base = null usa DB_NAME; '' conecta sin elegir base.
     */
    function db_conectar(?string $base = null): mysqli {
        $m = mysqli_init();
        $m->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);
        $flags = 0;
        if (db_usa_ssl()) {
            $m->ssl_set(null, null, db_ssl_ca(), null, null);
            $flags = MYSQLI_CLIENT_SSL;
        }
        $m->real_connect(env('DB_HOST', '127.0.0.1'), env('DB_USER', 'root'), env('DB_PASS', ''),
            $base ?? env('DB_NAME', 'deportivos_micel'), (int)env('DB_PORT', 3306), null, $flags);
        return $m;
    }
}
