<?php
ensure_customer_columns($conn);

$act = $_GET['act'] ?? 'profile';
switch ($act) {
    case 'login':
        include __DIR__ . '/login.php';
        break;
    case 'register':
        include __DIR__ . '/register.php';
        break;
    case 'logout':
        include __DIR__ . '/logout.php';
        break;
    case 'order_detail':
        include __DIR__ . '/order_detail.php';
        break;
    default:
        include __DIR__ . '/profile.php';
        break;
}
?>
