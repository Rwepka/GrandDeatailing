<?php
/**
 * Личный кабинет: «Мои подарки».
 *
 * @var array<string, mixed>|null $gift
 * @var array<int, array<string, mixed>> $certificates
 * @var array<string, mixed> $promo
 * @var bool $giftOpeningAvailable
 * @var string|null $giftOpeningDateLabel
 * @var string|null $flash
 */
$gift = $gift ?? null;
$certificates = $certificates ?? [];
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

                <?php if ($gift === null): ?>
                    <div class="gift-panel">
                        <p>Вы пока не участвуете в новогодней акции.</p>
                        <a href="<?= e(url('/booking')) ?>" class="btn btn-accent">Записаться</a>
                    </div>
                <?php else: ?>
                    <?php
                    $status = (string) ($gift['status'] ?? 'pending');
                    $verified = !empty($gift['user_verified_at']);
                    $cancelled = !empty($gift['cancelled_at']);
                    ?>
                    <div class="gift-panel">
                        <?php if ($cancelled): ?>
                            <h2>Участие отменено</h2>
                            <p>Подарок по этой заявке недоступен.</p>
                        <?php elseif ($status === 'gift_received'): ?>
                            <h2>Ваши новогодние сертификаты</h2>
                            <?php
                            $validUntil = $promo['ends_at'] ?? null;
                            $certificateClient = trim((string) ($gift['client_name'] ?? ''));
                            if ($certificateClient === '') {
                                $certificateClient = (string) (auth()['name'] ?? '');
                            }
                            $certificateList = $certificates ?? [];
                            ?>
                            <?php if ($certificateList === []): ?>
                                <p>Сертификаты появятся здесь после открытия конверта.</p>
                            <?php else: ?>
                                <?php foreach ($certificateList as $certificate): ?>
                                    <?php
                                    $nominal = (float) ($certificate['nominal'] ?? 0);
                                    $certificateNumber = (string) ($certificate['serial'] ?? '');
                                    require BASE_PATH . '/views/partials/holiday-certificate.php';
                                    ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <p class="gift-next">Назовите ID сертификата, ваше имя и телефон администратору при оплате. Сертификат можно передать другому человеку — скидку проведут по ID, имени и телефону владельца.</p>
                        <?php elseif (!$verified): ?>
                            <h2>Подарок ожидает подтверждения</h2>
                            <div class="gift-envelope is-closed">
                                <?php $open = false; require BASE_PATH . '/views/partials/holiday-envelope.php'; ?>
                            </div>
                            <p class="gift-next">Администратор должен подтвердить ваш профиль. После подтверждения конверт откроется.</p>
                        <?php elseif ($status === 'service_done' && !$giftOpeningAvailable): ?>
                            <h2>Подарок пока закрыт</h2>
                            <div class="gift-envelope is-closed">
                                <?php $open = false; require BASE_PATH . '/views/partials/holiday-envelope.php'; ?>
                            </div>
                            <p class="gift-next">
                                <?= $giftOpeningDateLabel !== null
                                    ? 'Сертификат можно будет открыть с ' . e($giftOpeningDateLabel) . '.'
                                    : 'Сертификат пока нельзя открыть.' ?>
                            </p>
                        <?php elseif ($status === 'service_done'): ?>
                            <h2>Ваш подарок готов</h2>
                            <p>Нажмите на конверт, чтобы получить сертификат.</p>
                            <form method="POST" action="<?= e(url('/cabinet/gifts/' . (int) $gift['id'] . '/open')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="gift-envelope" aria-label="Получить подарок">
                                    <?php $open = true; require BASE_PATH . '/views/partials/holiday-envelope.php'; ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <h2>Новогодний конверт</h2>
                            <div class="gift-envelope is-closed">
                                <?php $open = false; require BASE_PATH . '/views/partials/holiday-envelope.php'; ?>
                            </div>
                            <p class="gift-next">Подарок откроется после оказания услуги.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
