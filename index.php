<?php
ob_start();
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/function.php';
start_user_session();

$module = $_GET['mod'] ?? 'home';
$act = $_GET['act'] ?? '';
$isFullLayout = in_array($module, ['cart', 'customer'], true) || ($module === 'product' && $act === 'detail');

include __DIR__ . '/modules/header/header.php';

if ($module === 'home') {
    include __DIR__ . '/modules/home/hero.php';
}

echo '<div class="layout-grid' . ($isFullLayout ? ' layout-full' : '') . '">';
if (!$isFullLayout) {
    include __DIR__ . '/modules/left/left.php';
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

include __DIR__ . '/modules/right/right.php';
include __DIR__ . '/modules/footer/footer.php';
ob_end_flush();
?>