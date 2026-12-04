<style>
    html {
        scrollbar-gutter: stable;
    }
    #soft-nav-bar {
        position: fixed;
        top: 0;
        left: 0;
        height: 2.5px;
        width: 0;
        background: var(--color-brand-500, #465fff);
        z-index: 999999;
        opacity: 0;
        pointer-events: none;
        transition: width 220ms ease-out, opacity 180ms ease;
    }
</style>
<div id="soft-nav-bar" aria-hidden="true"></div>
<script>
(function () {
    if (window.__softNavInitialized) return;
    window.__softNavInitialized = true;

    const bar = document.getElementById('soft-nav-bar');
    let activeController = null;
    const loadedExternalScripts = new Set(
        Array.from(document.querySelectorAll('script[src]')).map((s) => s.src)
    );
    const loadedStylesheets = new Set(
        Array.from(document.querySelectorAll('link[rel="stylesheet"][href]')).map((l) => l.href)
    );

    function showBar() {
        if (!bar) return;
        bar.style.opacity = '1';
        bar.style.width = '35%';
        requestAnimationFrame(() => {
            if (bar.style.opacity === '1') bar.style.width = '78%';
        });
    }

    function hideBar() {
        if (!bar) return;
        bar.style.width = '100%';
        setTimeout(() => {
            bar.style.opacity = '0';
            setTimeout(() => { bar.style.width = '0'; }, 180);
        }, 120);
    }

    function shouldSkipUrl(urlObj) {
        if (!urlObj || urlObj.origin !== window.location.origin) return true;
        const p = urlObj.pathname.toLowerCase();
        const skipPatterns = [
            '/logout', '/login', '/signin', '/signup', '/switch-role', '/switch_role',
            '/excel', '/pdf', '/print', '/export', '/download-apk', '/download/',
            '/skl/file', '/skl/view/', '/uploads/', '/assets/', '/api/', '/storage/', '/card/'
        ];
        if (skipPatterns.some((pat) => p.includes(pat))) return true;
        if (/\.(pdf|xlsx?|docx?|pptx?|zip|rar|csv|jpe?g|png|webp|gif|mp4|webm|apk)$/i.test(p)) return true;
        return false;
    }

    function shouldSkipLink(a, e) {
        if (!a || !a.href) return true;
        if (e && (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey)) return true;
        if (a.hasAttribute('download') || a.hasAttribute('data-no-spa')) return true;
        const target = (a.getAttribute('target') || '').toLowerCase();
        if (target && target !== '_self') return true;
        const rawHref = (a.getAttribute('href') || '').trim();
        if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) return true;

        let url;
        try {
            url = new URL(a.href, window.location.href);
        } catch (_) {
            return true;
        }
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return true;
        return shouldSkipUrl(url);
    }

    function loadExternalAssets(doc) {
        // 1. Append any missing stylesheets (non-blocking or immediate)
        doc.querySelectorAll('link[rel="stylesheet"][href]').forEach((linkEl) => {
            try {
                const absHref = new URL(linkEl.getAttribute('href'), window.location.href).href;
                if (loadedStylesheets.has(absHref)) return;
                loadedStylesheets.add(absHref);
                const newLink = document.createElement('link');
                newLink.rel = 'stylesheet';
                newLink.href = absHref;
                document.head.appendChild(newLink);
            } catch (_) {}
        });

        // 2. Sequentially load any missing external scripts (e.g. Leaflet, FullCalendar, ApexCharts)
        const pendingScripts = [];
        doc.querySelectorAll('script[src]').forEach((scriptEl) => {
            const rawSrc = scriptEl.getAttribute('src');
            if (!rawSrc) return;
            try {
                const absSrc = new URL(rawSrc, window.location.href).href;
                if (loadedExternalScripts.has(absSrc)) return;
                if (scriptEl.type === 'module' && absSrc.includes('/build/assets/')) return;
                pendingScripts.push({ src: absSrc, type: scriptEl.getAttribute('type') || '' });
            } catch (_) {}
        });

        return pendingScripts.reduce((chain, item) => {
            return chain.then(() => new Promise((resolve) => {
                if (loadedExternalScripts.has(item.src)) {
                    resolve();
                    return;
                }
                const s = document.createElement('script');
                s.src = item.src;
                if (item.type) s.type = item.type;
                s.onload = () => { loadedExternalScripts.add(item.src); resolve(); };
                s.onerror = () => resolve();
                document.head.appendChild(s);
            }));
        }, Promise.resolve());
    }

    function syncSidebarActive(newDoc) {
        const curSidebar = document.getElementById('sidebar-scroll-container');
        const newSidebar = newDoc.getElementById('sidebar-scroll-container');
        if (!curSidebar || !newSidebar) return;

        const savedScroll = curSidebar.scrollTop;
        document.documentElement.setAttribute('data-sidebar-booting', '1');

        // 1. Sync every <a> link & its icon using the authoritative server-rendered newSidebar
        const newLinks = newSidebar.querySelectorAll('a[href]');
        const curLinks = curSidebar.querySelectorAll('a[href]');

        const newLinkMap = new Map();
        newLinks.forEach((nl) => {
            const href = nl.getAttribute('href') || '';
            newLinkMap.set(href, {
                isMenuActive: nl.classList.contains('menu-item-active'),
                isDropdownActive: nl.classList.contains('menu-dropdown-item-active'),
            });
        });

        curLinks.forEach((link) => {
            const href = link.getAttribute('href') || '';
            const state = newLinkMap.get(href);
            if (!state) return;

            if (link.classList.contains('menu-item')) {
                link.classList.toggle('menu-item-active', state.isMenuActive);
                link.classList.toggle('menu-item-inactive', !state.isMenuActive);
                const iconSpan = link.querySelector('.menu-item-icon-active, .menu-item-icon-inactive');
                if (iconSpan) {
                    iconSpan.classList.toggle('menu-item-icon-active', state.isMenuActive);
                    iconSpan.classList.toggle('menu-item-icon-inactive', !state.isMenuActive);
                }
            } else if (link.classList.contains('menu-dropdown-item')) {
                link.classList.toggle('menu-dropdown-item-active', state.isDropdownActive);
                link.classList.toggle('menu-dropdown-item-inactive', !state.isDropdownActive);
            }
        });

        // 2. Sync parent dropdown buttons, icons, and open state (only touch when actually changed)
        const newButtons = newSidebar.querySelectorAll('li > button.menu-item');
        const curButtons = curSidebar.querySelectorAll('li > button.menu-item');
        curButtons.forEach((btn, idx) => {
            const newBtn = newButtons[idx];
            if (!newBtn) return;
            const isActive = newBtn.classList.contains('menu-item-active');
            btn.classList.toggle('menu-item-active', isActive);
            btn.classList.toggle('menu-item-inactive', !isActive);
            const iconSpan = btn.querySelector('.menu-item-icon-active, .menu-item-icon-inactive');
            if (iconSpan) {
                iconSpan.classList.toggle('menu-item-icon-active', isActive);
                iconSpan.classList.toggle('menu-item-icon-inactive', !isActive);
            }
            if (window.Alpine) {
                const li = btn.closest('li');
                if (li) {
                    try {
                        const data = window.Alpine.$data(li);
                        if (data && typeof data.open !== 'undefined' && Boolean(data.open) !== Boolean(isActive)) {
                            data.open = isActive;
                        }
                    } catch (_) {}
                }
            }
        });

        curSidebar.scrollTop = savedScroll;
        sessionStorage.setItem('sidebarScrollTop', String(savedScroll));
        requestAnimationFrame(() => {
            curSidebar.scrollTop = savedScroll;
            document.documentElement.removeAttribute('data-sidebar-booting');
        });
    }

    function syncBottomNavActive(newDoc) {
        const curNav = document.getElementById('mobile-bottom-nav');
        const newNav = newDoc.getElementById('mobile-bottom-nav');
        if (!curNav || !newNav) return;

        curNav.innerHTML = newNav.innerHTML;
        if (window.Alpine && typeof window.Alpine.initTree === 'function') {
            try { window.Alpine.initTree(curNav); } catch (_) {}
        }
    }

    function syncPublicNavActive(newDoc) {
        const curNav = document.getElementById('public-navigation');
        const newNav = newDoc.getElementById('public-navigation');
        if (!curNav || !newNav) return;

        const newActiveHrefs = new Set();
        newNav.querySelectorAll('a.public-nav-link.is-active').forEach((a) => {
            newActiveHrefs.add(a.getAttribute('href') || '');
        });
        curNav.querySelectorAll('a.public-nav-link').forEach((a) => {
            a.classList.toggle('is-active', newActiveHrefs.has(a.getAttribute('href') || ''));
        });

        const newTriggers = newNav.querySelectorAll('button.public-nav-trigger');
        const curTriggers = curNav.querySelectorAll('button.public-nav-trigger');
        curTriggers.forEach((btn, idx) => {
            const nb = newTriggers[idx];
            if (!nb) return;
            btn.classList.toggle('is-active', nb.classList.contains('is-active'));
        });
    }

    function executeInlineScripts(container) {
        container.querySelectorAll('script').forEach((oldScript) => {
            if (oldScript.src) {
                oldScript.remove();
                return;
            }
            const type = (oldScript.getAttribute('type') || '').toLowerCase();
            if (type && type !== 'text/javascript' && type !== 'module') return;
            try {
                const s = document.createElement('script');
                if (type) s.type = type;
                s.textContent = oldScript.textContent;
                oldScript.parentNode.replaceChild(s, oldScript);
            } catch (_) {}
        });
    }

    async function navigateTo(url, pushState = true) {
        const main = document.getElementById('main-content');
        if (!main) {
            window.location.href = url;
            return;
        }

        if (activeController) {
            try { activeController.abort(); } catch (_) {}
        }
        activeController = new AbortController();
        showBar();

        try {
            const res = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                signal: activeController.signal,
                headers: {
                    'X-Soft-Nav': '1',
                    'Accept': 'text/html'
                }
            });

            if (!res.ok) {
                window.location.href = url;
                return;
            }

            const ct = (res.headers.get('content-type') || '').toLowerCase();
            if (!ct.includes('text/html')) {
                window.location.href = url;
                return;
            }

            const finalUrl = res.url || url;
            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const newMain = doc.getElementById('main-content');
            const sameLayout = (doc.body.classList.contains('public-site') === document.body.classList.contains('public-site'));

            if (!newMain || !sameLayout) {
                window.location.href = finalUrl;
                return;
            }

            // Load any page-specific external stylesheets/scripts smoothly before swapping DOM
            await loadExternalAssets(doc);

            const applySwap = () => {
                if (doc.title) document.title = doc.title;

                const newCsrf = doc.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                if (newCsrf) {
                    const curCsrf = document.querySelector('meta[name="csrf-token"]');
                    if (curCsrf) curCsrf.setAttribute('content', newCsrf);
                    document.querySelectorAll('input[name="_token"]').forEach((inp) => {
                        inp.value = newCsrf;
                    });
                }

                if (window.Alpine && typeof window.Alpine.destroyTree === 'function') {
                    try { window.Alpine.destroyTree(main); } catch (_) {}
                }

                main.innerHTML = newMain.innerHTML;
                executeInlineScripts(main);

                if (pushState) {
                    history.pushState({ softNav: true, url: finalUrl }, doc.title || '', finalUrl);
                }

                // Close mobile sidebar drawer only if currently open on small screens
                if (window.innerWidth < 768 && window.Alpine && window.Alpine.store && window.Alpine.store('sidebar')) {
                    try {
                        if (window.Alpine.store('sidebar').isMobileOpen) {
                            window.Alpine.store('sidebar').isMobileOpen = false;
                        }
                    } catch (_) {}
                }

                if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                    try { window.Alpine.initTree(main); } catch (_) {}
                }

                if (typeof window.__bindConfirmForms === 'function') {
                    try { window.__bindConfirmForms(main); } catch (_) {}
                }

                if (typeof window.__initResponsiveTables === 'function') {
                    try { window.__initResponsiveTables(main); } catch (_) {}
                }

                if (typeof window.__initIndoDatePickers === 'function') {
                    try { window.__initIndoDatePickers(main); } catch (_) {}
                }

                if (typeof window.__initClockPickers === 'function') {
                    try { window.__initClockPickers(main); } catch (_) {}
                }

                if (typeof window.__dedupeInlineAlerts === 'function') {
                    try { window.__dedupeInlineAlerts(main); } catch (_) {}
                }

                syncSidebarActive(doc);
                syncBottomNavActive(doc);
                syncPublicNavActive(doc);

                // Reset scroll of main content area only (sidebar stays untouched)
                const scrollParent = main.closest('.overflow-y-auto');
                if (scrollParent) {
                    scrollParent.scrollTop = 0;
                } else {
                    window.scrollTo({ top: 0, behavior: 'instant' });
                }

                // Ensure public [data-aos] sections render immediately and never stay stuck at opacity: 0
                if (document.body.classList.contains('public-site')) {
                    const aosNodes = main.querySelectorAll('[data-aos]');
                    if (aosNodes.length) {
                        const vh = window.innerHeight || document.documentElement.clientHeight || 800;
                        aosNodes.forEach((el) => {
                            const rect = el.getBoundingClientRect();
                            if (rect.top <= vh + 140 || rect.height === 0) {
                                el.classList.add('aos-init', 'aos-animate');
                            }
                        });
                    }
                    if (typeof window.__initPublicAos === 'function') {
                        try { window.__initPublicAos(main); } catch (_) {}
                    } else if (window.AOS && typeof window.AOS.refreshHard === 'function') {
                        try { window.AOS.refreshHard(); } catch (_) {}
                    }
                } else if (window.AOS && typeof window.AOS.refreshHard === 'function') {
                    try { window.AOS.refreshHard(); } catch (_) {}
                }
            };

            applySwap();
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            window.location.href = url;
        } finally {
            hideBar();
        }
    }

    document.addEventListener('click', function (e) {
        const a = e.target.closest('a[href]');
        if (shouldSkipLink(a, e)) return;
        e.preventDefault();
        navigateTo(a.href, true);
    });

    // Smoothly handle GET filter/search forms (keeps sidebar & header completely static without page reload)
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form || form.tagName !== 'FORM') return;
        if (e.defaultPrevented || form.hasAttribute('data-no-spa')) return;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method !== 'GET') return;
        const target = (form.getAttribute('target') || '').toLowerCase();
        if (target && target !== '_self') return;

        let url;
        try {
            url = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        } catch (_) {
            return;
        }
        if (shouldSkipUrl(url)) return;

        const params = new URLSearchParams(new FormData(form));
        url.search = params.toString();
        e.preventDefault();
        navigateTo(url.toString(), true);
    });

    window.addEventListener('popstate', function () {
        navigateTo(window.location.href, false);
    });
})();
</script>
