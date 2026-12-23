<?php
/**
 * زمان‌بند پشتیبان‌گیری — نسخه وب.
 *
 * این محیط crond یا crontab ندارد و KSWEB هم زمان‌بند داخلی قابل تنظیم
 * ندارد. پس پشتیبان روزانه به‌صورت «وب‌کرون با خودمهار» پیاده شده است:
 * هر بار که این آدرس صدا زده شود، بررسی می‌کند آیا از آخرین اجرا به‌اندازه
 * بازه گذشته یا نه. اگر گذشته باشد پشتیبان می‌گیرد، وگرنه بی‌دردسر خارج
 * می‌شود. بنابراین می‌توان آن را با بوکمارک مرورگر، MacroDroid، Tasker
 * یا هر پینگر خارجی روزانه صدا زد.
 *
 * اجرا:
 *   scripts/cron.php?token=TOKEN
 *   scripts/cron.php?token=TOKEN&interval=3600   (بازه دلخواه به ثانیه)
 *   scripts/cron.php?token=TOKEN&force=1         (اجرای اجباری)
 *
 * توکن از backups/.backup-token یا متغیر NCP_BACKUP_TOKEN خوانده می‌شود.
 */

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

$backupDir = dirname(__DIR__) . '/backups';
$tokenFile = $backupDir . '/.backup-token';
$stateFile = $backupDir . '/.last-auto-run';
$logFile   = $backupDir . '/auto.log';
$backupScript = __DIR__ . '/backup.php';

function cron_say(string $line): void
{
    echo $line . PHP_EOL;
}

// ---------- مجوز ----------
$expected = trim((string) getenv('NCP_BACKUP_TOKEN'));
if ($expected === '' && is_file($tokenFile)) {
    $expected = trim((string) @file_get_contents($tokenFile));
}
$given = (string) ($_GET['token'] ?? '');

if ($expected === '') {
    http_response_code(403);
    cron_say('توکن تنظیم نشده است. ابتدا یک بار scripts/backup.php را از خط فرمان اجرا کنید.');
    exit(1);
}
if (!hash_equals($expected, $given)) {
    http_response_code(403);
    cron_say('توکن نامعتبر است.');
    exit(1);
}

// ---------- بازه ----------
$interval = isset($_GET['interval']) ? max(300, (int) $_GET['interval']) : 86400;
$force = isset($_GET['force']) && (string) $_GET['force'] === '1';

// ---------- آیا نوبت اجراست؟ ----------
$lastRun = is_file($stateFile) ? (int) trim((string) @file_get_contents($stateFile)) : 0;
$now = time();
$elapsed = $now - $lastRun;

if (!$force && $lastRun > 0 && $elapsed < $interval) {
    $remaining = $interval - $elapsed;
    cron_say('هنوز نوبت نیست.');
    cron_say('آخرین اجرا: ' . date('Y-m-d H:i:s', $lastRun));
    cron_say('باقی‌مانده تا اجرای بعدی: ' . gmdate('H:i:s', $remaining));
    exit(0);
}

// ---------- اجرا ----------
cron_say('شروع پشتیبان‌گیری: ' . date('Y-m-d H:i:s'));

if (!is_file($backupScript)) {
    http_response_code(500);
    cron_say('فایل پشتیبان پیدا نشد: ' . $backupScript);
    exit(1);
}

// فهرست فایل‌های موجود و زمان‌شان را قبل از اجرا می‌گیریم؛
// فقط فایلی «تازه» است که بعد از این لحظه ساخته شده باشد.
$beforeFiles = [];
foreach (glob($backupDir . '/ncp_*.sql') ?: [] as $f) {
    $beforeFiles[$f] = (int) @filemtime($f);
}
$runStartedAt = time();

// فرزند باید محیط CGI را نبیند تا به‌جای پاسخ‌دادن، مثل اجرای عادی کار کند.
// فرزند با proc_open اجرا می‌شود تا محیط CGI به او نرسد و باینری بیرونی
// env لازم نباشد؛ همان env روی اندروید آرگومان‌ها را خراب می‌کرد.
$childEnv = [];
foreach (['PATH', 'LD_LIBRARY_PATH', 'TMPDIR', 'HOME', 'ANDROID_DATA', 'ANDROID_ROOT'] as $key) {
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        $childEnv[$key] = $val;
    }
}
$childEnv['NCP_BACKUP_RUN_TOKEN'] = $expected;
$childEnv['NCP_BACKUP_CHILD'] = '1';

// فرایند فرزند php.ini سرویس وب را لود نمی‌کند و سوکت MySQL را پیدا نمی‌کند.
// مسیر سوکت را از تنظیمات والد کشف و صریح به فرزند می‌دهیم.
if (getenv('NCP_DB_SOCKET') === false) {
    $sock = (string) ini_get('mysqli.default_socket');
    if ($sock !== '' && @file_exists($sock)) {
        $childEnv['NCP_DB_SOCKET'] = $sock;
    }
}

$output = '';
$exitCode = 1;

if (function_exists('proc_open')) {
    $descriptors = [
        0 => ['file', '/dev/null', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];
    $proc = @proc_open(
        [PHP_BINARY, $backupScript, '--quiet'],
        $descriptors,
        $pipes,
        dirname($backupScript),
        $childEnv
    );

    if (is_resource($proc)) {
        $output = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = (int) proc_close($proc);
        if (trim($err) !== '') {
            $output .= ($output === '' ? '' : "\n") . $err;
        }
    } else {
        $output = 'اجرای فرایند فرزند ممکن نشد.';
    }
} else {
    $output = 'proc_open در این نسخه PHP در دسترس نیست.';
}

// shell_exec کد خروج نمی‌دهد؛ از وجود فایل تازه نتیجه می‌گیریم
$fresh = glob($backupDir . '/ncp_*.sql') ?: [];
$newest = 0;
$newestFile = '';
foreach ($fresh as $f) {
    $mt = (int) @filemtime($f);
    if ($mt > $newest) {
        $newest = $mt;
        $newestFile = $f;
    }
}

// فایل تازه باید بعد از شروع این اجرا ساخته شده باشد، نه از اجرای قبلی.
// کد خروج فرزند هم باید صفر باشد.
$ok = $newestFile !== '' && $newest >= $runStartedAt && $exitCode === 0;

if (trim($output) !== '') {
    cron_say('--- خروجی ---');
    cron_say(trim($output));
}

if (!$ok) {
    $exitCode = 1;
    cron_say('پشتیبان‌گیری ناموفق بود.');
    http_response_code(500);
} else {
    @file_put_contents($stateFile, (string) $now);
    cron_say('انجام شد. فایل تازه: ' . basename($newestFile));
    cron_say('اجرای بعدی پس از: ' . gmdate('H:i:s', $interval));
}

// ---------- ثبت در گزارش با چرخش ----------
$logLine = sprintf(
    "[%s] ok=%d elapsed=%ds exit=%d %s\n",
    date('Y-m-d H:i:s'),
    $ok ? 1 : 0,
    $elapsed,
    $exitCode,
    trim(str_replace("\n", ' | ', $output))
);
@file_put_contents($logFile, $logLine, FILE_APPEND);

if (is_file($logFile) && filesize($logFile) > 262144) {
    $lines = @file($logFile, FILE_IGNORE_NEW_LINES) ?: [];
    @file_put_contents($logFile, implode("\n", array_slice($lines, -500)) . "\n");
}

exit($exitCode);
