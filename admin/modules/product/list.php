<?php
$q = trim($_GET['q'] ?? '');
$groupFilter = isset($_GET['group']) ? (int)$_GET['group'] : 0;
$perPage = 10;
$start = isset($_GET['start']) ? max(0, (int)$_GET['start']) : 0;

$whereClauses = ['1=1'];
$params = [];
$types = '';

if ($q !== '') {
    $whereClauses[] = '(p.name LIKE ? OR p.brand LIKE ? OR p.cpu LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
if ($groupFilter > 0) {
    $whereClauses[] = '(p.id_group = ? OR p.usage_group = ?)';
    $params[] = $groupFilter;
    $params[] = $groupFilter;
    $types .= 'ii';
}

$whereSql = implode(' AND ', $whereClauses);

$cStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM tbl_product p WHERE $whereSql");
if ($types !== '') mysqli_stmt_bind_param($cStmt, $types, ...$params);
mysqli_stmt_execute($cStmt);
$totalRows = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt))['cnt'] ?? 0);
mysqli_stmt_close($cStmt);

$dStmt = mysqli_prepare(
    $conn,
    "SELECT p.*, g.name AS group_name FROM tbl_product p LEFT JOIN tbl_group_product g ON p.id_group = g.id WHERE $whereSql ORDER BY p.id DESC LIMIT ?, ?"
);
$dTypes = $types . 'ii';
$dParams = array_merge($params, [$start, $perPage]);
mysqli_stmt_bind_param($dStmt, $dTypes, ...$dParams);
mysqli_stmt_execute($dStmt);
$res = mysqli_stmt_get_result($dStmt);

$catRes = mysqli_query($conn, "SELECT id, name, level FROM tbl_group_product WHERE level > 0 ORDER BY level ASC, id ASC");
$baseUrl = 'index.php?mod=product' . ($q !== '' ? '&q=' . urlencode($q) : '') . ($groupFilter > 0 ? '&group=' . $groupFilter : '');
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Laptop (<?php echo $totalRows; ?>)</h2>
        <a href="index.php?mod=product&act=add" class="btn btn-primary btn-sm">+ Thêm Laptop mới</a>
    </div>

    <form method="GET" action="index.php" style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;">
        <input type="hidden" name="mod" value="product" />
        <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="Tìm theo tên, hãng, CPU..." class="form-control" style="max-width:260px;" />
        <select name="group" class="form-control" style="max-width:220px;">
            <option value="0">-- Tất cả danh mục --</option>
            <?php if ($catRes): while ($c = mysqli_fetch_assoc($catRes)): ?>
                <option value="<?php echo (int)$c['id']; ?>" <?php echo $groupFilter === (int)$c['id'] ? 'selected' : ''; ?>>
                    <?php echo e($c['name']); ?>
                </option>
            <?php endwhile; endif; ?>
        </select>
        <button type="submit" class="btn btn-secondary">Lọc</button>
    </form>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ảnh</th>
                    <th>Tên Laptop</th>
                    <th>Hãng / Danh mục</th>
                    <th>Giá bán</th>
                    <th>Tồn kho</th>
                    <th>Nổi bật</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($totalRows === 0): ?>
                    <tr><td colspan="8">Không có sản phẩm nào.</td></tr>
                <?php else: while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?php echo (int)$row['id']; ?></td>
                    <td>
                        <img src="../<?php echo e($row['photo'] ?: 'images/sanpham/dell-inspiron-15-3530.svg'); ?>" alt="" style="width:60px;height:42px;object-fit:cover;border-radius:4px;border:1px solid #e2e8f0;" />
                    </td>
                    <td style="max-width:280px;">
                        <strong><?php echo e($row['name']); ?></strong>
                        <div style="font-size:12px;color:#64748b;"><?php echo e($row['cpu']); ?> | <?php echo e($row['ram']); ?> | <?php echo e($row['storage']); ?></div>
                    </td>
                    <td>
                        <strong><?php echo e($row['brand']); ?></strong><br />
                        <span style="font-size:12px;color:#64748b;"><?php echo e($row['group_name']); ?></span>
                    </td>
                    <td style="font-weight:700;color:#dc2626;"><?php echo format_price($row['price']); ?></td>
                    <td>
                        <span class="badge <?php echo (int)$row['stock'] > 0 ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo (int)$row['stock']; ?>
                        </span>
                    </td>
                    <td>
                        <?php echo (int)$row['featured'] === 1 ? '<span class="badge badge-info">Có</span>' : '<span class="badge badge-secondary">Không</span>'; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?mod=product&act=edit&id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm">Sửa</a>
                        <a href="index.php?mod=product&act=delete&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Bạn chắc chắn muốn xóa laptop này?')">Xóa</a>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>

    <?php echo pagenav($baseUrl, $start, $totalRows, $perPage); ?>
</div>
<?php mysqli_stmt_close($dStmt); ?>
