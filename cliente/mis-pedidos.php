<?php
// cliente/mis-pedidos.php
// "Mis compras" del cliente (estilo Mercado Libre, con el diseño de la tienda): buscador, filtros por fecha, estado y
// categoria, aviso de productos que esperan opinion y una fila por compra con "Volver a comprar" y "Ver detalle".
// El detalle de cada compra esta en detalle-compra.php.
$page_title = "Mis compras";
$active_page = "mis_pedidos";
$requiere_sesion = true; // antes del include: header.php redirige al login si no hay sesion
require_once __DIR__ . "/includes/header.php";
require_once __DIR__ . "/includes/helpers.php";
require_once __DIR__ . "/../modelo/fecha.php";

const COMPRAS_POR_PAGINA = 10;
$uid = (int)$_SESSION['usuario_id'];
$buscar = trim((string)($_GET['q'] ?? ''));
$FECHAS = ['' => 'Cualquier fecha', '30' => 'Últimos 30 días', '90' => 'Últimos 3 meses', 'anio' => 'Este año', 'anterior' => 'El año pasado'];
$fecha = isset($FECHAS[$_GET['fecha'] ?? '']) ? (string)($_GET['fecha'] ?? '') : '';
$ESTADOS = ['' => 'Todos los estados', 'Preparacion' => 'En preparación', 'Despacho' => 'Despachado', 'En Ruta' => 'En camino', 'Entregado' => 'Entregado', 'Cancelado' => 'Cancelado'];
$estado = isset($ESTADOS[$_GET['estado'] ?? '']) ? (string)($_GET['estado'] ?? '') : '';
$categoria = (int)($_GET['cat'] ?? 0);
$categorias = $conexion->query("SELECT ID, NOMBRE FROM categoria WHERE ACTIVA = 1 ORDER BY NOMBRE")->fetch_all(MYSQLI_ASSOC);

// Filtros (siempre con parametros, nunca concatenando lo que llega en la URL)
$where = "pe.ID_USUARIO = ?"; $tipos = "i"; $params = [$uid];
if ($buscar !== '') {
    $where .= " AND (pe.ID = ? OR EXISTS (SELECT 1 FROM detalle_pedido d JOIN productos p ON p.ID = d.ID_PRODUCTOS JOIN marcas m ON m.ID = p.ID_MARCA
                     WHERE d.ID_PEDIDO = pe.ID AND (p.NOMBRE LIKE ? OR m.NOMBRE LIKE ?)))";
    $like = '%' . $buscar . '%';
    array_push($params, (int)ltrim($buscar, '#'), $like, $like); $tipos .= "iss";
}
if ($fecha === '30' || $fecha === '90') { $where .= " AND pe.FECHA_DE_CREACION >= NOW() - INTERVAL ? DAY"; $params[] = (int)$fecha; $tipos .= "i"; }
if ($fecha === 'anio') { $where .= " AND YEAR(pe.FECHA_DE_CREACION) = YEAR(NOW())"; }
if ($fecha === 'anterior') { $where .= " AND YEAR(pe.FECHA_DE_CREACION) = YEAR(NOW()) - 1"; }
if ($estado !== '') { $where .= " AND ep.NOMBRE = ?"; $params[] = $estado; $tipos .= "s"; }
if ($categoria > 0) {
    $where .= " AND EXISTS (SELECT 1 FROM detalle_pedido d JOIN productos p ON p.ID = d.ID_PRODUCTOS WHERE d.ID_PEDIDO = pe.ID AND p.ID_CATEGORIA = ?)";
    $params[] = $categoria; $tipos .= "i";
}

$s = $conexion->prepare("SELECT COUNT(*) FROM pedidos pe JOIN estados_pedidos ep ON ep.ID = pe.ID_ESTADO WHERE $where");
$s->bind_param($tipos, ...$params); $s->execute();
$total = (int)$s->get_result()->fetch_row()[0];
$paginas = max(1, (int)ceil($total / COMPRAS_POR_PAGINA));
$pagina = min(max(1, (int)($_GET['pagina'] ?? 1)), $paginas);
$desde = ($pagina - 1) * COMPRAS_POR_PAGINA;
$limite = COMPRAS_POR_PAGINA;

