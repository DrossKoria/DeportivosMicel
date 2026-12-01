-- sql/produccion_limpia_tidb.sql - Base LIMPIA para TiDB Cloud (sin usuarios, pedidos ni datos de prueba).
-- Crea la base deportivos_micel si no existe, la selecciona y carga estructura + catalogo (13 productos).
-- Sin procedimientos almacenados: TiDB no los admite y la tienda usa su modo compatibilidad (mismo SQL desde PHP).
-- AUTO_ID_CACHE=1: los ID siguen de 1 en 1 en TiDB (MySQL y MariaDB ignoran ese comentario).
-- Despues crea el administrador con:  php herramientas/crear_admin.php  (y pega en TiDB lo que imprime).
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `deportivos_micel` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `deportivos_micel`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `ajustes_tienda`;
CREATE TABLE `ajustes_tienda` (
  `CLAVE` varchar(50) NOT NULL,
  `VALOR` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`CLAVE`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `auditoria`;
CREATE TABLE `auditoria` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_USUARIO` int(11) DEFAULT NULL,
  `ACCION` varchar(20) NOT NULL,
  `TABLA` varchar(40) NOT NULL,
  `ID_REGISTRO` int(11) DEFAULT NULL,
  `DETALLE` varchar(255) NOT NULL DEFAULT '',
  `IP` varchar(45) DEFAULT NULL,
  `FECHA` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `idx_auditoria_fecha` (`FECHA`),
  KEY `idx_auditoria_tabla` (`TABLA`,`ID_REGISTRO`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `categoria`;
CREATE TABLE `categoria` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(100) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `ACTIVA` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

INSERT INTO `categoria` VALUES
(1,'Ropa','Prendas deportivas: conjuntos, camisetas, buzos, sudaderas',1),
(2,'Calzado','Guayos y calzado deportivo especializado',1),
(3,'Equipamiento','Balones, guantes, canilleras, protecciones y accesorios',1),
(4,'Particular','Artículos personalizados bajo pedido especial',1),
(5,'Mixta','Tallas unicas para objetos ropa y calzado',1);
DROP TABLE IF EXISTS `colores`;
CREATE TABLE `colores` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(50) NOT NULL,
  `CODIGO_HEX` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

INSERT INTO `colores` VALUES
(1,'Negro','#000000'),
(2,'Blanco','#FFFFFF'),
(3,'Rojo','#FF0000'),
(4,'Azul','#0000FF'),
(5,'Verde','#008000'),
(6,'Amarillo','#FFFF00'),
(7,'Morado','#A020F0'),
(8,'Naranja','#FFA500'),
(9,'Personalizado','#CUSTOM'),
(10,'Predefinido','Default');
DROP TABLE IF EXISTS `comprobantes`;
CREATE TABLE `comprobantes` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_PAGO` int(11) DEFAULT NULL,
  `ID_PEDIDO` int(11) NOT NULL,
  `TIPO` varchar(50) NOT NULL,
  `NUMERO_DOC` varchar(100) DEFAULT NULL,
  `URL_DOCUMENTO` varchar(255) DEFAULT NULL,
  `ENVIADO_CORREO` tinyint(1) DEFAULT 0,
  `FECHA_ENVIO_CORREO` datetime DEFAULT NULL,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_comprobante_pago_tipo` (`ID_PAGO`,`TIPO`),
  KEY `ID_PEDIDO` (`ID_PEDIDO`),
  CONSTRAINT `comprobantes_ibfk_1` FOREIGN KEY (`ID_PAGO`) REFERENCES `pagos` (`ID`),
  CONSTRAINT `comprobantes_ibfk_2` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `contabilidad`;
CREATE TABLE `contabilidad` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_M_P` int(11) DEFAULT NULL,
  `ID_PEDIDO` int(11) DEFAULT NULL,
  `ID_PAGO` int(11) DEFAULT NULL,
  `TIPO_MOVIMIENTO` enum('INGRESO','SALIDA') NOT NULL,
  `CONCEPTO` varchar(150) DEFAULT NULL,
  `MONTO` decimal(12,2) NOT NULL,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  `FECHA_DE_ACTUALIZACION` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `ID_M_P` (`ID_M_P`),
  KEY `ID_PEDIDO` (`ID_PEDIDO`),
  KEY `ID_PAGO` (`ID_PAGO`),
  CONSTRAINT `contabilidad_ibfk_1` FOREIGN KEY (`ID_M_P`) REFERENCES `m_p` (`ID`),
  CONSTRAINT `contabilidad_ibfk_2` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`),
  CONSTRAINT `contabilidad_ibfk_3` FOREIGN KEY (`ID_PAGO`) REFERENCES `pagos` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `detalle_pedido`;
CREATE TABLE `detalle_pedido` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_PEDIDO` int(11) NOT NULL,
  `ID_PRODUCTOS` int(11) NOT NULL,
  `ID_ESTAMPADO` int(11) DEFAULT NULL,
  `CANTIDAD` int(11) NOT NULL,
  `PRECIO` decimal(12,2) NOT NULL,
  `SUBTOTAL` decimal(12,2) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `ID_PEDIDO` (`ID_PEDIDO`),
  KEY `ID_PRODUCTOS` (`ID_PRODUCTOS`),
  KEY `ID_ESTAMPADO` (`ID_ESTAMPADO`),
  CONSTRAINT `detalle_pedido_ibfk_1` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`),
  CONSTRAINT `detalle_pedido_ibfk_2` FOREIGN KEY (`ID_PRODUCTOS`) REFERENCES `productos` (`ID`),
  CONSTRAINT `detalle_pedido_ibfk_3` FOREIGN KEY (`ID_ESTAMPADO`) REFERENCES `estampado` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `entradas_producto`;
CREATE TABLE `entradas_producto` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_PRODUCTO` int(11) NOT NULL,
  `CANTIDAD` int(11) NOT NULL,
  `MOTIVO` varchar(150) DEFAULT NULL,
  `ID_USUARIO` int(11) DEFAULT NULL,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `ID_PRODUCTO` (`ID_PRODUCTO`),
  KEY `ID_USUARIO` (`ID_USUARIO`),
  CONSTRAINT `entradas_producto_ibfk_1` FOREIGN KEY (`ID_PRODUCTO`) REFERENCES `productos` (`ID`),
  CONSTRAINT `entradas_producto_ibfk_2` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `envios`;
CREATE TABLE `envios` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_PEDIDO` int(11) NOT NULL,
  `NUMERO_GUIA` varchar(100) NOT NULL,
  `TRANSPORTISTA` varchar(100) NOT NULL,
  `DIRECCION_DESTINO` varchar(255) NOT NULL,
  `CIUDAD_DESTINO` varchar(100) NOT NULL,
  `ESTADO_ACTUAL` varchar(50) NOT NULL,
  `FECHA_ESTIMADA` date DEFAULT NULL,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `ID_PEDIDO` (`ID_PEDIDO`),
  CONSTRAINT `envios_ibfk_1` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `estados_pedidos`;
CREATE TABLE `estados_pedidos` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(50) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `ORDEN` int(11) NOT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

INSERT INTO `estados_pedidos` VALUES
(1,'Preparacion','Pedido recibido, se está alistando',1),
(2,'Despacho','Paquete entregado al transportista',2),
(3,'En Ruta','En camino hacia el destino',3),
(4,'Entregado','Paquete recibido por el cliente',4),
(5,'Cancelado','Pedido anulado por cliente o por el sistema',5);
DROP TABLE IF EXISTS `estampado`;
CREATE TABLE `estampado` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(100) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `URL_IMAGEN` varchar(255) DEFAULT NULL,
  `ACTIVO` tinyint(1) DEFAULT 1,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

INSERT INTO `estampado` VALUES
(1,'Escudo Club Independiente Santa Fe','Escudo oficial bordado',NULL,1,'2026-07-01 13:41:44'),
(2,'Número de camiseta','Número personalizable 0-99',NULL,1,'2026-07-01 13:41:44'),
(3,'Logo Micel','Logotipo corporativo Micel','https://static.wixstatic.com/media/d35600_3fcca415a05944d2b4aa7c87a8a125af~mv2.png/v1/fill/w_74,h_30,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/micel%20logo_edited.png',1,'2026-07-01 13:41:44'),
(4,'Sin estampado','Prenda sin diseño adicional',NULL,1,'2026-07-01 13:41:44');
DROP TABLE IF EXISTS `m_p`;
CREATE TABLE `m_p` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CATEGORIA` varchar(100) NOT NULL,
  `NOMBRE` varchar(100) NOT NULL,
  `UNIDAD_MEDIDA` varchar(50) DEFAULT NULL,
  `PRECIO_UNIDAD` decimal(12,2) NOT NULL,
  `STOCK_ACTUAL` int(11) NOT NULL,
  `STOCK_MINIMO` int(11) NOT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

INSERT INTO `m_p` VALUES
(1,'Tela / Tejido','Poliéster Reciclado Repreve','Metros',100000.00,350,50),
(2,'Fibra / Elástico','Hilado de Licra Original','Kilos',100000.00,350,30),
(3,'Insumo / Cierres','Cierre Impermeable Track 5','Unidades',100000.00,350,100),
(4,'Insumo / Hilos','Hilo Gramax Elástico','Conos',100000.00,350,20),
(5,'Tela / Tejido','Membrana Cortavientos Pro','Metros',100000.00,350,40);
DROP TABLE IF EXISTS `marcas`;
CREATE TABLE `marcas` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(100) NOT NULL,
  `PAIS_ORIGEN` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

INSERT INTO `marcas` VALUES
(1,'Nike','EE.UU'),
(2,'Adidas','Alemania'),
(3,'Wilson','EE.UU'),
(4,'Mukasa','Colombia'),
(5,'Molten','Japón'),
(6,'Speedo','Reino Unido'),
(7,'Micel','Colombia');
DROP TABLE IF EXISTS `metodo_pagos`;
CREATE TABLE `metodo_pagos` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(50) NOT NULL,
  `ACTIVO` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

INSERT INTO `metodo_pagos` VALUES
(1,'Nequi',1),
(2,'Daviplata',1),
(3,'Efectivo',1),
(4,'PSE',1),
(5,'Tarjeta Crédito',0),
(6,'Bre-B',1);
DROP TABLE IF EXISTS `notificaciones`;
CREATE TABLE `notificaciones` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_USUARIO` int(11) NOT NULL,
  `ID_PEDIDO` int(11) DEFAULT NULL,
  `TIPO` varchar(50) NOT NULL,
  `MENSAJE` text NOT NULL,
  `LEIDA` tinyint(1) DEFAULT 0,
  `ENVIADA_EN` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `ID_USUARIO` (`ID_USUARIO`),
  KEY `ID_PEDIDO` (`ID_PEDIDO`),
  CONSTRAINT `notificaciones_ibfk_1` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`),
  CONSTRAINT `notificaciones_ibfk_2` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `ofertas`;
