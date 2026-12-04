# Fase 1 sobre la rama `master` - cierres de caja e inventario

> **No uses el zip anterior** (`pos_fase1.zip`): estaba hecho sobre la rama `main`, que es un codigo mas viejo.
> Este paquete esta hecho sobre `master` y probado contra tu esquema real (`sistema (1).sql`).

## Que contiene
| Archivo | Para que |
|---|---|
| `migracion_fase1.sql` | Cambios en la base de datos (se ejecuta una vez; se puede repetir sin dano) |
| `archivos/` | Los 17 archivos PHP modificados/nuevos, con su ruta (copiar sobre tu proyecto) |
| `fase1_master.patch` | Lo mismo como parche (`git apply fase1_master.patch`), aplica limpio sobre `master` |

## Como instalarlo (en este orden)
1. **Respaldo**: `mysqldump -u root -p sistema > respaldo_antes_fase1.sql` y copia de la carpeta del proyecto.
2. **Cierra las cajas / sin ventas en curso** (idealmente fuera de horario).
3. Ejecuta `migracion_fase1.sql` (phpMyAdmin > Importar, o `mysql -u root -p sistema < migracion_fase1.sql`).
   Mira los resultados de "REVISION PREVIA": la primera consulta debe salir **vacia**.
4. Copia el contenido de `archivos/` sobre el proyecto (o aplica el parche).
5. Cada cajero abre su caja y haz una venta, un abono, un gasto y un cierre de prueba.
6. **Borra `test_carga.php` del servidor** (ver "Avisos").

Rollback: restaurar el respaldo de la base y de la carpeta. El codigo viejo sigue funcionando con la base migrada
(las columnas nuevas solo se ignoran), asi que si solo quieres volver el codigo basta con restaurar la carpeta.

## Por que descuadraba (causas encontradas y arregladas)
| Problema | Efecto | Arreglo |
|---|---|---|
| Stock se leia y se reescribia (`cantidad = valor calculado en PHP`) | Dos ventas o un ajuste a la vez pisaban unidades | `UPDATE ... SET cantidad = cantidad - ? WHERE cantidad >= ?` (atomico) |
| Anular una venta/compra dos veces (doble clic, dos pantallas) | Stock se devolvia 2 veces | La anulacion solo procede si sigue activa (`WHERE estado = 1`) |
| La caja se calculaba con una bandera `apertura` + usuario | Un cobro entraba en la caja del vendedor, no de quien cobro; al cerrar se reescribian fechas; dinero de cajas cerradas cambiaba | Cada movimiento guarda `id_caja`; los totales se calculan por caja |
| Entregar un apartado despues del cierre | Modificaba el abono de una caja ya cerrada | El saldo se cobra como movimiento nuevo en la caja actual |
| Anular una venta CONTADO de una caja cerrada | Caja cerrada no cuadraba nunca | Sale como gasto "DEVOLUCION VENTA N°" de la caja actual |
| Anular venta a credito borraba los abonos | Dinero recibido desaparecia de su caja | Los abonos se conservan; lo devuelto sale como gasto de la caja actual |
| Dos clics en "Cerrar caja" / "Abrir caja" | Cierres dobles / dos cajas abiertas | Fila de caja bloqueada dentro de transaccion |
| Serie = MAX(id)+1 calculada antes de guardar | Series repetidas con ventas simultaneas | Serie = id de la venta con 8 digitos |
| Impresora falla despues de guardar | El cajero veia error 500, el carrito no se limpiaba y volvia a vender | La venta se guarda primero; si falla el ticket solo se avisa |
| Abonos/pagos sin validar | Se podia abonar mas de lo debido o sin caja abierta | Se valida deuda y caja con el credito bloqueado |
| Kardex / movimientos filtrados por usuario | Cada cajero veia solo "su" parte del inventario | Muestra todos los movimientos |
| `creditos_compras.monto` era INT | Se perdian los centavos de la deuda a proveedores | `DECIMAL(10,2)` (en la migracion) |

Todas las operaciones de dinero/stock (venta, anulacion, compra, abonos, apartados, ajustes, gastos, cierre)
corren en **una transaccion**: o se guarda todo o no se guarda nada. Se usa `READ COMMITTED` y bloqueos en
orden fijo, con reintento automatico si MySQL detecta un deadlock.

## Cambios visibles para el usuario (confirma que te parecen bien)
1. **Todo movimiento de dinero exige caja abierta** (venta, compra, gasto, abono, abono global, apartado y su entrega).
2. **Anular una venta de una caja ya cerrada** pide que quien anula tenga caja abierta: la devolucion queda como gasto suyo.
3. **Anular una compra**: solo si sigue en una caja abierta (CONTADO) o sin pagos (CREDITO), y solo si la mercancia no se ha vendido ya.
   Antes se anulaba "a la fuerza" dejando el stock inventado en 0.
4. **Cantidades enteras** (la columna `productos.cantidad` es INT). Ajustes de inventario: +5 / -3.
5. **Abono mayor a la deuda se rechaza** (individual y global).
6. `cajas.monto_final` sigue guardando el **saldo** (como ya hacia `master`). El PDF historico ahora calcula los ingresos
   como `saldo + egresos - monto inicial` (antes mostraba el saldo tambien en "Ingresos").
7. La lista de movimientos de inventario sin filtro de mes muestra los **5000 mas recientes** (con 113 mil movimientos el navegador se traba).
8. Las ventas guardan `ventas.productos = '[]'` explicito (con tu configuracion de MySQL actual da igual, pero evita fallar en modo estricto).

## Avisos importantes (fuera del alcance de la Fase 1, pero conviene hacerlo ya)
- **`test_carga.php` esta en la raiz del proyecto** y se conecta como `root` sin clave e inserta/borra datos masivos: cualquiera que conozca la URL puede ejecutarlo. Eliminalo del servidor.
- `config/Config.php` esta en el repositorio publico con usuario `root`, la clave de la base y la clave SMTP: cambia ambas y saca el archivo del repo (`.gitignore` + `Config.example.php`).
- `sistema (2).sql` tambien esta en el repo publico (estructura y datos).
- Hay consultas con variables dentro del SQL (inyeccion SQL) en otros modulos que no toque: Clientes, Proveedor, Productos, Usuarios, Roles, Categorias, Medidas, Admin, Cotizaciones. Se corrigen en una Fase 1b.
- Las cajas **ya cerradas** antes de la migracion no se recalculan: sus totales quedan como estaban guardados. Si alguna cerro con un descuadre, ese descuadre no se arregla solo.
- `Ventas::migrarGananciasAntiguas()` llama a un metodo (`guardarDetalleVenta`) que no existe; no se usa en el flujo normal.

## Como se probo
MariaDB 10.11 + PHP 8.3 con tu esquema real, 8 cajeros simultaneos. 115 comprobaciones (3 grupos) que pasaron repetidas
varias veces, tambien en modo SQL estricto: ventas paralelas, sobreventa, anulaciones simultaneas, abonos y gastos simultaneos, cierre mientras se vende,
migracion con datos heredados, y un invariante final (stock = 100 + kardex; saldo de cada caja = recalculo independiente).
**No se pudo probar sobre MySQL 9.1**: el script de migracion usa solo sintaxis estandar y cada ALTER esta separado;
si algun paso falla, vuelve a ejecutar el script completo (es repetible) y dime cual fue.
La impresion directa (Windows/smbclient) tampoco se pudo probar aqui: se simulo la falla de impresora.
