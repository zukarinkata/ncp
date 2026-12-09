<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

define('ACCESS_CHECK', true);
require_once 'config.php';

$indexes = [
    ['name' => 'idx_visitors_date_time',   'cols' => '(entry_date, entry_time)'],
    ['name' => 'idx_visitors_exit_time',    'cols' => '(exit_time)'],
    ['name' => 'idx_visitors_plate',        'cols' => '(plate)'],
    ['name' => 'idx_visitors_card',         'cols' => '(card_number, exit_time)'],
    ['name' => 'idx_visitors_name',         'cols' => '(name)'],
    ['name' => 'idx_visitors_phone',        'cols' => '(phone)'],
    ['name' => 'idx_visitors_payment',      'cols' => '(payment_method, entry_date)'],
    ['name' => 'idx_visitors_income',       'cols' => '(entry_date, paid_amount, payment_method)'],
    ['name' => 'idx_visitors_carwash',      'cols' => '(notes(50), exit_time, entry_date)'],
];

$created = 0;
$skipped = 0;
$errors = 0;
$log = [];

foreach ($indexes as $idx) {
    $sql = "CREATE INDEX {$idx['name']} ON visitors{$idx['cols']}";
    try {
        $conn->query($sql);
        $created++;
        $log[] = "✅ {$idx['name']} - ساخته شد";
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1061) {
            $skipped++;
            $log[] = "⏭️ {$idx['name']} - از قبل وجود داشت";
        } else {
            $errors++;
            $log[] = "❌ {$idx['name']} - خطا: {$e->getMessage()}";
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>بهینه‌سازی دیتابیس</title>
    <style>
        body { font-family: Tahoma, sans-serif; background: #1a1a2e; color: #eee; padding: 40px; }
        .box { max-width: 600px; margin: 0 auto; background: #16213e; border-radius: 12px; padding: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.3); }
        h2 { color: #e94560; text-align: center; }
        .log-item { padding: 10px 15px; margin: 5px 0; border-radius: 8px; background: rgba(255,255,255,0.05); font-size: 0.95rem; }
        .summary { margin-top: 20px; padding: 15px; border-radius: 8px; background: rgba(46, 204, 113, 0.15); text-align: center; font-size: 1.1rem; }
        .back { display: block; text-align: center; margin-top: 20px; color: #3498db; text-decoration: none; font-size: 1rem; }
    </style>
</head>
<body>
    <div class="box">
        <h2><i class="fas fa-database"></i> نتیجه بهینه‌سازی دیتابیس</h2>
        <?php foreach ($log as $item): ?>
            <div class="log-item"><?= $item ?></div>
        <?php endforeach; ?>
        <div class="summary">
            ✅ ساخته شده: <?= $created ?> | ⏭️ از قبل موجود: <?= $skipped ?> | ❌ خطا: <?= $errors ?>
        </div>
        <a class="back" href="javascript:history.back()">بازگشت</a>
    </div>
</body>
</html>
