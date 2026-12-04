<?php
class CreditosModel extends Operaciones
{
    const ESTADO_COMPLETADO = 0;
    const ESTADO_PENDIENTE = 1;
    const ESTADO_ANULADO = 2;

    public function __construct()
    {
        parent::__construct();
    }

    public function getCreditos()
    {
        $sql = "SELECT cr.*, cl.nombre, 
                COALESCE((SELECT SUM(abono) FROM abonos WHERE id_credito = cr.id), 0) AS abonado,
                (cr.monto - COALESCE((SELECT SUM(abono) FROM abonos WHERE id_credito = cr.id), 0)) AS restante
                FROM creditos cr 
                INNER JOIN ventas v ON cr.id_venta = v.id 
                INNER JOIN clientes cl ON v.id_cliente = cl.id";
        return $this->selectAll($sql);
    }

    public function getTotalAbonado($idCredito)
    {
        $sql = "SELECT SUM(abono) AS total FROM abonos WHERE id_credito = ?";
        $res = $this->select($sql, [$idCredito]);
        return $res['total'] ?? 0;
    }

    public function buscarPorNombre($valor)
    {
        $sql = "SELECT cr.*, cl.id AS id_cliente, cl.nombre, cl.telefono, cl.direccion, 
                COALESCE((SELECT SUM(abono) FROM abonos WHERE id_credito = cr.id), 0) AS abonado
                FROM creditos cr
                INNER JOIN ventas v ON cr.id_venta = v.id
                INNER JOIN clientes cl ON v.id_cliente = cl.id
                WHERE cl.nombre LIKE ? AND cr.estado = ?
                LIMIT 10";
        return $this->selectAll($sql, ["%$valor%", self::ESTADO_PENDIENTE]);
    }

    /**
     * Abono a UN credito. Requiere caja abierta del que cobra: el abono entra en SU caja.
     * El credito queda bloqueado, asi dos abonos simultaneos no pueden pasarse de la deuda.
     */
    public function registrarAbono($monto, $idCredito, $id_usuario)
    {
        return $this->transaccion(function () use ($monto, $idCredito, $id_usuario) {
            $caja = $this->exigirCajaAbierta($id_usuario, 'NO PUEDES COBRAR: TU CAJA ESTA CERRADA');

            $credito = $this->select("SELECT * FROM creditos WHERE id = ? FOR UPDATE", [$idCredito]);
            if (empty($credito) || (int) $credito['estado'] !== self::ESTADO_PENDIENTE) {
                throw new NegocioException('EL CREDITO NO ESTA PENDIENTE');
            }
            $restante = (float) $credito['monto'] - (float) $this->getTotalAbonado($idCredito);
            if ($monto > $restante + 0.005) {
                throw new NegocioException('EL ABONO SUPERA LA DEUDA (restante: ' . number_format($restante, 2) . ')');
            }

            $this->insertar("INSERT INTO abonos (abono, id_credito, id_usuario, id_caja) VALUES (?,?,?,?)", [$monto, $idCredito, $id_usuario, $caja['id']]);

            if ($restante - $monto < 0.01) {
                $this->ejecutar("UPDATE creditos SET estado = ? WHERE id = ? AND estado = ?", [self::ESTADO_COMPLETADO, $idCredito, self::ESTADO_PENDIENTE]);
            }
            return true;
        });
    }

    public function getCredito($idCredito)
    {
        $sql = "SELECT cr.*, v.productos, cl.identidad, cl.num_identidad, cl.nombre, cl.telefono, cl.direccion FROM creditos cr INNER JOIN ventas v ON cr.id_venta = v.id INNER JOIN clientes cl ON v.id_cliente = cl.id WHERE cr.id = ?";
        return $this->select($sql, [(int) $idCredito]);
    }

    public function actualizarCredito($estado, $idCredito)
    {
        $sql = "UPDATE creditos SET estado = ? WHERE id = ?";
        $array = array($estado, $idCredito);
        return $this->save($sql, $array);
    }

    public function getAbonos($idCredito)
    {
        $sql = "SELECT * FROM abonos WHERE id_credito = ?";
        return $this->selectAll($sql, [(int) $idCredito]);
    }

    public function getHistorialAbonos()
    {
        $sql = "SELECT a.*, cli.num_identidad FROM abonos a INNER JOIN creditos c ON a.id_credito = c.id INNER JOIN ventas v ON c.id_venta = v.id INNER JOIN clientes cli ON v.id_cliente = cli.id";
        return $this->selectAll($sql);
    }

    public function getResumenDeudaCliente($idCliente)
    {
        // Deuda restante actual (solo créditos pendientes)
        $sql = "SELECT 
            COALESCE(SUM(c.monto - COALESCE((
                SELECT SUM(a.abono) 
                FROM abonos a 
                WHERE a.id_credito = c.id
            ), 0)), 0) as deuda_restante
        FROM creditos c
        INNER JOIN ventas v ON c.id_venta = v.id
        WHERE v.id_cliente = ? 
        AND c.estado = 1";

        $data = $this->select($sql, [$idCliente]);

        // Obtener el último abono realizado
        $ultimoAbono = $this->getUltimoAbonoCliente($idCliente);

        return [
            'ultimo_abono' => $ultimoAbono,
            'deuda_restante' => $data['deuda_restante'] ?? 0
        ];
    }

