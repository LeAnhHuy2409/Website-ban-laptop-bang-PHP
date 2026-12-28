<?php
$a = $_GET['act'] ?? 'view_cart';
$custId = get_logged_in_customer_id($conn);

if ($custId <= 0) {
    if (!empty($_POST['ajax'])) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'ok' => false,
            'requireLogin' => true,
            'message' => 'Vui lòng đăng nhập để sử dụng giỏ hàng.',
            'redirect' => 'index.php?mod=customer&act=login',
        ]);
        exit;
    }

    if ($a === 'add_cart') {
        set_flash('warning', 'Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng.');
    } else {
        set_flash('warning', 'Vui lòng đăng nhập để truy cập giỏ hàng.');
    }
    redirect_to('index.php?mod=customer&act=login');
}

switch ($a) {
    case 'add_cart':
        include __DIR__ . '/add_cart.php';
        break;
    case 'del_cart':
        include __DIR__ . '/del_cart.php';
        break;
    case 'checkout':
        include __DIR__ . '/checkout.php';
        break;
    default:
        include __DIR__ . '/view_cart.php';
        break;
}
?>
