<?php
define('ACCESS_CHECK', true);
require_once 'config.php';
require_admin();
require_once 'jdf.php';
require_once 'version.php';

$pageTitle = 'مدیریت کاربران';

$sql = "SELECT id, username, role FROM users";
$result = $conn->query($sql);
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
        .admin-table {
            width: 100%;
            border-collapse: collapse;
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
        .admin-link {
            display: inline-block;
            margin-top: 20px;
            color: #7c8aff;
            text-decoration: none;
            transition: color 0.3s;
        }
        .admin-link:hover {
            color: #a0adff;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main>
        <div class="admin-container">
            <h2><i class="fas fa-users-cog"></i> مدیریت کاربران</h2>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>نام کاربری</th>
                        <th>نقش</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['id']); ?></td>
                        <td><?php echo htmlspecialchars($row['username']); ?></td>
                        <td><?php echo htmlspecialchars($row['role']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <div style="text-align: center;">
                <a href="index.php" class="admin-link"><i class="fas fa-home"></i> بازگشت به صفحه اصلی</a>
                &nbsp;|&nbsp;
                <a href="manage_users.php" class="admin-link"><i class="fas fa-users-cog"></i> مدیریت پیشرفته</a>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
