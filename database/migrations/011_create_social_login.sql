-- Đăng nhập bằng Google và Facebook.

-- Tài khoản tạo từ Google/Facebook chưa có mật khẩu; người dùng có thể đặt sau ở trang Tài khoản.
ALTER TABLE users MODIFY password_hash VARCHAR(255) NULL COMMENT 'NULL = tài khoản chỉ đăng nhập bằng Google/Facebook';

-- Liên kết một tài khoản Lumi với tài khoản Google/Facebook.
-- provider_user_id là id cố định do Google/Facebook cấp (không đổi khi người dùng đổi email).
CREATE TABLE social_accounts (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    provider         ENUM('google', 'facebook') NOT NULL,
    provider_user_id VARCHAR(100) NOT NULL,
    email            VARCHAR(191) NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_social_accounts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    UNIQUE KEY uq_social_provider_user (provider, provider_user_id),
    UNIQUE KEY uq_social_user_provider (user_id, provider)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
