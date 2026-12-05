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
    // Devuelve 1 si la consulta se ejecutó, AUNQUE no haya cambiado ninguna fila.
    // Si necesitas saber cuántas filas cambiaron usa ejecutar().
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
    // UPDATE / DELETE que devuelve cuántas filas coincidieron (0 = no se tocó nada).
    public function ejecutar($sql, $array = [])
    {
        $result = $this->con->prepare($sql);
        $result->execute($array);
        return $result->rowCount();
    }

    /**
     * Los nombres de tabla no se pueden pasar como parámetro (?) en SQL: solo se aceptan
     * los de esta lista, para que nunca llegue texto arbitrario a la consulta.
     */
    protected function validarTabla($tabla)
    {
        $permitidas = array('usuarios', 'clientes', 'proveedor', 'productos', 'ventas', 'compras', 'medidas', 'categorias');
        if (!in_array($tabla, $permitidas, true)) {
            throw new InvalidArgumentException('Tabla no permitida: ' . $tabla);
        }
        return $tabla;
    }

    // ---------------- tablas paginadas en el servidor ----------------
    /**
     * Respuesta para DataTables con serverSide: true. La búsqueda, el orden y la página
     * se resuelven en SQL, así el navegador solo recibe las filas que se ven.
     *
     * @param string $select    columnas del SELECT (sin la palabra SELECT)
     * @param string $from      "FROM ... WHERE ..." (debe incluir WHERE; use WHERE 1=1 si no hay filtro)
     * @param array  $params    parámetros de los ? de $from
     * @param array  $columnas  nombre de la columna en DataTables => expresión SQL (se usan para ordenar y buscar)
     * @param string $ordenDefecto  ORDER BY por defecto (sin la palabra ORDER BY)
     * @param array  $peticion  normalmente $_POST
     * @param array  $noBuscables nombres de $columnas que solo sirven para ordenar
     */
    public function paginarDataTables($select, $from, array $params, array $columnas, $ordenDefecto, array $peticion, array $noBuscables = array())
    {
        $draw = intval($peticion['draw'] ?? 0);
        $start = max(0, intval($peticion['start'] ?? 0));
        $length = intval($peticion['length'] ?? 10);
        if ($length < 1 || $length > 500) {
            $length = 500; // "Todos" (-1) o valores fuera de rango: tope de seguridad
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

        // Orden: solo se aceptan columnas conocidas (nunca texto del usuario dentro del SQL).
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

    // ---------------- transacciones ----------------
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

    /**
     * Ejecuta $fn dentro de una transacción. Si $fn lanza cualquier excepción se
     * deshace TODO. Si MySQL detecta un deadlock (dos cajeros bloqueándose entre sí)
     * se reintenta automáticamente.
     */
    public function transaccion($fn, $intentos = 3)
    {
        if ($this->con->inTransaction()) {
            return $fn(); // ya estamos dentro de una: la usa
        }
        for ($i = 1; $i <= $intentos; $i++) {
            try {
                // READ COMMITTED: despues de esperar un bloqueo, las lecturas ven lo que el otro
                // cajero acaba de confirmar (con el aislamiento por defecto verian una "foto"
                // vieja y dos abonos simultaneos podrian pasarse de la deuda).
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
                // 1213 = deadlock, 1205 = lock wait timeout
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
