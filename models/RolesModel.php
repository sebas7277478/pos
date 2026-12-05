<?php
class RolesModel extends Query{
    public function __construct() {
        parent::__construct();
    }
    public function getPermisos()
    {
        $sql = "SELECT * FROM permisos";
        return $this->selectAll($sql);
    }
    public function getRoles($estado)
    {
        $sql = "SELECT * FROM roles WHERE estado = ?";
        return $this->selectAll($sql, array($estado));
    }
    public function registrar($nombre, $permisos)
    {
        $sql = "INSERT INTO roles (nombre, permisos) VALUES (?,?)";
        $array = array($nombre, $permisos);
        return $this->insertar($sql, $array);
    }
    public function getValidar($campo, $valor, $accion, $id)
    {
        // $campo es siempre un nombre de columna fijo del controlador; se valida igual por seguridad.
        if (!preg_match('/^[a-z_]+$/', $campo)) {
            throw new InvalidArgumentException('Campo no válido');
        }
        if ($accion == 'registrar' && $id == 0) {
            $sql = "SELECT id FROM roles WHERE $campo = ?";
            return $this->select($sql, array($valor));
        }
        $sql = "SELECT id FROM roles WHERE $campo = ? AND id != ?";
        return $this->select($sql, array($valor, $id));
    }
    public function eliminar($estado, $idRol)
    {
        $sql = "UPDATE roles SET estado = ? WHERE id = ?";
        $array = array($estado, $idRol);
        return $this->save($sql, $array);
    }

    public function editar($idRol)
    {
        $sql = "SELECT * FROM roles WHERE id = ?";
        return $this->select($sql, array($idRol));
    }
    public function actualizar($nombre, $permisos, $id)
    {
        $sql = "UPDATE roles SET nombre=?, permisos=? WHERE id=?";
        $array = array($nombre, $permisos, $id);
        return $this->save($sql, $array);
    }
}

?>