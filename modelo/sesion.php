<?php
require_once __DIR__ . '/zona_horaria.php'; // hora de Colombia en PHP (ver ese archivo)
require_once __DIR__ . '/textos.php';       // texto_estado() y otros textos para mostrar
// modelo/sesion.php
// RF7: Generacion de sesion segura (token de acceso) al validar credenciales,
// y validacion de ese token en cada pagina protegida, contra la tabla real "sesiones".
//
// Este archivo unifica lo que traia cada proyecto por separado:
//   - el panel de administracion aportaba el endurecimiento de cache/logout;
//   - la tienda del cliente aportaba las funciones de rol (es_cliente, bloquear_*).
// Ambos flujos de negocio se conservan intactos.

// Se llama justo despues de validar usuario/clave en login.php.
// Genera un token aleatorio criptograficamente seguro, lo guarda en la tabla
// sesiones junto con IP/dispositivo/expiracion, y lo deja tambien en $_SESSION.
function crear_sesion_segura($conexion, $id_usuario, $horas_expiracion = 8) {
    $token = bin2hex(random_bytes(32));
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $dispositivo = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Desconocido', 0, 150);

    $sql = $conexion->prepare(
        "INSERT INTO sesiones (ID_USUARIO, TOKEN, IP_ORIGEN, DISPOSITIVO, EXPIRA_EN, ACTIVA)
         VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? HOUR), 1)"
    );
    $sql->bind_param("isssi", $id_usuario, $token, $ip, $dispositivo, $horas_expiracion);
    $sql->execute();

    $_SESSION['usuario_id'] = $id_usuario;
    $_SESSION['sesion_id'] = $sql->insert_id; // fila en "sesiones" (para el menu de sesiones abiertas)
    $_SESSION['token'] = $token;
    return $token;
}

// Prefijo para llegar a la raiz del proyecto desde la pagina que se esta
// sirviendo: '' normalmente, pero '../' cuando una pagina compartida de la
// raiz (pedidos.php, pagos.php, rastreo.php, resenas.php, ver_factura.php,
// logout.php) se sirve "envuelta" desde cliente/ (esos archivos definen
// MICEL_ENVUELTO antes de incluir la pagina de la raiz).
function micel_raiz(): string {
    return defined('MICEL_ENVUELTO') ? '../' : '';
}

// Al iniciar sesion (o registrarse) se abre una CUENTA NUEVA: un slot con su
// propia cookie de sesion (MICEL_S_<slot>, ver config/cuentas.php). Nunca se
// reutiliza ni se pisa la sesion de otra cuenta, asi que puede haber varios
// clientes y varios miembros del personal logueados a la vez (incluso la misma
// persona varias veces) sin bloquearse entre si.
// $area se conserva por compatibilidad con login.php / register.php; ya no
// separa sesiones: el rol del usuario decide a que pantallas puede entrar.
function abrir_sesion_de_area(string $area = ''): void {
    // Lo que el invitado ya traia (sobre todo el carrito que armo antes de
    // iniciar sesion) pasa a la cuenta nueva y se vacia en el invitado, para
    // que no se clone en la siguiente cuenta que inicie sesion.
    $traspaso = $_SESSION ?? [];
    foreach (['usuario_id', 'token', 'csrf_token', 'ultima_actividad', 'nombre', 'correo', 'id_rol', 'rol',
              'avatar_url', 'tema', 'idioma', 'zona_horaria'] as $k) {
        unset($traspaso[$k]);
    }
    unset($_SESSION['carrito_pedido'], $_SESSION['ultimo_producto_seleccionado'], $_SESSION['mostrar_pago']);
    session_write_close();

    $slot = micel_nuevo_slot();
    session_name(MICEL_PREFIJO_COOKIE . $slot);
    session_id(session_create_id());
    session_start();
    $_COOKIE[MICEL_PREFIJO_COOKIE . $slot] = session_id();
    micel_fijar_slot($slot);
    $_SESSION = $traspaso;
}

