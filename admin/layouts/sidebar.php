<?php
$curMod = $_GET['mod'] ?? 'home';
$canBusiness = has_permission($conn, 'product') || has_permission($conn, 'category') || has_permission($conn, 'cart') || has_permission($conn, 'customer');
$canContent = has_permission($conn, 'news') || has_permission($conn, 'slides') || has_permission($conn, 'about') || has_permission($conn, 'contact');
$pendingOrderBadge = has_permission($conn, 'cart')
    ? (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_order WHERE status = 0"))['c'] ?? 0)
    : 0;
$unreadContactBadge = has_permission($conn, 'contact')
    ? (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_contact WHERE status = 0"))['c'] ?? 0)
    : 0;
$adminDisplayName = $_SESSION['admin_name'] ?? ($_SESSION['admin_user'] ?? 'Admin');
$adminRoleName = $_SESSION['admin_group_name'] ?? 'Quản trị viên';
?>
<aside class="admin-sidebar" id="adminSidebar">
    <a href="index.php" class="admin-brand">
        <span>laptop<em>store</em></span>
        <span class="admin-brand-tag">Admin</span>
    </a>

    <nav class="admin-nav-groups">
        <div>
            <p class="admin-nav-heading">Tổng quan</p>
            <ul class="admin-nav-list">
                <li>
                    <a href="index.php" class="<?php echo $curMod === 'home' ? 'active' : ''; ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
                        <span class="admin-nav-label">Tổng quan</span>
                    </a>
                </li>
            </ul>
        </div>

        <?php if ($canBusiness): ?>
        <div>
            <p class="admin-nav-heading">Kinh doanh</p>
            <ul class="admin-nav-list">
                <?php if (has_permission($conn, 'product')): ?>
                    <li>
                        <a href="index.php?mod=product" class="<?php echo $curMod === 'product' ? 'active' : ''; ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 5a2 2 0 0 1 2 2v8.526a2 2 0 0 0 .212.897l1.068 2.127a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45l1.068-2.127A2 2 0 0 0 4 15.526V7a2 2 0 0 1 2-2z"/><path d="M20.054 15.987H3.946"/></svg>
                            <span class="admin-nav-label">Laptop</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (has_permission($conn, 'category')): ?>
                    <li>
                        <a href="index.php?mod=category" class="<?php echo $curMod === 'category' ? 'active' : ''; ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 10a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1h-2.5a1 1 0 0 1-.8-.4l-.9-1.2A1 1 0 0 0 15 3h-2a1 1 0 0 0-1 1v5a1 1 0 0 0 1 1Z"/><path d="M20 21a1 1 0 0 0 1-1v-3a1 1 0 0 0-1-1h-2.9a1 1 0 0 1-.88-.55l-.42-.85a1 1 0 0 0-.92-.6H13a1 1 0 0 0-1 1v5a1 1 0 0 0 1 1Z"/><path d="M3 5a2 2 0 0 0 2 2h3"/><path d="M3 3v13a2 2 0 0 0 2 2h3"/></svg>
                            <span class="admin-nav-label">Danh mục</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (has_permission($conn, 'cart')): ?>
                    <li>
                        <a href="index.php?mod=cart" class="<?php echo $curMod === 'cart' ? 'active' : ''; ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 21.73a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73z"/><path d="M12 22V12"/><polyline points="3.29 7 12 12 20.71 7"/><path d="m7.5 4.27 9 5.15"/></svg>
                            <span class="admin-nav-label">Đơn hàng</span>
                            <?php if ($pendingOrderBadge > 0): ?>
                                <span class="admin-nav-badge"><?php echo $pendingOrderBadge; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (has_permission($conn, 'customer')): ?>
                    <li>
                        <a href="index.php?mod=customer" class="<?php echo $curMod === 'customer' ? 'active' : ''; ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><path d="M16 3.128a4 4 0 0 1 0 7.744"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><circle cx="9" cy="7" r="4"/></svg>
                            <span class="admin-nav-label">Khách hàng</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if ($canContent): ?>
        <div>
            <p class="admin-nav-heading">Nội dung</p>
            <ul class="admin-nav-list">
                <?php if (has_permission($conn, 'news')): ?>
                    <li>
                        <a href="index.php?mod=news" class="<?php echo $curMod === 'news' ? 'active' : ''; ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18h-5"/><path d="M18 14h-8"/><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-4 0v-9a2 2 0 0 1 2-2h2"/><rect width="8" height="4" x="10" y="6" rx="1"/></svg>
                            <span class="admin-nav-label">Tin tức</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (has_permission($conn, 'slides')): ?>
                    <li>
                        <a href="index.php?mod=slides" class="<?php echo $curMod === 'slides' ? 'active' : ''; ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                            <span class="admin-nav-label">Slide banner</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (has_permission($conn, 'about')): ?>
                    <li>
                        <a href="index.php?mod=about" class="<?php echo $curMod === 'about' ? 'active' : ''; ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
                            <span class="admin-nav-label">Giới thiệu</span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if (has_permission($conn, 'contact')): ?>
                    <li>
                        <a href="index.php?mod=contact" class="<?php echo $curMod === 'contact' ? 'active' : ''; ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m22 7-8.991 5.727a2 2 0 0 1-2.009 0L2 7"/><rect x="2" y="4" width="20" height="16" rx="2"/></svg>
                            <span class="admin-nav-label">Liên hệ</span>
                            <?php if ($unreadContactBadge > 0): ?>
                                <span class="admin-nav-badge"><?php echo $unreadContactBadge; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div>
            <p class="admin-nav-heading">Hệ thống</p>
            <ul class="admin-nav-list">
                <?php if (has_permission($conn, 'member')): ?>
                    <li>
                        <a href="index.php?mod=member&act=list" class="<?php echo $curMod === 'member' ? 'active' : ''; ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            <span class="admin-nav-label">Tài khoản quản trị</span>
                        </a>
                    </li>
                <?php else: ?>
                    <li>
                        <a href="index.php?mod=member&act=password" class="<?php echo $curMod === 'member' ? 'active' : ''; ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            <span class="admin-nav-label">Đổi mật khẩu</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <div class="admin-sidebar-footer">
        <div class="admin-avatar">QT</div>
        <div class="admin-user-meta">
            <p class="admin-user-name"><?php echo e($adminDisplayName); ?></p>
            <p class="admin-user-role"><?php echo e($adminRoleName); ?></p>
        </div>
        <a href="index.php?mod=member&act=logout" class="admin-logout-icon" aria-label="Đăng xuất" title="Đăng xuất">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/></svg>
        </a>
    </div>
</aside>
