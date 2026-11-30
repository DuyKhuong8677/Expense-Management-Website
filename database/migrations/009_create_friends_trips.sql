-- Bạn bè và chuyến đi nhóm: quỹ chung, khoản chi chia tiền, chốt chuyến ghi vào chi tiêu cá nhân.

-- Kết bạn. Mỗi cặp chỉ có một dòng: requester gửi lời mời, addressee là người nhận.
CREATE TABLE friendships (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    requester_id INT UNSIGNED NOT NULL,
    addressee_id INT UNSIGNED NOT NULL,
    status       ENUM('pending', 'accepted') NOT NULL DEFAULT 'pending',
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    responded_at DATETIME NULL,
    CONSTRAINT fk_friendships_requester FOREIGN KEY (requester_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_friendships_addressee FOREIGN KEY (addressee_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_friendships_self CHECK (requester_id <> addressee_id),
    UNIQUE KEY uq_friendships_pair (requester_id, addressee_id),
    KEY idx_friendships_addressee_status (addressee_id, status),
    KEY idx_friendships_requester_status (requester_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chuyến đi. Người tạo (owner) là trưởng đoàn và giữ quỹ chung.
CREATE TABLE trips (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    owner_id   INT UNSIGNED NOT NULL,
    name       VARCHAR(150) NOT NULL,
    start_date DATE NOT NULL,
    end_date   DATE NULL,
    status     ENUM('open', 'settled') NOT NULL DEFAULT 'open' COMMENT 'settled = đã chốt, chỉ xem',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    settled_at DATETIME NULL,
    CONSTRAINT fk_trips_owner FOREIGN KEY (owner_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_trips_dates CHECK (end_date IS NULL OR end_date >= start_date),
    KEY idx_trips_owner (owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Thành viên chuyến đi. invited = đang chờ đồng ý ở trang Thông báo, joined = đã tham gia.
-- transaction_id: giao dịch chi cá nhân được tạo cho người này khi chốt chuyến.
CREATE TABLE trip_members (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trip_id        INT UNSIGNED NOT NULL,
    user_id        INT UNSIGNED NOT NULL,
    status         ENUM('invited', 'joined') NOT NULL DEFAULT 'joined',
    invited_by     INT UNSIGNED NOT NULL,
    transaction_id INT UNSIGNED NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_trip_members_trip FOREIGN KEY (trip_id) REFERENCES trips (id) ON DELETE CASCADE,
    CONSTRAINT fk_trip_members_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_trip_members_inviter FOREIGN KEY (invited_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_trip_members_transaction FOREIGN KEY (transaction_id) REFERENCES transactions (id) ON DELETE SET NULL,
    UNIQUE KEY uq_trip_members (trip_id, user_id),
    KEY idx_trip_members_user_status (user_id, status),
    KEY idx_trip_members_trip_status (trip_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Góp quỹ chung: ai góp bao nhiêu.
CREATE TABLE trip_contributions (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trip_id    INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    amount     BIGINT UNSIGNED NOT NULL,
    note       VARCHAR(150) NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_trip_contributions_trip FOREIGN KEY (trip_id) REFERENCES trips (id) ON DELETE CASCADE,
    CONSTRAINT fk_trip_contributions_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_trip_contributions_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_trip_contributions_amount CHECK (amount BETWEEN 1 AND 10000000000),
    KEY idx_trip_contributions_trip (trip_id),
    KEY idx_trip_contributions_user (trip_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Khoản chi của chuyến. paid_by NULL = trả từ quỹ chung, ngược lại là thành viên tự trả.
CREATE TABLE trip_expenses (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trip_id    INT UNSIGNED NOT NULL,
    paid_by    INT UNSIGNED NULL,
    amount     BIGINT UNSIGNED NOT NULL,
    note       VARCHAR(150) NOT NULL,
    spent_date DATE NOT NULL,
    created_by INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_trip_expenses_trip FOREIGN KEY (trip_id) REFERENCES trips (id) ON DELETE CASCADE,
    CONSTRAINT fk_trip_expenses_payer FOREIGN KEY (paid_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_trip_expenses_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_trip_expenses_amount CHECK (amount BETWEEN 1 AND 10000000000),
    KEY idx_trip_expenses_trip_date (trip_id, spent_date),
    KEY idx_trip_expenses_payer (trip_id, paid_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Phần mỗi người phải chịu trong một khoản chi. Tổng các phần = số tiền khoản chi.
CREATE TABLE trip_expense_shares (
    expense_id INT UNSIGNED NOT NULL,
    user_id    INT UNSIGNED NOT NULL,
    amount     BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (expense_id, user_id),
    CONSTRAINT fk_trip_shares_expense FOREIGN KEY (expense_id) REFERENCES trip_expenses (id) ON DELETE CASCADE,
    CONSTRAINT fk_trip_shares_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    KEY idx_trip_shares_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Danh mục mặc định dùng khi chốt chuyến
INSERT INTO categories (user_id, name, type, icon) VALUES (NULL, 'Du lịch', 'expense', 'airplane-tilt');
