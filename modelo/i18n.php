<?php
// modelo/i18n.php
// Sistema minimo de traduccion. Por ahora cubre el menu lateral y la barra
// superior (lo que se ve en TODAS las paginas). El contenido propio de cada
// pagina (formularios, tablas, textos largos) sigue en español unicamente;
// traducir el sitio completo es un trabajo aparte mas grande.

$TRADUCCIONES = [
    'es' => [
        'nav_panel' => 'Panel Principal',
        'nav_catalogo' => 'Catálogo',
        'nav_productos' => 'Productos',
        'nav_categorias' => 'Categorías y Marcas',
        'nav_ofertas' => 'Ofertas y envío',
        'nav_temporadas' => 'Diseño de temporada',
        'nav_inventario' => 'Inventario',
        'nav_personalizar' => 'Personalizar y Pedidos',
        'nav_ventas' => 'Ventas',
        'nav_rastreo' => 'Rastreo de Pedido',
        'nav_pagos' => 'Pagos y Comprobantes',
        'nav_gestion' => 'Gestión',
        'nav_usuarios' => 'Usuarios y Roles',
        'nav_resenas' => 'Reseñas',
        'nav_reportes' => 'Reportes',
        'buscar_placeholder' => 'Buscar producto, pedido, cliente...',
        'notificaciones' => 'Notificaciones',
        'perfil' => 'Perfil',
        'configuracion' => 'Configuración',
        'cerrar_sesion' => 'Cerrar sesión',
    ],
    'en' => [
        'nav_panel' => 'Dashboard',
        'nav_catalogo' => 'Catalog',
        'nav_productos' => 'Products',
        'nav_categorias' => 'Categories & Brands',
        'nav_ofertas' => 'Sales & shipping',
        'nav_temporadas' => 'Seasonal design',
        'nav_inventario' => 'Inventory',
        'nav_personalizar' => 'Customize & Orders',
        'nav_ventas' => 'Sales',
        'nav_rastreo' => 'Order Tracking',
        'nav_pagos' => 'Payments & Receipts',
        'nav_gestion' => 'Management',
        'nav_usuarios' => 'Users & Roles',
        'nav_resenas' => 'Reviews',
        'nav_reportes' => 'Reports',
        'buscar_placeholder' => 'Search product, order, customer...',
        'notificaciones' => 'Notifications',
        'perfil' => 'Profile',
        'configuracion' => 'Settings',
        'cerrar_sesion' => 'Log out',
    ],
];

// Devuelve el texto traducido segun $_SESSION['idioma'] (por defecto 'es')
function t($clave) {
    global $TRADUCCIONES;
    $idioma = $_SESSION['idioma'] ?? 'es';
    if (!isset($TRADUCCIONES[$idioma])) {
        $idioma = 'es';
    }
    return $TRADUCCIONES[$idioma][$clave] ?? ($TRADUCCIONES['es'][$clave] ?? $clave);
}
