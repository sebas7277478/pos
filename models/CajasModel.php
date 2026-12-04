<?php
class CajasModel extends Operaciones
{
    public function __construct()
    {
        parent::__construct();
    }

    /** Caja abierta del usuario (sin bloquear). */
    public function getCaja($id_usuario)
    {
        return $this->getCajaAbierta($id_usuario);
    }

    /**
     * Abre una caja. Se bloquea la fila del usuario para que dos clics a la vez
     * (o dos pestañas) no puedan dejar DOS cajas abiertas para el mismo usuario.
     */
    public function abrirCaja($monto, $fecha_apertura, $id_usuario)
    {
        return $this->transaccion(function () use ($monto, $fecha_apertura, $id_usuario) {
            $u = $this->select("SELECT id FROM usuarios WHERE id = ? FOR UPDATE", [$id_usuario]);
            if (empty($u)) {
                throw new NegocioException('USUARIO NO VALIDO');
            }
            if (!empty($this->getCajaAbierta($id_usuario))) {
                throw new NegocioException('LA CAJA YA ESTA ABIERTA');
            }
            $sql = "INSERT INTO cajas (monto_inicial, fecha_apertura, id_usuario) VALUES (?,?,?)";
            return $this->insertar($sql, [$monto, $fecha_apertura, $id_usuario]);
        });
    }

    public function getCajas()
    {
        $sql = "SELECT c.*, u.nombre FROM cajas c INNER JOIN usuarios u ON c.id_usuario = u.id ORDER BY c.fecha_cierre DESC";
        return $this->selectAll($sql);
    }

    /**
     * Registra un gasto en la caja abierta del usuario, validando el saldo
     * con la caja bloqueada (dos gastos simultaneos no pueden pasarse del saldo).
     */
    public function registraGasto($monto, $descripcion, $destino, $id_usuario)
    {
        return $this->transaccion(function () use ($monto, $descripcion, $destino, $id_usuario) {
            $caja = $this->exigirCajaAbierta($id_usuario);
            $t = $this->getTotalesCaja($caja['id']);
            if ($monto > $t['saldo'] + 0.0001) {
                throw new NegocioException('SALDO DISPONIBLE: ' . number_format($t['saldo'], 2));
            }
            return $this->registrarGasto($monto, $descripcion, $destino, $id_usuario, $caja['id']);
        });
    }

    public function getGastos()
    {
        $sql = "SELECT * FROM gastos";
        return $this->selectAll($sql);
    }

    /** Totales de la caja abierta del usuario (o ceros si no tiene). */
    public function getTotalesUsuario($id_usuario)
    {
        $caja = $this->getCajaAbierta($id_usuario);
        if (empty($caja)) {
            return ['egresos' => 0, 'ingresos' => 0, 'montoInicial' => 0, 'gastos' => 0, 'saldo' => 0, 'totalVentas' => 0];
        }
        return $this->getTotalesCaja($caja['id']);
    }

    /**
     * Cierra la caja abierta del usuario. La fila de la caja se bloquea, asi que una
     * venta que llegue "al mismo tiempo" o entra antes del cierre (y se cuenta) o
     * es rechazada (caja cerrada). Nunca queda a medias.
     */
    public function cerrarCaja($id_usuario, $fecha_cierre)
    {
        return $this->transaccion(function () use ($id_usuario, $fecha_cierre) {
            $caja = $this->exigirCajaAbierta($id_usuario, 'NO HAY UNA CAJA ABIERTA');
            $t = $this->getTotalesCaja($caja['id']);

            $filas = $this->ejecutar(
                "UPDATE cajas SET fecha_cierre = ?, monto_final = ?, total_ventas = ?, egresos = ?, gastos = ?, estado = 0
                 WHERE id = ? AND estado = 1",
                [$fecha_cierre, $t['saldo'], $t['totalVentas'], $t['egresos'], $t['gastos'], $caja['id']]
            );
            if ($filas !== 1) {
                throw new NegocioException('LA CAJA YA FUE CERRADA');
            }
            // (ya no se toca el campo "apertura": cada movimiento pertenece a su caja por id_caja)
            return $t;
        });
    }

    public function getHistorialCajas($idCaja)
    {
        return $this->select("SELECT * FROM cajas WHERE id = ?", [$idCaja]);
    }
}
