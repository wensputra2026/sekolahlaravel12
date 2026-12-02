@extends('layouts.mobile-app')

@section('mobile_content')
    <header class="mobile-school-header sticky top-0 z-20 px-4 sm:px-6 pt-5 pb-4 text-white shadow-theme-xs">
        <div class="mx-auto max-w-3xl">
            <h1 class="text-xl font-extrabold tracking-tight">Pesan &amp; Notifikasi</h1>
            <p class="mt-0.5 text-xs text-white/80">Pengingat jadwal, absensi harian, dan info terbaru</p>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 sm:px-6 py-4 space-y-3">
        @forelse($notifications as $item)
            @php
                $badgeTone = match ($item['tone'] ?? 'blue') {
                    'rose' => 'bg-error-100 text-error-700 dark:bg-error-500/15 dark:text-error-300',
                    'amber' => 'bg-warning-100 text-warning-800 dark:bg-warning-500/15 dark:text-warning-300',
                    default => 'bg-brand-100 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
                };
            @endphp
            <a href="{{ $item['url'] }}"
               class="block rounded-2xl border border-gray-100 bg-white p-4 shadow-theme-xs hover:shadow-theme-sm transition active:scale-[0.99] dark:border-gray-800 dark:bg-gray-900">
                <div class="flex items-center justify-between gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $badgeTone }}">
                        {{ $item['category'] }}
                    </span>
                    <span class="text-[11px] font-medium text-gray-400">{{ $item['time'] }}</span>
                </div>
                <h3 class="mt-2 text-sm font-bold text-gray-900 dark:text-white leading-snug">{{ $item['title'] }}</h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 leading-relaxed">{{ $item['body'] }}</p>
            </a>
        @empty
            <div class="rounded-2xl border border-gray-100 bg-white p-10 text-center dark:border-gray-800 dark:bg-gray-900">
                <p class="text-sm font-bold text-gray-700 dark:text-gray-200">Semua Sudah Terbaca</p>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Belum ada pengingat atau notifikasi baru saat ini.</p>
            </div>
        @endforelse
    </main>
@endsection
