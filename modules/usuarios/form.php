<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();
if (!isAdmin()) redirect(APP_URL . '/', 'error', 'Sin permisos.');

$id     = (int)($_GET['id'] ?? 0);
$user   = $id ? dbFetch("SELECT * FROM users WHERE id=?", [$id]) : null;
$titulo = $user ? 'Editar: ' . $user->nombre : 'Nuevo Usuario';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $data = [
        'nombre'   => trim($_POST['nombre']),
        'apellido' => trim($_POST['apellido']),
        'rol'      => $_POST['rol'],
        'activo'   => isset($_POST['activo']) ? 1 : 0,
    ];
    if ($_POST['password']) $data['password'] = password_hash($_POST['password'], PASSWORD_DEFAULT);
    if ($user) {
        dbUpdate('users', $data, 'id=?', [$id]);
        redirect(APP_URL . '/modules/usuarios/', 'success', 'Usuario actualizado.');
    } else {
        if (!$_POST['password']) redirect(APP_URL . '/modules/usuarios/form.php', 'error', 'La contraseña es requerida.');
        $data['email']  = trim($_POST['email']);
        $exist = dbFetch("SELECT id FROM users WHERE email=?", [$data['email']]);
        if ($exist) redirect(APP_URL . '/modules/usuarios/form.php', 'error', 'El email ya está en uso.');
        dbInsert('users', $data);
        redirect(APP_URL . '/modules/usuarios/', 'success', 'Usuario creado.');
    }
}

renderHeader($titulo);
$v = fn($f) => h($user->$f ?? $_POST[$f] ?? '');
?>
<div class="card" style="max-width:480px">
    <div class="card-header"><span class="card-title"><?= $titulo ?></span></div>
    <div class="card-body">
        <form method="POST">
            <?= csrfField() ?>
            <div class="grid-2">
                <div class="form-group"><label class="form-label">Nombre *</label><input type="text" name="nombre" class="form-control" value="<?= $v('nombre') ?>" required></div>
                <div class="form-group"><label class="form-label">Apellido *</label><input type="text" name="apellido" class="form-control" value="<?= $v('apellido') ?>" required></div>
            </div>
            <?php if (!$user): ?>
            <div class="form-group"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" required></div>
            <?php else: ?>
            <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-control" value="<?= h($user->email) ?>" readonly style="background:#f8fafc"></div>
            <?php endif; ?>
            <div class="form-group"><label class="form-label">Rol *</label>
                <select name="rol" class="form-control">
                    <?php foreach (['admin','vendedor','tecnico'] as $r): ?>
                    <option value="<?= $r ?>" <?= $v('rol')===$r?'selected':'' ?>><?= ucfirst($r) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Contraseña <?= $user?'(dejar en blanco para no cambiar)':'' ?></label><input type="password" name="password" class="form-control" <?= !$user?'required':'' ?>></div>
            <?php if ($user): ?>
            <div class="form-group"><label style="display:flex;align-items:center;gap:8px;cursor:pointer"><input type="checkbox" name="activo" <?= $user->activo?'checked':'' ?>> Usuario activo</label></div>
            <?php endif; ?>
            <div class="flex gap-2">
                <button class="btn btn-primary">Guardar</button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
<?php renderFooter(); ?>
