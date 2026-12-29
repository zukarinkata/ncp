<?php

require_once __DIR__ . '/includes/app.php';

function install_identifier(string $value, string $label): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $value)) {
        throw new RuntimeException($label . ' نامعتبر است.');
    }

    return $value;
}

function install_create_index(mysqli $conn, string $table, string $index, string $columns): void
{
    $indexName = $conn->real_escape_string($index);
    $tableName = install_identifier($table, 'نام جدول');
    $result = $conn->query("SHOW INDEX FROM `{$tableName}` WHERE Key_name = '{$indexName}'");
    if ($result && $result->num_rows === 0) {
        $conn->query("CREATE INDEX `{$index}` ON `{$tableName}` ({$columns})");
    }
    if ($result) {
        $result->close();
    }
}

function install_is_socket(string $path): bool
{
    // PHP تابع آماده is_socket ندارد؛ فایل سوکت را از روی نوع فایل تشخیص می‌دهیم
    if ($path === '' || !@file_exists($path)) {
        return false;
    }

    return @filetype($path) === 'socket';
}

function install_connect(array $values, int $port): array
{
    $socket = trim((string) ($values['socket'] ?? ''));
    if ($socket !== '') {
        return [new mysqli('localhost', $values['username'], $values['password'], '', $port, $socket), $socket];
    }

    try {
        return [new mysqli($values['host'], $values['username'], $values['password'], '', $port), null];
    } catch (mysqli_sql_exception $exception) {
        if (!in_array($values['host'], ['localhost', '127.0.0.1'], true)) {
            throw $exception;
        }

        $socketCandidates = [
            '/run/mysqld/mysqld.sock',
            '/var/run/mysqld/mysqld.sock',
            '/data/data/com.termux/files/usr/var/run/mysqld.sock',
        ];
        foreach ($socketCandidates as $candidate) {
            if (!install_is_socket($candidate)) {
                continue;
            }
            try {
                return [new mysqli('localhost', $values['username'], $values['password'], '', $port, $candidate), $candidate];
            } catch (mysqli_sql_exception) {
            }
        }

        throw $exception;
    }
}

function install_write_local_config(string $contents): bool
{
    $target = __DIR__ . '/includes/local-config.php';
    $temporary = $target . '.tmp';

    if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
        return false;
    }

    @chmod($temporary, 0640);
    if (@rename($temporary, $target)) {
        return true;
    }

    @unlink($temporary);
    return false;
}

$defaults = [
    'host' => getenv('NCP_DB_HOST') ?: 'localhost',
    'port' => getenv('NCP_DB_PORT') ?: '3306',
    'database' => getenv('NCP_DB_NAME') ?: 'ncp',
    'username' => getenv('NCP_DB_USER') ?: 'root',
    'password' => getenv('NCP_DB_PASSWORD') ?: '',
    'socket' => getenv('NCP_DB_SOCKET') ?: '',
];