CREATE TABLE `ofertas` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(150) NOT NULL,
  `ID_MARCA` int(11) NOT NULL,
  `PORCENTAJE` tinyint(3) unsigned NOT NULL,
  `INICIO` datetime NOT NULL,
  `FIN` datetime NOT NULL,
  `CREADO_POR` int(11) DEFAULT NULL,
  `CREADO_EN` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_oferta_producto` (`NOMBRE`,`ID_MARCA`),
  KEY `idx_oferta_fin` (`FIN`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `pagos`;
CREATE TABLE `pagos` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_PEDIDO` int(11) NOT NULL,
  `ID_METODO_PAGO` int(11) NOT NULL,
  `MONTO` decimal(12,2) NOT NULL,
  `REFERENCIA_EXTERNA` varchar(100) DEFAULT NULL,
  `ESTADO_PAGO` varchar(50) NOT NULL,
  `FECHA_PAGO` datetime DEFAULT NULL,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_referencia_externa` (`REFERENCIA_EXTERNA`),
  KEY `ID_PEDIDO` (`ID_PEDIDO`),
  KEY `ID_METODO_PAGO` (`ID_METODO_PAGO`),
  CONSTRAINT `pagos_ibfk_1` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`),
  CONSTRAINT `pagos_ibfk_2` FOREIGN KEY (`ID_METODO_PAGO`) REFERENCES `metodo_pagos` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `pagos_eventos`;
