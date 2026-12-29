<?php
/**
 * Глобальные функции-помощники.
 */
declare(strict_types=1);

/**
 * Чтение значения из конфигурации по точечному ключу: config('db.host').
 */
function config(string $key, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $config = require BASE_PATH . '/config/config.php';
    }
    $value = $config;
    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

/**
 * Запрос идёт по HTTPS (с учётом reverse-proxy и app.force_https).
 */
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    return (bool) config('app.force_https', false);
}

/**
 * Экранирование строки для вывода в HTML (защита от XSS).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Форматирование цены: «от 8 000 ₽» или «цена по запросу».
 */
function price(?float $value, string $prefix = 'от '): string
{
    return $value === null
        ? 'цена по запросу'
        : $prefix . number_format($value, 0, ',', ' ') . ' ₽';
}

/**
 * URL внутри сайта (относительно корня): url('/booking') → «/booking».
 * Относительные ссылки корректно работают на любом хосте и порту.
 */
function url(string $path = ''): string
{
    return '/' . ltrim($path, '/');
}

/**
 * Перенаправление (POST/Redirect/Get) с завершением скрипта.
 */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * URL до статического ресурса: asset('css/style.css').
 */
function asset(string $path): string
{
    $clean = 'assets/' . ltrim($path, '/');
    $result = url($clean);

    // Версия по mtime — позволяет кэшировать статику надолго и сбрасывать кэш при изменении файла.
    $full = BASE_PATH . '/public/' . $clean;
    if (is_file($full)) {
        $result .= '?v=' . filemtime($full);
    }

    return $result;
}

/**
 * Атрибуты активного пункта навигации: class="active" + aria-current="page".
 */
function nav_attrs(bool $isActive): string
{
    return $isActive ? ' class="active" aria-current="page"' : '';
}

/**
 * Атрибуты поля с ошибкой: aria-invalid + aria-describedby.
 */
function field_aria(array $errors, string $field, string $errorId): string
{
    if (!isset($errors[$field])) {
        return '';
    }
    return ' aria-invalid="true" aria-describedby="' . e($errorId) . '"';
}

/**
 * Текст ошибки конкретного поля (или null).
 */
function field_error(array $errors, string $field): ?string
{
    return isset($errors[$field]) ? (string) $errors[$field] : null;
}

/**
 * CSRF-токен текущей сессии (создаётся при первом обращении).
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Скрытое поле формы с CSRF-токеном.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Проверка CSRF-токена (защита от подделки POST-запросов).
 */
