@extends('layouts.fullscreen-layout')

@section('content')
<div class="relative z-1 flex min-h-screen flex-col items-center justify-center overflow-hidden p-6"
     x-data="{
        target: Date.now() + (14 * 24 * 60 * 60 * 1000),
        days: '14',
        hours: '00',
        minutes: '00',
        seconds: '00',
        init() {
            this.tick();
            setInterval(() => this.tick(), 1000);
        },
        tick() {
            const diff = Math.max(0, this.target - Date.now());
            this.days = String(Math.floor(diff / (1000 * 60 * 60 * 24))).padStart(2, '0');
            this.hours = String(Math.floor((diff / (1000 * 60 * 60)) % 24)).padStart(2, '0');
            this.minutes = String(Math.floor((diff / (1000 * 60)) % 60)).padStart(2, '0');
            this.seconds = String(Math.floor((diff / 1000) % 60)).padStart(2, '0');
        }
     }">
    <x-common.common-grid-shape />
    <div class="mx-auto w-full max-w-xl text-center">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3.5 py-1 text-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400 mb-4">
            Segera Hadir
        </span>

        <h1 class="mb-3 text-title-md font-bold text-gray-800 xl:text-title-2xl dark:text-white/90">
            COMING SOON
        </h1>

        <p class="mb-8 text-base text-gray-600 sm:text-lg dark:text-gray-400">
            Halaman dan layanan baru sedang kami persiapkan untuk memberikan pengalaman terbaik bagi civitas akademika.
        </p>

        <div class="mb-8 grid grid-cols-4 gap-3 sm:gap-4 max-w-md mx-auto">
            <div class="rounded-2xl border border-gray-200 bg-white p-3 sm:p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="text-2xl sm:text-3xl font-bold text-brand-600 dark:text-brand-400 font-mono" x-text="days">14</div>
                <div class="mt-1 text-[11px] font-medium uppercase text-gray-500 dark:text-gray-400">Hari</div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-3 sm:p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="text-2xl sm:text-3xl font-bold text-brand-600 dark:text-brand-400 font-mono" x-text="hours">00</div>
                <div class="mt-1 text-[11px] font-medium uppercase text-gray-500 dark:text-gray-400">Jam</div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-3 sm:p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="text-2xl sm:text-3xl font-bold text-brand-600 dark:text-brand-400 font-mono" x-text="minutes">00</div>
                <div class="mt-1 text-[11px] font-medium uppercase text-gray-500 dark:text-gray-400">Menit</div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-3 sm:p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="text-2xl sm:text-3xl font-bold text-brand-600 dark:text-brand-400 font-mono" x-text="seconds">00</div>
                <div class="mt-1 text-[11px] font-medium uppercase text-gray-500 dark:text-gray-400">Detik</div>
            </div>
        </div>

        <a href="{{ url('/') }}" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-3.5 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/[0.03] dark:hover:text-gray-200 transition">
            Kembali ke Beranda
        </a>
    </div>

    <p class="absolute start-1/2 bottom-6 -translate-x-1/2 text-center text-sm text-gray-500 rtl:translate-x-1/2 dark:text-gray-400">
        &copy; {{ date('Y') }} - SMA Negeri Benlutu
    </p>
</div>
@endsection
