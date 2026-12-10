<?php
class Operaciones extends Query
{
    public function __construct()
    {
        parent::__construct();
    }

    public function getCajaAbierta($idUsuario, $bloquear = false)
    {
        $sql = "SELECT * FROM cajas WHERE estado = 1 AND id_usuario = ?" . ($bloquear ? " FOR UPDATE" : "");
        return $this->select($sql, array($idUsuario));
    }
    public function getCajaPorId($idCaja, $bloquear = false)
    {
        $sql = "SELECT * FROM cajas WHERE id = ?" . ($bloquear ? " FOR UPDATE" : "");
        return $this->select($sql, array($idCaja));
    }
    public function exigirCajaAbierta($idUsuario, $mensaje = 'LA CAJA ESTA CERRADA')
    {
        $caja = $this->getCajaAbierta($idUsuario, true);
        if (empty($caja)) {
            throw new NegocioException($mensaje);
        }
        return $caja;
    }

    public function getTotalesCaja($idCaja)
    {
        $suma = function ($sql) use ($idCaja) {
            $r = $this->select($sql, array($idCaja));
            return (float) ($r['total'] ?? 0);
        };
        $caja = $this->getCajaPorId($idCaja);
        $ventas = $suma("SELECT SUM(total - descuento) AS total FROM ventas WHERE metodo = 'CONTADO' AND estado = 1 AND id_caja = ?");
        $apartados = $suma("SELECT SUM(monto) AS total FROM detalle_apartado WHERE id_caja = ?");
        $abonos = $suma("SELECT SUM(abono) AS total FROM abonos WHERE id_caja = ?");
        $abonosCompras = $suma("SELECT SUM(abono) AS total FROM abonos_compras WHERE id_caja = ?");
        $compras = $suma("SELECT SUM(total) AS total FROM compras WHERE metodo = 'CONTADO' AND estado = 1 AND id_caja = ?");
        $gastos = $suma("SELECT SUM(monto) AS total FROM gastos WHERE id_caja = ?");
        $nVentas = $this->select("SELECT COUNT(*) AS total FROM ventas WHERE estado = 1 AND id_caja = ?", array($idCaja));

        $montoInicial = (float) ($caja['monto_inicial'] ?? 0);
        $egresos = $compras + $gastos + $abonosCompras;
        $ingresos = $ventas + $apartados + $abonos;
        $saldo = $montoInicial + $ingresos - $egresos;
        return array(
            'egresos' => $egresos,
            'ingresos' => $ingresos,
            'montoInicial' => $montoInicial,
            'gastos' => $gastos,
            'saldo' => $saldo,
            'totalVentas' => (int) ($nVentas['total'] ?? 0),
        );
    }

    public static function cantidadValida($valor)
    {
        if (!is_numeric($valor) || (float) $valor != (int) $valor || (int) $valor <= 0) {
            throw new NegocioException('CANTIDAD NO VALIDA');
        }
        return (int) $valor;
    }

    public static function normalizarCarrito($productos)
    {
        $lista = array();
        foreach ($productos as $p) {
            if (!isset($p['id']) || !is_numeric($p['id'])) {
                throw new NegocioException('PRODUCTO NO VALIDO');
            }
            $id = (int) $p['id'];
            $cantidad = self::cantidadValida(isset($p['cantidad']) ? $p['cantidad'] : 0);
            if (isset($lista[$id])) {
                $lista[$id]['cantidad'] += $cantidad;
            } else {
                $precio = isset($p['precio']) ? $p['precio'] : null;
                $lista[$id] = array('cantidad' => $cantidad, 'precio' => $precio);
            }
        }
        ksort($lista);
        return $lista;
    }

    public function descontarStock($idProducto, $cantidad, $contarVenta = true)
    {
        $filas = $this->ejecutar(
            "UPDATE productos SET cantidad = cantidad - ?, ventas = ventas + ? WHERE id = ? AND cantidad >= ?",
            array($cantidad, $contarVenta ? $cantidad : 0, $idProducto, $cantidad)
        );
        if ($filas !== 1) {
            $p = $this->select("SELECT descripcion, cantidad FROM productos WHERE id = ?", array($idProducto));
            if (empty($p)) {
                throw new NegocioException('EL PRODUCTO NO EXISTE');
            }
            throw new NegocioException('STOCK INSUFICIENTE: ' . $p['descripcion'] . ' (disponible: ' . $p['cantidad'] . ')');
        }
        return $this->getStockBloqueado($idProducto);
    }

    public function aumentarStock($idProducto, $cantidad, $restarVenta = false)
    {
        $filas = $this->ejecutar(
            "UPDATE productos SET cantidad = cantidad + ?, ventas = GREATEST(ventas - ?, 0) WHERE id = ?",
            array($cantidad, $restarVenta ? $cantidad : 0, $idProducto)
        );
        if ($filas !== 1) {
            throw new NegocioException('EL PRODUCTO NO EXISTE');
        }
        return $this->getStockBloqueado($idProducto);
    }

    private function getStockBloqueado($idProducto)
    {
        $r = $this->select("SELECT cantidad FROM productos WHERE id = ? FOR UPDATE", array($idProducto));
        return (int) $r['cantidad'];
    }

    public function registrarMovimiento($movimiento, $accion, $cantidad, $stockActual, $idProducto, $id_usuario)
    {
        $sql = "INSERT INTO inventario (movimiento, accion, cantidad, stock_actual, id_producto, id_usuario) VALUES (?,?,?,?,?,?)";
        $array = array($movimiento, $accion, $cantidad, $stockActual, $idProducto, $id_usuario);
        return $this->insertar($sql, $array);
    }

    public function registrarGasto($monto, $descripcion, $foto, $id_usuario, $idCaja)
    {
        $sql = "INSERT INTO gastos (monto, descripcion, foto, id_usuario, id_caja) VALUES (?,?,?,?,?)";
        return $this->insertar($sql, array($monto, $descripcion, $foto, $id_usuario, $idCaja));
    }

    public function getProducto($idProducto)
    {
        return $this->select("SELECT * FROM productos WHERE id = ?", array($idProducto));
    }

    public function getEmpresa()
    {
        return $this->select("SELECT * FROM configuracion");
    }
}
?>
