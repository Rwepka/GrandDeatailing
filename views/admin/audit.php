<?php
/**
 * Журнал действий в админ-панели.
 *
 * @var array<int, array<string, mixed>> $entries
 */
$entries = $entries ?? [];
$pagination = $pagination ?? [];
?>
<h1>Журнал действий</h1>

<div class="admin-pagination-top"><?= admin_render_pagination($pagination) ?></div>

<?php if (empty($entries)): ?>
    <p>Записей пока нет.</p>
<?php else: ?>
    <div class="table-responsive admin-cards-wrap">
    <table class="admin-table admin-table-cards">
        <caption class="visually-hidden">Журнал действий</caption>
        <thead>
            <tr>
                <th scope="col">Дата</th>
                <th scope="col">Кто</th>
                <th scope="col">Действие</th>
                <th scope="col">Объект</th>
                <th scope="col">Детали</th>
                <th scope="col">IP</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($entries as $entry): ?>
                <tr>
                    <td data-label="Дата"><?= e((string) ($entry['created_at'] ?? '')) ?></td>
                    <td data-label="Кто"><?= e((string) ($entry['actor_name'] ?? '—')) ?></td>
                    <td data-label="Действие"><?= e((string) ($entry['action'] ?? '')) ?></td>
                    <td data-label="Объект">
                        <?= e((string) ($entry['entity_type'] ?? '')) ?>
                        <?= !empty($entry['entity_id']) ? ' #' . e((string) $entry['entity_id']) : '' ?>
                    </td>
                    <td data-label="Детали"><?= e((string) ($entry['meta'] ?? '')) ?></td>
                    <td data-label="IP"><?= e((string) ($entry['ip'] ?? '')) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?= admin_render_pagination($pagination) ?>
<?php endif; ?>
