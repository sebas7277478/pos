<?php
class InventariosModel extends Operaciones
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Movimientos de inventario de TODOS los usuarios (el stock es de la tienda, no de
     * cada cajero). Sin filtro de mes se devuelven los 5000 mas recientes.
     * ($id_usuario se conserva en la firma por compatibilidad, ya no filtra.)
     */
    public function getMovimientos($id_usuario = null)
    {
        $sql = "SELECT i.*, p.descripcion 
                FROM inventario i 
                INNER JOIN productos p ON i.id_producto = p.id 
                ORDER BY i.id DESC
                LIMIT 5000";
        return $this->selectAll($sql);
    }

    /**
     * Devuelve movimientos filtrando por mes y año.
     * IMPORTANTE: casteamos $anio y $mes a int para prevenir inyección.
     */
    public function getMovimientosMes($anio, $mes, $id_usuario = null)
    {
        $sql = "SELECT i.*, p.descripcion 
                FROM inventario i 
                INNER JOIN productos p ON i.id_producto = p.id 
                WHERE i.fecha >= ? AND i.fecha < DATE_ADD(?, INTERVAL 1 MONTH)
                ORDER BY i.id DESC";
        $desde = sprintf('%04d-%02d-01', intval($anio), intval($mes));
        return $this->selectAll($sql, [$desde, $desde]);
    }

    /**
     * Ajuste de inventario ATOMICO: suma o resta $cantidad (con signo) directamente en la
     * base de datos y registra el movimiento, en una transaccion. Ya no se calcula
     * "cantidad nueva" en PHP (eso pisaba las ventas hechas en paralelo).
     */
    public function procesarAjuste($idProducto, $cantidad, $id_usuario)
    {
        return $this->transaccion(function () use ($idProducto, $cantidad, $id_usuario) {
            $cantidad = (int) $cantidad;
            if ($cantidad === 0) {
                throw new NegocioException('LA CANTIDAD NO PUEDE SER 0');
            }
            if ($cantidad > 0) {
                $stock = $this->aumentarStock($idProducto, $cantidad);
                $accion = 'entrada';
            } else {
                try {
                    $stock = $this->descontarStock($idProducto, abs($cantidad), false);
                } catch (NegocioException $e) {
                    throw new NegocioException('STOCK INSUFICIENTE (no se permite stock negativo)');
                }
                $accion = 'salida';
            }
            $this->registrarMovimiento('Ajuste de Inventario: ' . $accion, $accion, abs($cantidad), $stock, $idProducto, $id_usuario);
            return $stock;
        });
    }

    /**
     * Kardex de un producto (todos los usuarios)
     */
    public function getKardex($idProducto, $id_usuario = null)
    {
        $sql = "SELECT i.accion, i.cantidad, i.stock_actual, i.fecha, p.descripcion 
                FROM inventario i 
                INNER JOIN productos p ON i.id_producto = p.id 
                WHERE i.id_producto = ?
                ORDER BY i.id ASC";
        return $this->selectAll($sql, [intval($idProducto)]);
    }
}
