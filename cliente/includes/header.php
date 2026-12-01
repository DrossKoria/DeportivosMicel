<?php
// cliente/includes/header.php
// Cabecera compartida por todas las paginas de la tienda del cliente.
// Se espera que la pagina que la incluye ya haya definido (opcionalmente)
// $page_title y $active_page ('inicio' | 'catalogo' | 'producto' | 'soporte' | 'pedidos' | 'perfil').
//
// $ruta_raiz    = prefijo para llegar a la raiz del proyecto desde el archivo que incluye esto.
// $ruta_cliente = prefijo para llegar a la carpeta cliente/ desde el archivo que incluye esto.
// Por defecto se asume que quien incluye este archivo vive dentro de cliente/ (como inicio.php,
// catalogo.php, etc.). Paginas de la raiz (como pedidos.php) deben definir ambas variables
// ANTES de hacer el include.
$ruta_raiz = $ruta_raiz ?? '../';
$ruta_cliente = $ruta_cliente ?? '';

if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../../config/seguridad.php'; // arranca la sesion de forma segura (HTTPS + cookies)
}
require_once __DIR__ . "/../../modelo/conexion.php";
require_once __DIR__ . "/../../modelo/sesion.php";
// La tienda ahora es publica: inicio, catalogo, producto y soporte se ven sin
// haber iniciado sesion. $logueado decide que se muestra en el menu de cuenta;
// las paginas que SI exigen sesion (perfil, configuracion) ponen
// $requiere_sesion = true ANTES de este include, para que la redirigida pase
// AQUI (antes de imprimir cualquier HTML) y no mas abajo, donde ya seria
// demasiado tarde para header().
$logueado = sesion_cliente_opcional($conexion);
if (!empty($requiere_sesion) && !$logueado) {
    header("Location: " . $ruta_raiz . "login.php");
    exit();
}
if ($logueado) {
    bloquear_personal(); // si quien entro es personal interno, lo regresa al panel administrativo
}

