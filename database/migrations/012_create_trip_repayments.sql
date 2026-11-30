-- Trả tiền lại trong chuyến đi: sau khi chia tiền, người nợ chuyển trả cho người được nhận.
-- pending   = người trả đã ghi "Tôi đã trả", chờ người nhận xác nhận (chưa tính vào chênh lệch)
-- confirmed = người nhận đã xác nhận (hoặc tự ghi "Đã nhận"), được tính vào chênh lệch
CREATE TABLE trip_repayments (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    trip_id      INT UNSIGNED NOT NULL,
    from_user    INT UNSIGNED NOT NULL,
    to_user      INT UNSIGNED NOT NULL,
    amount       BIGINT UNSIGNED NOT NULL,
    note         VARCHAR(150) NULL,
    status       ENUM('pending', 'confirmed') NOT NULL DEFAULT 'pending',
    created_by   INT UNSIGNED NOT NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmed_at DATETIME NULL,
    CONSTRAINT fk_trip_repayments_trip FOREIGN KEY (trip_id) REFERENCES trips (id) ON DELETE CASCADE,
    CONSTRAINT fk_trip_repayments_from FOREIGN KEY (from_user) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_trip_repayments_to FOREIGN KEY (to_user) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_trip_repayments_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT chk_trip_repayments_self CHECK (from_user <> to_user),
    CONSTRAINT chk_trip_repayments_amount CHECK (amount BETWEEN 1 AND 10000000000),
    KEY idx_trip_repayments_trip (trip_id, status),
    KEY idx_trip_repayments_to (to_user, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
