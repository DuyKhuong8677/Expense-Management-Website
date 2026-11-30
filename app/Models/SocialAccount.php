<?php
namespace App\Models;

use App\Core\Database;

/**
 * Bảng social_accounts: liên kết tài khoản Lumi với Google/Facebook (mỗi người một liên kết cho mỗi nhà cung cấp).
 */
class SocialAccount
{
    /** Tìm liên kết theo id do Google/Facebook cấp; trả về dòng kèm id người dùng Lumi */
    public static function find(string $provider, string $providerUserId): ?array
    {
        return Database::fetch(
            'SELECT id, user_id, provider, provider_user_id FROM social_accounts WHERE provider = ? AND provider_user_id = ?',
            [$provider, $providerUserId]
        );
    }

    /** Các liên kết của một người, để hiện ở trang Tài khoản */
    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT id, provider, email, created_at FROM social_accounts WHERE user_id = ? ORDER BY provider',
            [$userId]
        );
    }

    public static function link(int $userId, string $provider, string $providerUserId, ?string $email): void
    {
        Database::query(
            'INSERT INTO social_accounts (user_id, provider, provider_user_id, email) VALUES (?, ?, ?, ?)',
            [$userId, $provider, $providerUserId, $email]
        );
    }

    /** Hủy liên kết của chính người này. Trả về false nếu không có liên kết đó */
    public static function unlink(int $id, int $userId): bool
    {
        return Database::query('DELETE FROM social_accounts WHERE id = ? AND user_id = ?', [$id, $userId])->rowCount() > 0;
    }
}
