<?php
/*
 * Configuración del sistema.
 *
 * NO escribas aquí claves reales: este archivo está en el repositorio (que es público).
 * Los valores reales del servidor van en config/Config.local.php, que NO se sube a git
 * (está en .gitignore). Copia config/Config.local.example.php como Config.local.php y edítalo.
 *
 * Orden de prioridad de cada valor:
 *   1. Config.local.php
 *   2. Variable de entorno del servidor (solo el correo/SMTP, ver abajo)
 *   3. El valor por defecto de este archivo (pensado para desarrollo local con XAMPP)
 *
 * Correo (SMTP): la clave NO debe escribirse en ningún archivo, va en variables de entorno:
 *   POS_SMTP_HOST, POS_SMTP_USER, POS_SMTP_PASS, POS_SMTP_PORT
 * (si Config.local.php todavía define USER_SMTP / CLAVE_SMTP, esas líneas ganan: quítalas).
 * Cómo definirlas: ver migraciones/LEEME_fase4.md.
 */
/**
 * Valor de una variable de entorno del servidor, o $defecto si no existe o está vacía.
 * Se mira getenv() y también $_SERVER/$_ENV, porque según cómo corra PHP (módulo de Apache,
 * PHP-FPM, IIS) las variables llegan por uno u otro.
 */
if (!function_exists('variable_entorno')) {
    function variable_entorno($nombre, $defecto = '')
    {
        $valor = getenv($nombre);
        if ($valor === false) {
            $valor = isset($_SERVER[$nombre]) ? $_SERVER[$nombre] : (isset($_ENV[$nombre]) ? $_ENV[$nombre] : false);
        }
        return ($valor === false || $valor === '') ? $defecto : $valor;
    }
}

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
defined('HOST_SMTP') || define('HOST_SMTP', variable_entorno('POS_SMTP_HOST', 'smtp.gmail.com'));
defined('USER_SMTP') || define('USER_SMTP', variable_entorno('POS_SMTP_USER', 'correo@gmail.com'));
defined('CLAVE_SMTP') || define('CLAVE_SMTP', variable_entorno('POS_SMTP_PASS', ''));
defined('PUERTO_SMTP') || define('PUERTO_SMTP', (int) variable_entorno('POS_SMTP_PORT', 465));
defined('NOMBRE_IMPRESORA') || define('NOMBRE_IMPRESORA', 'XP-80C');

// Número de documento del "Consumidor final" que fija la DIAN (doce 2). Las ventas sin cliente
// elegido se registran a este cliente; no se puede vender a crédito con él.
defined('DOC_CLIENTE_DEFECTO') || define('DOC_CLIENTE_DEFECTO', '222222222222');
