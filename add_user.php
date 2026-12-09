<?php
define('ACCESS_CHECK', true);
require_once 'config.php';
require_admin();
require_once 'jdf.php';
require_once 'version.php';

$pageTitle = 'افزودن کاربر جدید';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_request();
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? 'user');

    if (empty($username) || empty($password)) {
        $error = 'نام کاربری و رمز عبور اجباری هستند.';
    } elseif (strlen($username) < 3 || strlen($password) < 6) {
        $error = 'نام کاربری حداقل ۳ کاراکتر و رمز حداقل ۶ کاراکتر باشد.';
    } elseif (!in_array($role, ['user', 'admin'], true)) {
        $error = 'نقش انتخاب شده معتبر نیست.';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = 'نام کاربری تکراری است.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert_stmt = $conn->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("sss", $username, $hash, $role);
            if ($insert_stmt->execute()) {
                $success = 'کاربر جدید با موفقیت ساخته شد.';
            } else {
                $error = 'خطا در ذخیره کاربر: ' . $insert_stmt->error;
            }
            $insert_stmt->close();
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
    <title>افزودن کاربر جدید</title>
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
        .auth-container input,
        .auth-container select {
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
        .auth-container input:focus,
        .auth-container select:focus {
            outline: none;
            border-color: rgba(255, 255, 255, 0.4);
            box-shadow: 0 0 10px rgba(100, 150, 255, 0.3);
        }
        .auth-container select option {
            background: #1a1a3e;
            color: #ffffff;
        }
        .auth-container button {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #28a745, #20c997);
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
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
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
            <h2><i class="fas fa-user-plus"></i> افزودن کاربر جدید</h2>
            <?php if ($error) echo "<p class='error'>$error</p>"; ?>
            <?php if ($success) echo "<p class='success'>$success</p>"; ?>
            <form method="post">
                <?php echo csrf_input(); ?>
                <input type="text" name="username" placeholder="نام کاربری" required>
                <input type="password" name="password" placeholder="رمز عبور" required>
                <select name="role">
                    <option value="user">کاربر عادی</option>
                    <option value="admin">ادمین</option>
                </select>
                <button type="submit"><i class="fas fa-user-plus"></i> افزودن کاربر</button>
            </form>
            <div class="auth-link">
                <a href="manage_users.php"><i class="fas fa-users"></i> بازگشت به مدیریت کاربران</a>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
