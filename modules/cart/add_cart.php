<?php
$id = isset($_POST['id']) ? (int)$_POST['id'] : (isset($_GET['id']) ? (int)$_GET['id'] : 0);
$qty = isset($_POST['qty']) ? max(1, (int)$_POST['qty']) : 1;
$buyNow = !empty($_POST['buy_now']);

if ($id > 0) {
    $stmt = mysqli_prepare($conn, "SELECT id, name, stock FROM tbl_product WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $prod = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($prod && (int)$prod['stock'] > 0) {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $currentQty = (int)($_SESSION['cart'][$id] ?? 0);
        $newQty = min((int)$prod['stock'], $currentQty + $qty);
        $_SESSION['cart'][$id] = $newQty;
        set_flash('success', 'Đã thêm "' . $prod['name'] . '" vào giỏ hàng.');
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
