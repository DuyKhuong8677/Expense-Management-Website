<?php
namespace App\Models;

use App\Core\Database;

/**
 * Bảng feedbacks: góp ý từ trang Liên hệ (FR-30) và danh sách cho admin xử lý (FR-31).
 */
class Feedback
{
    private const PER_PAGE = 15;

    public static function create(?int $userId, string $name, string $email, ?int $rating, string $content): int
    {
        return Database::insert(
            'INSERT INTO feedbacks (user_id, name, email, rating, content) VALUES (?, ?, ?, ?, ?)',
            [$userId, trim($name), mb_strtolower(trim($email)), $rating, trim($content)]
        );
    }

    /** $status: '' (tất cả) | 'new' | 'done' */
    public static function paginate(string $status, int $page): array
    {
        $where = in_array($status, ['new', 'done'], true) ? 'status = ?' : '1=1';
        $params = $where === '1=1' ? [] : [$status];

        $total = (int)Database::fetch("SELECT COUNT(*) AS n FROM feedbacks WHERE $where", $params)['n'];
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * self::PER_PAGE;

        $rows = Database::fetchAll(
            "SELECT id, name, email, rating, content, status, created_at FROM feedbacks
             WHERE $where ORDER BY status = 'new' DESC, created_at DESC, id DESC
             LIMIT " . self::PER_PAGE . " OFFSET $offset",
            $params
        );
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public static function countNew(): int
    {
        return (int)Database::fetch("SELECT COUNT(*) AS n FROM feedbacks WHERE status = 'new'")['n'];
    }

    public static function setStatus(int $id, string $status): void
    {
        Database::query('UPDATE feedbacks SET status = ? WHERE id = ?', [$status === 'done' ? 'done' : 'new', $id]);
    }
}
