<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$result = paginate("SELECT c.*, CONCAT(COALESCE(cl.nombre,''), IF(cl.apellido != '' AND cl.apellido IS NOT NULL, CONCAT(' ', cl.apellido), '')) as cliente_nombre, cl.empresa as cliente_empresa, CONCAT(u.nombre,' ',u.apellido) as vendedor FROM cotizaciones c LEFT JOIN clientes cl ON cl.id=c.cliente_id LEFT JOIN users u ON u.id=c.user_id ORDER BY c.fecha_cotizacion DESC", []);
renderHeader('Cotizaciones');
?>
<div id="page-actions">
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva Cotización</a>
</div>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Número</th><th>Fecha</th><th>Cliente</th><th>Empresa</th><th>Total</th><th>Válida hasta</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php $colors=['borrador'=>'badge-gray','enviada'=>'badge-info','aceptada'=>'badge-success','rechazada'=>'badge-danger','convertida'=>'badge-brand','vencida'=>'badge-warning'];
            if($result['items']): foreach($result['items'] as $c): ?>
            <tr>
                <td class="font-mono fw-bold"><?= h($c->numero) ?></td>
                <td><?= dateFormat($c->fecha_cotizacion) ?></td>
                <td><?= h(trim($c->cliente_nombre) ?: '—') ?></td>
                <td><?= h($c->cliente_empresa ?: '—') ?></td>
                <td class="fw-bold text-brand"><?= money($c->total) ?></td>
                <td><?= $c->fecha_validez ? dateFormat($c->fecha_validez) : '—' ?></td>
                <td><span class="badge <?= $colors[$c->estado]??'badge-gray' ?>"><?= h($c->estado) ?></span></td>
                <td class="text-right">
                    <a href="ver.php?id=<?= $c->id ?>" class="btn btn-secondary btn-sm"><i class="bi bi-eye"></i></a>
                    <a href="pdf.php?id=<?= $c->id ?>" class="btn btn-secondary btn-sm" target="_blank"><i class="bi bi-file-pdf"></i></a>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="8" class="text-center text-muted" style="padding:32px">No hay cotizaciones.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body">
        <?php $pages=$result['pages'];$page=$result['page']; if($pages>1){echo '<div class="pagination">';for($i=1;$i<=$pages;$i++){$a=$i===$page?'active':'';echo "<a href='?page=$i' class='page-link $a'>$i</a>";}echo '</div>';} ?>
    </div>
</div>
<?php renderFooter(); ?>
