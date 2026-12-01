<?php
// tests/procedimientos_test.php - Prueba los 30 procedimientos almacenados del CRUD (Matriz CRUD).
// Uso:  php tests/procedimientos_test.php
// Trabaja en una base de prueba aparte ("<DB_NAME>_proc_test", creada desde sql/deportivos_micel.sql):
// nunca toca la base real.

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

// Sin argumento corre los dos modos: con procedimientos (MySQL/MariaDB) y en modo compatibilidad PHP (TiDB).
$MODO = $argv[1] ?? '';
if ($MODO === '') {
    $fallo = 0;
    foreach (['procedimientos', 'php'] as $m) {
        echo "== modo $m\n";
        passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . $m, $rc);
        $fallo |= $rc;
    }
    exit($fallo ? 1 : 0);
}

require_once __DIR__ . '/../config/entorno.php';
require_once __DIR__ . '/_sql.php';
$_ENV['DB_NAME'] = env('DB_NAME', 'deportivos_micel') . '_proc_test';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$srv = db_conectar('');
$srv->query("DROP DATABASE IF EXISTS `{$_ENV['DB_NAME']}`");
$srv->query("CREATE DATABASE `{$_ENV['DB_NAME']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
$srv->select_db($_ENV['DB_NAME']);
$srv->set_charset('utf8mb4');
sql_ejecutar_archivo($srv, __DIR__ . '/../sql/deportivos_micel.sql');
if ($MODO === 'php') {
    // Como en TiDB: la base no tiene procedimientos y la tienda debe detectarlo sola.
    foreach ($srv->query("SELECT ROUTINE_NAME FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = DATABASE()")->fetch_all() as [$r]) {
        $srv->query("DROP PROCEDURE `$r`");
    }
}
$_ENV['DB_PROCEDIMIENTOS'] = ''; // automatico
$srv->close();

require_once __DIR__ . '/../config/db.php'; // $conn apunta a la base de prueba y carga db_llamar()
$c = $conn;
$c->query("SET time_zone = '-05:00'");

$ok = 0; $fallos = 0;
function t(string $nombre, bool $cond): void {
    global $ok, $fallos;
    if ($cond) { $ok++; } else { $fallos++; echo "FALLA: $nombre\n"; }
}
function uno(string $sql) { global $c; return $c->query($sql)->fetch_row()[0] ?? null; }
function falla_con(callable $f): int { try { $f(); return 0; } catch (mysqli_sql_exception $e) { return $e->getCode(); } }

if ($MODO === 'php') {
    t('sin procedimientos se activa el modo compatibilidad', db_procedimientos_instalados($c) === 0 && !db_usa_procedimientos($c));
} else {
    t('estan los 30 procedimientos y se usan', db_procedimientos_instalados($c) === DB_PROCEDIMIENTOS_ESPERADOS && db_usa_procedimientos($c));
}
require_once __DIR__ . '/../modelo/procedimientos_php.php';
t('cada procedimiento tiene su version PHP', count(procedimientos_php()) === DB_PROCEDIMIENTOS_ESPERADOS);

// ---------------- Usuarios ----------------
$hash = password_hash('Prueba2026', PASSWORD_DEFAULT);
$u = db_llamar_id($c, 'sp_usuario_insertar', [4, 'Ana Prueba Ñúñez', '1012000111', 'CC', 'ana.proc@mail.co', $hash, 'Bogotá', '3001112233', 1]);
t('usuario: insertar devuelve el ID', $u > 0 && uno("SELECT NOMBRE FROM usuarios WHERE ID = $u") === 'Ana Prueba Ñúñez');
t('usuario: correo repetido -> error 1062', falla_con(fn() => db_llamar($c, 'sp_usuario_insertar',
    [4, 'Otra', '1012000999', 'CC', 'ana.proc@mail.co', $hash, null, null, 1])) === 1062);
$c->query("UPDATE usuarios SET INTENTOS_FALLIDOS = 5, BLOQUEADO_HASTA = NOW() + INTERVAL 1 HOUR WHERE ID = $u");
db_llamar($c, 'sp_usuario_actualizar', [$u, 4, 'Ana Editada', '1012000111', 'CC', 'ana.proc@mail.co', 'Medellín', null, 1, null]);
t('usuario: actualizar sin clave conserva clave y bloqueo', uno("SELECT PASSWORD FROM usuarios WHERE ID = $u") === $hash
    && uno("SELECT INTENTOS_FALLIDOS FROM usuarios WHERE ID = $u") == 5 && uno("SELECT CIUDAD FROM usuarios WHERE ID = $u") === 'Medellín');
$hash2 = password_hash('Nueva2026x', PASSWORD_DEFAULT);
db_llamar($c, 'sp_usuario_actualizar', [$u, 4, 'Ana Editada', '1012000111', 'CC', 'ana.proc@mail.co', 'Medellín', null, 1, $hash2]);
t('usuario: actualizar con clave nueva la cambia y quita el bloqueo', uno("SELECT PASSWORD FROM usuarios WHERE ID = $u") === $hash2
    && uno("SELECT INTENTOS_FALLIDOS FROM usuarios WHERE ID = $u") == 0 && uno("SELECT BLOQUEADO_HASTA FROM usuarios WHERE ID = $u") === null);
t('usuario: dar de baja (logica)', db_llamar_afectadas($c, 'sp_usuario_cambiar_estado', [$u, 0]) === 1
    && uno("SELECT ACTIVO FROM usuarios WHERE ID = $u") == 0 && uno("SELECT COUNT(*) FROM usuarios WHERE ID = $u") == 1);
db_llamar($c, 'sp_usuario_cambiar_estado', [$u, 1]);
$total = (int)db_llamar($c, 'sp_usuarios_contar', [0, ''])[0]['N'];
t('usuarios: contar = COUNT(*)', $total === (int)uno("SELECT COUNT(*) FROM usuarios"));
t('usuarios: contar con busqueda y rol', (int)db_llamar($c, 'sp_usuarios_contar', [4, 'ana.proc'])[0]['N'] === 1);
$lista = db_llamar($c, 'sp_usuarios_listar', [0, '', 'nombre_asc', 5, 0]);
t('usuarios: listar pagina 5 ordenada por nombre', count($lista) === min(5, $total)
    && array_column($lista, 'NOMBRE') === array_column($c->query("SELECT NOMBRE FROM usuarios ORDER BY NOMBRE, ID LIMIT 5")->fetch_all(MYSQLI_ASSOC), 'NOMBRE'));
$p2 = db_llamar($c, 'sp_usuarios_listar', [0, '', 'correo_desc', 3, 3]);
t('usuarios: listar con OFFSET y orden descendente', count($p2) === 3 && strcmp($p2[0]['CORREO'], $p2[2]['CORREO']) >= 0);

// ---------------- Categorias ----------------
$cat = db_llamar_id($c, 'sp_categoria_insertar', ['Categoría Prueba', 'Descripción de prueba']);
t('categoria: insertar', $cat > 0 && uno("SELECT ACTIVA FROM categoria WHERE ID = $cat") == 1);
t('categoria: actualizar', db_llamar_afectadas($c, 'sp_categoria_actualizar', [$cat, 'Categoría Editada', null]) === 1
    && uno("SELECT NOMBRE FROM categoria WHERE ID = $cat") === 'Categoría Editada');
db_llamar($c, 'sp_categoria_cambiar_estado', [$cat, 0]);
t('categoria: desactivar (logica)', uno("SELECT ACTIVA FROM categoria WHERE ID = $cat") == 0);
db_llamar($c, 'sp_categoria_cambiar_estado', [$cat, 1]);
$cats = db_llamar($c, 'sp_categorias_listar');
t('categorias: listar trae todas con su conteo', count($cats) === (int)uno("SELECT COUNT(*) FROM categoria") && isset($cats[0]['TOTAL_PRODUCTOS']));

// ---------------- Marcas ----------------
$marca = db_llamar_id($c, 'sp_marca_insertar', ['Marca Prueba', 'Colombia']);
t('marca: insertar', $marca > 0);
t('marca: actualizar', db_llamar_afectadas($c, 'sp_marca_actualizar', [$marca, 'Marca Editada', null]) === 1);
$marcas = db_llamar($c, 'sp_marcas_listar');
t('marcas: listar', count($marcas) === (int)uno("SELECT COUNT(*) FROM marcas"));

// ---------------- Productos ----------------
$talla = (int)uno("SELECT ID FROM tamaños ORDER BY ID LIMIT 1");
$talla2 = (int)uno("SELECT ID FROM tamaños ORDER BY ID LIMIT 1 OFFSET 1");
$color = (int)uno("SELECT ID FROM colores ORDER BY ID LIMIT 1");
$p1 = db_llamar_id($c, 'sp_producto_insertar', [$cat, $talla, $color, $marca, 'SKU-PRUEBA-1', 'Camiseta Procedimiento', 'Desc', null, 0, 10, 50000.0]);
$p2id = db_llamar_id($c, 'sp_producto_insertar', [$cat, $talla2, $color, $marca, null, 'Camiseta Procedimiento', 'Desc', null, 0, 3, 50000.0]);
t('producto: insertar dos variantes', $p1 > 0 && $p2id > $p1);
t('marca: no se borra si tiene productos (FK 1451)', falla_con(fn() => db_llamar($c, 'sp_marca_eliminar', [$marca])) === 1451);
$c->query("INSERT INTO ofertas (NOMBRE, ID_MARCA, PORCENTAJE, INICIO, FIN) VALUES ('Camiseta Procedimiento', $marca, 10, NOW(), NOW() + INTERVAL 1 DAY)");
db_llamar($c, 'sp_producto_actualizar', ['Camiseta Procedimiento', $marca, $cat, $marca, 'Camiseta Renombrada', 'Nueva desc', 1, 60000.0]);
t('producto: actualizar datos comunes en todas las variantes', (int)uno("SELECT COUNT(*) FROM productos WHERE NOMBRE = 'Camiseta Renombrada' AND PRECIO = 60000") === 2);
t('producto: la oferta sigue al nombre nuevo', (int)uno("SELECT COUNT(*) FROM ofertas WHERE NOMBRE = 'Camiseta Renombrada' AND ID_MARCA = $marca") === 1);
db_llamar($c, 'sp_producto_cambiar_foto', ['Camiseta Renombrada', $marca, 'img/productos/x.png', null]);
t('producto: cambiar foto (las que no tenian)', (int)uno("SELECT COUNT(*) FROM productos WHERE NOMBRE = 'Camiseta Renombrada' AND IMAGEN_URL = 'img/productos/x.png'") === 2);
db_llamar($c, 'sp_producto_variante_actualizar', [$p1, 'SKU-NUEVO', -15]);
t('producto: ajuste de stock nunca queda negativo', uno("SELECT STOCK_ACTUAL FROM productos WHERE ID = $p1") == 0 && uno("SELECT SKU_CODIGO FROM productos WHERE ID = $p1") === 'SKU-NUEVO');
db_llamar($c, 'sp_producto_variante_actualizar', [$p1, 'SKU-NUEVO', 8]);
db_llamar($c, 'sp_producto_variante_desactivar', [$p2id]);
t('producto: desactivar una variante', uno("SELECT PRODUCTO_ACTIVO FROM productos WHERE ID = $p2id") == 0);
$n = (int)db_llamar($c, 'sp_productos_contar', [0, ''])[0]['N'];
t('productos: contar agrupa por nombre y marca', $n === (int)uno("SELECT COUNT(*) FROM (SELECT 1 FROM productos WHERE PRODUCTO_ACTIVO = 1 GROUP BY NOMBRE, ID_MARCA) x"));
t('productos: contar con busqueda por SKU', (int)db_llamar($c, 'sp_productos_contar', [$cat, 'SKU-NUEVO'])[0]['N'] === 1);
$lp = db_llamar($c, 'sp_productos_listar', [0, '', 'precio_desc', 50, 0]);
t('productos: listar ordenado por precio', count($lp) === $n && (float)$lp[0]['PRECIO_MIN'] >= (float)end($lp)['PRECIO_MIN']);

// ---------------- Pedidos y envios ----------------
$metodo = (int)uno("SELECT ID FROM metodo_pagos WHERE NOMBRE = 'Efectivo'");
$ped = db_llamar_id($c, 'sp_pedido_insertar', [$u, $metodo, 128000.0, 'Nota', 8000.0]);
t('pedido: insertar con costo de envio', $ped > 0 && uno("SELECT COSTO_ENVIO FROM pedidos_envio WHERE ID_PEDIDO = $ped") == 8000 && uno("SELECT ID_ESTADO FROM pedidos WHERE ID = $ped") == 1);
db_llamar($c, 'sp_pedido_agregar_item', [$ped, $p1, null, 2, 60000.0]);
t('pedido: agregar item descuenta stock y calcula subtotal', uno("SELECT STOCK_ACTUAL FROM productos WHERE ID = $p1") == 6
    && uno("SELECT SUBTOTAL FROM detalle_pedido WHERE ID_PEDIDO = $ped") == 120000);
t('pedido: sin stock suficiente -> error (SIGNAL 45000)', falla_con(fn() => db_llamar($c, 'sp_pedido_agregar_item', [$ped, $p1, null, 99, 60000.0])) === 1644
    && uno("SELECT STOCK_ACTUAL FROM productos WHERE ID = $p1") == 6);
$pago = db_llamar_id($c, 'sp_pago_insertar', [$ped, $metodo, 128000.0, 'EFE-PRUEBA-1']);
t('pago: insertar pendiente', $pago > 0 && uno("SELECT ESTADO_PAGO FROM pagos WHERE ID = $pago") === 'PENDIENTE');
$env = db_llamar_id($c, 'sp_envio_insertar', [$ped, 'GU-PROC-0001', 'Servientrega', 'Calle 1 # 2-3', 'Bogotá', '2026-12-10', 'Pedido confirmado']);
t('envio: insertar con su primer seguimiento', $env > 0 && uno("SELECT COUNT(*) FROM seguimiento_envios WHERE ID_ENVIO = $env AND ESTADO = 'Preparacion'") == 1);
db_llamar($c, 'sp_envio_avanzar', [$env, 'Despacho']);
t('envio: avanzar cambia envio, seguimiento y estado del pedido', uno("SELECT ESTADO_ACTUAL FROM envios WHERE ID = $env") === 'Despacho'
    && uno("SELECT ep.NOMBRE FROM pedidos p JOIN estados_pedidos ep ON ep.ID = p.ID_ESTADO WHERE p.ID = $ped") === 'Despacho'
    && uno("SELECT COUNT(*) FROM seguimiento_envios WHERE ID_ENVIO = $env") == 2);
$lped = db_llamar($c, 'sp_pedidos_listar', [20]);
t('pedidos: listar trae el pedido nuevo primero', (int)$lped[0]['ID'] === $ped && $lped[0]['ESTADO_PAGO'] === 'PENDIENTE');

// ---------------- PQRS ----------------
$q = db_llamar($c, 'sp_pqrs_insertar', [$u, 'Ana', 'ana.proc@mail.co', null, 'Queja', $ped, 'El pedido llegó tarde'])[0];
t('pqrs: insertar asigna radicado PQRS-AAAA-00000', preg_match('/^PQRS-\d{4}-\d{5}$/', $q['RADICADO']) === 1 && !empty($q['CREADO_EN']));
db_llamar($c, 'sp_pqrs_responder', [(int)$q['ID'], 'En trámite', 'Lo estamos revisando', 1]);
db_llamar($c, 'sp_pqrs_responder', [(int)$q['ID'], 'Resuelta', null, 1]);
t('pqrs: responder cambia estado y conserva la respuesta', uno("SELECT ESTADO FROM pqrs WHERE ID = {$q['ID']}") === 'Resuelta'
    && uno("SELECT RESPUESTA FROM pqrs WHERE ID = {$q['ID']}") === 'Lo estamos revisando');
t('pqrs: listar por estado', count(db_llamar($c, 'sp_pqrs_listar', ['Resuelta'])) === (int)uno("SELECT COUNT(*) FROM pqrs WHERE ESTADO = 'Resuelta'")
    && count(db_llamar($c, 'sp_pqrs_listar', [''])) === (int)uno("SELECT COUNT(*) FROM pqrs"));

// ---------------- Marca sin productos: borrado fisico ----------------
$m2 = db_llamar_id($c, 'sp_marca_insertar', ['Marca Para Borrar', null]);
t('marca: eliminar (sin productos)', db_llamar_afectadas($c, 'sp_marca_eliminar', [$m2]) === 1 && uno("SELECT COUNT(*) FROM marcas WHERE ID = $m2") == 0);
t('producto: dar de baja todas sus variantes', db_llamar_afectadas($c, 'sp_producto_dar_baja', [$p1]) === 1
    && (int)uno("SELECT COUNT(*) FROM productos WHERE NOMBRE = 'Camiseta Renombrada' AND PRODUCTO_ACTIVO = 1") === 0);

// Tras tantos CALL seguidos la conexion sigue sana (todos los resultados se leyeron).
t('la conexion sigue usable despues de los CALL', (int)uno("SELECT 1") === 1);

$c->close();
$srv = db_conectar('');
$srv->query("DROP DATABASE IF EXISTS `{$_ENV['DB_NAME']}`");
echo "$ok pruebas, $fallos fallos\n";
exit($fallos ? 1 : 0);
