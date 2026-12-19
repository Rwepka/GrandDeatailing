<?php
/**
 * Конверт подарка.
 *
 * @var bool $open
 */
$open = $open ?? false;
?>
<svg class="gift-envelope__svg" viewBox="<?= $open ? '20 8 240 184' : '20 46 240 146' ?>" role="img" aria-label="Новогодний конверт с красным бантом">
    <rect x="20" y="62" width="240" height="130" rx="10" fill="#0f3b2e"/>
    <rect x="20" y="62" width="240" height="130" rx="10" fill="none" stroke="#07271f" stroke-width="3"/>
    <path d="M22 70 140 150 258 70" fill="#145a43" stroke="#0b2f24" stroke-width="3"/>
    <path d="M22 190 108 134M258 190 172 134" stroke="#0b2f24" stroke-width="3"/>
    <?php if ($open): ?>
        <path d="M20 64 140 8 260 64 140 126Z" fill="#145a43" stroke="#0b2f24" stroke-width="3"/>
        <path d="M20 64 140 126 260 64" fill="none" stroke="#07271f" stroke-width="3"/>
    <?php endif; ?>
    <g transform="translate(140 82)">
        <path d="M0 0C-26-36-70-28-62-2-56 20-18 16 0 0Z" fill="#b91c1c" stroke="#7f1d1d" stroke-width="3"/>
        <path d="M0 0C26-36 70-28 62-2 56 20 18 16 0 0Z" fill="#b91c1c" stroke="#7f1d1d" stroke-width="3"/>
        <path d="M-4 3-38 34M4 3 38 34" fill="none" stroke="#7f1d1d" stroke-width="5" stroke-linecap="round"/>
        <circle cx="0" cy="0" r="12" fill="#dc2626" stroke="#7f1d1d" stroke-width="3"/>
    </g>
</svg>
