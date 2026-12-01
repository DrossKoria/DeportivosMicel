-- sql/limpiar_para_produccion.sql
-- Deja una COPIA de la base lista para la pagina real: conserva el catalogo y la configuracion
-- (productos, categorias, tallas, colores, marcas, estampados, materias primas, ofertas,
-- temporadas, roles, estados y metodos de pago) y BORRA todo lo de prueba: usuarios, pedidos,
-- pagos, envios, facturas, contabilidad, reseñas, PQRS, notificaciones, sesiones y auditoria.
--
-- NUNCA lo corras sobre tu base de XAMPP de trabajo: corre sobre una copia
-- (phpMyAdmin -> Operaciones -> "Copiar base de datos a" -> deportivos_micel_produccion).
-- Despues crea el primer administrador con:  php herramientas/crear_admin.php
-- Y borra las fotos de prueba de img/avatars, storage/facturas y storage/respaldos antes de subir.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE seguimiento_envios;
TRUNCATE TABLE envios;
TRUNCATE TABLE comprobantes;
TRUNCATE TABLE contabilidad;
TRUNCATE TABLE pagos_eventos;
TRUNCATE TABLE pagos;
TRUNCATE TABLE detalle_pedido;
TRUNCATE TABLE notificaciones;
TRUNCATE TABLE pedidos;
TRUNCATE TABLE `reseñas`;
TRUNCATE TABLE pqrs;
TRUNCATE TABLE entradas_producto;
TRUNCATE TABLE restablecimientos_password;
TRUNCATE TABLE sesiones;
TRUNCATE TABLE auditoria;
TRUNCATE TABLE usuarios;

SET FOREIGN_KEY_CHECKS = 1;
