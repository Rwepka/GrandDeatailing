<?php
/**
 * Личный кабинет: подарки по всем заявкам клиента.
 *
 * @var array<int, array<string, mixed>> $gifts
 * @var array<int, array<int, array<string, mixed>>> $certificatesByParticipant
 * @var array<string, mixed> $promo
 * @var bool $giftOpeningAvailable
 * @var string|null $giftOpeningDateLabel
 * @var string|null $flash
 */
$gifts = $gifts ?? [];
$certificatesByParticipant = $certificatesByParticipant ?? [];
$promo = $promo ?? [];
$giftOpeningAvailable = $giftOpeningAvailable ?? true;
$giftOpeningDateLabel = $giftOpeningDateLabel ?? null;
$flash = $flash ?? null;
$crumbs = [
    ['label' => 'Личный кабинет', 'url' => url('/cabinet')],
    ['label' => 'Мои подарки'],
];
?>
<section class="section">
    <div class="container">
        <?php require BASE_PATH . '/views/partials/breadcrumbs.php'; ?>
        <div class="cabinet-layout">
            <?php $active = 'gifts'; require BASE_PATH . '/views/cabinet/_sidebar.php'; ?>
            <div class="cabinet-content">
                <h1>Мои подарки</h1>
                <?php if (!empty($flash)): ?>
                    <div class="flash" role="status"><?= e((string) $flash) ?></div>
                <?php endif; ?>

                <?php if ($gifts === []): ?>
                    <div class="gift-panel">
                        <p>Вы пока не участвуете в новогодней акции.</p>
                        <a href="<?= e(url('/booking')) ?>" class="btn btn-accent">Записаться</a>
                    </div>
                <?php else: ?>
                    <?php foreach ($gifts as $gift): ?>
                        <?php
                        $status = (string) ($gift['status'] ?? 'pending');
                        $verified = !empty($gift['user_verified_at']);
                        $cancelled = !empty($gift['cancelled_at']);
                        $certificates = $certificatesByParticipant[(int) $gift['id']] ?? [];
                        ?>
                        <div class="gift-panel">
                            <?php if (!empty($gift['booking_id'])): ?>
                                <p class="gift-booking">Заявка № <?= e((string) $gift['booking_id']) ?></p>
                            <?php endif; ?>
                            <?php if ($cancelled): ?>
                                <h2>Участие отменено</h2>
                                <p>Закреплённые сертификаты аннулированы, конверты по этой заявке недоступны.</p>
                            <?php elseif ($status === 'gift_received'): ?>
                                <h2>Ваши новогодние сертификаты</h2>
                                <?php
                                $validUntil = $promo['ends_at'] ?? null;
                                $certificateClient = trim((string) ($gift['client_name'] ?? ''));
                                if ($certificateClient === '') {
                                    $certificateClient = (string) (auth()['name'] ?? '');
                                }
                                ?>
                                <?php if ($certificates === []): ?>
                                    <p>Сертификаты появятся здесь после открытия конвертов.</p>
                                <?php else: ?>
                                    <div class="gift-certificates">
                                        <?php foreach ($certificates as $certificate): ?>
                                            <?php
                                            $nominal = (float) ($certificate['nominal'] ?? 0);
                                            $certificateNumber = (string) ($certificate['public_number'] ?? '');
                                            $certificateStatus = (string) ($certificate['status'] ?? 'active');
                                            require BASE_PATH . '/views/partials/holiday-certificate.php';
                                            ?>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <p class="gift-next">Назовите случайный номер сертификата, ваше имя и телефон администратору при оплате. Сертификат можно передать другому человеку.</p>
                            <?php elseif (!$verified): ?>
                                <h2>Подарок ожидает подтверждения</h2>
                                <div class="gift-envelope is-closed">
                                    <?php $open = false; require BASE_PATH . '/views/partials/holiday-envelope.php'; ?>
                                </div>
                                <p class="gift-next">После подтверждения администратором здесь появятся ваши закрытые конверты.</p>
                            <?php else: ?>
                                <h2><?= $status === 'service_done' && $giftOpeningAvailable ? 'Ваши подарки готовы' : 'Ваши новогодние конверты' ?></h2>
                                <?php if ($certificates === []): ?>
                                    <p>Достигнут личный лимит сертификатов или номиналы временно закончились. По вопросам выдачи обратитесь к администратору.</p>
                                <?php else: ?>
                                    <div class="gift-envelopes">
                                        <?php foreach ($certificates as $certificate): ?>
                                            <div class="gift-envelope-card">
                                                <span class="gift-envelope-card__number">№ <?= e((string) ($certificate['public_number'] ?? '')) ?></span>
                                                <div class="gift-envelope is-closed">
                                                    <?php $open = false; require BASE_PATH . '/views/partials/holiday-envelope.php'; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if ($status === 'service_done' && !$giftOpeningAvailable): ?>
                                        <p class="gift-next"><?= $giftOpeningDateLabel !== null ? 'Сертификаты можно будет открыть с ' . e($giftOpeningDateLabel) . '.' : 'Сертификаты пока нельзя открыть.' ?></p>
                                    <?php elseif ($status === 'service_done'): ?>
                                        <p>Номера уже закреплены за вами. Откройте конверты, чтобы узнать номиналы.</p>
                                        <form method="POST" action="<?= e(url('/cabinet/gifts/' . (int) $gift['id'] . '/open')) ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-accent">Открыть конверты</button>
                                        </form>
                                    <?php else: ?>
                                        <p class="gift-next">Номера уже закреплены за вами. Конверты можно будет открыть после оказания услуги<?= $giftOpeningDateLabel !== null ? ', не раньше ' . e($giftOpeningDateLabel) : '' ?>.</p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
