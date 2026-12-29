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

/**
 * نرمال‌سازی شماره کارت VIP: تبدیل ارقام فارسی/عربی به لاتین، حذف فاصله‌ها
 * و صفرهای ابتدایی. خروجی null یعنی شماره‌ای وارد نشده است.
 */
function app_normalize_card_number($value): ?string
{
    $card = trim((string) $value);
    if ($card === '') {
        return null;
    }

    $card = str_replace(
        ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
        ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
        $card
    );
    $card = str_replace(
        ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'],
        ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
        $card
    );
    $card = preg_replace('/[\s\x{200c}\x{200e}\x{200f}]+/u', '', $card);
    if ($card === null || $card === '') {
        return null;
    }
    if (preg_match('/^\d+$/', $card)) {
        $card = ltrim($card, '0');
        if ($card === '') {
            $card = '0';
        }
    }

    return $card;
}

/**
 * عبارت SQL برای نرمال‌سازی ستون شماره کارت (تبدیل ارقام فارسی/عربی و حذف فاصله).
 */
function app_card_number_sql_normalized(string $column = 'card_number'): string
{
    $col = preg_replace('/[^A-Za-z0-9_.]/', '', $column);
    if ($col === '') {
        $col = 'card_number';
    }

    $expr = "TRIM({$col})";
    $map = [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];
    foreach ($map as $from => $to) {
        $expr = "REPLACE({$expr}, '{$from}', '{$to}')";
    }
    $expr = "REPLACE({$expr}, ' ', '')";

    return $expr;
}

/**
 * همگام‌سازی یک‌باره داده‌های قدیمی کارت: تبدیل ارقام، آزادسازی تخصیص‌های
 * یتیم/مراجع حذف‌شده و ساخت ردیف تاریخچه برای کارت‌های فعالِ بدون رکورد.
 */
