@php
    $navUser = auth()->user();
    $uaStr = (string) request()->userAgent();
    $isNativeApp = (str_contains($uaStr, 'SMANBenlutuApp') || str_contains($uaStr, 'SMANBenlutuIOS'))
        && $navUser && !$navUser->isAdmin();
@endphp

@if($isNativeApp)
    <nav id="mobile-bottom-nav"
         aria-label="Navigasi Aplikasi Mobile"
         class="fixed inset-x-0 bottom-0 z-999 border-t border-gray-200/90 bg-white/95 backdrop-blur-lg shadow-[0_-4px_20px_rgba(15,23,42,0.08)] dark:border-gray-800 dark:bg-gray-900/95 pb-[env(safe-area-inset-bottom)]">
        <div class="grid grid-cols-4 h-16 max-w-3xl mx-auto">
            <a href="{{ route('mobile.home') }}" data-no-spa
               class="flex flex-col items-center justify-center gap-1 text-gray-500 hover:text-brand-600 dark:text-gray-400 dark:hover:text-brand-400 font-medium transition active:scale-95">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5M5 9.5V20a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V9.5" />
                </svg>
                <span class="text-[11px] leading-none">Beranda</span>
            </a>

            <a href="{{ route('mobile.informasi') }}" data-no-spa
               class="flex flex-col items-center justify-center gap-1 text-gray-500 hover:text-brand-600 dark:text-gray-400 dark:hover:text-brand-400 font-medium transition active:scale-95">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                </svg>
                <span class="text-[11px] leading-none">Informasi</span>
            </a>

            <a href="{{ route('mobile.pesan') }}" data-no-spa
               class="flex flex-col items-center justify-center gap-1 text-gray-500 hover:text-brand-600 dark:text-gray-400 dark:hover:text-brand-400 font-medium transition active:scale-95">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
                <span class="text-[11px] leading-none">Pesan</span>
            </a>

            <a href="{{ route('mobile.profil') }}" data-no-spa
               class="flex flex-col items-center justify-center gap-1 text-gray-500 hover:text-brand-600 dark:text-gray-400 dark:hover:text-brand-400 font-medium transition active:scale-95">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
                <span class="text-[11px] leading-none">Profil</span>
            </a>
        </div>
    </nav>
@endif
