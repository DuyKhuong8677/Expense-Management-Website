<?php
namespace App\Models;

use App\Core\Database;

/**
 * Bảng friendships: kết bạn bằng email.
 * Mỗi cặp người chỉ có một dòng. requester_id là người gửi lời mời, addressee_id là người nhận.
 * Hủy lời mời, từ chối và hủy kết bạn đều là xóa dòng đó.
 */
class Friendship
{
    /** Danh sách bạn (hai chiều), kèm id dòng friendships để hủy kết bạn */
    public static function friends(int $userId): array
    {
        return Database::fetchAll(
            "SELECT f.id AS friendship_id, u.id, u.full_name, u.email, u.avatar
             FROM friendships f
             JOIN users u ON u.id = IF(f.requester_id = ?, f.addressee_id, f.requester_id)
             WHERE f.status = 'accepted' AND (f.requester_id = ? OR f.addressee_id = ?)
             ORDER BY u.full_name",
            [$userId, $userId, $userId]
        );
    }

    /** Lời mời kết bạn gửi đến người này, đang chờ trả lời */
    public static function incoming(int $userId): array
    {
        return Database::fetchAll(
            "SELECT f.id, f.created_at, u.id AS user_id, u.full_name, u.email
             FROM friendships f JOIN users u ON u.id = f.requester_id
             WHERE f.addressee_id = ? AND f.status = 'pending'
             ORDER BY f.created_at DESC, f.id DESC",
            [$userId]
        );
    }

    /** Lời mời người này đã gửi đi, chưa được trả lời */
    public static function outgoing(int $userId): array
    {
        return Database::fetchAll(
            "SELECT f.id, f.created_at, u.id AS user_id, u.full_name, u.email
             FROM friendships f JOIN users u ON u.id = f.addressee_id
             WHERE f.requester_id = ? AND f.status = 'pending'
             ORDER BY f.created_at DESC, f.id DESC",
            [$userId]
        );
    }

    public static function countIncoming(int $userId): int
    {
        return (int)Database::fetch(
            "SELECT COUNT(*) AS n FROM friendships WHERE addressee_id = ? AND status = 'pending'",
            [$userId]
        )['n'];
    }

    public static function areFriends(int $a, int $b): bool
    {
        return Database::fetch(
            "SELECT id FROM friendships WHERE status = 'accepted'
             AND ((requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?))",
            [$a, $b, $b, $a]
        ) !== null;
    }

    /**
     * Gửi lời mời kết bạn theo email. Trả về một trong:
     *   'not_found' (không có tài khoản), 'self', 'already' (đã là bạn), 'pending' (đã mời rồi, đang chờ),
     *   'accepted' (người kia đã mời mình trước nên kết bạn luôn), 'sent' (đã gửi lời mời mới).
     */
    public static function invite(int $userId, string $email): string
    {
        $target = User::findByEmail($email);
        if (!$target || (int)$target['is_locked'] === 1) {
            return 'not_found';
        }
        $targetId = (int)$target['id'];
        if ($targetId === $userId) {
            return 'self';
        }

        $existing = Database::fetch(
            'SELECT id, requester_id, status FROM friendships
             WHERE (requester_id = ? AND addressee_id = ?) OR (requester_id = ? AND addressee_id = ?)',
            [$userId, $targetId, $targetId, $userId]
        );
        if ($existing) {
            if ($existing['status'] === 'accepted') {
                return 'already';
            }
            if ((int)$existing['requester_id'] === $userId) {
                return 'pending';
            }
            // Người kia đã mời mình trước: coi như chấp nhận luôn
            Database::query(
                "UPDATE friendships SET status = 'accepted', responded_at = NOW() WHERE id = ?",
                [$existing['id']]
            );
            return 'accepted';
        }

        Database::insert('INSERT INTO friendships (requester_id, addressee_id) VALUES (?, ?)', [$userId, $targetId]);
        return 'sent';
    }

    /** Chấp nhận lời mời gửi đến mình. Trả về false nếu không phải lời mời của mình hoặc đã xử lý */
    public static function accept(int $id, int $userId): bool
    {
        return Database::query(
            "UPDATE friendships SET status = 'accepted', responded_at = NOW()
             WHERE id = ? AND addressee_id = ? AND status = 'pending'",
            [$id, $userId]
        )->rowCount() > 0;
    }

    /**
     * Xóa dòng kết bạn: từ chối lời mời đến, hủy lời mời đã gửi hoặc hủy kết bạn.
     * Chỉ hai người trong dòng đó mới xóa được.
     */
    public static function remove(int $id, int $userId): bool
    {
        return Database::query(
            'DELETE FROM friendships WHERE id = ? AND (requester_id = ? OR addressee_id = ?)',
            [$id, $userId, $userId]
        )->rowCount() > 0;
    }
}
