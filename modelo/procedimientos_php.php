<?php
// modelo/procedimientos_php.php
// MODO COMPATIBILIDAD: la misma logica de cada procedimiento almacenado (sql/2026-12-procedimientos.sql), escrita
// en PHP con consultas preparadas. db_llamar() la usa SOLO cuando la base no tiene los procedimientos, por ejemplo
// TiDB Cloud, que no los admite. En MySQL/MariaDB (XAMPP) se usan los procedimientos de verdad.
// Cada funcion recibe los mismos parametros, en el mismo orden, y devuelve las mismas filas que su CALL.
// Si cambias un procedimiento, cambia tambien su copia aqui (tests/procedimientos_test.php prueba ambos modos).

/** Ejecuta una consulta preparada; devuelve las filas (SELECT) o [] y deja affected_rows/insert_id en $c. */
function pp_sql(mysqli $c, string $sql, array $params = []): array {
    $st = $c->prepare($sql);
    if ($params) {
        $tipos = '';
        foreach ($params as $p) { $tipos .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's'); }
        $st->bind_param($tipos, ...$params);
    }
    $st->execute();
    $res = $st->get_result();
    $filas = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $GLOBALS['pp_afectadas'] = $st->affected_rows;
    $GLOBALS['pp_insert_id'] = $st->insert_id;
    $st->close();
    return $filas;
}
function pp_id(): array { return [['ID' => (int)$GLOBALS['pp_insert_id']]]; }
function pp_afectadas(): array { return [['AFECTADAS' => max(0, (int)$GLOBALS['pp_afectadas'])]]; }

const PP_ORDEN_USUARIOS = [
    'nombre_asc' => 'u.NOMBRE ASC, u.ID ASC', 'nombre_desc' => 'u.NOMBRE DESC, u.ID ASC',
    'correo_asc' => 'u.CORREO ASC, u.NOMBRE ASC, u.ID ASC', 'correo_desc' => 'u.CORREO DESC, u.NOMBRE ASC, u.ID ASC',
    'activo_desc' => 'u.ACTIVO DESC, u.NOMBRE ASC, u.ID ASC',
];
const PP_ORDEN_PRODUCTOS = [
    'nombre_asc' => 'p.NOMBRE ASC, p.ID ASC', 'nombre_desc' => 'p.NOMBRE DESC, p.ID ASC',
    'precio_asc' => 'g.PRECIO_MIN ASC, p.NOMBRE ASC, p.ID ASC', 'precio_desc' => 'g.PRECIO_MIN DESC, p.NOMBRE ASC, p.ID ASC',
    'stock_asc' => 'g.STOCK_ACTUAL ASC, p.NOMBRE ASC, p.ID ASC', 'stock_desc' => 'g.STOCK_ACTUAL DESC, p.NOMBRE ASC, p.ID ASC',
];
const PP_FILTRO_USUARIOS = "(? = 0 OR u.ID_ROL = ?) AND (? = '' OR u.NOMBRE LIKE CONCAT('%', ?, '%') OR u.CORREO LIKE CONCAT('%', ?, '%'))";
const PP_FILTRO_PRODUCTOS = "p.PRODUCTO_ACTIVO = 1 AND (? = 0 OR p.ID_CATEGORIA = ?)
     AND (? = '' OR p.NOMBRE LIKE CONCAT('%', ?, '%') OR p.SKU_CODIGO LIKE CONCAT('%', ?, '%'))";