// Se llama al inicio de cada pagina protegida. Valida que exista un token en
// $_SESSION y que corresponda a una fila ACTIVA y no vencida en "sesiones".
// Si algo no coincide, destruye la sesion de PHP y redirige al login.
//
// $ruta_login permite indicar la ruta relativa correcta hacia login.php desde
// donde se esta llamando: las paginas de la raiz usan el valor por defecto
// ('login.php'), pero las paginas dentro de cliente/ deben pasar '../login.php'.
// RNF 1.3: cierre automatico de sesion por 15 minutos de inactividad.
// Se guarda la marca de tiempo de la ultima peticion válida en la propia
// sesion de PHP; si pasan mas de 15 minutos sin que el usuario haga nada,
// la siguiente peticion invalida el token en la BD y lo manda al login.
const SESION_MINUTOS_INACTIVIDAD = 15;

// Anota en la tabla "sesiones" que esta sesion sigue activa (como maximo una
// vez por minuto, para no escribir en cada peticion). Alimenta la lista
// "Tus otras sesiones abiertas" del menu de la cuenta.
function micel_marcar_actividad($conexion): void {
    if (time() - (int)($_SESSION['actividad_bd'] ?? 0) < 60) {
        return;
    }
    try {
        $q = $conexion->prepare("UPDATE sesiones SET ULTIMA_ACTIVIDAD = NOW() WHERE ID_USUARIO = ? AND TOKEN = ?");
        $q->bind_param("is", $_SESSION['usuario_id'], $_SESSION['token']);
        $q->execute();
    } catch (mysqli_sql_exception $e) {
        // Bases importadas antes de que existiera la columna: no se rompe la pagina, solo no se anota.
        // Para activarla: ALTER TABLE sesiones ADD COLUMN ULTIMA_ACTIVIDAD datetime NOT NULL DEFAULT current_timestamp();
    }
    $_SESSION['actividad_bd'] = time();
}

function validar_sesion_segura($conexion, string $ruta_login = 'login.php') {
    // Las paginas compartidas que ahora tambien se sirven desde cliente/ (ver
    // cliente/pedidos.php, etc.) estan un nivel mas abajo: el login queda en '../'.
    if ($ruta_login === 'login.php') { $ruta_login = micel_raiz() . 'login.php'; }
    // Evita que el navegador muestre esta pagina desde el cache (bfcache) despues
    // de cerrar sesion al presionar "atras" — obliga a revalidar contra el servidor.
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
    header("Expires: 0");

    // Misma revision que la version suave; si falla, se cierra la sesion de PHP y se va al login.
    $habia_sesion = isset($_SESSION['usuario_id'], $_SESSION['token']);
    if (!sesion_cliente_opcional($conexion)) {
        micel_olvidar_slot(micel_slot());
        $_SESSION = [];
        session_destroy();
        header("Location: " . $ruta_login . ($habia_sesion ? (str_contains($ruta_login, '?') ? '&' : '?') . "expirada=1" : ''));
        exit();
    }
}

