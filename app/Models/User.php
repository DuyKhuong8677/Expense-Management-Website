<?php
namespace App\Models;

use App\Core\Database;

/**
 * Bảng users. Phụ trách: TV2.
 */
class User
{
    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCK_MINUTES = 15;

    public static function findByEmail(string $email): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE email = ?', [mb_strtolower(trim($email))]);
    }

    public static function findById(int $id): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function emailExists(string $email): bool
    {
        return self::findByEmail($email) !== null;
    }

    /**
     * Tạo tài khoản mới kèm ví "Tiền mặt" số dư 0 (BR-11).
     * Hai lệnh INSERT nằm trong một transaction: lỗi thì không tạo gì cả.
     */
    public static function register(string $fullName, string $email, string $password): int
    {
        return Database::transaction(function () use ($fullName, $email, $password) {
            $userId = Database::insert(
                'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, ?)',
                [trim($fullName), mb_strtolower(trim($email)), password_hash($password, PASSWORD_BCRYPT)]
            );
            Database::insert(
                "INSERT INTO wallets (user_id, name, type, initial_balance) VALUES (?, 'Tiền mặt', 'cash', 0)",
                [$userId]
            );
            return $userId;
        });
    }

    /**
     * Tạo tài khoản từ Google/Facebook: chưa có mật khẩu (password_hash NULL), vẫn có ví "Tiền mặt" như đăng ký thường.
     */
    public static function registerSocial(string $fullName, string $email): int
    {
        return Database::transaction(function () use ($fullName, $email) {
            $userId = Database::insert(
                'INSERT INTO users (full_name, email, password_hash) VALUES (?, ?, NULL)',
                [trim($fullName), mb_strtolower(trim($email))]
            );
            Database::insert(
                "INSERT INTO wallets (user_id, name, type, initial_balance) VALUES (?, 'Tiền mặt', 'cash', 0)",
                [$userId]
            );
            return $userId;
        });
    }

    /** Tài khoản đã có mật khẩu chưa (tạo bằng Google/Facebook thì chưa) */
    public static function hasPassword(array $user): bool
    {
        return !empty($user['password_hash']);
    }

    // ---- Khóa đăng nhập tạm thời sau nhiều lần sai (FR-03) ----

    /** Số phút còn lại của đợt tạm khóa, 0 nếu không bị khóa */
    public static function minutesLocked(array $user): int
    {
        if (empty($user['locked_until'])) {
            return 0;
        }
        $left = strtotime($user['locked_until']) - time();
        return $left > 0 ? (int)ceil($left / 60) : 0;
    }

    /** Ghi nhận một lần sai mật khẩu; đủ số lần thì tạm khóa. Trả về số lần còn được thử. */
    public static function recordFailedLogin(array $user): int
    {
        // Đợt khóa trước đã hết hạn thì đếm lại từ đầu
        $attempts = (!empty($user['locked_until']) && self::minutesLocked($user) === 0)
            ? 1
            : (int)$user['failed_attempts'] + 1;

        if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
            Database::query(
                'UPDATE users SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL ' . self::LOCK_MINUTES . ' MINUTE) WHERE id = ?',
                [$user['id']]
            );
            return 0;
        }
        Database::query('UPDATE users SET failed_attempts = ?, locked_until = NULL WHERE id = ?', [$attempts, $user['id']]);
        return self::MAX_FAILED_ATTEMPTS - $attempts;
    }

    public static function clearFailedLogins(int $id): void
    {
        Database::query('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?', [$id]);
    }

    // ---- Hồ sơ cá nhân (FR-24, FR-25) ----

    public static function updateProfile(int $id, string $fullName, ?string $avatar): void
    {
        Database::query('UPDATE users SET full_name = ?, avatar = ? WHERE id = ?', [trim($fullName), $avatar, $id]);
    }

    public static function changePassword(int $id, string $newPassword): void
    {
        Database::query(
            'UPDATE users SET password_hash = ? WHERE id = ?',
            [password_hash($newPassword, PASSWORD_BCRYPT), $id]
        );
    }

    // ---- Quản trị (FR-08, FR-26, FR-27, FR-29) ----

    private const PER_PAGE = 15;

    /** Danh sách người dùng, tìm theo tên hoặc email, có phân trang. Không lấy dữ liệu giao dịch. */
    public static function paginate(string $search, int $page): array
    {
        $where = '1=1';
        $params = [];
        if ($search !== '') {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
            $where = '(full_name LIKE ? OR email LIKE ?)';
            $params = [$like, $like];
        }
        $total = (int)Database::fetch("SELECT COUNT(*) AS n FROM users WHERE $where", $params)['n'];
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * self::PER_PAGE;

        $rows = Database::fetchAll(
            "SELECT id, full_name, email, role, is_locked, created_at FROM users
             WHERE $where ORDER BY created_at DESC, id DESC LIMIT " . self::PER_PAGE . " OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public static function setLocked(int $id, bool $locked): void
    {
        Database::query('UPDATE users SET is_locked = ? WHERE id = ?', [$locked ? 1 : 0, $id]);
        if (!$locked) {
            self::clearFailedLogins($id);
        }
    }

    /** Số liệu tổng quan cho trang quản trị */
    public static function stats(): array
    {
        $row = Database::fetch(
            "SELECT COUNT(*) AS users,
                    SUM(is_locked = 1) AS locked,
                    SUM(created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')) AS new_this_month
             FROM users WHERE role = 'user'"
        );
        $row['transactions'] = (int)Database::fetch('SELECT COUNT(*) AS n FROM transactions')['n'];
        return $row;
    }

    /** Người dùng mới và giao dịch mới theo từng tháng trong 12 tháng gần nhất (FR-29) */
    public static function monthlyStats(): array
    {
        $months = [];
        for ($i = 11; $i >= 0; $i--) {
            $key = date('Y-m', strtotime("first day of -$i month"));
            $months[$key] = ['month' => $key, 'users' => 0, 'transactions' => 0];
        }
        $since = array_key_first($months) . '-01';

        foreach (Database::fetchAll(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS m, COUNT(*) AS n FROM users
             WHERE role = 'user' AND created_at >= ? GROUP BY m",
            [$since]
        ) as $r) {
            if (isset($months[$r['m']])) {
                $months[$r['m']]['users'] = (int)$r['n'];
            }
        }
        foreach (Database::fetchAll(
            "SELECT DATE_FORMAT(trans_date, '%Y-%m') AS m, COUNT(*) AS n FROM transactions
             WHERE trans_date >= ? GROUP BY m",
            [$since]
        ) as $r) {
            if (isset($months[$r['m']])) {
                $months[$r['m']]['transactions'] = (int)$r['n'];
            }
        }
        return array_values($months);
    }
}
