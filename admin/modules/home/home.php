<?php
chk_login();

$range = $_GET['range'] ?? '30d';
if (!in_array($range, ['7d', '30d', 'year'], true)) {
    $range = '30d';
}

$rangeConfig = [
    '7d'   => ['label' => '7 ngày qua', 'where' => 'order_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)', 'days' => 7],
    '30d'  => ['label' => '30 ngày qua', 'where' => 'order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)', 'days' => 23],
    'year' => ['label' => 'Năm nay', 'where' => 'YEAR(order_date) = YEAR(NOW())', 'days' => 12],
];
$curRange = $rangeConfig[$range];
$whereRange = $curRange['where'];

$prodCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_product"))['c'] ?? 0);
$orderCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_order WHERE $whereRange"))['c'] ?? 0);
$pendingOrders = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_order WHERE status = 0"))['c'] ?? 0);
$revenue = (float)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_all), 0) AS s FROM tbl_order WHERE status = 3 AND $whereRange"))['s'] ?? 0);
$avgOrder = (float)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(AVG(total_all), 0) AS a FROM tbl_order WHERE status != 4 AND $whereRange"))['a'] ?? 0);
$custCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_customer"))['c'] ?? 0);
$newContactCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_contact WHERE status = 0"))['c'] ?? 0);
$lowStockCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_product WHERE stock <= 8"))['c'] ?? 0);

// Dữ liệu biểu đồ từ đơn hàng thực tế theo kỳ
$chartPoints = [];
if ($range === 'year') {
    $byMonth = array_fill(1, 12, 0.0);
    $cRes = mysqli_query($conn, "SELECT MONTH(order_date) AS m, COALESCE(SUM(total_all), 0) AS s FROM tbl_order WHERE status != 4 AND YEAR(order_date) = YEAR(NOW()) GROUP BY MONTH(order_date)");
    if ($cRes) {
        while ($row = mysqli_fetch_assoc($cRes)) {
            $m = (int)$row['m'];
            if (isset($byMonth[$m])) $byMonth[$m] = (float)$row['s'];
        }
    }
    foreach ($byMonth as $m => $val) {
        $chartPoints[] = ['label' => 'T' . $m, 'value' => $val];
    }
    $axisLeft = 'Tháng 1';
    $axisMid = 'Tháng 6';
    $axisRight = 'Tháng 12';
} else {
    $numDays = $curRange['days'];
    $byDay = [];
    for ($i = $numDays - 1; $i >= 0; $i--) {
        $dKey = date('Y-m-d', strtotime("-{$i} days"));
        $byDay[$dKey] = 0.0;
    }
    $cRes = mysqli_query($conn, "SELECT DATE(order_date) AS d, COALESCE(SUM(total_all), 0) AS s FROM tbl_order WHERE status != 4 AND order_date >= DATE_SUB(CURDATE(), INTERVAL " . ($numDays - 1) . " DAY) GROUP BY DATE(order_date)");
    if ($cRes) {
        while ($row = mysqli_fetch_assoc($cRes)) {
            if (isset($byDay[$row['d']])) $byDay[$row['d']] = (float)$row['s'];
        }
    }
    foreach ($byDay as $dKey => $val) {
        $chartPoints[] = ['label' => date('d/m', strtotime($dKey)), 'value' => $val];
    }
    $axisLeft = $chartPoints[0]['label'] ?? '';
    $axisMid = $chartPoints[(int)floor(count($chartPoints) / 2)]['label'] ?? '';
    $axisRight = 'Hôm nay';
}

$maxChartVal = 0.0;
foreach ($chartPoints as $pt) {
    if ($pt['value'] > $maxChartVal) $maxChartVal = $pt['value'];
}

$recentOrders = mysqli_query($conn, "SELECT * FROM tbl_order ORDER BY order_date DESC LIMIT 5");
$lowStock = mysqli_query($conn, "SELECT id, name, brand, stock, price, photo FROM tbl_product WHERE stock <= 8 ORDER BY stock ASC LIMIT 5");

$adminFullName = trim($_SESSION['admin_name'] ?? ($_SESSION['admin_user'] ?? 'Admin'));
$nameParts = preg_split('/\s+/', $adminFullName);
$shortName = end($nameParts) ?: $adminFullName;
?>

<div class="dash-header">
    <div>
        <h1 class="dash-title">Tổng quan</h1>
        <p class="dash-subtitle">Chào <?php echo e($shortName); ?>, đây là tình hình cửa hàng <?php echo e(mb_strtolower($curRange['label'], 'UTF-8')); ?>.</p>
    </div>
    <?php if (has_permission($conn, 'product')): ?>
        <a href="index.php?mod=product&act=add" class="dash-primary-btn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
            Thêm laptop
        </a>
    <?php endif; ?>
</div>

