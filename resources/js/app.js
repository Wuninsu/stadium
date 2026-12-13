import bootstrap from 'bootstrap/dist/js/bootstrap.bundle.min.js';

// The UMD bundle only sets window.bootstrap when loaded as a plain <script>;
// bundled through Vite it takes the CommonJS branch, so expose it explicitly.
window.bootstrap = bootstrap;

import Chart from 'chart.js/auto';

window.Chart = Chart;

/**
 * Aliu Mahama Sports Stadium — shared admin/public behaviour.
 * Ported verbatim from public/project-ui/*.html (previously duplicated
 * inline in every reference page) so every Blade page shares one copy.
 */
function initStadiumPageUi() {
    /* ---------------- Sidebar collapse (desktop) + off-canvas (mobile) ---------------- */
    var sidebar = document.getElementById('appSidebar');
    var toggleBtn = document.getElementById('sidebarToggle');
    var backdrop = document.getElementById('sidebarBackdrop');

    function isMobile() { return window.innerWidth < 992; }

    if (toggleBtn && sidebar && !toggleBtn.dataset.bound) {
        toggleBtn.dataset.bound = '1';
        toggleBtn.addEventListener('click', function () {
            if (isMobile()) {
                sidebar.classList.toggle('mobile-open');
                if (backdrop) backdrop.classList.toggle('show');
            } else {
                sidebar.classList.toggle('collapsed');
            }
        });
    }
    if (backdrop && !backdrop.dataset.bound) {
        backdrop.dataset.bound = '1';
        backdrop.addEventListener('click', function () {
            sidebar.classList.remove('mobile-open');
            backdrop.classList.remove('show');
        });
    }

    /* ---------------- Animated scoreboard / stat counters ---------------- */
    function animateCount(el) {
        var target = parseFloat(el.getAttribute('data-count'));
        var suffix = el.getAttribute('data-suffix') || '';
        var decimals = el.getAttribute('data-decimals') ? parseInt(el.getAttribute('data-decimals'), 10) : 0;
        var duration = 1200;
        var start = null;

        function step(ts) {
            if (!start) start = ts;
            var progress = Math.min((ts - start) / duration, 1);
            var eased = 1 - Math.pow(1 - progress, 3);
            var value = target * eased;
            el.textContent = value.toFixed(decimals).replace(/\B(?=(\d{3})+(?!\d))/g, ',') + suffix;
            if (progress < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
    }

    var counters = document.querySelectorAll('[data-count]:not([data-counted])');
    if (counters.length) {
        var obs = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.setAttribute('data-counted', '1');
                    animateCount(entry.target);
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });
        counters.forEach(function (c) { obs.observe(c); });
    }

    /* ---------------- OTP input auto-advance ---------------- */
    var otpInputs = document.querySelectorAll('.otp-input');
    if (otpInputs.length) {
        otpInputs.forEach(function (input, idx) {
            if (input.dataset.bound) return;
            input.dataset.bound = '1';
            input.addEventListener('input', function () {
                input.value = input.value.replace(/[^0-9]/g, '').slice(0, 1);
                if (input.value && otpInputs[idx + 1]) otpInputs[idx + 1].focus();
            });
            input.addEventListener('keydown', function (e) {
                if (e.key === 'Backspace' && !input.value && otpInputs[idx - 1]) {
                    otpInputs[idx - 1].focus();
                }
            });
        });
    }

    /* ---------------- Password strength meter ---------------- */
    var pwInput = document.getElementById('newPassword');
    var pwBar = document.getElementById('pwStrengthBar');
    var pwLabel = document.getElementById('pwStrengthLabel');
    if (pwInput && pwBar && !pwInput.dataset.bound) {
        pwInput.dataset.bound = '1';
        pwInput.addEventListener('input', function () {
            var val = pwInput.value;
            var score = 0;
            if (val.length >= 8) score++;
            if (/[A-Z]/.test(val)) score++;
            if (/[0-9]/.test(val)) score++;
            if (/[^A-Za-z0-9]/.test(val)) score++;
            var pct = [8, 35, 65, 85, 100][score] || 0;
            var colors = ['#D64545', '#D64545', '#E6A800', '#16A075', '#0B6E4F'];
            var labels = ['Too short', 'Weak', 'Fair', 'Good', 'Strong'];
            pwBar.style.width = pct + '%';
            pwBar.style.background = colors[score];
            if (pwLabel) pwLabel.textContent = val ? labels[score] : '';
        });
    }

    /* ---------------- Password visibility toggle ---------------- */
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        if (btn.dataset.bound) return;
        btn.dataset.bound = '1';
        btn.addEventListener('click', function () {
            var target = document.querySelector(btn.getAttribute('data-toggle-password'));
            if (!target) return;
            var icon = btn.querySelector('i');
            if (target.type === 'password') {
                target.type = 'text';
                if (icon) icon.className = 'bi bi-eye-slash';
                btn.setAttribute('aria-label', 'Hide password');
                btn.setAttribute('aria-pressed', 'true');
            } else {
                target.type = 'password';
                if (icon) icon.className = 'bi bi-eye';
                btn.setAttribute('aria-label', 'Show password');
                btn.setAttribute('aria-pressed', 'false');
            }
        });
    });
}

