<?php
$a = $_GET['act'] ?? 'xl_search';
switch ($a) {
    case 'xl_search':
    default:
        include __DIR__ . '/xl_search.php';
        break;
}
?>
