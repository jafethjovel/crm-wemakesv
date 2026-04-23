<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/header.php';
sessionStart();
requireLogin();

$inicioMes = date('Y-m-01');
$hoy       = date('Y-m-d');
$inicioAnt = date('Y-m-01', strtotime('-1 month'));
$finAnt    = date('Y-m-t', strtotime('-1 month'));

// KPIs
$ventasMes = dbFetch("SELECT SUM(total) as total, SUM(ganancia) as ganancia, COUNT(*) as cnt
    FROM ventas WHERE fecha_venta >= ? AND estado IN ('pagada','credito')", [$inicioMes]);
$ventasAnt = dbFetch("SELECT SUM(total) as total FROM ventas WHERE fecha_venta BETWEEN ? AND ? AND estado IN ('pagada','credito')", [$inicioAnt, $finAnt]);
$variacion = ($ventasAnt->total ?? 0) > 0
    ? round((($ventasMes->total - $ventasAnt->total) / $ventasAnt->total) * 100, 1) : 0;

$pendientes = dbFetch("SELECT SUM(total) as total, COUNT(*) as cnt FROM ventas WHERE estado = 'credito'");
$bajoStock  = dbFetch("SELECT COUNT(*) as cnt FROM productos WHERE activo=1 AND es_servicio=0 AND stock_actual <= stock_minimo")->cnt;
$porVencer  = dbFetch("SELECT COUNT(*) as cnt FROM servicios_cliente WHERE fecha_vencimiento BETWEEN ? AND DATE_ADD(?, INTERVAL 30 DAY)", [$hoy, $hoy])->cnt;

// Top productos
$topProductos = dbFetchAll("SELECT vi.descripcion, SUM(vi.subtotal) as total_monto FROM venta_items vi
    JOIN ventas v ON v.id = vi.venta_id WHERE v.fecha_venta >= ?
    GROUP BY descripcion ORDER BY total_monto DESC LIMIT 5", [$inicioMes]);

// Eventos
$eventos = dbFetchAll("SELECT * FROM eventos WHERE fecha_inicio >= ? ORDER BY fecha_inicio LIMIT 5", [$hoy]);

// Gráfico 6 meses
$grafico = [];
for ($i = 5; $i >= 0; $i--) {
    $m = date('Y-m-01', strtotime("-$i months"));
    $mf = date('Y-m-t', strtotime("-$i months"));
    $v = dbFetch("SELECT SUM(total) as v, SUM(ganancia) as g FROM ventas WHERE fecha_venta BETWEEN ? AND ?", [$m, $mf]);
    $grafico[] = ['mes' => date('M Y', strtotime($m)), 'ventas' => (float)($v->v ?? 0), 'ganancia' => (float)($v->g ?? 0)];
}

renderHeader('Dashboard', '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>');
?>

<!-- KPIs -->
<div class="kpi-grid">
    <div class="kpi-card">
        <div class="kpi-icon" style="background:#fff7ed;color:#f97316">💰</div>
        <div class="kpi-label">Ventas del mes</div>
        <div class="kpi-value" style="color:#f97316"><?= money($ventasMes->total ?? 0) ?></div>
        <div class="kpi-sub"><?= $ventasMes->cnt ?? 0 ?> facturas ·
            <span style="color:<?= $variacion >= 0 ? '#22c55e' : '#ef4444' ?>">
                <?= $variacion >= 0 ? '↑' : '↓' ?> <?= abs($variacion) ?>% vs mes ant.
            </span>
        </div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon" style="background:#f0fdf4;color:#22c55e">📈</div>
        <div class="kpi-label">Ganancia del mes</div>
        <div class="kpi-value" style="color:#22c55e"><?= money($ventasMes->ganancia ?? 0) ?></div>
        <div class="kpi-sub">Margen: <?= $ventasMes->total > 0 ? round(($ventasMes->ganancia / $ventasMes->total) * 100, 1) : 0 ?>%</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon" style="background:#fef9c3;color:#f59e0b">⏳</div>
        <div class="kpi-label">Cuentas por cobrar</div>
        <div class="kpi-value" style="color:#f59e0b"><?= money($pendientes->total ?? 0) ?></div>
        <div class="kpi-sub"><?= $pendientes->cnt ?? 0 ?> facturas a crédito</div>
    </div>
    <div class="kpi-card">
        <div class="kpi-icon" style="background:#fce7f3;color:#db2777">⚠️</div>
        <div class="kpi-label">Alertas</div>
        <div class="kpi-value" style="color:#db2777"><?= $bajoStock + $porVencer ?></div>
        <div class="kpi-sub"><?= $bajoStock ?> bajo stock · <?= $porVencer ?> servicios por vencer</div>
    </div>
</div>

<div class="grid-2">
    <!-- Gráfico -->
    <div class="card">
        <div class="card-header"><span class="card-title">Ventas últimos 6 meses</span></div>
        <div class="card-body"><canvas id="chartVentas" height="180"></canvas></div>
    </div>
    <!-- Top productos -->
    <div class="card">
        <div class="card-header"><span class="card-title">Top servicios del mes</span></div>
        <div class="card-body" style="padding:0">
            <table>
                <thead><tr><th>Servicio</th><th class="text-right">Ventas</th></tr></thead>
                <tbody>
                <?php if ($topProductos): ?>
                <?php foreach ($topProductos as $p): ?>
                <tr>
                    <td><?= h(mb_substr($p->descripcion, 0, 40)) ?></td>
                    <td class="text-right fw-bold"><?= money($p->total_monto) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php else: ?>
                <tr><td colspan="2" class="text-center text-muted" style="padding:24px">Sin ventas este mes</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($eventos): ?>
<div class="card mt-4">
    <div class="card-header">
        <span class="card-title">Próximos eventos</span>
        <a href="<?= APP_URL ?>/modules/calendario/" class="btn btn-secondary btn-sm">Ver calendario</a>
    </div>
    <div class="card-body" style="padding:0">
        <table>
            <thead><tr><th>Evento</th><th>Fecha</th><th>Tipo</th></tr></thead>
            <tbody>
            <?php foreach ($eventos as $e): ?>
            <tr>
                <td><?= h($e->titulo) ?></td>
                <td><?= dateFormat($e->fecha_inicio, 'd/m/Y H:i') ?></td>
                <td><span class="badge badge-info"><?= h($e->tipo) ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
const datos = <?= json_encode($grafico) ?>;
new Chart(document.getElementById('chartVentas'), {
    type: 'bar',
    data: {
        labels: datos.map(d => d.mes),
        datasets: [
            { label: 'Ventas', data: datos.map(d => d.ventas), backgroundColor: 'rgba(249,115,22,.8)', borderRadius: 6 },
            { label: 'Ganancia', data: datos.map(d => d.ganancia), backgroundColor: 'rgba(34,197,94,.7)', borderRadius: 6 },
        ]
    },
    options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { y: { ticks: { callback: v => '$' + v.toLocaleString() } } } }
});
</script>

<?php renderFooter(); ?>
