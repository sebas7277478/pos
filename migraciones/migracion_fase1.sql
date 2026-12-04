-- ============================================================
-- MIGRACION FASE 1 (rama master) - Descuadres de caja e inventario
-- Base de datos: `sistema`   (MySQL 8/9 o MariaDB, todas las tablas InnoDB)
--
-- ANTES DE EJECUTAR:
--   1. Copia de seguridad:  mysqldump -u root -p sistema > respaldo_antes_fase1.sql
--   2. Hazlo con las cajas CERRADAS o sin ventas en curso, y ANTES de subir el codigo nuevo.
--   3. Mira los resultados de la seccion "REVISION PREVIA" (son solo SELECT):
--        (a) debe salir VACIA        -> si un usuario tiene 2 cajas abiertas, cierra una a mano.
--        (b) "huerfanos" idealmente 0.
--
-- El script se puede ejecutar mas de una vez sin danar nada.
-- Cada ALTER esta separado (columna / indice / llave foranea) para que, si algo falla,
-- se vea exactamente cual fue y se pueda volver a correr el script completo.
-- ============================================================

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- REVISION PREVIA (solo lectura)
-- ------------------------------------------------------------
-- (a) Usuarios con MAS DE UNA caja abierta
SELECT id_usuario, COUNT(*) AS cajas_abiertas FROM cajas WHERE estado = 1 GROUP BY id_usuario HAVING COUNT(*) > 1;

-- (b) Movimientos "huerfanos": quedaron en apertura = 1 pero su usuario no tiene caja abierta.
--     El sistema nuevo no los sumara a ninguna caja: revisalos a mano.
SELECT 'ventas' AS tabla, COUNT(*) AS huerfanos FROM ventas v WHERE v.apertura = 1 AND NOT EXISTS (SELECT 1 FROM cajas c WHERE c.id_usuario = v.id_usuario AND c.estado = 1)
UNION ALL SELECT 'compras', COUNT(*) FROM compras v WHERE v.apertura = 1 AND NOT EXISTS (SELECT 1 FROM cajas c WHERE c.id_usuario = v.id_usuario AND c.estado = 1)
UNION ALL SELECT 'gastos', COUNT(*) FROM gastos v WHERE v.apertura = 1 AND NOT EXISTS (SELECT 1 FROM cajas c WHERE c.id_usuario = v.id_usuario AND c.estado = 1)
UNION ALL SELECT 'abonos', COUNT(*) FROM abonos v WHERE v.apertura = 1 AND NOT EXISTS (SELECT 1 FROM cajas c WHERE c.id_usuario = v.id_usuario AND c.estado = 1)
UNION ALL SELECT 'abonos_compras', COUNT(*) FROM abonos_compras v WHERE v.apertura = 1 AND NOT EXISTS (SELECT 1 FROM cajas c WHERE c.id_usuario = v.id_usuario AND c.estado = 1)
UNION ALL SELECT 'detalle_apartado', COUNT(*) FROM detalle_apartado v WHERE v.apertura = 1 AND NOT EXISTS (SELECT 1 FROM cajas c WHERE c.id_usuario = v.id_usuario AND c.estado = 1);

-- (c) Informativo: ventas sin lineas en venta_detalle (ventas anteriores a esa tabla) y series repetidas
SELECT COUNT(*) AS ventas_sin_detalle FROM ventas v WHERE NOT EXISTS (SELECT 1 FROM venta_detalle d WHERE d.id_venta = v.id);
SELECT serie, COUNT(*) AS veces FROM ventas GROUP BY serie HAVING COUNT(*) > 1 LIMIT 20;

-- (d) Informativo: productos con stock negativo (senal de descuadres anteriores)
SELECT id, codigo, descripcion, cantidad FROM productos WHERE cantidad < 0;

