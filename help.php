<?php
define('ACCESS_CHECK', true);
require_once 'config.php';
require_login();
require_once 'jdf.php';
require_once 'version.php';

$pageTitle = 'راهنمای جامع سامانه';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1200">
    <title>راهنمای جامع - پارکینگ VIP بیمارستان نیکان</title>
    <link rel="icon" type="image/webp" href="img/favicon.webp">
    <link rel="stylesheet" href="css/style.css?v=<?php echo get_auto_version('css/style.css'); ?>">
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

        .help-section h3 {
            color: #34495e;
            margin-top: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .help-section h4 {
            color: #007bff;
            margin: 18px 0 8px;
        }

        .help-section p,
        .help-section li {
            color: #444;
            line-height: 1.9;
        }

        .help-section ul,
        .help-section ol {
            padding-right: 22px;
        }

        .help-section code {
            background: #f1f3f5;
            color: #c0392b;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
            direction: ltr;
            display: inline-block;
        }

        .help-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 0.92em;
        }

        .help-table th {
            background: #2c3e50;
            color: #fff;
            padding: 10px;
            text-align: right;
            font-weight: bold;
        }

        .help-table td {
            padding: 9px 10px;
            border-bottom: 1px solid #eee;
            color: #444;
            vertical-align: top;
        }

        .help-table tbody tr:nth-child(even) td {
            background: #f8f9fa;
        }

        .note-box {
            background: #e7f5ff;
            border-right: 4px solid #1c7ed6;
            border-radius: 6px;
            padding: 14px 16px;
            margin: 15px 0;
            color: #1a3d5c;
        }

        .warn-box {
            background: #fff4e6;
            border-right: 4px solid #e8590c;
            border-radius: 6px;
            padding: 14px 16px;
            margin: 15px 0;
            color: #7a2e0e;
        }

        .warn-box strong,
        .note-box strong {
            display: block;
            margin-bottom: 5px;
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
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #eee;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .modal-title {
            color: #2c3e50;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.2em;
        }

        .close-modal {
            background: #e74c3c;
            color: white;
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            font-size: 20px;
            cursor: pointer;
            line-height: 1;
        }

        .modal-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 2px solid #eee;
            padding-top: 15px;
            margin-top: 20px;
        }

        .btn-print {
            background: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.95em;
        }

        .pdf-info {
            color: #6c757d;
            font-size: 0.9em;
        }

        .btn-open-pdf {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            border: none;
            padding: 15px 40px;
            border-radius: 30px;
            font-size: 1.1em;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0,123,255,0.35);
            transition: transform 0.2s;
        }

        .btn-open-pdf:hover {
            transform: translateY(-2px);
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 18px;
            margin: 20px 0;
        }

        .feature-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 18px;
            border-top: 4px solid #007bff;
        }

        .feature-card h3 {
            color: #2c3e50;
            margin-top: 0;
            font-size: 1.05em;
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

        .step h3 {
            margin-top: 0;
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
            padding: 15px 22px;
            cursor: pointer;
            background: #e9ecef;
            border: none;
            flex: 1;
            text-align: center;
            font-weight: bold;
            transition: background 0.3s;
            font-size: 0.92em;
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
                <button class="help-tab" data-tab="registration">ثبت و ویرایش</button>
                <button class="help-tab" data-tab="exit">خروج و کارواش</button>
                <button class="help-tab" data-tab="search">جستجو و فیلتر</button>
                <button class="help-tab" data-tab="dashboard">داشبورد</button>
                <button class="help-tab" data-tab="admin">مدیریت و نقش‌ها</button>
                <button class="help-tab" data-tab="tech">مرجع فنی</button>
                <button class="help-tab" data-tab="faq">سوالات متداول</button>
            </div>

            <!-- ================= تب شروع سریع ================= -->
            <div class="tab-content active" id="quick-start">
                <div class="help-section">
                    <h2><i class="fas fa-rocket"></i> شروع سریع</h2>
                    <p>در هر نوبت کاری، این ترتیب را رعایت کنید:</p>

                    <div class="step-by-step">
                        <div class="step">
                            <h3>ورود به سامانه</h3>
                            <p>با نام کاربری و رمز عبور خود در صفحه ورود وارد شوید. نشست کاری شما ۱۴ ساعت پس از آخرین فعالیت به‌صورت خودکار تمدید می‌شود؛ با این حال در پایان شیفت دکمه <strong>خروج</strong> را بزنید.</p>
                        </div>

                        <div class="step">
                            <h3>ثبت ورود خودرو</h3>
                            <p>در صفحه اصلی، ابتدا فیلد <strong>پلاک</strong> را وارد کنید. سامانه در تاریخچه جستجو می‌کند و اگر پلاک قبلاً ثبت شده باشد، نام، شماره تماس، مشخصات خودرو و نوع سرویس را خودکار پر می‌کند. سپس دکمه <strong>ثبت / بروزرسانی</strong> را بزنید.</p>
                        </div>

                        <div class="step">
                            <h3>کنترل زمان ماندن</h3>
                            <p>برای هر رکورد فعال، ساعت ورود به‌همراه مدت توقف به‌صورت زنده به‌روز می‌شود؛ نیازی به رفرش صفحه نیست.</p>
                        </div>

                        <div class="step">
                            <h3>ثبت خروج</h3>
                            <p>در کارت مراجعه‌کننده، دکمه <i class="fas fa-sign-out-alt"></i> <strong>ثبت خروج</strong> را بزنید. ساعت خروج ثبت و شماره کارت VIP به‌صورت خودکار آزاد می‌شود.</p>
                        </div>
                    </div>

                    <div class="note-box">
                        <strong><i class="fas fa-lightbulb"></i> قانون طلایی ورود</strong>
                        اگر پلاک خودرو قبلاً در سامانه ثبت شده باشد، اطلاعات تکرار نمی‌شوند بلکه از تاریخچه خوانده می‌شوند. همیشه با پلاک شروع کنید، نه با نام.
                    </div>

                    <div style="text-align: center; margin: 40px 0;">
                        <button class="btn-open-pdf" id="openPdfModalBtn">
                            <i class="fas fa-book-open"></i> مشاهده راهنمای نصب و راه‌اندازی
                        </button>
                    </div>

                    <div class="quick-links">
                        <a href="index.php" class="quick-link"><i class="fas fa-home"></i><span>صفحه اصلی</span></a>
                        <a href="dashboard.php" class="quick-link" style="background-color: #17a2b8;"><i class="fas fa-chart-bar"></i><span>داشبورد</span></a>
                        <a href="search_page.php" class="quick-link" style="background-color: #007bff;"><i class="fas fa-database"></i><span>جستجوی جامع</span></a>
                        <a href="phone_numbers.php" class="quick-link" style="background-color: #6f42c1;"><i class="fas fa-phone-volume"></i><span>دفترچه تلفن</span></a>
                    </div>
                </div>
            </div>

            <!-- ================= تب ثبت و ویرایش ================= -->
            <div class="tab-content" id="registration">
                <div class="help-section">
                    <h2><i class="fas fa-user-edit"></i> ثبت و ویرایش مراجعه‌کننده</h2>

                    <h3><i class="fas fa-list"></i> فیلدهای فرم</h3>
                    <table class="help-table">
                        <thead>
                            <tr>
                                <th style="width:22%;">فیلد</th>
                                <th style="width:14%;">اجباری</th>
                                <th>توضیح و قواعد</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>نام</td><td>خیر</td><td>اگر خالی بماند، سیستم مقدار «بدون نام» ثبت می‌کند.</td></tr>
                            <tr><td>شماره تماس</td><td>خیر</td><td>در صورت ورود باید دقیقاً ۱۱ رقم و فقط عدد باشد.</td></tr>
                            <tr><td>خودرو و رنگ</td><td>خیر</td><td>متن آزاد؛ مثال: «برلیانس مشکی».</td></tr>
                            <tr><td>پلاک</td><td>خیر</td><td>هر قالبی را می‌پذیرد و خودکار یکسان‌سازی می‌شود. با خروج از فیلد، سابقه پلاک بررسی می‌شود.</td></tr>
                            <tr><td>نوع سرویس</td><td>بله</td><td>پارک توسط راننده / سالن 2E / سالن 2W / سالن 1M.</td></tr>
                            <tr><td>شماره کارت</td><td>خیر</td><td>فقط برای «پارک توسط راننده» نمایش داده می‌شود؛ کارت نباید به مراجعه‌کننده فعال دیگری تخصیص یافته باشد.</td></tr>
                            <tr><td>شیوه پرداخت</td><td>بله</td><td>پرداخت نشده / دستگاه POS / نقد / کارت به کارت.</td></tr>
                            <tr><td>مبلغ (تومان)</td><td>خیر</td><td>عدد صحیح و بزرگ‌تر یا مساوی صفر؛ مبلغ منفی رد می‌شود.</td></tr>
                            <tr><td>ساعت ورود</td><td>بله</td><td>در ثبت تازه، خودکار روی زمان لحظه فشردن دکمه ثبت تنظیم می‌شود. اگر اپراتور آن را دستی تغییر دهد، همان مقدار دلخواه ذخیره می‌گردد.</td></tr>
                            <tr><td>ساعت خروج</td><td>خیر</td><td>اگر پر شود نمی‌تواند مقدم بر ساعت ورود باشد.</td></tr>
                            <tr><td>یادداشت</td><td>خیر</td><td>متن آزاد؛ کلمه «کارواش» در آن، رکورد را وارد چرخه هشدار کارواش می‌کند.</td></tr>
                            <tr><td>کلید کارواش</td><td>خیر</td><td>علامت صریح ارسال به کارواش؛ مستقل از متن یادداشت کار می‌کند.</td></tr>
                        </tbody>
                    </table>

                    <h3><i class="fas fa-magic"></i> پر شدن خودکار از تاریخچه پلاک</h3>
                    <p>با اتمام تایپ پلاک و خروج از فیلد، سامانه آخرین رکورد همان پلاک را می‌خواند و اگر پلاک در حال حاضر فعال باشد (بدون خروج) هشدار می‌دهد تا ورود تکراری ثبت نشود. اطلاعات قبلی در فرم قرار می‌گیرد و شما فقط مقادیر متغیر را اصلاح می‌کنید.</p>

                    <h3><i class="fas fa-edit"></i> ویرایش رکورد</h3>
                    <p>روی کارت مراجعه‌کننده دکمه <i class="fas fa-edit"></i> را بزنید. فرم پر می‌شود و دکمه <strong>ثبت / بروزرسانی</strong> رکورد موجود را به‌جای ساختن رکورد جدید تغییر می‌دهد. با دکمه <strong>پاک کردن فرم</strong> یا کلید Escape از حالت ویرایش خارج شوید.</p>

                    <div class="warn-box">
                        <strong><i class="fas fa-exclamation-triangle"></i> ثبت خالی پذیرفته نمی‌شود</strong>
                        رکورد جدید باید حداقل یکی از این مقادیر را داشته باشد: نام، تلفن، مشخصات خودرو، پلاک، شماره کارت، یادداشت یا مبلغ بیشتر از صفر. در غیر این‌صورت پیام «اطلاعات مراجعه‌کننده خالی است» نمایش داده می‌شود.
                    </div>

                    <div class="note-box">
                        <strong><i class="fas fa-history"></i> ردپای تغییرات</strong>
                        هر تغییر در تاریخ‌های ورود و خروج، مبلغ، شیوه پرداخت، شماره کارت و وضعیت کارواش با نام کاربری و IP ثبت می‌شود. برای پیگیری، دیتابیس را در جدول <code>visitor_audit</code> ببینید.
                    </div>
                </div>
            </div>

            <!-- ================= تب خروج و کارواش ================= -->
            <div class="tab-content" id="exit">
                <div class="help-section">
                    <h2><i class="fas fa-sign-out-alt"></i> ثبت خروج و آزادسازی کارت</h2>
                    <p>با زدن دکمه ثبت خروج، ساعت خروج روی رکورد نوشته می‌شود و اگر شماره کارت داشت، همان لحظه آزاد می‌شود. اگر خروج اشتباهاً ثبت شد، دکمه <i class="fas fa-undo"></i> <strong>لغو خروج</strong> ساعت خروج را پاک می‌کند و رکورد دوباره فعال می‌شود.</p>
                    <p>در ضمن هنگام ثبت خروج می‌توانید ساعت خروج دلخواه وارد کنید؛ سامانه زمان‌های قبل از ساعت ورود را رد می‌کند.</p>

                    <h3><i class="fas fa-id-card"></i> کارت‌های VIP</h3>
                    <p>هر کارت در هر لحظه فقط به یک مراجعه‌کننده فعال تعلق دارد. شماره کارت باید عددی بین ۱۰۱ تا ۱۲۵ باشد؛ ارقام فارسی یا عربی هنگام ثبت به‌صورت خودکار به لاتین تبدیل می‌شوند. هنگام ثبت، سامانه با قفل تراکنشی بررسی می‌کند که کارت برای دیگری باز نباشد. برای دیدن کارت‌های در گردش، دکمه <strong>قفسه کارتها</strong> بالای لیست مراجعین را بزنید؛ قفسه همیشه ۲۵ کارت شماره ۱۰۱ تا ۱۲۵ را نشان می‌دهد. کارت‌های تخصیص‌نیافته غیرفعال‌اند و تعداد کارت‌های فعال روی همان دکمه نمایش داده می‌شود.</p>

                    <div class="warn-box">
                        <strong><i class="fas fa-ban"></i> پیام «این شماره کارت به مراجعه‌کننده دیگری اختصاص داده شده است»</strong>
                        یعنی کارت هنوز خروج نخورده است. دو راه دارید: یا رکورد قبلی را پیدا کرده و خروج بزنید، یا اگر آن رکورد اشتباه است، وضعیتش را اصلاح کنید. کارت را به‌زور دوباره تخصیص ندهید.
                    </div>

                    <h3><i class="fas fa-soap"></i> هشدار کارواش</h3>
                    <p>وقتی رکوردی وارد چرخه کارواش شود (به‌وسیله کلید کارواش یا درج کلمه «کارواش» در یادداشت)، سامانه از همان لحظه آن را در شمارنده هشدار بالای لیست نشان می‌دهد و هر ۳۰ ثانیه این شمارنده را تازه می‌کند. رنگ و پیام هر هشدار با گذشت زمان تغییر می‌کند:</p>
                    <table class="help-table">
                        <thead>
                            <tr>
                                <th style="width:26%;">سطح</th>
                                <th style="width:26%;">زمان سپری‌شده</th>
                                <th>پیام</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>خاکستری</td><td>از لحظه ثبت</td><td>به کارواش ارسال شد — تعداد دقیقه‌های گذشته</td></tr>
                            <tr><td>آبی</td><td>بیش از ۳۰ دقیقه</td><td>کارواش در جریان است — تعداد دقیقه‌های گذشته</td></tr>
                            <tr><td>سبز</td><td>بیش از ۶۰ دقیقه</td><td>آماده شدن کارواش را چک کنید</td></tr>
                            <tr><td>زرد</td><td>بیش از ۷۵ دقیقه</td><td>کارواش آماده نشده است</td></tr>
                            <tr><td>نارنجی</td><td>بیش از ۹۰ دقیقه</td><td>بررسی نهایی لازم است</td></tr>
                            <tr><td>قرمز</td><td>بیش از ۱۰۵ دقیقه</td><td>اقدام فوری لازم است</td></tr>
                        </tbody>
                    </table>

                    <h4>سه اقدام ممکن روی هر هشدار</h4>
                    <ul>
                        <li><strong>کارواش انجام شد:</strong> پرونده کارواش بسته می‌شود و هشدار حذف می‌گردد.</li>
                        <li><strong>تعویق:</strong> هشدار برای مدت مشخصی پنهان می‌شود و بعد دوباره برمی‌گردد.</li>
                        <li><strong>لغو / نادیده گرفتن:</strong> وضعیت کارواش لغو می‌شود یا برای همان پلاک دیگر اعلان نمایش داده نمی‌شود.</li>
                    </ul>
                    <p>هشدارها روی کارت مراجعه‌کننده هم با برچسب «کارواش» یا «کارواش انجام شد» دیده می‌شوند.</p>
                </div>
            </div>

            <!-- ================= تب جستجو و فیلتر ================= -->
            <div class="tab-content" id="search">
                <div class="help-section">
                    <h2><i class="fas fa-search"></i> جستجو و فیلتر پیشرفته</h2>

                    <h3><i class="fas fa-filter"></i> فیلترهای موجود در صفحه اصلی</h3>
                    <table class="help-table">
                        <thead>
                            <tr>
                                <th style="width:24%;">فیلتر</th>
                                <th>رفتار</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>جستجوی متنی</td><td>هم‌زمان در نام، پلاک، شماره تماس، مشخصات خودرو، یادداشت و شماره کارت می‌گردد.</td></tr>
                            <tr><td>شماره کارت</td><td>جستجوی جزئی روی شماره کارت VIP.</td></tr>
                            <tr><td>تاریخ شروع / پایان</td><td>تقویم شمسی؛ بازه را روی تاریخ ورود اعمال می‌کند.</td></tr>
                            <tr><td>نوع سرویس</td><td>پارک توسط راننده یا یکی از سالن‌ها.</td></tr>
                            <tr><td>وضعیت حضور</td><td>مراجعین حاضر (بدون خروج) یا خروج کرده.</td></tr>
                            <tr><td>شیوه پرداخت</td><td>پرداخت نشده / دستگاه POS / نقد / کارت به کارت.</td></tr>
                        </tbody>
                    </table>

                    <div class="note-box">
                        <strong><i class="fas fa-id-card"></i> قفسه کارتها</strong>
                        دکمه «قفسه کارتها» بالای لیست، تعداد کارت‌های در گردش را نشان می‌دهد و هر ۳۰ ثانیه خودکار تازه می‌شود. با باز کردن پنل، هر ۲۵ کارت شماره ۱۰۱ تا ۱۲۵ نمایش داده می‌شود؛ کارت‌های اختصاص‌یافته فعال و با نام مراجع و ساعت ورود و کارت‌های آزاد غیرفعال هستند.
                    </div>

                    <div class="note-box">
                        <strong><i class="fas fa-layer-group"></i> مثال ترکیبی</strong>
                        برای شمردن سوییچ‌های موجود در پارک، فیلتر «نوع سرویس» را روی «پارک توسط راننده» و «وضعیت حضور» را روی «مراجعین حاضر» بگذارید. برای دیدن بدهی‌ها، «شیوه پرداخت» را روی «پرداخت نشده» قرار دهید.
                    </div>

                    <p>دکمه <strong>ریست فیلترها</strong> همه شرایط را پاک می‌کند و به حالت پیش‌فرض برمی‌گردد.</p>

                    <h3><i class="fas fa-book-reader"></i> کاوش در اطلاعات</h3>
                    <p>صفحه <code>search_page.php</code> برای جستجوی آزاد در کل تاریخچه است. عبارت را تایپ کنید تا نتایج تا سقف ۱۰۰ رکورد آخر نمایش داده شوند. این جستجو تاریخ را محدود نمی‌کند و برای پرونده‌های قدیمی مناسب است.</p>

                    <h3><i class="fas fa-file-excel"></i> خروجی اکسل</h3>
                    <p>دکمه <strong>خروجی اکسل</strong> فایلی با پسوند <code>xlsx</code> می‌سازد. بازه تاریخ را انتخاب می‌کنید و همه فیلترهای فعال صفحه روی خروجی اعمال می‌شوند؛ یعنی هر چیزی که روی نمایشگر می‌بینید در فایل هم می‌آید. ستون‌ها: شناسه، نام، شماره تماس، خودرو و رنگ، پلاک، نوع سرویس، شیوه پرداخت، مبلغ، شماره کارت، ساعت ورود، ساعت خروج، یادداشت. برگه از راست به چپ تنظیم می‌شود و تاریخ‌ها شمسی هستند.</p>
                </div>
            </div>

            <!-- ================= تب داشبورد ================= -->
            <div class="tab-content" id="dashboard">
                <div class="help-section">
                    <h2><i class="fas fa-chart-bar"></i> داشبورد مدیریتی</h2>

                    <h3><i class="fas fa-layer-group"></i> کارت‌های آماری</h3>
                    <ul>
                        <li><strong>مراجعین امروز:</strong> تعداد کل ورودهای امروز، همراه با درصد تغییر نسبت به روز قبل.</li>
                        <li><strong>حاضرین:</strong> خودروهایی که هنوز خروج نگرفته‌اند.</li>
                        <li><strong>درآمد امروز:</strong> جمع مبالغ دریافتی امروز و مقایسه با دیروز.</li>
                        <li><strong>پرداخت نشده‌ها:</strong> تعداد رکوردهای امروز با شیوه پرداخت «پرداخت نشده».</li>
                        <li><strong>مشتریان بازگشتی:</strong> تعداد پلاک‌های تکراری در ماه جاری.</li>
                        <li><strong>میانگین توقف:</strong> میانگین زمان ماندن خودروها بر حسب ساعت.</li>
                        <li><strong>توزیع سرویس‌ها:</strong> سهم هر نوع سرویس از کل امروز.</li>
                    </ul>

                    <h3><i class="fas fa-chart-line"></i> نمودارها</h3>
                    <ul>
                        <li>توزیع سرویس‌ها (دایره‌ای)</li>
                        <li>روش‌های پرداخت (دایره‌ای)</li>
                        <li>روند درآمد ۳۰ روز گذشته</li>
                        <li>تعداد ورودی‌ها به‌تفکیک ساعت</li>
                        <li>مقایسه ورودی‌های ۷ روز گذشته شامل امروز</li>
                    </ul>

                    <div class="note-box">
                        <strong><i class="fas fa-clock"></i> نوار «آخرین روز داده»</strong>
                        اگر امروز هنوز رکوردی ثبت نشده باشد، داشبورد به‌جای صفر، آخرین روز دارای داده را نشان می‌دهد و یک هشدار زرد با تاریخ همان روز و تعداد روزهای فاصله نمایش می‌دهد. پس عدد غیرصفر با هشدار زرد به معنی داده امروز نیست.
                    </div>
                </div>
            </div>

            <!-- ================= تب مدیریت و نقش‌ها ================= -->
            <div class="tab-content" id="admin">
                <div class="help-section">
                    <h2><i class="fas fa-user-shield"></i> مدیریت و نقش‌های کاربری</h2>

                    <h3><i class="fas fa-users"></i> دو نقش موجود</h3>
                    <table class="help-table">
                        <thead>
                            <tr>
                                <th style="width:20%;">نقش</th>
                                <th>دسترسی</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>کاربر عادی (<code>user</code>)</td><td>ثبت، ویرایش، خروج، جستجو، داشبورد، دفترچه تلفن، خروجی اکسل.</td></tr>
                            <tr><td>ادمین (<code>admin</code>)</td><td>همه موارد بالا به‌علاوه مدیریت کاربران، افزودن کاربر و تغییر رمز سایر کاربران.</td></tr>
                        </tbody>
                    </table>

                    <h3><i class="fas fa-users-cog"></i> مدیریت کاربران</h3>
                    <p>در منوی «تنظیمات» گزینه <strong>مدیریت کاربران</strong> فقط برای ادمین دیده می‌شود. از آنجا می‌توانید رمز کاربران را بازنشانی یا کاربر را حذف کنید.</p>
                    <div class="warn-box">
                        <strong><i class="fas fa-exclamation-circle"></i> محدودیت‌های امنیتی</strong>
                        حذف کاربر توسط خودش ممکن نیست و آخرین کاربر ادمین هم قابل حذف نیست. نام کاربری یکتا است و نقش‌ها فقط بین <code>user</code> و <code>admin</code> پذیرفته می‌شوند.
                    </div>

                    <h3><i class="fas fa-user-edit"></i> تغییر نام کاربری و رمز</h3>
                    <p>هر کاربر می‌تواند از منوی تنظیمات، نام کاربری یا رمز خود را تغییر دهد. رمزها با <code>password_hash</code> ذخیره می‌شوند و متن اصلی رمز در دیتابیس نگه‌داری نمی‌شود.</p>

                    <h3><i class="fas fa-palette"></i> تم ظاهری فصلی</h3>
                    <p>در منوی «تنظیمات» بخش <strong>تم ظاهری</strong> چهار پوسته بهاره، تابستانه، پاییزه و زمستانه (به‌همراه «تم پیش‌فرض») در اختیار شماست. انتخاب شما در همین مرورگر ذخیره می‌شود و روی همه صفحه‌های سامانه و صفحه ورود اعمال می‌گردد.</p>

                    <h3><i class="fas fa-phone-volume"></i> دفترچه تلفن بخش‌ها</h3>
                    <p>صفحه <code>phone_numbers.php</code> برای ثبت شماره داخلی بخش‌ها است. هر رکورد سه فیلد دارد: نام بخش (اجباری)، شماره تلفن (اجباری) و توضیحات (اختیاری). جستجو هم‌زمان روی نام بخش، شماره و توضیحات کار می‌کند.</p>

                    <h3><i class="fas fa-tools"></i> ابزارهای نگهداری</h3>
                    <ul>
                        <li><code>cache_reset.php</code> — پاک‌سازی کش PHP و کش فایل‌ها. برای کاربر واردشده آزاد است یا با کلید <code>?key=ncp-reset</code>.</li>
                        <li><code>optimize_indexes.php</code> — ساخت ایندکس‌های عملکردی روی جدول مراجعین. برای اجرای دوره‌ای پس از رشد داده.</li>
                    </ul>
                </div>
            </div>

            <!-- ================= تب مرجع فنی ================= -->
            <div class="tab-content" id="tech">
                <div class="help-section">
                    <h2><i class="fas fa-code"></i> مرجع فنی برای مدیر سیستم</h2>

                    <h3><i class="fas fa-database"></i> جداول دیتابیس</h3>
                    <table class="help-table">
                        <thead>
                            <tr>
                                <th style="width:34%;">جدول</th>
                                <th>کاربرد</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td><code>users</code></td><td>کاربران، رمز هش‌شده و نقش.</td></tr>
                            <tr><td><code>visitors</code></td><td>رکوردهای ورود و خروج، پرداخت، کارت VIP و وضعیت کارواش.</td></tr>
                            <tr><td><code>phone_numbers_directory</code></td><td>شماره‌های داخلی بخش‌ها.</td></tr>
                            <tr><td><code>visitor_audit</code></td><td>ردپای تغییرات رکوردها همراه نام کاربری و IP.</td></tr>
                            <tr><td><code>login_attempts</code></td><td>تلاش‌های ورود و وضعیت موفق یا ناموفق هر تلاش.</td></tr>
                        </tbody>
                    </table>

                    <h3><i class="fas fa-columns"></i> ستون‌های مهم <code>visitors</code></h3>
                    <table class="help-table">
                        <thead>
                            <tr>
                                <th style="width:34%;">ستون</th>
                                <th>توضیح</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td><code>service_type</code></td><td>پارک توسط راننده / سالن 2E / سالن 2W / سالن 1M</td></tr>
                            <tr><td><code>payment_method</code></td><td>پرداخت نشده / دستگاه pos / نقد / کارت به کارت</td></tr>
                            <tr><td><code>entry_time</code> / <code>exit_time</code></td><td>زمان ورود اجباری، خروج اختیاری. خروج خالی یعنی رکورد فعال.</td></tr>
                            <tr><td><code>card_number</code></td><td>کارت VIP؛ با ثبت خروج پاک می‌شود.</td></tr>
                            <tr><td><code>carwash_status</code></td><td><code>none</code> یا <code>pending</code> یا وضعیت‌های نهایی.</td></tr>
                            <tr><td><code>carwash_started_at</code></td><td>مبنا‌ی شمارش هشدار کارواش.</td></tr>
                            <tr><td><code>carwash_postponed_until</code></td><td>تا این زمان هشدار پنهان می‌شود.</td></tr>
                            <tr><td><code>carwash_dismissed</code></td><td>اگر ۱ باشد، برای این رکورد اعلان کارواش نمایش نمی‌یابد.</td></tr>
                            <tr><td><code>entry_date</code></td><td>تاریخ ورود؛ مبنای همه گزارش‌های روزانه.</td></tr>
                        </tbody>
                    </table>

                    <h3><i class="fas fa-plug"></i> اکشن‌های API</h3>
                    <p>همه اکشن‌ها از طریق <code>api.php</code> یا <code>index.php?action=...</code> پاسخ می‌دهند. اکشن‌های POST نیاز به توکن CSRF دارند.</p>
                    <table class="help-table">
                        <thead>
                            <tr>
                                <th style="width:30%;">اکشن</th>
                                <th style="width:10%;">روش</th>
                                <th>کارکرد</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td><code>save_visitor</code></td><td>POST</td><td>ثبت یا ویرایش رکورد، کنترل کارت، ثبت ممیزی.</td></tr>
                            <tr><td><code>check_plate_info</code></td><td>POST</td><td>خواندن سابقه پلاک برای پرکردن خودکار فرم.</td></tr>
                            <tr><td><code>delete_visitor</code></td><td>POST</td><td>حذف رکورد.</td></tr>
                            <tr><td><code>register_exit</code></td><td>POST</td><td>ثبت خروج و آزادسازی کارت.</td></tr>
                            <tr><td><code>cancel_exit</code></td><td>POST</td><td>لغو خروج و فعال‌سازی مجدد رکورد.</td></tr>
                            <tr><td><code>export_excel</code></td><td>POST</td><td>ساخت فایل xlsx با اعمال فیلترها.</td></tr>
                            <tr><td><code>save_phone_number</code> / <code>delete_phone_number</code></td><td>POST</td><td>ثبت و حذف شماره بخش.</td></tr>
                            <tr><td><code>mark_carwash_done</code></td><td>POST</td><td>بستن پرونده کارواش.</td></tr>
                            <tr><td><code>postpone_carwash</code></td><td>POST</td><td>تعویق هشدار کارواش.</td></tr>
                            <tr><td><code>cancel_carwash</code></td><td>POST</td><td>لغو وضعیت کارواش.</td></tr>
                            <tr><td><code>dismiss_carwash_alert</code></td><td>POST</td><td>خاموش کردن اعلان برای یک رکورد.</td></tr>
                            <tr><td><code>fetch_visitors</code></td><td>GET</td><td>لیست صفحه‌بندی‌شده با همه فیلترها.</td></tr>
                            <tr><td><code>fetch_visitor_by_id</code></td><td>GET</td><td>یک رکورد کامل.</td></tr>
                            <tr><td><code>fetch_occupied_cards</code></td><td>GET</td><td>کارت‌های در گردش.</td></tr>
                            <tr><td><code>check_card_availability</code></td><td>GET</td><td>بررسی آزاد بودن کارت.</td></tr>
                            <tr><td><code>get_plate_history</code></td><td>GET</td><td>تاریخچه یک پلاک.</td></tr>
                            <tr><td><code>global_search</code></td><td>GET</td><td>جستجوی آزاد تا ۱۰۰ رکورد.</td></tr>
                            <tr><td><code>get_carwash_alerts</code> / <code>get_carwash_alerts_html</code></td><td>GET</td><td>هشدارهای کارواش به‌صورت JSON یا HTML.</td></tr>
                            <tr><td><code>fetch_phone_numbers</code> / <code>fetch_phone_number_by_id</code></td><td>GET</td><td>دفترچه تلفن.</td></tr>
                        </tbody>
                    </table>

                    <h3><i class="fas fa-database"></i> نصب و مهاجرت</h3>
                    <ol>
                        <li>ابتدا از پوشه برنامه و دیتابیس نسخه پشتیبان بگیرید.</li>
                        <li><code>install.php</code> را یک بار اجرا کنید. دیتابیس، جدول‌ها، ایندکس‌ها و کاربر ادمین اولیه ساخته می‌شود.</li>
                        <li>برای نصب‌های قدیمی، <code>migrations/001_rebuild_schema.sql</code> و سپس <code>migrations/002_audit_and_carwash.sql</code> را به ترتیب اجرا کنید.</li>
                        <li>پس از نصب موفق، <code>install.php</code> را از سرور حذف کنید.</li>
                    </ol>
                    <p><i class="fas fa-check-circle"></i> این سامانه بدون نیاز به لایسنس کار می‌کند و استفاده از آن برای همه آزاد است.</p>

                    <h3><i class="fas fa-lock"></i> امنیت</h3>
                    <ul>
                        <li>همه درخواست‌های تغییر‌دهنده فرم و AJAX به توکن CSRF نیاز دارند.</li>
                        <li>نشست‌ها با تایم‌اوت کشویی ۱۴ ساعته مدیریت می‌شوند.</li>
                        <li>ورودی‌های نمایش‌داده‌شده با <code>htmlspecialchars</code> خنثی می‌شوند.</li>
                        <li>تخصیص کارت VIP با قفل تراکنشی در برابر ورود هم‌زمان محافظت می‌شود.</li>
                        <li>پیام خطای دیتابیس به کاربر نشان داده نمی‌شود و فقط در گزارش خطای سرور ثبت می‌گردد.</li>
                    </ul>

                    <h3><i class="fas fa-shield-halved"></i> محدودیت تلاش ورود</h3>
                    <p>برای جلوگیری از حدس زدن رمز، تعداد تلاش‌های ناموفق ورود شمرده می‌شود:</p>
                    <table class="help-table">
                        <thead>
                            <tr>
                                <th style="width:34%;">مورد</th>
                                <th>مقدار</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>سقف تلاش ناموفق</td><td>۵ بار در هر پنجره</td></tr>
                            <tr><td>پنجره شمارش</td><td>۱ دقیقه</td></tr>
                            <tr><td>مدت قفل پس از عبور از سقف</td><td>۱ دقیقه</td></tr>
                            <tr><td>دامنه شمارش</td><td>ترکیب نام کاربری و IP</td></tr>
                            <tr><td>پس از ورود موفق</td><td>تلاش‌های ناموفق قبلی همان کاربر صفر می‌شود</td></tr>
                        </tbody>
                    </table>
                    <p>در زمان قفل، حتی رمز صحیح هم پذیرفته نمی‌شود و پیام «تعداد تلاش‌های ناموفق زیاد است» با تعداد دقیقه باقی‌مانده نمایش داده می‌شود. تلاش‌ها در جدول <code>login_attempts</code> نگه‌داری می‌شوند و رکوردهای قدیمی‌تر از یک هفته خودکار پاک می‌شوند.</p>

                    <div class="note-box">
                        <strong><i class="fas fa-lightbulb"></i> اگر اپراتور پشت یک IP مشترک است</strong>
                        چون شمارش بر پایه ترکیب نام کاربری و IP است، قفل یک حساب روی حساب‌های دیگر همان شبکه اثر نمی‌گذارد. در صورت قفل شدن، یک دقیقه صبر یا از حساب دیگری وارد شدن کافی است.
                    </div>

                    <h3><i class="fas fa-rotate-left"></i> حذف نرم مراجعین</h3>
                    <p>حذف یک مراجع، رکورد را برای همیشه نابود نمی‌کند. مقدار <code>deleted_at</code> روی رکورد نوشته می‌شود و رکورد از همه لیست‌ها، جستجوها، گزارش‌ها، خروجی اکسل و هشدار کارواش کنار می‌رود. اگر مراجع حذف‌شده کارت VIP داشت، همان لحظه کارت او آزاد و در قفسه غیرفعال می‌شود.</p>
                    <p>دلیل این رفتار: گزارش مالی و ردپای ممیزی به این داده وابسته‌اند و پاک شدن قطعی، سابقه را برای همیشه از بین می‌برد. بازیابی رکورد با صفر کردن همین ستون از ابزار دیتابیس انجام می‌شود.</p>

                    <h3><i class="fas fa-database"></i> پشتیبان‌گیری</h3>
                    <p>نسخه پشتیبان شامل ساختار و داده همه جدول‌ها در یک فایل <code>.sql</code> است و با ابزار جانبی مثل <code>mysqldump</code> کار نمی‌کند؛ خود سامانه فایل را با PHP می‌سازد.</p>

                    <h4>اجرای دستی از خط فرمان</h4>
                    <p><code>php scripts/backup.php</code></p>
                    <p>پارامترهای اختیاری: <code>--keep=60</code> برای تعداد نسخه‌های نگه‌داشته‌شده (پیش‌فرض ۳۰) و <code>--dir=مسیر</code> برای تغییر پوشه خروجی و <code>--quiet</code> برای خروجی کم.</p>

                    <h4>اجرای روزانه خودکار</h4>
                    <p>این دستگاه crond یا crontab ندارد؛ پس پشتیبان روزانه با وب‌کرون خودمهار انجام می‌شود. آدرس زیر را روزی یک بار صدا بزنید:</p>
                    <p><code>scripts/cron.php?token=TOKEN</code></p>
                    <ul>
                        <li>اگر از آخرین اجرا کمتر از بازه (پیش‌فرض ۲۴ ساعت) گذشته باشد، بی‌دردسر خارج می‌شود.</li>
                        <li><code>interval=3600</code> بازه را به ثانیه تغییر می‌دهد و <code>force=1</code> اجرا را اجباری می‌کند.</li>
                        <li>زمان آخرین اجرا در <code>backups/.last-auto-run</code> و گزارش در <code>backups/auto.log</code> نگه‌داری می‌شود.</li>
                    </ul>

                    <h4>ساخت توکن</h4>
                    <p>توکن دسترسی در اولین اجرای خط فرمان ساخته و یک بار نمایش داده می‌شود و در <code>backups/.backup-token</code> می‌ماند. برای تعویض آن، فایل را پاک کنید تا در اجرای بعدی توکن تازه ساخته شود.</p>

                    <div class="warn-box">
                        <strong><i class="fas fa-triangle-exclamation"></i> هشدار امنیتی توکن در آدرس</strong>
                        پینگر بیرونی آدرس را همراه توکن در مسیر خود ذخیره می‌کند. اگر توکن لو رفت، فایل <code>backups/.backup-token</code> را پاک و توکن تازه بسازید. هرگز آدرس کامل را در جایی عمومی مثل انجمن یا پیام گروهی نفرستید.
                    </div>

                    <h4>بازیابی</h4>
                    <p>فایل پشتیبان با ابزار دیتابیس بازیابی می‌شود، مثلاً از phpMyAdmin بخش Import یا با فرمان زیر روی سروری که <code>mysql</code> دارد:</p>
                    <p><code>mysql -u USER -p ncp &lt; ncp_ncp_DATE.sql</code></p>

                    <div class="note-box">
                        <strong><i class="fas fa-clock"></i> زمان‌بندی پیشنهادی</strong>
                        ساعتی که پارکینگ خلوت‌ترین است، مثل ۳ بامداد. اگر پینگر بیرونی دارید، بازه را روی ۲۴ ساعت بگذارید؛ اگر اجرا به هر دلیلی از قلم بیفتد، وب‌کرون در اولین بازدید بعدی خودش جبران می‌کند.
                    </div>
                </div>
            </div>

            <!-- ================= تب سوالات متداول ================= -->
            <div class="tab-content" id="faq">
                <div class="help-section">
                    <h2><i class="fas fa-question-circle"></i> سوالات متداول</h2>
                    <div class="faq-section">
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چگونه یک مراجعه‌کننده را ویرایش کنم؟</div>
                            <div class="faq-answer">در کارت مراجعه‌کننده دکمه <i class="fas fa-edit"></i> را بزنید. اطلاعات در فرم بارگذاری می‌شود و با دکمه <strong>ثبت / بروزرسانی</strong> تغییرات ذخیره می‌گردد. برای انصراف، فرم را پاک کنید.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چرا شماره کارت را نمی‌بینم؟</div>
                            <div class="faq-answer">فیلد شماره کارت فقط وقتی نوع سرویس «پارک توسط راننده» باشد نمایش داده می‌شود. با انتخاب یکی از سالن‌ها، این فیلد پنهان و مقدارش پاک می‌شود.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چگونه از تخصیص تکراری کارت VIP جلوگیری کنم؟</div>
                            <div class="faq-answer">سامانه هنگام ثبت خودش بررسی می‌کند و کارت باز به دیگری را نمی‌پذیرد. برای دیدن کارت‌های در گردش، دکمه <strong>قفسه کارتها</strong> بالای لیست را بزنید.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چرا هشدار کارواش نمایش داده می‌شود؟</div>
                            <div class="faq-answer">رکورد وارد چرخه کارواش شده و بیش از یک ساعت از زمان شروع گذشته است. با دکمه «کارواش انجام شد» پرونده بسته می‌شود؛ با «تعویق» موقتاً پنهان و با «نادیده گرفتن» برای همان رکورد خاموش می‌شود.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چگونه گزارش اکسل بگیرم؟</div>
                            <div class="faq-answer">دکمه «خروجی اکسل» را بزنید و بازه تاریخ را انتخاب کنید. فایل <code>xlsx</code> با تاریخ شمسی و راست‌به‌چپ دانلود می‌شود. فیلترهای فعال صفحه (جستجو، وضعیت، نوع سرویس، شیوه پرداخت، شماره کارت) روی خروجی هم اعمال می‌شوند.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چرا داشبورد عدد امروز را صفر نشان نمی‌دهد؟</div>
                            <div class="faq-answer">اگر امروز رکوردی ثبت نشده باشد، داشبورد آخرین روز دارای داده را نمایش می‌دهد و یک نوار زرد با تاریخ آن روز نشان می‌دهد. این رفتار عمدی است تا آمار روزهای قبل گم نشود.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چرا نمی‌توانم ساعت خروج قبل از ورود ثبت کنم؟</div>
                            <div class="faq-answer">سامانه این کار را رد می‌کند تا مدت توقف منفی و گزارش مالی خراب نشود. ساعت خروج باید برابر یا بعد از ساعت ورود باشد. مبلغ پرداختی منفی هم پذیرفته نمی‌شود.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> ثبت خروج را اشتباه زدم، چه کنم؟</div>
                            <div class="faq-answer">دکمه «لغو خروج» ساعت خروج را پاک می‌کند و رکورد دوباره فعال می‌شود. توجه کنید شماره کارت هنگام ثبت خروج آزاد شده است؛ اگر کارت را برمی‌گردانید باید دوباره آن را تخصیص دهید.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> چرا فیلترهای من نتیجه نمی‌دهند؟</div>
                            <div class="faq-answer">فیلترها به‌صورت «و» ترکیب می‌شوند؛ هر شرط اضافه، نتیجه را باریک‌تر می‌کند. با دکمه «ریست فیلترها» همه را پاک کنید و یکی‌یکی اضافه کنید.</div>
                        </div>
                        <div class="faq-item">
                            <div class="faq-question"><i class="fas fa-chevron-down"></i> کاربر جدید را چطور اضافه کنم؟</div>
                            <div class="faq-answer">فقط ادمین در منوی تنظیمات گزینه «افزودن کاربر» را می‌بیند. نام کاربری باید یکتا باشد و نقش از بین «کاربر عادی» و «ادمین» انتخاب می‌شود.</div>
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

<!-- مودال راهنمای نصب -->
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
