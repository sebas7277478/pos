<?php
class ProveedorModel extends Query{
    public function __construct() {
        parent::__construct();
    }
    public function getProveedores($estado)
    {
        $sql = "SELECT * FROM proveedor WHERE estado = ?";
        return $this->selectAll($sql, array($estado));
    }

    public function registrar($ruc, $nombre, $telefono, $correo, $direccion)
    {
        $sql = "INSERT INTO proveedor (ruc, nombre, telefono, correo, direccion) VALUES (?,?,?,?,?)";
        $array = array($ruc, $nombre, $telefono, $correo, $direccion);
        return $this->insertar($sql, $array);
    }
    public function getValidar($campo, $valor, $accion, $id)
    {
        // $campo es siempre un nombre de columna fijo del controlador; se valida igual por seguridad.
        if (!preg_match('/^[a-z_]+$/', $campo)) {
            throw new InvalidArgumentException('Campo no válido');
        }
        if ($accion == 'registrar' && $id == 0) {
            $sql = "SELECT id FROM proveedor WHERE $campo = ?";
            return $this->select($sql, array($valor));
        }
        $sql = "SELECT id FROM proveedor WHERE $campo = ? AND id != ?";
        return $this->select($sql, array($valor, $id));
    }
    public function eliminar($estado, $idProveedor)
    {
        $sql = "UPDATE proveedor SET estado = ? WHERE id = ?";
        $array = array($estado, $idProveedor);
        return $this->save($sql, $array);
    }
    public function editar($idProveedor)
    {
        $sql = "SELECT * FROM proveedor WHERE id = ?";
        return $this->select($sql, array($idProveedor));
    }
    public function actualizar($ruc, $nombre, $telefono, $correo, $direccion, $id)
    {
        $sql = "UPDATE proveedor SET ruc=?, nombre=?, telefono=?, correo=?, direccion=? WHERE id=?";
        $array = array($ruc, $nombre, $telefono, $correo, $direccion, $id);
        return $this->save($sql, $array);
    }

    public function buscarPorNombre($valor)
    {
        $sql = "SELECT id, nombre, telefono, direccion FROM proveedor WHERE nombre LIKE ? AND estado = 1 LIMIT 10";
        return $this->selectAll($sql, array('%' . $valor . '%'));
    }
}
