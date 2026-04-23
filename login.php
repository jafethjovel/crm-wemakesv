<?php
require_once __DIR__ . '/includes/config.php';
sessionStart();

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = dbFetch("SELECT * FROM users WHERE email = ? AND activo = 1", [$email]);

    if ($user && password_verify($password, $user->password)) {
        $_SESSION['user_id']       = $user->id;
        $_SESSION['user_nombre']   = $user->nombre;
        $_SESSION['user_apellido'] = $user->apellido;
        $_SESSION['user_email']    = $user->email;
        $_SESSION['user_rol']      = $user->rol;
        $_SESSION['csrf_token']    = bin2hex(random_bytes(32));

        dbQuery("UPDATE users SET updated_at = ? WHERE id = ?", [date('Y-m-d H:i:s'), $user->id]);
        logActivity('login', 'auth');

        header('Location: ' . APP_URL . '/index.php');
        exit;
    } else {
        $error = 'Correo o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión — We Make Marketing CRM</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'DM Sans', sans-serif; min-height: 100vh; display: grid; grid-template-columns: 1fr 1fr; background: #f8fafc; }
        .hero { background: #0f172a; display: flex; flex-direction: column; justify-content: center; align-items: flex-start; padding: 64px; position: relative; overflow: hidden; }
        .hero::before { content: ''; position: absolute; inset: 0; background: radial-gradient(ellipse 70% 60% at 20% 50%, rgba(249,115,22,.18) 0%, transparent 70%); }
        .hero-content { position: relative; z-index: 1; }
        .hero-logo { display: flex; align-items: center; gap: 12px; margin-bottom: 48px; }
        .hero-dot { width: 44px; height: 44px; background: #f97316; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; }
        .hero-brand { font-family: 'Syne', sans-serif; font-size: 22px; font-weight: 800; color: #fff; }
        .hero h1 { font-family: 'Syne', sans-serif; font-size: 42px; font-weight: 800; color: #fff; line-height: 1.15; margin-bottom: 16px; }
        .hero h1 span { color: #f97316; }
        .hero p { color: rgba(255,255,255,.5); font-size: 16px; max-width: 380px; line-height: 1.7; }
        .features { margin-top: 48px; display: flex; flex-direction: column; gap: 14px; }
        .feature { display: flex; align-items: center; gap: 12px; color: rgba(255,255,255,.7); font-size: 14px; }
        .feature::before { content: '✓'; background: rgba(249,115,22,.2); color: #f97316; width: 24px; height: 24px; border-radius: 6px; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0; }
        .form-side { display: flex; align-items: center; justify-content: center; padding: 48px; }
        .form-box { width: 100%; max-width: 400px; }
        .form-box h2 { font-family: 'Syne', sans-serif; font-size: 26px; font-weight: 800; margin-bottom: 8px; }
        .form-box p { color: #64748b; margin-bottom: 32px; font-size: 14px; }
        .form-group { margin-bottom: 18px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; }
        .form-input { width: 100%; padding: 12px 16px; border: 1.5px solid #e2e8f0; border-radius: 10px; font-size: 14px; font-family: inherit; background: #fff; color: #0f172a; transition: border-color .15s; }
        .form-input:focus { outline: none; border-color: #f97316; box-shadow: 0 0 0 4px rgba(249,115,22,.12); }
        .btn-login { width: 100%; padding: 13px; background: #f97316; color: #fff; border: none; border-radius: 10px; font-size: 15px; font-weight: 700; font-family: inherit; cursor: pointer; transition: background .15s; margin-top: 8px; }
        .btn-login:hover { background: #ea580c; }
        .error-box { background: #fee2e2; border: 1px solid #fecaca; color: #b91c1c; padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 13.5px; }
        @media (max-width: 768px) { body { grid-template-columns: 1fr; } .hero { display: none; } }
    </style>
</head>
<body>
    <div class="hero">
        <div class="hero-content">
            <div class="hero-logo">
                <div class="hero-dot">🎯</div>
                <span class="hero-brand">We Make Marketing</span>
            </div>
            <h1>Tu CRM<br><span>todo en uno</span></h1>
            <p>Gestiona clientes, ventas, cotizaciones e inventario desde un solo lugar.</p>
            <div class="features">
                <div class="feature">Facturación y cotizaciones con PDF</div>
                <div class="feature">Control de inventario y stock</div>
                <div class="feature">Calendario y seguimiento de clientes</div>
                <div class="feature">Reportes y estadísticas de ventas</div>
            </div>
        </div>
    </div>
    <div class="form-side">
        <div class="form-box">
            <h2>Iniciar sesión</h2>
            <p>Accede con tu cuenta de We Make Marketing.</p>

            <?php if ($error): ?>
            <div class="error-box"><?= h($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Correo electrónico</label>
                    <input type="email" name="email" class="form-input" value="<?= h($_POST['email'] ?? '') ?>" placeholder="tu@email.com" required autofocus>
                </div>
                <div class="form-group">
                    <label class="form-label">Contraseña</label>
                    <input type="password" name="password" class="form-input" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn-login">Entrar al CRM →</button>
            </form>
        </div>
    </div>
</body>
</html>
