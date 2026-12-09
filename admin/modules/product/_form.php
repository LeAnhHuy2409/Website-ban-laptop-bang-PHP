<?php
// Form dùng chung cho Thêm / Sửa Laptop ($prod, $isEdit, $errors)
$brandGroups = mysqli_query($conn, "SELECT id, name FROM tbl_group_product WHERE level = 1 ORDER BY id ASC");
$usageGroups = mysqli_query($conn, "SELECT id, name FROM tbl_group_product WHERE level = 2 ORDER BY id ASC");
?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><?php echo implode('<br>', array_map('e', $errors)); ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <div class="form-grid">
        <div class="form-group">
            <label>Tên Laptop *</label>
            <input type="text" name="name" class="form-control" value="<?php echo e($prod['name']); ?>" required />
        </div>
        <div class="form-group">
            <label>Thương hiệu (Brand) *</label>
            <input type="text" name="brand" class="form-control" value="<?php echo e($prod['brand']); ?>" placeholder="VD: Apple, Dell, ASUS, HP, Lenovo..." required />
        </div>
        <div class="form-group">
            <label>Danh mục Hãng *</label>
            <select name="id_group" class="form-control">
                <?php if ($brandGroups): while ($bg = mysqli_fetch_assoc($brandGroups)): ?>
                    <option value="<?php echo (int)$bg['id']; ?>" <?php echo (int)$prod['id_group'] === (int)$bg['id'] ? 'selected' : ''; ?>><?php echo e($bg['name']); ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Nhu cầu sử dụng</label>
            <select name="usage_group" class="form-control">
                <?php if ($usageGroups): while ($ug = mysqli_fetch_assoc($usageGroups)): ?>
                    <option value="<?php echo (int)$ug['id']; ?>" <?php echo (int)$prod['usage_group'] === (int)$ug['id'] ? 'selected' : ''; ?>><?php echo e($ug['name']); ?></option>
                <?php endwhile; endif; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Giá bán (VNĐ) *</label>
            <input type="number" name="price" class="form-control" value="<?php echo e($prod['price']); ?>" min="0" required />
        </div>
        <div class="form-group">
            <label>Giá gốc / Giá cũ (VNĐ, nếu có giảm giá)</label>
            <input type="number" name="old_price" class="form-control" value="<?php echo e($prod['old_price']); ?>" min="0" />
        </div>
        <div class="form-group">
            <label>Số lượng tồn kho *</label>
            <input type="number" name="stock" class="form-control" value="<?php echo e($prod['stock']); ?>" min="0" required />
        </div>
        <div class="form-group">
            <label>Bảo hành</label>
            <input type="text" name="warranty" class="form-control" value="<?php echo e($prod['warranty']); ?>" />
        </div>
        <div class="form-group">
            <label>CPU</label>
            <input type="text" name="cpu" class="form-control" value="<?php echo e($prod['cpu']); ?>" placeholder="VD: Intel Core i7-13650HX" />
        </div>
        <div class="form-group">
            <label>RAM</label>
            <input type="text" name="ram" class="form-control" value="<?php echo e($prod['ram']); ?>" placeholder="VD: 16GB DDR5" />
        </div>
        <div class="form-group">
            <label>Ổ cứng (Storage)</label>
            <input type="text" name="storage" class="form-control" value="<?php echo e($prod['storage']); ?>" placeholder="VD: 512GB SSD NVMe" />
        </div>
        <div class="form-group">
            <label>Card đồ họa (GPU)</label>
            <input type="text" name="gpu" class="form-control" value="<?php echo e($prod['gpu']); ?>" placeholder="VD: NVIDIA GeForce RTX 4060 8GB" />
        </div>
        <div class="form-group">
            <label>Màn hình</label>
            <input type="text" name="screen" class="form-control" value="<?php echo e($prod['screen']); ?>" placeholder='VD: 15.6" FHD 144Hz' />
        </div>
        <div class="form-group">
            <label>Hệ điều hành</label>
            <input type="text" name="os" class="form-control" value="<?php echo e($prod['os']); ?>" />
        </div>
        <div class="form-group">
            <label>Trọng lượng</label>
            <input type="text" name="weight" class="form-control" value="<?php echo e($prod['weight']); ?>" placeholder="VD: 1.55 kg" />
        </div>
        <div class="form-group">
            <label>Pin</label>
            <input type="text" name="battery" class="form-control" value="<?php echo e($prod['battery']); ?>" placeholder="VD: 4-cell 70Wh" />
        </div>
    </div>

    <div class="form-grid">
        <div class="form-group">
            <label>Tải ảnh sản phẩm mới</label>
            <input type="file" name="photo_file" class="form-control" accept="image/*" />
        </div>
        <div class="form-group">
            <label>Hoặc đường dẫn ảnh hiện có</label>
            <input type="text" name="photo" class="form-control" value="<?php echo e($prod['photo']); ?>" placeholder="images/sanpham/..." />
        </div>
    </div>

    <?php if (!empty($prod['photo'])): ?>
        <div style="margin-bottom:14px;">
            <img src="../<?php echo e($prod['photo']); ?>" alt="" style="max-height:110px;border-radius:6px;border:1px solid #e2e8f0;" />
        </div>
    <?php endif; ?>

    <div class="form-group">
        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
            <input type="checkbox" name="featured" value="1" <?php echo !empty($prod['featured']) ? 'checked' : ''; ?> />
            Hiển thị ở mục Laptop Nổi Bật trên trang chủ
        </label>
    </div>

    <div class="form-group">
        <label>Mô tả ngắn</label>
        <textarea name="sumary" rows="3" class="form-control"><?php echo e($prod['sumary']); ?></textarea>
    </div>

    <div class="form-group">
        <label>Bài viết chi tiết</label>
        <textarea name="detail" id="editor_detail" rows="8" class="form-control"><?php echo e($prod['detail']); ?></textarea>
    </div>

    <button type="submit" class="btn btn-primary"><?php echo $isEdit ? 'Cập nhật Laptop' : 'Thêm Laptop mới'; ?></button>
</form>

<script>
if (typeof CKEDITOR !== 'undefined' && document.getElementById('editor_detail')) {
    CKEDITOR.replace('editor_detail');
}
</script>
