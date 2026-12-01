-- sql/2026-11-arreglos-auditoria.sql
-- Arreglos de la auditoria de noviembre de 2026 que tocan DATOS (el codigo ya corrige lo demas solo).
-- Es opcional y se puede correr las veces que quiera: en phpMyAdmin, base deportivos_micel > SQL > pegar y Continuar.

-- 1. Nombres de categoria con la primera letra en mayuscula ("mixta" -> "Mixta"), como ya los guarda el panel.
UPDATE categoria
SET NOMBRE = CONCAT(UPPER(LEFT(NOMBRE, 1)), SUBSTRING(NOMBRE, 2))
WHERE BINARY LEFT(NOMBRE, 1) <> BINARY UPPER(LEFT(NOMBRE, 1));

-- 2. Enlaces de "olvide mi contraseña" que quedaron sin usar: se anulan (ahora se anulan todos al usar uno).
UPDATE restablecimientos_password SET USADO = 1 WHERE USADO = 0 AND EXPIRA_EN < NOW();
