<?php
/*
 * Copia este archivo como config/Config.local.php y pon los valores reales del servidor.
 * Config.local.php NO se sube a git (está en .gitignore): aquí sí van las claves.
 * Solo hace falta definir lo que cambia respecto a config/Config.php.
 */
define('BASE_URL', 'http://localhost/pos-master/');

// Base de datos: usa un usuario propio del sistema, no root (ver migraciones/LEEME_seguridad.md)
define('HOST', 'localhost');
define('USER', 'pos_app');
define('PASS', 'una-clave-larga-y-unica');
define('DBNAME', 'sistema');

// Correo (Gmail: usar una "contraseña de aplicación", no la clave de la cuenta)
define('USER_SMTP', 'tu-correo@gmail.com');
define('CLAVE_SMTP', 'contraseña-de-aplicacion');

define('NOMBRE_IMPRESORA', 'XP-80C');
