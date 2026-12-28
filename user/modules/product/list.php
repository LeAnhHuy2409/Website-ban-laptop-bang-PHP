<?php
$groupId = isset($_GET['group']) ? (int)$_GET['group'] : 0;
$priceRange = $_GET['price_range'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$perPage = 9;
$start = isset($_GET['start']) ? max(0, (int)$_GET['start']) : 0;

$whereClauses = ['1=1'];
$params = [];
$types = '';

$pageHeading = 'Tất cả laptop';
if ($groupId > 0) {
    $gStmt = mysqli_prepare($conn, "SELECT name FROM tbl_group_product WHERE id = ?");
    mysqli_stmt_bind_param($gStmt, 'i', $groupId);
    mysqli_stmt_execute($gStmt);
    $gRes = mysqli_stmt_get_result($gStmt);
    if ($gRow = mysqli_fetch_assoc($gRes)) {
        $pageHeading = $gRow['name'];
    }
    mysqli_stmt_close($gStmt);

    $childIds = [$groupId];
    $chStmt = mysqli_prepare($conn, "SELECT id FROM tbl_group_product WHERE level = ?");
    mysqli_stmt_bind_param($chStmt, 'i', $groupId);
    mysqli_stmt_execute($chStmt);
    $chRes = mysqli_stmt_get_result($chStmt);
    while ($ch = mysqli_fetch_assoc($chRes)) {
        $childIds[] = (int)$ch['id'];
    }
    mysqli_stmt_close($chStmt);

    $placeholders = implode(',', array_fill(0, count($childIds), '?'));
    $whereClauses[] = "(id_group IN ($placeholders) OR usage_group IN ($placeholders))";
    foreach ($childIds as $cid) {
        $params[] = $cid;
        $types .= 'i';
    }
    foreach ($childIds as $cid) {
        $params[] = $cid;
        $types .= 'i';
    }
}

$priceLabels = [
    'under15' => 'Dưới 15 triệu',
    '15to25' => '15 – 25 triệu',
    '25to35' => '25 – 35 triệu',
    'over35' => 'Trên 35 triệu',
];

switch ($priceRange) {
    case 'under15':
        $whereClauses[] = 'price < 15000000';
        break;
    case '15to25':
        $whereClauses[] = 'price >= 15000000 AND price <= 25000000';
        break;
    case '25to35':
        $whereClauses[] = 'price > 25000000 AND price <= 35000000';
        break;
    case 'over35':
        $whereClauses[] = 'price > 35000000';
        break;
}

$orderBy = 'id DESC';
if ($sort === 'price_asc') {
    $orderBy = 'price ASC';
} elseif ($sort === 'price_desc') {
    $orderBy = 'price DESC';
}

$whereSql = implode(' AND ', $whereClauses);

$countSql = "SELECT COUNT(*) AS cnt FROM tbl_product WHERE $whereSql";
$cStmt = mysqli_prepare($conn, $countSql);
if ($types !== '') {
    mysqli_stmt_bind_param($cStmt, $types, ...$params);
}
mysqli_stmt_execute($cStmt);
$cRes = mysqli_stmt_get_result($cStmt);
$totalRows = (int)(mysqli_fetch_assoc($cRes)['cnt'] ?? 0);
mysqli_stmt_close($cStmt);

$dataSql = "SELECT * FROM tbl_product WHERE $whereSql ORDER BY $orderBy LIMIT ?, ?";
$dStmt = mysqli_prepare($conn, $dataSql);
$dataTypes = $types . 'ii';
$dataParams = array_merge($params, [$start, $perPage]);
mysqli_stmt_bind_param($dStmt, $dataTypes, ...$dataParams);
mysqli_stmt_execute($dStmt);
$result = mysqli_stmt_get_result($dStmt);

$baseUrl = 'index.php?mod=product';
if ($groupId > 0) $baseUrl .= '&group=' . $groupId;
if ($priceRange !== '') $baseUrl .= '&price_range=' . urlencode($priceRange);
if ($sort !== 'newest') $baseUrl .= '&sort=' . urlencode($sort);
?>

<div class="catalog-section">
    <div class="catalog-header">
        <div>
            <h1 class="catalog-title"><?php echo e($pageHeading); ?></h1>
            <p class="catalog-sub"><?php echo $totalRows; ?> sản phẩm<?php echo $groupId > 0 ? ' &middot; ' . e($pageHeading) : ''; ?></p>
        </div>

        <form method="GET" action="index.php" class="filter-bar">
            <button type="button" id="mobileFilterBtn" class="pill-control mobile-filter-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 5H3"/><path d="M12 19H3"/><path d="M14 3v4"/><path d="M16 17v4"/><path d="M21 12h-9"/><path d="M21 19h-5"/><path d="M21 5h-7"/><path d="M8 10v4"/><path d="M8 12H3"/></svg>
                Bộ lọc
            </button>
            <input type="hidden" name="mod" value="product" />
            <?php if ($groupId > 0): ?><input type="hidden" name="group" value="<?php echo $groupId; ?>" /><?php endif; ?>
            <select name="price_range" onchange="this.form.submit()" aria-label="Lọc mức giá">
                <option value="">Mức giá: Tất cả</option>
                <option value="under15" <?php echo $priceRange === 'under15' ? 'selected' : ''; ?>>Dưới 15 triệu</option>
                <option value="15to25" <?php echo $priceRange === '15to25' ? 'selected' : ''; ?>>15 – 25 triệu</option>
                <option value="25to35" <?php echo $priceRange === '25to35' ? 'selected' : ''; ?>>25 – 35 triệu</option>
                <option value="over35" <?php echo $priceRange === 'over35' ? 'selected' : ''; ?>>Trên 35 triệu</option>
            </select>
            <select name="sort" onchange="this.form.submit()" aria-label="Sắp xếp">
                <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Sắp xếp: Mới nhất</option>
                <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Giá thấp đến cao</option>
                <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Giá cao đến thấp</option>
            </select>
        </form>
    </div>

    <?php if ($groupId > 0 || $priceRange !== ''): ?>
        <div class="active-filter-row">
            <span style="color:var(--muted);">Đang lọc:</span>
            <?php if ($groupId > 0): ?>
                <a href="index.php?mod=product<?php echo $priceRange !== '' ? '&price_range=' . urlencode($priceRange) : ''; ?>" class="filter-tag">
                    <?php echo e($pageHeading); ?>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </a>
            <?php endif; ?>
            <?php if ($priceRange !== '' && isset($priceLabels[$priceRange])): ?>
                <a href="index.php?mod=product<?php echo $groupId > 0 ? '&group=' . $groupId : ''; ?>" class="filter-tag">
                    <?php echo e($priceLabels[$priceRange]); ?>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($totalRows === 0): ?>
        <div class="panel" style="margin-top:24px;border:1px dashed var(--line);text-align:center;padding:64px 24px;background:transparent;">
            <p style="font-size:18px;font-weight:600;color:var(--ink);">Chưa có laptop phù hợp</p>
            <p style="margin-top:6px;font-size:15px;color:var(--muted);">Thử bỏ bớt bộ lọc hoặc tìm theo tên hãng.</p>
            <a href="index.php?mod=product" class="btn btn-dark" style="margin-top:20px;">Xoá bộ lọc</a>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php while ($rows = mysqli_fetch_assoc($result)): ?>
                <?php include __DIR__ . '/_card.php'; ?>
            <?php endwhile; ?>
        </div>
        <?php echo pagenav($baseUrl, $start, $totalRows, $perPage); ?>
    <?php endif; ?>
</div>
<?php mysqli_stmt_close($dStmt); ?>