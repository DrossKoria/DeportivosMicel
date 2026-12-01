-- sql/2026-11-ofertas-temporadas.sql
-- Ofertas (descuento por producto con fecha de inicio y fin) y ajustes de la tienda (diseño de temporada).
-- No hace falta importarlo: el sistema crea estas tablas solo la primera vez (modelo/ofertas.php y modelo/temporadas.php).
-- Ya viene incluido al final de sql/deportivos_micel.sql.

CREATE TABLE IF NOT EXISTS `ofertas` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NOMBRE` varchar(150) NOT NULL,
  `ID_MARCA` int(11) NOT NULL,
  `PORCENTAJE` tinyint(3) UNSIGNED NOT NULL,
  `INICIO` datetime NOT NULL,
  `FIN` datetime NOT NULL,
  `CREADO_POR` int(11) DEFAULT NULL,
  `CREADO_EN` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `uq_oferta_producto` (`NOMBRE`,`ID_MARCA`),
  KEY `idx_oferta_fin` (`FIN`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `ajustes_tienda` (
  `CLAVE` varchar(50) NOT NULL,
  `VALOR` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`CLAVE`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Costo de envio cobrado en cada pedido (envio gratis desde un valor que se cambia en el panel). Pedidos sin fila = envio gratis.
CREATE TABLE IF NOT EXISTS `pedidos_envio` (
  `ID_PEDIDO` int(11) NOT NULL,
  `COSTO_ENVIO` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`ID_PEDIDO`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
