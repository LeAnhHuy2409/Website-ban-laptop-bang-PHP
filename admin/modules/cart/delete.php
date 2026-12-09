<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    mysqli_begin_transaction($conn);
    try {
        $d1 = mysqli_prepare($conn, "DELETE FROM tbl_order_detail WHERE id_order = ?");
        mysqli_stmt_bind_param($d1, 'i', $id);
        if (!mysqli_stmt_execute($d1)) {
            throw new Exception('Không thể xóa chi tiết đơn hàng.');
        }
        mysqli_stmt_close($d1);

        $d2 = mysqli_prepare($conn, "DELETE FROM tbl_order WHERE id = ?");
        mysqli_stmt_bind_param($d2, 'i', $id);
        if (!mysqli_stmt_execute($d2)) {
            throw new Exception('Không thể xóa đơn hàng.');
        }
        $deleted = mysqli_stmt_affected_rows($d2);
        mysqli_stmt_close($d2);

        mysqli_commit($conn);
        if ($deleted > 0) {
            set_flash('info', 'Đã xóa đơn hàng.');
        } else {
            set_flash('danger', 'Không tìm thấy đơn hàng để xóa.');
        }
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        set_flash('danger', $ex->getMessage());
    }
}
header('Location: index.php?mod=cart');
exit;
?>
