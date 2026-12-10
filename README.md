# Easy Conta POS

Sistema web de **punto de venta e inventario** para pequeños negocios, hecho en PHP y MySQL con una arquitectura MVC propia (sin framework). Cubre el ciclo completo de un comercio: ventas, caja, compras, créditos, cotizaciones, apartados e inventario, con impresión de tickets térmicos, reportes en PDF/Excel y control de acceso por roles.

Está pensado para Colombia: zona horaria `America/Bogota` y venta a **Consumidor final** con el documento que fija la DIAN.

## Funcionalidades

**Ventas**
- Pantalla de venta rápida con carrito, búsqueda por código o nombre y cálculo de cambio.
- Atajos de teclado: `F2` completar venta, `F8` ir al campo "paga con", `F9` buscar cliente; botones de pago rápido.
- Ventas de contado o a crédito (el crédito exige un cliente real), anulación con reversión de stock y de caja.
- Ticket en impresora térmica ESC/POS, factura en PDF y envío del comprobante por correo.

**Caja y finanzas**
- Apertura y cierre de caja por cajero, gastos y arqueo; cada movimiento queda ligado a su caja.
- Créditos de clientes con abonos (individuales y globales) y créditos con proveedores.
- Ganancias diarias y mensuales y panel con gráficos y productos más vendidos.

**Inventario y compras**
- Productos con código de barras, foto, fecha de vencimiento opcional y stock mínimo.
- Kardex, movimientos y ajustes de inventario; alertas de stock mínimo.
- Compras con anulación y abonos a proveedores; categorías, unidades de medida, clientes y proveedores con baja lógica (inactivos y restauración).

**Otros documentos**
- Cotizaciones y apartados (separado de mercancía con abonos y entrega).

**Administración**
- Usuarios, roles y 16 permisos configurables por módulo.
- Registro de accesos (inicios de sesión, fallos, recuperaciones de clave).
- Datos del negocio y mensaje del ticket editables desde el sistema.
- Reportes en PDF (Dompdf) y Excel (PhpSpreadsheet), y generación de códigos de barras.

## Tecnologías

| Capa | Tecnología |
|---|---|
| Backend | PHP 7.3+ (probado en 8.3), PDO, MVC propio con front controller (`index.php`) y URLs amigables |
| Base de datos | MySQL / MariaDB (InnoDB, llaves foráneas) |
| Frontend | jQuery, Bootstrap 5, DataTables (paginación en el servidor), SweetAlert2, Chart.js |
| Librerías PHP | Dompdf, PhpSpreadsheet, escpos-php, PHPMailer, picqer/php-barcode-generator |

Las dependencias de Composer están incluidas en `vendor/`, así que no hace falta ejecutar `composer install`.

## Estructura

```
index.php            Punto de entrada: ruteo, sesión, CSRF y control de métodos HTTP
config/              Configuración, helpers y clases base (Query, Controller, Views, Conexión)
controllers/         Un controlador por módulo (Ventas, Cajas, Productos, ...)
models/              Acceso a datos con consultas parametrizadas
views/               Plantillas por módulo
assets/js/modulos/   JavaScript de cada pantalla
migraciones/         Base de datos final (sistema.sql), migraciones SQL y notas de cada fase
```

Las rutas siguen el patrón `/controlador/método/parámetros`, por ejemplo `/ventas/registrarVenta` o `/productos/editar/15`.

## Seguridad y consistencia de datos

El proyecto pasó por varias fases de endurecimiento, documentadas en [`migraciones/`](migraciones):

- **Consultas parametrizadas** en todos los modelos (se corrigió una inyección SQL en el login).
- **CSRF** en todas las peticiones POST, métodos que solo aceptan POST y respuestas JSON uniformes ante sesión caducada.
- **Login** con mensajes que no revelan si el correo existe, bloqueo temporal tras intentos fallidos y recuperación de clave con token aleatorio de un solo uso que vence en 30 minutos (se guarda su hash, no el token).
- **Sesión** con cookie `HttpOnly`, `SameSite` y `Secure` bajo HTTPS; subida de imágenes validada por tipo real y tamaño.
- **Stock y caja consistentes**: actualizaciones atómicas de inventario, transacciones con filas bloqueadas, anulaciones idempotentes y cierres de caja que no se alteran con movimientos posteriores.
- **InnoDB y llaves foráneas** en todas las tablas; claves y credenciales fuera del repositorio; `.htaccess` que bloquea por URL el código, los `.sql` y los directorios ocultos.

## Instalación

**Requisitos:** Apache con `mod_rewrite` y `AllowOverride All`, PHP 7.3 o superior con las extensiones `pdo_mysql`, `gd`, `mbstring`, `zip` y `xml`, y MySQL o MariaDB.

1. Copia el proyecto en la carpeta web del servidor, por ejemplo `htdocs/pos-master`.
2. Importa la base de datos final. El script crea la base `sistema` y trae las tablas, los permisos, los roles, los datos genéricos del negocio y el cliente Consumidor final; se puede repetir sin borrar datos:

   ```bash
   mysql -u root -p < migraciones/sistema.sql
   ```

   También puedes importarlo desde phpMyAdmin.

3. Crea tu configuración local (este archivo no se sube a git):

   ```bash
   cp config/Config.local.example.php config/Config.local.php
   ```

   Edita `BASE_URL`, las credenciales de la base de datos y `NOMBRE_IMPRESORA` (nombre de la impresora térmica compartida en Windows).

4. Crea el primer administrador. Genera el hash de la contraseña y úsalo en el `INSERT`:

   ```bash
   php -r "echo password_hash('TU-CONTRASEÑA', PASSWORD_DEFAULT), PHP_EOL;"
   ```

   ```sql
   INSERT INTO usuarios (nombre, apellido, correo, telefono, direccion, clave, rol, estado)
   VALUES ('Admin', 'Sistema', 'admin@tu-negocio.com', '0000000', 'N/A', 'PEGA-AQUI-EL-HASH', 1, 1);
   ```

5. (Opcional) Para la recuperación de clave y el envío de comprobantes, define las variables de entorno `POS_SMTP_HOST`, `POS_SMTP_USER`, `POS_SMTP_PASS` (contraseña de aplicación de Gmail) y `POS_SMTP_PORT`. Los detalles están en [`migraciones/LEEME_fase4.md`](migraciones/LEEME_fase4.md).

6. Abre `http://localhost/pos-master/` e inicia sesión.

Para actualizar una instalación existente, ejecuta las migraciones en orden (`fase1`, `fase1b`, `fase3`, `fase4`) siguiendo el `LEEME` de cada una; todas son repetibles sin daño.

## Notas

- Los reportes PDF necesitan la extensión GD activa en `php.ini`.
- La impresión directa de tickets usa `WindowsPrintConnector`, por lo que está pensada para un servidor Windows con la impresora compartida.
- Si antes usaste otra versión, limpia el `localStorage` del navegador para vaciar carritos antiguos.

## Créditos

La interfaz usa la plantilla [Rocker Admin](https://codervent.com) de codervent, DataTables, Bootstrap, jQuery y Chart.js, además de las librerías de PHP listadas arriba, cada una bajo su propia licencia.
