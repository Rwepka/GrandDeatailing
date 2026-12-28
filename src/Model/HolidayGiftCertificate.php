<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

/**
 * Выданные экземпляры сертификатов. Каждый экземпляр имеет уникальный
 * serial — клиент называет его в ателье при списании.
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
            'SELECT * FROM holiday_gift_certificates WHERE participant_id = ? ORDER BY id ASC'
        );
        $stmt->execute([$participantId]);
        return $stmt->fetchAll();
    }

    /**
     * Экземпляр с данными владельца (для списания и журнала).
     *
     * @return array<string, mixed>|null
     */
    public static function findBySerialWithOwner(string $serial): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT hgc.*, hp.client_name, hp.phone, hp.user_id
             FROM holiday_gift_certificates hgc
             JOIN holiday_participants hp ON hp.id = hgc.participant_id
             WHERE hgc.serial = ?
             LIMIT 1'
        );
        $stmt->execute([$serial]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Создать экземпляр. Вызов внутри транзакции выдачи.
     * serial сначала уникальный временный (UUID), затем — NY-000123 по id.
     */
    public static function createForParticipant(int $participantId, float $nominal): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO holiday_gift_certificates (participant_id, nominal, serial) VALUES (?, ?, ?)'
        );
        $stmt->execute([$participantId, number_format($nominal, 2, '.', ''), 'TMP-' . bin2hex(random_bytes(8))]);
        $id = (int) $pdo->lastInsertId();

        $serial = 'NY-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
        $update = $pdo->prepare('UPDATE holiday_gift_certificates SET serial = ? WHERE id = ?');
        $update->execute([$serial, $id]);

        return $id;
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
     * Перевести все активные экземпляры в статус 'expired'
     * (вызывается cron-скриптом после даты окончания акции).
     *
     * @return int количество истёкших экземпляров
     */
    public static function expireAllActive(): int
    {
        $stmt = Database::connection()->query(
            'UPDATE holiday_gift_certificates
             SET status = "expired", expired_at = NOW()
             WHERE status = "active"'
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
     * Журнал списаний и истёкших (новые сверху).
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
             WHERE hgc.status IN ("redeemed", "expired")
             ORDER BY COALESCE(hgc.redeemed_at, hgc.expired_at) DESC, hgc.id DESC'
        );
        return $stmt->fetchAll();
    }
}
