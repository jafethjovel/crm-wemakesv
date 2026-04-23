<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$desde   = $_GET['desde'] ?? date('Y-m-01');
$hasta   = $_GET['hasta'] ?? date('Y-m-d');
$formato = $_GET['formato'] ?? 'html';

$ventas  = dbFetchAll("SELECT v.*, CONCAT(COALESCE(c.empresa,c.nombre,''),' ',COALESCE(c.apellido,'')) as cliente_nombre FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id WHERE v.fecha_venta BETWEEN ? AND ? ORDER BY v.fecha_venta DESC", [$desde, $hasta]);
$totales = dbFetch("SELECT SUM(total) as total, SUM(ganancia) as ganancia, SUM(iva_monto) as iva, COUNT(*) as cnt FROM ventas WHERE fecha_venta BETWEEN ? AND ?", [$desde, $hasta]);

if ($formato === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=ventas_' . $desde . '_' . $hasta . '.csv');
    $f = fopen('php://output', 'w');
    fprintf($f, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($f, ['N° Documento','Fecha','Cliente','Tipo','Total','Ganancia','Estado']);
    foreach ($ventas as $v) fputcsv($f, [$v->numero_documento, $v->fecha_venta, trim($v->cliente_nombre), $v->tipo_documento, $v->total, $v->ganancia, $v->estado]);
    fclose($f); exit;
}

renderHeader('Reporte de Ventas');
?>
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="flex gap-2" style="flex-wrap:wrap;align-items:flex-end">
            <div><label class="form-label">Desde</label><input type="date" name="desde" value="<?= h($desde) ?>" class="form-control"></div>
            <div><label class="form-label">Hasta</label><input type="date" name="hasta" value="<?= h($hasta) ?>" class="form-control"></div>
            <button class="btn btn-secondary" style="align-self:flex-end">Filtrar</button>
            <a href="?desde=<?= urlencode($desde) ?>&hasta=<?= urlencode($hasta) ?>&formato=csv" class="btn btn-secondary" style="align-self:flex-end"><i class="bi bi-download"></i> CSV</a>
        </form>
    </div>
</div>

<div class="kpi-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:16px">
    <div class="kpi-card"><div class="kpi-label">Total ventas</div><div class="kpi-value" style="font-size:20px"><?= money($totales->total ?? 0) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Ganancia</div><div class="kpi-value" style="font-size:20px;color:var(--success)"><?= money($totales->ganancia ?? 0) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">IVA recaudado</div><div class="kpi-value" style="font-size:20px"><?= money($totales->iva ?? 0) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">N° Ventas</div><div class="kpi-value" style="font-size:20px"><?= $totales->cnt ?? 0 ?></div></div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>N° Documento</th><th>Fecha</th><th>Cliente</th><th>Tipo</th><th class="text-right">Total</th><th class="text-right">Ganancia</th><th>Estado</th></tr></thead>
            <tbody>
            <?php if ($ventas): foreach ($ventas as $v):
                $b = ['pagada'=>'badge-success','credito'=>'badge-warning','anulada'=>'badge-danger'][$v->estado] ?? 'badge-gray'; ?>
            <tr>
                <td class="font-mono"><?= h($v->numero_documento) ?></td>
                <td><?= dateFormat($v->fecha_venta) ?></td>
                <td><?= h(trim($v->cliente_nombre) ?: 'Consumidor final') ?></td>
                <td><span class="badge badge-gray"><?= strtoupper($v->tipo_documento) ?></span></td>
                <td class="text-right fw-bold"><?= money($v->total) ?></td>
                <td class="text-right text-success"><?= money($v->ganancia) ?></td>
                <td><span class="badge <?= $b ?>"><?= h($v->estado) ?></span></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="7" class="text-center text-muted" style="padding:32px">No hay ventas en este período.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php renderFooter(); ?>
