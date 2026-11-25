-- Nhắn tin giữa bạn bè: chat đôi và nhóm chat.

-- Cuộc trò chuyện. direct = chat đôi giữa hai người bạn, group = nhóm có tên.
-- direct_key ("nhỏ-lớn" theo id hai người) chống tạo trùng hai cuộc chat đôi giữa cùng một cặp; nhóm để NULL.
CREATE TABLE conversations (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    type            ENUM('direct', 'group') NOT NULL,
    name            VARCHAR(100) NULL COMMENT 'Tên nhóm; chat đôi để NULL',
    direct_key      VARCHAR(30) NULL,
    created_by      INT UNSIGNED NOT NULL COMMENT 'Người tạo; với nhóm là trưởng nhóm',
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_message_at DATETIME NULL,
    CONSTRAINT fk_conversations_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE,
    UNIQUE KEY uq_conversations_direct (direct_key),
    KEY idx_conversations_last (last_message_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thành viên của cuộc trò chuyện. last_read_id là tin nhắn cuối cùng người này đã đọc (để đếm tin chưa đọc).
CREATE TABLE conversation_members (
    conversation_id INT UNSIGNED NOT NULL,
    user_id         INT UNSIGNED NOT NULL,
    last_read_id    INT UNSIGNED NOT NULL DEFAULT 0,
    joined_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (conversation_id, user_id),
    CONSTRAINT fk_conv_members_conversation FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
    CONSTRAINT fk_conv_members_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    KEY idx_conv_members_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tin nhắn. Lấy tin mới bằng id tăng dần: WHERE conversation_id = ? AND id > ?
CREATE TABLE messages (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT UNSIGNED NOT NULL,
    sender_id       INT UNSIGNED NOT NULL,
    body            TEXT NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
    CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users (id) ON DELETE CASCADE,
    KEY idx_messages_conversation (conversation_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
