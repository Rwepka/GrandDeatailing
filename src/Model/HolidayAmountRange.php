<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

/**
 * Диапазоны суммы завершённой заявки → количество выдаваемых сертификатов.
 * Срабатывает диапазон с максимальным min_amount, не превышающим сумму.
 */
class HolidayAmountRange extends Model
{
    protected static string $table = 'holiday_amount_ranges';

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function allOrdered(): array
    {
        $stmt = Database::connection()->query(
            'SELECT * FROM holiday_amount_ranges ORDER BY min_amount ASC, id ASC'
        );
        return $stmt->fetchAll();
    }

    public static function create(float $minAmount, int $certificatesCount): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO holiday_amount_ranges (min_amount, certificates_count) VALUES (?, ?)'
        );
        $stmt->execute([number_format($minAmount, 2, '.', ''), $certificatesCount]);
        return (int) Database::connection()->lastInsertId();
    }

    /**
     * Количество сертификатов для суммы: максимальный подходящий диапазон.
     * 0 — ни один диапазон не подходит.
     */
    public static function countForAmount(float $amount): int
    {
        $stmt = Database::connection()->prepare(
            'SELECT certificates_count FROM holiday_amount_ranges
             WHERE min_amount <= ?
             ORDER BY min_amount DESC
             LIMIT 1'
        );
        $stmt->execute([number_format($amount, 2, '.', '')]);
        $count = $stmt->fetchColumn();
        return $count === false ? 0 : (int) $count;
    }
}
