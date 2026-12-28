<?php
chk_login();
$aid = (int)$_SESSION['admin_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST['old_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $new2 = $_POST['new_password2'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT password FROM tbl_admin WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $aid);
    mysqli_stmt_execute($stmt);
    $cur = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$cur || !verify_password($old, $cur['password'])) {
        $error = 'Mật khẩu hiện tại không đúng.';
    } elseif (strlen($new) < 6 || $new !== $new2) {
        $error = 'Mật khẩu mới phải từ 6 ký tự và trùng khớp.';
    } else {
        $hash = hash_password($new);
        $uStmt = mysqli_prepare($conn, "UPDATE tbl_admin SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($uStmt, 'si', $hash, $aid);
        if (mysqli_stmt_execute($uStmt)) {
            mysqli_stmt_close($uStmt);
            set_flash('success', 'Đổi mật khẩu thành công.');
            header('Location: index.php');
            exit;
        }
        mysqli_stmt_close($uStmt);
        $error = 'Không thể cập nhật mật khẩu.';
    }
}
?>
<div class="admin-card" style="max-width:480px;">
    <div class="admin-card-header">
        <h2>Đổi mật khẩu cá nhân</h2>
    </div>
    <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo e($error); ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Mật khẩu hiện tại</label>
            <?php echo render_password_input('old_password', 'Nhập mật khẩu hiện tại'); ?>
        </div>
        <div class="form-group">
            <label>Mật khẩu mới (tối thiểu 6 ký tự)</label>
            <?php echo render_password_input('new_password', 'Tối thiểu 6 ký tự'); ?>
        </div>
        <div class="form-group">
            <label>Nhập lại mật khẩu mới</label>
            <?php echo render_password_input('new_password2', 'Nhập lại mật khẩu mới'); ?>
        </div>
        <button type="submit" class="btn btn-primary">Cập nhật mật khẩu</button>
    </form>
</div>