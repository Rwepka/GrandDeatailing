<?php
/**
 * GRAND DETAILING — фронт-контроллер (единая точка входа).
 *
 * Все запросы к сайту проходят через этот файл (см. public/.htaccess).
 */
declare(strict_types=1);

// Корень проекта — на один уровень выше public/.
define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/src/bootstrap.php';

use App\Core\Router;
use App\Controller\HomeController;
use App\Controller\ServiceController;
use App\Controller\SitemapController;
use App\Controller\RobotsController;
use App\Controller\BookingController;
use App\Controller\ContactController;
use App\Controller\NewsController;
use App\Controller\ReviewController;
use App\Controller\AuthController;
use App\Controller\CabinetController;
use App\Controller\AdminController;
use App\Controller\AdminServiceController;
use App\Controller\AdminReviewController;
use App\Controller\AdminPostController;
use App\Controller\AdminMessageController;
use App\Controller\AdminMasterController;
use App\Controller\AdminClientController;
use App\Controller\AdminSettingsController;
use App\Controller\AdminAuditController;
use App\Controller\AdminFaqController;
use App\Controller\AdminHolidayController;

$router = new Router();

// --- Публичные маршруты ---
$router->get('/', [HomeController::class, 'index']);
$router->get('/services', [ServiceController::class, 'index']);
$router->get('/services/{slug}', [ServiceController::class, 'show']);
$router->get('/booking', [BookingController::class, 'show']);
$router->post('/booking', [BookingController::class, 'store']);
$router->get('/booking/success', [BookingController::class, 'success']);
$router->get('/contacts', [ContactController::class, 'index']);
$router->post('/contacts', [ContactController::class, 'store']);
$router->get('/reviews', [ReviewController::class, 'index']);
$router->get('/reviews/create', [ReviewController::class, 'create']);
$router->post('/reviews', [ReviewController::class, 'store']);
$router->get('/news', [NewsController::class, 'index']);
$router->get('/promo-rules', [HomeController::class, 'promoRules']);
$router->get('/privacy', [HomeController::class, 'privacy']);
$router->get('/sitemap.xml', [SitemapController::class, 'index']);
$router->get('/robots.txt', [RobotsController::class, 'index']);

// --- Авторизация ---
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// --- Личный кабинет (требует авторизации) ---
$router->get('/cabinet', [CabinetController::class, 'index']);
$router->get('/cabinet/cars', [CabinetController::class, 'cars']);
$router->post('/cabinet/cars', [CabinetController::class, 'storeCar']);
$router->get('/cabinet/profile', [CabinetController::class, 'profile']);
$router->get('/cabinet/security', [CabinetController::class, 'security']);
$router->post('/cabinet/security/phone', [CabinetController::class, 'updatePhone']);
$router->post('/cabinet/security/email', [CabinetController::class, 'updateEmail']);
$router->post('/cabinet/security/password', [CabinetController::class, 'updatePassword']);
$router->get('/cabinet/security/password-change', [CabinetController::class, 'forcePasswordChangeForm']);
$router->post('/cabinet/security/password-change', [CabinetController::class, 'forcePasswordChange']);
$router->get('/cabinet/gifts', [CabinetController::class, 'gifts']);
$router->post('/cabinet/gifts/{id}/open', [CabinetController::class, 'openGift']);

