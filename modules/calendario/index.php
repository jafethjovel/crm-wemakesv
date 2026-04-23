<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/header.php';
sessionStart(); requireLogin();

$clientes = dbFetchAll("SELECT * FROM clientes WHERE activo=1 ORDER BY nombre");
$eventos  = dbFetchAll("SELECT e.*, c.nombre as cliente_nombre FROM eventos e LEFT JOIN clientes c ON c.id=e.cliente_id WHERE e.fecha_inicio >= DATE_SUB(NOW(), INTERVAL 30 DAY) ORDER BY e.fecha_inicio");

$eventosJson = array_map(fn($e) => [
    'id'    => $e->id,
    'title' => $e->titulo,
    'start' => $e->fecha_inicio,
    'end'   => $e->fecha_fin,
    'color' => $e->color ?? '#3b82f6',
    'allDay'=> (bool)$e->todo_el_dia,
], $eventos);

renderHeader('Calendario', '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.css">');
?>
<div id="page-actions">
    <a href="form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo Evento</a>
</div>
<div class="card">
    <div class="card-body">
        <div id="calendar"></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.9/index.global.min.js"></script>
<script>
const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
    initialView: 'dayGridMonth',
    locale: 'es',
    headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listMonth' },
    events: <?= json_encode($eventosJson) ?>,
    eventClick: function(info) {
        const e = info.event;
        if (confirm(e.title + '\n¿Ir a editar este evento?')) {
            window.location.href = 'form.php?id=' + e.id;
        }
    },
    dateClick: function(info) {
        window.location.href = 'form.php?fecha=' + info.dateStr;
    },
    height: 'auto',
    buttonText: { today: 'Hoy', month: 'Mes', week: 'Semana', list: 'Lista' }
});
calendar.render();
</script>
<?php renderFooter(); ?>
