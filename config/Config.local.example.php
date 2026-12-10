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

// Correo (SMTP): NO se configura aquí. La clave va en variables de entorno del servidor
// (POS_SMTP_HOST, POS_SMTP_USER, POS_SMTP_PASS, POS_SMTP_PORT). Ver migraciones/LEEME_fase4.md.
// Si defines USER_SMTP / CLAVE_SMTP en este archivo, ganan sobre las variables de entorno.

define('NOMBRE_IMPRESORA', 'XP-80C');
