<?php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = mysqli_prepare($conn, "SELECT n.*, g.name AS group_name FROM tbl_news n LEFT JOIN tbl_group_news g ON n.id_group = g.id WHERE n.id = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$article = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$article):
?>
    <div class="panel">
        <div class="alert alert-danger">Không tìm thấy bài viết!</div>
        <a href="index.php?mod=news" class="btn btn-primary">Quay lại Tin tức</a>
    </div>
<?php
    return;
endif;
?>
<div class="panel">
    <div style="margin-bottom:12px;font-size:13px;color:#64748b;">
        <a href="index.php">Trang chủ</a> &raquo;
        <a href="index.php?mod=news">Tin tức</a> &raquo;
        <strong><?php echo e($article['title']); ?></strong>
    </div>

    <?php if (!empty($article['group_name'])): ?>
        <span class="badge badge-info" style="margin-bottom:8px;"><?php echo e($article['group_name']); ?></span>
    <?php endif; ?>
    <h1 style="font-size:24px;color:#0f172a;margin-bottom:8px;"><?php echo e($article['title']); ?></h1>
    <div style="font-size:13px;color:#64748b;margin-bottom:16px;">Ngày đăng: <?php echo date('d/m/Y H:i', strtotime($article['post_date'])); ?></div>

    <?php if (!empty($article['photo'])): ?>
        <img src="<?php echo e($article['photo']); ?>" alt="<?php echo e($article['title']); ?>" style="max-height:340px;width:100%;object-fit:cover;border-radius:10px;margin-bottom:18px;" />
    <?php endif; ?>

    <?php if (!empty($article['sumary'])): ?>
        <p style="font-weight:600;color:#334155;font-size:15px;margin-bottom:14px;background:#f8fafc;padding:12px;border-left:4px solid #2563eb;border-radius:4px;">
            <?php echo e($article['sumary']); ?>
        </p>
    <?php endif; ?>

    <div style="line-height:1.8;color:#1e293b;">
        <?php echo $article['detail']; ?>
    </div>

    <div style="margin-top:24px;padding-top:14px;border-top:1px solid #e2e8f0;">
        <a href="index.php?mod=news" class="btn btn-outline">&larr; Quay lại danh sách tin tức</a>
    </div>
</div>
