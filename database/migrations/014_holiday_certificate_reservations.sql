-- =====================================================================
-- Миграция: резервирование сертификатов после подтверждения участника
-- Применяется к уже развёрнутой базе: mysql -u root -p < database/migrations/014_holiday_certificate_reservations.sql
-- =====================================================================

SET NAMES utf8mb4;

SET @has_col := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'holiday_gift_certificates' AND column_name = 'certificate_id'
);
SET @ddl := IF(@has_col = 0,
    'ALTER TABLE holiday_gift_certificates ADD COLUMN certificate_id INT UNSIGNED NULL AFTER participant_id',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_col := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'holiday_gift_certificates' AND column_name = 'cancelled_at'
);
SET @ddl := IF(@has_col = 0,
    'ALTER TABLE holiday_gift_certificates ADD COLUMN cancelled_at DATETIME NULL AFTER expired_at',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

ALTER TABLE holiday_gift_certificates
    MODIFY COLUMN status ENUM('reserved', 'active', 'redeemed', 'expired', 'cancelled') NOT NULL DEFAULT 'reserved';

UPDATE holiday_gift_certificates hgc
JOIN holiday_certificates hc ON hc.nominal = hgc.nominal
SET hgc.certificate_id = hc.id
WHERE hgc.certificate_id IS NULL;

SET @has_index := (
    SELECT COUNT(*) FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = 'holiday_gift_certificates' AND index_name = 'idx_hgc_certificate'
);
SET @ddl := IF(@has_index = 0,
    'ALTER TABLE holiday_gift_certificates ADD KEY idx_hgc_certificate (certificate_id)',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @has_fk := (
    SELECT COUNT(*) FROM information_schema.table_constraints
    WHERE constraint_schema = DATABASE() AND table_name = 'holiday_gift_certificates' AND constraint_name = 'fk_hgc_certificate'
);
SET @ddl := IF(@has_fk = 0,
    'ALTER TABLE holiday_gift_certificates ADD CONSTRAINT fk_hgc_certificate FOREIGN KEY (certificate_id) REFERENCES holiday_certificates (id) ON DELETE SET NULL',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
