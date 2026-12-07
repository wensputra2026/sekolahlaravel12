<aside id="sidebar"
    class="sidebar flex h-screen flex-col border-r border-gray-200 bg-white transition-[width,padding,transform] duration-200 shrink-0 dark:border-gray-800 dark:bg-gray-900 rtl:border-r-0 rtl:border-l w-[290px] md:w-[220px] xl:w-[290px] px-5 md:px-3 xl:px-5 max-md:fixed max-md:top-0 max-md:start-0 max-md:z-99999 md:relative md:top-auto md:start-auto md:z-30 md:translate-x-0!"
    :class="{
        'md:w-[90px]! xl:w-[90px]! md:px-3! xl:px-3! sidebar-collapsed': !$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen,
        'max-md:translate-x-0': $store.sidebar.isMobileOpen,
        'max-md:-translate-x-full max-md:rtl:translate-x-full': !$store.sidebar.isMobileOpen
    }"
    @mouseenter="if (!$store.sidebar.isExpanded) $store.sidebar.setHovered(true)"
    @mouseleave="$store.sidebar.setHovered(false)"
    aria-label="sidebar navigation">
    
    <!-- Logo Section -->
    <div class="py-4 xl:py-5 flex items-center border-b border-gray-100 dark:border-gray-800 shrink-0 justify-between px-3 md:px-1.5 xl:px-3"
         :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen) ? 'justify-center! px-0!' : ''">
        <a href="{{ url('admin/dashboard') }}" class="flex items-center gap-2.5 xl:gap-3 no-underline overflow-hidden">
            <div class="flex h-9 w-9 xl:h-10 xl:w-10 shrink-0 items-center justify-center">
                <img src="{{ function_exists('school_logo') ? school_logo() : '/assets/images/logo/logo-icon.svg' }}" alt="Logo" class="h-9 w-9 xl:h-10 xl:w-10 object-contain" onerror="this.onerror=null; this.src='/assets/images/logo/logo-icon.svg'">
            </div>
            <div x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen" class="flex items-center overflow-hidden text-start">
                <span class="font-bold text-[13px] xl:text-sm text-gray-900 dark:text-white truncate tracking-tight">{{ function_exists('school_name') ? school_name('SMA Negeri Benlutu') : 'SMA Negeri Benlutu' }}</span>
            </div>
        </a>
        <button type="button" @click="$store.sidebar.toggleMobileOpen()" class="md:hidden p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer" aria-label="Toggle Mobile Sidebar">
            <x-svg.x class="size-5" />
        </button>
    </div>

    <!-- Scrollable Navigation Menu (Restores exact scroll position instantly with zero jump) -->
    <div id="sidebar-scroll-container"
         x-init="(() => {
             const restoreScroll = () => {
                 const saved = sessionStorage.getItem('sidebarScrollTop');
                 if (saved !== null) {
                     $el.scrollTop = parseInt(saved, 10) || 0;
                 }
                 const active = $el.querySelector('.menu-dropdown-item-active') || $el.querySelector('.menu-item-active');
                 if (!active) return;
                 const containerRect = $el.getBoundingClientRect();
                 const itemRect = active.getBoundingClientRect();
                 if (itemRect.height <= 0) return;
                 if (itemRect.bottom > containerRect.bottom || itemRect.top < containerRect.top) {
                     const targetTop = $el.scrollTop + (itemRect.top - containerRect.top) - ($el.clientHeight / 2) + (itemRect.height / 2);
                     $el.scrollTop = Math.max(0, targetTop);
                     sessionStorage.setItem('sidebarScrollTop', String($el.scrollTop));
                 }
             };
             $nextTick(restoreScroll);
         })()"
         @scroll.passive="sessionStorage.setItem('sidebarScrollTop', String($el.scrollTop))"
         @click="const clickedBtn = $event.target.closest('li > button.menu-item');
                 if (clickedBtn && window.Alpine) {
                     $el.querySelectorAll('li > button.menu-item').forEach((otherBtn) => {
                         if (otherBtn !== clickedBtn) {
                             const otherLi = otherBtn.closest('li');
                             if (otherLi) {
                                 try {
                                     const d = window.Alpine.$data(otherLi);
                                     if (d && typeof d.open !== 'undefined') d.open = false;
                                 } catch (_) {}
                             }
                         }
                     });
                 }
                 if ($event.target.closest('a')) { sessionStorage.setItem('sidebarScrollTop', String($el.scrollTop)); if (window.innerWidth < 768) { $store.sidebar.setMobileOpen(false); } }"
         :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen) ? 'px-0! no-scrollbar' : ''"
         class="flex-1 overflow-y-auto overscroll-contain px-2 md:px-1 xl:px-2 custom-scrollbar py-4 pb-24">
        <nav>
            <ul class="flex flex-col gap-1">
                @include('layouts.partials.admin-sidebar-menu')
            </ul>
        </nav>

        {{-- Native Android APK Version Card & Manual Update Check (only visible inside Android APK) --}}
        <div x-cloak
             x-data="{
                isApk: false,
                verLabel: '',
                hasBridgeCheck: false,
                init() {
                    const ua = navigator.userAgent || '';
                    const bridge = window.SMANBenApp;
                    if (bridge && typeof bridge.getVersionName === 'function') {
                        const vn = bridge.getVersionName();
                        const vc = typeof bridge.getVersionCode === 'function' ? bridge.getVersionCode() : 0;
                        if (vn) {
                            this.isApk = true;
                            this.verLabel = vc > 0 ? ('v' + vn + ' (Build ' + vc + ')') : ('v' + vn);
                            this.hasBridgeCheck = typeof bridge.checkForUpdate === 'function';
                            return;
                        }
                    }
                    const m = ua.match(/SMANBenlutuApp\/([0-9A-Za-z._-]+)/i);
                    if (m && m[1]) {
                        this.isApk = true;
                        this.verLabel = 'v' + m[1];
                        this.hasBridgeCheck = !!(bridge && typeof bridge.checkForUpdate === 'function');
                    }
                },
                checkUpdate() {
                    if (window.SMANBenApp && typeof window.SMANBenApp.checkForUpdate === 'function') {
                        window.SMANBenApp.checkForUpdate();
                    } else {
                        window.location.href = '{{ url('download-apk') }}';
                    }
                }
             }"
             x-show="isApk && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)"
             class="mt-6 mb-4 rounded-xl border border-brand-200 bg-brand-50/70 p-3 dark:border-brand-500/20 dark:bg-brand-500/10">
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-brand-600 dark:text-brand-400">SMAN Benlutu Mobile</span>
                    <span class="block truncate text-xs font-extrabold text-gray-900 dark:text-white" x-text="verLabel"></span>
                </div>
                <button type="button" @click="checkUpdate()"
                    class="shrink-0 rounded-lg bg-brand-500 px-2.5 py-1.5 text-[11px] font-bold text-white hover:bg-brand-600 transition cursor-pointer">
                    Cek Update
                </button>
            </div>
        </div>
    </div>
    <script>
        (function () {
            var el = document.getElementById('sidebar-scroll-container');
            var saved = sessionStorage.getItem('sidebarScrollTop');
            if (el && saved !== null) {
                el.scrollTop = parseInt(saved, 10) || 0;
            }
        })();
    </script>
</aside>
