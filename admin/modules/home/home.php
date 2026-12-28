<?php
chk_login();

$adminFullName = trim($_SESSION['admin_name'] ?? ($_SESSION['admin_user'] ?? 'Admin'));
$nameParts = preg_split('/\s+/', $adminFullName);
$shortName = end($nameParts) ?: $adminFullName;

$canCart = has_permission($conn, 'cart');
$canProduct = has_permission($conn, 'product');
$canCategory = has_permission($conn, 'category');
$canCustomer = has_permission($conn, 'customer');
$canNews = has_permission($conn, 'news');
$canContact = has_permission($conn, 'contact');
$canAbout = has_permission($conn, 'about');
$canSlides = has_permission($conn, 'slides');

if ($canCart):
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
    $lowStock = $canProduct ? mysqli_query($conn, "SELECT id, name, brand, stock, price, photo FROM tbl_product WHERE stock <= 8 ORDER BY stock ASC LIMIT 5") : null;
    $recentCustomers = (!$canProduct && $canCustomer)
        ? mysqli_query($conn, "SELECT c.*, COUNT(o.id) AS order_count FROM tbl_customer c LEFT JOIN tbl_order o ON c.id = o.id_customer AND o.status != 4 GROUP BY c.id ORDER BY c.id DESC LIMIT 5")
        : null;
?>
<div class="dash-header">
    <div>
        <h1 class="dash-title">Tổng quan</h1>
        <p class="dash-subtitle">Chào <?php echo e($shortName); ?>, đây là tình hình cửa hàng <?php echo e(mb_strtolower($curRange['label'], 'UTF-8')); ?>.</p>
    </div>
    <?php if ($canProduct): ?>
        <a href="index.php?mod=product&act=add" class="dash-primary-btn">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
            Thêm laptop
        </a>
    <?php elseif ($canCustomer): ?>
        <a href="index.php?mod=cart" class="dash-primary-btn">Quản lý đơn hàng</a>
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

        <div class="dash-action-cta">
            <a href="index.php?mod=cart">Duyệt đơn ngay</a>
        </div>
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
            <a href="index.php?mod=cart" class="dash-link">Xem tất cả</a>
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
                            <a href="index.php?mod=cart&act=detail&id=<?php echo (int)$o['id']; ?>" class="btn btn-secondary btn-sm" style="background:transparent;">Chi tiết</a>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="5" style="color:var(--muted);">Chưa có đơn hàng nào.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($canProduct): ?>
    <div class="dash-card">
        <div class="dash-card-head">
            <h2>Sắp hết hàng</h2>
            <a href="index.php?mod=product" class="dash-link">Quản lý kho</a>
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
    <?php elseif ($canCustomer): ?>
    <div class="dash-card">
        <div class="dash-card-head">
            <h2>Khách hàng mới</h2>
            <a href="index.php?mod=customer" class="dash-link">Xem tất cả</a>
        </div>
        <ul class="low-stock-list">
            <?php if ($recentCustomers && mysqli_num_rows($recentCustomers) > 0): while ($c = mysqli_fetch_assoc($recentCustomers)): ?>
                <li class="low-stock-item">
                    <div class="low-stock-info">
                        <p class="low-stock-name"><?php echo e($c['fullname'] ?: $c['email']); ?></p>
                        <p class="low-stock-price"><?php echo e($c['email']); ?></p>
                    </div>
                    <span class="stock-pill warn"><?php echo (int)$c['order_count']; ?> đơn</span>
                </li>
            <?php endwhile; else: ?>
                <li style="font-size:14px;color:var(--muted);">Chưa có khách hàng nào.</li>
            <?php endif; ?>
        </ul>
    </div>
    <?php endif; ?>
</section>
<?php

elseif ($canProduct):
    $prodCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_product"))['c'] ?? 0);
    $catCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_group_product WHERE level > 0"))['c'] ?? 0);
    $lowStockCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_product WHERE stock <= 8"))['c'] ?? 0);
    $featuredCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_product WHERE featured = 1"))['c'] ?? 0);
    $recentProds = mysqli_query($conn, "SELECT p.*, g.name AS group_name FROM tbl_product p LEFT JOIN tbl_group_product g ON p.id_group = g.id ORDER BY p.id DESC LIMIT 6");
    $lowStock = mysqli_query($conn, "SELECT id, name, brand, stock, price, photo FROM tbl_product WHERE stock <= 8 ORDER BY stock ASC LIMIT 5");
?>
<div class="dash-header">
    <div>
        <h1 class="dash-title">Tổng quan Sản phẩm</h1>
        <p class="dash-subtitle">Chào <?php echo e($shortName); ?>, quản lý danh mục và tồn kho Laptop của cửa hàng.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php if ($canCategory): ?>
            <a href="index.php?mod=category" class="btn btn-secondary">Quản lý danh mục</a>
        <?php endif; ?>
        <a href="index.php?mod=product&act=add" class="dash-primary-btn">+ Thêm laptop</a>
    </div>
</div>

