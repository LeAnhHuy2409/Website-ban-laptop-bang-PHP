<?php
if (!require_permission($conn, 'news')) return;

$act = $_GET['act'] ?? 'list';

if ($act === 'delete') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id > 0) {
        $s = mysqli_prepare($conn, "DELETE FROM tbl_news WHERE id = ?");
        mysqli_stmt_bind_param($s, 'i', $id);
        if (mysqli_stmt_execute($s) && mysqli_stmt_affected_rows($s) > 0) {
            set_flash('info', 'Đã xóa bài viết.');
        } else {
            set_flash('danger', 'Không thể xóa bài viết.');
        }
        mysqli_stmt_close($s);
    }
    header('Location: index.php?mod=news');
    exit;
}

if ($act === 'add' || $act === 'edit') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $item = ['title' => '', 'id_group' => 1, 'photo' => 'images/tintuc/news-gaming-2026.svg', 'sumary' => '', 'detail' => ''];
    if ($act === 'edit' && $id > 0) {
        $s = mysqli_prepare($conn, "SELECT * FROM tbl_news WHERE id = ?");
        mysqli_stmt_bind_param($s, 'i', $id);
        mysqli_stmt_execute($s);
        $r = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
        mysqli_stmt_close($s);
        if (!$r) {
            echo '<div class="admin-card"><div class="alert alert-danger">Không tìm thấy bài viết!</div><a href="index.php?mod=news" class="btn btn-secondary">Quay lại</a></div>';
            return;
        }
        $item = $r;
    }
    $groups = mysqli_query($conn, "SELECT * FROM tbl_group_news ORDER BY id ASC");
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $item['title'] = trim($_POST['title'] ?? '');
        $item['id_group'] = (int)($_POST['id_group'] ?? 1);
        $item['photo'] = trim($_POST['photo'] ?? $item['photo']);
        $item['sumary'] = trim($_POST['sumary'] ?? '');
        $item['detail'] = trim($_POST['detail'] ?? '');

        if ($item['title'] === '') $errors[] = 'Vui lòng nhập tiêu đề bài viết.';
        $up = upload_image('photo_file', 'tintuc', 'news_');
        if (!$up['ok']) $errors[] = $up['error'];
        elseif ($up['path'] !== null) $item['photo'] = $up['path'];

        if (empty($errors)) {
            if ($act === 'edit' && $id > 0) {
                $u = mysqli_prepare($conn, "UPDATE tbl_news SET title=?, id_group=?, photo=?, sumary=?, detail=? WHERE id=?");
                mysqli_stmt_bind_param($u, 'sisssi', $item['title'], $item['id_group'], $item['photo'], $item['sumary'], $item['detail'], $id);
                if (mysqli_stmt_execute($u)) {
                    mysqli_stmt_close($u);
                    set_flash('success', 'Đã cập nhật bài viết.');
                    header('Location: index.php?mod=news');
                    exit;
                }
                mysqli_stmt_close($u);
                $errors[] = 'Không thể cập nhật bài viết (tiêu đề có thể bị trùng).';
            } else {
                $i = mysqli_prepare($conn, "INSERT INTO tbl_news (title, id_group, photo, sumary, detail, post_date) VALUES (?, ?, ?, ?, ?, NOW())");
                mysqli_stmt_bind_param($i, 'sisss', $item['title'], $item['id_group'], $item['photo'], $item['sumary'], $item['detail']);
                if (mysqli_stmt_execute($i)) {
                    mysqli_stmt_close($i);
                    set_flash('success', 'Đã thêm bài viết mới.');
                    header('Location: index.php?mod=news');
                    exit;
                }
                mysqli_stmt_close($i);
                $errors[] = 'Không thể thêm bài viết (tiêu đề có thể đã tồn tại).';
            }
        }
    }
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2><?php echo $act === 'edit' ? 'Sửa Tin tức' : 'Thêm Tin tức mới'; ?></h2>
        <a href="index.php?mod=news" class="btn btn-secondary btn-sm">&larr; Quay lại</a>
    </div>
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <div class="form-grid">
            <div class="form-group">
                <label>Tiêu đề bài viết *</label>
                <input type="text" name="title" class="form-control" value="<?php echo e($item['title']); ?>" required />
            </div>
            <div class="form-group">
                <label>Chuyên mục</label>
                <select name="id_group" class="form-control">
                    <?php if ($groups): while ($g = mysqli_fetch_assoc($groups)): ?>
                        <option value="<?php echo (int)$g['id']; ?>" <?php echo (int)$item['id_group'] === (int)$g['id'] ? 'selected' : ''; ?>><?php echo e($g['name']); ?></option>
                    <?php endwhile; endif; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Tải ảnh đại diện</label>
                <input type="file" name="photo_file" class="form-control" accept="image/*" />
            </div>
            <div class="form-group">
                <label>Hoặc đường dẫn ảnh</label>
                <input type="text" name="photo" class="form-control" value="<?php echo e($item['photo']); ?>" />
            </div>
        </div>
        <div class="form-group">
            <label>Tóm tắt</label>
            <textarea name="sumary" rows="3" class="form-control"><?php echo e($item['sumary']); ?></textarea>
        </div>
        <div class="form-group">
            <label>Nội dung chi tiết</label>
            <textarea name="detail" id="news_editor" rows="8" class="form-control"><?php echo e($item['detail']); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Lưu bài viết</button>
    </form>
</div>
<script>if (typeof CKEDITOR !== 'undefined') CKEDITOR.replace('news_editor');</script>
<?php
    return;
}

$res = mysqli_query($conn, "SELECT n.*, g.name AS group_name FROM tbl_news n LEFT JOIN tbl_group_news g ON n.id_group = g.id ORDER BY n.post_date DESC");
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Tin tức</h2>
        <a href="index.php?mod=news&act=add" class="btn btn-primary btn-sm">+ Thêm bài viết</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ảnh</th>
                    <th>Tiêu đề</th>
                    <th>Chuyên mục</th>
                    <th>Ngày đăng</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?php echo (int)$row['id']; ?></td>
                    <td><img src="../<?php echo e($row['photo']); ?>" alt="" style="width:70px;height:44px;object-fit:cover;border-radius:4px;" /></td>
                    <td><strong><?php echo e($row['title']); ?></strong></td>
                    <td><span class="badge badge-info"><?php echo e($row['group_name']); ?></span></td>
                    <td><?php echo date('d/m/Y', strtotime($row['post_date'])); ?></td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?mod=news&act=edit&id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm">Sửa</a>
                        <a href="index.php?mod=news&act=delete&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa bài viết này?')">Xóa</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
