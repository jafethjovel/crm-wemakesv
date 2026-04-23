<?php
require_once __DIR__ . '/../../includes/config.php';
sessionStart(); requireLogin();

$id = (int)($_GET['id'] ?? 0);
$v  = dbFetch("SELECT v.*, c.nombre as cliente_nombre, c.apellido as cliente_apellido, c.nit, c.direccion as cliente_dir, CONCAT(u.nombre,' ',u.apellido) as vendedor FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN users u ON u.id=v.user_id WHERE v.id=?", [$id]);
if (!$v) die('No encontrado');

$items   = dbFetchAll("SELECT * FROM venta_items WHERE venta_id=?", [$id]);
$empresa = [
    'nombre'    => getConfig('empresa_nombre', 'We Make Marketing'),
    'nit'       => getConfig('empresa_nit'),
    'telefono'  => getConfig('empresa_telefono'),
    'email'     => getConfig('empresa_email'),
    'direccion' => getConfig('empresa_direccion'),
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title><?= strtoupper($v->tipo_documento) ?> <?= h($v->numero_documento) ?></title>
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
.info-box h4 { font-size: 10px; text-transform: uppercase; color: #64748b; margin-bottom: 6px; letter-spacing: .05em; }
table { width: 100%; border-collapse: collapse; }
thead th { background: #0f172a; color: white; padding: 8px 10px; font-size: 10px; text-transform: uppercase; }
tbody td { padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
tfoot td { padding: 8px 10px; font-weight: 700; background: #f8fafc; }
.total-final { background: #f97316!important; color: white; font-size: 13px; }
.total-final td { padding: 10px!important; }
.tr { text-align: right; }
.footer { margin-top: 30px; padding-top: 12px; border-top: 1px solid #e2e8f0; text-align: center; font-size: 9px; color: #94a3b8; }
@media print { body { padding: 0; } .no-print { display: none; } }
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
        <?php if ($empresa['nit']): ?><div class="logo-sub">NIT: <?= h($empresa['nit']) ?></div><?php endif; ?>
    </div>
    <div class="doc-title">
        <h1><?= strtoupper($v->tipo_documento) ?></h1>
        <p>N° <?= h($v->numero_documento) ?></p>
        <p>Fecha: <?= dateFormat($v->fecha_venta) ?></p>
        <p style="display:inline-block;background:<?= $v->estado==='pagada'?'#22c55e':'#f59e0b' ?>;color:white;padding:2px 8px;border-radius:999px;margin-top:4px"><?= strtoupper($v->estado) ?></p>
    </div>
</div>

<div class="info-grid">
    <div class="info-box">
        <h4>Cliente</h4>
        <p><strong><?= h(trim($v->cliente_nombre . ' ' . $v->cliente_apellido) ?: 'Consumidor Final') ?></strong></p>
        <?php if ($v->nit): ?><p>NIT: <?= h($v->nit) ?></p><?php endif; ?>
        <?php if ($v->cliente_dir): ?><p><?= h($v->cliente_dir) ?></p><?php endif; ?>
    </div>
    <div class="info-box">
        <h4>Detalles</h4>
        <p>Forma de pago: <?= ucfirst($v->forma_pago) ?></p>
        <p>Vendedor: <?= h($v->vendedor) ?></p>
        <?php if ($v->fecha_vencimiento): ?><p>Vence: <?= dateFormat($v->fecha_vencimiento) ?></p><?php endif; ?>
    </div>
</div>

<table>
    <thead><tr><th>#</th><th>Descripción</th><th class="tr">Cant.</th><th class="tr">Precio Unit.</th><th class="tr">IVA</th><th class="tr">Subtotal</th></tr></thead>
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
        <tr><td colspan="4"></td><td class="tr">Subtotal:</td><td class="tr"><?= money($v->subtotal) ?></td></tr>
        <tr><td colspan="4"></td><td class="tr">IVA 13%:</td><td class="tr"><?= money($v->iva_monto) ?></td></tr>
        <?php if ($v->descuento > 0): ?><tr><td colspan="4"></td><td class="tr">Descuento:</td><td class="tr">-<?= money($v->descuento) ?></td></tr><?php endif; ?>
        <tr class="total-final"><td colspan="4"></td><td class="tr">TOTAL USD:</td><td class="tr"><?= money($v->total) ?></td></tr>
    </tfoot>
</table>

<?php if ($v->notas): ?><p style="margin-top:16px;font-size:10px;color:#64748b"><strong>Notas:</strong> <?= h($v->notas) ?></p><?php endif; ?>

<div class="footer">
    Documento generado el <?= date('d/m/Y H:i') ?> | <?= h($empresa['nombre']) ?> | <?= h($empresa['email']) ?>
</div>
</body>
</html>
