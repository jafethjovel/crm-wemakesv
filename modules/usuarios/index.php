<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();
if (!isAdmin()) redirect(APP_URL . '/', 'error', 'Sin permisos.');

$usuarios = dbFetchAll("SELECT * FROM users ORDER BY nombre");
renderHeader('Usuarios');
?>
<div id="page-actions">
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo Usuario</a>
</div>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Nombre</th><th>Email</th><th>Rol</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($usuarios as $u): ?>
            <tr>
                <td class="fw-bold"><?= h($u->nombre . ' ' . $u->apellido) ?></td>
                <td><?= h($u->email) ?></td>
                <td><span class="badge <?= $u->rol==='admin'?'badge-brand':'badge-info' ?>"><?= h($u->rol) ?></span></td>
                <td><span class="badge <?= $u->activo?'badge-success':'badge-danger' ?>"><?= $u->activo?'Activo':'Inactivo' ?></span></td>
                <td class="text-right"><a href="form.php?id=<?= $u->id ?>" class="btn btn-secondary btn-sm"><i class="bi bi-pencil"></i> Editar</a></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php renderFooter(); ?>