CREATE TABLE `pagos_eventos` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `PASARELA` varchar(30) NOT NULL,
  `EVENTO_ID` varchar(120) NOT NULL,
  `REFERENCIA` varchar(100) NOT NULL,
  `TRANSACCION_ID` varchar(100) DEFAULT NULL,
  `ESTADO_RECIBIDO` varchar(20) NOT NULL,
  `MONTO_CENTAVOS` bigint(20) DEFAULT NULL,
  `RESULTADO` varchar(30) NOT NULL,
  `PAYLOAD` text DEFAULT NULL,
  `CREADO_EN` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_pasarela_evento` (`PASARELA`,`EVENTO_ID`),
  KEY `idx_referencia` (`REFERENCIA`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `pedidos`;
CREATE TABLE `pedidos` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_USUARIO` int(11) NOT NULL,
  `ID_ESTADO` int(11) NOT NULL,
  `ID_METODO_PAGO` int(11) NOT NULL,
  `TOTAL` decimal(12,2) NOT NULL,
  `NUMERO_GUIA` varchar(100) DEFAULT NULL,
  `NOTAS` text DEFAULT NULL,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  `FECHA_DE_ACTUALIZACIÓN` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `FECHA_DE_ENTREGA` date DEFAULT NULL,
  PRIMARY KEY (`ID`),
  KEY `ID_USUARIO` (`ID_USUARIO`),
  KEY `ID_ESTADO` (`ID_ESTADO`),
  KEY `ID_METODO_PAGO` (`ID_METODO_PAGO`),
  CONSTRAINT `pedidos_ibfk_1` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`),
  CONSTRAINT `pedidos_ibfk_2` FOREIGN KEY (`ID_ESTADO`) REFERENCES `estados_pedidos` (`ID`),
  CONSTRAINT `pedidos_ibfk_3` FOREIGN KEY (`ID_METODO_PAGO`) REFERENCES `metodo_pagos` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `pedidos_envio`;
CREATE TABLE `pedidos_envio` (
  `ID_PEDIDO` int(11) NOT NULL,
  `COSTO_ENVIO` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`ID_PEDIDO`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `pqrs`;
CREATE TABLE `pqrs` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `RADICADO` varchar(20) DEFAULT NULL,
  `ID_USUARIO` int(11) DEFAULT NULL,
  `NOMBRE` varchar(150) NOT NULL,
  `CORREO` varchar(100) NOT NULL,
  `TELEFONO` varchar(20) DEFAULT NULL,
  `TIPO` varchar(30) NOT NULL,
  `ID_PEDIDO` int(11) DEFAULT NULL,
  `MENSAJE` text NOT NULL,
  `ESTADO` varchar(20) NOT NULL DEFAULT 'Recibida',
  `RESPUESTA` text DEFAULT NULL,
  `RESPONDIDO_POR` int(11) DEFAULT NULL,
  `CREADO_EN` datetime NOT NULL DEFAULT current_timestamp(),
  `ACTUALIZADO_EN` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_pqrs_radicado` (`RADICADO`),
  KEY `ID_USUARIO` (`ID_USUARIO`),
  KEY `CORREO` (`CORREO`),
  KEY `pqrs_ibfk_respondio` (`RESPONDIDO_POR`),
  CONSTRAINT `pqrs_ibfk_respondio` FOREIGN KEY (`RESPONDIDO_POR`) REFERENCES `usuarios` (`ID`) ON DELETE SET NULL,
  CONSTRAINT `pqrs_ibfk_usuario` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `producto_medios`;