$values = $defaults;
$error = '';
$success = false;
$createdAdmin = false;
$configurationWarning = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_request();
    $values = [
        'host' => trim((string) ($_POST['host'] ?? '')),
        'port' => trim((string) ($_POST['port'] ?? '3306')),
        'database' => trim((string) ($_POST['database'] ?? 'ncp')),
        'username' => trim((string) ($_POST['username'] ?? '')),
        'password' => (string) ($_POST['password'] ?? ''),
        'socket' => trim((string) ($_POST['socket'] ?? '')),
    ];

    try {
        $database = install_identifier($values['database'], 'نام دیتابیس');
        $port = filter_var($values['port'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        if ($values['host'] === '' || $values['username'] === '' || $port === false) {
            throw new RuntimeException('اطلاعات اتصال به دیتابیس کامل و معتبر نیست.');
        }

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        [$server, $connectedSocket] = install_connect($values, (int) $port);
        $server->set_charset('utf8mb4');
        $server->query("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
        $server->select_db($database);

        $server->query("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'user',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $server->query("CREATE TABLE IF NOT EXISTS visitors (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            phone VARCHAR(50) DEFAULT NULL,
            car_info VARCHAR(255) DEFAULT NULL,
            plate VARCHAR(100) DEFAULT NULL,
            service_type VARCHAR(100) NOT NULL DEFAULT 'پارک توسط راننده',
            payment_method VARCHAR(100) NOT NULL DEFAULT 'پرداخت نشده',
            paid_amount INT NOT NULL DEFAULT 0,
            card_number VARCHAR(100) DEFAULT NULL,
            entry_time DATETIME NOT NULL,
            exit_time DATETIME DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            carwash_postponed_until DATETIME DEFAULT NULL,
            carwash_dismissed TINYINT(1) NOT NULL DEFAULT 0,
            carwash_status VARCHAR(20) NOT NULL DEFAULT 'none',
            carwash_started_at DATETIME DEFAULT NULL,
            deleted_at DATETIME DEFAULT NULL,
            entry_date DATE NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $server->query("CREATE TABLE IF NOT EXISTS phone_numbers_directory (
            id INT AUTO_INCREMENT PRIMARY KEY,
            department_name VARCHAR(255) NOT NULL,
            phone_number VARCHAR(50) NOT NULL,
            description TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $columns = [];
        $columnResult = $server->query('SHOW COLUMNS FROM visitors');
        while ($column = $columnResult->fetch_assoc()) {
            $columns[$column['Field']] = true;
        }
        $columnResult->close();
        if (!isset($columns['carwash_postponed_until'])) {
            $server->query('ALTER TABLE visitors ADD COLUMN carwash_postponed_until DATETIME DEFAULT NULL AFTER notes');
        }
        if (!isset($columns['carwash_dismissed'])) {
            $server->query('ALTER TABLE visitors ADD COLUMN carwash_dismissed TINYINT(1) NOT NULL DEFAULT 0 AFTER carwash_postponed_until');
        }
        if (!isset($columns['carwash_status'])) {
            $server->query("ALTER TABLE visitors ADD COLUMN carwash_status VARCHAR(20) NOT NULL DEFAULT 'none' AFTER carwash_dismissed");
        }
        if (!isset($columns['carwash_started_at'])) {
            $server->query('ALTER TABLE visitors ADD COLUMN carwash_started_at DATETIME DEFAULT NULL AFTER carwash_status');
        }

        // بازسازی وضعیت کارواش از یادداشت‌های نسخه قدیمی
        $server->query("UPDATE visitors SET carwash_status = 'done'
            WHERE notes LIKE '%کارواش انجام شد%' AND (carwash_status IS NULL OR carwash_status = 'none')");
        $server->query("UPDATE visitors SET carwash_status = 'pending',
                carwash_started_at = COALESCE(carwash_started_at, entry_time)
            WHERE (carwash_status IS NULL OR carwash_status = 'none')
              AND notes LIKE '%کارواش%'
              AND notes NOT LIKE '%کارواش انجام شد%'");

        // جدول ردپای تغییرات (برای ردگیری ویرایش ساعت ورود، خروج و مبالغ)
        $server->query("CREATE TABLE IF NOT EXISTS visitor_audit (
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

        // تاریخچه تخصیص کارت — شماره کارت پس از خروج از visitors پاک می‌شود
        // تا در جدول نمایش داده نشود، ولی سابقه «این کارت به چه کسانی داده شده»
        // باید در همین جدول مستقل بماند.
        $server->query("CREATE TABLE IF NOT EXISTS card_assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            card_number VARCHAR(100) NOT NULL,
            visitor_id INT NOT NULL,
            name VARCHAR(255) DEFAULT NULL,
            phone VARCHAR(50) DEFAULT NULL,
            car_info VARCHAR(255) DEFAULT NULL,
            plate VARCHAR(50) DEFAULT NULL,
            payment_method VARCHAR(100) DEFAULT NULL,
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

        // پرکردن اولیه: کارت‌هایی که همین حالا نزد مراجعین هستند، تا تاریخچه
        // از همان لحظه نصب خالی نباشد.
        $server->query("INSERT INTO card_assignments
                            (card_number, visitor_id, name, phone, car_info, plate,
                             payment_method, paid_amount, entry_time, exit_time,
                             assigned_date, carwash_status)
                        SELECT TRIM(v.card_number), v.id, v.name, v.phone, v.car_info, v.plate,
                               v.payment_method, v.paid_amount, v.entry_time, v.exit_time,
                               COALESCE(v.entry_date, DATE(v.entry_time)), v.carwash_status
                        FROM visitors v
                        WHERE v.card_number IS NOT NULL AND v.card_number <> ''
                          AND v.exit_time IS NULL
                          AND v.deleted_at IS NULL
                          AND NOT EXISTS (
                              SELECT 1 FROM card_assignments ca WHERE ca.visitor_id = v.id
                          )");

        $server->query("CREATE TABLE IF NOT EXISTS login_attempts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) NOT NULL DEFAULT '',
            ip VARCHAR(45) NOT NULL DEFAULT '',
            attempted_at DATETIME NOT NULL,
            successful TINYINT(1) NOT NULL DEFAULT 0,
            INDEX idx_login_attempts_lookup (username, ip, attempted_at),
            INDEX idx_login_attempts_time (attempted_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $server->query("ALTER TABLE visitors MODIFY payment_method VARCHAR(100) NOT NULL DEFAULT 'پرداخت نشده'");
        $server->query("UPDATE visitors SET payment_method = 'پرداخت نشده' WHERE payment_method IS NULL OR TRIM(payment_method) IN ('', 'هنوز پرداخت نشده', 'پرداخت نشده')");

        install_create_index($server, 'users', 'idx_users_username', 'username');
        install_create_index($server, 'visitors', 'idx_visitors_entry_date', 'entry_date');
        install_create_index($server, 'visitors', 'idx_visitors_exit_time', 'exit_time');
        install_create_index($server, 'visitors', 'idx_visitors_card_number', 'card_number');
        install_create_index($server, 'visitors', 'idx_visitors_active_card', 'card_number, exit_time');
        install_create_index($server, 'visitors', 'idx_visitors_service_type', 'service_type');
        install_create_index($server, 'visitors', 'idx_visitors_payment_method', 'payment_method');
        install_create_index($server, 'visitors', 'idx_visitors_name', 'name');
        install_create_index($server, 'visitors', 'idx_visitors_plate', 'plate');
        install_create_index($server, 'visitors', 'idx_visitors_alert_state', 'entry_date, exit_time, carwash_dismissed, carwash_postponed_until');
        install_create_index($server, 'phone_numbers_directory', 'idx_phone_department_name', 'department_name');

        $username = 'ncp';
        $checkUser = $server->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $checkUser->bind_param('s', $username);
        $checkUser->execute();
        $existingUser = $checkUser->get_result()->fetch_assoc();
        $checkUser->close();
        if (!$existingUser) {
            $role = 'admin';
            $passwordHash = password_hash('ncp', PASSWORD_DEFAULT);
            $createUser = $server->prepare('INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)');
            $createUser->bind_param('sss', $username, $passwordHash, $role);
            $createUser->execute();
            $createUser->close();
            $createdAdmin = true;
        }

        $localConfig = "<?php\n\nreturn " . var_export([
            'host' => $values['host'],
            'port' => (int) $port,
            'database' => $database,
            'user' => $values['username'],
            'password' => $values['password'],
            'socket' => $connectedSocket,
        ], true) . ";\n";
        $server->close();

        if (!install_write_local_config($localConfig)) {
            $defaultConfig = [
                'host' => 'localhost',
                'port' => 3306,
                'database' => 'ncp',
                'user' => 'root',
                'password' => '',
                'socket' => null,
            ];
            $requestedConfig = [
                'host' => $values['host'],
                'port' => (int) $port,
                'database' => $database,
                'user' => $values['username'],
                'password' => $values['password'],
                'socket' => $connectedSocket,
            ];
            if ($requestedConfig !== $defaultConfig) {
                throw new RuntimeException('دیتابیس ساخته شد، اما امکان ذخیره تنظیمات اتصال برنامه وجود ندارد.');
            }
            $configurationWarning = 'دیتابیس نصب شد. فایل تنظیمات قابل نوشتن نبود، اما سامانه با تنظیمات پیش فرض localhost/root/ncp اجرا می شود.';
        }
        $success = true;
    } catch (Throwable $exception) {
        error_log('NCP installer error: ' . $exception->getMessage());
        $error = 'نصب انجام نشد. ' . $exception->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1200">
    <title>نصب سامانه NCP</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; box-sizing: border-box; background: #e9f1ee; color: #16352c; font-family: Tahoma, sans-serif; }
        main { width: min(100%, 560px); background: #fff; border: 1px solid #c8d9d2; border-radius: 8px; box-shadow: 0 14px 45px rgba(27, 67, 54, .16); padding: 28px; box-sizing: border-box; }
        h1 { margin: 0 0 10px; font-size: 1.45rem; }
        p { line-height: 1.9; }
        label { display: block; margin-top: 14px; font-weight: 700; }
        input { width: 100%; box-sizing: border-box; padding: 11px; margin-top: 6px; border: 1px solid #9db8ae; border-radius: 5px; font: inherit; direction: ltr; }
        button { margin-top: 22px; width: 100%; padding: 12px; border: 0; border-radius: 5px; background: #087f5b; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
        .notice { padding: 12px; border-radius: 5px; }
        .error { background: #fff0ef; color: #9f241d; }
        .success { background: #e8f7ee; color: #126b42; }
        .credentials { background: #f6f8f7; border: 1px solid #d7e2dd; padding: 12px; border-radius: 5px; direction: ltr; text-align: left; }
    </style>
</head>
<body>
    <main>
        <h1>نصب سامانه مدیریت پارکینگ NCP</h1>
        <?php if ($success): ?>
            <div class="notice success">
                <strong>نصب با موفقیت انجام شد.</strong>
                <?php if ($configurationWarning): ?><p><?php echo h($configurationWarning); ?></p><?php endif; ?>
                <?php if ($createdAdmin): ?>
                    <p>کاربر مدیر پیش فرض ایجاد شد:</p>
                    <div class="credentials">Username: ncp<br>Password: ncp</div>
                <?php else: ?>
                    <p>کاربر <span dir="ltr">ncp</span> از قبل وجود داشت و رمز آن تغییری نکرد.</p>
                <?php endif; ?>
                <p>اکنون <a href="login.php">وارد سامانه شوید</a>. پس از نصب، فایل <span dir="ltr">install.php</span> را از سرور حذف یا دسترسی وب به آن را مسدود کنید.</p>
            </div>
        <?php else: ?>
            <p>این ابزار بدون نیاز به <span dir="ltr">database.sql</span> دیتابیس، جدول ها، ایندکس ها و کاربر مدیر پیش فرض را آماده می کند.</p>
            <?php if ($error): ?><div class="notice error"><?php echo h($error); ?><br><small>میزبان، پورت، نام کاربری، رمز و مجوز CREATE DATABASE را بررسی کنید. اگر MySQL با socket اجرا می شود، مسیر socket را وارد کنید.</small></div><?php endif; ?>
            <form method="post">
                <?php echo csrf_input(); ?>
                <label for="host">میزبان دیتابیس</label>
                <input id="host" name="host" value="<?php echo h($values['host']); ?>" required>
                <label for="port">پورت دیتابیس</label>
                <input id="port" name="port" value="<?php echo h($values['port']); ?>" inputmode="numeric" required>
                <label for="database">نام دیتابیس</label>
                <input id="database" name="database" value="<?php echo h($values['database']); ?>" required>
                <label for="username">نام کاربری دیتابیس</label>
                <input id="username" name="username" value="<?php echo h($values['username']); ?>" required>
                <label for="password">رمز دیتابیس</label>
                <input id="password" name="password" type="password" value="<?php echo h($values['password']); ?>">
                <label for="socket">مسیر Socket دیتابیس (اختیاری)</label>
                <input id="socket" name="socket" value="<?php echo h($values['socket']); ?>" placeholder="/run/mysqld/mysqld.sock">
                <button type="submit">ایجاد و نصب سامانه</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
