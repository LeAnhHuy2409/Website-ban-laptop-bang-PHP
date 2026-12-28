<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = mysqli_prepare($conn, "SELECT p.*, g.name AS group_name FROM tbl_product p LEFT JOIN tbl_group_product g ON p.id_group = g.id WHERE p.id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$product = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$product):
?>
    <div class="panel">
        <div class="alert alert-danger">Không tìm thấy sản phẩm này!</div>
        <a href="index.php?mod=product" class="btn btn-primary">Quay lại danh sách Laptop</a>
    </div>
<?php
    return;
endif;

$photo = !empty($product['photo']) ? $product['photo'] : 'images/sanpham/dell-inspiron-15-3530.svg';
$price = (float)$product['price'];
$oldPrice = (float)($product['old_price'] ?? 0);
$savings = ($oldPrice > $price) ? ($oldPrice - $price) : 0;
$discountPct = ($oldPrice > $price && $oldPrice > 0) ? round(($savings / $oldPrice) * 100) : 0;
$stock = (int)$product['stock'];
?>
<div class="panel">
    <div class="breadcrumb">
        <a href="index.php">Trang chủ</a> <span>/</span>
        <a href="index.php?mod=product">Laptop</a>
        <?php if (!empty($product['group_name'])): ?>
            <span>/</span> <a href="index.php?mod=product&group=<?php echo (int)$product['id_group']; ?>"><?php echo e($product['group_name']); ?></a>
        <?php endif; ?>
        <span>/</span> <strong style="color:#0f172a;"><?php echo e($product['name']); ?></strong>
    </div>

    <div class="detail-grid">
        <div>
            <div class="detail-photo">
                <img src="<?php echo e($photo); ?>" alt="<?php echo e($product['name']); ?>" />
            </div>
            <div class="detail-guarantees">
                <div class="guarantee-box">&#10004; Hàng chính hãng 100%</div>
                <div class="guarantee-box">&#8635; Đổi mới 15 ngày đầu</div>
                <div class="guarantee-box">&#9881; Cài phần mềm miễn phí</div>
                <div class="guarantee-box">&#9733; Hỗ trợ trả góp 0%</div>
            </div>
        </div>

        <div>
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
                <span class="badge badge-info"><?php echo e($product['brand']); ?></span>
                <?php if ($stock > 0): ?>
                    <span class="badge badge-success">Còn hàng (<?php echo $stock; ?> máy)</span>
                <?php else: ?>
                    <span class="badge badge-danger">Tạm hết hàng</span>
                <?php endif; ?>
                <span style="font-size:12px;color:#64748b;">Bảo hành: <strong><?php echo e($product['warranty'] ?: '12 tháng'); ?></strong></span>
            </div>

            <h1 style="font-size:23px;color:#0f172a;margin-bottom:14px;line-height:1.35;font-weight:800;"><?php echo e($product['name']); ?></h1>

            <div class="detail-price-card">
                <div style="display:flex;align-items:baseline;flex-wrap:wrap;gap:10px;">
                    <span style="font-size:26px;font-weight:800;color:#e11d48;font-variant-numeric:tabular-nums;"><?php echo format_price($price); ?></span>
                    <?php if ($oldPrice > $price): ?>
                        <span style="font-size:15px;color:#64748b;text-decoration:line-through;"><?php echo format_price($oldPrice); ?></span>
                        <span class="badge badge-danger">-<?php echo $discountPct; ?>% (Tiết kiệm <?php echo format_price($savings); ?>)</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="highlights-grid">
                <div class="highlight-chip">
                    <small>Vi xử lý (CPU)</small>
                    <strong><?php echo e($product['cpu'] ?: 'Đang cập nhật'); ?></strong>
                </div>
                <div class="highlight-chip">
                    <small>Bộ nhớ RAM</small>
                    <strong><?php echo e($product['ram'] ?: 'Đang cập nhật'); ?></strong>
                </div>
                <div class="highlight-chip">
                    <small>Ổ cứng SSD</small>
                    <strong><?php echo e($product['storage'] ?: 'Đang cập nhật'); ?></strong>
                </div>
                <div class="highlight-chip">
                    <small>Đồ họa (GPU)</small>
                    <strong><?php echo e($product['gpu'] ?: 'Tích hợp'); ?></strong>
                </div>
            </div>

            <?php if (!empty($product['sumary'])): ?>
                <p style="color:#334155;margin-bottom:16px;font-size:13.5px;"><?php echo nl2br(e($product['sumary'])); ?></p>
            <?php endif; ?>

            <?php if ($stock > 0): ?>
                <form action="index.php?mod=cart&act=add_cart" method="POST" style="display:flex;gap:10px;align-items:center;margin-bottom:16px;flex-wrap:wrap;">
                    <input type="hidden" name="id" value="<?php echo (int)$product['id']; ?>" />
                    <div class="qty-stepper">
                        <button type="button" onclick="var el=document.getElementById('qty');if(el.value>1)el.value=parseInt(el.value)-1;">-</button>
                        <input type="number" id="qty" name="qty" value="1" min="1" max="<?php echo $stock; ?>" />
                        <button type="button" onclick="var el=document.getElementById('qty');if(parseInt(el.value)<<?php echo $stock; ?>)el.value=parseInt(el.value)+1;">+</button>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg" style="flex:1;min-width:160px;">Thêm vào giỏ hàng</button>
                    <button type="submit" name="buy_now" value="1" class="btn btn-danger btn-lg" style="flex:1;min-width:140px;">Mua ngay</button>
                </form>
            <?php endif; ?>

            <div style="font-size:13px;background:#eff6ff;padding:12px 14px;border-radius:8px;border:1px solid #bfdbfe;color:#1e3a8a;">
                <strong>Ưu đãi tặng kèm:</strong> Balo LaptopStore cao cấp + Chuột không dây + Lót chuột + Vệ sinh &amp; cài đặt phần mềm trọn đời.
            </div>
        </div>
    </div>

    <div class="section-header" style="margin-top:8px;">
        <h2 class="section-title">Thông số kỹ thuật chi tiết</h2>
    </div>
    <table class="specs-table">
        <tr><th>Thương hiệu</th><td><?php echo e($product['brand']); ?></td></tr>
        <tr><th>Vi xử lý (CPU)</th><td><?php echo e($product['cpu']); ?></td></tr>
        <tr><th>Bộ nhớ RAM</th><td><?php echo e($product['ram']); ?></td></tr>
        <tr><th>Ổ cứng lưu trữ</th><td><?php echo e($product['storage']); ?></td></tr>
        <tr><th>Card đồ họa (GPU)</th><td><?php echo e($product['gpu']); ?></td></tr>
        <tr><th>Màn hình</th><td><?php echo e($product['screen']); ?></td></tr>
        <tr><th>Hệ điều hành</th><td><?php echo e($product['os']); ?></td></tr>
        <tr><th>Trọng lượng</th><td><?php echo e($product['weight']); ?></td></tr>
        <tr><th>Pin</th><td><?php echo e($product['battery']); ?></td></tr>
        <tr><th>Bảo hành</th><td><?php echo e($product['warranty']); ?></td></tr>
    </table>

    <?php if (!empty($product['detail'])): ?>
        <div class="section-header" style="margin-top:26px;">
            <h2 class="section-title">Đánh giá &amp; Mô tả chi tiết</h2>
        </div>
        <div style="line-height:1.8;color:#334155;">
            <?php echo $product['detail']; ?>
        </div>
    <?php endif; ?>
</div>

<?php
$relStmt = mysqli_prepare($conn, "SELECT * FROM tbl_product WHERE id != ? AND (id_group = ? OR usage_group = ?) ORDER BY id DESC LIMIT 4");
mysqli_stmt_bind_param($relStmt, 'iii', $id, $product['id_group'], $product['usage_group']);
mysqli_stmt_execute($relStmt);
$relRes = mysqli_stmt_get_result($relStmt);
if ($relRes && mysqli_num_rows($relRes) > 0):
?>
<div class="panel">
    <div class="section-header">
        <h2 class="section-title">Laptop Tương Tự</h2>
    </div>
    <div class="product-grid">
        <?php while ($rows = mysqli_fetch_assoc($relRes)): ?>
            <?php include __DIR__ . '/_card.php'; ?>
        <?php endwhile; ?>
    </div>
</div>
<?php endif; mysqli_stmt_close($relStmt); ?>
