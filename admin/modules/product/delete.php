<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
    $stmt = mysqli_prepare($conn, "DELETE FROM tbl_product WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
        set_flash('info', 'Đã xóa sản phẩm Laptop.');
    } else {
        set_flash('danger', 'Không thể xóa sản phẩm hoặc sản phẩm không tồn tại.');
    }
    mysqli_stmt_close($stmt);
}
header('Location: index.php?mod=product');
exit;
?>
