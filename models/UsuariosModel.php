<?php
class UsuariosModel extends Query{
    public function __construct() {
        parent::__construct();
    }
    public function getRoles($estado)
    {
        $sql = "SELECT * FROM roles WHERE estado = ?";
        return $this->selectAll($sql, array($estado));
    }
    public function getUsuarios($estado)
    {
        $sql = "SELECT id, CONCAT(nombre, ' ', apellido) AS nombres, correo, telefono, direccion, rol FROM usuarios WHERE estado = ?";
        return $this->selectAll($sql, array($estado));
    }
    public function registrar($nombres, $apellidos, $correo,
    $telefono, $direccion, $clave, $rol)
    {
        $sql = "INSERT INTO usuarios (nombre, apellido, correo, telefono, direccion, clave, rol) VALUES (?,?,?,?,?,?,?)";
        $array = array($nombres, $apellidos, $correo, $telefono, $direccion, $clave, $rol);
        return $this->insertar($sql, $array);
    }
    public function getValidar($campo, $valor, $accion, $id)
    {
        // $campo es siempre un nombre de columna fijo del controlador; se valida igual por seguridad.
        if (!preg_match('/^[a-z_]+$/', $campo)) {
            throw new InvalidArgumentException('Campo no válido');
        }
        if ($accion == 'registrar' && $id == 0) {
            $sql = "SELECT id, correo, telefono FROM usuarios WHERE $campo = ?";
            return $this->select($sql, array($valor));
        }
        $sql = "SELECT id, correo, telefono FROM usuarios WHERE $campo = ? AND id != ?";
        return $this->select($sql, array($valor, $id));
    }
    public function eliminar($estado, $id)
    {
        $sql = "UPDATE usuarios SET estado = ? WHERE id = ?";
        $array = array($estado, $id);
        return $this->save($sql, $array);
    }
    public function editar($id)
    {
        $sql = "SELECT id, nombre, apellido, correo, telefono, direccion, perfil, clave, fecha, rol FROM usuarios WHERE id = ?";
        return $this->select($sql, array($id));
    }
    public function actualizar($nombres, $apellidos, $correo,
    $telefono, $direccion, $rol, $id)
    {
        $sql = "UPDATE usuarios SET nombre=?, apellido=?, correo=?, telefono=?, direccion=?, rol=? WHERE id=?";
        $array = array($nombres, $apellidos, $correo, $telefono, $direccion, $rol, $id);
        return $this->save($sql, $array);
    }

    public function modificarDatos($nombre, $apellidos, $correo,
    $telefono, $direccion, $clave, $perfil, $id)
    {
        $sql = "UPDATE usuarios SET nombre=?, apellido=?, correo=?, telefono=?, direccion=?, clave=?, perfil=? WHERE id=?";
        $array = array($nombre, $apellidos, $correo, $telefono, $direccion, $clave, $perfil, $id);
        return $this->save($sql, $array);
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