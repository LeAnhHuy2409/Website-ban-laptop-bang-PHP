<?php
if (!require_permission($conn, 'contact')) return;

$act = $_GET['act'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($act === 'delete' && $id > 0) {
    $s = mysqli_prepare($conn, "DELETE FROM tbl_contact WHERE id = ?");
    mysqli_stmt_bind_param($s, 'i', $id);
    if (mysqli_stmt_execute($s) && mysqli_stmt_affected_rows($s) > 0) {
        set_flash('info', 'Đã xóa liên hệ.');
    } else {
        set_flash('danger', 'Không thể xóa liên hệ.');
    }
    mysqli_stmt_close($s);
    header('Location: index.php?mod=contact');
    exit;
}

if ($act === 'mark' && $id > 0) {
    $m = mysqli_prepare($conn, "UPDATE tbl_contact SET status = IF(status = 1, 0, 1) WHERE id = ?");
    mysqli_stmt_bind_param($m, 'i', $id);
    if (mysqli_stmt_execute($m)) {
        set_flash('success', 'Đã cập nhật trạng thái liên hệ.');
    } else {
        set_flash('danger', 'Không thể cập nhật trạng thái liên hệ.');
    }
    mysqli_stmt_close($m);
    header('Location: index.php?mod=contact');
    exit;
}

$res = mysqli_query($conn, "SELECT * FROM tbl_contact ORDER BY post_date DESC");
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Liên hệ từ khách hàng</h2>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Khách hàng</th>
                    <th>Liên hệ</th>
                    <th>Tiêu đề &amp; Nội dung</th>
                    <th>Ngày gửi</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$res || mysqli_num_rows($res) === 0): ?>
                    <tr><td colspan="7">Chưa có liên hệ nào.</td></tr>
                <?php else: while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?php echo (int)$row['id']; ?></td>
                    <td>
                        <strong><?php echo e($row['fullname']); ?></strong>
                        <div style="font-size:12px;color:#64748b;"><?php echo e($row['address']); ?></div>
                    </td>
                    <td>
                        <?php echo e($row['mobile']); ?><br />
                        <span style="font-size:12px;color:#64748b;"><?php echo e($row['email']); ?></span>
                    </td>
                    <td style="max-width:340px;">
                        <?php if (!empty($row['subject'])): ?>
                            <strong><?php echo e($row['subject']); ?></strong><br />
                        <?php endif; ?>
                        <span style="font-size:13px;color:#334155;"><?php echo nl2br(e($row['content'])); ?></span>
                    </td>
                    <td><?php echo date('d/m/Y H:i', strtotime($row['post_date'])); ?></td>
                    <td>
                        <?php if ((int)$row['status'] === 1): ?>
                            <span class="badge badge-success">Đã phản hồi</span>
                        <?php else: ?>
                            <span class="badge badge-warning">Chờ xử lý</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?mod=contact&act=mark&id=<?php echo (int)$row['id']; ?>" class="btn btn-primary btn-sm">
                            <?php echo (int)$row['status'] === 1 ? 'Đánh dấu chưa xử lý' : 'Đã phản hồi'; ?>
                        </a>
                        <a href="index.php?mod=contact&act=delete&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa liên hệ này?')">Xóa</a>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
