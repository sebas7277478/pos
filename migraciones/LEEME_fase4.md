# Fase 4 - Cliente "Consumidor final" (DIAN) y correo por variables de entorno

## Cómo instalarlo (en este orden)
1. **Respaldo**: `mysqldump -u root -p sistema > respaldo_antes_fase4.sql`
2. Ejecuta `migracion_fase4.sql` (phpMyAdmin > Importar, o `mysql -u root -p sistema < migracion_fase4.sql`).
   Lee el **paso 2** del archivo: si tu cliente con id 1 era el "cliente general", descomenta ese paso.
3. Sube el código nuevo.
4. Define las variables de correo (ver abajo) y **quita** `USER_SMTP` / `CLAVE_SMTP` de `config/Config.local.php`
   (si siguen ahí, ganan sobre las variables de entorno).
5. Prueba: vende sin elegir cliente; en Ventas > historial debe aparecer **CONSUMIDOR FINAL**.

## Qué cambia para los usuarios
| Antes | Ahora |
|---|---|
| Sin elegir cliente, la venta iba al cliente con **id 1**, fuera quien fuera | Va al cliente **CONSUMIDOR FINAL** (NIT 222222222222, el que fija la DIAN) |
| "Crédito" bloqueado solo en la pantalla (id 1) | Bloqueado también en el servidor: **a crédito siempre hace falta un cliente real**, y no se puede con el Consumidor final |
| Editar el nombre del buscador dejaba el id del cliente anterior | Al editar o borrar el texto se descarta el cliente elegido |
| El Consumidor final se podía dar de baja o cambiarle el documento | Ya no (en ese caso la siguiente venta crearía otro) |

## Correo (SMTP) por variables de entorno
La clave del correo ya no se escribe en ningún archivo. Variables (todas opcionales salvo la clave y el usuario):

| Variable | Qué es | Por defecto |
|---|---|---|
| `POS_SMTP_HOST` | Servidor SMTP | `smtp.gmail.com` |
| `POS_SMTP_USER` | Cuenta que envía | `correo@gmail.com` |
| `POS_SMTP_PASS` | **Contraseña de aplicación** de Gmail (no la clave de la cuenta) | vacío (no se puede enviar) |
| `POS_SMTP_PORT` | Puerto (465 = SSL implícito) | `465` |

Cómo definirlas, según el servidor:
- **Apache (XAMPP/Linux)**, en el `VirtualHost` o `httpd.conf` (**no** en el `.htaccess` del repositorio, que es público):
  `SetEnv POS_SMTP_USER tu-correo@gmail.com` y `SetEnv POS_SMTP_PASS la-contraseña-de-aplicacion`. Reinicia Apache.
- **PHP-FPM**, en el pool: `env[POS_SMTP_PASS] = la-contraseña-de-aplicacion`. Reinicia php-fpm.
- **Windows (IIS/servicio)**: `setx POS_SMTP_PASS "la-contraseña" /M` y reinicia el servicio.

Si el correo no se envía: revisa que la variable llegue a PHP con `<?php var_dump(getenv('POS_SMTP_USER')); ?>`
en un archivo temporal (bórralo después).
