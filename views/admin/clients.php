<?php
/**
 * Список клиентов в админ-панели.
 *
 * @var array<int, array<string, mixed>> $clients
 * @var string $title
 * @var string|null $flash
 */
$clients = $clients ?? [];
$flash = $flash ?? null;
$pagination = $pagination ?? [];
?>
<h1>Клиенты</h1>

<?php if (!empty($flash)): ?>
    <div class="flash" role="status"><?= e((string) $flash) ?></div>
<?php endif; ?>

<?php if (empty($clients)): ?>
    <p>Клиентов пока нет</p>
<?php else: ?>
    <input type="text" class="table-search" placeholder="Поиск: имя, телефон, email..." data-table-search="#clients-table">
    <div class="admin-pagination-top"><?= admin_render_pagination($pagination) ?></div>
    <div class="table-responsive admin-cards-wrap">
    <table class="admin-table admin-table-cards" id="clients-table">
        <caption class="visually-hidden">Клиенты</caption>
        <thead>
            <tr>
                <th scope="col">№</th>
                <th scope="col">Имя</th>
                <th scope="col">Телефон</th>
                <th scope="col">Email</th>
                <th scope="col">Автомобили</th>
                <th scope="col">Заявки</th>
                <th scope="col">Статус</th>
                <th scope="col">Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($clients as $client): ?>
                <?php $isVerified = !empty($client['verified_at']); ?>
                <tr>
                    <td data-label="№"><?= e($client['id']) ?></td>
                    <td data-label="Имя"><?= e((string) ($client['name'] ?? '')) ?></td>
                    <td data-label="Телефон"><?= e((string) ($client['phone'] ?? '')) ?></td>
                    <td data-label="Email"><?= e((string) ($client['email'] ?? '')) ?></td>
                    <td data-label="Автомобили"><?= e((string) ($client['cars_count'] ?? 0)) ?></td>
                    <td data-label="Заявки"><?= e((string) ($client['bookings_count'] ?? 0)) ?></td>
                    <td data-label="Статус">
                        <?php if ($isVerified): ?>
                            <span class="badge badge-done">Подтверждён</span>
                        <?php else: ?>
                            <span class="badge badge-in_work">Не подтверждён</span>
                        <?php endif; ?>
                    </td>
                    <td class="actions" data-label="Действия">
                        <?php if (!$isVerified): ?>
                            <form method="POST" action="<?= e(url('/admin/clients/' . $client['id'] . '/verify')) ?>" class="inline-form">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-accent btn-sm">Подтвердить</button>
                            </form>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline btn-sm js-reset-password"
                                data-reset-url="<?= e(url('/admin/clients/' . $client['id'] . '/reset-password')) ?>"
                                data-client-name="<?= e((string) ($client['name'] ?? '')) ?>">Сбросить пароль</button>
                        <form method="POST" action="<?= e(url('/admin/clients/' . $client['id'] . '/delete')) ?>" class="inline-form" onsubmit="return confirm('Удалить клиента? Действие необратимо.');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger btn-icon" aria-label="Удалить клиента" title="Удалить клиента">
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
        </tbody>
    </table>
    </div>
<?php endif; ?>

<?= admin_render_pagination($pagination) ?>

<div class="modal-overlay" id="reset-password-modal" hidden>
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="reset-password-title" tabindex="-1">
        <h2 id="reset-password-title">Сбросить пароль?</h2>
        <p class="modal-warning" id="reset-password-subject"></p>
        <p>Текущий пароль клиента перестанет действовать. Будет сгенерирован новый временный пароль, и клиенту придётся сменить его при следующем входе.</p>
        <p class="reset-countdown" id="reset-password-countdown" aria-live="polite"></p>
        <form method="POST" action="" id="reset-password-form">
            <?= csrf_field() ?>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" id="reset-password-cancel">Отмена</button>
                <button type="submit" class="btn btn-danger" id="reset-password-confirm" disabled>Подтвердить</button>
            </div>
        </form>
    </div>
</div>
