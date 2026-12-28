<?php
if (empty($_SESSION['customer_id'])) {
    redirect_to('index.php?mod=customer&act=login');
}

$cid = (int)$_SESSION['customer_id'];
$oid = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($conn, "SELECT * FROM tbl_order WHERE id = ? AND id_customer = ?");
mysqli_stmt_bind_param($stmt, 'ii', $oid, $cid);
mysqli_stmt_execute($stmt);
$order = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$order):
?>
    <div class="panel">
        <div class="alert alert-danger">Không tìm thấy đơn hàng!</div>
        <a href="index.php?mod=customer&act=profile" class="btn btn-primary">Quay lại</a>
    </div>
<?php
    return;
endif;

// Cho phép khách hủy đơn khi trạng thái vẫn là 0 (Chờ xác nhận)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_order' && (int)$order['status'] === 0) {
    mysqli_begin_transaction($conn);
    try {
        $uOrder = mysqli_prepare($conn, "UPDATE tbl_order SET status = 4 WHERE id = ? AND id_customer = ? AND status = 0");
        mysqli_stmt_bind_param($uOrder, 'ii', $oid, $cid);
        mysqli_stmt_execute($uOrder);
        if (mysqli_stmt_affected_rows($uOrder) > 0) {
            $dRes = mysqli_query($conn, "SELECT id_product, quantity FROM tbl_order_detail WHERE id_order = $oid");
            while ($d = mysqli_fetch_assoc($dRes)) {
                $pid = (int)$d['id_product'];
                $q = (int)$d['quantity'];
                if ($pid > 0) {
                    mysqli_query($conn, "UPDATE tbl_product SET stock = stock + $q WHERE id = $pid");
                }
            }
        }
        mysqli_stmt_close($uOrder);
        mysqli_commit($conn);
        set_flash('info', 'Đã hủy đơn hàng thành công.');
    } catch (Exception $e) {
        mysqli_rollback($conn);
    }
    redirect_to('index.php?mod=customer&act=order_detail&id=' . $oid);
}

[$stLabel, $stBadge] = order_status_info($order['status']);
$itemsRes = mysqli_query($conn, "SELECT d.*, p.photo FROM tbl_order_detail d LEFT JOIN tbl_product p ON d.id_product = p.id WHERE d.id_order = $oid");
?>
<div class="panel">
    <div class="section-header">
        <h2 class="section-title">Chi Tiết Đơn Hàng: <?php echo e($order['order_code'] ?: ('#' . $order['id'])); ?></h2>
        <span class="badge <?php echo e($stBadge); ?>"><?php echo e($stLabel); ?></span>
    </div>

    <div style="background:#f8fafc;padding:16px;border-radius:8px;margin-bottom:18px;display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
        <div><strong>Người nhận:</strong> <?php echo e($order['customer_name']); ?></div>
        <div><strong>Điện thoại:</strong> <?php echo e($order['customer_phone']); ?></div>
        <div><strong>Email:</strong> <?php echo e($order['customer_email']); ?></div>
        <div><strong>Địa chỉ:</strong> <?php echo e($order['shipping_address']); ?></div>
        <div><strong>Ngày đặt:</strong> <?php echo date('d/m/Y H:i', strtotime($order['order_date'])); ?></div>
        <div><strong>Thanh toán:</strong> <?php echo e($order['payment_method']); ?></div>
        <?php if (!empty($order['note'])): ?>
            <div style="grid-column:1/-1;"><strong>Ghi chú:</strong> <?php echo e($order['note']); ?></div>
        <?php endif; ?>
    </div>

    <div class="table-wrap">
        <table class="data-table">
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
                                <img src="<?php echo e($item['photo']); ?>" alt="" style="width:54px;height:38px;object-fit:cover;border-radius:4px;" />
                            <?php endif; ?>
                            <?php if (!empty($item['id_product'])): ?>
                                <a href="index.php?mod=product&act=detail&id=<?php echo (int)$item['id_product']; ?>" style="font-weight:600;">
                                    <?php echo e($item['product_name']); ?>
                                </a>
                            <?php else: ?>
                                <span style="font-weight:600;"><?php echo e($item['product_name']); ?></span>
                            <?php endif; ?>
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

    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:20px;flex-wrap:wrap;gap:10px;">
        <div style="display:flex;gap:10px;">
            <a href="index.php?mod=customer&act=profile" class="btn btn-outline">&larr; Quay lại lịch sử đơn hàng</a>
            <?php if ((int)$order['status'] === 0): ?>
                <form method="POST" action="index.php?mod=customer&act=order_detail&id=<?php echo $oid; ?>" onsubmit="return confirm('Bạn chắc chắn muốn hủy đơn hàng này?')">
                    <input type="hidden" name="action" value="cancel_order" />
                    <button type="submit" class="btn btn-danger">Hủy đơn hàng</button>
                </form>
            <?php endif; ?>
        </div>
        <div style="font-size:18px;font-weight:800;">
            Tổng tiền: <span style="color:#ef4444;"><?php echo format_price($order['total_all']); ?></span>
        </div>
    </div>
</div>
