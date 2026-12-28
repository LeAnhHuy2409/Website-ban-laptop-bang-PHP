<?php
ob_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/function.php';
start_admin_session();

$module = $_GET['mod'] ?? 'home';
$act = $_GET['act'] ?? '';

if (!empty($_GET['reauth'])) {
    clear_admin_auth();
    header('Location: index.php?mod=member&act=login');
    exit;
}

// Xử lý trang đăng nhập / xử lý đăng nhập độc lập trước khi render layout dashboard
if ($module === 'member' && in_array($act, ['login', 'xl_login', 'logout'], true)) {
    include __DIR__ . '/modules/member/member.php';
    ob_end_flush();
    exit;
}

chk_login();
if (!is_admin_session_active($conn)) {
    clear_admin_auth();
    header('Location: index.php?mod=member&act=login');
    exit;
}
$_SESSION['admin_portal_visited'] = true;

include __DIR__ . '/layouts/header.php';
include __DIR__ . '/layouts/sidebar.php';
include __DIR__ . '/layouts/topbar.php';

echo '<main class="admin-content">';
render_flash();

switch ($module) {
    case 'product':
        include __DIR__ . '/modules/product/product.php';
        break;
    case 'category':
        include __DIR__ . '/modules/category/category.php';
        break;
    case 'cart':
        include __DIR__ . '/modules/cart/cart.php';
        break;
    case 'customer':
        include __DIR__ . '/modules/customer/customer.php';
        break;
    case 'news':
        include __DIR__ . '/modules/news/news.php';
        break;
    case 'slides':
        include __DIR__ . '/modules/slides/slides.php';
        break;
    case 'about':
        include __DIR__ . '/modules/about/about.php';
        break;
    case 'contact':
        include __DIR__ . '/modules/contact/contact.php';
        break;
    case 'member':
        include __DIR__ . '/modules/member/member.php';
        break;
    default:
        include __DIR__ . '/modules/home/home.php';
        break;
}

echo '</main>';

include __DIR__ . '/layouts/footer.php';
ob_end_flush();
?>
