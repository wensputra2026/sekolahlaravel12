@extends('layouts.mobile-app')

@section('mobile_content')
    @php
        $resolvePostThumb = function ($post): string {
            $img = trim((string) ($post->featured_image ?? $post->image ?? $post->thumbnail ?? ''));
            if ($img === '') return asset('uploads/images/logo.png');
            if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) return $img;
            if (function_exists('upload_url')) return upload_url($img);
            return asset(ltrim($img, '/'));
        };
    @endphp

    {{-- Royal Blue Header --}}
    <header class="mobile-school-header sticky top-0 z-20 px-4 sm:px-6 pt-5 pb-4 text-white shadow-theme-xs">
        <div class="mx-auto max-w-4xl">
            <h1 class="text-xl font-extrabold tracking-tight">Informasi</h1>
            <p class="mt-0.5 text-xs text-white/80">Berita, pengumuman resmi, dan agenda {{ $schoolName }}</p>
        </div>
    </header>

    <main x-data="{ tab: '{{ $infoTab }}' }" class="mx-auto max-w-4xl px-4 sm:px-6 py-4 space-y-5">
        {{-- 3 Pill Filter Tabs --}}
        <div class="grid grid-cols-3 gap-2 rounded-2xl bg-white p-1.5 shadow-theme-xs border border-gray-100 dark:bg-gray-900 dark:border-gray-800">
            <button type="button" @click="tab = 'berita'"
                :class="tab === 'berita' ? 'bg-brand-600 text-white shadow-theme-xs' : 'text-gray-600 dark:text-gray-300'"
                class="rounded-xl py-2 text-xs sm:text-sm font-bold transition cursor-pointer">Berita</button>
            <button type="button" @click="tab = 'pengumuman'"
                :class="tab === 'pengumuman' ? 'bg-brand-600 text-white shadow-theme-xs' : 'text-gray-600 dark:text-gray-300'"
                class="rounded-xl py-2 text-xs sm:text-sm font-bold transition cursor-pointer">Pengumuman</button>
            <button type="button" @click="tab = 'agenda'"
                :class="tab === 'agenda' ? 'bg-brand-600 text-white shadow-theme-xs' : 'text-gray-600 dark:text-gray-300'"
                class="rounded-xl py-2 text-xs sm:text-sm font-bold transition cursor-pointer">Agenda</button>
        </div>

        {{-- Tab Berita --}}
        <div x-show="tab === 'berita'" class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4">
            @forelse($berita as $post)
                @php
                    $isArtikel = strtolower((string) ($post->type ?? '')) === 'artikel';
                    $postUrl = $isArtikel ? route('public.articles.detail', $post->slug) : route('public.news.detail', $post->slug);
                    $dateStr = format_tanggal_indo($post->published_at ?: $post->created_at);
                @endphp
                <a href="{{ $postUrl }}"
                   class="flex items-center gap-3 rounded-2xl border border-gray-100 bg-white p-3 shadow-theme-xs hover:shadow-theme-sm transition active:scale-[0.99] dark:border-gray-800 dark:bg-gray-900">
                    <img src="{{ $resolvePostThumb($post) }}" alt="{{ $post->title }}" loading="lazy"
                         class="size-20 shrink-0 rounded-xl object-cover bg-slate-100 dark:bg-gray-800">
                    <div class="min-w-0 flex-1">
                        <span class="inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $isArtikel ? 'bg-success-100 text-success-700 dark:bg-success-500/15 dark:text-success-300' : 'bg-brand-100 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' }}">
                            {{ $isArtikel ? 'Artikel' : 'Berita Sekolah' }}
                        </span>
                        <h3 class="mt-1 text-xs sm:text-sm font-bold text-gray-900 dark:text-white line-clamp-2 leading-snug">{{ $post->title }}</h3>
                        <p class="mt-1.5 flex items-center gap-1 text-[11px] text-gray-500 dark:text-gray-400">
                            <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>{{ $dateStr }}</span>
                        </p>
                    </div>
                    <svg class="size-4 shrink-0 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            @empty
                <div class="rounded-2xl border border-gray-100 bg-white p-8 text-center text-xs text-gray-500 dark:border-gray-800 dark:bg-gray-900">
                    Belum ada berita sekolah terbaru.
                </div>
            @endforelse
        </div>

        {{-- Tab Pengumuman --}}
        <div x-show="tab === 'pengumuman'" x-cloak class="space-y-3">
            @forelse($pengumuman as $post)
                <a href="{{ route('public.announcements.detail', $post->slug) }}"
                   class="flex items-center gap-3 rounded-2xl border border-gray-100 bg-white p-3 shadow-theme-xs hover:shadow-theme-sm transition active:scale-[0.99] dark:border-gray-800 dark:bg-gray-900">
                    <img src="{{ $resolvePostThumb($post) }}" alt="{{ $post->title }}" loading="lazy"
                         class="size-20 shrink-0 rounded-xl object-cover bg-slate-100 dark:bg-gray-800">
                    <div class="min-w-0 flex-1">
                        <span class="inline-block rounded-full bg-warning-100 px-2.5 py-0.5 text-[10px] font-bold text-warning-800 dark:bg-warning-500/15 dark:text-warning-300">
                            Pengumuman
                        </span>
                        <h3 class="mt-1 text-xs sm:text-sm font-bold text-gray-900 dark:text-white line-clamp-2 leading-snug">{{ $post->title }}</h3>
                        <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">{{ format_tanggal_indo($post->published_at ?: $post->created_at) }}</p>
                    </div>
                    <svg class="size-4 shrink-0 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            @empty
                <div class="rounded-2xl border border-gray-100 bg-white p-8 text-center text-xs text-gray-500 dark:border-gray-800 dark:bg-gray-900">
                    Belum ada pengumuman terbaru.
                </div>
            @endforelse
        </div>

        {{-- Tab Agenda Penuh --}}
        <div x-show="tab === 'agenda'" x-cloak class="space-y-3">
            @forelse($agendas as $ev)
                @php
                    $ts = strtotime((string) ($ev->start_date ?? 'now'));
                    $dayNum = date('d', $ts);
                    $monIndo = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][(int) date('n', $ts) - 1] ?? 'Jan';
                @endphp
                <div class="flex items-center gap-3.5 rounded-2xl border border-gray-100 bg-white p-3.5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                    <div class="flex size-14 shrink-0 flex-col items-center justify-center rounded-xl bg-warning-100 text-warning-900 dark:bg-warning-500/20 dark:text-warning-300">
                        <span class="text-lg font-extrabold leading-none">{{ $dayNum }}</span>
                        <span class="mt-0.5 text-[10px] font-bold uppercase">{{ $monIndo }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white leading-snug">{{ $ev->title ?? $ev->name ?? 'Agenda Sekolah' }}</h3>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 truncate">{{ $ev->location ?? $schoolName }}</p>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-gray-100 bg-white p-8 text-center text-xs text-gray-500 dark:border-gray-800 dark:bg-gray-900">
                    Belum ada agenda kegiatan terdaftar.
                </div>
            @endforelse
        </div>

        {{-- Agenda Terdekat Highlight Box (tampil di bawah tab Berita & Pengumuman) --}}
        @if($upcomingAgendas->isNotEmpty())
            <section x-show="tab !== 'agenda'" class="pt-1 space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h2 class="text-sm font-extrabold text-gray-900 dark:text-white flex items-center gap-1.5">
                        <svg class="size-4 text-brand-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Agenda Terdekat</span>
                    </h2>
                    <button type="button" @click="tab = 'agenda'" class="text-xs font-bold text-brand-600 dark:text-brand-400 cursor-pointer">
                        Lihat Semua
                    </button>
                </div>

                @foreach($upcomingAgendas as $ev)
                    @php
                        $ts = strtotime((string) ($ev->start_date ?? 'now'));
                        $dayNum = date('d', $ts);
                        $monIndo = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][(int) date('n', $ts) - 1] ?? 'Jan';
                    @endphp
                    <div class="flex items-center gap-3.5 rounded-2xl border border-gray-100 bg-white p-3 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
                        <div class="flex size-12 shrink-0 flex-col items-center justify-center rounded-xl bg-warning-100 text-warning-900 dark:bg-warning-500/20 dark:text-warning-300">
                            <span class="text-base font-extrabold leading-none">{{ $dayNum }}</span>
                            <span class="text-[10px] font-bold uppercase">{{ $monIndo }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white truncate">{{ $ev->title ?? $ev->name ?? 'Agenda Sekolah' }}</p>
                            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ $ev->location ?? $schoolName }}</p>
                        </div>
                    </div>
                @endforeach
            </section>
        @endif
    </main>
@endsection
