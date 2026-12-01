<?php
// config/cuentas.php
// CUENTAS SIMULTANEAS (varias sesiones abiertas a la vez en el mismo navegador).
//
// Problema que resuelve: antes habia UNA cookie de sesion por "area" (tienda /
// panel), asi que dos clientes -- o dos miembros del personal -- en el mismo
// navegador se pisaban: el segundo login reemplazaba al primero.
//
// Como funciona ahora (mismo principio que las cuentas multiples de Google,
// /u/0 y /u/1):
//   * Cada inicio de sesion crea una CUENTA nueva ("slot", 8 caracteres hex) con
//     su PROPIA cookie de sesion de PHP: MICEL_S_<slot>. Su carrito, su token y
//     su CSRF son solo suyos. Los logins no se bloquean entre si: puede haber
//     N clientes y N miembros del personal, incluso la misma persona varias veces.
//   * Cada pestana sabe de que cuenta es porque el slot viaja en la URL
//     (?s=<slot>). Este archivo lo agrega solo a enlaces, formularios,
//     redirecciones y peticiones fetch, asi que ninguna pagina tiene que
//     acordarse de hacerlo. Si alguna navegacion lo perdiera, se recupera del
//     Referer (la pagina desde la que se hizo clic).
//   * Sin slot (o con uno que ya no existe) la pagina se ve como INVITADO, con
//     su propio carrito (cookie MICEL_INVITADO), igual que en una tienda real.
//   * Una cookie ligera (micel_cuentas) recuerda quienes tienen sesion abierta
//     para mostrarlos en el menu "Otras cuentas" y en la pantalla de login.
//     Es solo informativa: entrar de verdad exige la cookie de sesion del slot.
//
// El slot NO es un secreto (el secreto es el ID de sesion de la cookie
// HttpOnly); es solo la etiqueta que dice "esta pestana es de la cuenta X".

const MICEL_PREFIJO_COOKIE = 'MICEL_S_';
const MICEL_COOKIE_CUENTAS = 'micel_cuentas';

function micel_slot(): string {
    return $GLOBALS['MICEL_SLOT'] ?? '';
}

function micel_fijar_slot(string $slot): void {
    $GLOBALS['MICEL_SLOT'] = $slot;
}

function micel_slot_formato_ok($s): bool {
    return is_string($s) && preg_match('/^[a-f0-9]{8}$/', $s) === 1;
}

// Un slot solo vale si el navegador todavia tiene su cookie de sesion.
function micel_slot_existe($s): bool {
    return micel_slot_formato_ok($s) && isset($_COOKIE[MICEL_PREFIJO_COOKIE . $s]);
}

// Slot pedido por la peticion: ?s= / campo oculto s, o -- si una navegacion lo
// perdio -- el que traia la pagina de origen (Referer del mismo sitio).
function micel_slot_solicitado(): string {
    $cand = $_GET['s'] ?? $_POST['s'] ?? null;
    if (micel_slot_existe($cand)) {
        return $cand;
    }
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref !== '') {
        $p = parse_url($ref);
        $host_ref = ($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : '');
        if ($host_ref === ($_SERVER['HTTP_HOST'] ?? null) && !empty($p['query'])) {
            parse_str($p['query'], $q);
            if (micel_slot_existe($q['s'] ?? null)) {
                return $q['s'];
            }
        }
    }
    return '';
}

function micel_nuevo_slot(): string {
    return bin2hex(random_bytes(4));
}

