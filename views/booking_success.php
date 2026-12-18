<?php
/**
 * Страница подтверждения онлайн-записи.
 *
 * @var string|null $title
 * @var string|null $holidayMessage
 */
$holidayMessage = $holidayMessage ?? null;
?>
<section class="section">
    <div class="container text-center">
        <h1>Спасибо! Заявка отправлена</h1>
        <p style="margin: 16px 0; color: var(--text-muted);">Мы получили вашу заявку и свяжемся с вами в ближайшее время, чтобы подтвердить запись.</p>
        <?php if (!empty($holidayMessage)): ?>
            <div class="flash holiday-booking-message" role="status"><?= e((string) $holidayMessage) ?></div>
        <?php endif; ?>
        <a href="<?= e(url('/')) ?>" class="btn btn-accent">На главную</a>
    </div>
</section>
