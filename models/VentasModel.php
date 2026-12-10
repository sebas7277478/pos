<?php
class VentasModel extends Operaciones
{
    public function __construct()
    {
        parent::__construct();
    }
    public function getProductoGanancia($id)
    {
        $sql = "SELECT precio_compra FROM productos WHERE id = ?";
        return $this->select($sql, [$id]);
    }
    public function getClientePorDefecto()
    {
        $cliente = $this->select("SELECT id FROM clientes WHERE num_identidad = ? ORDER BY id LIMIT 1", [DOC_CLIENTE_DEFECTO]);
        if (!empty($cliente['id'])) {
            return (int) $cliente['id'];
        }
        $id = $this->insertar(
            "INSERT INTO clientes (identidad, num_identidad, nombre, telefono, correo, direccion) VALUES (?,?,?,?,?,?)",
            ['NIT', DOC_CLIENTE_DEFECTO, 'CONSUMIDOR FINAL', '0000000000', null, 'NO APLICA']
        );
        if ($id <= 0) {
            throw new Exception('No se pudo crear el cliente Consumidor final');
        }
        return (int) $id;
    }

    public function getVenta($idVenta)
    {
        $sql = "SELECT v.*, c.identidad, c.num_identidad, c.nombre, c.telefono, c.correo, c.direccion FROM ventas v INNER JOIN clientes c ON v.id_cliente = c.id WHERE v.id = ?";
        return $this->select($sql, [$idVenta]);
    }

    public function listarVentasServerSide($limit, $offset)
    {
        $limit  = (int) $limit;
        $offset = (int) $offset;

        $sql = "SELECT
                v.id,
                v.fecha,
                v.hora,
                v.total,
                c.nombre,
                v.serie,
                v.metodo,
                v.estado,
                (SELECT SUM(ganancia) FROM venta_detalle WHERE id_venta = v.id) as ganancia_total
            FROM ventas v
            INNER JOIN clientes c ON c.id = v.id_cliente
            ORDER BY v.id DESC
            LIMIT $limit OFFSET $offset";

        return $this->selectAll($sql);
    }


    public function totalVentas()
    {
        return $this->select("SELECT COUNT(*) total FROM ventas")['total'];
    }

    public function getSerie()
    {
        $sql = "SELECT MAX(id) AS total FROM ventas";
        return $this->select($sql);
    }

    public function getDetalleVenta($idVenta)
    {
        $sql = "SELECT 
                vd.cantidad,
                vd.precio_venta,
                p.descripcion
            FROM venta_detalle vd
            INNER JOIN productos p ON p.id = vd.id_producto
            WHERE vd.id_venta = ?";

        return $this->selectAll($sql, [$idVenta]);
    }

    public function procesarVentaEfectiva($datosVenta, $productos, $idUsuario)
    {
        return $this->transaccion(function () use ($datosVenta, $productos, $idUsuario) {
            $caja = $this->exigirCajaAbierta($idUsuario, 'LA CAJA ESTA CERRADA');

            $metodo = strtoupper(trim((string) $datosVenta['metodo']));
            if ($metodo !== 'CONTADO' && $metodo !== 'CREDITO') {
                throw new NegocioException('METODO DE PAGO NO VALIDO');
            }

            $idCliente = (int) ($datosVenta['idCliente'] ?? 0);
            $esConsumidorFinal = true;
            if ($idCliente > 0) {
                $cliente = $this->select("SELECT id, num_identidad FROM clientes WHERE id = ?", [$idCliente]);
                if (empty($cliente)) {
                    throw new NegocioException('EL CLIENTE NO EXISTE');
                }
                $esConsumidorFinal = ((string) $cliente['num_identidad'] === DOC_CLIENTE_DEFECTO);
            }
            if ($metodo === 'CREDITO' && $esConsumidorFinal) {
                throw new NegocioException('PARA VENDER A CRÉDITO SELECCIONE EL CLIENTE');
            }
            if ($idCliente <= 0) {
                $idCliente = $this->getClientePorDefecto();
            }

            $lista = self::normalizarCarrito($productos);
            $total = 0;
            foreach ($lista as $id => $item) {
                if (!is_numeric($item['precio']) || (float) $item['precio'] < 0) {
                    throw new NegocioException('PRECIO NO VALIDO');
                }
                $total += (float) $item['precio'] * $item['cantidad'];
            }
            $descuento = (float) ($datosVenta['descuento'] ?? 0);
            if ($descuento < 0 || $descuento > $total + 0.0001) {
                throw new NegocioException('DESCUENTO NO VALIDO');
            }
            $pago = is_numeric($datosVenta['pago'] ?? null) ? (float) $datosVenta['pago'] : 0;

            $idVenta = $this->insertar(
                "INSERT INTO ventas (productos, total, metodo, serie, descuento, pago, id_cliente, id_usuario, fecha, hora, id_caja) VALUES (?,?,?,?,?,?,?,?,?,?,?)",
                ['[]', $total, $metodo, '', $descuento, $pago, $idCliente, $idUsuario, date('Y-m-d'), date('H:i:s'), $caja['id']]
            );
            if ($idVenta <= 0) {
                throw new Exception('No se pudo insertar la venta');
            }
            $this->ejecutar("UPDATE ventas SET serie = LPAD(id, 8, '0') WHERE id = ?", [$idVenta]);

            foreach ($lista as $idProducto => $item) {
                $stock = $this->descontarStock($idProducto, $item['cantidad']);
                $pc = $this->select("SELECT precio_compra FROM productos WHERE id = ?", [$idProducto]);
                $precioCompra = (float) $pc['precio_compra'];
                $ganancia = ((float) $item['precio'] - $precioCompra) * $item['cantidad'];

                $this->insertar(
                    "INSERT INTO venta_detalle (id_venta, id_producto, cantidad, precio_venta, precio_compra, ganancia) VALUES (?,?,?,?,?,?)",
                    [$idVenta, $idProducto, $item['cantidad'], $item['precio'], $precioCompra, $ganancia]
                );
                $this->registrarMovimiento('Venta N°: ' . $idVenta, 'salida', $item['cantidad'], $stock, $idProducto, $idUsuario);
            }

            if ($metodo === 'CREDITO') {
                $this->insertar(
                    "INSERT INTO creditos (monto, fecha, hora, id_venta) VALUES (?,?,?,?)",
                    [$total - $descuento, date('Y-m-d'), date('H:i:s'), $idVenta]
                );
            }
            return $idVenta;
        });
    }

