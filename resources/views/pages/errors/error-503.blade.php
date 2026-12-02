@extends('layouts.fullscreen-layout')

@section('content')
<div class="relative z-1 flex min-h-screen flex-col items-center justify-center overflow-hidden p-6">
    <x-common.common-grid-shape />
    <div class="mx-auto w-full max-w-md text-center sm:max-w-lg">
        <h1 class="mb-6 text-title-md font-bold text-gray-800 xl:text-title-2xl dark:text-white/90">ERROR</h1>

        <div class="mx-auto flex items-center justify-center gap-3 sm:gap-5 select-none">
            <span class="text-7xl sm:text-9xl font-black tracking-tight text-brand-500 dark:text-brand-400">5</span>
            <span class="flex h-20 w-20 sm:h-28 sm:w-28 items-center justify-center rounded-3xl border-4 border-brand-500 bg-brand-50 text-brand-600 dark:border-brand-400 dark:bg-brand-500/15 dark:text-brand-300 shadow-theme-md">
                <svg class="h-10 w-10 sm:h-14 sm:w-14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" />
                </svg>
            </span>
            <span class="text-7xl sm:text-9xl font-black tracking-tight text-brand-500 dark:text-brand-400">3</span>
        </div>

        <p class="mt-8 mb-6 text-base text-gray-700 sm:text-lg dark:text-gray-400">
            Layanan sedang tidak tersedia sementara karena pemeliharaan atau beban server. Silakan coba kembali sebentar lagi.
        </p>

        <div class="flex flex-wrap items-center justify-center gap-3">
            <a href="{{ url('/') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-3.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03] transition">
                Kembali ke Beranda
            </a>
            <button type="button" onclick="window.location.reload()" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-5 py-3.5 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
                Coba Lagi
            </button>
        </div>
    </div>

    <p class="absolute start-1/2 bottom-6 -translate-x-1/2 text-center text-sm text-gray-500 rtl:translate-x-1/2 dark:text-gray-400">
        &copy; {{ date('Y') }} - SMA Negeri Benlutu
    </p>
</div>
@endsection
