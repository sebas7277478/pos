<?php
class PrincipalModel extends Query{
    public function __construct() {
        parent::__construct();
    }
    //datos para login
    public function getDatos($correo)
    {
        $sql = "SELECT u.id, u.nombre, u.correo, u.perfil, u.clave, u.rol, u.estado, r.nombre, r.permisos FROM usuarios u INNER JOIN roles r ON u.rol = r.id WHERE u.correo = ?";
        return $this->select($sql, array($correo));
    }
    public function verificarCorreo($correo)
    {
        $sql = "SELECT id FROM usuarios WHERE correo = ?";
        return $this->select($sql, array($correo));
    }

    public function registrarToken($token, $correo)
    {
        $sql = "UPDATE usuarios SET token = ? WHERE correo = ?";
        $array = array($token, $correo);
        return $this->save($sql, $array);
    }

    /**
     * El token del enlace NO se guarda: se guarda "sha256(token):vencimiento_unix".
     * Quien lea la base no puede armar un enlace válido.
     */
    public function buscarToken($hashToken)
    {
        $sql = "SELECT id, token FROM usuarios WHERE token LIKE ? AND estado = 1";
        return $this->select($sql, array($hashToken . ':%'));
    }

    public function modificarClave($clave, $idUsuario)
    {
        $sql = "UPDATE usuarios SET clave = ?, token = NULL WHERE id = ?";
        return $this->save($sql, array($clave, $idUsuario));
    }

    /** Cuántos eventos $evento hubo en los últimos $minutos (por IP, por IP+detalle y por detalle). */
    public function contarEventos($evento, $ip, $detalle, $minutos)
    {
        $sql = "SELECT
                  COALESCE(SUM(ip = ?), 0) AS por_ip,
                  COALESCE(SUM(ip = ? AND detalle = ?), 0) AS por_ip_correo,
                  COALESCE(SUM(detalle = ?), 0) AS por_correo
                FROM acceso
                WHERE evento = ? AND fecha >= NOW() - INTERVAL ? MINUTE";
        return $this->select($sql, array($ip, $ip, $detalle, $detalle, $evento, (int) $minutos));
    }

    //registrar log
    public function registrarAcceso($evento, $ip, $detalle)
    {
        $sql = "INSERT INTO acceso (evento, ip, detalle) VALUES (?,?,?)";
        $array = array($evento, $ip, $detalle);
        return $this->insertar($sql, $array);
    }
}

?>