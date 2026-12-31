-- =====================================================================
-- Схема базы данных детейлинг-студии «GRAND DETAILING»
-- СУБД: MySQL 8+ / MariaDB, кодировка utf8mb4, движок InnoDB
-- =====================================================================

SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Справочник ролей пользователей (клиент, администратор, мастер)
-- ---------------------------------------------------------------------
CREATE TABLE roles (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code  VARCHAR(20)  NOT NULL,
    title VARCHAR(60)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_code (code)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Справочник ролей пользователей';

-- ---------------------------------------------------------------------
-- Справочник категорий услуг
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    title VARCHAR(100)  NOT NULL,
    slug  VARCHAR(120)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Категории услуг (детейлинг кузова, салона, комплексы)';

-- ---------------------------------------------------------------------
-- Пользователи системы (клиенты и сотрудники)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    role_id       INT UNSIGNED     NOT NULL,
    name          VARCHAR(100)     NOT NULL,
    email         VARCHAR(120)     NULL,
    phone         VARCHAR(20)      NOT NULL,
    password_hash VARCHAR(255)     NOT NULL,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    verified_at   DATETIME         NULL,
    discount      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_phone (phone),
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Пользователи: клиенты, администраторы, мастера';

-- ---------------------------------------------------------------------
-- Автомобили клиентов
-- ---------------------------------------------------------------------
CREATE TABLE cars (
    id     INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED     NOT NULL,
    brand  VARCHAR(60)       NOT NULL,
    model  VARCHAR(60)       NOT NULL,
    year   SMALLINT UNSIGNED NULL,
    vin    VARCHAR(17)       NULL,
    plate  VARCHAR(12)       NULL,
    PRIMARY KEY (id),
    KEY idx_cars_user (user_id),
    CONSTRAINT fk_cars_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Автомобили клиентов';

-- ---------------------------------------------------------------------
-- Услуги (прайс-лист)
-- ---------------------------------------------------------------------
CREATE TABLE services (
    id            INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    category_id   INT UNSIGNED      NOT NULL,
    title         VARCHAR(140)      NOT NULL,
    slug          VARCHAR(160)      NOT NULL,
    short_description VARCHAR(255)  NULL,
    description   TEXT              NULL,
    includes      TEXT              NULL,
    process       TEXT              NULL,
    price_from    DECIMAL(10, 2)    NULL,
    pricing_type  VARCHAR(20)       NOT NULL DEFAULT 'body',
    duration_min  INT UNSIGNED      NULL,
    image         VARCHAR(255)      NULL,
    is_active     TINYINT(1)        NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_services_slug (slug),
    KEY idx_services_category (category_id),
    CONSTRAINT fk_services_category FOREIGN KEY (category_id) REFERENCES categories (id)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Услуги детейлинг-студии';

-- ---------------------------------------------------------------------
-- Цены услуги по типам кузова
-- ---------------------------------------------------------------------
CREATE TABLE service_prices (
    id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    service_id INT UNSIGNED    NOT NULL,
    body_type  VARCHAR(60)     NOT NULL,
    price      DECIMAL(10, 2)  NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_service_prices_service_body (service_id, body_type),
    CONSTRAINT fk_service_prices_service FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Цены услуги по типу кузова';

-- ---------------------------------------------------------------------
-- Заявки (бронирования)
-- ---------------------------------------------------------------------
CREATE TABLE bookings (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NULL,
    master_id  INT UNSIGNED NULL,
    car_id     INT UNSIGNED NULL,
    status     ENUM('new', 'confirmed', 'in_work', 'done', 'ready', 'cancelled') NOT NULL DEFAULT 'new',
    pref_date  DATE         NULL,
    pref_time  TIME         NULL,
    comment      TEXT         NULL,
    client_name  VARCHAR(100) NULL,
    client_phone VARCHAR(20)  NULL,
    car_info     VARCHAR(255) NULL,
    agreed_cost  DECIMAL(10, 2) NULL,
    final_cost   DECIMAL(10, 2) NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_bookings_status (status),
    KEY idx_bookings_user (user_id),
    KEY idx_bookings_master (master_id),
    KEY idx_bookings_car (car_id),
    CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_bookings_master FOREIGN KEY (master_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_bookings_car FOREIGN KEY (car_id) REFERENCES cars (id) ON DELETE SET NULL
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Бронирования (заявки на услуги)';

-- ---------------------------------------------------------------------
-- Состав заявки: выбранные услуги с ценой на момент заказа
-- ---------------------------------------------------------------------
CREATE TABLE booking_items (
    id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    booking_id INT UNSIGNED  NOT NULL,
    service_id INT UNSIGNED  NOT NULL,
    price      DECIMAL(10, 2) NULL,
    PRIMARY KEY (id),
    KEY idx_booking_items_booking (booking_id),
    KEY idx_booking_items_service (service_id),
    CONSTRAINT fk_booking_items_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE CASCADE,
    CONSTRAINT fk_booking_items_service FOREIGN KEY (service_id) REFERENCES services (id)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Позиции (услуги) внутри бронирования';

-- ---------------------------------------------------------------------
-- Отзывы клиентов
-- ---------------------------------------------------------------------
CREATE TABLE reviews (
    id           INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    user_id      INT UNSIGNED     NULL,
    booking_id   INT UNSIGNED     NULL,
    rating       TINYINT UNSIGNED NOT NULL DEFAULT 5,
    text         TEXT             NULL,
    is_published TINYINT(1)       NOT NULL DEFAULT 0,
    created_at   DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_reviews_published (is_published),
    KEY idx_reviews_user (user_id),
    KEY idx_reviews_booking (booking_id),
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_reviews_booking FOREIGN KEY (booking_id) REFERENCES bookings (id) ON DELETE SET NULL
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Отзывы клиентов о выполненных работах';

-- ---------------------------------------------------------------------
-- Портфолио выполненных работ
-- ---------------------------------------------------------------------
CREATE TABLE works (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title       VARCHAR(140) NOT NULL,
    slug        VARCHAR(160) NOT NULL,
    category    VARCHAR(80)  NULL,
    before_img  VARCHAR(255) NULL,
    after_img   VARCHAR(255) NULL,
    description TEXT         NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_works_slug (slug)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Портфолио выполненных работ (до/после)';

-- ---------------------------------------------------------------------
-- Статьи блога
-- ---------------------------------------------------------------------
CREATE TABLE posts (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title        VARCHAR(160) NOT NULL,
    slug         VARCHAR(160) NOT NULL,
    content      LONGTEXT     NULL,
    image        VARCHAR(255) NULL,
    is_published TINYINT(1)   NOT NULL DEFAULT 0,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_posts_slug (slug)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Статьи блога';

-- ---------------------------------------------------------------------
-- Сообщения обратной связи
-- ---------------------------------------------------------------------
CREATE TABLE messages (
    id         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    name       VARCHAR(100)  NOT NULL,
    phone      VARCHAR(20)   NOT NULL,
    email      VARCHAR(120)  NULL,
    text       TEXT          NULL,
    is_read    TINYINT(1)    NOT NULL DEFAULT 0,
    created_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_messages_read (is_read)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Сообщения обратной связи с сайта';

-- ---------------------------------------------------------------------
-- Уведомления пользователей
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    text       VARCHAR(255) NOT NULL,
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Уведомления пользователей';

-- ---------------------------------------------------------------------
-- Токены «запомнить меня» (хранится только хэш токена)
-- ---------------------------------------------------------------------
CREATE TABLE remember_tokens (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NOT NULL,
    token_hash VARCHAR(64)  NOT NULL,
    expires_at DATETIME     NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_remember_tokens_hash (token_hash),
    KEY idx_remember_tokens_user (user_id),
    CONSTRAINT fk_remember_tokens_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Токены «запомнить меня»';

-- ---------------------------------------------------------------------
-- Защита от спама: лимит отправок форм по IP
-- ---------------------------------------------------------------------
CREATE TABLE rate_limits (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ip         VARCHAR(45)  NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_rate_limits_ip_time (ip, created_at)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Лимит отправок форм по IP';

-- ---------------------------------------------------------------------
-- Неудачные попытки входа (throttle по аккаунту)
-- ---------------------------------------------------------------------
CREATE TABLE login_attempts (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    login_hash CHAR(64)     NOT NULL COMMENT 'sha256 от нормализованного логина',
    ip         VARCHAR(45)  NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_login_attempts_login (login_hash, created_at),
    KEY idx_login_attempts_ip (ip, created_at)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Неудачные попытки входа по аккаунту/IP';

-- ---------------------------------------------------------------------
-- Журнал действий (аудит)
-- ---------------------------------------------------------------------
CREATE TABLE audit_log (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_id    INT UNSIGNED NULL,
    action      VARCHAR(64)  NOT NULL,
    entity_type VARCHAR(32)  NULL,
    entity_id   INT UNSIGNED NULL,
    meta        VARCHAR(500) NULL,
    ip          VARCHAR(45)  NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_log_created (created_at),
    KEY idx_audit_log_actor (actor_id),
    KEY idx_audit_log_entity (entity_type, entity_id),
    CONSTRAINT fk_audit_log_actor FOREIGN KEY (actor_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Журнал действий (аудит)';

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Вопросы и ответы для блока на главной
-- ---------------------------------------------------------------------
CREATE TABLE faqs (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    question   VARCHAR(255) NOT NULL,
    answer     TEXT         NOT NULL,
    sort_order INT          NOT NULL DEFAULT 0,
    is_active  TINYINT(1)   NOT NULL DEFAULT 1,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_faqs_active (is_active, sort_order)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Вопросы и ответы для блока на главной';

-- ---------------------------------------------------------------------
-- Настройки сайта (ключ → значение)
-- ---------------------------------------------------------------------
CREATE TABLE settings (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `key` VARCHAR(100) NOT NULL,
    value TEXT         NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_settings_key (`key`)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Настройки сайта (адрес, телефон и т.п.)';
-- ---------------------------------------------------------------------
-- Новогодняя акция
-- ---------------------------------------------------------------------
CREATE TABLE holiday_settings (
    id                 TINYINT UNSIGNED NOT NULL,
    is_active          TINYINT(1)       NOT NULL DEFAULT 0,
    title              VARCHAR(255)     NOT NULL DEFAULT 'Новогодняя акция',
    text               TEXT             NULL,
    min_amount         DECIMAL(10, 2)   NOT NULL DEFAULT 0.00,

    certificate_limit  INT UNSIGNED     NOT NULL DEFAULT 7,
    starts_at          DATE             NULL,
    ends_at            DATE             NULL,
    gifts_open_at      DATE             NULL,
    created_at         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Настройки новогодней акции';

INSERT INTO holiday_settings
    (id, is_active, title, text, min_amount, starts_at, ends_at)
VALUES
    (1, 0, 'Новогодняя акция', '', 0.00, NULL, NULL);

CREATE TABLE holiday_certificates (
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

CREATE TABLE holiday_participants (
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
    KEY idx_holiday_participants_user (user_id),
    KEY idx_holiday_participants_phone (phone),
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

-- ---------------------------------------------------------------------
-- Выданные экземпляры: serial внутренний, public_number для клиента и списания
-- ---------------------------------------------------------------------
CREATE TABLE holiday_gift_certificates (
    id             INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    participant_id INT UNSIGNED     NOT NULL,
    certificate_id INT UNSIGNED     NULL,
    nominal        DECIMAL(10, 2)   NOT NULL,
    serial         VARCHAR(20)      NOT NULL,
    public_number  INT UNSIGNED     NOT NULL,
    status         ENUM('reserved', 'active', 'redeemed', 'expired', 'cancelled') NOT NULL DEFAULT 'reserved',
    redeemed_at    DATETIME         NULL,
    redeemed_by    INT UNSIGNED     NULL,
    expired_at     DATETIME         NULL,
    cancelled_at   DATETIME         NULL,
    created_at     DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_holiday_gift_certificates_serial (serial),
    UNIQUE KEY uq_holiday_gift_certificates_public_number (public_number),
    KEY idx_holiday_gift_certificates_participant (participant_id),
    KEY idx_hgc_certificate (certificate_id),
    CONSTRAINT fk_hgc_participant FOREIGN KEY (participant_id) REFERENCES holiday_participants (id) ON DELETE CASCADE,
    CONSTRAINT fk_hgc_certificate FOREIGN KEY (certificate_id) REFERENCES holiday_certificates (id) ON DELETE SET NULL,
    CONSTRAINT fk_hgc_redeemed_by FOREIGN KEY (redeemed_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_holiday_gift_public_number CHECK (public_number BETWEEN 1 AND 50)
) ENGINE = InnoDB
  DEFAULT CHARACTER SET = utf8mb4
  COLLATE = utf8mb4_unicode_ci
  COMMENT = 'Зарезервированные и выданные экземпляры новогодних сертификатов';

-- ---------------------------------------------------------------------
-- Диапазоны суммы заявки → количество выдаваемых сертификатов
-- ---------------------------------------------------------------------
CREATE TABLE holiday_amount_ranges (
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