# GRAND DETAILING — сайт детейлинг-студии

Веб-сайт студии премиум-детейлинга «GRAND DETAILING»: каталог услуг, портфолио, запись онлайн. Построен на лёгком самописном MVC без сторонних фреймворков и без сборщиков фронтенда.

**Стек:** PHP 8.3 · MySQL 8.0 · PDO · Apache (mod_rewrite) · HTML/CSS/JS (vanilla).

**Архитектура:** единая точка входа `public/index.php` (фронт-контроллер) → `src/Core/Router` → контроллер (`src/Controller`) → модель (`src/Model`) → представление (`views`).

**Документация:** [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) — архитектура и стандарты; [docs/TZ-NEWYEAR-PROMO.md](docs/TZ-NEWYEAR-PROMO.md) — ТЗ новогодней акции; [docs/QA-REPORT.md](docs/QA-REPORT.md) — проверки; [docs/SEO-DEPLOY.md](docs/SEO-DEPLOY.md) — выкладка и индексация; [docs/VUE-ADOPTION.md](docs/VUE-ADOPTION.md) — выводы и рекомендация по возможному внедрению Vue.

---

## 1. Требования

| Компонент | Версия |
|-----------|--------|
| PHP       | 8.3 или выше |
| MySQL     | 8.0 или выше |
| Веб-сервер| Apache с mod_rewrite **или** встроенный сервер PHP |
| Расширения PHP | `pdo_mysql` |

---

## 2. Развёртывание локально

### Вариант А — OpenServer / XAMPP

