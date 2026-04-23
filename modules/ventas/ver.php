<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$id = (int)($_GET['id'] ?? 0);
$v  = dbFetch("SELECT v.*, c.nombre as cliente_nombre, c.apellido as cliente_apellido, c.nit, c.direccion as cliente_dir, c.email as cliente_email, CONCAT(u.nombre,' ',u.apellido) as vendedor FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN users u ON u.id=v.user_id WHERE v.id=?", [$id]);
if (!$v) redirect(APP_URL . '/modules/ventas/', 'error', 'Venta no encontrada.');

// Anular
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'anular') {
    verifyCsrf();
    if (!isAdmin()) die('Sin permisos.');
    dbUpdate('ventas', ['estado' => 'anulada'], 'id = ?', [$id]);
    redirect(APP_URL . '/modules/ventas/ver.php?id=' . $id, 'success', 'Venta anulada.');
}

$items = dbFetchAll("SELECT * FROM venta_items WHERE venta_id=?", [$id]);
$badges = ['pagada'=>'badge-success','credito'=>'badge-warning','anulada'=>'badge-danger','pendiente'=>'badge-gray'];

renderHeader('Venta ' . $v->numero_documento);
?>
<div id="page-actions">
    <a href="pdf.php?id=<?= $id ?>" class="btn btn-secondary btn-sm" target="_blank"><i class="bi bi-file-pdf"></i> PDF</a>
    <?php if ($v->estado !== 'anulada' && isAdmin()): ?>
    <form method="POST" style="display:inline" onsubmit="return confirm('¿Anular esta venta?')">
        <?= csrfField() ?><input type="hidden" name="action" value="anular">
        <button class="btn btn-danger btn-sm">Anular</button>
    </form>
    <?php endif; ?>
</div>

<div class="grid-2">
<div class="card">
    <div class="card-header">
        <span class="card-title"><?= strtoupper($v->tipo_documento) ?> <?= h($v->numero_documento) ?></span>
        <span class="badge <?= $badges[$v->estado] ?? 'badge-gray' ?>"><?= h($v->estado) ?></span>
    </div>
    <div class="card-body">
        <table style="width:100%">
            <?php $row = fn($l,$val) => "<tr><td class='text-muted' style='width:40%;padding:5px 0'>$l</td><td>" . h($val ?: '—') . "</td></tr>"; ?>
            <?= $row('Fecha', dateFormat($v->fecha_venta)) ?>
            <?= $row('Cliente', trim($v->cliente_nombre . ' ' . $v->cliente_apellido) ?: 'Consumidor final') ?>
            <?= $row('NIT', $v->nit) ?>
            <?= $row('Dirección', $v->cliente_dir) ?>
            <?= $row('Forma de pago', ucfirst($v->forma_pago)) ?>
            <?= $row('Vendedor', $v->vendedor) ?>
        </table>
    </div>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">Resumen financiero</span></div>
    <div class="card-body">
        <table style="width:100%">
            <tr><td class="text-muted" style="padding:6px 0">Subtotal</td><td class="text-right fw-bold"><?= money($v->subtotal) ?></td></tr>
            <tr><td class="text-muted" style="padding:6px 0">IVA 13%</td><td class="text-right"><?= money($v->iva_monto) ?></td></tr>
            <tr><td class="text-muted" style="padding:6px 0">Descuento</td><td class="text-right text-danger">-<?= money($v->descuento) ?></td></tr>
            <tr style="border-top:2px solid var(--border)"><td style="padding:8px 0;font-weight:800;font-size:16px">TOTAL</td><td class="text-right fw-bold text-brand" style="font-size:18px"><?= money($v->total) ?></td></tr>
            <tr><td class="text-muted" style="padding:6px 0">Costo total</td><td class="text-right"><?= money($v->costo_total) ?></td></tr>
            <tr><td class="text-muted" style="padding:6px 0">Ganancia</td><td class="text-right text-success fw-bold"><?= money($v->ganancia) ?></td></tr>
        </table>
    </div>
</div>
</div>

<div class="card mt-4">
    <div class="card-header"><span class="card-title">Detalle de items</span></div>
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
<?php renderFooter(); ?>
