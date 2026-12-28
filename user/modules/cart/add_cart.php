<?php
$custId = get_logged_in_customer_id($conn);
if ($custId <= 0) {
    set_flash('warning', 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng.');
    redirect_to('index.php?mod=customer&act=login');
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
$qty = isset($_POST['qty']) ? max(1, (int)$_POST['qty']) : 1;
$buyNow = !empty($_POST['buy_now']);

if ($id > 0) {
    $res = add_to_customer_cart($conn, $custId, $id, $qty);
    if (!empty($res['ok'])) {
        set_flash('success', 'Đã thêm "' . $res['name'] . '" vào giỏ hàng.');
    } else {
        set_flash('danger', 'Sản phẩm không tồn tại hoặc đã hết hàng.');
    }
}

if ($buyNow) {
    redirect_to('index.php?mod=cart&act=checkout');
} else {
    redirect_to('index.php?mod=cart');
}
?>
