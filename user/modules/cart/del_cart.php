<?php
$custId = get_logged_in_customer_id($conn);
if ($custId <= 0) {
    set_flash('warning', 'Vui lòng đăng nhập để truy cập giỏ hàng.');
    redirect_to('index.php?mod=customer&act=login');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id === 0 && ($_GET['all'] ?? '') === '1') {
    remove_from_customer_cart($conn, $custId, 0, true);
    set_flash('info', 'Đã xóa toàn bộ giỏ hàng.');
} elseif ($id > 0 && remove_from_customer_cart($conn, $custId, $id, false)) {
    set_flash('info', 'Đã xóa sản phẩm khỏi giỏ hàng.');
}
redirect_to('index.php?mod=cart');
?>
