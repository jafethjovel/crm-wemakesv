<?php
// ============================================================
// CONFIGURACIÓN DE BASE DE DATOS Y SISTEMA
// ============================================================

// Carga credenciales de BD del archivo de entorno (no subir db.php al repo)
$_db_file = __DIR__ . '/db.php';
if (!file_exists($_db_file)) {
    die('<div style="padding:20px;background:#fee2e2;color:#b91c1c;font-family:sans-serif">
        Falta el archivo <strong>includes/db.php</strong>.<br>
        Copia <code>includes/db.example.php</code> como <code>includes/db.php</code> y configura tus credenciales.
    </div>');
}
require_once $_db_file;
unset($_db_file);

// APP_URL se detecta automáticamente según el servidor.
// __DIR__ es siempre la carpeta "includes/", dirname(__DIR__) es la raíz del proyecto.
$_proto    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_doc_root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$_prj_root = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
$_base     = str_replace($_doc_root, '', $_prj_root);
define('APP_URL', $_proto . '://' . $_host . $_base);
unset($_proto, $_host, $_doc_root, $_prj_root, $_base);

define('APP_NAME',    'We Make Marketing CRM');
define('APP_VERSION', '1.0.0');
define('TIMEZONE',    'America/El_Salvador');
define('IVA', 0.13);

date_default_timezone_set(TIMEZONE);

// Conexión PDO global
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="padding:20px;background:#fee2e2;color:#b91c1c;font-family:sans-serif">Error de conexión: ' . $e->getMessage() . '</div>');
        }
    }
    return $pdo;
}

// Query helpers
function dbQuery(string $sql, array $params = []): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function dbFetch(string $sql, array $params = []): ?object {
    return dbQuery($sql, $params)->fetch() ?: null;
}

function dbFetchAll(string $sql, array $params = []): array {
    return dbQuery($sql, $params)->fetchAll();
}

function dbInsert(string $table, array $data): int {
    $data['created_at'] = $data['created_at'] ?? date('Y-m-d H:i:s');
    $data['updated_at'] = date('Y-m-d H:i:s');
    $cols = implode(', ', array_keys($data));
    $vals = implode(', ', array_fill(0, count($data), '?'));
    dbQuery("INSERT INTO $table ($cols) VALUES ($vals)", array_values($data));
    return (int) db()->lastInsertId();
}

function dbUpdate(string $table, array $data, string $where, array $whereParams = []): void {
    $data['updated_at'] = date('Y-m-d H:i:s');
    $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
    dbQuery("UPDATE $table SET $set WHERE $where", [...array_values($data), ...$whereParams]);
}

// Session helpers
function sessionStart(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name('crm_wemakesv');
        session_start();
    }
}

function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

function isAdmin(): bool {
    return ($_SESSION['user_rol'] ?? '') === 'admin';
}

function currentUser(): ?object {
    if (!isLoggedIn()) return null;
    return (object) $_SESSION;
}

// CSRF
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            die('Token CSRF inválido.');
        }
    }
}

// Flash messages
function flashSet(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flashGet(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// Sanitize
function h(mixed $val): string {
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
}

function money(mixed $val): string {
    return '$' . number_format((float)$val, 2);
}

function dateFormat(string $date, string $format = 'd/m/Y'): string {
    return $date ? date($format, strtotime($date)) : '—';
}

// Activity log
function logActivity(string $accion, string $modulo = '', string $desc = ''): void {
    if (isLoggedIn()) {
        dbQuery("INSERT INTO activity_logs (user_id, accion, modulo, descripcion, ip_address, created_at) VALUES (?,?,?,?,?,?)", [
            $_SESSION['user_id'], $accion, $modulo, $desc,
            $_SERVER['REMOTE_ADDR'] ?? '', date('Y-m-d H:i:s')
        ]);
    }
}

// Pagination
function paginate(string $sql, array $params, int $perPage = 20): array {
    $page    = max(1, (int)($_GET['page'] ?? 1));
    $offset  = ($page - 1) * $perPage;
    $total   = dbFetch("SELECT COUNT(*) as c FROM ($sql) t", $params)->c;
    $pages   = (int) ceil($total / $perPage);
    $items   = dbFetchAll("$sql LIMIT $perPage OFFSET $offset", $params);
    return compact('items', 'total', 'pages', 'page', 'perPage');
}

// Redirect
function redirect(string $url, string $flashType = '', string $flashMsg = ''): void {
    if ($flashType && $flashMsg) flashSet($flashType, $flashMsg);
    header("Location: $url");
    exit;
}

// Config DB
function getConfig(string $key, string $default = ''): string {
    $r = dbFetch("SELECT valor FROM configuraciones WHERE clave = ?", [$key]);
    return $r ? $r->valor : $default;
}
