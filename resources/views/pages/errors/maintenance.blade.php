@extends('layouts.fullscreen-layout')

@section('content')
<div class="relative z-1 flex min-h-screen flex-col items-center justify-center overflow-hidden p-6">
    <x-common.common-grid-shape />
    <div class="mx-auto w-full max-w-md text-center sm:max-w-lg">
        <div class="mx-auto mb-8 flex h-28 w-28 items-center justify-center rounded-3xl border border-brand-200 bg-brand-50 text-brand-600 shadow-theme-md dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-400">
            <svg class="h-14 w-14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
        </div>

        <h1 class="mb-3 text-title-sm font-bold text-gray-800 sm:text-title-md dark:text-white/90">
            MAINTENANCE
        </h1>
        <p class="mb-8 text-base text-gray-600 sm:text-lg dark:text-gray-400">
            {{ $maintenanceMessage ?? 'Situs web sedang dalam tahap pemeliharaan terjadwal untuk peningkatan performa dan layanan. Kami akan segera kembali!' }}
        </p>

        <div class="flex flex-wrap items-center justify-center gap-3">
            <a href="{{ url('/') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-3 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03] dark:hover:text-gray-200 transition">
                Coba Muat Ulang
            </a>
            <a href="{{ route('signin') }}" class="inline-flex items-center justify-center rounded-lg bg-brand-500 px-5 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 transition">
                Login Administrator
            </a>
        </div>
    </div>

    <p class="absolute start-1/2 bottom-6 -translate-x-1/2 text-center text-sm text-gray-500 rtl:translate-x-1/2 dark:text-gray-400">
        &copy; {{ date('Y') }} - SMA Negeri Benlutu
    </p>
</div>
@endsection
