-- sql/2026-12-procedimientos.sql
-- Procedimientos almacenados del CRUD de Deportivos MICEL (Matriz CRUD: ver docs/MATRIZ_CRUD.md).
-- La tienda (PHP) llama cada operacion con CALL a traves de db_llamar() (modelo/procedimientos.php).
--
-- Como aplicarlo en una base existente:
--   phpMyAdmin -> deportivos_micel -> Importar -> este archivo -> Continuar
--   (o en la consola:  mysql -u root deportivos_micel < sql/2026-12-procedimientos.sql)
-- Se puede volver a importar cuantas veces se quiera: cada procedimiento se borra y se crea de nuevo.
--
-- Notas tecnicas:
--  * SQL SECURITY INVOKER: se ejecutan con los permisos de quien los llama (el usuario de la tienda), asi no
--    dependen del usuario que los creo (evita errores de DEFINER al pasar la base a un hosting).
--  * Los textos llegan como utf8mb4 y las comparaciones fijan utf8mb4_general_ci (la de las tablas), para
--    que funcione igual en MariaDB (XAMPP) y en MySQL 8 (cuya intercalacion por defecto es otra).
--  * Los INSERT devuelven el ID nuevo (SELECT ... AS ID) y los UPDATE/DELETE las filas afectadas (AFECTADAS).

SET NAMES utf8mb4;

DELIMITER $$

-- =====================================================================================================
-- USUARIOS   (C: sp_usuario_insertar  R: sp_usuarios_contar / sp_usuarios_listar
--             U: sp_usuario_actualizar  D: sp_usuario_cambiar_estado -> baja logica, nunca se borra)
-- =====================================================================================================
DROP PROCEDURE IF EXISTS sp_usuario_insertar $$
CREATE PROCEDURE sp_usuario_insertar(
    IN p_rol INT, IN p_nombre VARCHAR(150) CHARACTER SET utf8mb4, IN p_documento VARCHAR(50) CHARACTER SET utf8mb4,
    IN p_tipo_doc VARCHAR(10) CHARACTER SET utf8mb4, IN p_correo VARCHAR(100) CHARACTER SET utf8mb4,
    IN p_password VARCHAR(255) CHARACTER SET utf8mb4, IN p_ciudad VARCHAR(100) CHARACTER SET utf8mb4,
    IN p_telefono VARCHAR(20) CHARACTER SET utf8mb4, IN p_activo TINYINT)
SQL SECURITY INVOKER
BEGIN
    INSERT INTO usuarios (ID_ROL, NOMBRE, DOCUMENTO, TIPO_DOC, CORREO, PASSWORD, CIUDAD, TELEFONO, ACTIVO)
    VALUES (p_rol, p_nombre, p_documento, p_tipo_doc, p_correo, p_password, p_ciudad, p_telefono, p_activo);
    SELECT LAST_INSERT_ID() AS ID;
END $$

