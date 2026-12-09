<?php
if (!empty($_SESSION['customer_id'])) {
    redirect_to('index.php?mod=customer&act=profile');
}

$error = '';
$account = trim($_POST['account'] ?? ($_POST['email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = $_POST['password'] ?? '';
    if ($account === '' || $pass === '') {
        $error = 'Vui lòng nhập đầy đủ Email / Tên đăng nhập và mật khẩu.';
    } else {
        // 1. Kiểm tra tài khoản quản trị (tbl_user) trước để admin đăng nhập ở trang user vẫn vào được cả 2 trang
        $uStmt = mysqli_prepare(
            $conn,
            "SELECT u.*, g.name AS group_name FROM tbl_user u LEFT JOIN tbl_group_user g ON u.id_group_user = g.id WHERE LOWER(TRIM(u.username)) = LOWER(?) OR LOWER(TRIM(u.email)) = LOWER(?) ORDER BY (LOWER(TRIM(u.username)) = LOWER(?)) DESC, u.id ASC"
        );
        mysqli_stmt_bind_param($uStmt, 'sss', $account, $account, $account);
        mysqli_stmt_execute($uStmt);
        $uRes = mysqli_stmt_get_result($uStmt);

        $matchedAdmin = null;
        $foundAdminAccount = false;
        while ($uRes && ($row = mysqli_fetch_assoc($uRes))) {
            $foundAdminAccount = true;
            if (verify_password($pass, $row['password'])) {
                $matchedAdmin = $row;
                break;
            }
        }
        mysqli_stmt_close($uStmt);

        if ($matchedAdmin) {
            if (isset($matchedAdmin['status']) && (int)$matchedAdmin['status'] !== 1) {
                $error = 'Tài khoản này hiện đang bị khóa.';
            } else {
                if (password_needs_rehash($matchedAdmin['password'], PASSWORD_DEFAULT)) {
                    $newHash = hash_password($pass);
                    $upAdm = mysqli_prepare($conn, "UPDATE tbl_user SET password = ? WHERE id = ?");
                    mysqli_stmt_bind_param($upAdm, 'si', $newHash, $matchedAdmin['id']);
                    mysqli_stmt_execute($upAdm);
                    mysqli_stmt_close($upAdm);
                }
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }
                set_admin_session($matchedAdmin);
                sync_admin_to_customer($conn, $matchedAdmin, $pass);
                set_flash('success', 'Đăng nhập thành công!');
                redirect_to('index.php');
            }
        } else {
            // 2. Đăng nhập bằng tài khoản khách hàng thường (tbl_customer)
            $stmt = mysqli_prepare(
                $conn,
                "SELECT * FROM tbl_customer WHERE LOWER(TRIM(email)) = LOWER(?) OR (username IS NOT NULL AND username != '' AND LOWER(TRIM(username)) = LOWER(?)) LIMIT 1"
            );
            mysqli_stmt_bind_param($stmt, 'ss', $account, $account);
            mysqli_stmt_execute($stmt);
            $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if ($user && verify_password($pass, $user['password'])) {
                if ((int)$user['active'] !== 1) {
                    $error = 'Tài khoản của bạn hiện đang bị khóa. Vui lòng liên hệ quản trị viên.';
                } else {
                    if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                        $newHash = hash_password($pass);
                        $upStmt = mysqli_prepare($conn, "UPDATE tbl_customer SET password = ? WHERE id = ?");
                        mysqli_stmt_bind_param($upStmt, 'si', $newHash, $user['id']);
                        mysqli_stmt_execute($upStmt);
                        mysqli_stmt_close($upStmt);
                    }

                    clear_admin_auth();
                    $_SESSION['customer_id'] = (int)$user['id'];
                    $_SESSION['customer_email'] = $user['email'];
                    $_SESSION['customer_name'] = $user['fullname'] ?: ($user['username'] ?: $user['email']);
                    set_flash('success', 'Đăng nhập thành công!');
                    redirect_to('index.php');
                }
            } elseif ($user || $foundAdminAccount) {
                $error = 'Mật khẩu không chính xác.';
            } else {
                $error = 'Tài khoản hoặc mật khẩu không chính xác.';
            }
        }
    }
}
?>
<div class="panel" style="max-width:480px;margin:0 auto;">
    <div class="section-header">
        <h2 class="section-title">Đăng Nhập Khách Hàng</h2>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?php echo e($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php?mod=customer&act=login">
        <div class="form-group">
            <label>Email hoặc Tên đăng nhập</label>
            <input type="text" name="account" class="form-control" value="<?php echo e($account); ?>" placeholder="VD: khachhang1@gmail.com hoặc khachhang1" required autofocus />
        </div>
        <div class="form-group">
            <label>Mật khẩu</label>
            <?php echo render_password_input('password'); ?>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
    </form>

    <div style="margin-top:16px;text-align:center;font-size:13px;color:#64748b;">
        Chưa có tài khoản? <a href="index.php?mod=customer&act=register" style="color:#2563eb;font-weight:600;">Đăng ký ngay</a>
    </div>
    <div style="margin-top:10px;padding:10px;background:#f8fafc;border-radius:6px;font-size:12.5px;color:#475569;">
        Tài khoản mẫu: <code>khachhang1@gmail.com</code> (hoặc <code>khachhang1</code>) / Mật khẩu: <code>123456</code>
    </div>
</div>
