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

        // Показываем окно при каждом заходе/обновлении главной страницы.
        modal.hidden = false;
        document.body.classList.add('holiday-modal-open');
        if (dialog) {
            dialog.focus();
        }

        // Снегопад внутри окна: частицы создаём один раз, форма и размер окна не важны.
        const snowfall = dialog ? dialog.querySelector('.holiday-snowfall') : null;
        if (snowfall && snowfall.childElementCount === 0
            && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            for (let i = 0; i < 28; i++) {
                const flake = document.createElement('span');
                flake.className = 'holiday-snowflake';
                flake.style.setProperty('--snow-size', (4 + Math.random() * 8).toFixed(1) + 'px');
                flake.style.setProperty('--snow-duration', (6 + Math.random() * 7).toFixed(2) + 's');
                flake.style.setProperty('--snow-delay', (-Math.random() * 13).toFixed(2) + 's');
                flake.style.setProperty('--snow-drift', (Math.random() * 60 - 30).toFixed(1) + 'px');
                flake.style.setProperty('--snow-opacity', (0.3 + Math.random() * 0.55).toFixed(2));
                flake.style.left = (Math.random() * 100).toFixed(2) + '%';
                snowfall.appendChild(flake);
            }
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