<dl class="dash-kpi-strip">
    <div><dt>Mẫu laptop</dt><dd><?php echo $prodCount; ?></dd></div>
    <div><dt>Danh mục con</dt><dd><?php echo $catCount; ?></dd></div>
    <div><dt>Sản phẩm nổi bật</dt><dd><?php echo $featuredCount; ?></dd></div>
    <div><dt>Sắp hết hàng (&le; 8)</dt><dd><?php echo $lowStockCount; ?></dd></div>
</dl>

<section class="dashboard-grid">
    <div class="dash-table-card">
        <div class="dash-table-head">
            <h2>Laptop mới cập nhật</h2>
            <a href="index.php?mod=product" class="dash-link">Xem tất cả</a>
        </div>
        <div class="table-wrap" style="margin-top:12px;">
            <table class="admin-table">
                <thead>
                    <tr><th>Laptop</th><th>Danh mục</th><th style="text-align:right;">Giá bán</th><th>Kho</th><th></th></tr>
                </thead>
                <tbody>
                    <?php if ($recentProds): while ($p = mysqli_fetch_assoc($recentProds)): ?>
                    <tr>
                        <td><strong><?php echo e($p['name']); ?></strong></td>
                        <td><?php echo e($p['group_name']); ?></td>
                        <td style="text-align:right;font-weight:600;color:#dc2626;"><?php echo format_price($p['price']); ?></td>
                        <td><span class="badge <?php echo (int)$p['stock'] > 8 ? 'badge-success' : 'badge-warning'; ?>"><?php echo (int)$p['stock']; ?></span></td>
                        <td><a href="index.php?mod=product&act=edit&id=<?php echo (int)$p['id']; ?>" class="btn btn-secondary btn-sm">Sửa</a></td>
                    </tr>
                    <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="dash-card">
        <div class="dash-card-head">
            <h2>Sắp hết hàng</h2>
            <a href="index.php?mod=product" class="dash-link">Quản lý kho</a>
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
<?php

elseif ($canNews):
    $newsCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_news"))['c'] ?? 0);
    $newsGroupCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_group_news"))['c'] ?? 0);
    $recentNews = mysqli_query($conn, "SELECT n.*, g.name AS group_name FROM tbl_news n LEFT JOIN tbl_group_news g ON n.id_group = g.id ORDER BY n.post_date DESC LIMIT 6");
?>
<div class="dash-header">
    <div>
        <h1 class="dash-title">Tổng quan Tin tức</h1>
        <p class="dash-subtitle">Chào <?php echo e($shortName); ?>, quản lý bài viết tư vấn và chuyên mục tin công nghệ.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="index.php?mod=news&act=groups" class="btn btn-secondary">Chuyên mục tin</a>
        <a href="index.php?mod=news&act=add" class="dash-primary-btn">+ Thêm bài viết</a>
    </div>
</div>

<dl class="dash-kpi-strip">
    <div><dt>Tổng bài viết</dt><dd><?php echo $newsCount; ?></dd></div>
    <div><dt>Chuyên mục tin</dt><dd><?php echo $newsGroupCount; ?></dd></div>
</dl>

<div class="dash-table-card">
    <div class="dash-table-head">
        <h2>Bài viết mới nhất</h2>
        <a href="index.php?mod=news" class="dash-link">Xem tất cả</a>
    </div>
    <div class="table-wrap" style="margin-top:12px;">
        <table class="admin-table">
            <thead>
                <tr><th>ID</th><th>Tiêu đề</th><th>Chuyên mục</th><th>Ngày đăng</th><th></th></tr>
            </thead>
            <tbody>
                <?php if ($recentNews): while ($n = mysqli_fetch_assoc($recentNews)): ?>
                <tr>
                    <td><?php echo (int)$n['id']; ?></td>
                    <td><strong><?php echo e($n['title']); ?></strong></td>
                    <td>
                        <?php if (!empty($n['group_name'])): ?>
                            <span class="badge badge-info"><?php echo e($n['group_name']); ?></span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Chưa phân loại</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date('d/m/Y', strtotime($n['post_date'])); ?></td>
                    <td><a href="index.php?mod=news&act=edit&id=<?php echo (int)$n['id']; ?>" class="btn btn-secondary btn-sm">Sửa</a></td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php

elseif ($canContact):
    $totalContacts = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_contact"))['c'] ?? 0);
    $unreadContacts = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_contact WHERE status = 0"))['c'] ?? 0);
    $repliedContacts = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_contact WHERE status = 1"))['c'] ?? 0);
    $recentContacts = mysqli_query($conn, "SELECT * FROM tbl_contact ORDER BY status ASC, post_date DESC LIMIT 6");
?>
<div class="dash-header">
    <div>
        <h1 class="dash-title">Tổng quan Liên hệ</h1>
        <p class="dash-subtitle">Chào <?php echo e($shortName); ?>, theo dõi và phản hồi yêu cầu tư vấn từ khách hàng.</p>
    </div>
    <a href="index.php?mod=contact" class="dash-primary-btn">Quản lý tất cả liên hệ</a>
