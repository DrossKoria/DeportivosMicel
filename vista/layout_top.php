<?php
// includes/layout_top.php
// Se espera que la pagina que incluye este archivo ya haya hecho session_start()
// y validado la sesion (validar_sesion_segura), y que defina $page_title y $active_page.
require_once __DIR__ . '/../modelo/i18n.php';

$nombre_sesion = $_SESSION['nombre'];
$rol_sesion = ucwords(str_replace('_', ' ', $_SESSION['rol']));
$avatar_sesion = $_SESSION['avatar_url'] ?? null;
$tema_sesion = $_SESSION['tema'] ?? 'claro';
$page_title = $page_title ?? 'Deportivos MICEL';
$active_page = $active_page ?? '';

function aria_actual_panel($pagina, $activa) {
    return $pagina === $activa ? ' aria-current="page"' : '';
}
function nav_activa($page, $active) {
    return $page === $active
        ? 'bg-primary/30 text-white font-medium'
        : 'text-white/80 hover:bg-white/10 hover:text-white transition-colors';
}
?>
<!DOCTYPE html>
<html lang="<?php echo ($_SESSION['idioma'] ?? 'es') === 'en' ? 'en' : 'es'; ?>" class="<?php echo $tema_sesion === 'oscuro' ? 'dark' : ''; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Deportivos MICEL — Panel de gestión e-commerce">
    <title><?php echo htmlspecialchars($page_title); ?> | MICEL</title>
    <link rel="icon" href="img/favicon-32.png" sizes="32x32" type="image/png">
    <link rel="icon" href="img/favicon-192.png" sizes="192x192" type="image/png">
    <link rel="apple-touch-icon" href="img/apple-touch-icon.png">
    <link href="css/fuentes.css?v=6" rel="stylesheet">
    <link href="css/tailwind-built.css?v=18" rel="stylesheet">
    <link href="css/esqueleto.css?v=1" rel="stylesheet">
    <?php if (($active_page ?? '') === 'temporadas'): ?><link href="css/temporadas.css?v=7" rel="stylesheet"><?php endif; ?>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; font-size: 22px; vertical-align: middle; }
        #sidebar.collapsed { width: 5rem; }
        #sidebar.collapsed .section-heading { display: none; }
        /* Menu contraido: el texto se esconde a la vista pero no al lector de pantalla (si no, el enlace se anuncia como "speed"). */
        #sidebar.collapsed .nav-text { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
        #sidebar.collapsed .nav-link { justify-content: center; }
        @media (max-width: 767px) {
            #sidebar { position: fixed; inset-y: 0; left: 0; z-index: 40; transform: translateX(-100%); transition: transform .25s ease; }
            #sidebar.mobile-open { transform: translateX(0); }
        }
        /* Tema oscuro: los colores de Tailwind son variables con valor claro y oscuro (ver tailwind.panel.config.js),
           asi que todas las clases cambian solas. Aqui solo queda lo que no es una clase de la paleta. */
        html.dark .bg-white { background-color: rgb(var(--c-surface-container-lowest)); }
        html.dark .shadow-sm, html.dark .shadow-lg { box-shadow: 0 1px 3px rgba(0,0,0,0.5); }
        /* Los <input>, <select> y <textarea> sin clase de fondo usan el blanco del navegador. */
        html.dark input, html.dark select, html.dark textarea {
            background-color: rgb(var(--c-surface-container-lowest));
            color: rgb(var(--c-on-surface));
            border-color: rgb(var(--c-outline-variant));
        }
        input::placeholder, textarea::placeholder { color: rgb(var(--c-outline)); opacity: 1; } /* el gris de la base de Tailwind daba 2,5:1; misma especificidad, y esta regla va despues */
        html.dark select option { background-color: rgb(var(--c-surface-container-lowest)); color: rgb(var(--c-on-surface)); }
        html.dark input:focus, html.dark select:focus, html.dark textarea:focus { background-color: rgb(var(--c-surface-container-low)); }
        /* Barras de desplazamiento con los colores del panel (no las grises del sistema): delgadas, redondeadas,
           con fondo transparente; al pasar el mouse toman el verde azulado de la marca. */
        ::-webkit-scrollbar { width: 10px; height: 10px; }
        ::-webkit-scrollbar-track, ::-webkit-scrollbar-corner { background: transparent; }
        ::-webkit-scrollbar-thumb { background: rgb(var(--c-outline-variant)); border-radius: 999px; border: 3px solid transparent; background-clip: padding-box; }
        ::-webkit-scrollbar-thumb:hover { background-color: rgb(var(--c-primary)); }
        ::-webkit-scrollbar-button { display: none; }
        #sidebar ::-webkit-scrollbar-thumb { background-color: rgba(255,255,255,.18); }
        #sidebar ::-webkit-scrollbar-thumb:hover { background-color: #00dcdd; }
        @supports (-moz-appearance: none) { /* Firefox solo entiende la version estandar */
            * { scrollbar-width: thin; scrollbar-color: rgb(var(--c-outline-variant)) transparent; }
            #sidebar * { scrollbar-color: rgba(255,255,255,.18) transparent; }
        }
        /* Reducir movimiento: se apaga lo decorativo (puntos que laten, zoom y desplazamientos al pasar el mouse,
           scroll suave); los cambios de color y los indicadores de carga se mantienen porque informan. */
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .animate-pulse { animation: none; }
            .group:hover .group-hover\:scale-110, .hover\:scale-110:hover, .hover\:-translate-y-1:hover { transform: none; }
        }
    </style>
    <script>
    // Convierte texto de la BD en texto inofensivo antes de meterlo con innerHTML
    // (nombres, dispositivo de una sesion, etc.): "<img onerror=...>" se muestra, no se ejecuta.
    function esc(t) { var d = document.createElement('div'); d.textContent = t == null ? '' : String(t); return d.innerHTML; }
    </script>
