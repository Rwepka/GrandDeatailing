<?php
declare(strict_types=1);

namespace App\Model;

use App\Core\Database;

/**
 * Модель услуги студии (таблица services).
 */
class Service extends Model
{
    protected static string $table = 'services';

    /**
     * Активные услуги (is_active = 1).
     * @return array<int, array<string, mixed>>
     */
    public static function active(): array
    {
        $stmt = Database::connection()->query(
            'SELECT * FROM services WHERE is_active = 1 ORDER BY id'
        );
        return $stmt->fetchAll();
    }

    /**
     * Поиск активной услуги по slug.
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM services WHERE slug = ? AND is_active = 1'
        );
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Проверка уникальности slug (с исключением текущей услуги при редактировании).
     */
    public static function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM services WHERE slug = ?';
        $params = [$slug];
        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        $sql .= ' LIMIT 1';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Создание услуги и возврат нового id.
     *
     * @param array{
     *     category_id: int,
     *     title: string,
     *     slug: string,
     *     short_description?: string|null,
     *     description?: string|null,
     *     includes?: string|null,
     *     process?: string|null,
     *     price_from?: float|null,
     *     pricing_type?: string,
     *     duration_min?: int|null,
     *     image?: string|null,
     *     is_active?: int|bool
     * } $data
     */
    public static function create(array $data): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO services
                (category_id, title, slug, short_description, description, includes, process, price_from, pricing_type, duration_min, image, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            (int) $data['category_id'],
            $data['title'],
            $data['slug'],
            $data['short_description'] ?? null,
            $data['description'] ?? null,
            $data['includes'] ?? null,
            $data['process'] ?? null,
            $data['price_from'] ?? null,
            $data['pricing_type'] ?? 'body',
            $data['duration_min'] ?? null,
            $data['image'] ?? null,
            $data['is_active'] ?? 1,
        ]);

        return (int) Database::connection()->lastInsertId();
    }

    /**
     * Обновление услуги.
     *
     * @param array{
     *     category_id: int,
     *     title: string,
     *     slug: string,
     *     short_description?: string|null,
     *     description?: string|null,
     *     includes?: string|null,
     *     process?: string|null,
     *     price_from?: float|null,
     *     pricing_type?: string,
     *     duration_min?: int|null
     * } $data
     */
    public static function update(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE services
                SET category_id = ?, title = ?, slug = ?, short_description = ?, description = ?,
                    includes = ?, process = ?, price_from = ?, pricing_type = ?, duration_min = ?
              WHERE id = ?'
        );

        $stmt->execute([
            (int) $data['category_id'],
            $data['title'],
            $data['slug'],
            $data['short_description'] ?? null,
            $data['description'] ?? null,
            $data['includes'] ?? null,
            $data['process'] ?? null,
            $data['price_from'] ?? null,
            $data['pricing_type'] ?? 'body',
            $data['duration_min'] ?? null,
            $id,
        ]);
    }

    public static function hasBookings(int $id): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM booking_items WHERE service_id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }

    public static function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM services WHERE id = ?');
        $stmt->execute([$id]);
    }

    /**
     * Переключение видимости услуги (is_active).
     */
    public static function setActive(int $id, bool $active): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE services SET is_active = ? WHERE id = ?'
        );
        $stmt->execute([$active ? 1 : 0, $id]);
    }

    /**
     * Все услуги в порядке добавления (сначала новые).
     * @return array<int, array<string, mixed>>
     */
    public static function latest(): array
    {
        $stmt = Database::connection()->query('SELECT * FROM services ORDER BY id DESC');
        return $stmt->fetchAll();
    }
}
