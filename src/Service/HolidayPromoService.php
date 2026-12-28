<?php
declare(strict_types=1);

namespace App\Service;

use App\Core\Database;
use App\Model\AuditLog;
use App\Model\Booking;
use App\Model\HolidayAmountRange;
use App\Model\HolidayCertificate;
use App\Model\HolidayGiftCertificate;
use App\Model\HolidayParticipant;
use App\Model\HolidaySetting;
use App\Model\User;

/**
 * Бизнес-логика новогодней акции.
 */
class HolidayPromoService
{
    private static ?int $clientRoleId = null;

    /**
     * @return array<string, mixed>
     */
    public static function settings(): array
    {
        return HolidaySetting::get();
    }

    public static function isWithinPeriod(?array $settings = null): bool
    {
        $settings = $settings ?? self::settings();
        $start = $settings['starts_at'] ?? null;
        $end = $settings['ends_at'] ?? null;
        if (empty($start) || empty($end)) {
            return false;
        }

        $today = date('Y-m-d');
        return $start <= $today && $today <= $end;
    }

    public static function isActiveNow(): bool
    {
        $settings = self::settings();
        return (int) ($settings['is_active'] ?? 0) === 1 && self::isWithinPeriod($settings);
    }

    /**
     * Наступила ли дата открытия подарочных конвертов.
     * Если дата не задана, дополнительного ограничения нет.
     */
    public static function isGiftOpeningDateReached(?array $settings = null): bool
    {
        $settings = $settings ?? self::settings();
        $openDate = $settings['gifts_open_at'] ?? null;
        if (empty($openDate)) {
            return true;
        }
        return date('Y-m-d') >= (string) $openDate;
    }

    public static function giftOpeningDateLabel(?array $settings = null): ?string
    {
        $settings = $settings ?? self::settings();
        $openDate = $settings['gifts_open_at'] ?? null;
        return empty($openDate) ? null : date('d.m.Y', strtotime((string) $openDate));
    }

    public static function remainingCertificates(): int
    {
        return HolidayCertificate::remainingTotal();
    }

    /**
     * Данные для публичного блока на главной. Учитывает cookie показа.
     *
     * @return array<string, mixed>|null
     */
    public static function publicBlockData(): ?array
    {
        if (!self::isActiveNow() || self::remainingCertificates() <= 0) {
            return null;
        }

        $user = auth();
        if ($user !== null && HolidayParticipant::findByUser((int) $user['id']) !== null) {
            return null;
        }

        $settings = self::settings();
        return [
            'title' => (string) ($settings['title'] ?? 'Новогодняя акция'),
            'text' => (string) ($settings['text'] ?? ''),
            'min_amount' => (float) ($settings['min_amount'] ?? 0),
            'starts_at' => $settings['starts_at'] ?? null,
            'ends_at' => $settings['ends_at'] ?? null,
        ];
    }

    /**
     * Создать участие после заявки.
     *
     * @return string|null 'new' | 'existing' | null
     */
    public static function maybeEnroll(int $bookingId): ?string
    {
        if (!self::isActiveNow() || self::remainingCertificates() <= 0) {
            return null;
        }

        $booking = Booking::find($bookingId);
        if ($booking === null) {
            return null;
        }

        $phone = normalize_phone((string) ($booking['client_phone'] ?? ''));
        if ($phone === '') {
            return null;
        }

        if (HolidayParticipant::findByBooking($bookingId) !== null) {
            return 'existing';
        }
        if (!empty($booking['user_id']) && HolidayParticipant::findByUser((int) $booking['user_id']) !== null) {
            return 'existing';
        }
        $byPhone = HolidayParticipant::findByPhone($phone);
        if ($byPhone !== null) {
            if (empty($byPhone['user_id']) && !empty($booking['user_id'])) {
                self::linkParticipantToUser((int) $byPhone['id'], (int) $booking['user_id']);
            }
            return 'existing';
        }

        $userId = null;
        if (!empty($booking['user_id'])) {
            $bookingUser = User::find((int) $booking['user_id']);
            if ($bookingUser !== null && (int) ($bookingUser['role_id'] ?? 0) === self::clientRoleId()) {
                $userId = (int) $booking['user_id'];
            }
        }
        if ($userId === null) {
            $phoneUser = User::findByPhone($phone);
            if ($phoneUser !== null && (int) ($phoneUser['role_id'] ?? 0) === self::clientRoleId()) {
                $userId = (int) $phoneUser['id'];
                if (HolidayParticipant::findByUser($userId) !== null) {
                    return 'existing';
                }
            }
        }

        $stmt = Database::connection()->prepare('SELECT COALESCE(SUM(price), 0) FROM booking_items WHERE booking_id = ?');
        $stmt->execute([$bookingId]);
        $amount = (float) $stmt->fetchColumn();
        if ($amount <= 0 && $booking['agreed_cost'] !== null) {
            $amount = (float) $booking['agreed_cost'];
        }

        $settings = self::settings();
        if ($amount < (float) ($settings['min_amount'] ?? 0)) {
            return null;
        }

        $status = (string) ($booking['status'] ?? '') === 'done' ? 'service_done' : 'pending';
        $serviceDoneAt = $status === 'service_done' ? date('Y-m-d H:i:s') : null;

        try {
            $id = HolidayParticipant::create([
                'booking_id' => $bookingId,
                'user_id' => $userId,
                'client_name' => (string) ($booking['client_name'] ?? ''),
                'phone' => $phone,
                'amount' => $amount,
                'status' => $status,
                'service_done_at' => $serviceDoneAt,
            ]);
        } catch (\PDOException $e) {
            // Уникальные ключи защищают от гонки двух одинаковых заявок.
            if ((string) $e->getCode() === '23000') {
                return 'existing';
            }
            throw $e;
        }

        AuditLog::record('holiday.participant.create', 'holiday_participant', $id, 'booking=' . $bookingId);
        return 'new';
    }

