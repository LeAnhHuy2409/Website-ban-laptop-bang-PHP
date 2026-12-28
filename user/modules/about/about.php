<?php
$res = mysqli_query($conn, "SELECT * FROM tbl_about ORDER BY id ASC LIMIT 1");
$about = $res ? mysqli_fetch_assoc($res) : null;
?>
<div class="panel">
    <div class="section-header">
        <h2 class="section-title"><?php echo e($about['title'] ?? 'Giới Thiệu LaptopStore'); ?></h2>
    </div>
    <div style="line-height:1.8;color:#334155;">
        <?php
        if ($about && !empty($about['content'])) {
            echo $about['content'];
        } else {
            echo '<p>Nội dung giới thiệu đang được cập nhật.</p>';
        }
        ?>
    </div>
</div>
