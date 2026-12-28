<?php
if (!require_permission($conn, 'member')) return;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = mysqli_prepare($conn, "SELECT * FROM tbl_admin WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
    echo '<div class="admin-card"><div class="alert alert-danger">Không tìm thấy tài khoản.</div><a href="index.php?mod=member&act=list" class="btn btn-secondary">Quay lại</a></div>';
    return;
}

$groupsRes = mysqli_query($conn, "SELECT * FROM tbl_group_admin ORDER BY id ASC");
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $groupId = (int)($_POST['id_group_user'] ?? 1);
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;
    $newPass = $_POST['password'] ?? '';

    if ($id === (int)$_SESSION['admin_id'] && $status !== 1) {
        $errors[] = 'Không thể tự khóa tài khoản đang đăng nhập.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }
    if ($newPass !== '' && strlen($newPass) < 6) {
        $errors[] = 'Mật khẩu mới phải từ 6 ký tự trở lên.';
    }
    if (empty($errors)) {
        $chkE = mysqli_prepare($conn, "SELECT id FROM tbl_admin WHERE LOWER(TRIM(email)) = LOWER(?) AND id != ? LIMIT 1");
        mysqli_stmt_bind_param($chkE, 'si', $email, $id);
        mysqli_stmt_execute($chkE);
        $eExists = mysqli_fetch_assoc(mysqli_stmt_get_result($chkE));
        mysqli_stmt_close($chkE);
        if ($eExists) {
            $errors[] = 'Email này đã được sử dụng cho tài khoản khác.';
        }
    }

    if (empty($errors)) {
        if ($newPass !== '') {
            $hash = hash_password($newPass);
            $uStmt = mysqli_prepare($conn, "UPDATE tbl_admin SET fullname = ?, email = ?, id_group_user = ?, status = ?, password = ? WHERE id = ?");
            mysqli_stmt_bind_param($uStmt, 'ssiisi', $fullname, $email, $groupId, $status, $hash, $id);
        } else {
            $uStmt = mysqli_prepare($conn, "UPDATE tbl_admin SET fullname = ?, email = ?, id_group_user = ?, status = ? WHERE id = ?");
            mysqli_stmt_bind_param($uStmt, 'ssiii', $fullname, $email, $groupId, $status, $id);
        }
        if (mysqli_stmt_execute($uStmt)) {
            mysqli_stmt_close($uStmt);
            if ($id === (int)$_SESSION['admin_id']) {
                $_SESSION['admin_name'] = $fullname !== '' ? $fullname : $user['username'];
                $_SESSION['admin_group'] = $groupId;
            }
            set_flash('success', 'Đã cập nhật thông tin tài khoản.');
            header('Location: index.php?mod=member&act=list');
            exit;
        }
        mysqli_stmt_close($uStmt);
        $errors[] = 'Không thể cập nhật thông tin tài khoản.';
    }
    $user['fullname'] = $fullname;
    $user['email'] = $email;
    $user['id_group_user'] = $groupId;
    $user['status'] = $status;
}
?>
<div class="admin-card" style="max-width:720px;">
    <div class="admin-card-header">
        <h2>Sửa tài khoản: <?php echo e($user['username']); ?></h2>
        <a href="index.php?mod=member&act=list" class="btn btn-secondary btn-sm">&larr; Quay lại</a>
    </div>
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-grid">
            <div class="form-group">
                <label>Username</label>
                <input type="text" class="form-control" value="<?php echo e($user['username']); ?>" disabled />
            </div>
            <div class="form-group">
                <label>Mật khẩu mới (bỏ trống nếu không đổi)</label>
                <?php echo render_password_input('password', 'Để trống nếu giữ nguyên', false); ?>
            </div>
            <div class="form-group">
                <label>Họ và tên</label>
                <input type="text" name="fullname" class="form-control" value="<?php echo e($user['fullname']); ?>" />
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" class="form-control" value="<?php echo e($user['email']); ?>" required />
            </div>
            <div class="form-group">
                <label>Nhóm quyền</label>
                <select name="id_group_user" class="form-control">
                    <?php while ($g = mysqli_fetch_assoc($groupsRes)): ?>
                        <option value="<?php echo (int)$g['id']; ?>" <?php echo (int)$user['id_group_user'] === (int)$g['id'] ? 'selected' : ''; ?>>
                            <?php echo e($g['name']); ?> (<?php echo e($g['permissions']); ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Trạng thái</label>
                <select name="status" class="form-control">
                    <option value="1" <?php echo (int)$user['status'] === 1 ? 'selected' : ''; ?>>Hoạt động</option>
                    <option value="0" <?php echo (int)$user['status'] === 0 ? 'selected' : ''; ?>>Khóa</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Cập nhật</button>
    </form>
</div>