<section class="dash-hero-grid">
    <div class="dash-card">
        <div class="dash-rev-top">
            <div>
                <p class="dash-rev-label">Doanh thu đơn hoàn thành &middot; <?php echo e($curRange['label']); ?></p>
                <p class="dash-rev-amount"><?php echo format_price($revenue); ?></p>
                <p class="dash-rev-trend">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M7 7h10v10"/><path d="M7 17 17 7"/></svg>
                    Tổng hợp theo đơn hàng đã hoàn thành
                </p>
            </div>
            <div class="dash-range-tabs">
                <a href="index.php?range=7d" class="<?php echo $range === '7d' ? 'active' : ''; ?>">7 ngày</a>
                <a href="index.php?range=30d" class="<?php echo $range === '30d' ? 'active' : ''; ?>">30 ngày</a>
                <a href="index.php?range=year" class="<?php echo $range === 'year' ? 'active' : ''; ?>">Năm nay</a>
            </div>
        </div>

        <div class="dash-chart">
            <?php
            $ptCount = count($chartPoints);
            foreach ($chartPoints as $idx => $pt):
                $pct = ($maxChartVal > 0 && $pt['value'] > 0) ? max(8, round(($pt['value'] / $maxChartVal) * 100)) : 5;
                $isLatest = ($idx === $ptCount - 1);
            ?>
                <div class="dash-bar-col">
                    <div class="dash-bar <?php echo $isLatest ? 'latest' : ''; ?>" style="height:<?php echo $pct; ?>%;" title="<?php echo e($pt['label'] . ': ' . format_price($pt['value'])); ?>"></div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="dash-chart-axis">
            <span><?php echo e($axisLeft); ?></span>
            <span><?php echo e($axisMid); ?></span>
            <span><?php echo e($axisRight); ?></span>
        </div>
    </div>

    <div class="dash-action-card">
        <p class="dash-action-eyebrow">Cần xử lý</p>
        <p class="dash-action-num"><?php echo $pendingOrders; ?></p>
        <p class="dash-action-sub">đơn hàng đang chờ duyệt</p>

        <ul class="dash-action-list">
            <li>
                <span>Liên hệ chưa đọc</span>
                <span><?php echo $newContactCount; ?></span>
            </li>
            <li>
                <span>Máy sắp hết hàng</span>
                <span><?php echo $lowStockCount; ?></span>
            </li>
        </ul>

        <?php if (has_permission($conn, 'cart')): ?>
            <div class="dash-action-cta">
                <a href="index.php?mod=cart">Duyệt đơn ngay</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<dl class="dash-kpi-strip">
    <div>
        <dt>Mẫu laptop</dt>
        <dd><?php echo $prodCount; ?></dd>
    </div>
    <div>
        <dt>Đơn trong kỳ</dt>
        <dd><?php echo $orderCount; ?></dd>
    </div>
    <div>
        <dt>Khách hàng</dt>
        <dd><?php echo $custCount; ?></dd>
    </div>
    <div>
        <dt>Giá trị đơn TB</dt>
        <dd><?php echo format_price($avgOrder); ?></dd>
    </div>
</dl>

<section class="dashboard-grid">
    <div class="dash-table-card">
        <div class="dash-table-head">
            <h2>Đơn hàng mới nhất</h2>
            <?php if (has_permission($conn, 'cart')): ?>
                <a href="index.php?mod=cart" class="dash-link">Xem tất cả</a>
            <?php endif; ?>
        </div>
        <div class="table-wrap" style="margin-top:12px;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Khách hàng</th>
                        <th style="text-align:right;">Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($recentOrders && mysqli_num_rows($recentOrders) > 0): while ($o = mysqli_fetch_assoc($recentOrders)):
                        [$stLabel, $stBadge] = order_status_info($o['status']);
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight:600;font-variant-numeric:tabular-nums;"><?php echo e($o['order_code'] ?: ('#' . $o['id'])); ?></div>
                            <div style="font-size:12px;color:var(--muted);"><?php echo date('d/m · H:i', strtotime($o['order_date'])); ?></div>
                        </td>
                        <td>
                            <div style="font-weight:500;white-space:nowrap;"><?php echo e($o['customer_name']); ?></div>
                            <div style="font-size:12px;color:var(--muted);font-variant-numeric:tabular-nums;"><?php echo e($o['customer_phone']); ?></div>
                        </td>
                        <td style="text-align:right;font-weight:600;white-space:nowrap;font-variant-numeric:tabular-nums;"><?php echo format_price($o['total_all']); ?></td>
                        <td><span class="badge <?php echo e($stBadge); ?>"><?php echo e($stLabel); ?></span></td>
                        <td style="text-align:right;">
                            <?php if (has_permission($conn, 'cart')): ?>
                                <a href="index.php?mod=cart&act=detail&id=<?php echo (int)$o['id']; ?>" class="btn btn-secondary btn-sm" style="background:transparent;">Chi tiết</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="5" style="color:var(--muted);">Chưa có đơn hàng nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="dash-card">
        <div class="dash-card-head">
            <h2>Sắp hết hàng</h2>
            <?php if (has_permission($conn, 'product')): ?>
                <a href="index.php?mod=product" class="dash-link">Quản lý kho</a>
            <?php endif; ?>
        </div>
        <ul class="low-stock-list">
            <?php if ($lowStock && mysqli_num_rows($lowStock) > 0): while ($p = mysqli_fetch_assoc($lowStock)):
                $thumb = !empty($p['photo']) ? '../' . $p['photo'] : '../images/sanpham/dell-inspiron-15-3530.svg';
                $st = (int)$p['stock'];
            ?>
                <li class="low-stock-item">
                    <img src="<?php echo e($thumb); ?>" alt="<?php echo e($p['name']); ?>" />
                    <div class="low-stock-info">
                        <p class="low-stock-name"><?php echo e($p['name']); ?></p>
                        <p class="low-stock-price"><?php echo format_price($p['price']); ?></p>
                    </div>
                    <span class="stock-pill <?php echo $st <= 3 ? 'danger' : 'warn'; ?>">Còn <?php echo $st; ?></span>
                </li>
            <?php endwhile; else: ?>
                <li style="font-size:14px;color:var(--muted);">Tất cả sản phẩm đều còn nhiều hàng.</li>
            <?php endif; ?>
        </ul>
    </div>
</section>