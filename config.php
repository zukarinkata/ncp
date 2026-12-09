<?php

require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/license_check.php';

try {
    $conn = app_db_connect();
    $GLOBALS['conn'] = $conn;
    ensure_runtime_schema($conn);
} catch (Throwable $exception) {
    error_log('NCP bootstrap error: ' . $exception->getMessage());
    http_response_code(503);
    exit('سامانه در حال آماده سازی است. لطفا با مدیر سیستم تماس بگیرید.');
}
