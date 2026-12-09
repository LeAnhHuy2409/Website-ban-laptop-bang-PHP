<?php
if (!require_permission($conn, 'member')) return;

$res = mysqli_query(
    $conn,
    "SELECT u.*, g.name AS group_name FROM tbl_user u LEFT JOIN tbl_group_user g ON u.id_group_user = g.id ORDER BY u.id ASC"
);
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Tài khoản Quản trị</h2>
        <div style="display:flex;gap:8px;">
            <a href="index.php?mod=member&act=password" class="btn btn-secondary btn-sm">Đổi mật khẩu cá nhân</a>
            <a href="index.php?mod=member&act=add" class="btn btn-primary btn-sm">+ Thêm quản trị viên</a>
        </div>
    </div>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Họ tên</th>
                    <th>Email</th>
                    <th>Nhóm quyền</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?php echo (int)$row['id']; ?></td>
                    <td><strong><?php echo e($row['username']); ?></strong></td>
                    <td><?php echo e($row['fullname']); ?></td>
                    <td><?php echo e($row['email']); ?></td>
                    <td><span class="badge badge-info"><?php echo e($row['group_name']); ?></span></td>
                    <td>
                        <?php if ((int)$row['status'] === 1): ?>
                            <span class="badge badge-success">Hoạt động</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Đã khóa</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="index.php?mod=member&act=edit&id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm">Sửa</a>
                        <?php if ((int)$row['id'] !== (int)$_SESSION['admin_id']): ?>
                            <a href="index.php?mod=member&act=delete&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa tài khoản này?')">Xóa</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
