<?php
/**
 * Сертификат подарка.
 *
 * @var float $nominal
 * @var string|null $validUntil
 */
$nominal = (float) ($nominal ?? 0);
$validUntil = $validUntil ?? null;
$validLabel = $validUntil ? date('d.m.Y', strtotime((string) $validUntil)) : '—';
?>
<div class="holiday-certificate">
    <div class="holiday-certificate__top">GRAND DETAILING</div>
    <div class="holiday-certificate__amount"><?= e(price($nominal, '')) ?></div>
    <div class="holiday-certificate__bottom">
        <span>Действителен до <?= e($validLabel) ?></span>
        <span>Скидка от 20% до 30%</span>
    </div>
</div>