    public function getPrecioCompra($idProducto)
    {
        return $this->select(
            "SELECT precio_compra FROM productos WHERE id = ?",
            [$idProducto]
        )['precio_compra'];
    }

    public function getGananciaVenta($idVenta)
    {
        return $this->select(
            "SELECT SUM(ganancia) total FROM venta_detalle WHERE id_venta = ?",
            [$idVenta]
        )['total'] ?? 0;
    }

    public function anularVentaCompleta($idVenta, $idUsuario)
    {
        return $this->transaccion(function () use ($idVenta, $idUsuario) {
            $venta = $this->select("SELECT * FROM ventas WHERE id = ?", [$idVenta]);
            if (empty($venta)) {
                throw new NegocioException('VENTA NO ENCONTRADA');
            }

            $cajaUsuario = $this->getCajaAbierta($idUsuario);
            $ids = [];
            if (!empty($venta['id_caja'])) {
                $ids[] = (int) $venta['id_caja'];
            }
            if (!empty($cajaUsuario)) {
                $ids[] = (int) $cajaUsuario['id'];
            }
            $ids = array_values(array_unique($ids));
            sort($ids);
            foreach ($ids as $idCaja) {
                $this->getCajaPorId($idCaja, true);
            }
            $cajaUsuario = $this->getCajaAbierta($idUsuario);
            $cajaVenta = !empty($venta['id_caja']) ? $this->getCajaPorId($venta['id_caja']) : null;
            $cajaVentaAbierta = !empty($cajaVenta) && (int) $cajaVenta['estado'] === 1;

            $venta = $this->select("SELECT * FROM ventas WHERE id = ? FOR UPDATE", [$idVenta]);
            if ((int) $venta['estado'] !== 1) {
                throw new NegocioException('LA VENTA YA ESTA ANULADA');
            }

            $mensajeCaja = 'ABRE TU CAJA PARA PODER ANULAR ESTA VENTA (hay dinero que devolver)';

            if ($venta['metodo'] === 'CREDITO') {
                $credito = $this->select("SELECT * FROM creditos WHERE id_venta = ? FOR UPDATE", [$idVenta]);
                if (!empty($credito)) {
                    $abonado = (float) ($this->select("SELECT SUM(abono) AS t FROM abonos WHERE id_credito = ?", [$credito['id']])['t'] ?? 0);
                    if ($abonado > 0) {
                        if (empty($cajaUsuario)) {
                            throw new NegocioException($mensajeCaja);
                        }
                        $this->registrarGasto($abonado, 'DEVOLUCION ABONOS VENTA N°: ' . $idVenta, null, $idUsuario, $cajaUsuario['id']);
                    }
                    $this->ejecutar("UPDATE creditos SET estado = 2 WHERE id = ?", [$credito['id']]);
                }
            } elseif (!$cajaVentaAbierta) {
                $devolver = (float) $venta['total'] - (float) $venta['descuento'];
                if ($devolver > 0) {
                    if (empty($cajaUsuario)) {
                        throw new NegocioException($mensajeCaja);
                    }
                    $this->registrarGasto($devolver, 'DEVOLUCION VENTA N°: ' . $idVenta, null, $idUsuario, $cajaUsuario['id']);
                }
            }

            $filas = $this->ejecutar("UPDATE ventas SET estado = 0 WHERE id = ? AND estado = 1", [$idVenta]);
            if ($filas !== 1) {
                throw new NegocioException('LA VENTA YA ESTA ANULADA');
            }

            foreach ($this->lineasDeVenta($venta) as $linea) {
                $nuevoStock = $this->aumentarStock($linea['id_producto'], $linea['cantidad'], true);
                $this->registrarMovimiento('Anulación Venta N°: ' . $idVenta, 'entrada', $linea['cantidad'], $nuevoStock, $linea['id_producto'], $idUsuario);
            }
            return true;
        });
    }

