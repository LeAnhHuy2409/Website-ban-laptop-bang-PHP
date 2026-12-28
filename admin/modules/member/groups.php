<?php
if (!require_permission($conn, 'member')) return;

$act = $_GET['act'] ?? 'groups';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$allModules = get_all_permission_modules();

if ($act === 'group_delete' && $id > 0) {
    if ($id === 1) {
        set_flash('danger', 'Không thể xóa nhóm quyền Super Administrator.');
        header('Location: index.php?mod=member&act=groups');
        exit;
    }
    $chkUse = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM tbl_admin WHERE id_group_user = ?");
    mysqli_stmt_bind_param($chkUse, 'i', $id);
    mysqli_stmt_execute($chkUse);
    $usedCount = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($chkUse))['cnt'] ?? 0);
    mysqli_stmt_close($chkUse);

    if ($usedCount > 0) {
        set_flash('danger', 'Không thể xóa nhóm quyền đang có ' . $usedCount . ' tài khoản sử dụng.');
        header('Location: index.php?mod=member&act=groups');
        exit;
    }

    $del = mysqli_prepare($conn, "DELETE FROM tbl_group_admin WHERE id = ?");
    mysqli_stmt_bind_param($del, 'i', $id);
    if (mysqli_stmt_execute($del) && mysqli_stmt_affected_rows($del) > 0) {
        set_flash('info', 'Đã xóa nhóm quyền.');
    } else {
        set_flash('danger', 'Không thể xóa nhóm quyền.');
    }
    mysqli_stmt_close($del);
    header('Location: index.php?mod=member&act=groups');
    exit;
}

if ($act === 'group_add' || $act === 'group_edit') {
    $isEdit = ($act === 'group_edit');
    $group = ['name' => '', 'permissions' => ''];
    if ($isEdit) {
        $s = mysqli_prepare($conn, "SELECT * FROM tbl_group_admin WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($s, 'i', $id);
        mysqli_stmt_execute($s);
        $found = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
        mysqli_stmt_close($s);
        if (!$found) {
            echo '<div class="admin-card"><div class="alert alert-danger">Không tìm thấy nhóm quyền!</div><a href="index.php?mod=member&act=groups" class="btn btn-secondary">Quay lại</a></div>';
            return;
        }
        $group = $found;
    }

    $selectedPerms = array_filter(array_map('trim', explode(',', (string)$group['permissions'])));
    $isAll = in_array('*', $selectedPerms, true) || ($isEdit && $id === 1);
    $errors = [];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $group['name'] = trim($_POST['name'] ?? '');
        $isAll = !empty($_POST['perm_all']) || ($isEdit && $id === 1);
        $postedModules = isset($_POST['perms']) && is_array($_POST['perms']) ? $_POST['perms'] : [];
        $validModules = array_values(array_intersect(array_keys($allModules), $postedModules));
        $permStr = $isAll ? '*' : implode(',', $validModules);
        $selectedPerms = $isAll ? ['*'] : $validModules;

        if ($group['name'] === '') {
            $errors[] = 'Vui lòng nhập tên nhóm quyền.';
        }
        if ($permStr === '') {
            $errors[] = 'Vui lòng chọn ít nhất một quyền truy cập module.';
        }
        if (empty($errors)) {
            $dup = mysqli_prepare($conn, "SELECT id FROM tbl_group_admin WHERE LOWER(TRIM(name)) = LOWER(?) AND id != ? LIMIT 1");
            mysqli_stmt_bind_param($dup, 'si', $group['name'], $id);
            mysqli_stmt_execute($dup);
            $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($dup));
            mysqli_stmt_close($dup);
            if ($exists) {
                $errors[] = 'Tên nhóm quyền đã tồn tại.';
            }
        }

        if (empty($errors)) {
            if ($isEdit) {
                $u = mysqli_prepare($conn, "UPDATE tbl_group_admin SET name = ?, permissions = ? WHERE id = ?");
                mysqli_stmt_bind_param($u, 'ssi', $group['name'], $permStr, $id);
                if (mysqli_stmt_execute($u)) {
                    mysqli_stmt_close($u);
                    set_flash('success', 'Đã cập nhật nhóm quyền.');
                    header('Location: index.php?mod=member&act=groups');
                    exit;
                }
                mysqli_stmt_close($u);
                $errors[] = 'Không thể cập nhật nhóm quyền.';
            } else {
                $i = mysqli_prepare($conn, "INSERT INTO tbl_group_admin (name, permissions) VALUES (?, ?)");
                mysqli_stmt_bind_param($i, 'ss', $group['name'], $permStr);
                if (mysqli_stmt_execute($i)) {
                    mysqli_stmt_close($i);
                    set_flash('success', 'Đã thêm nhóm quyền mới.');
                    header('Location: index.php?mod=member&act=groups');
                    exit;
                }
                mysqli_stmt_close($i);
                $errors[] = 'Không thể thêm nhóm quyền mới.';
            }
        }
    }
