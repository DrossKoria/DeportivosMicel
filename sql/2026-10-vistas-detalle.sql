-- sql/2026-10-vistas-detalle.sql
-- Agrega a la galeria de cada producto ("Más fotos y videos") 3 acercamientos de detalle de su foto: logo, textura,
-- costuras... Las fotos ya vienen en img/productos/ (archivos *_d1.jpg, *_d2.jpg, *_d3.jpg; las generó
-- herramientas/vistas_detalle.py a partir de la foto principal).
-- Importar UNA vez en phpMyAdmin sobre deportivos_micel. Si se importa dos veces no repite nada.
-- Cada producto se busca por el nombre de su foto (no por su numero), asi sirve aunque los ID sean otros; si un
-- producto ya tiene otra foto, a ese simplemente no se le agrega nada.

CREATE TABLE IF NOT EXISTS `producto_medios` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `ID_PRODUCTO` int(11) NOT NULL,
  `TIPO` varchar(10) NOT NULL,
  `URL` varchar(255) NOT NULL,
  `ORDEN` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`ID`),
  KEY `ID_PRODUCTO` (`ID_PRODUCTO`),
  CONSTRAINT `producto_medios_ibfk_producto` FOREIGN KEY (`ID_PRODUCTO`) REFERENCES `productos` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- logo del pecho
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/39338827082cd57c8450e688_d1.jpg', 1 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/39338827082cd57c8450e688.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/39338827082cd57c8450e688_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- capucha y cordones
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/39338827082cd57c8450e688_d2.jpg', 2 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/39338827082cd57c8450e688.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/39338827082cd57c8450e688_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- puño y bolsillo
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/39338827082cd57c8450e688_d3.jpg', 3 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/39338827082cd57c8450e688.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/39338827082cd57c8450e688_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- cuello y logo
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/4c4d9eac5b5a0a9080eec612_d1.jpg', 4 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/4c4d9eac5b5a0a9080eec612.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/4c4d9eac5b5a0a9080eec612_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- textura de la manga
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/4c4d9eac5b5a0a9080eec612_d2.jpg', 5 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/4c4d9eac5b5a0a9080eec612.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/4c4d9eac5b5a0a9080eec612_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- textura de la otra manga
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/4c4d9eac5b5a0a9080eec612_d3.jpg', 6 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/4c4d9eac5b5a0a9080eec612.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/4c4d9eac5b5a0a9080eec612_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- logo
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/588987b046d1e67da64d66bb_d1.jpg', 7 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/588987b046d1e67da64d66bb.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/588987b046d1e67da64d66bb_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- emblema
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/588987b046d1e67da64d66bb_d2.jpg', 8 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/588987b046d1e67da64d66bb.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/588987b046d1e67da64d66bb_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- nombre del balón
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/588987b046d1e67da64d66bb_d3.jpg', 9 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/588987b046d1e67da64d66bb.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/588987b046d1e67da64d66bb_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- logo
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/694a6be72ca9552dcffa1241_d1.jpg', 10 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/694a6be72ca9552dcffa1241.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/694a6be72ca9552dcffa1241_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- costuras
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/694a6be72ca9552dcffa1241_d2.jpg', 11 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/694a6be72ca9552dcffa1241.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/694a6be72ca9552dcffa1241_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- acabado del panel
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/694a6be72ca9552dcffa1241_d3.jpg', 12 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/694a6be72ca9552dcffa1241.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/694a6be72ca9552dcffa1241_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- logo
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/6fc0c12b4fff4679cb575fb4_d1.jpg', 13 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/6fc0c12b4fff4679cb575fb4.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/6fc0c12b4fff4679cb575fb4_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- franjas
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/6fc0c12b4fff4679cb575fb4_d2.jpg', 14 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/6fc0c12b4fff4679cb575fb4.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/6fc0c12b4fff4679cb575fb4_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- parte inferior
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/6fc0c12b4fff4679cb575fb4_d3.jpg', 15 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/6fc0c12b4fff4679cb575fb4.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/6fc0c12b4fff4679cb575fb4_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- logo y cuello
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/895c13bb7a804aacbac86a83_d1.jpg', 16 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/895c13bb7a804aacbac86a83.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/895c13bb7a804aacbac86a83_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- costado con ribete
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/895c13bb7a804aacbac86a83_d2.jpg', 17 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/895c13bb7a804aacbac86a83.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/895c13bb7a804aacbac86a83_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- pantaloneta
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/895c13bb7a804aacbac86a83_d3.jpg', 18 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/895c13bb7a804aacbac86a83.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/895c13bb7a804aacbac86a83_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- logo
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/a5fd9d5f9456321e0b67e0fd_d1.jpg', 19 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/a5fd9d5f9456321e0b67e0fd.jpg'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/a5fd9d5f9456321e0b67e0fd_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- escudo NBA
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/a5fd9d5f9456321e0b67e0fd_d2.jpg', 20 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/a5fd9d5f9456321e0b67e0fd.jpg'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/a5fd9d5f9456321e0b67e0fd_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- textura y costura
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/a5fd9d5f9456321e0b67e0fd_d3.jpg', 21 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/a5fd9d5f9456321e0b67e0fd.jpg'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/a5fd9d5f9456321e0b67e0fd_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- palma de agarre
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/aed308cb3d07acd03c1c3cab_d1.jpg', 22 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/aed308cb3d07acd03c1c3cab.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/aed308cb3d07acd03c1c3cab_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- dorso con logo
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/aed308cb3d07acd03c1c3cab_d2.jpg', 23 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/aed308cb3d07acd03c1c3cab.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/aed308cb3d07acd03c1c3cab_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- muñequera
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/aed308cb3d07acd03c1c3cab_d3.jpg', 24 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/aed308cb3d07acd03c1c3cab.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/aed308cb3d07acd03c1c3cab_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- logo lateral
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/bdcd26fd0c015896bec77235_d1.jpg', 25 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/bdcd26fd0c015896bec77235.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/bdcd26fd0c015896bec77235_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- taches de la suela
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/bdcd26fd0c015896bec77235_d2.jpg', 26 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/bdcd26fd0c015896bec77235.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/bdcd26fd0c015896bec77235_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- talón
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/bdcd26fd0c015896bec77235_d3.jpg', 27 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/bdcd26fd0c015896bec77235.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/bdcd26fd0c015896bec77235_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- logo
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/bf5311e5150cb2f45c85aacc_d1.jpg', 28 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/bf5311e5150cb2f45c85aacc.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/bf5311e5150cb2f45c85aacc_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- capucha y cordones
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/bf5311e5150cb2f45c85aacc_d2.jpg', 29 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/bf5311e5150cb2f45c85aacc.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/bf5311e5150cb2f45c85aacc_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- puño
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/bf5311e5150cb2f45c85aacc_d3.jpg', 30 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/bf5311e5150cb2f45c85aacc.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/bf5311e5150cb2f45c85aacc_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- nombre y número
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/e28be09185f6a865eaa1d0ac_d1.jpg', 31 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/e28be09185f6a865eaa1d0ac.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/e28be09185f6a865eaa1d0ac_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- escudo
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/e28be09185f6a865eaa1d0ac_d2.jpg', 32 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/e28be09185f6a865eaa1d0ac.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/e28be09185f6a865eaa1d0ac_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- pantaloneta
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/e28be09185f6a865eaa1d0ac_d3.jpg', 33 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/e28be09185f6a865eaa1d0ac.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/e28be09185f6a865eaa1d0ac_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- unión de los paneles
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/ea6de44a755f7cc0fd7a03ad_d1.jpg', 34 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/ea6de44a755f7cc0fd7a03ad.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/ea6de44a755f7cc0fd7a03ad_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- panel superior
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/ea6de44a755f7cc0fd7a03ad_d2.jpg', 35 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/ea6de44a755f7cc0fd7a03ad.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/ea6de44a755f7cc0fd7a03ad_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- panel inferior
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/ea6de44a755f7cc0fd7a03ad_d3.jpg', 36 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/ea6de44a755f7cc0fd7a03ad.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/ea6de44a755f7cc0fd7a03ad_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- cuello y escudo
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/f2fd1691720d9ea7678be9e7_d1.jpg', 37 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/f2fd1691720d9ea7678be9e7.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/f2fd1691720d9ea7678be9e7_d1.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- manga
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/f2fd1691720d9ea7678be9e7_d2.jpg', 38 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/f2fd1691720d9ea7678be9e7.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/f2fd1691720d9ea7678be9e7_d2.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
-- pantaloneta
INSERT INTO `producto_medios` (`ID_PRODUCTO`, `TIPO`, `URL`, `ORDEN`)
SELECT MIN(p.`ID`), 'imagen', 'img/productos/f2fd1691720d9ea7678be9e7_d3.jpg', 39 FROM `productos` p
WHERE p.`IMAGEN_URL` = 'img/productos/f2fd1691720d9ea7678be9e7.png'
  AND NOT EXISTS (SELECT 1 FROM `producto_medios` m WHERE m.`URL` = 'img/productos/f2fd1691720d9ea7678be9e7_d3.jpg')
HAVING MIN(p.`ID`) IS NOT NULL;
