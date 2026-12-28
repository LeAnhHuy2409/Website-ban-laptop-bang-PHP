<?php
if (!require_permission($conn, 'member')) return;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0 && $id !== (int)$_SESSION['admin_id']) {
    $stmt = mysqli_prepare($conn, "UPDATE tbl_admin SET status = IF(status = 1, 0, 1) WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
        set_flash('success', 'Đã cập nhật trạng thái tài khoản quản trị.');
    } else {
        set_flash('danger', 'Không thể cập nhật trạng thái tài khoản.');
    }
    mysqli_stmt_close($stmt);
} else {
    set_flash('danger', 'Không thể khóa chính tài khoản đang đăng nhập.');
}
header('Location: index.php?mod=member&act=list');
exit;
?>