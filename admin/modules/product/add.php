<?php
$isEdit = false;
$errors = [];
$prod = [
    'name' => '', 'brand' => '', 'id_group' => 3, 'usage_group' => 11,
    'price' => '', 'old_price' => 0, 'stock' => 10, 'warranty' => '12 tháng chính hãng',
    'cpu' => '', 'ram' => '', 'storage' => '', 'gpu' => '', 'screen' => '',
    'os' => 'Windows 11 Home', 'weight' => '', 'battery' => '',
    'photo' => 'images/sanpham/dell-inspiron-15-3530.svg', 'featured' => 0,
    'sumary' => '', 'detail' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($prod) as $k) {
        if ($k === 'featured') {
            $prod[$k] = isset($_POST['featured']) ? 1 : 0;
        } else {
            $prod[$k] = trim($_POST[$k] ?? $prod[$k]);
        }
    }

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

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO tbl_product (name, price, old_price, id_group, usage_group, brand, cpu, ram, storage, gpu, screen, os, weight, battery, warranty, stock, featured, photo, sumary, detail, post_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
        );
        mysqli_stmt_bind_param(
            $stmt,
            'sddiissssssssssiisss',
            $prod['name'], $price, $oldPrice, $idGroup, $usageGroup,
            $prod['brand'], $prod['cpu'], $prod['ram'], $prod['storage'], $prod['gpu'],
            $prod['screen'], $prod['os'], $prod['weight'], $prod['battery'], $prod['warranty'],
            $stock, $featured, $prod['photo'], $prod['sumary'], $prod['detail']
        );
        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            set_flash('success', 'Đã thêm Laptop mới thành công.');
            header('Location: index.php?mod=product');
            exit;
        }
        mysqli_stmt_close($stmt);
        $errors[] = 'Không thể thêm sản phẩm (tên sản phẩm có thể đã tồn tại).';
    }
}
?>
<div class="admin-card">
    <div class="admin-card-header">
        <h2>Thêm Laptop mới</h2>
        <a href="index.php?mod=product" class="btn btn-secondary btn-sm">&larr; Quay lại danh sách</a>
    </div>
    <?php include __DIR__ . '/_form.php'; ?>
</div>
