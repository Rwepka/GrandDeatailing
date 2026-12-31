<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

/**
 * Закреплённые за участниками экземпляры с внутренним serial и публичным номером.
 */
class HolidayGiftCertificate extends Model
{
    protected static string $table = 'holiday_gift_certificates';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function forParticipant(int $participantId): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM holiday_gift_certificates
             WHERE participant_id = ? AND status <> "cancelled"
             ORDER BY id ASC'
        );
        $stmt->execute([$participantId]);
        return $stmt->fetchAll();
    }

    public static function countIssuedForParticipant(int $participantId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM holiday_gift_certificates
             WHERE participant_id = ? AND status <> "cancelled"'
        );
        $stmt->execute([$participantId]);
        return (int) $stmt->fetchColumn();
    }

    public static function countForUser(int $userId): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*)
             FROM holiday_gift_certificates hgc
             JOIN holiday_participants hp ON hp.id = hgc.participant_id
             WHERE hp.user_id = ? AND hgc.status <> "cancelled"'
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public static function hasCancelledForParticipant(int $participantId): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT 1 FROM holiday_gift_certificates
             WHERE participant_id = ? AND status = "cancelled" LIMIT 1'
        );
        $stmt->execute([$participantId]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Экземпляр с данными владельца (для списания и журнала).
     *
     * @return array<string, mixed>|null
     */
    public static function findByPublicNumberWithOwner(int $publicNumber): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT hgc.*, hp.client_name, hp.phone, hp.user_id, hp.cancelled_at AS participation_cancelled_at
             FROM holiday_gift_certificates hgc
             JOIN holiday_participants hp ON hp.id = hgc.participant_id
             WHERE hgc.public_number = ?
             LIMIT 1'
        );
        $stmt->execute([$publicNumber]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Создать экземпляр. Вызов внутри транзакции резервирования.
     * serial остаётся внутренним идентификатором, public_number выбирается случайно из 1–50.
     */
    public static function createForParticipant(int $participantId, int $certificateId, float $nominal): int
    {
        $pdo = Database::connection();
        $usedNumbers = $pdo->query(
            'SELECT public_number FROM holiday_gift_certificates WHERE public_number IS NOT NULL'
        )->fetchAll(\PDO::FETCH_COLUMN);
        $availableNumbers = array_values(array_diff(range(1, 50), array_map('intval', $usedNumbers)));
        if ($availableNumbers === []) {
            throw new \RuntimeException('Свободные номера сертификатов от 1 до 50 закончились.');
        }
        $publicNumber = $availableNumbers[random_int(0, count($availableNumbers) - 1)];

        $stmt = $pdo->prepare(
            'INSERT INTO holiday_gift_certificates (participant_id, certificate_id, nominal, serial, public_number)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $participantId,
            $certificateId,
            number_format($nominal, 2, '.', ''),
            'TMP-' . bin2hex(random_bytes(8)),
            $publicNumber,
        ]);
        $id = (int) $pdo->lastInsertId();

        $serial = 'NY-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
        $update = $pdo->prepare('UPDATE holiday_gift_certificates SET serial = ? WHERE id = ?');
        $update->execute([$serial, $id]);

        return $id;
    }

    public static function activateReservedForParticipant(int $participantId): int
    {
        $stmt = Database::connection()->prepare(
            'UPDATE holiday_gift_certificates SET status = "active"
             WHERE participant_id = ? AND status = "reserved"'
        );
        $stmt->execute([$participantId]);
        return $stmt->rowCount();
    }

    /**
     * Списать экземпляр. Условие status='active' в UPDATE защищает
     * от повторного списания при гонке запросов.
     */
    public static function markRedeemed(int $id, int $adminUserId): bool
    {
        $stmt = Database::connection()->prepare(
            'UPDATE holiday_gift_certificates
             SET status = "redeemed", redeemed_at = NOW(), redeemed_by = ?
             WHERE id = ? AND status = "active"'
        );
        $stmt->execute([$adminUserId, $id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Перевести все неиспользованные экземпляры в статус 'expired'
     * (вызывается cron-скриптом после даты окончания акции).
     */
    public static function expireAllActive(): int
    {
        $stmt = Database::connection()->query(
            'UPDATE holiday_gift_certificates
             SET status = "expired", expired_at = NOW()
             WHERE status IN ("reserved", "active")'
        );
        return $stmt->rowCount();
    }

    public static function countRedeemed(): int
    {
        $stmt = Database::connection()->query(
            'SELECT COUNT(*) FROM holiday_gift_certificates WHERE status = "redeemed"'
        );
        return (int) $stmt->fetchColumn();
    }

    public static function countExpired(): int
    {
        $stmt = Database::connection()->query(
            'SELECT COUNT(*) FROM holiday_gift_certificates WHERE status = "expired"'
        );
        return (int) $stmt->fetchColumn();
    }

    /**
     * Журнал списаний, истёкших и аннулированных экземпляров (новые сверху).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function redeemedAll(): array
    {
        $stmt = Database::connection()->query(
            'SELECT hgc.*, hp.client_name, hp.phone, u.name AS redeemed_by_name
             FROM holiday_gift_certificates hgc
             JOIN holiday_participants hp ON hp.id = hgc.participant_id
             LEFT JOIN users u ON u.id = hgc.redeemed_by
             WHERE hgc.status IN ("redeemed", "expired", "cancelled")
             ORDER BY COALESCE(hgc.redeemed_at, hgc.expired_at, hgc.cancelled_at) DESC, hgc.id DESC'
        );
        return $stmt->fetchAll();
    }
}