function micel_es_https(): bool {
    return (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}

// ---------------------------------------------------------------- lista de cuentas

function micel_cuentas_leer(): array {
    $raw = $_COOKIE[MICEL_COOKIE_CUENTAS] ?? '';
    $datos = json_decode((string)$raw, true);
    $out = [];
    if (is_array($datos)) {
        foreach ($datos as $slot => $c) {
            if (micel_slot_existe($slot) && is_array($c) && isset($c['n'])) {
                $out[$slot] = ['n' => (string)$c['n'], 'r' => (int)($c['r'] ?? 0), 'l' => (string)($c['l'] ?? ''),
                               'u' => (int)($c['u'] ?? 0), 'h' => (string)($c['h'] ?? ''), 'i' => (int)($c['i'] ?? 0)];
            }
        }
    }
    return $out;
}

function micel_cuentas_guardar(array $cuentas): void {
    if (headers_sent()) {
        return;
    }
    $_COOKIE[MICEL_COOKIE_CUENTAS] = json_encode($cuentas);
    setcookie(MICEL_COOKIE_CUENTAS, json_encode($cuentas), [
        'expires' => 0, 'path' => '/', 'secure' => micel_es_https(), 'httponly' => true, 'samesite' => 'Lax',
    ]);
}

// Olvida una cuenta: borra su cookie de sesion y la quita de la lista.
function micel_olvidar_slot(string $slot): void {
    if (!micel_slot_formato_ok($slot)) {
        return;
    }
    if (!headers_sent()) {
        setcookie(MICEL_PREFIJO_COOKIE . $slot, '', time() - 42000, '/');
    }
    unset($_COOKIE[MICEL_PREFIJO_COOKIE . $slot]);
    if (micel_slot() === $slot) {
        micel_fijar_slot(''); // lo que se responda despues ya no pertenece a esa cuenta
    }
    $cuentas = micel_cuentas_leer();
    unset($cuentas[$slot]);
    micel_cuentas_guardar($cuentas);
}

// ---------------------------------------------------------------- reescritura de URLs

// Raiz URL del proyecto (donde estan login.php, index.php, cliente/...).
function micel_base_url(): string {
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $dir = preg_replace('#/cliente$#', '', $dir);
    return rtrim($dir, '/');
}

// Agrega (o reemplaza) s=<slot> en una URL de ESTE sitio que apunte a una
// pagina (.php o carpeta). Cualquier otra cosa (CSS, imagenes, sitios externos,
// #ancla, mailto:, javascript:...) se devuelve intacta.
function micel_url_con_slot(string $url, string $slot): string {
    if ($slot === '' || $url === '') {
        return $url;
    }
    if (preg_match('~^(#|javascript:|mailto:|tel:|data:|blob:|//)~i', $url)) {
        return $url;
    }
    if (preg_match('~^https?://([^/]+)(.*)$~i', $url, $m)) {
        if (strcasecmp($m[1], $_SERVER['HTTP_HOST'] ?? '') !== 0) {
            return $url; // sitio externo
        }
    }
    $frag = '';
    if (($i = strpos($url, '#')) !== false) {
        $frag = substr($url, $i);
        $url = substr($url, 0, $i);
    }
    $query = '';
    if (($i = strpos($url, '?')) !== false) {
        $query = substr($url, $i + 1);
        $url = substr($url, 0, $i);
    }
    $ruta = preg_replace('~^https?://[^/]+~i', '', $url);
    if ($ruta !== '' && !preg_match('~\.php$~i', $ruta) && substr($ruta, -1) !== '/') {
        return $url . ($query !== '' ? '?' . $query : '') . $frag; // recurso (css, img, js...)
    }
    $partes = array_filter(explode('&', $query), function ($p) {
        return $p !== '' && strpos($p, 's=') !== 0 && strpos($p, 'amp;s=') !== 0;
    });
    $partes[] = 's=' . $slot;
    return $url . '?' . implode('&', $partes) . $frag;
}

// Valor de atributo "seguro de tocar": una URL literal, sin codigo ni
// concatenaciones de JavaScript (esas las cubre el shim JS o el Referer).
function micel_valor_url_literal(string $v): bool {
    return $v !== '' && preg_match('/^[A-Za-z0-9_\-.\/:%?=&;#~@,\[\]]+$/', $v) === 1;
}

function micel_reescribir_html(string $html, string $slot): string {
    $html = preg_replace_callback('~<(a|area|form|button)\b([^>]*)>~i', function ($m) use ($slot) {
        $tag = strtolower($m[1]);
        $attrs = preg_replace_callback('~\b(href|action|formaction)\s*=\s*(["\'])(.*?)\2~i', function ($a) use ($slot) {
            $v = html_entity_decode($a[3], ENT_QUOTES);
            if (!micel_valor_url_literal($a[3])) {
                return $a[0];
            }
            $nuevo = micel_url_con_slot($v, $slot);
            return $nuevo === $v ? $a[0] : $a[1] . '=' . $a[2] . htmlspecialchars($nuevo, ENT_QUOTES) . $a[2];
        }, $m[2]);
        $tag_html = '<' . $m[1] . $attrs . '>';
        if ($tag === 'form') {
            // Campo oculto: cubre formularios GET/POST, con o sin action.
            $externo = preg_match('~\baction\s*=\s*(["\'])https?://([^/"\']+)~i', $attrs, $x)
                && strcasecmp($x[2], $_SERVER['HTTP_HOST'] ?? '') !== 0;
            if (!$externo) {
                $tag_html .= '<input type="hidden" name="s" value="' . $slot . '">';
            }
        }
        return $tag_html;
    }, $html);
    return $html;
}

// ---------------------------------------------------------------- piezas de interfaz

function micel_etiqueta_rol(array $c): string {
    return $c['l'] !== '' ? $c['l'] : ($c['r'] === 1 ? 'Cliente' : 'Personal');
}

// "PC · Chrome en Windows" / "Celular · Safari en iPhone", a partir del User-Agent guardado al iniciar sesion.
function micel_dispositivo_legible(string $ua): string {
    if ($ua === '' || $ua === 'Desconocido') {
        return 'Dispositivo desconocido';
    }
    $movil = preg_match('/Mobile|Android|iPhone|iPad/i', $ua) === 1;
    $so = 'otro sistema';
    foreach (['Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Windows' => 'Windows',
              'Macintosh' => 'Mac', 'Mac OS' => 'Mac', 'CrOS' => 'ChromeOS', 'Linux' => 'Linux'] as $k => $v) {
        if (stripos($ua, $k) !== false) { $so = $v; break; }
    }
    $nav = 'Navegador';
    foreach (['Edg' => 'Edge', 'OPR' => 'Opera', 'Opera' => 'Opera', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'CriOS' => 'Chrome', 'Safari' => 'Safari'] as $k => $v) {
        if (stripos($ua, $k) !== false) { $nav = $v; break; }
    }
    if ($nav === 'Navegador' && $so === 'otro sistema') {
        return 'Dispositivo desconocido';
    }
    return ($movil ? 'Celular' : 'PC') . ' · ' . $nav . ' en ' . $so;
}

// Otras sesiones ACTIVAS de la MISMA persona (cualquier dispositivo), segun la
// tabla "sesiones". Usa su propia conexion corta: al terminar la pagina la
// conexion principal puede estar ya cerrada.
function micel_otras_sesiones_de_la_persona(int $id_usuario, string $token_actual): array {
    if ($id_usuario <= 0) {
        return [];
    }
    try {
        // Se reutiliza la conexion de la pagina; solo si ya se cerro (p. ej. login.php la cierra antes de terminar)
        // se abre una corta, con el MISMO host, puerto y usuario de config/db.php (antes ignoraba DB_PORT y la
        // lista quedaba vacia si MySQL no estaba en el 3306).
        $db = $GLOBALS['conn'] ?? null;
        $propia = false;
        try {
            if (!($db instanceof mysqli)) { throw new RuntimeException('sin conexion'); }
            $db->query('SELECT 1');
        } catch (Throwable $e) {
            require_once __DIR__ . '/entorno.php';
            $db = db_conectar();
            $db->set_charset('utf8mb4');
            $db->query("SET time_zone = '-05:00'");
            $propia = true;
        }
        $min = defined('SESION_MINUTOS_INACTIVIDAD') ? (int)SESION_MINUTOS_INACTIVIDAD : 15;
        // Solo sesiones vivas: con actividad en los ultimos N minutos (misma regla
        // de inactividad de RNF 1.3). Si la columna ULTIMA_ACTIVIDAD aun no existe,
        // se usa la fecha de creacion como aproximacion.
        $filas = null;
        foreach (['ULTIMA_ACTIVIDAD', 'FECHA_DE_CREACION'] as $col) {
            try {
                $q = $db->prepare(
                    "SELECT ID, IP_ORIGEN, DISPOSITIVO, FECHA_DE_CREACION FROM sesiones
                     WHERE ID_USUARIO = ? AND ACTIVA = 1 AND EXPIRA_EN > NOW() AND TOKEN != ?
                       AND $col > DATE_SUB(NOW(), INTERVAL $min MINUTE)
                     ORDER BY FECHA_DE_CREACION DESC LIMIT 10"
                );
                $q->bind_param('is', $id_usuario, $token_actual);
                $q->execute();
                $filas = $q->get_result()->fetch_all(MYSQLI_ASSOC);
                break;
            } catch (Throwable $e) {
                continue; // la columna no existe: probar con la siguiente
            }
        }
        $filas = $filas ?? [];
        if ($propia) { $db->close(); }
        return $filas;
    } catch (Throwable $e) {
        error_log('[cuentas] no se pudieron listar las sesiones: ' . $e->getMessage());
        return [];
    }
}

// Menu de la cuenta: SOLO las otras sesiones de la MISMA persona, en este
// navegador o en cualquier otro dispositivo (PC, celular...). Nunca las de
// otras personas. Las de este navegador se abren con un clic; las de otros
// dispositivos se pueden cerrar a distancia.
function micel_html_otras_cuentas(string $slot_actual): string {
    $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $yo = (int)($_SESSION['usuario_id'] ?? 0);
    $filas = micel_otras_sesiones_de_la_persona($yo, (string)($_SESSION['token'] ?? ''));

    $aqui = []; // id de sesion -> slot, para las sesiones de ESTE navegador
    foreach (micel_cuentas_leer() as $slot => $c) {
        if ($slot !== $slot_actual && $c['u'] === $yo && $c['i'] > 0) {
            $aqui[$c['i']] = [$slot, $c['r']];
        }
    }
    $fmt = function ($f) {
        $t = strtotime($f);
        return $t ? date('d/m H:i', $t) : '';
    };
    $csrf = function_exists('csrf_token') ? csrf_token() : '';
    $base = micel_base_url();
    $html = '<div class="micel-cuentas" style="border-top:1px solid rgba(128,128,128,.25);margin:4px 0;padding:6px 0 2px">';
    if ($filas) {
        $html .= '<p style="margin:0;padding:2px 16px;font-size:11px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;opacity:.6">Tus otras sesiones abiertas</p>';
        foreach ($filas as $f) {
            $nombre = $e(micel_dispositivo_legible((string)$f['DISPOSITIVO']));
            $cuando = $e($fmt($f['FECHA_DE_CREACION']));
            if (isset($aqui[(int)$f['ID']])) {
                [$slot, $rol] = $aqui[(int)$f['ID']];
                $url = micel_url_con_slot(micel_base_url() . '/index.php', $slot);
                $html .= '<a href="' . $e($url) . '" style="display:flex;flex-direction:column;padding:6px 16px;font-size:13px;text-decoration:none;color:inherit">'
                    . '<span style="font-weight:600">' . $nombre . '</span>'
                    . '<span style="font-size:11px;opacity:.6">En este navegador · iniciada ' . $cuando . '</span></a>';
            } else {
                $html .= '<form method="post" action="' . $e($base . '/cerrar_sesion_remota.php') . '" style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:6px 16px;margin:0">'
                    . '<input type="hidden" name="csrf_token" value="' . $e($csrf) . '">'
                    . '<input type="hidden" name="cerrar_sesion_id" value="' . (int)$f['ID'] . '">'
                    . '<input type="hidden" name="s" value="' . $e($slot_actual) . '">'
                    . '<input type="hidden" name="volver" value="' . $e(ltrim((string)($_SERVER['REQUEST_URI'] ?? ''), '/')) . '">'
                    . '<span style="display:flex;flex-direction:column;font-size:13px"><span style="font-weight:600">' . $nombre . '</span>'
                    . '<span style="font-size:11px;opacity:.6">Otro dispositivo · ' . $e($f['IP_ORIGEN'] ?: 'IP desconocida') . ' · ' . $cuando . '</span></span>'
                    . '<button type="submit" style="font-size:12px;font-weight:700;color:#b3261e;background:none;border:0;cursor:pointer;padding:4px 0">Cerrar</button></form>';
            }
        }
    }
    $html .= '<a href="' . $e($base . '/login.php') . '" style="display:block;padding:6px 16px;font-size:14px;font-weight:600;text-decoration:none;color:inherit">+ Agregar otra cuenta</a>';
    return $html . '</div>';
}

function micel_html_cuentas_en_login(): string {
    $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $cuentas = micel_cuentas_leer();
    if (!$cuentas) {
        return '';
    }
    // La pantalla de login es oscura (css/auth-modern.css): colores claros fijos,
    // no "inherit", para que el texto se lea sobre ese fondo.
    $html = '<div class="micel-cuentas-login" style="margin:0 0 18px;padding:14px 16px;background:rgba(255,255,255,.07);'
        . 'border:1px solid rgba(255,255,255,.22);border-radius:14px;font-size:14px;color:#fff;text-align:left">'
        . '<p style="margin:0 0 8px;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:rgba(255,255,255,.7)">Sesiones abiertas en este navegador</p>';
    foreach ($cuentas as $slot => $c) {
        // index.php revisa la sesion: si sigue viva manda al panel o a la tienda segun el rol; si vencio, vuelve aqui con aviso.
        $url = micel_url_con_slot(micel_base_url() . '/index.php', $slot);
        $html .= '<a href="' . $e($url) . '" style="display:flex;justify-content:space-between;align-items:center;gap:12px;'
            . 'margin:6px 0;padding:10px 12px;background:rgba(255,255,255,.08);border-radius:10px;text-decoration:none;color:#fff">'
            . '<span style="display:flex;flex-direction:column"><strong style="font-weight:700">' . $e($c['n']) . '</strong>'
            . '<span style="font-size:12px;color:rgba(255,255,255,.65)">' . $e(micel_etiqueta_rol($c)) . '</span></span>'
            . '<span style="font-size:12px;font-weight:700;color:#00D1FF;white-space:nowrap">Continuar &rarr;</span></a>';
    }
    return $html . '<p style="margin:8px 0 0;font-size:12px;color:rgba(255,255,255,.6)">O inicia sesión con otra cuenta abajo: las demás seguirán abiertas.</p></div>';
}

function micel_shim_js(string $slot): string {
    $s = json_encode($slot);
    return '<script>(function(){var S=' . $s . ';'
        . 'function add(u){if(!S||typeof u!=="string"||!u||/^(#|javascript:|mailto:|tel:|data:|blob:|\/\/)/i.test(u))return u;'
        . 'var a=document.createElement("a");a.href=u;if(a.host!==location.host)return u;'
        . 'if(!/\.php$|\/$/.test(a.pathname))return u;'
        . 'var q=a.search.replace(/^\?/,"").split("&").filter(function(p){return p&&p.indexOf("s=")!==0});q.push("s="+S);'
        . 'return a.pathname+"?"+q.join("&")+a.hash;}'
        . 'window.micelUrl=add;'
        . 'if(window.fetch){var f=window.fetch;window.fetch=function(u,o){if(typeof u==="string")u=add(u);return f.call(this,u,o);};}'
        . 'var xo=XMLHttpRequest.prototype.open;XMLHttpRequest.prototype.open=function(m,u){arguments[1]=add(u);return xo.apply(this,arguments);};'
        . '})();</script>';
}

// ---------------------------------------------------------------- filtro de salida y cabeceras

// Filtro del buffer de salida: solo toca paginas HTML (nunca JSON, PDF, CSV...).
function micel_filtro_salida(string $buf): string {
    foreach (headers_list() as $h) {
        if (stripos($h, 'content-type:') === 0 && stripos($h, 'text/html') === false) {
            return $buf;
        }
    }
    if ($buf === '' || stripos($buf, '<') === false) {
        return $buf;
    }
    $slot = micel_slot();
    $script = basename(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''));

    if ($slot !== '') {
        $buf = micel_reescribir_html($buf, $slot);
        // "Otras cuentas / Agregar otra cuenta" dentro del menu de la cuenta, junto a "Cerrar sesion".
        if (preg_match('~<a\b[^>]*href="[^"]*logout\.php[^"]*"~i', $buf, $m, PREG_OFFSET_CAPTURE)) {
            $buf = substr_replace($buf, micel_html_otras_cuentas($slot), $m[0][1], 0);
        }
    } elseif ($script === 'login.php') {
        // Pantalla de login: ofrecer entrar a una sesion que ya esta abierta.
        $bloque = micel_html_cuentas_en_login();
        if ($bloque !== '' && preg_match('~<form\b~i', $buf, $m, PREG_OFFSET_CAPTURE)) {
            $buf = substr_replace($buf, $bloque, $m[0][1], 0);
        }
    }

    $shim = micel_shim_js($slot);
    if (stripos($buf, '</head>') !== false) {
        return preg_replace('~</head>~i', $shim . '</head>', $buf, 1);
    }
    if (preg_match('~<body\b[^>]*>~i', $buf, $m, PREG_OFFSET_CAPTURE)) {
        $pos = $m[0][1] + strlen($m[0][0]);
        return substr_replace($buf, $shim, $pos, 0);
    }
    return $buf;
}

