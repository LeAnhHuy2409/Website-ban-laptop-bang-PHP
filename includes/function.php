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

function get_default_store_contact_info()
{
    return [
        'title' => 'Thông tin Showroom LaptopStore',
        'address' => 'Số 298 Cầu Diễn, Bắc Từ Liêm, Hà Nội',
        'sales_hotline' => '1900 6868',
        'support_hotline' => '0912 184 155',
        'email' => 'support@laptopstore.vn',
        'working_hours' => '08:00 - 21:30 (Tất cả các ngày trong tuần)',
    ];
}

function ensure_contact_info_table($conn)
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $ddl = "CREATE TABLE IF NOT EXISTS `tbl_contact_info` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `title` varchar(255) NOT NULL DEFAULT 'Thông tin Showroom LaptopStore',
        `address` varchar(255) NOT NULL DEFAULT '',
        `sales_hotline` varchar(100) NOT NULL DEFAULT '',
        `support_hotline` varchar(100) NOT NULL DEFAULT '',
        `email` varchar(150) NOT NULL DEFAULT '',
        `working_hours` varchar(255) NOT NULL DEFAULT '',
        `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    if (!@mysqli_query($conn, $ddl)) {
        return;
    }

    $cntRes = @mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM tbl_contact_info");
    $cntRow = $cntRes ? mysqli_fetch_assoc($cntRes) : null;
    if ($cntRes) {
        mysqli_free_result($cntRes);
    }

    if ((int)($cntRow['cnt'] ?? 0) === 0) {
        $def = get_default_store_contact_info();
        $ins = @mysqli_prepare(
            $conn,
            "INSERT INTO tbl_contact_info (title, address, sales_hotline, support_hotline, email, working_hours, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW())"
        );
        if ($ins) {
            mysqli_stmt_bind_param(
                $ins,
                'ssssss',
                $def['title'],
                $def['address'],
                $def['sales_hotline'],
                $def['support_hotline'],
                $def['email'],
                $def['working_hours']
            );
            @mysqli_stmt_execute($ins);
            mysqli_stmt_close($ins);
        }
    }
}

function get_store_contact_info($conn, $refresh = false)
{
    static $cached = null;
    if ($cached !== null && !$refresh) {
        return $cached;
    }

    $row = null;
    $res = @mysqli_query($conn, "SELECT * FROM tbl_contact_info ORDER BY id ASC LIMIT 1");
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        mysqli_free_result($res);
    }

    if (!$row) {
        ensure_contact_info_table($conn);
        $res2 = @mysqli_query($conn, "SELECT * FROM tbl_contact_info ORDER BY id ASC LIMIT 1");
        if ($res2) {
            $row = mysqli_fetch_assoc($res2);
            mysqli_free_result($res2);
        }
    }

    $defaults = get_default_store_contact_info();
    $cached = $row ? array_merge($defaults, $row) : $defaults;
    return $cached;
}

function ensure_news_group_nullable_fk($conn)
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $colRes = @mysqli_query($conn, "SHOW COLUMNS FROM `tbl_news` LIKE 'id_group'");
    $colRow = $colRes ? mysqli_fetch_assoc($colRes) : null;
    if ($colRes) {
        mysqli_free_result($colRes);
    }
    if (!$colRow) {
        return;
    }

    $isNullable = strtoupper((string)($colRow['Null'] ?? 'NO')) === 'YES';

    $dbName = defined('DB_NAME') ? DB_NAME : 'database';
    $deleteRule = '';
    $fkStmt = @mysqli_prepare(
        $conn,
        "SELECT DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
         WHERE CONSTRAINT_SCHEMA = ? AND TABLE_NAME = 'tbl_news' AND CONSTRAINT_NAME = 'fk_news_group' LIMIT 1"
    );
    if ($fkStmt) {
        mysqli_stmt_bind_param($fkStmt, 's', $dbName);
        if (@mysqli_stmt_execute($fkStmt)) {
            $fkRes = mysqli_stmt_get_result($fkStmt);
            $fkRow = $fkRes ? mysqli_fetch_assoc($fkRes) : null;
            $deleteRule = strtoupper((string)($fkRow['DELETE_RULE'] ?? ''));
        }
        mysqli_stmt_close($fkStmt);
    }

    if ($isNullable && $deleteRule === 'SET NULL') {
        return;
    }

    if ($deleteRule !== '') {
        @mysqli_query($conn, "ALTER TABLE `tbl_news` DROP FOREIGN KEY `fk_news_group`");
    }
    if (!$isNullable) {
        @mysqli_query($conn, "ALTER TABLE `tbl_news` MODIFY COLUMN `id_group` int(11) DEFAULT NULL");
    }
    @mysqli_query(
        $conn,
        "ALTER TABLE `tbl_news` ADD CONSTRAINT `fk_news_group` FOREIGN KEY (`id_group`) REFERENCES `tbl_group_news` (`id`) ON DELETE SET NULL ON UPDATE CASCADE"
    );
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
        $_SESSION['admin_group_name'],
        $_SESSION['admin_portal_visited']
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
        "SELECT id, email, fullname, password FROM tbl_customer WHERE LOWER(TRIM(username)) = LOWER(?) OR LOWER(TRIM(email)) = LOWER(?) ORDER BY (LOWER(TRIM(username)) = LOWER(?)) DESC, id ASC LIMIT 1"
    );
    mysqli_stmt_bind_param($cChk, 'sss', $syncUsername, $syncEmail, $syncUsername);
    mysqli_stmt_execute($cChk);
    $custRow = mysqli_fetch_assoc(mysqli_stmt_get_result($cChk));
    mysqli_stmt_close($cChk);

    if ($custRow) {
        $customerId = (int)$custRow['id'];
        $custEmail = $custRow['email'];
        $custName = $custRow['fullname'] ?: $syncFullname;
        if (password_needs_rehash((string)($custRow['password'] ?? ''), PASSWORD_DEFAULT)) {
            $newCustHash = $plainPass !== '' ? hash_password($plainPass) : (string)$sysUser['password'];
            if ($newCustHash !== '' && !password_needs_rehash($newCustHash, PASSWORD_DEFAULT)) {
                $upCust = mysqli_prepare($conn, "UPDATE tbl_customer SET password = ? WHERE id = ?");
                if ($upCust) {
                    mysqli_stmt_bind_param($upCust, 'si', $newCustHash, $customerId);
                    mysqli_stmt_execute($upCust);
                    mysqli_stmt_close($upCust);
                }
            }
        }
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

function is_admin_session_active($conn = null)
{
    if (
        empty($_SESSION['ok']) ||
        (int)$_SESSION['ok'] !== 1 ||
        empty($_SESSION['admin_id']) ||
        empty($_SESSION['admin_user'])
    ) {
        return false;
    }

    if (!$conn) {
        return true;
    }

    static $statusCache = [];
    $adminId = (int)$_SESSION['admin_id'];
    if ($adminId <= 0) {
        return false;
    }

    if (!array_key_exists($adminId, $statusCache)) {
        $statusCache[$adminId] = false;
        $stmt = mysqli_prepare($conn, "SELECT status FROM tbl_admin WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $adminId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            $statusCache[$adminId] = ($row && (int)$row['status'] === 1);
        }
    }

    return $statusCache[$adminId];
}

function can_show_admin_switch($conn = null)
{
    return !empty($_SESSION['admin_portal_visited']) && is_admin_session_active($conn);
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

function get_all_permission_modules()
{
    return [
        'product'  => 'Quản lý Laptop',
        'category' => 'Quản lý Danh mục',
        'cart'     => 'Quản lý Đơn hàng',
        'customer' => 'Quản lý Khách hàng',
        'news'     => 'Quản lý Tin tức',
        'slides'   => 'Quản lý Slide banner',
        'about'    => 'Quản lý Giới thiệu',
        'contact'  => 'Quản lý Liên hệ',
        'member'   => 'Quản lý Tài khoản & Phân quyền',
    ];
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
    $adminId = (int)$_SESSION['admin_id'];
    static $userAuthCache = [];
    if (!array_key_exists($adminId, $userAuthCache)) {
        $userAuthCache[$adminId] = ['active' => false, 'group_id' => 0, 'perms' => []];
        $stmt = mysqli_prepare(
            $conn,
            "SELECT u.status, u.id_group_user, g.name AS group_name, g.permissions
             FROM tbl_admin u
             LEFT JOIN tbl_group_admin g ON u.id_group_user = g.id
             WHERE u.id = ? LIMIT 1"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $adminId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if ($row && (int)$row['status'] === 1) {
                $gid = (int)$row['id_group_user'];
                $_SESSION['admin_group'] = $gid;
                if (!empty($row['group_name'])) {
                    $_SESSION['admin_group_name'] = $row['group_name'];
                }
                $perms = $gid === 1
                    ? ['*']
                    : array_filter(array_map('trim', explode(',', (string)($row['permissions'] ?? ''))));
                $userAuthCache[$adminId] = ['active' => true, 'group_id' => $gid, 'perms' => $perms];
            }
        }
    }
    $info = $userAuthCache[$adminId];
    if (!$info['active']) {
        return false;
    }
    $perms = $info['perms'];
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

function ensure_cart_table($conn)
{
    static $checked = false;
    if ($checked || !($conn instanceof mysqli)) {
        return;
    }
    $checked = true;

    $chk = @mysqli_query($conn, "SHOW TABLES LIKE 'tbl_cart'");
    $exists = ($chk && mysqli_num_rows($chk) > 0);
    if ($chk) {
        mysqli_free_result($chk);
    }
    if ($exists) {
        return;
    }

    $ddl = "CREATE TABLE IF NOT EXISTS `tbl_cart` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `id_customer` int(11) NOT NULL,
        `id_product` int(11) NOT NULL,
        `quantity` int(11) unsigned NOT NULL DEFAULT 1,
        `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
        PRIMARY KEY (`id`),
        UNIQUE KEY `uq_cart_customer_product` (`id_customer`, `id_product`),
        KEY `idx_cart_customer` (`id_customer`),
        KEY `idx_cart_product` (`id_product`),
        CONSTRAINT `fk_cart_customer` FOREIGN KEY (`id_customer`) REFERENCES `tbl_customer` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_cart_product` FOREIGN KEY (`id_product`) REFERENCES `tbl_product` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    @mysqli_query($conn, $ddl);
}

function get_logged_in_customer_id($conn = null)
{
    $cid = isset($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : 0;
    if ($cid <= 0) {
        return 0;
    }
    if (!($conn instanceof mysqli)) {
        return $cid;
    }

    static $validCache = [];
    if (!array_key_exists($cid, $validCache)) {
        $validCache[$cid] = false;
        $stmt = mysqli_prepare($conn, "SELECT active FROM tbl_customer WHERE id = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $cid);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if ($row && ((int)$row['active'] === 1 || is_admin_session_active($conn))) {
                $validCache[$cid] = true;
            }
        }
    }

    if (!$validCache[$cid]) {
        unset($_SESSION['customer_id'], $_SESSION['customer_email'], $_SESSION['customer_name'], $_SESSION['cart']);
        return 0;
    }

    return $cid;
}

function get_cart_count($conn = null)
{
    $conn = $conn ?: ($GLOBALS['conn'] ?? null);
    $cid = get_logged_in_customer_id($conn);
    if ($cid <= 0 || !($conn instanceof mysqli)) {
        return 0;
    }

    ensure_cart_table($conn);
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COALESCE(SUM(LEAST(c.quantity, p.stock)), 0) AS total_qty
         FROM tbl_cart c
         INNER JOIN tbl_product p ON p.id = c.id_product
         WHERE c.id_customer = ? AND p.stock > 0 AND c.quantity > 0"
    );
    if (!$stmt) {
        return 0;
    }
    mysqli_stmt_bind_param($stmt, 'i', $cid);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);
    return (int)($row['total_qty'] ?? 0);
}

function get_customer_cart_items($conn, $customerId)
{
    $customerId = (int)$customerId;
    if ($customerId <= 0 || !($conn instanceof mysqli)) {
        return ['items' => [], 'grandTotal' => 0.0, 'totalCount' => 0];
    }

    ensure_cart_table($conn);
    $stmt = mysqli_prepare(
        $conn,
        "SELECT p.id, p.name, p.price, p.photo, p.stock, c.quantity
         FROM tbl_cart c
         INNER JOIN tbl_product p ON p.id = c.id_product
         WHERE c.id_customer = ?
         ORDER BY c.id ASC"
    );
    if (!$stmt) {
        return ['items' => [], 'grandTotal' => 0.0, 'totalCount' => 0];
    }

    mysqli_stmt_bind_param($stmt, 'i', $customerId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    $items = [];
    $grandTotal = 0.0;
    $totalCount = 0;
    $delStmt = mysqli_prepare($conn, "DELETE FROM tbl_cart WHERE id_customer = ? AND id_product = ?");
    $updStmt = mysqli_prepare($conn, "UPDATE tbl_cart SET quantity = ? WHERE id_customer = ? AND id_product = ?");

    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $pid = (int)$row['id'];
        $stock = (int)$row['stock'];
        $rawQty = (int)$row['quantity'];
        if ($stock <= 0 || $rawQty <= 0) {
            if ($delStmt) {
                mysqli_stmt_bind_param($delStmt, 'ii', $customerId, $pid);
                mysqli_stmt_execute($delStmt);
            }
            continue;
        }

        $qty = min($stock, $rawQty);
        if ($qty !== $rawQty && $updStmt) {
            mysqli_stmt_bind_param($updStmt, 'iii', $qty, $customerId, $pid);
            mysqli_stmt_execute($updStmt);
        }

        $sub = (float)$row['price'] * $qty;
        $grandTotal += $sub;
        $totalCount += $qty;
        $row['cart_qty'] = $qty;
        $row['subtotal'] = $sub;
        $items[] = $row;
    }

    if ($delStmt) {
        mysqli_stmt_close($delStmt);
    }
    if ($updStmt) {
        mysqli_stmt_close($updStmt);
    }
    mysqli_stmt_close($stmt);

    return ['items' => $items, 'grandTotal' => $grandTotal, 'totalCount' => $totalCount];
}

function add_to_customer_cart($conn, $customerId, $productId, $qty = 1)
{
    $customerId = (int)$customerId;
    $productId = (int)$productId;
    $qty = max(1, (int)$qty);
    if ($customerId <= 0 || $productId <= 0 || !($conn instanceof mysqli)) {
        return ['ok' => false];
    }

    ensure_cart_table($conn);
    $pStmt = mysqli_prepare($conn, "SELECT id, name, stock FROM tbl_product WHERE id = ? LIMIT 1");
    if (!$pStmt) {
        return ['ok' => false];
    }
    mysqli_stmt_bind_param($pStmt, 'i', $productId);
    mysqli_stmt_execute($pStmt);
    $prod = mysqli_fetch_assoc(mysqli_stmt_get_result($pStmt));
    mysqli_stmt_close($pStmt);

    if (!$prod || (int)$prod['stock'] <= 0) {
        return ['ok' => false];
    }

    $currentQty = 0;
    $cStmt = mysqli_prepare($conn, "SELECT quantity FROM tbl_cart WHERE id_customer = ? AND id_product = ? LIMIT 1");
    if ($cStmt) {
        mysqli_stmt_bind_param($cStmt, 'ii', $customerId, $productId);
        mysqli_stmt_execute($cStmt);
        $cRow = mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt));
        mysqli_stmt_close($cStmt);
        $currentQty = (int)($cRow['quantity'] ?? 0);
    }

    $newQty = min((int)$prod['stock'], $currentQty + $qty);
    $uStmt = mysqli_prepare(
        $conn,
        "INSERT INTO tbl_cart (id_customer, id_product, quantity)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)"
    );
    if (!$uStmt) {
        return ['ok' => false];
    }
    mysqli_stmt_bind_param($uStmt, 'iii', $customerId, $productId, $newQty);
    $execOk = mysqli_stmt_execute($uStmt);
    mysqli_stmt_close($uStmt);

    if (!$execOk) {
        return ['ok' => false];
    }
    return ['ok' => true, 'name' => $prod['name'], 'quantity' => $newQty];
}

function set_customer_cart_quantities($conn, $customerId, array $qtyMap)
{
    $customerId = (int)$customerId;
    if ($customerId <= 0 || !($conn instanceof mysqli)) {
        return;
    }

    ensure_cart_table($conn);
    $postedIds = array_values(array_unique(array_filter(array_map('intval', array_keys($qtyMap)), static function ($v) {
        return $v > 0;
    })));

    $stockMap = [];
    if (!empty($postedIds)) {
        $idList = implode(',', $postedIds);
        $sRes = mysqli_query($conn, "SELECT id, stock FROM tbl_product WHERE id IN ($idList)");
        if ($sRes) {
            while ($sRow = mysqli_fetch_assoc($sRes)) {
                $stockMap[(int)$sRow['id']] = (int)$sRow['stock'];
            }
        }
    }

    $delStmt = mysqli_prepare($conn, "DELETE FROM tbl_cart WHERE id_customer = ? AND id_product = ?");
    $upsertStmt = mysqli_prepare(
        $conn,
        "INSERT INTO tbl_cart (id_customer, id_product, quantity)
         VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)"
    );

    foreach ($qtyMap as $pid => $q) {
        $pid = (int)$pid;
        $q = (int)$q;
        if ($pid <= 0) {
            continue;
        }
        if ($q <= 0 || !isset($stockMap[$pid]) || $stockMap[$pid] <= 0) {
            if ($delStmt) {
                mysqli_stmt_bind_param($delStmt, 'ii', $customerId, $pid);
                mysqli_stmt_execute($delStmt);
            }
        } elseif ($upsertStmt) {
            $clamped = min($stockMap[$pid], $q);
            mysqli_stmt_bind_param($upsertStmt, 'iii', $customerId, $pid, $clamped);
            mysqli_stmt_execute($upsertStmt);
        }
    }

    if ($delStmt) {
        mysqli_stmt_close($delStmt);
    }
    if ($upsertStmt) {
        mysqli_stmt_close($upsertStmt);
    }
}

function remove_from_customer_cart($conn, $customerId, $productId = 0, $clearAll = false)
{
    $customerId = (int)$customerId;
    $productId = (int)$productId;
    if ($customerId <= 0 || !($conn instanceof mysqli)) {
        return false;
    }

    ensure_cart_table($conn);
    if ($clearAll) {
        $stmt = mysqli_prepare($conn, "DELETE FROM tbl_cart WHERE id_customer = ?");
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, 'i', $customerId);
    } elseif ($productId > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM tbl_cart WHERE id_customer = ? AND id_product = ?");
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, 'ii', $customerId, $productId);
    } else {
        return false;
    }

    $ok = mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $ok && $affected > 0;
}

function clear_customer_cart($conn, $customerId)
{
    $customerId = (int)$customerId;
    if ($customerId <= 0 || !($conn instanceof mysqli)) {
        return false;
    }

    ensure_cart_table($conn);
    $stmt = mysqli_prepare($conn, "DELETE FROM tbl_cart WHERE id_customer = ?");
    if (!$stmt) {
        return false;
    }
    mysqli_stmt_bind_param($stmt, 'i', $customerId);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    return $ok;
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
