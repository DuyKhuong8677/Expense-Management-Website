<?php
/**
 * Xuất toàn bộ CSDL (cấu trúc + dữ liệu) ra một file .sql để nộp bài hoặc nhập lên hosting.
 *
 * Cách dùng (mở terminal ở thư mục dự án, XAMPP thay "php" bằng C:\xampp\php\php.exe):
 *   php database/export_sql.php              xuất CSDL đang có ra database/lumi.sql
 *   php database/export_sql.php --fresh      tạo lại CSDL sạch + dữ liệu demo rồi mới xuất (khuyên dùng khi nộp bài)
 *   php database/export_sql.php ra-file.sql  đổi tên file xuất
 *
 * Không dùng mysqldump để chạy được trên mọi máy (chỉ cần PHP + PDO).
 * File xuất KHÔNG có lệnh CREATE DATABASE / USE: hosting miễn phí như InfinityFree không cho tạo CSDL bằng SQL,
 * phải tạo CSDL trong trang quản lý hosting rồi chọn CSDL đó trong phpMyAdmin trước khi Import.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Chỉ chạy được từ dòng lệnh.');
}

$root = dirname(__DIR__);
$args = array_slice($argv, 1);
$fresh = in_array('--fresh', $args, true);
$files = array_values(array_filter($args, fn ($a) => !str_starts_with($a, '--')));
$outFile = $files[0] ?? $root . '/database/lumi.sql';

if ($fresh) {
    // Gọi lại 2 script có sẵn bằng đúng chương trình php đang chạy script này
    $php = escapeshellarg(PHP_BINARY);
    foreach (['migrate.php --fresh', 'demo_seed.php'] as $script) {
        [$file, $flag] = array_pad(explode(' ', $script), 2, '');
        passthru("$php " . escapeshellarg(__DIR__ . '/' . $file) . ($flag ? " $flag" : ''), $code);
        if ($code !== 0) {
            fwrite(STDERR, "Lỗi khi chạy $script, dừng lại.\n");
            exit(1);
        }
    }
}

$config = (require $root . '/config/config.php')['database'];
try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['host'], $config['port'] ?? 3306, $config['name']),
        $config['user'],
        $config['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $e) {
    fwrite(STDERR, "Không kết nối được MySQL: {$e->getMessage()}\n");
    exit(1);
}

$tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
$out = fopen($outFile, 'wb');

$date = date('d/m/Y H:i');
$count = count($tables);
fwrite($out, <<<SQL
-- ============================================================================
-- Lumi: soi rõ từng khoản chi (website quản lý chi tiêu cá nhân và quỹ nhóm)
-- Nhóm 4, môn Lập trình website, Trường ĐH Giao thông vận tải TP.HCM
-- Xuất lúc: $date, gồm $count bảng (cấu trúc + dữ liệu mẫu)
--
-- CÁCH NHẬP
--   phpMyAdmin: tạo (hoặc chọn) một CSDL trống ở cột trái > tab Import > chọn file này > Import.
--   Dòng lệnh:  mysql -u root -p ten_csdl < lumi.sql
--   (File không tự tạo CSDL để nhập được trên hosting không cho chạy CREATE DATABASE.)
--
-- TÀI KHOẢN CÓ SẴN (mật khẩu)
--   Quản trị:  admin@chitieu.local / Admin@123   -> ĐỔI MẬT KHẨU NGAY nếu đưa lên mạng
--   Demo:      demo@chitieu.local  / Demo@123
--   Bạn bè:    binh@, chi@, dung@, mai@chitieu.local / Demo@123
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+07:00';


SQL);

foreach ($tables as $table) {
    $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch()['Create Table'];
    fwrite($out, "-- ----------------------------------------------------------------------------\n");
    fwrite($out, "-- Bảng `$table`\n");
    fwrite($out, "-- ----------------------------------------------------------------------------\n");
    fwrite($out, "DROP TABLE IF EXISTS `$table`;\n$create;\n\n");

    $rows = $pdo->query("SELECT * FROM `$table`");
    $n = 0;
    while ($row = $rows->fetch()) {
        $values = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($row));
        if ($n === 0) {
            $cols = implode(', ', array_map(fn ($c) => "`$c`", array_keys($row)));
            fwrite($out, "INSERT INTO `$table` ($cols) VALUES\n");
        } else {
            fwrite($out, ",\n");
        }
        fwrite($out, '(' . implode(', ', $values) . ')');
        $n++;
    }
    if ($n > 0) {
        fwrite($out, ";\n\n");
    }
    echo str_pad($table, 24) . " $n dòng\n";
}

fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\n");
fclose($out);
echo "Đã xuất $count bảng ra " . realpath($outFile) . "\n";
