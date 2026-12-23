-- ============================================================
-- NCP migration 002
-- 1. visitor_audit: ردیابی تغییر ساعت ورود/خروج و مبالغ
-- 2. کارواش: ستون واقعی به جای الگوی متنی در notes
-- اجرای مجدد این فایل بی‌خطر است.
-- ============================================================

-- ---------- 1. audit table ----------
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

-- ---------- 2. carwash columns ----------
SET @x := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND COLUMN_NAME = 'carwash_status');
SET @sql := IF(@x = 0, "ALTER TABLE visitors ADD COLUMN carwash_status VARCHAR(20) NOT NULL DEFAULT 'none' AFTER carwash_dismissed", 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND COLUMN_NAME = 'carwash_started_at');
SET @sql := IF(@x = 0, 'ALTER TABLE visitors ADD COLUMN carwash_started_at DATETIME DEFAULT NULL AFTER carwash_status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @x := (SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'visitors' AND INDEX_NAME = 'idx_visitors_carwash_status');
SET @sql := IF(@x = 0, 'CREATE INDEX idx_visitors_carwash_status ON visitors (carwash_status)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- 3. backfill from legacy notes ----------
UPDATE visitors
SET carwash_status = 'done'
WHERE notes LIKE '%کارواش انجام شد%'
  AND carwash_status = 'none';

UPDATE visitors
SET carwash_status = 'pending',
    carwash_started_at = COALESCE(carwash_started_at, entry_time)
WHERE carwash_status = 'none'
  AND notes LIKE '%کارواش%'
  AND notes NOT LIKE '%کارواش انجام شد%';
