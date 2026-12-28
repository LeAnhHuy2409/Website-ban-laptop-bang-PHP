<?php
if (!require_permission($conn, 'news')) return;

$act = $_GET['act'] ?? 'list';

// Quản lý chuyên mục tin tức (tbl_group_news)
if ($act === 'group_delete') {
    $gid = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($gid > 0) {
        ensure_news_group_nullable_fk($conn);

        $chk = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM tbl_news WHERE id_group = ?");
        mysqli_stmt_bind_param($chk, 'i', $gid);
        mysqli_stmt_execute($chk);
        $used = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($chk))['cnt'] ?? 0);
        mysqli_stmt_close($chk);

        $del = mysqli_prepare($conn, "DELETE FROM tbl_group_news WHERE id = ?");
        mysqli_stmt_bind_param($del, 'i', $gid);
        if (mysqli_stmt_execute($del) && mysqli_stmt_affected_rows($del) > 0) {
            if ($used > 0) {
                set_flash('info', 'Đã xóa chuyên mục tin tức (' . $used . ' bài viết đã chuyển sang Chưa phân loại).');
            } else {
                set_flash('info', 'Đã xóa chuyên mục tin tức.');
            }
        } else {
            set_flash('danger', 'Không thể xóa chuyên mục.');
        }
        mysqli_stmt_close($del);
    }
    header('Location: index.php?mod=news&act=groups');
    exit;
}

if ($act === 'groups') {
    $editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
    $editRow = ['id' => 0, 'name' => ''];
    if ($editId > 0) {
        $s = mysqli_prepare($conn, "SELECT * FROM tbl_group_news WHERE id = ?");
        mysqli_stmt_bind_param($s, 'i', $editId);
        mysqli_stmt_execute($s);
        $found = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
        mysqli_stmt_close($s);
        if ($found) $editRow = $found;
    }
    $gErrors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $gName = trim($_POST['name'] ?? '');
        $postGid = (int)($_POST['id'] ?? 0);
        if ($gName === '') {
            $gErrors[] = 'Vui lòng nhập tên chuyên mục.';
        } else {
            $dup = mysqli_prepare($conn, "SELECT id FROM tbl_group_news WHERE LOWER(TRIM(name)) = LOWER(?) AND id != ? LIMIT 1");
            mysqli_stmt_bind_param($dup, 'si', $gName, $postGid);
            mysqli_stmt_execute($dup);
            $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($dup));
            mysqli_stmt_close($dup);
            if ($exists) $gErrors[] = 'Tên chuyên mục đã tồn tại.';
        }
        if (empty($gErrors)) {
            if ($postGid > 0) {
                $u = mysqli_prepare($conn, "UPDATE tbl_group_news SET name = ? WHERE id = ?");
                mysqli_stmt_bind_param($u, 'si', $gName, $postGid);
                mysqli_stmt_execute($u);
                mysqli_stmt_close($u);
                set_flash('success', 'Đã cập nhật chuyên mục tin tức.');
            } else {
                $i = mysqli_prepare($conn, "INSERT INTO tbl_group_news (name) VALUES (?)");
                mysqli_stmt_bind_param($i, 's', $gName);
                mysqli_stmt_execute($i);
                mysqli_stmt_close($i);
                set_flash('success', 'Đã thêm chuyên mục tin tức mới.');
            }
            header('Location: index.php?mod=news&act=groups');
            exit;
        }
        $editRow['name'] = $gName;
    }

    $gRes = mysqli_query(
        $conn,
        "SELECT g.*, COUNT(n.id) AS article_count
         FROM tbl_group_news g
         LEFT JOIN tbl_news n ON g.id = n.id_group
         GROUP BY g.id
         ORDER BY g.id ASC"
    );
