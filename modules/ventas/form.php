<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$clientes  = dbFetchAll("SELECT * FROM clientes WHERE activo=1 ORDER BY nombre");
$productos = dbFetchAll("SELECT * FROM productos WHERE activo=1 ORDER BY nombre");
$clienteId = (int)($_GET['cliente_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $tipo   = $_POST['tipo_documento'];
    $prefix = ['ccf'=>'CCF','factura'=>'FAC','recibo'=>'REC'][$tipo] ?? 'DOC';
    $ym     = date('Ym');
    $count  = dbFetch("SELECT COUNT(*) as c FROM ventas WHERE numero_documento LIKE ?", ["$prefix-$ym%"])->c;
    $numero = "$prefix-$ym-" . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
    $estado = ($_POST['forma_pago'] ?? 'contado') === 'contado' ? 'pagada' : 'credito';

    // Calcular totales
    $subtotal = 0; $iva = 0; $costo = 0;
    $descs = $_POST['descripcion'] ?? [];
    foreach ($descs as $i => $desc) {
        if (!trim($desc)) continue;
        $qty   = (float)($_POST['cantidad'][$i] ?? 1);
        $price = (float)($_POST['precio'][$i] ?? 0);
        $costoU= (float)($_POST['costo'][$i] ?? 0);
        $apIva = isset($_POST['aplica_iva'][$i]);
        $base  = $qty * $price;
        $ivaAmt= $apIva ? round($base * IVA, 2) : 0;
        $subtotal += $base; $iva += $ivaAmt; $costo += $costoU * $qty;
    }
    $descuento = (float)($_POST['descuento'] ?? 0);
    $total     = $subtotal + $iva - $descuento;

    $ventaId = dbInsert('ventas', [
        'numero_documento'  => $numero,
        'tipo_documento'    => $tipo,
        'cliente_id'        => $_POST['cliente_id'] ?: null,
        'user_id'           => $_SESSION['user_id'],
        'fecha_venta'       => $_POST['fecha_venta'],
        'fecha_vencimiento' => $_POST['fecha_vencimiento'] ?: null,
        'forma_pago'        => $_POST['forma_pago'] ?? 'contado',
        'estado'            => $estado,
        'subtotal'          => $subtotal,
        'descuento'         => $descuento,
        'iva_monto'         => $iva,
        'total'             => $total,
        'costo_total'       => $costo,
        'ganancia'          => $total - $costo,
        'notas'             => $_POST['notas'] ?? '',
    ]);

    foreach ($descs as $i => $desc) {
        if (!trim($desc)) continue;
        $qty   = (float)($_POST['cantidad'][$i] ?? 1);
        $price = (float)($_POST['precio'][$i] ?? 0);
        $costoU= (float)($_POST['costo'][$i] ?? 0);
        $apIva = isset($_POST['aplica_iva'][$i]);
        $base  = $qty * $price;
        $ivaAmt= $apIva ? round($base * IVA, 2) : 0;
        $prodId= $_POST['producto_id'][$i] ?? null;

        dbQuery("INSERT INTO venta_items (venta_id,producto_id,descripcion,cantidad,costo_unitario,precio_unitario,aplica_iva,iva_monto,subtotal,ganancia_item) VALUES (?,?,?,?,?,?,?,?,?,?)",
            [$ventaId, $prodId ?: null, $desc, $qty, $costoU, $price, $apIva?1:0, $ivaAmt, $base, $base-($costoU*$qty)]);

        if ($prodId) {
            $p = dbFetch("SELECT * FROM productos WHERE id=?", [$prodId]);
            if ($p && !$p->es_servicio) dbQuery("UPDATE productos SET stock_actual=MAX(0,stock_actual-?) WHERE id=?", [(int)$qty, $prodId]);
        }
    }

    redirect(APP_URL . '/modules/ventas/ver.php?id=' . $ventaId, 'success', "Venta $numero creada exitosamente.");
}

renderHeader('Nueva Venta');
?>
<form method="POST" id="ventaForm">
<?= csrfField() ?>
<div class="grid-2" style="align-items:start">
<div>
<div class="card mb-4">
    <div class="card-header"><span class="card-title">Datos del documento</span></div>
    <div class="card-body">
        <div class="grid-2">
            <div class="form-group">
                <label class="form-label">Tipo documento *</label>
                <select name="tipo_documento" class="form-control" required>
                    <option value="ccf">Comprobante de Crédito Fiscal</option>
                    <option value="factura">Factura</option>
                    <option value="recibo">Recibo</option>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Fecha *</label><input type="date" name="fecha_venta" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
            <div class="form-group">
                <label class="form-label">Forma de pago</label>
                <select name="forma_pago" class="form-control">
                    <option value="contado">Contado</option><option value="credito">Crédito</option>
                    <option value="tarjeta">Tarjeta</option><option value="transferencia">Transferencia</option>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Vencimiento (crédito)</label><input type="date" name="fecha_vencimiento" class="form-control"></div>
        </div>
    </div>
</div>
<div class="card mb-4">
    <div class="card-header"><span class="card-title">Cliente</span></div>
    <div class="card-body">
        <select name="cliente_id" class="form-control">
            <option value="">-- Consumidor final --</option>
            <?php foreach ($clientes as $c): ?>
            <option value="<?= $c->id ?>" <?= $clienteId==$c->id?'selected':'' ?>><?= h($c->nombre . ' ' . $c->apellido . ($c->empresa?" - $c->empresa":'')) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
</div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">Productos / Servicios</span></div>
    <div class="card-body" style="overflow-x:auto">
        <table class="items-table" style="width:100%;border-collapse:collapse">
            <thead><tr style="border-bottom:2px solid var(--border)">
                <th style="width:30%">Descripción</th><th style="width:10%">Cant.</th>
                <th style="width:13%">Precio</th><th style="width:12%">Costo</th>
                <th style="width:8%">IVA</th><th style="width:12%">Subtotal</th><th></th>
            </tr></thead>
            <tbody id="items-body">
                <tr class="item-row">
                    <td>
                        <select class="form-control prod-select" style="font-size:12px;margin-bottom:4px">
                            <option value="">-- Seleccionar --</option>
                            <?php foreach ($productos as $p): ?>
                            <option value="<?= $p->id ?>" data-precio="<?= $p->precio_venta ?>" data-costo="<?= $p->costo ?>" data-iva="<?= $p->aplica_iva ?>" data-nombre="<?= h($p->nombre) ?>">
                                [<?= h($p->codigo) ?>] <?= h($p->nombre) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="descripcion[]" class="form-control desc-input" placeholder="Descripción" required>
                        <input type="hidden" name="producto_id[]" class="prod-id">
                    </td>
                    <td><input type="number" name="cantidad[]" class="form-control qty" value="1" min="0.01" step="0.01" required></td>
                    <td><input type="number" name="precio[]" class="form-control price" value="0" min="0" step="0.01" required></td>
                    <td><input type="number" name="costo[]" class="form-control costo-input" value="0" min="0" step="0.01"></td>
                    <td style="text-align:center"><input type="checkbox" name="aplica_iva[0]" class="aplica-iva" checked></td>
                    <td class="subtotal fw-bold">$0.00</td>
                    <td><button type="button" onclick="removeItemRow(this)" class="btn btn-danger btn-sm btn-icon">✕</button></td>
                </tr>
            </tbody>
            <tfoot>
                <tr><td colspan="7"><button type="button" onclick="addItemRow()" class="btn btn-secondary btn-sm">+ Agregar línea</button></td></tr>
                <tr><td colspan="4"></td><td colspan="2" style="padding:6px">Subtotal</td><td id="t-subtotal" style="padding:6px;font-weight:700">$0.00</td></tr>
                <tr><td colspan="4"></td><td colspan="2" style="padding:6px">IVA 13%</td><td id="t-iva" style="padding:6px">$0.00</td></tr>
                <tr><td colspan="4"></td><td colspan="2" style="padding:6px">Descuento</td><td><input type="number" name="descuento" id="descuento" class="form-control" value="0" step="0.01" style="width:90px"></td></tr>
                <tr style="background:var(--brand);color:#fff"><td colspan="4"></td><td colspan="2" style="padding:10px;font-weight:700">TOTAL</td><td id="t-total" style="padding:10px;font-weight:800;font-size:16px">$0.00</td></tr>
            </tfoot>
        </table>
        <div class="form-group mt-4"><label class="form-label">Notas</label><textarea name="notas" class="form-control" rows="2"></textarea></div>
        <div class="flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Crear Venta</button>
            <a href="index.php" class="btn btn-secondary">Cancelar</a>
        </div>
    </div>
</div>
</div>
</form>
<?php renderFooter(); ?>
