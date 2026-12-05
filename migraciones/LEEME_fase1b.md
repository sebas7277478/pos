# Fase 1b - Inyección SQL, tablas InnoDB y llaves foráneas

## Qué contiene
| Archivo | Para qué |
|---|---|
| `migracion_fase1b.sql` | Convierte 3 tablas a InnoDB y agrega 25 llaves foráneas (se puede repetir sin daño) |
| Código (`models/`, `controllers/Compras.php`, `config/app/Query.php`) | Consultas parametrizadas en todo el sistema y arreglo de la serie de compras |

## Cómo instalarlo (en este orden)
1. **Respaldo**: `mysqldump -u root -p sistema > respaldo_antes_fase1b.sql`
2. **Fuera de horario y con las cajas cerradas**: convertir `venta_detalle` a InnoDB copia la tabla completa y la bloquea mientras tanto (con muchas ventas puede tardar unos minutos).
3. Ejecuta `migracion_fase1b.sql` (phpMyAdmin > Importar, o `mysql -u root -p sistema < migracion_fase1b.sql`).
4. Revisa la tabla **RESULTADO** que aparece al final (ver abajo).
5. Sube el código nuevo y haz una venta, una compra, un abono y un cierre de prueba.

El código nuevo funciona igual antes o después de la migración: el orden no importa, pero conviene migrar primero.

## Cómo leer el RESULTADO
| Resultado | Qué significa |
|---|---|
| `convertida (antes MyISAM)` / `creada` | Listo |
| `ya era InnoDB` / `ya existia` | Ya estaba hecho (por ejemplo, si se ejecutó dos veces) |
| `OMITIDA: N filas de tabla.columna apuntan a ... inexistente` | Hay datos viejos que apuntan a un registro que no existe. Esa llave no se creó; las demás sí |

Para ver las filas de una llave omitida (ejemplo con `inventario.id_producto` → `productos`):
```sql
SELECT i.* FROM inventario i
LEFT JOIN productos p ON p.id = i.id_producto
WHERE p.id IS NULL;
```
Cambia tabla, columna y tabla de referencia según el mensaje. Después de corregir o eliminar esas filas
(con respaldo), vuelve a ejecutar el script: solo crea lo que falta.

## Por qué era importante
| Problema | Efecto | Arreglo |
|---|---|---|
| `venta_detalle`, `creditos_compras` y `abonos_compras` estaban en **MyISAM** | Sin transacciones: si una venta o compra fallaba a mitad, el detalle/crédito quedaba guardado aunque la venta se deshiciera; los bloqueos de la Fase 1 no cubrían esas tablas; la llave `fk_abonos_compras_cajas` de la Fase 1 nunca se creó (MySQL la ignoró en silencio) | `ENGINE = InnoDB` |
| Sin llaves foráneas | Se podían guardar ventas, abonos o movimientos que apuntan a registros inexistentes | 25 llaves `ON DELETE RESTRICT` |
| `usuarios → roles` con `ON DELETE CASCADE` | Borrar un rol directamente en la base borraba a todos sus usuarios | `RESTRICT` |
| Login con el correo dentro del SQL | **Inyección SQL en el inicio de sesión** | Consultas con parámetros (`?`) en todos los modelos |
| Serie de compra con letras (`F-001`) | Error 500, la compra no se guardaba | Numérica: se rellena a 8 dígitos como antes; con letras: se guarda tal cual |

Las llaves usan `ON DELETE RESTRICT`. El sistema nunca borra registros (solo cambia su `estado`), así que
el uso normal no cambia: solo se impide que la base quede inconsistente.

## Cómo se probó
MariaDB 10.11 + PHP 8.3 con el esquema del repo, migraciones de Fase 1 y 1b:
- Migración con 88 mil huérfanos (omite solo esa llave), repetida (no cambia nada) y tras limpiar (crea la que faltaba).
- Con las 32 llaves activas: venta contado y crédito, abono global, abono mayor a la deuda, anulación de venta a crédito,
  compra contado y crédito, abono a proveedor, apartado y entrega, cotización, gasto, ajuste de inventario, cierre de caja.
- Venta con un producto inexistente: se rechaza y no deja detalle suelto (antes, con MyISAM, sí lo dejaba).
- Login con inyección (`' OR '1'='1`, `UNION SELECT`, comentario `--`): rechazado.

No se probó sobre MySQL 9.1. El script usa procedimientos almacenados (`DELIMITER $$`), que phpMyAdmin y la consola
`mysql` admiten; si alguna herramienta no los acepta, ejecútalo desde la consola.
