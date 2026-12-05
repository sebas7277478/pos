<?php
/*
 * Configuración del sistema.
 *
 * NO escribas aquí claves reales: este archivo está en el repositorio (que es público).
 * Los valores reales del servidor van en config/Config.local.php, que NO se sube a git
 * (está en .gitignore). Copia config/Config.local.example.php como Config.local.php y edítalo.
 *
 * Lo que defina Config.local.php tiene prioridad; lo que no defina toma estos valores
 * por defecto (pensados para desarrollo local con XAMPP).
 */
if (is_file(__DIR__ . '/Config.local.php')) {
    require __DIR__ . '/Config.local.php';
}

defined('BASE_URL') || define('BASE_URL', 'http://localhost/pos-master/');
defined('HOST') || define('HOST', 'localhost');
defined('USER') || define('USER', 'root');
defined('PASS') || define('PASS', '');
defined('DBNAME') || define('DBNAME', 'sistema');
defined('CHARSET') || define('CHARSET', '');
defined('TITLE') || define('TITLE', 'Easy Conta');
defined('MONEDA') || define('MONEDA', 'P/ ');
defined('HOST_SMTP') || define('HOST_SMTP', 'smtp.gmail.com');
defined('USER_SMTP') || define('USER_SMTP', 'correo@gmail.com');
defined('CLAVE_SMTP') || define('CLAVE_SMTP', '');
defined('PUERTO_SMTP') || define('PUERTO_SMTP', 465);
defined('NOMBRE_IMPRESORA') || define('NOMBRE_IMPRESORA', 'XP-80C');
