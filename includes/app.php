<?php

const NCP_SESSION_LIFETIME = 50400;
const NCP_DEFAULT_PAYMENT_METHOD = 'پرداخت نشده';

function app_database_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $localConfigFile = __DIR__ . '/local-config.php';
    $localConfig = is_file($localConfigFile) ? require $localConfigFile : [];
    if (!is_array($localConfig)) {
        $localConfig = [];
    }
    $config = [
        'host' => getenv('NCP_DB_HOST') ?: ($localConfig['host'] ?? 'localhost'),
        'user' => getenv('NCP_DB_USER') ?: ($localConfig['user'] ?? 'root'),
        'password' => getenv('NCP_DB_PASSWORD') ?: ($localConfig['password'] ?? ''),
        'database' => getenv('NCP_DB_NAME') ?: ($localConfig['database'] ?? 'ncp'),
        'port' => (int) (getenv('NCP_DB_PORT') ?: ($localConfig['port'] ?? 3306)),
        'socket' => getenv('NCP_DB_SOCKET') ?: ($localConfig['socket'] ?? null),
    ];

    return $config;
}

function app_boot_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.gc_maxlifetime', (string) NCP_SESSION_LIFETIME);
        session_set_cookie_params([
            'lifetime' => NCP_SESSION_LIFETIME,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function app_redirect(string $path): void
{
    header('Location: ' . $path);
    exit();
}

function app_is_authenticated(): bool
{
    return isset($_SESSION['user_id']);
}

function app_touch_activity(bool $force = false): void
{
    if (!app_is_authenticated()) {
        return;
    }

    $lastActivity = isset($_SESSION['last_activity']) ? (int) $_SESSION['last_activity'] : 0;
    if (!$force && $lastActivity > 0 && (time() - $lastActivity) > NCP_SESSION_LIFETIME) {
        $_SESSION = [];
        session_destroy();
        app_redirect('login.php?expired=1');
    }

    $_SESSION['last_activity'] = time();
}

function require_login(): void
{
    if (!app_is_authenticated()) {
        app_redirect('login.php');
    }

    app_touch_activity();
}

function require_admin(): void
{
    require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        app_redirect('login.php');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf_request(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $sessionToken = $_SESSION['_csrf_token'] ?? '';

    if (!is_string($token) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        if (app_expects_json()) {
            json_response(['status' => 'error', 'message' => 'نشست شما منقضی شده یا درخواست نامعتبر است.'], 419);
        }

        http_response_code(419);
        exit('Invalid CSRF token');
    }
}

function app_expects_json(): bool
{
    $action = $_POST['action'] ?? $_GET['action'] ?? null;
    if ($action !== null) {
        return true;
    }

    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    return str_contains($accept, 'application/json');
}

function json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit();
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function app_normalize_payment_method(?string $value): string
{
    $normalized = trim((string) $value);
    if ($normalized === '' || $normalized === 'هنوز پرداخت نشده') {
        return NCP_DEFAULT_PAYMENT_METHOD;
    }

    return $normalized;
}

function app_db_connect(): mysqli
{
    $config = app_database_config();

    $conn = new mysqli($config['host'], $config['user'], $config['password'], $config['database'], $config['port'], $config['socket'] ?: null);
    if ($conn->connect_error) {
        die('Connection failed: ' . $conn->connect_error);
    }

    mysqli_set_charset($conn, 'utf8mb4');
    return $conn;
}

function ensure_runtime_schema(mysqli $conn): void
{
    static $schemaEnsured = false;
    if ($schemaEnsured) {
        return;
    }

    $schemaEnsured = true;

    $columns = [];
    $result = $conn->query("SHOW COLUMNS FROM visitors");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $columns[$row['Field']] = true;
        }
        $result->close();
    }

    $missingColumns = array_diff(['carwash_postponed_until', 'carwash_dismissed'], array_keys($columns));
    if ($missingColumns !== []) {
        throw new RuntimeException('Database migration is required. Run migrations/001_rebuild_schema.sql before using the application.');
    }
}

app_boot_session();
date_default_timezone_set('Asia/Tehran');
