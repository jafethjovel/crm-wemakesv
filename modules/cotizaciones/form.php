<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$clientes  = dbFetchAll("SELECT * FROM clientes WHERE activo=1 ORDER BY nombre");
$productos = dbFetchAll("SELECT * FROM productos WHERE activo=1 ORDER BY nombre");
$clienteId = (int)($_GET['cliente_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $ym    = date('Ym');
    $count = dbFetch("SELECT COUNT(*) as c FROM cotizaciones WHERE numero LIKE ?", ["COT-$ym%"])->c;
    $numero= "COT-$ym-" . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
    $validezDias = (int)getConfig('cotizacion_validez_dias', '15');

    $subtotal = 0; $iva = 0;
    $descs = $_POST['descripcion'] ?? [];
    foreach ($descs as $i => $desc) {
        if (!trim($desc)) continue;
        $qty   = (float)($_POST['cantidad'][$i] ?? 1);
        $price = (float)($_POST['precio'][$i] ?? 0);
        $apIva = isset($_POST['aplica_iva'][$i]);
        $base  = $qty * $price;
        $ivaAmt= $apIva ? round($base * IVA, 2) : 0;
        $subtotal += $base; $iva += $ivaAmt;
    }
    $descuento = (float)($_POST['descuento'] ?? 0);
    $total     = $subtotal + $iva - $descuento;

    $fecha = $_POST['fecha_cotizacion'];
    $cotId = dbInsert('cotizaciones', [
        'numero'           => $numero,
        'cliente_id'       => $_POST['cliente_id'] ?: null,
        'user_id'          => $_SESSION['user_id'],
        'fecha_cotizacion' => $fecha,
        'fecha_validez'    => date('Y-m-d', strtotime($fecha . " +$validezDias days")),
        'estado'           => 'borrador',
        'subtotal'         => $subtotal,
        'descuento'        => $descuento,
        'iva_monto'        => $iva,
        'total'            => $total,
        'notas'            => $_POST['notas'] ?? '',
        'terminos'         => $_POST['terminos'] ?? '',
    ]);

    foreach ($descs as $i => $desc) {
        if (!trim($desc)) continue;
        $qty   = (float)($_POST['cantidad'][$i] ?? 1);
        $price = (float)($_POST['precio'][$i] ?? 0);
        $apIva = isset($_POST['aplica_iva'][$i]);
        $base  = $qty * $price;
        $ivaAmt= $apIva ? round($base * IVA, 2) : 0;
        dbQuery("INSERT INTO cotizacion_items (cotizacion_id,producto_id,descripcion,cantidad,precio_unitario,aplica_iva,iva_monto,subtotal) VALUES (?,?,?,?,?,?,?,?)",
            [$cotId, $_POST['producto_id'][$i] ?: null, $desc, $qty, $price, $apIva?1:0, $ivaAmt, $base]);
    }

    redirect(APP_URL . '/modules/cotizaciones/ver.php?id=' . $cotId, 'success', "Cotización $numero creada.");
}

renderHeader('Nueva Cotización');
?>
<form method="POST">
<?= csrfField() ?>
<div class="grid-2" style="align-items:start">
<div>
<div class="card mb-4">
    <div class="card-header"><span class="card-title">Datos</span></div>
    <div class="card-body">
        <div class="form-group"><label class="form-label">Fecha *</label><input type="date" name="fecha_cotizacion" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
        <div class="form-group"><label class="form-label">Cliente</label>
            <select name="cliente_id" class="form-control">
                <option value="">-- Sin cliente --</option>
                <?php foreach ($clientes as $c): ?>
                <option value="<?= $c->id ?>" <?= $clienteId==$c->id?'selected':'' ?>><?= h($c->nombre . ' ' . $c->apellido . ($c->empresa?" - $c->empresa":'')) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label class="form-label">Notas</label><textarea name="notas" class="form-control" rows="2"></textarea></div>
        <div class="form-group"><label class="form-label">Términos y condiciones</label><textarea name="terminos" class="form-control" rows="2">Validez: 15 días. Precios en USD.</textarea></div>
    </div>
</div>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">Detalle</span></div>
    <div class="card-body" style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse">
            <thead><tr style="border-bottom:2px solid var(--border)">
                <th style="width:38%;padding:6px">Descripción</th><th style="width:10%;padding:6px">Cant.</th>
                <th style="width:14%;padding:6px">Precio</th><th style="width:8%;padding:6px">IVA</th>
                <th style="width:12%;padding:6px">Subtotal</th><th></th>
            </tr></thead>
            <tbody id="items-body">
                <tr class="item-row">
                    <td style="padding:4px">
                        <select class="form-control prod-select" style="font-size:12px;margin-bottom:4px">
                            <option value="">-- Seleccionar --</option>
                            <?php foreach ($productos as $p): ?>
                            <option value="<?= $p->id ?>" data-precio="<?= $p->precio_venta ?>" data-iva="<?= $p->aplica_iva ?>" data-nombre="<?= h($p->nombre) ?>">[<?= h($p->codigo) ?>] <?= h($p->nombre) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="descripcion[]" class="form-control desc-input" placeholder="Descripción" required>
                        <input type="hidden" name="producto_id[]" class="prod-id">
                    </td>
                    <td style="padding:4px"><input type="number" name="cantidad[]" class="form-control qty" value="1" min="0.01" step="0.01" required></td>
                    <td style="padding:4px"><input type="number" name="precio[]" class="form-control price" value="0" step="0.01" required></td>
                    <td style="padding:4px;text-align:center"><input type="checkbox" name="aplica_iva[0]" class="aplica-iva" checked></td>
                    <td class="subtotal fw-bold" style="padding:4px">$0.00</td>
                    <td><button type="button" onclick="removeItemRow(this)" class="btn btn-danger btn-sm btn-icon">✕</button></td>
                </tr>
            </tbody>
            <tfoot>
                <tr><td colspan="6"><button type="button" onclick="addItemRow()" class="btn btn-secondary btn-sm">+ Agregar línea</button></td></tr>
                <tr><td colspan="3"></td><td colspan="2" style="padding:6px">Subtotal</td><td id="t-subtotal" style="padding:6px;font-weight:700">$0.00</td></tr>
                <tr><td colspan="3"></td><td colspan="2" style="padding:6px">IVA 13%</td><td id="t-iva" style="padding:6px">$0.00</td></tr>
                <tr><td colspan="3"></td><td colspan="2" style="padding:6px">Descuento</td><td><input type="number" name="descuento" id="descuento" class="form-control" value="0" step="0.01" style="width:80px"></td></tr>
                <tr style="background:var(--brand);color:#fff"><td colspan="3"></td><td colspan="2" style="padding:10px;font-weight:700">TOTAL</td><td id="t-total" style="padding:10px;font-weight:800;font-size:16px">$0.00</td></tr>
            </tfoot>
        </table>
        <div class="flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Crear Cotización</button>
            <a href="index.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </div>
</div>
</div>
</form>
<?php renderFooter(); ?>