// Se ejecuta justo antes de enviar las cabeceras de CUALQUIER respuesta:
//   1) las redirecciones (Location) conservan el slot;
//   2) la cuenta con sesion iniciada queda anotada en la cookie informativa.
function micel_antes_de_cabeceras(): void {
    $slot = micel_slot();
    if ($slot === '') {
        return;
    }
    foreach (headers_list() as $h) {
        if (stripos($h, 'location:') === 0) {
            $destino = trim(substr($h, 9));
            $nuevo = micel_url_con_slot($destino, $slot);
            if ($nuevo !== $destino) {
                $codigo = http_response_code() ?: 302;
                header('Location: ' . $nuevo, true, $codigo);
            }
            break;
        }
    }
    if (isset($_SESSION['usuario_id'], $_SESSION['nombre'])) {
        $cuentas = micel_cuentas_leer();
        $previo = $cuentas[$slot] ?? null;
        $actual = ['n' => (string)$_SESSION['nombre'], 'r' => (int)($_SESSION['id_rol'] ?? 0), 'l' => (string)($_SESSION['rol'] ?? ''),
                   'u' => (int)$_SESSION['usuario_id'], 'h' => $previo['h'] ?? '', 'i' => (int)($_SESSION['sesion_id'] ?? 0)];
        if ($actual['h'] === '') {
            try { // hora en la zona horaria de la cuenta (por defecto Bogota)
                $actual['h'] = (new DateTime('now', new DateTimeZone((string)($_SESSION['zona_horaria'] ?? 'America/Bogota'))))->format('H:i');
            } catch (Throwable $e) {
                $actual['h'] = date('H:i');
            }
        }
        if ($previo !== $actual) {
            $cuentas[$slot] = $actual;
            micel_cuentas_guardar($cuentas);
        }
    }
}