function csrf_verify(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Текущий авторизованный пользователь (или null).
 * @return array<string, mixed>|null
 */
function auth(): ?array
{
    $userId = $_SESSION['user_id'] ?? null;
    if ($userId === null) {
        return null;
    }
    $user = \App\Model\User::find((int) $userId);
    return $user ?: null;
}

/**
 * Авторизован ли пользователь.
 */
function isAuth(): bool
{
    return auth() !== null;
}

/**
 * Вход: сохраняем id пользователя в сессии (с регенерацией id сессии).
 */
function login(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

/**
 * Выход из учётной записи.
 */
function logout(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Защита маршрута: если пользователь не авторизован — перенаправляем на /login.
 */
function requireAuth(): void
{
    $user = auth();
    if ($user === null) {
        redirect('/login');
    }

    // Принудительная смена пароля при первом входе: не пускаем дальше формы смены.
    if (!empty($user['must_change_password'])) {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if ($path !== '/cabinet/security/password-change') {
            redirect('/cabinet/security/password-change');
        }
    }
}

/**
 * Является ли текущий пользователь администратором (role_id = 2).
 */
function isAdmin(): bool
{
    $user = auth();
    return $user !== null && (int) ($user['role_id'] ?? 0) === 2;
}

/**
 * Защита маршрута админ-панели: требует авторизации и роли администратора.
 */
function requireAdmin(): void
{
    requireAuth();
    if (!isAdmin()) {
        redirect('/cabinet');
    }
}

/**
 * Является ли текущий пользователь мастером (role_id = 3).
 */
function isMaster(): bool
{
    $user = auth();
    return $user !== null && (int) ($user['role_id'] ?? 0) === 3;
}

/**
 * Защита маршрута для персонала (администратор или мастер).
 */
function requireStaff(): void
{
    requireAuth();
    if (!isAdmin() && !isMaster()) {
        redirect('/cabinet');
    }
}

/**
 * «Запомнить меня»: генерируем токен, храним в БД только его sha256-хэш,
 * сам токен отдаём пользователю в cookie.
 */
function rememberUser(int $userId): void
{
    $token = bin2hex(random_bytes(32));
    \App\Model\RememberToken::create(
        $userId,
        hash('sha256', $token),
        date('Y-m-d H:i:s', time() + 2592000)
    );
    setcookie('remember_me', $token, [
        'expires' => time() + 2592000,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Strict',
        'secure' => is_https(),
    ]);
}

/**
 * Отмена «запомнить меня»: удаляем токен из БД и очищаем cookie.
 */
function forgetRememberUser(): void
{
    $token = $_COOKIE['remember_me'] ?? '';
    if (is_string($token) && $token !== '') {
        \App\Model\RememberToken::deleteByHash(hash('sha256', $token));
    }
    setcookie('remember_me', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Strict',
        'secure' => is_https(),
    ]);
}

/**
 * Автоматический вход по cookie «запомнить меня».
 */
function autoLoginFromRemember(): void
{
    if (isAuth()) {
        return;
    }

    $token = $_COOKIE['remember_me'] ?? '';
    if (!is_string($token) || $token === '') {
        return;
    }

    $userId = \App\Model\RememberToken::findUserIdByHash(hash('sha256', $token));
    if ($userId !== null) {
        login((int) $userId);
    }
}

/**
 * Нормализация номера телефона: сохраняем ведущий «+», убираем всё нецифровое.
 */
function normalize_phone(string $phone): string
{
    $phone = trim($phone);
    $leadingPlus = '';
    if (str_starts_with($phone, '+')) {
        $leadingPlus = '+';
        $phone = substr($phone, 1);
    }
    return $leadingPlus . (string) preg_replace('/\D+/', '', $phone);
}

/**
 * Многострочный текст → массив непустых строк (для списков «что входит», «этапы»).
 *
 * @return array<int, string>
 */
function text_lines(?string $text): array
{
    if ($text === null || trim($text) === '') {
        return [];
    }

    $lines = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
    $result = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line !== '') {
            $result[] = $line;
        }
    }
    return $result;
}

/**
 * Классы автомобилей (для квиза записи и калькулятора).
 *
 * @return array<int, string>
 */
function car_classes(): array
{
    return [
        'Седан',
        'Кроссовер / SUV',
        'Минивэн',
        'Купе / Спорт',
        'Универсал',
        'Хэтчбек',
    ];
}

/**
 * Файл иконки класса автомобиля.
 */
function car_class_icon(string $carClass): string
{
    return [
        'Седан' => 'car-sedan.png',
        'Кроссовер / SUV' => 'car-crossover.png',
        'Минивэн' => 'car-minivan.png',
        'Купе / Спорт' => 'car-coupe.png',
        'Универсал' => 'car-wagon.png',
        'Хэтчбек' => 'car-hatchback.png',
    ][$carClass] ?? 'car-sedan.png';
}

/**
 * Получить значение настройки сайта (с fallback по умолчанию).
 */
function setting(string $key, ?string $default = null): ?string
{
    return \App\Model\Setting::get($key, $default);
}

/**
 * Установить одноразовое сообщение (flash) для показа после редиректа.
 */
function setFlash(string $message): void
{
    $_SESSION['flash'] = $message;
}

/**
 * Получить и удалить одноразовое сообщение.
 */
function flash(): ?string
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

/**
 * Допустимые значения «записей на странице» для админ-списков.
 *
 * @return array<int, int>
 */
function admin_per_page_options(): array
{
    return [10, 25, 50, 100, 200];
}

/**
 * Выбранное администратором количество записей на странице (по умолчанию 10).
 */
function admin_per_page(): int
{
    $raw = $_GET['per_page'] ?? null;
    if (!is_scalar($raw)) {
        return 10;
    }
    $value = (int) $raw;
    return in_array($value, admin_per_page_options(), true) ? $value : 10;
}

/**
 * Номер текущей страницы из query-строки (не меньше 1).
 */
function admin_page_number(): int
{
    $raw = $_GET['page'] ?? null;
    if (!is_scalar($raw)) {
        return 1;
    }
    $page = (int) $raw;
    return $page > 0 ? $page : 1;
}

/**
 * Рассчитать параметры пагинации по общему количеству записей.
 *
 * @return array{total:int,page:int,per_page:int,pages:int,offset:int,from:int,to:int}
 */
