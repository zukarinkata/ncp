<?php

// ===== تنظیم حالت اجرا =====
define('FORCE_CLI_ONLY', false);   // false برای وب، true برای CLI
// ============================

if (defined('FORCE_CLI_ONLY') && FORCE_CLI_ONLY && PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

// دریافت تاریخ انقضا
if (PHP_SAPI === 'cli') {
    $expiryDate = $argv[1] ?? date('Y-m-d', strtotime('+3 months'));
} else {
    $expiryDate = $_GET['date'] ?? date('Y-m-d', strtotime('+3 months'));
}

// اعتبارسنجی تاریخ
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiryDate) || strtotime($expiryDate) === false) {
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, "Usage: php gl.php [YYYY-MM-DD]" . PHP_EOL);
        exit(1);
    } else {
        http_response_code(400);
        echo "Invalid date format. Use YYYY-MM-DD";
        exit();
    }
}

$secretKey = getenv('NCP_LICENSE_SECRET') ?: 'NCP2026';
$license = base64_encode($expiryDate . '||' . hash('sha256', $expiryDate . $secretKey));

// ==========================================================
// اگر درخواست دانلود باشد (فقط در وب)
// ==========================================================
if (PHP_SAPI !== 'cli' && isset($_GET['download']) && $_GET['download'] == 1) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="license.key"');
    header('Content-Length: ' . strlen($license));
    echo $license;
    exit();
}