-- ------------------------------------------------------------
-- 1. Cada movimiento de dinero apunta a la caja (id) en la que se cobro/pago.
--    Reemplaza a la bandera `apertura`, que deja de usarse.
-- ------------------------------------------------------------
-- ventas
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE ventas ADD COLUMN id_caja INT NULL', 'SELECT ''ventas.id_caja ya existe''')
  FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'ventas' AND column_name = 'id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE ventas ADD KEY idx_ventas_id_caja (id_caja)', 'SELECT ''idx_ventas_id_caja ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'ventas' AND index_name = 'idx_ventas_id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE ventas ADD CONSTRAINT fk_ventas_cajas FOREIGN KEY (id_caja) REFERENCES cajas (id) ON DELETE RESTRICT ON UPDATE CASCADE', 'SELECT ''fk_ventas_cajas ya existe''')
  FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'ventas' AND constraint_name = 'fk_ventas_cajas' AND constraint_type = 'FOREIGN KEY');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- compras
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE compras ADD COLUMN id_caja INT NULL', 'SELECT ''compras.id_caja ya existe''')
  FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'compras' AND column_name = 'id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE compras ADD KEY idx_compras_id_caja (id_caja)', 'SELECT ''idx_compras_id_caja ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'compras' AND index_name = 'idx_compras_id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE compras ADD CONSTRAINT fk_compras_cajas FOREIGN KEY (id_caja) REFERENCES cajas (id) ON DELETE RESTRICT ON UPDATE CASCADE', 'SELECT ''fk_compras_cajas ya existe''')
  FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'compras' AND constraint_name = 'fk_compras_cajas' AND constraint_type = 'FOREIGN KEY');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- gastos
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE gastos ADD COLUMN id_caja INT NULL', 'SELECT ''gastos.id_caja ya existe''')
  FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'gastos' AND column_name = 'id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE gastos ADD KEY idx_gastos_id_caja (id_caja)', 'SELECT ''idx_gastos_id_caja ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'gastos' AND index_name = 'idx_gastos_id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE gastos ADD CONSTRAINT fk_gastos_cajas FOREIGN KEY (id_caja) REFERENCES cajas (id) ON DELETE RESTRICT ON UPDATE CASCADE', 'SELECT ''fk_gastos_cajas ya existe''')
  FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'gastos' AND constraint_name = 'fk_gastos_cajas' AND constraint_type = 'FOREIGN KEY');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- abonos
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE abonos ADD COLUMN id_caja INT NULL', 'SELECT ''abonos.id_caja ya existe''')
  FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'abonos' AND column_name = 'id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE abonos ADD KEY idx_abonos_id_caja (id_caja)', 'SELECT ''idx_abonos_id_caja ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'abonos' AND index_name = 'idx_abonos_id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE abonos ADD CONSTRAINT fk_abonos_cajas FOREIGN KEY (id_caja) REFERENCES cajas (id) ON DELETE RESTRICT ON UPDATE CASCADE', 'SELECT ''fk_abonos_cajas ya existe''')
  FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'abonos' AND constraint_name = 'fk_abonos_cajas' AND constraint_type = 'FOREIGN KEY');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- abonos_compras
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE abonos_compras ADD COLUMN id_caja INT NULL', 'SELECT ''abonos_compras.id_caja ya existe''')
  FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'abonos_compras' AND column_name = 'id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE abonos_compras ADD KEY idx_abonos_compras_id_caja (id_caja)', 'SELECT ''idx_abonos_compras_id_caja ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'abonos_compras' AND index_name = 'idx_abonos_compras_id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE abonos_compras ADD CONSTRAINT fk_abonos_compras_cajas FOREIGN KEY (id_caja) REFERENCES cajas (id) ON DELETE RESTRICT ON UPDATE CASCADE', 'SELECT ''fk_abonos_compras_cajas ya existe''')
  FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'abonos_compras' AND constraint_name = 'fk_abonos_compras_cajas' AND constraint_type = 'FOREIGN KEY');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- detalle_apartado
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE detalle_apartado ADD COLUMN id_caja INT NULL', 'SELECT ''detalle_apartado.id_caja ya existe''')
  FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'detalle_apartado' AND column_name = 'id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE detalle_apartado ADD KEY idx_detalle_apartado_id_caja (id_caja)', 'SELECT ''idx_detalle_apartado_id_caja ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'detalle_apartado' AND index_name = 'idx_detalle_apartado_id_caja');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE detalle_apartado ADD CONSTRAINT fk_detalle_apartado_cajas FOREIGN KEY (id_caja) REFERENCES cajas (id) ON DELETE RESTRICT ON UPDATE CASCADE', 'SELECT ''fk_detalle_apartado_cajas ya existe''')
  FROM information_schema.table_constraints WHERE constraint_schema = DATABASE() AND table_name = 'detalle_apartado' AND constraint_name = 'fk_detalle_apartado_cajas' AND constraint_type = 'FOREIGN KEY');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ------------------------------------------------------------
