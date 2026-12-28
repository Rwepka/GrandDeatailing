<?php
/**
 * Автоматическое истечение новогодних сертификатов после конца акции.
 *
 * Все ещё активные экземпляры (status='active') переводятся в 'expired'
 * на следующий день после даты окончания акции. На новогодней акции
 * следующего года выдаются новые экземпляры с новыми номерами
 * (serial = 'NY-' + id, id автоинкрементный — повторов не будет).
 *
 * Запуск (например, по cron на REG.RU — раз в сутки):
 *   php /path/to/site/scripts/holiday_expire_certificates.php
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/src/bootstrap.php';

$settings = \App\Model\HolidaySetting::get();
$endsAt = $settings['ends_at'] ?? null;

if (empty($endsAt)) {
    echo date('Y-m-d H:i:s') . " holiday_expire_certificates: дата окончания не задана, нечего истекать\n";
    exit(0);
}

if (date('Y-m-d') <= (string) $endsAt) {
    echo date('Y-m-d H:i:s') . " holiday_expire_certificates: акция ещё идёт (до {$endsAt})\n";
    exit(0);
}

$expired = \App\Model\HolidayGiftCertificate::expireAllActive();

if ($expired > 0) {
    \App\Model\AuditLog::record('holiday.certificate.expire', 'holiday_gift_certificate', null, 'count=' . $expired);
}

echo date('Y-m-d H:i:s') . " holiday_expire_certificates: истекло {$expired}\n";
