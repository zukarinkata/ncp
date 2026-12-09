<?php
define('ACCESS_CHECK', true);
require_once 'config.php';
require_admin();
require_once 'jdf.php';
require_once 'version.php';

$pageTitle = 'مدیریت کاربران';

$error = '';
$success = '';
$temporaryPassword = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_request();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password']) && is_numeric($_POST['reset_password'])) {
    $resetId = (int) $_POST['reset_password'];
    $temporaryPassword = bin2hex(random_bytes(5));
    $passwordHash = password_hash($temporaryPassword, PASSWORD_DEFAULT);
    $stmt = $conn->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $stmt->bind_param('si', $passwordHash, $resetId);
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $success = 'رمز موقت جدید ساخته شد. آن را فقط یک بار به کاربر بدهید.';
    } else {
        $temporaryPassword = '';
        $error = 'کاربر برای بازنشانی رمز یافت نشد.';
    }
    $stmt->close();
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete']) && is_numeric($_POST['delete'])) {
    $delete_id = (int)$_POST['delete'];
    if ($delete_id === $_SESSION['user_id']) {
        $error = 'نمی‌توانید خودتان را حذف کنید.';
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        if ($stmt->execute()) {
            $success = 'کاربر حذف شد.';
        } else {
            $error = 'خطا در حذف: ' . $stmt->error;
        }
        $stmt->close();
    }
}

$stmt = $conn->prepare("SELECT id, username, role FROM users ORDER BY id");
$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=1200">
    <title>مدیریت کاربران</title>
    <link rel="icon" type="image/webp" href="img/favicon.webp">
    <link rel="apple-touch-icon" sizes="180x180" href="apple-touch-icon.png?v=1">
    <link rel="manifest" href="site.webmanifest?v=2">
    <link rel="stylesheet" href="css/style.css?v=<?php echo get_auto_version('css/style.css'); ?>">
    <link rel="stylesheet" href="font/css/all.css">
    <link rel="stylesheet" href="css/notyf.min.css">
    <style>
        .admin-container {
            max-width: 800px;
            margin: 30px auto;
            padding: 30px;
            background: rgba(15, 20, 50, 0.85);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #e0e0e0;
        }
        .admin-container h2 {
            color: #ffffff;
            text-align: center;
            margin-bottom: 25px;
        }
        .admin-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 25px;
        }
        .admin-actions a {
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s ease;
        }
        .admin-actions .btn-add {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }
        .admin-actions .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.4);
        }
        .admin-actions .btn-back {
            background: rgba(255, 255, 255, 0.1);
            color: #e0e0e0;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        .admin-actions .btn-back:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            min-width: auto;
            color: #e0e0e0;
        }
        .admin-table th {
            background: rgba(79, 70, 229, 0.6) !important;
            color: #ffffff !important;
            padding: 12px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
        }
        .admin-table td {
            padding: 10px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            background: rgba(255, 255, 255, 0.05) !important;
            color: #e0e0e0 !important;
        }
        .admin-table tbody tr:nth-child(even) td {
            background: rgba(255, 255, 255, 0.03) !important;
        }
        .admin-table tbody tr:nth-child(odd) td {
            background: rgba(255, 255, 255, 0.07) !important;
        }
        .admin-table tbody tr:hover td {
            background: rgba(255, 255, 255, 0.12) !important;
        }
        .delete-link {
            color: #ff6b6b;
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s;
        }
        .delete-link:hover {
            color: #ff4444;
        }
        .self-label {
            color: #7c8aff;
            font-style: italic;
        }
        .error { color: #ff6b6b; margin-bottom: 15px; font-weight: bold; text-align: center; }
        .success { color: #4ade80; margin-bottom: 15px; font-weight: bold; text-align: center; }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main>
        <div class="admin-container">
            <h2><i class="fas fa-users-cog"></i> مدیریت کاربران</h2>
            <?php if ($error) echo "<p class='error'>$error</p>"; ?>
            <?php if ($success) echo "<p class='success'>$success</p>"; ?>
            <?php if ($temporaryPassword): ?><p class="success">رمز موقت: <span dir="ltr"><?php echo h($temporaryPassword); ?></span></p><?php endif; ?>

            <div class="admin-actions">
                <a href="add_user.php" class="btn-add"><i class="fas fa-user-plus"></i> افزودن کاربر جدید</a>
                <a href="index.php" class="btn-back"><i class="fas fa-home"></i> بازگشت به صفحه اصلی</a>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>نام کاربری</th>
                        <th>نقش</th>
                        <th>عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($user['id']); ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['role']); ?></td>
                        <td>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <form method="post" onsubmit="return confirm('آیا مطمئن هستید؟')" style="display:inline;">
                                    <?php echo csrf_input(); ?>
                                    <input type="hidden" name="delete" value="<?php echo h((string) $user['id']); ?>">
                                    <button type="submit" class="delete-link" style="background:none;border:none;padding:0;cursor:pointer;"><i class="fas fa-trash"></i> حذف</button>
                                </form>
                                <form method="post" onsubmit="return confirm('رمز موقت جدید ساخته شود؟')" style="display:inline;margin-right:10px;">
                                    <?php echo csrf_input(); ?>
                                    <input type="hidden" name="reset_password" value="<?php echo h((string) $user['id']); ?>">
                                    <button type="submit" class="delete-link" style="background:none;border:none;padding:0;cursor:pointer;color:#f6c344;"><i class="fas fa-key"></i> رمز موقت</button>
                                </form>
                            <?php else: ?>
                                <span class="self-label">(خودتان)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