    private function lineasDeVenta($venta)
    {
        $rows = $this->selectAll(
            "SELECT id_producto, SUM(cantidad) AS cantidad FROM venta_detalle WHERE id_venta = ? GROUP BY id_producto ORDER BY id_producto",
            [$venta['id']]
        );
        $out = [];
        foreach ($rows as $r) {
            $out[] = ['id_producto' => (int) $r['id_producto'], 'cantidad' => (int) round($r['cantidad'])];
        }
        if (empty($out)) {
            $json = json_decode((string) $venta['productos'], true);
            if (is_array($json)) {
                $agrupado = [];
                foreach ($json as $p) {
                    if (isset($p['id'], $p['cantidad'])) {
                        $agrupado[(int) $p['id']] = ($agrupado[(int) $p['id']] ?? 0) + (int) $p['cantidad'];
                    }
                }
                ksort($agrupado);
                foreach ($agrupado as $id => $c) {
                    $out[] = ['id_producto' => $id, 'cantidad' => $c];
                }
            }
        }
        return $out;
    }

    public function getVentasSinDetalle($limit = 50)
    {
        $sql = "SELECT id, productos
            FROM ventas
            WHERE id NOT IN (
                SELECT DISTINCT id_venta FROM venta_detalle
            )
            LIMIT " . intval($limit);

        return $this->selectAll($sql);
    }

    public function getGananciaDiaria()
    {
        $sql = "SELECT 
                v.fecha,
                SUM(vd.ganancia) AS total
            FROM venta_detalle vd
            INNER JOIN ventas v ON v.id = vd.id_venta
            WHERE v.estado = 1
            GROUP BY v.fecha
            ORDER BY v.fecha DESC";

        return $this->selectAll($sql);
    }

    public function getGananciaMensual()
    {
        $sql = "SELECT 
                DATE_FORMAT(v.fecha, '%Y-%m') AS mes,
                SUM(vd.ganancia) AS total
            FROM venta_detalle vd
            INNER JOIN ventas v ON v.id = vd.id_venta
            WHERE v.estado = 1
            GROUP BY mes
            ORDER BY mes DESC";

        return $this->selectAll($sql);
    }

    public function getGananciaHoy()
    {
        $sql = "SELECT 
                IFNULL(SUM(vd.ganancia),0) AS total
            FROM venta_detalle vd
            INNER JOIN ventas v ON v.id = vd.id_venta
            WHERE v.estado = 1
            AND v.fecha = CURDATE()";

        return $this->select($sql);
    }

    public function gananciaPorFechas(string $desde, string $hasta)
    {
        $sql = "SELECT 
                SUM(dv.cantidad * (p.precio_venta - p.precio_compra)) AS ganancia
            FROM ventas v
            INNER JOIN venta_detalle dv ON v.id = dv.id_venta
            INNER JOIN productos p ON dv.id_producto = p.id
            WHERE v.fecha BETWEEN ? AND ?
              AND v.estado = 1";

        return $this->select($sql, [$desde, $hasta]);
    }

    public function gananciaPorMes(int $anio, int $mes)
    {
        $sql = "SELECT 
                SUM(dv.cantidad * (p.precio_venta - p.precio_compra)) AS ganancia
            FROM ventas v
            INNER JOIN venta_detalle dv ON v.id = dv.id_venta
            INNER JOIN productos p ON dv.id_producto = p.id
            WHERE YEAR(v.fecha) = ?
              AND MONTH(v.fecha) = ?
              AND v.estado = 1";

        return $this->select($sql, [$anio, $mes]);
    }

    public function listarPorFechas(string $desde, string $hasta)
    {
        $sql = "SELECT 
                v.id,
                v.fecha,
                v.hora,
                v.total,
                v.serie,
                v.metodo,
                v.estado,
                CONCAT(c.nombre) AS cliente,
                IFNULL(SUM(dv.cantidad * (p.precio_venta - p.precio_compra)), 0) AS ganancia
            FROM ventas v
            INNER JOIN clientes c ON v.id_cliente = c.id
            INNER JOIN venta_detalle dv ON v.id = dv.id_venta
            INNER JOIN productos p ON dv.id_producto = p.id
            WHERE v.fecha BETWEEN ? AND ? AND v.estado = 1
            GROUP BY v.id
            ORDER BY v.fecha DESC";

        return $this->selectAll($sql, [$desde, $hasta]);
    }

    public function getDetalleVentaStock($idVenta)
    {
        $sql = "SELECT id_producto, cantidad
            FROM venta_detalle
            WHERE id_venta = ?";
        return $this->selectAll($sql, [$idVenta]);
    }
}
