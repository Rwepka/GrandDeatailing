<?php
/**
 * Список услуг в админ-панели.
 *
 * @var array<int, array<string, mixed>> $services
 * @var array<int, string> $categoryTitles
 */
$services = $services ?? [];
$flash = $flash ?? null;
$categoryTitles = $categoryTitles ?? [];
$pagination = $pagination ?? [];
?>
<div class="admin-page-head">
    <h1>Услуги</h1>
    <a href="<?= e(url('/admin/services/create')) ?>" class="btn btn-accent">Добавить услугу</a>
</div>

<?php if ($flash !== null): ?>
    <div class="flash" role="status"><?= e($flash) ?></div>
<?php endif; ?>

<div class="admin-pagination-top"><?= admin_render_pagination($pagination) ?></div>

<div class="table-responsive admin-cards-wrap">
<table class="admin-table admin-table-cards services-table">
    <caption class="visually-hidden">Услуги</caption>
    <thead>
        <tr>
            <th scope="col">Название</th>
            <th scope="col">Категория</th>
            <th scope="col">Цена</th>
            <th scope="col">Длительность (мин)</th>
            <th scope="col">Статус</th>
            <th scope="col">Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($services as $service): ?>
            <?php
            $categoryId = (int) ($service['category_id'] ?? 0);
            $categoryTitle = $categoryTitles[$categoryId] ?? '—';
            $isActive = (int) ($service['is_active'] ?? 0) === 1;
            $priceFrom = $service['price_from'] ?? null;
            $durationMin = $service['duration_min'] ?? null;
            ?>
            <tr>
                <td data-label="Название"><?= e((string) ($service['title'] ?? '')) ?></td>
                <td data-label="Категория"><?= e((string) $categoryTitle) ?></td>
                <td data-label="Цена">
                    <?php if ($priceFrom === null || $priceFrom === ''): ?>
                        —
                    <?php else: ?>
                        <?= e(price((float) $priceFrom, ($service['pricing_type'] ?? 'body') === 'fixed' ? '' : 'от ')) ?>
                    <?php endif; ?>
                </td>
                <td data-label="Длительность (мин)">
                    <?php if ($durationMin === null || $durationMin === ''): ?>
                        —
                    <?php else: ?>
                        <?= e((string) $durationMin) ?>
                    <?php endif; ?>
                </td>
                <td data-label="Статус">
                    <?php if ($isActive): ?>
                        <span class="badge badge-done">Активна</span>
                    <?php else: ?>
                        <span class="badge badge-cancelled">Скрыта</span>
                    <?php endif; ?>
                </td>
                <td class="actions" data-label="Действия">
                    <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/services/' . $service['id'] . '/edit')) ?>">Изменить</a>
                    <form class="inline-form" method="POST" action="<?= e(url('/admin/services/' . $service['id'] . '/toggle')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline btn-sm">
                            <?= $isActive ? 'Скрыть' : 'Показать' ?>
                        </button>
                    </form>
                    <form class="inline-form" method="POST" action="<?= e(url('/admin/services/' . $service['id'] . '/delete')) ?>" onsubmit="return confirm('Удалить услугу?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-danger btn-icon" aria-label="Удалить услугу" title="Удалить услугу">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <path d="M3 6h18"/>
                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>
                                <path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                <path d="M10 11v6"/>
                                <path d="M14 11v6"/>
                            </svg>
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>

        <?php if ($services === []): ?>
            <tr>
                <td colspan="6">Услуг пока нет.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>
<?= admin_render_pagination($pagination) ?>
