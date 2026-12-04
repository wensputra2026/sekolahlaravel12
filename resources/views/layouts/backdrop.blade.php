<div x-show="$store.sidebar.isMobileOpen" @click="$store.sidebar.setMobileOpen(false)"
    x-transition:enter="transition-opacity duration-200" x-transition:enter-start="opacity-0" x-transition:leave="transition-opacity duration-200" x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-99 bg-gray-900/50 backdrop-blur-xs lg:hidden dark:bg-black/70" x-cloak aria-hidden="true"></div>
