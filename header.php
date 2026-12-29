<?php if (!defined('ACCESS_CHECK')) { die('Direct access not allowed'); } ?>
<script src="js/theme.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/theme.js') : time(); ?>"></script>
<script>window.NCP_CSRF_TOKEN = <?php echo json_encode(csrf_token(), JSON_UNESCAPED_UNICODE); ?>;</script>
<script src="js/htmx.js" defer></script>
<script src="js/mujs.js" defer></script>
<script src="js/ncp-app.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/ncp-app.js') : time(); ?>" defer></script>
<script src="js/alpine.js" defer></script>
<script src="js/notyf.min.js" defer></script>
<script src="js/chart.umd.min.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/chart.umd.min.js') : time(); ?>" defer></script>
<script src="js/utils.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/utils.js') : time(); ?>" defer></script>
<script src="js/plate-utils.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/plate-utils.js') : time(); ?>" defer></script>
<script src="js/menu.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/menu.js') : time(); ?>" defer></script>
<script src="js/jalali-date-picker.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/jalali-date-picker.js') : time(); ?>" defer></script>
<script src="js/visitor-row.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/visitor-row.js') : time(); ?>" defer></script>
<script src="js/card-history.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/card-history.js') : time(); ?>" defer></script>
<script src="js/script.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/script.js') : time(); ?>" defer></script>
<script src="js/phone_numbers.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/phone_numbers.js') : time(); ?>" defer></script>
<script src="js/search.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/search.js') : time(); ?>" defer></script>
<script src="js/dashboard-charts.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/dashboard-charts.js') : time(); ?>" defer></script>
<script src="js/help.js?v=<?php echo function_exists('get_auto_version') ? get_auto_version('js/help.js') : time(); ?>" defer></script>
<div class="user-menu" x-data="ncpUserMenu()" @keydown.escape.window="close()">
    <span class="user-menu-greeting">خوش آمدید <span class="user-menu-name"><?php echo htmlspecialchars($_SESSION['username']); ?></span></span>
    <button class="dropbtn" type="button" @click.stop="toggle()" :aria-expanded="open.toString()" aria-label="باز کردن منو"><i class="fas fa-bars"></i></button>
    <div class="dropdown-content" :class="{ 'show': open }" @click.outside="close()" x-cloak>
        <a href="index.php" data-ncp-nav><i class="fas fa-home"></i> صفحه اصلی</a>
        <a href="dashboard.php" data-ncp-nav><i class="fas fa-chart-bar"></i> داشبورد</a>
        <a href="phone_numbers.php" data-ncp-nav><i class="fas fa-phone-volume"></i> شماره تلفن‌ها</a>
        <a href="search_page.php" data-ncp-nav><i class="fa-solid fa-book-reader"></i> کاوش در اطلاعات</a>
        <a href="https://www.bahesab.ir/time/calendar" target="_blank"><i class="fas fa-calendar-alt"></i> تقویم و رویدادها</a>
        <a href="help.php" data-ncp-nav><i class="fa-solid fa-lightbulb"></i> راهنما</a>

        <div class="dropdown-divider"></div>

        <div class="dropdown-group" x-data="ncpSettingsMenu()" @click.outside="close()" @user-menu-closed.window="close()">
            <button type="button" class="dropdown-group-toggle" @click.stop="toggle()" :aria-expanded="open.toString()" aria-controls="settings-submenu">
                <span><i class="fas fa-gear"></i> تنظیمات</span>
                <i class="fas fa-chevron-down dropdown-caret" :class="{ 'is-open': open }"></i>
            </button>
            <div class="dropdown-submenu" id="settings-submenu" :class="{ 'show': open }" x-cloak>
                <a href="change_username.php" data-ncp-nav><i class="fas fa-user-edit"></i> تغییر نام کاربری</a>
                <a href="change_password.php" data-ncp-nav><i class="fas fa-key"></i> تغییر رمز عبور</a>
                <?php if ($_SESSION['role'] === 'admin') { ?>
                    <a href="manage_users.php" data-ncp-nav><i class="fas fa-users-cog"></i> مدیریت کاربران</a>
                    <a href="add_user.php" data-ncp-nav><i class="fas fa-user-plus"></i> افزودن کاربر</a>
                <?php } ?>
                <div class="theme-picker" role="group" aria-label="انتخاب تم ظاهری">
                    <span class="theme-picker-label"><i class="fas fa-palette"></i> تم ظاهری</span>
                    <div class="theme-options">
                        <button type="button" class="theme-option" data-theme-option="spring" aria-pressed="false">
                            <span class="theme-swatch theme-swatch-spring" aria-hidden="true"></span>
                            <span class="theme-name">بهاره</span>
                        </button>
                        <button type="button" class="theme-option" data-theme-option="summer" aria-pressed="false">
                            <span class="theme-swatch theme-swatch-summer" aria-hidden="true"></span>
                            <span class="theme-name">تابستانه</span>
                        </button>
                        <button type="button" class="theme-option" data-theme-option="autumn" aria-pressed="false">
                            <span class="theme-swatch theme-swatch-autumn" aria-hidden="true"></span>
                            <span class="theme-name">پاییزه</span>
                        </button>
                        <button type="button" class="theme-option" data-theme-option="winter" aria-pressed="false">
                            <span class="theme-swatch theme-swatch-winter" aria-hidden="true"></span>
                            <span class="theme-name">زمستانه</span>
                        </button>
                    </div>
                    <button type="button" class="theme-reset" data-theme-option="default" aria-pressed="false">
                        <i class="fas fa-rotate-left"></i> تم پیش‌فرض
                    </button>
                </div>
                <a href="logout.php" class="dropdown-danger"><i class="fas fa-sign-out-alt"></i> خروج</a>
            </div>
        </div>
    </div>