function admin_pagination_state(int $total): array
{
    $perPage = admin_per_page();
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(admin_page_number(), $pages);
    $offset = ($page - 1) * $perPage;

    return [
        'total' => $total,
        'page' => $page,
        'per_page' => $perPage,
        'pages' => $pages,
        'offset' => $offset,
        'from' => $total > 0 ? $offset + 1 : 0,
        'to' => $total > 0 ? min($offset + $perPage, $total) : 0,
    ];
}

/**
 * Разрезать массив на текущую страницу.
 *
 * @param array<int, mixed> $items
 * @return array{items:array<int, mixed>,total:int,page:int,per_page:int,pages:int,offset:int,from:int,to:int}
 */
function admin_paginate(array $items): array
{
    $pagination = admin_pagination_state(count($items));
    $pagination['items'] = array_slice($items, $pagination['offset'], $pagination['per_page']);
    return $pagination;
}

/**
 * HTML-блок пагинации для админ-списков.
 *
 * @param array{total?:int,page?:int,per_page?:int,pages?:int,from?:int,to?:int} $pagination
 */
function admin_render_pagination(array $pagination): string
{
    $total = (int) ($pagination['total'] ?? 0);
    if ($total <= 0) {
        return '';
    }

    $page = max(1, (int) ($pagination['page'] ?? 1));
    $pages = max(1, (int) ($pagination['pages'] ?? 1));
    $perPage = (int) ($pagination['per_page'] ?? 10);
    $from = (int) ($pagination['from'] ?? 0);
    $to = (int) ($pagination['to'] ?? 0);

    $linkFor = static function (int $target) use ($perPage): string {
        $query = $_GET;
        unset($query['page']);
        $query['per_page'] = $perPage;
        $query['page'] = $target;
        return '?' . http_build_query($query);
    };

    $html = '<nav class="admin-pagination" aria-label="Пагинация">';
    $html .= '<div class="admin-pagination__info">Показано ' . $from . '–' . $to . ' из ' . $total . '</div>';
    $html .= '<div class="admin-pagination__pages">';

    if ($page > 1) {
        $html .= '<a class="admin-page-btn" href="' . e($linkFor($page - 1)) . '" aria-label="Предыдущая страница">←</a>';
    } else {
        $html .= '<span class="admin-page-btn is-disabled" aria-hidden="true">←</span>';
    }

    $window = 2;
    $start = max(1, $page - $window);
    $end = min($pages, $page + $window);
    $numbers = [];
    if ($start > 1) {
        $numbers[] = 1;
        if ($start > 2) {
            $numbers[] = null;
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $numbers[] = $i;
    }
    if ($end < $pages) {
        if ($end < $pages - 1) {
            $numbers[] = null;
        }
        $numbers[] = $pages;
    }

    foreach ($numbers as $number) {
        if ($number === null) {
            $html .= '<span class="admin-page-btn is-ellipsis" aria-hidden="true">…</span>';
        } elseif ($number === $page) {
            $html .= '<span class="admin-page-btn" aria-current="page">' . $number . '</span>';
        } else {
            $html .= '<a class="admin-page-btn" href="' . e($linkFor($number)) . '">' . $number . '</a>';
        }
    }

    if ($page < $pages) {
        $html .= '<a class="admin-page-btn" href="' . e($linkFor($page + 1)) . '" aria-label="Следующая страница">→</a>';
    } else {
        $html .= '<span class="admin-page-btn is-disabled" aria-hidden="true">→</span>';
    }
    $html .= '</div>';

    $hidden = '';
    foreach ($_GET as $key => $value) {
        if ($key === 'page' || $key === 'per_page' || !is_scalar($value)) {
            continue;
        }
        $hidden .= '<input type="hidden" name="' . e((string) $key) . '" value="' . e((string) $value) . '">';
    }

    $html .= '<form class="admin-pagination__size" method="get">';
    $html .= $hidden . '<input type="hidden" name="page" value="1">';
    $html .= '<label>На странице <select name="per_page" onchange="this.form.submit()">';
    foreach (admin_per_page_options() as $option) {
        $html .= '<option value="' . $option . '"' . ($option === $perPage ? ' selected' : '') . '>' . $option . '</option>';
    }
    $html .= '</select></label>';
    $html .= '<noscript><button type="submit" class="btn btn-outline btn-sm">Применить</button></noscript>';
    $html .= '</form>';
    $html .= '</nav>';

    return $html;
}
