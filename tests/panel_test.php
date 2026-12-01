<?php
// tests/panel_test.php  -  Uso: php tests/panel_test.php [URL del sitio]
//   ej. php tests/panel_test.php http://localhost/DeportivosMicel
// Prueba los controladores del panel por HTTP, como lo haria el navegador: productos (crear, editar, dar de baja),
// usuarios (crear, editar, dar de baja, reactivar), inventario (entrada de mercancia), ofertas y diseño de temporada. Tambien comprueba que cada
// cambio quede en la auditoria, que se rechacen datos invalidos y peticiones sin token CSRF, que un cliente no
// pueda entrar al panel ni ver guias o facturas ajenas, y que el bloqueo por intentos fallidos aguante intentos simultaneos. Crea su propio administrador y cliente de prueba y al final borra todo lo que creo.

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../modelo/auditoria.php';
require_once __DIR__ . '/../modelo/ofertas.php';
require_once __DIR__ . '/../modelo/temporadas.php';
require_once __DIR__ . '/../modelo/envio_costo.php';
require_once __DIR__ . '/../modelo/validaciones.php'; // VAL_TRANSPORTISTAS
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$BASE = rtrim($argv[1] ?? (string)env('APP_URL', 'http://localhost/DeportivosMicel'), '/') . '/';
$M = substr((string)time(), -6);
$CLAVE = 'PruebaPanel' . $M;
$total = 0; $fallos = 0;
function t(string $nombre, bool $ok, string $detalle = ''): void {
    global $total, $fallos; $total++;
    if (!$ok) { $fallos++; echo "  FALLO $nombre $detalle\n"; }
}
function uno(string $sql, string $tipos = '', ...$p) {
    global $conn; $s = $conn->prepare($sql); if ($tipos) { $s->bind_param($tipos, ...$p); }
    $s->execute(); $r = $s->get_result(); return $r ? ($r->fetch_row()[0] ?? null) : null;
}

// Cliente HTTP minimo con cookies (una "pestana" por cuenta).
function navegador(): array { return ['jar' => tempnam(sys_get_temp_dir(), 'micel'), 's' => '']; }
function pedir(array &$nav, string $ruta, ?array $post = null): array {
    global $BASE;
    $url = $BASE . $ruta . ($nav['s'] !== '' ? (str_contains($ruta, '?') ? '&' : '?') . 's=' . $nav['s'] : '');
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $nav['jar'],
        CURLOPT_COOKIEFILE => $nav['jar'], CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30]);
    if ($post !== null) { curl_setopt($c, CURLOPT_POST, true); curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $resp = curl_exec($c);
    if ($resp === false) { fwrite(STDERR, "No se pudo abrir $url: " . curl_error($c) . "\n"); exit(1); }
    $hl = curl_getinfo($c, CURLINFO_HEADER_SIZE); $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
    $cab = substr($resp, 0, $hl);
    preg_match('/^Location:\s*(.+)$/mi', $cab, $loc);
    return ['code' => $code, 'location' => trim($loc[1] ?? ''), 'html' => substr($resp, $hl)];
}
function csrf(array &$nav, string $ruta): string {
    $r = pedir($nav, $ruta);
    if (!preg_match('/name="csrf_token" value="([^"]+)"/', $r['html'], $m)) { fwrite(STDERR, "Sin token CSRF en $ruta (codigo {$r['code']})\n"); exit(1); }
    return $m[1];
}
function entrar(string $correo, string $clave): array {
    $nav = navegador();
    $r = pedir($nav, 'login.php', ['correo' => $correo, 'password' => $clave, 'csrf_token' => csrf($nav, 'login.php')]);
    preg_match('/[?&]s=([A-Za-z0-9]+)/', $r['location'], $m);
    $nav['s'] = $m[1] ?? '';
    return $nav;
}
// Un formulario POST del panel: token fresco de la pagina + los campos.
function enviar(array &$nav, string $pagina, array $campos): array {
    return pedir($nav, $pagina, $campos + ['csrf_token' => csrf($nav, $pagina), 's' => $nav['s']]);
}

