<?php
class AdminModel extends Query
{
    public function __construct()
    {
        parent::__construct();
    }
    public function getDatos()
    {
        $sql = "SELECT * FROM configuracion";
        return $this->select($sql);
    }
    public function actualizar(
        $ruc,
        $nombre,
        $telefono,
        $correo,
        $direccion,
        $mensaje,
        $id
    ) {
        $sql = "UPDATE configuracion SET ruc=?, nombre=?, telefono=?, correo=?,
        direccion=?, mensaje=? WHERE id=?";
        $array = array(
            $ruc,
            $nombre,
            $telefono,
            $correo,
            $direccion,
            $mensaje,
            $id
        );
        return $this->save($sql, $array);
    }

    public function getTotales($table)
    {
        $this->validarTabla($table);
        $sql = "SELECT COUNT(*) AS total FROM $table WHERE estado = 1";
        return $this->select($sql);
    }

    // "Total Clientes" no cuenta al CONSUMIDOR FINAL (cliente generico de las ventas sin cliente).
    public function totalClientes()
    {
        $sql = "SELECT COUNT(*) AS total FROM clientes WHERE estado = 1 AND num_identidad <> ?";
        return $this->select($sql, array(DOC_CLIENTE_DEFECTO));
    }

    // $id_usuario = null: sin filtro (administradores y supervisores ven todo el negocio).
    private function filtroUsuario($id_usuario)
    {
        return $id_usuario === null ? '' : ' AND id_usuario = ?';
    }

    private function paramsFecha($desde, $hasta, $id_usuario)
    {
        return $id_usuario === null ? array($desde, $hasta) : array($desde, $hasta, $id_usuario);
    }

    public function calcularVentasCompras($table, $desde, $hasta, $id_usuario)
    {
        $this->validarTabla($table);
        $sql = "SELECT SUM(IF(MONTH(fecha) = 1, total, 0)) AS ene,
        SUM(IF(MONTH(fecha) = 2, total, 0)) AS feb,
        SUM(IF(MONTH(fecha) = 3, total, 0)) AS mar,
        SUM(IF(MONTH(fecha) = 4, total, 0)) AS abr,
        SUM(IF(MONTH(fecha) = 5, total, 0)) AS may,
        SUM(IF(MONTH(fecha) = 6, total, 0)) AS jun,
        SUM(IF(MONTH(fecha) = 7, total, 0)) AS jul,
        SUM(IF(MONTH(fecha) = 8, total, 0)) AS ago,
        SUM(IF(MONTH(fecha) = 9, total, 0)) AS sep,
        SUM(IF(MONTH(fecha) = 10, total, 0)) AS oct,
        SUM(IF(MONTH(fecha) = 11, total, 0)) AS nov,
        SUM(IF(MONTH(fecha) = 12, total, 0)) AS dic 
        FROM $table WHERE fecha BETWEEN ? AND ? AND estado = 1" . $this->filtroUsuario($id_usuario);
        return $this->select($sql, $this->paramsFecha($desde, $hasta, $id_usuario));
    }

    public function totalVentasCompras($table, $desde, $hasta, $id_usuario)
    {
        $this->validarTabla($table);
        $sql = "SELECT COUNT(*) AS total FROM $table WHERE fecha BETWEEN ? AND ? AND estado = 1" . $this->filtroUsuario($id_usuario);
        return $this->select($sql, $this->paramsFecha($desde, $hasta, $id_usuario));
    }

    public function topProductos($cantidad)
    {
        $sql = "SELECT p.*, c.categoria FROM productos p INNER JOIN categorias c ON p.id_categoria = c.id WHERE p.estado = 1 ORDER BY p.ventas DESC, p.id ASC LIMIT " . intval($cantidad);
        return $this->selectAll($sql);
    }

    public function nuevosProductos($cantidad)
    {
        $sql = "SELECT p.*, c.categoria FROM productos p INNER JOIN categorias c ON p.id_categoria = c.id WHERE p.estado = 1 ORDER BY p.id DESC LIMIT " . intval($cantidad);
        return $this->selectAll($sql);
    }

    public function calcularGatos($desde, $hasta, $id_usuario)
    {
        $sql = "SELECT SUM(IF(MONTH(fecha) = 1, monto, 0)) AS ene,
        SUM(IF(MONTH(fecha) = 2, monto, 0)) AS feb,
        SUM(IF(MONTH(fecha) = 3, monto, 0)) AS mar,
        SUM(IF(MONTH(fecha) = 4, monto, 0)) AS abr,
        SUM(IF(MONTH(fecha) = 5, monto, 0)) AS may,
        SUM(IF(MONTH(fecha) = 6, monto, 0)) AS jun,
        SUM(IF(MONTH(fecha) = 7, monto, 0)) AS jul,
        SUM(IF(MONTH(fecha) = 8, monto, 0)) AS ago,
        SUM(IF(MONTH(fecha) = 9, monto, 0)) AS sep,
        SUM(IF(MONTH(fecha) = 10, monto, 0)) AS oct,
        SUM(IF(MONTH(fecha) = 11, monto, 0)) AS nov,
        SUM(IF(MONTH(fecha) = 12, monto, 0)) AS dic 
        FROM gastos WHERE fecha BETWEEN ? AND ?" . $this->filtroUsuario($id_usuario);
        return $this->select($sql, $this->paramsFecha($desde, $hasta, $id_usuario));
    }

    public function minimosProductos()
    {
        $sql = "SELECT descripcion, cantidad FROM productos WHERE estado = 1 AND cantidad < 15 ORDER BY cantidad ASC, id ASC LIMIT 4";
        return $this->selectAll($sql);
    }

    public function minimosProductosPDF()
    {
        $sql = "SELECT p.*, c.categoria FROM productos p INNER JOIN categorias c ON p.id_categoria = c.id WHERE p.estado = 1 AND p.cantidad < 15 ORDER BY p.cantidad ASC, p.id ASC";
        return $this->selectAll($sql);
    }

    public function getEmpresa()
    {
        $sql = "SELECT * FROM configuracion";
        return $this->select($sql);
    }


    public function listarLogs()
    {
        $sql = "SELECT * FROM acceso";
        return $this->selectAll($sql);
    }

    public function limpiraDatos()
    {
        $sql = "TRUNCATE acceso";
        return $this->select($sql);
    }

    public function totalInversion()
    {
        $sql = "SELECT precio_compra, cantidad FROM productos WHERE estado = 1";
        return $this->selectAll($sql);
    }
    public function totalCreditos()
    {
        $sql = "SELECT 
                    SUM(c.monto - COALESCE(a.total_abonos, 0)) AS total
                FROM creditos c
                LEFT JOIN (
                    SELECT id_credito, SUM(abono) AS total_abonos
                    FROM abonos
                    GROUP BY id_credito
                ) a ON c.id = a.id_credito
                WHERE c.estado = 1";
        return $this->select($sql);
    }
}
?>
