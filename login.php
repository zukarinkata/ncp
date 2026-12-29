<?php
require_once 'includes/app.php';
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_request();
    $username = trim($_POST['username'] ?? '');

    // محدودیت تلاش: اگر تعداد تلاش‌های ناموفق از سقف گذشته باشد، ورود مسدود است
    if ($username !== '') {
        $lockRemaining = login_lock_remaining($conn, $username);
        if ($lockRemaining > 0) {
            $minutes = (int) ceil($lockRemaining / 60);
            $error = 'تعداد تلاش‌های ناموفق زیاد است. لطفاً ' . $minutes . ' دقیقه دیگر دوباره تلاش کنید.';
            $loginBlocked = true;
        }
    }
    $password = trim($_POST['password'] ?? '');

    if (!empty($loginBlocked)) {
        // پیام قفل از قبل تنظیم شده است
    } elseif (empty($username) || empty($password)) {
        $error = 'نام کاربری و رمز عبور اجباری هستند.';
    } else {
        $stmt = $conn->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password_hash'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['role'] = $row['role'];
                $_SESSION['username'] = trim($row['username']);
                login_record_attempt($conn, $username, true);
                app_touch_activity(true);
                session_regenerate_id(true);
                header('Location: index.php');
                exit();
            } else {
                login_record_attempt($conn, $username, false);
                $error = 'رمز عبور اشتباه است.';
            }
        } else {
            login_record_attempt($conn, $username, false);
            $error = 'نام کاربری یافت نشد.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1200">
    <title>ورود به سامانه VIP پارکینگ</title>
    <link rel="icon" type="image/webp" href="img/favicon.webp">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=1">
    <link rel="manifest" href="site.webmanifest?v=2">
    <link rel="stylesheet" href="css/style.css?v=<?php echo @filemtime('css/style.css'); ?>">
    <link rel="stylesheet" href="font/css/all.css">
    <script src="js/theme.js?v=<?php echo @filemtime('js/theme.js'); ?>"></script>
    <style>
        body {
            font-family: 'B Nazanin', Tahoma, sans-serif;
            text-align: center;
            padding: 50px;
            background: #06060f url('img/favicon.webp') no-repeat center 30%;
            background-size: 400px;
            color: #e0e0e0;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }
        .login-clock-wrapper {
            margin-bottom: 20px;
        }
        .login-clock-wrapper canvas {
            display: inline-block;
        }
        h2 {
            color: #ffffff;
            font-size: 1.6em;
            margin-bottom: 20px;
        }
        .login-form {
            max-width: 380px;
            width: 100%;
            margin: auto;
            background: rgba(15, 20, 50, 0.9);
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }
        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            font-family: inherit;
            font-size: 1em;
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            box-sizing: border-box;
        }
        input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }
        input:focus {
            outline: none;
            border-color: rgba(255, 255, 255, 0.4);
            box-shadow: 0 0 10px rgba(100, 150, 255, 0.3);
        }
        button {
            padding: 12px;
            width: 100%;
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            border: none;
            cursor: pointer;
            border-radius: 8px;
            font-family: inherit;
            font-size: 1.1em;
            font-weight: bold;
            margin-top: 10px;
            transition: all 0.3s ease;
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 70, 229, 0.4);
        }
        .error {
            color: #ff6b6b;
            margin-bottom: 15px;
            font-weight: bold;
        }
        .login-links {
            margin-top: 20px;
        }
        .login-links a {
            color: #7c8aff;
            text-decoration: none;
            font-size: 0.95em;
            transition: color 0.3s;
        }
        .login-links a:hover {
            color: #a0adff;
        }
    </style>
</head>
<body class="login-page">
    <div class="login-clock-wrapper">
        <canvas id="loginClockCanvas" width="150" height="150"></canvas>
    </div>

    <h2><i class="fas fa-sign-in-alt"></i> ورود به سامانه VIP پارکینگ نیکان</h2>

    <?php if (isset($_GET['expired'])): ?><p class="error">نشست شما منقضی شده است. دوباره وارد شوید.</p><?php endif; ?>
    <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>

    <div class="login-form">
        <form method="post">
            <?php echo csrf_input(); ?>
            <input type="text" name="username" placeholder="نام کاربری" required>
            <input type="password" name="password" placeholder="رمز عبور" required>
            <button type="submit"><i class="fas fa-sign-in-alt"></i> ورود</button>
        </form>
    </div>

    <div class="login-links">
        <span><i class="fas fa-lock"></i> برای دریافت رمز جدید با مدیر سامانه تماس بگیرید.</span>
    </div>

    <script src="js/graphic.js"></script>
    <script src="js/clocky.js"></script>
    <script>
        (function() {
            var originalDraw = Tick.prototype.draw;
            Tick.prototype.draw = function(g, clock) {
                var fontSz = clock.getTextFontSize();
                if (!clock.tickTextFont) {
                    clock.tickTextFont = new Font(FontStyle.BOLD_ITALIC, fontSz, 'Gothic', CssSizeUnits.EM);
                }
                clock.tickTextFont.size = fontSz;
                g.setColor(this.color);
                var begin = this.getTickStartPoint(clock);
                var end = this.getTickEndPoint(clock);
                g.setStrokeWidth(this.thickness);
                g.drawLine(begin.x, begin.y, end.x, end.y);
                var tickVal = this.getTickValue();
                if (!tickVal) return;
                var center = clock.getCenter();
                var radius = clock.getInnerCircleDimension() / 2;
                var numDistance = radius - 18;
                var angle = this.angle;
                var x = center.x + numDistance * Math.cos(angle);
                var y = center.y - numDistance * Math.sin(angle);
                g.ctx.save();
                g.ctx.textAlign = "center";
                g.ctx.textBaseline = "middle";
                g.ctx.fillStyle = this.color;
                g.ctx.font = clock.tickTextFont.string();
                g.ctx.fillText(tickVal, x, y);
                g.ctx.restore();
            };
        })();

        document.addEventListener('DOMContentLoaded', function() {
            var clockOptions = {
                canvasId: 'loginClockCanvas',
                floating: false,
                outerCircleAsFractionOfFrameSize: 2,
                centerSpotWidth: 4,
                outerColor: 'transparent',
                middleColor: '#2d20ce',
                innerColor: '#1a1a40',
                tickColor: '#ffffff',
                secondsColor: '#e74c3c',
                minutesColor: '#ecf0f1',
                hoursColor: '#ecf0f1',
                showBaseText: false
            };
            var clock = new Clock(clockOptions);
            clock.run();
        });
    </script>
</body>
</html>
