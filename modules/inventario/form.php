<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$id      = (int)($_GET['id'] ?? 0);
$prod    = $id ? dbFetch("SELECT * FROM productos WHERE id=?", [$id]) : null;
$titulo  = $prod ? 'Editar Producto' : 'Nuevo Producto';
$cats    = dbFetchAll("SELECT * FROM categorias ORDER BY nombre");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $tipo = $_POST['tipo'];
    $data = [
        'nombre'         => trim($_POST['nombre']),
        'tipo'           => $tipo,
        'descripcion'    => trim($_POST['descripcion'] ?? ''),
        'categoria_id'   => $_POST['categoria_id'] ?: null,
        'costo'          => (float)($_POST['costo'] ?? 0),
        'precio_venta'   => (float)$_POST['precio_venta'],
        'iva_porcentaje' => 13.00,
        'aplica_iva'     => isset($_POST['aplica_iva']) ? 1 : 0,
        'stock_actual'   => (int)($_POST['stock_actual'] ?? 0),
        'stock_minimo'   => (int)($_POST['stock_minimo'] ?? 0),
        'es_servicio'    => in_array($tipo, ['servicio','reparacion','hosting','diseno']) ? 1 : 0,
        'activo'         => 1,
    ];
    if ($prod) {
        dbUpdate('productos', $data, 'id=?', [$id]);
        redirect(APP_URL . '/modules/inventario/', 'success', 'Producto actualizado.');
    } else {
        $data['codigo']  = strtoupper(trim($_POST['codigo']));
        $data['user_id'] = $_SESSION['user_id'];
        dbInsert('productos', $data);
        redirect(APP_URL . '/modules/inventario/', 'success', 'Producto creado.');
    }
}

renderHeader($titulo);
$v = fn($f) => h($prod->$f ?? $_POST[$f] ?? '');
?>
<div class="card" style="max-width:680px">
    <div class="card-header"><span class="card-title"><?= $titulo ?></span></div>
    <div class="card-body">
        <form method="POST">
            <?= csrfField() ?>
            <div class="grid-2">
                <?php if (!$prod): ?>
                <div class="form-group"><label class="form-label">Código *</label><input type="text" name="codigo" class="form-control" value="<?= $v('codigo') ?>" required></div>
                <?php else: ?>
                <div class="form-group"><label class="form-label">Código</label><input type="text" class="form-control" value="<?= h($prod->codigo) ?>" readonly style="background:#f8fafc"></div>
                <?php endif; ?>
                <div class="form-group"><label class="form-label">Nombre *</label><input type="text" name="nombre" class="form-control" value="<?= $v('nombre') ?>" required></div>
                <div class="form-group"><label class="form-label">Tipo *</label>
                    <select name="tipo" class="form-control" required>
                        <?php foreach (['servicio','hardware','software','reparacion','hosting','diseno','otro'] as $t): ?>
                        <option value="<?= $t ?>" <?= $v('tipo')===$t?'selected':'' ?>><?= ucfirst($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Categoría</label>
                    <select name="categoria_id" class="form-control">
                        <option value="">— Sin categoría —</option>
                        <?php foreach ($cats as $c): ?>
                        <option value="<?= $c->id ?>" <?= $v('categoria_id')==$c->id?'selected':'' ?>><?= h($c->nombre) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="form-label">Costo</label><input type="number" name="costo" class="form-control" value="<?= $v('costo') ?>" step="0.01" min="0"></div>
                <div class="form-group"><label class="form-label">Precio de venta *</label><input type="number" name="precio_venta" class="form-control" value="<?= $v('precio_venta') ?>" step="0.01" min="0" required></div>
                <div class="form-group"><label class="form-label">Stock actual</label><input type="number" name="stock_actual" class="form-control" value="<?= $v('stock_actual') ?>" min="0"></div>
                <div class="form-group"><label class="form-label">Stock mínimo</label><input type="number" name="stock_minimo" class="form-control" value="<?= $v('stock_minimo') ?>" min="0"></div>
            </div>
            <div class="form-group"><label class="form-label">Descripción</label><textarea name="descripcion" class="form-control"><?= $v('descripcion') ?></textarea></div>
            <div class="form-group">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer">
                    <input type="checkbox" name="aplica_iva" <?= ($prod ? $prod->aplica_iva : 1) ? 'checked' : '' ?>>
                    Aplica IVA 13%
                </label>
            </div>
            <div class="flex gap-2">
                <button class="btn btn-primary">Guardar</button>
                <a href="index.php" class="btn btn-secondary">Cancelar</a>
            </div>
        </form>
    </div>
</div>
<?php renderFooter(); ?>
