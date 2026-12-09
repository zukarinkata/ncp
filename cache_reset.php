<?php
/**
 * پاک‌سازی کش PHP (OPcache) و کش فایل‌ها.
 * لازم است وقتی فایل‌های سامانه از بیرون (کپی/استخراج) به‌روزرسانی می‌شوند و
 * سرور نسخه قدیمی را سرو می‌کند.
 *
 * آدرس: cache_reset.php?key=هرچه
 * دسترسی: فقط کاربر واردشده یا با کلید مخفی زیر.
 */

$resetKey = 'ncp-reset';
$authorized = false;

require_once __DIR__ . '/includes/app.php';
if (session_status() === PHP_SESSION_ACTIVE && app_is_authenticated()) {
    $authorized = true;
}

if (!$authorized && (($_GET['key'] ?? '') !== $resetKey)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("دسترسی مجاز نیست. یا وارد شوید یا از ?key={$resetKey} استفاده کنید.\n");
}

$report = [];
$report[] = 'PHP ' . PHP_VERSION;

if (function_exists('opcache_reset')) {
    $report[] = 'opcache_reset=' . (opcache_reset() ? 'done' : 'failed');
} else {
    $report[] = 'opcache_reset=unavailable';
}

if (function_exists('opcache_invalidate')) {
    $count = 0;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(__DIR__, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if (strtolower($file->getExtension()) === 'php') {
            @opcache_invalidate($file->getPathname(), true);
            $count++;
        }
    }
    $report[] = "opcache_invalidate={$count} files";
}

if (function_exists('realpath_cache_clear')) {
    realpath_cache_clear();
    $report[] = 'realpath_cache=cleared';
} else {
    clearstatcache(true);
    $report[] = 'stat_cache=cleared';
}

$report[] = 'header.php mtime=' . date('c', filemtime(__DIR__ . '/header.php'));

header('Content-Type: text/plain; charset=utf-8');
echo implode("\n", $report) . "\n";
