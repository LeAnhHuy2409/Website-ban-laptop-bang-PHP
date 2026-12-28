<?php
// Nếu truy cập trực tiếp /user/ hoặc /user/index.php thì chuyển về cổng gốc để giữ đúng đường dẫn tương đối (CSS, images, admin)
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    $qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    header('Location: ../index.php' . $qs);
    exit;
}

ob_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/function.php';
start_user_session();

$module = $_GET['mod'] ?? 'home';
$act = $_GET['act'] ?? '';

if ($module === 'ai') {
    include __DIR__ . '/modules/ai/chat.php';
    ob_end_flush();
    exit;
}

$isFullLayout = in_array($module, ['cart', 'customer'], true) || ($module === 'product' && $act === 'detail');

include __DIR__ . '/layouts/header.php';

if ($module === 'home') {
    include __DIR__ . '/modules/home/hero.php';
}

echo '<div class="layout-grid' . ($isFullLayout ? ' layout-full' : '') . '">';
if (!$isFullLayout) {
    include __DIR__ . '/layouts/sidebar.php';
}

echo '<section class="content-area">';
render_flash();

switch ($module) {
    case 'news':
        include __DIR__ . '/modules/news/news.php';
        break;
    case 'about':
        include __DIR__ . '/modules/about/about.php';
        break;
    case 'product':
        include __DIR__ . '/modules/product/product.php';
        break;
    case 'contact':
        include __DIR__ . '/modules/contact/contact.php';
        break;
    case 'search':
        include __DIR__ . '/modules/search/search.php';
        break;
    case 'cart':
        include __DIR__ . '/modules/cart/cart.php';
        break;
    case 'customer':
        include __DIR__ . '/modules/customer/customer.php';
        break;
    default:
        include __DIR__ . '/modules/home/home.php';
        break;
}

echo '</section>';

include __DIR__ . '/layouts/footer.php';
ob_end_flush();
?>