@extends('layouts.mobile-app')

@section('mobile_content')
    <header class="mobile-school-header sticky top-0 z-20 px-4 sm:px-6 pt-4 pb-3.5 text-white shadow-theme-xs">
        <div class="mx-auto max-w-3xl flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight">Pesan &amp; Notifikasi</h1>
                <p class="mt-0.5 text-xs text-warning-200/90">Pengingat jadwal, absensi, persetujuan, dan pengumuman</p>
            </div>
            @if(!empty($notifications))
                <span class="rounded-full bg-warning-400/20 px-2.5 py-1 text-[11px] font-extrabold text-warning-200 ring-1 ring-warning-400/40">
                    {{ count($notifications) }} item
                </span>
            @endif
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 sm:px-6 py-4 space-y-3 mobile-fade-up">
        @forelse($notifications as $item)
            @php
                $badgeTone = match ($item['tone'] ?? 'blue') {
                    'rose' => 'bg-error-100 text-error-700 dark:bg-error-500/15 dark:text-error-300',
                    'amber' => 'mobile-gold-badge',
                    default => 'bg-brand-100 text-brand-800 dark:bg-brand-500/15 dark:text-brand-300',
                };
                $borderAccent = match ($item['tone'] ?? 'blue') {
                    'rose' => 'bg-error-500',
                    'amber' => 'bg-warning-500',
                    default => 'bg-brand-800',
                };
            @endphp
            <a href="{{ $item['url'] }}"
               class="mobile-surface-card relative block overflow-hidden rounded-2xl p-4 ps-5 hover:shadow-theme-sm transition active:scale-[0.99]">
                <span class="absolute inset-y-0 start-0 w-1 {{ $borderAccent }}"></span>
                <div class="flex items-center justify-between gap-2">
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold {{ $badgeTone }}">
                        {{ $item['category'] }}
                    </span>
                    <span class="text-[11px] font-semibold text-gray-400">{{ $item['time'] }}</span>
                </div>
                <h3 class="mt-2 text-sm font-extrabold text-gray-900 dark:text-white leading-snug">{{ $item['title'] }}</h3>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 leading-relaxed">{{ $item['body'] }}</p>
            </a>
        @empty
            <x-mobile.empty-state
                icon="bell"
                title="Semua Sudah Terbaca"
                description="Belum ada pengingat jadwal, absensi, atau pengumuman baru saat ini."
                ctaLabel="Lihat Informasi Sekolah"
                :ctaHref="route('mobile.informasi')" />
        @endforelse
    </main>
@endsection
