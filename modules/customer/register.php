<?php
ensure_customer_columns($conn);

if (!empty($_SESSION['customer_id'])) {
    redirect_to('index.php?mod=customer&act=profile');
}

$errors = [];
$username = trim($_POST['username'] ?? '');
$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$tel = trim($_POST['tel'] ?? '');
$address = trim($_POST['address'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($fullname === '') $errors[] = 'Vui lòng nhập họ và tên.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ.';
    if ($username !== '' && !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $username)) {
        $errors[] = 'Tên đăng nhập chỉ được gồm chữ, số, dấu chấm, gạch dưới, gạch ngang (3-50 ký tự).';
    }
    if ($tel === '') $errors[] = 'Vui lòng nhập số điện thoại.';
    if ($address === '') $errors[] = 'Vui lòng nhập địa chỉ.';
    if (strlen($pass) < 6) $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
    if ($pass !== $pass2) $errors[] = 'Mật khẩu nhập lại không khớp.';

    if (empty($errors)) {
        $chk = mysqli_prepare($conn, "SELECT id FROM tbl_customer WHERE LOWER(TRIM(email)) = LOWER(?) LIMIT 1");
        mysqli_stmt_bind_param($chk, 's', $email);
        mysqli_stmt_execute($chk);
        $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
        mysqli_stmt_close($chk);

        if ($exists) {
            $errors[] = 'Email này đã được đăng ký tài khoản.';
        } elseif ($username !== '') {
            $uChk = mysqli_prepare($conn, "SELECT id FROM tbl_customer WHERE LOWER(TRIM(username)) = LOWER(?) LIMIT 1");
            mysqli_stmt_bind_param($uChk, 's', $username);
            mysqli_stmt_execute($uChk);
            $uExists = mysqli_fetch_assoc(mysqli_stmt_get_result($uChk));
            mysqli_stmt_close($uChk);
            if ($uExists) {
                $errors[] = 'Tên đăng nhập này đã được sử dụng.';
            }
        }

        if (empty($errors)) {
            $hash = hash_password($pass);
            $usernameVal = $username !== '' ? $username : null;
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO tbl_customer (username, fullname, email, password, tel, `add`, register_date, active) VALUES (?, ?, ?, ?, ?, ?, NOW(), 1)"
            );
            mysqli_stmt_bind_param($stmt, 'ssssss', $usernameVal, $fullname, $email, $hash, $tel, $address);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                set_flash('success', 'Đăng ký tài khoản thành công! Vui lòng đăng nhập để sử dụng tài khoản.');
                redirect_to('index.php?mod=customer&act=login');
            }
            mysqli_stmt_close($stmt);
            $errors[] = 'Không thể tạo tài khoản, vui lòng thử lại.';
        }
    }
}
?>
<div class="panel" style="max-width:520px;margin:0 auto;">
    <div class="section-header">
        <h2 class="section-title">Đăng Ký Tài Khoản</h2>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php?mod=customer&act=register">
        <div class="form-group">
            <label>Tên đăng nhập (tuỳ chọn)</label>
            <input type="text" name="username" class="form-control" value="<?php echo e($username); ?>" placeholder="VD: nguyenvanan" />
        </div>
        <div class="form-group">
            <label>Họ và tên *</label>
            <input type="text" name="fullname" class="form-control" value="<?php echo e($fullname); ?>" required />
        </div>
        <div class="form-group">
            <label>Email *</label>
            <input type="email" name="email" class="form-control" value="<?php echo e($email); ?>" required />
        </div>
        <div class="form-group">
            <label>Số điện thoại *</label>
            <input type="text" name="tel" class="form-control" value="<?php echo e($tel); ?>" required />
        </div>
        <div class="form-group">
            <label>Địa chỉ *</label>
            <input type="text" name="address" class="form-control" value="<?php echo e($address); ?>" required />
        </div>
        <div class="form-group">
            <label>Mật khẩu * (tối thiểu 6 ký tự)</label>
            <?php echo render_password_input('password'); ?>
        </div>
        <div class="form-group">
            <label>Nhập lại mật khẩu *</label>
            <?php echo render_password_input('password2'); ?>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Đăng ký tài khoản</button>
    </form>

    <div style="margin-top:16px;text-align:center;font-size:13px;color:#64748b;">
        Đã có tài khoản? <a href="index.php?mod=customer&act=login" style="color:#2563eb;font-weight:600;">Đăng nhập</a>
    </div>
</div>
