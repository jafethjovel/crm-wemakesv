<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$datos = [];
for ($i = 11; $i >= 0; $i--) {
    $inicio = date('Y-m-01', strtotime("-$i months"));
    $fin    = date('Y-m-t', strtotime("-$i months"));
    $v = dbFetch("SELECT SUM(total) as v, SUM(ganancia) as g FROM ventas WHERE fecha_venta BETWEEN ? AND ?", [$inicio, $fin]);
    $datos[] = ['mes' => date('M Y', strtotime($inicio)), 'ventas' => (float)($v->v ?? 0), 'ganancia' => (float)($v->g ?? 0)];
}

$topServicios = dbFetchAll("SELECT descripcion, SUM(ganancia_item) as total_ganancia, SUM(subtotal) as total_ventas FROM venta_items GROUP BY descripcion ORDER BY total_ganancia DESC LIMIT 10");

renderHeader('Estadísticas', '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>');
?>
<div class="grid-2">
<div class="card">
    <div class="card-header"><span class="card-title">Ventas y ganancias (12 meses)</span></div>
    <div class="card-body"><canvas id="chartMain" height="200"></canvas></div>
</div>
<div class="card">
    <div class="card-header"><span class="card-title">Top servicios por ganancia</span></div>
    <div class="card-body" style="padding:0">
        <table>
            <thead><tr><th>#</th><th>Servicio</th><th class="text-right">Ganancia</th><th class="text-right">Ventas</th></tr></thead>
            <tbody>
            <?php foreach ($topServicios as $i => $s): ?>
            <tr>
                <td class="text-muted"><?= $i+1 ?></td>
                <td><?= h(mb_substr($s->descripcion, 0, 35)) ?></td>
                <td class="text-right text-success fw-bold"><?= money($s->total_ganancia) ?></td>
                <td class="text-right"><?= money($s->total_ventas) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div>

<script>
const d = <?= json_encode($datos) ?>;
new Chart(document.getElementById('chartMain'), {
    type: 'line',
    data: {
        labels: d.map(x => x.mes),
        datasets: [
            { label: 'Ventas', data: d.map(x=>x.ventas), borderColor: '#f97316', backgroundColor: 'rgba(249,115,22,.1)', fill: true, tension: .4 },
            { label: 'Ganancias', data: d.map(x=>x.ganancia), borderColor: '#22c55e', backgroundColor: 'rgba(34,197,94,.1)', fill: true, tension: .4 },
        ]
    },
    options: { responsive:true, plugins:{legend:{position:'top'}}, scales:{y:{ticks:{callback:v=>'$'+v.toLocaleString()}}} }
});
</script>
<?php renderFooter(); ?>
