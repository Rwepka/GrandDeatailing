<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

/**
 * Настройки новогодней акции (singleton id = 1).
 */
class HolidaySetting extends Model
{
    protected static string $table = 'holiday_settings';

    /**
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        $defaults = [
            'id' => 1,
            'is_active' => 0,
            'title' => 'Новогодняя акция',
            'text' => '',
            'min_amount' => 0.0,
            'participant_limit' => 50,
            'starts_at' => null,
            'ends_at' => null,
            'gifts_open_at' => null,
        ];

        $row = self::find(1);
        return $row === null ? $defaults : array_merge($defaults, $row);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function save(array $data): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO holiday_settings
                (id, is_active, title, text, min_amount, participant_limit, starts_at, ends_at, gifts_open_at)
             VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                is_active = VALUES(is_active),
                title = VALUES(title),
                text = VALUES(text),
                min_amount = VALUES(min_amount),
                participant_limit = VALUES(participant_limit),
                starts_at = VALUES(starts_at),
                ends_at = VALUES(ends_at),
                gifts_open_at = VALUES(gifts_open_at)'
        );

        $stmt->execute([
            (int) ($data['is_active'] ?? 0),
            (string) ($data['title'] ?? 'Новогодняя акция'),
            $data['text'] ?? '',
            (float) ($data['min_amount'] ?? 0),
            (int) ($data['participant_limit'] ?? 50),
            $data['starts_at'] ?? null,
            $data['ends_at'] ?? null,
            $data['gifts_open_at'] ?? null,
        ]);
    }
}
