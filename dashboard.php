<?php
define('ACCESS_CHECK', true);

require_once 'config.php';
require_login();
require_once 'jdf.php';
require_once 'version.php';

function convertToJalali($gregorianDateTime, $format = 'Y/m/d H:i:s') {
    if (!$gregorianDateTime || $gregorianDateTime == '0000-00-00 00:00:00') return '';
    try {
        $timestamp = strtotime($gregorianDateTime);
        if ($timestamp === false) return $gregorianDateTime;
        return jdate($format, $timestamp, '', 'Asia/Tehran', 'fa');
    } catch (Exception $e) {
        return $gregorianDateTime;
    }
}

function trendBadge($change, $unit = '') {
    if ($change > 0) return '<span style="color:green; font-size:0.8em;">▲ +' . number_format($change) . $unit . '</span>';
    elseif ($change < 0) return '<span style="color:red; font-size:0.8em;">▼ ' . number_format($change) . $unit . '</span>';
    return '<span style="color:gray; font-size:0.8em;">─ 0</span>';
}

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

// تاریخ مرجع برای کارت‌های «امروز»
// اگر سامانه چند روز استفاده نشده باشد، کارت‌ها صفر می‌شوند و کاربر فکر می‌کند داده ندارد.
// پس اگر امروز رکوردی نبود، آخرین روز دارای داده به عنوان مرجع استفاده می‌شود و در صفحه اعلام می‌شود.
$latest_date_query = $conn->query("SELECT MAX(entry_date) AS latest FROM visitors WHERE deleted_at IS NULL");
$latest_entry_date = $latest_date_query ? (string) ($latest_date_query->fetch_assoc()['latest'] ?? '') : '';
$stats_date = $today;
$stats_date_is_today = true;
if ($latest_entry_date !== '' && $latest_entry_date < $today) {
    $stats_date = $latest_entry_date;
    $stats_date_is_today = false;
}
$stats_yesterday = date('Y-m-d', strtotime('-1 day', strtotime($stats_date)));

// Combined stats query (reduces 8 queries to 2)
$unpaidPaymentMethod = NCP_DEFAULT_PAYMENT_METHOD;

