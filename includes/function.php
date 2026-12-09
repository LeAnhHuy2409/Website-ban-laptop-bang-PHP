<?php
/**
 * Các hàm dùng chung cho cả Frontend và Admin
 */

function e($str)
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function render_password_input($name, $placeholder = '', $required = true, $extraAttrs = '')
{
    $reqAttr = $required ? ' required' : '';
    $phAttr = $placeholder !== '' ? ' placeholder="' . e($placeholder) . '"' : '';
    $extra = $extraAttrs !== '' ? ' ' . $extraAttrs : '';
    return '<div class="password-field">'
        . '<input type="password" name="' . e($name) . '" class="form-control"' . $phAttr . $reqAttr . $extra . ' />'
        . '<button type="button" class="password-toggle-btn" aria-label="Hiện mật khẩu" title="Hiện mật khẩu" aria-pressed="false">'
        . '<svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:block;pointer-events:none;"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>'
        . '<svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;pointer-events:none;"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>'
        . '</button>'
        . '</div>';
}

function render_password_toggle_script()
{
    return <<<'HTML'
<script>
(function() {
    document.addEventListener('click', function(e) {
        var target = e.target;
        var btn = target && target.closest ? target.closest('.password-toggle-btn') : null;
        if (!btn) return;
        e.preventDefault();
        var wrap = btn.closest('.password-field');
        var input = wrap ? wrap.querySelector('input') : null;
        if (!input) return;
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.classList.toggle('is-visible', show);
        var eyeOpen = btn.querySelector('.icon-eye');
        var eyeOff = btn.querySelector('.icon-eye-off');
        if (eyeOpen) eyeOpen.style.display = show ? 'none' : 'block';
        if (eyeOff) eyeOff.style.display = show ? 'block' : 'none';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        btn.setAttribute('title', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    });
})();
</script>
HTML;
}

function format_price($price)
{
    return number_format((float)$price, 0, ',', '.') . ' đ';
}

function hash_password($plain)
{
    return password_hash($plain, PASSWORD_DEFAULT);
}

function verify_password($plain, $stored)
{
    if ($stored === '' || $stored === null) {
        return false;
    }
    $storedStr = (string)$stored;
    if (password_verify($plain, $storedStr)) {
        return true;
    }
    $lowerStored = strtolower(trim($storedStr));
    if (strlen($lowerStored) === 64 && hash_equals($lowerStored, hash('sha256', $plain))) {
        return true;
    }
    if (strlen($lowerStored) === 40 && hash_equals($lowerStored, sha1($plain))) {
        return true;
    }
    if (strlen($lowerStored) === 32 && hash_equals($lowerStored, md5($plain))) {
        return true;
    }
    return hash_equals($storedStr, $plain);
}

function redirect_to($url)
{
    if (!headers_sent()) {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Location: ' . $url);
        exit;
    }
    echo '<script>window.location.href=' . json_encode($url) . ';</script>';
    exit;
}

function ensure_customer_columns($conn)
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    $cols = [];
    $res = @mysqli_query($conn, "SHOW COLUMNS FROM tbl_customer");
    if (!$res) {
        return;
    }
    while ($row = mysqli_fetch_assoc($res)) {
        $cols[strtolower($row['Field'])] = $row['Type'];
    }
    if (!isset($cols['username'])) {
        @mysqli_query($conn, "ALTER TABLE tbl_customer ADD COLUMN `username` VARCHAR(100) DEFAULT NULL AFTER `id`");
    }
    if (!isset($cols['fullname'])) {
        @mysqli_query($conn, "ALTER TABLE tbl_customer ADD COLUMN `fullname` VARCHAR(150) NOT NULL DEFAULT '' AFTER `username`");
    }
    if (isset($cols['password']) && stripos($cols['password'], 'varchar(255)') === false) {
        @mysqli_query($conn, "ALTER TABLE tbl_customer MODIFY COLUMN `password` VARCHAR(255) NOT NULL");
    }
}

function start_unified_session()
{
    foreach (['LAPTOPSTORE_USER', 'LAPTOPSTORE_USER_S2', 'LAPTOPSTORE_ADMIN', 'LAPTOPSTORE_ADMIN_S2'] as $oldCookie) {
        if (isset($_COOKIE[$oldCookie])) {
            setcookie($oldCookie, '', time() - 3600, '/');
            unset($_COOKIE[$oldCookie]);
        }
    }
    if (session_status() === PHP_SESSION_NONE) {
        session_name('LAPTOPSTORE_SID');
        session_start();
    }
}

function start_user_session()
{
    start_unified_session();
}

function start_admin_session()
{
    start_unified_session();
}