// ===============================================
//  خروجی در وب (صفحه HTML زیبا)
// ===============================================
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="fa">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>تولید لایسنس</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(145deg, #f6f9fc 0%, #e9f1f8 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
                direction: ltr;
            }
            .card {
                background: #ffffff;
                border-radius: 32px;
                box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
                padding: 40px 45px;
                max-width: 620px;
                width: 100%;
                transition: all 0.2s;
            }
            .card:hover {
                box-shadow: 0 30px 60px -15px rgba(0,0,0,0.3);
            }
            h1 {
                font-size: 28px;
                font-weight: 600;
                color: #0b2b3f;
                margin-bottom: 8px;
                letter-spacing: -0.3px;
                display: flex;
                align-items: center;
                gap: 10px;
            }
            h1 small {
                font-size: 16px;
                font-weight: 400;
                color: #5e7a93;
                margin-left: auto;
            }
            .sub {
                color: #3d5f7a;
                font-size: 15px;
                border-bottom: 2px solid #e2edf7;
                padding-bottom: 16px;
                margin-bottom: 24px;
                display: flex;
                justify-content: space-between;
                flex-wrap: wrap;
            }
            .label {
                font-size: 14px;
                font-weight: 500;
                color: #2c5778;
                letter-spacing: 0.3px;
                margin-bottom: 6px;
            }
            .expiry-box {
                background: #f0f7fe;
                border-radius: 16px;
                padding: 14px 20px;
                margin-bottom: 28px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
            }
            .expiry-box span:first-child {
                font-weight: 500;
                color: #1f4b6e;
            }
            .expiry-box .date {
                font-size: 22px;
                font-weight: 700;
                color: #0a2942;
                background: white;
                padding: 4px 16px;
                border-radius: 40px;
                box-shadow: inset 0 1px 3px rgba(0,0,0,0.05);
            }
            .license-box {
                background: #0b1e2b;
                border-radius: 18px;
                padding: 18px 22px;
                color: #d4e6f7;
                font-family: 'Courier New', monospace;
                font-size: 17px;
                word-break: break-all;
                line-height: 1.6;
                position: relative;
                border: 1px solid #2c4b62;
                margin-bottom: 20px;
                box-shadow: inset 0 4px 8px rgba(0,0,0,0.3);
            }
            .license-box .license-text {
                user-select: all;
            }
            .actions {
                display: flex;
                gap: 12px;
                flex-wrap: wrap;
                margin-top: 6px;
            }
            .btn {
                background: #eaf1f9;
                border: none;
                padding: 12px 28px;
                border-radius: 60px;
                font-weight: 600;
                font-size: 15px;
                color: #1a405a;
                cursor: pointer;
                transition: all 0.15s;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                flex: 1 1 auto;
                justify-content: center;
                border: 1px solid transparent;
                text-decoration: none;
            }
            .btn-primary {
                background: #1b5a85;
                color: white;
                box-shadow: 0 8px 18px -6px rgba(26, 80, 120, 0.4);
            }
            .btn-primary:hover {
                background: #12406b;
                transform: translateY(-2px);
                box-shadow: 0 12px 24px -8px rgba(20, 70, 110, 0.5);
            }
            .btn-success {
                background: #0f7b5a;
                color: white;
                box-shadow: 0 8px 18px -6px rgba(15, 123, 90, 0.4);
            }
            .btn-success:hover {
                background: #0b6246;
                transform: translateY(-2px);
            }
            .btn-secondary {
                background: #eef5fc;
                border-color: #c9ddee;
            }
            .btn-secondary:hover {
                background: #e2edf8;
            }
            .btn:active {
                transform: scale(0.97);
            }
            .date-input {
                display: flex;
                gap: 10px;
                margin-top: 10px;
                align-items: center;
                justify-content: center;
                flex-wrap: wrap;
            }
            .date-input input[type="date"] {
                padding: 10px 15px;
                border: 1px solid #b8c5c1;
                border-radius: 40px;
                font-size: 14px;
                background: white;
                outline: none;
                flex: 1;
                min-width: 150px;
            }
            .date-input input[type="submit"] {
                background: #1b5a85;
                color: white;
                border: none;
                padding: 10px 25px;
                border-radius: 40px;
                font-weight: 600;
                cursor: pointer;
                transition: 0.15s;
            }
            .date-input input[type="submit"]:hover {
                background: #12406b;
            }
            .toast {
                visibility: hidden;
                min-width: 180px;
                background: #1c3d57;
                color: #fff;
                text-align: center;
                border-radius: 40px;
                padding: 10px 20px;
                position: fixed;
                bottom: 30px;
                left: 50%;
                transform: translateX(-50%);
                opacity: 0;
                transition: opacity 0.3s, visibility 0.3s;
                font-weight: 500;
                box-shadow: 0 10px 25px rgba(0,0,0,0.2);
                z-index: 999;
            }
            .toast.show {
                visibility: visible;
                opacity: 1;
            }
            .footer {
                margin-top: 24px;
                font-size: 13px;
                color: #6e8aa3;
                text-align: center;
                border-top: 1px solid #e3eef9;
                padding-top: 18px;
            }
            .footer a {
                color: #1a5d87;
                text-decoration: none;
            }
            @media (max-width: 500px) {
                .card { padding: 24px 20px; }
                h1 { font-size: 22px; flex-wrap: wrap; }
                .expiry-box { flex-direction: column; align-items: stretch; gap: 10px; }
                .license-box { font-size: 14px; padding: 14px; }
            }
        </style>
    <link rel="stylesheet" href="css/jalali-date-picker.css">
    <script src="js/jalali-date-picker.js" defer></script>
    </head>
    <body>
        <div class="card">
            <h1>
                🔐 لایسنس
                <small>NCP</small>
            </h1>
            <div class="sub">
                <span>📅 تاریخ انقضا</span>
                <span style="font-weight: 600; color: #0b2b3f;"><?= htmlspecialchars($expiryDate) ?></span>
            </div>

            <div class="expiry-box">
                <span>⏳ اعتبار تا</span>
                <span class="date"><?= htmlspecialchars($expiryDate) ?></span>
            </div>

            <div class="label">کد لایسنس (یکبار کپی کنید)</div>
            <div class="license-box">
                <span class="license-text" id="licenseCode"><?= htmlspecialchars($license) ?></span>
            </div>

            <div class="actions">
                <button class="btn btn-primary" id="copyBtn">📋 کپی لایسنس</button>
                <a href="?download=1&date=<?= urlencode($expiryDate) ?>" class="btn btn-success">⬇️ دانلود فایل</a>
                <button class="btn btn-secondary" id="newBtn">🔄 جدید</button>
            </div>

            <!-- فرم انتخاب تاریخ دلخواه -->
            <form method="get" class="date-input">
                <input type="text" name="date" class="jalali-date" placeholder="____/__/__" readonly value="" data-jdp-init="<?= htmlspecialchars($expiryDate) ?>">
                <input type="submit" value="تولید با تاریخ جدید">
            </form>

            <div class="footer">
                ساخته شده با ❤️ · 
                <a href="#" onclick="event.preventDefault();window.location.href='?date=<?= date('Y-m-d', strtotime('+6 months')) ?>'">تمدید ۶ ماهه</a>
            </div>
        </div>

        <div id="toast" class="toast">✅ کپی شد!</div>

        <script>
            (function() {
                const copyBtn = document.getElementById('copyBtn');
                const licenseText = document.getElementById('licenseCode');
                const toast = document.getElementById('toast');
                const newBtn = document.getElementById('newBtn');

                // کپی لایسنس
                async function copyLicense() {
                    const text = licenseText.textContent.trim();
                    try {
                        await navigator.clipboard.writeText(text);
                        showToast('✅ کپی شد!');
                    } catch (err) {
                        const range = document.createRange();
                        range.selectNode(licenseText);
                        window.getSelection().removeAllRanges();
                        window.getSelection().addRange(range);
                        document.execCommand('copy');
                        window.getSelection().removeAllRanges();
                        showToast('📋 کپی شد (روش جایگزین)');
                    }
                }

                function showToast(msg) {
                    toast.textContent = msg;
                    toast.classList.add('show');
                    clearTimeout(toast._timer);
                    toast._timer = setTimeout(() => {
                        toast.classList.remove('show');
                    }, 2000);
                }

                copyBtn.addEventListener('click', copyLicense);
                document.querySelector('.license-box').addEventListener('click', copyLicense);

                // دکمه جدید: تاریخ ۳ ماه بعد از امروز را محاسبه می‌کند
                newBtn.addEventListener('click', function() {
                    const now = new Date();
                    now.setMonth(now.getMonth() + 3);
                    const year = now.getFullYear();
                    const month = String(now.getMonth() + 1).padStart(2, '0');
                    const day = String(now.getDate()).padStart(2, '0');
                    const newDate = `${year}-${month}-${day}`;
                    window.location.href = `?date=${newDate}`;
                });

                // اگر کاربر تاریخ را در input تغییر دهد و submit کند، همان تاریخ ارسال می‌شود (فرم GET معمولی)
            })();
        </script>
    </body>
    </html>
    <?php
    exit();
}

// ===============================================
//  خروجی در CLI (خط فرمان) به صورت ساده
// ===============================================
fwrite(STDOUT, "License expiry: {$expiryDate}" . PHP_EOL . $license . PHP_EOL);
exit();