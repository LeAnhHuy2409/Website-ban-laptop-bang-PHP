<?php
if (!require_permission($conn, 'customer')) return;
ensure_customer_columns($conn);

$act = $_GET['act'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($act === 'toggle' && $id > 0) {
    $tStmt = mysqli_prepare($conn, "UPDATE tbl_customer SET active = IF(active = 1, 0, 1) WHERE id = ?");
    mysqli_stmt_bind_param($tStmt, 'i', $id);
    if (mysqli_stmt_execute($tStmt)) {
        set_flash('success', 'Đã thay đổi trạng thái tài khoản khách hàng.');
    } else {
        set_flash('danger', 'Không thể cập nhật trạng thái khách hàng.');
    }
    mysqli_stmt_close($tStmt);
    header('Location: index.php?mod=customer');
    exit;
}

if ($act === 'delete' && $id > 0) {
    mysqli_begin_transaction($conn);
    try {
        $uOrd = mysqli_prepare($conn, "UPDATE tbl_order SET id_customer = NULL WHERE id_customer = ?");
        mysqli_stmt_bind_param($uOrd, 'i', $id);
        if (!mysqli_stmt_execute($uOrd)) {
            throw new Exception('Không thể cập nhật đơn hàng liên quan.');
        }
        mysqli_stmt_close($uOrd);

        $dStmt = mysqli_prepare($conn, "DELETE FROM tbl_customer WHERE id = ?");
        mysqli_stmt_bind_param($dStmt, 'i', $id);
        if (!mysqli_stmt_execute($dStmt)) {
            throw new Exception('Không thể xóa khách hàng.');
        }
        $deleted = mysqli_stmt_affected_rows($dStmt);
        mysqli_stmt_close($dStmt);

        mysqli_commit($conn);
        if ($deleted > 0) {
            set_flash('info', 'Đã xóa tài khoản khách hàng.');
        } else {
            set_flash('danger', 'Không tìm thấy khách hàng để xóa.');
        }
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        set_flash('danger', $ex->getMessage());
    }
    header('Location: index.php?mod=customer');
    exit;
}

if ($act === 'add' || $act === 'edit') {
    $isEdit = ($act === 'edit');
    $cust = [
        'username' => '',
        'fullname' => '',
        'email' => '',
        'tel' => '',
        'add' => '',
        'active' => 1,
    ];

    if ($isEdit) {
        $s = mysqli_prepare($conn, "SELECT * FROM tbl_customer WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($s, 'i', $id);
        mysqli_stmt_execute($s);
        $found = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
        mysqli_stmt_close($s);
        if (!$found) {
            echo '<div class="admin-card"><div class="alert alert-danger">Không tìm thấy khách hàng!</div><a href="index.php?mod=customer" class="btn btn-secondary">Quay lại</a></div>';
            return;
        }
        $cust = $found;
    }

    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $cust['username'] = trim($_POST['username'] ?? '');
        $cust['fullname'] = trim($_POST['fullname'] ?? '');
        $cust['email'] = trim($_POST['email'] ?? '');
        $cust['tel'] = trim($_POST['tel'] ?? '');
        $cust['add'] = trim($_POST['add'] ?? '');
        $cust['active'] = isset($_POST['active']) ? (int)$_POST['active'] : 1;
        $pass = $_POST['password'] ?? '';

        if ($cust['fullname'] === '') {
            $errors[] = 'Vui lòng nhập họ và tên.';
        }
        if ($cust['email'] === '' || !filter_var($cust['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        }
        if ($cust['username'] !== '' && !preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $cust['username'])) {
            $errors[] = 'Tên đăng nhập chỉ được gồm chữ, số, dấu chấm, gạch dưới, gạch ngang (3-50 ký tự).';
        }
        if ($cust['tel'] === '') {
            $errors[] = 'Vui lòng nhập số điện thoại.';
        }
        if ($cust['add'] === '') {
            $errors[] = 'Vui lòng nhập địa chỉ.';
        }
        if (!$isEdit && strlen($pass) < 6) {
            $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        }
        if ($isEdit && $pass !== '' && strlen($pass) < 6) {
            $errors[] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
        }

        if (empty($errors)) {
            $chkEmail = mysqli_prepare($conn, "SELECT id FROM tbl_customer WHERE LOWER(TRIM(email)) = LOWER(?) AND id != ? LIMIT 1");
            mysqli_stmt_bind_param($chkEmail, 'si', $cust['email'], $id);
            mysqli_stmt_execute($chkEmail);
            $emailExists = mysqli_fetch_assoc(mysqli_stmt_get_result($chkEmail));
            mysqli_stmt_close($chkEmail);
            if ($emailExists) {
                $errors[] = 'Email này đã được sử dụng cho tài khoản khác.';
            }
        }

        if (empty($errors) && $cust['username'] !== '') {
            $chkUser = mysqli_prepare($conn, "SELECT id FROM tbl_customer WHERE LOWER(TRIM(username)) = LOWER(?) AND id != ? LIMIT 1");
            mysqli_stmt_bind_param($chkUser, 'si', $cust['username'], $id);
            mysqli_stmt_execute($chkUser);
            $userExists = mysqli_fetch_assoc(mysqli_stmt_get_result($chkUser));
            mysqli_stmt_close($chkUser);
            if ($userExists) {
                $errors[] = 'Tên đăng nhập này đã được sử dụng.';
            }
        }

        if (empty($errors)) {
            $usernameVal = $cust['username'] !== '' ? $cust['username'] : null;
            if ($isEdit) {
                if ($pass !== '') {
                    $hash = hash_password($pass);
                    $uStmt = mysqli_prepare($conn, "UPDATE tbl_customer SET username = ?, fullname = ?, email = ?, tel = ?, `add` = ?, active = ?, password = ? WHERE id = ?");
                    mysqli_stmt_bind_param($uStmt, 'sssssisi', $usernameVal, $cust['fullname'], $cust['email'], $cust['tel'], $cust['add'], $cust['active'], $hash, $id);
                } else {
                    $uStmt = mysqli_prepare($conn, "UPDATE tbl_customer SET username = ?, fullname = ?, email = ?, tel = ?, `add` = ?, active = ? WHERE id = ?");
                    mysqli_stmt_bind_param($uStmt, 'sssssii', $usernameVal, $cust['fullname'], $cust['email'], $cust['tel'], $cust['add'], $cust['active'], $id);
                }
                if (mysqli_stmt_execute($uStmt)) {
                    mysqli_stmt_close($uStmt);
                    set_flash('success', 'Đã cập nhật thông tin khách hàng.');
                    header('Location: index.php?mod=customer');
                    exit;
                }
                mysqli_stmt_close($uStmt);
                $errors[] = 'Không thể cập nhật thông tin khách hàng.';
            } else {
                $hash = hash_password($pass);
                $iStmt = mysqli_prepare($conn, "INSERT INTO tbl_customer (username, fullname, email, password, tel, `add`, register_date, active) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");
                mysqli_stmt_bind_param($iStmt, 'ssssssi', $usernameVal, $cust['fullname'], $cust['email'], $hash, $cust['tel'], $cust['add'], $cust['active']);
                if (mysqli_stmt_execute($iStmt)) {
                    mysqli_stmt_close($iStmt);
                    set_flash('success', 'Đã thêm tài khoản khách hàng mới.');
                    header('Location: index.php?mod=customer');
                    exit;
                }
                mysqli_stmt_close($iStmt);
                $errors[] = 'Không thể thêm khách hàng mới.';
            }
        }
    }
?>
<div class="admin-card" style="max-width:720px;">
    <div class="admin-card-header">
        <h2><?php echo $isEdit ? 'Sửa thông tin Khách hàng' : 'Thêm Khách hàng mới'; ?></h2>
        <a href="index.php?mod=customer" class="btn btn-secondary btn-sm">&larr; Quay lại danh sách</a>
    </div>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="form-grid">
            <div class="form-group">
                <label>Tên đăng nhập (tuỳ chọn)</label>
                <input type="text" name="username" class="form-control" value="<?php echo e($cust['username'] ?? ''); ?>" placeholder="VD: khachhang3" />
            </div>
            <div class="form-group">
                <label>Họ và tên *</label>
                <input type="text" name="fullname" class="form-control" value="<?php echo e($cust['fullname'] ?? ''); ?>" required />
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" class="form-control" value="<?php echo e($cust['email'] ?? ''); ?>" required />
            </div>
            <div class="form-group">
                <label>Số điện thoại *</label>
                <input type="text" name="tel" class="form-control" value="<?php echo e($cust['tel'] ?? ''); ?>" required />
            </div>
            <div class="form-group">
                <label>Mật khẩu <?php echo $isEdit ? '(bỏ trống nếu không đổi)' : '* (tối thiểu 6 ký tự)'; ?></label>
                <input type="password" name="password" class="form-control" <?php echo $isEdit ? '' : 'required'; ?> />
            </div>
            <div class="form-group">
                <label>Trạng thái</label>
                <select name="active" class="form-control">
                    <option value="1" <?php echo (int)($cust['active'] ?? 1) === 1 ? 'selected' : ''; ?>>Hoạt động</option>
                    <option value="0" <?php echo (int)($cust['active'] ?? 1) === 0 ? 'selected' : ''; ?>>Đã khóa</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label>Địa chỉ *</label>
            <input type="text" name="add" class="form-control" value="<?php echo e($cust['add'] ?? ''); ?>" required />
        </div>
        <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'Cập nhật khách hàng' : 'Thêm khách hàng'; ?></button>
    </form>
</div>
<?php
    return;
}

$res = mysqli_query(
    $conn,
    "SELECT c.*, COUNT(o.id) AS order_count, COALESCE(SUM(o.total_all), 0) AS total_spent
     FROM tbl_customer c
     LEFT JOIN tbl_order o ON c.id = o.id_customer AND o.status != 4
     GROUP BY c.id
     ORDER BY c.id DESC"
);
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Khách hàng</h2>
        <a href="index.php?mod=customer&act=add" class="btn btn-primary btn-sm">+ Thêm khách hàng</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tài khoản</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Điện thoại</th>
                    <th>Địa chỉ</th>
                    <th>Số đơn / Chi tiêu</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$res || mysqli_num_rows($res) === 0): ?>
                    <tr><td colspan="9">Chưa có khách hàng nào.</td></tr>
                <?php else: while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?php echo (int)$row['id']; ?></td>
                    <td><code><?php echo e($row['username'] ?: '-'); ?></code></td>
                    <td><strong><?php echo e($row['fullname'] ?: '(Chưa cập nhật)'); ?></strong></td>
                    <td><?php echo e($row['email']); ?></td>
                    <td><?php echo e($row['tel']); ?></td>
                    <td><?php echo e($row['add']); ?></td>
                    <td>
                        <strong><?php echo (int)$row['order_count']; ?> đơn</strong><br />
                        <span style="font-size:12px;color:#dc2626;"><?php echo format_price($row['total_spent']); ?></span>
                    </td>
                    <td>
                        <?php if ((int)$row['active'] === 1): ?>
                            <span class="badge badge-success">Hoạt động</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Đã khóa</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?mod=customer&act=edit&id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm">Sửa</a>
                        <a href="index.php?mod=customer&act=toggle&id=<?php echo (int)$row['id']; ?>" class="btn btn-secondary btn-sm">
                            <?php echo (int)$row['active'] === 1 ? 'Khóa' : 'Mở khóa'; ?>
                        </a>
                        <a href="index.php?mod=customer&act=delete&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa tài khoản khách hàng này?')">Xóa</a>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
