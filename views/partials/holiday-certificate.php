<?php
/**
 * Сертификат подарка.
 *
 * @var float $nominal
 * @var string|null $validUntil
 * @var string|null $certificateClient
 * @var string|null $certificateNumber
 * @var string $certificateStatus
 */
$nominal = (float) ($nominal ?? 0);
$validUntil = $validUntil ?? null;
$validLabel = $validUntil ? date('d.m.Y', strtotime((string) $validUntil)) : '—';
$certificateClient = (string) ($certificateClient ?? '');
$certificateNumber = (string) ($certificateNumber ?? '');
$certificateStatus = (string) ($certificateStatus ?? 'active');
?>
<div class="holiday-certificate<?= $certificateStatus === 'redeemed' ? ' is-redeemed' : '' ?>">
    <div class="holiday-certificate__header">
        <div class="holiday-certificate__head">
            <span class="holiday-certificate__brand">GRAND DETAILING</span>
            <?php if ($certificateNumber !== ''): ?>
                <span class="holiday-certificate__number">№ <?= e($certificateNumber) ?></span>
            <?php endif; ?>
        </div>
        <?php if ($certificateClient !== ''): ?>
            <div class="holiday-certificate__client">Клиент: <?= e($certificateClient) ?></div>
        <?php endif; ?>
    </div>
    <div class="holiday-certificate__amount"><?= e(price($nominal, '')) ?></div>
    <div class="holiday-certificate__bottom">
        <span>Действителен до <?= e($validLabel) ?></span>
        <span>Скидка от 20% до 30%</span>
    </div>
    <?php if ($certificateStatus === 'redeemed'): ?>
        <div class="holiday-certificate__redeemed" role="status">Сертификат списан</div>
    <?php endif; ?>
</div>
