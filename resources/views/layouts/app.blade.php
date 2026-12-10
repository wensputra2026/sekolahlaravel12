<!DOCTYPE html>
<html lang="id" dir="ltr" class="h-full bg-gray-50 dark:bg-gray-900">

<head>
    <script>
        (function () {
            var doc = document.documentElement;
            if (localStorage.getItem('dir') === 'rtl') doc.setAttribute('dir', 'rtl');
            doc.setAttribute('data-sidebar-booting', '1');
            if (window.innerWidth >= 768 && localStorage.getItem('sidebarExpanded') === 'false') {
                doc.setAttribute('data-sidebar-collapsed', '1');
            }
        })();
    </script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b3d91">
    <link rel="apple-touch-icon" href="{{ asset('uploads/images/logo.png') }}">

    @include('layouts.head-meta')

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Theme Store -->
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
    <!-- Theme Store -->
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('theme', {
                init() {
                    const savedTheme = localStorage.getItem('theme');
                    this.theme = savedTheme === 'dark' ? 'dark' : 'light';
                    this.updateTheme();
                },
                theme: 'light',
                resolvedTheme: 'light',
                set(value) {
                    value = value === 'dark' ? 'dark' : 'light';
                    this.theme = value;
                    localStorage.setItem('theme', value);
                    this.updateTheme();
                    window.dispatchEvent(new CustomEvent('theme-changed', { detail: value }));
                },
                toggle() {
                    this.set(this.resolvedTheme === 'dark' ? 'light' : 'dark');
                },
                updateTheme() {
                    const html = document.documentElement;
                    const isDark = this.theme === 'dark';
                    if (isDark) {
                        html.classList.add('dark');
                    } else {
                        html.classList.remove('dark');
                    }

                    this.resolvedTheme = isDark ? 'dark' : 'light';
                    html.setAttribute('data-color-scheme', this.resolvedTheme);
                    html.dataset['theme'] = this.resolvedTheme;
                    html.style.colorScheme = this.resolvedTheme;
                    if (document.body) {
                        document.body.dataset['theme'] = this.resolvedTheme;
                        document.body.style.colorScheme = this.resolvedTheme;
                    }
                }
            });

            Alpine.store('sidebar', {
                isExpanded: true,
                isMobileOpen: false,
                isHovered: false,

                init() {
                    const savedState = localStorage.getItem('sidebarExpanded');
                    if (window.innerWidth >= 768) {
                        this.isExpanded = savedState === 'false' ? false : true;
                    } else {
                        this.isExpanded = false;
                    }
                    this.isMobileOpen = false;
                    document.documentElement.toggleAttribute('data-sidebar-collapsed', window.innerWidth >= 768 && !this.isExpanded);

                    window.addEventListener('resize', () => {
                        this.handleResize();
                    });
                },

                handleResize() {
                    if (window.innerWidth < 768) {
                        this.isMobileOpen = false;
                        this.isExpanded = false;
                        document.documentElement.removeAttribute('data-sidebar-collapsed');
                    } else {
                        this.isMobileOpen = false;
                        const savedState = localStorage.getItem('sidebarExpanded');
                        this.isExpanded = savedState === 'false' ? false : true;
                        document.documentElement.toggleAttribute('data-sidebar-collapsed', !this.isExpanded);
                    }
                },

                toggleExpanded() {
                    this.isExpanded = !this.isExpanded;
                    this.isMobileOpen = false;
                    
                    if (window.innerWidth >= 768) {
                        localStorage.setItem('sidebarExpanded', this.isExpanded);
                        document.documentElement.toggleAttribute('data-sidebar-collapsed', !this.isExpanded);
                    }
                },

                toggleMobileOpen() {
                    this.isMobileOpen = !this.isMobileOpen;
                },

                setMobileOpen(val) {
                    this.isMobileOpen = val;
                },

                setHovered(val) {
                    if (window.innerWidth >= 768 && !this.isExpanded) {
                        this.isHovered = val;
                    }
                }
            });
        });
    </script>

    <!-- Apply dark mode immediately to prevent flash -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme');
            const isDark = savedTheme === 'dark';
            if (isDark) {
                document.documentElement.classList.add('dark');
                document.documentElement.setAttribute('data-color-scheme', 'dark');
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.setAttribute('data-color-scheme', 'light');
            }
        })();
        document.addEventListener('alpine:initialized', () => {
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    document.documentElement.removeAttribute('data-sidebar-booting');
                });
            });
        });
    </script>
