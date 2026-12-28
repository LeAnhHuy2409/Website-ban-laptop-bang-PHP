<?php
unset($_SESSION['customer_id'], $_SESSION['customer_email'], $_SESSION['customer_name'], $_SESSION['cart'], $_SESSION['ai_chat_history'], $_SESSION['ai_last_req_ts']);
invalidate_admin_cookie();
set_flash('info', 'Bạn đã đăng xuất.');
redirect_to('index.php');
?>
