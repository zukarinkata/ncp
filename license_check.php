<?php

$secret_key = getenv('NCP_LICENSE_SECRET') ?: 'NCP2026';
$license_file = __DIR__ . '/license.key';

function isValidLicenseKey(string $licenseKey, string $secretKey): array
{
    $decoded = base64_decode(trim($licenseKey), true);
    if ($decoded === false) {
        return [false, 'لایسنس نامعتبر است (فرمت اشتباه).'];
    }

    $parts = explode('||', $decoded);
    if (count($parts) !== 2 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $parts[0])) {
        return [false, 'لایسنس نامعتبر است (فرمت اشتباه).'];
    }

    [$expiryDate, $signature] = $parts;
    $expectedSignature = hash('sha256', $expiryDate . $secretKey);
    if (!hash_equals($expectedSignature, $signature)) {
        return [false, 'لایسنس نامعتبر است (کد دستکاری شده).'];
    }

    if (date('Y-m-d') > $expiryDate) {
        return [false, "اعتبار لایسنس شما در تاریخ {$expiryDate} به پایان رسیده است."];
    }

    return [true, ''];
}

function getLicenseExpiryDate(): ?string
{
    $license_file = __DIR__ . '/license.key';
    if (!file_exists($license_file)) {
        return null;
    }
    $decoded = base64_decode(trim((string) file_get_contents($license_file)), true);
    if ($decoded === false) {
        return null;
    }
    $parts = explode('||', $decoded);
    if (count($parts) !== 2 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $parts[0])) {
        return null;
    }
    return $parts[0];
}

function showLicenseForm(string $message): void
{
    echo '<!DOCTYPE html>
    <html lang="fa" dir="rtl">
    <head><meta charset="UTF-8"><meta name="viewport" content="width=1200"><style>
        body{font-family:tahoma;background:#edf4f2;display:flex;justify-content:center;align-items:center;min-height:100vh;margin:0;padding:20px;box-sizing:border-box;}
        .box{max-width:460px;width:100%;background:#fff;padding:30px;border-radius:12px;box-shadow:0 12px 35px rgba(0,0,0,.14);text-align:center;}
        input{box-sizing:border-box;padding:12px;width:100%;margin:15px 0;border:1px solid #b8c5c1;border-radius:7px;}
        button{padding:11px 22px;background:#087f5b;color:#fff;border:none;border-radius:7px;cursor:pointer;}
        .error{color:#b42318;line-height:1.8;}
    </style></head>
    <body><div class="box"><h2>سامانه قفل شده است</h2><p class="error">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>
    <form method="post"><input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '"><label>کد لایسنس معتبر را وارد کنید:</label><input type="text" name="license_key" required autocomplete="off" placeholder="کد لایسنس"><button type="submit">فعال سازی</button></form>
    </div></body></html>';
    exit();
}

if (isset($_POST['license_key'])) {
    verify_csrf_request();
    [$isValid, $message] = isValidLicenseKey((string) $_POST['license_key'], $secret_key);
    if ($isValid && file_put_contents($license_file, trim((string) $_POST['license_key']), LOCK_EX) !== false) {
        header('Location: ' . ($_SERVER['REQUEST_URI'] ?? 'index.php'));
        exit();
    }
    showLicenseForm($isValid ? 'امکان ذخیره لایسنس وجود ندارد.' : $message);
}

if (!file_exists($license_file)) {
    showLicenseForm('هیچ لایسنسی یافت نشد.');
}

[$isValid, $message] = isValidLicenseKey((string) file_get_contents($license_file), $secret_key);
if (!$isValid) {
    showLicenseForm($message);
}