if (window.Chart) {
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#4B615A';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxWidth = 8;
    Chart.defaults.plugins.legend.labels.boxHeight = 8;
}

window.StadiumTheme = {
    pitch700: '#0B6E4F',
    pitch500: '#16A075',
    pitch100: '#E3F3EC',
    flood400: '#FFC72C',
    flood600: '#E6A800',
    ink600: '#4B615A',
    line: '#DDE7E0',
};

function initHomeHeroSlider() {
    var slider = document.querySelector('[data-home-hero-slider]');
    if (!slider || slider.dataset.bound) return;

    var slides = Array.prototype.slice.call(slider.querySelectorAll('[data-hero-slide]'));
    var indicators = Array.prototype.slice.call(slider.querySelectorAll('[data-hero-to]'));
    var previous = slider.querySelector('[data-hero-previous]');
    var next = slider.querySelector('[data-hero-next]');
    var toggle = slider.querySelector('[data-hero-toggle]');
    var pauseIcon = slider.querySelector('[data-hero-pause-icon]');
    var playIcon = slider.querySelector('[data-hero-play-icon]');
    var caption = slider.querySelector('[data-hero-caption]');
    var credit = slider.querySelector('[data-hero-credit-link]');
    var license = slider.querySelector('[data-hero-license-link]');

    if (slides.length < 2 || !toggle || !caption || !credit || !license) return;

    slider.dataset.bound = '1';

    var activeIndex = slides.findIndex(function (slide) {
        return slide.classList.contains('is-active');
    });
    var paused = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var pointerPaused = false;
    var focusPaused = false;
    var timer = null;

    function updatePausedState() {
        toggle.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
        toggle.setAttribute('aria-pressed', paused ? 'true' : 'false');
        if (pauseIcon) pauseIcon.hidden = paused;
        if (playIcon) playIcon.hidden = !paused;
    }

    function updateTimer() {
        var shouldPlay = !paused && !pointerPaused && !focusPaused && !document.hidden;

        if (shouldPlay && timer === null) {
            timer = window.setInterval(function () {
                showSlide(activeIndex + 1);
            }, 6000);
        } else if (!shouldPlay && timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    }

    function showSlide(index) {
        activeIndex = (index + slides.length) % slides.length;

        slides.forEach(function (slide, slideIndex) {
            var isActive = slideIndex === activeIndex;
            slide.classList.toggle('is-active', isActive);
            slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
        });

        indicators.forEach(function (indicator, indicatorIndex) {
            var isActive = indicatorIndex === activeIndex;
            indicator.classList.toggle('is-active', isActive);
            if (isActive) {
                indicator.setAttribute('aria-current', 'true');
            } else {
                indicator.removeAttribute('aria-current');
            }
        });

        caption.textContent = slides[activeIndex].dataset.caption;
        credit.textContent = 'Photo by ' + slides[activeIndex].dataset.creditName;
        credit.href = slides[activeIndex].dataset.creditUrl;
        license.textContent = slides[activeIndex].dataset.licenseName;
        license.href = slides[activeIndex].dataset.licenseUrl;
    }

    function pauseForManualControl() {
        paused = true;
        pointerPaused = false;
        focusPaused = false;
        updatePausedState();
        updateTimer();
    }

    indicators.forEach(function (indicator) {
        indicator.addEventListener('click', function () {
            pauseForManualControl();
            showSlide(parseInt(indicator.dataset.heroTo, 10));
        });
    });

    if (previous) {
        previous.addEventListener('click', function () {
            pauseForManualControl();
            showSlide(activeIndex - 1);
        });
    }

    if (next) {
        next.addEventListener('click', function () {
            pauseForManualControl();
            showSlide(activeIndex + 1);
        });
    }

    toggle.addEventListener('click', function () {
        paused = !paused;
        if (!paused) {
            pointerPaused = false;
            focusPaused = false;
        }
        updatePausedState();
        updateTimer();
    });

    slider.addEventListener('mouseenter', function () {
        pointerPaused = true;
        updateTimer();
    });
    slider.addEventListener('mouseleave', function () {
        pointerPaused = false;
        updateTimer();
    });
    slider.addEventListener('focusin', function () {
        focusPaused = true;
        updateTimer();
    });
    slider.addEventListener('focusout', function (event) {
        if (!slider.contains(event.relatedTarget)) {
            focusPaused = false;
            updateTimer();
        }
    });
    document.addEventListener('visibilitychange', updateTimer);

    function disposeWhenRemoved() {
        if (slider.isConnected) return;
        if (timer !== null) window.clearInterval(timer);
        document.removeEventListener('visibilitychange', updateTimer);
        document.removeEventListener('livewire:navigated', disposeWhenRemoved);
    }

    document.addEventListener('livewire:navigated', disposeWhenRemoved);

    showSlide(activeIndex >= 0 ? activeIndex : 0);
    updatePausedState();
    updateTimer();
}

function initStadiumUi() {
    initHomeHeroSlider();
    initStadiumPageUi();
    var ticketScanner = document.querySelector('[data-ticket-scanner]');
    if (ticketScanner && !ticketScanner.dataset.loading) {
        ticketScanner.dataset.loading = '1';
        import('./ticket-scanner.js')
            .then(function (module) { module.initTicketScanner(); })
            .catch(function (error) {
                console.error('Ticket scanner could not be loaded.', error);
                var status = ticketScanner.querySelector('[data-ticket-scanner-status]');
                if (status) status.textContent = 'Camera scanner unavailable. You can still enter the ticket code manually.';
            });
    }
}

document.addEventListener('DOMContentLoaded', initStadiumUi);
document.addEventListener('livewire:navigated', initStadiumUi);
window.initStadiumUi = initStadiumUi;

function registerModalEvents() {
    function modalFor(data) {
        var id = (data && data.id) ? data.id : data;
        return document.getElementById(id);
    }
    Livewire.on('show-modal', function (data) {
        var el = modalFor(data);
        if (el) bootstrap.Modal.getOrCreateInstance(el).show();
    });
    Livewire.on('hide-modal', function (data) {
        var el = modalFor(data);
        if (el) bootstrap.Modal.getOrCreateInstance(el).hide();
    });
}

// Livewire may already be booted by the time this module runs.
if (window.Livewire) {
    registerModalEvents();
} else {
    document.addEventListener('livewire:init', registerModalEvents);
}