$s = $conexion->prepare(
    "SELECT pe.ID, pe.TOTAL, pe.FECHA_DE_CREACION, ep.NOMBRE AS ESTADO, pg.ESTADO_PAGO,
            (SELECT COUNT(*) FROM detalle_pedido d WHERE d.ID_PEDIDO = pe.ID) AS LINEAS
     FROM pedidos pe JOIN estados_pedidos ep ON ep.ID = pe.ID_ESTADO LEFT JOIN pagos pg ON pg.ID_PEDIDO = pe.ID
     WHERE $where ORDER BY pe.FECHA_DE_CREACION DESC, pe.ID DESC LIMIT ? OFFSET ?");
$s->bind_param($tipos . "ii", ...array_merge($params, [$limite, $desde]));
$s->execute();
$compras = $s->get_result()->fetch_all(MYSQLI_ASSOC);

// Primer producto de cada compra (foto y nombre de la fila) y si sigue a la venta (para "Volver a comprar").
$primeros = [];
if ($compras) {
    $ids = array_column($compras, 'ID');
    $s = $conexion->prepare(
        "SELECT d.ID_PEDIDO, d.ID_PRODUCTOS, p.NOMBRE, p.IMAGEN_URL, p.PRODUCTO_ACTIVO, c.NOMBRE AS CATEGORIA
         FROM detalle_pedido d JOIN productos p ON p.ID = d.ID_PRODUCTOS JOIN categoria c ON c.ID = p.ID_CATEGORIA
         WHERE d.ID_PEDIDO IN (" . implode(',', array_fill(0, count($ids), '?')) . ") ORDER BY d.ID");
    $s->bind_param(str_repeat('i', count($ids)), ...$ids); $s->execute();
    foreach ($s->get_result()->fetch_all(MYSQLI_ASSOC) as $f) { $primeros[$f['ID_PEDIDO']] ??= $f; }
}

// Productos entregados que todavia no tienen la opinion de este cliente.
$s = $conexion->prepare(
    "SELECT DISTINCT p.ID, p.NOMBRE, p.IMAGEN_URL, c.NOMBRE AS CATEGORIA
     FROM pedidos pe JOIN estados_pedidos ep ON ep.ID = pe.ID_ESTADO JOIN detalle_pedido d ON d.ID_PEDIDO = pe.ID
     JOIN productos p ON p.ID = d.ID_PRODUCTOS JOIN categoria c ON c.ID = p.ID_CATEGORIA
     WHERE pe.ID_USUARIO = ? AND ep.NOMBRE = 'Entregado' AND p.PRODUCTO_ACTIVO = 1
       AND NOT EXISTS (SELECT 1 FROM `reseñas` r WHERE r.ID_USUARIO = pe.ID_USUARIO AND r.ID_PRODUCTO = p.ID)");
$s->bind_param("i", $uid); $s->execute();
$sin_opinion = $s->get_result()->fetch_all(MYSQLI_ASSOC);

$ESTADO_VISTA = [ // texto y color del punto de estado
    'Preparacion' => ['En preparación', '#f59e0b'], 'Despacho' => ['Despachado', '#0ea5e9'], 'En Ruta' => ['En camino', '#0ea5e9'],
    'Entregado' => ['Entregado', '#16a34a'], 'Cancelado' => ['Cancelado', '#9ca3af'],
];
$MESES = [1 => 'ene.', 'feb.', 'mar.', 'abr.', 'may.', 'jun.', 'jul.', 'ago.', 'sep.', 'oct.', 'nov.', 'dic.'];
$fecha_compra = function (string $f) use ($MESES) {
    $t = strtotime($f);
    return (int)date('j', $t) . ' de ' . $MESES[(int)date('n', $t)] . (date('Y', $t) !== date('Y') ? ' de ' . date('Y', $t) : '');
};
$filtrar = function (array $cambios) {
    $q = array_filter(array_merge($_GET, $cambios, ['pagina' => $cambios['pagina'] ?? null]), fn($v) => $v !== null && $v !== '' && $v !== 0);
    unset($q['s']);
    return 'mis-pedidos.php' . ($q ? '?' . http_build_query($q) : '');
};
$hay_filtros = $buscar !== '' || $fecha !== '' || $estado !== '' || $categoria > 0;
$select = 'appearance-none bg-transparent bg-none border-0 shadow-none pr-7 pl-1 py-2 text-sm font-bold text-on-surface cursor-pointer focus:outline-none focus:ring-2 focus:ring-primary rounded';
?>

<section class="max-w-5xl mx-auto px-4 md:px-8 py-10 md:py-12">
    <h1 class="text-2xl md:text-3xl font-bold text-on-surface mb-5">Mis compras</h1>

    <form method="GET" class="flex flex-col md:flex-row md:items-center gap-3 mb-6" role="search">
        <div class="relative flex-1 md:max-w-md">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline" aria-hidden="true">search</span>
            <input type="search" name="q" value="<?php echo htmlspecialchars($buscar); ?>" maxlength="100" placeholder="Busca por compra, producto o marca…" aria-label="Buscar en mis compras"
                   class="w-full pl-10 pr-4 py-2.5 bg-surface-container-lowest border border-outline-variant rounded-full text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
        </div>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
            <?php foreach ([['fecha', 'Fecha de compra', $FECHAS, $fecha], ['estado', 'Estado', $ESTADOS, $estado]] as [$nombre, $rotulo, $opciones, $actual]): ?>
                <label class="relative inline-flex items-center"><span class="sr-only"><?php echo $rotulo; ?></span>
                    <select name="<?php echo $nombre; ?>" onchange="this.form.submit()" class="<?php echo $select; ?>">
                        <?php foreach ($opciones as $v => $t): ?><option value="<?php echo htmlspecialchars($v); ?>" <?php echo $actual === (string)$v ? 'selected' : ''; ?>><?php echo $v === '' ? $rotulo : $t; ?></option><?php endforeach; ?>
                    </select>
                    <span class="material-symbols-outlined absolute right-0 pointer-events-none text-on-surface-variant text-lg" aria-hidden="true">expand_more</span>
                </label>
            <?php endforeach; ?>
            <label class="relative inline-flex items-center"><span class="sr-only">Categoría</span>
                <select name="cat" onchange="this.form.submit()" class="<?php echo $select; ?>">
                    <option value="">Categorías</option>
                    <?php foreach ($categorias as $c): ?><option value="<?php echo (int)$c['ID']; ?>" <?php echo $categoria === (int)$c['ID'] ? 'selected' : ''; ?>><?php echo htmlspecialchars(mb_convert_case($c['NOMBRE'], MB_CASE_TITLE)); ?></option><?php endforeach; ?>
                </select>
                <span class="material-symbols-outlined absolute right-0 pointer-events-none text-on-surface-variant text-lg" aria-hidden="true">expand_more</span>
            </label>
            <?php if ($hay_filtros): ?><a href="mis-pedidos.php" class="text-sm font-bold text-primary hover:underline">Quitar filtros</a><?php endif; ?>
        </div>
    </form>

    <?php if ($sin_opinion): $primero = $sin_opinion[0]; ?>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-xl shadow-sm px-4 py-3 mb-4 flex items-center gap-3">
            <span class="relative flex-shrink-0 w-14 h-10">
                <span class="absolute left-0 top-0 w-10 h-10 rounded-full border border-outline-variant bg-white overflow-hidden flex items-center justify-center">
                    <?php echo !empty($primero['IMAGEN_URL']) ? producto_imagen_html($primero['IMAGEN_URL'], $ruta_raiz, $primero['CATEGORIA'], $primero['NOMBRE'], (int)$primero['ID'], 'w-full h-full object-contain', '') : ''; ?>
                </span>
                <span class="absolute left-6 top-0 w-10 h-10 rounded-full border border-outline-variant bg-white flex items-center justify-center text-[#f5a524]">
                    <span class="material-symbols-outlined filled" aria-hidden="true">star</span></span>
            </span>
            <p class="flex-1 text-sm text-on-surface"><b><?php echo count($sin_opinion); ?></b> <?php echo count($sin_opinion) === 1 ? 'producto espera tu opinión' : 'productos esperan tu opinión'; ?></p>
            <a href="resenas.php?opinar=<?php echo (int)$primero['ID']; ?>#dejar-opinion" class="bg-primary-container/40 text-on-primary-container font-bold text-sm px-5 py-2 rounded-lg hover:bg-primary-container transition-colors">Opinar</a>
        </div>
    <?php endif; ?>

    <?php if (!$compras): ?>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-xl px-6 py-14 text-center">
            <span class="material-symbols-outlined text-5xl text-outline" aria-hidden="true">shopping_bag</span>
            <?php if ($hay_filtros): ?>
                <p class="text-on-surface font-bold mt-3">No encontramos compras con esos filtros</p>
                <a href="mis-pedidos.php" class="inline-block mt-4 text-primary font-bold hover:underline">Ver todas mis compras</a>
            <?php else: ?>
                <p class="text-on-surface font-bold mt-3">Todavía no tienes compras</p>
                <p class="text-on-surface-variant text-sm mt-1">Elige tu equipo en el catálogo y personalízalo a tu gusto.</p>
                <a href="catalogo.php" class="inline-block mt-5 bg-primary text-on-primary px-6 py-2.5 rounded-lg font-bold text-sm hover:bg-surface-tint transition-colors">Ver catálogo</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <ul class="bg-surface-container-lowest border border-outline-variant rounded-xl shadow-sm divide-y divide-outline-variant overflow-hidden">
        <?php foreach ($compras as $c): $pr = $primeros[$c['ID']] ?? null; [$txt_estado, $color] = $ESTADO_VISTA[$c['ESTADO']] ?? [$c['ESTADO'], '#9ca3af']; ?>
            <li class="px-4 py-4 flex flex-col sm:flex-row sm:items-center gap-4 hover:bg-surface-container-low transition-colors">
                <a href="detalle-compra.php?id=<?php echo (int)$c['ID']; ?>" class="flex items-center gap-4 flex-1 min-w-0 group">
                    <span class="relative w-20 h-20 rounded-lg bg-white border border-outline-variant flex items-center justify-center overflow-hidden flex-shrink-0">
                        <?php if ($pr && !empty($pr['IMAGEN_URL'])): echo producto_imagen_html($pr['IMAGEN_URL'], $ruta_raiz, $pr['CATEGORIA'], $pr['NOMBRE'], (int)$pr['ID_PRODUCTOS'], 'w-full h-full object-contain p-1', '');
                        else: ?><span class="material-symbols-outlined text-3xl text-outline" aria-hidden="true">image</span><?php endif; ?>
                        <?php if ((int)$c['LINEAS'] > 1): ?><span class="absolute bottom-1 right-1 bg-inverse-surface text-inverse-on-surface text-[10px] font-bold px-1.5 rounded">+<?php echo (int)$c['LINEAS'] - 1; ?></span><?php endif; ?>
                    </span>
                    <span class="min-w-0">
                        <span class="flex items-center gap-1.5 text-xs font-bold" style="color:<?php echo $color; ?>">
                            <span class="w-2 h-2 rounded-full inline-block" style="background:<?php echo $color; ?>" aria-hidden="true"></span><span class="text-on-surface"><?php echo $txt_estado; ?></span>
                            <?php if ($c['ESTADO_PAGO'] === 'PENDIENTE' && $c['ESTADO'] !== 'Cancelado'): ?><span class="text-on-surface-variant font-normal">· pago pendiente</span><?php endif; ?>
                        </span>
                        <span class="block font-medium text-on-surface group-hover:text-primary truncate"><?php echo htmlspecialchars($pr['NOMBRE'] ?? 'Pedido #' . $c['ID']); ?>
                            <?php if ((int)$c['LINEAS'] > 1): ?><span class="text-on-surface-variant font-normal">y <?php echo (int)$c['LINEAS'] - 1; ?> más</span><?php endif; ?></span>
                        <span class="block text-xs text-on-surface-variant mt-0.5">Comprado el <?php echo $fecha_compra($c['FECHA_DE_CREACION']); ?> | $<?php echo number_format((float)$c['TOTAL'], 0, ',', '.'); ?> · Pedido #<?php echo (int)$c['ID']; ?></span>
                    </span>
                </a>
                <span class="flex items-center gap-4 sm:justify-end flex-shrink-0 pl-24 sm:pl-0">
                    <?php if ($pr && (int)$pr['PRODUCTO_ACTIVO'] === 1): ?>
                        <a href="producto.php?id=<?php echo (int)$pr['ID_PRODUCTOS']; ?>" class="text-sm font-bold text-primary hover:underline">Volver a comprar</a>
                    <?php endif; ?>
                    <a href="detalle-compra.php?id=<?php echo (int)$c['ID']; ?>" class="bg-primary-container/40 text-on-primary-container font-bold text-sm px-4 py-2 rounded-lg hover:bg-primary-container transition-colors whitespace-nowrap">Ver detalle</a>
                </span>
            </li>
        <?php endforeach; ?>
        </ul>

        <?php if ($paginas > 1): ?>
            <nav class="flex items-center justify-between mt-5 text-sm text-on-surface-variant" aria-label="Páginas de compras">
                <span><?php echo $total; ?> compras · página <?php echo $pagina; ?> de <?php echo $paginas; ?></span>
                <span class="flex gap-2">
                    <?php if ($pagina > 1): ?><a href="<?php echo htmlspecialchars($filtrar(['pagina' => $pagina - 1])); ?>" class="px-3 py-1.5 rounded-lg border border-outline-variant hover:bg-surface-container-high">‹ Anterior</a><?php endif; ?>
                    <?php if ($pagina < $paginas): ?><a href="<?php echo htmlspecialchars($filtrar(['pagina' => $pagina + 1])); ?>" class="px-3 py-1.5 rounded-lg border border-outline-variant hover:bg-surface-container-high">Siguiente ›</a><?php endif; ?>
                </span>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
