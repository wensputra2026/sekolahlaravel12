<!DOCTYPE html>
<html lang="id" dir="ltr" class="h-full bg-slate-100 dark:bg-gray-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0b3d91">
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
<body class="font-outfit antialiased text-gray-900 dark:text-white bg-slate-50 dark:bg-gray-950">
    <div class="min-h-screen w-full bg-slate-50 dark:bg-gray-950 relative pb-24">
        @yield('mobile_content')

        {{-- Fixed 4-Tab Bottom Bar Responsive (Phone & Tablet Full-Width) --}}
        <nav aria-label="Navigasi Aplikasi Mobile"
             class="fixed inset-x-0 bottom-0 z-999 w-full border-t border-gray-200/90 bg-white/95 backdrop-blur-lg shadow-[0_-4px_20px_rgba(15,23,42,0.06)] dark:border-gray-800 dark:bg-gray-900/95 pb-[env(safe-area-inset-bottom)]">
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
                       class="relative flex flex-col items-center justify-center gap-1 transition-colors active:scale-95 {{ $isAct ? 'text-brand-600 dark:text-brand-400 font-bold' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 font-medium' }}">
                        <span class="relative">
                            @if($t['key'] === 'home')
                                <svg class="size-6" fill="{{ $isAct ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5M5 9.5V20a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V9.5" />
                                </svg>
                            @elseif($t['key'] === 'informasi')
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="{{ $isAct ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z" />
                                </svg>
                            @elseif($t['key'] === 'pesan')
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="{{ $isAct ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                                @if(!empty($t['badge']))
                                    <span class="absolute -top-1 -end-1.5 flex min-w-4 h-4 items-center justify-center rounded-full bg-error-500 px-1 text-[9px] font-extrabold text-white">
                                        {{ $t['badge'] > 9 ? '9+' : $t['badge'] }}
                                    </span>
                                @endif
                            @else
                                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="{{ $isAct ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            @endif
                        </span>
                        <span class="text-[11px] leading-none">{{ $t['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </nav>
    </div>

    <x-common.toast />
</body>
</html>