// درآمد بر اساس مبلغ واقعی پرداخت‌شده محاسبه می‌شود، نه بر اساس نام روش پرداخت.
// رکورد با مبلغ صفر درآمدی نمی‌سازد، ولی رکورد پولی با روش نامشخص هم از دست نمی‌رود.
$stats_query = $conn->prepare("SELECT
    SUM(CASE WHEN entry_date = ? THEN 1 ELSE 0 END) as total_today,
    SUM(CASE WHEN exit_time IS NULL THEN 1 ELSE 0 END) as present_cars,
    SUM(CASE WHEN exit_time IS NOT NULL AND DATE(exit_time) = ? THEN 1 ELSE 0 END) as exited_today,
    SUM(CASE WHEN entry_date = ? THEN paid_amount ELSE 0 END) as total_income,
    SUM(CASE WHEN payment_method = ? AND entry_date = ? THEN 1 ELSE 0 END) as unpaid_count,
    SUM(CASE WHEN entry_date = ? THEN 1 ELSE 0 END) as total_yesterday,
    SUM(CASE WHEN entry_date = ? THEN paid_amount ELSE 0 END) as income_yesterday
FROM visitors WHERE deleted_at IS NULL");
$stats_query->bind_param("sssssss", $stats_date, $stats_date, $stats_date, $unpaidPaymentMethod, $stats_date, $stats_yesterday, $stats_yesterday);
$stats_query->execute();
$stats = $stats_query->get_result()->fetch_assoc();
$stats_query->close();

$total_today = (int)($stats['total_today'] ?? 0);
$present_cars = (int)($stats['present_cars'] ?? 0);
$exited_today = (int)($stats['exited_today'] ?? 0);
$total_income = (int)($stats['total_income'] ?? 0);
$unpaid_count = (int)($stats['unpaid_count'] ?? 0);
$total_yesterday = (int)($stats['total_yesterday'] ?? 0);
$income_yesterday = (int)($stats['income_yesterday'] ?? 0);

$visitorChange = $total_today - $total_yesterday;
$incomeChange  = $total_income - $income_yesterday;

// Average duration + repeat customers (combined)
$avg_query = $conn->prepare("SELECT AVG(TIMESTAMPDIFF(MINUTE, entry_time, exit_time)) as avg_min FROM visitors WHERE deleted_at IS NULL AND entry_date = ? AND exit_time IS NOT NULL");
$avg_query->bind_param("s", $stats_date);
$avg_query->execute();
$avgMin = $avg_query->get_result()->fetch_assoc()['avg_min'] ?? 0;
$avg_query->close();
$avgHours = round($avgMin / 60, 1);

$repeat_query = $conn->prepare("SELECT COUNT(*) as cnt FROM (SELECT plate, COUNT(*) as visits FROM visitors WHERE deleted_at IS NULL AND entry_date >= DATE_FORMAT(?, '%Y-%m-01') AND plate != '' GROUP BY plate HAVING visits > 1) as repeats");
$repeat_query->bind_param("s", $stats_date);
$repeat_query->execute();
$repeatCustomers = (int)($repeat_query->get_result()->fetch_assoc()['cnt'] ?? 0);
$repeat_query->close();

// Combined service + payment stats (1 query instead of 2)
$combined_stats = $conn->prepare("SELECT service_type, payment_method, COUNT(id) as cnt FROM visitors WHERE deleted_at IS NULL AND entry_date = ? GROUP BY service_type, payment_method");
$combined_stats->bind_param("s", $stats_date);
$combined_stats->execute();
$cs_result = $combined_stats->get_result();
$services = ['پارک توسط راننده' => 0, 'سالن 2E' => 0, 'سالن 2W' => 0, 'سالن 1M' => 0];
$payMethods = [NCP_DEFAULT_PAYMENT_METHOD => 0, 'نقد' => 0, 'دستگاه pos' => 0, 'کارت به کارت' => 0];
while ($row = $cs_result->fetch_assoc()) {
    // چند ترکیب (سرویس، روش پرداخت) برای یک سرویس وجود دارد؛ باید جمع شوند
    if (isset($services[$row['service_type']])) $services[$row['service_type']] += (int)$row['cnt'];
    $key = trim($row['payment_method']);
    if (isset($payMethods[$key])) $payMethods[$key] += (int)$row['cnt'];
}
$combined_stats->close();

// درآمد ۳۰ روز
$last30Income = []; $last30Dates = [];
$income30 = $conn->prepare("SELECT entry_date, SUM(paid_amount) as total FROM visitors WHERE deleted_at IS NULL AND entry_date >= DATE_SUB(?, INTERVAL 30 DAY) GROUP BY entry_date ORDER BY entry_date ASC");
$income30->bind_param("s", $today);
$income30->execute();
$income30_result = $income30->get_result();
while ($row = $income30_result->fetch_assoc()) {
    $last30Dates[] = $row['entry_date'];
    $last30Income[] = (int)$row['total'];
}
$income30->close();
$last30DatesJalali = array_map(fn($gDate) => convertToJalali($gDate, 'Y/m/d'), $last30Dates);

// ورودی ساعتی
$hourlyEntries = array_fill(0, 24, 0);
$hourly = $conn->prepare("SELECT HOUR(entry_time) as h, COUNT(*) as cnt FROM visitors WHERE deleted_at IS NULL AND entry_date = ? GROUP BY h");
$hourly->bind_param("s", $stats_date);
$hourly->execute();
$hourly_result = $hourly->get_result();
while ($row = $hourly_result->fetch_assoc()) $hourlyEntries[(int)$row['h']] = (int)$row['cnt'];
$hourly->close();

// =================== اصلاح نمودار هفتگی (۷ روز گذشته شامل امروز) ===================
// ساخت ۷ تاریخ متوالی از ۶ روز قبل تا امروز
$weekDatesGregorian = [];
$weekCounts = array_fill(0, 7, 0);
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days", strtotime($today)));
    $weekDatesGregorian[] = $date;
}

// کوئری با استفاده از IN برای دریافت آمار دقیق بر اساس تاریخ واقعی
$placeholders = implode(',', array_fill(0, 7, '?'));
$stmt = $conn->prepare("SELECT entry_date, COUNT(*) as cnt FROM visitors WHERE deleted_at IS NULL AND entry_date IN ($placeholders) GROUP BY entry_date");
$stmt->bind_param(str_repeat('s', 7), ...$weekDatesGregorian);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $index = array_search($row['entry_date'], $weekDatesGregorian);
    if ($index !== false) {
        $weekCounts[$index] = (int)$row['cnt'];
    }
}
$stmt->close();

