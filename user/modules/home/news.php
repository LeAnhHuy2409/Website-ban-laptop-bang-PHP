<?php
$newsRes = mysqli_query($conn, "SELECT n.*, g.name AS group_name FROM tbl_news n LEFT JOIN tbl_group_news g ON n.id_group = g.id ORDER BY n.post_date DESC LIMIT 3");
?>
<div class="catalog-section">
    <div class="catalog-header">
        <div>
            <h2 class="catalog-title" style="font-size:22px;">Tin tức &amp; Tư vấn</h2>
            <p class="catalog-sub">Kinh nghiệm chọn mua và đánh giá laptop</p>
        </div>
        <div class="catalog-controls">
            <a href="index.php?mod=news" class="pill-control">
                Xem tất cả
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
            </a>
        </div>
    </div>

    <div class="news-grid">
        <?php if ($newsRes && mysqli_num_rows($newsRes) > 0): ?>
            <?php while ($n = mysqli_fetch_assoc($newsRes)): ?>
                <article class="news-card">
                    <a href="index.php?mod=news&act=detail&id=<?php echo (int)$n['id']; ?>">
                        <img src="<?php echo e($n['photo']); ?>" alt="<?php echo e($n['title']); ?>" />
                    </a>
                    <div class="news-card-body">
                        <?php if (!empty($n['group_name'])): ?>
                            <span class="badge badge-info" style="align-self:flex-start;margin-bottom:8px;"><?php echo e($n['group_name']); ?></span>
                        <?php endif; ?>
                        <h4>
                            <a href="index.php?mod=news&act=detail&id=<?php echo (int)$n['id']; ?>">
                                <?php echo e(truncateString($n['title'], 68, true)); ?>
                            </a>
                        </h4>
                        <p><?php echo e(truncateString($n['sumary'], 105, true)); ?></p>
                    </div>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="color:var(--muted);">Chưa có tin tức.</p>
        <?php endif; ?>
    </div>
</div>