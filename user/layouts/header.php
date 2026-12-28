<?php
$currentMod = $_GET['mod'] ?? 'home';
$currentAct = $_GET['act'] ?? '';
$currentGroup = isset($_GET['group']) ? (int)$_GET['group'] : 0;
$cartCount = get_cart_count($conn);
$searchKeyword = trim($_GET['q'] ?? ($_POST['name'] ?? ''));
$storeContact = get_store_contact_info($conn);

$breadcrumbTitle = 'Tất cả laptop';
if ($currentMod === 'product') {
    if ($currentAct === 'detail') {
        $breadcrumbTitle = 'Chi tiết sản phẩm';
    } elseif ($currentGroup > 0) {
        $gStmt = mysqli_prepare($conn, "SELECT name FROM tbl_group_product WHERE id = ?");
        mysqli_stmt_bind_param($gStmt, 'i', $currentGroup);
        mysqli_stmt_execute($gStmt);
        $gRow = mysqli_fetch_assoc(mysqli_stmt_get_result($gStmt));
        mysqli_stmt_close($gStmt);
        $breadcrumbTitle = $gRow['name'] ?? 'Danh mục laptop';
    }
} elseif ($currentMod === 'news') {
    $breadcrumbTitle = 'Tin tức';
} elseif ($currentMod === 'about') {
    $breadcrumbTitle = 'Giới thiệu';
} elseif ($currentMod === 'contact') {
    $breadcrumbTitle = 'Liên hệ';
} elseif ($currentMod === 'cart') {
    $breadcrumbTitle = 'Giỏ hàng';
} elseif ($currentMod === 'search') {
    $breadcrumbTitle = 'Tìm kiếm';
} elseif ($currentMod === 'customer') {
    $breadcrumbTitle = 'Tài khoản';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>LaptopStore - Hệ thống bán lẻ Laptop chính hãng</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="user/assets/style.css?v=<?php echo filemtime(dirname(__DIR__) . '/assets/style.css'); ?>" type="text/css" />
</head>
<body>
<div class="topbar">
    <div class="container topbar-inner">
        <div class="topbar-left">
            <span class="topbar-pill">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                Hotline <strong><?php echo e($storeContact['sales_hotline']); ?></strong>
            </span>
            <span class="topbar-sub">&middot; Trả góp 0% &middot; Bảo hành chính hãng 24 tháng</span>
        </div>
        <div class="topbar-links">
            <?php if (!empty($_SESSION['customer_id'])): ?>
                <a href="index.php?mod=customer&act=profile">Xin chào, <strong><?php echo e($_SESSION['customer_name'] ?? $_SESSION['customer_email']); ?></strong></a>
                <a href="index.php?mod=customer&act=logout">Đăng xuất</a>
            <?php else: ?>
                <a href="index.php?mod=customer&act=login">Đăng nhập</a>
                <a href="index.php?mod=customer&act=register">Đăng ký</a>
            <?php endif; ?>
            <?php if (can_show_admin_switch($conn)): ?>
                <a href="admin/index.php" class="topbar-admin-link">Quản trị</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<header class="site-header">
    <div class="container">
        <div class="header-main">
            <a href="index.php" class="brand-logo">
                <span class="logo-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 5a2 2 0 0 1 2 2v8.526a2 2 0 0 0 .212.897l1.068 2.127a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45l1.068-2.127A2 2 0 0 0 4 15.526V7a2 2 0 0 1 2-2z"/><path d="M20.054 15.987H3.946"/></svg>
                </span>
                <span class="brand-name">laptop<em>store</em></span>
            </a>

            <form class="search-box" action="index.php" method="GET">
                <input type="hidden" name="mod" value="search" />
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" name="q" value="<?php echo e($searchKeyword); ?>" placeholder="Tìm theo tên, hãng, CPU, RTX 4060…" />
                <button type="submit">Tìm</button>
            </form>

            <div class="header-actions">
                <?php if (!empty($_SESSION['customer_id'])): ?>
                    <a href="index.php?mod=customer&act=profile" class="header-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>Tài khoản</span>
                    </a>
                <?php else: ?>
                    <a href="index.php?mod=customer&act=login" class="header-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>Tài khoản</span>
                    </a>
                <?php endif; ?>
                <a href="index.php?mod=cart" class="header-btn cart-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 10a4 4 0 0 1-8 0"/><path d="M3.103 6.034h17.794"/><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"/></svg>
                    Giỏ hàng <span class="cart-badge"><?php echo $cartCount; ?></span>
                </a>
            </div>
        </div>

        <nav class="main-nav">
            <ul class="nav-list">
                <li><a href="index.php" class="<?php echo $currentMod === 'home' ? 'active' : ''; ?>">Trang chủ</a></li>
                <li><a href="index.php?mod=product" class="<?php echo ($currentMod === 'product' && $currentGroup === 0) ? 'active' : ''; ?>">Tất cả laptop</a></li>
                <li><a href="index.php?mod=product&group=10" class="<?php echo $currentGroup === 10 ? 'active' : ''; ?>">Gaming</a></li>
                <li><a href="index.php?mod=product&group=11" class="<?php echo $currentGroup === 11 ? 'active' : ''; ?>">Văn phòng – Học tập</a></li>
                <li><a href="index.php?mod=product&group=12" class="<?php echo $currentGroup === 12 ? 'active' : ''; ?>">Đồ hoạ – Kỹ thuật</a></li>
                <li><a href="index.php?mod=product&group=13" class="<?php echo $currentGroup === 13 ? 'active' : ''; ?>">Mỏng nhẹ – Cao cấp</a></li>
                <li><a href="index.php?mod=news" class="<?php echo $currentMod === 'news' ? 'active' : ''; ?>">Tin tức</a></li>
                <li><a href="index.php?mod=about" class="<?php echo $currentMod === 'about' ? 'active' : ''; ?>">Giới thiệu</a></li>
                <li><a href="index.php?mod=contact" class="<?php echo $currentMod === 'contact' ? 'active' : ''; ?>">Liên hệ</a></li>
            </ul>
        </nav>
    </div>
</header>

<main class="main-wrapper">
    <div class="container">
        <nav class="page-breadcrumb" aria-label="Breadcrumb">
            <a href="index.php">Trang chủ</a>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m9 18 6-6-6-6"/></svg>
            <span class="current"><?php echo e($breadcrumbTitle); ?></span>
        </nav>