?>
<div class="admin-card" style="max-width:760px;">
    <div class="admin-card-header">
        <h2>Chuyên mục Tin tức</h2>
        <a href="index.php?mod=news" class="btn btn-secondary btn-sm">&larr; Danh sách bài viết</a>
    </div>
    <?php if (!empty($gErrors)): ?><div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $gErrors)); ?></div><?php endif; ?>
    <form method="POST" action="index.php?mod=news&act=groups" style="display:flex;gap:10px;margin-bottom:18px;flex-wrap:wrap;">
        <input type="hidden" name="id" value="<?php echo (int)$editRow['id']; ?>" />
        <input type="text" name="name" class="form-control" style="max-width:340px;" value="<?php echo e($editRow['name']); ?>" placeholder="Tên chuyên mục mới..." required />
        <button type="submit" class="btn btn-primary"><?php echo (int)$editRow['id'] > 0 ? 'Cập nhật' : '+ Thêm chuyên mục'; ?></button>
        <?php if ((int)$editRow['id'] > 0): ?>
            <a href="index.php?mod=news&act=groups" class="btn btn-secondary">Hủy</a>
        <?php endif; ?>
    </form>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên chuyên mục</th>
                    <th>Số bài viết</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($gr = mysqli_fetch_assoc($gRes)): ?>
                <tr>
                    <td><?php echo (int)$gr['id']; ?></td>
                    <td><strong><?php echo e($gr['name']); ?></strong></td>
                    <td><?php echo (int)$gr['article_count']; ?></td>
                    <td style="white-space:nowrap;">
                        <?php
                        $articleCount = (int)$gr['article_count'];
                        $delConfirm = $articleCount > 0
                            ? 'Chuyên mục này đang có ' . $articleCount . ' bài viết. Khi xóa chuyên mục, các bài viết sẽ chuyển sang Chưa phân loại. Bạn chắc chắn muốn xóa?'
                            : 'Xóa chuyên mục này?';
                        ?>
                        <a href="index.php?mod=news&act=groups&edit=<?php echo (int)$gr['id']; ?>" class="btn btn-warning btn-sm">Sửa</a>
                        <a href="index.php?mod=news&act=group_delete&id=<?php echo (int)$gr['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm(<?php echo e(json_encode($delConfirm, JSON_UNESCAPED_UNICODE)); ?>)">Xóa</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
    return;
}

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
    ensure_news_group_nullable_fk($conn);
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $item = ['title' => '', 'id_group' => null, 'photo' => 'images/tintuc/news-gaming-2026.svg', 'sumary' => '', 'detail' => ''];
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
        $rawGroup = trim($_POST['id_group'] ?? '');
        $item['id_group'] = ($rawGroup !== '' && (int)$rawGroup > 0) ? (int)$rawGroup : null;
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
                    <option value="">-- Chưa phân loại --</option>
                    <?php if ($groups): while ($g = mysqli_fetch_assoc($groups)): ?>
                        <option value="<?php echo (int)$g['id']; ?>" <?php echo (int)($item['id_group'] ?? 0) === (int)$g['id'] ? 'selected' : ''; ?>><?php echo e($g['name']); ?></option>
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
        <?php if (!empty($item['photo'])): ?>
            <div style="margin-bottom:14px;">
                <img src="../<?php echo e($item['photo']); ?>" alt="" style="max-height:110px;border-radius:6px;border:1px solid #e2e8f0;" />
            </div>
        <?php endif; ?>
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

$q = trim($_GET['q'] ?? '');
$groupFilter = isset($_GET['group']) ? (int)$_GET['group'] : 0;

$where = ['1=1'];
$params = [];
$types = '';
if ($q !== '') {
    $where[] = '(n.title LIKE ? OR n.sumary LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
if ($groupFilter > 0) {
    $where[] = 'n.id_group = ?';
    $params[] = $groupFilter;
    $types .= 'i';
} elseif ($groupFilter === -1) {
    $where[] = 'n.id_group IS NULL';
}
$whereSql = implode(' AND ', $where);
$sql = "SELECT n.*, g.name AS group_name FROM tbl_news n LEFT JOIN tbl_group_news g ON n.id_group = g.id WHERE $whereSql ORDER BY n.post_date DESC";
$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$groupsList = mysqli_query($conn, "SELECT * FROM tbl_group_news ORDER BY id ASC");
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Tin tức</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="index.php?mod=news&act=groups" class="btn btn-secondary btn-sm">Chuyên mục tin</a>
            <a href="index.php?mod=news&act=add" class="btn btn-primary btn-sm">+ Thêm bài viết</a>
        </div>
    </div>

    <form method="GET" action="index.php" style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;">
        <input type="hidden" name="mod" value="news" />
        <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="Tìm tiêu đề, tóm tắt..." class="form-control" style="max-width:260px;" />
        <select name="group" class="form-control" style="max-width:220px;">
            <option value="0">-- Tất cả chuyên mục --</option>
            <option value="-1" <?php echo $groupFilter === -1 ? 'selected' : ''; ?>>Chưa phân loại</option>
            <?php if ($groupsList): while ($gn = mysqli_fetch_assoc($groupsList)): ?>
                <option value="<?php echo (int)$gn['id']; ?>" <?php echo $groupFilter === (int)$gn['id'] ? 'selected' : ''; ?>><?php echo e($gn['name']); ?></option>
            <?php endwhile; endif; ?>
        </select>
        <button type="submit" class="btn btn-secondary">Lọc</button>
    </form>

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
                <?php if (!$res || mysqli_num_rows($res) === 0): ?>
                    <tr><td colspan="6">Không có bài viết nào.</td></tr>
                <?php else: while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?php echo (int)$row['id']; ?></td>
                    <td><img src="../<?php echo e($row['photo']); ?>" alt="" style="width:70px;height:44px;object-fit:cover;border-radius:4px;" /></td>
                    <td><strong><?php echo e($row['title']); ?></strong></td>
                    <td>
                        <?php if (!empty($row['group_name'])): ?>
                            <span class="badge badge-info"><?php echo e($row['group_name']); ?></span>
                        <?php else: ?>
                            <span class="badge badge-secondary">Chưa phân loại</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date('d/m/Y', strtotime($row['post_date'])); ?></td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?mod=news&act=edit&id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm">Sửa</a>
                        <a href="index.php?mod=news&act=delete&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa bài viết này?')">Xóa</a>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php mysqli_stmt_close($stmt); ?>
