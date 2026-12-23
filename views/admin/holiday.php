<?php
/**
 * Админ-вкладка «Новогодняя акция».
 *
 * @var string $tab
 * @var array<string, mixed> $settings
 * @var array<string, mixed> $old
 * @var array<int, string> $errors
 * @var array<int, array<string, mixed>> $participants
 * @var array<int, array<string, mixed>> $registered
 * @var array<int, array<string, mixed>> $certificates
 * @var array<string, int> $counts
 * @var array{phone: string, password: string}|null $tempPassword
 * @var string|null $flash
 */
$tab = $tab ?? 'settings';
$settings = $settings ?? [];
$old = $old ?? [];
$errors = $errors ?? [];
$participants = $participants ?? [];
$registered = $registered ?? [];
$certificates = $certificates ?? [];
$counts = $counts ?? [];
$tempPassword = $tempPassword ?? null;
$flash = $flash ?? null;
$statusLabels = [
    'pending' => 'Оставил заявку',
    'service_done' => 'Услуга оказана',
    'gift_received' => 'Получил подарок',
];
$tabs = [
    'settings' => 'Условия акции',
    'participants' => 'Участники',
    'registered' => 'Зарегистрированные',
    'certificates' => 'Сертификаты',
];
$value = $old !== [] ? $old : $settings;
$isActive = (int) ($value['is_active'] ?? 0) === 1;
?>
<h1>Новогодняя акция</h1>

<?php if ($flash !== null): ?>
    <div class="flash" role="status"><?= e((string) $flash) ?></div>
<?php endif; ?>