/** Las 30 operaciones del CRUD, con el nombre de su procedimiento. */
function procedimientos_php(): array {
    static $p = null;
    if ($p !== null) { return $p; }
    $p = [
        // ---------------- Usuarios ----------------
        'sp_usuario_insertar' => function (mysqli $c, array $a): array {
            pp_sql($c, "INSERT INTO usuarios (ID_ROL, NOMBRE, DOCUMENTO, TIPO_DOC, CORREO, PASSWORD, CIUDAD, TELEFONO, ACTIVO)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", $a);
            return pp_id();
        },
        'sp_usuario_actualizar' => function (mysqli $c, array $a): array {
            [$id, $rol, $nombre, $doc, $tipo, $correo, $ciudad, $tel, $activo, $clave] = $a;
            if ($clave === null) {
                pp_sql($c, "UPDATE usuarios SET ID_ROL = ?, NOMBRE = ?, DOCUMENTO = ?, TIPO_DOC = ?, CORREO = ?, CIUDAD = ?,
                            TELEFONO = ?, ACTIVO = ? WHERE ID = ?", [$rol, $nombre, $doc, $tipo, $correo, $ciudad, $tel, $activo, $id]);
            } else {
                pp_sql($c, "UPDATE usuarios SET ID_ROL = ?, NOMBRE = ?, DOCUMENTO = ?, TIPO_DOC = ?, CORREO = ?, CIUDAD = ?,
                            TELEFONO = ?, ACTIVO = ?, INTENTOS_FALLIDOS = 0, BLOQUEADO_HASTA = NULL, PASSWORD = ? WHERE ID = ?",
                    [$rol, $nombre, $doc, $tipo, $correo, $ciudad, $tel, $activo, $clave, $id]);
            }
            return pp_afectadas();
        },
        'sp_usuario_cambiar_estado' => function (mysqli $c, array $a): array {
            pp_sql($c, "UPDATE usuarios SET ACTIVO = ? WHERE ID = ?", [$a[1], $a[0]]);
            return pp_afectadas();
        },
        'sp_usuarios_contar' => function (mysqli $c, array $a): array {
            [$rol, $q] = $a;
            return pp_sql($c, "SELECT COUNT(*) AS N FROM usuarios u WHERE " . PP_FILTRO_USUARIOS, [$rol, $rol, $q, $q, $q]);
        },
        'sp_usuarios_listar' => function (mysqli $c, array $a): array {
            [$rol, $q, $orden, $limite, $desde] = $a;
            return pp_sql($c, "SELECT u.ID, u.NOMBRE, u.DOCUMENTO, u.TIPO_DOC, u.CORREO, u.CIUDAD, u.TELEFONO, u.ACTIVO, r.NOMBRE_ROL, r.ID AS ID_ROL
                FROM usuarios u JOIN roles r ON u.ID_ROL = r.ID WHERE " . PP_FILTRO_USUARIOS . "
                ORDER BY " . (PP_ORDEN_USUARIOS[$orden] ?? 'u.NOMBRE ASC, u.ID ASC') . " LIMIT ? OFFSET ?",
                [$rol, $rol, $q, $q, $q, $limite, $desde]);
        },

        // ---------------- Productos ----------------
        'sp_producto_insertar' => function (mysqli $c, array $a): array {
            pp_sql($c, "INSERT INTO productos (ID_CATEGORIA, ID_TAMAÑOS, ID_COLOR, ID_MARCA, SKU_CODIGO, NOMBRE, DESCRIPCION, IMAGEN_URL,
                        PERMITE_PERSONALIZAR, STOCK_ACTUAL, PRECIO) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", $a);
            return pp_id();
        },
        'sp_producto_actualizar' => function (mysqli $c, array $a): array {
            [$nom_act, $marca_act, $cat, $marca, $nombre, $desc, $pers, $precio] = $a;
            pp_sql($c, "UPDATE productos SET ID_CATEGORIA = ?, ID_MARCA = ?, NOMBRE = ?, DESCRIPCION = ?, PERMITE_PERSONALIZAR = ?, PRECIO = ?
                        WHERE NOMBRE = ? AND ID_MARCA = ?", [$cat, $marca, $nombre, $desc, $pers, $precio, $nom_act, $marca_act]);
            $afectadas = pp_afectadas();
            pp_sql($c, "DELETE FROM ofertas WHERE NOMBRE = ? AND ID_MARCA = ? AND NOT (NOMBRE = ? AND ID_MARCA = ?)",
                [$nombre, $marca, $nom_act, $marca_act]);
            pp_sql($c, "UPDATE ofertas SET NOMBRE = ?, ID_MARCA = ? WHERE NOMBRE = ? AND ID_MARCA = ?", [$nombre, $marca, $nom_act, $marca_act]);
            return $afectadas;
        },
        'sp_producto_cambiar_foto' => function (mysqli $c, array $a): array {
            [$nombre, $marca, $imagen, $actual] = $a;
            pp_sql($c, "UPDATE productos SET IMAGEN_URL = ? WHERE NOMBRE = ? AND ID_MARCA = ? AND PRODUCTO_ACTIVO = 1
                        AND (IMAGEN_URL <=> ? OR (? IS NOT NULL AND IMAGEN_URL IS NULL))", [$imagen, $nombre, $marca, $actual, $imagen]);
            return pp_afectadas();
        },
        'sp_producto_variante_actualizar' => function (mysqli $c, array $a): array {
            pp_sql($c, "UPDATE productos SET SKU_CODIGO = ?, STOCK_ACTUAL = GREATEST(0, STOCK_ACTUAL + ?) WHERE ID = ?", [$a[1], $a[2], $a[0]]);
            return pp_afectadas();
        },
        'sp_producto_variante_desactivar' => function (mysqli $c, array $a): array {
            pp_sql($c, "UPDATE productos SET PRODUCTO_ACTIVO = 0 WHERE ID = ?", [$a[0]]);
            return pp_afectadas();
        },
        'sp_producto_dar_baja' => function (mysqli $c, array $a): array {
            pp_sql($c, "UPDATE productos p JOIN productos x ON x.ID = ? AND p.NOMBRE = x.NOMBRE AND p.ID_MARCA = x.ID_MARCA
                        SET p.PRODUCTO_ACTIVO = 0 WHERE p.PRODUCTO_ACTIVO = 1", [$a[0]]);
            return pp_afectadas();
        },
        'sp_productos_contar' => function (mysqli $c, array $a): array {
            [$cat, $q] = $a;
            return pp_sql($c, "SELECT COUNT(*) AS N FROM (SELECT 1 FROM productos p WHERE " . PP_FILTRO_PRODUCTOS . "
                GROUP BY p.NOMBRE, p.ID_MARCA) x", [$cat, $cat, $q, $q, $q]);
        },
        'sp_productos_listar' => function (mysqli $c, array $a): array {
            [$cat, $q, $orden, $limite, $desde] = $a;
            return pp_sql($c, "SELECT p.ID, p.NOMBRE, p.SKU_CODIGO, p.IMAGEN_URL, p.PERMITE_PERSONALIZAR, c.NOMBRE AS CATEGORIA, m.NOMBRE AS MARCA,
                       g.STOCK_ACTUAL, g.AGOTADAS, g.VARIANTES, g.TALLAS, g.COLORES, g.N_COLORES, g.PRECIO_MIN, g.PRECIO_MAX
                FROM (SELECT MIN(p.ID) AS ID_REP, SUM(p.STOCK_ACTUAL) AS STOCK_ACTUAL, SUM(p.STOCK_ACTUAL <= 0) AS AGOTADAS,
                             COUNT(*) AS VARIANTES, COUNT(DISTINCT p.ID_COLOR) AS N_COLORES,
                             GROUP_CONCAT(DISTINCT t.TAMAÑOS ORDER BY t.ID SEPARATOR ', ') AS TALLAS,
                             GROUP_CONCAT(DISTINCT co.NOMBRE ORDER BY co.ID SEPARATOR ', ') AS COLORES,
                             MIN(p.PRECIO) AS PRECIO_MIN, MAX(p.PRECIO) AS PRECIO_MAX
                      FROM productos p JOIN tamaños t ON p.ID_TAMAÑOS = t.ID JOIN colores co ON p.ID_COLOR = co.ID
                      WHERE " . PP_FILTRO_PRODUCTOS . " GROUP BY p.NOMBRE, p.ID_MARCA) g
                JOIN productos p ON p.ID = g.ID_REP JOIN categoria c ON p.ID_CATEGORIA = c.ID JOIN marcas m ON p.ID_MARCA = m.ID
                ORDER BY " . (PP_ORDEN_PRODUCTOS[$orden] ?? 'p.NOMBRE ASC, p.ID ASC') . " LIMIT ? OFFSET ?",
                [$cat, $cat, $q, $q, $q, $limite, $desde]);
        },

        // ---------------- Categorias ----------------
        'sp_categoria_insertar' => function (mysqli $c, array $a): array {
            pp_sql($c, "INSERT INTO categoria (NOMBRE, DESCRIPCION, ACTIVA) VALUES (?, ?, 1)", $a);
            return pp_id();
        },
        'sp_categoria_actualizar' => function (mysqli $c, array $a): array {
            pp_sql($c, "UPDATE categoria SET NOMBRE = ?, DESCRIPCION = ? WHERE ID = ?", [$a[1], $a[2], $a[0]]);
            return pp_afectadas();
        },
        'sp_categoria_cambiar_estado' => function (mysqli $c, array $a): array {
            pp_sql($c, "UPDATE categoria SET ACTIVA = ? WHERE ID = ?", [$a[1], $a[0]]);
            return pp_afectadas();
        },
        'sp_categorias_listar' => fn(mysqli $c, array $a): array => pp_sql($c,
            "SELECT c.ID, c.NOMBRE, c.DESCRIPCION, c.ACTIVA, COUNT(p.ID) AS TOTAL_PRODUCTOS
             FROM categoria c LEFT JOIN productos p ON p.ID_CATEGORIA = c.ID
             GROUP BY c.ID, c.NOMBRE, c.DESCRIPCION, c.ACTIVA ORDER BY c.NOMBRE"),

        // ---------------- Marcas ----------------
        'sp_marca_insertar' => function (mysqli $c, array $a): array {
            pp_sql($c, "INSERT INTO marcas (NOMBRE, PAIS_ORIGEN) VALUES (?, ?)", $a);
            return pp_id();
        },
        'sp_marca_actualizar' => function (mysqli $c, array $a): array {
            pp_sql($c, "UPDATE marcas SET NOMBRE = ?, PAIS_ORIGEN = ? WHERE ID = ?", [$a[1], $a[2], $a[0]]);
            return pp_afectadas();
        },
        'sp_marca_eliminar' => function (mysqli $c, array $a): array {
            pp_sql($c, "DELETE FROM marcas WHERE ID = ?", [$a[0]]);
            return pp_afectadas();
        },
        'sp_marcas_listar' => fn(mysqli $c, array $a): array => pp_sql($c,
            "SELECT m.ID, m.NOMBRE, m.PAIS_ORIGEN, COUNT(p.ID) AS TOTAL_PRODUCTOS
             FROM marcas m LEFT JOIN productos p ON p.ID_MARCA = m.ID
             GROUP BY m.ID, m.NOMBRE, m.PAIS_ORIGEN ORDER BY m.NOMBRE"),

        // ---------------- Pedidos y envios ----------------
        'sp_pedido_insertar' => function (mysqli $c, array $a): array {
            [$usuario, $metodo, $total, $notas, $envio] = $a;
            pp_sql($c, "INSERT INTO pedidos (ID_USUARIO, ID_ESTADO, ID_METODO_PAGO, TOTAL, NOTAS) VALUES (?, 1, ?, ?, ?)", [$usuario, $metodo, $total, $notas]);
            $id = (int)$GLOBALS['pp_insert_id'];
            pp_sql($c, "INSERT INTO pedidos_envio (ID_PEDIDO, COSTO_ENVIO) VALUES (?, ?)", [$id, $envio]);
            return [['ID' => $id]];
        },
        'sp_pedido_agregar_item' => function (mysqli $c, array $a): array {
            [$pedido, $producto, $estampado, $cantidad, $precio] = $a;
            pp_sql($c, "UPDATE productos SET STOCK_ACTUAL = STOCK_ACTUAL - ? WHERE ID = ? AND STOCK_ACTUAL >= ?", [$cantidad, $producto, $cantidad]);
            if ((int)$GLOBALS['pp_afectadas'] === 0) {
                throw new mysqli_sql_exception('Stock insuficiente', 1644); // igual que el SIGNAL del procedimiento
            }
            pp_sql($c, "INSERT INTO detalle_pedido (ID_PEDIDO, ID_PRODUCTOS, ID_ESTAMPADO, CANTIDAD, PRECIO, SUBTOTAL) VALUES (?, ?, ?, ?, ?, ? * ?)",
                [$pedido, $producto, $estampado, $cantidad, $precio, $precio, $cantidad]);
            return pp_id();
        },
        'sp_pago_insertar' => function (mysqli $c, array $a): array {
            pp_sql($c, "INSERT INTO pagos (ID_PEDIDO, ID_METODO_PAGO, MONTO, REFERENCIA_EXTERNA, ESTADO_PAGO, FECHA_PAGO)
                        VALUES (?, ?, ?, ?, 'PENDIENTE', NOW())", $a);
            return pp_id();
        },
        'sp_envio_insertar' => function (mysqli $c, array $a): array {
            [$pedido, $guia, $transp, $dir, $ciudad, $fecha, $desc] = $a;
            pp_sql($c, "INSERT INTO envios (ID_PEDIDO, NUMERO_GUIA, TRANSPORTISTA, DIRECCION_DESTINO, CIUDAD_DESTINO, ESTADO_ACTUAL, FECHA_ESTIMADA)
                        VALUES (?, ?, ?, ?, ?, 'Preparacion', ?)", [$pedido, $guia, $transp, $dir, $ciudad, $fecha]);
            $id = (int)$GLOBALS['pp_insert_id'];
            pp_sql($c, "INSERT INTO seguimiento_envios (ID_ENVIO, ESTADO, DESCRIPCION) VALUES (?, 'Preparacion', ?)", [$id, $desc]);
            return [['ID' => $id]];
        },
        'sp_envio_avanzar' => function (mysqli $c, array $a): array {
            [$envio, $etapa] = $a;
            pp_sql($c, "INSERT INTO seguimiento_envios (ID_ENVIO, ESTADO, DESCRIPCION) VALUES (?, ?, CONCAT('Actualizado a ', ?))", [$envio, $etapa, $etapa]);
            pp_sql($c, "UPDATE envios SET ESTADO_ACTUAL = ? WHERE ID = ?", [$etapa, $envio]);
            $estado = pp_sql($c, "SELECT ID FROM estados_pedidos WHERE NOMBRE = ? LIMIT 1", [$etapa])[0]['ID'] ?? null;
            if ($estado !== null) {
                pp_sql($c, "UPDATE pedidos pe JOIN envios en ON en.ID_PEDIDO = pe.ID SET pe.ID_ESTADO = ? WHERE en.ID = ?", [(int)$estado, $envio]);
            }
            return [['AFECTADAS' => 1]];
        },
        'sp_pedidos_listar' => fn(mysqli $c, array $a): array => pp_sql($c,
            "SELECT pe.ID, pe.TOTAL, pe.FECHA_DE_CREACION, ep.NOMBRE AS ESTADO, en.NUMERO_GUIA, u.NOMBRE AS CLIENTE, pg.ESTADO_PAGO
             FROM pedidos pe JOIN estados_pedidos ep ON pe.ID_ESTADO = ep.ID JOIN usuarios u ON pe.ID_USUARIO = u.ID
             LEFT JOIN envios en ON en.ID_PEDIDO = pe.ID LEFT JOIN pagos pg ON pg.ID_PEDIDO = pe.ID
             ORDER BY pe.FECHA_DE_CREACION DESC LIMIT ?", [$a[0]]),

        // ---------------- PQRS ----------------
        'sp_pqrs_insertar' => function (mysqli $c, array $a): array {
            pp_sql($c, "INSERT INTO pqrs (ID_USUARIO, NOMBRE, CORREO, TELEFONO, TIPO, ID_PEDIDO, MENSAJE) VALUES (?, ?, ?, ?, ?, ?, ?)", $a);
            $id = (int)$GLOBALS['pp_insert_id'];
            pp_sql($c, "UPDATE pqrs SET RADICADO = CONCAT('PQRS-', YEAR(CREADO_EN), '-', LPAD(?, 5, '0')) WHERE ID = ?", [$id, $id]);
            return pp_sql($c, "SELECT ID, RADICADO, CREADO_EN FROM pqrs WHERE ID = ?", [$id]);
        },
        'sp_pqrs_responder' => function (mysqli $c, array $a): array {
            [$id, $estado, $resp, $por] = $a;
            pp_sql($c, "UPDATE pqrs SET ESTADO = ?, RESPUESTA = COALESCE(?, RESPUESTA), RESPONDIDO_POR = ? WHERE ID = ?", [$estado, $resp, $por, $id]);
            return pp_afectadas();
        },
        'sp_pqrs_listar' => fn(mysqli $c, array $a): array => pp_sql($c,
            "SELECT q.*, u.NOMBRE AS RESPONDIO FROM pqrs q LEFT JOIN usuarios u ON u.ID = q.RESPONDIDO_POR
             WHERE (? = '' OR q.ESTADO = ?) ORDER BY FIELD(q.ESTADO, 'Recibida', 'En trámite', 'Resuelta'), q.ID ASC LIMIT 200",
            [$a[0], $a[0]]),
    ];
    return $p;
}
