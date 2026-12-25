-- ============================================================
-- NCP - Nikang Car Parking
-- ساختار کامل پایگاه داده
-- Character Set: utf8mb4 | Collation: utf8mb4_general_ci
-- ============================================================

-- ایجاد دیتابیس
CREATE DATABASE IF NOT EXISTS ncp CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE ncp;

-- ============================================================
-- 1. جدول کاربران سیستم (users)
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'user',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO users (username, password_hash, role) VALUES
('admin', '$2y$10$eImiTXuWVxfM37uY4JANjQ==', 'admin'),
('ncp', '$2y$12$X05LV7nNGoOA8yyQfFv7dOKl2PsWgb4iIAEGUpDQrHEfxnihiQrwu', 'admin');

-- ============================================================
-- 2. جدول بازدیدکنندگان / خودروها (visitors)
-- ============================================================
CREATE TABLE IF NOT EXISTS visitors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    phone VARCHAR(50) DEFAULT NULL,
    car_info VARCHAR(255) DEFAULT NULL,
    plate VARCHAR(100) DEFAULT NULL,
    service_type VARCHAR(100) NOT NULL DEFAULT 'پارک توسط راننده',
    payment_method VARCHAR(100) NOT NULL DEFAULT 'پرداخت نشده',
    paid_amount INT NOT NULL DEFAULT 0,
    card_number VARCHAR(100) DEFAULT NULL,
    entry_time DATETIME NOT NULL,
    exit_time DATETIME DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    carwash_postponed_until DATETIME DEFAULT NULL,
    carwash_dismissed TINYINT(1) NOT NULL DEFAULT 0,
    carwash_status VARCHAR(20) NOT NULL DEFAULT 'none',
    carwash_started_at DATETIME DEFAULT NULL,
    deleted_at DATETIME DEFAULT NULL,
    entry_date DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- 3. جدول دایرکتوری شماره تلفن‌ها (phone_numbers_directory)
-- ============================================================
CREATE TABLE IF NOT EXISTS phone_numbers_directory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department_name VARCHAR(255) NOT NULL,
    phone_number VARCHAR(50) NOT NULL,
    description TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- 4. ردپای تغییرات بازدیدکننده (visitor_audit)
-- ============================================================
CREATE TABLE IF NOT EXISTS visitor_audit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    visitor_id INT NOT NULL,
    field_name VARCHAR(50) NOT NULL,
    old_value TEXT DEFAULT NULL,
    new_value TEXT DEFAULT NULL,
    user_id INT DEFAULT NULL,
    username VARCHAR(50) DEFAULT NULL,
    ip VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_audit_visitor (visitor_id),
    INDEX idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- ایندکس‌ها (ایمن در برابر اجرای مجدد)
-- ============================================================
SET @x := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_users_username');
SET @sql := IF(@x = 0, 'CREATE INDEX idx_users_username ON users (username)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Migration-safe additions for databases created by older releases.
SET @x := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND COLUMN_NAME = 'carwash_postponed_until');
SET @sql := IF(@x = 0, 'ALTER TABLE visitors ADD COLUMN carwash_postponed_until DATETIME DEFAULT NULL AFTER notes', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND COLUMN_NAME = 'carwash_dismissed');
SET @sql := IF(@x = 0, 'ALTER TABLE visitors ADD COLUMN carwash_dismissed TINYINT(1) NOT NULL DEFAULT 0 AFTER carwash_postponed_until', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND COLUMN_NAME = 'carwash_status');
SET @sql := IF(@x = 0, "ALTER TABLE visitors ADD COLUMN carwash_status VARCHAR(20) NOT NULL DEFAULT 'none' AFTER carwash_dismissed", 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND COLUMN_NAME = 'carwash_started_at');
SET @sql := IF(@x = 0, 'ALTER TABLE visitors ADD COLUMN carwash_started_at DATETIME DEFAULT NULL AFTER carwash_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE visitors
SET payment_method = 'پرداخت نشده'
WHERE payment_method IS NULL
   OR TRIM(payment_method) IN ('', 'هنوز پرداخت نشده', 'پرداخت نشده');

SET @x := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND INDEX_NAME = 'idx_visitors_entry_date');
SET @sql := IF(@x = 0, 'CREATE INDEX idx_visitors_entry_date ON visitors (entry_date)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND INDEX_NAME = 'idx_visitors_exit_time');
SET @sql := IF(@x = 0, 'CREATE INDEX idx_visitors_exit_time ON visitors (exit_time)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND INDEX_NAME = 'idx_visitors_card_number');
SET @sql := IF(@x = 0, 'CREATE INDEX idx_visitors_card_number ON visitors (card_number)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND INDEX_NAME = 'idx_visitors_service_type');
SET @sql := IF(@x = 0, 'CREATE INDEX idx_visitors_service_type ON visitors (service_type)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND INDEX_NAME = 'idx_visitors_payment_method');
SET @sql := IF(@x = 0, 'CREATE INDEX idx_visitors_payment_method ON visitors (payment_method)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND INDEX_NAME = 'idx_visitors_name');
SET @sql := IF(@x = 0, 'CREATE INDEX idx_visitors_name ON visitors (name)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND INDEX_NAME = 'idx_visitors_plate');
SET @sql := IF(@x = 0, 'CREATE INDEX idx_visitors_plate ON visitors (plate)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'phone_numbers_directory' AND INDEX_NAME = 'idx_phone_department_name');
SET @sql := IF(@x = 0, 'CREATE INDEX idx_phone_department_name ON phone_numbers_directory (department_name)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ============================================================
-- 5. تلاش‌های ورود (login_attempts) — محدودیت تلاش ناموفق
-- ============================================================
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL DEFAULT '',
    ip VARCHAR(45) NOT NULL DEFAULT '',
    attempted_at DATETIME NOT NULL,
    successful TINYINT(1) NOT NULL DEFAULT 0,
    INDEX idx_login_attempts_lookup (username, ip, attempted_at),
    INDEX idx_login_attempts_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- پایان فایل
-- ============================================================
