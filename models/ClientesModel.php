<?php
class ClientesModel extends Query{
    public function __construct() {
        parent::__construct();
    }
    public function getClientes($estado)
    {
        $sql = "SELECT * FROM clientes WHERE estado = ?";
        return $this->selectAll($sql, array($estado));
    }
    public function registrar($identidad, $num_identidad, $nombre,
    $telefono, $correo, $direccion)
    {
        $sql = "INSERT INTO clientes (identidad, num_identidad, nombre, telefono, correo, direccion) VALUES (?,?,?,?,?,?)";
        $array = array($identidad, $num_identidad, $nombre,
        $telefono, $correo, $direccion);
        return $this->insertar($sql, $array);
    }

    public function getValidar($campo, $valor, $accion, $id)
    {
        // $campo es siempre un nombre de columna fijo del controlador; se valida igual por seguridad.
        if (!preg_match('/^[a-z_]+$/', $campo)) {
            throw new InvalidArgumentException('Campo no válido');
        }
        if ($accion == 'registrar' && $id == 0) {
            $sql = "SELECT id FROM clientes WHERE $campo = ?";
            return $this->select($sql, array($valor));
        }
        $sql = "SELECT id FROM clientes WHERE $campo = ? AND id != ?";
        return $this->select($sql, array($valor, $id));
    }

    public function eliminar($estado, $idCliente)
    {
        $sql = "UPDATE clientes SET estado = ? WHERE id = ?";
        $array = array($estado, $idCliente);
        return $this->save($sql, $array);
    }
    public function editar($idCliente)
    {
        $sql = "SELECT * FROM clientes WHERE id = ?";
        return $this->select($sql, array($idCliente));
    }

    public function actualizar($identidad, $num_identidad, $nombre,
    $telefono, $correo, $direccion, $id)
    {
        $sql = "UPDATE clientes SET identidad=?, num_identidad=?, nombre=?, telefono=?, correo=?, direccion=? WHERE id=?";
        $array = array($identidad, $num_identidad, $nombre,
        $telefono, $correo, $direccion, $id);
        return $this->save($sql, $array);
    }

    public function buscarPorNombre($valor)
    {
        $sql = "SELECT id, nombre, telefono, direccion FROM clientes WHERE nombre LIKE ? AND estado = 1 LIMIT 10";
        return $this->selectAll($sql, array('%' . $valor . '%'));
    }
}

?>