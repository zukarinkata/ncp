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
    if ($columns === []) {
        return;
    }

    // ستون‌های موردنیاز نسخه فعلی. اگر نصب قدیمی است خودکار اضافه می‌شوند
    // تا لیست مراجعین به خاطر اسکیمای ناقص از کار نیفتد.
    $requiredColumns = [
        'carwash_postponed_until' => 'DATETIME DEFAULT NULL',
        'carwash_dismissed'       => 'TINYINT(1) NOT NULL DEFAULT 0',
        'carwash_status'          => "VARCHAR(20) NOT NULL DEFAULT 'none'",
        'carwash_started_at'      => 'DATETIME DEFAULT NULL',
        'deleted_at'              => 'DATETIME DEFAULT NULL',
    ];

    foreach ($requiredColumns as $column => $definition) {
        if (isset($columns[$column])) {
            continue;
        }
        $conn->query("ALTER TABLE visitors ADD COLUMN `{$column}` {$definition}");

        // کارواش: بازسازی وضعیت از یادداشت‌های نسخه قدیمی، فقط برای همین ستون
        if ($column === 'carwash_status') {
            $conn->query("UPDATE visitors SET carwash_status = 'done' WHERE notes LIKE '%کارواش انجام شد%'");
            $conn->query("UPDATE visitors SET carwash_status = 'pending', carwash_started_at = COALESCE(carwash_started_at, entry_time)
                          WHERE carwash_status = 'none' AND notes LIKE '%کارواش%' AND notes NOT LIKE '%کارواش انجام شد%'");
        }
    }

    // جدول ردپای تغییرات
    $auditCheck = $conn->query("SHOW TABLES LIKE 'visitor_audit'");
    $hasAudit = (bool) ($auditCheck && $auditCheck->num_rows > 0);
    if ($auditCheck) {
        $auditCheck->close();
    }
    if (!$hasAudit) {
        $conn->query("CREATE TABLE IF NOT EXISTS visitor_audit (
            id INT AUTO_INCREMENT PRIMARY KEY,
            visitor_id INT NOT NULL,
            field_name VARCHAR(50) NOT NULL,
            old_value TEXT DEFAULT NULL,
            new_value TEXT DEFAULT NULL,
            user_id INT DEFAULT NULL,
            username VARCHAR(50) DEFAULT NULL,
            ip VARCHAR(45) DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_visitor (visitor_id),
            INDEX idx_audit_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    }
}

/**
 * ثبت یک تغییر حساس روی رکورد بازدیدکننده.
 * مقدار قبلی از دیتابیس خوانده می‌شود تا حتی اگر کلاینت مقدار قدیمی را نداند، ردی درست باشد.
 */
function audit_log_change(mysqli $conn, int $visitorId, string $field, $oldValue, $newValue): void
{
    $oldString = $oldValue === null ? null : (string) $oldValue;
    $newString = $newValue === null ? null : (string) $newValue;
    if ($oldString === $newString) {
        return;
    }

    static $sqlReady = null;
    if ($sqlReady === null) {
        $check = $conn->query("SHOW TABLES LIKE 'visitor_audit'");
        $sqlReady = (bool) ($check && $check->num_rows > 0);
        if ($check) {
            $check->close();
        }
    }
    if (!$sqlReady) {
        return;
    }

    $userId = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    $username = isset($_SESSION['username']) ? (string) $_SESSION['username'] : null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    $stmt = $conn->prepare('INSERT INTO visitor_audit (visitor_id, field_name, old_value, new_value, user_id, username, ip) VALUES (?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('issssis', $visitorId, $field, $oldString, $newString, $userId, $username, $ip);
    $stmt->execute();
    $stmt->close();
}

/**
 * ثبت تغییرات فیلدهای حساس یک رکورد نسبت به مقادیر قبلی آن در دیتابیس.
 */
function audit_visitor_changes(mysqli $conn, int $visitorId, array $newValues, array $fields): void
{
    $stmt = $conn->prepare('SELECT * FROM visitors WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('i', $visitorId);
    $stmt->execute();
    $result = $stmt->get_result();
    $before = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    if (!$before) {
        return;
    }

    foreach ($fields as $field) {
        if (!array_key_exists($field, $newValues)) {
            continue;
        }
        audit_log_change($conn, $visitorId, $field, $before[$field] ?? null, $newValues[$field]);
    }
}

// ============================================================
// محدودیت تلاش ورود
// ============================================================

const NCP_LOGIN_MAX_ATTEMPTS = 5;      // تلاش ناموفق مجاز در پنجره
const NCP_LOGIN_WINDOW_SECONDS = 60;   // پنجره ۱ دقیقه‌ای
const NCP_LOGIN_LOCK_SECONDS = 60;     // مدت قفل پس از عبور از سقف

function login_attempts_table(mysqli $conn): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $conn->query(
        "CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL DEFAULT '',
            ip VARCHAR(45) NOT NULL DEFAULT '',
            attempted_at DATETIME NOT NULL,
            successful TINYINT(1) NOT NULL DEFAULT 0,
            INDEX idx_login_attempts_lookup (username, ip, attempted_at),
            INDEX idx_login_attempts_time (attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
    );
}

function login_client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return substr($ip, 0, 45);
}

/**
 * آیا ورود برای این نام کاربری و IP مسدود است؟
 * خروجی: ثانیه‌های باقی‌مانده قفل یا 0 اگر آزاد است.
 */
function login_lock_remaining(mysqli $conn, string $username): int
{
    login_attempts_table($conn);
    $ip = login_client_ip();
    $since = date('Y-m-d H:i:s', time() - NCP_LOGIN_LOCK_SECONDS);
    $windowStart = date('Y-m-d H:i:s', time() - NCP_LOGIN_WINDOW_SECONDS);

    $stmt = $conn->prepare(
        "SELECT COUNT(*) AS fails, MAX(attempted_at) AS last_at
         FROM login_attempts
         WHERE username = ? AND ip = ? AND successful = 0 AND attempted_at >= ?"
    );
    if (!$stmt) {
        return 0;
    }
    $stmt->bind_param('sss', $username, $ip, $windowStart);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $fails = (int) ($row['fails'] ?? 0);
    if ($fails < NCP_LOGIN_MAX_ATTEMPTS) {
        return 0;
    }

    $lastAt = strtotime((string) ($row['last_at'] ?? ''));
    if ($lastAt === false) {
        return 0;
    }
    $unlockAt = $lastAt + NCP_LOGIN_LOCK_SECONDS;
    $remaining = $unlockAt - time();

    return $remaining > 0 ? $remaining : 0;
}

/**
 * ثبت یک تلاش ورود.
 */
function login_record_attempt(mysqli $conn, string $username, bool $successful): void
{
    login_attempts_table($conn);
    $ip = login_client_ip();
    $now = date('Y-m-d H:i:s');
    $ok = $successful ? 1 : 0;

    $stmt = $conn->prepare(
        "INSERT INTO login_attempts (username, ip, attempted_at, successful) VALUES (?, ?, ?, ?)"
    );
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('sssi', $username, $ip, $now, $ok);
    $stmt->execute();
    $stmt->close();

    // ورود موفق شمرده‌شدن‌های قبلی همین کاربر را پاک می‌کند
    if ($successful) {
        $del = $conn->prepare(
            "DELETE FROM login_attempts
             WHERE username = ? AND ip = ? AND successful = 0 AND attempted_at < ?"
        );
        if ($del) {
            $before = date('Y-m-d H:i:s', time() - NCP_LOGIN_WINDOW_SECONDS);
            $del->bind_param('sss', $username, $ip, $before);
            $del->execute();
            $del->close();
        }
    }

    // پاک‌سازی رکوردهای کهنه تا جدول بی‌رویه بزرگ نشود
    if (mt_rand(1, 20) === 1) {
        $conn->query("DELETE FROM login_attempts WHERE attempted_at < '" . date('Y-m-d H:i:s', time() - 604800) . "'");
    }
}

app_boot_session();
date_default_timezone_set('Asia/Tehran');
