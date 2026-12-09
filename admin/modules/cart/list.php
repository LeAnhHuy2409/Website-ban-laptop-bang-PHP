<?php
$statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : -1;
$q = trim($_GET['q'] ?? '');
$perPage = 10;
$start = isset($_GET['start']) ? max(0, (int)$_GET['start']) : 0;

$whereClauses = ['1=1'];
$params = [];
$types = '';

if ($statusFilter >= 0 && $statusFilter <= 4) {
    $whereClauses[] = 'status = ?';
    $params[] = $statusFilter;
    $types .= 'i';
}
if ($q !== '') {
    $whereClauses[] = '(order_code LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

$whereSql = implode(' AND ', $whereClauses);

$cStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM tbl_order WHERE $whereSql");
if ($types !== '') mysqli_stmt_bind_param($cStmt, $types, ...$params);
mysqli_stmt_execute($cStmt);
$totalRows = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt))['cnt'] ?? 0);
mysqli_stmt_close($cStmt);

$dStmt = mysqli_prepare($conn, "SELECT * FROM tbl_order WHERE $whereSql ORDER BY order_date DESC LIMIT ?, ?");
$dTypes = $types . 'ii';
$dParams = array_merge($params, [$start, $perPage]);
mysqli_stmt_bind_param($dStmt, $dTypes, ...$dParams);
mysqli_stmt_execute($dStmt);
$res = mysqli_stmt_get_result($dStmt);

$baseUrl = 'index.php?mod=cart' . ($statusFilter >= 0 ? '&status=' . $statusFilter : '') . ($q !== '' ? '&q=' . urlencode($q) : '');
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Đơn hàng (<?php echo $totalRows; ?>)</h2>
    </div>

    <form method="GET" action="index.php" style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;">
        <input type="hidden" name="mod" value="cart" />
        <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="Mã đơn, tên khách, SĐT..." class="form-control" style="max-width:250px;" />
        <select name="status" class="form-control" style="max-width:200px;">
            <option value="">-- Tất cả trạng thái --</option>
            <option value="0" <?php echo $statusFilter === 0 ? 'selected' : ''; ?>>Chờ xác nhận</option>
            <option value="1" <?php echo $statusFilter === 1 ? 'selected' : ''; ?>>Đang xử lý</option>
            <option value="2" <?php echo $statusFilter === 2 ? 'selected' : ''; ?>>Đang giao hàng</option>
            <option value="3" <?php echo $statusFilter === 3 ? 'selected' : ''; ?>>Hoàn thành</option>
            <option value="4" <?php echo $statusFilter === 4 ? 'selected' : ''; ?>>Đã hủy</option>
        </select>
        <button type="submit" class="btn btn-secondary">Lọc đơn</button>
    </form>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Mã đơn</th>
                    <th>Khách hàng</th>
                    <th>Điện thoại</th>
                    <th>Ngày đặt</th>
                    <th>Thanh toán</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($totalRows === 0): ?>
                    <tr><td colspan="8">Chưa có đơn hàng nào.</td></tr>
                <?php else: while ($o = mysqli_fetch_assoc($res)):
                    [$stLabel, $stBadge] = order_status_info($o['status']);
                ?>
                <tr>
                    <td><strong><?php echo e($o['order_code'] ?: ('#' . $o['id'])); ?></strong></td>
                    <td><?php echo e($o['customer_name']); ?></td>
                    <td><?php echo e($o['customer_phone']); ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($o['order_date'])); ?></td>
                    <td><?php echo e($o['payment_method']); ?></td>
                    <td style="font-weight:700;color:#dc2626;"><?php echo format_price($o['total_all']); ?></td>
                    <td><span class="badge <?php echo e($stBadge); ?>"><?php echo e($stLabel); ?></span></td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?mod=cart&act=detail&id=<?php echo (int)$o['id']; ?>" class="btn btn-primary btn-sm">Xem / Xử lý</a>
                        <a href="index.php?mod=cart&act=delete&id=<?php echo (int)$o['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa đơn hàng này?')">Xóa</a>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>

    <?php echo pagenav($baseUrl, $start, $totalRows, $perPage); ?>
</div>
<?php mysqli_stmt_close($dStmt); ?>
