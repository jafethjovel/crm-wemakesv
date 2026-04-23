<?php
require_once __DIR__ . '/../../includes/config.php';
sessionStart(); requireLogin();

$id  = (int)($_GET['id'] ?? 0);
$cot = dbFetch("SELECT c.*, cl.nombre as cliente_nombre, cl.apellido as cliente_apellido, cl.nit, cl.direccion as cliente_dir, CONCAT(u.nombre,' ',u.apellido) as vendedor FROM cotizaciones c LEFT JOIN clientes cl ON cl.id=c.cliente_id LEFT JOIN users u ON u.id=c.user_id WHERE c.id=?", [$id]);
if (!$cot) die('No encontrada');

$items   = dbFetchAll("SELECT * FROM cotizacion_items WHERE cotizacion_id=?", [$id]);
$empresa = [
    'nombre'    => getConfig('empresa_nombre', 'We Make Marketing'),
    'nit'       => getConfig('empresa_nit'),
    'telefono'  => getConfig('empresa_telefono'),
    'email'     => getConfig('empresa_email'),
    'direccion' => getConfig('empresa_direccion'),
];

// Marcar como enviada si era borrador
if ($cot->estado === 'borrador') {
    dbUpdate('cotizaciones', ['estado' => 'enviada'], 'id=?', [$id]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Cotización <?= h($cot->numero) ?></title>
<style>
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: Arial, sans-serif; font-size: 11px; color: #0f172a; padding: 20px; }
.header { display: flex; justify-content: space-between; padding-bottom: 16px; border-bottom: 2px solid #f97316; margin-bottom: 20px; }
.logo { font-size: 20px; font-weight: 900; color: #f97316; }
.logo-sub { font-size: 10px; color: #64748b; margin-top: 2px; }
.doc-title { text-align: right; }
.doc-title h1 { font-size: 18px; font-weight: 900; }
.doc-title p { font-size: 10px; color: #64748b; }
.info-grid { display: flex; gap: 20px; margin-bottom: 20px; }
.info-box { flex: 1; background: #f8fafc; padding: 12px; border-radius: 6px; }
.info-box h4 { font-size: 10px; text-transform: uppercase; color: #64748b; margin-bottom: 6px; }
table { width: 100%; border-collapse: collapse; }
thead th { background: #0f172a; color: white; padding: 8px 10px; font-size: 10px; text-transform: uppercase; }
tbody td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
tfoot td { padding: 8px 10px; font-weight: 700; background: #f8fafc; }
.total-final { background: #f97316!important; color: white; font-size: 13px; }
.total-final td { padding: 10px!important; }
.tr { text-align: right; }
.terminos { margin-top: 20px; font-size: 9px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 10px; }
.footer { margin-top: 20px; text-align: center; font-size: 9px; color: #94a3b8; }
@media print { .no-print { display: none; } }
</style>
</head>
<body>
<div class="no-print" style="margin-bottom:16px">
    <button onclick="window.print()" style="padding:8px 16px;background:#f97316;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:13px">🖨️ Imprimir / Guardar PDF</button>
    <button onclick="window.close()" style="padding:8px 16px;background:#f1f5f9;border:none;border-radius:6px;cursor:pointer;font-size:13px;margin-left:8px">Cerrar</button>
</div>

<div class="header">
    <div>
        <div class="logo">🎯 <?= h($empresa['nombre']) ?></div>
        <div class="logo-sub"><?= h($empresa['email']) ?> <?= $empresa['telefono'] ? '| ' . h($empresa['telefono']) : '' ?></div>
        <div class="logo-sub"><?= h($empresa['direccion']) ?></div>
    </div>
    <div class="doc-title">
        <h1>COTIZACIÓN</h1>
        <p>N° <?= h($cot->numero) ?></p>
        <p>Fecha: <?= dateFormat($cot->fecha_cotizacion) ?></p>
        <p>Válida hasta: <?= $cot->fecha_validez ? dateFormat($cot->fecha_validez) : '—' ?></p>
    </div>
</div>

<div class="info-grid">
    <div class="info-box">
        <h4>Cliente</h4>
        <p><strong><?= h(trim($cot->cliente_nombre . ' ' . $cot->cliente_apellido) ?: 'Sin cliente') ?></strong></p>
        <?php if ($cot->nit): ?><p>NIT: <?= h($cot->nit) ?></p><?php endif; ?>
        <?php if ($cot->cliente_dir): ?><p><?= h($cot->cliente_dir) ?></p><?php endif; ?>
    </div>
    <div class="info-box">
        <h4>Vendedor</h4>
        <p><?= h($cot->vendedor) ?></p>
    </div>
</div>

<table>
    <thead><tr><th>#</th><th>Descripción</th><th class="tr">Cant.</th><th class="tr">Precio</th><th class="tr">IVA</th><th class="tr">Total</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i => $item): ?>
    <tr>
        <td><?= $i+1 ?></td>
        <td><?= h($item->descripcion) ?></td>
        <td class="tr"><?= $item->cantidad ?></td>
        <td class="tr"><?= money($item->precio_unitario) ?></td>
        <td class="tr"><?= money($item->iva_monto) ?></td>
        <td class="tr"><?= money($item->subtotal + $item->iva_monto) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr><td colspan="4"></td><td class="tr">Subtotal:</td><td class="tr"><?= money($cot->subtotal) ?></td></tr>
        <tr><td colspan="4"></td><td class="tr">IVA 13%:</td><td class="tr"><?= money($cot->iva_monto) ?></td></tr>
        <?php if ($cot->descuento > 0): ?><tr><td colspan="4"></td><td class="tr">Descuento:</td><td class="tr">-<?= money($cot->descuento) ?></td></tr><?php endif; ?>
        <tr class="total-final"><td colspan="4"></td><td class="tr">TOTAL USD:</td><td class="tr"><?= money($cot->total) ?></td></tr>
    </tfoot>
</table>

<?php if ($cot->notas || $cot->terminos): ?>
<div class="terminos">
    <?php if ($cot->notas): ?><p><strong>Notas:</strong> <?= h($cot->notas) ?></p><?php endif; ?>
    <?php if ($cot->terminos): ?><p style="margin-top:6px"><strong>Términos:</strong> <?= h($cot->terminos) ?></p><?php endif; ?>
</div>
<?php endif; ?>

<div class="footer"><?= h($empresa['nombre']) ?> | <?= h($empresa['email']) ?> | Generado el <?= date('d/m/Y H:i') ?></div>
</body>
</html>
