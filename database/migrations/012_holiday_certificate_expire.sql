-- =====================================================================
-- Миграция: автоматическое истечение сертификатов после конца акции
--   mysql -u <user> -p <db> < database/migrations/012_holiday_certificate_expire.sql
--
-- Статус 'expired' ставит cron scripts/holiday_expire_certificates.php
-- после даты окончания акции. Идемпотентно.
-- =====================================================================

SET NAMES utf8mb4;

ALTER TABLE holiday_gift_certificates
    MODIFY COLUMN status ENUM('active', 'redeemed', 'expired') NOT NULL DEFAULT 'active';

SET @has_col := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'holiday_gift_certificates'
      AND column_name = 'expired_at'
);
SET @ddl := IF(@has_col = 0,
    'ALTER TABLE holiday_gift_certificates ADD COLUMN expired_at DATETIME NULL AFTER redeemed_by',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