</head>
<body class="bg-background text-on-background min-h-screen">
<div class="flex h-screen overflow-hidden">

    <!-- Sidebar -->
    <aside id="sidebar" class="w-64 flex-shrink-0 bg-inverse-surface text-inverse-on-surface flex flex-col transition-all duration-300">
        <a href="index.php" class="py-3 flex items-center justify-center border-b border-white/10 flex-shrink-0">
            <img src="img/logo 2.png" alt="Deportivos Micel" class="w-[84px] h-auto object-contain">
        </a>
        <nav aria-label="Menú del panel" class="flex-1 overflow-y-auto py-4">
            <a href="index.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('dashboard', $active_page); ?>"<?php echo aria_actual_panel('dashboard', $active_page); ?>>
                <span class="material-symbols-outlined">speed</span>
                <span class="nav-text"><?php echo t('nav_panel'); ?></span>
            </a>

            <div class="section-heading px-6 mt-4 mb-1 text-[11px] font-bold tracking-wider text-white/60 uppercase"><?php echo t('nav_catalogo'); ?></div>
            <a href="productos.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('productos', $active_page); ?>"<?php echo aria_actual_panel('productos', $active_page); ?>>
                <span class="material-symbols-outlined">checkroom</span>
                <span class="nav-text"><?php echo t('nav_productos'); ?></span>
            </a>
            <?php if (es_administrador()): ?>
            <a href="categorias_marcas.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('categorias', $active_page); ?>"<?php echo aria_actual_panel('categorias', $active_page); ?>>
                <span class="material-symbols-outlined">sell</span>
                <span class="nav-text"><?php echo t('nav_categorias'); ?></span>
            </a>
            <a href="ofertas.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('ofertas', $active_page); ?>"<?php echo aria_actual_panel('ofertas', $active_page); ?>>
                <span class="material-symbols-outlined">percent</span>
                <span class="nav-text"><?php echo t('nav_ofertas'); ?></span>
            </a>
            <a href="temporadas.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('temporadas', $active_page); ?>"<?php echo aria_actual_panel('temporadas', $active_page); ?>>
                <span class="material-symbols-outlined">celebration</span>
                <span class="nav-text"><?php echo t('nav_temporadas'); ?></span>
            </a>
            <?php endif; ?>
            <a href="inventario.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('inventario', $active_page); ?>"<?php echo aria_actual_panel('inventario', $active_page); ?>>
                <span class="material-symbols-outlined">inventory_2</span>
                <span class="nav-text"><?php echo t('nav_inventario'); ?></span>
            </a>
            <a href="pedidos.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('pedidos', $active_page); ?>"<?php echo aria_actual_panel('pedidos', $active_page); ?>>
                <span class="material-symbols-outlined">design_services</span>
                <span class="nav-text"><?php echo t('nav_personalizar'); ?></span>
            </a>

            <div class="section-heading px-6 mt-4 mb-1 text-[11px] font-bold tracking-wider text-white/60 uppercase"><?php echo t('nav_ventas'); ?></div>
            <a href="rastreo.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('rastreo', $active_page); ?>"<?php echo aria_actual_panel('rastreo', $active_page); ?>>
                <span class="material-symbols-outlined">local_shipping</span>
                <span class="nav-text"><?php echo t('nav_rastreo'); ?></span>
            </a>
            <a href="pagos.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('pagos', $active_page); ?>"<?php echo aria_actual_panel('pagos', $active_page); ?>>
                <span class="material-symbols-outlined">receipt_long</span>
                <span class="nav-text"><?php echo t('nav_pagos'); ?></span>
            </a>

            <div class="section-heading px-6 mt-4 mb-1 text-[11px] font-bold tracking-wider text-white/60 uppercase"><?php echo t('nav_gestion'); ?></div>
            <?php if (es_administrador()): ?>
            <a href="usuarios.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('usuarios', $active_page); ?>"<?php echo aria_actual_panel('usuarios', $active_page); ?>>
                <span class="material-symbols-outlined">manage_accounts</span>
                <span class="nav-text"><?php echo t('nav_usuarios'); ?></span>
            </a>
            <?php endif; ?>
            <a href="pqrs.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('pqrs', $active_page); ?>"<?php echo aria_actual_panel('pqrs', $active_page); ?>>
                <span class="material-symbols-outlined">assignment</span>
                <span class="nav-text">PQRS</span>
            </a>
            <a href="resenas.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('resenas', $active_page); ?>"<?php echo aria_actual_panel('resenas', $active_page); ?>>
                <span class="material-symbols-outlined">star</span>
                <span class="nav-text"><?php echo t('nav_resenas'); ?></span>
            </a>
            <?php if (es_administrador()): ?>
            <a href="reportes.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('reportes', $active_page); ?>"<?php echo aria_actual_panel('reportes', $active_page); ?>>
                <span class="material-symbols-outlined">insights</span>
                <span class="nav-text"><?php echo t('nav_reportes'); ?></span>
            </a>
            <a href="auditoria.php" class="nav-link flex items-center gap-3 px-4 py-3 mx-2 rounded-lg <?php echo nav_activa('auditoria', $active_page); ?>"<?php echo aria_actual_panel('auditoria', $active_page); ?>>
                <span class="material-symbols-outlined">history</span>
                <span class="nav-text">Auditoría</span>
            </a>
            <?php endif; ?>
        </nav>
        <button id="sidebarCollapseBtn" type="button" aria-label="Contraer menú" aria-controls="sidebar" aria-expanded="true" class="flex-shrink-0 flex items-center justify-center h-12 border-t border-white/10 text-white/60 hover:text-white hover:bg-white/5 transition-colors">
            <span class="material-symbols-outlined" id="sidebarCollapseIcon" aria-hidden="true">chevron_left</span>
        </button>
    </aside>

    <div id="mobileOverlay" class="hidden fixed inset-0 bg-black/40 z-30 md:hidden"></div>

    <div class="flex-1 flex flex-col overflow-hidden">
        <!-- Topbar -->
        <header class="h-16 flex items-center justify-between px-4 md:px-6 bg-surface border-b border-outline-variant flex-shrink-0 relative z-20">
            <div class="flex items-center gap-3 flex-1">
                <button id="mobileMenuBtn" type="button" aria-label="Abrir menú" aria-controls="sidebar" aria-expanded="false" class="md:hidden text-on-surface-variant p-2 -ml-2 rounded-lg hover:bg-surface-container-high">
                    <span class="material-symbols-outlined">menu</span>
                </button>
                <div class="relative w-full max-w-md">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-lg">search</span>
                    <input type="text" id="panelSearchInput" autocomplete="off"
                           class="w-full bg-surface-container-low border-0 rounded-lg pl-10 pr-3 py-2 text-sm text-on-surface placeholder:text-on-surface-variant focus:ring-2 focus:ring-primary focus:outline-none"
                           placeholder="<?php echo htmlspecialchars(t('buscar_placeholder')); ?>">
                    <div id="panelSearchResults" class="hidden absolute left-0 right-0 top-full mt-1 bg-surface-container-lowest border border-surface-variant rounded-lg shadow-lg overflow-hidden z-30"></div>
                </div>
            </div>
            <div class="flex items-center gap-2 md:gap-4 flex-shrink-0">
                <div class="relative">
                    <button id="alertsDropdown" type="button" aria-label="Notificaciones" class="relative p-2 hover:bg-surface-container-high rounded-full transition-colors">
                        <span class="material-symbols-outlined text-on-surface-variant" aria-hidden="true">notifications</span>
                        <span id="alertsBadge" aria-hidden="true" class="hidden absolute -top-1 -right-1.5 bg-error text-on-error text-[11px] leading-none min-w-[18px] h-[18px] px-1 rounded-full items-center justify-center font-bold tabular-nums ring-2 ring-surface">0</span>
                    </button>
                    <div id="alertsPanel" class="hidden absolute right-0 top-full mt-2 w-80 bg-surface-container-lowest border border-surface-variant rounded-lg shadow-lg overflow-hidden z-30">
                        <div class="bg-primary text-on-primary px-4 py-2 text-sm font-bold"><?php echo t('notificaciones'); ?></div>
                        <div id="alertsList" class="max-h-80 overflow-y-auto divide-y divide-surface-variant" aria-busy="true">
                            <span class="sr-only">Cargando notificaciones</span>
                            <?php for ($i = 0; $i < 3; $i++): // esqueleto: la forma de una notificacion mientras llegan ?>
                            <div class="flex items-start gap-3 px-4 py-3" aria-hidden="true">
                                <span class="esqueleto esqueleto-circulo" style="width:1.25rem;height:1.25rem"></span>
                                <span class="flex-1 flex flex-col gap-2"><span class="esqueleto esqueleto-linea" style="width:35%"></span><span class="esqueleto esqueleto-linea" style="width:<?php echo 85 - $i * 12; ?>%"></span></span>
                            </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
                <div class="hidden sm:block h-8 w-px bg-outline-variant"></div>
                <div class="relative">
                    <button id="userDropdown" class="flex items-center gap-2">
                        <span class="hidden lg:inline text-sm text-on-surface-variant"><?php echo htmlspecialchars($nombre_sesion) . " · " . htmlspecialchars($rol_sesion); ?></span>
                        <div class="w-8 h-8 rounded-full bg-primary-container flex items-center justify-center text-on-primary-container font-bold text-sm overflow-hidden">
                            <?php if (!empty($avatar_sesion)): ?>
                                <img src="<?php echo htmlspecialchars($avatar_sesion); ?>" alt="Avatar" class="w-full h-full object-cover">
                            <?php else: ?>
                                <?php echo htmlspecialchars(mb_strtoupper(mb_substr($nombre_sesion, 0, 1))); /* mb_: con substr salia un simbolo roto en Ángela, Óscar... */ ?>
                            <?php endif; ?>
                        </div>
                    </button>
                    <div id="userMenuPanel" class="hidden absolute right-0 top-full mt-2 w-48 bg-surface-container-lowest border border-surface-variant rounded-lg shadow-lg overflow-hidden z-30">
                        <a href="perfil.php" class="flex items-center gap-2 px-4 py-2 text-sm text-on-surface hover:bg-surface-container-high"><span class="material-symbols-outlined text-lg">person</span> <?php echo t('perfil'); ?></a>
                        <a href="configuracion.php" class="flex items-center gap-2 px-4 py-2 text-sm text-on-surface hover:bg-surface-container-high"><span class="material-symbols-outlined text-lg">settings</span> <?php echo t('configuracion'); ?></a>
                        <hr class="border-surface-variant">
                        <a href="logout.php" id="logoutLink" class="flex items-center gap-2 px-4 py-2 text-sm text-error hover:bg-surface-container-high"><span class="material-symbols-outlined text-lg">logout</span> <?php echo t('cerrar_sesion'); ?></a>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-4 md:p-6">
