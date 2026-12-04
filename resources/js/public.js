import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

function revealVisibleAos(root) {
    const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
    const nodes = scope.querySelectorAll('[data-aos]');
    if (!nodes.length) return;

    const vh = window.innerHeight || document.documentElement.clientHeight || 800;
    nodes.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top <= vh + 120 || rect.height === 0) {
            el.classList.add('aos-init', 'aos-animate');
        }
    });
}

function initPublicAos(root) {
    const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!window.AOS || prefersReduced) {
        document.documentElement.classList.remove('aos-ready');
        scope.querySelectorAll('[data-aos]').forEach((el) => {
            el.classList.add('aos-init', 'aos-animate');
        });
        return;
    }

    try {
        if (!window.__publicAosInitialized) {
            window.AOS.init({
                duration: 550,
                easing: 'ease-out-quart',
                once: true,
                offset: 40,
                disable: prefersReduced,
            });
            window.__publicAosInitialized = true;
            document.documentElement.classList.add('aos-ready');
        } else if (typeof window.AOS.refreshHard === 'function') {
            window.AOS.refreshHard();
        }
    } catch (_) {
        document.documentElement.classList.remove('aos-ready');
        scope.querySelectorAll('[data-aos]').forEach((el) => {
            el.classList.add('aos-init', 'aos-animate');
        });
        return;
    }

    requestAnimationFrame(() => {
        revealVisibleAos(scope);
        requestAnimationFrame(() => {
            if (window.AOS && typeof window.AOS.refresh === 'function') {
                try { window.AOS.refresh(); } catch (_) {}
            }
            revealVisibleAos(scope);
        });
    });

    setTimeout(() => revealVisibleAos(scope), 300);
}

window.__initPublicAos = initPublicAos;

function bootPublicSite() {
    if (window.__publicSiteBooted) {
        initPublicAos(document);
        return;
    }
    window.__publicSiteBooted = true;

    const backToTop = document.querySelector('#public-back-to-top');
    if (backToTop) {
        const updateBackToTop = () => {
            backToTop.hidden = window.scrollY < 400;
        };

        updateBackToTop();
        window.addEventListener('scroll', updateBackToTop, { passive: true });
        backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    initPublicAos(document);

    const menu = document.querySelector('.public-navigation');
    const menuToggle = document.querySelector('.public-menu-toggle');
    if (menu && menuToggle) {
        menu.addEventListener('click', (event) => {
            if (event.target.closest('a')) {
                menu.classList.remove('is-open');
                menuToggle.setAttribute('aria-expanded', 'false');
            }
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 850) {
                menu.classList.remove('is-open');
                menuToggle.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                menu.classList.remove('is-open');
                menuToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    document.addEventListener('submit', (event) => {
        const contactForm = event.target?.closest ? event.target.closest('#public-contact-form') : null;
        if (!contactForm) return;
        event.preventDefault();
        const fields = new FormData(contactForm);
        const subject = encodeURIComponent(String(fields.get('subject') || 'Pesan dari website'));
        const body = encodeURIComponent([
            `Nama: ${fields.get('name')}`,
            `Email: ${fields.get('email')}`,
            '',
            String(fields.get('message') || ''),
        ].join('\n'));
        window.location.href = `mailto:info@smanbenlutu.sch.id?subject=${subject}&body=${body}`;
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootPublicSite, { once: true });
} else {
    bootPublicSite();
}

window.addEventListener('load', () => initPublicAos(document));
window.addEventListener('pageshow', () => initPublicAos(document));
