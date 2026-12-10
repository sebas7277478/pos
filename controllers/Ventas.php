<?php
require 'vendor/autoload.php';

require __DIR__ . '/ticket/autoload.php';

use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;

use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Ventas extends Controller
{
    private $id_usuario;
    public function __construct()
    {
        parent::__construct();
        session_start();
        if (empty($_SESSION['id_usuario'])) {
            header('Location: ' . BASE_URL);
            exit;
        }
        if (!verificar('ventas')) {
            header('Location: ' . BASE_URL . 'admin/permisos');
            exit;
        }
        $this->id_usuario = $_SESSION['id_usuario'];
    }
    public function index()
    {
        $data['title'] = 'Ventas';
        $data['script'] = 'ventas.js';
        $data['busqueda'] = 'busqueda.js';
        $data['carrito'] = 'posVenta';
        $resultSerie = $this->model->getSerie();
        $serie = ($resultSerie['total'] == null) ? 1 : $resultSerie['total'] + 1;
        $data['serie'] = $this->generate_numbers($serie, 1, 8);
        $this->views->getView('ventas', 'index', $data);
    }

    public function registrarVenta()
    {
        header('Content-Type: application/json; charset=utf-8');
        $json = file_get_contents('php://input');
        $datos = json_decode($json, true);

        if (empty($datos['productos']) || !is_array($datos['productos'])) {
            echo json_encode(['msg' => 'CARRITO VACÍO', 'type' => 'warning']);
            return;
        }
        // Sin cliente elegido (vacío) la venta se registra al "Consumidor final" (DIAN 222222222222);
        // eso lo resuelve el modelo. Lo que no se acepta es un id que no sea un número.
        if (!empty($datos['idCliente']) && !is_numeric($datos['idCliente'])) {
            echo json_encode(['msg' => 'CLIENTE NO VÁLIDO', 'type' => 'warning']);
            return;
        }

        $productosParaModelo = [];
        foreach ($datos['productos'] as $p) {
            $productosParaModelo[] = [
                'id' => $p['id'] ?? null,
                'cantidad' => $p['cantidad'] ?? 0,
                'precio' => $p['precio'] ?? null
            ];
        }

        $datosVenta = [
            'metodo' => $datos['metodo'] ?? '',
            'descuento' => !empty($datos['descuento']) ? $datos['descuento'] : 0,
            'idCliente' => !empty($datos['idCliente']) ? (int) $datos['idCliente'] : 0,
            'pago' => $datos['pago'] ?? 0
        ];

        // La venta (caja, stock, detalle, credito) se guarda en UNA transaccion.
        try {
            $idVenta = $this->model->procesarVentaEfectiva($datosVenta, $productosParaModelo, $this->id_usuario);
        } catch (Throwable $e) {
            echo json_encode($this->respuestaError($e, 'ERROR AL GENERAR LA VENTA'));
            return;
        }

        // La venta YA esta guardada. Si la impresora falla, solo se avisa:
        // el cajero debe recibir "success" para que se limpie el carrito.
        $respuesta = ['msg' => 'VENTA GENERADA', 'type' => 'success', 'idVenta' => $idVenta];
        // Serie de la próxima venta, para actualizar la pantalla sin recargarla.
        $resultSerie = $this->model->getSerie();
        $respuesta['siguienteSerie'] = $this->generate_numbers(((int) $resultSerie['total']) + 1, 1, 8)[0];
        if (!empty($datos['impresion'])) {
            $nivel = ob_get_level();
            ob_start();
            try {
                $this->imprimirTicket($idVenta);
            } catch (Throwable $e) {
                error_log('[POS] No se pudo imprimir la venta ' . $idVenta . ': ' . $e->getMessage());
                $respuesta['msg'] = 'VENTA GENERADA (no se pudo imprimir el ticket)';
            }
            while (ob_get_level() > $nivel) {
                ob_end_clean();
            }
        }
        echo json_encode($respuesta);
    }

    public function reporte($datos)
    {
        ob_start();

        $array = explode(',', $datos);
        $tipo = $array[0];
        $idVenta = $array[1];

        $data['venta'] = $this->model->getVenta($idVenta);

        if (empty($data['venta'])) {
            echo 'Pagina no Encontrada';
            exit;
        }

        $data['productos'] = $this->model->getDetalleVenta($idVenta);

        if ($tipo == 'ticked') {
            $this->impresionDirecta($idVenta);
            //$dompdf->setPaper(array(0, 0, 222, 841), 'portrait');
        } else {
            $data['title'] = 'Reporte';
            $data['empresa'] = $this->model->getEmpresa();
            $this->views->getView('ventas', $tipo, $data);
            $html = ob_get_clean();
            $dompdf = new Dompdf();
            $options = $dompdf->getOptions();
            $options->set('isJavascriptEnabled', true);
            $options->set('isRemoteEnabled', true);
            $dompdf->setOptions($options);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'vertical');
            // Render the HTML as PDF
            $dompdf->render();

            // Output the generated PDF to Browser
            $dompdf->stream('reporte.pdf', array('Attachment' => false));
        }
    }

    public function listarServerSide()
    {
        header('Content-Type: application/json; charset=utf-8');
        // Búsqueda, orden y paginación en SQL (el buscador de la tabla ahora sí funciona).
        $respuesta = $this->model->paginarDataTables(
            "v.id, v.fecha, v.hora, v.total, c.nombre, v.serie, v.metodo, v.estado,
             (SELECT SUM(ganancia) FROM venta_detalle WHERE id_venta = v.id) AS ganancia_total",
            "FROM ventas v INNER JOIN clientes c ON c.id = v.id_cliente WHERE 1=1",
            array(),
            array(
                'fecha' => 'v.fecha',
                'hora' => 'v.hora',
                'total' => 'v.total',
                'nombre' => 'c.nombre',
                'serie' => 'v.serie',
                'metodo' => 'v.metodo',
            ),
            'v.id DESC',
            $_POST
        );

        foreach ($respuesta['data'] as &$v) {
            $v['ganancia'] = number_format($v['ganancia_total'] ?? 0, 2);
            $id = (int) $v['id'];
            if ($v['estado'] == 1) {
                $v['acciones'] = '<div><a class="btn btn-warning" title="Anular" onclick="anularVenta(' . $id . ')"><i class="fas fa-trash"></i></a><a class="btn btn-danger" title="Reporte" onclick="verReporte(' . $id . ')"><i class="fas fa-file-pdf"></i></a></div>';
            } else {
                $v['acciones'] = '<div><span class="badge bg-info">Anulado</span><a class="btn btn-danger" title="Reporte" onclick="verReporte(' . $id . ')"><i class="fas fa-file-pdf"></i></a></div>';
            }
        }
        unset($v);

        echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
        die();
    }


    public function anular($idVenta)
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!is_numeric($idVenta)) {
            echo json_encode(['msg' => 'ID inválido', 'type' => 'error']);
            return;
        }

        try {
            $this->model->anularVentaCompleta((int) $idVenta, $this->id_usuario);
            echo json_encode(['msg' => 'VENTA ANULADA', 'type' => 'success']);
        } catch (Throwable $e) {
            echo json_encode($this->respuestaError($e, 'ERROR AL ANULAR LA VENTA'));
        }
    }


    // Endpoint del ticket (lo llama el navegador)
    public function impresionDirecta($idVenta)
    {
        $this->imprimirTicket($idVenta);
        exit;
    }

    private function imprimirTicket($idVenta)
    {
        $empresa = $this->model->getEmpresa();
        $venta = $this->model->getVenta($idVenta);
        $nombre_impresora = NOMBRE_IMPRESORA;
        $connector = new WindowsPrintConnector($nombre_impresora);
        $printer = new Printer($connector);

        # Vamos a alinear al centro lo próximo que imprimamos
        $printer->setJustification(Printer::JUSTIFY_CENTER);

        $printer->text($empresa['nombre'] . "\n");
        $printer->text('Nit: ' . $empresa['ruc'] . "\n");
        $printer->text('Telefono: ' . $empresa['telefono'] . "\n");
        $printer->text('Dirección: ' . strip_tags($empresa['direccion']) . "\n");
        #La fecha también
        $printer->text(date("Y-m-d H:i:s") . "\n\n");

        #Datos del cliente
        $printer->text('Datos del Cliente' . "\n");
        $printer->text('--------------------' . "\n");
        /*Alinear a la izquierda para la cantidad y el nombre*/
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text($venta['identidad'] . ': ' . $venta['num_identidad'] . "\n\n");

        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->text('Detalles del Producto' . "\n");
        $printer->text('--------------------' . "\n");
        $productos = $this->model->getDetalleVenta($idVenta);
        if (!is_array($productos)) {
            $productos = [];
        }
        foreach ($productos as $producto) {
            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text(
                $producto['cantidad'] . " x " . $producto['descripcion']
            );

            $printer->setJustification(Printer::JUSTIFY_RIGHT);
            $printer->text(
                MONEDA . number_format($producto['precio_venta'], 2) . "\n"
            );
        }


        $printer->text("--------\n");
        $printer->text("Descuento: " . MONEDA . number_format($venta['descuento'], 2) . "\n");
        $printer->text("--------\n");
        $printer->text("TOTAL: " . MONEDA . number_format($venta['total'] - $venta['descuento'], 2) . "\n");
        if (!empty($venta['pago']) && $venta['pago'] > 0) {
            $printer->text("--------\n");
            $printer->text("Pago con: " . MONEDA . number_format($venta['pago'], 2) . "\n");
            $printer->text("--------\n");
            $printer->text("Cambio: " . MONEDA . number_format($venta['pago'] - ($venta['total'] - $venta['descuento']), 2) . "\n\n");
            $printer->text("--------\n");
        }
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->text($venta['metodo'] . "\n");
        $printer->text(strip_tags($empresa['mensaje']));
        $printer->feed(3);
        $printer->cut();
        $printer->pulse();
        $printer->close();
    }

    public function verificarStock($idProducto)
    {
        $data = $this->model->getProducto($idProducto);
        echo json_encode($data);
        die();
    }

    function generate_numbers($start, $count, $digits)
    {
        $result = array();
        for ($n = $start; $n < $start + $count; $n++) {
            $result[] = str_pad($n, $digits, "0", STR_PAD_LEFT);
        }
        return $result;
    }

    // ENVIAR TICKET AL CORREO DEL CLIENTE
    public function enviarCorreo($idVenta)
    {
        $data['empresa'] = $this->model->getEmpresa();
        $data['venta'] = $this->model->getVenta($idVenta);
        ob_start();
        $data['title'] = 'Reporte';
        $this->views->getView('ventas', 'ticket_cliente', $data);
        $html = ob_get_clean();
        if (!empty($data)) {
            $mail = new PHPMailer(true);
            try {
                //Server settings
                //$mail->SMTPDebug = SMTP::DEBUG_SERVER;                      //Enable verbose debug output
                $mail->SMTPDebug = 0;                      //Enable verbose debug output
                $mail->isSMTP();                                            //Send using SMTP
                $mail->Host = HOST_SMTP;                     //Set the SMTP server to send through
                $mail->SMTPAuth = true;                                   //Enable SMTP authentication
                $mail->Username = USER_SMTP;                     //SMTP username
                $mail->Password = CLAVE_SMTP;                               //SMTP password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;            //Enable implicit TLS encryption
                $mail->Port = PUERTO_SMTP;                                    //TCP port to connect to; use 587 if you have set `SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS`

                //Recipients
                $mail->setFrom($data['empresa']['correo'], $data['empresa']['nombre']);
                $mail->addAddress($data['venta']['correo']);

                //Content
                $mail->isHTML(true);
                $mail->CharSet = 'UTF-8';                                  //Set email format to HTML
                $mail->Subject = 'Comprobante - ' . TITLE;
                $mail->Body = $html;

                $mail->send();

                $res = array('msg' => 'CORREO ENVIADO CON LOS DATOS DE LA VENTA', 'type' => 'success');
            } catch (Exception $e) {
                $res = array('msg' => 'ERROR AL ENVIAR EL CORREO: ' . $mail->ErrorInfo, 'type' => 'error');
            }
        } else {
            $res = array('msg' => 'VENTA NO ENCONTRADA', 'type' => 'warning');
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        die();
    }

    public function gananciasDiarias()
    {
        $data = $this->model->getGananciaDiaria();
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        die();
    }

    public function gananciasMensuales()
    {
        $data = $this->model->getGananciaMensual();
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        die();
    }

    public function gananciaHoy()
    {
        $data = $this->model->getGananciaHoy();
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        die();
    }

    public function exportarExcel()
    {
        if ($_SESSION['rol'] != 1) {
            http_response_code(403);
            exit('Acceso denegado');
        }

        $desde = $_GET['desde'] ?? date('Y-m-01');
        $hasta = $_GET['hasta'] ?? date('Y-m-d');

        // Ventas del rango
        $ventas = $this->model->listarPorFechas($desde, $hasta);

        // 👉 GANANCIA TOTAL USANDO EL MODELO
        $ganancia = $this->model->gananciaPorFechas($desde, $hasta);

        $this->generarExcelVentas($ventas, $ganancia['ganancia'], $desde, $hasta);
    }

    private function generarExcelVentas(array $ventas, float $gananciaTotal, string $desde, string $hasta)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Reporte Ventas');

        // =============================
        // ENCABEZADO
        // =============================
        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', 'REPORTE DE VENTAS');

        $sheet->mergeCells('A2:H2');
        $sheet->setCellValue('A2', "Desde: $desde  |  Hasta: $hasta");

        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal('center');

        // =============================
        // CABECERAS TABLA
        // =============================
        $fila = 4;

        $cabeceras = [
            'Fecha',
            'Hora',
            'Total',
            'Cliente',
            'Serie',
            'Método',
            'Ganancia',
            'Estado'
        ];

        $col = 'A';
        foreach ($cabeceras as $texto) {
            $sheet->setCellValue($col . $fila, $texto);
            $sheet->getStyle($col . $fila)->getFont()->setBold(true);
            $sheet->getStyle($col . $fila)->getAlignment()->setHorizontal('center');
            $col++;
        }

        // =============================
        // DATOS
        // =============================
        $fila++;

        foreach ($ventas as $venta) {

            $sheet->setCellValue("A{$fila}", $venta['fecha']);
            $sheet->setCellValue("B{$fila}", $venta['hora']);
            $sheet->setCellValue("C{$fila}", $venta['total']);
            $sheet->setCellValue("D{$fila}", $venta['cliente']);
            $sheet->setCellValue("E{$fila}", $venta['serie']);
            $sheet->setCellValue("F{$fila}", $venta['metodo']);
            $sheet->setCellValue("G{$fila}", $venta['ganancia']);
            $sheet->setCellValue("H{$fila}", $venta['estado'] == 1 ? 'ACTIVO' : 'ANULADO');

            $fila++;
        }

        // =============================
        // GANANCIA TOTAL
        // =============================
        $fila += 1;

        $sheet->mergeCells("A{$fila}:F{$fila}");
        $sheet->setCellValue("A{$fila}", 'GANANCIA TOTAL');
        $sheet->setCellValue("G{$fila}", number_format($gananciaTotal, 2));

        $sheet->getStyle("A{$fila}:G{$fila}")->getFont()->setBold(true);

        // =============================
        // AJUSTES
        // =============================
        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        // =============================
        // DESCARGA
        // =============================
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="reporte_ventas_' . $desde . '_al_' . $hasta . '.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function migrarGananciasAntiguas()
    {
        $ventas = $this->model->getVentasSinDetalle(1000);

        if (empty($ventas)) {
            echo '✔ Migración completa';
            die();
        }

        foreach ($ventas as $venta) {

            $productos = json_decode($venta['productos'], true);

            if (!is_array($productos)) continue;

            foreach ($productos as $p) {

                $precioCompra = $this->model->getPrecioCompra($p['id']);
                $ganancia = ($p['precio'] - $precioCompra) * $p['cantidad'];

                $this->model->guardarDetalleVenta([
                    'id_venta'      => $venta['id'],
                    'id_producto'   => $p['id'],
                    'cantidad'      => $p['cantidad'],
                    'precio_venta'  => $p['precio'],
                    'precio_compra' => $precioCompra,
                    'ganancia'      => $ganancia
                ]);
            }
        }

        echo '✔ Lote migrado correctamente';
        die();
    }
}
