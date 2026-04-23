<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();
renderHeader('Reportes');
?>
<div class="grid-3">
    <a href="ventas.php" class="card" style="text-decoration:none;padding:24px;display:block">
        <div style="font-size:36px;margin-bottom:12px">📊</div>
        <div class="card-title" style="margin-bottom:6px">Reporte de Ventas</div>
        <p class="text-muted" style="font-size:13px">Listado de ventas por período con totales y exportación CSV.</p>
    </a>
    <a href="estadisticas.php" class="card" style="text-decoration:none;padding:24px;display:block">
        <div style="font-size:36px;margin-bottom:12px">📈</div>
        <div class="card-title" style="margin-bottom:6px">Estadísticas</div>
        <p class="text-muted" style="font-size:13px">Gráficos de ventas y ganancias de los últimos 12 meses.</p>
    </a>
</div>
<?php renderFooter(); ?>
