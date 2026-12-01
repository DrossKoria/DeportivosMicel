-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 08-10-2026 a las 03:13:06
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `deportivos_micel`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categoria`
--

CREATE TABLE `categoria` (
  `ID` int(11) NOT NULL,
  `NOMBRE` varchar(100) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `ACTIVA` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `categoria`
--

INSERT INTO `categoria` (`ID`, `NOMBRE`, `DESCRIPCION`, `ACTIVA`) VALUES
(1, 'Ropa', 'Prendas deportivas: conjuntos, camisetas, buzos, sudaderas', 1),
(2, 'Calzado', 'Guayos y calzado deportivo especializado', 1),
(3, 'Equipamiento', 'Balones, guantes, canilleras, protecciones y accesorios', 1),
(4, 'Particular', 'Artículos personalizados bajo pedido especial', 1),
(5, 'Mixta', 'Tallas unicas para objetos ropa y calzado', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `colores`
--

CREATE TABLE `colores` (
  `ID` int(11) NOT NULL,
  `NOMBRE` varchar(50) NOT NULL,
  `CODIGO_HEX` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `colores`
--

INSERT INTO `colores` (`ID`, `NOMBRE`, `CODIGO_HEX`) VALUES
(1, 'Negro', '#000000'),
(2, 'Blanco', '#FFFFFF'),
(3, 'Rojo', '#FF0000'),
(4, 'Azul', '#0000FF'),
(5, 'Verde', '#008000'),
(6, 'Amarillo', '#FFFF00'),
(7, 'Morado', '#A020F0'),
(8, 'Naranja', '#FFA500'),
(9, 'Personalizado', '#CUSTOM'),
(10, 'Predefinido', 'Default');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `comprobantes`
--

CREATE TABLE `comprobantes` (
  `ID` int(11) NOT NULL,
  `ID_PAGO` int(11) DEFAULT NULL,
  `ID_PEDIDO` int(11) NOT NULL,
  `TIPO` varchar(50) NOT NULL,
  `NUMERO_DOC` varchar(100) DEFAULT NULL,
  `URL_DOCUMENTO` varchar(255) DEFAULT NULL,
  `ENVIADO_CORREO` tinyint(1) DEFAULT 0,
  `FECHA_ENVIO_CORREO` datetime DEFAULT NULL,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `comprobantes`
--

INSERT INTO `comprobantes` (`ID`, `ID_PAGO`, `ID_PEDIDO`, `TIPO`, `NUMERO_DOC`, `URL_DOCUMENTO`, `ENVIADO_CORREO`, `FECHA_ENVIO_CORREO`, `FECHA_DE_CREACION`) VALUES
(1, 1, 1, 'FACTURA', NULL, NULL, 0, NULL, '2026-07-01 14:42:30'),
(2, 2, 2, 'FACTURA', NULL, NULL, 0, NULL, '2026-07-01 14:42:30'),
(3, 2, 2, 'COMPROBANTE', 'COM-2026-0005', 'https://cdn.micel.co/docs/comp002.pdf', 0, NULL, '2026-07-01 14:42:30'),
(4, 3, 3, 'FACTURA', NULL, NULL, 0, NULL, '2026-07-01 14:42:30'),
(5, 6, 6, 'FACTURA', 'FAC-2025-0006', NULL, 0, NULL, '2026-07-01 14:42:30'),
(6, 9, 12, 'FACTURA', 'FAC-2026-0012', NULL, 0, NULL, '2026-09-07 17:18:01'),
(7, 10, 13, 'FACTURA', 'FAC-2026-0013', NULL, 0, NULL, '2026-09-10 16:24:19'),
(8, 11, 14, 'FACTURA', 'FAC-2026-0014', NULL, 0, NULL, '2026-09-10 16:33:52'),
(9, 12, 15, 'FACTURA', 'FAC-2026-0015', NULL, 0, NULL, '2026-09-13 14:32:44'),
(10, 13, 16, 'FACTURA', 'FAC-2026-0016', NULL, 0, NULL, '2026-09-14 18:00:35'),
(11, 5, 5, 'FACTURA', 'FAC-2026-0005', NULL, 0, NULL, '2026-09-14 18:04:28'),
(12, 14, 17, 'FACTURA', 'FAC-2026-0017', NULL, 0, NULL, '2026-09-16 17:19:35'),
(13, 15, 18, 'FACTURA', 'FAC-2026-0018', NULL, 0, NULL, '2026-09-16 22:11:53'),
(14, 16, 19, 'FACTURA', 'FAC-2026-0019', NULL, 1, '2026-09-17 17:07:28', '2026-09-17 17:07:24'),
(15, 17, 20, 'FACTURA', 'FAC-2026-0020', NULL, 1, '2026-09-17 19:14:42', '2026-09-17 19:14:38'),
(16, 18, 21, 'FACTURA', 'FAC-2026-0021', NULL, 1, '2026-09-17 19:18:49', '2026-09-17 19:18:44'),
(17, 19, 22, 'FACTURA', 'FAC-2026-0022', NULL, 1, '2026-09-17 19:43:57', '2026-09-17 19:43:53'),
(18, 20, 23, 'FACTURA', 'FAC-2026-0023', NULL, 1, '2026-09-17 19:45:36', '2026-09-17 19:45:32'),
(19, 21, 24, 'FACTURA', 'FAC-2026-0024', NULL, 1, '2026-09-18 22:33:16', '2026-09-18 22:33:12'),
(20, 22, 25, 'FACTURA', 'FAC-2026-0025', NULL, 1, '2026-09-18 22:37:31', '2026-09-18 22:37:26'),
(21, 23, 27, 'FACTURA', 'FAC-2026-0027', NULL, 1, '2026-09-18 22:51:19', '2026-09-18 22:51:15'),
(22, 24, 28, 'FACTURA', 'FAC-2026-0028', NULL, 1, '2026-09-18 23:05:59', '2026-09-18 23:05:55'),
(23, 25, 29, 'FACTURA', 'FAC-2026-0029', NULL, 1, '2026-09-19 08:17:03', '2026-09-19 08:16:58'),
(24, 26, 30, 'FACTURA', 'FAC-2026-0030', NULL, 0, NULL, '2026-09-21 13:26:24'),
(25, 27, 31, 'FACTURA', 'FAC-2026-0031', NULL, 0, NULL, '2026-09-21 13:28:45'),
(26, 28, 32, 'FACTURA', 'FAC-2026-0032', NULL, 0, NULL, '2026-09-21 14:08:30'),
(27, 29, 33, 'FACTURA', 'FAC-2026-0033', NULL, 0, NULL, '2026-09-21 14:14:22'),
(28, 30, 34, 'FACTURA', 'FAC-2026-0034', NULL, 1, '2026-09-21 14:22:00', '2026-09-21 14:21:55'),
(29, 31, 35, 'FACTURA', 'FAC-2026-0035', NULL, 1, '2026-09-21 14:25:08', '2026-09-21 14:25:05'),
(30, 32, 36, 'FACTURA', 'FAC-2026-0036', NULL, 1, '2026-09-21 15:08:20', '2026-09-21 15:08:17'),
(31, 7, 7, 'FACTURA', 'FAC-2026-0007', NULL, 0, NULL, '2026-09-24 15:19:32'),
(32, 33, 37, 'FACTURA', 'FAC-2026-0037', NULL, 1, '2026-09-26 15:05:56', '2026-09-26 15:05:52'),
(33, 34, 38, 'FACTURA', 'FAC-2026-0038', NULL, 0, NULL, '2026-09-26 15:34:18'),
(34, 35, 39, 'FACTURA', 'FAC-2026-0039', NULL, 0, NULL, '2026-09-26 15:54:33'),
(35, 37, 41, 'FACTURA', 'FAC-2026-0041', NULL, 0, NULL, '2026-09-26 15:59:22'),
(36, 41, 45, 'FACTURA', 'FAC-2026-0045', NULL, 1, '2026-09-28 13:56:54', '2026-09-28 13:56:50'),
(37, 43, 47, 'FACTURA', 'FAC-2026-0047', NULL, 1, '2026-09-30 14:45:07', '2026-09-30 14:45:03'),
(38, 39, 43, 'FACTURA', 'FAC-2026-0043', NULL, 1, '2026-09-30 14:51:00', '2026-09-30 14:50:57'),
(39, 45, 49, 'FACTURA', 'FAC-2026-0049', NULL, 0, NULL, '2026-10-07 19:33:25'),
(40, 46, 50, 'FACTURA', 'FAC-2026-0050', NULL, 0, NULL, '2026-10-07 19:46:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `contabilidad`
--

CREATE TABLE `contabilidad` (
  `ID` int(11) NOT NULL,
  `ID_M_P` int(11) DEFAULT NULL,
  `ID_PEDIDO` int(11) DEFAULT NULL,
  `ID_PAGO` int(11) DEFAULT NULL,
  `TIPO_MOVIMIENTO` enum('INGRESO','SALIDA') NOT NULL,
  `CONCEPTO` varchar(150) DEFAULT NULL,
  `MONTO` decimal(12,2) NOT NULL,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  `FECHA_DE_ACTUALIZACION` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `contabilidad`
--

INSERT INTO `contabilidad` (`ID`, `ID_M_P`, `ID_PEDIDO`, `ID_PAGO`, `TIPO_MOVIMIENTO`, `CONCEPTO`, `MONTO`, `FECHA_DE_CREACION`, `FECHA_DE_ACTUALIZACION`) VALUES
(1, NULL, 1, 1, 'INGRESO', NULL, 140000.00, '2026-06-17 00:00:00', '2026-07-01 14:41:18'),
(2, NULL, 2, 2, 'INGRESO', NULL, 280000.00, '2026-06-15 00:00:00', '2026-07-01 14:41:18'),
(3, NULL, 3, 3, 'INGRESO', NULL, 220000.00, '2026-06-11 00:00:00', '2026-07-01 14:41:18'),
(4, NULL, 4, 4, 'INGRESO', NULL, 220000.00, '2026-05-01 00:00:00', '2026-07-01 14:41:18'),
(5, NULL, 6, 6, 'INGRESO', NULL, 100000.00, '2026-06-12 00:00:00', '2026-07-01 14:41:18'),
(6, 3, NULL, NULL, 'SALIDA', NULL, 100000.00, '2026-06-10 00:00:00', '2026-07-01 14:41:18'),
(7, NULL, 12, 9, 'INGRESO', NULL, 100000.00, '2026-09-07 17:18:01', '2026-09-07 17:18:01'),
(8, NULL, 13, 10, 'INGRESO', NULL, 140000.00, '2026-09-10 16:24:19', '2026-09-10 16:24:19'),
(9, NULL, 14, 11, 'INGRESO', NULL, 300000.00, '2026-09-10 16:33:52', '2026-09-10 16:33:52'),
(10, NULL, NULL, NULL, 'INGRESO', 'tela buena calidad', 500000.00, '2026-09-13 09:22:01', '2026-09-13 09:22:01'),
(11, NULL, NULL, NULL, 'SALIDA', 'personal', 700000.00, '2026-09-13 09:22:39', '2026-09-13 09:22:39'),
(12, NULL, NULL, NULL, 'SALIDA', 'personal', 700000.00, '2026-09-13 09:22:42', '2026-09-13 09:22:42'),
(13, NULL, NULL, NULL, 'SALIDA', 'personal', 700000.00, '2026-09-13 09:22:58', '2026-09-13 09:22:58'),
(14, NULL, NULL, NULL, 'INGRESO', 'tela buena calidad', 4000000.00, '2026-09-13 09:23:21', '2026-09-13 09:23:21'),
(15, NULL, 15, 12, 'INGRESO', NULL, 140000.00, '2026-09-13 14:32:44', '2026-09-13 14:32:44'),
(16, NULL, 16, 13, 'INGRESO', NULL, 500000.00, '2026-09-14 18:00:35', '2026-09-14 18:00:35'),
(17, NULL, 5, 5, 'INGRESO', NULL, 180000.00, '2026-09-14 18:04:28', '2026-09-14 18:04:28'),
(18, NULL, 17, 14, 'INGRESO', NULL, 100000.00, '2026-09-16 17:19:35', '2026-09-16 17:19:35'),
(19, NULL, 18, 15, 'INGRESO', NULL, 140000.00, '2026-09-16 22:11:53', '2026-09-16 22:11:53'),
(20, NULL, 19, 16, 'INGRESO', NULL, 140000.00, '2026-09-17 17:07:24', '2026-09-17 17:07:24'),
(21, NULL, 20, 17, 'INGRESO', NULL, 140000.00, '2026-09-17 19:14:38', '2026-09-17 19:14:38'),
(22, NULL, 21, 18, 'INGRESO', NULL, 140000.00, '2026-09-17 19:18:44', '2026-09-17 19:18:44'),
(23, NULL, 22, 19, 'INGRESO', NULL, 150000.00, '2026-09-17 19:43:53', '2026-09-17 19:43:53'),
(24, NULL, 23, 20, 'INGRESO', NULL, 140000.00, '2026-09-17 19:45:32', '2026-09-17 19:45:32'),
(25, NULL, 24, 21, 'INGRESO', NULL, 140000.00, '2026-09-18 22:33:12', '2026-09-18 22:33:12'),
(26, NULL, 25, 22, 'INGRESO', NULL, 140000.00, '2026-09-18 22:37:26', '2026-09-18 22:37:26'),
(27, NULL, 27, 23, 'INGRESO', NULL, 320000.00, '2026-09-18 22:51:15', '2026-09-18 22:51:15'),
(28, NULL, 28, 24, 'INGRESO', NULL, 500000.00, '2026-09-18 23:05:55', '2026-09-18 23:05:55'),
(29, NULL, 29, 25, 'INGRESO', NULL, 300000.00, '2026-09-19 08:16:58', '2026-09-19 08:16:58'),
(30, NULL, 30, 26, 'INGRESO', NULL, 150000.00, '2026-09-21 13:26:24', '2026-09-21 13:26:24'),
(31, NULL, 31, 27, 'INGRESO', NULL, 140000.00, '2026-09-21 13:28:45', '2026-09-21 13:28:45'),
(32, NULL, 32, 28, 'INGRESO', NULL, 100000.00, '2026-09-21 14:08:30', '2026-09-21 14:08:30'),
(33, NULL, 33, 29, 'INGRESO', NULL, 100000.00, '2026-09-21 14:14:22', '2026-09-21 14:14:22'),
(34, NULL, 34, 30, 'INGRESO', NULL, 100000.00, '2026-09-21 14:21:55', '2026-09-21 14:21:55'),
(35, NULL, 35, 31, 'INGRESO', NULL, 100000.00, '2026-09-21 14:25:05', '2026-09-21 14:25:05'),
(36, NULL, 36, 32, 'INGRESO', NULL, 140000.00, '2026-09-21 15:08:17', '2026-09-21 15:08:17'),
(37, NULL, 7, 7, 'INGRESO', NULL, 220000.00, '2026-09-24 15:19:32', '2026-09-24 15:19:32'),
(38, NULL, 37, 33, 'INGRESO', NULL, 150000.00, '2026-09-26 15:05:52', '2026-09-26 15:05:52'),
(39, NULL, 38, 34, 'INGRESO', NULL, 150000.00, '2026-09-26 15:34:18', '2026-09-26 15:34:18'),
(40, NULL, 39, 35, 'INGRESO', NULL, 150000.00, '2026-09-26 15:54:33', '2026-09-26 15:54:33'),
(41, NULL, 41, 37, 'INGRESO', NULL, 500000.00, '2026-09-26 15:59:22', '2026-09-26 15:59:22'),
(42, NULL, 45, 41, 'INGRESO', NULL, 150000.00, '2026-09-28 13:56:50', '2026-09-28 13:56:50'),
(43, NULL, 47, 43, 'INGRESO', NULL, 300000.00, '2026-09-30 14:45:03', '2026-09-30 14:45:03'),
(44, NULL, 43, 39, 'INGRESO', NULL, 150000.00, '2026-09-30 14:50:57', '2026-09-30 14:50:57'),
(45, NULL, 49, 45, 'INGRESO', NULL, 150000.00, '2026-10-07 19:33:25', '2026-10-07 19:33:25'),
(46, NULL, 50, 46, 'INGRESO', NULL, 150000.00, '2026-10-07 19:46:30', '2026-10-07 19:46:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `detalle_pedido`
--

CREATE TABLE `detalle_pedido` (
  `ID` int(11) NOT NULL,
  `ID_PEDIDO` int(11) NOT NULL,
  `ID_PRODUCTOS` int(11) NOT NULL,
  `ID_ESTAMPADO` int(11) DEFAULT NULL,
  `CANTIDAD` int(11) NOT NULL,
  `PRECIO` decimal(12,2) NOT NULL,
  `SUBTOTAL` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `detalle_pedido`
--

INSERT INTO `detalle_pedido` (`ID`, `ID_PEDIDO`, `ID_PRODUCTOS`, `ID_ESTAMPADO`, `CANTIDAD`, `PRECIO`, `SUBTOTAL`) VALUES
(1, 1, 2, 2, 1, 140000.00, 140000.00),
(2, 2, 6, 4, 2, 100000.00, 200000.00),
(3, 2, 11, 4, 1, 100000.00, 100000.00),
(4, 3, 7, 1, 1, 220000.00, 220000.00),
(5, 4, 7, 3, 1, 220000.00, 220000.00),
(6, 5, 1, 2, 1, 180000.00, 180000.00),
(7, 6, 8, 4, 1, 100000.00, 100000.00),
(8, 8, 9, 4, 1, 100000.00, 100000.00),
(9, 9, 12, 3, 1, 150000.00, 150000.00),
(10, 10, 1, 2, 1, 100000.00, 100000.00),
(11, 11, 8, 4, 1, 100000.00, 100000.00),
(12, 12, 1, 1, 1, 100000.00, 100000.00),
(13, 13, 2, NULL, 1, 140000.00, 140000.00),
(14, 14, 12, 3, 2, 150000.00, 300000.00),
(15, 15, 2, NULL, 1, 140000.00, 140000.00),
(16, 16, 13, 3, 1, 500000.00, 500000.00),
(17, 17, 11, NULL, 1, 100000.00, 100000.00),
(18, 18, 2, NULL, 1, 140000.00, 140000.00),
(19, 19, 2, NULL, 1, 140000.00, 140000.00),
(20, 20, 2, NULL, 1, 140000.00, 140000.00),
(21, 21, 2, NULL, 1, 140000.00, 140000.00),
(22, 22, 5, NULL, 1, 150000.00, 150000.00),
(23, 23, 2, NULL, 1, 140000.00, 140000.00),
(24, 24, 2, NULL, 1, 140000.00, 140000.00),
(25, 25, 2, NULL, 1, 140000.00, 140000.00),
(27, 27, 1, NULL, 1, 100000.00, 100000.00),
(28, 27, 7, NULL, 1, 220000.00, 220000.00),
(29, 28, 1, NULL, 1, 100000.00, 100000.00),
(30, 28, 12, NULL, 1, 150000.00, 150000.00),
(31, 28, 12, NULL, 1, 150000.00, 150000.00),
(32, 28, 1, NULL, 1, 100000.00, 100000.00),
(33, 29, 1, NULL, 1, 100000.00, 100000.00),
(34, 29, 1, NULL, 2, 100000.00, 200000.00),
(35, 30, 12, NULL, 1, 150000.00, 150000.00),
(36, 31, 2, NULL, 1, 140000.00, 140000.00),
(37, 32, 1, NULL, 1, 100000.00, 100000.00),
(38, 33, 10, NULL, 1, 100000.00, 100000.00),
(39, 34, 1, NULL, 1, 100000.00, 100000.00),
(40, 35, 10, NULL, 1, 100000.00, 100000.00),
(41, 36, 4, NULL, 1, 140000.00, 140000.00),
(42, 37, 12, NULL, 1, 150000.00, 150000.00),
(43, 38, 12, NULL, 1, 150000.00, 150000.00),
(44, 39, 12, NULL, 1, 150000.00, 150000.00),
(45, 40, 12, NULL, 1, 150000.00, 150000.00),
(46, 41, 13, NULL, 1, 500000.00, 500000.00),
(47, 42, 12, NULL, 1, 150000.00, 150000.00),
(48, 43, 12, NULL, 1, 150000.00, 150000.00),
(49, 44, 12, NULL, 1, 150000.00, 150000.00),
(50, 44, 12, NULL, 1, 150000.00, 150000.00),
(51, 44, 12, NULL, 1, 150000.00, 150000.00),
(52, 45, 12, NULL, 1, 150000.00, 150000.00),
(53, 46, 12, NULL, 1, 150000.00, 150000.00),
(54, 47, 12, NULL, 1, 150000.00, 150000.00),
(55, 47, 12, NULL, 1, 150000.00, 150000.00),
(56, 48, 12, NULL, 1, 150000.00, 150000.00),
(57, 49, 12, NULL, 1, 150000.00, 150000.00),
(58, 50, 12, NULL, 1, 150000.00, 150000.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `entradas_producto`
--

CREATE TABLE `entradas_producto` (
  `ID` int(11) NOT NULL,
  `ID_PRODUCTO` int(11) NOT NULL,
  `CANTIDAD` int(11) NOT NULL,
  `MOTIVO` varchar(150) DEFAULT NULL,
  `ID_USUARIO` int(11) DEFAULT NULL,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `entradas_producto`
--

INSERT INTO `entradas_producto` (`ID`, `ID_PRODUCTO`, `CANTIDAD`, `MOTIVO`, `ID_USUARIO`, `FECHA_DE_CREACION`) VALUES
(1, 3, 1, 'adidas', 12, '2026-09-07 17:16:53'),
(2, 11, 20, 'adidas', 12, '2026-09-10 16:32:50'),
(3, 1, 30, 'adidas', 3, '2026-09-30 14:49:37');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `envios`
--

CREATE TABLE `envios` (
  `ID` int(11) NOT NULL,
  `ID_PEDIDO` int(11) NOT NULL,
  `NUMERO_GUIA` varchar(100) NOT NULL,
  `TRANSPORTISTA` varchar(100) NOT NULL,
  `DIRECCION_DESTINO` varchar(255) NOT NULL,
  `CIUDAD_DESTINO` varchar(100) NOT NULL,
  `ESTADO_ACTUAL` varchar(50) NOT NULL,
  `FECHA_ESTIMADA` date DEFAULT NULL,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `envios`
--

INSERT INTO `envios` (`ID`, `ID_PEDIDO`, `NUMERO_GUIA`, `TRANSPORTISTA`, `DIRECCION_DESTINO`, `CIUDAD_DESTINO`, `ESTADO_ACTUAL`, `FECHA_ESTIMADA`, `FECHA_DE_CREACION`) VALUES
(1, 2, 'GU-2025-0002', 'Servientrega', 'Cra 15 # 80-22 Apto 301', 'Bogotá', 'Entregado', '2025-06-17', '2026-07-01 14:10:35'),
(2, 3, 'GU-2025-0003', 'Coordinadora', 'Calle 100 # 9-60', 'Bogotá', 'Entregado', '2025-06-19', '2026-07-01 14:10:35'),
(3, 4, 'GU-2025-0004', 'Envia', 'Av. El Dorado # 68-80', 'Bogotá', 'Despacho', '2025-06-20', '2026-07-01 14:10:35'),
(4, 6, 'GU-2025-0006', 'Servientrega', 'Tv 42 # 19-36', 'Bogotá', 'Entregado', '2025-06-15', '2026-07-01 14:10:35'),
(5, 12, 'GU-2026-225944', 'Servientrega', 'cr4a53v 13123132', 'bogota', 'Preparacion', NULL, '2026-09-07 17:18:01'),
(6, 13, 'GU-2026-384848', 'Servientrega', 'cr4a53v 13123132', 'bogota', 'Preparacion', NULL, '2026-09-10 16:24:19'),
(7, 14, 'GU-2026-CAE06A', 'Interrapidisimo', 'cr4 3 343', 'bogota', 'Despacho', NULL, '2026-09-10 16:33:52'),
(8, 15, 'GU-2026-90F36C', 'Servientrega', 'cr4 3 343 w2', 'bogota', 'Preparacion', NULL, '2026-09-13 14:32:44'),
(9, 16, 'GU-2026-809765', 'rapido', 'cr4 3 343', 'bogota', 'Despacho', NULL, '2026-09-14 18:00:35'),
(10, 17, 'GU-2026-68F1EE', 'Servientrega', 'cr4 3 343', 'bogota', 'Preparacion', NULL, '2026-09-16 17:19:35'),
(11, 18, 'GU-2026-68F31B', 'Servientrega', 'cra51a 176- 20', 'Bogota', 'Preparacion', NULL, '2026-09-16 22:11:53'),
(12, 19, 'GU-2026-1CEEF8', 'Servientrega', 'cra 52 a 176 -218', 'Bogota', 'Preparacion', NULL, '2026-09-17 17:07:24'),
(13, 20, 'GU-2026-A657D4', 'Servientrega', 'cr4a53v 13123132', 'Bogota', 'Preparacion', NULL, '2026-09-17 19:14:38'),
(14, 21, 'GU-2026-BAB50F', 'Servientrega', 'cr4 3 343', 'bogota', 'Preparacion', NULL, '2026-09-17 19:18:44'),
(15, 22, 'GU-2026-104544', 'Servientrega', 'cr4 3 343', 'bogota', 'Preparacion', NULL, '2026-09-17 19:43:53'),
(16, 23, 'GU-2026-0A7490', 'Servientrega', 'cr4a53v 13123132', 'Bogota', 'Preparacion', NULL, '2026-09-17 19:45:32'),
(17, 24, 'GU-2026-CE1BDC', 'Servientrega', 'cr4a53v 13123132', 'Bogota', 'Preparacion', NULL, '2026-09-18 22:33:12'),
(18, 25, 'GU-2026-AD507A', 'Servientrega', 'cr4a53v 13123132', 'bogota', 'Preparacion', NULL, '2026-09-18 22:37:26'),
(19, 27, 'GU-2026-21B6E5', 'Servientrega', 'cr4 3 343 w2', 'Bogota', 'Preparacion', NULL, '2026-09-18 22:51:15'),
(20, 28, 'GU-2026-CF162F', 'Interrapidisimo', 'cr4 3 343 w2', 'Bogota', 'Preparacion', NULL, '2026-09-18 23:05:55'),
(21, 29, 'GU-2026-7BCC43', 'Servientrega', 'cr4 3 343', 'Bogota', 'Preparacion', NULL, '2026-09-19 08:16:58'),
(22, 30, 'GU-2026-912A7E', 'Servientrega', 'cr4a53v 13123132', 'Bogota', 'Preparacion', NULL, '2026-09-21 13:26:24'),
(23, 31, 'GU-2026-861229', 'Servientrega', 'cr4 3 343', 'Bogota', 'Preparacion', NULL, '2026-09-21 13:28:45'),
(24, 32, 'GU-2026-C52E40', 'Servientrega', 'cra 52 a 176 -218', 'bogota', 'Preparacion', NULL, '2026-09-21 14:08:30'),
(25, 33, 'GU-2026-703755', 'Servientrega', 'cra 52 a 176 -218', 'bogota', 'Preparacion', NULL, '2026-09-21 14:14:22'),
(26, 34, 'GU-2026-F82832', 'Servientrega', 'cra 52 a 176 -218', 'Bogota', 'Preparacion', NULL, '2026-09-21 14:21:55'),
(27, 35, 'GU-2026-5D9599', 'Servientrega', 'cra 52 a 176 -218', 'Bogota', 'Preparacion', NULL, '2026-09-21 14:25:05'),
(28, 36, 'GU-2026-98569E', 'Servientrega', 'cra51a 176- 20', 'bogota', 'Preparacion', NULL, '2026-09-21 15:08:17'),
(29, 37, 'GU-2026-CA6580', 'Servientrega', 'cr4a53v 13123132', 'Bogota', 'Preparacion', NULL, '2026-09-26 15:05:52'),
(30, 38, 'GU-2026-1CD0F7', 'Servientrega', 'cr4a53v 13123132', 'Bogota', 'Preparacion', NULL, '2026-09-26 15:31:39'),
(31, 39, 'GU-2026-0D2119', 'Servientrega', 'cr4 3 343', 'Bogota', 'Preparacion', NULL, '2026-09-26 15:54:18'),
(32, 40, 'GU-2026-7263FC', 'Servientrega', 'cr4 3 343', 'Bogota', 'Preparacion', NULL, '2026-09-26 15:57:47'),
(33, 41, 'GU-2026-8AD961', 'Servientrega', 'cr4a53v 13123132', 'bogota', 'Preparacion', NULL, '2026-09-26 15:59:09'),
(34, 42, 'GU-2026-B4F7EE', 'Servientrega', 'cra 52 a 176 -218', 'bogota', 'Preparacion', NULL, '2026-09-26 15:59:48'),
(35, 43, 'GU-2026-2FE649', 'Servientrega', 'cr4 3 343', 'bogota', 'Preparacion', NULL, '2026-09-28 10:51:20'),
(36, 44, 'GU-2026-61322B', 'Servientrega', 'cr4a53v 13123132', 'bogota', 'Preparacion', NULL, '2026-09-28 11:02:09'),
(37, 45, 'GU-2026-6278A4', 'Servientrega', 'cr4 3 343', 'bogota', 'Preparacion', NULL, '2026-09-28 13:56:38'),
(38, 46, 'GU-2026-1D0B25', 'Servientrega', 'cr4 3 343 w2', 'Bogota', 'Preparacion', NULL, '2026-09-28 14:01:06'),
(39, 47, 'GU-2026-E21D3D', 'Servientrega', 'cr4a53v 13123132', 'bogota', 'Despacho', NULL, '2026-09-30 14:44:38'),
(40, 48, 'GU-2026-039C94', 'Servientrega', 'dsadasdsa', 'sdasdasd', 'Preparacion', NULL, '2026-10-07 19:32:57'),
(41, 49, 'GU-2026-508D6F', 'Servientrega', 'dsadasdsa', 'dasdas', 'Preparacion', NULL, '2026-10-07 19:33:21'),
(42, 50, 'GU-2026-B0557F', 'Servientrega', 'dsadasdsa', 'sdasdasd', 'Preparacion', NULL, '2026-10-07 19:44:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estados_pedidos`
--

