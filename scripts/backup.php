<?php
/**
 * پشتیبان‌گیری از دیتابیس سامانه NCP.
 *
 * چرا mysqli و نه mysqldump:
 * این اسکریپت باید با PHP خالی کار کند تا روی XAMPP ویندوز، Termux و
 * سرور لینوکس بدون نصب ابزار جانبی اجرا شود.
 *
 * اجرا:
 *   php scripts/backup.php
 *   php scripts/backup.php --keep=60 --dir=/path/to/backups
 *
 * پیشنهاد زمان‌بندی: هر شب ساعت ۲ بامداد (Windows Task Scheduler یا cron).
 */

require_once __DIR__ . '/../includes/app.php';

// ---------- پارامترها ----------
// از خط فرمان با getopt و از مرورگر با query string خوانده می‌شوند.
$isCli = PHP_SAPI === 'cli';
$options = $isCli ? getopt('', ['keep::', 'dir::', 'quiet']) : $_GET;
$keep = isset($options['keep']) ? max(1, (int) $options['keep']) : 30;
$backupDir = isset($options['dir']) && $isCli
    ? rtrim((string) $options['dir'], '/\\')
    : dirname(__DIR__) . '/backups';
$quiet = !$isCli || isset($options['quiet']);

/**
 * نوشتن روی خروجی استاندارد.
 * در SAPI وب ثابت STDOUT وجود ندارد؛ همان echo کار می‌کند.
 */
function backup_say(string $line, bool $quiet = false): void
{
    if (!$quiet) {
        echo $line . PHP_EOL;
    }
}

/**
 * نوشتن خطا و خروج با کد ناموفق.
 * در SAPI وب ثابت STDERR وجود ندارد؛ اگر جریان خطا در دسترس نبود به خروجی عادی می‌رود.
 */
function backup_fail(string $line): void
{
    $stream = defined('STDERR') ? STDERR : (PHP_SAPI === 'cli' ? fopen('php://stderr', 'w') : null);
    if ($stream !== null && is_resource($stream)) {
        fwrite($stream, $line . PHP_EOL);
    } else {
        echo $line . PHP_EOL;
    }
    exit(1);
}

// ---------- آماده‌سازی پوشه ----------
if (!is_dir($backupDir) && !@mkdir($backupDir, 0750, true) && !is_dir($backupDir)) {
    backup_fail("ساخت پوشه پشتیبان ممکن نشد: {$backupDir}");
}
if (!is_writable($backupDir)) {
    backup_fail("پوشه پشتیبان قابل نوشتن نیست: {$backupDir}");
}

// ---------- مجوز اجرا ----------
// خط فرمان بدون قید آزاد است. اجرای وب فقط با توکن معتبر، نه با آدرس ساده.
$tokenFile = $backupDir . '/.backup-token';

if (!$isCli) {
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
}

if ($isCli) {
    // در اولین اجرای خط فرمان توکن ساخته می‌شود تا اجرای وب هم ممکن باشد
    if (!is_file($tokenFile)) {
        $generated = bin2hex(random_bytes(32));
        if (@file_put_contents($tokenFile, $generated . "\n") !== false) {
            @chmod($tokenFile, 0600);
            backup_say('', $quiet);
            backup_say('توکن اجرای وب ساخته شد. برای اجرا از مرورگر:', $quiet);
            backup_say('  scripts/backup.php?token=' . $generated, $quiet);
            backup_say('این توکن فقط یک بار نمایش داده می‌شود و در ' . $tokenFile . ' نگهداری می‌شود.', $quiet);
            backup_say('', $quiet);
        }
    }
} else {
    $expectedToken = trim((string) getenv('NCP_BACKUP_TOKEN'));
    if ($expectedToken === '' && is_file($tokenFile)) {
        $expectedToken = trim((string) @file_get_contents($tokenFile));
    }
    // فرزند فرایندی که cron.php اجرا می‌کند، توکن را از محیط می‌گیرد.
    // این متغیر فقط توسط فرایند والد ست می‌شود و قابل تنظیم از بیرون نیست.
    $givenToken = (string) ($_GET['token'] ?? $_SERVER['NCP_BACKUP_RUN_TOKEN'] ?? $_ENV['NCP_BACKUP_RUN_TOKEN'] ?? '');

    if ($expectedToken === '') {
        http_response_code(403);
        backup_fail('ابتدا یک بار اسکریپت را از خط فرمان اجرا کنید تا توکن ساخته شود.');
    }
    if (!hash_equals($expectedToken, $givenToken)) {
        http_response_code(403);
        backup_fail('توکن نامعتبر است.');
    }
}