function clear_admin_auth()
{
    unset(
        $_SESSION['ok'],
        $_SESSION['admin_id'],
        $_SESSION['admin_user'],
        $_SESSION['admin_name'],
        $_SESSION['admin_group'],
        $_SESSION['admin_group_name']
    );
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
}

function invalidate_admin_cookie()
{
    clear_admin_auth();
}

function set_admin_session($sysUser)
{
    $_SESSION['ok'] = 1;
    $_SESSION['admin_id'] = (int)$sysUser['id'];
    $_SESSION['admin_user'] = $sysUser['username'];
    $_SESSION['admin_name'] = !empty($sysUser['fullname']) ? $sysUser['fullname'] : $sysUser['username'];
    $_SESSION['admin_group'] = (int)$sysUser['id_group_user'];
    $_SESSION['admin_group_name'] = !empty($sysUser['group_name']) ? $sysUser['group_name'] : 'Quản trị viên';
}

function sync_admin_to_customer($conn, $sysUser, $plainPass = '')
{
    ensure_customer_columns($conn);
    $syncEmail = trim($sysUser['email'] ?? '') !== '' ? trim($sysUser['email']) : ($sysUser['username'] . '@laptopstore.local');
    $syncUsername = $sysUser['username'];
    $syncFullname = !empty($sysUser['fullname']) ? $sysUser['fullname'] : $sysUser['username'];

    $cChk = mysqli_prepare(
        $conn,
        "SELECT id, email, fullname FROM tbl_customer WHERE LOWER(TRIM(username)) = LOWER(?) OR LOWER(TRIM(email)) = LOWER(?) ORDER BY (LOWER(TRIM(username)) = LOWER(?)) DESC, id ASC LIMIT 1"
    );
    mysqli_stmt_bind_param($cChk, 'sss', $syncUsername, $syncEmail, $syncUsername);
    mysqli_stmt_execute($cChk);
    $custRow = mysqli_fetch_assoc(mysqli_stmt_get_result($cChk));
    mysqli_stmt_close($cChk);

    if ($custRow) {
        $customerId = (int)$custRow['id'];
        $custEmail = $custRow['email'];
        $custName = $custRow['fullname'] ?: $syncFullname;
    } else {
        $hash = $plainPass !== '' ? hash_password($plainPass) : $sysUser['password'];
        $emptyStr = '';
        $ins = mysqli_prepare(
            $conn,
            "INSERT INTO tbl_customer (username, fullname, email, password, tel, `add`, register_date, active) VALUES (?, ?, ?, ?, ?, ?, NOW(), 1)"
        );
        mysqli_stmt_bind_param($ins, 'ssssss', $syncUsername, $syncFullname, $syncEmail, $hash, $emptyStr, $emptyStr);
        mysqli_stmt_execute($ins);
        $customerId = mysqli_insert_id($conn);
        mysqli_stmt_close($ins);
        $custEmail = $syncEmail;
        $custName = $syncFullname;
    }

    $_SESSION['customer_id'] = $customerId;
    $_SESSION['customer_email'] = $custEmail;
    $_SESSION['customer_name'] = $custName;
}

function chk_login()
{
    if (
        empty($_SESSION['ok']) ||
        (int)$_SESSION['ok'] !== 1 ||
        empty($_SESSION['admin_id']) ||
        empty($_SESSION['admin_user'])
    ) {
        header('Location: index.php?mod=member&act=login');
        exit;
    }
}

function has_permission($conn, $moduleName)
{
    if (
        empty($_SESSION['ok']) ||
        (int)$_SESSION['ok'] !== 1 ||
        empty($_SESSION['admin_id'])
    ) {
        return false;
    }
    $groupId = isset($_SESSION['admin_group']) ? (int)$_SESSION['admin_group'] : 0;
    if ($groupId === 1) {
        return true;
    }
    static $groupPermsCache = [];
    if (!array_key_exists($groupId, $groupPermsCache)) {
        $groupPermsCache[$groupId] = [];
        $stmt = mysqli_prepare(
            $conn,
            "SELECT permissions FROM tbl_group_user WHERE id = ? LIMIT 1"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $groupId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if ($row && !empty($row['permissions'])) {
                $groupPermsCache[$groupId] = array_filter(array_map('trim', explode(',', $row['permissions'])));
            }
        }
    }
    $perms = $groupPermsCache[$groupId];
    return in_array('*', $perms, true) || in_array($moduleName, $perms, true);
}

function require_permission($conn, $moduleName)
{
    chk_login();
    if (!has_permission($conn, $moduleName)) {
        echo '<div class="admin-card"><div class="alert alert-danger">Bạn không có quyền truy cập chức năng này!</div><a href="index.php" class="btn btn-secondary">Quay lại Dashboard</a></div>';
        return false;
    }
    return true;
}

