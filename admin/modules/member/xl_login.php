<?php
$u = trim($_POST['user'] ?? '');
$p = $_POST['pass'] ?? '';

if ($u === '' || $p === '') {
    $_SESSION['login_error'] = 'Vui lòng nhập tên đăng nhập và mật khẩu.';
    header('Location: index.php?mod=member&act=login');
    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT u.*, g.name AS group_name
     FROM tbl_admin u
     LEFT JOIN tbl_group_admin g ON u.id_group_user = g.id
     WHERE LOWER(TRIM(u.username)) = LOWER(?) OR LOWER(TRIM(u.email)) = LOWER(?)
     ORDER BY (LOWER(TRIM(u.username)) = LOWER(?)) DESC, u.id ASC"
);
mysqli_stmt_bind_param($stmt, 'sss', $u, $u, $u);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

$user = null;
$foundAccount = false;
while ($res && ($row = mysqli_fetch_assoc($res))) {
    $foundAccount = true;
    if (verify_password($p, $row['password'])) {
        $user = $row;
        break;
    }
}
mysqli_stmt_close($stmt);

if ($user) {
    if ((int)$user['status'] !== 1) {
        $_SESSION['login_error'] = 'Tài khoản quản trị này đã bị khóa.';
        header('Location: index.php?mod=member&act=login');
        exit;
    }
    if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
        $newHash = hash_password($p);
        $rehashStmt = mysqli_prepare($conn, "UPDATE tbl_admin SET password = ? WHERE id = ?");
        mysqli_stmt_bind_param($rehashStmt, 'si', $newHash, $user['id']);
        mysqli_stmt_execute($rehashStmt);
        mysqli_stmt_close($rehashStmt);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    set_admin_session($user);
    sync_admin_to_customer($conn, $user, $p);
    unset($_SESSION['cart']);
    header('Location: index.php');
    exit;
}

$_SESSION['login_error'] = $foundAccount ? 'Mật khẩu không chính xác.' : 'Tên đăng nhập hoặc mật khẩu không đúng.';
header('Location: index.php?mod=member&act=login');
exit;
?>