    public static function linkParticipantToUser(int $participantId, int $userId): void
    {
        HolidayParticipant::linkUser($participantId, $userId);
        $participant = HolidayParticipant::find($participantId);
        if ($participant !== null && !empty($participant['booking_id'])) {
            Booking::linkUser((int) $participant['booking_id'], $userId);
        }
    }

    /**
     * Связать гостевые участия с аккаунтом по телефону.
     */
    public static function linkByPhone(int $userId, string $phone): void
    {
        $user = User::find($userId);
        if ($user === null || (int) ($user['role_id'] ?? 0) !== self::clientRoleId()) {
            return;
        }

        $phone = normalize_phone($phone);
        if ($phone === '') {
            return;
        }

        $participant = HolidayParticipant::findByPhone($phone);
        if ($participant === null || !empty($participant['user_id'])) {
            return;
        }
        if (HolidayParticipant::findByUser($userId) !== null) {
            return;
        }

        try {
            self::linkParticipantToUser((int) $participant['id'], $userId);
            AuditLog::record('holiday.participant.link', 'holiday_participant', (int) $participant['id'], 'user=' . $userId);
            if (!empty($user['verified_at'])) {
                self::syncByUser($userId);
            }
        } catch (\PDOException $e) {
            // Уникальный user_id уже занят другим участием — оставляем как есть.
        }
    }

    /**
     * Проверить и при необходимости обновить статус участия после смены статуса заявки.
     */
    public static function syncByBooking(int $bookingId): void
    {
        $participant = HolidayParticipant::findByBooking($bookingId);
        if ($participant === null) {
            return;
        }
        $booking = Booking::find($bookingId);
        if ($booking === null) {
            return;
        }

        $status = (string) ($booking['status'] ?? '');
        if ($status === 'done' && ($participant['status'] ?? '') === 'pending') {
            HolidayParticipant::markServiceDone((int) $participant['id']);
        }
        if ($status === 'cancelled' && ($participant['status'] ?? '') !== 'gift_received') {
            HolidayParticipant::markCancelled((int) $participant['id']);
        } elseif ($status !== 'cancelled' && !empty($participant['cancelled_at'])) {
            HolidayParticipant::clearCancelled((int) $participant['id']);
        }
    }

    public static function syncByUser(int $userId): void
    {
        $participant = HolidayParticipant::findByUser($userId);
        if ($participant !== null && !empty($participant['booking_id'])) {
            self::syncByBooking((int) $participant['booking_id']);
        }
    }

    /**
     * Подтвердить участника: создать клиента (если нужно) и установить verified_at.
     *
     * @return array{ok: bool, error?: string, created?: bool, password?: string|null, phone?: string}
     */
    public static function confirmParticipant(int $participantId): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $lock = $pdo->query('SELECT id FROM holiday_settings WHERE id = 1 FOR UPDATE');
            if ($lock === false) {
                throw new \RuntimeException('Настройки акции не найдены.');
            }

