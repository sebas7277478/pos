-- ============================================================
-- MIGRACION FASE 3 - Vencimiento de productos opcional
-- Base de datos: `sistema`   (MySQL 8/9 o MariaDB 10.x)
--
-- QUE HACE:
--   productos.vencimiento pasa de NOT NULL a NULL (vacío = el producto no vence).
--   Antes, con el modo estricto de MySQL/MariaDB (activo por defecto), registrar un
--   producto sin fecha de vencimiento fallaba con "ERROR AL REGISTRAR".
--
-- NO borra ni modifica datos. Se puede ejecutar varias veces.
-- Antes: copia de seguridad  ->  mysqldump -u root -p sistema > respaldo_antes_fase3.sql
-- ============================================================

ALTER TABLE productos MODIFY vencimiento DATE NULL DEFAULT NULL;

SELECT 'productos.vencimiento ahora es opcional' AS resultado;
