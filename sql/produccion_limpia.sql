-- sql/produccion_limpia.sql  -  Base de datos para la PAGINA REAL de Deportivos MICEL.
-- Estructura completa + catalogo (13 productos con sus fotos en img/productos), categorias,
-- tallas, colores, marcas, estampados, materias primas, roles, estados, metodos de pago y la galeria
-- de fotos de detalle de cada producto (img/productos/*_d1..d3.jpg).
-- SIN usuarios, pedidos, pagos ni datos de prueba.
--
-- Como usarla en el hosting:
--   1) Crea la base de datos y su usuario en el panel del hosting (cPanel -> Bases de datos MySQL).
--   2) phpMyAdmin -> selecciona esa base -> Importar -> este archivo -> Continuar.
--   3) En tu PC (XAMPP Shell): php herramientas\crear_admin.php  y pega en la pestaña SQL lo que imprime.
--   4) Pon el nombre de la base, el usuario y la clave en el .env del hosting (DB_NAME, DB_USER, DB_PASS, DB_PORT=3306).
-- Si agregaste productos propios en tu XAMPP que no estan aqui, usa en cambio una copia de tu base
-- y corre sobre ella sql/limpiar_para_produccion.sql.

/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `ajustes_tienda`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ajustes_tienda` (
  `CLAVE` varchar(50) NOT NULL,
  `VALOR` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`CLAVE`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `ajustes_tienda` DISABLE KEYS */;
/*!40000 ALTER TABLE `ajustes_tienda` ENABLE KEYS */;
DROP TABLE IF EXISTS `auditoria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `auditoria` DISABLE KEYS */;
/*!40000 ALTER TABLE `auditoria` ENABLE KEYS */;
DROP TABLE IF EXISTS `categoria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categoria` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(100) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `ACTIVA` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `categoria` DISABLE KEYS */;
INSERT INTO `categoria` VALUES
(1,'Ropa','Prendas deportivas: conjuntos, camisetas, buzos, sudaderas',1),
(2,'Calzado','Guayos y calzado deportivo especializado',1),
(3,'Equipamiento','Balones, guantes, canilleras, protecciones y accesorios',1),
(4,'Particular','Artículos personalizados bajo pedido especial',1),
(5,'Mixta','Tallas unicas para objetos ropa y calzado',1);
/*!40000 ALTER TABLE `categoria` ENABLE KEYS */;
DROP TABLE IF EXISTS `colores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `colores` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(50) NOT NULL,
  `CODIGO_HEX` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `colores` DISABLE KEYS */;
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
/*!40000 ALTER TABLE `colores` ENABLE KEYS */;
DROP TABLE IF EXISTS `comprobantes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `comprobantes` DISABLE KEYS */;
/*!40000 ALTER TABLE `comprobantes` ENABLE KEYS */;
DROP TABLE IF EXISTS `contabilidad`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `contabilidad` DISABLE KEYS */;
/*!40000 ALTER TABLE `contabilidad` ENABLE KEYS */;
DROP TABLE IF EXISTS `detalle_pedido`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `detalle_pedido` DISABLE KEYS */;
/*!40000 ALTER TABLE `detalle_pedido` ENABLE KEYS */;
DROP TABLE IF EXISTS `entradas_producto`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `entradas_producto` DISABLE KEYS */;
/*!40000 ALTER TABLE `entradas_producto` ENABLE KEYS */;
DROP TABLE IF EXISTS `envios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `envios` DISABLE KEYS */;
/*!40000 ALTER TABLE `envios` ENABLE KEYS */;
DROP TABLE IF EXISTS `estados_pedidos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `estados_pedidos` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(50) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `ORDEN` int(11) NOT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `estados_pedidos` DISABLE KEYS */;
INSERT INTO `estados_pedidos` VALUES
(1,'Preparacion','Pedido recibido, se está alistando',1),
(2,'Despacho','Paquete entregado al transportista',2),
(3,'En Ruta','En camino hacia el destino',3),
(4,'Entregado','Paquete recibido por el cliente',4),
(5,'Cancelado','Pedido anulado por cliente o por el sistema',5);
/*!40000 ALTER TABLE `estados_pedidos` ENABLE KEYS */;
DROP TABLE IF EXISTS `estampado`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `estampado` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(100) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `URL_IMAGEN` varchar(255) DEFAULT NULL,
  `ACTIVO` tinyint(1) DEFAULT 1,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `estampado` DISABLE KEYS */;
INSERT INTO `estampado` VALUES
(1,'Escudo Club Independiente Santa Fe','Escudo oficial bordado',NULL,1,'2026-07-01 13:41:44'),
(2,'Número de camiseta','Número personalizable 0-99',NULL,1,'2026-07-01 13:41:44'),
(3,'Logo Micel','Logotipo corporativo Micel','https://static.wixstatic.com/media/d35600_3fcca415a05944d2b4aa7c87a8a125af~mv2.png/v1/fill/w_74,h_30,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/micel%20logo_edited.png',1,'2026-07-01 13:41:44'),
(4,'Sin estampado','Prenda sin diseño adicional',NULL,1,'2026-07-01 13:41:44');
/*!40000 ALTER TABLE `estampado` ENABLE KEYS */;
DROP TABLE IF EXISTS `m_p`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `m_p` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CATEGORIA` varchar(100) NOT NULL,
  `NOMBRE` varchar(100) NOT NULL,
  `UNIDAD_MEDIDA` varchar(50) DEFAULT NULL,
  `PRECIO_UNIDAD` decimal(12,2) NOT NULL,
  `STOCK_ACTUAL` int(11) NOT NULL,
  `STOCK_MINIMO` int(11) NOT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `m_p` DISABLE KEYS */;
INSERT INTO `m_p` VALUES
(1,'Tela / Tejido','Poliéster Reciclado Repreve','Metros',100000.00,350,50),
(2,'Fibra / Elástico','Hilado de Licra Original','Kilos',100000.00,350,30),
(3,'Insumo / Cierres','Cierre Impermeable Track 5','Unidades',100000.00,350,100),
(4,'Insumo / Hilos','Hilo Gramax Elástico','Conos',100000.00,350,20),
(5,'Tela / Tejido','Membrana Cortavientos Pro','Metros',100000.00,350,40);
/*!40000 ALTER TABLE `m_p` ENABLE KEYS */;
DROP TABLE IF EXISTS `marcas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `marcas` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(100) NOT NULL,
  `PAIS_ORIGEN` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `marcas` DISABLE KEYS */;
INSERT INTO `marcas` VALUES
(1,'Nike','EE.UU'),
(2,'Adidas','Alemania'),
(3,'Wilson','EE.UU'),
(4,'Mukasa','Colombia'),
(5,'Molten','Japón'),
(6,'Speedo','Reino Unido'),
(7,'Micel','Colombia');
/*!40000 ALTER TABLE `marcas` ENABLE KEYS */;
DROP TABLE IF EXISTS `metodo_pagos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `metodo_pagos` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(50) NOT NULL,
  `ACTIVO` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `metodo_pagos` DISABLE KEYS */;
INSERT INTO `metodo_pagos` VALUES
(1,'Nequi',1),
(2,'Daviplata',1),
(3,'Efectivo',1),
(4,'PSE',1),
(5,'Tarjeta Crédito',0),
(6,'Bre-B',1);
/*!40000 ALTER TABLE `metodo_pagos` ENABLE KEYS */;
DROP TABLE IF EXISTS `notificaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `notificaciones` DISABLE KEYS */;
/*!40000 ALTER TABLE `notificaciones` ENABLE KEYS */;
DROP TABLE IF EXISTS `ofertas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `ofertas` DISABLE KEYS */;
/*!40000 ALTER TABLE `ofertas` ENABLE KEYS */;
DROP TABLE IF EXISTS `pagos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `pagos` DISABLE KEYS */;
/*!40000 ALTER TABLE `pagos` ENABLE KEYS */;
DROP TABLE IF EXISTS `pagos_eventos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `pagos_eventos` DISABLE KEYS */;
/*!40000 ALTER TABLE `pagos_eventos` ENABLE KEYS */;
DROP TABLE IF EXISTS `pedidos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `pedidos` DISABLE KEYS */;
/*!40000 ALTER TABLE `pedidos` ENABLE KEYS */;
DROP TABLE IF EXISTS `pedidos_envio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pedidos_envio` (
  `ID_PEDIDO` int(11) NOT NULL,
  `COSTO_ENVIO` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`ID_PEDIDO`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `pedidos_envio` DISABLE KEYS */;
/*!40000 ALTER TABLE `pedidos_envio` ENABLE KEYS */;
DROP TABLE IF EXISTS `pqrs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `pqrs` DISABLE KEYS */;
/*!40000 ALTER TABLE `pqrs` ENABLE KEYS */;
DROP TABLE IF EXISTS `producto_medios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `producto_medios` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_PRODUCTO` int(11) NOT NULL,
  `TIPO` varchar(10) NOT NULL,
  `URL` varchar(255) NOT NULL,
  `ORDEN` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID`),
  KEY `ID_PRODUCTO` (`ID_PRODUCTO`),
  CONSTRAINT `producto_medios_ibfk_producto` FOREIGN KEY (`ID_PRODUCTO`) REFERENCES `productos` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `producto_medios` DISABLE KEYS */;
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
/*!40000 ALTER TABLE `producto_medios` ENABLE KEYS */;
DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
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
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
DROP TABLE IF EXISTS `reseñas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `reseñas` DISABLE KEYS */;
/*!40000 ALTER TABLE `reseñas` ENABLE KEYS */;
DROP TABLE IF EXISTS `restablecimientos_password`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `restablecimientos_password` DISABLE KEYS */;
/*!40000 ALTER TABLE `restablecimientos_password` ENABLE KEYS */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE_ROL` varchar(50) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES
(1,'cliente','Usuario que navega y compra en el e-commerce'),
(2,'administrador','Acceso total al sistema: productos, pedidos, contabilidad'),
(3,'disenador','Gestiona catálogo y opciones de personalización visual'),
(4,'atencion_cliente','Soporte, seguimiento de pedidos y comprobantes'),
(5,'corte','Producción: corte de materiales'),
(6,'confeccion','Producción: costura y armado de prendas'),
(7,'estampado','Producción: aplicación de diseños gráficos');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
DROP TABLE IF EXISTS `seguimiento_envios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `seguimiento_envios` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_ENVIO` int(11) NOT NULL,
  `ESTADO` varchar(50) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `REGISTRADO_EN` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `ID_ENVIO` (`ID_ENVIO`),
  CONSTRAINT `seguimiento_envios_ibfk_1` FOREIGN KEY (`ID_ENVIO`) REFERENCES `envios` (`ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `seguimiento_envios` DISABLE KEYS */;
/*!40000 ALTER TABLE `seguimiento_envios` ENABLE KEYS */;
DROP TABLE IF EXISTS `sesiones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `sesiones` DISABLE KEYS */;
/*!40000 ALTER TABLE `sesiones` ENABLE KEYS */;
DROP TABLE IF EXISTS `tamaños`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tamaños` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_CATEGORIA` int(11) NOT NULL,
  `TAMAÑOS` varchar(50) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `ID_CATEGORIA` (`ID_CATEGORIA`),
  CONSTRAINT `tamaños_ibfk_1` FOREIGN KEY (`ID_CATEGORIA`) REFERENCES `categoria` (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `tamaños` DISABLE KEYS */;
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
/*!40000 ALTER TABLE `tamaños` ENABLE KEYS */;
DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- ---------------------------------------------------------------------------------------------
-- Procedimientos almacenados del CRUD (copia de sql/2026-12-procedimientos.sql)
-- ---------------------------------------------------------------------------------------------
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
