<?php
$act = $_GET['act'] ?? 'list';
if ($act === 'detail') {
    include __DIR__ . '/detail.php';
    return;
}

$groupId = isset($_GET['group']) ? (int)$_GET['group'] : 0;
$perPage = 6;
$start = isset($_GET['start']) ? max(0, (int)$_GET['start']) : 0;

$groupsRes = mysqli_query($conn, "SELECT * FROM tbl_group_news ORDER BY id ASC");

$whereSql = '1=1';
$params = [];
$types = '';
if ($groupId > 0) {
    $whereSql = 'n.id_group = ?';
    $params[] = $groupId;
    $types = 'i';
}

$cStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM tbl_news n WHERE $whereSql");
if ($types !== '') mysqli_stmt_bind_param($cStmt, $types, ...$params);
mysqli_stmt_execute($cStmt);
$totalRows = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt))['cnt'] ?? 0);
mysqli_stmt_close($cStmt);

$dStmt = mysqli_prepare($conn, "SELECT n.*, g.name AS group_name FROM tbl_news n LEFT JOIN tbl_group_news g ON n.id_group = g.id WHERE $whereSql ORDER BY n.post_date DESC LIMIT ?, ?");
$dTypes = $types . 'ii';
$dParams = array_merge($params, [$start, $perPage]);
mysqli_stmt_bind_param($dStmt, $dTypes, ...$dParams);
mysqli_stmt_execute($dStmt);
$newsRes = mysqli_stmt_get_result($dStmt);
?>
<div class="panel">
    <div class="section-header">
        <h2 class="section-title">Tin Tức &amp; Tư Vấn Công Nghệ</h2>
        <div class="filter-bar">
            <a href="index.php?mod=news" class="btn btn-sm <?php echo $groupId === 0 ? 'btn-primary' : 'btn-outline'; ?>">Tất cả</a>
            <?php if ($groupsRes): while ($gn = mysqli_fetch_assoc($groupsRes)): ?>
                <a href="index.php?mod=news&group=<?php echo (int)$gn['id']; ?>" class="btn btn-sm <?php echo $groupId === (int)$gn['id'] ? 'btn-primary' : 'btn-outline'; ?>">
                    <?php echo e($gn['name']); ?>
                </a>
            <?php endwhile; endif; ?>
        </div>
    </div>

    <?php if ($totalRows === 0): ?>
        <div class="alert alert-info">Chưa có bài viết nào trong chuyên mục này.</div>
    <?php else: ?>
        <div class="news-grid">
            <?php while ($n = mysqli_fetch_assoc($newsRes)): ?>
                <article class="news-card">
                    <a href="index.php?mod=news&act=detail&id=<?php echo (int)$n['id']; ?>">
                        <img src="<?php echo e($n['photo']); ?>" alt="<?php echo e($n['title']); ?>" />
                    </a>
                    <div class="news-card-body">
                        <?php if (!empty($n['group_name'])): ?>
                            <span class="badge badge-info" style="margin-bottom:6px;"><?php echo e($n['group_name']); ?></span>
                        <?php endif; ?>
                        <h4>
                            <a href="index.php?mod=news&act=detail&id=<?php echo (int)$n['id']; ?>"><?php echo e($n['title']); ?></a>
                        </h4>
                        <p style="margin-bottom:8px;"><?php echo e(truncateString($n['sumary'], 130, true)); ?></p>
                        <div style="font-size:12px;color:#94a3b8;"><?php echo date('d/m/Y', strtotime($n['post_date'])); ?></div>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
        <?php echo pagenav('index.php?mod=news' . ($groupId > 0 ? '&group=' . $groupId : ''), $start, $totalRows, $perPage); ?>
    <?php endif; ?>
</div>
<?php mysqli_stmt_close($dStmt); ?>
