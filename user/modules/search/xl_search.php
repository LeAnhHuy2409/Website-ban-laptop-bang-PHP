<?php
$keyword = trim($_GET['q'] ?? ($_POST['name'] ?? ''));
$perPage = 8;
$start = isset($_GET['start']) ? max(0, (int)$_GET['start']) : 0;
?>
<div class="panel">
    <div class="section-header">
        <h2 class="section-title">Kết quả tìm kiếm<?php echo $keyword !== '' ? ': "' . e($keyword) . '"' : ''; ?></h2>
    </div>

    <?php
    if ($keyword === ''):
        echo '<div class="alert alert-warning">Vui lòng nhập từ khóa tên laptop, hãng hoặc cấu hình để tìm kiếm.</div>';
    else:
        $like = '%' . $keyword . '%';
        $cStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM tbl_product WHERE name LIKE ? OR brand LIKE ? OR cpu LIKE ? OR gpu LIKE ? OR sumary LIKE ?");
        mysqli_stmt_bind_param($cStmt, 'sssss', $like, $like, $like, $like, $like);
        mysqli_stmt_execute($cStmt);
        $totalRows = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($cStmt))['cnt'] ?? 0);
        mysqli_stmt_close($cStmt);

        if ($totalRows === 0):
            echo '<div class="alert alert-info">Không tìm thấy mẫu laptop nào phù hợp với từ khóa "<strong>' . e($keyword) . '</strong>".</div>';
        else:
            $dStmt = mysqli_prepare($conn, "SELECT * FROM tbl_product WHERE name LIKE ? OR brand LIKE ? OR cpu LIKE ? OR gpu LIKE ? OR sumary LIKE ? ORDER BY id DESC LIMIT ?, ?");
            mysqli_stmt_bind_param($dStmt, 'sssssii', $like, $like, $like, $like, $like, $start, $perPage);
            mysqli_stmt_execute($dStmt);
            $res = mysqli_stmt_get_result($dStmt);
    ?>
            <p style="margin-bottom:14px;color:#64748b;">Tìm thấy <strong><?php echo $totalRows; ?></strong> sản phẩm phù hợp.</p>
            <div class="product-grid">
                <?php while ($rows = mysqli_fetch_assoc($res)): ?>
                    <?php include dirname(__DIR__) . '/product/_card.php'; ?>
                <?php endwhile; ?>
            </div>
            <?php
            echo pagenav('index.php?mod=search&q=' . urlencode($keyword), $start, $totalRows, $perPage);
            mysqli_stmt_close($dStmt);
        endif;
    endif;
    ?>
</div>
