<?php
if (!require_permission($conn, 'category')) return;

$act = $_GET['act'] ?? 'list';
if ($act === 'delete') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM tbl_group_product WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
            set_flash('info', 'Đã xóa danh mục.');
        } else {
            set_flash('danger', 'Không thể xóa danh mục.');
        }
        mysqli_stmt_close($stmt);
    }
    header('Location: index.php?mod=category');
    exit;
}

if ($act === 'add' || $act === 'edit') {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $cat = ['name' => '', 'level' => 1, 'serial' => '', 'description' => ''];
    if ($act === 'edit' && $id > 0) {
        $s = mysqli_prepare($conn, "SELECT * FROM tbl_group_product WHERE id = ?");
        mysqli_stmt_bind_param($s, 'i', $id);
        mysqli_stmt_execute($s);
        $r = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
        mysqli_stmt_close($s);
        if (!$r) {
            echo '<div class="admin-card"><div class="alert alert-danger">Không tìm thấy danh mục!</div><a href="index.php?mod=category" class="btn btn-secondary">Quay lại</a></div>';
            return;
        }
        $cat = $r;
    }
    $parents = mysqli_query($conn, "SELECT id, name FROM tbl_group_product WHERE level = 0 ORDER BY id ASC");
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $cat['name'] = trim($_POST['name'] ?? '');
        $cat['level'] = (int)($_POST['level'] ?? 0);
        $cat['serial'] = trim($_POST['serial'] ?? '');
        $cat['description'] = trim($_POST['description'] ?? '');

        if ($cat['name'] === '') {
            $errors[] = 'Vui lòng nhập tên danh mục.';
        }
        if ($act === 'edit' && $id > 0 && $cat['level'] === $id) {
            $errors[] = 'Danh mục không thể chọn chính nó làm nhóm cha.';
        }

        if (empty($errors)) {
            if ($act === 'edit' && $id > 0) {
                $u = mysqli_prepare($conn, "UPDATE tbl_group_product SET name=?, level=?, serial=?, description=? WHERE id=?");
                mysqli_stmt_bind_param($u, 'sissi', $cat['name'], $cat['level'], $cat['serial'], $cat['description'], $id);
                if (mysqli_stmt_execute($u)) {
                    mysqli_stmt_close($u);
                    set_flash('success', 'Đã cập nhật danh mục.');
                    header('Location: index.php?mod=category');
                    exit;
                }
                mysqli_stmt_close($u);
                $errors[] = 'Không thể cập nhật danh mục.';
            } else {
                $i = mysqli_prepare($conn, "INSERT INTO tbl_group_product (name, level, serial, description) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($i, 'siss', $cat['name'], $cat['level'], $cat['serial'], $cat['description']);
                if (mysqli_stmt_execute($i)) {
                    mysqli_stmt_close($i);
                    set_flash('success', 'Đã thêm danh mục mới.');
                    header('Location: index.php?mod=category');
                    exit;
                }
                mysqli_stmt_close($i);
                $errors[] = 'Không thể thêm danh mục mới.';
            }
        }
    }
?>
<div class="admin-card" style="max-width:600px;">
    <div class="admin-card-header">
        <h2><?php echo $act === 'edit' ? 'Sửa Danh mục' : 'Thêm Danh mục Laptop'; ?></h2>
        <a href="index.php?mod=category" class="btn btn-secondary btn-sm">&larr; Quay lại</a>
    </div>
    <?php if (!empty($errors)): ?><div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div><?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Tên danh mục *</label>
            <input type="text" name="name" class="form-control" value="<?php echo e($cat['name']); ?>" required />
        </div>
        <div class="form-group">
            <label>Nhóm cha</label>
            <select name="level" class="form-control">
                <option value="0" <?php echo (int)$cat['level'] === 0 ? 'selected' : ''; ?>>-- Danh mục gốc (Cấp 0) --</option>
                <?php if ($parents): while ($p = mysqli_fetch_assoc($parents)): ?>
                    <option value="<?php echo (int)$p['id']; ?>" <?php echo (int)$cat['level'] === (int)$p['id'] ? 'selected' : ''; ?>><?php echo e($p['name']); ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Mã danh mục (Serial)</label>
            <input type="text" name="serial" class="form-control" value="<?php echo e($cat['serial']); ?>" placeholder="VD: DELL, GAMING..." />
        </div>
        <div class="form-group">
            <label>Mô tả</label>
            <textarea name="description" rows="3" class="form-control"><?php echo e($cat['description']); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Lưu danh mục</button>
    </form>
</div>
<?php
    return;
}

$res = mysqli_query($conn, "SELECT c.*, p.name AS parent_name FROM tbl_group_product c LEFT JOIN tbl_group_product p ON c.level = p.id ORDER BY c.level ASC, c.id ASC");
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Danh mục Laptop</h2>
        <a href="index.php?mod=category&act=add" class="btn btn-primary btn-sm">+ Thêm danh mục</a>
    </div>
    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên danh mục</th>
                    <th>Nhóm cha</th>
                    <th>Mã</th>
                    <th>Mô tả</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($res)): ?>
                <tr>
                    <td><?php echo (int)$row['id']; ?></td>
                    <td><strong><?php echo e($row['name']); ?></strong></td>
                    <td><?php echo e($row['parent_name'] ?: 'Danh mục gốc'); ?></td>
                    <td><code><?php echo e($row['serial']); ?></code></td>
                    <td><?php echo e($row['description']); ?></td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?mod=category&act=edit&id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm">Sửa</a>
                        <a href="index.php?mod=category&act=delete&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa danh mục này?')">Xóa</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
