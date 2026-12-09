<?php
/**
 * Cấu hình kết nối CSDL MySQL / MariaDB trên XAMPP
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'database');

// Tắt báo lỗi ngoại lệ mặc định trên PHP 8.1+ để chủ động thử các host/cổng MySQL/MariaDB trên XAMPP
mysqli_report(MYSQLI_REPORT_OFF);

$conn = false;
$dbHosts = [DB_HOST, '127.0.0.1'];
$dbPorts = [3306, 3307];
foreach ($dbHosts as $host) {
    foreach ($dbPorts as $port) {
        $tryConn = @mysqli_connect($host, DB_USER, DB_PASS, DB_NAME, $port);
        if ($tryConn) {
            $conn = $tryConn;
            break 2;
        }
    }
}

if (!$conn) {
    die('<div style="font-family:Arial,sans-serif;max-width:600px;margin:40px auto;padding:20px;border:1px solid #f5c2c7;background:#f8d7da;color:#842029;border-radius:8px;">
        <h3>Không thể kết nối cơ sở dữ liệu!</h3>
        <p>Vui lòng kiểm tra XAMPP đã bật <strong>MySQL</strong> và đã import file <code>database.sql</code> vào database tên <code>' . DB_NAME . '</code> chưa.</p>
        <p>Chi tiết: ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8') . '</p>
    </div>');
}

mysqli_set_charset($conn, 'utf8mb4');
date_default_timezone_set('Asia/Ho_Chi_Minh');

require_once __DIR__ . '/db_sync.php';
if (PHP_SAPI !== 'cli' && !defined('DB_SYNC_SKIP_SHUTDOWN')) {
    register_shutdown_function(static function () use ($conn) {
        @sync_database_sql_if_changed($conn);
    });
}
?>
