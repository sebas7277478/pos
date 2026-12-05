<?php
class CategoriasModel extends Query{
    public function __construct() {
        parent::__construct();
    }
    public function getCategorias($estado)
    {
        $sql = "SELECT * FROM categorias WHERE estado = ?";
        return $this->selectAll($sql, array($estado));
    }
    public function registrar($categoria)
    {
        $sql = "INSERT INTO categorias (categoria) VALUES (?)";
        $array = array($categoria);
        return $this->insertar($sql, $array);
    }
    public function getValidar($campo, $valor, $accion, $id)
    {
        // $campo es siempre un nombre de columna fijo del controlador; se valida igual por seguridad.
        if (!preg_match('/^[a-z_]+$/', $campo)) {
            throw new InvalidArgumentException('Campo no válido');
        }
        if ($accion == 'registrar' && $id == 0) {
            $sql = "SELECT id FROM categorias WHERE $campo = ?";
            return $this->select($sql, array($valor));
        }
        $sql = "SELECT id FROM categorias WHERE $campo = ? AND id != ?";
        return $this->select($sql, array($valor, $id));
    }

    public function eliminar($estado, $idCategoria)
    {
        $sql = "UPDATE categorias SET estado = ? WHERE id = ?";
        $array = array($estado, $idCategoria);
        return $this->save($sql, $array);
    }
    public function editar($idCategoria)
    {
        $sql = "SELECT * FROM categorias WHERE id = ?";
        return $this->select($sql, array($idCategoria));
    }

    public function actualizar($categoria, $id)
    {
        $sql = "UPDATE categorias SET categoria = ? WHERE id = ?";
        $array = array($categoria, $id);
        return $this->save($sql, $array);
    }
}

?>