$page_title = $page_title ?? 'Deportivos MICEL';
// Diseño de temporada (modelo/temporadas.php). ?temporada=navidad lo muestra como vista previa sin guardarlo.
$temporada = temporada_actual($conexion, isset($_GET['temporada']) ? (string)$_GET['temporada'] : null);
// ¿Hay alguna oferta vigente? (enlaces "Ver ofertas" de la barra, el inicio y el catalogo)
$hay_ofertas = (bool)$conexion->query("SELECT 1 FROM ofertas o JOIN productos p ON p.NOMBRE = o.NOMBRE AND p.ID_MARCA = o.ID_MARCA
                                        WHERE p.PRODUCTO_ACTIVO = 1 AND o.INICIO <= NOW() AND o.FIN > NOW() LIMIT 1")->num_rows;
$temporada = temporada_sin_ofertas($temporada, $hay_ofertas); // sin ofertas vigentes, la temporada no promete descuentos
$active_page = $active_page ?? '';
$nombre_sesion = $_SESSION['nombre'] ?? '';

// Carrito de compra: es el mismo $_SESSION['carrito_pedido'] que usa pedidos.php,
// asi que se puede ver (y quitar articulos) desde cualquier pagina de la tienda.
$carrito_header = $_SESSION['carrito_pedido'] ?? [];
$carrito_cantidad_header = 0;
$carrito_total_header = 0;
foreach ($carrito_header as $item_carrito) {
    $carrito_cantidad_header += (int)$item_carrito['cantidad'];
    $carrito_total_header += $item_carrito['precio'] * $item_carrito['cantidad'];
}

function nav_link_cls($page, $active) {
    return $page === $active
        ? 'text-primary border-b-4 border-primary font-bold'
        : 'text-on-surface-variant hover:text-primary border-b-4 border-transparent hover:border-primary';
}

function aria_actual($page, $active) {
    return $page === $active ? ' aria-current="page"' : '';
}
function mobile_nav_cls($page, $active) {
    return $page === $active ? 'text-primary' : 'text-on-surface-variant hover:text-primary'; // gris de la paleta: 4,5:1 minimo
}
?>
<!DOCTYPE html>
<?php $tema_tienda = $logueado && ($_SESSION['tema'] ?? 'claro') === 'oscuro' ? 'dark' : ''; // mismo ajuste del panel (usuarios.TEMA) ?>
<html lang="es" class="<?php echo $tema_tienda; ?>"<?php echo $temporada ? ' data-temporada="' . $temporada['clave'] . '"' : ''; ?>>
<head>
<meta charset="utf-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="Deportivos MICEL — Tienda en línea">
<title><?php echo htmlspecialchars($page_title); ?> · Deportivos MICEL</title>
<!-- Estilos generados con tailwind.config.js (ver ese archivo para regenerarlos) y fuentes locales -->
<link rel="icon" href="<?php echo $ruta_raiz; ?>img/favicon-32.png" sizes="32x32" type="image/png">
<link rel="icon" href="<?php echo $ruta_raiz; ?>img/favicon-192.png" sizes="192x192" type="image/png">
<link rel="apple-touch-icon" href="<?php echo $ruta_raiz; ?>img/apple-touch-icon.png">
<link href="<?php echo $ruta_raiz; ?>css/fuentes.css?v=6" rel="stylesheet">
<link href="<?php echo $ruta_raiz; ?>css/tienda.css?v=19" rel="stylesheet">
<link href="<?php echo $ruta_raiz; ?>css/esqueleto.css?v=1" rel="stylesheet">
<link href="<?php echo $ruta_raiz; ?>css/temporadas.css?v=7" rel="stylesheet">
<style>
    body { font-family: 'Inter', sans-serif; background-color: rgb(var(--c-background)); color: rgb(var(--c-on-background)); }
    .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; vertical-align: middle; }
    .material-symbols-outlined.filled { font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    .kinetic-accent { position: relative; }
    .kinetic-accent::after {
        content: ''; position: absolute; bottom: -4px; left: 0; width: 100%; height: 4px;
        background-color: #21feff; transform: skewX(-15deg);
    }
    .glass-card {
        background: rgb(var(--c-surface-container-lowest)); border: 1px solid rgb(var(--c-surface-variant));
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -1px rgba(0,0,0,0.06);
    }
    /* El bloque de avatar+nombre es un boton, no texto: que no se comporte como seleccionable */
    .cuenta-trigger { user-select: none; -webkit-user-select: none; cursor: pointer; }
    /* Barras de desplazamiento con los colores de la tienda (igual que en el panel): delgadas, redondeadas,
       fondo transparente y el verde azulado de la marca al pasar el mouse. */
    ::-webkit-scrollbar { width: 10px; height: 10px; }
    ::-webkit-scrollbar-track, ::-webkit-scrollbar-corner { background: transparent; }
    ::-webkit-scrollbar-thumb { background: rgb(var(--c-outline-variant)); border-radius: 999px; border: 3px solid transparent; background-clip: padding-box; }
    ::-webkit-scrollbar-thumb:hover { background-color: rgb(var(--c-primary)); }
    ::-webkit-scrollbar-button { display: none; }
    @supports (-moz-appearance: none) { * { scrollbar-width: thin; scrollbar-color: rgb(var(--c-outline-variant)) transparent; } }
    /* Texto de ejemplo de los campos: el gris por defecto (#9ca3af) daba 2,5:1; este da 5,3:1. */
    input::placeholder, textarea::placeholder { color: rgb(var(--c-outline)); opacity: 1; }
    /* Reducir movimiento: se apaga lo decorativo (puntos que laten, zoom y desplazamientos al pasar el mouse,
       scroll suave); los cambios de color y los indicadores de carga se mantienen porque informan. */
    @media (prefers-reduced-motion: reduce) {
        html { scroll-behavior: auto; }
        .animate-pulse { animation: none; }
        .group:hover .group-hover\:scale-110, .hover\:scale-110:hover, .hover\:-translate-y-1:hover { transform: none; }
    }
    /* Tema oscuro (el cliente lo elige en Configuracion, igual que el personal en el panel). Los colores de la paleta
       cambian solos (variables de tailwind.colores.js); aqui solo va lo que no es una clase de la paleta. */
    html.dark .bg-white { background-color: rgb(var(--c-surface-container-lowest)); }
    html.dark .shadow-sm, html.dark .shadow-md, html.dark .shadow-lg, html.dark .glass-card { box-shadow: 0 1px 3px rgba(0,0,0,.5); }
    /* Campos del complemento de formularios: traen fondo blanco y borde gris propios. */
    html.dark :is(input:not([type=checkbox]):not([type=radio]):not([type=range]), select, textarea) {
        background-color: rgb(var(--c-surface-container-lowest)); color: rgb(var(--c-on-surface)); border-color: rgb(var(--c-outline-variant));
    }
    html.dark :is(input[type=checkbox], input[type=radio]):not(:checked) { background-color: rgb(var(--c-surface-container-lowest)); border-color: rgb(var(--c-outline)); }
    html.dark select option { background-color: rgb(var(--c-surface-container-lowest)); color: rgb(var(--c-on-surface)); }
    html.dark input[type=date]::-webkit-calendar-picker-indicator { filter: invert(1); }
    /* Logos de pago a color (VISA, Mastercard, Nequi, PSE...) son oscuros: en tema oscuro van sobre una placa blanca,
       como en la tarjeta fisica; si no, desaparecian contra el fondo. Las versiones "-blanco" ya estan hechas para fondo oscuro. */
    /* Parrafos sin una palabra sola en la ultima linea (navegadores que lo soportan; los demas lo ignoran). */
    p { text-wrap: pretty; }
    html.dark .logo-marca:not([src*="-blanco"]) { background-color: #fff; border-radius: .375rem; padding: .125rem .2rem; }
</style>
</head>
<body class="antialiased min-h-screen flex flex-col pb-16 md:pb-0">
<?php if ($temporada): ?>
<!-- Barra de la temporada (Black Friday, Navidad...): la configura el administrador en el panel -->
<div class="barra-temporada w-full text-center text-xs sm:text-sm font-bold px-4 py-1.5 sm:py-2 flex flex-wrap items-center justify-center gap-x-3 gap-y-0.5">
    <span class="material-symbols-outlined text-lg hidden sm:inline-block" aria-hidden="true"><?php echo $temporada['icono']; ?></span>
    <span><?php echo htmlspecialchars($temporada['mensaje']); ?></span>
    <a href="<?php echo $ruta_cliente; ?>catalogo.php<?php echo $hay_ofertas ? '?ofertas=1' : ''; ?>" class="inline-block py-1.5 -my-1.5 px-1 underline underline-offset-2 whitespace-nowrap"><?php echo $hay_ofertas ? 'Ver ofertas' : 'Ver catálogo'; ?></a>
</div>
<?php endif; ?>

<!-- Navegación de escritorio -->
<header class="hidden md:flex justify-between items-center px-8 h-20 w-full z-50 sticky top-0 bg-white border-b border-surface-variant">
    <div class="flex items-center gap-8">
        <a class="flex-shrink-0 flex items-center gap-2" href="<?php echo $ruta_cliente; ?>inicio.php">
            <img alt="Deportivos MICEL" class="h-12 w-auto object-contain dark:hidden" src="<?php echo $ruta_raiz; ?>img/logo.png"><img alt="Deportivos MICEL" class="h-12 w-auto object-contain hidden dark:block" src="<?php echo $ruta_raiz; ?>img/logo 2.png">
        </a>
    </div>
    <nav aria-label="Principal" class="hidden lg:flex gap-8 absolute left-1/2 transform -translate-x-1/2">
        <a class="<?php echo nav_link_cls('inicio', $active_page); ?> text-sm pb-1 transition-colors"<?php echo aria_actual('inicio', $active_page); ?> href="<?php echo $ruta_cliente; ?>inicio.php">Inicio</a>
        <a class="<?php echo nav_link_cls('catalogo', $active_page); ?> text-sm pb-1 transition-colors"<?php echo aria_actual('catalogo', $active_page); ?> href="<?php echo $ruta_cliente; ?>catalogo.php">Catálogo</a>
        <?php if ($logueado): ?>
        <a class="<?php echo nav_link_cls('pedidos', $active_page); ?> text-sm pb-1 transition-colors"<?php echo aria_actual('pedidos', $active_page); ?> href="<?php echo $ruta_cliente; ?>pedidos.php">Personalización y Pedidos</a>
        <a class="<?php echo nav_link_cls('rastreo', $active_page); ?> text-sm pb-1 transition-colors"<?php echo aria_actual('rastreo', $active_page); ?> href="<?php echo $ruta_cliente; ?>rastreo.php">Rastreo</a>
        <?php endif; ?>
        <a class="<?php echo nav_link_cls('resenas', $active_page); ?> text-sm pb-1 transition-colors"<?php echo aria_actual('resenas', $active_page); ?> href="<?php echo $ruta_cliente; ?>resenas.php">Reseñas</a>
        <a class="<?php echo nav_link_cls('soporte', $active_page); ?> text-sm pb-1 transition-colors"<?php echo aria_actual('soporte', $active_page); ?> href="<?php echo $ruta_cliente; ?>soporte.php">Soporte</a>
    </nav>
    <div class="flex items-center gap-2">
        <!-- Carrito: visible en toda la tienda, con la cantidad de articulos agregados -->
        <div class="relative">
            <button type="button" id="carritoBtn"
                    class="relative w-11 h-11 flex items-center justify-center rounded-full hover:bg-surface-container transition-colors focus:outline-none"
                    aria-haspopup="true" aria-expanded="false" aria-label="Ver carrito">
                <span class="material-symbols-outlined text-2xl text-on-surface" data-icon="shopping_cart">shopping_cart</span>
                <?php if ($carrito_cantidad_header > 0): ?>
                <span class="insignia-carrito absolute top-1 right-1 bg-primary text-on-primary text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center"><?php echo $carrito_cantidad_header; ?></span>
                <?php endif; ?>
            </button>
            <div id="carritoMenu" class="hidden absolute right-0 mt-2 w-80 bg-white border border-outline-variant rounded-lg shadow-lg z-50 overflow-hidden">
                <div class="px-4 py-3 border-b border-outline-variant flex justify-between items-center">
                    <h3 class="font-bold text-on-surface text-sm">Tu carrito</h3>
                    <span class="texto-articulos-carrito text-xs text-on-surface-variant"><?php echo $carrito_cantidad_header; ?> artículo<?php echo $carrito_cantidad_header === 1 ? '' : 's'; ?></span>
                </div>
                <?php if (empty($carrito_header)): ?>
                    <div class="px-4 py-8 text-center">
                        <span class="material-symbols-outlined text-3xl text-outline mb-2 block" data-icon="shopping_cart">shopping_cart</span>
                        <p class="text-sm text-on-surface-variant mb-3">Tu carrito está vacío.</p>
                        <a href="<?php echo $ruta_cliente; ?>catalogo.php" class="text-primary text-sm font-bold hover:underline">Ver catálogo</a>
                    </div>
                <?php else: ?>
                    <div class="max-h-72 overflow-y-auto divide-y divide-outline-variant">
                        <?php foreach ($carrito_header as $i => $item_carrito): ?>
                            <div class="px-4 py-3 flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-on-surface truncate"><?php echo htmlspecialchars($item_carrito['nombre']); ?></p>
                                    <p class="text-xs text-on-surface-variant">
                                        <?php echo htmlspecialchars($item_carrito['talla'] . ' / ' . $item_carrito['color']); ?>
                                        <?php if (!empty($item_carrito['estampado_nombre'])): ?> · <?php echo htmlspecialchars($item_carrito['estampado_nombre']); ?><?php endif; ?>
                                        · x<?php echo (int)$item_carrito['cantidad']; ?>
                                    </p>
                                </div>
                                <div class="flex flex-col items-end gap-1 flex-shrink-0">
                                    <span class="text-sm font-bold text-on-surface">$<?php echo number_format($item_carrito['precio'] * $item_carrito['cantidad'], 0, ',', '.'); ?></span>
                                    <form method="POST" action="<?php echo $ruta_cliente; ?>pedidos.php" class="m-0"><?php echo csrf_campo(); ?>
                                        <button type="submit" name="quitar_item" value="<?php echo $i; ?>" class="text-xs text-error hover:underline">Quitar</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="px-4 py-3 border-t border-outline-variant bg-surface-container-low">
                        <div class="flex justify-between items-center mb-3">
                            <span class="text-sm font-bold text-on-surface">Total</span>
                            <span class="total-carrito-header text-base font-bold text-primary">$<?php echo number_format($carrito_total_header, 0, ',', '.'); ?></span>
                        </div>
                        <a href="<?php echo $ruta_cliente; ?>pedidos.php#pagar"
                           onclick="return irAPagarOAvisar(event)"
                           class="block text-center bg-primary text-on-primary py-2.5 rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors">Ir a pagar</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Menu de cuenta: click en el avatar despliega Perfil / Configuración / Mis pagos / Cerrar sesión.
             Si no hay sesion (tienda publica), se muestra un enlace directo a Iniciar sesion en su lugar. -->
        <?php if ($logueado): ?>
        <div class="relative">
            <button type="button" id="cuentaBtn"
                    class="cuenta-trigger flex items-center gap-2 pl-4 border-l border-surface-variant focus:outline-none rounded-none py-1"
                    aria-haspopup="true" aria-expanded="false">
                <span class="w-9 h-9 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-bold text-sm">
                    <?php echo htmlspecialchars(mb_strtoupper(mb_substr($nombre_sesion, 0, 1))); ?>
                </span>
                <span class="text-sm font-medium text-on-surface hidden xl:inline"><?php echo htmlspecialchars($nombre_sesion); ?></span>
                <span class="material-symbols-outlined text-lg text-on-surface-variant" data-icon="expand_more">expand_more</span>
            </button>
            <div id="cuentaMenu" class="hidden absolute right-0 mt-2 w-56 bg-white border border-outline-variant rounded-lg shadow-lg py-2 z-50">
                <a href="<?php echo $ruta_cliente; ?>perfil.php" class="flex items-center gap-3 px-4 py-2 text-sm text-on-surface hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-lg text-on-surface-variant" data-icon="person">person</span>
                    Perfil
                </a>
                <a href="<?php echo $ruta_cliente; ?>configuracion.php" class="flex items-center gap-3 px-4 py-2 text-sm text-on-surface hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-lg text-on-surface-variant" data-icon="settings">settings</span>
                    Configuraciones
                </a>
                <a href="<?php echo $ruta_cliente; ?>mis-pedidos.php" class="flex items-center gap-3 px-4 py-2 text-sm text-on-surface hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-lg text-on-surface-variant" data-icon="receipt_long">receipt_long</span>
                    Mis compras
                </a>
                <a href="<?php echo $ruta_cliente; ?>pagos.php" class="flex items-center gap-3 px-4 py-2 text-sm text-on-surface hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-lg text-on-surface-variant" data-icon="payments">payments</span>
                    Mis pagos
                </a>
                <hr class="my-2 border-outline-variant">
                <a href="<?php echo $ruta_cliente; ?>logout.php" class="flex items-center gap-3 px-4 py-2 text-sm text-error hover:bg-error-container/40 transition-colors">
                    <span class="material-symbols-outlined text-lg" data-icon="logout">logout</span>
                    Cerrar sesión
                </a>
            </div>
        </div>
        <?php else: ?>
        <a href="<?php echo $ruta_raiz; ?>login.php" class="flex items-center gap-2 pl-4 border-l border-surface-variant text-sm font-bold text-primary hover:text-surface-tint transition-colors">
            <span class="material-symbols-outlined text-xl" data-icon="login">login</span>
            <span class="hidden xl:inline">Iniciar sesión</span>
        </a>
        <?php endif; ?>
    </div>
</header>

<!-- Barra superior movil: el header de escritorio esta oculto por completo en
     este ancho (hidden md:flex), asi que sin esto no habria forma de llegar a
     Perfil / Configuracion / Mis pagos / Cerrar sesion desde el celular. La
     barra inferior (mas abajo) cubre la navegacion principal; esta cubre cuenta y carrito. -->
<header class="md:hidden flex justify-between items-center px-4 h-16 w-full z-50 sticky top-0 bg-white border-b border-surface-variant">
    <a class="flex-shrink-0 flex items-center gap-2" href="<?php echo $ruta_cliente; ?>inicio.php">
        <img alt="Deportivos MICEL" class="h-9 w-auto object-contain dark:hidden" src="<?php echo $ruta_raiz; ?>img/logo.png"><img alt="Deportivos MICEL" class="h-9 w-auto object-contain hidden dark:block" src="<?php echo $ruta_raiz; ?>img/logo 2.png">
    </a>
    <div class="flex items-center gap-1">
        <a href="<?php echo $ruta_cliente; ?>pedidos.php#pagar"
           onclick="return irAPagarOAvisar(event)"
           class="relative w-10 h-10 flex items-center justify-center rounded-full hover:bg-surface-container transition-colors" aria-label="Ver carrito">
            <span class="material-symbols-outlined text-2xl text-on-surface" data-icon="shopping_cart">shopping_cart</span>
            <?php if ($carrito_cantidad_header > 0): ?>
            <span class="insignia-carrito absolute top-1 right-1 bg-primary text-on-primary text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center"><?php echo $carrito_cantidad_header; ?></span>
            <?php endif; ?>
        </a>
        <?php if ($logueado): ?>
        <div class="relative">
            <button type="button" id="cuentaBtnMobile"
                    class="cuenta-trigger w-10 h-10 flex items-center justify-center rounded-full hover:bg-surface-container focus:outline-none"
                    aria-haspopup="true" aria-expanded="false" aria-label="Menu de cuenta">
                <span class="w-8 h-8 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-bold text-xs">
                    <?php echo htmlspecialchars(mb_strtoupper(mb_substr($nombre_sesion, 0, 1))); ?>
                </span>
            </button>
            <div id="cuentaMenuMobile" class="hidden absolute right-0 mt-2 w-56 bg-white border border-outline-variant rounded-lg shadow-lg py-2 z-50">
                <a href="<?php echo $ruta_cliente; ?>perfil.php" class="flex items-center gap-3 px-4 py-2 text-sm text-on-surface hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-lg text-on-surface-variant" data-icon="person">person</span>
                    Perfil
                </a>
                <a href="<?php echo $ruta_cliente; ?>configuracion.php" class="flex items-center gap-3 px-4 py-2 text-sm text-on-surface hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-lg text-on-surface-variant" data-icon="settings">settings</span>
                    Configuraciones
                </a>
                <a href="<?php echo $ruta_cliente; ?>mis-pedidos.php" class="flex items-center gap-3 px-4 py-2 text-sm text-on-surface hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-lg text-on-surface-variant" data-icon="receipt_long">receipt_long</span>
                    Mis compras
                </a>
                <a href="<?php echo $ruta_cliente; ?>pagos.php" class="flex items-center gap-3 px-4 py-2 text-sm text-on-surface hover:bg-surface-container transition-colors">
                    <span class="material-symbols-outlined text-lg text-on-surface-variant" data-icon="payments">payments</span>
                    Mis pagos
                </a>
                <hr class="my-2 border-outline-variant">
                <a href="<?php echo $ruta_cliente; ?>logout.php" class="flex items-center gap-3 px-4 py-2 text-sm text-error hover:bg-error-container/40 transition-colors">
                    <span class="material-symbols-outlined text-lg" data-icon="logout">logout</span>
                    Cerrar sesión
                </a>
            </div>
        </div>
        <?php else: ?>
        <a href="<?php echo $ruta_raiz; ?>login.php" class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-surface-container transition-colors" aria-label="Iniciar sesión">
            <span class="material-symbols-outlined text-2xl text-primary" data-icon="login">login</span>
        </a>
        <?php endif; ?>
    </div>
</header>
<script>
(function () {
    function activarMenu(idBoton, idMenu) {
        var btn = document.getElementById(idBoton);
        var menu = document.getElementById(idMenu);
        if (!btn || !menu) return;
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var abierto = !menu.classList.contains('hidden');
            // cierra cualquier otro menu abierto antes de abrir este
            document.querySelectorAll('.menu-desplegable-cuenta').forEach(function (m) { m.classList.add('hidden'); });
            menu.classList.toggle('hidden', abierto);
            btn.setAttribute('aria-expanded', abierto ? 'false' : 'true');
        });
    }
    document.getElementById('carritoMenu').classList.add('menu-desplegable-cuenta');
    // cuentaMenu / cuentaMenuMobile solo existen en el DOM si hay sesion iniciada
    // (ver el if ($logueado) de este mismo archivo) -- por eso se revisan antes.
    if (document.getElementById('cuentaMenu')) {
        document.getElementById('cuentaMenu').classList.add('menu-desplegable-cuenta');
    }
    if (document.getElementById('cuentaMenuMobile')) {
        document.getElementById('cuentaMenuMobile').classList.add('menu-desplegable-cuenta');
    }
    activarMenu('carritoBtn', 'carritoMenu');
    activarMenu('cuentaBtn', 'cuentaMenu');
    activarMenu('cuentaBtnMobile', 'cuentaMenuMobile');

    document.addEventListener('click', function (e) {
        document.querySelectorAll('.menu-desplegable-cuenta').forEach(function (menu) {
            var boton = menu.previousElementSibling;
            if (!menu.classList.contains('hidden') && !menu.contains(e.target) && e.target !== boton && !boton.contains(e.target)) {
                menu.classList.add('hidden');
                if (boton) boton.setAttribute('aria-expanded', 'false');
            }
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.menu-desplegable-cuenta').forEach(function (menu) { menu.classList.add('hidden'); });
        }
    });
})();
</script>

<!-- Navegación móvil (barra inferior) -->
<nav aria-label="Navegación móvil" class="md:hidden fixed bottom-0 w-full z-50 flex justify-around items-center h-16 px-2 bg-white border-t border-surface-variant shadow-lg">
    <a class="flex flex-col items-center justify-center <?php echo mobile_nav_cls('inicio', $active_page); ?> transition-colors"<?php echo aria_actual('inicio', $active_page); ?> href="<?php echo $ruta_cliente; ?>inicio.php">
        <span class="material-symbols-outlined mb-0.5" data-icon="home">home</span>
        <span class="text-[11px] font-medium">Inicio</span>
    </a>
    <a class="flex flex-col items-center justify-center <?php echo mobile_nav_cls('catalogo', $active_page); ?> transition-colors"<?php echo aria_actual('catalogo', $active_page); ?> href="<?php echo $ruta_cliente; ?>catalogo.php">
        <span class="material-symbols-outlined mb-0.5" data-icon="inventory_2">inventory_2</span>
        <span class="text-[11px] font-medium">Catálogo</span>
    </a>
    <?php if ($logueado): ?>
    <a class="flex flex-col items-center justify-center relative <?php echo mobile_nav_cls('pedidos', $active_page); ?> transition-colors"<?php echo aria_actual('pedidos', $active_page); ?> href="<?php echo $ruta_cliente; ?>pedidos.php">
        <span class="material-symbols-outlined mb-0.5" data-icon="dashboard_customize">dashboard_customize</span>
        <?php if ($carrito_cantidad_header > 0): ?>
        <span class="absolute top-0 right-6 bg-primary text-on-primary text-[9px] font-bold w-4 h-4 rounded-full flex items-center justify-center"><?php echo $carrito_cantidad_header; ?></span>
        <?php endif; ?>
        <span class="text-[11px] font-medium">Pedidos</span>
    </a>
    <a class="flex flex-col items-center justify-center <?php echo mobile_nav_cls('rastreo', $active_page); ?> transition-colors"<?php echo aria_actual('rastreo', $active_page); ?> href="<?php echo $ruta_cliente; ?>rastreo.php">
        <span class="material-symbols-outlined mb-0.5" data-icon="local_shipping">local_shipping</span>
        <span class="text-[11px] font-medium">Rastreo</span>
    </a>
    <?php endif; ?>
    <a class="flex flex-col items-center justify-center <?php echo mobile_nav_cls('soporte', $active_page); ?> transition-colors"<?php echo aria_actual('soporte', $active_page); ?> href="<?php echo $ruta_cliente; ?>soporte.php">
        <span class="material-symbols-outlined mb-0.5" data-icon="contact_support">contact_support</span>
        <span class="text-[11px] font-medium">Soporte</span>
    </a>
</nav>

<!-- Aviso de "necesitas iniciar sesion para comprar": se muestra en vez de
     navegar cuando un invitado intenta ir a pagar, escribir una reseña, etc.
     Se puede cerrar sin perder lo que llevaba en el carrito (nada se pierde,
     el carrito sigue guardado en la sesion). -->
<div id="modalLoginRequerido" class="hidden fixed inset-0 bg-black/50 z-[60] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-6 max-w-sm w-full text-center shadow-xl">
        <div class="w-14 h-14 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center mx-auto mb-4">
            <span class="material-symbols-outlined text-3xl" data-icon="lock">lock</span>
        </div>
        <h2 class="text-lg font-bold text-on-surface mb-2">Necesitas iniciar sesión</h2>
        <p id="textoAvisoLoginRequerido" class="text-sm text-on-surface-variant mb-6">Para poder comprar en esta página necesitas iniciar sesión primero. Tranquilo, lo que ya tienes en el carrito no se pierde.</p>
        <div class="flex flex-col gap-2">
            <a href="<?php echo $ruta_raiz; ?>login.php" class="bg-primary text-on-primary py-2.5 rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors">Iniciar sesión</a>
            <button type="button" onclick="document.getElementById('modalLoginRequerido').classList.add('hidden')" class="text-on-surface-variant text-sm font-medium py-2 hover:text-on-surface transition-colors">Cerrar</button>
        </div>
    </div>
</div>
<script>
    var USUARIO_LOGUEADO_JS = <?php echo $logueado ? 'true' : 'false'; ?>;
    var MENSAJE_LOGIN_COMPRA = 'Para poder comprar en esta página necesitas iniciar sesión primero. Tranquilo, lo que ya tienes en el carrito no se pierde.';
    // "mensaje" es opcional: si no se le pasa nada, usa el texto de comprar
    // (el caso mas comun); cada contexto distinto (reseñas, etc.) le puede
    // pasar su propio texto en vez de reusar el de "comprar".
    function avisarLoginRequerido(mensaje) {
        document.getElementById('textoAvisoLoginRequerido').textContent = mensaje || MENSAJE_LOGIN_COMPRA;
        document.getElementById('modalLoginRequerido').classList.remove('hidden');
    }
    // Se usa en los enlaces de "Ir a pagar": si hay sesion, sigue de largo
    // (abre el paso de pago con la funcion normal de pedidos.php); si no,
    // cancela la navegacion y muestra el aviso en su lugar.
    function irAPagarOAvisar(e) {
        if (!USUARIO_LOGUEADO_JS) {
            if (e) { e.preventDefault(); }
            avisarLoginRequerido(); // mensaje por defecto (comprar)
            return false;
        }
        if (typeof mostrarSeccionPago === 'function') { mostrarSeccionPago(); }
        return true;
    }
</script>

<main class="flex-grow bg-surface">
