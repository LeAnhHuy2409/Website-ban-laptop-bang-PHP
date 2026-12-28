<?php
// Partial render 1 thẻ sản phẩm laptop ($rows) theo giao diện LaptopStore Prototype
$photo = !empty($rows['photo']) ? $rows['photo'] : 'images/sanpham/dell-inspiron-15-3530.svg';
$price = (float)$rows['price'];
$oldPrice = (float)($rows['old_price'] ?? 0);
$discountPct = ($oldPrice > $price && $oldPrice > 0) ? round((1 - ($price / $oldPrice)) * 100) : 0;
$stock = (int)($rows['stock'] ?? 0);
$isFeatured = !empty($rows['featured']);

$specParts = array_filter([
    $rows['cpu'] ?? '',
    $rows['ram'] ?? '',
    $rows['gpu'] ?? '',
    $rows['storage'] ?? '',
]);
$specsLine = !empty($specParts) ? implode(' · ', $specParts) : 'Cấu hình chính hãng';
?>
<article class="product-card">
    <a href="index.php?mod=product&act=detail&id=<?php echo (int)$rows['id']; ?>" class="product-thumb-wrap">
        <img src="<?php echo e($photo); ?>" alt="<?php echo e($rows['name']); ?>" />
        <?php if ($isFeatured): ?>
            <span class="product-tag-pill">Nổi bật</span>
        <?php elseif ($discountPct > 0): ?>
            <span class="product-tag-pill">Giảm <?php echo $discountPct; ?>%</span>
        <?php endif; ?>
    </a>

    <div class="product-card-body">
        <div class="product-meta-top">
            <span class="product-brand"><?php echo e($rows['brand'] ?: 'Laptop'); ?></span>
            <?php if ($stock <= 0): ?>
                <span class="stock-dot out">Hết hàng</span>
            <?php elseif ($stock <= 5): ?>
                <span class="stock-dot low">Chỉ còn <?php echo $stock; ?> máy</span>
            <?php else: ?>
                <span class="stock-dot">Còn hàng</span>
            <?php endif; ?>
        </div>

        <h3 class="product-name">
            <a href="index.php?mod=product&act=detail&id=<?php echo (int)$rows['id']; ?>" title="<?php echo e($rows['name']); ?>">
                <?php echo e($rows['name']); ?>
            </a>
        </h3>

        <p class="product-specs-line"><?php echo e($specsLine); ?></p>

        <div class="product-card-footer">
            <div class="product-price-col">
                <?php if ($oldPrice > $price): ?>
                    <p class="price-sub">
                        <s><?php echo format_price($oldPrice); ?></s>
                        <span class="pct-off">&minus;<?php echo $discountPct; ?>%</span>
                    </p>
                <?php else: ?>
                    <p class="price-sub">Giá niêm yết</p>
                <?php endif; ?>
                <p class="price-now"><?php echo format_price($price); ?></p>
            </div>

            <?php if ($stock > 0): ?>
                <a href="index.php?mod=cart&act=add_cart&id=<?php echo (int)$rows['id']; ?>" class="add-cart-circle" aria-label="Thêm vào giỏ hàng" title="Thêm vào giỏ hàng">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 10a4 4 0 0 1-8 0"/><path d="M3.103 6.034h17.794"/><path d="M3.4 5.467a2 2 0 0 0-.4 1.2V20a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6.667a2 2 0 0 0-.4-1.2l-2-2.667A2 2 0 0 0 17 2H7a2 2 0 0 0-1.6.8z"/></svg>
                </a>
            <?php else: ?>
                <span class="add-cart-circle disabled" aria-label="Hết hàng" title="Hết hàng">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </span>
            <?php endif; ?>
        </div>
    </div>
</article>