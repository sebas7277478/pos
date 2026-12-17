<?php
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

defined('DOC_CLIENTE_DEFECTO') || define('DOC_CLIENTE_DEFECTO', '222222222222');

defined('ROLES_VER_TODO') || define('ROLES_VER_TODO', [1, 2, 4]);

