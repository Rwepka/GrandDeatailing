// GRAND DETAILING — новогодняя акция: публичное окно и конверт.
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('holiday-modal');

    if (modal) {
        const dialog = modal.querySelector('.holiday-modal-dialog');
        const closeButtons = modal.querySelectorAll('[data-holiday-close]');
        const focusableSelector = 'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])';
        const lastFocused = document.activeElement;

        const closeModal = () => {
            modal.hidden = true;
            document.body.classList.remove('holiday-modal-open');
            if (lastFocused && typeof lastFocused.focus === 'function') {
                lastFocused.focus();
            }
        };

        // Показываем один раз на сессию; cookie выставляется сразу при показе.
        modal.hidden = false;
        document.body.classList.add('holiday-modal-open');
        document.cookie = 'holiday_promo_seen=1; path=/; SameSite=Lax';
        if (dialog) {
            dialog.focus();
        }

        closeButtons.forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                closeModal();
            });
        });

        modal.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeModal();
                return;
            }
            if (event.key !== 'Tab' || !dialog) {
                return;
            }
            const focusable = Array.from(dialog.querySelectorAll(focusableSelector))
                .filter((el) => el.offsetParent !== null);
            if (focusable.length === 0) {
                return;
            }
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }
});
