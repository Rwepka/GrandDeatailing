-- =====================================================================
-- Миграция: публичные случайные номера сертификатов от 1 до 50
-- Внутренний serial сохраняется; списание выполняется по public_number.
-- Применяется к уже развёрнутой базе: mysql -u root -p < database/migrations/017_holiday_public_numbers.sql
-- =====================================================================

SET NAMES utf8mb4;

SET @has_col := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'holiday_gift_certificates' AND column_name = 'public_number'
);
SET @ddl := IF(@has_col = 0,
    'ALTER TABLE holiday_gift_certificates ADD COLUMN public_number INT UNSIGNED NULL AFTER serial',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE holiday_gift_certificates AS target
JOIN (
    SELECT id, ROW_NUMBER() OVER (ORDER BY RAND()) AS public_number
    FROM holiday_gift_certificates
    WHERE public_number IS NULL
) AS numbered ON numbered.id = target.id
SET target.public_number = numbered.public_number;

ALTER TABLE holiday_gift_certificates
    MODIFY public_number INT UNSIGNED NOT NULL;

SET @has_unique := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'holiday_gift_certificates'
      AND index_name = 'uq_holiday_gift_certificates_public_number' AND non_unique = 0
);
SET @ddl := IF(@has_unique = 0,
    'ALTER TABLE holiday_gift_certificates ADD UNIQUE KEY uq_holiday_gift_certificates_public_number (public_number)',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_check := (
    SELECT COUNT(*) FROM information_schema.table_constraints
    WHERE table_schema = DATABASE() AND table_name = 'holiday_gift_certificates'
      AND constraint_name = 'chk_holiday_gift_public_number' AND constraint_type = 'CHECK'
);
SET @ddl := IF(@has_check = 0,
    'ALTER TABLE holiday_gift_certificates ADD CONSTRAINT chk_holiday_gift_public_number CHECK (public_number BETWEEN 1 AND 50)',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
