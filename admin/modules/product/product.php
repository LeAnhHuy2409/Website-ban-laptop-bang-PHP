<?php
if (!require_permission($conn, 'product')) return;

$a = $_GET['act'] ?? 'list';
switch ($a) {
    case 'add':
        include __DIR__ . '/add.php';
        break;
    case 'edit':
        include __DIR__ . '/edit.php';
        break;
    case 'delete':
        include __DIR__ . '/delete.php';
        break;
    default:
        include __DIR__ . '/list.php';
        break;
}
?>
