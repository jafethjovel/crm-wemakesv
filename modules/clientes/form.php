<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$id = (int)($_GET['id'] ?? 0);
$cliente = $id ? dbFetch("SELECT * FROM clientes WHERE id = ?", [$id]) : null;
$titulo  = $cliente ? 'Editar Cliente' : 'Nuevo Cliente';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $data = [
        'tipo_persona' => $_POST['tipo_persona'],
        'nombre'       => trim($_POST['nombre']),
        'apellido'     => trim($_POST['apellido'] ?? ''),
        'empresa'      => trim($_POST['empresa'] ?? ''),
        'nit'          => trim($_POST['nit'] ?? ''),
        'dui'          => trim($_POST['dui'] ?? ''),
        'telefono'     => trim($_POST['telefono'] ?? ''),
        'email'        => trim($_POST['email'] ?? ''),
        'direccion'    => trim($_POST['direccion'] ?? ''),
        'municipio'    => trim($_POST['municipio'] ?? ''),
        'departamento' => trim($_POST['departamento'] ?? ''),
        'notas'        => trim($_POST['notas'] ?? ''),
    ];
    if ($cliente) {
        dbUpdate('clientes', $data, 'id = ?', [$id]);
        redirect(APP_URL . '/modules/clientes/ver.php?id=' . $id, 'success', 'Cliente actualizado.');
    } else {
        $data['activo']  = 1;
        $data['user_id'] = $_SESSION['user_id'];
        $newId = dbInsert('clientes', $data);
        redirect(APP_URL . '/modules/clientes/ver.php?id=' . $newId, 'success', 'Cliente creado exitosamente.');
    }
}

renderHeader($titulo);
$v = fn($f) => h($cliente->$f ?? $_POST[$f] ?? '');
?>
<div class="card" style="max-width:760px">
    <div class="card-header"><span class="card-title"><?= $titulo ?></span></div>
    <div class="card-body">
        <form method="POST">
            <?= csrfField() ?>
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Tipo *</label>
                    <select name="tipo_persona" class="form-control">
                        <option value="natural" <?= $v('tipo_persona')==='natural'?'selected':'' ?>>Persona Natural</option>
                        <option value="juridica" <?= $v('tipo_persona')==='juridica'?'selected':'' ?>>Persona Jurídica</option>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Nombre *</label><input type="text" name="nombre" class="form-control" value="<?= $v('nombre') ?>" required></div>
                <div class="form-group"><label class="form-label">Apellido</label><input type="text" name="apellido" class="form-control" value="<?= $v('apellido') ?>"></div>
                <div class="form-group"><label class="form-label">Empresa</label><input type="text" name="empresa" class="form-control" value="<?= $v('empresa') ?>"></div>
                <div class="form-group"><label class="form-label">NIT</label><input type="text" name="nit" class="form-control" value="<?= $v('nit') ?>"></div>
                <div class="form-group"><label class="form-label">DUI</label><input type="text" name="dui" class="form-control" value="<?= $v('dui') ?>"></div>
                <div class="form-group"><label class="form-label">Teléfono</label><input type="text" name="telefono" class="form-control" value="<?= $v('telefono') ?>"></div>
                <div class="form-group"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= $v('email') ?>"></div>
                <div class="form-group"><label class="form-label">Municipio</label><input type="text" name="municipio" class="form-control" value="<?= $v('municipio') ?>"></div>
                <div class="form-group"><label class="form-label">Departamento</label><input type="text" name="departamento" class="form-control" value="<?= $v('departamento') ?>"></div>
            </div>
            <div class="form-group"><label class="form-label">Dirección</label><input type="text" name="direccion" class="form-control" value="<?= $v('direccion') ?>"></div>
            <div class="form-group"><label class="form-label">Notas</label><textarea name="notas" class="form-control"><?= $v('notas') ?></textarea></div>
            <div class="flex gap-2">
                <button class="btn btn-primary">Guardar</button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
<?php renderFooter(); ?>
