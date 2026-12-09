<?php
if (!require_permission($conn, 'cart')) return;

$a = $_GET['act'] ?? 'list';
switch ($a) {
    case 'detail':
        include __DIR__ . '/detail.php';
        break;
    case 'delete':
        include __DIR__ . '/delete.php';
        break;
    default:
        include __DIR__ . '/list.php';
        break;
}
?>
