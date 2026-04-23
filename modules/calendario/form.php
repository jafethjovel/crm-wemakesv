<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$id     = (int)($_GET['id'] ?? 0);
$evento = $id ? dbFetch("SELECT * FROM eventos WHERE id=?", [$id]) : null;
$fecha  = $_GET['fecha'] ?? '';
$clientes = dbFetchAll("SELECT * FROM clientes WHERE activo=1 ORDER BY nombre");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $data = [
        'titulo'             => trim($_POST['titulo']),
        'descripcion'        => trim($_POST['descripcion'] ?? ''),
        'tipo'               => $_POST['tipo'] ?? 'otro',
        'fecha_inicio'       => $_POST['fecha_inicio'],
        'fecha_fin'          => $_POST['fecha_fin'] ?: null,
        'todo_el_dia'        => isset($_POST['todo_el_dia']) ? 1 : 0,
        'cliente_id'         => $_POST['cliente_id'] ?: null,
        'user_id'            => $_SESSION['user_id'],
        'color'              => $_POST['color'] ?? '#3b82f6',
        'recordatorio_email' => isset($_POST['recordatorio_email']) ? 1 : 0,
    ];

    if ($_POST['action'] ?? '' === 'delete' && $evento) {
        dbQuery("DELETE FROM eventos WHERE id=?", [$id]);
        redirect(APP_URL . '/modules/calendario/', 'success', 'Evento eliminado.');
    }

    if ($evento) {
        dbUpdate('eventos', $data, 'id=?', [$id]);
        redirect(APP_URL . '/modules/calendario/', 'success', 'Evento actualizado.');
    } else {
        dbInsert('eventos', $data);
        redirect(APP_URL . '/modules/calendario/', 'success', 'Evento creado.');
    }
}

$titulo = $evento ? 'Editar Evento' : 'Nuevo Evento';
renderHeader($titulo);
$v = fn($f) => h($evento->$f ?? $_POST[$f] ?? '');
?>
<div class="card" style="max-width:560px">
    <div class="card-header"><span class="card-title"><?= $titulo ?></span></div>
    <div class="card-body">
        <form method="POST">
            <?= csrfField() ?>
            <div class="form-group"><label class="form-label">Título *</label><input type="text" name="titulo" class="form-control" value="<?= $v('titulo') ?>" required></div>
            <div class="grid-2">
                <div class="form-group"><label class="form-label">Tipo</label>
                    <select name="tipo" class="form-control">
                        <?php foreach (['pago','vencimiento','cita','seguimiento','otro'] as $t): ?>
                        <option value="<?= $t ?>" <?= $v('tipo')===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Color</label>
                    <input type="color" name="color" class="form-control" value="<?= h($evento->color ?? '#3b82f6') ?>" style="height:40px;cursor:pointer">
                </div>
                <div class="form-group"><label class="form-label">Inicio *</label>
                    <input type="datetime-local" name="fecha_inicio" class="form-control" value="<?= h($evento ? str_replace(' ','T',$evento->fecha_inicio) : ($fecha ? $fecha.'T08:00' : '')) ?>" required>
                </div>
                <div class="form-group"><label class="form-label">Fin</label>
                    <input type="datetime-local" name="fecha_fin" class="form-control" value="<?= h($evento && $evento->fecha_fin ? str_replace(' ','T',$evento->fecha_fin) : '') ?>">
                </div>
            </div>
            <div class="form-group"><label class="form-label">Cliente relacionado</label>
                <select name="cliente_id" class="form-control">
                    <option value="">— Ninguno —</option>
                    <?php foreach ($clientes as $c): ?>
                    <option value="<?= $c->id ?>" <?= ($evento && $evento->cliente_id == $c->id)?'selected':'' ?>><?= h($c->nombre . ' ' . $c->apellido) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group"><label class="form-label">Descripción</label><textarea name="descripcion" class="form-control"><?= $v('descripcion') ?></textarea></div>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary">Guardar</button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
                <?php if ($evento): ?>
                <button type="submit" name="action" value="delete" class="btn btn-danger btn-sm" style="margin-left:auto" onclick="return confirm('¿Eliminar evento?')">Eliminar</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>
<?php renderFooter(); ?>
