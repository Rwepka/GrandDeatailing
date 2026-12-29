-- =====================================================================
-- Миграция: формат цены услуги (по кузовам или фиксированная для обучения)
-- Применяется к уже развёрнутой базе: mysql -u root -p < database/migrations/013_service_pricing_type.sql
-- =====================================================================

SET NAMES utf8mb4;

SET @has_col := (
    SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'services' AND column_name = 'pricing_type'
);
SET @ddl := IF(@has_col = 0,
    'ALTER TABLE services ADD COLUMN pricing_type VARCHAR(20) NOT NULL DEFAULT ''body'' AFTER price_from',
    'DO 0');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO categories (title, slug) VALUES ('Обучение', 'obuchenie');