</head>

<body>
    @php
        $uaStr = (string) request()->userAgent();
        $isMobileV2Native = str_contains($uaStr, 'SMANBenlutuMobile/2.0');
        $isNativeMobileApp = is_native_mobile_app(request()) && auth()->check();
        $isLegacyV1MobileApp = $isNativeMobileApp && !$isMobileV2Native;
        $isDesktopOs = (bool) preg_match('/Windows NT|Win64|WOW64|CrOS/i', $uaStr);
        $enforceTabletTouchGate = !$isNativeMobileApp && !$isDesktopOs && auth()->check() && !auth()->user()->isAdmin();
    @endphp

    <div class="flex h-screen overflow-hidden" x-data>
        @if(!$isNativeMobileApp)
            @include('layouts.backdrop')
            @include('layouts.sidebar')
        @endif

        <div class="relative flex flex-1 flex-col overflow-x-hidden overflow-y-auto min-w-0">
            @if(!$isMobileV2Native)
                <!-- app header start -->
                @include('layouts.app-header')
                <!-- app header end -->
            @endif
            <main id="main-content" class="flex-1 w-full">
                @if(is_archive_school_year())
                    @php
                        $archViewed = active_school_year();
                        $archOfficial = official_school_year();
                        $archLocked = is_archive_year_locked();
                    @endphp
                    <div class="border-b px-4 py-2.5 text-xs md:px-6 {{ $archLocked ? 'border-warning-200 bg-warning-50/90 text-warning-900 dark:border-warning-500/30 dark:bg-warning-500/15 dark:text-warning-200' : 'border-error-200 bg-error-50/85 text-error-900 dark:border-error-500/30 dark:bg-error-500/15 dark:text-error-200' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <x-svg.alert class="size-4 shrink-0 {{ $archLocked ? 'text-warning-600 dark:text-warning-400' : 'text-error-600 dark:text-error-400' }}" />
                                <span>
                                    @if($archLocked)
                                        <strong>Mode Arsip (Terkunci — Hanya Lihat &amp; Cetak):</strong>
                                    @else
                                        <strong>Mode Arsip (Kunci Dibuka Sementara oleh Admin):</strong>
                                    @endif
                                    T.A. <strong>{{ $archViewed->year ?? '-' }} ({{ $archViewed->semester ?? '-' }})</strong>.
                                    TA Aktif: <strong>{{ $archOfficial->year ?? '-' }} ({{ $archOfficial->semester ?? '-' }})</strong>.
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if(auth()->user()?->isAdmin() && $archViewed)
                                    <form action="{{ route('admin.master.tahun_ajaran.toggleLock', $archViewed->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition cursor-pointer {{ $archLocked ? 'border-warning-300 bg-white text-warning-800 hover:bg-warning-100 dark:border-warning-500/40 dark:bg-gray-900 dark:text-warning-300' : 'border-error-300 bg-white text-error-700 hover:bg-error-100 dark:border-error-500/40 dark:bg-gray-900 dark:text-error-300' }}">
                                            {{ $archLocked ? 'Buka Kunci Sementara' : 'Kunci Kembali' }}
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('admin.master.tahun_ajaran.switch') }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="reset" value="1">
                                    <button type="submit" class="rounded-lg bg-warning-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-warning-700 transition cursor-pointer">
                                        Kembali ke TA Aktif
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
                @if($enforceTabletTouchGate)
                    <script>
                        (function () {
                            if (typeof window.SMANBenApp !== 'undefined' || (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true) {
                                document.cookie = 'smanben_native_app=1; path=/; max-age=31536000; SameSite=Lax';
                                return;
                            }
                            var ua = navigator.userAgent || '';
                            if (/Windows|Win64|WOW64|CrOS|SMANBenlutuApp|SMANBenlutuIOS/i.test(ua)) return;
                            var hasTouch = (navigator.maxTouchPoints || 0) > 1;
                            var isIpadDesktopMode = /Macintosh/i.test(ua) && hasTouch;
                            var isCoarseOnly = !!(window.matchMedia && window.matchMedia('(pointer: coarse)').matches && !window.matchMedia('(any-pointer: fine)').matches);
                            var isAndroidTabletDesktopMode = /Linux/i.test(ua) && !/Macintosh/i.test(ua) && hasTouch && isCoarseOnly;
                            if (isIpadDesktopMode || isAndroidTabletDesktopMode) {
                                window.location.replace(@json(route('public.launch_mobile', ['next' => ltrim((string) request()->getRequestUri(), '/')])));
                            }
                        })();
                    </script>
                @endif
                @if($isLegacyV1MobileApp)
                    <div class="mobile-school-header sticky top-0 z-30 flex items-center justify-between gap-3 px-4 sm:px-5 py-2.5 text-white shadow-theme-xs">
                        <a href="{{ route('mobile.home') }}" data-no-spa
                           class="inline-flex shrink-0 items-center gap-2 rounded-xl bg-white/15 px-3 py-1.5 text-xs font-bold text-white ring-1 ring-white/20 active:scale-95 transition whitespace-nowrap">
                            <svg class="size-4 shrink-0 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>Beranda Mobile</span>
                        </a>
                        <span class="min-w-0 truncate text-xs font-extrabold text-warning-200">{{ $title ?? 'SMAN Benlutu Mobile' }}</span>
                    </div>
                @endif
                @if($isLegacyV1MobileApp)
                    <x-mobile.apk-update-guard />
                @endif
                <div class="p-3 sm:p-4 xl:p-6 w-full {{ $isLegacyV1MobileApp ? 'pb-24' : '' }}">
                    @yield('content')
                </div>
                @stack('scripts')
            </main>
        </div>

    </div>

    <!-- Native Mobile App Bottom Navigation Bar (Legacy v1 Android APK & iOS App Only) -->
    @if($isLegacyV1MobileApp)
        @include('layouts.partials.mobile-bottom-nav')
    @endif

    <!-- Global TailAdmin Confirmation Modal & Auto-Dismiss Toast -->
    <x-common.confirm-modal />
    <x-common.toast />

    <!-- Upgrade any legacy native confirm() forms to TailAdmin Confirmation Modal -->
    <script>
        window.__bindConfirmForms = function (root) {
            (root || document).querySelectorAll('form[onsubmit*="confirm("]').forEach(function (form) {
                const raw = form.getAttribute('onsubmit') || '';
                const match = raw.match(/confirm\(['"](.+?)['"]\)/);
                const message = match ? match[1] : 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
                const isDestructive = /hapus|delete|bersihkan|kosongkan|timpa/i.test(message);
                form.removeAttribute('onsubmit');
                form.addEventListener('submit', function (e) {
                    if (form.dataset.confirmed === '1') return;
                    e.preventDefault();
                    window.dispatchEvent(new CustomEvent('open-confirm-modal', {
                        detail: {
                            action: form.getAttribute('action') || window.location.href,
                            method: (form.querySelector('input[name="_method"]')?.value || form.getAttribute('method') || 'POST').toUpperCase(),
                            title: isDestructive ? 'Konfirmasi Hapus Data' : 'Konfirmasi Tindakan',
                            message: message,
                            variant: isDestructive ? 'destructive' : 'warning',
                            confirmText: isDestructive ? 'Ya, Hapus' : 'Ya, Lanjutkan',
                            cancelText: 'Batal',
                            targetForm: form
                        }
                    }));
                });
            });
        };
        document.addEventListener('DOMContentLoaded', function () {
            window.__bindConfirmForms(document);
        });
    </script>
    <x-common.responsive-tables />
    <x-common.soft-nav />
    <x-mobile.offline-cache-script />
    <x-chat.global-sound-notifier />
    <x-mobile.gps-guard />
</body>

</html>
