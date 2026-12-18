<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

/**
 * Партии сертификатов по номиналу: количество и остаток.
 */
class HolidayCertificate extends Model
{
    protected static string $table = 'holiday_certificates';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        $stmt = Database::connection()->query('SELECT * FROM holiday_certificates ORDER BY nominal ASC, id ASC');
        return $stmt->fetchAll();
    }

    public static function totalQuantity(): int
    {
        $stmt = Database::connection()->query('SELECT COALESCE(SUM(quantity), 0) FROM holiday_certificates');
        return (int) $stmt->fetchColumn();
    }

    public static function remainingTotal(): int
    {
        $stmt = Database::connection()->query('SELECT COALESCE(SUM(remaining), 0) FROM holiday_certificates');
        return (int) $stmt->fetchColumn();
    }

    /**
     * Добавить партию. Если номинал уже есть — увеличить количество и остаток.
     *
     * @return array<string, mixed>
     */
    public static function add(float $nominal, int $quantity): array
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare('SELECT * FROM holiday_certificates WHERE nominal = ? FOR UPDATE');
            $stmt->execute([number_format($nominal, 2, '.', '')]);
            $row = $stmt->fetch();

            if ($row !== false) {
                $update = $pdo->prepare(
                    'UPDATE holiday_certificates
                     SET quantity = quantity + ?, remaining = remaining + ?
                     WHERE id = ?'
                );
                $update->execute([$quantity, $quantity, (int) $row['id']]);
                $id = (int) $row['id'];
            } else {
                $insert = $pdo->prepare(
                    'INSERT INTO holiday_certificates (nominal, quantity, remaining) VALUES (?, ?, ?)'
                );
                $insert->execute([number_format($nominal, 2, '.', ''), $quantity, $quantity]);
                $id = (int) $pdo->lastInsertId();
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return self::find($id) ?? [];
    }
}
