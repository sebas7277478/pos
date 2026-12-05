# Seguridad: configuración, archivos sensibles y acceso por URL

## Qué cambió en el repositorio
| Archivo | Cambio |
|---|---|
| `config/Config.php` | Ya no lleva valores reales: carga `config/Config.local.php` si existe y usa valores por defecto para lo que falte |
| `config/Config.local.example.php` | Plantilla para crear `Config.local.php` (el que sí lleva las claves) |
| `.gitignore` | `config/Config.local.php` y los respaldos `.sql` de la raíz nunca se suben |
| `.htaccess` | Bloquea por URL: `.sql`, `.md`, `.git/`, `composer.*`, y las carpetas `config/`, `controllers/`, `models/`, `views/`, `vendor/`, `migraciones/` |
| `test_carga.php` | Eliminado (se conectaba como root e insertaba datos masivos; cualquiera con la URL podía ejecutarlo) |
| `sistema (2).sql` | Eliminado (tenía datos personales: nombre, correo, teléfono y hash de la contraseña del administrador) |
| `migraciones/estructura.sql` | Estructura limpia para instalaciones nuevas (con Fase 1 y 1b), sin usuarios ni datos personales |

## Pasos en el servidor (en este orden)

### 1. Pasar las claves a `Config.local.php` ANTES de actualizar el código
1. En el servidor, copia `config/Config.local.example.php` como `config/Config.local.php`.
2. Pon en `Config.local.php` los valores reales que hoy tiene tu `config/Config.php`
   (BASE_URL, usuario y clave de la base, correo SMTP, impresora).
3. Actualiza el código:
   - **Si el servidor usa git:** si `git pull` dice que `config/Config.php` tiene cambios locales,
     ejecuta `git checkout config/Config.php` (tus valores ya están en `Config.local.php`) y repite el `git pull`.
   - **Si copias los archivos a mano:** copia todo; `Config.local.php` no se pisa porque no está en el repositorio.
4. Abre el sistema e inicia sesión para comprobar que conecta.

### 2. Borrar `test_carga.php` del servidor
Con `git pull` se borra solo. Si copias archivos a mano, bórralo tú. Mientras exista, el `.htaccess` nuevo lo bloquea.

### 3. Usuario de base de datos propio (no `root`)
En phpMyAdmin > SQL (cambia la clave):
```sql
CREATE USER 'pos_app'@'localhost' IDENTIFIED BY 'una-clave-larga-y-unica';
GRANT SELECT, INSERT, UPDATE, DELETE ON sistema.* TO 'pos_app'@'localhost';
FLUSH PRIVILEGES;
```
Pon ese usuario y esa clave en `Config.local.php` (`USER` y `PASS`). Las migraciones se siguen ejecutando
con `root` (necesitan permisos para cambiar tablas).

Si es XAMPP, ponle también contraseña a `root` (por defecto no tiene).

### 4. Correo (SMTP)
Con Gmail, usa una **contraseña de aplicación** (Cuenta de Google > Seguridad > Contraseñas de aplicaciones),
nunca la clave de la cuenta. Va en `CLAVE_SMTP` de `Config.local.php`.

### 5. Comprobar el bloqueo por URL
Abre en el navegador (cambia el dominio por el tuyo); todas deben dar **403 Prohibido**:
- `http://TU-SERVIDOR/pos-master/migraciones/estructura.sql`
- `http://TU-SERVIDOR/pos-master/config/Config.php`
- `http://TU-SERVIDOR/pos-master/.git/config`
- `http://TU-SERVIDOR/pos-master/composer.json`

Si alguna abre o se descarga, Apache no está leyendo el `.htaccess`: en `httpd.conf` la carpeta del sistema
debe tener `AllowOverride All` (en XAMPP ya viene así). Si el sistema no carga después del cambio
(error 500), revisa que `mod_rewrite` esté activo (ya lo usaba antes).

## Datos personales en el historial de git
`sistema (2).sql` se borró del código actual, pero **sigue en el historial público del repositorio**:
cualquiera puede ver versiones anteriores. Contenía nombre, correo, teléfono y el hash de la contraseña
del administrador.
- **Cambia la contraseña** de ese usuario en el sistema (el hash publicado se puede atacar por fuerza bruta).
- Para quitarlo del historial hay que reescribirlo (y luego forzar el `push`), o hacer el repositorio privado.
  Las dos cosas se deciden aparte.

`config/Config.php` nunca tuvo claves reales en el repositorio (solo valores de ejemplo), así que por ese
archivo no hay nada que limpiar del historial.

## Instalación nueva desde cero
```
mysql -u root -p -e "CREATE DATABASE sistema CHARACTER SET utf8mb4"
mysql -u root -p sistema < migraciones/estructura.sql
```
`estructura.sql` ya incluye las Fases 1 y 1b (no hay que correr esas migraciones). No trae usuarios.
Para crear el primer administrador, genera el hash de su contraseña:
```
php -r "echo password_hash('TU-CONTRASEÑA', PASSWORD_DEFAULT), PHP_EOL;"
```
y en phpMyAdmin > SQL (pega el hash generado):
```sql
INSERT INTO usuarios (nombre, apellido, correo, telefono, direccion, clave, rol, estado)
VALUES ('Admin', 'Sistema', 'admin@tu-negocio.com', '0000000', 'N/A', 'PEGA-AQUI-EL-HASH', 1, 1);
```
Luego edita los datos del negocio en el sistema (Administración > Datos de la empresa).
