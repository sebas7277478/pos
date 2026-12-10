<?php
class ComprasModel extends Operaciones
{
    public function __construct()
    {
        parent::__construct();
    }
    public function getCompra($idCompra)
    {
        $sql = "SELECT c.*, p.ruc, p.nombre, p.telefono, p.direccion FROM compras c INNER JOIN proveedor p ON c.id_proveedor = p.id WHERE c.id = ?";
        return $this->select($sql, [$idCompra]);
    }
    public function registrarCredito($monto, $fecha, $hora, $idproveedor, $id_usuario, $id_compra)
    {
        $sql = "INSERT INTO creditos_compras (monto, fecha, hora, idproveedor, id_usuario, id_compra) VALUES (?,?,?,?,?,?)";
        return $this->insertar($sql, array($monto, $fecha, $hora, $idproveedor, $id_usuario, $id_compra));
    }

    public function getCompras()
    {
        $sql = "SELECT c.*, p.nombre FROM compras c INNER JOIN proveedor p ON c.id_proveedor = p.id ORDER BY c.id DESC";
        return $this->selectAll($sql);
    }

    public function buscarCreditoActivo($valor)
    {
        $sql = "SELECT crc.*, pr.nombre, pr.telefono, pr.direccion FROM creditos_compras crc INNER JOIN compras c ON crc.id_compra = c.id INNER JOIN proveedor pr ON c.id_proveedor = pr.id WHERE pr.nombre LIKE ? AND crc.estado_credito = 1 LIMIT 10";
        return $this->selectAll($sql, ['%' . $valor . '%']);
    }

    public function getAbonoCredito($id)
    {
        $sql = "SELECT SUM(abono) AS total FROM abonos_compras WHERE id_credito_compra = ?";
        return $this->select($sql, [$id]);
    }

    public function registrarAbonoComprasSeguro($monto, $fecha, $idCreditoCompra, $id_usuario)
    {
        return $this->transaccion(function () use ($monto, $fecha, $idCreditoCompra, $id_usuario) {
            if (!is_numeric($monto) || $monto <= 0) {
                throw new NegocioException('EL MONTO DEBE SER MAYOR A 0');
            }
            $caja = $this->exigirCajaAbierta($id_usuario);

            $credito = $this->select("SELECT * FROM creditos_compras WHERE id = ? FOR UPDATE", [$idCreditoCompra]);
            if (empty($credito) || (int) $credito['estado_credito'] !== 1) {
                throw new NegocioException('EL CREDITO NO ESTA ACTIVO');
            }
            $abonado = (float) ($this->getAbonoCredito($idCreditoCompra)['total'] ?? 0);
            $restante = (float) $credito['monto'] - $abonado;
            if ($monto > $restante + 0.005) {
                throw new NegocioException('EL ABONO SUPERA LA DEUDA (restante: ' . number_format($restante, 2) . ')');
            }
            $t = $this->getTotalesCaja($caja['id']);
            if ($monto > $t['saldo'] + 0.0001) {
                throw new NegocioException('SALDO DISPONIBLE: ' . number_format($t['saldo'], 2));
            }
            if (empty($fecha)) {
                $fecha = date('Y-m-d');
            }

            $this->insertar(
                "INSERT INTO abonos_compras (abono, fecha, id_credito_compra, id_usuario, id_caja) VALUES (?,?,?,?,?)",
                [$monto, $fecha, $idCreditoCompra, $id_usuario, $caja['id']]
            );
            if ($restante - $monto < 0.1) {
                $this->ejecutar("UPDATE creditos_compras SET estado_credito = 0 WHERE id = ? AND estado_credito = 1", [$idCreditoCompra]);
            }
            return true;
        });
    }

