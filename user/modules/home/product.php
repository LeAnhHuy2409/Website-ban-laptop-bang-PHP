<?php
$featuredRes = mysqli_query($conn, "SELECT * FROM tbl_product WHERE featured = 1 ORDER BY id DESC LIMIT 6");
$latestRes = mysqli_query($conn, "SELECT * FROM tbl_product ORDER BY id DESC LIMIT 6");
$totalAllCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tbl_product"))['cnt'] ?? 0);
?>
<div class="catalog-section">
    <div class="catalog-header">
        <div>
            <h1 class="catalog-title">Tất cả laptop</h1>
            <p class="catalog-sub"><?php echo $totalAllCount; ?> sản phẩm chính hãng &middot; Nổi bật</p>
        </div>
        <div class="catalog-controls">
            <button type="button" id="mobileFilterBtn" class="pill-control mobile-filter-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 5H3"/><path d="M12 19H3"/><path d="M14 3v4"/><path d="M16 17v4"/><path d="M21 12h-9"/><path d="M21 19h-5"/><path d="M21 5h-7"/><path d="M8 10v4"/><path d="M8 12H3"/></svg>
                Bộ lọc
            </button>
            <a href="index.php?mod=product" class="pill-control">
                Xem tất cả
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
        </div>
    </div>

    <div class="product-grid">
        <?php if ($featuredRes && mysqli_num_rows($featuredRes) > 0): ?>
            <?php while ($rows = mysqli_fetch_assoc($featuredRes)): ?>
                <?php include dirname(__DIR__) . '/product/_card.php'; ?>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="color:var(--muted);">Chưa có sản phẩm nổi bật.</p>
        <?php endif; ?>
    </div>
</div>

<div class="catalog-section">
    <div class="catalog-header">
        <div>
            <h2 class="catalog-title" style="font-size:22px;">Laptop mới nhất</h2>
            <p class="catalog-sub">Cập nhật cấu hình thế hệ mới</p>
        </div>
        <div class="catalog-controls">
            <a href="index.php?mod=product" class="pill-control">
                Tất cả laptop
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
        </div>
    </div>

    <div class="product-grid">
        <?php if ($latestRes && mysqli_num_rows($latestRes) > 0): ?>
            <?php while ($rows = mysqli_fetch_assoc($latestRes)): ?>
                <?php include dirname(__DIR__) . '/product/_card.php'; ?>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="color:var(--muted);">Chưa có sản phẩm nào.</p>
        <?php endif; ?>
    </div>
</div>