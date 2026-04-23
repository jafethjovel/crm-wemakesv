<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$id = (int)($_GET['id'] ?? 0);
$c  = dbFetch("SELECT * FROM clientes WHERE id = ?", [$id]);
if (!$c) redirect(APP_URL . '/modules/clientes/', 'error', 'Cliente no encontrado.');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'servicio') {
    verifyCsrf();
    dbInsert('servicios_cliente', [
        'cliente_id'        => $id,
        'tipo'              => $_POST['tipo'],
        'nombre'            => $_POST['nombre'],
        'proveedor'         => $_POST['proveedor'] ?? '',
        'fecha_inicio'      => $_POST['fecha_inicio'] ?: null,
        'fecha_vencimiento' => $_POST['fecha_vencimiento'] ?: null,
        'costo_anual'       => (float)($_POST['costo_anual'] ?? 0),
        'precio_cobrado'    => (float)($_POST['precio_cobrado'] ?? 0),
        'notas'             => $_POST['notas'] ?? '',
    ]);
    redirect(APP_URL . '/modules/clientes/ver.php?id=' . $id, 'success', 'Servicio agregado.');
}

$ventas    = dbFetchAll("SELECT * FROM ventas WHERE cliente_id = ? ORDER BY fecha_venta DESC LIMIT 10", [$id]);
$servicios = dbFetchAll("SELECT * FROM servicios_cliente WHERE cliente_id = ? ORDER BY fecha_vencimiento", [$id]);

renderHeader('Cliente: ' . $c->nombre);
?>
<div id="page-actions">
    <a href="<?= APP_URL ?>/modules/ventas/form.php?cliente_id=<?= $id ?>" class="btn btn-primary btn-sm">+ Nueva Venta</a>
    <a href="<?= APP_URL ?>/modules/cotizaciones/form.php?cliente_id=<?= $id ?>" class="btn btn-secondary btn-sm">+ Cotización</a>
    <a href="form.php?id=<?= $id ?>" class="btn btn-secondary btn-sm"><i class="bi bi-pencil"></i> Editar</a>
</div>

<div class="grid-2">
<div class="card">
    <div class="card-header"><span class="card-title">Información del cliente</span></div>
    <div class="card-body">
        <table style="width:100%">
            <?php $row = fn($l,$v) => "<tr><td class='text-muted' style='width:40%;padding:6px 0'>$l</td><td>" . h($v ?: '—') . "</td></tr>"; ?>
            <?= $row('Nombre', $c->nombre . ' ' . $c->apellido) ?>
            <?= $row('Empresa', $c->empresa) ?>
            <?= $row('NIT', $c->nit) ?>
            <?= $row('DUI', $c->dui) ?>
            <?= $row('Teléfono', $c->telefono) ?>
            <?= $row('Email', $c->email) ?>
            <?= $row('Dirección', $c->direccion) ?>
            <?= $row('Municipio', $c->municipio . ($c->departamento ? ', ' . $c->departamento : '')) ?>
        </table>
        <?php if ($c->notas): ?><hr class="divider"><p class="text-muted" style="font-size:13px"><?= h($c->notas) ?></p><?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-header">
        <span class="card-title">Servicios</span>
        <button onclick="document.getElementById('modal-servicio').classList.add('open')" class="btn btn-secondary btn-sm">+ Agregar</button>
    </div>
    <div class="card-body" style="padding:0">
        <table>
            <thead><tr><th>Servicio</th><th>Tipo</th><th>Vence</th><th>Precio</th></tr></thead>
            <tbody>
            <?php if ($servicios): foreach ($servicios as $s): ?>
            <tr>
                <td><?= h($s->nombre) ?></td>
                <td><span class="badge badge-info"><?= h($s->tipo) ?></span></td>
                <td <?= ($s->fecha_vencimiento && $s->fecha_vencimiento <= date('Y-m-d', strtotime('+30 days'))) ? 'style="color:var(--danger)"' : '' ?>>
                    <?= $s->fecha_vencimiento ? dateFormat($s->fecha_vencimiento) : '—' ?>
                </td>
                <td><?= money($s->precio_cobrado) ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="4" class="text-center text-muted" style="padding:16px">Sin servicios</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div>

<div class="card mt-4">
    <div class="card-header"><span class="card-title">Últimas ventas</span></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>N° Documento</th><th>Fecha</th><th>Total</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            <?php if ($ventas): foreach ($ventas as $v): ?>
            <tr>
                <td class="font-mono"><?= h($v->numero_documento) ?></td>
                <td><?= dateFormat($v->fecha_venta) ?></td>
                <td class="fw-bold"><?= money($v->total) ?></td>
                <td><?php $b=['pagada'=>'badge-success','credito'=>'badge-warning','anulada'=>'badge-danger','pendiente'=>'badge-gray']; echo '<span class="badge '.($b[$v->estado]??'badge-gray').'">'.h($v->estado).'</span>'; ?></td>
                <td><a href="<?= APP_URL ?>/modules/ventas/ver.php?id=<?= $v->id ?>" class="btn btn-secondary btn-sm">Ver</a></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="5" class="text-center text-muted" style="padding:16px">Sin ventas</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="modal-servicio" class="modal-overlay">
    <div class="modal-box">
        <div class="card-header"><span class="card-title">Agregar Servicio</span>
            <button onclick="document.getElementById('modal-servicio').classList.remove('open')" class="btn btn-secondary btn-sm">✕</button>
        </div>
        <div class="card-body">
            <form method="POST">
                <?= csrfField() ?><input type="hidden" name="action" value="servicio">
                <div class="grid-2">
                    <div class="form-group"><label class="form-label">Tipo</label>
                        <select name="tipo" class="form-control"><option>dominio</option><option>hosting</option><option>ssl</option><option>email</option><option>otro</option></select>
                    </div>
                    <div class="form-group"><label class="form-label">Nombre *</label><input type="text" name="nombre" class="form-control" required></div>
                    <div class="form-group"><label class="form-label">Proveedor</label><input type="text" name="proveedor" class="form-control"></div>
                    <div class="form-group"><label class="form-label">Costo anual</label><input type="number" name="costo_anual" class="form-control" step="0.01"></div>
                    <div class="form-group"><label class="form-label">Precio cobrado</label><input type="number" name="precio_cobrado" class="form-control" step="0.01"></div>
                    <div class="form-group"><label class="form-label">Vencimiento</label><input type="date" name="fecha_vencimiento" class="form-control"></div>
                </div>
                <button class="btn btn-primary">Guardar</button>
            </form>
        </div>
    </div>
</div>
<?php renderFooter(); ?>