// تبدیل تاریخ‌ها به شمسی برای نمایش در نمودار
$weekDatesJalali = array_map(fn($gDate) => convertToJalali($gDate, 'Y/m/d'), $weekDatesGregorian);
// ===================================================================

$conn->close();

$pageTitle = 'داشبورد مدیریتی پارکینگ VIP بیمارستان نیکان';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1200">
    <title>داشبورد مدیریتی - پارکینگ VIP بیمارستان نیکان</title>
    <link rel="icon" type="image/webp" href="img/favicon.webp">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=1">
    <link rel="manifest" href="site.webmanifest?v=2">
    <link rel="stylesheet" href="css/style.css?v=<?php echo get_auto_version('css/style.css'); ?>">
    <link rel="stylesheet" href="font/css/all.css">
    <link rel="stylesheet" href="css/notyf.min.css">
       <style>
        /* تنظیم چیدمان کارت‌های داشبورد */
        .dashboard-cards {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
        }

        /* استایل شیشه‌ای پیشرفته و مات برای کارت‌ها (Glassmorphism) */
        .card {
            background: rgba(15, 20, 50, 0.75);
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.35);
            border: 1px solid rgba(255, 255, 255, 0.15);
            flex: 1 1 220px;
            min-width: 220px;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        /* افکت شناوری و درخشش کارت‌ها هنگام هاور */
        .card:hover {
            transform: translateY(-6px) scale(1.02);
            background: rgba(20, 30, 70, 0.65);
            border-color: rgba(255, 255, 255, 0.3);
            box-shadow: 0 12px 40px 0 rgba(0, 0, 0, 0.5);
        }

        /* آیکون‌های درخشان و نئونی متناسب با تم تاریک شیشه‌ای */
        .card i {
            margin-bottom: 15px;
            color: #00f2fe !important; 
            filter: drop-shadow(0 0 8px rgba(0, 242, 254, 0.6));
        }

        /* رنگ سفید ملایم متون کارت‌ها برای خوانایی عالی */
        .card h3 {
            font-size: 1.1rem;
            margin: 10px 0;
            color: #f1f5f9;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
        }

        /* گرادیانت روشن و نئونی متن مقادیر عددی */
        .card .value {
            font-size: 2.1rem;
            font-weight: bold;
            background: linear-gradient(135deg, #38ef7d, #11998e);
            -webkit-background-clip: text !important;
            background-clip: text !important;
            -webkit-text-fill-color: transparent;
            margin-top: 5px;
            text-shadow: none;
        }

        .card .value small {
            font-size: 0.85rem;
            font-weight: normal;
            -webkit-text-fill-color: initial; /* بازگرداندن رنگ طبیعی Badgeها */
            display: inline-block;
            margin-right: 5px;
        }

        /* لیست توزیع سرویس‌ها درون کارت */
        .service-list {
            list-style: none;
            padding: 0;
            margin: 15px 0 0;
            text-align: right;
            width: 100%;
            color: #cbd5e1;
        }

        .service-list li {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 0.95rem;
        }

        .service-list li span {
            color: #ffffff;
            font-weight: bold;
        }

        /* استایل شیشه‌ای باکس نگه‌دارنده نمودارها */
        .dashboard-charts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-top: 30px;
        }

        .chart-box {
            background: rgba(15, 20, 50, 0.75);
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.12);
            height: auto;
            min-height: 350px;
            position: relative;
            overflow: auto;
        }

        /* هدر باکس نمودارها */
        .chart-box h3 {
            margin-bottom: 20px;
            color: #ffffff;
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
            padding-bottom: 12px;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chart-box h3 i {
            color: #ff9f43 !important;
        }

        .full-width {
            grid-column: span 2;
        }

        canvas {
            max-height: 300px;
            width: 100% !important;
        }


    </style>

</head>
<body>
    <?php include 'header.php'; ?>

    <main>
        <?php if (!$stats_date_is_today): ?>
            <?php
            $statsDateJalali = convertToJalali($stats_date, 'Y/m/d');
            $staleDays = (int) floor((strtotime($today) - strtotime($stats_date)) / 86400);
            ?>
            <div class="stale-notice" style="margin-bottom:20px; padding:14px 18px; border-radius:10px; border:1px solid rgba(255,193,7,0.5); background:rgba(255,193,7,0.12); color:#fbbf24; font-size:0.95rem; line-height:1.8;">
                <i class="fas fa-info-circle"></i>
                امروز (<?= htmlspecialchars(convertToJalali($today, 'Y/m/d')) ?>) هیچ رکوردی ثبت نشده است.
                کارت‌ها و نمودارهای «امروز» بر اساس آخرین روز دارای داده نمایش داده می‌شوند:
                <strong><?= htmlspecialchars($statsDateJalali) ?></strong>
                (<?= (int) $staleDays ?> روز قبل).
            </div>
        <?php endif; ?>

        <div class="dashboard-cards">
            <div class="card"><i class="fas fa-users fa-4x"></i><h3>مراجعین <?= $stats_date_is_today ? 'امروز' : 'آخرین روز داده' ?></h3><div class="value"><?= $total_today ?> <small><?= trendBadge($visitorChange, ' نفر') ?></small></div></div>
            <div class="card"><i class="fas fa-car fa-4x"></i><h3>خودروهای حاضر</h3><div class="value"><?= $present_cars ?></div></div>
            <div class="card"><i class="fas fa-sign-out-alt fa-4x"></i><h3>خودروهای خارج شده</h3><div class="value"><?= $exited_today ?></div></div>
            <div class="card"><i class="fas fa-coins fa-4x"></i><h3>درآمد <?= $stats_date_is_today ? 'امروز' : 'آخرین روز داده' ?> (تومان)</h3><div class="value"><?= number_format($total_income) ?> <small><?= trendBadge($incomeChange, ' تومان') ?></small></div></div>
            <div class="card"><i class="fas fa-exclamation-triangle fa-4x"></i><h3>پرداخت نشده‌ها</h3><div class="value"><?= $unpaid_count ?></div></div>
            <div class="card"><i class="fas fa-sync-alt fa-4x"></i><h3>مشتریان بازگشتی (این ماه)</h3><div class="value"><?= $repeatCustomers ?> پلاک</div></div>
            <div class="card"><i class="fas fa-hourglass-half fa-4x"></i><h3>میانگین توقف (<?= $stats_date_is_today ? 'امروز' : 'آخرین روز داده' ?>)</h3><div class="value"><?= $avgHours ?> ساعت</div></div>
            <div class="card"><i class="fas fa-list fa-4x"></i><h3>توزیع سرویس‌ها</h3><ul class="service-list"><?php foreach ($services as $service => $count): ?><li><?= htmlspecialchars($service) ?>: <span><?= $count ?></span></li><?php endforeach; ?></ul></div>
        </div>

        <div class="dashboard-charts" id="dashboard-charts-root"
             data-service='<?= htmlspecialchars(json_encode($services), ENT_QUOTES, "UTF-8") ?>'
             data-payment='<?= htmlspecialchars(json_encode($payMethods), ENT_QUOTES, "UTF-8") ?>'
             data-income-dates='<?= htmlspecialchars(json_encode($last30DatesJalali), ENT_QUOTES, "UTF-8") ?>'
             data-income-values='<?= htmlspecialchars(json_encode($last30Income), ENT_QUOTES, "UTF-8") ?>'
             data-hourly='<?= htmlspecialchars(json_encode($hourlyEntries), ENT_QUOTES, "UTF-8") ?>'
             data-week='<?= htmlspecialchars(json_encode($weekCounts), ENT_QUOTES, "UTF-8") ?>'
             data-week-labels='<?= htmlspecialchars(json_encode($weekDatesJalali), ENT_QUOTES, "UTF-8") ?>'>
            <div class="chart-box"><h3><i class="fas fa-chart-pie"></i> توزیع سرویس‌ها (<?= $stats_date_is_today ? 'امروز' : 'آخرین روز داده' ?>)</h3><canvas id="serviceChart"></canvas></div>
            <div class="chart-box"><h3><i class="fas fa-credit-card"></i> روش‌های پرداخت (<?= $stats_date_is_today ? 'امروز' : 'آخرین روز داده' ?>)</h3><canvas id="paymentChart"></canvas></div>
            <div class="chart-box"><h3><i class="fas fa-chart-line"></i> روند درآمد ۳۰ روز گذشته</h3><canvas id="incomeChart"></canvas></div>
            <div class="chart-box"><h3><i class="fas fa-chart-bar"></i> تعداد ورودی‌ها (ساعتی)</h3><canvas id="hourlyChart"></canvas></div>
            <div class="chart-box full-width"><h3><i class="fas fa-calendar-week"></i> مقایسه ورودی‌ها در ۷ روز گذشته (شامل امروز)</h3><canvas id="weekChart"></canvas></div>
        </div>
    </main>

    <?php include 'footer.php'; ?>

</body>
</html>
