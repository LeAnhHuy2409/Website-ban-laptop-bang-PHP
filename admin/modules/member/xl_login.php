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
    "SELECT u.*, g.name AS group_name FROM tbl_user u LEFT JOIN tbl_group_user g ON u.id_group_user = g.id WHERE u.username = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 's', $u);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($user && verify_password($p, $user['password'])) {
    if ((int)$user['status'] !== 1) {
        $_SESSION['login_error'] = 'Tài khoản quản trị này đã bị khóa.';
        header('Location: index.php?mod=member&act=login');
        exit;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    set_admin_session($user);
    sync_admin_to_customer($conn, $user, $p);
    header('Location: index.php');
    exit;
}

$_SESSION['login_error'] = 'Tên đăng nhập hoặc mật khẩu không đúng.';
header('Location: index.php?mod=member&act=login');
exit;
?>
