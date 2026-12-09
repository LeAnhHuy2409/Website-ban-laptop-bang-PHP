<?php
if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    set_flash('warning', 'Giỏ hàng trống, vui lòng chọn sản phẩm trước khi thanh toán.');
    redirect_to('index.php?mod=cart');
}

$ids = array_map('intval', array_keys($_SESSION['cart']));
$idList = implode(',', $ids);
$cartItems = [];
$grandTotal = 0;

if ($idList !== '') {
    $res = mysqli_query($conn, "SELECT id, name, price, stock FROM tbl_product WHERE id IN ($idList)");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $pid = (int)$row['id'];
            $qty = max(1, (int)$_SESSION['cart'][$pid]);
            if ((int)$row['stock'] < $qty) {
                $qty = (int)$row['stock'];
            }
            if ($qty <= 0) continue;
            $sub = (float)$row['price'] * $qty;
            $grandTotal += $sub;
            $row['cart_qty'] = $qty;
            $row['subtotal'] = $sub;
            $cartItems[] = $row;
        }
    }
}

if (empty($cartItems)) {
    set_flash('danger', 'Các sản phẩm trong giỏ hiện đã hết hàng.');
    redirect_to('index.php?mod=cart');
}

$custId = !empty($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : null;
$custData = ['fullname' => '', 'email' => '', 'tel' => '', 'add' => ''];
if ($custId) {
    $cStmt = mysqli_prepare($conn, "SELECT fullname, email, tel, `add` FROM tbl_customer WHERE id = ?");
    mysqli_stmt_bind_param($cStmt, 'i', $custId);
    mysqli_stmt_execute($cStmt);
    if ($cRow = mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt))) {
        $custData = $cRow;
    }
    mysqli_stmt_close($cStmt);
}

$errors = [];
$orderSuccess = null;

