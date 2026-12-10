-- ============================================================
-- MIGRACION FASE 4 - Cliente "Consumidor final" (DIAN 222222222222)
-- Base de datos: `sistema`   (MySQL 8/9 o MariaDB 10.x)
--
-- QUE HACE:
--   Crea el cliente CONSUMIDOR FINAL con el documento 222222222222 que fija la DIAN.
--   Las ventas en las que no se elige cliente se registran a este cliente.
--   (Si no ejecutas esto, el sistema lo crea solo en la primera venta sin cliente;
--    ejecutarlo antes evita que dos cajeros lo creen a la vez.)
--
-- NO borra ni modifica datos existentes. Se puede ejecutar varias veces.
-- Antes: copia de seguridad  ->  mysqldump -u root -p sistema > respaldo_antes_fase4.sql
-- ============================================================

-- PASO 1 - Mira que es hoy el cliente con id 1 (el sistema antiguo lo usaba como "cliente general"):
SELECT id, identidad, num_identidad, nombre, estado FROM clientes WHERE id = 1;

-- PASO 2 - OPCIONAL. Si el cliente 1 ES tu "cliente general / varios / mostrador", quita los
-- dos guiones del principio de las 4 lineas de abajo para CONVERTIRLO en el Consumidor final:
-- asi las ventas antiguas a ese cliente tambien quedan como Consumidor final y no hay dos.
-- Si el cliente 1 es una persona real, NO lo hagas: deja este paso como esta.
--   UPDATE clientes
--      SET identidad = 'NIT', num_identidad = '222222222222', nombre = 'CONSUMIDOR FINAL'
--    WHERE id = 1
--      AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM clientes WHERE num_identidad = '222222222222') x);

-- PASO 3 - Crea el Consumidor final si todavia no existe (si el paso 2 ya lo dejo, no hace nada).
INSERT INTO clientes (identidad, num_identidad, nombre, telefono, correo, direccion)
SELECT 'NIT', '222222222222', 'CONSUMIDOR FINAL', '0000000000', NULL, 'NO APLICA'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM clientes WHERE num_identidad = '222222222222');

SELECT id, identidad, num_identidad, nombre FROM clientes WHERE num_identidad = '222222222222';
