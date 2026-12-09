<?php
if (!empty($_SESSION['ok']) && (int)$_SESSION['ok'] === 1 && !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_user'])) {
    header('Location: index.php');
    exit;
}
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Đăng nhập Quản trị - LaptopStore</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?php echo filemtime(dirname(__DIR__, 2) . '/style.css'); ?>" type="text/css" />
</head>
<body>
<div class="login-page">
    <div class="login-box">
        <div class="login-brand">
            <span>laptop<em>store</em></span>
            <span class="login-brand-tag">Admin</span>
        </div>
        <h2>Đăng nhập quản trị</h2>
        <p class="sub">Nhập tài khoản và mật khẩu để truy cập hệ thống</p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form action="index.php?mod=member&act=xl_login" method="POST">
            <div class="form-group">
                <label>Tên đăng nhập</label>
                <input type="text" name="user" class="form-control" placeholder="Nhập username" required autofocus />
            </div>
            <div class="form-group">
                <label>Mật khẩu</label>
                <?php echo render_password_input('pass', 'Nhập mật khẩu'); ?>
            </div>
            <button type="submit" class="btn btn-dark" style="width:100%;height:42px;margin-top:4px;">Đăng nhập</button>
        </form>

        <div style="margin-top:16px;padding:10px 12px;background:var(--paper);border-radius:8px;font-size:12.5px;color:var(--muted);">
            Tài khoản mặc định: <code>admin</code> / Mật khẩu: <code>123456</code>
        </div>
        <div style="margin-top:14px;text-align:center;">
            <a href="../index.php" style="color:var(--accent);font-size:13.5px;font-weight:500;">&larr; Quay lại trang bán hàng</a>
        </div>
    </div>
</div>
<?php echo render_password_toggle_script(); ?>
</body>
</html>