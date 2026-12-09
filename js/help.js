(function () {
    const pdfContentMarkup = `
        <div class="pdf-content">
            <div class="pdf-section">
                <h2>📘 راهنمای نصب و فعال‌سازی (مخصوص مدیر سیستم)</h2>
                <div class="section-technical">
                    <h3>۱. پیش‌نیازها</h3>
                    <p>برای اجرای این سامانه روی کامپیوتر پارکینگ، نیاز به یک نرم‌افزار سرور محلی دارید (مانند XAMPP یا WampServer).</p>
                    <ul><li>نرم‌افزار XAMPP را نصب کرده و سرویس‌های Apache و MySQL را استارت کنید.</li></ul>
                </div>
                <div class="section-technical">
                    <h3>۲. کپی فایل‌ها</h3>
                    <p>پوشه پروژه (مثلاً با نام parking) را در مسیر <code>C:\\xampp\\htdocs</code> کپی کنید.</p>
                </div>
                <div class="section-technical">
                    <h3>۳. ساخت دیتابیس</h3>
                    <ol><li>مرورگر را باز کنید و به آدرس <code>http://localhost/phpmyadmin</code> بروید.</li><li>روی New کلیک کنید و یک دیتابیس جدید با نام <code>nikang_parking</code> بسازید (Collation را روی <code>utf8mb4_general_ci</code> بگذارید).</li><li>وارد دیتابیس شوید، به تب Import بروید.</li><li>فایل <code>nikang_parking_database_setup.sql</code> موجود در پوشه پروژه را انتخاب و دکمه Import را بزنید تا جدول‌ها ساخته شوند.</li></ol>
                </div>
                <div class="section-technical">
                    <h3>۴. تنظیمات اتصال (Config)</h3>
                    <p>فایل config.php را باز کنید و مطمئن شوید اطلاعات دیتابیس صحیح است:</p>
                    <div class="pdf-code">$servername = "localhost";<br>$username = "root";<br>$password = ""; // در XAMPP معمولاً خالی است<br>$dbname = "nikang_parking";</div>
                    <div class="pdf-note"><strong>نکته:</strong> مطمئن شوید خط <code>require_once 'license_check.php';</code> در بالای این فایل وجود دارد.</div>
                </div>
                <div class="section-technical">
                    <h3>۵. فعال‌سازی لایسنس (اولین اجرا)</h3>
                    <ol><li>مرورگر را باز کنید و آدرس سامانه را وارد کنید (مثلاً: <code>http://localhost/ncp</code>).</li><li>با صفحه "سامانه قفل شده است" مواجه خواهید شد (چون فایل لایسنس هنوز وجود ندارد).</li><li>در سیستم خودتان فایل <code>generate_license.php</code> را اجرا کنید تا یک کد طولانی تولید شود.</li><li>آن کد را کپی کرده و در کادر صفحه قفل شده در سیستم پارکینگ وارد کنید و دکمه "فعال‌سازی" را بزنید.</li><li>اگر کد صحیح باشد، صفحه رفرش شده و داشبورد نمایش داده می‌شود.</li></ol>
                </div>
            </div>
            <div class="pdf-section">
                <h2>📙 راهنمای کاربری (مخصوص اپراتور پارکینگ)</h2>
                <div class="pdf-note">با سلام، به سامانه مدیریت پارکینگ خوش آمدید. این راهنما به شما کمک می‌کند تا به سرعت با بخش‌های مختلف سیستم کار کنید.</div>
                <div class="section-operator">
                    <h3>۱. داشبورد (صفحه وضعیت)</h3>
                    <p>با کلیک روی دکمه "داشبورد" در بالای صفحه، نمایی کلی از وضعیت پارکینگ را می‌بینید:</p>
                    <ul><li><strong>مراجعین امروز:</strong> کل خودروهایی که از صبح وارد شده‌اند.</li><li><strong>خودروهای حاضر:</strong> خودروهایی که هنوز در پارکینگ هستند (کلیدی‌ترین عدد برای شما).</li><li><strong>درآمد امروز:</strong> جمع مبالغی که دریافت کرده‌اید.</li><li><strong>هشدارها:</strong> تعداد خودروهایی که وضعیت پرداختشان نامشخص است.</li></ul>
                </div>
                <div class="section-operator">
                    <h3>۲. ثبت ورود خودرو (پذیرش)</h3>
                    <ol><li><strong>پلاک را وارد کنید:</strong> ابتدا پلاک را تایپ کنید.</li><li><strong>ویژگی هوشمند:</strong> اگر خودرو قبلاً آمده باشد، نام و شماره تماس و مدل ماشین خودکار پر می‌شود.</li><li><strong>تغییر اطلاعات:</strong> اگر راننده عوض شده بود، می‌توانید اطلاعات پر شده را دستی تغییر دهید.</li><li><strong>نام و موبایل:</strong> اگر مشتری جدید است، نام و شماره را وارد کنید.</li><li><strong>نوع سرویس:</strong> اگر "پارک توسط راننده" (Valet) را انتخاب کنید، کادر "شماره کارت" ظاهر می‌شود. شماره کارت فیزیکی که به راننده می‌دهید را وارد کنید. سیستم از تکراری بودن کارت جلوگیری می‌کند. اگر سرویس‌های دیگر (مثل سالن 2E) را انتخاب کنید، نیازی به شماره کارت نیست.</li><li><strong>ساعت ورود:</strong> به صورت خودکار روی زمان فعلی تنظیم است.</li><li><strong>دکمه "ثبت / بروزرسانی"</strong> را بزنید. خودرو به لیست پایین اضافه می‌شود.</li></ol>
                </div>
                <div class="section-operator">
                    <h3>۳. ثبت خروج و تسویه حساب</h3>
                    <ol><li>در "لیست مراجعین" (پایین صفحه)، خودرو را پیدا کنید. (می‌توانید از کادر جستجو استفاده کنید).</li><li>روی دکمه ویرایش (آیکون مداد آبی ✏️) کلیک کنید. اطلاعات به فرم بالا منتقل می‌شود.</li><li>مبلغ دریافتی و شیوه پرداخت (کارتخوان/نقد) را مشخص کنید.</li><li>روی دکمه "ثبت خروج" (آیکون سبز خروج در جدول) یا دکمه بروزرسانی کلیک کنید.</li></ol>
                    <div class="pdf-note"><strong>نکته:</strong> با زدن دکمه خروج، ساعت خروج ثبت شده و شماره کارت Valet آزاد می‌شود تا بتوانید به نفر بعدی بدهید.</div>
                </div>
                <div class="section-operator">
                    <h3>۴. جستجو و گزارش‌گیری</h3>
                    <ul><li><strong>جستجوی سریع:</strong> در صفحه اصلی، کادر "جستجو در همه فیلدها" وجود دارد. با تایپ قسمتی از نام یا پلاک، لیست فیلتر می‌شود.</li><li><strong>گزارش اکسل:</strong> روی دکمه سبز رنگ "خروجی اکسل" کلیک کنید. بازه زمانی (مثلاً از اول هفته تا امروز) را انتخاب کنید تا فایل گزارش دانلود شود.</li><li><strong>فیلترهای پیشرفته:</strong> می‌توانید لیست را بر اساس "فقط خودروهای حاضر"، "وضعیت پرداختی" یا "نوع سرویس" فیلتر کنید.</li></ul>
                </div>
                <div class="section-operator">
                    <h3>۵. دفترچه تلفن</h3>
                    <p>در منوی بالا، دکمه بنفش "شماره تلفن‌ها" وجود دارد. اینجا می‌توانید شماره‌های داخلی بیمارستان، بخش‌ها و شماره‌های ضروری را ذخیره کنید تا همیشه دم دستتان باشد. قابلیت جستجو در این بخش هم وجود دارد.</p>
                </div>
                <div class="pdf-warning">
                    <h3>⚠️ نکات مهم برای اپراتور:</h3>
                    <ul><li><strong>اخطار شماره کارت:</strong> اگر سیستم پیغام داد "شماره کارت تکراری است"، یعنی این کارت قبلاً برای ماشین دیگری ثبت شده و هنوز خروج نخورده است. حتماً بررسی کنید.</li><li><strong>رفرش صفحه:</strong> سیستم بدون نیاز به رفرش کار می‌کند.</li></ul>
                    <p style="text-align: center; margin-top: 15px; font-weight: bold;">موفق باشید!</p>
                </div>
            </div>
        </div>
    `;

    function closePdfModal() {
        const modal = document.getElementById('pdfModal');
        if (!modal) return;
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    function loadPdfContent() {
        const content = document.getElementById('pdfContent');
        if (!content) return;

        setTimeout(function () {
            content.innerHTML = pdfContentMarkup;
        }, 300);
    }

    function openPdfModal() {
        const modal = document.getElementById('pdfModal');
        if (!modal) return;
        modal.style.display = 'block';
        document.body.style.overflow = 'hidden';
        loadPdfContent();
    }

    function printPdfContent() {
        const content = document.getElementById('pdfContent');
        if (!content) return;

        const printContent = content.innerHTML;
        const originalContent = document.body.innerHTML;
        document.body.innerHTML = `
            <!DOCTYPE html>
            <html lang="fa" dir="rtl">
            <head><meta charset="UTF-8"><title>راهنمای سیستم پارکینگ VIP - چاپ</title>
            <style>
                body { font-family: 'B Nazanin', Tahoma, sans-serif; line-height: 1.8; padding: 20px; color: #333; }
                h1, h2, h3 { color: #2c3e50; }
                h1 { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; }
                h2 { border-bottom: 1px solid #ddd; padding-bottom: 5px; margin-top: 30px; }
                h3 { color: #007bff; margin-top: 20px; }
                .pdf-note { background: #fff3cd; padding: 15px; border: 1px solid #ffeaa7; border-radius: 5px; margin: 15px 0; }
                .pdf-warning { background: #f8d7da; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 15px 0; }
                .section-technical { background: #e8f4fd; padding: 15px; margin: 15px 0; border-right: 3px solid #007bff; }
                .section-operator { background: #f0f7f0; padding: 15px; margin: 15px 0; border-right: 3px solid #28a745; }
                .pdf-code { background: #f8f9fa; border: 1px solid #ddd; padding: 10px; font-family: monospace; direction: ltr; text-align: center; margin: 10px 0; }
                ul, ol { padding-right: 25px; }
                li { margin-bottom: 8px; }
                @media print { .no-print { display: none; } body { font-size: 12pt; } }
            </style>
            </head>
            <body>
            <h1>راهنمای سیستم پارکینگ VIP بیمارستان نیکان</h1>
            <p style="text-align:center">تاریخ چاپ: ${new Date().toLocaleDateString('fa-IR')}</p>
            ${printContent}
            <div class="no-print" style="margin-top:50px; text-align:center">
                <button onclick="window.print()" style="padding:10px 20px;background:#007bff;color:white;border:none;border-radius:5px;margin-left:10px">چاپ</button>
                <button onclick="window.close()" style="padding:10px 20px;background:#6c757d;color:white;border:none;border-radius:5px">بستن</button>
            </div>
            </body>
            </html>
        `;
        window.print();
        document.body.innerHTML = originalContent;
        location.reload();
    }

    function initHelpPage() {
        const openButton = document.getElementById('openPdfModalBtn');
        const modal = document.getElementById('pdfModal');
        if (!openButton || !modal || openButton.dataset.initialized === 'true') {
            return;
        }

        openButton.dataset.initialized = 'true';
        window.openPdfModal = openPdfModal;
        window.closePdfModal = closePdfModal;
        window.printPdfContent = printPdfContent;

        openButton.addEventListener('click', openPdfModal);

        document.querySelectorAll('.help-tab').forEach(function (tab) {
            if (tab.dataset.initialized === 'true') {
                return;
            }
            tab.dataset.initialized = 'true';
            tab.addEventListener('click', function () {
                document.querySelectorAll('.help-tab').forEach(function (item) {
                    item.classList.remove('active');
                });
                document.querySelectorAll('.tab-content').forEach(function (content) {
                    content.classList.remove('active');
                });
                tab.classList.add('active');
                const panel = document.getElementById(tab.getAttribute('data-tab'));
                if (panel) {
                    panel.classList.add('active');
                }
            });
        });

        document.querySelectorAll('.faq-question').forEach(function (question) {
            if (question.dataset.initialized === 'true') {
                return;
            }
            question.dataset.initialized = 'true';
            question.addEventListener('click', function () {
                const answer = question.nextElementSibling;
                const icon = question.querySelector('i');
                if (!answer || !icon) return;

                if (answer.style.display === 'block') {
                    answer.style.display = 'none';
                    icon.className = 'fas fa-chevron-down';
                } else {
                    answer.style.display = 'block';
                    icon.className = 'fas fa-chevron-up';
                }
            });
        });

        if (!window.__ncpHelpEscapeHandler) {
            window.__ncpHelpEscapeHandler = function (event) {
                if (event.key === 'Escape') {
                    closePdfModal();
                }
            };
            document.addEventListener('keydown', window.__ncpHelpEscapeHandler);
        }

        if (!window.__ncpHelpWindowClickHandler) {
            window.__ncpHelpWindowClickHandler = function (event) {
                const currentModal = document.getElementById('pdfModal');
                if (currentModal && event.target === currentModal) {
                    closePdfModal();
                }
            };
            window.addEventListener('click', window.__ncpHelpWindowClickHandler);
        }
    }

    window.initHelpPage = initHelpPage;
    document.addEventListener('DOMContentLoaded', initHelpPage);
})();
