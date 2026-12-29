-- =====================================================================
-- Миграция: общий лимит определяется количеством сертификатов в пуле
-- Применяется к уже развёрнутой базе: mysql -u root -p < database/migrations/016_holiday_certificate_pool_limit.sql
-- =====================================================================

SET NAMES utf8mb4;

SET @has_col := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'holiday_settings' AND column_name = 'participant_limit'
);
SET @ddl := IF(@has_col > 0,
    'ALTER TABLE holiday_settings DROP COLUMN participant_limit',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
