<?php
define('ACCESS_CHECK', true);
require_once 'config.php';
require_login();
require_once 'jdf.php';
require_once 'version.php';

$pageTitle = 'تلفن‌های مورد نیاز';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1200">
    <title>شماره تلفن‌های مورد نیاز - پارکینگ VIP بیمارستان نیکان</title>
    <link rel="icon" type="image/webp" href="img/favicon.webp">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=1">
    <link rel="manifest" href="site.webmanifest?v=2">
    <link rel="stylesheet" href="css/style.css?v=<?php echo get_auto_version('css/style.css'); ?>">
    <link rel="stylesheet" href="font/css/all.css">
    <link rel="stylesheet" href="css/notyf.min.css">
    <style>
        .phone-numbers-container { padding: 20px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 0 15px rgba(0,0,0,0.1); background: rgba(15, 20, 50, 0.85); border: 1px solid rgba(255, 255, 255, 0.12); color: #e0e0e0; }
        .phone-numbers-container label { color: #ffffff; }
        .phone-numbers-container h2 { color: #ffffff; }
        .phone-numbers-container input[type="text"] { color: #ffffff; background: rgba(255, 255, 255, 0.1); border: 1px solid rgba(255, 255, 255, 0.2); }
        .phone-numbers-container input[type="text"]::placeholder { color: rgba(255, 255, 255, 0.5); }
        .inline-form-row { display: flex; flex-direction: row; align-items: flex-end; gap: 12px; width: 100%; }
        .inline-form-row .form-group { flex: 1; margin-bottom: 0 !important; }
        .inline-form-row .form-group.flex-grow-2 { flex: 1.5; }
        .phone-numbers-container label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 0.9em; }
        .phone-numbers-container input[type="text"] { width: 100%; padding: 10px; font-size: 1em; height: 42px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .form-actions { display: flex; gap: 10px; flex-shrink: 0; }
        .form-actions .btn { height: 42px; padding: 0 20px; display: flex; align-items: center; justify-content: center; white-space: nowrap; }
        .phone-results-table { margin-top: 20px; min-height: 200px; position: relative; }
        #phone-loading-message, #phone-no-results-message { text-align: center; padding: 20px; font-size: 1.1em; color: var(--text); }
        .ltr-content { direction: ltr; text-align: left; }
        hr { margin: 25px 0; border: 0; border-top: 1px solid #eee; }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main>
        <section class="phone-numbers-container">
            <h2 style="margin-bottom: 15px;"><i class="fas fa-edit"></i> افزودن / ویرایش شماره تلفن</h2>
            <form id="phone-number-form">
                <input type="hidden" id="phone-id" name="phone_id">
                <div class="inline-form-row">
                    <div class="form-group">
                        <label for="department_name"><i class="fas fa-building"></i> نام بخش:</label>
                        <input type="text" id="department_name" name="department_name" required placeholder="مثال: پذیرش">
                    </div>
                    <div class="form-group">
                        <label for="phone_number"><i class="fas fa-phone"></i> شماره تلفن:</label>
                        <input type="text" id="phone_number" name="phone_number" required placeholder="0212912XXXX" class="ltr-content">
                    </div>
                    <div class="form-group flex-grow-2">
                        <label for="description"><i class="fas fa-comment-alt"></i> توضیحات:</label>
                        <input type="text" id="description" name="description" placeholder="توضیحات اختیاری">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save fa-2x"></i> ذخیره</button>
                        <button type="button" class="btn btn-secondary" id="clear-phone-form-btn"><i class="fas fa-redo fa-2x"></i></button>
                    </div>
                </div>
            </form>
        </section>

        <hr>

        <section class="phone-numbers-container">
            <h2><i class="fas fa-search fa-2x"></i> جستجو در شماره تلفن‌ها</h2>
            <div class="form-group" style="margin-top: 10px;">
                <input type="text" id="phone-search-input" placeholder="نام بخش، شماره یا توضیحات را تایپ کنید...">
            </div>
        </section>

        <section class="visitors-list-section phone-results-table">
            <h2>لیست شماره تلفن‌ها</h2>
            <div id="phone-loading-message" style="display: none;">در حال بارگذاری... <i class="fas fa-spinner fa-spin"></i></div>
            <div id="phone-no-results-message" style="display: none;">موردی یافت نشد.</div>
            <div class="table-container">
                <table id="phone-results-table">
                    <thead><tr><th>#</th><th>نام بخش</th><th>شماره تلفن</th><th>توضیحات</th><th>عملیات</th></tr></thead>
                    <tbody id="phone-results-table-body"></tbody>
                </table>
            </div>
        </section>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
