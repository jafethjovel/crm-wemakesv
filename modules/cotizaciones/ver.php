<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$id = (int)($_GET['id'] ?? 0);
$cot = dbFetch("SELECT c.*, cl.nombre as cliente_nombre, cl.apellido as cliente_apellido, cl.nit, cl.email as cliente_email, cl.direccion as cliente_dir, CONCAT(u.nombre,' ',u.apellido) as vendedor FROM cotizaciones c LEFT JOIN clientes cl ON cl.id=c.cliente_id LEFT JOIN users u ON u.id=c.user_id WHERE c.id=?", [$id]);
if (!$cot) redirect(APP_URL . '/modules/cotizaciones/', 'error', 'No encontrada.');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'convertir' && $cot->estado !== 'convertida') {
        $ym    = date('Ym');
        $count = dbFetch("SELECT COUNT(*) as c FROM ventas WHERE numero_documento LIKE ?", ["FAC-$ym%"])->c;
        $numero= "FAC-$ym-" . str_pad($count + 1, 5, '0', STR_PAD_LEFT);

        $ventaId = dbInsert('ventas', [
            'numero_documento' => $numero, 'tipo_documento' => 'factura',
            'cliente_id' => $cot->cliente_id, 'user_id' => $_SESSION['user_id'],
            'fecha_venta' => date('Y-m-d'), 'forma_pago' => 'contado', 'estado' => 'pagada',
            'subtotal' => $cot->subtotal, 'descuento' => $cot->descuento,
            'iva_monto' => $cot->iva_monto, 'total' => $cot->total,
            'ganancia' => $cot->total, 'costo_total' => 0, 'notas' => $cot->notas,
            'cotizacion_id' => $cot->id,
        ]);
        $items = dbFetchAll("SELECT * FROM cotizacion_items WHERE cotizacion_id=?", [$id]);
        foreach ($items as $item) {
            dbQuery("INSERT INTO venta_items (venta_id,producto_id,descripcion,cantidad,costo_unitario,precio_unitario,aplica_iva,iva_monto,subtotal,ganancia_item) VALUES (?,?,?,?,?,?,?,?,?,?)",
                [$ventaId, $item->producto_id, $item->descripcion, $item->cantidad, 0, $item->precio_unitario, $item->aplica_iva, $item->iva_monto, $item->subtotal, $item->subtotal]);
        }
        dbUpdate('cotizaciones', ['estado' => 'convertida', 'venta_id' => $ventaId], 'id=?', [$id]);
        redirect(APP_URL . '/modules/ventas/ver.php?id=' . $ventaId, 'success', "Convertida a venta $numero.");
    }

    if ($action === 'enviar') {
        if (!$cot->cliente_email) redirect(APP_URL . '/modules/cotizaciones/ver.php?id=' . $id, 'error', 'El cliente no tiene email.');
        $empresa = [
            'nombre'    => getConfig('empresa_nombre', 'We Make Marketing'),
            'email'     => getConfig('empresa_email', ''),
            'telefono'  => getConfig('empresa_telefono', ''),
        ];
        $subject = "Cotización {$cot->numero} - {$empresa['nombre']}";
        $body    = "Estimado/a " . trim($cot->cliente_nombre . ' ' . $cot->cliente_apellido) . ",\n\n";
        $body   .= "Adjuntamos nuestra cotización {$cot->numero} por \$" . number_format($cot->total, 2) . " USD.\n\n";
        $body   .= "Puede ver y descargar el PDF en: " . APP_URL . "/modules/cotizaciones/pdf.php?id=$id\n\n";
        $body   .= "Saludos cordiales,\n{$empresa['nombre']}\n{$empresa['email']}";

        $headers = "From: {$empresa['nombre']} <{$empresa['email']}>\r\nReply-To: {$empresa['email']}\r\nContent-Type: text/plain; charset=UTF-8";
        $sent    = mail($cot->cliente_email, $subject, $body, $headers);

        if ($sent) {
            dbUpdate('cotizaciones', ['estado' => 'enviada'], 'id=?', [$id]);
            redirect(APP_URL . '/modules/cotizaciones/ver.php?id=' . $id, 'success', "Cotización enviada a {$cot->cliente_email}.");
        } else {
            redirect(APP_URL . '/modules/cotizaciones/ver.php?id=' . $id, 'error', 'Error al enviar email. Verifica la configuración SMTP.');
        }
    }
}

