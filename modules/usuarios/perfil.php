<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$user = dbFetch("SELECT * FROM users WHERE id=?", [$_SESSION['user_id']]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $data = ['nombre' => trim($_POST['nombre']), 'apellido' => trim($_POST['apellido'])];
    if ($_POST['password_nueva']) {
        if (!password_verify($_POST['password_actual'], $user->password)) {
            flashSet('error', 'Contraseña actual incorrecta.');
            header('Location: ' . APP_URL . '/modules/usuarios/perfil.php');
            exit;
        }
        $data['password'] = password_hash($_POST['password_nueva'], PASSWORD_DEFAULT);
    }
    dbUpdate('users', $data, 'id=?', [$_SESSION['user_id']]);
    $_SESSION['user_nombre']   = $data['nombre'];
    $_SESSION['user_apellido'] = $data['apellido'];
    redirect(APP_URL . '/modules/usuarios/perfil.php', 'success', 'Perfil actualizado.');
}

renderHeader('Mi Perfil');
?>
<div class="card" style="max-width:480px">
    <div class="card-header"><span class="card-title">Mi Perfil</span></div>
    <div class="card-body">
        <form method="POST">
            <?= csrfField() ?>
            <div class="grid-2">
                <div class="form-group"><label class="form-label">Nombre</label><input type="text" name="nombre" class="form-control" value="<?= h($user->nombre) ?>" required></div>
                <div class="form-group"><label class="form-label">Apellido</label><input type="text" name="apellido" class="form-control" value="<?= h($user->apellido) ?>" required></div>
            </div>
            <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-control" value="<?= h($user->email) ?>" readonly style="background:#f8fafc"></div>
            <hr class="divider">
            <p class="text-muted mb-4" style="font-size:13px">Dejar en blanco para no cambiar la contraseña</p>
            <div class="form-group"><label class="form-label">Contraseña actual</label><input type="password" name="password_actual" class="form-control"></div>
            <div class="form-group"><label class="form-label">Nueva contraseña</label><input type="password" name="password_nueva" class="form-control"></div>
            <button class="btn btn-primary">Actualizar perfil</button>
        </form>
    </div>
</div>
<?php renderFooter(); ?>
