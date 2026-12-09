<?php
if (!require_permission($conn, 'about')) return;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? 'Giới thiệu LaptopStore');
    $content = $_POST['content'] ?? '';

    $chk = mysqli_query($conn, "SELECT id FROM tbl_about LIMIT 1");
    $ok = false;
    if ($chk && mysqli_num_rows($chk) > 0) {
        $row = mysqli_fetch_assoc($chk);
        $aid = (int)$row['id'];
        $u = mysqli_prepare($conn, "UPDATE tbl_about SET title = ?, content = ?, updated_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($u, 'ssi', $title, $content, $aid);
        $ok = mysqli_stmt_execute($u);
        mysqli_stmt_close($u);
    } else {
        $i = mysqli_prepare($conn, "INSERT INTO tbl_about (title, content, updated_at) VALUES (?, ?, NOW())");
        mysqli_stmt_bind_param($i, 'ss', $title, $content);
        $ok = mysqli_stmt_execute($i);
        mysqli_stmt_close($i);
    }
    if ($ok) {
        set_flash('success', 'Đã cập nhật nội dung trang Giới thiệu.');
    } else {
        set_flash('danger', 'Không thể lưu thay đổi trang Giới thiệu.');
    }
    header('Location: index.php?mod=about');
    exit;
}

$about = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM tbl_about ORDER BY id ASC LIMIT 1"));
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Trang Giới thiệu</h2>
    </div>
    <form method="POST">
        <div class="form-group">
            <label>Tiêu đề</label>
            <input type="text" name="title" class="form-control" value="<?php echo e($about['title'] ?? 'Giới thiệu LaptopStore'); ?>" required />
        </div>
        <div class="form-group">
            <label>Nội dung giới thiệu</label>
            <textarea name="content" id="about_editor" rows="12" class="form-control"><?php echo e($about['content'] ?? ''); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
    </form>
</div>
<script>if (typeof CKEDITOR !== 'undefined') CKEDITOR.replace('about_editor');</script>