$fullname = $_POST['customer_name'] ?? $custData['fullname'];
$email = $_POST['customer_email'] ?? $custData['email'];
$phone = $_POST['customer_phone'] ?? $custData['tel'];
$address = $_POST['shipping_address'] ?? $custData['add'];
$note = $_POST['note'] ?? '';
$paymentMethod = $_POST['payment_method'] ?? 'COD';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($fullname);
    $email = trim($email);
    $phone = trim($phone);
    $address = trim($address);
    $note = trim($note);

    if ($fullname === '') $errors[] = 'Vui lòng nhập họ tên người nhận.';
    if ($phone === '') $errors[] = 'Vui lòng nhập số điện thoại.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ.';
    if ($address === '') $errors[] = 'Vui lòng nhập địa chỉ giao hàng.';
    if (!in_array($paymentMethod, ['COD', 'Chuyển khoản'], true)) $paymentMethod = 'COD';

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            $orderCode = 'DH' . date('YmdHis') . rand(10, 99);
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO tbl_order (order_code, order_date, id_customer, customer_name, customer_email, customer_phone, shipping_address, note, payment_method, status, total_all) VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, 0, ?)"
            );
            mysqli_stmt_bind_param($stmt, 'sissssssd', $orderCode, $custId, $fullname, $email, $phone, $address, $note, $paymentMethod, $grandTotal);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception('Không thể tạo đơn hàng.');
            }
            $orderId = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $dStmt = mysqli_prepare($conn, "INSERT INTO tbl_order_detail (id_order, id_product, product_name, quantity, price, total) VALUES (?, ?, ?, ?, ?, ?)");
            $uStmt = mysqli_prepare($conn, "UPDATE tbl_product SET stock = stock - ? WHERE id = ? AND stock >= ?");

            foreach ($cartItems as $item) {
                $pid = (int)$item['id'];
                $pName = $item['name'];
                $q = (int)$item['cart_qty'];
                $p = (float)$item['price'];
                $sub = (float)$item['subtotal'];

                mysqli_stmt_bind_param($dStmt, 'iisidd', $orderId, $pid, $pName, $q, $p, $sub);
                if (!mysqli_stmt_execute($dStmt)) {
                    throw new Exception('Không thể lưu chi tiết đơn hàng.');
                }

                mysqli_stmt_bind_param($uStmt, 'iii', $q, $pid, $q);
                mysqli_stmt_execute($uStmt);
                if (mysqli_stmt_affected_rows($uStmt) === 0) {
                    throw new Exception('Sản phẩm "' . $pName . '" không đủ số lượng trong kho.');
                }
            }
            mysqli_stmt_close($dStmt);
            mysqli_stmt_close($uStmt);

            mysqli_commit($conn);
            unset($_SESSION['cart']);
            $orderSuccess = ['id' => $orderId, 'code' => $orderCode, 'total' => $grandTotal];
        } catch (Exception $ex) {
            mysqli_rollback($conn);
            $errors[] = $ex->getMessage();
        }
    }
}
?>
<div class="panel">
    <div class="steps-bar">
        <span class="step-pill done">&#10003; 1. Giỏ hàng</span>
        <span>&rarr;</span>
        <span class="step-pill <?php echo $orderSuccess ? 'done' : 'active'; ?>"><?php echo $orderSuccess ? '&#10003; ' : ''; ?>2. Thông tin đặt hàng</span>
        <span>&rarr;</span>
        <span class="step-pill <?php echo $orderSuccess ? 'active' : ''; ?>">3. Hoàn tất</span>
    </div>
    <div class="section-header">
        <h2 class="section-title">Thanh Toán &amp; Đặt Hàng</h2>
    </div>

    <?php if ($orderSuccess): ?>
        <div class="alert alert-success">
            <h3>Đặt hàng thành công!</h3>
            <p>Mã đơn hàng của bạn là: <strong><?php echo e($orderSuccess['code']); ?></strong></p>
            <p>Tổng giá trị: <strong><?php echo format_price($orderSuccess['total']); ?></strong></p>
            <p>Cảm ơn bạn đã mua sắm tại LaptopStore. Chúng tôi sẽ liên hệ xác nhận trong thời gian sớm nhất.</p>
        </div>
        <div style="display:flex;gap:10px;">
            <a href="index.php?mod=product" class="btn btn-primary">Tiếp tục mua sắm</a>
            <?php if ($custId): ?>
                <a href="index.php?mod=customer&act=order_detail&id=<?php echo (int)$orderSuccess['id']; ?>" class="btn btn-outline">Xem chi tiết đơn hàng</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div>
        <?php endif; ?>

        <div class="detail-grid" style="margin-bottom:0;">
            <form method="POST" action="index.php?mod=cart&act=checkout">
                <h3 style="margin-bottom:12px;">Thông tin người nhận</h3>
                <div class="form-group">
                    <label>Họ và tên *</label>
                    <input type="text" name="customer_name" class="form-control" value="<?php echo e($fullname); ?>" required />
                </div>
                <div class="form-group">
                    <label>Số điện thoại *</label>
                    <input type="text" name="customer_phone" class="form-control" value="<?php echo e($phone); ?>" required />
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="customer_email" class="form-control" value="<?php echo e($email); ?>" required />
                </div>
                <div class="form-group">
                    <label>Địa chỉ nhận hàng *</label>
                    <input type="text" name="shipping_address" class="form-control" value="<?php echo e($address); ?>" required />
                </div>
                <div class="form-group">
                    <label>Phương thức thanh toán</label>
                    <select name="payment_method" class="form-control">
                        <option value="COD" <?php echo $paymentMethod === 'COD' ? 'selected' : ''; ?>>Thanh toán khi nhận hàng (COD)</option>
                        <option value="Chuyển khoản" <?php echo $paymentMethod === 'Chuyển khoản' ? 'selected' : ''; ?>>Chuyển khoản ngân hàng</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Ghi chú đơn hàng</label>
                    <textarea name="note" rows="3" class="form-control" placeholder="VD: Giao giờ hành chính, cài sẵn phần mềm..."><?php echo e($note); ?></textarea>
                </div>
                <button type="submit" class="btn btn-success btn-block">Xác nhận đặt hàng (<?php echo format_price($grandTotal); ?>)</button>
            </form>

            <div style="background:#f8fafc;padding:18px;border-radius:10px;border:1px solid #e2e8f0;">
                <h3 style="margin-bottom:12px;">Tóm tắt đơn hàng</h3>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Laptop</th>
                            <th>SL</th>
                            <th>Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cartItems as $item): ?>
                        <tr>
                            <td><?php echo e($item['name']); ?></td>
                            <td><?php echo (int)$item['cart_qty']; ?></td>
                            <td style="font-weight:600;"><?php echo format_price($item['subtotal']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:16px;font-size:16px;display:flex;justify-content:space-between;font-weight:800;">
                    <span>Tổng cộng:</span>
                    <span style="color:#ef4444;"><?php echo format_price($grandTotal); ?></span>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
