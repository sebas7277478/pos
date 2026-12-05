-- ============================================================
-- MIGRACION FASE 1b - Tablas InnoDB y llaves foraneas
-- Base de datos: `sistema`   (MySQL 8/9 o MariaDB 10.x)
--
-- QUE HACE:
--   1. Convierte a InnoDB las tablas que siguen en MyISAM (venta_detalle, creditos_compras,
--      abonos_compras). MyISAM no tiene transacciones: si una venta fallaba a mitad, el detalle
--      quedaba guardado aunque la venta se deshiciera. Tampoco admite llaves foraneas.
--   2. Agrega las llaves foraneas que faltan. Una llave SOLO se crea si no hay filas
--      "huerfanas" (que apunten a un registro que no existe). Si las hay, esa llave se OMITE
--      y el resultado dice cuantas filas hay que revisar; el resto se crea igual.
--   3. Cambia usuarios -> roles de ON DELETE CASCADE a RESTRICT (borrar un rol en la base ya
--      no borra a sus usuarios).
--
-- NO borra ni modifica datos. Se puede ejecutar varias veces: lo que ya esta hecho se salta.
--
-- ANTES DE EJECUTAR:
--   1. Copia de seguridad:  mysqldump -u root -p sistema > respaldo_antes_fase1b.sql
--   2. Fuera de horario: convertir venta_detalle a InnoDB copia la tabla completa
--      (con muchas ventas puede tardar unos minutos y la bloquea mientras tanto).
--   3. Debe estar aplicada la migracion de la Fase 1 (migracion_fase1.sql).
--
-- Al final se muestra una tabla "RESULTADO" con lo que se hizo en cada paso.
-- ============================================================

SET NAMES utf8mb4;

DROP TEMPORARY TABLE IF EXISTS fase1b_resultado;
CREATE TEMPORARY TABLE fase1b_resultado (
  orden INT AUTO_INCREMENT PRIMARY KEY,
  paso VARCHAR(80) NOT NULL,
  resultado VARCHAR(255) NOT NULL
);

DROP PROCEDURE IF EXISTS fase1b_innodb;
DROP PROCEDURE IF EXISTS fase1b_llave;

DELIMITER $$

-- Convierte una tabla a InnoDB si todavia no lo es.
CREATE PROCEDURE fase1b_innodb(IN p_tabla VARCHAR(64))
BEGIN
  DECLARE v_motor VARCHAR(64) DEFAULT NULL;
  SELECT engine INTO v_motor FROM information_schema.tables
   WHERE table_schema = DATABASE() AND table_name = p_tabla;
  IF v_motor IS NULL THEN
    INSERT INTO fase1b_resultado (paso, resultado) VALUES (CONCAT('InnoDB ', p_tabla), 'la tabla no existe');
  ELSEIF v_motor = 'InnoDB' THEN
    INSERT INTO fase1b_resultado (paso, resultado) VALUES (CONCAT('InnoDB ', p_tabla), 'ya era InnoDB');
  ELSE
    SET @fase1b_sql = CONCAT('ALTER TABLE `', p_tabla, '` ENGINE = InnoDB');
    PREPARE s FROM @fase1b_sql; EXECUTE s; DEALLOCATE PREPARE s;
    INSERT INTO fase1b_resultado (paso, resultado) VALUES (CONCAT('InnoDB ', p_tabla), CONCAT('convertida (antes ', v_motor, ')'));
  END IF;
END$$