-- 2. Asignar a la caja ABIERTA actual los movimientos que hoy estan "pendientes" (apertura = 1).
--    Lo ya cerrado queda con id_caja NULL: sus totales siguen guardados en la tabla `cajas`.
-- ------------------------------------------------------------
UPDATE ventas v          INNER JOIN cajas c ON c.id_usuario = v.id_usuario AND c.estado = 1 SET v.id_caja = c.id WHERE v.apertura = 1 AND v.id_caja IS NULL;
UPDATE compras v         INNER JOIN cajas c ON c.id_usuario = v.id_usuario AND c.estado = 1 SET v.id_caja = c.id WHERE v.apertura = 1 AND v.id_caja IS NULL;
UPDATE gastos v          INNER JOIN cajas c ON c.id_usuario = v.id_usuario AND c.estado = 1 SET v.id_caja = c.id WHERE v.apertura = 1 AND v.id_caja IS NULL;

-- Abonos / pagos / cobros de apartado: primero la caja de quien cobro; si no tiene caja abierta,
-- la del vendedor (asi los contaba el sistema anterior).
UPDATE abonos a            INNER JOIN cajas c ON c.id_usuario = a.id_usuario AND c.estado = 1 SET a.id_caja = c.id WHERE a.apertura = 1 AND a.id_caja IS NULL;
UPDATE abonos a            INNER JOIN creditos cr ON cr.id = a.id_credito INNER JOIN ventas v ON v.id = cr.id_venta
                           INNER JOIN cajas c ON c.id_usuario = v.id_usuario AND c.estado = 1 SET a.id_caja = c.id WHERE a.apertura = 1 AND a.id_caja IS NULL;

UPDATE abonos_compras a    INNER JOIN cajas c ON c.id_usuario = a.id_usuario AND c.estado = 1 SET a.id_caja = c.id WHERE a.apertura = 1 AND a.id_caja IS NULL;
UPDATE abonos_compras a    INNER JOIN creditos_compras cr ON cr.id = a.id_credito_compra INNER JOIN compras v ON v.id = cr.id_compra
                           INNER JOIN cajas c ON c.id_usuario = v.id_usuario AND c.estado = 1 SET a.id_caja = c.id WHERE a.apertura = 1 AND a.id_caja IS NULL;

UPDATE detalle_apartado d  INNER JOIN cajas c ON c.id_usuario = d.id_usuario AND c.estado = 1 SET d.id_caja = c.id WHERE d.apertura = 1 AND d.id_caja IS NULL;
UPDATE detalle_apartado d  INNER JOIN apartados ap ON ap.id = d.id_apartado
                           INNER JOIN cajas c ON c.id_usuario = ap.id_usuario AND c.estado = 1 SET d.id_caja = c.id WHERE d.apertura = 1 AND d.id_caja IS NULL;

