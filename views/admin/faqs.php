<?php
/**
 * Список вопросов для главной страницы.
 *
 * @var array<int, array<string, mixed>> $faqs
 * @var string|null $flash
 */
$faqs = $faqs ?? [];
$flash = $flash ?? null;
$pagination = $pagination ?? [];
?>
<div class="admin-page-head">
    <h1>Частые вопросы</h1>
    <a href="<?= e(url('/admin/faqs/create')) ?>" class="btn btn-accent">Добавить вопрос</a>
</div>

<?php if ($flash !== null): ?>
    <div class="flash" role="status"><?= e($flash) ?></div>
<?php endif; ?>

<p class="admin-hint">Блок выводится только на главной странице. Порядок — по возрастанию значения «Порядок».</p>

<div class="admin-pagination-top"><?= admin_render_pagination($pagination) ?></div>

<div class="table-responsive admin-cards-wrap">
<table class="admin-table admin-table-cards faq-table">
    <caption class="visually-hidden">Частые вопросы</caption>
    <thead>
        <tr>
            <th scope="col">Вопрос</th>
            <th scope="col">Порядок</th>
            <th scope="col">Статус</th>
            <th scope="col">Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($faqs as $faq): ?>
            <?php $isActive = (int) ($faq['is_active'] ?? 0) === 1; ?>
            <tr>
                <td data-label="Вопрос"><?= e((string) ($faq['question'] ?? '')) ?></td>
                <td data-label="Порядок"><?= e((string) ($faq['sort_order'] ?? 0)) ?></td>
                <td data-label="Статус">
                    <?php if ($isActive): ?>
                        <span class="badge badge-done">Активен</span>
                    <?php else: ?>
                        <span class="badge badge-cancelled">Скрыт</span>
                    <?php endif; ?>
                </td>
                <td class="actions" data-label="Действия">
                    <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/faqs/' . $faq['id'] . '/edit')) ?>">Изменить</a>
                    <form class="inline-form" method="POST" action="<?= e(url('/admin/faqs/' . $faq['id'] . '/toggle')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline btn-sm"><?= $isActive ? 'Скрыть' : 'Показать' ?></button>
                    </form>
                    <form class="inline-form" method="POST" action="<?= e(url('/admin/faqs/' . $faq['id'] . '/delete')) ?>" onsubmit="return confirm('Удалить вопрос?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-danger btn-icon" aria-label="Удалить вопрос" title="Удалить вопрос">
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

        <?php if ($faqs === []): ?>
            <tr>
                <td colspan="4">Вопросов пока нет. Добавьте первый — он появится на главной.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>
<?= admin_render_pagination($pagination) ?>
