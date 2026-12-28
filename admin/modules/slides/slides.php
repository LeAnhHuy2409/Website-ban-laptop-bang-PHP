<?php
if (!require_permission($conn, 'slides')) return;

$act = $_GET['act'] ?? 'list';
if ($act === 'delete') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id > 0) {
        $s = mysqli_prepare($conn, "DELETE FROM tbl_slides WHERE id = ?");
        mysqli_stmt_bind_param($s, 'i', $id);
        if (mysqli_stmt_execute($s) && mysqli_stmt_affected_rows($s) > 0) {
            set_flash('info', 'Đã xóa slide.');
        } else {
            set_flash('danger', 'Không thể xóa slide.');
        }
        mysqli_stmt_close($s);
    }
    header('Location: index.php?mod=slides');
    exit;
}

if ($act === 'add' || $act === 'edit') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $slide = ['title' => '', 'photo' => 'images/slides/slide-gaming.svg', 'sumary' => '', 'link' => 'index.php?mod=product'];
    if ($act === 'edit' && $id > 0) {
        $s = mysqli_prepare($conn, "SELECT * FROM tbl_slides WHERE id = ?");
        mysqli_stmt_bind_param($s, 'i', $id);
        mysqli_stmt_execute($s);
        $r = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
        mysqli_stmt_close($s);
        if (!$r) {
            echo '<div class="admin-card"><div class="alert alert-danger">Không tìm thấy slide!</div><a href="index.php?mod=slides" class="btn btn-secondary">Quay lại</a></div>';
            return;
        }
        $slide = $r;
    }
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $slide['title'] = trim($_POST['title'] ?? '');
        $slide['photo'] = trim($_POST['photo'] ?? $slide['photo']);
        $slide['sumary'] = trim($_POST['sumary'] ?? '');
        $slide['link'] = trim($_POST['link'] ?? '');

        if ($slide['title'] === '') $errors[] = 'Vui lòng nhập tiêu đề slide.';
        $up = upload_image('photo_file', 'slides', 'slide_');
        if (!$up['ok']) $errors[] = $up['error'];
        elseif ($up['path'] !== null) $slide['photo'] = $up['path'];

        if (empty($errors)) {
            if ($act === 'edit' && $id > 0) {
                $u = mysqli_prepare($conn, "UPDATE tbl_slides SET title=?, photo=?, sumary=?, link=? WHERE id=?");
                mysqli_stmt_bind_param($u, 'ssssi', $slide['title'], $slide['photo'], $slide['sumary'], $slide['link'], $id);
                if (mysqli_stmt_execute($u)) {
                    mysqli_stmt_close($u);
                    set_flash('success', 'Đã cập nhật slide.');
                    header('Location: index.php?mod=slides');
                    exit;
                }
                mysqli_stmt_close($u);
                $errors[] = 'Không thể cập nhật slide (tiêu đề có thể bị trùng).';
            } else {
                $i = mysqli_prepare($conn, "INSERT INTO tbl_slides (title, photo, sumary, link, post_date) VALUES (?, ?, ?, ?, NOW())");
                mysqli_stmt_bind_param($i, 'ssss', $slide['title'], $slide['photo'], $slide['sumary'], $slide['link']);
                if (mysqli_stmt_execute($i)) {
                    mysqli_stmt_close($i);
                    set_flash('success', 'Đã thêm slide mới.');
                    header('Location: index.php?mod=slides');
                    exit;
                }
                mysqli_stmt_close($i);
                $errors[] = 'Không thể thêm slide (tiêu đề có thể đã tồn tại).';
            }
        }
    }
?>
<div class="admin-card" style="max-width:720px;">
    <div class="admin-card-header">
        <h2><?php echo $act === 'edit' ? 'Sửa Slide Banner' : 'Thêm Slide Banner'; ?></h2>
        <a href="index.php?mod=slides" class="btn btn-secondary btn-sm">&larr; Quay lại</a>
    </div>
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>Tiêu đề *</label>
            <input type="text" name="title" class="form-control" value="<?php echo e($slide['title']); ?>" required />
        </div>
        <div class="form-group">
            <label>Mô tả ngắn</label>
            <input type="text" name="sumary" class="form-control" value="<?php echo e($slide['sumary']); ?>" />
        </div>
        <div class="form-group">
            <label>Link khi click</label>
            <input type="text" name="link" class="form-control" value="<?php echo e($slide['link']); ?>" />
        </div>
        <div class="form-grid">
            <div class="form-group">
                <label>Tải ảnh banner mới</label>
                <input type="file" name="photo_file" class="form-control" accept="image/*" />
            </div>
            <div class="form-group">
                <label>Hoặc đường dẫn ảnh</label>
                <input type="text" name="photo" class="form-control" value="<?php echo e($slide['photo']); ?>" />
            </div>
        </div>
        <?php if (!empty($slide['photo'])): ?>
            <div style="margin-bottom:14px;">
                <img src="../<?php echo e($slide['photo']); ?>" alt="" style="max-height:110px;border-radius:6px;border:1px solid #e2e8f0;" />
            </div>
        <?php endif; ?>
        <button type="submit" class="btn btn-primary">Lưu Slide</button>
    </form>
</div>
<?php
    return;
}

$res = mysqli_query($conn, "SELECT * FROM tbl_slides ORDER BY id ASC");
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Slide Banner</h2>
        <a href="index.php?mod=slides&act=add" class="btn btn-primary btn-sm">+ Thêm Slide</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Banner</th>
                    <th>Tiêu đề</th>
                    <th>Link</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?php echo (int)$row['id']; ?></td>
                    <td><img src="../<?php echo e($row['photo']); ?>" alt="" style="width:120px;height:44px;object-fit:cover;border-radius:4px;" /></td>
                    <td>
                        <strong><?php echo e($row['title']); ?></strong>
                        <div style="font-size:12px;color:#64748b;"><?php echo e($row['sumary']); ?></div>
                    </td>
                    <td><code><?php echo e($row['link']); ?></code></td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?mod=slides&act=edit&id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm">Sửa</a>
                        <a href="index.php?mod=slides&act=delete&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa slide này?')">Xóa</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
