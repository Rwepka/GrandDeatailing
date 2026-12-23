-- =====================================================================
-- Миграция: дата открытия новогодних сертификатов
--   mysql -u <user> -p <db> < database/migrations/010_holiday_gift_open_at.sql
-- =====================================================================

SET NAMES utf8mb4;

SET @has_col := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'holiday_settings'
      AND column_name = 'gifts_open_at'
);
SET @ddl := IF(@has_col = 0,
    'ALTER TABLE holiday_settings ADD COLUMN gifts_open_at DATE NULL AFTER ends_at',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