-- Crea la llave foranea p_nombre (p_tabla.p_columna -> p_ref.id) si no existe y no hay huerfanos.
CREATE PROCEDURE fase1b_llave(IN p_tabla VARCHAR(64), IN p_columna VARCHAR(64), IN p_ref VARCHAR(64), IN p_nombre VARCHAR(64))
BEGIN
  DECLARE v_existe INT DEFAULT 0;
  DECLARE v_motor VARCHAR(64) DEFAULT NULL;

  SELECT COUNT(*) INTO v_existe FROM information_schema.table_constraints
   WHERE constraint_schema = DATABASE() AND table_name = p_tabla
     AND constraint_name = p_nombre AND constraint_type = 'FOREIGN KEY';
  SELECT engine INTO v_motor FROM information_schema.tables
   WHERE table_schema = DATABASE() AND table_name = p_tabla;

  IF v_existe > 0 THEN
    INSERT INTO fase1b_resultado (paso, resultado) VALUES (p_nombre, 'ya existia');
  ELSEIF v_motor IS NULL OR v_motor <> 'InnoDB' THEN
    INSERT INTO fase1b_resultado (paso, resultado) VALUES (p_nombre, CONCAT('OMITIDA: la tabla ', p_tabla, ' no es InnoDB'));
  ELSE
    -- Filas que apuntan a un registro inexistente (NULL no cuenta: significa "sin dato").
    SET @fase1b_sql = CONCAT(
      'SELECT COUNT(*) INTO @fase1b_huerfanos FROM `', p_tabla, '` t LEFT JOIN `', p_ref,
      '` r ON r.id = t.`', p_columna, '` WHERE t.`', p_columna, '` IS NOT NULL AND r.id IS NULL');
    PREPARE s FROM @fase1b_sql; EXECUTE s; DEALLOCATE PREPARE s;

    IF @fase1b_huerfanos > 0 THEN
      INSERT INTO fase1b_resultado (paso, resultado) VALUES (p_nombre, CONCAT(
        'OMITIDA: ', @fase1b_huerfanos, ' filas de ', p_tabla, '.', p_columna, ' apuntan a ', p_ref, ' inexistente'));
    ELSE
      SET @fase1b_sql = CONCAT(
        'ALTER TABLE `', p_tabla, '` ADD CONSTRAINT `', p_nombre, '` FOREIGN KEY (`', p_columna,
        '`) REFERENCES `', p_ref, '` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE');
      PREPARE s FROM @fase1b_sql; EXECUTE s; DEALLOCATE PREPARE s;
      INSERT INTO fase1b_resultado (paso, resultado) VALUES (p_nombre, 'creada');
    END IF;
  END IF;
END$$

DELIMITER ;

-- ------------------------------------------------------------
-- 1. Tablas MyISAM -> InnoDB
-- ------------------------------------------------------------
CALL fase1b_innodb('venta_detalle');
CALL fase1b_innodb('creditos_compras');
CALL fase1b_innodb('abonos_compras');

-- ------------------------------------------------------------
-- 2. Llaves foraneas
--    ON DELETE RESTRICT: el sistema nunca borra fisicamente (solo cambia `estado`), asi que
--    estas llaves no cambian el uso normal; solo impiden que la base quede inconsistente.
-- ------------------------------------------------------------
-- Ventas
CALL fase1b_llave('venta_detalle',    'id_venta',          'ventas',           'fk_venta_detalle_ventas');
CALL fase1b_llave('venta_detalle',    'id_producto',       'productos',        'fk_venta_detalle_productos');
CALL fase1b_llave('creditos',         'id_venta',          'ventas',           'fk_creditos_ventas');
CALL fase1b_llave('abonos',           'id_credito',        'creditos',         'fk_abonos_creditos');
CALL fase1b_llave('abonos',           'id_usuario',        'usuarios',         'fk_abonos_usuarios');

