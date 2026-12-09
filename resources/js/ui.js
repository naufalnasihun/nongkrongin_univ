import { showToast } from './toast';

// Efek UI global: flash message auto-dismiss, konfirmasi aksi,
// reveal on scroll, progress bar navigasi, dan copy-to-clipboard.
export function initUiEffects() {
    autoDismissFlash();
    initConfirmableForms();
    autoRevealCards();
    initScrollReveal();
    initNavProgress();
    initRipple();
    initCopyChips();
}

function autoRevealCards() {
    document.querySelectorAll('main .card, main .stat-card, main .card-hover').forEach((el) => {
        if (!el.classList.contains('reveal')) el.classList.add('reveal');
    });
    document.querySelectorAll('main .stat-card, main .card-hover').forEach((el) => el.classList.add('hover-lift'));
}

function autoDismissFlash() {
    document.querySelectorAll('.alert-success, .alert-error, .alert-info').forEach((el) => {
        if (el.dataset.persist === 'true') return;

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'ml-auto text-current/60 hover:text-current transition-colors flex-shrink-0';
        close.setAttribute('aria-label', 'Tutup notifikasi');
        close.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';
        close.addEventListener('click', () => dismiss(el));
        el.appendChild(close);

        setTimeout(() => dismiss(el), 5200);
    });
}

function dismiss(el) {
    el.style.transition = 'opacity .25s ease, transform .25s ease';
    el.style.opacity = '0';
    el.style.transform = 'translateY(-6px)';
    setTimeout(() => el.remove(), 260);
}

function initConfirmableForms() {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.dataset.confirmed === 'true') return;
            event.preventDefault();

            if (window.confirm(form.dataset.confirm || 'Lanjutkan aksi ini?')) {
                form.dataset.confirmed = 'true';
                form.submit();
            }
        });
    });
}

function initScrollReveal() {
    const items = document.querySelectorAll('.reveal');
    if (!items.length) return;

    if (!('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
    );

    items.forEach((el) => observer.observe(el));
}

function initNavProgress() {
    const links = document.querySelectorAll('a[href]');
    const bar = document.createElement('div');
    bar.className = 'nav-progress';
    document.body.appendChild(bar);

    links.forEach((link) => {
        link.addEventListener('click', (event) => {
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript') || link.target === '_blank') return;
            if (event.metaKey || event.ctrlKey || event.shiftKey) return;

            bar.classList.add('is-loading');
        });
    });

    window.addEventListener('pageshow', () => bar.classList.remove('is-loading'));
}

function initCopyChips() {
    document.querySelectorAll('[data-copy]').forEach((el) => {
        el.addEventListener('click', async () => {
            const text = el.dataset.copy || '';
            if (!text) return;

            try {
                await navigator.clipboard.writeText(text);
            } catch (err) {
                // Fallback untuk browser/konteks tanpa Clipboard API.
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try { document.execCommand('copy'); } catch (e) { /* abaikan */ }
                ta.remove();
            }

            el.classList.add('is-copied');
            showToast(`Kode <b>${text}</b> disalin ke clipboard.`, {
                type: 'success',
                title: '📋 Kode disalin',
                duration: 2600,
            });

            setTimeout(() => el.classList.remove('is-copied'), 2200);
        });
    });
}

function initRipple() {
    document.querySelectorAll('.btn-primary, .btn-secondary, .btn-danger, .btn-outline, .btn-success, .btn-warning').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            const rect = btn.getBoundingClientRect();
            const ripple = document.createElement('span');
            const size = Math.max(rect.width, rect.height);

            ripple.className = 'btn-ripple';
            ripple.style.width = ripple.style.height = `${size}px`;
            ripple.style.left = `${event.clientX - rect.left - size / 2}px`;
            ripple.style.top = `${event.clientY - rect.top - size / 2}px`;

            btn.appendChild(ripple);
            setTimeout(() => ripple.remove(), 600);
        });
    });
}