    public function getCredito($idCredito)
    {
        $sql = "SELECT * FROM creditos_compras WHERE id = ?";
        return $this->select($sql, [$idCredito]);
    }
    public function actualizarCreditoCompras($estado, $idCreditoCompra)
    {
        $sql = "UPDATE creditos_compras SET estado_credito = ? WHERE id = ?";
        $array = array($estado, $idCreditoCompra);
        return $this->save($sql, $array);
    }
    public function registrarCompraCompleta($items, $fecha, $hora, $metodo, $serie, $idproveedor, $idusuario)
    {
        return $this->transaccion(function () use ($items, $fecha, $hora, $metodo, $serie, $idproveedor, $idusuario) {
            $caja = $this->exigirCajaAbierta($idusuario);
            $metodo = strtoupper(trim((string) $metodo));
            if ($metodo !== 'CONTADO' && $metodo !== 'CREDITO') {
                throw new NegocioException('METODO DE PAGO NO VALIDO');
            }

            $lista = self::normalizarCarrito($items);
            $productos = [];
            $total = 0;
            foreach ($lista as $idProducto => $item) {
                $prod = $this->getProducto($idProducto);
                if (!$prod) {
                    throw new NegocioException('PRODUCTO NO ENCONTRADO: ' . $idProducto);
                }
                $productos[] = [
                    'id' => $prod['id'],
                    'nombre' => $prod['descripcion'],
                    'precio' => $prod['precio_compra'],
                    'cantidad' => $item['cantidad']
                ];
                $total += $prod['precio_compra'] * $item['cantidad'];
            }

            if ($metodo === 'CONTADO') {
                $t = $this->getTotalesCaja($caja['id']);
                if ($t['saldo'] + 0.0001 < $total) {
                    throw new NegocioException('SALDO DISPONIBLE: ' . MONEDA . number_format($t['saldo'], 2));
                }
            }

            $idCompra = $this->insertar(
                "INSERT INTO compras (productos, total, fecha, hora, metodo, serie, id_proveedor, id_usuario, id_caja) VALUES (?,?,?,?,?,?,?,?,?)",
                [json_encode($productos, JSON_UNESCAPED_UNICODE), $total, $fecha, $hora, $metodo, $serie, $idproveedor, $idusuario, $caja['id']]
            );
            if (!is_numeric($idCompra) || $idCompra <= 0) {
                throw new Exception('Error al registrar compra');
            }

            foreach ($productos as $p) {
                $nuevoStock = $this->aumentarStock($p['id'], $p['cantidad']);
                $this->registrarMovimiento('Compra N°: ' . $idCompra . ' - ' . $metodo, 'entrada', $p['cantidad'], $nuevoStock, $p['id'], $idusuario);
            }

            if ($metodo === 'CREDITO') {
                $this->registrarCredito($total, $fecha, $hora, $idproveedor, $idusuario, $idCompra);
            }
            return $idCompra;
        });
    }

    public function anularCompraCompleta($idCompra, $idUsuario)
    {
        return $this->transaccion(function () use ($idCompra, $idUsuario) {
            $compra = $this->select("SELECT * FROM compras WHERE id = ?", [$idCompra]);
            if (empty($compra)) {
                throw new NegocioException('COMPRA NO ENCONTRADA');
            }
            if (!empty($compra['id_caja'])) {
                $cajaCompra = $this->getCajaPorId($compra['id_caja'], true);
            }
            $compra = $this->select("SELECT * FROM compras WHERE id = ? FOR UPDATE", [$idCompra]);
            if ((int) $compra['estado'] !== 1) {
                throw new NegocioException('LA COMPRA YA ESTA ANULADA');
            }

            if ($compra['metodo'] === 'CONTADO') {
                if (empty($cajaCompra) || (int) $cajaCompra['estado'] !== 1) {
                    throw new NegocioException('NO SE PUEDE ANULAR: LA COMPRA PERTENECE A UNA CAJA YA CERRADA');
                }
            } else {
                $credito = $this->select("SELECT * FROM creditos_compras WHERE id_compra = ? FOR UPDATE", [$idCompra]);
                if (!empty($credito)) {
                    $abonado = (float) ($this->getAbonoCredito($credito['id'])['total'] ?? 0);
                    if ($abonado > 0) {
                        throw new NegocioException('NO SE PUEDE ANULAR: EL CREDITO YA TIENE ABONOS PAGADOS');
                    }
                    $this->ejecutar("UPDATE creditos_compras SET estado_credito = 2 WHERE id = ?", [$credito['id']]);
                }
            }

            $filas = $this->ejecutar("UPDATE compras SET estado = 0 WHERE id = ? AND estado = 1", [$idCompra]);
            if ($filas !== 1) {
                throw new NegocioException('LA COMPRA YA ESTA ANULADA');
            }

            $productos = json_decode($compra['productos'], true);
            if (is_array($productos)) {
                $agrupado = [];
                foreach ($productos as $prod) {
                    $agrupado[(int) $prod['id']] = ($agrupado[(int) $prod['id']] ?? 0) + (int) $prod['cantidad'];
                }
                ksort($agrupado);
                foreach ($agrupado as $idProducto => $cantidad) {
                    try {
                        $nuevoStock = $this->descontarStock($idProducto, $cantidad, false);
                    } catch (NegocioException $e) {
                        throw new NegocioException('NO SE PUEDE ANULAR LA COMPRA, ya se vendio parte de la mercancia. ' . $e->getMessage());
                    }
                    $this->registrarMovimiento('Devolución Compra N°: ' . $idCompra, 'salida', $cantidad, $nuevoStock, $idProducto, $idUsuario);
                }
            }
            return true;
        });
    }
}
