-- ============================================================
-- Registro de auditoria del panel (quien cambio que y cuando).
-- NO hace falta importarlo: modelo/auditoria.php crea la tabla sola la primera vez.
-- Se deja por si se prefiere crearla a mano en phpMyAdmin.
-- ============================================================
CREATE TABLE IF NOT EXISTS `auditoria` (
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
