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
        if ($user !== null && self::certificatesRemainingForUser((int) $user['id']) <= 0) {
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
     * @return string|null 'new' | 'existing' | 'exhausted' | null
     */
    public static function maybeEnroll(int $bookingId): ?string
    {
        if (!self::isActiveNow()) {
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
        if (self::remainingCertificates() <= 0) {
            return 'exhausted';
        }
        if ($userId !== null && self::certificatesRemainingForUser($userId) <= 0) {
            return 'existing';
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

        $participants = HolidayParticipant::allUnlinkedByPhone($phone);
        if ($participants === []) {
            return;
        }
        foreach ($participants as $participant) {
            self::linkParticipantToUser((int) $participant['id'], $userId);
            AuditLog::record('holiday.participant.link', 'holiday_participant', (int) $participant['id'], 'user=' . $userId);
        }
        if (!empty($user['verified_at'])) {
            self::syncByUser($userId);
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
        if ($status === 'cancelled') {
            self::cancelParticipant((int) $participant['id']);
        } elseif (!empty($participant['cancelled_at'])
            && !HolidayGiftCertificate::hasCancelledForParticipant((int) $participant['id'])) {
            HolidayParticipant::clearCancelled((int) $participant['id']);
        }

        if ($status !== 'cancelled' && !empty($participant['user_id'])) {
            $user = User::find((int) $participant['user_id']);
            if ($user !== null && !empty($user['verified_at'])) {
                try {
                    self::ensureCertificatesReserved((int) $participant['id']);
                } catch (\Throwable $e) {
                    error_log('Holiday certificate sync reservation failed: ' . $e->getMessage());
                }
            }
        }
    }

    public static function syncByUser(int $userId): void
    {
        foreach (HolidayParticipant::allByUser($userId) as $participant) {
            if (!empty($participant['booking_id'])) {
                self::syncByBooking((int) $participant['booking_id']);
            }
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

            // Уже подтверждённый участник — при необходимости резервируем номера.
            if (!empty($participant['user_id']) && !empty($participant['user_verified_at'])) {
                $reservation = self::reserveCertificates($participant);
                if (empty($reservation['ok'])) {
                    $pdo->rollBack();
                    return $reservation;
                }
                $pdo->commit();
                return ['ok' => true, 'created' => false, 'password' => null, 'phone' => (string) $participant['phone']];
            }

            if (!self::isActiveNow()) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Подтверждение доступно только в период активной акции.'];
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
                $password = User::generateTemporaryPassword();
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

            $participant['user_id'] = (int) ($user['id'] ?? $userId);
            $reservation = self::reserveCertificates($participant);
            if (empty($reservation['ok'])) {
                $pdo->rollBack();
                return $reservation;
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

    public static function certificatesRemainingForUser(int $userId): int
    {
        $limit = max(1, (int) (self::settings()['certificate_limit'] ?? 7));
        return max(0, $limit - HolidayGiftCertificate::countForUser($userId));
    }

    /**
     * Зарезервировать все положенные экземпляры внутри блокировки участника.
     *
     * @return array{ok: bool, error?: string, count?: int}
     */
    private static function reserveCertificates(array $participant): array
    {
        $participantId = (int) ($participant['id'] ?? 0);
        if (HolidayGiftCertificate::countIssuedForParticipant($participantId) > 0) {
            return ['ok' => true, 'count' => 0];
        }

        $wanted = self::certificatesCountForAmount((float) ($participant['amount'] ?? 0));
        if (!empty($participant['user_id'])) {
            $wanted = min($wanted, self::certificatesRemainingForUser((int) $participant['user_id']));
        }
        if ($wanted === 0) {
            return ['ok' => true, 'count' => 0];
        }
        $pdo = Database::connection();
        $certificates = $pdo->query(
            'SELECT id, nominal, remaining FROM holiday_certificates ORDER BY id FOR UPDATE'
        )->fetchAll();

        $total = 0;
        foreach ($certificates as $certificate) {
            $total += (int) $certificate['remaining'];
        }
        if ($total < $wanted) {
            return [
                'ok' => false,
                'error' => 'Недостаточно сертификатов для подтверждения: нужно ' . $wanted . ', доступно ' . $total . '.',
            ];
        }

        $decrement = $pdo->prepare(
            'UPDATE holiday_certificates SET remaining = remaining - 1 WHERE id = ? AND remaining > 0'
        );
        for ($i = 0; $i < $wanted; $i++) {
            $total = 0;
            foreach ($certificates as $certificate) {
                $total += (int) $certificate['remaining'];
            }
            $pick = random_int(1, $total);
            $chosenIndex = null;
            foreach ($certificates as $index => $certificate) {
                $pick -= (int) $certificate['remaining'];
                if ($pick <= 0) {
                    $chosenIndex = $index;
                    break;
                }
            }
            if ($chosenIndex === null) {
                throw new \RuntimeException('Не удалось выбрать сертификат из пула.');
            }

            $certificateId = (int) $certificates[$chosenIndex]['id'];
            $decrement->execute([$certificateId]);
            if ($decrement->rowCount() !== 1) {
                throw new \RuntimeException('Остаток сертификатов изменился во время резервирования.');
            }
            HolidayGiftCertificate::createForParticipant(
                $participantId,
                $certificateId,
                (float) $certificates[$chosenIndex]['nominal']
            );
            $certificates[$chosenIndex]['remaining']--;
        }

        return ['ok' => true, 'count' => $wanted];
    }

    /**
     * Дозарезервировать номера для подтверждённых до этой доработки клиентов.
     */
    public static function ensureCertificatesReserved(int $participantId): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $pdo->query('SELECT id FROM holiday_settings WHERE id = 1 FOR UPDATE');
            $stmt = $pdo->prepare('SELECT * FROM holiday_participants WHERE id = ? FOR UPDATE');
            $stmt->execute([$participantId]);
            $participant = $stmt->fetch();
            if ($participant === false || !empty($participant['cancelled_at'])) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Участие недоступно.'];
            }
            $result = self::reserveCertificates($participant);
            if (empty($result['ok'])) {
                $pdo->rollBack();
                return $result;
            }
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function cancelParticipant(int $participantId): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id FROM holiday_participants WHERE id = ? FOR UPDATE');
            $stmt->execute([$participantId]);
            if ($stmt->fetch() === false) {
                $pdo->rollBack();
                return;
            }

            HolidayParticipant::markCancelled($participantId);
            $certificates = $pdo->prepare(
                'SELECT id, certificate_id FROM holiday_gift_certificates
                 WHERE participant_id = ? AND status IN ("reserved", "active")
                 FOR UPDATE'
            );
            $certificates->execute([$participantId]);
            $cancel = $pdo->prepare(
                'UPDATE holiday_gift_certificates
                 SET status = "cancelled", cancelled_at = NOW()
                 WHERE id = ? AND status IN ("reserved", "active")'
            );
            $restore = $pdo->prepare(
                'UPDATE holiday_certificates SET remaining = remaining + 1 WHERE id = ?'
            );
            $cancelled = 0;
            foreach ($certificates->fetchAll() as $certificate) {
                $cancel->execute([(int) $certificate['id']]);
                if ($cancel->rowCount() !== 1) {
                    continue;
                }
                $cancelled++;
                if (!empty($certificate['certificate_id'])) {
                    $restore->execute([(int) $certificate['certificate_id']]);
                }
            }
            $pdo->commit();

            if ($cancelled > 0) {
                AuditLog::record(
                    'holiday.certificate.cancel',
                    'holiday_participant',
                    $participantId,
                    'count=' . $cancelled
                );
            }
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Открыть все заранее закреплённые за участником сертификаты.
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

            $issued = HolidayGiftCertificate::activateReservedForParticipant($participantId);
            $count = HolidayGiftCertificate::countIssuedForParticipant($participantId);
            if ($count === 0) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Сертификаты ещё не закреплены. Обратитесь к администратору.'];
            }

            HolidayParticipant::markGiftReceived($participantId);
            $pdo->commit();

            AuditLog::record(
                'holiday.gift.issue',
                'holiday_participant',
                $participantId,
                'activated=' . $issued . ', total=' . $count
            );
            return ['ok' => true, 'count' => $count, 'shortage' => false, 'already' => false];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Holiday gift claim failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Не удалось получить подарок. Попробуйте ещё раз.'];
        }
    }

    /**
     * Списать сертификат в детейлинг-студии по публичному случайному номеру.
     * Данные владельца админ сверяет визуально. Повторное списание невозможно
     * (UPDATE с условием status).
     *
     * @return array{ok: bool, error?: string, nominal?: float, client_name?: string, redeemed_at?: string}
     */
    public static function redeemCertificate(string $publicNumber, int $adminUserId): array
    {
        $publicNumber = trim($publicNumber);
        $number = filter_var($publicNumber, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 50],
        ]);
        if ($number === false) {
            return ['ok' => false, 'error' => 'Укажите случайный номер сертификата от 1 до 50.'];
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
                'SELECT hgc.*, hp.client_name, hp.phone, hp.cancelled_at AS participation_cancelled_at
                 FROM holiday_gift_certificates hgc
                 JOIN holiday_participants hp ON hp.id = hgc.participant_id
                 WHERE hgc.public_number = ?
                 FOR UPDATE'
            );
            $stmt->execute([$number]);
            $certificate = $stmt->fetch();

            if ($certificate === false) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Сертификат с таким случайным номером не найден.'];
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
            if (($certificate['status'] ?? '') === 'cancelled' || !empty($certificate['participation_cancelled_at'])) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Сертификат аннулирован вместе с отменой заявки.'];
            }
            if (($certificate['status'] ?? '') === 'reserved') {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Сертификат ещё не открыт клиентом.'];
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
                'public_number=' . $number . ', serial=' . ($certificate['serial'] ?? '') . ', nominal=' . ($certificate['nominal'] ?? '0')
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
        $certificates = [];
        foreach (HolidayParticipant::allByUser($userId) as $participant) {
            foreach (HolidayGiftCertificate::forParticipant((int) $participant['id']) as $certificate) {
                $certificates[] = $certificate;
            }
        }
        return $certificates;
    }

    /**
     * Все участия текущего пользователя для ЛК.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function giftsForUser(int $userId): array
    {
        $participants = HolidayParticipant::allForUser($userId);
        foreach ($participants as $participant) {
            if (!empty($participant['booking_id'])) {
                self::syncByBooking((int) $participant['booking_id']);
            }
        }
        $participants = HolidayParticipant::allForUser($userId);
        foreach ($participants as $participant) {
            if (!empty($participant['user_verified_at'])
                && empty($participant['cancelled_at'])
                && HolidayGiftCertificate::countIssuedForParticipant((int) $participant['id']) === 0) {
                try {
                    self::ensureCertificatesReserved((int) $participant['id']);
                } catch (\Throwable $e) {
                    error_log('Holiday certificate reservation failed: ' . $e->getMessage());
                }
            }
        }
        return $participants;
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
