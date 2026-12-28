<?php
if (!require_permission($conn, 'member')) return;

$groupFilter = isset($_GET['group']) ? (int)$_GET['group'] : 0;
$groupsRes = mysqli_query($conn, "SELECT * FROM tbl_group_admin ORDER BY id ASC");

if ($groupFilter > 0) {
    $stmt = mysqli_prepare(
        $conn,
        "SELECT u.*, g.name AS group_name, g.permissions
         FROM tbl_admin u
         LEFT JOIN tbl_group_admin g ON u.id_group_user = g.id
         WHERE u.id_group_user = ?
         ORDER BY u.id ASC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $groupFilter);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
} else {
    $stmt = null;
    $res = mysqli_query(
        $conn,
        "SELECT u.*, g.name AS group_name, g.permissions
         FROM tbl_admin u
         LEFT JOIN tbl_group_admin g ON u.id_group_user = g.id
         ORDER BY u.id ASC"
    );
}
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Tài khoản Quản trị</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="index.php?mod=member&act=groups" class="btn btn-secondary btn-sm">Nhóm quyền (RBAC)</a>
            <a href="index.php?mod=member&act=password" class="btn btn-secondary btn-sm">Đổi mật khẩu cá nhân</a>
            <a href="index.php?mod=member&act=add" class="btn btn-primary btn-sm">+ Thêm quản trị viên</a>
        </div>
    </div>

    <form method="GET" action="index.php" style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;">
        <input type="hidden" name="mod" value="member" />
        <input type="hidden" name="act" value="list" />
        <select name="group" class="form-control" style="max-width:260px;">
            <option value="0">-- Tất cả nhóm quyền --</option>
            <?php if ($groupsRes): while ($g = mysqli_fetch_assoc($groupsRes)): ?>
                <option value="<?php echo (int)$g['id']; ?>" <?php echo $groupFilter === (int)$g['id'] ? 'selected' : ''; ?>>
                    <?php echo e($g['name']); ?> (<?php echo e($g['permissions']); ?>)
                </option>
            <?php endwhile; endif; ?>
        </select>
        <button type="submit" class="btn btn-secondary">Lọc theo nhóm</button>
    </form>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Nhóm quyền</th>
                    <th>Quyền hạn</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$res || mysqli_num_rows($res) === 0): ?>
                    <tr><td colspan="8">Không có tài khoản quản trị nào thuộc nhóm này.</td></tr>
                <?php else: while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?php echo (int)$row['id']; ?></td>
                    <td><strong><?php echo e($row['username']); ?></strong></td>
                    <td><?php echo e($row['fullname']); ?></td>
                    <td><?php echo e($row['email']); ?></td>
                    <td><span class="badge badge-info"><?php echo e($row['group_name']); ?></span></td>
                    <td><code><?php echo e($row['permissions'] ?? ''); ?></code></td>
                    <td>
                        <?php if ((int)$row['status'] === 1): ?>
                            <span class="badge badge-success">Hoạt động</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Đã khóa</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?mod=member&act=edit&id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm">Sửa</a>
                        <?php if ((int)$row['id'] !== (int)$_SESSION['admin_id']): ?>
                            <a href="index.php?mod=member&act=toggle&id=<?php echo (int)$row['id']; ?>" class="btn btn-secondary btn-sm">
                                <?php echo (int)$row['status'] === 1 ? 'Khóa' : 'Mở khóa'; ?>
                            </a>
                            <a href="index.php?mod=member&act=delete&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa tài khoản này?')">Xóa</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php if ($stmt) mysqli_stmt_close($stmt); ?>