-- ============================================================
-- DIAGNOSTICO DEL PANEL - los dos numeritos de Admin > Tablero
-- Solo LEE datos (SELECT): no modifica nada. Ejecutalo en phpMyAdmin > SQL.
--
--   Icono $ (verde)    = valor del INVENTARIO a precio de compra (productos activos)
--   Icono tarjeta (rojo) = creditos POR COBRAR a clientes (saldo pendiente)
-- ============================================================

-- 1) Lo que muestra el panel, con centavos (el panel lo redondea a pesos enteros)
SELECT ROUND(SUM(precio_compra * cantidad), 2) AS inventario_a_costo
  FROM productos WHERE estado = 1;

SELECT ROUND(SUM(c.monto - COALESCE(a.total, 0)), 2) AS creditos_por_cobrar
  FROM creditos c
  LEFT JOIN (SELECT id_credito, SUM(abono) AS total FROM abonos GROUP BY id_credito) a ON a.id_credito = c.id
 WHERE c.estado = 1;

-- 2) Inconsistencias de CREDITOS: todas las consultas siguientes deben devolver 0 filas
-- 2a) credito pendiente de una venta que esta anulada (inflaria el numero)
SELECT c.id AS credito, c.id_venta, c.monto FROM creditos c
  JOIN ventas v ON v.id = c.id_venta WHERE c.estado = 1 AND v.estado = 0;
-- 2b) credito pendiente que ya esta totalmente pagado (deberia estar COMPLETADO)
SELECT c.id AS credito, c.monto, COALESCE(a.total, 0) AS abonado FROM creditos c
  LEFT JOIN (SELECT id_credito, SUM(abono) AS total FROM abonos GROUP BY id_credito) a ON a.id_credito = c.id
 WHERE c.estado = 1 AND c.monto - COALESCE(a.total, 0) < 0.01;
-- 2c) credito COMPLETADO que todavia debe plata (el numero lo ignoraria)
SELECT c.id AS credito, c.monto, COALESCE(a.total, 0) AS abonado FROM creditos c
  LEFT JOIN (SELECT id_credito, SUM(abono) AS total FROM abonos GROUP BY id_credito) a ON a.id_credito = c.id
 WHERE c.estado = 0 AND c.monto - COALESCE(a.total, 0) >= 0.01;
-- 2d) abonos que suman mas que el credito
SELECT c.id AS credito, c.monto, SUM(a.abono) AS abonado FROM creditos c
  JOIN abonos a ON a.id_credito = c.id GROUP BY c.id, c.monto HAVING SUM(a.abono) > c.monto + 0.005;
-- 2e) credito ANULADO cuya venta sigue activa (el credito se ocultaria del numero)
SELECT c.id AS credito, c.id_venta FROM creditos c
  JOIN ventas v ON v.id = c.id_venta WHERE c.estado = 2 AND v.estado = 1;
-- 2f) venta a CREDITO activa que no tiene fila en creditos (la deuda no se cuenta)
SELECT v.id AS venta, v.total, v.descuento FROM ventas v
  LEFT JOIN creditos c ON c.id_venta = v.id WHERE v.metodo = 'CREDITO' AND v.estado = 1 AND c.id IS NULL;

-- 3) Calidad de datos del INVENTARIO
-- 3a) productos activos con stock y precio de compra en 0 (el inventario saldria de MENOS)
SELECT id, codigo, descripcion, cantidad FROM productos WHERE estado = 1 AND cantidad > 0 AND precio_compra <= 0;
-- 3b) stock negativo (no deberia existir)
SELECT id, codigo, descripcion, cantidad FROM productos WHERE cantidad < 0;
-- 3c) lo que NO entra en el numero: mercancia en productos dados de baja
SELECT COUNT(*) AS productos_inactivos_con_stock, ROUND(SUM(precio_compra * cantidad), 2) AS valor_a_costo
  FROM productos WHERE estado = 0 AND cantidad > 0;
