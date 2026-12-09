<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = mysqli_prepare($conn, "SELECT * FROM tbl_product WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$prod = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$prod) {
    echo '<div class="admin-card"><div class="alert alert-danger">Không tìm thấy sản phẩm!</div><a href="index.php?mod=product" class="btn btn-secondary">Quay lại</a></div>';
    return;
}

$isEdit = true;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = ['name', 'brand', 'id_group', 'usage_group', 'price', 'old_price', 'stock', 'warranty', 'cpu', 'ram', 'storage', 'gpu', 'screen', 'os', 'weight', 'battery', 'photo', 'sumary', 'detail'];
    foreach ($fields as $k) {
        $prod[$k] = trim($_POST[$k] ?? '');
    }
    $prod['featured'] = isset($_POST['featured']) ? 1 : 0;

    if ($prod['name'] === '') $errors[] = 'Vui lòng nhập tên laptop.';
    if ($prod['brand'] === '') $errors[] = 'Vui lòng nhập thương hiệu.';
    if ((float)$prod['price'] <= 0) $errors[] = 'Giá bán phải lớn hơn 0.';

    $upload = upload_image('photo_file', 'sanpham', 'laptop_');
    if (!$upload['ok']) {
        $errors[] = $upload['error'];
    } elseif ($upload['path'] !== null) {
        $prod['photo'] = $upload['path'];
    }

    if (empty($errors)) {
        $price = (float)$prod['price'];
        $oldPrice = (float)$prod['old_price'];
        $idGroup = (int)$prod['id_group'];
        $usageGroup = (int)$prod['usage_group'];
        $stock = max(0, (int)$prod['stock']);
        $featured = (int)$prod['featured'];

        $uStmt = mysqli_prepare(
            $conn,
            "UPDATE tbl_product SET name=?, price=?, old_price=?, id_group=?, usage_group=?, brand=?, cpu=?, ram=?, storage=?, gpu=?, screen=?, os=?, weight=?, battery=?, warranty=?, stock=?, featured=?, photo=?, sumary=?, detail=? WHERE id=?"
        );
        mysqli_stmt_bind_param(
            $uStmt,
            'sddiissssssssssiisssi',
            $prod['name'], $price, $oldPrice, $idGroup, $usageGroup,
            $prod['brand'], $prod['cpu'], $prod['ram'], $prod['storage'], $prod['gpu'],
            $prod['screen'], $prod['os'], $prod['weight'], $prod['battery'], $prod['warranty'],
            $stock, $featured, $prod['photo'], $prod['sumary'], $prod['detail'], $id
        );
        if (mysqli_stmt_execute($uStmt)) {
            mysqli_stmt_close($uStmt);
            set_flash('success', 'Đã cập nhật thông tin Laptop.');
            header('Location: index.php?mod=product');
            exit;
        }
        mysqli_stmt_close($uStmt);
        $errors[] = 'Không thể cập nhật sản phẩm (tên sản phẩm có thể bị trùng).';
    }
}
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Sửa Laptop: <?php echo e($prod['name']); ?></h2>
        <a href="index.php?mod=product" class="btn btn-secondary btn-sm">&larr; Quay lại danh sách</a>
    </div>
    <?php include __DIR__ . '/_form.php'; ?>
</div>