// ---------- قفل ضد اجرای هم‌زمان ----------
// برخی فایل‌سیستم‌ها (مثل حافظه اشتراکی اندروید) flock را پشتیبانی نمی‌کنند.
// پس اول روی فایل‌سیستم واقعی تلاش می‌کنیم و در صورت نبود پشتیبانی،
// از قفل مبتنی بر PID و عمر فایل استفاده می‌کنیم.
$lockKey = 'ncp-backup-' . md5($backupDir);
$lockHandle = null;
$lockFallbackFile = $backupDir . '/.backup.lock';
$lockFallbackMaxAge = 1800; // ۳۰ دقیقه

$tempLockFile = rtrim(sys_get_temp_dir(), '/\\') . '/' . $lockKey . '.lock';
$tempHandle = @fopen($tempLockFile, 'c');
if ($tempHandle !== false && @flock($tempHandle, LOCK_EX | LOCK_NB)) {
    $lockHandle = $tempHandle;
} else {
    if ($tempHandle !== false) {
        fclose($tempHandle);
    }

    // قفل جایگزین: اگر فایل قفل موجود و تازه بود و پروسه زنده داشت، خروج
    if (is_file($lockFallbackFile)) {
        $age = time() - (int) @filemtime($lockFallbackFile);
        $ownerPid = (int) trim((string) @file_get_contents($lockFallbackFile));
        $ownerAlive = false;

        if ($ownerPid > 0 && is_dir('/proc/' . $ownerPid)) {
            $ownerAlive = true;
        }

        if ($age < $lockFallbackMaxAge && $ownerAlive) {
            backup_fail('پشتیبان‌گیری دیگری در حال اجراست (PID ' . $ownerPid . '). خروج.');
        }
    }

    if (@file_put_contents($lockFallbackFile, (string) getmypid()) === false) {
        backup_fail("ساخت فایل قفل ممکن نشد: {$lockFallbackFile}");
    }
}

// ---------- اتصال ----------
try {
    $conn = app_db_connect();
} catch (Throwable $e) {
    flock($lockHandle, LOCK_UN);
    fclose($lockHandle);
    backup_fail('اتصال به دیتابیس ناموفق بود: ' . $e->getMessage());
}

$database = app_database_config()['database'];

// ---------- نام فایل ----------
$stamp = date('Y-m-d_His');
$fileName = "ncp_{$database}_{$stamp}.sql";
$filePath = $backupDir . '/' . $fileName;
$handle = @fopen($filePath, 'w');
if ($handle === false) {
    backup_fail("ساخت فایل پشتیبان ممکن نشد: {$filePath}");
}

$write = static function (string $chunk) use ($handle, $filePath): void {
    if (fwrite($handle, $chunk) === false) {
        backup_fail("نوشتن در فایل پشتیبان ناموفق بود: {$filePath}");
    }
};

/**
 * مقدار یک ستون را برای درج در فایل SQL آماده می‌کند.
 */
function backup_sql_value(mysqli $conn, ?string $value): string
{
    if ($value === null) {
        return 'NULL';
    }
    return "'" . $conn->real_escape_string($value) . "'";
}

// ---------- هدر فایل ----------
$write("-- NCP database backup\n");
$write("-- database: {$database}\n");
$write('-- generated: ' . date('Y-m-d H:i:s') . "\n");
$write("-- restore:  mysql -u USER -p {$database} < {$fileName}\n");
$write("\nSET NAMES utf8mb4;\n");
$write("SET FOREIGN_KEY_CHECKS = 0;\n\n");

// ---------- فهرست جدول‌ها ----------
$tables = [];
$result = $conn->query('SHOW TABLES');
if ($result === false) {
    backup_fail('خواندن فهرست جدول‌ها ناموفق بود: ' . $conn->error);
}
while ($row = $result->fetch_array(MYSQLI_NUM)) {
    $tables[] = $row[0];
}
$result->free();

