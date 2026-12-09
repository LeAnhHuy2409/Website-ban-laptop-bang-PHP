<?php
include __DIR__ . '/menu.php';
$adminSearchQ = trim($_GET['q'] ?? '');
?>
<div class="admin-main">
    <header class="admin-topbar">
        <button type="button" class="admin-mobile-menu-btn" aria-label="Mở menu" onclick="document.getElementById('adminSidebar').classList.toggle('mobile-open')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>

        <form class="admin-search" action="index.php" method="GET">
            <input type="hidden" name="mod" value="product" />
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m21 21-4.34-4.34"/><circle cx="11" cy="11" r="8"/></svg>
            <input type="text" name="q" value="<?php echo e($adminSearchQ); ?>" placeholder="Tìm đơn, khách hàng, mã máy…" />
        </form>

        <div class="admin-topbar-actions">
            <a href="index.php?mod=cart" class="admin-bell-btn" aria-label="Thông báo đơn hàng" title="Đơn hàng chờ xử lý">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.268 21a2 2 0 0 0 3.464 0"/><path d="M3.262 15.326A1 1 0 0 0 4 17h16a1 1 0 0 0 .74-1.673C19.41 13.956 18 12.499 18 8A6 6 0 0 0 6 8c0 4.499-1.411 5.956-2.738 7.326"/></svg>
                <?php if (($pendingOrderBadge ?? 0) > 0): ?>
                    <span class="admin-bell-dot"></span>
                <?php endif; ?>
            </a>
            <a href="../index.php" class="admin-store-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                <span>Xem cửa hàng</span>
            </a>
        </div>
    </header>