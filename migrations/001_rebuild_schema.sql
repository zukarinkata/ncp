-- NCP rebuild migration for existing installations.
-- Run this once against the current ncp database after taking a database backup.

ALTER TABLE visitors
    ADD COLUMN IF NOT EXISTS carwash_postponed_until DATETIME DEFAULT NULL AFTER notes,
    ADD COLUMN IF NOT EXISTS carwash_dismissed TINYINT(1) NOT NULL DEFAULT 0 AFTER carwash_postponed_until;

ALTER TABLE visitors
    MODIFY payment_method VARCHAR(100) NOT NULL DEFAULT 'پرداخت نشده';

UPDATE visitors
SET payment_method = 'پرداخت نشده'
WHERE payment_method IS NULL
   OR TRIM(payment_method) IN ('', 'هنوز پرداخت نشده', 'پرداخت نشده');

CREATE INDEX IF NOT EXISTS idx_visitors_active_card ON visitors (card_number, exit_time);
CREATE INDEX IF NOT EXISTS idx_visitors_alert_state ON visitors (entry_date, exit_time, carwash_dismissed, carwash_postponed_until);