1. Скопируйте папку `site/` в веб-каталог локального сервера
   (например, `C:\OSPanel\domains\grand-detail\` или `C:\xampp\htdocs\grand-detail\`).
2. В панели управления укажите **корень домена = `public/`**
   (домен должен указывать на папку `public`, а не на корень `site/`).
3. Создайте базу данных и импортируйте схему (см. раздел «Создание и импорт базы данных»).
4. Отредактируйте `config/config.php` — укажите данные доступа к БД.
5. Откройте сайт по адресу домена, например `http://grand-detail`.

### Вариант Б — встроенный сервер PHP

Из папки `site/` выполните:

```bash
php -S localhost:8000 -t public router.php
```

Затем откройте <http://localhost:8000>.

> Удобнее использовать готовые скрипты запуска: `./start.sh` (Linux/macOS) или `start.bat` (Windows). Порт можно переопределить: `PORT=8080 ./start.sh`.

> Скрипт `router.php` нужен, чтобы «чистые» URL (например `/services`) попадали во фронт-контроллер `index.php`: он отдаёт существующие статические файлы (css/js/img) напрямую, а остальное перенаправляет в `index.php`. На Apache ту же роль выполняет `.htaccess`.

---

## 3. Развёртывание на shared-хостинге (REG.RU)

1. По FTP загрузите **содержимое папки `site/`** в корневую директорию хостинга
   (обычно `public_html/` или `www/`).
2. В панели хостинга укажите **корень сайта = `public/`**
   (в REG.RU это настройка «Корневая директория сайта» → `domains/ваш-домен/public`).
3. В разделе «Базы данных MySQL» создайте базу данных и пользователя, запомните имя БД, логин и пароль.
4. Через **phpMyAdmin** (ссылка есть в панели хостинга) импортируйте `database/schema.sql` и при необходимости `database/seed.sql` (вкладка «Импорт»).
5. Заполните `config/config.php` данными, выданными хостингом (см. раздел «Настройка config.php»).
6. Проверьте сайт по домену.

---

## 4. Создание и импорт базы данных

### Через консоль (mysql CLI)

```bash
# 1. Создать базу (schema.sql содержит только таблицы, CREATE DATABASE в нём нет)
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS grand_detailing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2. Импортировать схему
mysql -u root -p grand_detailing < database/schema.sql

# 3. Импортировать тестовые данные (опционально)
mysql -u root -p grand_detailing < database/seed.sql
```

Команды выполняются из папки `site/`.

### Через phpMyAdmin

1. Откройте phpMyAdmin и создайте БД `grand_detailing` (кодировка `utf8mb4_unicode_ci`).
2. Выберите БД → вкладка **«Импорт»** → выберите файл `database/schema.sql` → «Вперёд».
3. Повторите для `database/seed.sql`, если нужны демо-данные.

### Миграции для уже развёрнутой базы

Свежая установка (`schema.sql`) уже содержит всё. Для существующей базы примените по порядку:

```bash
mysql -u <user> -p <db> < database/migrations/002_must_change_password.sql
mysql -u <user> -p <db> < database/migrations/003_verified_at.sql
mysql -u <user> -p <db> < database/migrations/004_login_attempts.sql
mysql -u <user> -p <db> < database/migrations/005_audit_log.sql
mysql -u <user> -p <db> < database/migrations/006_booking_master.sql
mysql -u <user> -p <db> < database/migrations/007_service_content.sql
mysql -u <user> -p <db> < database/migrations/008_faqs.sql
mysql -u <user> -p <db> < database/migrations/009_holiday_promo.sql
mysql -u <user> -p <db> < database/migrations/010_holiday_gift_open_at.sql
mysql -u <user> -p <db> < database/migrations/011_holiday_certificate_instances.sql
mysql -u <user> -p <db> < database/migrations/012_holiday_certificate_expire.sql
mysql -u <user> -p <db> < database/migrations/013_service_pricing_type.sql
mysql -u <user> -p <db> < database/migrations/014_holiday_certificate_reservations.sql
mysql -u <user> -p <db> < database/migrations/015_holiday_repeat_bookings.sql
mysql -u <user> -p <db> < database/migrations/016_holiday_certificate_pool_limit.sql
mysql -u <user> -p <db> < database/migrations/017_holiday_public_numbers.sql
```

Все миграции идемпотентны (повторный запуск безопасен).

### Фоновая очистка неподтверждённых клиентов

Раз в сутки через cron (REG.RU):

```bash
php /path/to/site/scripts/cleanup_unverified_clients.php
```

Удаляет клиентов без `verified_at` старше 30 дней; связанные заявки анонимизируются, отзывы удаляются.

```bash
php /path/to/site/scripts/holiday_expire_certificates.php
```

Переводит активные и зарезервированные новогодние сертификаты в статус «истёк» на следующий день после даты окончания акции. Временные пароли, создаваемые администратором при регистрации, верификации и сбросе, состоят из 5 цифр; после входа клиент обязан задать собственный пароль.

Каждая подходящая заявка создаёт отдельное участие акции. Диапазоны сумм определяют число конвертов по заявке, а `certificate_limit` — максимум неаннулированных сертификатов клиента за всю акцию. Общий лимит равен суммарному остатку номиналов; при его исчерпании участие не создаётся, а экран записи сообщает «Все подарки уже выданы.». Ранее подтверждённые участия без номеров резервируются при открытии админской вкладки «Зарегистрированные» или кабинета клиента.

---

## 5. Настройка `config/config.php`

Файл `config/config.php` возвращает массив с настройками приложения и БД. Заполните блок `db`:

> Если файла `config/config.php` нет (свежий клон репозитория — он в `.gitignore`), скопируйте шаблон: `cp config/config.example.php config/config.php`, затем заполните реальные значения.

```php
'db' => [
    'host'    => 'localhost',        // на shared-хостинге обычно "localhost" или адрес, выданный хостером
    'name'    => 'grand_detailing',  // имя базы данных
    'user'    => 'root',             // пользователь MySQL
    'pass'    => 'секретный_пароль', // пароль MySQL
    'charset' => 'utf8mb4',
],
```

Также проверьте блок `app`:

```php
'app' => [
    'name'  => 'GRAND DETAILING',
    'url'   => 'http://localhost', // на проде — https://ваш-домен.ru (без слэша на конце)
    'debug' => true,               // на проде поставьте false
],
```

Значения читаются хелпером `config('db.host')`, `config('app.url')` и т.д.

### Production-конфигурация и релиз

На сервере используйте шаблон `config/config.production.example.php` (debug выключен, HTTPS включён):

```bash
cp config/config.production.example.php config/config.php
```

Проверка готовности и сборка архива:

```bash
php scripts/preflight.php --local       # локально
php scripts/preflight.php               # на сервере после config.php
php scripts/build-release.php /path/to/release
```

Полный чек-лист — [docs/RELEASE-CHECKLIST.md](docs/RELEASE-CHECKLIST.md), SEO и индексация — [docs/SEO-DEPLOY.md](docs/SEO-DEPLOY.md).

---

## 6. Структура проекта

```
site/
├── public/                 # ВЕБ-КОРЕНЬ — домен должен указывать сюда
│   ├── index.php           # фронт-контроллер (единая точка входа) + маршруты
│   ├── .htaccess           # rewrite + заголовки безопасности/кэш/сжатие
│   └── assets/             # css/ js/ img/ (hero-* — WebP/JPG варианты) + uploads/
├── src/                    # PHP-код приложения (ВНЕ веб-корня)
│   ├── bootstrap.php       # сессии, автозагрузчик, debug
│   ├── helpers.php         # config(), e(), url(), asset(), nav_attrs(), field_aria(), is_https()
│   ├── Core/
│   │   ├── Router.php      # маршрутизация (get/post, параметры {id})
│   │   ├── Database.php    # PDO-соединение (singleton)
│   │   └── View.php        # рендер: layout/header + view + layout/footer
│   ├── Controller/         # публичные, Auth, Cabinet, Admin* (вкл. AdminAuditController, RobotsController)
│   └── Model/              # User, Booking, Service, ServicePrice, LoginAttempt, AuditLog, Setting, …
├── views/                  # layout, admin, cabinet, публичные страницы
├── config/                 # config.php (не коммитится) + config.example.php + production-шаблон
├── database/               # schema.sql, seed.sql, migrations/001–016
├── scripts/                # preflight.php, build-release.php, IndexNow, cleanup cron
├── storage/                # sessions/, uploads/ (вне веб-корня)
├── router.php              # router для встроенного сервера PHP (php -S)
└── .htaccess               # защитный: закрывает src/config/views/database/storage
```

`/robots.txt` и `/sitemap.xml` генерируются динамически (`RobotsController`, `SitemapController`) из `config('app.url')`.

**Ключевое правило:** браузер должен видеть только содержимое `public/`. Весь PHP-код, конфигурация, шаблоны и загрузки лежат вне веб-корня и закрыты защитным `.htaccess`.

---

## 7. Как добавить новую страницу

Допустим, нужна страница со списком услуг по адресу `/services`.

### Шаг 1. Добавить маршрут в `public/index.php`

```php
use App\Controller\ServiceController;

// ...
$router->get('/services', [ServiceController::class, 'index']);
```

Для маршрута с параметром:

```php
$router->get('/services/{slug}', [ServiceController::class, 'show']);
```

### Шаг 2. Создать контроллер `src/Controller/ServiceController.php`

```php
<?php
declare(strict_types=1);

namespace App\Controller;

use App\Core\View;
use App\Model\Service;

class ServiceController
{
    public function index(): void
    {
        $services = Service::all();

        View::render('services', [
            'title'    => 'Услуги — GRAND DETAILING',
            'services' => $services,
        ]);
    }
}
```

### Шаг 3. Создать представление `views/services.php`

```php
<section class="section">
    <div class="container">
        <h1>Наши услуги</h1>
        <?php foreach ($services as $service): ?>
            <h3><?= e($service['title']) ?></h3>
        <?php endforeach; ?>
    </div>
</section>
```

`View::render()` автоматически оборачивает представление в общий `layout/header.php` и `layout/footer.php`, а переменные из массива `$data` становятся доступны в шаблоне по имени.

---

## 8. Заметки по безопасности

- **Конфигурация вне веб-корня.** `config/config.php` лежит выше `public/`, поэтому недоступен из браузера. Никогда не кладите файлы с паролями в `public/`.
- **Защита от SQL-инъекций.** Все запросы с пользовательским вводом выполняются через **PDO prepared statements** (`prepare()` + `execute([$value])`), см. `src/Model/Model.php`. Не конкатенируйте значения в SQL-строку. Режим `PDO::ATTR_EMULATE_PREPARES => false` гарантирует настоящие prepared statements на стороне MySQL.
- **Защита от XSS.** Любой вывод данных в HTML оборачивается в хелпер `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`), например `<?= e($service['title']) ?>`.
- **Защитный `.htaccess`.** Корневой `.htaccess` закрывает прямые обращения к `src/`, `config/`, `views/`, `database/`, `storage/` и запрещает листинг каталогов. Правильный корень сайта — всегда `public/`.
- **Скрытые файлы.** `public/.htaccess` блокирует доступ к файлам, начинающимся с точки (`.env`, `.git` и т.п.).