$items  = dbFetchAll("SELECT * FROM cotizacion_items WHERE cotizacion_id=?", [$id]);
$colors = ['borrador'=>'badge-gray','enviada'=>'badge-info','aceptada'=>'badge-success','rechazada'=>'badge-danger','convertida'=>'badge-brand'];
renderHeader('Cotización ' . $cot->numero);
?>
<div id="page-actions">
    <a href="pdf.php?id=<?= $id ?>" class="btn btn-secondary btn-sm" target="_blank"><i class="bi bi-file-pdf"></i> PDF</a>
    <?php if ($cot->cliente_email): ?>
    <form method="POST" style="display:inline" onsubmit="return confirm('¿Enviar por email a <?= h($cot->cliente_email) ?>?')">
        <?= csrfField() ?><input type="hidden" name="action" value="enviar">
        <button class="btn btn-secondary btn-sm"><i class="bi bi-envelope"></i> Enviar</button>
    </form>
    <?php endif; ?>
    <?php if (!in_array($cot->estado, ['convertida','rechazada'])): ?>
    <form method="POST" style="display:inline" onsubmit="return confirm('¿Convertir a venta?')">
        <?= csrfField() ?><input type="hidden" name="action" value="convertir">
        <button class="btn btn-primary btn-sm"><i class="bi bi-arrow-right-circle"></i> Convertir a Venta</button>
    </form>
    <?php endif; ?>
</div>

<div class="grid-2">
<div class="card">
    <div class="card-header">
        <span class="card-title"><?= h($cot->numero) ?></span>
        <span class="badge <?= $colors[$cot->estado] ?? 'badge-gray' ?>"><?= h($cot->estado) ?></span>
    </div>
    <div class="card-body">
        <table style="width:100%">
            <?php $row = fn($l,$val) => "<tr><td class='text-muted' style='width:40%;padding:5px 0'>$l</td><td>" . h($val ?: '—') . "</td></tr>"; ?>
            <?= $row('Fecha', dateFormat($cot->fecha_cotizacion)) ?>
            <?= $row('Válida hasta', $cot->fecha_validez ? dateFormat($cot->fecha_validez) : '—') ?>
            <?= $row('Cliente', trim($cot->cliente_nombre . ' ' . $cot->cliente_apellido) ?: '—') ?>
            <?= $row('Email', $cot->cliente_email) ?>
            <?= $row('Vendedor', $cot->vendedor) ?>
        </table>
    </div>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">Totales</span></div>
    <div class="card-body">
        <table style="width:100%">
            <tr><td class="text-muted" style="padding:6px 0">Subtotal</td><td class="text-right fw-bold"><?= money($cot->subtotal) ?></td></tr>
            <tr><td class="text-muted" style="padding:6px 0">IVA 13%</td><td class="text-right"><?= money($cot->iva_monto) ?></td></tr>
            <tr><td class="text-muted" style="padding:6px 0">Descuento</td><td class="text-right text-danger">-<?= money($cot->descuento) ?></td></tr>
            <tr style="border-top:2px solid var(--border)"><td style="padding:8px 0;font-weight:800;font-size:16px">TOTAL</td><td class="text-right fw-bold text-brand" style="font-size:18px"><?= money($cot->total) ?></td></tr>
        </table>
    </div>
</div>
</div>

<div class="card mt-4">
    <div class="card-header"><span class="card-title">Items</span></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Descripción</th><th class="text-right">Cant.</th><th class="text-right">Precio</th><th class="text-center">IVA</th><th class="text-right">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($items as $i => $item): ?>
            <tr>
                <td class="text-muted"><?= $i+1 ?></td>
                <td><?= h($item->descripcion) ?></td>
                <td class="text-right"><?= $item->cantidad ?></td>
                <td class="text-right"><?= money($item->precio_unitario) ?></td>
                <td class="text-center"><?= $item->aplica_iva ? '✓' : '—' ?></td>
                <td class="text-right fw-bold"><?= money($item->subtotal + $item->iva_monto) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($cot->notas || $cot->terminos): ?>
<div class="card mt-4 card-body">
    <?php if ($cot->notas): ?><p class="text-muted" style="font-size:13px"><strong>Notas:</strong> <?= h($cot->notas) ?></p><?php endif; ?>
    <?php if ($cot->terminos): ?><p class="text-muted" style="font-size:13px;margin-top:8px"><strong>Términos:</strong> <?= h($cot->terminos) ?></p><?php endif; ?>
</div>
<?php endif; ?>

<?php renderFooter(); ?>
