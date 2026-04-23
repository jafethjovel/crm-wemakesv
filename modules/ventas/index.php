<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$q     = trim($_GET['q'] ?? '');
$estado= $_GET['estado'] ?? '';
$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');

$where  = "WHERE v.fecha_venta BETWEEN ? AND ?";
$params = [$desde, $hasta];
if ($q)     { $where .= " AND (v.numero_documento LIKE ? OR c.nombre LIKE ? OR c.empresa LIKE ?)"; $params = array_merge($params, ["%$q%","%$q%","%$q%"]); }
if ($estado){ $where .= " AND v.estado = ?"; $params[] = $estado; }

$sql = "SELECT v.*, CONCAT(COALESCE(c.empresa,c.nombre,''),' ',COALESCE(c.apellido,'')) as cliente_nombre, u.nombre as vendedor
        FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN users u ON u.id=v.user_id $where ORDER BY v.fecha_venta DESC";

$result = paginate($sql, $params);
$totales= dbFetch("SELECT SUM(total) as total, SUM(ganancia) as ganancia, COUNT(*) as cnt FROM ventas v LEFT JOIN clientes c ON c.id=v.cliente_id $where", $params);

renderHeader('Ventas');
?>
<div id="page-actions">
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva Venta</a>
</div>
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="flex gap-2" style="flex-wrap:wrap">
            <input type="text" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Buscar N° o cliente..." style="width:200px">
            <input type="date" name="desde" value="<?= h($desde) ?>" class="form-control" style="width:145px">
            <input type="date" name="hasta" value="<?= h($hasta) ?>" class="form-control" style="width:145px">
            <select name="estado" class="form-control" style="width:130px">
                <option value="">Todos</option>
                <?php foreach (['pagada','credito','pendiente','anulada'] as $e): ?>
                <option value="<?= $e ?>" <?= $estado===$e?'selected':'' ?>><?= ucfirst($e) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-secondary">Filtrar</button>
        </form>
    </div>
</div>
<?php if ($totales): ?>
<div class="kpi-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:16px">
    <div class="kpi-card"><div class="kpi-label">Total</div><div class="kpi-value" style="font-size:22px"><?= money($totales->total) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">Ganancia</div><div class="kpi-value" style="font-size:22px;color:var(--success)"><?= money($totales->ganancia) ?></div></div>
    <div class="kpi-card"><div class="kpi-label">N° Ventas</div><div class="kpi-value" style="font-size:22px"><?= $totales->cnt ?></div></div>
</div>
<?php endif; ?>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>N° Documento</th><th>Fecha</th><th>Cliente</th><th>Tipo</th><th>Total</th><th>Ganancia</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php if ($result['items']): foreach ($result['items'] as $v): ?>
            <tr>
                <td class="font-mono fw-bold"><?= h($v->numero_documento) ?></td>
                <td><?= dateFormat($v->fecha_venta) ?></td>
                <td><?= h(trim($v->cliente_nombre) ?: 'Consumidor final') ?></td>
                <td><span class="badge badge-gray"><?= strtoupper($v->tipo_documento) ?></span></td>
                <td class="fw-bold"><?= money($v->total) ?></td>
                <td class="text-success"><?= money($v->ganancia) ?></td>
                <td><?php $b=['pagada'=>'badge-success','credito'=>'badge-warning','anulada'=>'badge-danger','pendiente'=>'badge-gray']; echo '<span class="badge '.($b[$v->estado]??'badge-gray').'">'.h($v->estado).'</span>'; ?></td>
                <td class="text-right">
                    <a href="ver.php?id=<?= $v->id ?>" class="btn btn-secondary btn-sm"><i class="bi bi-eye"></i></a>
                    <a href="pdf.php?id=<?= $v->id ?>" class="btn btn-secondary btn-sm" target="_blank"><i class="bi bi-file-pdf"></i></a>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="8" class="text-center text-muted" style="padding:32px">No hay ventas en este período.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body">
        <?php $pages=$result['pages'];$page=$result['page']; if($pages>1){echo '<div class="pagination">';for($i=1;$i<=$pages;$i++){$a=$i===$page?'active':'';echo "<a href='?page=$i&q=".urlencode($q)."&desde=".urlencode($desde)."&hasta=".urlencode($hasta)."&estado=".urlencode($estado)."' class='page-link $a'>$i</a>";}echo '</div>';} ?>
    </div>
</div>
<?php renderFooter(); ?>