            $stmt = $pdo->prepare(
                'SELECT hp.*, u.verified_at AS user_verified_at, u.role_id AS user_role_id
                 FROM holiday_participants hp
                 LEFT JOIN users u ON u.id = hp.user_id
                 WHERE hp.id = ?
                 FOR UPDATE'
            );
            $stmt->execute([$participantId]);
            $participant = $stmt->fetch();
            if ($participant === false) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Участник не найден.'];
            }
            if (!empty($participant['cancelled_at'])) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Участие отменено.'];
            }

            // Уже подтверждённый участник — идемпотентный успех.
            if (!empty($participant['user_id']) && !empty($participant['user_verified_at'])) {
                $pdo->commit();
                return ['ok' => true, 'created' => false, 'password' => null, 'phone' => (string) $participant['phone']];
            }

            if (!self::isActiveNow()) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Подтверждение доступно только в период активной акции.'];
            }

            $limit = (int) (self::settings()['participant_limit'] ?? 0);
            if (HolidayParticipant::countConfirmed() >= $limit) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Лимит подтверждённых участников достигнут. Увеличьте лимит.'];
            }

            $user = null;
            if (!empty($participant['user_id'])) {
                $user = User::find((int) $participant['user_id']);
                if ($user === null) {
                    $pdo->rollBack();
                    return ['ok' => false, 'error' => 'Связанный аккаунт не найден.'];
                }
            } else {
                $user = User::findByPhone((string) $participant['phone']);
            }

            $password = null;
            $created = false;

            if ($user !== null) {
                if ((int) ($user['role_id'] ?? 0) !== self::clientRoleId()) {
                    $pdo->rollBack();
                    return ['ok' => false, 'error' => 'Телефон занят сотрудником. Подтверждение невозможно.'];
                }
                if (empty($user['verified_at'])) {
                    User::setVerified((int) $user['id']);
                }
                if (empty($participant['user_id'])) {
                    HolidayParticipant::linkUser((int) $participant['id'], (int) $user['id']);
                    if (!empty($participant['booking_id'])) {
                        Booking::linkUser((int) $participant['booking_id'], (int) $user['id']);
                    }
                }
            } else {
                $password = bin2hex(random_bytes(16));
                $userId = User::create([
                    'role_id' => self::clientRoleId(),
                    'name' => (string) $participant['client_name'],
                    'email' => null,
                    'phone' => (string) $participant['phone'],
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'must_change_password' => 1,
                ]);
                User::setVerified($userId);
                HolidayParticipant::linkUser((int) $participant['id'], $userId);
                if (!empty($participant['booking_id'])) {
                    Booking::linkUser((int) $participant['booking_id'], $userId);
                }
                AuditLog::record('client.create', 'client', $userId, 'holiday_participant=' . $participantId);
                $created = true;
            }

            $pdo->commit();

            $fresh = HolidayParticipant::find($participantId);
            if ($fresh !== null && !empty($fresh['user_id'])) {
                self::syncByUser((int) $fresh['user_id']);
            }

            AuditLog::record('holiday.participant.confirm', 'holiday_participant', $participantId, $created ? 'created' : 'linked');

            return [
                'ok' => true,
                'created' => $created,
                'password' => $password,
                'phone' => (string) $participant['phone'],
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Holiday promo confirm failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Не удалось подтвердить клиента. Попробуйте ещё раз.'];
        }
    }

    /**
     * Добавить партию сертификатов.
     *
     * @return array<string, mixed>
     */
    public static function addCertificates(float $nominal, int $quantity): array
    {
        if ($nominal <= 0 || $quantity <= 0) {
            throw new \InvalidArgumentException('Номинал и количество должны быть положительными.');
        }

        $row = HolidayCertificate::add($nominal, $quantity);
        AuditLog::record(
            'holiday.certificate.add',
            'holiday_certificate',
            (int) ($row['id'] ?? 0),
            'nominal=' . number_format($nominal, 2, '.', '') . ', qty=' . $quantity
        );
        return $row;
    }

    /**
     * Удалить номинал сертификата, если по нему ещё не выдавали экземпляры.
     *
     * @return array{ok: bool, error?: string}
     */
    public static function deleteCertificate(int $certificateId): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT * FROM holiday_certificates WHERE id = ? FOR UPDATE');
            $stmt->execute([$certificateId]);
            $certificate = $stmt->fetch();

            if ($certificate === false) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Сертификат не найден.'];
            }

            $used = $pdo->prepare('SELECT COUNT(*) FROM holiday_participants WHERE certificate_id = ?');
            $used->execute([$certificateId]);
            $usedCount = (int) $used->fetchColumn();
            $alreadyIssued = $usedCount > 0
                || (int) ($certificate['quantity'] ?? 0) > (int) ($certificate['remaining'] ?? 0);

            if ($alreadyIssued) {
                $pdo->rollBack();
                return [
                    'ok' => false,
                    'error' => 'Нельзя удалить номинал: по нему уже выданы сертификаты.',
                ];
            }

            $delete = $pdo->prepare('DELETE FROM holiday_certificates WHERE id = ?');
            $delete->execute([$certificateId]);
            $pdo->commit();

            AuditLog::record(
                'holiday.certificate.delete',
                'holiday_certificate',
                $certificateId,
                'nominal=' . number_format((float) ($certificate['nominal'] ?? 0), 2, '.', '')
            );
            return ['ok' => true];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Holiday certificate delete failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Не удалось удалить сертификат. Попробуйте ещё раз.'];
        }
    }

    /**
     * Количество сертификатов для суммы завершённой заявки.
     * Срабатывает диапазон с максимальным min_amount ≤ сумме;
     * если диапазоны не настроены или сумма ниже всех — минимум один.
     */
    public static function certificatesCountForAmount(float $amount): int
    {
        $count = HolidayAmountRange::countForAmount($amount);
        return max(1, $count);
    }

    /**
     * Выдать сертификаты участнику: по одному экземпляру на каждый
     * положенный сертификат, номинал — случайный из остатков пула.
     *
     * @return array{ok: bool, error?: string, count?: int, shortage?: bool, already?: bool}
     */
    public static function claimGift(int $participantId, int $userId): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'SELECT hp.*, u.verified_at AS user_verified_at
                 FROM holiday_participants hp
                 JOIN users u ON u.id = hp.user_id
                 WHERE hp.id = ? AND hp.user_id = ?
                 FOR UPDATE'
            );
            $stmt->execute([$participantId, $userId]);
            $participant = $stmt->fetch();

            if ($participant === false) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Подарок не найден.'];
            }
            if (!empty($participant['cancelled_at'])) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Участие отменено.'];
            }
            if (($participant['status'] ?? '') === 'gift_received') {
                $pdo->commit();
                return [
                    'ok' => true,
                    'count' => count(HolidayGiftCertificate::forParticipant($participantId)),
                    'shortage' => false,
                    'already' => true,
                ];
            }
            if (empty($participant['user_verified_at'])) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Подарок станет доступен после подтверждения администратором.'];
            }
            if (($participant['status'] ?? '') !== 'service_done') {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Подарок откроется после оказания услуги.'];
            }
            if (!self::isGiftOpeningDateReached()) {
                $pdo->rollBack();
                $openLabel = self::giftOpeningDateLabel();
                return [
                    'ok' => false,
                    'error' => $openLabel !== null
                        ? 'Сертификат можно будет открыть с ' . $openLabel . '.'
                        : 'Сертификат пока нельзя открыть.',
                ];
            }
            if (!self::isActiveNow()) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Срок акции истёк.'];
            }

            $wanted = self::certificatesCountForAmount((float) ($participant['amount'] ?? 0));

            $issued = 0;
            $shortage = false;
            for ($i = 0; $i < $wanted; $i++) {
                $certs = $pdo->query(
                    'SELECT id, nominal, remaining
                     FROM holiday_certificates
                     WHERE remaining > 0
                     ORDER BY id
                     FOR UPDATE'
                )->fetchAll();

                $total = 0;
                foreach ($certs as $cert) {
                    $total += (int) $cert['remaining'];
                }
                if ($total <= 0) {
                    // Пул закончился раньше, чем выдали все положенные.
                    $shortage = true;
                    break;
                }

                $pick = random_int(1, $total);
                $chosen = null;
                foreach ($certs as $cert) {
                    $pick -= (int) $cert['remaining'];
                    if ($pick <= 0) {
                        $chosen = $cert;
                        break;
                    }
                }
                if ($chosen === null) {
                    $pdo->rollBack();
                    return ['ok' => false, 'error' => 'Не удалось выбрать сертификат. Попробуйте ещё раз.'];
                }

                $dec = $pdo->prepare(
                    'UPDATE holiday_certificates SET remaining = remaining - 1 WHERE id = ? AND remaining > 0'
                );
                $dec->execute([(int) $chosen['id']]);
                if ($dec->rowCount() !== 1) {
                    $pdo->rollBack();
                    return ['ok' => false, 'error' => 'Не удалось зарезервировать сертификат. Попробуйте ещё раз.'];
                }

                HolidayGiftCertificate::createForParticipant($participantId, (float) $chosen['nominal']);
                $issued++;
            }

            if ($issued === 0) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Сертификаты закончились. Обратитесь к администратору.'];
            }

            HolidayParticipant::markGiftReceived($participantId);
            $pdo->commit();

            AuditLog::record(
                'holiday.gift.issue',
                'holiday_participant',
                $participantId,
                'issued=' . $issued . ($shortage ? ' SHORTAGE' : '')
            );
            return ['ok' => true, 'count' => $issued, 'shortage' => $shortage, 'already' => false];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Holiday gift claim failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Не удалось получить подарок. Попробуйте ещё раз.'];
        }
    }

    /**
     * Списать сертификат в ателье: админ вводит только serial, данные
     * владельца сверяет визуально. Повторное списание невозможно
     * (UPDATE с условием status).
     *
     * @return array{ok: bool, error?: string, nominal?: float, client_name?: string, redeemed_at?: string}
     */
    public static function redeemCertificate(string $serial, int $adminUserId): array
    {
        $serial = mb_strtoupper(trim($serial));
        if ($serial === '') {
            return ['ok' => false, 'error' => 'Укажите ID сертификата.'];
        }

        // После даты окончания акции сертификаты недействительны:
        // активные переводит в 'expired' cron scripts/holiday_expire_certificates.php.
        $endsAt = self::settings()['ends_at'] ?? null;
        if (!empty($endsAt) && date('Y-m-d') > (string) $endsAt) {
            return ['ok' => false, 'error' => 'Срок действия сертификатов истёк ' . date('d.m.Y', strtotime((string) $endsAt)) . '.'];
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'SELECT hgc.*, hp.client_name, hp.phone
                 FROM holiday_gift_certificates hgc
                 JOIN holiday_participants hp ON hp.id = hgc.participant_id
                 WHERE hgc.serial = ?
                 FOR UPDATE'
            );
            $stmt->execute([$serial]);
            $certificate = $stmt->fetch();

            if ($certificate === false) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Сертификат с таким ID не найден.'];
            }
            if (($certificate['status'] ?? '') === 'redeemed') {
                $pdo->rollBack();
                return [
                    'ok' => false,
                    'error' => 'Сертификат уже списан ' . date('d.m.Y H:i', strtotime((string) $certificate['redeemed_at'])) . '.',
                ];
            }
            if (($certificate['status'] ?? '') === 'expired') {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Срок действия сертификата истёк вместе с окончанием акции.'];
            }

            if (!HolidayGiftCertificate::markRedeemed((int) $certificate['id'], $adminUserId)) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Сертификат уже списан. Обновите страницу.'];
            }

            $pdo->commit();

            AuditLog::record(
                'holiday.certificate.redeem',
                'holiday_gift_certificate',
                (int) $certificate['id'],
                'serial=' . $serial . ', nominal=' . ($certificate['nominal'] ?? '0')
            );
            return [
                'ok' => true,
                'nominal' => (float) ($certificate['nominal'] ?? 0),
                'client_name' => (string) ($certificate['client_name'] ?? ''),
                'redeemed_at' => date('d.m.Y H:i'),
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Holiday certificate redeem failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Не удалось списать сертификат. Попробуйте ещё раз.'];
        }
    }

    /**
     * Сертификаты текущего пользователя (для ЛК).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function certificatesForUser(int $userId): array
    {
        $participant = HolidayParticipant::findForUser($userId);
        if ($participant === null) {
            return [];
        }
        return HolidayGiftCertificate::forParticipant((int) $participant['id']);
    }

    /**
     * Подарок текущего пользователя для ЛК.
     */
    public static function giftForUser(int $userId): ?array
    {
        $participant = HolidayParticipant::findForUser($userId);
        if ($participant === null) {
            return null;
        }
        if (!empty($participant['booking_id'])) {
            self::syncByBooking((int) $participant['booking_id']);
            $participant = HolidayParticipant::findForUser($userId);
        }
        return $participant;
    }

    public static function clientRoleId(): int
    {
        if (self::$clientRoleId === null) {
            $stmt = Database::connection()->query("SELECT id FROM roles WHERE code = 'client'");
            self::$clientRoleId = (int) ($stmt->fetchColumn() ?: 1);
        }
        return self::$clientRoleId;
    }
}
