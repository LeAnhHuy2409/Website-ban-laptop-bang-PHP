<?php
if (empty($_SESSION['customer_id'])) {
    redirect_to('index.php?mod=customer&act=login');
}

$cid = (int)$_SESSION['customer_id'];

// Cập nhật thông tin hoặc đổi mật khẩu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_info') {
        $fullname = trim($_POST['fullname'] ?? '');
        $tel = trim($_POST['tel'] ?? '');
        $address = trim($_POST['address'] ?? '');
        if ($fullname !== '' && $tel !== '' && $address !== '') {
            $uStmt = mysqli_prepare($conn, "UPDATE tbl_customer SET fullname = ?, tel = ?, `add` = ? WHERE id = ?");
            mysqli_stmt_bind_param($uStmt, 'sssi', $fullname, $tel, $address, $cid);
            mysqli_stmt_execute($uStmt);
            mysqli_stmt_close($uStmt);
            $_SESSION['customer_name'] = $fullname;
            set_flash('success', 'Đã cập nhật thông tin tài khoản.');
        } else {
            set_flash('danger', 'Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ.');
        }
        redirect_to('index.php?mod=customer&act=profile');
    } elseif ($action === 'change_pass') {
        $oldPass = $_POST['old_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $newPass2 = $_POST['new_password2'] ?? '';

        $cStmt = mysqli_prepare($conn, "SELECT password FROM tbl_customer WHERE id = ?");
        mysqli_stmt_bind_param($cStmt, 'i', $cid);
        mysqli_stmt_execute($cStmt);
        $cur = mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt));
        mysqli_stmt_close($cStmt);

        if (!$cur || !verify_password($oldPass, $cur['password'])) {
            set_flash('danger', 'Mật khẩu hiện tại không đúng.');
        } elseif (strlen($newPass) < 6 || $newPass !== $newPass2) {
            set_flash('danger', 'Mật khẩu mới phải từ 6 ký tự và trùng khớp.');
        } else {
            $hash = hash_password($newPass);
            $pStmt = mysqli_prepare($conn, "UPDATE tbl_customer SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($pStmt, 'si', $hash, $cid);
            mysqli_stmt_execute($pStmt);
            mysqli_stmt_close($pStmt);
            set_flash('success', 'Đổi mật khẩu thành công.');
        }
        redirect_to('index.php?mod=customer&act=profile');
    }
}

$stmt = mysqli_prepare($conn, "SELECT * FROM tbl_customer WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $cid);
mysqli_stmt_execute($stmt);
$customer = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$oStmt = mysqli_prepare($conn, "SELECT * FROM tbl_order WHERE id_customer = ? ORDER BY order_date DESC");
mysqli_stmt_bind_param($oStmt, 'i', $cid);
mysqli_stmt_execute($oStmt);
$ordersRes = mysqli_stmt_get_result($oStmt);
?>
<div class="panel">
    <div class="section-header">
        <h2 class="section-title">Thông Tin Tài Khoản</h2>
    </div>
    <div class="detail-grid" style="margin-bottom:0;">
        <form method="POST" action="index.php?mod=customer&act=profile">
            <input type="hidden" name="action" value="update_info" />
            <h3 style="margin-bottom:12px;">Cập nhật hồ sơ</h3>
            <div class="form-group">
                <label>Email</label>
                <input type="text" class="form-control" value="<?php echo e($customer['email']); ?>" disabled />
            </div>
            <div class="form-group">
                <label>Họ và tên</label>
                <input type="text" name="fullname" class="form-control" value="<?php echo e($customer['fullname']); ?>" required />
            </div>
            <div class="form-group">
                <label>Số điện thoại</label>
                <input type="text" name="tel" class="form-control" value="<?php echo e($customer['tel']); ?>" required />
            </div>
            <div class="form-group">
                <label>Địa chỉ giao hàng mặc định</label>
                <input type="text" name="address" class="form-control" value="<?php echo e($customer['add']); ?>" required />
            </div>
            <button type="submit" class="btn btn-primary">Lưu thông tin</button>
        </form>

        <form method="POST" action="index.php?mod=customer&act=profile">
            <input type="hidden" name="action" value="change_pass" />
            <h3 style="margin-bottom:12px;">Đổi mật khẩu</h3>
            <div class="form-group">
                <label>Mật khẩu hiện tại</label>
                <input type="password" name="old_password" class="form-control" required />
            </div>
            <div class="form-group">
                <label>Mật khẩu mới (tối thiểu 6 ký tự)</label>
                <input type="password" name="new_password" class="form-control" required />
            </div>
            <div class="form-group">
                <label>Nhập lại mật khẩu mới</label>
                <input type="password" name="new_password2" class="form-control" required />
            </div>
            <button type="submit" class="btn btn-outline">Cập nhật mật khẩu</button>
        </form>
    </div>
</div>

<div class="panel">
    <div class="section-header">
        <h2 class="section-title">Lịch Sử Đơn Hàng</h2>
    </div>
    <?php if (!$ordersRes || mysqli_num_rows($ordersRes) === 0): ?>
        <div class="alert alert-info">Bạn chưa có đơn hàng nào.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Ngày đặt</th>
                        <th>Thanh toán</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($o = mysqli_fetch_assoc($ordersRes)):
                        [$stLabel, $stBadge] = order_status_info($o['status']);
                    ?>
                    <tr>
                        <td><strong><?php echo e($o['order_code'] ?: ('#' . $o['id'])); ?></strong></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($o['order_date'])); ?></td>
                        <td><?php echo e($o['payment_method']); ?></td>
                        <td style="font-weight:700;color:#ef4444;"><?php echo format_price($o['total_all']); ?></td>
                        <td><span class="badge <?php echo e($stBadge); ?>"><?php echo e($stLabel); ?></span></td>
                        <td>
                            <a href="index.php?mod=customer&act=order_detail&id=<?php echo (int)$o['id']; ?>" class="btn btn-outline btn-sm">Chi tiết</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php mysqli_stmt_close($oStmt); ?>