</div>

<dl class="dash-kpi-strip">
    <div><dt>Tổng liên hệ</dt><dd><?php echo $totalContacts; ?></dd></div>
    <div><dt>Chờ xử lý</dt><dd><?php echo $unreadContacts; ?></dd></div>
    <div><dt>Đã phản hồi</dt><dd><?php echo $repliedContacts; ?></dd></div>
</dl>

<div class="dash-table-card">
    <div class="dash-table-head">
        <h2>Liên hệ cần chú ý</h2>
        <a href="index.php?mod=contact" class="dash-link">Xem tất cả</a>
    </div>
    <div class="table-wrap" style="margin-top:12px;">
        <table class="admin-table">
            <thead>
                <tr><th>Khách hàng</th><th>Email / SĐT</th><th>Tiêu đề</th><th>Ngày gửi</th><th>Trạng thái</th><th></th></tr>
            </thead>
            <tbody>
                <?php if ($recentContacts): while ($ct = mysqli_fetch_assoc($recentContacts)): ?>
                <tr>
                    <td><strong><?php echo e($ct['fullname']); ?></strong></td>
                    <td><?php echo e($ct['mobile']); ?><br /><span style="font-size:12px;color:var(--muted);"><?php echo e($ct['email']); ?></span></td>
                    <td><?php echo e($ct['subject'] ?: truncateString($ct['content'], 60)); ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($ct['post_date'])); ?></td>
                    <td>
                        <?php if ((int)$ct['status'] === 1): ?>
                            <span class="badge badge-success">Đã phản hồi</span>
                        <?php else: ?>
                            <span class="badge badge-warning">Chờ xử lý</span>
                        <?php endif; ?>
                    </td>
                    <td><a href="index.php?mod=contact&act=mark&id=<?php echo (int)$ct['id']; ?>" class="btn btn-secondary btn-sm"><?php echo (int)$ct['status'] === 1 ? 'Mở lại' : 'Đã phản hồi'; ?></a></td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php

else:
    $slideCount = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM tbl_slides"))['c'] ?? 0);
    $aboutRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT title, updated_at FROM tbl_about ORDER BY id ASC LIMIT 1"));
    $slidesRes = $canSlides ? mysqli_query($conn, "SELECT * FROM tbl_slides ORDER BY id ASC") : null;
?>
<div class="dash-header">
    <div>
        <h1 class="dash-title">Tổng quan Nội dung &amp; Banner</h1>
        <p class="dash-subtitle">Chào <?php echo e($shortName); ?>, quản lý trang Giới thiệu và Slide banner quảng cáo.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <?php if ($canAbout): ?>
            <a href="index.php?mod=about" class="btn btn-secondary">Sửa Giới thiệu</a>
        <?php endif; ?>
        <?php if ($canSlides): ?>
            <a href="index.php?mod=slides&act=add" class="dash-primary-btn">+ Thêm Slide</a>
        <?php endif; ?>
    </div>
</div>

<dl class="dash-kpi-strip">
    <div><dt>Slide banner</dt><dd><?php echo $slideCount; ?></dd></div>
    <div><dt>Trang Giới thiệu</dt><dd><?php echo !empty($aboutRow['updated_at']) ? date('d/m/Y', strtotime($aboutRow['updated_at'])) : 'Chưa có'; ?></dd></div>
</dl>

<?php if ($canAbout && $aboutRow): ?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Trang Giới thiệu hiện tại</h2>
        <a href="index.php?mod=about" class="btn btn-primary btn-sm">Chỉnh sửa nội dung</a>
    </div>
    <p><strong>Tiêu đề:</strong> <?php echo e($aboutRow['title']); ?></p>
    <p style="font-size:13px;color:var(--muted);">Cập nhật lần cuối: <?php echo date('d/m/Y H:i', strtotime($aboutRow['updated_at'])); ?></p>
</div>
<?php endif; ?>

<?php if ($canSlides && $slidesRes): ?>
<div class="dash-table-card">
    <div class="dash-table-head">
        <h2>Danh sách Slide Banner</h2>
        <a href="index.php?mod=slides" class="dash-link">Quản lý Slide</a>
    </div>
    <div class="table-wrap" style="margin-top:12px;">
        <table class="admin-table">
            <thead>
                <tr><th>Banner</th><th>Tiêu đề</th><th>Link</th><th></th></tr>
            </thead>
            <tbody>
                <?php while ($s = mysqli_fetch_assoc($slidesRes)): ?>
                <tr>
                    <td><img src="../<?php echo e($s['photo']); ?>" alt="" style="width:120px;height:44px;object-fit:cover;border-radius:4px;" /></td>
                    <td><strong><?php echo e($s['title']); ?></strong></td>
                    <td><code><?php echo e($s['link']); ?></code></td>
                    <td><a href="index.php?mod=slides&act=edit&id=<?php echo (int)$s['id']; ?>" class="btn btn-secondary btn-sm">Sửa</a></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>
