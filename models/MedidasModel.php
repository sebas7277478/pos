<?php
class MedidasModel extends Query{
    public function __construct() {
        parent::__construct();
    }
    public function getMedidas($estado)
    {
        $sql = "SELECT * FROM medidas WHERE estado = ?";
        return $this->selectAll($sql, array($estado));
    }
    public function registrar($nombre, $nombre_corto)
    {
        $sql = "INSERT INTO medidas (medida, nombre_corto) VALUES (?,?)";
        $array = array($nombre, $nombre_corto);
        return $this->insertar($sql, $array);
    }
    public function getValidar($campo, $valor, $accion, $id)
    {
        // $campo es siempre un nombre de columna fijo del controlador; se valida igual por seguridad.
        if (!preg_match('/^[a-z_]+$/', $campo)) {
            throw new InvalidArgumentException('Campo no válido');
        }
        if ($accion == 'registrar' && $id == 0) {
            $sql = "SELECT id FROM medidas WHERE $campo = ?";
            return $this->select($sql, array($valor));
        }
        $sql = "SELECT id FROM medidas WHERE $campo = ? AND id != ?";
        return $this->select($sql, array($valor, $id));
    }
    public function eliminar($estado, $idMedida)
    {
        $sql = "UPDATE medidas SET estado = ? WHERE id = ?";
        $array = array($estado, $idMedida);
        return $this->save($sql, $array);
    }

    public function editar($idMedida)
    {
        $sql = "SELECT * FROM medidas WHERE id = ?";
        return $this->select($sql, array($idMedida));
    }
    public function actualizar($nombre, $nombre_corto, $id)
    {
        $sql = "UPDATE medidas SET medida=?, nombre_corto=? WHERE id=?";
        $array = array($nombre, $nombre_corto, $id);
        return $this->save($sql, $array);
    }
}

?>