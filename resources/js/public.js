import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    const backToTop = document.querySelector('#public-back-to-top');
    if (backToTop) {
        const updateBackToTop = () => {
            backToTop.hidden = window.scrollY < 400;
        };

        updateBackToTop();
        window.addEventListener('scroll', updateBackToTop, { passive: true });
        backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }

    if (window.AOS) {
        window.AOS.init({ duration: 650, easing: 'ease-out-quart', once: true, offset: 70, disable: window.matchMedia('(prefers-reduced-motion: reduce)').matches });
    }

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

    const contactForm = document.querySelector('#public-contact-form');
    contactForm?.addEventListener('submit', (event) => {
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
});
