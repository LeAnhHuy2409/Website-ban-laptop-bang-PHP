<?php
$storeContact = get_store_contact_info($conn);
$custId = get_logged_in_customer_id($conn);
$errors = [];
$success = '';
$fullname = $_POST['fullname'] ?? ($_SESSION['customer_name'] ?? '');
$mobile = $_POST['mobile'] ?? '';
$email = $_POST['email'] ?? ($_SESSION['customer_email'] ?? '');
$address = $_POST['address'] ?? '';
$subject = $_POST['subject'] ?? '';
$content = $_POST['content'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($custId <= 0) {
        set_flash('warning', 'Vui lòng đăng nhập tài khoản để gửi liên hệ.');
        redirect_to('index.php?mod=customer&act=login');
    }

    $fullname = trim($fullname);
    $mobile = trim($mobile);
    $email = trim($email);
    $address = trim($address);
    $subject = trim($subject);
    $content = trim($content);

    if ($fullname === '') $errors[] = 'Vui lòng nhập họ và tên.';
    if ($mobile === '') $errors[] = 'Vui lòng nhập số điện thoại.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ.';
    if ($content === '') $errors[] = 'Vui lòng nhập nội dung liên hệ.';

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO tbl_contact (fullname, mobile, email, address, subject, content, status, post_date) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
        mysqli_stmt_bind_param($stmt, 'ssssss', $fullname, $mobile, $email, $address, $subject, $content);
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Gửi liên hệ thành công! Đội ngũ LaptopStore sẽ phản hồi bạn trong thời gian sớm nhất.';
            $subject = '';
            $content = '';
        } else {
            $errors[] = 'Có lỗi xảy ra khi gửi liên hệ, vui lòng thử lại.';
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<div class="panel">
    <div class="section-header">
        <h2 class="section-title">Liên Hệ &amp; Hỗ Trợ Khách Hàng</h2>
    </div>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?php echo e($success); ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div>
    <?php endif; ?>

    <div class="detail-grid" style="margin-bottom:0;">
        <?php if ($custId > 0): ?>
            <form method="POST" action="index.php?mod=contact">
                <div class="form-group">
                    <label>Họ và tên *</label>
                    <input type="text" name="fullname" class="form-control" value="<?php echo e($fullname); ?>" required />
                </div>
                <div class="form-group">
                    <label>Số điện thoại *</label>
                    <input type="text" name="mobile" class="form-control" value="<?php echo e($mobile); ?>" required />
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" class="form-control" value="<?php echo e($email); ?>" required />
                </div>
                <div class="form-group">
                    <label>Địa chỉ</label>
                    <input type="text" name="address" class="form-control" value="<?php echo e($address); ?>" />
                </div>
                <div class="form-group">
                    <label>Tiêu đề</label>
                    <input type="text" name="subject" class="form-control" value="<?php echo e($subject); ?>" placeholder="VD: Tư vấn chọn mua laptop..." />
                </div>
                <div class="form-group">
                    <label>Nội dung *</label>
                    <textarea name="content" rows="4" class="form-control" required><?php echo e($content); ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Gửi liên hệ</button>
            </form>
        <?php else: ?>
            <div style="background:#f8fafc;padding:20px;border-radius:10px;border:1px solid #e2e8f0;display:flex;flex-direction:column;justify-content:center;gap:14px;">
                <div class="alert alert-warning" style="margin-bottom:0;">
                    Vui lòng đăng nhập tài khoản để gửi liên hệ.
                </div>
                <p style="font-size:14px;color:#475569;line-height:1.6;">
                    Chỉ khách hàng đã đăng nhập tài khoản mới có thể gửi liên hệ đến LaptopStore. Nếu chưa có tài khoản, bạn có thể đăng ký ngay bên dưới.
                </p>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <a href="index.php?mod=customer&act=login" class="btn btn-primary">Đăng nhập</a>
                    <a href="index.php?mod=customer&act=register" class="btn btn-outline">Đăng ký tài khoản</a>
                </div>
            </div>
        <?php endif; ?>

        <div style="background:#f8fafc;padding:20px;border-radius:10px;border:1px solid #e2e8f0;">
            <h3 style="margin-bottom:12px;color:#0f172a;"><?php echo e($storeContact['title']); ?></h3>
            <p style="margin-bottom:10px;"><strong>Địa chỉ:</strong> <?php echo e($storeContact['address']); ?></p>
            <p style="margin-bottom:10px;"><strong>Hotline bán hàng:</strong> <?php echo e($storeContact['sales_hotline']); ?></p>
            <p style="margin-bottom:10px;"><strong>Hỗ trợ kỹ thuật &amp; Bảo hành:</strong> <?php echo e($storeContact['support_hotline']); ?></p>
            <p style="margin-bottom:10px;"><strong>Email:</strong> <?php echo e($storeContact['email']); ?></p>
            <p style="margin-bottom:10px;"><strong>Thời gian làm việc:</strong> <?php echo e($storeContact['working_hours']); ?></p>
        </div>
    </div>
</div>
