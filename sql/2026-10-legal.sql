-- sql/2026-10-legal.sql
-- Cambios de base de datos para la parte legal (importar UNA vez en phpMyAdmin sobre deportivos_micel):
--   1. Prueba de la autorizacion de tratamiento de datos de cada cliente (Ley 1581 de 2012).
--   2. Tabla del canal PQRS con numero de radicado y seguimiento (Ley 2439 de 2024).
-- Si ya importaste sql/deportivos_micel.sql DESPUES de esta fecha, estos cambios ya vienen incluidos.

ALTER TABLE `usuarios`
  ADD COLUMN `AUTORIZO_DATOS_EN` datetime DEFAULT NULL,
  ADD COLUMN `POLITICA_VERSION` varchar(80) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `pqrs` (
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
  CONSTRAINT `pqrs_ibfk_usuario` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`) ON DELETE SET NULL,
  CONSTRAINT `pqrs_ibfk_respondio` FOREIGN KEY (`RESPONDIDO_POR`) REFERENCES `usuarios` (`ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
