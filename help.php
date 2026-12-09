<?php
define('ACCESS_CHECK', true);
require_once 'config.php';
require_login();
require_once 'jdf.php';

$pageTitle = 'راهنمای استفاده از سامانه';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1200">
    <title>راهنمای استفاده - پارکینگ VIP بیمارستان نیکان</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="font/css/all.css">
    <style>
        /* استایل‌های اختصاصی صفحه راهنما */
        .help-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .help-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-right: 5px solid #007bff;
        }

        .help-section h2 {
            color: #2c3e50;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* مودال PDF */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .modal-content {
            background-color: #fff;
            margin: 2% auto;
            padding: 20px;
            border-radius: 10px;
            width: 90%;
            max-width: 1000px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideIn 0.3s;
            box-shadow: 0 5px 30px rgba(0,0,0,0.3);
        }
        
        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-bottom: 15px;
            border-bottom: 2px solid #eee;
            margin-bottom: 20px;
        }
        
        .modal-title {
            color: #2c3e50;
            font-size: 24px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .close-modal {
            color: #aaa;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .close-modal:hover {
            color: #ff0000;
            background-color: #f8f9fa;
        }
        
        .pdf-content {
            line-height: 1.8;
            font-family: 'Vazir', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .pdf-section {
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .pdf-section h2 {
            color: #2c3e50;
            margin-bottom: 15px;
            padding-right: 15px;
            border-right: 4px solid #007bff;
        }
        
        .pdf-section h3 {
            color: #007bff;
            margin: 25px 0 15px 0;
            padding-right: 10px;
            border-right: 3px solid #28a745;
        }
        
        .pdf-section ul, .pdf-section ol {
            list-style-type: none;
            padding-right: 25px;
            margin: 15px 0;
        }
        
        .pdf-section li {
            margin-bottom: 12px;
            color: #444;
            position: relative;
            padding-right: 20px;
        }
        
        .pdf-section li:before {
            content: "✓";
            color: #28a745;
            position: absolute;
            right: 0;
            font-weight: bold;
        }
        
        .pdf-note {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
            font-style: italic;
            border-right: 4px solid #ffc107;
        }
        
        .pdf-warning {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            border-radius: 8px;
            padding: 15px;
            margin: 20px 0;
            color: #721c24;
        }
        
        .pdf-code {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            font-family: 'Courier New', monospace;
            direction: ltr;
            text-align: center;
            margin: 15px 0;
            overflow-x: auto;
        }
        
        .modal-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 20px;
            border-top: 1px solid #eee;
            margin-top: 30px;
        }
        
        .pdf-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-print {
            background-color: #17a2b8;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        
        .btn-print:hover {
            background-color: #138496;
        }
        
        .pdf-info {
            color: #6c757d;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-open-pdf {
            background-color: #e74c3c;
            color: white;
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-weight: bold;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }
        
        .btn-open-pdf:hover {
            background-color: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(231, 76, 60, 0.3);
        }
        
        .section-technical {
            background: #e8f4fd;
            border-right: 5px solid #007bff;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        
        .section-operator {
            background: #f0f7f0;
            border-right: 5px solid #28a745;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .feature-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            border: 1px solid #dee2e6;
            transition: transform 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .feature-card h3 {
            color: #007bff;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .feature-card ul {
            list-style: none;
            padding-right: 0;
        }

        .feature-card li {
            padding: 8px 0;
            border-bottom: 1px dashed #dee2e6;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .feature-card li i {
            color: #28a745;
            font-size: 14px;
        }

        .shortcut-list {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }

        .shortcut-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 10px;
            margin-bottom: 10px;
            background: white;
            border-radius: 5px;
            border-right: 4px solid #007bff;
        }

        .keyboard-shortcut {
            background: #2c3e50;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 14px;
        }

        .step-by-step {
            counter-reset: step-counter;
            margin: 20px 0;
        }

        .step {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            position: relative;
            padding-right: 60px;
        }

        .step:before {
            counter-increment: step-counter;
            content: counter(step-counter);
            position: absolute;
            right: 20px;
            top: 20px;
            background: #007bff;
            color: white;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        .faq-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
        }

        .faq-item {
            margin-bottom: 15px;
            border-bottom: 1px solid #dee2e6;
            padding-bottom: 15px;
        }

        .faq-question {
            font-weight: bold;
            color: #2c3e50;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .faq-answer {
            padding: 10px 0;
            color: #555;
            display: none;
        }

        .help-tabs {
            display: flex;
            background: #f8f9fa;
            border-radius: 10px 10px 0 0;
            overflow: hidden;
            flex-wrap: wrap;
        }

        .help-tab {
            padding: 15px 30px;
            cursor: pointer;
            background: #e9ecef;
            border: none;
            flex: 1;
            text-align: center;
            font-weight: bold;
            transition: background 0.3s;
        }

        .help-tab.active {
            background: #007bff;
            color: white;
        }

        .tab-content {
            display: none;
            padding: 20px;
            background: white;
            border-radius: 0 0 10px 10px;
            border: 1px solid #dee2e6;
        }

        .tab-content.active {
            display: block;
        }

        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .quick-link {
            background: #007bff;
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            transition: background 0.3s;
        }

        .quick-link:hover {
            background: #0056b3;
            color: white;
            text-decoration: none;
        }

        .quick-link i {
            font-size: 24px;
        }
    </style>
</head>
<body>
<div class="container">
    <?php include 'header.php'; ?>

    <main>
        <div class="help-container">
            <!-- تب‌های راهنما -->
            <div class="help-tabs">
                <button class="help-tab active" data-tab="quick-start">شروع سریع</button>
                <button class="help-tab" data-tab="registration">ثبت مراجعه کننده</button>
                <button class="help-tab" data-tab="search">جستجو و فیلتر</button>
                <button class="help-tab" data-tab="features">امکانات ویژه</button>
                <button class="help-tab" data-tab="faq">سوالات متداول</button>
            </div>

            <!-- محتوای تب شروع سریع -->
            <div class="tab-content active" id="quick-start">
                <div class="help-section">
                    <h2><i class="fas fa-rocket"></i> شروع سریع</h2>
                    <p>برای شروع کار با سامانه، این مراحل را دنبال کنید:</p>
                    
                    <div class="step-by-step">
                        <div class="step">
                            <h3>ثبت مراجعه کننده جدید</h3>
                            <p>از صفحه اصلی، در بخش (ثبت مراجعه کننده جدید/ ویرایش) اطلاعات مراجعه کننده را در فیلدهای مربوطه بنویسید. بهتر است ابتدا فیلد پلاک را پر کنید چون سیستم بصورت خودکار در اطلاعات دیتابیس جستجو میکند و اگر این پلاک قبلا ثبت شده باشد اطلاعات مراجعه کننده را بصورت خودکار پر میکند. در انتها دکمه ثبت را بزنید.</p>
                        </div>
                        
                        <div class="step">
                            <h3>جستجوی اطلاعات</h3>
                            <p>برای پیدا کردن مراجعه کننده خاص، از بخش کاوش در اطلاعات در بالای صفحه استفاده کنید.</p>
                        </div>
                        
                        <div class="step">
                            <h3>ثبت خروج</h3>
                            <p>در جدول مراجعین، روی دکمه <i class="fas fa-sign-out-alt"></i> کلیک کنید.</p>
                        </div>
                    </div>
                    
                    <div style="text-align: center; margin: 40px 0;">
                        <button class="btn-open-pdf" id="openPdfModalBtn">
                            <i class="fas fa-book-open"></i> مشاهده راهنمای کامل نصب و راه‌اندازی
                        </button>
                    </div>
                </div>
            </div>

            <!-- سایر تب‌ها (بدون تغییر نسبت به قبل) -->
            <div class="tab-content" id="registration">
                <div class="help-section">
                    <h2><i class="fas fa-user-edit"></i> ثبت مراجعه کننده</h2>
                    <div class="feature-grid">
                        <div class="feature-card">
                            <h3><i class="fas fa-id-card"></i> ثبت پلاک هوشمند</h3>
                            <ul><li><i class="fas fa-check"></i> پشتیبانی از هر دو فرمت پلاک</li><li><i class="fas fa-check"></i> جستجوی خودکار اطلاعات قبلی</li><li><i class="fas fa-check"></i> نمایش بصری پلاک ایرانی</li><li><i class="fas fa-check"></i> هشدار پلاک تکراری</li></ul>
                        </div>
                        <div class="feature-card">
                            <h3><i class="fas fa-credit-card"></i> مدیریت کارت‌های VIP</h3>
                            <ul><li><i class="fas fa-check"></i> جلوگیری از تخصیص تکراری کارت</li><li><i class="fas fa-check"></i> آزادسازی خودکار هنگام خروج</li><li><i class="fas fa-check"></i> ردیابی کارت‌های فعال</li></ul>
                        </div>
                        <div class="feature-card">
                            <h3><i class="fas fa-money-bill-wave"></i> سیستم پرداخت</h3>
                            <ul><li><i class="fas fa-check"></i> تغییر خودکار روش پرداخت با وارد کردن مبلغ</li><li><i class="fas fa-check"></i> ثبت چندین روش پرداخت</li><li><i class="fas fa-check"></i> نمایش مبلغ به صورت فارسی</li></ul>
                        </div>
                    </div>
                    <div class="shortcut-list">
                        <h3><i class="fas fa-keyboard"></i> میانبرهای صفحه ثبت</h3>
                        <div class="shortcut-item"><span class="keyboard-shortcut">Ctrl + S</span><span>ذخیره فرم</span></div>
                        <div class="shortcut-item"><span class="keyboard-shortcut">Ctrl + R</span><span>پاک کردن فرم</span></div>
                        <div class="shortcut-item"><span class="keyboard-shortcut">Tab</span><span>حرکت بین فیلدها</span></div>
                    </div>
                </div>
            </div>

            <div class="tab-content" id="search">
                <div class="help-section">
                    <h2><i class="fas fa-search"></i> جستجو و فیلتر پیشرفته</h2>
                    <div class="feature-card">
                        <h3><i class="fas fa-filter"></i> انواع فیلترها</h3>
                        <ul>
                            <li><i class="fas fa-search"></i> <strong>جستجوی سراسری:</strong> در تمام فیلدها جستجو می‌کند</li>
                            <li><i class="fas fa-car"></i> <strong>فیلتر نوع سرویس:</strong> پارک توسط راننده، سالن 2E، سالن 2W، سالن 1M</li>
                            <li><i class="fas fa-clock"></i> <strong>فیلتر وضعیت:</strong> حاضر، خروج کرده، همه</li>
                            <li><i class="fas fa-money-bill"></i> <strong>فیلتر پرداخت:</strong> پرداخت نشده، نقد، POS، کارت به کارت</li>
                            <li><i class="fas fa-calendar"></i> <strong>فیلتر تاریخ:</strong> بازه زمانی دلخواه</li>
                        </ul>
                    </div>
                    <div class="help-section">
                        <h3><i class="fas fa-lightbulb"></i> نکات جستجو</h3>
                        <div class="step-by-step">
                            <div class="step"><h3>جستجوی پلاک</h3><p>می‌توانید با هر فرمتی پلاک را جستجو کنید (12ب345-66 یا 345-66ب12)</p></div>
                            <div class="step"><h3>جستجوی تاریخ</h3><p>از تقویم شمسی برای فیلتر تاریخ استفاده کنید</p></div>
                            <div class="step"><h3>ترکیب فیلترها</h3><p>شما میتوانید چند فیلتر را با هم ترکیب کنید. برای مثال برای اینکه بفهمید چند سوییچ خودرو موجود هست باید در قسمت فیلترها دکمه نوع سرویس روی حالت پارک توسط راننده قرار گیرد و دکمه وضعیت حضور روی حالت مراجعین حاضر قرار گیرد</p></div>
                            <div class="step"><p><strong>جستجوی کارت:</strong> شماره کارت VIP را برای پیدا کردن مراجعه کننده وارد کنید</p></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-content" id="features">
                <div class="help-section">
                    <h2><i class="fas fa-star"></i> امکانات ویژه سامانه</h2>
                    <div class="feature-grid">
                        <div class="feature-card">
                            <h3><i class="fas fa-chart-bar"></i> داشبورد مدیریتی</h3>
                            <p>آمار لحظه‌ای از: مراجعین امروز، خودروهای حاضر، درآمد روز، پرداخت نشده‌ها، توزیع سرویس‌ها</p>
                        </div>
                        <div class="feature-card">
                            <h3><i class="fas fa-file-excel"></i> گزارش‌گیری اکسل</h3>
                            <p>خروجی بازه زمانی دلخواه، فرمت xlsx، تاریخ‌های شمسی</p>
                        </div>
                        <div class="feature-card">
                            <h3><i class="fas fa-phone"></i> دفترچه تلفن</h3>
                            <p>مدیریت شماره‌های بخش‌ها، جستجوی سریع، ویرایش و حذف آسان</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-content" id="faq">
                <div class="help-section">
                    <h2><i class="fas fa-question-circle"></i> سوالات متداول</h2>
                    <div class="faq-section">
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چگونه یک مراجعه کننده را ویرایش کنم؟</div>
                            <div class="faq-answer">در جدول مراجعین، روی دکمه <i class="fas fa-pen"></i> کلیک کنید. اطلاعات در فرم بالا لود شده و می‌توانید ویرایش کنید.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چگونه از تخصیص تکراری کارت VIP جلوگیری کنم؟</div>
                            <div class="faq-answer">سیستم به صورت خودکار هنگام ثبت، بررسی می‌کند که کارت به مراجعه کننده دیگری تخصیص داده نشده باشد.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چگونه گزارش اکسل بگیرم؟</div>
                            <div class="faq-answer">روی دکمه "خروجی اکسل" کلیک کرده، بازه زمانی را انتخاب و تایید کنید. گزارش به صورت xlsx دانلود می‌شود.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چگونه شماره تلفن جدید اضافه کنم؟</div>
                            <div class="faq-answer">به صفحه "شماره تلفن‌ها" رفته، فرم را پر کرده و ذخیره کنید. سپس می‌توانید جستجو و ویرایش کنید.</div>
                        </div>
                    </div>
                    <div class="quick-links">
                        <a href="index.php" class="quick-link"><i class="fas fa-home"></i><span>صفحه اصلی</span></a>
                        <a href="dashboard.php" class="quick-link" style="background-color: #17a2b8;"><i class="fas fa-chart-bar"></i><span>داشبورد</span></a>
                        <a href="search_page.php" class="quick-link" style="background-color: #007bff;"><i class="fas fa-database"></i><span>جستجوی جامع</span></a>
                        <a href="phone_numbers.php" class="quick-link" style="background-color: #6f42c1;"><i class="fas fa-phone-volume"></i><span>دفترچه تلفن</span></a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</div>

<!-- مودال راهنمای کامل -->
<div id="pdfModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 class="modal-title"><i class="fas fa-file-pdf" style="color: #e74c3c;"></i> راهنمای جامع سیستم پارکینگ VIP بیمارستان نیکان</h2>
            <button class="close-modal" onclick="closePdfModal()">&times;</button>
        </div>
        <div class="pdf-content" id="pdfContent">
            <div id="pdfLoading" style="text-align: center; padding: 50px;">
                <i class="fas fa-spinner fa-spin fa-3x" style="color: #007bff;"></i>
                <p style="margin-top: 20px;">در حال بارگذاری محتوای راهنما...</p>
            </div>
        </div>
        <div class="modal-footer">
            <div class="pdf-actions">
                <button class="btn-print" onclick="printPdfContent()"><i class="fas fa-print"></i> چاپ راهنما</button>
            </div>
            <div class="pdf-info"><i class="fas fa-info-circle"></i> <span><?php echo jdate('Y/m/d'); ?></span></div>
        </div>
    </div>
</div>
</body>
</html>
