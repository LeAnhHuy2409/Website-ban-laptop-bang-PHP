<?php
if (!require_permission($conn, 'member')) return;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0 && $id !== (int)$_SESSION['admin_id']) {
    $stmt = mysqli_prepare($conn, "DELETE FROM tbl_admin WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
        set_flash('info', 'Đã xóa tài khoản quản trị.');
    } else {
        set_flash('danger', 'Không thể xóa tài khoản quản trị hoặc tài khoản không tồn tại.');
    }
    mysqli_stmt_close($stmt);
} else {
    set_flash('danger', 'Không thể tự xóa tài khoản đang đăng nhập.');
}
header('Location: index.php?mod=member&act=list');
exit;
?>