function set_flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function render_flash()
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        $type = e($f['type']);
        $msg = e($f['message']);
        echo '<div class="alert alert-' . $type . '">' . $msg . '</div>';
    }
}

function truncateString($str, $chars, $to_space = true, $replacement = "...")
{
    $str = (string)$str;
    if (function_exists('mb_strlen')) {
        if ($chars >= mb_strlen($str, 'UTF-8')) {
            return $str;
        }
        $sub = mb_substr($str, 0, $chars, 'UTF-8');
        if ($to_space) {
            $spacePos = mb_strrpos($sub, ' ', 0, 'UTF-8');
            if ($spacePos !== false && $spacePos > 0) {
                $sub = mb_substr($sub, 0, $spacePos, 'UTF-8');
            }
        }
        return $sub . $replacement;
    }
    if ($chars >= strlen($str)) {
        return $str;
    }
    $sub = substr($str, 0, $chars);
    if ($to_space) {
        $spacePos = strrpos($sub, ' ');
        if ($spacePos !== false && $spacePos > 0) {
            $sub = substr($sub, 0, $spacePos);
        }
    }
    return $sub . $replacement;
}

function order_status_info($status)
{
    $map = [
        0 => ['Chờ xác nhận', 'badge-warning'],
        1 => ['Đang xử lý', 'badge-info'],
        2 => ['Đang giao hàng', 'badge-primary'],
        3 => ['Hoàn thành', 'badge-success'],
        4 => ['Đã hủy', 'badge-danger'],
    ];
    $s = (int)$status;
    return $map[$s] ?? ['Không xác định', 'badge-secondary'];
}

function get_cart_count()
{
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        return 0;
    }
    $count = 0;
    foreach ($_SESSION['cart'] as $qty) {
        $count += max(0, (int)$qty);
    }
    return $count;
}

function upload_image($inputName, $targetSubdir = 'sanpham', $prefix = 'img_')
{
    if (empty($_FILES[$inputName]) || $_FILES[$inputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }
    $file = $_FILES[$inputName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Lỗi tải ảnh lên (mã ' . $file['error'] . ').'];
    }
    $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'error' => 'Định dạng ảnh không hợp lệ. Chỉ chấp nhận JPG, PNG, GIF, WEBP, SVG.'];
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Kích thước ảnh tối đa 5MB.'];
    }
    $rootDir = dirname(__DIR__);
    $uploadDir = $rootDir . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . $targetSubdir;
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0775, true);
    }
    $filename = $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Không thể lưu file ảnh vào thư mục images/' . $targetSubdir . '.'];
    }
    return ['ok' => true, 'path' => 'images/' . $targetSubdir . '/' . $filename];
}

function pagenav($base_url, $start, $max_value, $num_per_page)
{
    if ($max_value <= $num_per_page || $num_per_page <= 0) {
        return '';
    }
    $start = max(0, (int)$start);
    $totalPages = (int)ceil($max_value / $num_per_page);
    $currentPage = (int)floor($start / $num_per_page) + 1;
    $sep = (strpos($base_url, '?') !== false && substr($base_url, -1) !== '&' && substr($base_url, -1) !== '?') ? '&' : '';
    $urlPrefix = $base_url . $sep;

    $html = '<div class="pagination">';
    if ($currentPage > 1) {
        $prevStart = ($currentPage - 2) * $num_per_page;
        $html .= '<a class="page-link" href="' . e($urlPrefix . 'start=' . $prevStart) . '">&laquo; Trước</a>';
    }
    $from = max(1, $currentPage - 2);
    $to = min($totalPages, $currentPage + 2);
    if ($from > 1) {
        $html .= '<a class="page-link" href="' . e($urlPrefix . 'start=0') . '">1</a>';
        if ($from > 2) {
            $html .= '<span class="page-dots">...</span>';
        }
    }
    for ($p = $from; $p <= $to; $p++) {
        $pStart = ($p - 1) * $num_per_page;
        if ($p === $currentPage) {
            $html .= '<span class="page-link active">' . $p . '</span>';
        } else {
            $html .= '<a class="page-link" href="' . e($urlPrefix . 'start=' . $pStart) . '">' . $p . '</a>';
        }
    }
    if ($to < $totalPages) {
        if ($to < $totalPages - 1) {
            $html .= '<span class="page-dots">...</span>';
        }
        $lastStart = ($totalPages - 1) * $num_per_page;
        $html .= '<a class="page-link" href="' . e($urlPrefix . 'start=' . $lastStart) . '">' . $totalPages . '</a>';
    }
    if ($currentPage < $totalPages) {
        $nextStart = $currentPage * $num_per_page;
        $html .= '<a class="page-link" href="' . e($urlPrefix . 'start=' . $nextStart) . '">Sau &raquo;</a>';
    }
    $html .= '</div>';
    return $html;
}
?>
