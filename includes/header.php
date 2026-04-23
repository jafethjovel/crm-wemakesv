<?php
// includes/header.php
function renderHeader(string $title = 'Dashboard', string $extraHead = ''): void {
    $flash = flashGet();
    $user  = currentUser();
    $initials = strtoupper(substr($user->user_nombre ?? 'U', 0, 1) . substr($user->user_apellido ?? 'S', 0, 1));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($title) ?> — We Make Marketing</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Syne:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/main.css">
    <?= $extraHead ?>
</head>
<body>

<!-- SIDEBAR -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="<?= APP_URL ?>/" class="brand">
            <span class="dot">🎯</span>
            <span>We Make</span>
        </a>
    </div>
    <nav class="sidebar-nav">
        <?php
        $current = basename($_SERVER['PHP_SELF']);
        $path    = $_SERVER['REQUEST_URI'];
        function navLink(string $href, string $icon, string $label, string $current, string $match): void {
            $active = (str_contains($current, $match) || str_contains($_SERVER['REQUEST_URI'] ?? '', $match)) ? 'active' : '';
            echo "<a href=\"$href\" class=\"nav-link $active\"><i class=\"bi bi-$icon\"></i> $label</a>";
        }
        ?>
        <div class="nav-section">Principal</div>
        <?php navLink(APP_URL.'/', 'speedometer2', 'Dashboard', $current, 'index.php'); ?>

        <div class="nav-section">Operaciones</div>
        <?php navLink(APP_URL.'/modules/clientes/', 'people', 'Clientes', $path, '/clientes/'); ?>
        <?php navLink(APP_URL.'/modules/ventas/', 'receipt', 'Ventas', $path, '/ventas/'); ?>
        <?php navLink(APP_URL.'/modules/cotizaciones/', 'file-earmark-text', 'Cotizaciones', $path, '/cotizaciones/'); ?>
        <?php navLink(APP_URL.'/modules/inventario/', 'box-seam', 'Inventario', $path, '/inventario/'); ?>

        <div class="nav-section">Gestión</div>
        <?php navLink(APP_URL.'/modules/calendario/', 'calendar3', 'Calendario', $path, '/calendario/'); ?>
        <?php navLink(APP_URL.'/modules/reportes/', 'bar-chart', 'Reportes', $path, '/reportes/'); ?>

        <?php if (isAdmin()): ?>
        <div class="nav-section">Admin</div>
        <?php navLink(APP_URL.'/modules/usuarios/', 'person-gear', 'Usuarios', $path, '/usuarios/'); ?>
        <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?= h($initials) ?></div>
            <div class="user-info">
                <div class="user-name"><?= h($user->user_nombre . ' ' . $user->user_apellido) ?></div>
                <div class="user-role"><?= h($user->user_rol) ?></div>
            </div>
            <form method="POST" action="<?= APP_URL ?>/logout.php" style="display:inline">
                <?= csrfField() ?>
                <button type="submit" class="logout-btn" title="Cerrar sesión"><i class="bi bi-box-arrow-right"></i></button>
            </form>
        </div>
    </div>
</aside>

<!-- MAIN -->
<main class="main">
    <div class="topbar">
        <span class="topbar-title"><?= h($title) ?></span>
        <div class="topbar-actions" id="topbar-actions"></div>
    </div>
    <div class="content">
        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
            <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
            <?= h($flash['msg']) ?>
        </div>
        <?php endif; ?>
<?php
}

function renderFooter(string $extraScripts = ''): void {
?>
    </div><!-- .content -->
</main>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
<?= $extraScripts ?>
</body>
</html>
<?php
}
