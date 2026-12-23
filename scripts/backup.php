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

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("این اسکریپت فقط از خط فرمان اجرا می‌شود.\n");
}

require_once __DIR__ . '/../includes/app.php';

// ---------- پارامترهای خط فرمان ----------
$options = getopt('', ['keep::', 'dir::', 'quiet']);
$keep = isset($options['keep']) ? max(1, (int) $options['keep']) : 30;
$backupDir = isset($options['dir'])
    ? rtrim((string) $options['dir'], '/\\')
    : dirname(__DIR__) . '/backups';
$quiet = isset($options['quiet']);

function backup_say(string $line, bool $quiet = false): void
{
    if (!$quiet) {
        fwrite(STDOUT, $line . PHP_EOL);
    }
}

function backup_fail(string $line): void
{
    fwrite(STDERR, $line . PHP_EOL);
    exit(1);
}

// ---------- آماده‌سازی پوشه ----------
if (!is_dir($backupDir) && !@mkdir($backupDir, 0750, true) && !is_dir($backupDir)) {
    backup_fail("ساخت پوشه پشتیبان ممکن نشد: {$backupDir}");
}
if (!is_writable($backupDir)) {
    backup_fail("پوشه پشتیبان قابل نوشتن نیست: {$backupDir}");
}

// ---------- قفل ضد اجرای هم‌زمان ----------
$lockFile = $backupDir . '/.backup.lock';
$lockHandle = @fopen($lockFile, 'c');
if ($lockHandle === false) {
    backup_fail("ساخت فایل قفل ممکن نشد: {$lockFile}");
}
if (!flock($lockHandle, LOCK_EX | LOCK_NB)) {
    fclose($lockHandle);
    backup_fail('پشتیبان‌گیری دیگری در حال اجراست. خروج.');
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

// ---------- گزارش ----------
flock($lockHandle, LOCK_UN);
fclose($lockHandle);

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
    fwrite(STDERR, 'هشدار: این جدول‌ها کامل خوانده نشدند: ' . implode(', ', $failedTables) . PHP_EOL);
    exit(2);
}

exit(0);
