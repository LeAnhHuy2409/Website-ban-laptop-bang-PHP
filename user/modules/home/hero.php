<?php
$slidesRes = mysqli_query($conn, "SELECT * FROM tbl_slides ORDER BY id ASC");
$slides = [];
if ($slidesRes) {
    while ($s = mysqli_fetch_assoc($slidesRes)) {
        $slides[] = $s;
    }
}
?>
<?php if (!empty($slides)): ?>
<section class="hero-slider">
    <?php foreach ($slides as $idx => $s): ?>
        <div class="slide-item <?php echo $idx === 0 ? 'active' : ''; ?>">
            <img src="<?php echo e($s['photo']); ?>" alt="<?php echo e($s['title']); ?>" class="slide-bg" />
            <div class="slide-overlay"></div>
            <div class="slide-inner">
                <p class="slide-eyebrow">Ưu đãi tháng <?php echo date('n'); ?></p>
                <h2><?php echo e($s['title']); ?></h2>
                <?php if (!empty($s['sumary'])): ?>
                    <p class="slide-desc"><?php echo e($s['sumary']); ?></p>
                <?php endif; ?>
                <a href="<?php echo e($s['link'] ?: 'index.php?mod=product'); ?>" class="slide-cta">
                    Xem ưu đãi
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (count($slides) > 1): ?>
        <button type="button" class="slide-nav-btn slide-prev" aria-label="Slide trước">&lsaquo;</button>
        <button type="button" class="slide-nav-btn slide-next" aria-label="Slide tiếp">&rsaquo;</button>
        <div class="slide-dots">
            <?php foreach ($slides as $idx => $s): ?>
                <button type="button" class="slide-dot <?php echo $idx === 0 ? 'active' : ''; ?>" aria-label="Slide <?php echo $idx + 1; ?>"></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<ul class="trust-grid">
    <li class="trust-card">
        <span class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg>
        </span>
        <div><strong>Giao nhanh 2 giờ</strong><span>Nội thành HCM &amp; Hà Nội</span></div>
    </li>
    <li class="trust-card">
        <span class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
        </span>
        <div><strong>Bảo hành 24 tháng</strong><span>Chính hãng toàn quốc</span></div>
    </li>
    <li class="trust-card">
        <span class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
        </span>
        <div><strong>Trả góp 0%</strong><span>Duyệt hồ sơ 15 phút</span></div>
    </li>
    <li class="trust-card">
        <span class="trust-icon">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
        </span>
        <div><strong>Đổi trả 30 ngày</strong><span>Lỗi là đổi máy mới</span></div>
    </li>
</ul>
