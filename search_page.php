<?php
define('ACCESS_CHECK', true);
require_once 'config.php';
require_login();
require_once 'jdf.php';
require_once 'version.php';

$pageTitle = 'جستجوی کلی در اطلاعات مراجعین';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1200">
    <title>جستجوی جامع - پارکینگ VIP بیمارستان نیکان</title>
    <link rel="icon" type="image/webp" href="img/favicon.webp">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=1">
    <link rel="manifest" href="site.webmanifest?v=2">
    <link rel="stylesheet" href="css/style.css?v=<?php echo get_auto_version('css/style.css'); ?>">
    <link rel="stylesheet" href="font/css/all.css">
    <link rel="stylesheet" href="css/notyf.min.css">
    <style>
        .search-container { padding: 20px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 0 15px rgba(0,0,0,0.1); background: rgba(15, 20, 50, 0.85); border: 1px solid rgba(255, 255, 255, 0.12); color: #e0e0e0; }
        .search-container label { color: #ffffff; }
        .search-container h2 { color: #ffffff; }
        .search-container input[type="text"] { color: #ffffff; background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); }
        .search-container input[type="text"]::placeholder { color: rgba(255, 255, 255, 0.5); }
        .search-container .form-group { margin-bottom: 15px; }
        .search-container input[type="text"] { width: 100%; padding: 10px; font-size: 1.1em; }
        .search-results-table { margin-top: 20px; min-height: 200px; position: relative; }
        #loading-message, #no-results-message { text-align: center; padding: 20px; font-size: 1.1em; color: var(--text); }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main>
        <section class="search-container">
            <div class="form-group">
                <label for="global-search-input"><i class="fas fa-search"></i> عبارت جستجو (نام، پلاک، شماره تماس، توضیحات، شماره کارت و...):</label>
                <input type="text" id="global-search-input" placeholder="شروع به تایپ کنید...">
            </div>
        </section>

        <section class="visitors-list-section search-results-table">
            <h2>نتایج جستجو</h2>
            <div id="loading-message" style="display: none;">در حال بارگذاری... <i class="fas fa-spinner fa-spin"></i></div>
            <div id="no-results-message" style="display: none;">موردی یافت نشد.</div>
            <div class="table-container">
                <table id="search-results-table">
                    <thead>
                        <tr><th>#</th><th>نام</th><th>شماره تماس</th><th>خودرو و رنگ</th><th>پلاک</th><th>نوع سرویس</th><th>شیوه پرداخت</th><th>مبلغ پرداختی</th><th>شماره کارت</th><th>ساعت ورود</th><th>ساعت خروج</th><th>توضیحات</th></tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </section>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