function app_sync_card_consistency(mysqli $conn): void
{
    $conn->query("CREATE TABLE IF NOT EXISTS schema_migrations (
        migration VARCHAR(100) PRIMARY KEY,
        applied_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    $check = $conn->query("SELECT 1 FROM schema_migrations WHERE migration = '2026_12_29_card_sync' LIMIT 1");
    if ($check && $check->num_rows > 0) {
        $check->close();
        return;
    }
    if ($check) {
        $check->close();
    }

    $ok = true;
    $visitorCardSql = app_card_number_sql_normalized('card_number');
    $assignCardSql = app_card_number_sql_normalized('card_number');

    $ok = $ok && (bool) $conn->query("UPDATE visitors
        SET card_number = {$visitorCardSql}
        WHERE card_number IS NOT NULL AND TRIM(card_number) <> ''
          AND card_number <> {$visitorCardSql}");
    $ok = $ok && (bool) $conn->query("UPDATE visitors
        SET card_number = NULL
        WHERE card_number IS NOT NULL AND TRIM(card_number) = ''");
    $ok = $ok && (bool) $conn->query("UPDATE card_assignments
        SET card_number = {$assignCardSql}
        WHERE card_number IS NOT NULL AND TRIM(card_number) <> ''
          AND card_number <> {$assignCardSql}");
    $ok = $ok && (bool) $conn->query("UPDATE visitors
        SET card_number = NULL
        WHERE deleted_at IS NOT NULL AND card_number IS NOT NULL");

    // هر تخصیص باز که مراجعش حذف شده، خارج شده، کارتش عوض/پاک شده یا وجود ندارد بسته می‌شود
    $ok = $ok && (bool) $conn->query("UPDATE card_assignments ca
        LEFT JOIN visitors v ON v.id = ca.visitor_id
        SET ca.exit_time = COALESCE(v.exit_time, NOW())
        WHERE ca.exit_time IS NULL
          AND (
              v.id IS NULL
              OR v.deleted_at IS NOT NULL
              OR v.exit_time IS NOT NULL
              OR v.card_number IS NULL
              OR TRIM(v.card_number) = ''
              OR TRIM(v.card_number) <> TRIM(ca.card_number)
          )");

    // کارت فعالِ مراجعه‌کننده بدون ردیف باز در تاریخچه باید ردیف باز داشته باشد
    $ok = $ok && (bool) $conn->query("INSERT INTO card_assignments
        (card_number, visitor_id, name, phone, car_info, plate,
         payment_method, paid_amount, entry_time, exit_time,
         assigned_date, carwash_status)
        SELECT TRIM(v.card_number), v.id, v.name, v.phone, v.car_info, v.plate,
               v.payment_method, v.paid_amount, v.entry_time, v.exit_time,
               COALESCE(v.entry_date, DATE(v.entry_time)), v.carwash_status
        FROM visitors v
        WHERE v.deleted_at IS NULL
          AND v.exit_time IS NULL
          AND v.card_number IS NOT NULL
          AND TRIM(v.card_number) <> ''
          AND NOT EXISTS (
              SELECT 1 FROM card_assignments ca
              WHERE ca.visitor_id = v.id
                AND ca.exit_time IS NULL
                AND TRIM(ca.card_number) = TRIM(v.card_number)
          )");

    if ($ok) {
        $conn->query("INSERT IGNORE INTO schema_migrations (migration, applied_at)
                      VALUES ('2026_12_29_card_sync', NOW())");
    }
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

    // جدول تاریخچه تخصیص کارت — شماره کارت پس از خروج از visitors پاک می‌شود،
    // ولی سابقه «این کارت امروز به چه کسانی داده شده» باید بماند.
    $cardHistCheck = $conn->query("SHOW TABLES LIKE 'card_assignments'");
    $hasCardHist = (bool) ($cardHistCheck && $cardHistCheck->num_rows > 0);
    if ($cardHistCheck) {
        $cardHistCheck->close();
    }
    if (!$hasCardHist) {
        $conn->query("CREATE TABLE IF NOT EXISTS card_assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            card_number VARCHAR(100) NOT NULL,
            visitor_id INT NOT NULL,
            name VARCHAR(255) DEFAULT NULL,
            phone VARCHAR(50) DEFAULT NULL,
            car_info VARCHAR(255) DEFAULT NULL,
            plate VARCHAR(50) DEFAULT NULL,
            payment_method VARCHAR(50) DEFAULT NULL,
            paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            entry_time DATETIME DEFAULT NULL,
            exit_time DATETIME DEFAULT NULL,
            assigned_date DATE NOT NULL,
            carwash_status VARCHAR(20) NOT NULL DEFAULT 'none',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_card_assign_card (card_number),
            INDEX idx_card_assign_date (assigned_date),
            INDEX idx_card_assign_visitor (visitor_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // پرکردن اولیه از کارت‌هایی که همین حالا نزد مراجعین هستند
        $conn->query("INSERT INTO card_assignments
                        (card_number, visitor_id, name, phone, car_info, plate,
                         payment_method, paid_amount, entry_time, exit_time,
                         assigned_date, carwash_status)
                      SELECT TRIM(card_number), id, name, phone, car_info, plate,
                             payment_method, paid_amount, entry_time, exit_time,
                             COALESCE(entry_date, DATE(entry_time)), carwash_status
                      FROM visitors
                      WHERE card_number IS NOT NULL AND card_number <> '' AND deleted_at IS NULL");
    }

    // یک‌بار داده‌های قدیمی کارت را با رکوردهای فعال مراجعین همگام می‌کند
    app_sync_card_consistency($conn);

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

/**
 * ثبت یا به‌روزرسانی تاریخچه تخصیص یک شماره کارت به مراجع.
 * ردیفِ باز همان مراجع اگر وجود داشته باشد به‌روز می‌شود، وگرنه ردیف تازه ساخته می‌شود.
 * این جدول مستقل از visitors است تا پاک‌شدن شماره کارت پس از خروج، سابقه را از بین نبرد.
 */
function card_history_assign(mysqli $conn, int $visitorId, string $cardNumber): void
{
    $cardNumber = app_normalize_card_number($cardNumber);
    if ($cardNumber === null || $cardNumber === '' || $visitorId <= 0) {
        return;
    }

    $check = $conn->query("SHOW TABLES LIKE 'card_assignments'");
    $has = (bool) ($check && $check->num_rows > 0);
    if ($check) {
        $check->close();
    }
    if (!$has) {
        return;
    }

    // اطلاعات مراجع از خود رکورد خوانده می‌شود تا تاریخچه همیشه با واقعیت هم‌خوان بماند
    $src = $conn->prepare("SELECT name, phone, car_info, plate, payment_method, paid_amount,
                                  entry_time, exit_time, entry_date, carwash_status
                           FROM visitors WHERE id = ? LIMIT 1");
    if (!$src) {
        return;
    }
    $src->bind_param('i', $visitorId);
    $src->execute();
    $row = $src->get_result()->fetch_assoc();
    $src->close();
    if (!$row) {
        return;
    }

    $name = $row['name'] ?? null;
    $phone = $row['phone'] ?? null;
    $carInfo = $row['car_info'] ?? null;
    $plate = $row['plate'] ?? null;
    $payment = $row['payment_method'] ?? null;
    $paid = (float) ($row['paid_amount'] ?? 0);
    $entry = $row['entry_time'] ?? null;
    $exit = $row['exit_time'] ?? null;
    $assignedDate = !empty($row['entry_date']) ? $row['entry_date'] : date('Y-m-d');
    $carwash = $row['carwash_status'] ?? 'none';

    // ردیف باز همین مراجع برای همین کارت؟
    $find = $conn->prepare("SELECT id FROM card_assignments
                            WHERE visitor_id = ? AND TRIM(card_number) = ?
                            ORDER BY id DESC LIMIT 1");
    if (!$find) {
        return;
    }
    $find->bind_param('is', $visitorId, $cardNumber);
    $find->execute();
    $existing = $find->get_result()->fetch_assoc();
    $find->close();

    if ($existing) {
        $id = (int) $existing['id'];
        $up = $conn->prepare("UPDATE card_assignments
                              SET name=?, phone=?, car_info=?, plate=?, payment_method=?,
                                  paid_amount=?, entry_time=?, exit_time=?, assigned_date=?,
                                  carwash_status=?
                              WHERE id=?");
        if (!$up) {
            return;
        }
        $up->bind_param('sssssdssssi', $name, $phone, $carInfo, $plate, $payment,
            $paid, $entry, $exit, $assignedDate, $carwash, $id);
        $up->execute();
        $up->close();
        return;
    }

    $ins = $conn->prepare("INSERT INTO card_assignments
                            (card_number, visitor_id, name, phone, car_info, plate,
                             payment_method, paid_amount, entry_time, exit_time,
                             assigned_date, carwash_status)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$ins) {
        return;
    }
    $ins->bind_param('sisssssdssss', $cardNumber, $visitorId, $name, $phone, $carInfo,
        $plate, $payment, $paid, $entry, $exit, $assignedDate, $carwash);
    $ins->execute();
    $ins->close();
}

/**
 * بستن ردیف باز تاریخچه همان مراجع هنگام ثبت خروج.
 * اگر ساعت خروج داده نشود، زمان فعلی ثبت می‌شود.
 */
function card_history_release(mysqli $conn, int $visitorId, ?string $exitTime = null): void
{
    if ($visitorId <= 0) {
        return;
    }

    $check = $conn->query("SHOW TABLES LIKE 'card_assignments'");
    $has = (bool) ($check && $check->num_rows > 0);
    if ($check) {
        $check->close();
    }
    if (!$has) {
        return;
    }

    $when = $exitTime ?: date('Y-m-d H:i:s');
    $stmt = $conn->prepare("UPDATE card_assignments
                            SET exit_time = ?
                            WHERE visitor_id = ? AND exit_time IS NULL");
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('si', $when, $visitorId);
    $stmt->execute();
    $stmt->close();
}

/**
 * بستن تخصیص‌های باز مراجع که با شماره کارت جدید او هم‌خوان نیستند.
 * وقتی کاربر شماره کارت را عوض می‌کند یا پاک می‌کند، فقط کارت فعلی باید باز بماند.
 */
function card_history_release_other(mysqli $conn, int $visitorId, string $keepCardNumber, ?string $exitTime = null): void
{
    $keepCardNumber = app_normalize_card_number($keepCardNumber);
    if ($visitorId <= 0 || $keepCardNumber === null || $keepCardNumber === '') {
        return;
    }

    $check = $conn->query("SHOW TABLES LIKE 'card_assignments'");
    $has = (bool) ($check && $check->num_rows > 0);
    if ($check) {
        $check->close();
    }
    if (!$has) {
        return;
    }

    $when = $exitTime ?: date('Y-m-d H:i:s');
    $stmt = $conn->prepare("UPDATE card_assignments
                            SET exit_time = ?
                            WHERE visitor_id = ? AND exit_time IS NULL
                              AND TRIM(card_number) <> ?");
    if (!$stmt) {
        return;
    }
    $stmt->bind_param('sis', $when, $visitorId, $keepCardNumber);
    $stmt->execute();
    $stmt->close();
}

app_boot_session();
date_default_timezone_set('Asia/Tehran');
