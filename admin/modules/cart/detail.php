<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = mysqli_prepare($conn, "SELECT * FROM tbl_order WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$order) {
    echo '<div class="admin-card"><div class="alert alert-danger">Không tìm thấy đơn hàng!</div><a href="index.php?mod=cart" class="btn btn-secondary">Quay lại</a></div>';
    return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $newStatus = max(0, min(4, (int)$_POST['status']));
    $oldStatus = (int)$order['status'];

    if ($newStatus !== $oldStatus) {
        mysqli_begin_transaction($conn);
        try {
            $u = mysqli_prepare($conn, "UPDATE tbl_order SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($u, 'ii', $newStatus, $id);
            mysqli_stmt_execute($u);
            mysqli_stmt_close($u);

            // Hoàn kho nếu chuyển sang Đã hủy; trừ lại nếu khôi phục từ Đã hủy
            if ($oldStatus !== 4 && $newStatus === 4) {
                $dRes = mysqli_query($conn, "SELECT id_product, quantity FROM tbl_order_detail WHERE id_order = $id");
                while ($d = mysqli_fetch_assoc($dRes)) {
                    $pid = (int)$d['id_product'];
                    $q = (int)$d['quantity'];
                    if ($pid > 0) {
                        mysqli_query($conn, "UPDATE tbl_product SET stock = stock + $q WHERE id = $pid");
                    }
                }
            } elseif ($oldStatus === 4 && $newStatus !== 4) {
                $dRes = mysqli_query($conn, "SELECT id_product, quantity FROM tbl_order_detail WHERE id_order = $id");
                while ($d = mysqli_fetch_assoc($dRes)) {
                    $pid = (int)$d['id_product'];
                    $q = (int)$d['quantity'];
                    if ($pid > 0) {
                        mysqli_query($conn, "UPDATE tbl_product SET stock = GREATEST(0, stock - $q) WHERE id = $pid");
                    }
                }
            }
            mysqli_commit($conn);
            set_flash('success', 'Đã cập nhật trạng thái đơn hàng.');
        } catch (Exception $e) {
            mysqli_rollback($conn);
            set_flash('danger', 'Lỗi khi cập nhật trạng thái.');
        }
    }
    header('Location: index.php?mod=cart&act=detail&id=' . $id);
    exit;
}

[$stLabel, $stBadge] = order_status_info($order['status']);
$itemsRes = mysqli_query($conn, "SELECT d.*, p.photo FROM tbl_order_detail d LEFT JOIN tbl_product p ON d.id_product = p.id WHERE d.id_order = $id");
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Chi tiết Đơn hàng: <?php echo e($order['order_code'] ?: ('#' . $order['id'])); ?></h2>
        <a href="index.php?mod=cart" class="btn btn-secondary btn-sm">&larr; Danh sách đơn hàng</a>
    </div>

    <div style="background:#f8fafc;padding:16px;border-radius:8px;margin-bottom:18px;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px;">
        <div><strong>Khách hàng:</strong> <?php echo e($order['customer_name']); ?></div>
        <div><strong>Điện thoại:</strong> <?php echo e($order['customer_phone']); ?></div>
        <div><strong>Email:</strong> <?php echo e($order['customer_email']); ?></div>
        <div><strong>Địa chỉ:</strong> <?php echo e($order['shipping_address']); ?></div>
        <div><strong>Ngày đặt:</strong> <?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></div>
        <div><strong>Thanh toán:</strong> <?php echo e($order['payment_method']); ?></div>
        <div><strong>Trạng thái hiện tại:</strong> <span class="badge <?php echo e($stBadge); ?>"><?php echo e($stLabel); ?></span></div>
        <?php if (!empty($order['note'])): ?>
            <div style="grid-column:1/-1;"><strong>Ghi chú:</strong> <?php echo e($order['note']); ?></div>
        <?php endif; ?>
    </div>

    <form method="POST" style="display:flex;gap:10px;align-items:center;margin-bottom:20px;flex-wrap:wrap;">
        <label style="font-weight:700;">Cập nhật trạng thái:</label>
        <select name="status" class="form-control" style="max-width:240px;">
            <option value="0" <?php echo (int)$order['status'] === 0 ? 'selected' : ''; ?>>Chờ xác nhận</option>
            <option value="1" <?php echo (int)$order['status'] === 1 ? 'selected' : ''; ?>>Đang xử lý</option>
            <option value="2" <?php echo (int)$order['status'] === 2 ? 'selected' : ''; ?>>Đang giao hàng</option>
            <option value="3" <?php echo (int)$order['status'] === 3 ? 'selected' : ''; ?>>Hoàn thành</option>
            <option value="4" <?php echo (int)$order['status'] === 4 ? 'selected' : ''; ?>>Đã hủy</option>
        </select>
        <button type="submit" class="btn btn-primary">Lưu trạng thái</button>
    </form>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Đơn giá</th>
                    <th>Số lượng</th>
                    <th>Thành tiền</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = mysqli_fetch_assoc($itemsRes)): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <?php if (!empty($item['photo'])): ?>
                                <img src="../<?php echo e($item['photo']); ?>" alt="" style="width:52px;height:38px;object-fit:cover;border-radius:4px;" />
                            <?php endif; ?>
                            <strong><?php echo e($item['product_name']); ?></strong>
                        </div>
                    </td>
                    <td><?php echo format_price($item['price']); ?></td>
                    <td><?php echo (int)$item['quantity']; ?></td>
                    <td style="font-weight:700;"><?php echo format_price($item['total']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <div style="margin-top:16px;text-align:right;font-size:18px;font-weight:800;">
        Tổng giá trị đơn: <span style="color:#dc2626;"><?php echo format_price($order['total_all']); ?></span>
    </div>
</div>
