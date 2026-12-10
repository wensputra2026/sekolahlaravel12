<!DOCTYPE html>
<html lang="id" dir="ltr" class="h-full bg-slate-100 dark:bg-gray-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#071b4d">
    <link rel="apple-touch-icon" href="{{ asset('uploads/images/logo.png') }}">

    @include('layouts.head-meta')
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
    </style>
    <script>
        (function () {
            if (localStorage.getItem('theme') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        })();
        document.addEventListener('alpine:init', () => {
            Alpine.store('theme', {
                theme: localStorage.getItem('theme') === 'dark' ? 'dark' : 'light',
                toggle() {
                    this.theme = this.theme === 'dark' ? 'light' : 'dark';
                    localStorage.setItem('theme', this.theme);
                    document.documentElement.classList.toggle('dark', this.theme === 'dark');
                }
            });
        });
    </script>
</head>
<body class="font-outfit antialiased text-gray-900 dark:text-white bg-slate-50 dark:bg-gray-950 selection:bg-warning-200 selection:text-gray-950">
    @php
        $isMobileV2Native = str_contains((string) request()->userAgent(), 'SMANBenlutuMobile/2.0');
    @endphp
    <div x-data="{
            isOffline: !navigator.onLine,
            navigating: false,
            init() {
                window.addEventListener('online', () => { this.isOffline = false; });
                window.addEventListener('offline', () => { this.isOffline = true; });
                window.addEventListener('pageshow', () => { this.navigating = false; });
                document.addEventListener('click', (e) => {
                    const a = e.target.closest('a[href]');
                    if (!a) return;
                    const href = a.getAttribute('href') || '';
                    if (!href || href.startsWith('#') || href.startsWith('javascript:') || a.target === '_blank' || a.hasAttribute('download')) return;
                    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                    this.navigating = true;
                    setTimeout(() => { this.navigating = false; }, 6000);
                });
            }
        }"
         class="min-h-screen w-full bg-slate-50 dark:bg-gray-950 relative {{ $isMobileV2Native ? 'pb-6' : 'pb-24' }}">

        {{-- Top Gold Shimmer Progress Bar on Navigation --}}
        <div x-show="navigating" x-cloak
             class="fixed inset-x-0 top-0 z-99999 h-1 overflow-hidden bg-brand-950/30">
            <div class="mobile-gold-stripe h-full w-full animate-pulse"></div>
        </div>

        {{-- Subtle Offline Connection Banner --}}
        <div x-show="isOffline" x-cloak x-transition
             class="sticky top-0 z-9999 flex items-center justify-between gap-2 bg-error-600 px-4 py-2 text-xs font-semibold text-white shadow-theme-sm">
            <span class="flex items-center gap-2">
                <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 5.636a9 9 0 010 12.728M5.636 18.364a9 9 0 010-12.728M12 9v4m0 4h.01"/></svg>
                <span>Koneksi internet terputus. Beberapa data mungkin tidak terbaru.</span>
            </span>
            <button type="button" @click="window.location.reload()" class="rounded-lg bg-white/20 px-2.5 py-1 text-[11px] font-bold hover:bg-white/30 cursor-pointer">
                Muat Ulang
            </button>
        </div>

        {{-- Instant In-App APK Update Banner & Modal (Legacy v1 APK only) --}}
        @if(!$isMobileV2Native)
            <x-mobile.apk-update-guard />
        @endif

        @yield('mobile_content')

        {{-- Subtle Skeleton Curtain while Navigating between Screens --}}
        <div x-show="navigating" x-cloak x-transition.opacity.duration.150ms
             class="fixed inset-x-0 bottom-16 top-0 z-999 pointer-events-none bg-slate-50/75 backdrop-blur-[1px] dark:bg-gray-950/75 flex flex-col justify-start pt-20 px-4">
            <div class="mx-auto w-full max-w-4xl space-y-4">
                <x-mobile.skeleton-card variant="kpi" :count="2" />
                <x-mobile.skeleton-card variant="list" :count="2" />
            </div>
        </div>

        {{-- Fixed 4-Tab Bottom Bar Responsive (Legacy v1 APK / Web Mobile only — hidden in Native v2.0) --}}
        @if(!$isMobileV2Native)
        <nav aria-label="Navigasi Aplikasi Mobile"
             class="fixed inset-x-0 bottom-0 z-9999 w-full border-t border-gray-200/90 bg-white/95 backdrop-blur-lg shadow-[0_-6px_24px_rgba(7,27,77,0.08)] dark:border-gray-800 dark:bg-gray-900/95 pb-[env(safe-area-inset-bottom)]">
            <div class="mx-auto max-w-3xl grid grid-cols-4 h-16">
                @php
                    $tabs = [
                        ['key' => 'home', 'label' => 'Beranda', 'href' => route('mobile.home')],
                        ['key' => 'informasi', 'label' => 'Informasi', 'href' => route('mobile.informasi')],
                        ['key' => 'pesan', 'label' => 'Pesan', 'href' => route('mobile.pesan'), 'badge' => $unreadCount ?? 0],
                        ['key' => 'profil', 'label' => 'Profil', 'href' => route('mobile.profil')],
                    ];
                @endphp

                @foreach($tabs as $t)
                    @php $isAct = ($activeTab ?? 'home') === $t['key']; @endphp
                    <a href="{{ $t['href'] }}"
                       class="relative flex flex-col items-center justify-center gap-1 transition-all duration-150 active:scale-95 {{ $isAct ? 'text-brand-800 dark:text-warning-400 font-extrabold' : 'text-gray-500 hover:text-brand-700 dark:text-gray-400 dark:hover:text-gray-200 font-medium' }}">
                        @if($isAct)
                            <span class="mobile-gold-stripe absolute top-0 h-0.5 w-10 rounded-b-full"></span>
                        @endif
                        <span class="relative">
                            @if($t['key'] === 'home')
                                <svg class="size-6" fill="{{ $isAct ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5M5 9.5V20a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V9.5" />
                                </svg>
                            @elseif($t['key'] === 'informasi')
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="{{ $isAct ? '2.2' : '1.9' }}" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                                </svg>
                            @elseif($t['key'] === 'pesan')
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="{{ $isAct ? '2.2' : '1.9' }}" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                @if(!empty($t['badge']))
                                    <span class="absolute -top-1 -end-1.5 flex min-w-4 h-4 items-center justify-center rounded-full bg-error-500 px-1 text-[9px] font-extrabold text-white ring-2 ring-white dark:ring-gray-900">
                                        {{ $t['badge'] > 9 ? '9+' : $t['badge'] }}
                                    </span>
                                @endif
                            @else
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="{{ $isAct ? '2.2' : '1.9' }}" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            @endif
                        </span>
                        <span class="text-[11px] leading-none">{{ $t['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </nav>
        @endif
    </div>

    <x-common.toast />
    <x-mobile.offline-cache-script />
    <x-chat.global-sound-notifier />
    <x-mobile.gps-guard />
</body>
</html>
