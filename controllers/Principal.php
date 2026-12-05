<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

//Load Composer's autoloader
require 'vendor/autoload.php';
class Principal extends Controller
{
    public function __construct()
    {
        parent::__construct();
        session_start();
    }
    public function index()
    {
        $data['title'] = 'Iniciar Sesion';
        $this->views->getView('principal', 'login', $data);
    }
    // Límites contra fuerza bruta (ventana de 15 minutos)
    const MINUTOS_BLOQUEO = 15;
    const MAX_FALLOS_IP_CORREO = 5;   // misma IP y mismo correo
    const MAX_FALLOS_IP = 20;         // misma IP, cualquier correo
    const MAX_FALLOS_CORREO = 30;     // mismo correo desde cualquier IP
    const MAX_CORREOS_RECUPERAR = 5;  // pedidos de "olvidé mi contraseña" por IP
    const MINUTOS_VALIDEZ_ENLACE = 30;

    private function ip()
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 50);
    }

    //validar formulario de login
    public function validar()
    {
        if (!isset($_POST['correo']) || !isset($_POST['clave'])) {
            $this->responder(array('msg' => 'ERROR DESCONOCIDO', 'type' => 'error'));
        }
        if (empty($_POST['correo'])) {
            $this->responder(array('msg' => 'EL CORREO ES REQUERIDO', 'type' => 'warning'));
        }
        if (empty($_POST['clave'])) {
            $this->responder(array('msg' => 'LA CONTRASEÑA ES REQUERIDO', 'type' => 'warning'));
        }
        $correo = strClean($_POST['correo']);
        $clave = strClean($_POST['clave']);
        $ip = $this->ip();
        $correoLog = mb_strtolower($correo);

        $fallos = $this->model->contarEventos('Login fallido', $ip, $correoLog, self::MINUTOS_BLOQUEO);
        if ($fallos['por_ip_correo'] >= self::MAX_FALLOS_IP_CORREO
            || $fallos['por_ip'] >= self::MAX_FALLOS_IP
            || $fallos['por_correo'] >= self::MAX_FALLOS_CORREO) {
            $this->responder(array(
                'msg' => 'DEMASIADOS INTENTOS FALLIDOS. ESPERE ' . self::MINUTOS_BLOQUEO . ' MINUTOS E INTENTE DE NUEVO',
                'type' => 'warning',
            ));
        }

        $data = $this->model->getDatos($correo);
        // Si el correo no existe se verifica igual contra un hash de relleno: la respuesta tarda
        // lo mismo y dice lo mismo, así no se puede averiguar qué correos están registrados.
        $hash = empty($data) ? '$2y$10$.yL1S2ckkGWyt09AXmHEYu/HQnrusDOOmwZEDqyiuvjzTJuHpZR5C' : $data['clave'];
        $claveOk = password_verify($clave, $hash) && !empty($data);

        if (!$claveOk) {
            $this->model->registrarAcceso('Login fallido', $ip, $correoLog);
            $this->responder(array('msg' => 'CORREO O CONTRASEÑA INCORRECTOS', 'type' => 'warning'));
        }
        if ($data['estado'] != 1) {
            $this->responder(array('msg' => 'USUARIO INACTIVO', 'type' => 'warning'));
        }

        // Nueva identidad de sesión al entrar (evita que alguien fije un id de sesión de antemano).
        session_regenerate_id(true);
        $_SESSION['permisos'] = json_decode($data['permisos'], true);
        $_SESSION['id_usuario'] = $data['id'];
        $_SESSION['nombre_usuario'] = $data['nombre'];
        $_SESSION['correo_usuario'] = $data['correo'];
        $_SESSION['perfil_usuario'] = $data['perfil'];
        $_SESSION['rol'] = $data['rol'];
        $acceso = $this->model->registrarAcceso('Inicio de Sesión', $ip, (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ($acceso > 0) {
            $this->responder(array('msg' => 'DATOS CORRECTO', 'type' => 'success'));
        }
        $this->responder(array('msg' => 'ERROR AL CAPTURAR LOS DATOS DEL INICIO', 'type' => 'error'));
    }

    private function responder($res)
    {
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        die();
    }

    public function forgot()
    {
        $data['title'] = 'Olvidaste tu Contraseña';
        $this->views->getView('usuarios', 'forgot', $data);
    }

    /** Devuelve el usuario dueño de un token de enlace si es válido y no venció; si no, null. */
    private function usuarioDelToken($token)
    {
        $token = (string) $token;
        if (strlen($token) !== 64 || !ctype_xdigit($token)) {
            return null;
        }
        $usuario = $this->model->buscarToken(hash('sha256', $token));
        if (empty($usuario)) {
            return null;
        }
        $partes = explode(':', (string) $usuario['token']);
        if (count($partes) !== 2 || !hash_equals($partes[0], hash('sha256', $token)) || (int) $partes[1] < time()) {
            return null;
        }
        return $usuario;
    }

    public function reset($token)
    {
        if (!$this->usuarioDelToken($token)) {
            $data['title'] = 'Enlace no válido';
            $data['enlaceInvalido'] = true;
            $data['token'] = '';
        } else {
            $data['title'] = 'Restablecer Contraseña';
            $data['enlaceInvalido'] = false;
            $data['token'] = $token;
        }
        $this->views->getView('usuarios', 'reset', $data);
    }

    public function enviarCorreo($correo)
    {
        $correo = trim((string) $correo);
        $ip = $this->ip();
        $pedidos = $this->model->contarEventos('Recuperar clave', $ip, '', self::MINUTOS_BLOQUEO);
        if ($pedidos['por_ip'] >= self::MAX_CORREOS_RECUPERAR) {
            $this->responder(array('msg' => 'DEMASIADOS PEDIDOS. ESPERE ' . self::MINUTOS_BLOQUEO . ' MINUTOS E INTENTE DE NUEVO', 'type' => 'warning'));
        }
        $this->model->registrarAcceso('Recuperar clave', $ip, mb_substr(mb_strtolower($correo), 0, 100));

        // Misma respuesta exista o no el correo (no revela qué correos están registrados).
        $respuestaGenerica = array(
            'msg' => 'SI EL CORREO ESTÁ REGISTRADO, RECIBIRÁ UN ENLACE VÁLIDO POR ' . self::MINUTOS_VALIDEZ_ENLACE . ' MINUTOS',
            'type' => 'success',
        );
        $verificar = $this->model->verificarCorreo($correo);
        if (empty($verificar)) {
            $this->responder($respuestaGenerica);
        }

        $token = bin2hex(random_bytes(32)); // 64 caracteres, imposible de adivinar
        $vence = time() + self::MINUTOS_VALIDEZ_ENLACE * 60;
        if ($this->model->registrarToken(hash('sha256', $token) . ':' . $vence, $correo) != 1) {
            $this->responder(array('msg' => 'ERROR AL REGISTRAR EL TOKEN', 'type' => 'error'));
        }

        $mail = new PHPMailer(true);
        try {
            $mail->SMTPDebug = 0;
            $mail->isSMTP();
            $mail->Host       = HOST_SMTP;
            $mail->SMTPAuth   = true;
            $mail->Username   = USER_SMTP;
            $mail->Password   = CLAVE_SMTP;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = PUERTO_SMTP;
            $mail->Timeout    = 20; // segundos: si el servidor de correo no responde, se avisa en vez de quedar colgado

            $mail->setFrom(USER_SMTP, TITLE);
            $mail->addAddress($correo);

            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = 'Restablecer Contraseña - ' . TITLE;
            $enlace = BASE_URL . 'principal/reset/' . $token;
            $mail->Body    = 'Has pedido restablecer tu contraseña. Si no fuiste tú, ignora este mensaje.<br />'
                . 'Para cambiarla haz <a href="' . htmlspecialchars($enlace, ENT_QUOTES) . '">CLICK AQUI</a>. '
                . 'El enlace vence en ' . self::MINUTOS_VALIDEZ_ENLACE . ' minutos y sirve una sola vez.';
            $mail->send();
        } catch (Exception $e) {
            error_log('Recuperar clave: no se pudo enviar el correo: ' . $mail->ErrorInfo);
            $this->responder(array('msg' => 'NO SE PUDO ENVIAR EL CORREO, INTENTE MÁS TARDE', 'type' => 'error'));
        }
        $this->responder($respuestaGenerica);
    }

    public function cambiarClave()
    {
        $json = file_get_contents('php://input');
        $datos = json_decode($json, true);
        if (!is_array($datos)) {
            $this->responder(array('msg' => 'ERROR DESCONOCIDO', 'type' => 'error'));
        }
        $nueva = strClean((string) ($datos['nueva'] ?? ''));
        $confirmar = strClean((string) ($datos['confirmar'] ?? ''));
        $usuario = $this->usuarioDelToken($datos['token'] ?? '');
        if (!$usuario) {
            $this->responder(array('msg' => 'EL ENLACE NO ES VÁLIDO O YA VENCIÓ. PIDA UNO NUEVO', 'type' => 'warning'));
        }
        if ($nueva === '' || $confirmar === '') {
            $this->responder(array('msg' => 'TODO LOS CAMPOS CON * SON REQUERIDOS', 'type' => 'warning'));
        }
        if (mb_strlen($nueva) < 8) {
            $this->responder(array('msg' => 'LA CONTRASEÑA DEBE TENER AL MENOS 8 CARACTERES', 'type' => 'warning'));
        }
        if ($nueva !== $confirmar) {
            $this->responder(array('msg' => 'LAS CONTRASEÑAS NO COINCIDEN', 'type' => 'warning'));
        }
        $hash = password_hash($nueva, PASSWORD_DEFAULT);
        // Al guardar se borra el token: el enlace no se puede volver a usar.
        if ($this->model->modificarClave($hash, $usuario['id']) == 1) {
            $this->responder(array('msg' => 'CONTRASEÑA MODIFICADA', 'type' => 'success'));
        }
        $this->responder(array('msg' => 'ERROR AL MODIFICAR', 'type' => 'error'));
    }

    public function errors()
    {
        if (empty($_SESSION['id_usuario'])) {
            header('Location: ' . BASE_URL);
            exit;
        }
        $data['title'] = 'Página no Encontrada';
        $this->views->getView('admin', 'error', $data);
    }
}
