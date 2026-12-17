-- ==========================================================
-- DATABASE: Janti Park Vehicle Monitoring System
-- Engine  : InnoDB | Charset: utf8mb4_unicode_ci
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `janti_park_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `janti_park_db`;

-- 1. Tabel Users (Admin & Penjaga)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'penjaga') NOT NULL DEFAULT 'penjaga',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Parking Settings (Kapasitas & Pengaturan Sistem)
CREATE TABLE `parking_settings` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `park_name` VARCHAR(100) NOT NULL DEFAULT 'Janti Park',
  `max_capacity` INT UNSIGNED NOT NULL DEFAULT 100,
  `allow_over_capacity_by_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `qris_image_path` VARCHAR(255) NULL DEFAULT 'assets/images/qris-janti-park.png',
  `ai_api_key` VARCHAR(128) NOT NULL,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_settings_updated_by` (`updated_by`),
  CONSTRAINT `fk_settings_updated_by`
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Cameras (Konfigurasi Kamera Masuk & Keluar)
CREATE TABLE `cameras` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `camera_role` ENUM('masuk', 'keluar') NOT NULL,
  `source_type` ENUM('webcam', 'rtsp') NOT NULL DEFAULT 'webcam',
  `source_uri` VARCHAR(255) NOT NULL DEFAULT '0',
  `line_x1` INT NOT NULL DEFAULT 0,
  `line_y1` INT NOT NULL DEFAULT 300,
  `line_x2` INT NOT NULL DEFAULT 640,
  `line_y2` INT NOT NULL DEFAULT 300,
  `count_direction` ENUM('top_to_bottom', 'bottom_to_top', 'left_to_right', 'right_to_left') NOT NULL DEFAULT 'top_to_bottom',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `connection_status` ENUM('online', 'offline', 'error') NOT NULL DEFAULT 'offline',
  `last_heartbeat_at` DATETIME NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cameras_role` (`camera_role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Parking Rates (Tarif Flat Kendaraan)
CREATE TABLE `parking_rates` (
  `id` TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_category` ENUM('motor', 'mobil', 'kereta_kelinci', 'mini_bus') NOT NULL,
  `display_name` VARCHAR(50) NOT NULL,
  `flat_rate` DECIMAL(12,2) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_by` INT UNSIGNED NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rates_category` (`vehicle_category`),
  KEY `idx_rates_updated_by` (`updated_by`),
  CONSTRAINT `fk_rates_updated_by`
    FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Vehicles (Master Data Kendaraan / Plat Nomor Opsional)
CREATE TABLE `vehicles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `plate_number` VARCHAR(20) NULL DEFAULT NULL,
  `vehicle_category` ENUM('motor', 'mobil', 'kereta_kelinci', 'mini_bus') NOT NULL,
  `owner_name` VARCHAR(100) NULL DEFAULT NULL,
  `notes` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vehicles_plate` (`plate_number`),
  KEY `idx_vehicles_category` (`vehicle_category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Parking Transactions (Transaksi Parkir)
CREATE TABLE `parking_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaction_code` VARCHAR(32) NOT NULL,
  `vehicle_id` INT UNSIGNED NULL DEFAULT NULL,
  `rate_id` TINYINT UNSIGNED NOT NULL,
  `vehicle_category` ENUM('motor', 'mobil', 'kereta_kelinci', 'mini_bus') NOT NULL,
  `plate_number` VARCHAR(20) NULL DEFAULT NULL,
  `rate_snapshot` DECIMAL(12,2) NOT NULL,
  `entry_source` ENUM('ai_camera', 'manual') NOT NULL DEFAULT 'ai_camera',
  `exit_source` ENUM('ai_camera', 'manual') NULL DEFAULT NULL,
  `entry_camera_id` TINYINT UNSIGNED NULL DEFAULT NULL,
  `exit_camera_id` TINYINT UNSIGNED NULL DEFAULT NULL,
  `entry_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `exit_time` DATETIME NULL DEFAULT NULL,
  `status` ENUM('sedang_parkir', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'sedang_parkir',
  `is_capacity_override` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED NULL DEFAULT NULL,
  `verified_exit_by` INT UNSIGNED NULL DEFAULT NULL,
  `notes` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_trx_code` (`transaction_code`),
  KEY `idx_trx_status_entry` (`status`, `entry_time`),
  KEY `idx_trx_cat_status` (`vehicle_category`, `status`),
  KEY `idx_trx_entry_time` (`entry_time`),
  KEY `idx_trx_vehicle` (`vehicle_id`),
  KEY `idx_trx_rate` (`rate_id`),
  CONSTRAINT `fk_trx_vehicle`
    FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_rate`
    FOREIGN KEY (`rate_id`) REFERENCES `parking_rates` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_entry_cam`
    FOREIGN KEY (`entry_camera_id`) REFERENCES `cameras` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_exit_cam`
    FOREIGN KEY (`exit_camera_id`) REFERENCES `cameras` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_trx_verified_exit_by`
    FOREIGN KEY (`verified_exit_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel Vehicle Detections (Log Deteksi AI & Anti-Duplikasi)
CREATE TABLE `vehicle_detections` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `camera_id` TINYINT UNSIGNED NOT NULL,
  `transaction_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `tracking_id` VARCHAR(64) NOT NULL,
  `event_type` ENUM('masuk', 'keluar') NOT NULL,
  `vehicle_category` ENUM('motor', 'mobil', 'kereta_kelinci', 'mini_bus') NOT NULL,
  `confidence` DECIMAL(5,4) NOT NULL DEFAULT 0.0000,
  `crossed_line` TINYINT(1) NOT NULL DEFAULT 1,
  `is_processed` TINYINT(1) NOT NULL DEFAULT 0,
  `snapshot_path` VARCHAR(255) NULL DEFAULT NULL,
  `detected_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cam_track_event` (`camera_id`, `tracking_id`, `event_type`),
  KEY `idx_det_trx` (`transaction_id`),
  KEY `idx_det_time` (`detected_at`),
  CONSTRAINT `fk_det_camera`
    FOREIGN KEY (`camera_id`) REFERENCES `cameras` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_det_transaction`
    FOREIGN KEY (`transaction_id`) REFERENCES `parking_transactions` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel Payments (Pembayaran Parkir - 1 Transaksi Maksimal 1 Pembayaran)
CREATE TABLE `payments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_code` VARCHAR(32) NOT NULL,
  `transaction_id` BIGINT UNSIGNED NOT NULL,
  `amount_due` DECIMAL(12,2) NOT NULL,
  `amount_paid` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `change_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('tunai', 'qris') NOT NULL,
  `payment_status` ENUM('belum_dibayar', 'lunas', 'dibatalkan') NOT NULL DEFAULT 'belum_dibayar',
  `verified_by` INT UNSIGNED NULL DEFAULT NULL,
  `paid_at` DATETIME NULL DEFAULT NULL,
  `notes` VARCHAR(255) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pay_code` (`payment_code`),
  UNIQUE KEY `uq_pay_transaction` (`transaction_id`),
  KEY `idx_pay_status_paid_at` (`payment_status`, `paid_at`),
  KEY `idx_pay_verified_by` (`verified_by`),
  CONSTRAINT `fk_pay_transaction`
    FOREIGN KEY (`transaction_id`) REFERENCES `parking_transactions` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pay_verified_by`
    FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel Activity Logs (Audit Trail)
CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(50) NOT NULL,
  `entity_id` BIGINT UNSIGNED NULL DEFAULT NULL,
  `description` TEXT NOT NULL,
  `ip_address` VARCHAR(45) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_entity` (`entity_type`, `entity_id`),
  KEY `idx_logs_created_at` (`created_at`),
  CONSTRAINT `fk_logs_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- DATA AWAL (SEED DATA)
-- ==========================================================

-- Akun Default (Password Admin: admin123 | Penjaga: penjaga123)
-- Hash Bcrypt standar PHP password_hash()
INSERT INTO `users` (`name`, `username`, `password_hash`, `role`, `is_active`) VALUES
('Administrator Janti Park', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
('Penjaga Pos 1', 'penjaga', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'penjaga', 1);

-- Pengaturan Awal Parkir
INSERT INTO `parking_settings` (`park_name`, `max_capacity`, `allow_over_capacity_by_admin`, `qris_image_path`, `ai_api_key`, `updated_by`) VALUES
('Janti Park', 100, 0, 'assets/images/qris-janti-park.png', 'jp_ai_secret_key_ganti_saat_produksi_2026', 1);

-- Konfigurasi Awal Kamera (Webcam 0 & 1)
INSERT INTO `cameras` (`name`, `camera_role`, `source_type`, `source_uri`, `line_x1`, `line_y1`, `line_x2`, `line_y2`, `count_direction`, `is_active`, `connection_status`) VALUES
('Kamera Pintu Masuk', 'masuk', 'webcam', '0', 0, 300, 640, 300, 'top_to_bottom', 1, 'offline'),
('Kamera Pintu Keluar', 'keluar', 'webcam', '1', 0, 300, 640, 300, 'bottom_to_top', 1, 'offline');

-- Tarif Awal Kendaraan (Flat Rate)
INSERT INTO `parking_rates` (`vehicle_category`, `display_name`, `flat_rate`, `is_active`, `updated_by`) VALUES
('motor', 'Motor', 2000.00, 1, 1),
('mobil', 'Mobil', 5000.00, 1, 1),
('kereta_kelinci', 'Kereta Kelinci', 15000.00, 1, 1),
('mini_bus', 'Mini Bus', 15000.00, 1, 1);
