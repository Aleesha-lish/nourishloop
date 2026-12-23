document.addEventListener('DOMContentLoaded', function () {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    let toastRegion = document.querySelector('.toast-region');

    if (!toastRegion) {
        toastRegion = document.createElement('div');
        toastRegion.className = 'toast-region';
        toastRegion.setAttribute('aria-label', 'Notifications');
        toastRegion.setAttribute('aria-live', 'polite');
        document.body.appendChild(toastRegion);
    }

    function toastIcon(type) {
        const paths = {
            success: '<path d="m5 12 4 4L19 6"/>',
            error: '<path d="M12 3 2 21h20L12 3Z"/><path d="M12 9v5M12 18h.01"/>',
            warning: '<path d="M12 3 2 21h20L12 3Z"/><path d="M12 9v5M12 18h.01"/>',
            info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7h.01"/>'
        };
        return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (paths[type] || paths.info) + '</svg>';
    }

    function showToast(message, type, duration) {
        const safeType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';
        const toastDuration = duration || (safeType === 'error' ? 7000 : 5200);
        const toast = document.createElement('div');
        toast.className = 'toast toast-' + safeType;
        toast.setAttribute('role', safeType === 'error' ? 'alert' : 'status');
        toast.setAttribute('aria-atomic', 'true');
        toast.style.setProperty('--toast-duration', toastDuration + 'ms');
        toast.innerHTML = '<span class="toast-icon">' + toastIcon(safeType) + '</span><div class="toast-content"></div><button class="toast-close" type="button" aria-label="Dismiss notification">' + toastIcon('info').replace('<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7h.01"/>', '<path d="m6 6 12 12M6 18 18 6"/>') + '</button><span class="toast-progress" aria-hidden="true"></span>';
        toast.querySelector('.toast-content').textContent = message;

        let remaining = toastDuration;
        let startedAt = 0;
        let timer = 0;
        let dismissed = false;

        function clearTimer() {
            window.clearTimeout(timer);
            if (startedAt) remaining = Math.max(0, remaining - (Date.now() - startedAt));
            startedAt = 0;
        }

        function startTimer() {
            if (dismissed || remaining <= 0) return;
            startedAt = Date.now();
            timer = window.setTimeout(dismissToast, remaining);
        }

        function dismissToast() {
            if (dismissed) return;
            dismissed = true;
            window.clearTimeout(timer);
            toast.classList.add('is-leaving');
            window.setTimeout(function () { toast.remove(); }, reducedMotion ? 0 : 230);
        }

        toast.querySelector('.toast-close').addEventListener('click', dismissToast);
        toast.addEventListener('mouseenter', clearTimer);
        toast.addEventListener('mouseleave', startTimer);
        toast.addEventListener('focusin', clearTimer);
        toast.addEventListener('focusout', function (event) {
            if (!toast.contains(event.relatedTarget)) startTimer();
        });
        toastRegion.appendChild(toast);
        startTimer();
        return toast;
    }

    document.querySelectorAll('.flash-container').forEach(function (container) {
        const alert = container.querySelector('.alert');
        if (!alert) return;
        const type = ['success', 'error', 'warning', 'info'].find(function (name) { return alert.classList.contains('alert-' + name); }) || 'info';
        const content = alert.querySelector('div') || alert;
        showToast(content.textContent.trim(), type);
        container.remove();
    });

    const scrollProgress = document.querySelector('.scroll-progress');
    if (scrollProgress) {
        let scrollFrame = 0;
        function updateScrollProgress() {
            const scrollable = document.documentElement.scrollHeight - window.innerHeight;
            const progress = scrollable > 0 ? Math.min(1, Math.max(0, window.scrollY / scrollable)) : 0;
            scrollProgress.style.transform = 'scaleX(' + progress + ')';
            scrollFrame = 0;
        }
        window.addEventListener('scroll', function () {
            if (!scrollFrame) scrollFrame = window.requestAnimationFrame(updateScrollProgress);
        }, { passive: true });
        window.addEventListener('resize', updateScrollProgress);
        updateScrollProgress();
    }

    if (finePointer && !reducedMotion) {
        const cardSelector = '.metric-card, .impact-stat, .impact-metric-card, .donation-card, .review-card, .funding-card, .level-card, .insight-card, .audience-card, .step-card, .support-totals > div, .support-history-summary > div';
        document.querySelectorAll(cardSelector).forEach(function (card) {
            card.classList.add('motion-card');
            const glow = document.createElement('span');
            glow.className = 'card-glow';
            glow.setAttribute('aria-hidden', 'true');
            card.appendChild(glow);
            card.addEventListener('pointermove', function (event) {
                const bounds = card.getBoundingClientRect();
                card.style.setProperty('--pointer-x', ((event.clientX - bounds.left) / bounds.width * 100) + '%');
                card.style.setProperty('--pointer-y', ((event.clientY - bounds.top) / bounds.height * 100) + '%');
            });
            card.addEventListener('pointerleave', function () {
                card.style.setProperty('--pointer-x', '50%');
                card.style.setProperty('--pointer-y', '50%');
            });
        });

        document.querySelectorAll('.hero-visual').forEach(function (visual) {
            visual.addEventListener('pointermove', function (event) {
                const bounds = visual.getBoundingClientRect();
                const x = Math.max(-1, Math.min(1, (event.clientX - bounds.left) / bounds.width * 2 - 1));
                const y = Math.max(-1, Math.min(1, (event.clientY - bounds.top) / bounds.height * 2 - 1));
                visual.style.setProperty('--parallax-x', x.toFixed(3));
                visual.style.setProperty('--parallax-y', y.toFixed(3));
            });
            visual.addEventListener('pointerleave', function () {
                visual.style.setProperty('--parallax-x', '0');
                visual.style.setProperty('--parallax-y', '0');
            });
        });
    }

    if ('IntersectionObserver' in window && !reducedMotion) {
        document.documentElement.classList.add('js');

        const revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                revealObserver.unobserve(entry.target);
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -30px' });

        document.querySelectorAll('.reveal').forEach(function (element, index) {
            element.style.setProperty('--reveal-delay', (index % 3) * 70 + 'ms');
            if (element.matches('.impact-stat, .step-card, .audience-card, .review-card, .funding-card, .community-mosaic figure, .support-teaser, .impact-metric-card')) {
                element.classList.add('reveal-scale');
            }
            revealObserver.observe(element);
        });

        const countObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                const element = entry.target;
                const target = Number(element.dataset.countUp) || 0;
                const decimals = Number(element.dataset.decimals) || 0;
                const suffix = element.dataset.suffix || '';
                const prefix = element.dataset.prefix || '';
                const formatter = new Intl.NumberFormat(undefined, {
                    minimumFractionDigits: decimals,
                    maximumFractionDigits: decimals
                });
                const started = performance.now();
                const duration = 1100;

                function update(now) {
                    const progress = Math.min(1, (now - started) / duration);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    element.textContent = prefix + formatter.format(target * eased) + suffix;
                    if (progress < 1) requestAnimationFrame(update);
                }

                requestAnimationFrame(update);
                countObserver.unobserve(element);
            });
        }, { threshold: 0.45 });

        document.querySelectorAll('[data-count-up]').forEach(function (element) {
            countObserver.observe(element);
        });

        const growthObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                growthObserver.unobserve(entry.target);
            });
        }, { threshold: 0.2 });

        document.querySelectorAll('[data-chart], [data-progress]').forEach(function (element) {
            growthObserver.observe(element);
        });
    }

    const navToggle = document.querySelector('.nav-toggle');
    const navigation = document.querySelector('.nav-links');

    if (navToggle && navigation) {
        navToggle.addEventListener('click', function () {
            const isOpen = navigation.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', String(isOpen));
            navToggle.innerHTML = isOpen
                ? '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m6 6 12 12M6 18 18 6"/></svg>'
                : '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>';
        });
        navigation.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                navigation.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = button.closest('.input-wrap').querySelector('input');
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            button.style.color = show ? '#176b4d' : '';
        });
    });

    document.querySelectorAll('[data-demo-email]').forEach(function (button) {
        button.addEventListener('click', function () {
            const form = button.closest('.auth-panel').querySelector('form');
            const email = form.querySelector('input[name="email"]');
            const password = form.querySelector('input[name="password"]');
            email.value = button.dataset.demoEmail;
            password.value = 'NourishLoop123!';
            form.requestSubmit();
        });
    });

    const registrationForm = document.querySelector('#registration-form');
    if (registrationForm) {
        registrationForm.querySelectorAll('input[name="role"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                const fields = document.querySelector('#charity-fields');
                fields.hidden = radio.value !== 'charity' || !radio.checked;
            });
        });
    }

    document.querySelectorAll('[data-amount]').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.querySelector('input[name="amount"]');
            if (!input) return;
            input.value = button.dataset.amount;
            document.querySelectorAll('[data-amount]').forEach(function (option) {
                option.classList.toggle('is-selected', option === button);
            });
        });
    });

    function updateCountdowns() {
        document.querySelectorAll('[data-expiry]').forEach(function (element) {
            const target = new Date(element.dataset.expiry.replace(' ', 'T'));
            if (Number.isNaN(target.getTime())) return;
            const seconds = Math.floor((target.getTime() - Date.now()) / 1000);
            let label = 'Expired';
            let color = '#c65c50';
            if (seconds > 0 && seconds < 3600) {
                label = Math.max(1, Math.floor(seconds / 60)) + ' min left';
            } else if (seconds >= 3600 && seconds < 86400) {
                const hours = Math.floor(seconds / 3600);
                label = hours + ' hr' + (hours === 1 ? '' : 's') + ' left';
                color = hours <= 4 ? '#b58021' : '#176b4d';
            } else if (seconds >= 86400) {
                const days = Math.floor(seconds / 86400);
                label = days + ' day' + (days === 1 ? '' : 's') + ' left';
            }
            element.textContent = label;
            element.style.color = color;
        });
    }
    updateCountdowns();
    setInterval(updateCountdowns, 60000);

    const sortSelect = document.querySelector('[data-sort-select]');
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            const url = new URL(window.location.href);
            url.searchParams.set('sort', sortSelect.value);
            window.location.assign(url.toString());
        });
    }

    document.querySelectorAll('[data-share]').forEach(function (button) {
        button.addEventListener('click', async function () {
            const url = new URL(button.dataset.shareUrl || window.location.href, window.location.href).href;
            const title = button.dataset.shareTitle || document.title;
            const original = button.innerHTML;
            try {
                if (navigator.share) {
                    await navigator.share({ title: title, text: 'Take a look at NourishLoop.', url: url });
                } else if (navigator.clipboard) {
                    await navigator.clipboard.writeText(url);
                    button.textContent = 'Link copied';
                    showToast('Link copied to your clipboard.', 'success', 3200);
                    setTimeout(function () { button.innerHTML = original; }, 2200);
                } else {
                    window.prompt('Copy this link to share:', url);
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    window.prompt('Copy this link to share:', url);
                }
            }
        });
    });

    const impactInput = document.querySelector('[data-impact-input]');
    if (impactInput) {
        const mealsOutput = document.querySelector('[data-impact-meals]');
        const weightOutput = document.querySelector('[data-impact-weight]');
        const averageWeight = Number(impactInput.dataset.averageWeight) || 0.35;
        impactInput.addEventListener('input', function () {
            const servings = Math.max(1, Math.min(10000, Number.parseInt(impactInput.value, 10) || 1));
            mealsOutput.textContent = servings.toLocaleString();
            weightOutput.textContent = (servings * averageWeight).toFixed(1);
        });
    }

    document.addEventListener('click', function (event) {
        document.querySelectorAll('.user-menu[open]').forEach(function (menu) {
            if (!menu.contains(event.target)) menu.open = false;
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            document.querySelectorAll('.toast .toast-close').forEach(function (button) { button.click(); });
            document.querySelectorAll('.user-menu[open]').forEach(function (menu) { menu.open = false; });
            if (navigation && navToggle) {
                navigation.classList.remove('is-open');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        }
    });
});