// ---------- Datos de prueba ----------
$rol_admin = (int)uno("SELECT ID FROM roles WHERE NOMBRE_ROL = 'administrador'");
$rol_cliente = (int)uno("SELECT ID FROM roles WHERE NOMBRE_ROL = 'cliente'");
$hash = password_hash($CLAVE, PASSWORD_BCRYPT);
$ins = $conn->prepare("INSERT INTO usuarios (ID_ROL, NOMBRE, DOCUMENTO, TIPO_DOC, CORREO, PASSWORD, ACTIVO) VALUES (?, ?, ?, 'CC', ?, ?, 1)");
foreach ([[$rol_admin, 'Admin Prueba Panel', '10' . $M . '41', "admin.panel$M@micel.co"], [$rol_cliente, 'Cliente Prueba Panel', '10' . $M . '42', "cliente.panel$M@micel.co"]] as [$r, $n, $d, $c]) {
    $ins->bind_param("issss", $r, $n, $d, $c, $hash); $ins->execute();
}
$id_admin = (int)uno("SELECT ID FROM usuarios WHERE CORREO = ?", 's', "admin.panel$M@micel.co");
$id_cliente_prueba = (int)uno("SELECT ID FROM usuarios WHERE CORREO = ?", 's', "cliente.panel$M@micel.co");
$cat = (int)uno("SELECT ID FROM categoria WHERE ACTIVA = 1 ORDER BY ID LIMIT 1");
$tallas = array_map('intval', array_column($conn->query("SELECT ID FROM `tamaños` ORDER BY ID LIMIT 2")->fetch_all(), 0));
$color = (int)uno("SELECT ID FROM colores ORDER BY ID LIMIT 1");
$marca = (int)uno("SELECT ID FROM marcas ORDER BY ID LIMIT 1");
$nombre_prod = "Camiseta Prueba Panel $M";
$creados_usuarios = [];

