<?php
class ApartadosModel extends Operaciones
{
    public function __construct()
    {
        parent::__construct();
    }

    public function registrarDetalle($monto, $idApartado, $id_usuario, $idCaja)
    {
        $sql = "INSERT INTO detalle_apartado (monto, id_apartado, id_usuario, id_caja) VALUES (?,?,?,?)";
        return $this->insertar($sql, array($monto, $idApartado, $id_usuario, $idCaja));
    }

    public function getApartado($idApartado)
    {
        $sql = "SELECT ap.*, cl.identidad, cl.num_identidad, cl.nombre, cl.telefono, cl.direccion FROM apartados ap INNER JOIN clientes cl ON ap.id_cliente = cl.id WHERE ap.id = ?";
        return $this->select($sql, array((int) $idApartado));
    }

    public function getApartados()
    {
        $sql = "SELECT ap.*, cl.nombre FROM apartados ap INNER JOIN clientes cl ON ap.id_cliente = cl.id";
        return $this->selectAll($sql);
    }

    /**
     * Crea el apartado: el stock se descuenta de forma atomica y el abono inicial
     * entra en la caja ABIERTA de quien lo recibe. Todo o nada.
     */
    public function registrarApartadoCompleto($items, $fecha_apartado, $fecha_retiro, $abono, $color, $idCliente, $id_usuario)
    {
        return $this->transaccion(function () use ($items, $fecha_apartado, $fecha_retiro, $abono, $color, $idCliente, $id_usuario) {
            $caja = $this->exigirCajaAbierta($id_usuario, 'LA CAJA ESTA CERRADA');
            $lista = self::normalizarCarrito($items);

            $productos = array();
            $total = 0;
            foreach ($lista as $idProducto => $item) {
                $prod = $this->getProducto($idProducto);
                if (empty($prod)) {
                    throw new NegocioException('PRODUCTO NO ENCONTRADO: ' . $idProducto);
                }
                $productos[] = array('id' => $prod['id'], 'nombre' => $prod['descripcion'], 'precio' => $prod['precio_venta'], 'cantidad' => $item['cantidad']);
                $total += $prod['precio_venta'] * $item['cantidad'];
            }
            if (!is_numeric($abono) || $abono <= 0) {
                throw new NegocioException('ABONO ES REQUERIDO');
            }
            if ($abono > $total + 0.005) {
                throw new NegocioException('EL ABONO NO PUEDE SER MAYOR AL TOTAL (' . number_format($total, 2) . ')');
            }

            $idApartado = $this->insertar(
                "INSERT INTO apartados (productos, fecha_create, fecha_apartado, fecha_retiro, abono, total, color, id_cliente, id_usuario) VALUES (?,?,?,?,?,?,?,?,?)",
                array(json_encode($productos), date('Y-m-d'), $fecha_apartado, $fecha_retiro, $abono, $total, $color, $idCliente, $id_usuario)
            );
            if ($idApartado <= 0) {
                throw new Exception('No se pudo insertar el apartado');
            }
            foreach ($productos as $p) {
                $stock = $this->descontarStock($p['id'], $p['cantidad']);
                $this->registrarMovimiento('Apartado N°: ' . $idApartado, 'salida', $p['cantidad'], $stock, $p['id'], $id_usuario);
            }
            $this->registrarDetalle($abono, $idApartado, $id_usuario, $caja['id']);
            return $idApartado;
        });
    }

    /**
     * Entrega el apartado: el saldo pendiente se cobra AHORA, en la caja abierta de quien
     * entrega (no en la caja vieja donde se hizo el abono inicial). Solo se puede entregar
     * una vez.
     */
    public function procesarEntrega($idApartado, $id_usuario)
    {
        return $this->transaccion(function () use ($idApartado, $id_usuario) {
            $caja = $this->exigirCajaAbierta($id_usuario, 'LA CAJA ESTA CERRADA');
            $apartado = $this->select("SELECT * FROM apartados WHERE id = ? FOR UPDATE", array($idApartado));
            if (empty($apartado)) {
                throw new NegocioException('APARTADO NO ENCONTRADO');
            }
            if ((int) $apartado['estado'] !== 1) {
                throw new NegocioException('EL APARTADO YA FUE ENTREGADO');
            }
            $cobrado = (float) ($this->select("SELECT SUM(monto) AS t FROM detalle_apartado WHERE id_apartado = ?", array($idApartado))['t'] ?? 0);
            $resto = (float) $apartado['total'] - $cobrado;

            $filas = $this->ejecutar("UPDATE apartados SET abono = total, estado = 0 WHERE id = ? AND estado = 1", array($idApartado));
            if ($filas !== 1) {
                throw new NegocioException('EL APARTADO YA FUE ENTREGADO');
            }
            if ($resto > 0.004) {
                $this->registrarDetalle($resto, $idApartado, $id_usuario, $caja['id']);
            }
            return true;
        });
    }
}

?>