if ($tables === []) {
    fclose($handle);
    @unlink($filePath);
    backup_fail('هیچ جدولی در دیتابیس پیدا نشد. فایل خالی ذخیره نشد.');
}

$totalRows = 0;
$failedTables = [];

foreach ($tables as $table) {
    $escapedTable = '`' . str_replace('`', '``', $table) . '`';

    backup_say("  - {$table}", $quiet);

    // ساختار جدول
    $createResult = $conn->query("SHOW CREATE TABLE {$escapedTable}");
    if ($createResult === false) {
        $failedTables[] = $table;
        $write("-- ERROR: schema of {$table} could not be read\n\n");
        continue;
    }
    $createRow = $createResult->fetch_array(MYSQLI_NUM);
    $createResult->free();

    $write("DROP TABLE IF EXISTS {$escapedTable};\n");
    $write($createRow[1] . ";\n\n");

    // داده‌ها؛ unbuffered تا حافظه با جدول بزرگ پر نشود
    $dataResult = $conn->query("SELECT * FROM {$escapedTable}", MYSQLI_USE_RESULT);
    if ($dataResult === false) {
        $failedTables[] = $table;
        $write("-- ERROR: data of {$table} could not be read\n\n");
        continue;
    }

    $columnList = [];
    foreach ($dataResult->fetch_fields() as $field) {
        $columnList[] = '`' . str_replace('`', '``', $field->name) . '`';
    }
    $columnSql = implode(', ', $columnList);

    $batch = [];
    $batchSize = 200;
    $tableRows = 0;

    while ($row = $dataResult->fetch_array(MYSQLI_NUM)) {
        $values = [];
        foreach ($row as $value) {
            $values[] = backup_sql_value($conn, $value === null ? null : (string) $value);
        }
        $batch[] = '(' . implode(', ', $values) . ')';
        $tableRows++;

        if (count($batch) >= $batchSize) {
            $write("INSERT INTO {$escapedTable} ({$columnSql}) VALUES\n" . implode(",\n", $batch) . ";\n");
            $batch = [];
        }
    }
    $dataResult->free();

    if ($batch !== []) {
        $write("INSERT INTO {$escapedTable} ({$columnSql}) VALUES\n" . implode(",\n", $batch) . ";\n");
    }

    $write("\n");
    $totalRows += $tableRows;
}

$write("SET FOREIGN_KEY_CHECKS = 1;\n");
$write("-- end of backup\n");

fclose($handle);
$conn->close();

// ---------- بررسی سلامت فایل ----------
$size = @filesize($filePath);
if ($size === false || $size < 100) {
    @unlink($filePath);
    backup_fail('فایل پشتیبان ساخته شد ولی خالی یا ناقص است. حذف شد.');
}

// ---------- چرخش نسخه‌های قدیمی ----------
$removed = 0;
$files = glob($backupDir . '/ncp_*.sql') ?: [];
usort($files, static function ($a, $b) {
    return filemtime($b) <=> filemtime($a);
});
foreach (array_slice($files, $keep) as $old) {
    if (@unlink($old)) {
        $removed++;
    }
}

// ---------- آزادسازی قفل ----------
if ($lockHandle !== null) {
    @flock($lockHandle, LOCK_UN);
    @fclose($lockHandle);
} else {
    @unlink($lockFallbackFile);
}

// ---------- گزارش ----------

backup_say('', $quiet);
backup_say('پشتیبان‌گیری کامل شد.', $quiet);
backup_say('  جدول‌ها : ' . count($tables), $quiet);
backup_say('  ردیف‌ها : ' . $totalRows, $quiet);
backup_say('  حجم     : ' . number_format($size / 1024, 1) . ' کیلوبایت', $quiet);
backup_say('  فایل    : ' . $filePath, $quiet);
backup_say('  نگه‌داری : ' . min(count($files), $keep) . " نسخه (سقف {$keep})", $quiet);
if ($removed > 0) {
    backup_say("  حذف‌شده : {$removed} نسخه قدیمی", $quiet);
}

if ($failedTables !== []) {
    $warn = 'هشدار: این جدول‌ها کامل خوانده نشدند: ' . implode(', ', $failedTables);
    echo $warn . PHP_EOL;
    exit(2);
}

exit(0);
