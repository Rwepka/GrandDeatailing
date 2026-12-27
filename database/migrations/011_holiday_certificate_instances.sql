-- =====================================================================
-- Миграция: уникальные экземпляры сертификатов и диапазоны сумм
--   mysql -u <user> -p <db> < database/migrations/011_holiday_certificate_instances.sql
--
-- 1. holiday_gift_certificates — индивидуальные выданные сертификаты
--    (serial — уникальный код, по которому сертификат списывается в ателье).
-- 2. holiday_amount_ranges — диапазоны сумм заявки → количество сертификатов.
-- 3. Бэкаф: уже выданные подарки (holiday_participants.certificate_id)
--    переносятся в экземпляры. Идемпотентно.
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS holiday_gift_certificates (
    id             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    participant_id INT UNSIGNED     NOT NULL,
    nominal        DECIMAL(10, 2)   NOT NULL,
    serial         VARCHAR(20)      NOT NULL,
    status         ENUM('active', 'redeemed') NOT NULL DEFAULT 'active',
    redeemed_at    DATETIME         NULL,
    redeemed_by    INT UNSIGNED     NULL,
    created_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_holiday_gift_certificates_serial (serial),
    KEY idx_holiday_gift_certificates_participant (participant_id),
    CONSTRAINT fk_hgc_participant FOREIGN KEY (participant_id) REFERENCES holiday_participants (id) ON DELETE CASCADE,
    CONSTRAINT fk_hgc_redeemed_by FOREIGN KEY (redeemed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Выданные экземпляры новогодних сертификатов';

CREATE TABLE IF NOT EXISTS holiday_amount_ranges (
    id                 INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    min_amount         DECIMAL(10, 2) NOT NULL,
    certificates_count INT UNSIGNED   NOT NULL DEFAULT 1,
    sort_order         INT            NOT NULL DEFAULT 0,
    created_at         DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_holiday_amount_ranges_min (min_amount)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Диапазоны суммы заявки → количество сертификатов';

-- Бэкаф: участники с выданным подарком, у которых ещё нет экземпляров.
INSERT INTO holiday_gift_certificates (participant_id, nominal, serial, status, created_at)
SELECT hp.id,
       COALESCE(hp.gift_amount, 0),
       CONCAT('TMP-', UUID()),
       'active',
       COALESCE(hp.gift_received_at, hp.updated_at, hp.created_at)
FROM holiday_participants hp
WHERE hp.status = 'gift_received'
  AND hp.certificate_id IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM holiday_gift_certificates hgc
      WHERE hgc.participant_id = hp.id
  );

-- Финальный серийный номер: NY- + id с ведущими нулями.
UPDATE holiday_gift_certificates
SET serial = CONCAT('NY-', LPAD(id, 6, '0'))
WHERE serial LIKE 'TMP-%';
