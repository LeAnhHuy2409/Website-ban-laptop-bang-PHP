<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id === 0 && ($_GET['all'] ?? '') === '1') {
    unset($_SESSION['cart']);
    set_flash('info', 'Đã xóa toàn bộ giỏ hàng.');
} elseif ($id > 0 && isset($_SESSION['cart'][$id])) {
    unset($_SESSION['cart'][$id]);
    set_flash('info', 'Đã xóa sản phẩm khỏi giỏ hàng.');
}
redirect_to('index.php?mod=cart');
?>