// Version "suave" de validar_sesion_segura(): para paginas publicas de la tienda
// (inicio, catalogo, producto, soporte) que deben verse SIN haber iniciado sesion.
// En vez de redirigir al login si no hay sesion valida, simplemente devuelve
// false y deja que la pagina siga como "invitado". Si SI habia una sesion pero
// ya vencio (inactividad o token invalido en BD), la limpia igual que la version
// estricta, para no dejar datos de sesion a medio invalidar.
// $renovar = false para consultas automaticas en segundo plano (ajax): revisan la sesion
// sin contar como actividad del usuario, asi la regla de 15 minutos sigue funcionando.
function sesion_cliente_opcional($conexion, bool $renovar = true): bool {
    if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['token'])) {
        return false;
    }

    $limite = SESION_MINUTOS_INACTIVIDAD * 60;
    if (isset($_SESSION['ultima_actividad']) && (time() - $_SESSION['ultima_actividad']) > $limite) {
        $sql = $conexion->prepare("UPDATE sesiones SET ACTIVA = 0 WHERE ID_USUARIO = ? AND TOKEN = ?");
        $sql->bind_param("is", $_SESSION['usuario_id'], $_SESSION['token']);
        $sql->execute();
        $_SESSION = [];
        return false;
    }

    // Tambien se exige que la cuenta siga ACTIVA y se toma el rol actual de la BD: dar de baja a
    // alguien o cambiarle el rol se aplica en su siguiente clic, no al volver a iniciar sesion.
    $sql = $conexion->prepare(
        "SELECT s.ID, u.ID_ROL, r.NOMBRE_ROL
         FROM sesiones s
         JOIN usuarios u ON u.ID = s.ID_USUARIO AND u.ACTIVO = 1
         JOIN roles r ON r.ID = u.ID_ROL
         WHERE s.ID_USUARIO = ? AND s.TOKEN = ? AND s.ACTIVA = 1 AND s.EXPIRA_EN > NOW()"
    );
    $sql->bind_param("is", $_SESSION['usuario_id'], $_SESSION['token']);
    $sql->execute();
    $valida = $sql->get_result()->fetch_assoc();

    if (!$valida) {
        $_SESSION = [];
        return false;
    }

    $_SESSION['id_rol'] = (int)$valida['ID_ROL'];
    $_SESSION['rol'] = $valida['NOMBRE_ROL'];
    if ($renovar) {
        $_SESSION['ultima_actividad'] = time();
        micel_marcar_actividad($conexion);
    }
    return true;
}

// ID_ROL = 1 corresponde siempre al rol "cliente" (ver register.php).
// Cualquier otro ID_ROL es personal interno (administrador, atencion_cliente, bodega, etc.).
const ID_ROL_CLIENTE = 1;

// Guarda para las ACCIONES (POST) de los controladores que se incluyen en paginas
// compartidas entre clientes y personal (pagos, rastreo, reseñas): ocultar un
// boton en la vista NO impide que un cliente arme la peticion a mano, asi que el
// controlador tiene que comprobar el rol por su cuenta. Un cliente (o alguien sin
// sesion) es devuelto a $volver con un mensaje y no se ejecuta nada.
function exigir_personal_interno(string $volver): void {
    if (!isset($_SESSION['usuario_id']) || es_cliente()) {
        $_SESSION['flash'] = ['clase' => 'bg-error-container text-on-error-container', 'texto' => 'No tienes permiso para realizar esta acción.'];
        header('Location: ' . $volver);
        exit();
    }
}

// true si el usuario logueado en esta sesion es un cliente (no personal interno).
function es_cliente() {
    return (int)($_SESSION['id_rol'] ?? 0) === ID_ROL_CLIENTE;
}

// ID_ROL = 2 es "administrador" (ver tabla roles). Los demas roles de personal
// interno (disenador, atencion_cliente, corte, confeccion) trabajan el dia a
// dia (productos, inventario, pedidos, pagos, rastreo, resenas) pero no deben
// entrar a gestion de usuarios, reportes financieros ni catalogo de categorias/marcas.
const ID_ROL_ADMINISTRADOR = 2;

function es_administrador(): bool {
    return (int)($_SESSION['id_rol'] ?? 0) === ID_ROL_ADMINISTRADOR;
}

// Se llama al inicio de las paginas de uso exclusivo del administrador
// (usuarios.php, reportes.php, categorias_marcas.php, etc.). Cualquier otro
// miembro del personal (que ya paso bloquear_clientes) es devuelto al panel.
function bloquear_no_administradores() {
    if (!es_administrador()) {
        header("Location: " . micel_raiz() . "index.php?sin_permiso=1");
        exit();
    }
}

// Se llama al inicio de las paginas de uso exclusivo del personal interno
// (ej. productos.php, inventario.php, usuarios.php). Si quien esta logueado
// es un cliente, lo saca de ahi y lo manda a su propia vista en vez de al
// panel administrativo.
function bloquear_clientes() {
    if (es_cliente()) {
        header("Location: " . (defined('MICEL_RUTA_TIENDA') ? MICEL_RUTA_TIENDA : micel_raiz() . 'cliente/inicio.php'));
        exit();
    }
}