// --- Админ-панель (только для администратора) ---
$router->get('/admin', [AdminController::class, 'dashboard']);
$router->get('/admin/dashboard/income', [AdminController::class, 'income']);
$router->get('/admin/bookings', [AdminController::class, 'bookings']);
$router->get('/admin/bookings/create', [AdminController::class, 'createBooking']);
$router->post('/admin/bookings', [AdminController::class, 'storeBooking']);
$router->post('/admin/bookings/{id}/status', [AdminController::class, 'updateStatus']);
$router->post('/admin/bookings/{id}/create-client', [AdminController::class, 'createClient']);
$router->post('/admin/bookings/{id}/link-existing', [AdminController::class, 'confirmLink']);
$router->post('/admin/bookings/{id}/take', [AdminController::class, 'takeBooking']);
$router->post('/admin/bookings/{id}/assign', [AdminController::class, 'assignMaster']);
$router->post('/admin/bookings/{id}/delete', [AdminController::class, 'deleteBooking']);
$router->get('/admin/services', [AdminServiceController::class, 'index']);
$router->get('/admin/services/create', [AdminServiceController::class, 'create']);
$router->post('/admin/services', [AdminServiceController::class, 'store']);
$router->get('/admin/services/{id}/edit', [AdminServiceController::class, 'edit']);
$router->post('/admin/services/{id}', [AdminServiceController::class, 'update']);
$router->post('/admin/services/{id}/toggle', [AdminServiceController::class, 'toggle']);
$router->post('/admin/services/{id}/delete', [AdminServiceController::class, 'delete']);
$router->get('/admin/reviews', [AdminReviewController::class, 'index']);
$router->post('/admin/reviews/{id}/toggle', [AdminReviewController::class, 'toggle']);
$router->get('/admin/posts', [AdminPostController::class, 'index']);
$router->post('/admin/posts', [AdminPostController::class, 'store']);
$router->post('/admin/posts/{id}/toggle', [AdminPostController::class, 'toggle']);
$router->post('/admin/posts/{id}/delete', [AdminPostController::class, 'delete']);
$router->get('/admin/messages', [AdminMessageController::class, 'index']);
$router->post('/admin/messages/{id}/read', [AdminMessageController::class, 'markRead']);
$router->get('/admin/masters', [AdminMasterController::class, 'index']);
$router->get('/admin/masters/create', [AdminMasterController::class, 'create']);
$router->post('/admin/masters', [AdminMasterController::class, 'store']);
$router->get('/admin/masters/{id}/edit', [AdminMasterController::class, 'edit']);
$router->post('/admin/masters/{id}/update', [AdminMasterController::class, 'update']);
$router->get('/admin/clients', [AdminClientController::class, 'index']);
$router->post('/admin/clients/{id}/delete', [AdminClientController::class, 'delete']);
$router->post('/admin/clients/{id}/verify', [AdminClientController::class, 'verify']);
$router->post('/admin/clients/{id}/reset-password', [AdminClientController::class, 'resetPassword']);
$router->get('/admin/settings', [AdminSettingsController::class, 'index']);
$router->post('/admin/settings', [AdminSettingsController::class, 'store']);
$router->get('/admin/faqs', [AdminFaqController::class, 'index']);
$router->post('/admin/holiday/settings', [AdminHolidayController::class, 'saveSettings']);
$router->post('/admin/holiday/participants/{id}/confirm', [AdminHolidayController::class, 'confirmParticipant']);
$router->post('/admin/holiday/certificates', [AdminHolidayController::class, 'addCertificate']);
$router->post('/admin/holiday/certificates/{id}/delete', [AdminHolidayController::class, 'deleteCertificate']);
$router->post('/admin/holiday/ranges', [AdminHolidayController::class, 'addRange']);
$router->post('/admin/holiday/ranges/{id}/delete', [AdminHolidayController::class, 'deleteRange']);
$router->post('/admin/holiday/certificates/redeem', [AdminHolidayController::class, 'redeemCertificate']);
$router->get('/admin/holiday', [AdminHolidayController::class, 'index']);
$router->get('/admin/faqs/create', [AdminFaqController::class, 'create']);
$router->post('/admin/faqs', [AdminFaqController::class, 'store']);
$router->get('/admin/faqs/{id}/edit', [AdminFaqController::class, 'edit']);
$router->post('/admin/faqs/{id}', [AdminFaqController::class, 'update']);
$router->post('/admin/faqs/{id}/toggle', [AdminFaqController::class, 'toggle']);
$router->post('/admin/faqs/{id}/delete', [AdminFaqController::class, 'delete']);
$router->get('/admin/audit', [AdminAuditController::class, 'index']);

// По мере разработки добавляются:
//   $router->get('/login', [AuthController::class, 'showLogin']);
//   $router->post('/login', [AuthController::class, 'login']);
//   $router->post('/logout', [AuthController::class, 'logout']);
//   $router->get('/cabinet', [CabinetController::class, 'index']);
//   $router->get('/admin', [AdminController::class, 'index']);

$router->dispatch(
    $_SERVER['REQUEST_METHOD'],
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/'
);
