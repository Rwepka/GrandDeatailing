// GRAND DETAILING — базовый скрипт.
// Здесь позже: квиз записи, отправка форм через fetch, слайдер портфолио.

document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('nav-toggle');
    const menu = document.getElementById('header-menu');
    const navScrim = document.getElementById('nav-scrim');

    if (toggle && menu) {
        const updateNavScrim = () => {
            if (!navScrim) {
                return;
            }
            if (!menu.classList.contains('open') || window.innerWidth > 1200) {
                navScrim.classList.remove('active');
                navScrim.style.height = '0px';
                return;
            }
            navScrim.style.height = menu.getBoundingClientRect().height + 'px';
            navScrim.classList.add('active');
        };

        toggle.addEventListener('click', () => {
            const open = menu.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Закрыть меню' : 'Открыть меню');
            // Синхронно, без rAF: иначе первый кадр меню успевает отрисоваться
            // с прозрачным фоном до появления blur-слоя.
            updateNavScrim();
        });

        window.addEventListener('resize', updateNavScrim);
    }

    // Пошаговый квиз формы записи.
    const form = document.getElementById('booking-form');
    if (form) {
        const steps = Array.from(form.querySelectorAll('.booking-step'));
        const indicators = Array.from(form.querySelectorAll('.booking-steps li'));
        let current = 0;

        const requiresCar = () => {
            const selected = Array.from(form.querySelectorAll('input[name="service_ids[]"]:checked'));
            return selected.length === 0 || selected.some((input) => {
                const card = input.closest('[data-requires-car]');
                return !card || card.dataset.requiresCar !== '0';
            });
        };

        const isStepAvailable = (index) => index !== 0 || requiresCar();

        // Шаг валиден, только когда выбраны его обязательные поля:
        // шаг 1 — класс автомобиля для детейлинга; шаг 2 — хотя бы одна услуга.
        const isStepValid = (index) => {
            if (index === 0) {
                return !requiresCar() || form.querySelector('input[name="car_class"]:checked') !== null;
            }
            if (index === 1) {
                return form.querySelectorAll('input[name="service_ids[]"]:checked').length > 0;
            }
            return true;
        };

        const isCurrentStepValid = () => isStepValid(current);

        const findAvailableStep = (start, direction) => {
            for (let i = start; i >= 0 && i < steps.length; i += direction) {
                if (isStepAvailable(i)) return i;
            }
            return -1;
        };

        const updateNextButton = () => {
            const nextBtn = steps[current].querySelector('[data-next]');
            if (nextBtn) {
                nextBtn.disabled = !isCurrentStepValid() || findAvailableStep(current + 1, 1) === -1;
            }
            const prevBtn = steps[current].querySelector('[data-prev]');
            if (prevBtn) {
                prevBtn.disabled = findAvailableStep(current - 1, -1) === -1;
            }
        };

        const updateCarStep = () => {
            const required = requiresCar();
            form.classList.toggle('car-not-required', !required);
            if (indicators[0]) {
                indicators[0].hidden = !required;
                const button = indicators[0].querySelector('[data-step-target]');
                if (button) button.disabled = !required;
            }
        };

        // Вперёд можно идти только по заполненным шагам, назад — всегда.
        const canNavigateTo = (target) => {
            if (!isStepAvailable(target)) return false;
            if (target <= current) {
                return true;
            }
            for (let i = 0; i < target; i += 1) {
                if (isStepAvailable(i) && !isStepValid(i)) {
                    return false;
                }
            }
            return true;
        };

        const show = (index, focusStep = false) => {
            steps.forEach((step, i) => { step.hidden = i !== index; });
            indicators.forEach((li, i) => {
                li.classList.toggle('active', i === index);
                li.classList.toggle('done', i < index);
                const button = li.querySelector('[data-step-target]');
                if (button) {
                    if (i === index) {
                        button.setAttribute('aria-current', 'step');
                    } else {
                        button.removeAttribute('aria-current');
                    }
                } else if (i === index) {
                    li.setAttribute('aria-current', 'step');
                } else {
                    li.removeAttribute('aria-current');
                }
            });
            current = index;
            updateNextButton();

            if (focusStep) {
                const heading = steps[index].querySelector('h2');
                if (heading) {
                    heading.setAttribute('tabindex', '-1');
                    heading.focus({ preventScroll: true });
                    steps[index].scrollIntoView({ block: 'start' });
                }
            }
        };

        form.addEventListener('click', (e) => {
            const stepLink = e.target.closest('[data-step-target]');
            if (stepLink) {
                e.preventDefault();
                const target = parseInt(stepLink.getAttribute('data-step-target'), 10) - 1;
                if (Number.isInteger(target) && target >= 0 && target < steps.length && canNavigateTo(target)) {
                    show(target, true);
                }
                return;
            }

            const btn = e.target.closest('[data-next], [data-prev]');
            if (!btn) return;
            e.preventDefault();
            const direction = btn.hasAttribute('data-next') ? 1 : -1;
            const next = findAvailableStep(current + direction, direction);
            if (next !== -1) {
                if (canNavigateTo(next)) {
                    show(next, true);
                } else {
                    const invalid = steps.findIndex((step, i) => i < next && isStepAvailable(i) && !isStepValid(i));
                    if (invalid !== -1) show(invalid, true);
                }
            }
        });

        form.addEventListener('change', () => {
            updateCarStep();
            if (current === 0 && !isStepAvailable(0)) {
                show(1, true);
            } else {
                updateNextButton();
            }
        });

        const initialStep = form.hasAttribute('data-skip-to')
            ? parseInt(form.getAttribute('data-skip-to'), 10) - 1
            : 0;
        updateCarStep();
        const availableInitialStep = isStepAvailable(initialStep)
            ? initialStep
            : findAvailableStep(initialStep + 1, 1);
        show(Math.max(0, Math.min(availableInitialStep, steps.length - 1)));

        // Имя не мутируем: серверная валидация есть, а апостроф/цифры могут быть
        // частью реального имени (например, «O'Neil»).
    }

    // Плашка согласия на использование cookie.
    const banner = document.getElementById('cookie-banner');
    if (banner) {
        const setConsent = (value) => {
            document.cookie = 'cookie_consent=' + value + '; max-age=31536000; path=/; samesite=Lax';
            banner.remove();
        };
        document.getElementById('cookie-accept')?.addEventListener('click', () => setConsent('1'));
        document.getElementById('cookie-decline')?.addEventListener('click', () => setConsent('0'));
    }

    // Карта: iframe грузим только по клику — без сторонних cookies и TBT заранее.
    const mapLoad = document.getElementById('map-load');
    if (mapLoad) {
        mapLoad.addEventListener('click', () => {
            const wrap = document.getElementById('map-wrap');
            const src = mapLoad.getAttribute('data-src');
            if (!wrap || !src) {
                return;
            }

            const iframe = document.createElement('iframe');
            iframe.src = src;
            iframe.title = 'Карта: GRAND DETAILING, Туапсе';
            iframe.style.width = '100%';
            iframe.style.height = '400px';
            iframe.style.border = '0';
            iframe.setAttribute('allowfullscreen', '');
            iframe.loading = 'lazy';

            wrap.innerHTML = '';
            wrap.appendChild(iframe);
        });
    }

    // Черновик формы записи (cookie booking_draft).
    if (form) {
        const DRAFT_COOKIE = 'booking_draft';
        const DRAFT_MAX_AGE = 604800; // 7 дней

        const readCookie = (name) => {
            const prefix = name + '=';
            const parts = document.cookie.split(';');
            for (let part of parts) {
                part = part.trim();
                if (part.startsWith(prefix)) {
                    return part.slice(prefix.length);
                }
            }
            return null;
        };

        const saveDraft = () => {
            const carClass = form.querySelector('input[name="car_class"]:checked');
            const draft = {
                car_class: carClass ? carClass.value : '',
                brand_model: form.querySelector('input[name="brand_model"]')?.value ?? '',
                service_ids: Array.from(form.querySelectorAll('input[name="service_ids[]"]'))
                    .filter((cb) => cb.checked)
                    .map((cb) => cb.value),
                name: form.querySelector('input[name="name"]')?.value ?? '',
                phone: form.querySelector('input[name="phone"]')?.value ?? '',
                pref_date: form.querySelector('input[name="pref_date"]')?.value ?? '',
                pref_time: form.querySelector('input[name="pref_time"]')?.value ?? '',
                comment: form.querySelector('textarea[name="comment"]')?.value ?? '',
            };
            document.cookie = DRAFT_COOKIE + '=' + encodeURIComponent(JSON.stringify(draft))
                + '; max-age=' + DRAFT_MAX_AGE + '; path=/; samesite=Lax';
        };

        const loadDraft = () => {
            const raw = readCookie(DRAFT_COOKIE);
            if (!raw) return false;
            try {
                const draft = JSON.parse(decodeURIComponent(raw));
                if (!draft || typeof draft !== 'object') return false;

                if (draft.car_class !== undefined && draft.car_class !== null) {
                    const carClass = String(draft.car_class);
                    form.querySelectorAll('input[name="car_class"]').forEach((radio) => {
                        radio.checked = radio.value === carClass;
                    });
                }

                if (Array.isArray(draft.service_ids)) {
                    const ids = draft.service_ids.map((id) => String(id));
                    form.querySelectorAll('input[name="service_ids[]"]').forEach((cb) => {
                        cb.checked = ids.includes(cb.value);
                    });
                }

                const setValue = (selector, value) => {
                    if (value !== undefined && value !== null) {
                        const el = form.querySelector(selector);
                        if (el) el.value = String(value);
                    }
                };
                // Имя и телефон берём из cookie только если учётная запись их не заполнила
                // (приоритет — данные аккаунта).
                const setValueIfEmpty = (selector, value) => {
                    if (value !== undefined && value !== null) {
                        const el = form.querySelector(selector);
                        if (el && el.value === '') el.value = String(value);
                    }
                };
                setValue('input[name="brand_model"]', draft.brand_model);
                setValueIfEmpty('input[name="name"]', draft.name);
                setValueIfEmpty('input[name="phone"]', draft.phone);
                setValue('input[name="pref_date"]', draft.pref_date);
                setValue('input[name="pref_time"]', draft.pref_time);
                setValue('textarea[name="comment"]', draft.comment);
                return true;
            } catch (e) {
                // Повреждённая cookie — игнорируем.
                return false;
            }
        };

        if (loadDraft()) {
            form.dispatchEvent(new Event('change'));
        }

        form.addEventListener('input', saveDraft);
        form.addEventListener('change', saveDraft);

        form.addEventListener('submit', () => {
            document.cookie = DRAFT_COOKIE + '=; max-age=0; path=/; samesite=Lax';
        });
    }

    // Цена под выбранный класс автомобиля: сначала из data-prices, затем базовый data-price.
    const priceForClass = (baseRaw, pricesJson, carClass) => {
        if (pricesJson) {
            try {
                const map = JSON.parse(pricesJson);
                const val = map && carClass ? map[carClass] : undefined;
                if (val !== undefined && val !== null && val !== '') {
                    const p = parseFloat(val);
                    if (Number.isFinite(p)) return p;
                }
            } catch (e) { /* повреждённый JSON — игнорируем */ }
        }
        const raw = (baseRaw === undefined || baseRaw === null) ? '' : String(baseRaw).trim();
        if (raw !== '' && raw !== '0') {
            const p = parseFloat(raw);
            if (Number.isFinite(p)) return p;
        }
        return null;
    };

    const formatRoubles = (value, prefix = 'от ') => prefix + value.toLocaleString('ru-RU') + ' ₽';

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    // Анимация итоговой цены: плавный счётчик от текущего значения к новому.
    const animatePrice = (el, to, prefix = 'от ') => {
        const from = Number(el.dataset.priceValue || 0) || 0;
        const target = Math.max(0, Math.round(to));
        el.dataset.priceValue = String(target);

        if (reducedMotion || from === target) {
            el.textContent = formatRoubles(target, prefix);
            return;
        }

        const duration = 280;
        const started = performance.now();
        const tick = (now) => {
            const t = Math.min(1, (now - started) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            el.textContent = formatRoubles(Math.round(from + (target - from) * eased), prefix);
            if (t < 1) {
                requestAnimationFrame(tick);
            } else {
                el.textContent = formatRoubles(target, prefix);
            }
        };
        requestAnimationFrame(tick);
    };

    // Пересчёт цен по выбранному классу кузова.
    // Работает и в калькуляторе на главной, и в квизе записи, и в админ-форме.
    const initPriceScope = (scope, totalEl) => {
        const cards = Array.from(scope.querySelectorAll('.service-card[data-prices], .calculator-service'));
        const carInputs = Array.from(scope.querySelectorAll('input[name="car_class"]'));

        const recalc = () => {
            const carClassRadio = scope.querySelector('input[name="car_class"]:checked');
            const carClass = carClassRadio ? carClassRadio.value : '';

            let sum = 0;
            let hasSelection = false;
            let hasFixedSelection = false;
            let carRequired = false;
            cards.forEach((card) => {
                const cb = card.querySelector('input[name="service_ids[]"]');
                // Цены могут лежать на самой карточке или на её чекбоксе.
                const priceNode = card.dataset.prices !== undefined ? card : cb;
                const fixed = priceNode?.dataset.pricingType === 'fixed';
                const price = priceForClass(priceNode?.dataset.price, fixed ? '' : priceNode?.dataset.prices, carClass);
                const priceEl = card.querySelector('.price');
                if (priceEl) {
                    priceEl.textContent = price === null ? 'цена по запросу' : formatRoubles(price, fixed ? '' : 'от ');
                }
                if (cb && cb.checked) {
                    hasSelection = true;
                    hasFixedSelection ||= fixed;
                    carRequired ||= priceNode?.dataset.requiresCar !== '0';
                    if (price !== null) {
                        sum += price;
                    }
                }
            });

            scope.querySelectorAll('[data-car-fields]').forEach((field) => {
                field.hidden = hasSelection && !carRequired;
            });

            if (totalEl) {
                animatePrice(totalEl, sum, hasFixedSelection && !carRequired ? '' : 'от ');
            }
        };

        carInputs.forEach((input) => input.addEventListener('change', recalc));
        cards.forEach((card) => {
            const cb = card.querySelector('input[name="service_ids[]"]');
            if (cb) {
                cb.addEventListener('change', recalc);
            }
        });
        recalc();
    };

    const calcTotal = document.getElementById('calc-total');
    if (calcTotal) {
        const calcForm = calcTotal.closest('form');
        if (calcForm) {
            initPriceScope(calcForm, calcTotal);
        }
    }

    const bookingForm = document.getElementById('booking-form');
    const quizTotal = document.getElementById('quiz-total');
    if (bookingForm && quizTotal) {
        initPriceScope(bookingForm, quizTotal);
    }

    const adminBookingForm = document.getElementById('admin-booking-form');
    const adminBookingTotal = document.getElementById('admin-booking-total');
    if (adminBookingForm && adminBookingTotal) {
        initPriceScope(adminBookingForm, adminBookingTotal);
    }

    // Маска телефона: +7 (XXX) XXX-XX-XX для всех полей type="tel".
    document.querySelectorAll('input[type="tel"]').forEach((input) => {
        const formatPhone = (v) => {
            let d = v.replace(/\D/g, '');
            if (d.startsWith('8')) d = '7' + d.slice(1);
            if (d.startsWith('7')) d = d.slice(1);
            d = d.slice(0, 10);
            let out = '+7';
            if (d.length) out += ' (' + d.slice(0, 3);
            if (d.length >= 3) out += ')';
            if (d.length > 3) out += ' ' + d.slice(3, 6);
            if (d.length > 6) out += '-' + d.slice(6, 8);
            if (d.length > 8) out += '-' + d.slice(8, 10);
            return out;
        };
        input.addEventListener('input', () => { input.value = formatPhone(input.value); });
        if (input.value) input.value = formatPhone(input.value);
    });

    document.querySelectorAll('[data-login-switch]').forEach((button) => {
        button.addEventListener('click', () => {
            const typeInput = document.getElementById('login-type');
            const phoneField = document.getElementById('login-phone-field');
            const emailField = document.getElementById('login-email-field');
            const phoneInput = document.getElementById('login-phone');
            const emailInput = document.getElementById('login-email');
            if (!typeInput || !phoneField || !emailField || !phoneInput || !emailInput) {
                return;
            }

            const showEmail = typeInput.value !== 'email';
            typeInput.value = showEmail ? 'email' : 'phone';
            phoneField.hidden = showEmail;
            emailField.hidden = !showEmail;
            phoneInput.disabled = showEmail;
            emailInput.disabled = !showEmail;
            button.textContent = showEmail ? button.dataset.emailLabel : button.dataset.phoneLabel;
            (showEmail ? emailInput : phoneInput).focus();
        });
    });

    // Фокус на первое невалидное поле (a11y).
    const firstInvalid = Array.from(document.querySelectorAll('[aria-invalid="true"]'))
        .find((el) => el.offsetParent !== null);
    if (firstInvalid) {
        firstInvalid.focus();
    }
});