-- p_password NULL = la contrasena no cambia. Si cambia, tambien se quita el bloqueo por intentos fallidos.
DROP PROCEDURE IF EXISTS sp_usuario_actualizar $$
CREATE PROCEDURE sp_usuario_actualizar(
    IN p_id INT, IN p_rol INT, IN p_nombre VARCHAR(150) CHARACTER SET utf8mb4, IN p_documento VARCHAR(50) CHARACTER SET utf8mb4,
    IN p_tipo_doc VARCHAR(10) CHARACTER SET utf8mb4, IN p_correo VARCHAR(100) CHARACTER SET utf8mb4,
    IN p_ciudad VARCHAR(100) CHARACTER SET utf8mb4, IN p_telefono VARCHAR(20) CHARACTER SET utf8mb4, IN p_activo TINYINT,
    IN p_password VARCHAR(255) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    UPDATE usuarios
       SET ID_ROL = p_rol, NOMBRE = p_nombre, DOCUMENTO = p_documento, TIPO_DOC = p_tipo_doc, CORREO = p_correo,
           CIUDAD = p_ciudad, TELEFONO = p_telefono, ACTIVO = p_activo,
           INTENTOS_FALLIDOS = IF(p_password IS NULL, INTENTOS_FALLIDOS, 0),
           BLOQUEADO_HASTA   = IF(p_password IS NULL, BLOQUEADO_HASTA, NULL),
           PASSWORD          = COALESCE(p_password, PASSWORD)
     WHERE ID = p_id;
    SELECT ROW_COUNT() AS AFECTADAS;
END $$

DROP PROCEDURE IF EXISTS sp_usuario_cambiar_estado $$
CREATE PROCEDURE sp_usuario_cambiar_estado(IN p_id INT, IN p_activo TINYINT)
SQL SECURITY INVOKER
BEGIN
    UPDATE usuarios SET ACTIVO = p_activo WHERE ID = p_id;
    SELECT ROW_COUNT() AS AFECTADAS;
END $$

-- p_rol 0 = todos los roles; p_buscar '' = sin busqueda (busca en nombre y correo).
DROP PROCEDURE IF EXISTS sp_usuarios_contar $$
CREATE PROCEDURE sp_usuarios_contar(IN p_rol INT, IN p_buscar VARCHAR(100) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    SELECT COUNT(*) AS N
      FROM usuarios u
     WHERE (p_rol = 0 OR u.ID_ROL = p_rol)
       AND (p_buscar = '' OR u.NOMBRE LIKE CONCAT('%', p_buscar, '%') COLLATE utf8mb4_general_ci
                          OR u.CORREO LIKE CONCAT('%', p_buscar, '%') COLLATE utf8mb4_general_ci);
END $$

DROP PROCEDURE IF EXISTS sp_usuarios_listar $$
CREATE PROCEDURE sp_usuarios_listar(IN p_rol INT, IN p_buscar VARCHAR(100) CHARACTER SET utf8mb4,
                                    IN p_orden VARCHAR(20) CHARACTER SET utf8mb4, IN p_limite INT, IN p_desde INT)
SQL SECURITY INVOKER
BEGIN
    SELECT u.ID, u.NOMBRE, u.DOCUMENTO, u.TIPO_DOC, u.CORREO, u.CIUDAD, u.TELEFONO, u.ACTIVO, r.NOMBRE_ROL, r.ID AS ID_ROL
      FROM usuarios u JOIN roles r ON u.ID_ROL = r.ID
     WHERE (p_rol = 0 OR u.ID_ROL = p_rol)
       AND (p_buscar = '' OR u.NOMBRE LIKE CONCAT('%', p_buscar, '%') COLLATE utf8mb4_general_ci
                          OR u.CORREO LIKE CONCAT('%', p_buscar, '%') COLLATE utf8mb4_general_ci)
     ORDER BY CASE WHEN p_orden = 'nombre_asc'  THEN u.NOMBRE END ASC,
              CASE WHEN p_orden = 'nombre_desc' THEN u.NOMBRE END DESC,
              CASE WHEN p_orden = 'correo_asc'  THEN u.CORREO END ASC,
              CASE WHEN p_orden = 'correo_desc' THEN u.CORREO END DESC,
              CASE WHEN p_orden = 'activo_desc' THEN u.ACTIVO END DESC,
              u.NOMBRE ASC, u.ID ASC
     LIMIT p_limite OFFSET p_desde;
END $$

-- =====================================================================================================
-- PRODUCTOS  (cada talla/color es una fila "variante"; el panel muestra una fila por nombre + marca)
--   C: sp_producto_insertar   R: sp_productos_contar / sp_productos_listar
--   U: sp_producto_actualizar, sp_producto_cambiar_foto, sp_producto_variante_actualizar
--   D: sp_producto_dar_baja (todas sus variantes), sp_producto_variante_desactivar -> baja logica
-- =====================================================================================================
DROP PROCEDURE IF EXISTS sp_producto_insertar $$
CREATE PROCEDURE sp_producto_insertar(
    IN p_categoria INT, IN p_talla INT, IN p_color INT, IN p_marca INT, IN p_sku VARCHAR(100) CHARACTER SET utf8mb4,
    IN p_nombre VARCHAR(150) CHARACTER SET utf8mb4, IN p_descripcion TEXT CHARACTER SET utf8mb4,
    IN p_imagen VARCHAR(255) CHARACTER SET utf8mb4, IN p_personalizar TINYINT, IN p_stock INT, IN p_precio DECIMAL(12,2))
SQL SECURITY INVOKER
BEGIN
    INSERT INTO productos (ID_CATEGORIA, ID_TAMAÑOS, ID_COLOR, ID_MARCA, SKU_CODIGO, NOMBRE, DESCRIPCION, IMAGEN_URL,
                           PERMITE_PERSONALIZAR, STOCK_ACTUAL, PRECIO)
    VALUES (p_categoria, p_talla, p_color, p_marca, p_sku, p_nombre, p_descripcion, p_imagen, p_personalizar, p_stock, p_precio);
    SELECT LAST_INSERT_ID() AS ID;
END $$

-- Datos comunes de todas las variantes (tambien las dadas de baja). La oferta va por nombre y marca: si cambian,
-- la oferta los sigue y se descarta una oferta vieja que hubiera quedado con el nombre nuevo.
DROP PROCEDURE IF EXISTS sp_producto_actualizar $$
CREATE PROCEDURE sp_producto_actualizar(
    IN p_nombre_actual VARCHAR(150) CHARACTER SET utf8mb4, IN p_marca_actual INT,
    IN p_categoria INT, IN p_marca INT, IN p_nombre VARCHAR(150) CHARACTER SET utf8mb4,
    IN p_descripcion TEXT CHARACTER SET utf8mb4, IN p_personalizar TINYINT, IN p_precio DECIMAL(12,2))
SQL SECURITY INVOKER
BEGIN
    DECLARE v_afectadas INT DEFAULT 0;
    UPDATE productos
       SET ID_CATEGORIA = p_categoria, ID_MARCA = p_marca, NOMBRE = p_nombre, DESCRIPCION = p_descripcion,
           PERMITE_PERSONALIZAR = p_personalizar, PRECIO = p_precio
     WHERE NOMBRE = p_nombre_actual COLLATE utf8mb4_general_ci AND ID_MARCA = p_marca_actual;
    SET v_afectadas = ROW_COUNT();
    DELETE FROM ofertas
     WHERE NOMBRE = p_nombre COLLATE utf8mb4_general_ci AND ID_MARCA = p_marca
       AND NOT (NOMBRE = p_nombre_actual COLLATE utf8mb4_general_ci AND ID_MARCA = p_marca_actual);
    UPDATE ofertas SET NOMBRE = p_nombre, ID_MARCA = p_marca
     WHERE NOMBRE = p_nombre_actual COLLATE utf8mb4_general_ci AND ID_MARCA = p_marca_actual;
    SELECT v_afectadas AS AFECTADAS;
END $$

-- La foto cambia en las variantes activas que tenian la foto anterior (o ninguna, si se pone una nueva).
DROP PROCEDURE IF EXISTS sp_producto_cambiar_foto $$
CREATE PROCEDURE sp_producto_cambiar_foto(
    IN p_nombre VARCHAR(150) CHARACTER SET utf8mb4, IN p_marca INT,
    IN p_imagen VARCHAR(255) CHARACTER SET utf8mb4, IN p_imagen_actual VARCHAR(255) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    UPDATE productos SET IMAGEN_URL = p_imagen
     WHERE NOMBRE = p_nombre COLLATE utf8mb4_general_ci AND ID_MARCA = p_marca AND PRODUCTO_ACTIVO = 1
       AND (IMAGEN_URL <=> p_imagen_actual COLLATE utf8mb4_general_ci OR (p_imagen IS NOT NULL AND IMAGEN_URL IS NULL));
    SELECT ROW_COUNT() AS AFECTADAS;
END $$

-- SKU y ajuste de stock de una variante (p_cambio puede ser negativo; el stock nunca queda por debajo de 0).
DROP PROCEDURE IF EXISTS sp_producto_variante_actualizar $$
CREATE PROCEDURE sp_producto_variante_actualizar(IN p_id INT, IN p_sku VARCHAR(100) CHARACTER SET utf8mb4, IN p_cambio INT)
SQL SECURITY INVOKER
BEGIN
    UPDATE productos SET SKU_CODIGO = p_sku, STOCK_ACTUAL = GREATEST(0, STOCK_ACTUAL + p_cambio) WHERE ID = p_id;
    SELECT ROW_COUNT() AS AFECTADAS;
END $$

DROP PROCEDURE IF EXISTS sp_producto_variante_desactivar $$
CREATE PROCEDURE sp_producto_variante_desactivar(IN p_id INT)
SQL SECURITY INVOKER
BEGIN
    UPDATE productos SET PRODUCTO_ACTIVO = 0 WHERE ID = p_id;
    SELECT ROW_COUNT() AS AFECTADAS;
END $$

-- Baja logica de un producto completo (todas sus tallas y colores): los pedidos ya facturados lo siguen citando.
DROP PROCEDURE IF EXISTS sp_producto_dar_baja $$
CREATE PROCEDURE sp_producto_dar_baja(IN p_id INT)
SQL SECURITY INVOKER
BEGIN
    UPDATE productos p JOIN productos x ON x.ID = p_id AND p.NOMBRE = x.NOMBRE AND p.ID_MARCA = x.ID_MARCA
       SET p.PRODUCTO_ACTIVO = 0
     WHERE p.PRODUCTO_ACTIVO = 1;
    SELECT ROW_COUNT() AS AFECTADAS;
END $$

-- p_categoria 0 = todas; p_buscar '' = sin busqueda (busca en nombre y SKU). Cuenta productos (nombre + marca).
DROP PROCEDURE IF EXISTS sp_productos_contar $$
CREATE PROCEDURE sp_productos_contar(IN p_categoria INT, IN p_buscar VARCHAR(100) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    SELECT COUNT(*) AS N FROM (
        SELECT 1 FROM productos p
         WHERE p.PRODUCTO_ACTIVO = 1
           AND (p_categoria = 0 OR p.ID_CATEGORIA = p_categoria)
           AND (p_buscar = '' OR p.NOMBRE LIKE CONCAT('%', p_buscar, '%') COLLATE utf8mb4_general_ci
                              OR p.SKU_CODIGO LIKE CONCAT('%', p_buscar, '%') COLLATE utf8mb4_general_ci)
         GROUP BY p.NOMBRE, p.ID_MARCA) x;
END $$

DROP PROCEDURE IF EXISTS sp_productos_listar $$
CREATE PROCEDURE sp_productos_listar(IN p_categoria INT, IN p_buscar VARCHAR(100) CHARACTER SET utf8mb4,
                                     IN p_orden VARCHAR(20) CHARACTER SET utf8mb4, IN p_limite INT, IN p_desde INT)
SQL SECURITY INVOKER
BEGIN
    SELECT p.ID, p.NOMBRE, p.SKU_CODIGO, p.IMAGEN_URL, p.PERMITE_PERSONALIZAR, c.NOMBRE AS CATEGORIA, m.NOMBRE AS MARCA,
           g.STOCK_ACTUAL, g.AGOTADAS, g.VARIANTES, g.TALLAS, g.COLORES, g.N_COLORES, g.PRECIO_MIN, g.PRECIO_MAX
      FROM (SELECT MIN(p.ID) AS ID_REP, SUM(p.STOCK_ACTUAL) AS STOCK_ACTUAL, SUM(p.STOCK_ACTUAL <= 0) AS AGOTADAS,
                   COUNT(*) AS VARIANTES, COUNT(DISTINCT p.ID_COLOR) AS N_COLORES,
                   GROUP_CONCAT(DISTINCT t.TAMAÑOS ORDER BY t.ID SEPARATOR ', ') AS TALLAS,
                   GROUP_CONCAT(DISTINCT co.NOMBRE ORDER BY co.ID SEPARATOR ', ') AS COLORES,
                   MIN(p.PRECIO) AS PRECIO_MIN, MAX(p.PRECIO) AS PRECIO_MAX
              FROM productos p
              JOIN tamaños t ON p.ID_TAMAÑOS = t.ID
              JOIN colores co ON p.ID_COLOR = co.ID
             WHERE p.PRODUCTO_ACTIVO = 1
               AND (p_categoria = 0 OR p.ID_CATEGORIA = p_categoria)
               AND (p_buscar = '' OR p.NOMBRE LIKE CONCAT('%', p_buscar, '%') COLLATE utf8mb4_general_ci
                                  OR p.SKU_CODIGO LIKE CONCAT('%', p_buscar, '%') COLLATE utf8mb4_general_ci)
             GROUP BY p.NOMBRE, p.ID_MARCA) g
      JOIN productos p ON p.ID = g.ID_REP
      JOIN categoria c ON p.ID_CATEGORIA = c.ID
      JOIN marcas m ON p.ID_MARCA = m.ID
     ORDER BY CASE WHEN p_orden = 'nombre_asc'  THEN p.NOMBRE END ASC,
              CASE WHEN p_orden = 'nombre_desc' THEN p.NOMBRE END DESC,
              CASE WHEN p_orden = 'precio_asc'  THEN g.PRECIO_MIN END ASC,
              CASE WHEN p_orden = 'precio_desc' THEN g.PRECIO_MIN END DESC,
              CASE WHEN p_orden = 'stock_asc'   THEN g.STOCK_ACTUAL END ASC,
              CASE WHEN p_orden = 'stock_desc'  THEN g.STOCK_ACTUAL END DESC,
              p.NOMBRE ASC, p.ID ASC
     LIMIT p_limite OFFSET p_desde;
END $$

-- =====================================================================================================
-- CATEGORIAS (C: sp_categoria_insertar  R: sp_categorias_listar  U: sp_categoria_actualizar
--             D: sp_categoria_cambiar_estado -> baja logica: los productos la siguen citando)
-- =====================================================================================================
DROP PROCEDURE IF EXISTS sp_categoria_insertar $$
CREATE PROCEDURE sp_categoria_insertar(IN p_nombre VARCHAR(100) CHARACTER SET utf8mb4, IN p_descripcion VARCHAR(255) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    INSERT INTO categoria (NOMBRE, DESCRIPCION, ACTIVA) VALUES (p_nombre, p_descripcion, 1);
    SELECT LAST_INSERT_ID() AS ID;
END $$

DROP PROCEDURE IF EXISTS sp_categoria_actualizar $$
CREATE PROCEDURE sp_categoria_actualizar(IN p_id INT, IN p_nombre VARCHAR(100) CHARACTER SET utf8mb4,
                                         IN p_descripcion VARCHAR(255) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    UPDATE categoria SET NOMBRE = p_nombre, DESCRIPCION = p_descripcion WHERE ID = p_id;
    SELECT ROW_COUNT() AS AFECTADAS;
END $$

DROP PROCEDURE IF EXISTS sp_categoria_cambiar_estado $$
CREATE PROCEDURE sp_categoria_cambiar_estado(IN p_id INT, IN p_activa TINYINT)
SQL SECURITY INVOKER
BEGIN
    UPDATE categoria SET ACTIVA = p_activa WHERE ID = p_id;
    SELECT ROW_COUNT() AS AFECTADAS;
END $$

DROP PROCEDURE IF EXISTS sp_categorias_listar $$
CREATE PROCEDURE sp_categorias_listar()
SQL SECURITY INVOKER
BEGIN
    SELECT c.ID, c.NOMBRE, c.DESCRIPCION, c.ACTIVA, COUNT(p.ID) AS TOTAL_PRODUCTOS
      FROM categoria c LEFT JOIN productos p ON p.ID_CATEGORIA = c.ID
     GROUP BY c.ID, c.NOMBRE, c.DESCRIPCION, c.ACTIVA
     ORDER BY c.NOMBRE;
END $$

-- =====================================================================================================
-- MARCAS     (C: sp_marca_insertar  R: sp_marcas_listar  U: sp_marca_actualizar
--             D: sp_marca_eliminar -> borrado fisico; si hay productos con esa marca la llave foranea lo impide)
-- =====================================================================================================
DROP PROCEDURE IF EXISTS sp_marca_insertar $$
CREATE PROCEDURE sp_marca_insertar(IN p_nombre VARCHAR(100) CHARACTER SET utf8mb4, IN p_pais VARCHAR(50) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    INSERT INTO marcas (NOMBRE, PAIS_ORIGEN) VALUES (p_nombre, p_pais);
    SELECT LAST_INSERT_ID() AS ID;
END $$

DROP PROCEDURE IF EXISTS sp_marca_actualizar $$
CREATE PROCEDURE sp_marca_actualizar(IN p_id INT, IN p_nombre VARCHAR(100) CHARACTER SET utf8mb4, IN p_pais VARCHAR(50) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    UPDATE marcas SET NOMBRE = p_nombre, PAIS_ORIGEN = p_pais WHERE ID = p_id;
    SELECT ROW_COUNT() AS AFECTADAS;
END $$

DROP PROCEDURE IF EXISTS sp_marca_eliminar $$
CREATE PROCEDURE sp_marca_eliminar(IN p_id INT)
SQL SECURITY INVOKER
BEGIN
    DELETE FROM marcas WHERE ID = p_id;
    SELECT ROW_COUNT() AS AFECTADAS;
END $$

DROP PROCEDURE IF EXISTS sp_marcas_listar $$
CREATE PROCEDURE sp_marcas_listar()
SQL SECURITY INVOKER
BEGIN
    SELECT m.ID, m.NOMBRE, m.PAIS_ORIGEN, COUNT(p.ID) AS TOTAL_PRODUCTOS
      FROM marcas m LEFT JOIN productos p ON p.ID_MARCA = m.ID
     GROUP BY m.ID, m.NOMBRE, m.PAIS_ORIGEN
     ORDER BY m.NOMBRE;
END $$

-- =====================================================================================================
-- PEDIDOS Y ENVIOS
--   C: sp_pedido_insertar, sp_pedido_agregar_item, sp_pago_insertar, sp_envio_insertar
--   R: sp_pedidos_listar      U: sp_envio_avanzar (etapas del envio y estado del pedido)
--   D: no se borran: un pedido se CANCELA (etapa "Cancelado"), por trazabilidad contable y legal.
-- =====================================================================================================
-- Pedido nuevo en estado 1 ("Preparacion") con su costo de envio.
DROP PROCEDURE IF EXISTS sp_pedido_insertar $$
CREATE PROCEDURE sp_pedido_insertar(IN p_usuario INT, IN p_metodo INT, IN p_total DECIMAL(12,2),
                                    IN p_notas TEXT CHARACTER SET utf8mb4, IN p_costo_envio DECIMAL(12,2))
SQL SECURITY INVOKER
BEGIN
    DECLARE v_id INT;
    INSERT INTO pedidos (ID_USUARIO, ID_ESTADO, ID_METODO_PAGO, TOTAL, NOTAS) VALUES (p_usuario, 1, p_metodo, p_total, p_notas);
    SET v_id = LAST_INSERT_ID();
    INSERT INTO pedidos_envio (ID_PEDIDO, COSTO_ENVIO) VALUES (v_id, p_costo_envio);
    SELECT v_id AS ID;
END $$

-- Un articulo del pedido: descuenta el stock y guarda el detalle. Si no alcanza el stock, falla (y la tienda
-- deshace todo el pedido, porque corre dentro de una transaccion).
DROP PROCEDURE IF EXISTS sp_pedido_agregar_item $$
CREATE PROCEDURE sp_pedido_agregar_item(IN p_pedido INT, IN p_producto INT, IN p_estampado INT, IN p_cantidad INT,
                                        IN p_precio DECIMAL(12,2))
SQL SECURITY INVOKER
BEGIN
    UPDATE productos SET STOCK_ACTUAL = STOCK_ACTUAL - p_cantidad WHERE ID = p_producto AND STOCK_ACTUAL >= p_cantidad;
    IF ROW_COUNT() = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock insuficiente';
    END IF;
    INSERT INTO detalle_pedido (ID_PEDIDO, ID_PRODUCTOS, ID_ESTAMPADO, CANTIDAD, PRECIO, SUBTOTAL)
    VALUES (p_pedido, p_producto, p_estampado, p_cantidad, p_precio, p_precio * p_cantidad);
    SELECT LAST_INSERT_ID() AS ID;
END $$

DROP PROCEDURE IF EXISTS sp_pago_insertar $$
CREATE PROCEDURE sp_pago_insertar(IN p_pedido INT, IN p_metodo INT, IN p_monto DECIMAL(12,2),
                                  IN p_referencia VARCHAR(100) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    INSERT INTO pagos (ID_PEDIDO, ID_METODO_PAGO, MONTO, REFERENCIA_EXTERNA, ESTADO_PAGO, FECHA_PAGO)
    VALUES (p_pedido, p_metodo, p_monto, p_referencia, 'PENDIENTE', NOW());
    SELECT LAST_INSERT_ID() AS ID;
END $$

-- Envio nuevo en "Preparacion" con su primer registro de seguimiento.
DROP PROCEDURE IF EXISTS sp_envio_insertar $$
CREATE PROCEDURE sp_envio_insertar(IN p_pedido INT, IN p_guia VARCHAR(100) CHARACTER SET utf8mb4,
                                   IN p_transportista VARCHAR(100) CHARACTER SET utf8mb4,
                                   IN p_direccion VARCHAR(255) CHARACTER SET utf8mb4, IN p_ciudad VARCHAR(100) CHARACTER SET utf8mb4,
                                   IN p_fecha_estimada DATE, IN p_descripcion VARCHAR(255) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    DECLARE v_id INT;
    INSERT INTO envios (ID_PEDIDO, NUMERO_GUIA, TRANSPORTISTA, DIRECCION_DESTINO, CIUDAD_DESTINO, ESTADO_ACTUAL, FECHA_ESTIMADA)
    VALUES (p_pedido, p_guia, p_transportista, p_direccion, p_ciudad, 'Preparacion', p_fecha_estimada);
    SET v_id = LAST_INSERT_ID();
    INSERT INTO seguimiento_envios (ID_ENVIO, ESTADO, DESCRIPCION) VALUES (v_id, 'Preparacion', p_descripcion);
    SELECT v_id AS ID;
END $$

-- Pasa el envio a otra etapa: deja el registro de seguimiento y, si la etapa existe como estado de pedido,
-- actualiza tambien el pedido.
DROP PROCEDURE IF EXISTS sp_envio_avanzar $$
CREATE PROCEDURE sp_envio_avanzar(IN p_envio INT, IN p_etapa VARCHAR(50) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    DECLARE v_estado INT DEFAULT NULL;
    INSERT INTO seguimiento_envios (ID_ENVIO, ESTADO, DESCRIPCION) VALUES (p_envio, p_etapa, CONCAT('Actualizado a ', p_etapa));
    UPDATE envios SET ESTADO_ACTUAL = p_etapa WHERE ID = p_envio;
    SELECT ID INTO v_estado FROM estados_pedidos WHERE NOMBRE = p_etapa COLLATE utf8mb4_general_ci LIMIT 1;
    IF v_estado IS NOT NULL THEN
        UPDATE pedidos pe JOIN envios en ON en.ID_PEDIDO = pe.ID SET pe.ID_ESTADO = v_estado WHERE en.ID = p_envio;
    END IF;
    SELECT 1 AS AFECTADAS;
END $$

DROP PROCEDURE IF EXISTS sp_pedidos_listar $$
CREATE PROCEDURE sp_pedidos_listar(IN p_limite INT)
SQL SECURITY INVOKER
BEGIN
    SELECT pe.ID, pe.TOTAL, pe.FECHA_DE_CREACION, ep.NOMBRE AS ESTADO, en.NUMERO_GUIA, u.NOMBRE AS CLIENTE, pg.ESTADO_PAGO
      FROM pedidos pe
      JOIN estados_pedidos ep ON pe.ID_ESTADO = ep.ID
      JOIN usuarios u ON pe.ID_USUARIO = u.ID
      LEFT JOIN envios en ON en.ID_PEDIDO = pe.ID
      LEFT JOIN pagos pg ON pg.ID_PEDIDO = pe.ID
     ORDER BY pe.FECHA_DE_CREACION DESC
     LIMIT p_limite;
END $$

-- =====================================================================================================
-- PQRS       (C: sp_pqrs_insertar  R: sp_pqrs_listar  U: sp_pqrs_responder
--             D: no se borran: la Ley 1480 exige conservar las peticiones y sus respuestas)
-- =====================================================================================================
-- Crea la PQRS y le asigna el radicado PQRS-AAAA-00000 a partir de su ID.
DROP PROCEDURE IF EXISTS sp_pqrs_insertar $$
CREATE PROCEDURE sp_pqrs_insertar(IN p_usuario INT, IN p_nombre VARCHAR(150) CHARACTER SET utf8mb4,
                                  IN p_correo VARCHAR(100) CHARACTER SET utf8mb4, IN p_telefono VARCHAR(20) CHARACTER SET utf8mb4,
                                  IN p_tipo VARCHAR(30) CHARACTER SET utf8mb4, IN p_pedido INT, IN p_mensaje TEXT CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    DECLARE v_id INT;
    INSERT INTO pqrs (ID_USUARIO, NOMBRE, CORREO, TELEFONO, TIPO, ID_PEDIDO, MENSAJE)
    VALUES (p_usuario, p_nombre, p_correo, p_telefono, p_tipo, p_pedido, p_mensaje);
    SET v_id = LAST_INSERT_ID();
    UPDATE pqrs SET RADICADO = CONCAT('PQRS-', YEAR(CREADO_EN), '-', LPAD(v_id, 5, '0')) WHERE ID = v_id;
    SELECT ID, RADICADO, CREADO_EN FROM pqrs WHERE ID = v_id;
END $$

-- p_respuesta NULL = se conserva la respuesta anterior (solo cambia el estado).
DROP PROCEDURE IF EXISTS sp_pqrs_responder $$
CREATE PROCEDURE sp_pqrs_responder(IN p_id INT, IN p_estado VARCHAR(20) CHARACTER SET utf8mb4,
                                   IN p_respuesta TEXT CHARACTER SET utf8mb4, IN p_respondido_por INT)
SQL SECURITY INVOKER
BEGIN
    UPDATE pqrs SET ESTADO = p_estado, RESPUESTA = COALESCE(p_respuesta, RESPUESTA), RESPONDIDO_POR = p_respondido_por
     WHERE ID = p_id;
    SELECT ROW_COUNT() AS AFECTADAS;
END $$

-- p_estado '' = todas.
DROP PROCEDURE IF EXISTS sp_pqrs_listar $$
CREATE PROCEDURE sp_pqrs_listar(IN p_estado VARCHAR(20) CHARACTER SET utf8mb4)
SQL SECURITY INVOKER
BEGIN
    SELECT q.*, u.NOMBRE AS RESPONDIO
      FROM pqrs q LEFT JOIN usuarios u ON u.ID = q.RESPONDIDO_POR
     WHERE (p_estado = '' OR q.ESTADO = p_estado COLLATE utf8mb4_general_ci)
     ORDER BY FIELD(q.ESTADO, 'Recibida', 'En trámite', 'Resuelta'), q.ID ASC
     LIMIT 200;
END $$

DELIMITER ;