    public function getUltimoAbonoCliente($idCliente)
    {
        $sql = "SELECT SUM(a.abono) as monto_abonado, MAX(a.fecha) as fecha_abono
            FROM abonos a
            INNER JOIN creditos c ON a.id_credito = c.id
            INNER JOIN ventas v ON c.id_venta = v.id
            WHERE v.id_cliente = ?
            AND a.fecha = (
                SELECT MAX(a2.fecha)
                FROM abonos a2
                INNER JOIN creditos c2 ON a2.id_credito = c2.id
                INNER JOIN ventas v2 ON c2.id_venta = v2.id
                WHERE v2.id_cliente = ?
            )";

        $res = $this->select($sql, [$idCliente, $idCliente]);
        return $res['monto_abonado'] ?? 0;
    }

    public function getCreditosActivosPorCliente($idCliente)
    {
        $sql = "SELECT cr.* 
                FROM creditos cr 
                INNER JOIN ventas v ON cr.id_venta = v.id 
                WHERE v.id_cliente = ? AND cr.estado = ?
                ORDER BY cr.id ASC";
        return $this->selectAll($sql, [$idCliente, self::ESTADO_PENDIENTE]);
    }

    public function getDeudaTotalCliente($idCliente)
    {
        $sql = "SELECT (SUM(cr.monto) - 
                COALESCE((SELECT SUM(a.abono) FROM abonos a 
                          INNER JOIN creditos c2 ON a.id_credito = c2.id 
                          INNER JOIN ventas v2 ON c2.id_venta = v2.id 
                          WHERE v2.id_cliente = ? AND c2.estado = ?), 0)) AS deuda_total
                FROM creditos cr
                INNER JOIN ventas v ON cr.id_venta = v.id
                WHERE v.id_cliente = ? AND cr.estado = ?";
        $res = $this->select($sql, [$idCliente, self::ESTADO_PENDIENTE, $idCliente, self::ESTADO_PENDIENTE]);
        return $res['deuda_total'] ?? 0;
    }

    public function getCliente($idCliente)
    {
        $sql = "SELECT cl.* FROM clientes cl WHERE cl.id = ?";
        return $this->select($sql, [(int) $idCliente]);
    }

    public function getCreditosActivosConAbonos($idCliente)
    {
        $sql = "SELECT 
                cr.id,
                cr.monto,
                cr.id_venta,
                cr.fecha,
                COALESCE((SELECT SUM(a.abono) FROM abonos a WHERE a.id_credito = cr.id), 0) AS abonado,
                (cr.monto - COALESCE((SELECT SUM(a.abono) FROM abonos a WHERE a.id_credito = cr.id), 0)) AS restante
            FROM creditos cr 
            INNER JOIN ventas v ON cr.id_venta = v.id 
            WHERE v.id_cliente = ? AND cr.estado = ?
            ORDER BY cr.id ASC";

        return $this->selectAll($sql, [$idCliente, self::ESTADO_PENDIENTE]);
    }

    /**
     * Abono "global": reparte $monto entre los creditos pendientes del cliente (del mas
     * antiguo al mas nuevo). Todo en una transaccion, con la caja del cajero y los creditos
     * bloqueados; rechaza montos mayores a la deuda total.
     */
    public function registrarAbonosGlobalmente($idCliente, $monto, $id_usuario)
    {
        return $this->transaccion(function () use ($idCliente, $monto, $id_usuario) {
            $caja = $this->exigirCajaAbierta($id_usuario, 'NO PUEDES COBRAR: TU CAJA ESTA CERRADA');

            // ids pendientes del cliente (sin bloquear) y luego se bloquean solo los creditos, en orden
            $ids = array_column($this->selectAll(
                "SELECT cr.id FROM creditos cr INNER JOIN ventas v ON cr.id_venta = v.id WHERE v.id_cliente = ? AND cr.estado = ? ORDER BY cr.id",
                [$idCliente, self::ESTADO_PENDIENTE]
            ), 'id');
            if (empty($ids)) {
                throw new NegocioException('El cliente no tiene créditos activos');
            }
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $creditos = $this->selectAll(
                "SELECT id, monto, estado FROM creditos WHERE id IN ($ph) ORDER BY id FOR UPDATE", $ids
            );

            $pendientes = [];
            $deudaTotal = 0;
            foreach ($creditos as $cr) {
                if ((int) $cr['estado'] !== self::ESTADO_PENDIENTE) {
                    continue;
                }
                $restante = (float) $cr['monto'] - (float) $this->getTotalAbonado($cr['id']);
                if ($restante > 0.005) {
                    $pendientes[] = ['id' => $cr['id'], 'restante' => $restante];
                    $deudaTotal += $restante;
                }
            }
            if (empty($pendientes)) {
                throw new NegocioException('El cliente no tiene créditos activos');
            }
            if ($monto > $deudaTotal + 0.005) {
                throw new NegocioException('EL ABONO SUPERA LA DEUDA (deuda: ' . number_format($deudaTotal, 2) . ')');
            }

            $porAplicar = $monto;
            foreach ($pendientes as $cr) {
                if ($porAplicar <= 0.004) {
                    break;
                }
                $aplicado = min($cr['restante'], $porAplicar);
                $this->insertar("INSERT INTO abonos (abono, id_credito, id_usuario, id_caja) VALUES (?,?,?,?)", [$aplicado, $cr['id'], $id_usuario, $caja['id']]);
                if ($cr['restante'] - $aplicado < 0.01) {
                    $this->ejecutar("UPDATE creditos SET estado = ? WHERE id = ? AND estado = ?", [self::ESTADO_COMPLETADO, $cr['id'], self::ESTADO_PENDIENTE]);
                }
                $porAplicar -= $aplicado;
            }
            return true;
        });
    }
}
