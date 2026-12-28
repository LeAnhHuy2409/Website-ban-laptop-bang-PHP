<?php
$activeGroup = isset($_GET['group']) ? (int)$_GET['group'] : 0;
$activePrice = $_GET['price_range'] ?? '';
$curMod = $_GET['mod'] ?? 'home';

$totalProductsRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tbl_product");
$totalProductsCount = (int)(mysqli_fetch_assoc($totalProductsRes)['cnt'] ?? 0);

$brandGroups = mysqli_query($conn, "SELECT g.*, (SELECT COUNT(*) FROM tbl_product p WHERE p.id_group = g.id) AS total FROM tbl_group_product g WHERE g.level = 1 ORDER BY g.id ASC");
$usageGroups = mysqli_query($conn, "SELECT g.*, (SELECT COUNT(*) FROM tbl_product p WHERE p.usage_group = g.id OR p.id_group = g.id) AS total FROM tbl_group_product g WHERE g.level = 2 ORDER BY g.id ASC");

$priceOptions = [
    'under15' => 'Dưới 15 triệu',
    '15to25' => '15 – 25 triệu',
    '25to35' => '25 – 35 triệu',
    'over35' => 'Trên 35 triệu',
];

$usageShortLabels = [
    10 => 'Gaming',
    11 => 'Văn phòng',
    12 => 'Đồ hoạ',
    13 => 'Mỏng nhẹ',
];
?>
<aside class="sidebar" id="catalogSidebar">
    <div class="sidebar-card">
        <h3 class="sidebar-heading">Thương hiệu</h3>
        <ul class="sidebar-menu">
            <li>
                <a href="index.php?mod=product" class="<?php echo ($activeGroup === 0 && ($curMod === 'product' || $curMod === 'home') && $activePrice === '') ? 'active' : ''; ?>">
                    <span>Tất cả</span>
                    <span class="sidebar-count"><?php echo $totalProductsCount; ?></span>
                </a>
            </li>
            <?php if ($brandGroups): while ($g = mysqli_fetch_assoc($brandGroups)): ?>
                <li>
                    <a href="index.php?mod=product&group=<?php echo (int)$g['id']; ?>" class="<?php echo $activeGroup === (int)$g['id'] ? 'active' : ''; ?>">
                        <span><?php echo e($g['name']); ?></span>
                        <span class="sidebar-count"><?php echo (int)$g['total']; ?></span>
                    </a>
                </li>
            <?php endwhile; endif; ?>
        </ul>

        <h3 class="sidebar-heading sidebar-heading-mt">Mức giá</h3>
        <ul class="price-list">
            <?php foreach ($priceOptions as $key => $label):
                $isPriceActive = ($activePrice === $key);
                $priceUrl = 'index.php?mod=product';
                if ($activeGroup > 0) $priceUrl .= '&group=' . $activeGroup;
                if (!$isPriceActive) $priceUrl .= '&price_range=' . $key;
            ?>
                <li>
                    <a href="<?php echo e($priceUrl); ?>" class="price-item <?php echo $isPriceActive ? 'active' : ''; ?>">
                        <span class="price-checkbox">
                            <?php if ($isPriceActive): ?>
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M20 6 9 17l-5-5"/></svg>
                            <?php endif; ?>
                        </span>
                        <span><?php echo e($label); ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <h3 class="sidebar-heading sidebar-heading-mt">Nhu cầu</h3>
        <div class="usage-chips">
            <?php if ($usageGroups): while ($ug = mysqli_fetch_assoc($usageGroups)):
                $ugId = (int)$ug['id'];
                $chipLabel = $usageShortLabels[$ugId] ?? $ug['name'];
            ?>
                <a href="index.php?mod=product&group=<?php echo $ugId; ?>" class="usage-chip <?php echo $activeGroup === $ugId ? 'active' : ''; ?>">
                    <?php echo e($chipLabel); ?>
                </a>
            <?php endwhile; endif; ?>
        </div>
    </div>
</aside>
