<?php
/**
 * Список мастеров в админ-панели.
 *
 * @var array<int, array<string, mixed>> $masters
 * @var string|null $flash
 */
$masters = $masters ?? [];
$flash = $flash ?? null;
$pagination = $pagination ?? [];
?>
<div class="admin-page-head">
    <h1>Мастера</h1>
    <a href="<?= e(url('/admin/masters/create')) ?>" class="btn btn-accent">Добавить мастера</a>
</div>

<div class="admin-pagination-top"><?= admin_render_pagination($pagination) ?></div>

<?php if (!empty($flash)): ?>
    <div class="flash" role="status"><?= e((string) $flash) ?></div>
<?php endif; ?>

<div class="table-responsive admin-cards-wrap">
<table class="admin-table admin-table-cards">
    <caption class="visually-hidden">Мастера</caption>
    <thead>
        <tr>
            <th scope="col">№</th>
            <th scope="col">ФИО</th>
            <th scope="col">Email</th>
            <th scope="col">Телефон</th>
            <th scope="col">Дата создания</th>
            <th scope="col">Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($masters as $master): ?>
            <tr>
                <td data-label="№"><?= e($master['id']) ?></td>
                <td data-label="ФИО"><?= e((string) ($master['name'] ?? '')) ?></td>
                <td data-label="Email"><?= e((string) ($master['email'] ?? '')) ?></td>
                <td data-label="Телефон"><?= e((string) ($master['phone'] ?? '')) ?></td>
                <td data-label="Дата создания"><?= e((string) ($master['created_at'] ?? '')) ?></td>
                <td class="actions" data-label="Действия"><a href="<?= e(url('/admin/masters/' . $master['id'] . '/edit')) ?>" class="btn btn-outline btn-sm">Редактировать</a></td>
            </tr>
        <?php endforeach; ?>

        <?php if ($masters === []): ?>
            <tr>
                <td colspan="6">Мастеров пока нет.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>
<?= admin_render_pagination($pagination) ?>