CREATE TABLE `producto_medios` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_PRODUCTO` int(11) NOT NULL,
  `TIPO` varchar(10) NOT NULL,
  `URL` varchar(255) NOT NULL,
  `ORDEN` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID`),
  KEY `ID_PRODUCTO` (`ID_PRODUCTO`),
  CONSTRAINT `producto_medios_ibfk_producto` FOREIGN KEY (`ID_PRODUCTO`) REFERENCES `productos` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

INSERT INTO `producto_medios` VALUES
(1,10,'imagen','img/productos/39338827082cd57c8450e688_d1.jpg',1),
(2,10,'imagen','img/productos/39338827082cd57c8450e688_d2.jpg',2),
(3,10,'imagen','img/productos/39338827082cd57c8450e688_d3.jpg',3),
(4,9,'imagen','img/productos/4c4d9eac5b5a0a9080eec612_d1.jpg',4),
(5,9,'imagen','img/productos/4c4d9eac5b5a0a9080eec612_d2.jpg',5),
(6,9,'imagen','img/productos/4c4d9eac5b5a0a9080eec612_d3.jpg',6),
(7,1,'imagen','img/productos/588987b046d1e67da64d66bb_d1.jpg',7),
(8,1,'imagen','img/productos/588987b046d1e67da64d66bb_d2.jpg',8),
(9,1,'imagen','img/productos/588987b046d1e67da64d66bb_d3.jpg',9),
(10,13,'imagen','img/productos/694a6be72ca9552dcffa1241_d1.jpg',10),
(11,13,'imagen','img/productos/694a6be72ca9552dcffa1241_d2.jpg',11),
(12,13,'imagen','img/productos/694a6be72ca9552dcffa1241_d3.jpg',12),
(13,5,'imagen','img/productos/6fc0c12b4fff4679cb575fb4_d1.jpg',13),
(14,5,'imagen','img/productos/6fc0c12b4fff4679cb575fb4_d2.jpg',14),
(15,5,'imagen','img/productos/6fc0c12b4fff4679cb575fb4_d3.jpg',15),
(16,8,'imagen','img/productos/895c13bb7a804aacbac86a83_d1.jpg',16),
(17,8,'imagen','img/productos/895c13bb7a804aacbac86a83_d2.jpg',17),
(18,8,'imagen','img/productos/895c13bb7a804aacbac86a83_d3.jpg',18),
(19,2,'imagen','img/productos/a5fd9d5f9456321e0b67e0fd_d1.jpg',19),
(20,2,'imagen','img/productos/a5fd9d5f9456321e0b67e0fd_d2.jpg',20),
(21,2,'imagen','img/productos/a5fd9d5f9456321e0b67e0fd_d3.jpg',21),
(22,4,'imagen','img/productos/aed308cb3d07acd03c1c3cab_d1.jpg',22),
(23,4,'imagen','img/productos/aed308cb3d07acd03c1c3cab_d2.jpg',23),
(24,4,'imagen','img/productos/aed308cb3d07acd03c1c3cab_d3.jpg',24),
(25,12,'imagen','img/productos/bdcd26fd0c015896bec77235_d1.jpg',25),
(26,12,'imagen','img/productos/bdcd26fd0c015896bec77235_d2.jpg',26),
(27,12,'imagen','img/productos/bdcd26fd0c015896bec77235_d3.jpg',27),
(28,11,'imagen','img/productos/bf5311e5150cb2f45c85aacc_d1.jpg',28),
(29,11,'imagen','img/productos/bf5311e5150cb2f45c85aacc_d2.jpg',29),
(30,11,'imagen','img/productos/bf5311e5150cb2f45c85aacc_d3.jpg',30),
(31,7,'imagen','img/productos/e28be09185f6a865eaa1d0ac_d1.jpg',31),
(32,7,'imagen','img/productos/e28be09185f6a865eaa1d0ac_d2.jpg',32),
(33,7,'imagen','img/productos/e28be09185f6a865eaa1d0ac_d3.jpg',33),
(34,3,'imagen','img/productos/ea6de44a755f7cc0fd7a03ad_d1.jpg',34),
(35,3,'imagen','img/productos/ea6de44a755f7cc0fd7a03ad_d2.jpg',35),
(36,3,'imagen','img/productos/ea6de44a755f7cc0fd7a03ad_d3.jpg',36),
(37,6,'imagen','img/productos/f2fd1691720d9ea7678be9e7_d1.jpg',37),
(38,6,'imagen','img/productos/f2fd1691720d9ea7678be9e7_d2.jpg',38),
(39,6,'imagen','img/productos/f2fd1691720d9ea7678be9e7_d3.jpg',39);
DROP TABLE IF EXISTS `productos`;
CREATE TABLE `productos` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_CATEGORIA` int(11) NOT NULL,
  `ID_TAMAÑOS` int(11) NOT NULL,
  `ID_COLOR` int(11) NOT NULL,
  `ID_MARCA` int(11) NOT NULL,
  `SKU_CODIGO` varchar(100) DEFAULT NULL,
  `NOMBRE` varchar(150) NOT NULL,
  `DESCRIPCION` text DEFAULT NULL,
  `IMAGEN_URL` varchar(255) DEFAULT NULL,
  `PERMITE_PERSONALIZAR` tinyint(1) DEFAULT 0,
  `PRODUCTO_ACTIVO` tinyint(1) DEFAULT 1,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  `STOCK_ACTUAL` int(11) NOT NULL,
  `PRECIO` decimal(12,2) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `ID_CATEGORIA` (`ID_CATEGORIA`),
  KEY `ID_TAMAÑOS` (`ID_TAMAÑOS`),
  KEY `ID_COLOR` (`ID_COLOR`),
  KEY `ID_MARCA` (`ID_MARCA`),
  CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`ID_CATEGORIA`) REFERENCES `categoria` (`ID`),
  CONSTRAINT `productos_ibfk_2` FOREIGN KEY (`ID_TAMAÑOS`) REFERENCES `tamaños` (`ID`),
  CONSTRAINT `productos_ibfk_3` FOREIGN KEY (`ID_COLOR`) REFERENCES `colores` (`ID`),
  CONSTRAINT `productos_ibfk_4` FOREIGN KEY (`ID_MARCA`) REFERENCES `marcas` (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

INSERT INTO `productos` VALUES
(1,3,8,1,7,NULL,'Balón de Fútbol Nº5','Balón oficial FIFA tamaño 5','img/productos/588987b046d1e67da64d66bb.png',0,1,'2026-07-01 14:05:55',30,100000.00),
(2,3,8,10,7,NULL,'Balón de Baloncesto Nº7','Cuero sintético varonil','img/productos/a5fd9d5f9456321e0b67e0fd.jpg',0,1,'2026-07-01 14:05:55',0,140000.00),
(3,3,8,1,2,NULL,'Balón de Voleibol','Cuero o sintético suave','img/productos/ea6de44a755f7cc0fd7a03ad.png',0,1,'2026-07-01 14:05:55',11,180000.00),
(4,3,3,4,7,NULL,'Guantes de Portero','Guantes con espuma de agarre','img/productos/aed308cb3d07acd03c1c3cab.png',0,1,'2026-07-01 14:05:55',7,140000.00),
(5,3,3,3,7,NULL,'Canilleras / Espinilleras','Protección de tibias homologada','img/productos/6fc0c12b4fff4679cb575fb4.png',0,1,'2026-07-01 14:05:55',9,150000.00),
(6,1,4,4,3,NULL,'Conjunto de Fútbol','Camiseta + pantaloneta futbol','img/productos/f2fd1691720d9ea7678be9e7.png',1,1,'2026-07-01 14:05:55',8,200000.00),
(7,1,6,4,3,'CONJ-VEST-XXL-AZUL-WILSON','Conjunto de Baloncesto','Camiseta + pantaloneta basket','img/productos/e28be09185f6a865eaa1d0ac.png',1,1,'2026-07-01 14:05:55',4,220000.00),
(8,1,2,1,2,NULL,'Conjunto de Volleyball','Camiseta + pantaloneta volley','img/productos/895c13bb7a804aacbac86a83.png',1,1,'2026-07-01 14:05:55',9,100000.00),
(9,1,4,1,2,NULL,'Camiseta Deportiva','Camiseta individual manga corta/larga','img/productos/4c4d9eac5b5a0a9080eec612.png',1,1,'2026-07-01 14:05:55',8,100000.00),
(10,1,5,9,2,NULL,'Buzo Deportivo','Buzo con capucha, material ligero','img/productos/39338827082cd57c8450e688.png',1,1,'2026-07-01 14:05:55',5,100000.00),
(11,1,4,1,2,NULL,'Sudadera','Pantalón deportivo tipo sudadera','img/productos/bf5311e5150cb2f45c85aacc.png',1,1,'2026-07-01 14:05:55',28,100000.00),
(12,2,28,5,1,NULL,'Guayos','Tacos profesionales varios terrenos','img/productos/bdcd26fd0c015896bec77235.png',0,1,'2026-07-01 14:05:55',8,150000.00),
(13,3,8,2,2,NULL,'balon shiny','','img/productos/694a6be72ca9552dcffa1241.png',0,1,'2026-09-07 17:24:20',0,500000.00);
DROP TABLE IF EXISTS `reseñas`;
CREATE TABLE `reseñas` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_USUARIO` int(11) NOT NULL,
  `ID_PRODUCTO` int(11) NOT NULL,
  `CALIFICACION` int(11) NOT NULL CHECK (`CALIFICACION` between 1 and 5),
  `COMENTARIO` text DEFAULT NULL,
  `VISIBLE` tinyint(1) DEFAULT 1,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `ID_USUARIO` (`ID_USUARIO`),
  KEY `ID_PRODUCTO` (`ID_PRODUCTO`),
  CONSTRAINT `reseñas_ibfk_1` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`),
  CONSTRAINT `reseñas_ibfk_2` FOREIGN KEY (`ID_PRODUCTO`) REFERENCES `productos` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `restablecimientos_password`;
CREATE TABLE `restablecimientos_password` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_USUARIO` int(11) NOT NULL,
  `TOKEN` varchar(255) NOT NULL,
  `EXPIRA_EN` datetime NOT NULL,
  `USADO` tinyint(1) DEFAULT 0,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `ID_USUARIO` (`ID_USUARIO`),
  KEY `TOKEN` (`TOKEN`),
  CONSTRAINT `restablecimientos_password_ibfk_1` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE_ROL` varchar(50) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

INSERT INTO `roles` VALUES
(1,'cliente','Usuario que navega y compra en el e-commerce'),
(2,'administrador','Acceso total al sistema: productos, pedidos, contabilidad'),
(3,'disenador','Gestiona catálogo y opciones de personalización visual'),
(4,'atencion_cliente','Soporte, seguimiento de pedidos y comprobantes'),
(5,'corte','Producción: corte de materiales'),
(6,'confeccion','Producción: costura y armado de prendas'),
(7,'estampado','Producción: aplicación de diseños gráficos');
DROP TABLE IF EXISTS `seguimiento_envios`;
CREATE TABLE `seguimiento_envios` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_ENVIO` int(11) NOT NULL,
  `ESTADO` varchar(50) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `REGISTRADO_EN` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `ID_ENVIO` (`ID_ENVIO`),
  CONSTRAINT `seguimiento_envios_ibfk_1` FOREIGN KEY (`ID_ENVIO`) REFERENCES `envios` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `sesiones`;