-- Compras
CALL fase1b_llave('compras',          'id_proveedor',      'proveedor',        'fk_compras_proveedor');
CALL fase1b_llave('compras',          'id_usuario',        'usuarios',         'fk_compras_usuarios');
CALL fase1b_llave('creditos_compras', 'id_compra',         'compras',          'fk_creditos_compras_compras');
CALL fase1b_llave('creditos_compras', 'idproveedor',       'proveedor',        'fk_creditos_compras_proveedor');
CALL fase1b_llave('creditos_compras', 'id_usuario',        'usuarios',         'fk_creditos_compras_usuarios');
CALL fase1b_llave('abonos_compras',   'id_credito_compra', 'creditos_compras', 'fk_abonos_compras_creditos');
CALL fase1b_llave('abonos_compras',   'id_usuario',        'usuarios',         'fk_abonos_compras_usuarios');
-- (la Fase 1 la pidio pero MySQL la ignoro porque la tabla era MyISAM)
CALL fase1b_llave('abonos_compras',   'id_caja',           'cajas',            'fk_abonos_compras_cajas');

-- Apartados y cotizaciones
CALL fase1b_llave('apartados',        'id_cliente',        'clientes',         'fk_apartados_clientes');
CALL fase1b_llave('apartados',        'id_usuario',        'usuarios',         'fk_apartados_usuarios');
CALL fase1b_llave('detalle_apartado', 'id_apartado',       'apartados',        'fk_detalle_apartado_apartados');
CALL fase1b_llave('detalle_apartado', 'id_usuario',        'usuarios',         'fk_detalle_apartado_usuarios');
CALL fase1b_llave('cotizaciones',     'id_cliente',        'clientes',         'fk_cotizaciones_clientes');

-- Caja, gastos, inventario, productos
CALL fase1b_llave('cajas',            'id_usuario',        'usuarios',         'fk_cajas_usuarios');
CALL fase1b_llave('gastos',           'id_usuario',        'usuarios',         'fk_gastos_usuarios');
CALL fase1b_llave('inventario',       'id_producto',       'productos',        'fk_inventario_productos');
CALL fase1b_llave('inventario',       'id_usuario',        'usuarios',         'fk_inventario_usuarios');
CALL fase1b_llave('productos',        'id_categoria',      'categorias',       'fk_productos_categorias');
CALL fase1b_llave('productos',        'id_medida',         'medidas',          'fk_productos_medidas');

-- ------------------------------------------------------------
-- 3. usuarios -> roles: de CASCADE a RESTRICT
--    (antes, borrar un rol directamente en la base borraba a todos sus usuarios)
-- ------------------------------------------------------------
SET @fase1b_regla = (SELECT delete_rule FROM information_schema.referential_constraints
                      WHERE constraint_schema = DATABASE() AND table_name = 'usuarios'
                        AND constraint_name = 'usuarios_ibfk_1');
SET @fase1b_sql = IF(@fase1b_regla = 'CASCADE',
  'ALTER TABLE usuarios DROP FOREIGN KEY usuarios_ibfk_1',
  'DO 0');
PREPARE s FROM @fase1b_sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @fase1b_sql = IF(@fase1b_regla = 'CASCADE',
  'ALTER TABLE usuarios ADD CONSTRAINT usuarios_ibfk_1 FOREIGN KEY (rol) REFERENCES roles (id) ON DELETE RESTRICT ON UPDATE CASCADE',
  'DO 0');
PREPARE s FROM @fase1b_sql; EXECUTE s; DEALLOCATE PREPARE s;
INSERT INTO fase1b_resultado (paso, resultado) VALUES ('usuarios_ibfk_1', CASE
  WHEN @fase1b_regla = 'CASCADE' THEN 'cambiada de CASCADE a RESTRICT'
  WHEN @fase1b_regla IS NULL THEN 'no existe (sin cambios)'
  ELSE CONCAT('ya era ', @fase1b_regla) END);

-- ------------------------------------------------------------
-- Limpieza y RESULTADO
-- ------------------------------------------------------------
DROP PROCEDURE IF EXISTS fase1b_innodb;
DROP PROCEDURE IF EXISTS fase1b_llave;

SELECT paso, resultado FROM fase1b_resultado ORDER BY orden;
DROP TEMPORARY TABLE IF EXISTS fase1b_resultado;
