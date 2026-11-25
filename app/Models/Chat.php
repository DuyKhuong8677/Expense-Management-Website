<?php
namespace App\Models;

use App\Core\Database;

/**
 * Nhắn tin: bảng conversations, conversation_members, messages.
 *   - direct: chat đôi giữa hai người bạn (direct_key "nhỏ-lớn" chống tạo trùng).
 *   - group: nhóm có tên; người tạo là trưởng nhóm.
 * Tin chưa đọc của một người = tin có id > last_read_id của họ và không do chính họ gửi.
 * Mọi hàm đọc đều nhận $userId và chỉ trả dữ liệu của cuộc trò chuyện mà người đó là thành viên.
 */
class Chat
{
    public const MAX_BODY = 2000;
    public const PAGE_SIZE = 40;

    /** Danh sách cuộc trò chuyện của một người, mới hoạt động nhất trước, kèm tin cuối và số tin chưa đọc */
    public static function conversationsFor(int $userId): array
    {
        return Database::fetchAll(
            "SELECT c.id, c.type, c.name, c.created_by, c.last_message_at, c.created_at,
                    (SELECT COUNT(*) FROM conversation_members x WHERE x.conversation_id = c.id) AS member_count,
                    (SELECT m.body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_body,
                    (SELECT m.sender_id FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_sender_id,
                    (SELECT COUNT(*) FROM messages m
                     WHERE m.conversation_id = c.id AND m.id > cm.last_read_id AND m.sender_id <> ?) AS unread,
                    o.id AS other_id, o.full_name AS other_name, o.avatar AS other_avatar
             FROM conversation_members cm
             JOIN conversations c ON c.id = cm.conversation_id
             LEFT JOIN conversation_members om ON om.conversation_id = c.id AND om.user_id <> cm.user_id AND c.type = 'direct'
             LEFT JOIN users o ON o.id = om.user_id
             WHERE cm.user_id = ?
             ORDER BY COALESCE(c.last_message_at, c.created_at) DESC, c.id DESC",
            [$userId, $userId]
        );
    }

    /** Lấy cuộc trò chuyện nếu người này là thành viên; ngược lại null (để trả 404) */
    public static function findForMember(int $id, int $userId): ?array
    {
        return Database::fetch(
            "SELECT c.id, c.type, c.name, c.created_by, c.created_at,
                    o.id AS other_id, o.full_name AS other_name, o.avatar AS other_avatar
             FROM conversation_members cm
             JOIN conversations c ON c.id = cm.conversation_id
             LEFT JOIN conversation_members om ON om.conversation_id = c.id AND om.user_id <> cm.user_id AND c.type = 'direct'
             LEFT JOIN users o ON o.id = om.user_id
             WHERE c.id = ? AND cm.user_id = ?",
            [$id, $userId]
        );
    }

    public static function members(int $conversationId): array
    {
        return Database::fetchAll(
            'SELECT u.id, u.full_name, u.email, u.avatar, (c.created_by = u.id) AS is_owner
             FROM conversation_members cm
             JOIN conversations c ON c.id = cm.conversation_id
             JOIN users u ON u.id = cm.user_id
             WHERE cm.conversation_id = ?
             ORDER BY is_owner DESC, cm.joined_at, u.id',
            [$conversationId]
        );
    }

    // ---- Tạo cuộc trò chuyện ----

    /** Mở chat đôi với một người bạn: có rồi thì dùng lại, chưa có thì tạo. Trả về id cuộc trò chuyện. */
    public static function startDirect(int $userId, int $friendId): int
    {
        $key = min($userId, $friendId) . '-' . max($userId, $friendId);
        return Database::transaction(function () use ($userId, $friendId, $key) {
            $row = Database::fetch('SELECT id FROM conversations WHERE direct_key = ? FOR UPDATE', [$key]);
            if ($row) {
                $id = (int)$row['id'];
                // Nếu một người từng rời (không xảy ra với chat đôi) thì đảm bảo cả hai vẫn là thành viên
                Database::query(
                    'INSERT IGNORE INTO conversation_members (conversation_id, user_id) VALUES (?, ?), (?, ?)',
                    [$id, $userId, $id, $friendId]
                );
                return $id;
            }
            $id = Database::insert(
                "INSERT INTO conversations (type, direct_key, created_by) VALUES ('direct', ?, ?)",
                [$key, $userId]
            );
            Database::query(
                'INSERT INTO conversation_members (conversation_id, user_id) VALUES (?, ?), (?, ?)',
                [$id, $userId, $id, $friendId]
            );
            return $id;
        });
    }

    /** Tạo nhóm chat: người tạo + các thành viên (đã kiểm tra là bạn của người tạo ở controller) */
    public static function createGroup(int $ownerId, string $name, array $memberIds): int
    {
        return Database::transaction(function () use ($ownerId, $name, $memberIds) {
            $id = Database::insert(
                "INSERT INTO conversations (type, name, created_by) VALUES ('group', ?, ?)",
                [trim($name), $ownerId]
            );
            self::addMembers($id, array_merge([$ownerId], $memberIds));
            return $id;
        });
    }

    // ---- Thành viên nhóm ----

    public static function isMember(int $conversationId, int $userId): bool
    {
        return Database::fetch(
            'SELECT 1 AS ok FROM conversation_members WHERE conversation_id = ? AND user_id = ?',
            [$conversationId, $userId]
        ) !== null;
    }

    public static function addMembers(int $conversationId, array $userIds): void
    {
        foreach (array_unique(array_map('intval', $userIds)) as $uid) {
            // Người mới vào coi như đã đọc đến tin hiện tại, không bị đếm cả lịch sử cũ là chưa đọc
            Database::query(
                'INSERT IGNORE INTO conversation_members (conversation_id, user_id, last_read_id)
                 VALUES (?, ?, COALESCE((SELECT MAX(id) FROM messages WHERE conversation_id = ?), 0))',
                [$conversationId, $uid, $conversationId]
            );
        }
    }

    public static function removeMember(int $conversationId, int $userId): void
    {
        Database::query('DELETE FROM conversation_members WHERE conversation_id = ? AND user_id = ?', [$conversationId, $userId]);
    }

    /**
     * Rời nhóm. Hết người thì xóa nhóm; trưởng nhóm rời thì người vào sớm nhất còn lại lên làm trưởng nhóm.
     */
    public static function leave(int $conversationId, int $userId): void
    {
        Database::transaction(function () use ($conversationId, $userId) {
            self::removeMember($conversationId, $userId);
            $next = Database::fetch(
                'SELECT user_id FROM conversation_members WHERE conversation_id = ? ORDER BY joined_at, user_id LIMIT 1',
                [$conversationId]
            );
            if ($next === null) {
                Database::query('DELETE FROM conversations WHERE id = ?', [$conversationId]);
                return;
            }
            Database::query(
                'UPDATE conversations SET created_by = ? WHERE id = ? AND created_by = ?',
                [$next['user_id'], $conversationId, $userId]
            );
        });
    }

    public static function rename(int $conversationId, string $name): void
    {
        Database::query("UPDATE conversations SET name = ? WHERE id = ? AND type = 'group'", [trim($name), $conversationId]);
    }

    // ---- Tin nhắn ----

    /**
     * Tin của một cuộc trò chuyện, cũ đến mới.
     * $afterId > 0: các tin mới hơn id đó (dùng khi cập nhật). $beforeId > 0: trang tin cũ hơn id đó.
     * Cả hai bằng 0: trang tin mới nhất.
     */
    public static function messages(int $conversationId, int $afterId = 0, int $beforeId = 0): array
    {
        $select = 'SELECT m.id, m.sender_id, u.full_name AS sender_name, m.body, m.created_at
                   FROM messages m JOIN users u ON u.id = m.sender_id
                   WHERE m.conversation_id = ?';
        if ($afterId > 0) {
            return Database::fetchAll($select . ' AND m.id > ? ORDER BY m.id LIMIT 100', [$conversationId, $afterId]);
        }
        $params = [$conversationId];
        $where = '';
        if ($beforeId > 0) {
            $where = ' AND m.id < ?';
            $params[] = $beforeId;
        }
        $rows = Database::fetchAll(
            $select . $where . ' ORDER BY m.id DESC LIMIT ' . self::PAGE_SIZE,
            $params
        );
        return array_reverse($rows);
    }

    /** Còn tin cũ hơn id này không (để hiện nút "Xem tin cũ hơn") */
    public static function hasOlder(int $conversationId, int $beforeId): bool
    {
        return Database::fetch(
            'SELECT 1 AS ok FROM messages WHERE conversation_id = ? AND id < ? LIMIT 1',
            [$conversationId, $beforeId]
        ) !== null;
    }

    /** Gửi tin; người gửi coi như đã đọc đến tin này. Trả về tin vừa tạo. */
    public static function send(int $conversationId, int $userId, string $body): array
    {
        return Database::transaction(function () use ($conversationId, $userId, $body) {
            $id = Database::insert(
                'INSERT INTO messages (conversation_id, sender_id, body) VALUES (?, ?, ?)',
                [$conversationId, $userId, $body]
            );
            Database::query('UPDATE conversations SET last_message_at = NOW() WHERE id = ?', [$conversationId]);
            Database::query(
                'UPDATE conversation_members SET last_read_id = ? WHERE conversation_id = ? AND user_id = ?',
                [$id, $conversationId, $userId]
            );
            return Database::fetch(
                'SELECT m.id, m.sender_id, u.full_name AS sender_name, m.body, m.created_at
                 FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.id = ?',
                [$id]
            );
        });
    }

    /** Số tin người này đã gửi trong 1 phút gần nhất (chặn gửi dồn dập) */
    public static function sentLastMinute(int $userId): int
    {
        return (int)Database::fetch(
            'SELECT COUNT(*) AS n FROM messages WHERE sender_id = ? AND created_at > (NOW() - INTERVAL 1 MINUTE)',
            [$userId]
        )['n'];
    }

    // ---- Đã đọc ----

    public static function markRead(int $conversationId, int $userId): void
    {
        Database::query(
            'UPDATE conversation_members
             SET last_read_id = COALESCE((SELECT MAX(id) FROM messages WHERE conversation_id = ?), 0)
             WHERE conversation_id = ? AND user_id = ?',
            [$conversationId, $conversationId, $userId]
        );
    }

    /** Tổng số tin chưa đọc của một người, để hiện số đỏ ở menu */
    public static function unreadTotal(int $userId): int
    {
        return (int)Database::fetch(
            'SELECT COUNT(*) AS n
             FROM conversation_members cm
             JOIN messages m ON m.conversation_id = cm.conversation_id AND m.id > cm.last_read_id AND m.sender_id <> cm.user_id
             WHERE cm.user_id = ?',
            [$userId]
        )['n'];
    }

    /** Bản gọn của một tin để trả JSON cho trình duyệt */
    public static function toJson(array $m): array
    {
        $time = strtotime($m['created_at']);
        return [
            'id'          => (int)$m['id'],
            'sender_id'   => (int)$m['sender_id'],
            'sender_name' => $m['sender_name'],
            'body'        => $m['body'],
            'time'        => date('H:i', $time),
            'date'        => date('d/m/Y', $time),
        ];
    }
}
