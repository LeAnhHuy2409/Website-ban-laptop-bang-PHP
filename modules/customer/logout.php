<?php
unset($_SESSION['customer_id'], $_SESSION['customer_email'], $_SESSION['customer_name']);
invalidate_admin_cookie();
set_flash('info', 'Bạn đã đăng xuất.');
redirect_to('index.php');
?>
