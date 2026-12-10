<?php
class Query extends Conexion
{
    protected $pdo, $con;
    public function __construct()
    {
        $this->pdo = new Conexion();
        $this->con = $this->pdo->conectar();
    }
    public function select($sql, $array = [])
    {
        $result = $this->con->prepare($sql);
        $result->execute($array);
        return $result->fetch(PDO::FETCH_ASSOC);
    }
    public function selectAll($sql, $array = [])
    {
        $result = $this->con->prepare($sql);
        $result->execute($array);
        return $result->fetchAll(PDO::FETCH_ASSOC);
    }
    public function insertar($sql, $array)
    {
        $result = $this->con->prepare($sql);
        $data = $result->execute($array);
        if ($data) {
            $res = $this->con->lastInsertId();
        } else {
            $res = 0;
        }
        return $res;
    }
    public function save($sql, $array)
    {
        $result = $this->con->prepare($sql);
        $data = $result->execute($array);
        if ($data) {
            $res = 1;
        } else {
            $res = 0;
        }
        return $res;
    }
    public function ejecutar($sql, $array = [])
    {
        $result = $this->con->prepare($sql);
        $result->execute($array);
        return $result->rowCount();
    }

    protected function validarTabla($tabla)
    {
        $permitidas = array('usuarios', 'clientes', 'proveedor', 'productos', 'ventas', 'compras', 'medidas', 'categorias');
        if (!in_array($tabla, $permitidas, true)) {
            throw new InvalidArgumentException('Tabla no permitida: ' . $tabla);
        }
        return $tabla;
    }

    public function paginarDataTables($select, $from, array $params, array $columnas, $ordenDefecto, array $peticion, array $noBuscables = array())
    {
        $draw = intval($peticion['draw'] ?? 0);
        $start = max(0, intval($peticion['start'] ?? 0));
        $length = intval($peticion['length'] ?? 10);
        if ($length < 1 || $length > 500) {
            $length = 500;
        }

        $total = (int) $this->select("SELECT COUNT(*) AS total $from", $params)['total'];

        $filtro = '';
        $paramsFiltro = $params;
        $busqueda = trim((string) ($peticion['search']['value'] ?? ''));
        if ($busqueda !== '') {
            $condiciones = array();
            foreach ($columnas as $nombre => $expresion) {
                if (in_array($nombre, $noBuscables, true)) {
                    continue;
                }
                $condiciones[] = "$expresion LIKE ?";
                $paramsFiltro[] = '%' . $busqueda . '%';
            }
            if ($condiciones) {
                $filtro = ' AND (' . implode(' OR ', $condiciones) . ')';
            }
        }
        $filtrados = ($filtro === '')
            ? $total
            : (int) $this->select("SELECT COUNT(*) AS total $from $filtro", $paramsFiltro)['total'];

        $orden = $ordenDefecto;
        if (isset($peticion['order'][0]['column'])) {
            $indice = intval($peticion['order'][0]['column']);
            $nombre = $peticion['columns'][$indice]['data'] ?? '';
            if (is_string($nombre) && isset($columnas[$nombre])) {
                $direccion = (strtolower($peticion['order'][0]['dir'] ?? '') === 'asc') ? 'ASC' : 'DESC';
                $orden = $columnas[$nombre] . ' ' . $direccion;
            }
        }

        $filas = $this->selectAll("SELECT $select $from $filtro ORDER BY $orden LIMIT $length OFFSET $start", $paramsFiltro);
        return array(
            'draw' => $draw,
            'recordsTotal' => $total,
            'recordsFiltered' => $filtrados,
            'data' => $filas,
        );
    }

    public function beginTransaction()
    {
        if (!$this->con->inTransaction()) {
            $this->con->beginTransaction();
        }
    }

    public function commit()
    {
        if ($this->con->inTransaction()) {
            $this->con->commit();
        }
    }

    public function rollBack()
    {
        if ($this->con->inTransaction()) {
            $this->con->rollBack();
        }
    }

    public function transaccion($fn, $intentos = 3)
    {
        if ($this->con->inTransaction()) {
            return $fn();
        }
        for ($i = 1; $i <= $intentos; $i++) {
            try {
                $this->con->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
                $this->con->beginTransaction();
                $res = $fn();
                $this->con->commit();
                return $res;
            } catch (Throwable $e) {
                if ($this->con->inTransaction()) {
                    $this->con->rollBack();
                }
                $codigo = ($e instanceof PDOException && isset($e->errorInfo[1])) ? (int) $e->errorInfo[1] : 0;
                if (($codigo === 1213 || $codigo === 1205) && $i < $intentos) {
                    usleep(random_int(20000, 120000));
                    continue;
                }
                throw $e;
            }
        }
    }
}
?>
