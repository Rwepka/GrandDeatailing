<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

/**
 * Участники новогодней акции.
 */
class HolidayParticipant extends Model
{
    protected static string $table = 'holiday_participants';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allWithUser(): array
    {
        $stmt = Database::connection()->query(
            'SELECT hp.*,
                    u.name AS user_name,
                    u.email AS user_email,
                    u.verified_at AS user_verified_at,
                    u.role_id AS user_role_id,
                    b.status AS booking_status
             FROM holiday_participants hp
             LEFT JOIN users u ON u.id = hp.user_id
             LEFT JOIN bookings b ON b.id = hp.booking_id
             ORDER BY hp.created_at DESC, hp.id DESC'
        );
        return $stmt->fetchAll();
    }

    /**
     * Только подтверждённые зарегистрированные участники — кандидаты на сертификат.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function registeredVerified(): array
    {
        $stmt = Database::connection()->query(
            'SELECT hp.*,
                    u.name AS user_name,
                    u.phone AS user_phone,
                    u.verified_at AS user_verified_at,
                    b.status AS booking_status
             FROM holiday_participants hp
             JOIN users u ON u.id = hp.user_id
             LEFT JOIN bookings b ON b.id = hp.booking_id
             WHERE hp.user_id IS NOT NULL
               AND u.verified_at IS NOT NULL
               AND hp.cancelled_at IS NULL
             ORDER BY hp.id ASC'
        );
        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allByUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM holiday_participants WHERE user_id = ? ORDER BY id ASC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function findByUser(int $userId): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM holiday_participants WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function findByPhone(string $phone): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM holiday_participants WHERE phone = ? LIMIT 1');
        $stmt->execute([$phone]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allUnlinkedByPhone(string $phone): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM holiday_participants WHERE phone = ? AND user_id IS NULL ORDER BY id ASC'
        );
        $stmt->execute([$phone]);
        return $stmt->fetchAll();
    }

    public static function findByBooking(int $bookingId): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM holiday_participants WHERE booking_id = ? LIMIT 1');
        $stmt->execute([$bookingId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Участия текущего пользователя с данными заявок и аккаунта.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allForUser(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT hp.*,
                    u.verified_at AS user_verified_at,
                    u.role_id AS user_role_id,
                    b.status AS booking_status
             FROM holiday_participants hp
             JOIN users u ON u.id = hp.user_id
             LEFT JOIN bookings b ON b.id = hp.booking_id
             WHERE hp.user_id = ?
             ORDER BY hp.id ASC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function findForUser(int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT hp.*,
                    u.verified_at AS user_verified_at,
                    u.role_id AS user_role_id,
                    b.status AS booking_status
             FROM holiday_participants hp
             JOIN users u ON u.id = hp.user_id
             LEFT JOIN bookings b ON b.id = hp.booking_id
             WHERE hp.user_id = ?
             ORDER BY hp.id DESC
             LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public static function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO holiday_participants
                (booking_id, user_id, client_name, phone, amount, status, service_done_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['booking_id'] ?? null,
            $data['user_id'] ?? null,
            (string) ($data['client_name'] ?? ''),
            (string) ($data['phone'] ?? ''),
            (float) ($data['amount'] ?? 0),
            (string) ($data['status'] ?? 'pending'),
            $data['service_done_at'] ?? null,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function linkUser(int $id, int $userId): void
    {
        $stmt = Database::connection()->prepare('UPDATE holiday_participants SET user_id = ? WHERE id = ?');
        $stmt->execute([$userId, $id]);
    }

    public static function linkUserByPhone(int $id, int $userId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE holiday_participants SET user_id = ? WHERE id = ? AND user_id IS NULL'
        );
        $stmt->execute([$userId, $id]);
    }

    public static function markServiceDone(int $id): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE holiday_participants
             SET status = "service_done", service_done_at = COALESCE(service_done_at, NOW())
             WHERE id = ? AND status = "pending"'
        );
        $stmt->execute([$id]);
    }

    public static function markCancelled(int $id): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE holiday_participants
             SET cancelled_at = COALESCE(cancelled_at, NOW())
             WHERE id = ?'
        );
        $stmt->execute([$id]);
    }

    public static function clearCancelled(int $id): void
    {
        $stmt = Database::connection()->prepare('UPDATE holiday_participants SET cancelled_at = NULL WHERE id = ?');
        $stmt->execute([$id]);
    }

    /**
     * Отметить, что подарок получен. Сами сертификаты хранятся
     * в holiday_gift_certificates; колонки certificate_id/gift_amount устарели.
     */
    public static function markGiftReceived(int $id): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE holiday_participants
             SET status = "gift_received", gift_received_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([$id]);
    }

    public static function countConfirmed(): int
    {
        $stmt = Database::connection()->query(
            'SELECT COUNT(DISTINCT hp.user_id)
             FROM holiday_participants hp
             JOIN users u ON u.id = hp.user_id
             WHERE hp.user_id IS NOT NULL
               AND u.verified_at IS NOT NULL
               AND hp.cancelled_at IS NULL'
        );
        return (int) $stmt->fetchColumn();
    }

    public static function countUnconfirmed(): int
    {
        $stmt = Database::connection()->query(
            'SELECT COUNT(*)
             FROM holiday_participants hp
             LEFT JOIN users u ON u.id = hp.user_id
             WHERE hp.cancelled_at IS NULL
               AND (hp.user_id IS NULL OR u.verified_at IS NULL)'
        );
        return (int) $stmt->fetchColumn();
    }

    public static function countActive(): int
    {
        $stmt = Database::connection()->query(
            'SELECT COUNT(*) FROM holiday_participants WHERE cancelled_at IS NULL'
        );
        return (int) $stmt->fetchColumn();
    }
}
