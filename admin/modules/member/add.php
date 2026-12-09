<?php
if (!require_permission($conn, 'member')) return;

$groupsRes = mysqli_query($conn, "SELECT * FROM tbl_group_user ORDER BY id ASC");
$errors = [];

$username = trim($_POST['username'] ?? '');
$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$groupId = (int)($_POST['id_group_user'] ?? 1);
$status = isset($_POST['status']) ? (int)$_POST['status'] : 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass = $_POST['password'] ?? '';
    if ($username === '') $errors[] = 'Vui lòng nhập username.';
    if (strlen($pass) < 6) $errors[] = 'Mật khẩu tối thiểu 6 ký tự.';
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email không hợp lệ.';

    if (empty($errors)) {
        $hash = hash_password($pass);
        $stmt = mysqli_prepare($conn, "INSERT INTO tbl_user (username, fullname, password, id_group_user, email, status) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'sssisi', $username, $fullname, $hash, $groupId, $email, $status);
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            set_flash('success', 'Đã thêm tài khoản quản trị mới.');
            header('Location: index.php?mod=member&act=list');
            exit;
        }
        mysqli_stmt_close($stmt);
        $errors[] = 'Username đã tồn tại hoặc có lỗi xảy ra.';
    }
}
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Thêm Quản trị viên</h2>
        <a href="index.php?mod=member&act=list" class="btn btn-secondary btn-sm">&larr; Quay lại</a>
    </div>
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-grid">
            <div class="form-group">
                <label>Username *</label>
                <input type="text" name="username" class="form-control" value="<?php echo e($username); ?>" required />
            </div>
            <div class="form-group">
                <label>Mật khẩu * (tối thiểu 6 ký tự)</label>
                <input type="password" name="password" class="form-control" required />
            </div>
            <div class="form-group">
                <label>Họ và tên</label>
                <input type="text" name="fullname" class="form-control" value="<?php echo e($fullname); ?>" />
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" class="form-control" value="<?php echo e($email); ?>" required />
            </div>
            <div class="form-group">
                <label>Nhóm quyền</label>
                <select name="id_group_user" class="form-control">
                    <?php while ($g = mysqli_fetch_assoc($groupsRes)): ?>
                        <option value="<?php echo (int)$g['id']; ?>" <?php echo $groupId === (int)$g['id'] ? 'selected' : ''; ?>><?php echo e($g['name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Trạng thái</label>
                <select name="status" class="form-control">
                    <option value="1" <?php echo $status === 1 ? 'selected' : ''; ?>>Hoạt động</option>
                    <option value="0" <?php echo $status === 0 ? 'selected' : ''; ?>>Khóa</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-primary">Lưu tài khoản</button>
    </form>
</div>