?>
<div class="admin-card" style="max-width:720px;">
    <div class="admin-card-header">
        <h2><?php echo $isEdit ? 'Sửa Nhóm quyền: ' . e($group['name']) : 'Thêm Nhóm quyền RBAC'; ?></h2>
        <a href="index.php?mod=member&act=groups" class="btn btn-secondary btn-sm">&larr; Quay lại</a>
    </div>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Tên nhóm quyền *</label>
            <input type="text" name="name" class="form-control" value="<?php echo e($group['name']); ?>" placeholder="VD: Admin Product, Admin Contact..." required />
        </div>
        <div class="form-group">
            <label>Quyền truy cập module</label>
            <div style="padding:12px;border:1px solid var(--line);border-radius:8px;background:var(--paper);">
                <label style="display:flex;align-items:center;gap:8px;font-weight:700;margin-bottom:10px;cursor:pointer;">
                    <input type="checkbox" name="perm_all" value="1" id="permAllChk" <?php echo $isAll ? 'checked' : ''; ?> <?php echo ($isEdit && $id === 1) ? 'disabled' : ''; ?> />
                    Toàn quyền hệ thống (*)
                </label>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:8px;">
                    <?php foreach ($allModules as $mKey => $mLabel): ?>
                        <label style="display:flex;align-items:center;gap:8px;font-weight:500;cursor:pointer;">
                            <input type="checkbox" class="perm-mod-chk" name="perms[]" value="<?php echo e($mKey); ?>" <?php echo ($isAll || in_array($mKey, $selectedPerms, true)) ? 'checked' : ''; ?> <?php echo ($isEdit && $id === 1) ? 'disabled' : ''; ?> />
                            <span><?php echo e($mLabel); ?> (<code><?php echo e($mKey); ?></code>)</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'Cập nhật nhóm quyền' : 'Thêm nhóm quyền'; ?></button>
    </form>
</div>
<script>
(function() {
    var allChk = document.getElementById('permAllChk');
    var modChks = document.querySelectorAll('.perm-mod-chk');
    if (allChk && !allChk.disabled) {
        allChk.addEventListener('change', function() {
            modChks.forEach(function(c) { c.checked = allChk.checked; });
        });
        modChks.forEach(function(c) {
            c.addEventListener('change', function() {
                if (!c.checked) allChk.checked = false;
            });
        });
    }
})();
</script>
<?php
    return;
}

$res = mysqli_query(
    $conn,
    "SELECT g.*, COUNT(u.id) AS user_count
     FROM tbl_group_admin g
     LEFT JOIN tbl_admin u ON g.id = u.id_group_user
     GROUP BY g.id
     ORDER BY g.id ASC"
);
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Nhóm quyền (RBAC)</h2>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a href="index.php?mod=member&act=list" class="btn btn-secondary btn-sm">&larr; Danh sách tài khoản</a>
            <a href="index.php?mod=member&act=group_add" class="btn btn-primary btn-sm">+ Thêm nhóm quyền</a>
        </div>
    </div>

    <div class="table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tên nhóm quyền</th>
                    <th>Quyền module (permissions)</th>
                    <th>Số tài khoản</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = mysqli_fetch_assoc($res)):
                    $perms = array_filter(array_map('trim', explode(',', (string)$row['permissions'])));
                ?>
                <tr>
                    <td><?php echo (int)$row['id']; ?></td>
                    <td><strong><?php echo e($row['name']); ?></strong></td>
                    <td>
                        <?php if (in_array('*', $perms, true)): ?>
                            <span class="badge badge-primary">* (Toàn quyền)</span>
                        <?php else: foreach ($perms as $pk): ?>
                            <span class="badge badge-info" style="margin-right:4px;margin-bottom:2px;"><?php echo e($allModules[$pk] ?? $pk); ?> (<?php echo e($pk); ?>)</span>
                        <?php endforeach; endif; ?>
                    </td>
                    <td><strong><?php echo (int)$row['user_count']; ?></strong></td>
                    <td style="white-space:nowrap;">
                        <a href="index.php?mod=member&act=group_edit&id=<?php echo (int)$row['id']; ?>" class="btn btn-warning btn-sm">Sửa</a>
                        <?php if ((int)$row['id'] !== 1 && (int)$row['user_count'] === 0): ?>
                            <a href="index.php?mod=member&act=group_delete&id=<?php echo (int)$row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Xóa nhóm quyền này?')">Xóa</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
