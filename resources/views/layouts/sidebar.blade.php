<aside id="sidebar"
    class="sidebar flex h-screen flex-col border-r border-gray-200 bg-white transition-all duration-300 shrink-0 dark:border-gray-800 dark:bg-gray-900 rtl:border-r-0 rtl:border-l max-md:fixed max-md:top-0 max-md:start-0 max-md:z-99999 md:relative md:top-auto md:start-auto md:z-30 md:translate-x-0!"
    :class="{
        'w-[290px] md:w-[220px] xl:w-[290px] px-5 md:px-3 xl:px-5': $store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen,
        'md:w-[90px] w-[290px] md:px-3 px-5 sidebar-collapsed': !$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen,
        'max-md:translate-x-0': $store.sidebar.isMobileOpen,
        'max-md:-translate-x-full max-md:rtl:translate-x-full': !$store.sidebar.isMobileOpen
    }"
    @mouseenter="if (!$store.sidebar.isExpanded) $store.sidebar.setHovered(true)"
    @mouseleave="$store.sidebar.setHovered(false)"
    aria-label="sidebar navigation">
    
    <!-- Logo Section -->
    <div class="py-4 xl:py-5 flex items-center border-b border-gray-100 dark:border-gray-800 shrink-0"
         :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen) ? 'justify-center px-0' : 'justify-between px-3 md:px-1.5 xl:px-3'">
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

    <!-- Scrollable Navigation Menu (Auto-scrolls active item into view so bottom menus never hide off-screen) -->
    <div id="sidebar-scroll-container"
         x-init="(() => {
             const saved = sessionStorage.getItem('sidebarScrollTop');
             if (saved !== null) {
                 $el.scrollTop = parseInt(saved, 10) || 0;
             }
             const scrollToActive = () => {
                 const active = $el.querySelector('.menu-dropdown-item-active') || $el.querySelector('.menu-item-active');
                 if (!active) return;
                 const containerRect = $el.getBoundingClientRect();
                 const itemRect = active.getBoundingClientRect();
                 if (itemRect.height <= 0) return;
                 if (itemRect.bottom > containerRect.bottom - 20 || itemRect.top < containerRect.top + 20) {
                     const targetTop = $el.scrollTop + (itemRect.top - containerRect.top) - ($el.clientHeight / 2) + (itemRect.height / 2);
                     $el.scrollTo({ top: Math.max(0, targetTop), behavior: 'instant' });
                     sessionStorage.setItem('sidebarScrollTop', String($el.scrollTop));
                 }
             };
             $nextTick(() => setTimeout(scrollToActive, 90));
             setTimeout(scrollToActive, 260);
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
         :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen) ? 'px-0 no-scrollbar' : 'px-2 md:px-1 xl:px-2 custom-scrollbar'"
         class="flex-1 overflow-y-auto overscroll-contain scroll-smooth duration-300 ease-linear py-4 pb-24">
        <nav>
            <ul class="flex flex-col gap-1">
                @include('layouts.partials.admin-sidebar-menu')
            </ul>
        </nav>
    </div>
</aside>
