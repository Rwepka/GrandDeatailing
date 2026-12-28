<?php
/**
 * Публичное новогоднее модальное окно (только главная).
 *
 * @var array<string, mixed> $holidayPromo
 */
$promo = $holidayPromo ?? [];
?>
<div class="holiday-modal" id="holiday-modal" hidden>
    <div class="holiday-modal-backdrop" data-holiday-close></div>
    <div class="holiday-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="holiday-modal-title" tabindex="-1">
        <div class="holiday-tree-bg" aria-hidden="true">
            <div class="holiday-tree-bg__star">✦</div>
            <div class="holiday-tree-bg__body"></div>
        </div>
        <div class="holiday-snowfall" aria-hidden="true"></div>
        <button type="button" class="holiday-modal-x" aria-label="Закрыть" data-holiday-close>×</button>
        <h2 id="holiday-modal-title"><?= e((string) ($promo['title'] ?? 'Новогодняя акция')) ?></h2>
        <div class="holiday-modal-text"><?= nl2br(e((string) ($promo['text'] ?? ''))) ?></div>
        <p class="holiday-modal-min">Минимальная сумма заказа: <strong><?= e(price((float) ($promo['min_amount'] ?? 0))) ?></strong></p>
        <div class="holiday-modal-actions">
            <a href="<?= e(url('/booking')) ?>" class="btn btn-accent" data-holiday-cta>Записаться</a>
            <a href="<?= e(url('/promo-rules')) ?>" class="btn btn-outline">Правила акции</a>
            <button type="button" class="btn btn-outline" data-holiday-close>Закрыть</button>
        </div>
    </div>
</div>