CREATE TABLE `sesiones` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_USUARIO` int(11) NOT NULL,
  `TOKEN` varchar(255) NOT NULL,
  `IP_ORIGEN` varchar(45) DEFAULT NULL,
  `DISPOSITIVO` varchar(150) DEFAULT NULL,
  `EXPIRA_EN` datetime NOT NULL,
  `ACTIVA` tinyint(1) DEFAULT 1,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  `ULTIMA_ACTIVIDAD` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `ID_USUARIO` (`ID_USUARIO`),
  CONSTRAINT `sesiones_ibfk_1` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

DROP TABLE IF EXISTS `tamaños`;
CREATE TABLE `tamaños` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_CATEGORIA` int(11) NOT NULL,
  `TAMAÑOS` varchar(50) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `ID_CATEGORIA` (`ID_CATEGORIA`),
  CONSTRAINT `tamaños_ibfk_1` FOREIGN KEY (`ID_CATEGORIA`) REFERENCES `categoria` (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;

INSERT INTO `tamaños` VALUES
(1,1,'XS'),
(2,1,'S'),
(3,1,'M'),
(4,1,'L'),
(5,1,'XL'),
(6,1,'XXL'),
(7,1,'XXXL'),
(8,5,'TALLA ÚNICA'),
(9,2,'15'),
(10,2,'16'),
(11,2,'17'),
(12,2,'18'),
(13,2,'19'),
(14,2,'20'),
(15,2,'21'),
(16,2,'22'),
(17,2,'23'),
(18,2,'24'),
(19,2,'25'),
(20,2,'26'),
(21,2,'27'),
(22,2,'28'),
(23,2,'29'),
(24,2,'30'),
(25,2,'31'),
(26,2,'32'),
(27,2,'33'),
(28,2,'34'),
(29,2,'35'),
(30,2,'36'),
(31,2,'37'),
(32,2,'38'),
(33,2,'39'),
(34,2,'40'),
(35,2,'41');
DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_ROL` int(11) NOT NULL,
  `NOMBRE` varchar(150) NOT NULL,
  `DOCUMENTO` varchar(50) NOT NULL,
  `TIPO_DOC` varchar(10) NOT NULL,
  `CORREO` varchar(100) NOT NULL,
  `PASSWORD` varchar(255) NOT NULL,
  `CIUDAD` varchar(100) DEFAULT NULL,
  `TELEFONO` varchar(20) DEFAULT NULL,
  `AVATAR_URL` varchar(255) DEFAULT NULL,
  `ENLACE_PUBLICO` varchar(255) DEFAULT NULL,
  `IDIOMA` varchar(10) NOT NULL DEFAULT 'es',
  `ZONA_HORARIA` varchar(50) NOT NULL DEFAULT 'America/Bogota',
  `TEMA` enum('claro','oscuro') NOT NULL DEFAULT 'claro',
  `ACTIVO` tinyint(1) DEFAULT 1,
  `INTENTOS_FALLIDOS` int(11) DEFAULT 0,
  `BLOQUEADO_HASTA` datetime DEFAULT NULL,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  `AUTORIZO_DATOS_EN` datetime DEFAULT NULL,
  `POLITICA_VERSION` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`ID`),
  UNIQUE KEY `DOCUMENTO` (`DOCUMENTO`),
  UNIQUE KEY `CORREO` (`CORREO`),
  KEY `ID_ROL` (`ID_ROL`),
  CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`ID_ROL`) REFERENCES `roles` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci /*T![auto_id_cache] AUTO_ID_CACHE=1 */;




SET FOREIGN_KEY_CHECKS = 1;