</div>

<header>
<div class="logo-badge" role="img" aria-label="لوگوی سامانه">
    <span class="logo-halo" aria-hidden="true"></span>
    <span class="logo-shine" aria-hidden="true"></span>
    <img src="img/logo.webp" alt="" class="header-logo" height="45">
</div>
<div class="analog-clock-container" id="neon-clock-container"></div>

    <h1 class="wavy-bezier"><?php echo htmlspecialchars($pageTitle ?? 'سامانه ثبت اطلاعات مراجعینVIP پارکینگ بیمارستان نیکان'); ?></h1>

    <div class="header-controls">
        <div class="header-left-panel">
            <span id="current-time"></span>
            <span id="current-date-jalali"></span>
        </div>
    </div>

    <style>
    .header-logo {
        position: absolute;
        top: 1px;
        left: 2px;
        height: 100px;
        width: auto;
        max-width: 100px;
        z-index: 101;
        object-fit: contain;
        border-radius: 6px;
    }

    #neon-clock-container {
        width: 160px;
        height: 160px;
        position: absolute;
        left: 20px;
        bottom: 10px;
        overflow: hidden;
        z-index: 100;
        border-radius: 50%;
        filter: drop-shadow(0 0 14px #00eeff88) drop-shadow(0 0 4px #ff44ff66);
    }
    #neon-clock-container canvas {
        width: 100% !important;
        height: 100% !important;
        display: block;
    }
    </style>

    <script>
    (function() {
        var SIZE = 160;
        var clockContainer = document.getElementById('neon-clock-container');
        var clockCanvas = document.createElement('canvas');
        clockCanvas.width = SIZE; clockCanvas.height = SIZE;
        clockContainer.appendChild(clockCanvas);
        var cCtx = clockCanvas.getContext('2d');

        var bgImg = new Image();
        bgImg.src = 'img/clockbg.webp';
        var tehranFmt = new Intl.DateTimeFormat('en-US', {
            timeZone: 'Asia/Tehran', hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
        });

        function getTehranTime() {
            var fmt = tehranFmt.formatToParts(new Date());
            return {
                h: parseInt(fmt.find(function(p){ return p.type === 'hour'; }).value),
                m: parseInt(fmt.find(function(p){ return p.type === 'minute'; }).value),
                s: parseInt(fmt.find(function(p){ return p.type === 'second'; }).value)
            };
        }

        function renderClock() {
            var t = getTehranTime();
            var cx = SIZE / 2, cy = SIZE / 2, R = SIZE / 2 - 8;
            cCtx.clearRect(0, 0, SIZE, SIZE);

            var discGrad = cCtx.createRadialGradient(cx, cy, 0, cx, cy, R);
            discGrad.addColorStop(0, '#0d1526');
            discGrad.addColorStop(0.85, '#070d1e');
            discGrad.addColorStop(1, '#050a14');
            cCtx.beginPath();
            cCtx.arc(cx, cy, R, 0, Math.PI * 2);
            cCtx.fillStyle = discGrad;
            cCtx.fill();

            cCtx.strokeStyle = 'rgba(0, 255, 255, 0.8)';
            cCtx.lineWidth = 3;
            cCtx.shadowColor = '#00ffff';
            cCtx.shadowBlur = 12;
            cCtx.beginPath();
            cCtx.arc(cx, cy, R - 2, 0, Math.PI * 2);
            cCtx.stroke();
            cCtx.shadowBlur = 0;

            cCtx.strokeStyle = 'rgba(238, 255, 29, 0.15)';
            cCtx.lineWidth = 1.5;
            cCtx.beginPath();
            cCtx.arc(cx, cy, R * 0.75, 0, Math.PI * 2);
            cCtx.stroke();

            for (var i = 0; i < 60; i++) {
                var angle = (i / 60) * Math.PI * 2 - Math.PI / 2;
                var isHour = i % 5 === 0;
                var isQuarter = i % 15 === 0;
                var innerR = R * (isQuarter ? 0.78 : isHour ? 0.82 : 0.86);
                var outerR = R * 0.92;
                cCtx.beginPath();
                cCtx.moveTo(cx + Math.cos(angle) * innerR, cy + Math.sin(angle) * innerR);
                cCtx.lineTo(cx + Math.cos(angle) * outerR, cy + Math.sin(angle) * outerR);
                cCtx.lineWidth = isQuarter ? 3.5 : isHour ? 2 : 0.8;
                cCtx.strokeStyle = isQuarter ? '#ffcc55' : isHour ? '#88ddff' : '#f837ff';
                if (!isHour) { cCtx.shadowColor = '#40ffe5'; cCtx.shadowBlur = 4; }
                cCtx.stroke();
                cCtx.shadowBlur = 0;
            }

            cCtx.font = 'bold 14px "B Nazanin", sans-serif';
            cCtx.fillStyle = 'rgba(136, 221, 255, 0.7)';
            cCtx.textAlign = 'center';
            cCtx.textBaseline = 'middle';
            var nums = [{ n: '\u06F1\u06F2', a: -Math.PI/2 }, { n: '\u06F3', a: 0 }, { n: '\u06F6', a: Math.PI/2 }, { n: '\u06F9', a: Math.PI }];
            nums.forEach(function(item) {
                cCtx.fillText(item.n, cx + Math.cos(item.a) * R * 0.66, cy + Math.sin(item.a) * R * 0.66);
            });

            if (bgImg.complete && bgImg.naturalWidth > 0) {
                var imgW = R * 0.65;
                var imgH = imgW * (bgImg.naturalHeight / bgImg.naturalWidth);
                cCtx.drawImage(bgImg, cx - imgW / 2, cy - R * 0.3 - imgH / 2, imgW, imgH);
            }

            var hAngle = ((t.h % 12 + t.m / 60) / 12) * Math.PI * 2 - Math.PI / 2;
            drawHand(cCtx, cx, cy, hAngle, R * 0.42, 4, '#88aaff', '#2255bb');
            var mAngle = ((t.m + t.s / 60) / 60) * Math.PI * 2 - Math.PI / 2;
            drawHand(cCtx, cx, cy, mAngle, R * 0.62, 2.5, '#aaddff', '#33aadd');
            var sAngle = (t.s / 60) * Math.PI * 2 - Math.PI / 2;
            drawSecondHand(cCtx, cx, cy, sAngle, R * 0.7, R * 0.18);

            cCtx.beginPath();
            cCtx.arc(cx, cy, 5, 0, Math.PI * 2);
            cCtx.fillStyle = '#ffcc44';
            cCtx.shadowColor = '#ffaa00';
            cCtx.shadowBlur = 8;
            cCtx.fill();
            cCtx.shadowBlur = 0;
        }

        function drawHand(ctx, cx, cy, angle, len, width, color, glow) {
            ctx.save();
            ctx.translate(cx, cy);
            ctx.rotate(angle);
            ctx.beginPath();
            ctx.moveTo(0, -width / 2);
            ctx.lineTo(len, -width / 4);
            ctx.lineTo(len, width / 4);
            ctx.lineTo(0, width / 2);
            ctx.closePath();
            ctx.fillStyle = color;
            ctx.shadowColor = glow;
            ctx.shadowBlur = 6;
            ctx.fill();
            ctx.shadowBlur = 0;
            ctx.restore();
        }

        function drawSecondHand(ctx, cx, cy, angle, fwdLen, backLen) {
            ctx.save();
            ctx.translate(cx, cy);
            ctx.rotate(angle);
            ctx.beginPath();
            ctx.moveTo(0, -1.5); ctx.lineTo(fwdLen, -0.5);
            ctx.lineTo(fwdLen, 0.5); ctx.lineTo(0, 1.5);
            ctx.closePath();
            ctx.fillStyle = '#ff3333';
            ctx.shadowColor = '#ff1100';
            ctx.shadowBlur = 8;
            ctx.fill();
            ctx.beginPath();
            ctx.moveTo(0, -1.5); ctx.lineTo(-backLen, -1);
            ctx.lineTo(-backLen, 1); ctx.lineTo(0, 1.5);
            ctx.closePath();
            ctx.fillStyle = '#ff6600';
            ctx.shadowColor = '#ff4400';
            ctx.shadowBlur = 5;
            ctx.fill();
            ctx.shadowBlur = 0;
            ctx.restore();
        }

        new ResizeObserver(function() {
            var s = Math.min(clockContainer.clientWidth, clockContainer.clientHeight);
            clockCanvas.width = s; clockCanvas.height = s;
        }).observe(clockContainer);

        renderClock();
        setInterval(renderClock, 1000);
    })();
    </script>
</header>
