<?php
define('ACCESS_CHECK', true);
require_once 'config.php';
require_login();
require_once 'jdf.php';
require_once 'version.php';

$pageTitle = 'تغییر رمز عبور';

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_request();
    $current_password = trim($_POST['current_password'] ?? '');
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'همه فیلدها اجباری هستند.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'رمز جدید و تکرار آن مطابقت ندارند.';
    } elseif (strlen($new_password) < 6) {
        $error = 'رمز جدید باید حداقل ۶ کاراکتر باشد.';
    } else {
        $stmt = $conn->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            if (password_verify($current_password, $row['password_hash'])) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $update_stmt->bind_param("si", $new_hash, $user_id);
                if ($update_stmt->execute()) {
                    $success = 'رمز عبور با موفقیت تغییر یافت.';
                } else {
                    $error = 'خطا در ذخیره رمز جدید: ' . $update_stmt->error;
                }
                $update_stmt->close();
            } else {
                $error = 'رمز فعلی اشتباه است.';
            }
        } else {
            $error = 'کاربر یافت نشد.';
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
    <title>تغییر رمز عبور</title>
    <link rel="icon" type="image/webp" href="img/favicon.webp">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=1">
    <link rel="manifest" href="site.webmanifest?v=2">
    <link rel="stylesheet" href="css/style.css?v=<?php echo get_auto_version('css/style.css'); ?>">
    <link rel="stylesheet" href="font/css/all.css">
    <link rel="stylesheet" href="css/notyf.min.css">
    <style>
        .auth-container {
            max-width: 450px;
            margin: 30px auto;
            padding: 30px;
            background: rgba(15, 20, 50, 0.85);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #e0e0e0;
        }
        .auth-container h2 {
            color: #ffffff;
            text-align: center;
            margin-bottom: 25px;
        }
        .auth-container input {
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
        .auth-container input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }
        .auth-container input:focus {
            outline: none;
            border-color: rgba(255, 255, 255, 0.4);
            box-shadow: 0 0 10px rgba(100, 150, 255, 0.3);
        }
        .auth-container button {
            width: 100%;
            padding: 12px;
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
        .auth-container button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 70, 229, 0.4);
        }
        .error { color: #ff6b6b; margin-bottom: 15px; font-weight: bold; text-align: center; }
        .success { color: #4ade80; margin-bottom: 15px; font-weight: bold; text-align: center; }
        .auth-link {
            text-align: center;
            margin-top: 20px;
        }
        .auth-link a {
            color: #7c8aff;
            text-decoration: none;
            transition: color 0.3s;
        }
        .auth-link a:hover {
            color: #a0adff;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main>
        <div class="auth-container">
            <h2><i class="fas fa-key"></i> تغییر رمز عبور</h2>
            <?php if ($error) echo "<p class='error'>$error</p>"; ?>
            <?php if ($success) echo "<p class='success'>$success</p>"; ?>
            <form method="post">
                <?php echo csrf_input(); ?>
                <input type="password" name="current_password" placeholder="رمز فعلی" required>
                <input type="password" name="new_password" placeholder="رمز جدید" required>
                <input type="password" name="confirm_password" placeholder="تکرار رمز جدید" required>
                <button type="submit"><i class="fas fa-save"></i> تغییر رمز</button>
            </form>
            <div class="auth-link">
                <a href="index.php"><i class="fas fa-home"></i> بازگشت به صفحه اصلی</a>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</div>
</body>
</html>
