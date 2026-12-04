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
