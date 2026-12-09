<?php
$a = $_GET['act'] ?? 'view_cart';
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