CREATE TABLE `estados_pedidos` (
  `ID` int(11) NOT NULL,
  `NOMBRE` varchar(50) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `ORDEN` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `estados_pedidos`
--

INSERT INTO `estados_pedidos` (`ID`, `NOMBRE`, `DESCRIPCION`, `ORDEN`) VALUES
(1, 'Preparacion', 'Pedido recibido, se está alistando', 1),
(2, 'Despacho', 'Paquete entregado al transportista', 2),
(3, 'En Ruta', 'En camino hacia el destino', 3),
(4, 'Entregado', 'Paquete recibido por el cliente', 4),
(5, 'Cancelado', 'Pedido anulado por cliente o por el sistema', 5);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estampado`
--

CREATE TABLE `estampado` (
  `ID` int(11) NOT NULL,
  `NOMBRE` varchar(100) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `URL_IMAGEN` varchar(255) DEFAULT NULL,
  `ACTIVO` tinyint(1) DEFAULT 1,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `estampado`
--

INSERT INTO `estampado` (`ID`, `NOMBRE`, `DESCRIPCION`, `URL_IMAGEN`, `ACTIVO`, `FECHA_DE_CREACION`) VALUES
(1, 'Escudo Club Independiente Santa Fe', 'Escudo oficial bordado', NULL, 1, '2026-07-01 13:41:44'),
(2, 'Número de camiseta', 'Número personalizable 0-99', NULL, 1, '2026-07-01 13:41:44'),
(3, 'Logo Micel', 'Logotipo corporativo Micel', 'https://static.wixstatic.com/media/d35600_3fcca415a05944d2b4aa7c87a8a125af~mv2.png/v1/fill/w_74,h_30,al_c,q_85,usm_0.66_1.00_0.01,enc_avif,quality_auto/micel%20logo_edited.png', 1, '2026-07-01 13:41:44'),
(4, 'Sin estampado', 'Prenda sin diseño adicional', NULL, 1, '2026-07-01 13:41:44');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `marcas`
--

CREATE TABLE `marcas` (
  `ID` int(11) NOT NULL,
  `NOMBRE` varchar(100) NOT NULL,
  `PAIS_ORIGEN` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `marcas`
--

INSERT INTO `marcas` (`ID`, `NOMBRE`, `PAIS_ORIGEN`) VALUES
(1, 'Nike', 'EE.UU'),
(2, 'Adidas', 'Alemania'),
(3, 'Wilson', 'EE.UU'),
(4, 'Mukasa', 'Colombia'),
(5, 'Molten', 'Japón'),
(6, 'Speedo', 'Reino Unido'),
(7, 'Micel', 'Colombia');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `metodo_pagos`
--

CREATE TABLE `metodo_pagos` (
  `ID` int(11) NOT NULL,
  `NOMBRE` varchar(50) NOT NULL,
  `ACTIVO` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `metodo_pagos`
--

INSERT INTO `metodo_pagos` (`ID`, `NOMBRE`, `ACTIVO`) VALUES
(1, 'Nequi', 1),
(2, 'Daviplata', 1),
(3, 'Efectivo', 1),
(4, 'PSE', 1),
(5, 'Tarjeta Crédito', 0),
(6, 'Bre-B', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `m_p`
--

CREATE TABLE `m_p` (
  `ID` int(11) NOT NULL,
  `CATEGORIA` varchar(100) NOT NULL,
  `NOMBRE` varchar(100) NOT NULL,
  `UNIDAD_MEDIDA` varchar(50) DEFAULT NULL,
  `PRECIO_UNIDAD` decimal(12,2) NOT NULL,
  `STOCK_ACTUAL` int(11) NOT NULL,
  `STOCK_MINIMO` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `m_p`
--

INSERT INTO `m_p` (`ID`, `CATEGORIA`, `NOMBRE`, `UNIDAD_MEDIDA`, `PRECIO_UNIDAD`, `STOCK_ACTUAL`, `STOCK_MINIMO`) VALUES
(1, 'Tela / Tejido', 'Poliéster Reciclado Repreve', 'Metros', 100000.00, 350, 50),
(2, 'Fibra / Elástico', 'Hilado de Licra Original', 'Kilos', 100000.00, 350, 30),
(3, 'Insumo / Cierres', 'Cierre Impermeable Track 5', 'Unidades', 100000.00, 350, 100),
(4, 'Insumo / Hilos', 'Hilo Gramax Elástico', 'Conos', 100000.00, 350, 20),
(5, 'Tela / Tejido', 'Membrana Cortavientos Pro', 'Metros', 100000.00, 350, 40);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones`
--

CREATE TABLE `notificaciones` (
  `ID` int(11) NOT NULL,
  `ID_USUARIO` int(11) NOT NULL,
  `ID_PEDIDO` int(11) DEFAULT NULL,
  `TIPO` varchar(50) NOT NULL,
  `MENSAJE` text NOT NULL,
  `LEIDA` tinyint(1) DEFAULT 0,
  `ENVIADA_EN` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `notificaciones`
--

INSERT INTO `notificaciones` (`ID`, `ID_USUARIO`, `ID_PEDIDO`, `TIPO`, `MENSAJE`, `LEIDA`, `ENVIADA_EN`) VALUES
(1, 1, 1, 'CAMBIO_ESTADO', 'Tu pedido #1 está en preparación', 1, '2026-06-17 16:22:00'),
(2, 1, 1, 'CAMBIO_ESTADO', 'Tu pedido #1 fue despachado. Guía: GU-...', 0, '2026-06-15 13:42:00'),
(3, 2, 2, 'PAGO', 'Pago aprobado por $280.000. Pedido #2 activo', 1, '2026-06-11 11:05:00'),
(4, 2, 2, 'CAMBIO_ESTADO', 'Tu pedido #2 fue entregado exitosamente', 1, '2026-05-01 14:03:00'),
(5, 5, 5, 'PAGO', 'Tu pago está pendiente de confirmación', 0, '2026-06-16 18:52:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos`
--

CREATE TABLE `pagos` (
  `ID` int(11) NOT NULL,
  `ID_PEDIDO` int(11) NOT NULL,
  `ID_METODO_PAGO` int(11) NOT NULL,
  `MONTO` decimal(12,2) NOT NULL,
  `REFERENCIA_EXTERNA` varchar(100) DEFAULT NULL,
  `ESTADO_PAGO` varchar(50) NOT NULL,
  `FECHA_PAGO` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pagos`
--

INSERT INTO `pagos` (`ID`, `ID_PEDIDO`, `ID_METODO_PAGO`, `MONTO`, `REFERENCIA_EXTERNA`, `ESTADO_PAGO`, `FECHA_PAGO`) VALUES
(1, 1, 1, 140000.00, 'NEQ-20250617-001', 'APROBADO', '2026-06-17 16:22:00'),
(2, 2, 2, 280000.00, 'DAV-20250615-002', 'APROBADO', '2026-09-24 15:20:07'),
(3, 3, 3, 220000.00, 'EFE-20250611-003', 'APROBADO', '2026-06-11 11:05:00'),
(4, 4, 6, 220000.00, 'BREB-20250501-004', 'APROBADO', '2026-05-01 14:03:00'),
(5, 5, 1, 180000.00, NULL, 'APROBADO', '2026-09-14 18:04:28'),
(6, 6, 5, 100000.00, 'PSE-20250612-006', 'APROBADO', '2026-09-24 15:20:04'),
(7, 7, 3, 100000.00, 'EFE-20250611-007', 'APROBADO', '2026-09-24 15:19:32'),
(8, 8, 3, 100000.00, 'EFE-20260612-008', 'APROBADO', '2026-06-24 16:09:00'),
(9, 12, 1, 100000.00, 'NEQ-20260908-BB9A21', 'APROBADO', '2026-09-07 17:18:01'),
(10, 13, 6, 140000.00, 'BRE-20260910-69A147', 'APROBADO', '2026-09-10 16:24:19'),
(11, 14, 5, 300000.00, 'TAR-20260910-6AD686', 'APROBADO', '2026-09-10 16:33:52'),
(12, 15, 1, 140000.00, 'NEQ-20260913-C728CF', 'APROBADO', '2026-09-13 14:32:44'),
(13, 16, 4, 500000.00, 'PSE-20260915-320E5C', 'APROBADO', '2026-09-14 18:00:35'),
(14, 17, 1, 100000.00, 'NEQ-20260917-027125', 'APROBADO', '2026-09-16 17:19:35'),
(15, 18, 2, 140000.00, 'DAV-20260917-9010A7', 'APROBADO', '2026-09-16 22:11:53'),
(16, 19, 1, 140000.00, 'NEQ-20260918-AC992C', 'APROBADO', '2026-09-17 17:07:24'),
(17, 20, 6, 140000.00, 'BRE-20260918-8C6DB2', 'APROBADO', '2026-09-17 19:14:38'),
(18, 21, 6, 140000.00, 'BRE-20260918-CE3F63', 'APROBADO', '2026-09-17 19:18:44'),
(19, 22, 1, 150000.00, 'NEQ-20260918-62BDF3', 'APROBADO', '2026-09-17 19:43:53'),
(20, 23, 3, 140000.00, 'EFE-20260918-4861E1', 'APROBADO', '2026-09-17 19:45:32'),
(21, 24, 3, 140000.00, 'EFE-20260919-C8E764', 'APROBADO', '2026-09-18 22:33:12'),
(22, 25, 3, 140000.00, 'EFE-20260919-A56932', 'APROBADO', '2026-09-18 22:37:26'),
(23, 27, 6, 320000.00, 'BRE-20260919-2007B9', 'APROBADO', '2026-09-18 22:51:15'),
(24, 28, 3, 500000.00, 'EFE-20260919-0EF373', 'APROBADO', '2026-09-18 23:05:55'),
(25, 29, 2, 300000.00, 'DAV-20260919-B9B57B', 'APROBADO', '2026-09-25 11:06:03'),
(26, 30, 3, 150000.00, 'EFE-20260921-AEEF5E', 'APROBADO', '2026-09-21 13:26:24'),
(27, 31, 6, 140000.00, 'BRE-20260921-D99545', 'APROBADO', '2026-09-21 13:28:45'),
(28, 32, 6, 100000.00, 'BRE-20260921-F38DCD', 'APROBADO', '2026-09-21 14:08:30'),
(29, 33, 3, 100000.00, 'EFE-20260921-69C89C', 'APROBADO', '2026-09-21 14:14:22'),
(30, 34, 6, 100000.00, 'BRE-20260921-99F33E', 'APROBADO', '2026-09-21 14:21:55'),
(31, 35, 6, 100000.00, 'BRE-20260921-BCB5C4', 'APROBADO', '2026-09-21 14:25:05'),
(32, 36, 3, 140000.00, 'EFE-20260921-72EE4B', 'APROBADO', '2026-09-21 15:08:17'),
(33, 37, 2, 150000.00, 'DAV-20260926-79415F', 'APROBADO', '2026-09-26 15:05:52'),
(34, 38, 3, 150000.00, 'EFE-20260926-9C2453', 'APROBADO', '2026-09-26 15:34:18'),
(35, 39, 1, 150000.00, 'NEQ-20260926-1C3180', 'APROBADO', '2026-09-26 15:54:33'),
(36, 40, 1, 150000.00, 'NEQ-20260926-A9DF03', 'RECHAZADO', '2026-09-26 15:58:08'),
(37, 41, 1, 500000.00, 'NEQ-20260926-8B70DB', 'APROBADO', '2026-09-26 15:59:22'),
(38, 42, 5, 150000.00, 'TAR-20260926-AEC148', 'RECHAZADO', '2026-09-26 15:59:48'),
(39, 43, 6, 150000.00, 'BRE-20260928-F122AB', 'APROBADO', '2026-09-30 14:50:57'),
(40, 44, 6, 450000.00, 'BRE-20260928-B74147', 'RECHAZADO', '2026-09-28 11:02:09'),
(41, 45, 1, 150000.00, 'MIC-20260928-E6FDBB9E', 'APROBADO', '2026-09-28 13:56:50'),
(42, 46, 1, 150000.00, 'MIC-20260928-CDB67E44', 'RECHAZADO', '2026-09-28 14:01:18'),
(43, 47, 1, 300000.00, 'MIC-20260930-FE5FEBB5', 'APROBADO', '2026-09-30 14:45:03'),
(44, 48, 4, 150000.00, 'PSE-20261008-9E9F776A', 'RECHAZADO', '2026-10-07 19:46:50'),
(45, 49, 1, 150000.00, 'MIC-20261008-34A0C0B6', 'APROBADO', '2026-10-07 19:33:25'),
(46, 50, 2, 150000.00, 'MIC-20261008-A3799140', 'APROBADO', '2026-10-07 19:46:30');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pagos_eventos`
--

CREATE TABLE `pagos_eventos` (
  `ID` int(11) NOT NULL,
  `PASARELA` varchar(30) NOT NULL,
  `EVENTO_ID` varchar(120) NOT NULL,
  `REFERENCIA` varchar(100) NOT NULL,
  `TRANSACCION_ID` varchar(100) DEFAULT NULL,
  `ESTADO_RECIBIDO` varchar(20) NOT NULL,
  `MONTO_CENTAVOS` bigint(20) DEFAULT NULL,
  `RESULTADO` varchar(30) NOT NULL,
  `PAYLOAD` text DEFAULT NULL,
  `CREADO_EN` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pagos_eventos`
--

INSERT INTO `pagos_eventos` (`ID`, `PASARELA`, `EVENTO_ID`, `REFERENCIA`, `TRANSACCION_ID`, `ESTADO_RECIBIDO`, `MONTO_CENTAVOS`, `RESULTADO`, `PAYLOAD`, `CREADO_EN`) VALUES
(1, 'simulada', 'sim-e0cecdc376fa', 'MIC-20260928-E6FDBB9E', 'SIM-593603B0', 'APROBADA', 15000000, 'aplicado', '{\"evento_id\":\"sim-e0cecdc376fa\",\"referencia\":\"MIC-20260928-E6FDBB9E\",\"estado\":\"APROBADA\",\"transaccion_id\":\"SIM-593603B0\",\"monto_centavos\":15000000}', '2026-09-28 13:56:50'),
(2, 'simulada', 'sim-4ea39aee6901', 'MIC-20260928-CDB67E44', 'SIM-899124EC', 'RECHAZADA', 15000000, 'aplicado', '{\"evento_id\":\"sim-4ea39aee6901\",\"referencia\":\"MIC-20260928-CDB67E44\",\"estado\":\"RECHAZADA\",\"transaccion_id\":\"SIM-899124EC\",\"monto_centavos\":15000000}', '2026-09-28 14:01:18'),
(3, 'simulada', 'sim-a7cd5404cef1', 'MIC-20260930-FE5FEBB5', 'SIM-7EF927FE', 'APROBADA', 30000000, 'aplicado', '{\"evento_id\":\"sim-a7cd5404cef1\",\"referencia\":\"MIC-20260930-FE5FEBB5\",\"estado\":\"APROBADA\",\"transaccion_id\":\"SIM-7EF927FE\",\"monto_centavos\":30000000}', '2026-09-30 14:45:03'),
(4, 'simulada', 'sim-ea7662695f43', 'MIC-20261008-34A0C0B6', 'SIM-B4B833CC', 'APROBADA', 15000000, 'aplicado', '{\"evento_id\":\"sim-ea7662695f43\",\"referencia\":\"MIC-20261008-34A0C0B6\",\"estado\":\"APROBADA\",\"transaccion_id\":\"SIM-B4B833CC\",\"monto_centavos\":15000000}', '2026-10-07 19:33:25');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos`
--

CREATE TABLE `pedidos` (
  `ID` int(11) NOT NULL,
  `ID_USUARIO` int(11) NOT NULL,
  `ID_ESTADO` int(11) NOT NULL,
  `ID_METODO_PAGO` int(11) NOT NULL,
  `TOTAL` decimal(12,2) NOT NULL,
  `NUMERO_GUIA` varchar(100) DEFAULT NULL,
  `NOTAS` text DEFAULT NULL,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  `FECHA_DE_ACTUALIZACIÓN` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `FECHA_DE_ENTREGA` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pedidos`
--

INSERT INTO `pedidos` (`ID`, `ID_USUARIO`, `ID_ESTADO`, `ID_METODO_PAGO`, `TOTAL`, `NUMERO_GUIA`, `NOTAS`, `FECHA_DE_CREACION`, `FECHA_DE_ACTUALIZACIÓN`, `FECHA_DE_ENTREGA`) VALUES
(1, 1, 1, 1, 140000.00, NULL, 'Entregar en horario nocturno', '2026-07-01 14:02:52', '2026-07-01 14:02:52', '2025-06-25'),
(2, 3, 4, 2, 280000.00, NULL, 'Entregar eL fin de semana', '2026-07-01 14:02:52', '2026-07-01 14:02:52', '2025-06-29'),
(3, 4, 4, 3, 220000.00, NULL, 'En Talla L', '2026-07-01 14:02:52', '2026-09-14 20:18:21', '2025-06-18'),
(4, 3, 2, 6, 220000.00, NULL, 'En Talla L', '2026-07-01 14:02:52', '2026-07-01 14:02:52', '2025-06-29'),
(5, 5, 1, 1, 180000.00, '9', 'Talla S urgente', '2026-07-01 14:02:52', '2026-07-01 14:02:52', '2025-06-25'),
(6, 1, 4, 5, 100000.00, NULL, 'En Talla M', '2026-07-01 14:02:52', '2026-07-01 14:02:52', '2025-06-29'),
(7, 5, 2, 6, 220000.00, NULL, 'Entregar por la mañana', '2026-07-01 14:02:52', '2026-07-01 14:02:52', '2025-06-18'),
(8, 3, 4, 3, 100000.00, NULL, 'Se Entrega a la empresa', '2026-07-01 14:02:52', '2026-07-01 14:02:52', '2025-06-01'),
(9, 12, 1, 1, 150000.00, 'GU-2026-3524', NULL, '2026-09-06 08:39:31', '2026-09-06 08:39:31', NULL),
(10, 12, 1, 1, 100000.00, 'GU-2026-9649', NULL, '2026-09-06 08:40:51', '2026-09-06 08:40:51', NULL),
(11, 12, 1, 6, 100000.00, NULL, 'que sea verde', '2026-09-06 17:32:19', '2026-09-06 17:32:19', NULL),
(12, 12, 1, 1, 100000.00, NULL, 'que sea verde', '2026-09-07 17:18:01', '2026-09-07 17:18:01', NULL),
(13, 12, 1, 6, 140000.00, NULL, 'que sea verde y rojo', '2026-09-10 16:24:19', '2026-09-10 16:24:19', NULL),
(14, 12, 2, 5, 300000.00, NULL, 'ganoso', '2026-09-10 16:33:52', '2026-09-17 12:54:26', NULL),
(15, 12, 1, 1, 140000.00, NULL, 'ganoso del priducto', '2026-09-13 14:32:44', '2026-09-13 14:32:44', NULL),
(16, 12, 2, 4, 500000.00, NULL, 'bueno', '2026-09-14 18:00:35', '2026-09-14 18:04:17', NULL),
(17, 12, 1, 1, 100000.00, NULL, 'ganoso', '2026-09-16 17:19:35', '2026-09-16 17:19:35', NULL),
(18, 14, 1, 2, 140000.00, NULL, '', '2026-09-16 22:11:52', '2026-09-16 22:11:52', NULL),
(19, 14, 1, 1, 140000.00, NULL, 'Que la entraga sea en la mañana', '2026-09-17 17:07:24', '2026-09-17 17:07:24', NULL),
(20, 15, 1, 6, 140000.00, NULL, 'chimba', '2026-09-17 19:14:37', '2026-09-17 19:14:37', NULL),
(21, 12, 1, 6, 140000.00, NULL, 'ganoso', '2026-09-17 19:18:44', '2026-09-17 19:18:44', NULL),
(22, 14, 1, 1, 150000.00, NULL, 'que sea verde', '2026-09-17 19:43:53', '2026-09-17 19:43:53', NULL),
(23, 14, 1, 3, 140000.00, NULL, 'ganoso', '2026-09-17 19:45:32', '2026-09-17 19:45:32', NULL),
(24, 14, 1, 3, 140000.00, NULL, 'que sea verde', '2026-09-18 22:33:12', '2026-09-18 22:33:12', NULL),
(25, 14, 1, 3, 140000.00, NULL, 'ganoso', '2026-09-18 22:37:26', '2026-09-18 22:37:26', NULL),
(27, 14, 1, 6, 320000.00, NULL, 'que sea verde y rojo', '2026-09-18 22:51:15', '2026-09-18 22:51:15', NULL),
(28, 14, 1, 3, 500000.00, NULL, 'Que la entraga sea en la mañana', '2026-09-18 23:05:55', '2026-09-18 23:05:55', NULL),
(29, 14, 1, 2, 300000.00, NULL, 'ganoso', '2026-09-19 08:16:58', '2026-09-19 08:16:58', NULL),
(30, 14, 1, 3, 150000.00, NULL, 'que sea verde', '2026-09-21 13:26:24', '2026-09-21 13:26:24', NULL),
(31, 14, 1, 6, 140000.00, NULL, 'ganoso del priducto', '2026-09-21 13:28:45', '2026-09-21 13:28:45', NULL),
(32, 14, 1, 6, 100000.00, NULL, 'ganoso', '2026-09-21 14:08:30', '2026-09-21 14:08:30', NULL),
(33, 15, 1, 3, 100000.00, NULL, 'ganoso del priducto', '2026-09-21 14:14:22', '2026-09-21 14:14:22', NULL),
(34, 15, 1, 6, 100000.00, NULL, 'que sea verde', '2026-09-21 14:21:55', '2026-09-21 14:21:55', NULL),
(35, 14, 1, 6, 100000.00, NULL, 'ganoso del priducto', '2026-09-21 14:25:05', '2026-09-21 14:25:05', NULL),
(36, 14, 1, 3, 140000.00, NULL, 'Que la entraga sea en la mañana', '2026-09-21 15:08:17', '2026-09-21 15:08:17', NULL),
(37, 14, 1, 2, 150000.00, NULL, 'ganoso', '2026-09-26 15:05:52', '2026-09-26 15:05:52', NULL),
(38, 14, 1, 3, 150000.00, NULL, 'que sea verde', '2026-09-26 15:31:39', '2026-09-26 15:31:39', NULL),
(39, 14, 1, 1, 150000.00, NULL, 'ganoso', '2026-09-26 15:54:18', '2026-09-26 15:54:18', NULL),
(40, 14, 5, 1, 150000.00, NULL, 'que sea verde\n[Pasarela] Pago rechazado por la pasarela.', '2026-09-26 15:57:47', '2026-09-26 15:58:08', NULL),
(41, 14, 1, 1, 500000.00, NULL, 'que sea verde', '2026-09-26 15:59:09', '2026-09-26 15:59:09', NULL),
(42, 14, 5, 5, 150000.00, NULL, 'ganoso\n[Sistema] Cancelado automáticamente: pago pendiente vencido (más de 5 días sin confirmarse).', '2026-09-26 15:59:48', '2026-10-07 19:45:57', NULL),
(43, 14, 1, 6, 150000.00, NULL, 'ganoso del priducto', '2026-09-28 10:51:20', '2026-09-28 10:51:20', NULL),
(44, 14, 5, 6, 450000.00, NULL, 'ganoso\n[Sistema] Cancelado automáticamente: pago pendiente vencido (más de 5 días sin confirmarse).', '2026-09-28 11:02:09', '2026-10-07 19:45:59', NULL),
(45, 14, 1, 1, 150000.00, NULL, 'que sea verde', '2026-09-28 13:56:38', '2026-09-28 13:56:38', NULL),
(46, 14, 5, 1, 150000.00, NULL, 'ganoso del priducto\n[Pasarela simulada] pago rechazado.', '2026-09-28 14:01:06', '2026-09-28 14:01:18', NULL),
(47, 14, 2, 1, 300000.00, NULL, 'ganoso', '2026-09-30 14:44:38', '2026-09-30 14:50:02', NULL),
(48, 14, 5, 4, 150000.00, NULL, 'sdasdasda\n[Admin] Pago cancelado manualmente desde el panel.', '2026-10-07 19:32:57', '2026-10-07 19:46:50', NULL),
(49, 14, 1, 1, 150000.00, NULL, 'asdsadasd', '2026-10-07 19:33:21', '2026-10-07 19:33:21', NULL),
(50, 14, 1, 2, 150000.00, NULL, 'sdasdasda', '2026-10-07 19:44:49', '2026-10-07 19:44:49', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `productos`
--

CREATE TABLE `productos` (
  `ID` int(11) NOT NULL,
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
  `PRECIO` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `productos`
--

INSERT INTO `productos` (`ID`, `ID_CATEGORIA`, `ID_TAMAÑOS`, `ID_COLOR`, `ID_MARCA`, `SKU_CODIGO`, `NOMBRE`, `DESCRIPCION`, `IMAGEN_URL`, `PERMITE_PERSONALIZAR`, `PRODUCTO_ACTIVO`, `FECHA_DE_CREACION`, `STOCK_ACTUAL`, `PRECIO`) VALUES
(1, 3, 8, 1, 7, NULL, 'Balón de Fútbol Nº5', 'Balón oficial FIFA tamaño 5', 'img/productos/588987b046d1e67da64d66bb.png', 0, 1, '2026-07-01 14:05:55', 30, 100000.00),
(2, 3, 8, 10, 7, NULL, 'Balón de Baloncesto Nº7', 'Cuero sintético varonil', 'img/productos/a5fd9d5f9456321e0b67e0fd.jpg', 0, 1, '2026-07-01 14:05:55', 0, 140000.00),
(3, 3, 8, 1, 2, NULL, 'Balón de Voleibol', 'Cuero o sintético suave', 'img/productos/ea6de44a755f7cc0fd7a03ad.png', 0, 1, '2026-07-01 14:05:55', 11, 180000.00),
(4, 3, 3, 4, 7, NULL, 'Guantes de Portero', 'Guantes con espuma de agarre', 'img/productos/aed308cb3d07acd03c1c3cab.png', 0, 1, '2026-07-01 14:05:55', 7, 140000.00),
(5, 3, 3, 3, 7, NULL, 'Canilleras / Espinilleras', 'Protección de tibias homologada', 'img/productos/6fc0c12b4fff4679cb575fb4.png', 0, 1, '2026-07-01 14:05:55', 9, 150000.00),
(6, 1, 4, 4, 3, NULL, 'Conjunto de Fútbol', 'Camiseta + pantaloneta futbol', 'img/productos/f2fd1691720d9ea7678be9e7.png', 1, 1, '2026-07-01 14:05:55', 8, 200000.00),
(7, 1, 6, 4, 3, 'CONJ-VEST-XXL-AZUL-WILSON', 'Conjunto de Baloncesto', 'Camiseta + pantaloneta basket', 'img/productos/e28be09185f6a865eaa1d0ac.png', 1, 1, '2026-07-01 14:05:55', 4, 220000.00),
(8, 1, 2, 1, 2, NULL, 'Conjunto de Volleyball', 'Camiseta + pantaloneta volley', 'img/productos/895c13bb7a804aacbac86a83.png', 1, 1, '2026-07-01 14:05:55', 9, 100000.00),
(9, 1, 4, 1, 2, NULL, 'Camiseta Deportiva', 'Camiseta individual manga corta/larga', 'img/productos/4c4d9eac5b5a0a9080eec612.png', 1, 1, '2026-07-01 14:05:55', 8, 100000.00),
(10, 1, 5, 9, 2, NULL, 'Buzo Deportivo', 'Buzo con capucha, material ligero', 'img/productos/39338827082cd57c8450e688.png', 1, 1, '2026-07-01 14:05:55', 5, 100000.00),
(11, 1, 4, 1, 2, NULL, 'Sudadera', 'Pantalón deportivo tipo sudadera', 'img/productos/bf5311e5150cb2f45c85aacc.png', 1, 1, '2026-07-01 14:05:55', 28, 100000.00),
(12, 2, 28, 5, 1, NULL, 'Guayos', 'Tacos profesionales varios terrenos', 'img/productos/bdcd26fd0c015896bec77235.png', 0, 1, '2026-07-01 14:05:55', 8, 150000.00),
(13, 3, 8, 2, 2, NULL, 'balon shiny', '', 'img/productos/694a6be72ca9552dcffa1241.png', 0, 1, '2026-09-07 17:24:20', 0, 500000.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reseñas`
--

CREATE TABLE `reseñas` (
  `ID` int(11) NOT NULL,
  `ID_USUARIO` int(11) NOT NULL,
  `ID_PRODUCTO` int(11) NOT NULL,
  `CALIFICACION` int(11) NOT NULL CHECK (`CALIFICACION` between 1 and 5),
  `COMENTARIO` text DEFAULT NULL,
  `VISIBLE` tinyint(1) DEFAULT 1,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `reseñas`
--

INSERT INTO `reseñas` (`ID`, `ID_USUARIO`, `ID_PRODUCTO`, `CALIFICACION`, `COMENTARIO`, `VISIBLE`, `FECHA_DE_CREACION`) VALUES
(1, 1, 6, 5, 'Excelente calidad, tela muy resistente y buen acabado', 1, '2026-05-12 00:00:00'),
(2, 2, 7, 4, 'Buen conjunto, la talla L quedó perfecta', 1, '2026-01-07 00:00:00'),
(3, 4, 1, 5, 'El balón llegó en perfectas condiciones', 1, '2026-01-05 00:00:00'),
(4, 1, 1, 3, 'Buen producto pero demoró el envío', 1, '2026-02-04 00:00:00'),
(5, 14, 2, 5, 'es un producto muy bueno', 1, '2026-09-19 08:20:14'),
(6, 14, 1, 1, 'es malo', 1, '2026-09-19 08:20:47');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `restablecimientos_password`
--

CREATE TABLE `restablecimientos_password` (
  `ID` int(11) NOT NULL,
  `ID_USUARIO` int(11) NOT NULL,
  `TOKEN` varchar(255) NOT NULL,
  `EXPIRA_EN` datetime NOT NULL,
  `USADO` tinyint(1) DEFAULT 0,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `restablecimientos_password`
--

-- (sin datos: se generan al usar el sistema)

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `ID` int(11) NOT NULL,
  `NOMBRE_ROL` varchar(50) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`ID`, `NOMBRE_ROL`, `DESCRIPCION`) VALUES
(1, 'cliente', 'Usuario que navega y compra en el e-commerce'),
(2, 'administrador', 'Acceso total al sistema: productos, pedidos, contabilidad'),
(3, 'disenador', 'Gestiona catálogo y opciones de personalización visual'),
(4, 'atencion_cliente', 'Soporte, seguimiento de pedidos y comprobantes'),
(5, 'corte', 'Producción: corte de materiales'),
(6, 'confeccion', 'Producción: costura y armado de prendas'),
(7, 'estampado', 'Producción: aplicación de diseños gráficos');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `seguimiento_envios`
--

CREATE TABLE `seguimiento_envios` (
  `ID` int(11) NOT NULL,
  `ID_ENVIO` int(11) NOT NULL,
  `ESTADO` varchar(50) NOT NULL,
  `DESCRIPCION` varchar(255) DEFAULT NULL,
  `REGISTRADO_EN` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `seguimiento_envios`
--

INSERT INTO `seguimiento_envios` (`ID`, `ID_ENVIO`, `ESTADO`, `DESCRIPCION`, `REGISTRADO_EN`) VALUES
(1, 1, 'Preparacion', 'Pedido recibido y en alistamiento', '2026-06-15 14:05:00'),
(2, 1, 'Despacho', 'Entregado a Servientrega, guía generada', '2026-06-16 08:00:00'),
(3, 1, 'En Ruta', 'Paquete en ruta hacia Bogotá', '2026-06-16 14:00:00'),
(4, 1, 'Entregado', 'Recibido por el cliente', '2026-06-17 11:30:00'),
(5, 2, 'Preparacion', 'Pedido recibido', '2026-06-11 12:05:00'),
(6, 2, 'Despacho', 'Entregado a Coordinadora', '2026-06-12 09:00:00'),
(7, 2, 'En Ruta', 'En camino', '2026-06-17 10:00:00'),
(8, 3, 'Preparacion', 'Pedido recibido', '2026-05-01 15:05:00'),
(9, 3, 'Despacho', 'Enviado con Envia', '2026-05-28 09:00:00'),
(10, 5, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-07 17:18:01'),
(11, 6, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-10 16:24:19'),
(12, 7, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-10 16:33:52'),
(13, 8, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-13 14:32:44'),
(14, 9, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-14 18:00:35'),
(15, 9, 'Despacho', 'Actualizado a Despacho', '2026-09-14 18:04:17'),
(16, 2, 'Entregado', 'Actualizado a Entregado', '2026-09-14 20:18:21'),
(17, 10, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-16 17:19:35'),
(18, 11, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-16 22:11:53'),
(19, 7, 'Despacho', 'Actualizado a Despacho', '2026-09-17 12:54:26'),
(20, 12, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-17 17:07:24'),
(21, 13, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-17 19:14:38'),
(22, 14, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-17 19:18:44'),
(23, 15, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-17 19:43:53'),
(24, 16, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-17 19:45:32'),
(25, 17, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-18 22:33:12'),
(26, 18, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-18 22:37:26'),
(27, 19, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-18 22:51:15'),
(28, 20, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-18 23:05:55'),
(29, 21, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-19 08:16:58'),
(30, 22, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-21 13:26:24'),
(31, 23, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-21 13:28:45'),
(32, 24, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-21 14:08:30'),
(33, 25, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-21 14:14:22'),
(34, 26, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-21 14:21:55'),
(35, 27, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-21 14:25:05'),
(36, 28, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-21 15:08:17'),
(37, 29, 'Preparacion', 'Pago aprobado, pedido en alistamiento', '2026-09-26 15:05:52'),
(38, 30, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-09-26 15:31:39'),
(39, 31, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-09-26 15:54:18'),
(40, 32, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-09-26 15:57:47'),
(41, 33, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-09-26 15:59:09'),
(42, 34, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-09-26 15:59:48'),
(43, 35, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-09-28 10:51:20'),
(44, 36, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-09-28 11:02:09'),
(45, 37, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-09-28 13:56:38'),
(46, 38, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-09-28 14:01:06'),
(47, 39, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-09-30 14:44:38'),
(48, 39, 'Despacho', 'Actualizado a Despacho', '2026-09-30 14:50:02'),
(49, 40, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-10-07 19:32:57'),
(50, 41, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-10-07 19:33:21'),
(51, 42, 'Preparacion', 'Pedido registrado, esperando confirmación de pago', '2026-10-07 19:44:49');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `sesiones`
--

CREATE TABLE `sesiones` (
  `ID` int(11) NOT NULL,
  `ID_USUARIO` int(11) NOT NULL,
  `TOKEN` varchar(255) NOT NULL,
  `IP_ORIGEN` varchar(45) DEFAULT NULL,
  `DISPOSITIVO` varchar(150) DEFAULT NULL,
  `EXPIRA_EN` datetime NOT NULL,
  `ACTIVA` tinyint(1) DEFAULT 1,
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp(),
  `ULTIMA_ACTIVIDAD` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `sesiones`
--

-- (sin datos: se generan al usar el sistema)

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tamaños`
--

CREATE TABLE `tamaños` (
  `ID` int(11) NOT NULL,
  `ID_CATEGORIA` int(11) NOT NULL,
  `TAMAÑOS` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tamaños`
--

INSERT INTO `tamaños` (`ID`, `ID_CATEGORIA`, `TAMAÑOS`) VALUES
(1, 1, 'XS'),
(2, 1, 'S'),
(3, 1, 'M'),
(4, 1, 'L'),
(5, 1, 'XL'),
(6, 1, 'XXL'),
(7, 1, 'XXXL'),
(8, 5, 'TALLA ÚNICA'),
(9, 2, '15'),
(10, 2, '16'),
(11, 2, '17'),
(12, 2, '18'),
(13, 2, '19'),
(14, 2, '20'),
(15, 2, '21'),
(16, 2, '22'),
(17, 2, '23'),
(18, 2, '24'),
(19, 2, '25'),
(20, 2, '26'),
(21, 2, '27'),
(22, 2, '28'),
(23, 2, '29'),
(24, 2, '30'),
(25, 2, '31'),
(26, 2, '32'),
(27, 2, '33'),
(28, 2, '34'),
(29, 2, '35'),
(30, 2, '36'),
(31, 2, '37'),
(32, 2, '38'),
(33, 2, '39'),
(34, 2, '40'),
(35, 2, '41');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `ID` int(11) NOT NULL,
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
  `FECHA_DE_CREACION` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`ID`, `ID_ROL`, `NOMBRE`, `DOCUMENTO`, `TIPO_DOC`, `CORREO`, `PASSWORD`, `CIUDAD`, `TELEFONO`, `AVATAR_URL`, `ENLACE_PUBLICO`, `IDIOMA`, `ZONA_HORARIA`, `TEMA`, `ACTIVO`, `INTENTOS_FALLIDOS`, `BLOQUEADO_HASTA`, `FECHA_DE_CREACION`) VALUES
(1, 1, 'Juanes Esteban Benavides', '1248458145', 'CC', 'juan.bena@mail.co', '$2y$10$/KCAA9dMB/2UIziZaQoi5OmCY5ZKKHNYu7SQgRPg0vaiWREiGxUtW', 'Bogotá', '3001234567', NULL, NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-07-01 14:00:38'),
(2, 1, 'Amy Mariana Reina', '2145451158', 'CC', 'amy.arian@mail.co', '$2y$10$H.mRK2YwlYY0vJc1vmusDuG/ykPfqUchljQdIPMka5MtZNYx6pF3y', 'Bogotá', '3109876543', NULL, NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-07-01 14:00:38'),
(3, 2, 'Juanita Millan Celis', '1000186141', 'CC', 'admin@micel.co', '$2y$10$hyIsxGV.gEer7N55aAZhcesHxvha1ctVnaQh4YiJgcYN6tg9PdHLe', 'Bogotá', '3205550001', NULL, NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-07-01 14:00:38'),
(4, 3, 'Carlos Mauricio Fuentes', '1020000001', 'CC', 'Diseñador@micel.co', '$2y$10$DtlW/RDXgg507zZnctQZou1eZH2ZiRcUrGfj3rkyobI6guJsjZvyG', 'Bogotá', '3115550002', NULL, NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-07-01 14:00:38'),
(5, 4, 'Maria Jose Millan Celis', '1030000001', 'CC', 'soporte@micel.co', '$2y$10$J7FFELU7/EwqUPJsgZERQedVYH/D1FsYZs9yHYVMPWv4HKcgtQMh6', 'Bogotá', '3125550003', NULL, NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-07-01 14:00:38'),
(6, 1, 'cristhian camilo romero', '1020300406', 'CC', 'cristhian.camilo@mail.co', '$2y$10$gMxBVk1wSgMv6erS5LjR6upmYBd7qmKd0B14BbT.PlIqqKir0UW7u', 'Bogota', '3005550106', NULL, NULL, 'es', 'America/Bogota', 'claro', 0, 0, NULL, '2026-08-15 16:49:46'),
(7, 1, 'juan benavides', '1020300407', 'CC', 'juan.benavides@mail.co', '$2y$10$w4DESvcgrIvDr9sQ.12j/.zimr/tCQG2BKxe2U0vm7.xjQbqI7MDi', 'Bogota', '3005550107', NULL, NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-08-15 17:03:55'),
(8, 1, 'Sebastian cifuentes', '1020300408', 'CC', 'sebastian.cifuentes@mail.co', '$2y$10$ciFgUlX.0Vs9mVfSgrlMeOP1.3nBbnk9N90qUhcNg3NgopeI58h0S', 'Bogota', '3005550108', NULL, NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-08-17 10:31:46'),
(10, 1, 'Sebastian cifuentes', '1020300410', 'CC', 'sebastian.c2@mail.co', '$2y$10$cUlA4DG4LI9B56FFO/e.Qu7jAhwg1l9U6qwQ7Beq4oBh0GN.uwVqW', 'Bogota', '3005550110', NULL, NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-08-17 12:20:38'),
(12, 1, 'cristhian romero rodriguez', '1020300412', 'CC', 'cristhian.romero@mail.co', '$2y$10$DP.Jtbnw2JGYLM8gtK.wx.y6RGWCiWsheW/ixoWwTKRAPnZYNIJZu', 'bogota d.c', '3005550112', 'https://store-images.s-microsoft.com/image/apps.47379.63407868131364914.bcaa868c-407e-42c2-baeb-48a3c9f29b54.89bb995b-b066-4a53-9fe4-0260ce07e894', NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-09-05 15:17:17'),
(13, 1, 'delis maria rodriguez', '1020300413', 'CC', 'delis.rodriguez@mail.co', '$2y$10$ufrU2slCEfyKfYcyZ05v3e3RyUs.xDBbiXNsVVp1ryu9QacEeZrI6', 'bogota', '3005550113', NULL, NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-09-10 16:37:13'),
(14, 1, 'ARANDIA CRISTHIAN', '1020300414', 'CC', 'cristhian.arandia@mail.co', '$2y$10$6TSxWWAciiNc5Ke51ToyjetZri4w3dbj/y1mq/Ei9yY971eBU3NE6', 'Bogota', '3005550114', NULL, NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-09-16 22:10:51'),
(15, 1, 'benavides castro', '1020300415', 'CC', 'benavides.castro@mail.co', '$2y$10$NvUilEBJ7YnPWFO34As4qeqz6cF747LW6Ce9.x4rOoWevvP2uIhuK', 'Bogota', '3005550115', NULL, NULL, 'es', 'America/Bogota', 'claro', 1, 0, NULL, '2026-09-17 19:13:18');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `categoria`
--
ALTER TABLE `categoria`
  ADD PRIMARY KEY (`ID`);

--
-- Indices de la tabla `colores`
--
ALTER TABLE `colores`
  ADD PRIMARY KEY (`ID`);

--
-- Indices de la tabla `comprobantes`
--
ALTER TABLE `comprobantes`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `uq_comprobante_pago_tipo` (`ID_PAGO`,`TIPO`),
  ADD KEY `ID_PEDIDO` (`ID_PEDIDO`);

--
-- Indices de la tabla `contabilidad`
--
ALTER TABLE `contabilidad`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_M_P` (`ID_M_P`),
  ADD KEY `ID_PEDIDO` (`ID_PEDIDO`),
  ADD KEY `ID_PAGO` (`ID_PAGO`);

--
-- Indices de la tabla `detalle_pedido`
--
ALTER TABLE `detalle_pedido`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_PEDIDO` (`ID_PEDIDO`),
  ADD KEY `ID_PRODUCTOS` (`ID_PRODUCTOS`),
  ADD KEY `ID_ESTAMPADO` (`ID_ESTAMPADO`);

--
-- Indices de la tabla `entradas_producto`
--
ALTER TABLE `entradas_producto`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_PRODUCTO` (`ID_PRODUCTO`),
  ADD KEY `ID_USUARIO` (`ID_USUARIO`);

--
-- Indices de la tabla `envios`
--
ALTER TABLE `envios`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_PEDIDO` (`ID_PEDIDO`);

--
-- Indices de la tabla `estados_pedidos`
--
ALTER TABLE `estados_pedidos`
  ADD PRIMARY KEY (`ID`);

--
-- Indices de la tabla `estampado`
--
ALTER TABLE `estampado`
  ADD PRIMARY KEY (`ID`);

--
-- Indices de la tabla `marcas`
--
ALTER TABLE `marcas`
  ADD PRIMARY KEY (`ID`);

--
-- Indices de la tabla `metodo_pagos`
--
ALTER TABLE `metodo_pagos`
  ADD PRIMARY KEY (`ID`);

--
-- Indices de la tabla `m_p`
--
ALTER TABLE `m_p`
  ADD PRIMARY KEY (`ID`);

--
-- Indices de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_USUARIO` (`ID_USUARIO`),
  ADD KEY `ID_PEDIDO` (`ID_PEDIDO`);

--
-- Indices de la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `uq_referencia_externa` (`REFERENCIA_EXTERNA`),
  ADD KEY `ID_PEDIDO` (`ID_PEDIDO`),
  ADD KEY `ID_METODO_PAGO` (`ID_METODO_PAGO`);

--
-- Indices de la tabla `pagos_eventos`
--
ALTER TABLE `pagos_eventos`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `uq_pasarela_evento` (`PASARELA`,`EVENTO_ID`),
  ADD KEY `idx_referencia` (`REFERENCIA`);

--
-- Indices de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_USUARIO` (`ID_USUARIO`),
  ADD KEY `ID_ESTADO` (`ID_ESTADO`),
  ADD KEY `ID_METODO_PAGO` (`ID_METODO_PAGO`);

--
-- Indices de la tabla `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_CATEGORIA` (`ID_CATEGORIA`),
  ADD KEY `ID_TAMAÑOS` (`ID_TAMAÑOS`),
  ADD KEY `ID_COLOR` (`ID_COLOR`),
  ADD KEY `ID_MARCA` (`ID_MARCA`);

--
-- Indices de la tabla `reseñas`
--
ALTER TABLE `reseñas`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_USUARIO` (`ID_USUARIO`),
  ADD KEY `ID_PRODUCTO` (`ID_PRODUCTO`);

--
-- Indices de la tabla `restablecimientos_password`
--
ALTER TABLE `restablecimientos_password`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_USUARIO` (`ID_USUARIO`),
  ADD KEY `TOKEN` (`TOKEN`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`ID`);

--
-- Indices de la tabla `seguimiento_envios`
--
ALTER TABLE `seguimiento_envios`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_ENVIO` (`ID_ENVIO`);

--
-- Indices de la tabla `sesiones`
--
ALTER TABLE `sesiones`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_USUARIO` (`ID_USUARIO`);

--
-- Indices de la tabla `tamaños`
--
ALTER TABLE `tamaños`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `ID_CATEGORIA` (`ID_CATEGORIA`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `DOCUMENTO` (`DOCUMENTO`),
  ADD UNIQUE KEY `CORREO` (`CORREO`),
  ADD KEY `ID_ROL` (`ID_ROL`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `categoria`
--
ALTER TABLE `categoria`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `colores`
--
ALTER TABLE `colores`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `comprobantes`
--
ALTER TABLE `comprobantes`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT de la tabla `contabilidad`
--
ALTER TABLE `contabilidad`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT de la tabla `detalle_pedido`
--
ALTER TABLE `detalle_pedido`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT de la tabla `entradas_producto`
--
ALTER TABLE `entradas_producto`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `envios`
--
ALTER TABLE `envios`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT de la tabla `estados_pedidos`
--
ALTER TABLE `estados_pedidos`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `estampado`
--
ALTER TABLE `estampado`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `marcas`
--
ALTER TABLE `marcas`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `metodo_pagos`
--
ALTER TABLE `metodo_pagos`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `m_p`
--
ALTER TABLE `m_p`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `pagos`
--
ALTER TABLE `pagos`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT de la tabla `pagos_eventos`
--
ALTER TABLE `pagos_eventos`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT de la tabla `productos`
--
ALTER TABLE `productos`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT de la tabla `reseñas`
--
ALTER TABLE `reseñas`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `restablecimientos_password`
--
ALTER TABLE `restablecimientos_password`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT de la tabla `seguimiento_envios`
--
ALTER TABLE `seguimiento_envios`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT de la tabla `sesiones`
--
ALTER TABLE `sesiones`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=122;

--
-- AUTO_INCREMENT de la tabla `tamaños`
--
ALTER TABLE `tamaños`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `comprobantes`
--
ALTER TABLE `comprobantes`
  ADD CONSTRAINT `comprobantes_ibfk_1` FOREIGN KEY (`ID_PAGO`) REFERENCES `pagos` (`ID`),
  ADD CONSTRAINT `comprobantes_ibfk_2` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`);

--
-- Filtros para la tabla `contabilidad`
--
ALTER TABLE `contabilidad`
  ADD CONSTRAINT `contabilidad_ibfk_1` FOREIGN KEY (`ID_M_P`) REFERENCES `m_p` (`ID`),
  ADD CONSTRAINT `contabilidad_ibfk_2` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`),
  ADD CONSTRAINT `contabilidad_ibfk_3` FOREIGN KEY (`ID_PAGO`) REFERENCES `pagos` (`ID`);

--
-- Filtros para la tabla `detalle_pedido`
--
ALTER TABLE `detalle_pedido`
  ADD CONSTRAINT `detalle_pedido_ibfk_1` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`),
  ADD CONSTRAINT `detalle_pedido_ibfk_2` FOREIGN KEY (`ID_PRODUCTOS`) REFERENCES `productos` (`ID`),
  ADD CONSTRAINT `detalle_pedido_ibfk_3` FOREIGN KEY (`ID_ESTAMPADO`) REFERENCES `estampado` (`ID`);

--
-- Filtros para la tabla `entradas_producto`
--
ALTER TABLE `entradas_producto`
  ADD CONSTRAINT `entradas_producto_ibfk_1` FOREIGN KEY (`ID_PRODUCTO`) REFERENCES `productos` (`ID`),
  ADD CONSTRAINT `entradas_producto_ibfk_2` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`);

--
-- Filtros para la tabla `envios`
--
ALTER TABLE `envios`
  ADD CONSTRAINT `envios_ibfk_1` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`);

--
-- Filtros para la tabla `notificaciones`
--
ALTER TABLE `notificaciones`
  ADD CONSTRAINT `notificaciones_ibfk_1` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`),
  ADD CONSTRAINT `notificaciones_ibfk_2` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`);

--
-- Filtros para la tabla `pagos`
--
ALTER TABLE `pagos`
  ADD CONSTRAINT `pagos_ibfk_1` FOREIGN KEY (`ID_PEDIDO`) REFERENCES `pedidos` (`ID`),
  ADD CONSTRAINT `pagos_ibfk_2` FOREIGN KEY (`ID_METODO_PAGO`) REFERENCES `metodo_pagos` (`ID`);

--
-- Filtros para la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD CONSTRAINT `pedidos_ibfk_1` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`),
  ADD CONSTRAINT `pedidos_ibfk_2` FOREIGN KEY (`ID_ESTADO`) REFERENCES `estados_pedidos` (`ID`),
  ADD CONSTRAINT `pedidos_ibfk_3` FOREIGN KEY (`ID_METODO_PAGO`) REFERENCES `metodo_pagos` (`ID`);

--
-- Filtros para la tabla `productos`
--
ALTER TABLE `productos`
  ADD CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`ID_CATEGORIA`) REFERENCES `categoria` (`ID`),
  ADD CONSTRAINT `productos_ibfk_2` FOREIGN KEY (`ID_TAMAÑOS`) REFERENCES `tamaños` (`ID`),
  ADD CONSTRAINT `productos_ibfk_3` FOREIGN KEY (`ID_COLOR`) REFERENCES `colores` (`ID`),
  ADD CONSTRAINT `productos_ibfk_4` FOREIGN KEY (`ID_MARCA`) REFERENCES `marcas` (`ID`);

--
-- Filtros para la tabla `reseñas`
--
ALTER TABLE `reseñas`
  ADD CONSTRAINT `reseñas_ibfk_1` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`),
  ADD CONSTRAINT `reseñas_ibfk_2` FOREIGN KEY (`ID_PRODUCTO`) REFERENCES `productos` (`ID`);

--
-- Filtros para la tabla `restablecimientos_password`
--
ALTER TABLE `restablecimientos_password`
  ADD CONSTRAINT `restablecimientos_password_ibfk_1` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`);

--
-- Filtros para la tabla `seguimiento_envios`
--
ALTER TABLE `seguimiento_envios`
  ADD CONSTRAINT `seguimiento_envios_ibfk_1` FOREIGN KEY (`ID_ENVIO`) REFERENCES `envios` (`ID`);

--
-- Filtros para la tabla `sesiones`
--
ALTER TABLE `sesiones`
  ADD CONSTRAINT `sesiones_ibfk_1` FOREIGN KEY (`ID_USUARIO`) REFERENCES `usuarios` (`ID`);

--
-- Filtros para la tabla `tamaños`
--
ALTER TABLE `tamaños`
  ADD CONSTRAINT `tamaños_ibfk_1` FOREIGN KEY (`ID_CATEGORIA`) REFERENCES `categoria` (`ID`);

--
-- Filtros para la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`ID_ROL`) REFERENCES `roles` (`ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- --------------------------------------------------------
-- Parte legal (oct. 2026): autorizacion de datos y canal PQRS. Igual a sql/2026-10-legal.sql.
-- --------------------------------------------------------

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

-- Ofertas y diseño de temporada (nov. 2026). Igual a sql/2026-11-ofertas-temporadas.sql.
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

CREATE TABLE IF NOT EXISTS `pedidos_envio` (
  `ID_PEDIDO` int(11) NOT NULL,
  `COSTO_ENVIO` decimal(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`ID_PEDIDO`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
