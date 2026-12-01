-- ============================================================================
-- Lumi: soi rõ từng khoản chi (website quản lý chi tiêu cá nhân và quỹ nhóm)
-- Nhóm 4, môn Lập trình website, Trường ĐH Giao thông vận tải TP.HCM
-- Xuất lúc: 01/12/2026 16:22, gồm 19 bảng (cấu trúc + dữ liệu mẫu)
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

-- ----------------------------------------------------------------------------
-- Bảng `budgets`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `budgets`;
CREATE TABLE `budgets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `limit_amount` bigint(20) unsigned NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `month` tinyint(3) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_budgets_category_month` (`user_id`,`category_id`,`year`,`month`),
  KEY `fk_budgets_category` (`category_id`),
  CONSTRAINT `fk_budgets_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_budgets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_budgets_month` CHECK (`month` between 1 and 12),
  CONSTRAINT `chk_budgets_amount` CHECK (`limit_amount` >= 1)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `budgets` (`id`, `user_id`, `category_id`, `limit_amount`, `year`, `month`, `created_at`) VALUES
('1', '2', '5', '400000', '2026', '12', '2026-12-01 23:22:31'),
('2', '2', '10', '300000', '2026', '12', '2026-12-01 23:22:31'),
('3', '2', '6', '500000', '2026', '12', '2026-12-01 23:22:31'),
('4', '2', '11', '300000', '2026', '12', '2026-12-01 23:22:31');

-- ----------------------------------------------------------------------------
-- Bảng `categories`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('income','expense') NOT NULL,
  `icon` varchar(50) NOT NULL DEFAULT 'tag' COMMENT 'Tên icon Phosphor, ví dụ fork-knife',
  `is_hidden` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_categories_user_type` (`user_id`,`type`),
  CONSTRAINT `fk_categories_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categories` (`id`, `user_id`, `name`, `type`, `icon`, `is_hidden`, `created_at`) VALUES
('1', NULL, 'Lương', 'income', 'money', '0', '2026-12-01 23:22:31'),
('2', NULL, 'Thưởng', 'income', 'gift', '0', '2026-12-01 23:22:31'),
('3', NULL, 'Làm thêm', 'income', 'briefcase', '0', '2026-12-01 23:22:31'),
('4', NULL, 'Thu khác', 'income', 'plus-circle', '0', '2026-12-01 23:22:31'),
('5', NULL, 'Ăn uống', 'expense', 'fork-knife', '0', '2026-12-01 23:22:31'),
('6', NULL, 'Đi lại', 'expense', 'bus', '0', '2026-12-01 23:22:31'),
('7', NULL, 'Học tập', 'expense', 'book-open', '0', '2026-12-01 23:22:31'),
('8', NULL, 'Nhà ở', 'expense', 'house', '0', '2026-12-01 23:22:31'),
('9', NULL, 'Hóa đơn', 'expense', 'receipt', '0', '2026-12-01 23:22:31'),
('10', NULL, 'Mua sắm', 'expense', 'shopping-bag', '0', '2026-12-01 23:22:31'),
('11', NULL, 'Giải trí', 'expense', 'film-slate', '0', '2026-12-01 23:22:31'),
('12', NULL, 'Sức khỏe', 'expense', 'heartbeat', '0', '2026-12-01 23:22:31'),
('13', NULL, 'Chi khác', 'expense', 'dots-three-circle', '0', '2026-12-01 23:22:31'),
('14', NULL, 'Du lịch', 'expense', 'airplane-tilt', '0', '2026-12-01 23:22:31');

-- ----------------------------------------------------------------------------
-- Bảng `conversation_members`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `conversation_members`;
CREATE TABLE `conversation_members` (
  `conversation_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `last_read_id` int(10) unsigned NOT NULL DEFAULT 0,
  `joined_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`conversation_id`,`user_id`),
  KEY `idx_conv_members_user` (`user_id`),
  CONSTRAINT `fk_conv_members_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_conv_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `conversation_members` (`conversation_id`, `user_id`, `last_read_id`, `joined_at`) VALUES
('1', '2', '2', '2026-12-01 23:22:31'),
('1', '3', '3', '2026-12-01 23:22:31'),
('2', '2', '6', '2026-12-01 23:22:31'),
('2', '3', '0', '2026-12-01 23:22:31'),
('2', '4', '4', '2026-12-01 23:22:31'),
('2', '5', '6', '2026-12-01 23:22:31');

