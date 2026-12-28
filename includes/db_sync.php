<?php
/**
 * Tự động đồng bộ cấu trúc & dữ liệu từ MySQL/MariaDB ra file database.sql
 * khi phát hiện có thay đổi (từ phpMyAdmin hoặc từ website/admin).
 */

if (!function_exists('db_sync_read_saved_hash')) {
    function db_sync_read_saved_hash($sqlPath)
    {
        if (!is_file($sqlPath) || !is_readable($sqlPath)) {
            return '';
        }
        $fp = @fopen($sqlPath, 'rb');
        if (!$fp) {
            return '';
        }
        $head = fread($fp, 512);
        fclose($fp);
        if ($head !== false && preg_match('/^--\s*Sync-Hash:\s*([a-f0-9]{64})/m', $head, $m)) {
            return $m[1];
        }
        return '';
    }

    function db_sync_list_objects($conn, $dbName)
    {
        $tables = [];
        $views = [];
        $safeDb = str_replace('`', '``', $dbName);
        $res = @mysqli_query($conn, "SHOW FULL TABLES FROM `{$safeDb}`");
        if (!$res) {
            return [null, null];
        }
        while ($row = mysqli_fetch_row($res)) {
            $name = $row[0];
            $type = strtoupper((string)($row[1] ?? 'BASE TABLE'));
            if ($type === 'VIEW') {
                $views[] = $name;
            } else {
                $tables[] = $name;
            }
        }
        mysqli_free_result($res);
        sort($tables, SORT_STRING);
        sort($views, SORT_STRING);
        return [$tables, $views];
    }

    function db_sync_sort_tables($conn, $dbName, $tables)
    {
        if (count($tables) <= 1) {
            return $tables;
        }
        $deps = [];
        $dependents = [];
        foreach ($tables as $t) {
            $deps[$t] = [];
            $dependents[$t] = [];
        }

        $stmt = @mysqli_prepare(
            $conn,
            "SELECT TABLE_NAME, REFERENCED_TABLE_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $dbName, $dbName);
            if (@mysqli_stmt_execute($stmt)) {
                $res = mysqli_stmt_get_result($stmt);
                while ($res && ($row = mysqli_fetch_assoc($res))) {
                    $child = $row['TABLE_NAME'];
                    $parent = $row['REFERENCED_TABLE_NAME'];
                    if ($child !== $parent && isset($deps[$child]) && isset($dependents[$parent])) {
                        if (!isset($deps[$child][$parent])) {
                            $deps[$child][$parent] = true;
                            $dependents[$parent][] = $child;
                        }
                    }
                }
            }
            mysqli_stmt_close($stmt);
        }

        $inDegree = [];
        $queue = [];
        foreach ($tables as $t) {
            $inDegree[$t] = count($deps[$t]);
            if ($inDegree[$t] === 0) {
                $queue[] = $t;
            }
        }

        $sorted = [];
        while (!empty($queue)) {
            sort($queue, SORT_STRING);
            $cur = array_shift($queue);
            $sorted[] = $cur;
            foreach ($dependents[$cur] as $child) {
                $inDegree[$child]--;
                if ($inDegree[$child] === 0) {
                    $queue[] = $child;
                }
            }
        }

        if (count($sorted) < count($tables)) {
            foreach ($tables as $t) {
                if (!in_array($t, $sorted, true)) {
                    $sorted[] = $t;
                }
            }
        }
        return $sorted;
    }

    function db_sync_compute_signature($conn, $dbName, $tables, $views)
    {
        $parts = ['db=' . $dbName];
        $createTables = [];

        foreach ($tables as $t) {
            $safeT = str_replace('`', '``', $t);
            $res = @mysqli_query($conn, "SHOW CREATE TABLE `{$safeT}`");
            if (!$res) {
                return [null, null, null];
            }
            $row = mysqli_fetch_row($res);
            mysqli_free_result($res);
            $ddl = $row[1] ?? '';
            $createTables[$t] = $ddl;
            $parts[] = 'DDL:' . $t . '=' . $ddl;
        }

        if (!empty($tables)) {
            $quoted = array_map(static function ($t) {
                return '`' . str_replace('`', '``', $t) . '`';
            }, $tables);
            $csRes = @mysqli_query($conn, 'CHECKSUM TABLE ' . implode(', ', $quoted));
            if ($csRes) {
                while ($row = mysqli_fetch_assoc($csRes)) {
                    $parts[] = 'CS:' . ($row['Table'] ?? '') . '=' . (string)($row['Checksum'] ?? 'NULL');
                }
                mysqli_free_result($csRes);
            }
        }

        $createViews = [];
        foreach ($views as $v) {
            $safeV = str_replace('`', '``', $v);
            $res = @mysqli_query($conn, "SHOW CREATE VIEW `{$safeV}`");
            if ($res) {
                $row = mysqli_fetch_row($res);
                mysqli_free_result($res);
                $ddl = $row[1] ?? '';
                $createViews[$v] = $ddl;
                $parts[] = 'VIEW:' . $v . '=' . $ddl;
            }
        }

        $createTriggers = [];
        $safeDb = str_replace('`', '``', $dbName);
        $trgRes = @mysqli_query($conn, "SHOW TRIGGERS FROM `{$safeDb}`");
        if ($trgRes) {
            $trgNames = [];
            while ($row = mysqli_fetch_assoc($trgRes)) {
                if (!empty($row['Trigger'])) {
                    $trgNames[] = $row['Trigger'];
                }
            }
            mysqli_free_result($trgRes);
            sort($trgNames, SORT_STRING);
            foreach ($trgNames as $trg) {
                $safeTrg = str_replace('`', '``', $trg);
                $ctRes = @mysqli_query($conn, "SHOW CREATE TRIGGER `{$safeTrg}`");
                if ($ctRes) {
                    $ctRow = mysqli_fetch_assoc($ctRes);
                    mysqli_free_result($ctRes);
                    $ddl = (string)($ctRow['SQL Original Statement'] ?? '');
                    if ($ddl !== '') {
                        $ddl = preg_replace('/^CREATE\s+DEFINER=[^\s]+\s+TRIGGER\b/i', 'CREATE TRIGGER', $ddl);
                        $createTriggers[$trg] = $ddl;
                        $parts[] = 'TRG:' . $trg . '=' . $ddl;
                    }
                }
            }
        }

        return [hash('sha256', implode("\n", $parts)), $createTables, $createViews, $createTriggers];
    }

    function db_sync_is_numeric_field($field)
    {
        $numericTypes = [
            MYSQLI_TYPE_TINY,
            MYSQLI_TYPE_SHORT,
            MYSQLI_TYPE_LONG,
            MYSQLI_TYPE_LONGLONG,
            MYSQLI_TYPE_INT24,
            MYSQLI_TYPE_DECIMAL,
            MYSQLI_TYPE_NEWDECIMAL,
            MYSQLI_TYPE_FLOAT,
            MYSQLI_TYPE_DOUBLE,
        ];
        return in_array($field->type, $numericTypes, true);
    }

    function db_sync_build_sql($conn, $dbName, $sortedTables, $views, $createTables, $createViews, $hash, $createTriggers = [])
    {
        $safeDb = str_replace('`', '``', $dbName);
        $now = date('Y-m-d H:i:s');

        $out = [];
        $out[] = '-- LaptopStore Database Schema & Seed Data (Auto-Synced)';
        $out[] = '-- Sync-Hash: ' . $hash;
        $out[] = '-- Synced-At: ' . $now;
        $out[] = '-- Encoding: utf8mb4_unicode_ci';
        $out[] = '';
        $out[] = 'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";';
        $out[] = 'SET FOREIGN_KEY_CHECKS = 0;';
        $out[] = 'START TRANSACTION;';
        $out[] = 'SET time_zone = "+07:00";';
        $out[] = '';
        $out[] = '/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;';
        $out[] = '/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;';
        $out[] = '/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;';
        $out[] = '/*!40101 SET NAMES utf8mb4 */;';
        $out[] = '';
        $out[] = "CREATE DATABASE IF NOT EXISTS `{$safeDb}` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;";
        $out[] = "USE `{$safeDb}`;";
        $out[] = '';
        $out[] = '-- --------------------------------------------------------';
        $out[] = '-- Drop existing objects before re-importing';
        $out[] = '-- --------------------------------------------------------';

        foreach (array_reverse($views) as $v) {
            $safeV = str_replace('`', '``', $v);
            $out[] = "DROP VIEW IF EXISTS `{$safeV}`;";
        }
        foreach (array_reverse($sortedTables) as $t) {
            $safeT = str_replace('`', '``', $t);
            $out[] = "DROP TABLE IF EXISTS `{$safeT}`;";
        }
        $out[] = '';

        foreach ($sortedTables as $t) {
            $safeT = str_replace('`', '``', $t);
            $out[] = '-- --------------------------------------------------------';
            $out[] = "-- Table structure for table `{$safeT}`";
            $out[] = '-- --------------------------------------------------------';
            $out[] = ($createTables[$t] ?? '') . ';';
            $out[] = '';

            $dataRes = @mysqli_query($conn, "SELECT * FROM `{$safeT}`");
            if ($dataRes && mysqli_num_rows($dataRes) > 0) {
                $fields = mysqli_fetch_fields($dataRes);
                $colNames = [];
                $isNum = [];
                foreach ($fields as $idx => $f) {
                    $colNames[] = '`' . str_replace('`', '``', $f->name) . '`';
                    $isNum[$idx] = db_sync_is_numeric_field($f);
                }
                $insertPrefix = "INSERT INTO `{$safeT}` (" . implode(', ', $colNames) . ") VALUES\n";

                $batch = [];
                while ($row = mysqli_fetch_row($dataRes)) {
                    $vals = [];
                    foreach ($row as $idx => $val) {
                        if ($val === null) {
                            $vals[] = 'NULL';
                        } elseif ($isNum[$idx] && is_numeric($val)) {
                            $vals[] = (string)$val;
                        } else {
                            $vals[] = "'" . mysqli_real_escape_string($conn, (string)$val) . "'";
                        }
                    }
                    $batch[] = '(' . implode(', ', $vals) . ')';
                    if (count($batch) >= 100) {
                        $out[] = $insertPrefix . implode(",\n", $batch) . ';';
                        $out[] = '';
                        $batch = [];
                    }
                }
                if (!empty($batch)) {
                    $out[] = $insertPrefix . implode(",\n", $batch) . ';';
                    $out[] = '';
                }
            }
            if ($dataRes) {
                mysqli_free_result($dataRes);
            }
        }

        foreach ($views as $v) {
            $safeV = str_replace('`', '``', $v);
            $out[] = '-- --------------------------------------------------------';
            $out[] = "-- View structure for `{$safeV}`";
            $out[] = '-- --------------------------------------------------------';
            $ddl = preg_replace('/CREATE\s+ALGORITHM=[^\s]+\s+DEFINER=[^\s]+\s+SQL\s+SECURITY\s+[^\s]+\s+VIEW/i', 'CREATE VIEW', (string)($createViews[$v] ?? ''));
            $out[] = $ddl . ';';
            $out[] = '';
        }

        foreach ($createTriggers as $trgName => $trgDdl) {
            $safeTrg = str_replace('`', '``', $trgName);
            $out[] = '-- --------------------------------------------------------';
            $out[] = "-- Trigger `{$safeTrg}`";
            $out[] = '-- --------------------------------------------------------';
            $out[] = "DROP TRIGGER IF EXISTS `{$safeTrg}`;";
            if (strpos($trgDdl, ';') !== false) {
                $out[] = 'DELIMITER $$';
                $out[] = $trgDdl . '$$';
                $out[] = 'DELIMITER ;';
            } else {
                $out[] = $trgDdl . ';';
            }
            $out[] = '';
        }

        $out[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $out[] = 'COMMIT;';
        $out[] = '';
        $out[] = '/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;';
        $out[] = '/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;';
        $out[] = '/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;';

        return implode("\n", $out);
    }

    function sync_database_sql_if_changed($conn, $force = false)
    {
        if (!($conn instanceof mysqli)) {
            return false;
        }
        $rootDir = dirname(__DIR__);
        $sqlPath = $rootDir . DIRECTORY_SEPARATOR . 'database.sql';
        $dbName = defined('DB_NAME') ? DB_NAME : 'database';

        [$tables, $views] = db_sync_list_objects($conn, $dbName);
        if ($tables === null) {
            return false;
        }
        $sortedTables = db_sync_sort_tables($conn, $dbName, $tables);
        [$currentHash, $createTables, $createViews, $createTriggers] = db_sync_compute_signature($conn, $dbName, $sortedTables, $views);
        if ($currentHash === null) {
            return false;
        }

        $savedHash = db_sync_read_saved_hash($sqlPath);
        if (!$force && $savedHash !== '' && hash_equals($savedHash, $currentHash)) {
            return false;
        }

        $lockPath = rtrim(sys_get_temp_dir(), "\\/") . DIRECTORY_SEPARATOR . 'btl_db_sync_' . md5($sqlPath) . '.lock';
        $lockFp = @fopen($lockPath, 'c');
        if ($lockFp) {
            if (!@flock($lockFp, LOCK_EX | LOCK_NB)) {
                fclose($lockFp);
                return false;
            }
        }

        try {
            // Kiểm tra lại sau khi lấy lock để tránh ghi trùng lặp
            if (!$force) {
                $recheckHash = db_sync_read_saved_hash($sqlPath);
                if ($recheckHash !== '' && hash_equals($recheckHash, $currentHash)) {
                    return false;
                }
            }

            $sqlContent = db_sync_build_sql($conn, $dbName, $sortedTables, $views, $createTables, $createViews, $currentHash, $createTriggers);
            $tmpPath = $sqlPath . '.tmp';
            if (@file_put_contents($tmpPath, $sqlContent) !== false) {
                if (!@rename($tmpPath, $sqlPath)) {
                    @file_put_contents($sqlPath, $sqlContent, LOCK_EX);
                    @unlink($tmpPath);
                }
                return true;
            }
            return false;
        } finally {
            if ($lockFp) {
                @flock($lockFp, LOCK_UN);
                @fclose($lockFp);
            }
        }
    }
}

// Hỗ trợ chạy trực tiếp từ dòng lệnh:
//   php includes/db_sync.php         -> đồng bộ ngay 1 lần nếu có thay đổi
//   php includes/db_sync.php --watch -> theo dõi liên tục mỗi 2 giây
if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    define('DB_SYNC_SKIP_SHUTDOWN', true);
    require_once __DIR__ . '/config.php';

    $watch = in_array('--watch', $argv ?? [], true);
    if ($watch) {
        echo "[" . date('H:i:s') . "] Dang theo doi thay doi database '" . DB_NAME . "' -> database.sql (Ctrl+C de dung)...\n";
        while (true) {
            if (sync_database_sql_if_changed($conn)) {
                echo "[" . date('H:i:s') . "] Da cap nhat database.sql\n";
            }
            sleep(2);
        }
    } else {
        $force = in_array('--force', $argv ?? [], true);
        $updated = sync_database_sql_if_changed($conn, $force);
        echo $updated ? "Da cap nhat database.sql thanh cong.\n" : "database.sql da khop voi database hien tai.\n";
    }
}
