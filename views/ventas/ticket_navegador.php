<?php
// Ticket de venta para imprimir desde el NAVEGADOR del computador donde se esta vendiendo
// (impresora termica de 80 mm instalada en ese computador). No usa la impresora del servidor.
$e = function ($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};
$venta = $data['venta'];
$empresa = $data['empresa'];
$neto = $venta['total'] - $venta['descuento'];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Ticket <?php echo $e($venta['serie']); ?></title>
    <style>
        @page { size: 80mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 3mm 4mm 8mm; width: 80mm; font-family: "Courier New", monospace; font-size: 12px; line-height: 1.25; color: #000; }
        .c { text-align: center; }
        .r { text-align: right; }
        hr { border: 0; border-top: 1px dashed #000; margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 1px 0; }
        td.n { width: 8mm; }
        td.p { width: 22mm; text-align: right; white-space: nowrap; }
        .t { font-weight: bold; font-size: 14px; }
        .anulada { text-align: center; font-weight: bold; font-size: 16px; margin-top: 6px; }
    </style>
</head>

<body>
    <div class="c">
        <strong><?php echo $e($empresa['nombre']); ?></strong><br>
        Nit: <?php echo $e($empresa['ruc']); ?><br>
        Tel: <?php echo $e($empresa['telefono']); ?><br>
        <?php echo $e(strip_tags($empresa['direccion'])); ?><br>
        <?php echo $e($venta['fecha'] . ' ' . $venta['hora']); ?><br>
        Venta N&deg; <?php echo $e($venta['serie']); ?>
    </div>
    <hr>
    <div><?php echo $e($venta['identidad'] . ': ' . $venta['num_identidad']); ?><br><?php echo $e($venta['nombre']); ?></div>
    <hr>
    <table>
        <?php foreach ((array) $data['productos'] as $p) { ?>
            <tr>
                <td class="n"><?php echo $e(rtrim(rtrim(number_format($p['cantidad'], 2, '.', ''), '0'), '.')); ?>x</td>
                <td><?php echo $e($p['descripcion']); ?></td>
                <td class="p"><?php echo $e(MONEDA . number_format($p['precio_venta'] * $p['cantidad'], 2)); ?></td>
            </tr>
        <?php } ?>
    </table>
    <hr>
    <table>
        <?php if ($venta['descuento'] > 0) { ?>
            <tr><td>Descuento</td><td class="r"><?php echo $e(MONEDA . number_format($venta['descuento'], 2)); ?></td></tr>
        <?php } ?>
        <tr class="t"><td>TOTAL</td><td class="r"><?php echo $e(MONEDA . number_format($neto, 2)); ?></td></tr>
        <?php if (!empty($venta['pago']) && $venta['pago'] > 0) { ?>
            <tr><td>Pago con</td><td class="r"><?php echo $e(MONEDA . number_format($venta['pago'], 2)); ?></td></tr>
            <tr><td>Cambio</td><td class="r"><?php echo $e(MONEDA . number_format($venta['pago'] - $neto, 2)); ?></td></tr>
        <?php } ?>
    </table>
    <hr>
    <div class="c">
        <?php echo $e($venta['metodo']); ?><br>
        <?php echo nl2br($e(strip_tags($empresa['mensaje']))); ?>
    </div>
    <?php if ((int) $venta['estado'] === 0) { ?>
        <div class="anulada">VENTA ANULADA</div>
    <?php } ?>
    <script>
        window.addEventListener('load', function () { window.focus(); window.print(); });
    </script>
</body>

</html>
