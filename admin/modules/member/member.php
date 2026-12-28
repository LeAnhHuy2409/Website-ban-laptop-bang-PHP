<?php
$a = $_GET['act'] ?? 'list';
switch ($a) {
    case 'login':
        include __DIR__ . '/login.php';
        break;
    case 'xl_login':
        include __DIR__ . '/xl_login.php';
        break;
    case 'logout':
        include __DIR__ . '/logout.php';
        break;
    case 'add':
        include __DIR__ . '/add.php';
        break;
    case 'edit':
        include __DIR__ . '/edit.php';
        break;
    case 'delete':
        include __DIR__ . '/delete.php';
        break;
    case 'toggle':
        include __DIR__ . '/toggle.php';
        break;
    case 'groups':
    case 'group_add':
    case 'group_edit':
    case 'group_delete':
        include __DIR__ . '/groups.php';
        break;
    case 'password':
        include __DIR__ . '/password.php';
        break;
    default:
        include __DIR__ . '/list.php';
        break;
}
?>