-- ----------------------------------------------------------------------------
-- Bảng `conversations`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `conversations`;
CREATE TABLE `conversations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type` enum('direct','group') NOT NULL,
  `name` varchar(100) DEFAULT NULL COMMENT 'Tên nhóm; chat đôi để NULL',
  `direct_key` varchar(30) DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL COMMENT 'Người tạo; với nhóm là trưởng nhóm',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_message_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_conversations_direct` (`direct_key`),
  KEY `fk_conversations_creator` (`created_by`),
  KEY `idx_conversations_last` (`last_message_at`),
  CONSTRAINT `fk_conversations_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `conversations` (`id`, `type`, `name`, `direct_key`, `created_by`, `created_at`, `last_message_at`) VALUES
('1', 'direct', NULL, '2-3', '2', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('2', 'group', 'Hội đi Đà Lạt', NULL, '2', '2026-12-01 23:22:31', '2026-12-01 23:22:31');

-- ----------------------------------------------------------------------------
-- Bảng `feedbacks`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `feedbacks`;
CREATE TABLE `feedbacks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `rating` tinyint(3) unsigned DEFAULT NULL COMMENT '1 đến 5 sao',
  `content` text NOT NULL,
  `status` enum('new','done') NOT NULL DEFAULT 'new',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_feedbacks_user` (`user_id`),
  KEY `idx_feedbacks_status` (`status`),
  CONSTRAINT `fk_feedbacks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_feedbacks_rating` CHECK (`rating` is null or `rating` between 1 and 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Bảng `friendships`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `friendships`;
CREATE TABLE `friendships` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `requester_id` int(10) unsigned NOT NULL,
  `addressee_id` int(10) unsigned NOT NULL,
  `status` enum('pending','accepted') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `responded_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_friendships_pair` (`requester_id`,`addressee_id`),
  KEY `idx_friendships_addressee_status` (`addressee_id`,`status`),
  KEY `idx_friendships_requester_status` (`requester_id`,`status`),
  CONSTRAINT `fk_friendships_addressee` FOREIGN KEY (`addressee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_friendships_requester` FOREIGN KEY (`requester_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_friendships_self` CHECK (`requester_id` <> `addressee_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `friendships` (`id`, `requester_id`, `addressee_id`, `status`, `created_at`, `responded_at`) VALUES
('1', '2', '3', 'accepted', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('2', '2', '4', 'accepted', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('3', '2', '5', 'accepted', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('4', '6', '2', 'pending', '2026-12-01 23:22:31', NULL);

-- ----------------------------------------------------------------------------
-- Bảng `messages`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `messages`;
CREATE TABLE `messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` int(10) unsigned NOT NULL,
  `sender_id` int(10) unsigned NOT NULL,
  `body` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_messages_sender` (`sender_id`),
  KEY `idx_messages_conversation` (`conversation_id`,`id`),
  CONSTRAINT `fk_messages_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_messages_sender` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `messages` (`id`, `conversation_id`, `sender_id`, `body`, `created_at`) VALUES
('1', '1', '3', 'Chiều nay đi cà phê không An?', '2026-12-01 23:22:31'),
('2', '1', '2', 'Ok, 4 giờ nhé!', '2026-12-01 23:22:31'),
('3', '1', '3', 'Nhớ mang laptop, mình làm bài nhóm luôn.\nTối còn đi ăn lẩu nữa.', '2026-12-01 23:22:31'),
('4', '2', '4', 'Mọi người nhớ góp quỹ nha!', '2026-12-01 23:22:31'),
('5', '2', '2', 'Mình ghi hết trong mục Chuyến đi rồi, mọi người xem nhé.', '2026-12-01 23:22:31'),
('6', '2', '5', 'Cho mình xin lại bảng chia tiền với!', '2026-12-01 23:22:31');

-- ----------------------------------------------------------------------------
-- Bảng `migrations`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `file` varchar(191) NOT NULL,
  `ran_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`file`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `migrations` (`file`, `ran_at`) VALUES
('001_create_users.sql', '2026-12-01 23:22:31'),
('002_create_wallets.sql', '2026-12-01 23:22:31'),
('003_create_categories.sql', '2026-12-01 23:22:31'),
('004_create_transactions.sql', '2026-12-01 23:22:31'),
('005_create_transfers.sql', '2026-12-01 23:22:31'),
('006_create_budgets.sql', '2026-12-01 23:22:31'),
('007_create_feedbacks.sql', '2026-12-01 23:22:31'),
('008_seed_defaults.sql', '2026-12-01 23:22:31'),
('009_create_friends_trips.sql', '2026-12-01 23:22:31'),
('010_create_chat.sql', '2026-12-01 23:22:31'),
('011_create_social_login.sql', '2026-12-01 23:22:31'),
('012_create_trip_repayments.sql', '2026-12-01 23:22:31');

-- ----------------------------------------------------------------------------
-- Bảng `social_accounts`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `social_accounts`;
CREATE TABLE `social_accounts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `provider` enum('google','facebook') NOT NULL,
  `provider_user_id` varchar(100) NOT NULL,
  `email` varchar(191) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_social_provider_user` (`provider`,`provider_user_id`),
  UNIQUE KEY `uq_social_user_provider` (`user_id`,`provider`),
  CONSTRAINT `fk_social_accounts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Bảng `transactions`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `transactions`;
CREATE TABLE `transactions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `wallet_id` int(10) unsigned NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `type` enum('income','expense') NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `trans_date` date NOT NULL COMMENT 'Ngày phát sinh; thống kê tính theo cột này (BR-12)',
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_transactions_user_date` (`user_id`,`trans_date`),
  KEY `idx_transactions_wallet` (`wallet_id`),
  KEY `idx_transactions_category` (`category_id`),
  CONSTRAINT `fk_transactions_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  CONSTRAINT `fk_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_transactions_wallet` FOREIGN KEY (`wallet_id`) REFERENCES `wallets` (`id`),
  CONSTRAINT `chk_transactions_amount` CHECK (`amount` between 1 and 10000000000)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `transactions` (`id`, `user_id`, `wallet_id`, `category_id`, `type`, `amount`, `trans_date`, `note`, `created_at`, `updated_at`) VALUES
('1', '2', '1', '5', 'expense', '45000', '2026-11-30', 'Cơm trưa', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('2', '2', '3', '6', 'expense', '32000', '2026-11-30', 'Grab đi học', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('3', '2', '3', '5', 'expense', '65000', '2026-11-29', 'Trà sữa với nhóm', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('4', '2', '2', '7', 'expense', '180000', '2026-11-28', 'Giáo trình Lập trình web', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('5', '2', '2', '3', 'income', '1500000', '2026-11-27', 'Gia sư tuần này', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('6', '2', '1', '5', 'expense', '40000', '2026-11-26', 'Bánh mì, cà phê', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('7', '2', '3', '11', 'expense', '120000', '2026-11-25', 'Xem phim', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('8', '2', '2', '9', 'expense', '250000', '2026-11-24', 'Tiền điện', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('9', '2', '2', '10', 'expense', '390000', '2026-11-23', 'Áo khoác', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('10', '2', '1', '5', 'expense', '55000', '2026-11-22', 'Bún bò', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('11', '2', '1', '6', 'expense', '100000', '2026-11-21', 'Đổ xăng', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('12', '2', '2', '1', 'income', '4000000', '2026-11-19', 'Lương part-time tháng', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('13', '2', '2', '8', 'expense', '1800000', '2026-11-17', 'Tiền phòng trọ', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('14', '2', '1', '12', 'expense', '85000', '2026-11-15', 'Thuốc cảm', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('15', '2', '1', '5', 'expense', '50000', '2026-11-11', 'Cơm tối', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('16', '2', '2', '2', 'income', '500000', '2026-11-05', 'Học bổng khuyến khích', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('17', '2', '1', '5', 'expense', '47000', '2026-10-29', 'Cơm trưa', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('18', '2', '3', '10', 'expense', '210000', '2026-10-24', 'Dụng cụ học tập', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('19', '2', '2', '1', 'income', '4000000', '2026-10-20', 'Lương part-time', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('20', '2', '2', '8', 'expense', '1800000', '2026-10-18', 'Tiền phòng trọ', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('21', '2', '1', '5', 'expense', '650000', '2026-10-15', 'Ăn uống cả tuần', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('22', '2', '3', '11', 'expense', '250000', '2026-10-07', 'Đi chơi cuối tuần', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('23', '2', '2', '1', 'income', '3500000', '2026-09-20', 'Lương part-time', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('24', '2', '2', '8', 'expense', '1800000', '2026-09-18', 'Tiền phòng trọ', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('25', '2', '1', '5', 'expense', '900000', '2026-09-14', 'Ăn uống cả tháng', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('26', '2', '2', '7', 'expense', '1200000', '2026-09-10', 'Học phí khóa tiếng Anh', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('27', '2', '2', '1', 'income', '3500000', '2026-08-20', 'Lương part-time', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('28', '2', '2', '8', 'expense', '1800000', '2026-08-18', 'Tiền phòng trọ', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('29', '2', '1', '5', 'expense', '1100000', '2026-08-13', 'Ăn uống cả tháng', '2026-12-01 23:22:31', '2026-12-01 23:22:31');

-- ----------------------------------------------------------------------------
-- Bảng `transfers`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `transfers`;
CREATE TABLE `transfers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `from_wallet_id` int(10) unsigned NOT NULL,
  `to_wallet_id` int(10) unsigned NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `trans_date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_transfers_from` (`from_wallet_id`),
  KEY `fk_transfers_to` (`to_wallet_id`),
  KEY `idx_transfers_user_date` (`user_id`,`trans_date`),
  CONSTRAINT `fk_transfers_from` FOREIGN KEY (`from_wallet_id`) REFERENCES `wallets` (`id`),
  CONSTRAINT `fk_transfers_to` FOREIGN KEY (`to_wallet_id`) REFERENCES `wallets` (`id`),
  CONSTRAINT `fk_transfers_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_transfers_wallets` CHECK (`from_wallet_id` <> `to_wallet_id`),
  CONSTRAINT `chk_transfers_amount` CHECK (`amount` between 1 and 10000000000)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Bảng `trip_contributions`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `trip_contributions`;
CREATE TABLE `trip_contributions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `trip_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `note` varchar(150) DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_trip_contributions_user` (`user_id`),
  KEY `fk_trip_contributions_creator` (`created_by`),
  KEY `idx_trip_contributions_trip` (`trip_id`),
  KEY `idx_trip_contributions_user` (`trip_id`,`user_id`),
  CONSTRAINT `fk_trip_contributions_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trip_contributions_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trip_contributions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_trip_contributions_amount` CHECK (`amount` between 1 and 10000000000)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `trip_contributions` (`id`, `trip_id`, `user_id`, `amount`, `note`, `created_by`, `created_at`) VALUES
('1', '1', '2', '1000000', 'Góp quỹ đầu chuyến', '2', '2026-12-01 23:22:31'),
('2', '1', '3', '1000000', 'Góp quỹ đầu chuyến', '3', '2026-12-01 23:22:31'),
('3', '1', '4', '1000000', 'Góp quỹ đầu chuyến', '4', '2026-12-01 23:22:31'),
('4', '1', '5', '1000000', 'Góp quỹ đầu chuyến', '5', '2026-12-01 23:22:31');

-- ----------------------------------------------------------------------------
-- Bảng `trip_expense_shares`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `trip_expense_shares`;
CREATE TABLE `trip_expense_shares` (
  `expense_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`expense_id`,`user_id`),
  KEY `idx_trip_shares_user` (`user_id`),
  CONSTRAINT `fk_trip_shares_expense` FOREIGN KEY (`expense_id`) REFERENCES `trip_expenses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trip_shares_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `trip_expense_shares` (`expense_id`, `user_id`, `amount`) VALUES
('1', '2', '150000'),
('1', '3', '150000'),
('1', '4', '150000'),
('1', '5', '150000'),
('2', '2', '120000'),
('2', '3', '120000'),
('2', '4', '120000'),
('2', '5', '120000'),
('3', '2', '130000'),
('3', '3', '130000'),
('3', '4', '130000'),
('3', '5', '130000'),
('4', '2', '60000'),
('4', '3', '60000'),
('4', '4', '60000'),
('4', '5', '60000'),
('5', '2', '150000'),
('5', '4', '150000'),
('5', '5', '150000'),
('6', '3', '100000'),
('6', '4', '100000'),
('6', '5', '100000');

-- ----------------------------------------------------------------------------
-- Bảng `trip_expenses`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `trip_expenses`;
CREATE TABLE `trip_expenses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `trip_id` int(10) unsigned NOT NULL,
  `paid_by` int(10) unsigned DEFAULT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `note` varchar(150) NOT NULL,
  `spent_date` date NOT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_trip_expenses_payer` (`paid_by`),
  KEY `fk_trip_expenses_creator` (`created_by`),
  KEY `idx_trip_expenses_trip_date` (`trip_id`,`spent_date`),
  KEY `idx_trip_expenses_payer` (`trip_id`,`paid_by`),
  CONSTRAINT `fk_trip_expenses_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trip_expenses_payer` FOREIGN KEY (`paid_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trip_expenses_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_trip_expenses_amount` CHECK (`amount` between 1 and 10000000000)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `trip_expenses` (`id`, `trip_id`, `paid_by`, `amount`, `note`, `spent_date`, `created_by`, `created_at`) VALUES
('1', '1', NULL, '600000', 'Thuê xe máy 3 ngày', '2026-11-25', '2', '2026-12-01 23:22:31'),
('2', '1', NULL, '480000', 'Vé tham quan Thung lũng Tình yêu', '2026-11-26', '2', '2026-12-01 23:22:31'),
('3', '1', NULL, '520000', 'Ăn tối chợ đêm', '2026-11-26', '2', '2026-12-01 23:22:31'),
('4', '1', '3', '240000', 'Cà phê view đồi (Bình trả)', '2026-11-26', '3', '2026-12-01 23:22:31'),
('5', '1', '4', '450000', 'Lẩu gà lá é (Chi trả, 3 người)', '2026-11-27', '4', '2026-12-01 23:22:31'),
('6', '1', '2', '300000', 'An mời cả nhóm ăn sáng', '2026-11-27', '2', '2026-12-01 23:22:31');

-- ----------------------------------------------------------------------------
-- Bảng `trip_members`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `trip_members`;
CREATE TABLE `trip_members` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `trip_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `status` enum('invited','joined') NOT NULL DEFAULT 'joined',
  `invited_by` int(10) unsigned NOT NULL,
  `transaction_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_trip_members` (`trip_id`,`user_id`),
  KEY `fk_trip_members_inviter` (`invited_by`),
  KEY `fk_trip_members_transaction` (`transaction_id`),
  KEY `idx_trip_members_user_status` (`user_id`,`status`),
  KEY `idx_trip_members_trip_status` (`trip_id`,`status`),
  CONSTRAINT `fk_trip_members_inviter` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trip_members_transaction` FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_trip_members_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trip_members_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `trip_members` (`id`, `trip_id`, `user_id`, `status`, `invited_by`, `transaction_id`, `created_at`) VALUES
('1', '1', '2', 'joined', '2', NULL, '2026-12-01 23:22:31'),
('2', '1', '3', 'joined', '2', NULL, '2026-12-01 23:22:31'),
('3', '1', '4', 'joined', '2', NULL, '2026-12-01 23:22:31'),
('4', '1', '5', 'joined', '2', NULL, '2026-12-01 23:22:31'),
('5', '2', '6', 'joined', '6', NULL, '2026-12-01 23:22:31'),
('6', '2', '2', 'invited', '6', NULL, '2026-12-01 23:22:31');

-- ----------------------------------------------------------------------------
-- Bảng `trip_repayments`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `trip_repayments`;
CREATE TABLE `trip_repayments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `trip_id` int(10) unsigned NOT NULL,
  `from_user` int(10) unsigned NOT NULL,
  `to_user` int(10) unsigned NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `note` varchar(150) DEFAULT NULL,
  `status` enum('pending','confirmed') NOT NULL DEFAULT 'pending',
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `confirmed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_trip_repayments_from` (`from_user`),
  KEY `fk_trip_repayments_creator` (`created_by`),
  KEY `idx_trip_repayments_trip` (`trip_id`,`status`),
  KEY `idx_trip_repayments_to` (`to_user`,`status`),
  CONSTRAINT `fk_trip_repayments_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trip_repayments_from` FOREIGN KEY (`from_user`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trip_repayments_to` FOREIGN KEY (`to_user`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_trip_repayments_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_trip_repayments_self` CHECK (`from_user` <> `to_user`),
  CONSTRAINT `chk_trip_repayments_amount` CHECK (`amount` between 1 and 10000000000)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `trip_repayments` (`id`, `trip_id`, `from_user`, `to_user`, `amount`, `note`, `status`, `created_by`, `created_at`, `confirmed_at`) VALUES
('1', '1', '2', '5', '290000', 'Chuyển khoản', 'confirmed', '5', '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('2', '1', '2', '3', '680000', 'Chuyển khoản Momo', 'pending', '2', '2026-12-01 23:22:31', NULL);

-- ----------------------------------------------------------------------------
-- Bảng `trips`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `trips`;
CREATE TABLE `trips` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `owner_id` int(10) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('open','settled') NOT NULL DEFAULT 'open' COMMENT 'settled = đã chốt, chỉ xem',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `settled_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_trips_owner` (`owner_id`),
  CONSTRAINT `fk_trips_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_trips_dates` CHECK (`end_date` is null or `end_date` >= `start_date`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `trips` (`id`, `owner_id`, `name`, `start_date`, `end_date`, `status`, `created_at`, `settled_at`) VALUES
('1', '2', 'Đà Lạt 3 ngày 2 đêm', '2026-11-25', '2026-11-27', 'open', '2026-12-01 23:22:31', NULL),
('2', '6', 'Vũng Tàu cuối tuần', '2026-12-05', '2026-12-06', 'open', '2026-12-01 23:22:31', NULL);

-- ----------------------------------------------------------------------------
-- Bảng `users`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL COMMENT 'NULL = tài khoản chỉ đăng nhập bằng Google/Facebook',
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `avatar` varchar(255) DEFAULT NULL,
  `is_locked` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Admin khóa tài khoản (FR-27)',
  `failed_attempts` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT 'Số lần đăng nhập sai liên tiếp (FR-03)',
  `locked_until` datetime DEFAULT NULL COMMENT 'Tạm khóa đăng nhập tới thời điểm này (FR-03)',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `avatar`, `is_locked`, `failed_attempts`, `locked_until`, `created_at`, `updated_at`) VALUES
('1', 'Quản trị viên', 'admin@chitieu.local', '$2y$10$tTdtr60oS80D7xP8wKE6/uaesgS550DxUREbD5u9pfER2Pe9QTWIq', 'admin', NULL, '0', '0', NULL, '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('2', 'Nguyễn Minh An', 'demo@chitieu.local', '$2y$10$T9SjKdXkSkaD27ShFHnd5uDap8NaI5hv/ca5PJO.ELvrSG8Zj7/FK', 'user', NULL, '0', '0', NULL, '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('3', 'Trần Văn Bình', 'binh@chitieu.local', '$2y$10$w3PxDdwMJW9uZ5MpoB0WnOFDxqmdi9ZEti/SL2eHgJ7/nnxPuUlXK', 'user', NULL, '0', '0', NULL, '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('4', 'Lê Thị Chi', 'chi@chitieu.local', '$2y$10$5a/QZ1Q4AlnD9tHEeV/KruIoBwm3aOE3Ga1K8usbLpUZdSQUoLmve', 'user', NULL, '0', '0', NULL, '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('5', 'Phạm Anh Dũng', 'dung@chitieu.local', '$2y$10$qOTw1q5vImdYzfy2W5/oXOCCbqNvTYoNqADG/65ED3cW8QPq0aM4i', 'user', NULL, '0', '0', NULL, '2026-12-01 23:22:31', '2026-12-01 23:22:31'),
('6', 'Hoàng Thu Mai', 'mai@chitieu.local', '$2y$10$cRyFahHgMfcirUSPdS.OFuc/H3y56hZIfMul27QaZl0r2/0GZ5ejO', 'user', NULL, '0', '0', NULL, '2026-12-01 23:22:31', '2026-12-01 23:22:31');

-- ----------------------------------------------------------------------------
-- Bảng `wallets`
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `wallets`;
CREATE TABLE `wallets` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('cash','bank','ewallet','other') NOT NULL DEFAULT 'cash',
  `initial_balance` bigint(20) NOT NULL DEFAULT 0 COMMENT 'VNĐ, cho phép âm (thẻ tín dụng)',
  `is_hidden` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Ví đã có giao dịch chỉ được ẩn, không xóa (BR-08)',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_wallets_user` (`user_id`),
  CONSTRAINT `fk_wallets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `wallets` (`id`, `user_id`, `name`, `type`, `initial_balance`, `is_hidden`, `created_at`) VALUES
('1', '2', 'Tiền mặt', 'cash', '4000000', '0', '2026-12-01 23:22:31'),
('2', '2', 'Vietcombank', 'bank', '2000000', '0', '2026-12-01 23:22:31'),
('3', '2', 'MoMo', 'ewallet', '1000000', '0', '2026-12-01 23:22:31'),
('4', '3', 'Tiền mặt', 'cash', '0', '0', '2026-12-01 23:22:31'),
('5', '4', 'Tiền mặt', 'cash', '0', '0', '2026-12-01 23:22:31'),
('6', '5', 'Tiền mặt', 'cash', '0', '0', '2026-12-01 23:22:31'),
('7', '6', 'Tiền mặt', 'cash', '0', '0', '2026-12-01 23:22:31');

SET FOREIGN_KEY_CHECKS = 1;
