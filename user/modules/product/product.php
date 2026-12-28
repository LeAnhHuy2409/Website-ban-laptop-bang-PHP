<?php
$a = $_GET['act'] ?? 'list';
switch ($a) {
    case 'detail':
        include __DIR__ . '/detail.php';
        break;
    default:
        include __DIR__ . '/list.php';
        break;
}
?>
