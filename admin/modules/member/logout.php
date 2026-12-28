<?php
clear_admin_auth();
unset($_SESSION['customer_id'], $_SESSION['customer_email'], $_SESSION['customer_name'], $_SESSION['cart']);
header('Location: index.php?mod=member&act=login');
exit;
?>
