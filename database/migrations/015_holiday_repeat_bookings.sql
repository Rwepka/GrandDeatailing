-- =====================================================================
-- Миграция: повторные заявки и личный лимит сертификатов
-- Применяется к уже развёрнутой базе: mysql -u root -p < database/migrations/015_holiday_repeat_bookings.sql
-- =====================================================================

SET NAMES utf8mb4;

SET @has_col := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'holiday_settings' AND column_name = 'certificate_limit'
);
SET @ddl := IF(@has_col = 0,
    'ALTER TABLE holiday_settings ADD COLUMN certificate_limit INT UNSIGNED NOT NULL DEFAULT 7 AFTER participant_limit',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_unique := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'holiday_participants'
      AND index_name = 'uq_holiday_participants_user' AND non_unique = 0
);
SET @ddl := IF(@has_unique > 0,
    'ALTER TABLE holiday_participants DROP INDEX uq_holiday_participants_user, ADD KEY idx_holiday_participants_user (user_id)',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_unique := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'holiday_participants'
      AND index_name = 'uq_holiday_participants_phone' AND non_unique = 0
);
SET @ddl := IF(@has_unique > 0,
    'ALTER TABLE holiday_participants DROP INDEX uq_holiday_participants_phone, ADD KEY idx_holiday_participants_phone (phone)',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