try {
    $admin = entrar("admin.panel$M@micel.co", $CLAVE);
    t('el administrador de prueba inicia sesion', $admin['s'] !== '');

    // ---------- Seguridad del panel ----------
    $cli = entrar("cliente.panel$M@micel.co", $CLAVE);
    $r = pedir($cli, 'productos.php');
    t('un cliente no puede abrir el panel de productos', $r['code'] === 302 && !str_contains($r['location'], 'productos.php'), "codigo {$r['code']} -> {$r['location']}");
    $antes = (int)uno("SELECT COUNT(*) FROM productos");
    pedir($admin, 'productos.php', ['btnregistrar_producto' => 1, 'nombre' => $nombre_prod, 'csrf_token' => 'token-falso', 's' => $admin['s']]);
    t('sin token CSRF valido no se crea nada', (int)uno("SELECT COUNT(*) FROM productos") === $antes);

    // ---------- Productos ----------
    $base_prod = ['btnregistrar_producto' => 1, 'nombre' => $nombre_prod, 'id_categoria' => $cat, 'id_marca' => $marca,
        'tallas' => $tallas, 'colores' => [$color], 'descripcion' => 'Camiseta de prueba para el panel', 'stock' => 10, 'precio' => 50000];
    enviar($admin, 'productos.php', ['nombre' => 'Asdfgh Qwerty'] + $base_prod);
    t('un nombre sin sentido no crea el producto', (int)uno("SELECT COUNT(*) FROM productos") === $antes);
    enviar($admin, 'productos.php', ['precio' => -5] + $base_prod);
    t('un precio negativo no crea el producto', (int)uno("SELECT COUNT(*) FROM productos") === $antes);

    enviar($admin, 'productos.php', $base_prod);
    $ids = array_map('intval', array_column($conn->query("SELECT ID FROM productos WHERE NOMBRE = '" . $conn->real_escape_string($nombre_prod) . "' ORDER BY ID")->fetch_all(), 0));
    t('crear producto: una variante por talla', count($ids) === count($tallas), 'creadas ' . count($ids));
    $id_prod = $ids[0] ?? 0;
    t('crear producto: queda en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND ACCION = 'CREAR' AND TABLA = 'productos' AND ID_REGISTRO = ?", 'ii', $id_admin, $id_prod) === 1);

    $edicion = ['btnactualizar_producto' => 1, 'id' => $id_prod, 'nombre' => $nombre_prod . ' Editada', 'id_categoria' => $cat, 'id_marca' => $marca,
        'tallas' => $tallas, 'colores' => [$color], 'descripcion' => 'Camiseta de prueba editada', 'stock' => 0, 'precio' => 65000];
    foreach ($ids as $v) { $edicion["sku_v[$v]"] = ''; $edicion["stock_v[$v]"] = 10; $edicion["stock_original_v[$v]"] = 10; }
    enviar($admin, "modificar_producto.php?id=$id_prod", $edicion);
    t('editar producto: cambia nombre y precio de todas sus variantes',
        (int)uno("SELECT COUNT(*) FROM productos WHERE NOMBRE = ? AND PRECIO = 65000", 's', $nombre_prod . ' Editada') === count($ids));
    t('editar producto: queda en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND ACCION = 'EDITAR' AND TABLA = 'productos' AND ID_REGISTRO = ?", 'ii', $id_admin, $id_prod) === 1);

    // ---------- Ofertas ----------
    $nombre_ed = $nombre_prod . ' Editada';
    $r = pedir($cli, 'ofertas.php');
    t('un cliente no puede abrir las ofertas', $r['code'] === 302 && !str_contains($r['location'], 'ofertas.php'));
    $ahora_bd = ofertas_ahora($conn);
    $ini = date('Y-m-d\TH:i', strtotime($ahora_bd) - 60);
    $fin = date('Y-m-d\TH:i', strtotime($ahora_bd) + 2 * 86400);
    $cuenta_ofertas = fn() => (int)uno("SELECT COUNT(*) FROM ofertas WHERE NOMBRE = ?", 's', $nombre_ed);
    enviar($admin, 'ofertas.php', ['btnguardar_oferta' => 1, 'productos' => [$id_prod], 'porcentaje' => 95, 'inicio' => $ini, 'fin' => $fin]);
    t('ofertas: un descuento de 95 % no se guarda', $cuenta_ofertas() === 0);
    enviar($admin, 'ofertas.php', ['btnguardar_oferta' => 1, 'productos' => [$id_prod], 'porcentaje' => 20, 'inicio' => $fin, 'fin' => $ini]);
    t('ofertas: un fin antes del inicio no se guarda', $cuenta_ofertas() === 0);
    enviar($admin, 'ofertas.php', ['btnguardar_oferta' => 1, 'productos' => [$id_prod], 'porcentaje' => 20, 'inicio' => $ini, 'fin' => $fin]);
    $id_oferta = (int)uno("SELECT ID FROM ofertas WHERE NOMBRE = ?", 's', $nombre_ed);
    t('ofertas: se guarda la oferta del producto', $id_oferta > 0);
    t('ofertas: queda en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND ACCION = 'CREAR' AND TABLA = 'ofertas' AND ID_REGISTRO = ?", 'ii', $id_admin, $id_oferta) === 1);
    $r = pedir($cli, 'cliente/catalogo.php?ofertas=1&q=' . urlencode($nombre_ed));
    t('ofertas: el catalogo muestra el precio normal tachado y el de oferta (65.000 -> 52.000)',
        str_contains($r['html'], '$65.000') && str_contains($r['html'], '$52.000') && str_contains($r['html'], '-20 %'));
    pedir($cli, 'pedidos.php', ['btnagregar_item' => 1, 'id_producto' => $id_prod, 'cantidad' => 1, 'csrf_token' => csrf($cli, 'pedidos.php'), 's' => $cli['s']]);
    $r = pedir($cli, 'pedidos.php');
    t('ofertas: el carrito guarda el precio de oferta', str_contains($r['html'], '$52.000'));
    // El administrador termina la oferta: el carrito ya no puede pagarse con el precio viejo.
    enviar($admin, 'ofertas.php', ['terminar_oferta' => $id_oferta]);
    t('ofertas: terminar la oferta la quita', $cuenta_ofertas() === 0);
    $pedidos_antes = (int)uno("SELECT COUNT(*) FROM pedidos WHERE ID_USUARIO = ?", 'i', $id_cliente_prueba);
    pedir($cli, 'pedidos.php', ['btnconfirmar_pedido' => 1, 'id_metodo_pago' => (int)uno("SELECT ID FROM metodo_pagos WHERE ACTIVO = 1 ORDER BY ID LIMIT 1"),
        'direccion_destino' => 'Calle 45 # 12-34', 'ciudad_destino' => 'Bogotá', 'transportista' => VAL_TRANSPORTISTAS[0], 'acepto_terminos' => 1,
        'csrf_token' => csrf($cli, 'pedidos.php'), 's' => $cli['s']]);
    $r = pedir($cli, 'pedidos.php');
    t('ofertas: si la oferta termino, no se cobra el precio viejo y se avisa el nuevo',
        (int)uno("SELECT COUNT(*) FROM pedidos WHERE ID_USUARIO = ?", 'i', $id_cliente_prueba) === $pedidos_antes && str_contains($r['html'], 'cambió a $65.000'),
        'pedidos ' . (int)uno("SELECT COUNT(*) FROM pedidos WHERE ID_USUARIO = ?", 'i', $id_cliente_prueba) . " antes $pedidos_antes");
    // Una oferta sigue al producto si este cambia de nombre.
    enviar($admin, 'ofertas.php', ['btnguardar_oferta' => 1, 'productos' => [$id_prod], 'porcentaje' => 10, 'inicio' => $ini, 'fin' => $fin]);
    $nombre_ren = $nombre_prod . ' Renombrada';
    enviar($admin, "modificar_producto.php?id=$id_prod", ['nombre' => $nombre_ren] + $edicion);
    t('ofertas: la oferta sigue al producto renombrado', (int)uno("SELECT COUNT(*) FROM ofertas WHERE NOMBRE = ?", 's', $nombre_ren) === 1);
    enviar($admin, "modificar_producto.php?id=$id_prod", $edicion); // vuelve al nombre de antes para el resto de la prueba
    t('ofertas: y vuelve con el nombre original', $cuenta_ofertas() === 1);

    // ---------- Envio gratis ----------
    $ajustes_envio_antes = $conn->query("SELECT CLAVE, VALOR FROM ajustes_tienda")->fetch_all(MYSQLI_ASSOC);
    enviar($admin, 'ofertas.php', ['btnguardar_envio' => 1, 'envio_gratis_desde' => 'cien mil', 'envio_costo' => 12000]);
    t('envio: un valor que no es numero no se guarda', ajuste($conn, 'envio_gratis_desde', 'x') !== 'cien mil');
    enviar($admin, 'ofertas.php', ['btnguardar_envio' => 1, 'envio_gratis_desde' => '100.000', 'envio_costo' => '12000']);
    t('envio: se guarda el valor para envio gratis', envio_reglas($conn) === ['gratis_desde' => 100000, 'costo' => 12000]);
    t('envio: por debajo del valor se cobra el envio y desde el valor es gratis',
        envio_costo_para($conn, 99999) === 12000.0 && envio_costo_para($conn, 100000) === 0.0);
    $r = pedir($cli, 'cliente/terminos.php');
    t('envio: los terminos muestran la regla actual', str_contains($r['html'], 'suman $100.000 o más') && str_contains($r['html'], 'cuesta $12.000'));
    enviar($admin, 'ofertas.php', ['btnguardar_envio' => 1, 'envio_gratis_desde' => '0', 'envio_costo' => '12000']);
    t('envio: con 0 el envio es gratis siempre', envio_costo_para($conn, 1000) === 0.0);
    $conn->query("DELETE FROM ajustes_tienda WHERE CLAVE IN ('envio_gratis_desde', 'envio_costo')");
    foreach ($ajustes_envio_antes as $a) { if (str_starts_with($a['CLAVE'], 'envio_')) ajuste_guardar($conn, $a['CLAVE'], $a['VALOR']); }

    // ---------- Diseño de temporada ----------
    $ajustes_antes = $conn->query("SELECT CLAVE, VALOR FROM ajustes_tienda")->fetch_all(MYSQLI_ASSOC);
    enviar($admin, 'temporadas.php', ['btnguardar_temporada' => 1, 'modo' => 'fiesta', 'tema' => 'navidad']);
    t('temporada: un modo que no existe no se guarda', ajuste($conn, 'temporada_modo', 'auto') !== 'fiesta');
    enviar($admin, 'temporadas.php', ['btnguardar_temporada' => 1, 'modo' => 'manual', 'tema' => 'navidad', 'mensaje' => ['navidad' => 'Feliz Navidad desde la prueba del panel']]);
    $r = pedir($cli, 'cliente/inicio.php');
    t('temporada: la tienda se ve con la temporada elegida', str_contains($r['html'], 'data-temporada="navidad"') && str_contains($r['html'], 'Feliz Navidad desde la prueba del panel'));
    t('temporada: el cambio queda en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND TABLA = 'ajustes_tienda'", 'i', $id_admin) >= 1);
    // Foto del banner: un archivo que no es imagen se rechaza; una foto real se guarda y la tienda la usa.
    $subir_foto = function (string $contenido) use (&$admin) {
        global $BASE;
        $tmp = tempnam(sys_get_temp_dir(), 'foto') . '.jpg';
        file_put_contents($tmp, $contenido);
        $c = curl_init($BASE . 'temporadas.php?s=' . $admin['s']);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $admin['jar'], CURLOPT_COOKIEFILE => $admin['jar'], CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => ['btnguardar_temporada' => 1, 'modo' => 'manual', 'tema' => 'navidad', 's' => $admin['s'],
                'csrf_token' => csrf($admin, 'temporadas.php'), 'foto[navidad]' => new CURLFile($tmp, 'image/jpeg', 'foto.jpg')]]);
        curl_exec($c); unlink($tmp);
    };
    $subir_foto('<?php echo "no soy una foto"; ?>');
    t('temporada: un archivo que no es imagen no se guarda como foto', temporada_foto($conn, 'navidad') === null);
    $lienzo = imagecreatetruecolor(1000, 500); ob_start(); imagejpeg($lienzo); $jpg = ob_get_clean(); imagedestroy($lienzo);
    $subir_foto($jpg);
    $r = pedir($cli, 'cliente/inicio.php');
    t('temporada: la foto subida aparece en el banner de la tienda', temporada_foto($conn, 'navidad') !== null && str_contains($r['html'], 'img/temporadas/navidad.jpg'));
    temporada_quitar_foto($conn, 'navidad');
    enviar($admin, 'temporadas.php', ['btnguardar_temporada' => 1, 'modo' => 'apagado', 'tema' => 'navidad']);
    $r = pedir($cli, 'cliente/inicio.php');
    t('temporada: apagado deja el diseño normal', !str_contains($r['html'], 'data-temporada='));

    // ---------- Inventario ----------
    $stock0 = (int)uno("SELECT STOCK_ACTUAL FROM productos WHERE ID = ?", 'i', $id_prod);
    enviar($admin, 'inventario.php', ['btnregistrar_entrada' => 1, 'id_producto' => $id_prod, 'cantidad' => '12abc', 'motivo' => 'Compra a proveedor']);
    t('inventario: una cantidad invalida no cambia el stock', (int)uno("SELECT STOCK_ACTUAL FROM productos WHERE ID = ?", 'i', $id_prod) === $stock0);
    enviar($admin, 'inventario.php', ['btnregistrar_entrada' => 1, 'id_producto' => $id_prod, 'cantidad' => 7, 'motivo' => 'Compra a proveedor']);
    t('inventario: la entrada suma al stock', (int)uno("SELECT STOCK_ACTUAL FROM productos WHERE ID = ?", 'i', $id_prod) === $stock0 + 7);
    t('inventario: queda el movimiento con quien lo hizo', (int)uno("SELECT COUNT(*) FROM entradas_producto WHERE ID_PRODUCTO = ? AND CANTIDAD = 7 AND ID_USUARIO = ?", 'ii', $id_prod, $id_admin) === 1);
    t('inventario: queda en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND ACCION = 'ENTRADA' AND ID_REGISTRO = ?", 'ii', $id_admin, $id_prod) === 1);

    enviar($admin, 'productos.php', ['eliminar_producto' => $id_prod]);
    t('dar de baja producto: se desactivan todas sus variantes', (int)uno("SELECT COUNT(*) FROM productos WHERE NOMBRE = ? AND PRODUCTO_ACTIVO = 0", 's', $nombre_prod . ' Editada') === count($ids));
    t('dar de baja producto: queda en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND ACCION = 'ELIMINAR' AND TABLA = 'productos' AND ID_REGISTRO = ?", 'ii', $id_admin, $id_prod) === 1);

    // ---------- Usuarios ----------
    $correo_nuevo = "usuario.panel$M@gmail.com";
    $base_usr = ['btnregistrar_usuario' => 1, 'nombre' => 'Laura Gómez Ruiz', 'tipo_doc' => 'CC', 'documento' => '10' . $M . '43',
        'correo' => $correo_nuevo, 'password' => 'Clave2026', 'ciudad' => 'Bogotá', 'telefono' => '3104567890', 'id_rol' => $rol_cliente];
    enviar($admin, 'usuarios.php', ['telefono' => '1234567890'] + $base_usr);
    t('un telefono falso no crea el usuario', uno("SELECT COUNT(*) FROM usuarios WHERE CORREO = ?", 's', $correo_nuevo) == 0);
    enviar($admin, 'usuarios.php', $base_usr);
    $id_usr = (int)uno("SELECT ID FROM usuarios WHERE CORREO = ?", 's', $correo_nuevo);
    if ($id_usr) { $creados_usuarios[] = $id_usr; }
    t('crear usuario', $id_usr > 0);
    t('crear usuario: la clave queda cifrada', password_verify('Clave2026', (string)uno("SELECT PASSWORD FROM usuarios WHERE ID = ?", 'i', $id_usr)));
    t('crear usuario: queda en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND ACCION = 'CREAR' AND TABLA = 'usuarios' AND ID_REGISTRO = ?", 'ii', $id_admin, $id_usr) === 1);

    enviar($admin, "modificar_usuario.php?id=$id_usr", ['btnactualizar_usuario' => 1, 'id' => $id_usr, 'password_nueva' => '', 'activo' => 1, 'ciudad' => 'Medellín'] + $base_usr);
    t('editar usuario', uno("SELECT CIUDAD FROM usuarios WHERE ID = ?", 'i', $id_usr) === 'Medellín');
    t('editar usuario: queda en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND ACCION = 'EDITAR' AND TABLA = 'usuarios' AND ID_REGISTRO = ?", 'ii', $id_admin, $id_usr) === 1);

    enviar($admin, 'usuarios.php', ['eliminar_usuario' => $id_admin]);
    t('el administrador no puede darse de baja a si mismo', (int)uno("SELECT ACTIVO FROM usuarios WHERE ID = ?", 'i', $id_admin) === 1);
    enviar($admin, 'usuarios.php', ['eliminar_usuario' => $id_usr]);
    t('dar de baja usuario', (int)uno("SELECT ACTIVO FROM usuarios WHERE ID = ?", 'i', $id_usr) === 0);
    enviar($admin, 'usuarios.php', ['reactivar_usuario' => $id_usr]);
    t('reactivar usuario', (int)uno("SELECT ACTIVO FROM usuarios WHERE ID = ?", 'i', $id_usr) === 1);
    t('baja y reactivacion quedan en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND TABLA = 'usuarios' AND ID_REGISTRO = ? AND ACCION IN ('ELIMINAR','REACTIVAR')", 'ii', $id_admin, $id_usr) === 2);

    // ---------- Categorias y marcas ----------
    $cat_nombre = "Categoria Prueba Panel"; // las categorias no admiten numeros
    enviar($admin, 'categorias_marcas.php', ['btnregistrar_categoria' => 1, 'nombre_categoria' => $cat_nombre, 'descripcion_categoria' => 'Categoria creada por la prueba']);
    $id_cat = (int)uno("SELECT ID FROM categoria WHERE NOMBRE = ?", 's', $cat_nombre);
    enviar($admin, 'categorias_marcas.php', ['btnactualizar_categoria' => 1, 'id_categoria_edit' => $id_cat, 'nombre_categoria' => $cat_nombre . ' Editada', 'descripcion_categoria' => 'Categoria editada por la prueba']);
    enviar($admin, 'categorias_marcas.php', ['desactivar_categoria' => $id_cat]);
    t('categoria: crear, editar y desactivar', $id_cat > 0 && (int)uno("SELECT ACTIVA FROM categoria WHERE ID = ?", 'i', $id_cat) === 0
        && uno("SELECT NOMBRE FROM categoria WHERE ID = ?", 'i', $id_cat) === $cat_nombre . ' Editada');
    t('categoria: los 3 cambios quedan en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND TABLA = 'categoria' AND ID_REGISTRO = ?", 'ii', $id_admin, $id_cat) === 3);
    $marca_nombre = "Marca Prueba Panel $M";
    enviar($admin, 'categorias_marcas.php', ['btnregistrar_marca' => 1, 'nombre_marca' => $marca_nombre, 'pais_origen' => 'Colombia']);
    $id_marca = (int)uno("SELECT ID FROM marcas WHERE NOMBRE = ?", 's', $marca_nombre);
    enviar($admin, 'categorias_marcas.php', ['btnactualizar_marca' => 1, 'id_marca_edit' => $id_marca, 'nombre_marca' => $marca_nombre, 'pais_origen' => 'Brasil']);
    enviar($admin, 'categorias_marcas.php', ['eliminar_marca' => $id_marca]);
    t('marca: crear, editar y eliminar', $id_marca > 0 && uno("SELECT COUNT(*) FROM marcas WHERE ID = ?", 'i', $id_marca) == 0);
    t('marca: los 3 cambios quedan en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND TABLA = 'marcas' AND ID_REGISTRO = ?", 'ii', $id_admin, $id_marca) === 3);

    // ---------- Pagos: el personal cancela un pago pendiente ----------
    $conn->query("INSERT INTO pedidos (ID_USUARIO, ID_ESTADO, ID_METODO_PAGO, TOTAL) VALUES ($id_cliente_prueba, 1, 1, 50000)");
    $id_pedido = $conn->insert_id;
    $conn->query("INSERT INTO pagos (ID_PEDIDO, ID_METODO_PAGO, MONTO, REFERENCIA_EXTERNA, ESTADO_PAGO, FECHA_PAGO) VALUES ($id_pedido, 1, 50000, 'PRUEBA-PANEL-$M', 'PENDIENTE', NOW())");
    $id_pago = $conn->insert_id;
    enviar($admin, 'pagos.php', ['btnactualizar_pago' => 1, 'id_pago' => $id_pago, 'accion' => 'cancelar']);
    t('pagos: el personal cancela un pago pendiente', uno("SELECT ESTADO_PAGO FROM pagos WHERE ID = ?", 'i', $id_pago) === 'RECHAZADO');
    t('pagos: la cancelacion queda en la auditoria', (int)uno("SELECT COUNT(*) FROM auditoria WHERE ID_USUARIO = ? AND ACCION = 'RECHAZAR' AND TABLA = 'pagos' AND ID_REGISTRO = ?", 'ii', $id_admin, $id_pago) === 1);

    // ---------- Permisos: un cliente solo ve lo suyo ----------
    $conn->query("INSERT INTO pedidos (ID_USUARIO, ID_ESTADO, ID_METODO_PAGO, TOTAL) VALUES ($id_admin, 1, 1, 50000)");
    $id_pedido_ajeno = $conn->insert_id;
    $guia_ajena = "GU-PRUEBA-$M";
    $conn->query("INSERT INTO envios (ID_PEDIDO, NUMERO_GUIA, TRANSPORTISTA, DIRECCION_DESTINO, CIUDAD_DESTINO, ESTADO_ACTUAL) VALUES ($id_pedido_ajeno, '$guia_ajena', 'Servientrega', 'Calle Secreta 12 # 34-56', 'Bogotá', 'Preparacion')");
    $r = pedir($cli, 'cliente/rastreo.php?guia=' . $guia_ajena);
    t('rastreo: un cliente no ve la guia de otra persona', $r['code'] === 200 && !str_contains($r['html'], 'Calle Secreta') && !str_contains($r['html'], 'Admin Prueba Panel'));
    $r = pedir($admin, 'rastreo.php?guia=' . $guia_ajena);
    t('rastreo: el personal si ve cualquier guia', $r['code'] === 200 && str_contains($r['html'], 'Admin Prueba Panel'));
    $pdf_rechazado = __DIR__ . "/../storage/facturas/factura_pedido_$id_pedido.pdf";
    $r = pedir($cli, 'cliente/ver_factura.php?pedido=' . $id_pedido);
    t('factura: no se emite para un pago que no esta aprobado', $r['code'] === 409 && !is_file($pdf_rechazado), "codigo {$r['code']}");

    // ---------- Bloqueo por intentos fallidos (tambien con intentos al mismo tiempo) ----------
    // Lo mismo que hace cada pagina al incluir modelo/sesion.php y modelo/conexion.php (aunque el php.ini diga Europe/Berlin):
    require_once __DIR__ . '/../modelo/zona_horaria.php';
    zona_horaria_bd($conn);
    t('zona horaria de PHP: America/Bogota', date_default_timezone_get() === 'America/Bogota', date_default_timezone_get());
    t('la hora de la base y la de PHP coinciden', abs(strtotime((string)uno("SELECT NOW()")) - time()) < 120);
    $ins_b = $conn->prepare("INSERT INTO usuarios (ID_ROL, NOMBRE, DOCUMENTO, TIPO_DOC, CORREO, PASSWORD, ACTIVO) VALUES (?, ?, ?, 'CC', ?, ?, 1)");
    foreach (['bloqueo.uno', 'bloqueo.dos'] as $k => $pref) {
        $nb = 'Cliente Bloqueo Panel'; $db = '10' . $M . '5' . $k; $cb = "$pref$M@micel.co";
        $ins_b->bind_param("issss", $rol_cliente, $nb, $db, $cb, $hash); $ins_b->execute();
        $creados_usuarios[] = $ins_b->insert_id;
    }
    for ($i = 1; $i <= 6; $i++) { entrar("bloqueo.uno$M@micel.co", "ClaveMala$i"); }
    $nav_b = entrar("bloqueo.uno$M@micel.co", $CLAVE);
    t('bloqueo: tras 5 intentos fallidos ni la clave correcta entra', $nav_b['s'] === '');
    t('bloqueo: la cuenta queda bloqueada en la base', (int)uno("SELECT BLOQUEADO_HASTA > NOW() FROM usuarios WHERE CORREO = ?", 's', "bloqueo.uno$M@micel.co") === 1);
    // 12 intentos fallidos AL MISMO TIEMPO: solo 5 pueden llegar a revisar la clave.
    $mh = curl_multi_init(); $hs = [];
    for ($i = 0; $i < 12; $i++) {
        $nv = navegador(); $tok = csrf($nv, 'login.php');
        $h = curl_init($BASE . 'login.php');
        curl_setopt_array($h, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_COOKIEFILE => $nv['jar'], CURLOPT_COOKIEJAR => $nv['jar'], CURLOPT_TIMEOUT => 30,
            CURLOPT_POSTFIELDS => http_build_query(['correo' => "bloqueo.dos$M@micel.co", 'password' => "Paralela$i", 'csrf_token' => $tok])]);
        curl_multi_add_handle($mh, $h); $hs[] = $h;
    }
    do { curl_multi_exec($mh, $activos); curl_multi_select($mh); } while ($activos > 0);
    $revisadas = 0;
    foreach ($hs as $h) { if (str_contains((string)curl_multi_getcontent($h), 'Correo o contraseña incorrectos') || str_contains((string)curl_multi_getcontent($h), 'Has superado')) { $revisadas++; } curl_multi_remove_handle($mh, $h); }
    t('bloqueo: con 12 intentos simultaneos solo se revisan 5 claves', $revisadas <= 5 && (int)uno("SELECT BLOQUEADO_HASTA > NOW() FROM usuarios WHERE CORREO = ?", 's', "bloqueo.dos$M@micel.co") === 1, "revisadas $revisadas");

    // ---------- Pagina de auditoria ----------
    $r = pedir($admin, 'auditoria.php');
    t('la pagina de auditoria muestra los cambios', $r['code'] === 200 && str_contains($r['html'], 'Admin Prueba Panel') && str_contains($r['html'], $correo_nuevo));
    $r = pedir($cli, 'auditoria.php');
    t('un cliente no puede ver la auditoria', $r['code'] === 302);
} finally {
    // ---------- Limpieza: nada de la prueba queda en la base ----------
    if (!empty($pdf_rechazado) && is_file($pdf_rechazado)) { @unlink($pdf_rechazado); }
    if (!empty($id_pedido)) {
        foreach (['notificaciones', 'contabilidad', 'comprobantes', 'pagos_eventos'] as $tb) {
            try { $conn->query("DELETE FROM $tb WHERE " . ($tb === 'pagos_eventos' ? "REFERENCIA = 'PRUEBA-PANEL-$M'" : "ID_PEDIDO = $id_pedido")); } catch (mysqli_sql_exception $e) {}
        }
        $conn->query("DELETE FROM pagos WHERE ID_PEDIDO = $id_pedido");
        $conn->query("DELETE FROM pedidos WHERE ID = $id_pedido");
    }
    if (!empty($id_cat)) { $conn->query("DELETE FROM categoria WHERE ID = $id_cat"); $conn->query("DELETE FROM auditoria WHERE TABLA = 'categoria' AND ID_REGISTRO = $id_cat"); }
    if (!empty($id_marca)) { $conn->query("DELETE FROM marcas WHERE ID = $id_marca"); }
    $conn->query("DELETE FROM entradas_producto WHERE ID_USUARIO = $id_admin");
    if (isset($ajustes_antes)) { // el diseño de temporada queda como estaba antes de la prueba
        $conn->query("DELETE FROM ajustes_tienda");
        foreach ($ajustes_antes as $a) { ajuste_guardar($conn, $a['CLAVE'], $a['VALOR']); }
    }
    $s = $conn->prepare("DELETE FROM ofertas WHERE NOMBRE LIKE ?");
    $patron = $nombre_prod . '%'; $s->bind_param("s", $patron); $s->execute();
    $todos = implode(',', array_map('intval', array_merge([$id_admin, $id_cliente_prueba], $creados_usuarios)));
    // Si una prueba de compra fallo y alcanzo a crear un pedido de los usuarios de prueba, se borra con todo lo suyo.
    foreach ($conn->query("SELECT ID FROM pedidos WHERE ID_USUARIO IN ($todos)")->fetch_all() as [$pid]) {
        $pid = (int)$pid;
        $conn->query("DELETE FROM seguimiento_envios WHERE ID_ENVIO IN (SELECT ID FROM envios WHERE ID_PEDIDO = $pid)");
        foreach (['envios', 'pagos', 'pedidos_envio', 'comprobantes', 'detalle_pedido'] as $tabla) { $conn->query("DELETE FROM $tabla WHERE ID_PEDIDO = $pid"); }
        $conn->query("DELETE FROM pedidos WHERE ID = $pid");
    }
    $conn->query("DELETE FROM notificaciones WHERE ID_USUARIO IN ($todos)");
    $s = $conn->prepare("DELETE FROM productos WHERE NOMBRE IN (?, ?)");
    $n2 = $nombre_prod . ' Editada'; $s->bind_param("ss", $nombre_prod, $n2); $s->execute();
    $conn->query("DELETE FROM auditoria WHERE ID_USUARIO IN ($todos) OR (TABLA = 'usuarios' AND ID_REGISTRO IN ($todos))");
    $conn->query("DELETE FROM sesiones WHERE ID_USUARIO IN ($todos)");
    $conn->query("DELETE FROM usuarios WHERE ID IN ($todos)");
}

echo "\n$total pruebas, $fallos fallos\n";
exit($fallos ? 1 : 0);
