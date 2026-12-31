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
 * @var array<int, array<string, mixed>> $ranges
 * @var array<int, int> $certCounts
 * @var array<string, mixed> $redeemedPagination
 * @var string $lookupNumber
 * @var array<string, mixed>|null $lookupCertificate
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
$ranges = $ranges ?? [];
$certCounts = $certCounts ?? [];
$redeemedPagination = $redeemedPagination ?? ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => 10, 'pages' => 1, 'from' => 0, 'to' => 0];
$lookupNumber = $lookupNumber ?? '';
$lookupCertificate = $lookupCertificate ?? null;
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
    'redeem' => 'Списание сертификатов',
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
                    <label>Общий лимит сертификатов</label>
                    <p class="holiday-hint">Суммарное количество по всем номиналам на вкладке «Сертификаты».</p>
                </div>
                <div class="field-group">
                    <label for="holiday-certificate-limit">Максимум сертификатов на одного клиента</label>
                    <input type="number" name="certificate_limit" id="holiday-certificate-limit" min="1" max="1000" step="1" value="<?= e((string) ($value['certificate_limit'] ?? '7')) ?>">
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

            <p class="holiday-hint">Личный лимит объединяет сертификаты по всем заявкам клиента за всю акцию. Аннулированные экземпляры не расходуют его. Показ блока — только на главной странице в период акции.</p>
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
        <strong>Подтверждённых участников: <?= e((string) ($counts['confirmed'] ?? 0)) ?></strong>
        <span>Сертификатов всего: <?= e((string) ($counts['cert_total'] ?? 0)) ?></span>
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
                            <span>Сертификатов: <?= e((string) ($certCounts[(int) $participant['id']] ?? 0)) ?></span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?= $participant['booking_id'] ? 'Заявка № ' . e((string) $participant['booking_id']) : '—' ?>
                        <?= e(price((float) ($participant['amount'] ?? 0), '')) ?>
                    </div>
                    <div>
                        <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/holiday?tab=registered&participant=' . (int) $participant['id'] . '#participant-certificates')) ?>">Просмотреть сертификаты</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <?php if (($viewParticipant ?? null) !== null): ?>
        <div class="card" id="participant-certificates">
            <h2>Сертификаты клиента <?= e((string) ($viewParticipant['user_name'] ?? $viewParticipant['client_name'] ?? '')) ?></h2>
            <p class="holiday-hint">Заявка № <?= e((string) ($viewParticipant['booking_id'] ?? '—')) ?>. Номиналы скрыты до нажатия на иконку глаза.</p>
            <?php if (($viewParticipantCertificates ?? []) === []): ?>
                <p>За этой заявкой пока не закреплены сертификаты.</p>
            <?php else: ?>
                <div class="table-responsive admin-cards-wrap">
                    <table class="admin-table admin-table-cards">
                        <caption class="visually-hidden">Сертификаты клиента</caption>
                        <thead><tr><th>Случайный номер</th><th>Внутренний ID</th><th>Статус</th><th>Номинал</th><th>Показать</th></tr></thead>
                        <tbody>
                        <?php foreach ($viewParticipantCertificates as $certificate): ?>
                            <tr>
                                <td data-label="Случайный номер"><?= e((string) ($certificate['public_number'] ?? '')) ?></td>
                                <td data-label="Внутренний ID"><?= e((string) ($certificate['serial'] ?? '')) ?></td>
                                <td data-label="Статус"><?= e((string) ($certificate['status'] ?? '')) ?></td>
                                <td data-label="Номинал">
                                    <span data-certificate-nominal data-nominal="<?= e(price((float) ($certificate['nominal'] ?? 0), '')) ?>">••••••</span>
                                </td>
                                <td class="actions" data-label="Показать">
                                    <button type="button" class="btn btn-outline btn-icon" data-toggle-nominal aria-label="Показать номинал" aria-pressed="false" title="Показать номинал">
                                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path d="m3 3 18 18"/></svg>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php elseif ($tab === 'certificates'): ?>
    <div class="card">
        <h2>Диапазоны сумм</h2>
        <p class="holiday-hint">Сколько сертификатов будет закреплено за клиентом по этой заявке. Срабатывает диапазон с максимальной суммой «от», не превышающей сумму заявки. Фактическое количество ограничено остатком личного лимита; если диапазоны не заданы — закрепляется один сертификат.</p>
        <?php if ($ranges === []): ?>
            <p>Диапазоны не заданы — каждому участнику выдаётся один сертификат.</p>
        <?php else: ?>
            <div class="table-responsive admin-cards-wrap">
                <table class="admin-table admin-table-cards">
                    <thead>
                        <tr>
                            <th>Сумма заявки от</th>
                            <th>Сертификатов</th>
                            <th>Действие</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ranges as $range): ?>
                            <tr>
                                <td data-label="Сумма от"><?= e(price((float) ($range['min_amount'] ?? 0), '')) ?></td>
                                <td data-label="Сертификатов"><?= e((string) ($range['certificates_count'] ?? 0)) ?></td>
                                <td data-label="Действие" class="actions">
                                    <form method="POST"
                                          action="<?= e(url('/admin/holiday/ranges/' . (int) $range['id'] . '/delete')) ?>"
                                          class="inline-form"
                                          onsubmit="return confirm('Удалить диапазон?');">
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
        <form method="POST" action="<?= e(url('/admin/holiday/ranges')) ?>" class="holiday-range-form">
            <?= csrf_field() ?>
            <div class="field-group">
                <label for="range-min">Сумма заявки от, ₽</label>
                <input type="number" name="min_amount" id="range-min" min="0" step="0.01" required>
            </div>
            <div class="field-group">
                <label for="range-count">Сертификатов</label>
                <input type="number" name="certificates_count" id="range-count" min="1" step="1" required>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-accent">Добавить диапазон</button>
            </div>
        </form>
    </div>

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
<?php elseif ($tab === 'redeem'): ?>
    <div class="card">
        <h2>Списать сертификат</h2>
        <p class="holiday-hint">Клиент называет случайный номер сертификата от 1 до 50. Введите его — данные владельца отобразятся ниже. Сверьте их с клиентом и подтвердите списание. Списанный сертификат нельзя использовать повторно.</p>
        <form method="GET" action="<?= e(url('/admin/holiday')) ?>" class="holiday-redeem-lookup">
            <input type="hidden" name="tab" value="redeem">
            <div class="field-group">
                <label for="redeem-public-number">Случайный номер сертификата</label>
                <input type="number" name="public_number" id="redeem-public-number" min="1" max="50" step="1" placeholder="Например, 17" value="<?= e($lookupNumber ?? '') ?>" required>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-outline">Найти</button>
            </div>
        </form>
    </div>

    <?php
    $lookupNumber = $lookupNumber ?? '';
    $lookupCertificate = $lookupCertificate ?? null;
    ?>
    <?php if ($lookupNumber !== ''): ?>
        <?php if ($lookupCertificate === null): ?>
            <div class="form-errors" role="alert">Сертификат со случайным номером «<?= e($lookupNumber) ?>» не найден.</div>
        <?php else: ?>
            <?php
            $lookupStatus = (string) ($lookupCertificate['status'] ?? 'active');
            $alreadyRedeemed = $lookupStatus === 'redeemed';
            $alreadyExpired = $lookupStatus === 'expired';
            $alreadyCancelled = $lookupStatus === 'cancelled' || !empty($lookupCertificate['participation_cancelled_at']);
            $isReserved = $lookupStatus === 'reserved';
            ?>
            <div class="card">
                <h2>Сертификат № <?= e((string) ($lookupCertificate['public_number'] ?? '')) ?></h2>
                <p class="holiday-hint">Внутренний ID: <?= e((string) ($lookupCertificate['serial'] ?? '')) ?></p>
                <div class="holiday-counter">
                    <strong>Номинал: <?= e(price((float) ($lookupCertificate['nominal'] ?? 0), '')) ?></strong>
                    <?php if ($alreadyRedeemed): ?>
                        <span class="badge badge-cancelled">Списан <?= e(date('d.m.Y H:i', strtotime((string) ($lookupCertificate['redeemed_at'] ?? '')))) ?></span>
                    <?php elseif ($alreadyExpired): ?>
                        <span class="badge badge-cancelled">Срок действия истёк</span>
                    <?php elseif ($alreadyCancelled): ?>
                        <span class="badge badge-cancelled">Аннулирован</span>
                    <?php elseif ($isReserved): ?>
                        <span class="badge badge-in_work">Закреплён, конверт закрыт</span>
                    <?php else: ?>
                        <span class="badge badge-done">Активен</span>
                    <?php endif; ?>
                </div>
                <p>
                    Владелец: <strong><?= e((string) ($lookupCertificate['client_name'] ?? '')) ?></strong><br>
                    Телефон: <strong><?= e((string) ($lookupCertificate['phone'] ?? '')) ?></strong>
                </p>
                <?php if ($alreadyRedeemed): ?>
                    <p class="holiday-hint">Этот сертификат уже списан и не может быть использован повторно.</p>
                <?php elseif ($alreadyExpired): ?>
                    <p class="holiday-hint">Срок действия сертификата истёк вместе с окончанием акции. Списание невозможно.</p>
                <?php elseif ($alreadyCancelled): ?>
                    <p class="holiday-hint">Сертификат аннулирован вместе с отменой заявки. Списание невозможно.</p>
                <?php elseif ($isReserved): ?>
                    <p class="holiday-hint">Клиент ещё не открыл конверт. Списание станет доступно после открытия.</p>
                <?php else: ?>
                    <form method="POST" action="<?= e(url('/admin/holiday/certificates/redeem')) ?>" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="public_number" value="<?= e((string) ($lookupCertificate['public_number'] ?? '')) ?>">
                        <div class="form-actions">
                            <button type="submit" class="btn btn-accent" onclick="return confirm('Списать сертификат № <?= e((string) ($lookupCertificate['public_number'] ?? '')) ?> на <?= e(price((float) ($lookupCertificate['nominal'] ?? 0), '')) ?>?');">Списать</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="holiday-counter">
        <strong>Списано сертификатов: <?= e((string) ($counts['cert_redeemed'] ?? 0)) ?></strong>
        <span>Истекло: <?= e((string) ($counts['cert_expired'] ?? 0)) ?></span>
    </div>
    <?php if (($redeemedPagination['items'] ?? []) === []): ?>
        <p>Списаний пока нет.</p>
    <?php else: ?>
        <?= admin_render_pagination($redeemedPagination) ?>
        <div class="table-responsive admin-cards-wrap">
            <table class="admin-table admin-table-cards">
                <thead>
                    <tr>
                        <th>Случайный номер</th>
                        <th>Внутренний ID</th>
                        <th>Номинал</th>
                        <th>Владелец</th>
                        <th>Статус</th>
                        <th>Кем</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($redeemedPagination['items'] as $entry): ?>
                        <?php
                        $entryExpired = ($entry['status'] ?? '') === 'expired';
                        $entryCancelled = ($entry['status'] ?? '') === 'cancelled';
                        ?>
                        <tr>
                            <td data-label="Случайный номер"><?= e((string) ($entry['public_number'] ?? '')) ?></td>
                            <td data-label="Внутренний ID"><?= e((string) ($entry['serial'] ?? '')) ?></td>
                            <td data-label="Номинал"><?= e(price((float) ($entry['nominal'] ?? 0), '')) ?></td>
                            <td data-label="Владелец">
                                <?= e((string) ($entry['client_name'] ?? '')) ?><br>
                                <small><?= e((string) ($entry['phone'] ?? '')) ?></small>
                            </td>
                            <td data-label="Статус">
                                <?php if ($entryExpired): ?>
                                    <span class="badge badge-cancelled">Истёк <?= e(date('d.m.Y H:i', strtotime((string) ($entry['expired_at'] ?? '')))) ?></span>
                                <?php elseif ($entryCancelled): ?>
                                    <span class="badge badge-cancelled">Аннулирован <?= e(date('d.m.Y H:i', strtotime((string) ($entry['cancelled_at'] ?? '')))) ?></span>
                                <?php else: ?>
                                    <span class="badge badge-done">Списан <?= e(date('d.m.Y H:i', strtotime((string) ($entry['redeemed_at'] ?? '')))) ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Кем"><?= e((string) ($entry['redeemed_by_name'] ?? '—')) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= admin_render_pagination($redeemedPagination) ?>
    <?php endif; ?>
<?php endif; ?>
