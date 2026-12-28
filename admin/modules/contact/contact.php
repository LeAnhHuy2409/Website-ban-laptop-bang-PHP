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

$storeInfo = get_store_contact_info($conn);
$storeErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_store_info') {
    ensure_contact_info_table($conn);

    $title = trim($_POST['title'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $salesHotline = trim($_POST['sales_hotline'] ?? '');
    $supportHotline = trim($_POST['support_hotline'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $workingHours = trim($_POST['working_hours'] ?? '');

    $storeInfo['title'] = $title;
    $storeInfo['address'] = $address;
    $storeInfo['sales_hotline'] = $salesHotline;
    $storeInfo['support_hotline'] = $supportHotline;
    $storeInfo['email'] = $email;
    $storeInfo['working_hours'] = $workingHours;

    if ($title === '') {
        $storeErrors[] = 'Vui lòng nhập tiêu đề thông tin cửa hàng.';
    }
    if ($address === '') {
        $storeErrors[] = 'Vui lòng nhập địa chỉ cửa hàng.';
    }
    if ($salesHotline === '') {
        $storeErrors[] = 'Vui lòng nhập hotline bán hàng.';
    }
    if ($supportHotline === '') {
        $storeErrors[] = 'Vui lòng nhập số hỗ trợ kỹ thuật & bảo hành.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $storeErrors[] = 'Email liên hệ không hợp lệ.';
    }
    if ($workingHours === '') {
        $storeErrors[] = 'Vui lòng nhập thời gian làm việc.';
    }

    if (empty($storeErrors)) {
        $chk = mysqli_query($conn, "SELECT id FROM tbl_contact_info ORDER BY id ASC LIMIT 1");
        $ok = false;
        if ($chk && mysqli_num_rows($chk) > 0) {
            $rowInfo = mysqli_fetch_assoc($chk);
            $cid = (int)$rowInfo['id'];
            $u = mysqli_prepare(
                $conn,
                "UPDATE tbl_contact_info SET title = ?, address = ?, sales_hotline = ?, support_hotline = ?, email = ?, working_hours = ?, updated_at = NOW() WHERE id = ?"
            );
            mysqli_stmt_bind_param($u, 'ssssssi', $title, $address, $salesHotline, $supportHotline, $email, $workingHours, $cid);
            $ok = mysqli_stmt_execute($u);
            mysqli_stmt_close($u);
        } else {
            $i = mysqli_prepare(
                $conn,
                "INSERT INTO tbl_contact_info (title, address, sales_hotline, support_hotline, email, working_hours, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW())"
            );
            mysqli_stmt_bind_param($i, 'ssssss', $title, $address, $salesHotline, $supportHotline, $email, $workingHours);
            $ok = mysqli_stmt_execute($i);
            mysqli_stmt_close($i);
        }
        if ($chk) {
            mysqli_free_result($chk);
        }

        if ($ok) {
            set_flash('success', 'Đã cập nhật thông tin liên hệ cửa hàng.');
        } else {
            set_flash('danger', 'Không thể lưu thông tin liên hệ cửa hàng.');
        }
        header('Location: index.php?mod=contact');
        exit;
    }
}

$q = trim($_GET['q'] ?? '');
$statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : -1;

$where = ['1=1'];
$params = [];
$types = '';
if ($q !== '') {
    $where[] = '(fullname LIKE ? OR mobile LIKE ? OR email LIKE ? OR subject LIKE ? OR content LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
    $types .= 'sssss';
}
if ($statusFilter === 0 || $statusFilter === 1) {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
    $types .= 'i';
}

$whereSql = implode(' AND ', $where);
$stmt = mysqli_prepare($conn, "SELECT * FROM tbl_contact WHERE $whereSql ORDER BY post_date DESC");
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
?>
<div class="admin-card" id="store-contact-info">
    <div class="admin-card-header">
        <h2>Thông tin liên hệ cửa hàng (Trang người dùng)</h2>
    </div>

    <?php if (!empty($storeErrors)): ?>
        <div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $storeErrors)); ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php?mod=contact">
        <input type="hidden" name="action" value="update_store_info" />
        <div class="form-grid">
            <div class="form-group">
                <label>Tiêu đề khung thông tin *</label>
                <input type="text" name="title" class="form-control" maxlength="255" value="<?php echo e($storeInfo['title']); ?>" required />
            </div>
            <div class="form-group">
                <label>Hotline bán hàng *</label>
                <input type="text" name="sales_hotline" class="form-control" maxlength="100" value="<?php echo e($storeInfo['sales_hotline']); ?>" required />
            </div>
            <div class="form-group">
                <label>Hỗ trợ kỹ thuật &amp; Bảo hành *</label>
                <input type="text" name="support_hotline" class="form-control" maxlength="100" value="<?php echo e($storeInfo['support_hotline']); ?>" required />
            </div>
            <div class="form-group">
                <label>Email liên hệ *</label>
                <input type="email" name="email" class="form-control" maxlength="150" value="<?php echo e($storeInfo['email']); ?>" required />
            </div>
            <div class="form-group">
                <label>Thời gian làm việc *</label>
                <input type="text" name="working_hours" class="form-control" maxlength="255" value="<?php echo e($storeInfo['working_hours']); ?>" required />
            </div>
            <div class="form-group">
                <label>Địa chỉ cửa hàng *</label>
                <input type="text" name="address" class="form-control" maxlength="255" value="<?php echo e($storeInfo['address']); ?>" required />
            </div>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <button type="submit" class="btn btn-primary">Lưu thông tin cửa hàng</button>
            <?php if (!empty($storeInfo['updated_at'])): ?>
                <span style="font-size:12.5px;color:#64748b;">Cập nhật lần cuối: <?php echo date('d/m/Y H:i', strtotime($storeInfo['updated_at'])); ?></span>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="admin-card">
    <div class="admin-card-header">
        <h2>Quản lý Liên hệ từ khách hàng</h2>
    </div>

    <form method="GET" action="index.php" style="display:flex;gap:10px;margin-bottom:16px;flex-wrap:wrap;">
        <input type="hidden" name="mod" value="contact" />
        <input type="text" name="q" value="<?php echo e($q); ?>" placeholder="Tên khách, SĐT, email, tiêu đề..." class="form-control" style="max-width:260px;" />
        <select name="status" class="form-control" style="max-width:200px;">
            <option value="">-- Tất cả trạng thái --</option>
            <option value="0" <?php echo $statusFilter === 0 ? 'selected' : ''; ?>>Chờ xử lý</option>
            <option value="1" <?php echo $statusFilter === 1 ? 'selected' : ''; ?>>Đã phản hồi</option>
        </select>
        <button type="submit" class="btn btn-secondary">Lọc liên hệ</button>
    </form>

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
                    <tr><td colspan="7">Chưa có liên hệ nào phù hợp.</td></tr>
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
<?php mysqli_stmt_close($stmt); ?>
