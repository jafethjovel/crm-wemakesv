<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$q    = trim($_GET['q'] ?? '');
$tipo = $_GET['tipo'] ?? '';
$where = 'WHERE p.activo = 1';
$params = [];
if ($q)    { $where .= " AND (p.nombre LIKE ? OR p.codigo LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($tipo) { $where .= " AND p.tipo = ?"; $params[] = $tipo; }

$result   = paginate("SELECT p.*, c.nombre as categoria_nombre FROM productos p LEFT JOIN categorias c ON c.id=p.categoria_id $where ORDER BY p.nombre", $params);
$bajoStock= dbFetch("SELECT COUNT(*) as c FROM productos WHERE activo=1 AND es_servicio=0 AND stock_actual <= stock_minimo")->c;
$cats     = dbFetchAll("SELECT * FROM categorias ORDER BY nombre");

renderHeader('Inventario');
?>
<div id="page-actions">
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo Producto</a>
</div>

<?php if ($bajoStock > 0): ?>
<div class="alert alert-warning"><i class="bi bi-exclamation-triangle-fill"></i> <?= $bajoStock ?> producto(s) con stock bajo o agotado.</div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <span class="card-title">Productos / Servicios</span>
        <form method="GET" class="flex gap-2">
            <input type="text" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Buscar..." style="width:180px">
            <select name="tipo" class="form-control" style="width:130px">
                <option value="">Todos</option>
                <?php foreach (['servicio','hardware','software','reparacion','hosting','diseno','otro'] as $t): ?>
                <option value="<?= $t ?>" <?= $tipo===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-secondary btn-sm">Filtrar</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Código</th><th>Nombre</th><th>Tipo</th><th>Categoría</th><th class="text-right">Costo</th><th class="text-right">Precio</th><th class="text-right">Stock</th><th></th></tr></thead>
            <tbody>
            <?php if ($result['items']): foreach ($result['items'] as $p): ?>
            <tr>
                <td class="font-mono"><?= h($p->codigo) ?></td>
                <td class="fw-bold"><?= h($p->nombre) ?></td>
                <td><span class="badge badge-info"><?= h($p->tipo) ?></span></td>
                <td><?= h($p->categoria_nombre ?: '—') ?></td>
                <td class="text-right"><?= money($p->costo) ?></td>
                <td class="text-right fw-bold text-brand"><?= money($p->precio_venta) ?></td>
                <td class="text-right <?= (!$p->es_servicio && $p->stock_actual <= $p->stock_minimo) ? 'text-danger fw-bold' : '' ?>">
                    <?= $p->es_servicio ? '—' : $p->stock_actual ?>
                </td>
                <td><a href="form.php?id=<?= $p->id ?>" class="btn btn-secondary btn-sm"><i class="bi bi-pencil"></i></a></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="8" class="text-center text-muted" style="padding:32px">No hay productos.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body">
        <?php $pages=$result['pages'];$page=$result['page']; if($pages>1){echo '<div class="pagination">';for($i=1;$i<=$pages;$i++){$a=$i===$page?'active':'';echo "<a href='?page=$i&q=".urlencode($q)."&tipo=".urlencode($tipo)."' class='page-link $a'>$i</a>";}echo '</div>';} ?>
    </div>
</div>
<?php renderFooter(); ?>
