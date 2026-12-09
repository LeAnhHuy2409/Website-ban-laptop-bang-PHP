<?php
$errors = [];
$success = '';
$fullname = $_POST['fullname'] ?? ($_SESSION['customer_name'] ?? '');
$mobile = $_POST['mobile'] ?? '';
$email = $_POST['email'] ?? ($_SESSION['customer_email'] ?? '');
$address = $_POST['address'] ?? '';
$subject = $_POST['subject'] ?? '';
$content = $_POST['content'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

        <div style="background:#f8fafc;padding:20px;border-radius:10px;border:1px solid #e2e8f0;">
            <h3 style="margin-bottom:12px;color:#0f172a;">Thông tin Showroom LaptopStore</h3>
            <p style="margin-bottom:10px;"><strong>Địa chỉ:</strong> Số 298 Cầu Diễn, Bắc Từ Liêm, Hà Nội</p>
            <p style="margin-bottom:10px;"><strong>Hotline bán hàng:</strong> 1900 6868</p>
            <p style="margin-bottom:10px;"><strong>Hỗ trợ kỹ thuật &amp; Bảo hành:</strong> 0912 184 155</p>
            <p style="margin-bottom:10px;"><strong>Email:</strong> support@laptopstore.vn</p>
            <p style="margin-bottom:10px;"><strong>Thời gian làm việc:</strong> 08:00 - 21:30 (Tất cả các ngày trong tuần)</p>
        </div>
    </div>
</div>
