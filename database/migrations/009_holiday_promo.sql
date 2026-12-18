-- =====================================================================
-- Миграция: новогодняя акция, участники и сертификаты
--   mysql -u <user> -p <db> < database/migrations/009_holiday_promo.sql
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS holiday_settings (
    id                 TINYINT UNSIGNED NOT NULL,
    is_active          TINYINT(1)       NOT NULL DEFAULT 0,
    title              VARCHAR(255)     NOT NULL DEFAULT 'Новогодняя акция',
    text               TEXT             NULL,
    min_amount         DECIMAL(10, 2)   NOT NULL DEFAULT 0.00,
    participant_limit  INT UNSIGNED     NOT NULL DEFAULT 50,
    starts_at          DATE             NULL,
    ends_at            DATE             NULL,
    created_at         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Настройки новогодней акции';

INSERT INTO holiday_settings
    (id, is_active, title, text, min_amount, participant_limit, starts_at, ends_at)
VALUES
    (1, 0, 'Новогодняя акция', '', 0.00, 50, NULL, NULL)
ON DUPLICATE KEY UPDATE id = VALUES(id);

CREATE TABLE IF NOT EXISTS holiday_certificates (
    id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    nominal    DECIMAL(10, 2) NOT NULL,
    quantity   INT UNSIGNED  NOT NULL,
    remaining  INT UNSIGNED  NOT NULL,
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_holiday_certificates_nominal (nominal),
    CONSTRAINT chk_holiday_certificates_remaining CHECK (remaining <= quantity)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Номиналы и остатки новогодних сертификатов';

CREATE TABLE IF NOT EXISTS holiday_participants (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    booking_id        INT UNSIGNED NULL,
    user_id           INT UNSIGNED NULL,
    client_name       VARCHAR(100) NOT NULL,
    phone             VARCHAR(20)  NOT NULL,
    amount            DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    status            ENUM('pending', 'service_done', 'gift_received') NOT NULL DEFAULT 'pending',
    certificate_id    INT UNSIGNED NULL,
    gift_amount       DECIMAL(10, 2) NULL,
    service_done_at   DATETIME     NULL,
    gift_received_at  DATETIME     NULL,
    cancelled_at      DATETIME     NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_holiday_participants_booking (booking_id),
    UNIQUE KEY uq_holiday_participants_user (user_id),
    UNIQUE KEY uq_holiday_participants_phone (phone),
    KEY idx_holiday_participants_status (status),
    KEY idx_holiday_participants_created (created_at),
    KEY idx_holiday_participants_certificate (certificate_id),
    CONSTRAINT fk_holiday_participants_booking
        FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE SET NULL,
    CONSTRAINT fk_holiday_participants_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_holiday_participants_certificate
        FOREIGN KEY (certificate_id) REFERENCES holiday_certificates (id) ON DELETE SET NULL
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Участники новогодней акции';