-- ------------------------------------------------------------
-- 3. Las fechas dejan de reescribirse solas cada vez que se modifica la fila
--    (antes, al cerrar caja, los gastos/abonos/apartados tomaban la fecha del cierre).
-- ------------------------------------------------------------
ALTER TABLE gastos           MODIFY `fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE abonos           MODIFY `fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE detalle_apartado MODIFY `fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE inventario       MODIFY `fecha` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- ------------------------------------------------------------
-- 4. creditos_compras.monto era INT: borraba los centavos de la deuda a proveedores
--    (una deuda de 150.50 quedaba en 150 y nunca cuadraba contra los abonos).
-- ------------------------------------------------------------
ALTER TABLE creditos_compras MODIFY `monto` decimal(10,2) NOT NULL;

-- ------------------------------------------------------------
-- 5. Indices que faltaban (consultas de caja, creditos, kardex y reportes por fecha)
-- ------------------------------------------------------------
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE ventas ADD KEY idx_ventas_serie (serie)', 'SELECT ''idx_ventas_serie ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'ventas' AND index_name = 'idx_ventas_serie');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE ventas ADD KEY idx_ventas_fecha (fecha)', 'SELECT ''idx_ventas_fecha ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'ventas' AND index_name = 'idx_ventas_fecha');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE inventario ADD KEY idx_inventario_producto_id (id_producto, id)', 'SELECT ''idx_inventario_producto_id ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'inventario' AND index_name = 'idx_inventario_producto_id');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE abonos_compras ADD KEY idx_abonos_compras_credito (id_credito_compra)', 'SELECT ''idx_abonos_compras_credito ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'abonos_compras' AND index_name = 'idx_abonos_compras_credito');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE creditos_compras ADD KEY idx_creditos_compras_compra (id_compra)', 'SELECT ''idx_creditos_compras_compra ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'creditos_compras' AND index_name = 'idx_creditos_compras_compra');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE creditos_compras ADD KEY idx_creditos_compras_proveedor (idproveedor)', 'SELECT ''idx_creditos_compras_proveedor ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'creditos_compras' AND index_name = 'idx_creditos_compras_proveedor');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE detalle_apartado ADD KEY idx_detalle_apartado_apartado (id_apartado)', 'SELECT ''idx_detalle_apartado_apartado ya existe''')
  FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'detalle_apartado' AND index_name = 'idx_detalle_apartado_apartado');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- ------------------------------------------------------------
-- RESULTADO: lo "pendiente" que no quedo asignado a ninguna caja (idealmente 0)
-- ------------------------------------------------------------
SELECT 'ventas' AS tabla, COUNT(*) AS pendientes_sin_caja FROM ventas WHERE apertura = 1 AND id_caja IS NULL
UNION ALL SELECT 'compras', COUNT(*) FROM compras WHERE apertura = 1 AND id_caja IS NULL
UNION ALL SELECT 'gastos', COUNT(*) FROM gastos WHERE apertura = 1 AND id_caja IS NULL
UNION ALL SELECT 'abonos', COUNT(*) FROM abonos WHERE apertura = 1 AND id_caja IS NULL
UNION ALL SELECT 'abonos_compras', COUNT(*) FROM abonos_compras WHERE apertura = 1 AND id_caja IS NULL
UNION ALL SELECT 'detalle_apartado', COUNT(*) FROM detalle_apartado WHERE apertura = 1 AND id_caja IS NULL;

-- ------------------------------------------------------------
-- OPCIONAL (no se ejecuta solo): hoy borrar un ROL borra en cascada a TODOS sus usuarios
-- (usuarios_ibfk_1 es ON DELETE CASCADE). Para que MySQL lo impida, quita el comentario:
-- ------------------------------------------------------------
-- ALTER TABLE usuarios DROP FOREIGN KEY usuarios_ibfk_1;
-- ALTER TABLE usuarios ADD CONSTRAINT usuarios_ibfk_1 FOREIGN KEY (rol) REFERENCES roles (id) ON DELETE RESTRICT ON UPDATE CASCADE;