// Se llama al inicio de las paginas exclusivas de clientes (carpeta cliente/).
// Si quien esta logueado es personal interno, lo manda de vuelta al panel.
function bloquear_personal(string $ruta_panel = '../index.php') {
    if (!es_cliente()) {
        header("Location: " . $ruta_panel);
        exit();
    }
}

// Se llama desde logout.php: invalida el token en la BD y destruye la sesion de PHP
// por completo, incluida la cookie, para que no quede ningun rastro reutilizable.
function cerrar_sesion_segura($conexion) {
    if (isset($_SESSION['usuario_id']) && isset($_SESSION['token'])) {
        $sql = $conexion->prepare("UPDATE sesiones SET ACTIVA = 0 WHERE ID_USUARIO = ? AND TOKEN = ?");
        $sql->bind_param("is", $_SESSION['usuario_id'], $_SESSION['token']);
        $sql->execute();
    }
    // Solo se cierra ESTA cuenta: las demas cuentas abiertas siguen intactas.
    $slot = micel_slot();
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
    if ($slot !== '') {
        micel_olvidar_slot($slot);
        micel_fijar_slot(''); // la redireccion de despues del logout ya no lleva ese slot
    }
}

// --- RNF 5.3: proteccion CSRF ---
// Un token aleatorio por sesion (no uno distinto por formulario) que viaja en
// cada <form method="POST"> como campo oculto y se valida en el controlador
// antes de tocar la base de datos.
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Se imprime dentro de cada <form method="POST"> de la aplicacion.
function csrf_campo(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES) . '">';
}

// Se llama al inicio de cada bloque de un controlador que procesa un POST
// (justo despues del if (!empty($_POST["btnXXX"]))). Si el token no viaja o
// no coincide con el de la sesion, corta la ejecucion antes de tocar la BD.
function validar_csrf(): void {
    $enviado = $_POST['csrf_token'] ?? '';
    if ($enviado === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $enviado)) {
        http_response_code(419);
        die('Token de seguridad invalido o expirado. Vuelve a cargar la pagina e intentalo de nuevo.');
    }
}

// Cambio de contraseña desde Configuracion (panel y tienda usan esta misma funcion).
// Devuelve null si se cambio, o el mensaje de error. Al cambiarla se cierran las DEMAS sesiones
// de la cuenta: si alguien tenia la sesion robada, queda fuera (igual que al restablecerla).
function cambiar_password_usuario($conexion, string $actual, string $nueva, string $confirmar): ?string {
    require_once __DIR__ . '/validaciones.php';
    if ($actual === '' || $nueva === '' || $confirmar === '') {
        return 'Completa los tres campos de la contraseña.';
    }
    $sql = $conexion->prepare("SELECT PASSWORD FROM usuarios WHERE ID = ?");
    $sql->bind_param("i", $_SESSION['usuario_id']);
    $sql->execute();
    $fila = $sql->get_result()->fetch_assoc();
    if (!$fila || !password_verify($actual, $fila['PASSWORD'])) {
        return 'La contraseña actual no es correcta.';
    }
    if (($error = validar_password($nueva)) !== null) {
        return $error; // misma politica que el registro y restablecer
    }
    if ($nueva !== $confirmar) {
        return 'La confirmación no coincide con la nueva contraseña.';
    }
    if ($nueva === $actual) {
        return 'La nueva contraseña debe ser diferente de la actual.';
    }
    $hash = password_hash($nueva, PASSWORD_DEFAULT);
    $sql = $conexion->prepare("UPDATE usuarios SET PASSWORD = ? WHERE ID = ?");
    $sql->bind_param("si", $hash, $_SESSION['usuario_id']);
    $sql->execute();
    $sql = $conexion->prepare("UPDATE sesiones SET ACTIVA = 0 WHERE ID_USUARIO = ? AND TOKEN <> ?");
    $sql->bind_param("is", $_SESSION['usuario_id'], $_SESSION['token']);
    $sql->execute();
    return null;
}
