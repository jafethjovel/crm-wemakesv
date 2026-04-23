<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$q = trim($_GET['q'] ?? '');
$where = 'WHERE c.activo = 1';
$params = [];
if ($q) {
    $where .= " AND (c.nombre LIKE ? OR c.apellido LIKE ? OR c.empresa LIKE ? OR c.nit LIKE ? OR c.email LIKE ?)";
    $params = array_fill(0, 5, "%$q%");
}

$result = paginate("SELECT c.* FROM clientes c $where ORDER BY c.nombre", $params);
renderHeader('Clientes');
?>
<div id="page-actions">
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo Cliente</a>
</div>
<div class="card">
    <div class="card-header">
        <span class="card-title">Clientes (<?= $result['total'] ?>)</span>
        <form method="GET" style="display:flex;gap:8px">
            <input type="text" name="q" value="<?= h($q) ?>" class="form-control" placeholder="Buscar..." style="width:220px">
            <button class="btn btn-secondary btn-sm">Buscar</button>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Cliente</th><th>Empresa</th><th>Teléfono</th><th>Email</th><th>NIT</th><th></th></tr></thead>
            <tbody>
            <?php if ($result['items']): foreach ($result['items'] as $c): ?>
            <tr>
                <td><a href="ver.php?id=<?= $c->id ?>" style="font-weight:600;color:var(--brand)"><?= h($c->nombre . ' ' . $c->apellido) ?></a></td>
                <td><?= h($c->empresa ?: '—') ?></td>
                <td><?= h($c->telefono ?: '—') ?></td>
                <td><?= h($c->email ?: '—') ?></td>
                <td class="font-mono"><?= h($c->nit ?: '—') ?></td>
                <td class="text-right">
                    <a href="ver.php?id=<?= $c->id ?>" class="btn btn-secondary btn-sm"><i class="bi bi-eye"></i></a>
                    <a href="form.php?id=<?= $c->id ?>" class="btn btn-secondary btn-sm"><i class="bi bi-pencil"></i></a>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="6" class="text-center text-muted" style="padding:32px">No hay clientes registrados.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-body">
        <?php
        $pages = $result['pages']; $page = $result['page'];
        if ($pages > 1) {
            echo '<div class="pagination">';
            for ($i = 1; $i <= $pages; $i++) {
                $active = $i === $page ? 'active' : '';
                echo "<a href='?page=$i&q=" . urlencode($q) . "' class='page-link $active'>$i</a>";
            }
            echo '</div>';
        }
        ?>
    </div>
</div>
<?php renderFooter(); ?>
