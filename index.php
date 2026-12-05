<?php
date_default_timezone_set('America/Bogota');
require_once 'config/Config.php';
require_once 'config/Helpers.php';
$ruta = (!empty($_GET['url'])) ? $_GET['url'] : 'principal/index';
$array = explode('/', $ruta);
$controller = ucfirst($array[0]);
$metodo = 'index';
$parametro = '';
if (!empty($array[1])) {
    if ($array[1] != '') {
        $metodo = $array[1];
    }
}
if (!empty($array[2])) {
    if ($array[2] != '') {
        for ($i=2; $i < count($array); $i++) {
            $parametro .= $array[$i] . ',';
        }
        $parametro = trim($parametro, ',');
    }
}

// ---------------------------------------------------------------------------
// Seguridad común a todas las peticiones: sesión, token CSRF y método HTTP.
// ---------------------------------------------------------------------------
function responderJsonYSalir($codigo, $datos)
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos);
    exit;
}

$esAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
$esPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

// Cookie de sesión: no legible desde JavaScript, no se envía desde otros sitios y,
// con HTTPS, solo viaja cifrada. use_strict_mode rechaza ids de sesión inventados.
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
$esHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
if ($esHttps) {
    ini_set('session.cookie_secure', '1');
}

session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
define('CSRF_TOKEN', $_SESSION['csrf_token']);
$haySesion = !empty($_SESSION['id_usuario']);
// Se cierra aquí; cada controlador la vuelve a abrir con session_start() como siempre.
session_write_close();

// Acciones que modifican datos: solo se aceptan por POST (un enlace, el historial
// o la precarga del navegador no pueden anular una venta ni cerrar una caja).
$soloPost = array(
    'Admin' => array('modificar', 'limpiraDatos'),
    'Apartados' => array('registrarApartado', 'procesarEntrega'),
    'Cajas' => array('abrirCaja', 'registraGasto', 'cerrarCaja'),
    'Categorias' => array('registrar', 'eliminar', 'restaurar'),
    'Clientes' => array('registrar', 'eliminar', 'restaurar'),
    'Compras' => array('registrarCompra', 'anular', 'registrarAbonoCompras'),
    'Cotizaciones' => array('registrarCotizacion'),
    'Creditos' => array('registrarAbono', 'abonarGlobalmente'),
    'Inventarios' => array('procesarAjuste'),
    'Medidas' => array('registrar', 'eliminar', 'restaurar'),
    'Principal' => array('validar', 'enviarCorreo', 'cambiarClave'),
    'Productos' => array('registrar', 'eliminar', 'restaurar'),
    'Proveedor' => array('registrar', 'eliminar', 'restaurar'),
    'Roles' => array('registrar', 'eliminar'),
    'Usuarios' => array('registrar', 'eliminar', 'restaurar', 'modificarDatos'),
    'Ventas' => array('registrarVenta', 'anular', 'enviarCorreo', 'migrarGananciasAntiguas'),
);
// PHP no distingue mayúsculas en nombres de clase/método (y Windows tampoco en archivos):
// se compara en minúsculas para que 'ventas/ANULAR' no se salte la regla.
$ctrlMin = strtolower($controller);
$metodoMin = strtolower($metodo);
$requierePost = false;
foreach ($soloPost as $c => $metodos) {
    if (strtolower($c) === $ctrlMin && in_array($metodoMin, array_map('strtolower', $metodos), true)) {
        $requierePost = true;
    }
}
if ($requierePost && !$esPost) {
    responderJsonYSalir(405, array('msg' => 'OPERACIÓN NO PERMITIDA', 'type' => 'error'));
}

// Sesión expirada en una petición AJAX: responder JSON (no redirigir a una página HTML).
if (($esAjax || $esPost) && $ctrlMin !== 'principal' && !$haySesion) {
    responderJsonYSalir(401, array(
        'msg' => 'Su sesión expiró. Inicie sesión de nuevo.',
        'type' => 'warning',
        'sesion' => false,
    ));
}

// Todo POST debe traer el token CSRF de la página (cabecera X-CSRF-Token o campo csrf_token).
if ($esPost) {
    $tokenRecibido = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!is_string($tokenRecibido) || !hash_equals(CSRF_TOKEN, $tokenRecibido)) {
        responderJsonYSalir(403, array(
            'msg' => 'LA PÁGINA CADUCÓ, RECARGUE (F5) E INTENTE DE NUEVO',
            'type' => 'warning',
        ));
    }
}

require_once 'config/app/Autoload.php';
$dirControllorer = 'controllers/' . $controller . '.php';
if (file_exists($dirControllorer)) {
    require_once $dirControllorer;
    $controller = new $controller();
    if (method_exists($controller, $metodo)) {
       $controller->$metodo($parametro);
    }else{
        header('Location: ' . BASE_URL . 'principal/errors');
    }
}else{
    header('Location: ' . BASE_URL . 'principal/errors');
}