<?php if ($tempPassword !== null): ?>
    <div class="flash holiday-temp-password" role="status">
        <strong>Временный пароль для клиента:</strong>
        <span><?= e((string) ($tempPassword['phone'] ?? '')) ?></span>
        <code><?= e((string) ($tempPassword['password'] ?? '')) ?></code>
        <button type="button" class="btn btn-outline btn-sm" data-copy-temp-password>Скопировать</button>
        <small>Сообщите пароль клиенту. При первом входе он должен будет сменить пароль.</small>
    </div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="form-errors" role="alert">
        <strong>Пожалуйста, исправьте ошибки:</strong>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e((string) $error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<nav class="holiday-tabs" aria-label="Разделы новогодней акции">
    <?php foreach ($tabs as $key => $label): ?>
        <a href="<?= e(url('/admin/holiday?tab=' . $key)) ?>" class="btn btn-outline<?= $tab === $key ? ' is-active' : '' ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>>
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($tab === 'settings'): ?>
    <div class="card">
        <form method="POST" action="<?= e(url('/admin/holiday/settings')) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="field-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_active" value="1"<?= $isActive ? ' checked' : '' ?>>
                    <span class="checkbox-ui" aria-hidden="true"></span>
                    <span>Акция активна</span>
                </label>
            </div>

            <div class="field-group">
                <label for="holiday-title">Заголовок</label>
                <input type="text" name="title" id="holiday-title" maxlength="255" value="<?= e((string) ($value['title'] ?? '')) ?>">
            </div>

            <div class="field-group">
                <label for="holiday-text">Текст</label>
                <textarea name="text" id="holiday-text" rows="6" maxlength="10000"><?= e((string) ($value['text'] ?? '')) ?></textarea>
            </div>

            <div class="holiday-settings-grid">
                <div class="field-group">
                    <label for="holiday-min">Минимальная сумма участия, ₽</label>
                    <input type="number" name="min_amount" id="holiday-min" min="0" step="0.01" value="<?= e((string) ($value['min_amount'] ?? '0')) ?>">
                </div>
                <div class="field-group">
                    <label for="holiday-limit">Лимит подтверждённых участников</label>
                    <input type="number" name="participant_limit" id="holiday-limit" min="1" step="1" value="<?= e((string) ($value['participant_limit'] ?? '50')) ?>">
                </div>
                <div class="field-group">
                    <label for="holiday-start">Дата начала акции</label>
                    <input type="date" name="starts_at" id="holiday-start" value="<?= e((string) ($value['starts_at'] ?? '')) ?>">
                </div>
                <div class="field-group">
                    <label for="holiday-end">Дата окончания акции <small>(«Действителен до»)</small></label>
                    <input type="date" name="ends_at" id="holiday-end" value="<?= e((string) ($value['ends_at'] ?? '')) ?>">
                </div>
                <div class="field-group">
                    <label for="holiday-gift-open">Дата открытия сертификатов</label>
                    <input type="date" name="gifts_open_at" id="holiday-gift-open" value="<?= e((string) ($value['gifts_open_at'] ?? '')) ?>">
                </div>
            </div>

            <p class="holiday-hint">Не подтверждённые администратором участники не входят в лимит и не являются кандидатами на сертификат. Показ блока — только на главной странице в период акции.</p>
            <p class="holiday-hint">До даты открытия сертификатов подарочный конверт остаётся закрытым даже после оказания услуги. Дата должна входить в период акции.</p>

            <button type="submit" class="btn btn-accent">Сохранить</button>
        </form>
    </div>
<?php elseif ($tab === 'participants'): ?>
    <p class="holiday-hint">Все участники акции, включая гостей без аккаунта. Кнопка «Подтвердить» создаёт клиента (если его нет) и верифицирует профиль.</p>
    <?php if ($participants === []): ?>
        <p>Участников пока нет.</p>
    <?php else: ?>
        <div class="table-responsive admin-cards-wrap">
            <table class="admin-table admin-table-cards">
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Дата</th>
                        <th>Имя и телефон</th>
                        <th>Заявка</th>
                        <th>Сумма</th>
                        <th>Регистрация</th>
                        <th>Статус</th>
                        <th>Действие</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($participants as $index => $participant): ?>
                        <?php
                        $hasUser = !empty($participant['user_id']);
                        $verified = !empty($participant['user_verified_at']);
                        $registrationLabel = !$hasUser ? 'Не зарегистрирован' : ($verified ? 'Подтверждён' : 'Не подтверждён');
                        $status = (string) ($participant['status'] ?? 'pending');
                        ?>
                        <tr>
                            <td data-label="№"><?= e((string) ($index + 1)) ?></td>
                            <td data-label="Дата"><?= e((string) ($participant['created_at'] ?? '')) ?></td>
                            <td data-label="Имя и телефон">
                                <?= e((string) ($participant['client_name'] ?? '')) ?><br>
                                <small><?= e((string) ($participant['phone'] ?? '')) ?></small>
                            </td>
                            <td data-label="Заявка"><?= $participant['booking_id'] ? '№ ' . e((string) $participant['booking_id']) : '—' ?></td>
                            <td data-label="Сумма"><?= e(price((float) ($participant['amount'] ?? 0), '')) ?></td>
                            <td data-label="Регистрация">
                                <span class="badge <?= $verified ? 'badge-done' : 'badge-in_work' ?>"><?= e($registrationLabel) ?></span>
                            </td>
                            <td data-label="Статус"><?= e($statusLabels[$status] ?? $status) ?></td>
                            <td class="actions" data-label="Действие">
                                <?php if (!$verified): ?>
                                    <form method="POST" action="<?= e(url('/admin/holiday/participants/' . (int) $participant['id'] . '/confirm')) ?>" class="inline-form">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-accent btn-sm">Подтвердить</button>
                                    </form>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
<?php elseif ($tab === 'registered'): ?>
    <div class="holiday-counter">
        <strong>Подтверждённых участников: <?= e((string) ($counts['confirmed'] ?? 0)) ?> / <?= e((string) ($settings['participant_limit'] ?? 0)) ?></strong>
        <span>Неподтверждённых: <?= e((string) ($counts['unconfirmed'] ?? 0)) ?></span>
        <span>Получили подарок: <?= e((string) count(array_filter($registered, static fn (array $p): bool => ($p['status'] ?? '') === 'gift_received'))) ?></span>
        <span>Осталось сертификатов: <?= e((string) ($counts['cert_remaining'] ?? 0)) ?></span>
    </div>
    <?php if ($registered === []): ?>
        <p>Подтверждённых участников пока нет.</p>
    <?php else: ?>
        <ol class="holiday-registered-list">
            <?php foreach ($registered as $participant): ?>
                <?php $status = (string) ($participant['status'] ?? 'pending'); ?>
                <li>
                    <div>
                        <strong><?= e((string) ($participant['user_name'] ?? $participant['client_name'] ?? '')) ?></strong>
                        <span><?= e((string) ($participant['phone'] ?? '')) ?></span>
                    </div>
                    <div>
                        <span class="badge badge-<?= e($status) ?>"><?= e($statusLabels[$status] ?? $status) ?></span>
                        <?php if ($status === 'gift_received'): ?>
                            <span>Номинал: <?= e(price((float) ($participant['gift_amount'] ?? 0), '')) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?= $participant['booking_id'] ? 'Заявка № ' . e((string) $participant['booking_id']) : '—' ?>
                        <?= e(price((float) ($participant['amount'] ?? 0), '')) ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
<?php elseif ($tab === 'certificates'): ?>
    <div class="holiday-counter">
        <strong>Всего сертификатов: <?= e((string) ($counts['cert_total'] ?? 0)) ?></strong>
        <span>Осталось: <?= e((string) ($counts['cert_remaining'] ?? 0)) ?></span>
    </div>
    <p class="holiday-hint">Количество экземпляров задаёт администратор. Остаток уменьшается только при выдаче подарка.</p>
    <div class="holiday-certificate-actions"><button type="button" class="btn btn-accent" data-certificate-modal-open>Добавить</button></div>
    <?php if ($certificates === []): ?>
        <p>Сертификатов пока нет.</p>
    <?php else: ?>
        <div class="table-responsive admin-cards-wrap">
            <table class="admin-table admin-table-cards">
                <thead>
                    <tr>
                        <th>Номинал</th>
                        <th>Количество</th>
                        <th>Остаток</th>
                        <th>Добавлено/обновлено</th>
                        <th>Действие</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($certificates as $certificate): ?>
                        <?php $remaining = (int) ($certificate['remaining'] ?? 0); ?>
                        <tr>
                            <td data-label="Номинал"><?= e(price((float) ($certificate['nominal'] ?? 0), '')) ?></td>
                            <td data-label="Количество"><?= e((string) ($certificate['quantity'] ?? 0)) ?></td>
                            <td data-label="Остаток">
                                <?php if ($remaining > 0): ?>
                                    <?= e((string) $remaining) ?>
                                <?php else: ?>
                                    <span class="badge badge-cancelled">Нет в наличии</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Обновлено"><?= e((string) ($certificate['updated_at'] ?? $certificate['created_at'] ?? '')) ?></td>
                            <td data-label="Действие" class="actions">
                                <form method="POST"
                                      action="<?= e(url('/admin/holiday/certificates/' . (int) $certificate['id'] . '/delete')) ?>"
                                      class="inline-form"
                                      onsubmit="return confirm('Удалить сертификат?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <div class="modal-overlay" id="certificate-modal" hidden>
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="certificate-modal-title" tabindex="-1">
            <h2 id="certificate-modal-title">Добавить сертификат</h2>
            <form method="POST" action="<?= e(url('/admin/holiday/certificates')) ?>">
                <?= csrf_field() ?>
                <div class="field-group">
                    <label for="certificate-nominal">Номинал, ₽</label>
                    <input type="number" name="nominal" id="certificate-nominal" min="1" step="0.01" required>
                </div>
                <div class="field-group">
                    <label for="certificate-quantity">Количество</label>
                    <input type="number" name="quantity" id="certificate-quantity" min="1" step="1" required>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-outline" data-certificate-modal-close>Отмена</button>
                    <button type="submit" class="btn btn-accent">Добавить</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
