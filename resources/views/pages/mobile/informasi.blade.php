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

    {{-- Deep Navy Header --}}
    <header class="mobile-school-header sticky top-0 z-20 px-4 sm:px-6 pt-4 pb-3.5 text-white shadow-theme-xs">
        <div class="mx-auto max-w-4xl">
            <h1 class="text-xl font-extrabold tracking-tight">Informasi Sekolah</h1>
            <p class="mt-0.5 text-xs text-warning-200/90">Berita, pengumuman resmi, dan agenda {{ $schoolName }}</p>
        </div>
    </header>

    <main x-data="{
            tab: '{{ $infoTab }}',
            q: '',
            switching: false,
            selectTab(next) {
                if (this.tab === next) return;
                this.switching = true;
                this.tab = next;
                setTimeout(() => { this.switching = false; }, 160);
            }
        }"
          class="mx-auto max-w-4xl px-4 sm:px-6 py-4 space-y-4">

        {{-- 3 Pill Filter Tabs (Navy & Gold) --}}
        <div class="mobile-surface-card grid grid-cols-3 gap-1.5 rounded-2xl p-1.5">
            <button type="button" @click="selectTab('berita')"
                :class="tab === 'berita' ? 'bg-brand-800 text-white shadow-theme-xs ring-1 ring-warning-400/50' : 'text-gray-600 dark:text-gray-300'"
                class="rounded-xl py-2 text-xs sm:text-sm font-bold transition cursor-pointer">Berita</button>
            <button type="button" @click="selectTab('pengumuman')"
                :class="tab === 'pengumuman' ? 'bg-brand-800 text-white shadow-theme-xs ring-1 ring-warning-400/50' : 'text-gray-600 dark:text-gray-300'"
                class="rounded-xl py-2 text-xs sm:text-sm font-bold transition cursor-pointer">Pengumuman</button>
            <button type="button" @click="selectTab('agenda')"
                :class="tab === 'agenda' ? 'bg-brand-800 text-white shadow-theme-xs ring-1 ring-warning-400/50' : 'text-gray-600 dark:text-gray-300'"
                class="rounded-xl py-2 text-xs sm:text-sm font-bold transition cursor-pointer">Agenda</button>
        </div>

        {{-- Search Box --}}
        <div class="relative">
            <svg class="pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 size-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
            </svg>
            <input type="search" x-model.trim="q" placeholder="Cari berita, pengumuman, atau agenda..."
                   class="mobile-surface-card h-10 w-full rounded-2xl ps-10 pe-4 text-xs sm:text-sm text-gray-900 placeholder:text-gray-400 focus:border-brand-600 focus:outline-hidden dark:text-white dark:placeholder:text-gray-500">
        </div>

        {{-- Brief Loading Skeleton on Tab Switch --}}
        <div x-show="switching" x-cloak>
            <x-mobile.skeleton-card variant="list" :count="3" />
        </div>

        {{-- Tab Berita --}}
        <div x-show="!switching && tab === 'berita'" class="grid grid-cols-1 md:grid-cols-2 gap-3 sm:gap-4 mobile-fade-up">
            @forelse($berita as $post)
                @php
                    $isArtikel = strtolower((string) ($post->type ?? '')) === 'artikel';
                    $postUrl = $isArtikel ? route('public.articles.detail', $post->slug) : route('public.news.detail', $post->slug);
                    $dateStr = format_tanggal_indo($post->published_at ?: $post->created_at);
                    $titleKey = mb_strtolower((string) $post->title);
                @endphp
                <a href="{{ $postUrl }}"
                   x-show="!q || @js($titleKey).includes(q.toLowerCase())"
                   class="mobile-surface-card flex items-center gap-3 rounded-2xl p-3 hover:shadow-theme-sm transition active:scale-[0.99]">
                    <img src="{{ $resolvePostThumb($post) }}" alt="{{ $post->title }}" loading="lazy"
                         class="size-20 shrink-0 rounded-xl object-cover bg-slate-100 dark:bg-gray-800">
                    <div class="min-w-0 flex-1">
                        <span class="inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $isArtikel ? 'bg-success-100 text-success-700 dark:bg-success-500/15 dark:text-success-300' : 'bg-brand-100 text-brand-800 dark:bg-brand-500/15 dark:text-brand-300' }}">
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
                <div class="md:col-span-2">
                    <x-mobile.empty-state
                        title="Belum Ada Berita Terbaru"
                        description="Berita dan artikel resmi SMA Negeri Benlutu akan tampil di sini segera setelah dipublikasikan." />
                </div>
            @endforelse
        </div>

        {{-- Tab Pengumuman --}}
        <div x-show="!switching && tab === 'pengumuman'" x-cloak class="space-y-3 mobile-fade-up">
            @forelse($pengumuman as $post)
                @php $titleKey = mb_strtolower((string) $post->title); @endphp
                <a href="{{ route('public.announcements.detail', $post->slug) }}"
                   x-show="!q || @js($titleKey).includes(q.toLowerCase())"
                   class="mobile-surface-card flex items-center gap-3 rounded-2xl p-3 hover:shadow-theme-sm transition active:scale-[0.99]">
                    <img src="{{ $resolvePostThumb($post) }}" alt="{{ $post->title }}" loading="lazy"
                         class="size-20 shrink-0 rounded-xl object-cover bg-slate-100 dark:bg-gray-800">
                    <div class="min-w-0 flex-1">
                        <span class="mobile-gold-badge inline-block rounded-full px-2.5 py-0.5 text-[10px] font-extrabold">
                            Pengumuman
                        </span>
                        <h3 class="mt-1 text-xs sm:text-sm font-bold text-gray-900 dark:text-white line-clamp-2 leading-snug">{{ $post->title }}</h3>
                        <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">{{ format_tanggal_indo($post->published_at ?: $post->created_at) }}</p>
                    </div>
                    <svg class="size-4 shrink-0 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            @empty
                <x-mobile.empty-state
                    icon="bell"
                    title="Belum Ada Pengumuman"
                    description="Pengumuman resmi sekolah akan muncul secara otomatis di halaman ini." />
            @endforelse
        </div>

        {{-- Tab Agenda Penuh --}}
        <div x-show="!switching && tab === 'agenda'" x-cloak class="space-y-3 mobile-fade-up">
            @forelse($agendas as $ev)
                @php
                    $ts = strtotime((string) ($ev->start_date ?? 'now'));
                    $dayNum = date('d', $ts);
                    $monIndo = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][(int) date('n', $ts) - 1] ?? 'Jan';
                    $evTitle = (string) ($ev->title ?? $ev->name ?? 'Agenda Sekolah');
                    $evKey = mb_strtolower($evTitle . ' ' . (string) ($ev->location ?? ''));
                @endphp
                <div x-show="!q || @js($evKey).includes(q.toLowerCase())"
                     class="mobile-surface-card flex items-center gap-3.5 rounded-2xl p-3.5">
                    <div class="mobile-gold-badge flex size-14 shrink-0 flex-col items-center justify-center rounded-xl">
                        <span class="text-lg font-extrabold leading-none">{{ $dayNum }}</span>
                        <span class="mt-0.5 text-[10px] font-extrabold uppercase">{{ $monIndo }}</span>
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white leading-snug">{{ $evTitle }}</h3>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 truncate">{{ $ev->location ?? $schoolName }}</p>
                    </div>
                </div>
            @empty
                <x-mobile.empty-state
                    icon="calendar"
                    title="Belum Ada Agenda"
                    description="Kalender kegiatan dan agenda sekolah belum memiliki jadwal aktif." />
            @endforelse
        </div>

        {{-- Agenda Terdekat Highlight Box --}}
        @if($upcomingAgendas->isNotEmpty())
            <section x-show="!switching && tab !== 'agenda' && !q" class="pt-1 space-y-2.5">
                <div class="flex items-center justify-between px-1">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-brand-900 dark:text-warning-400 flex items-center gap-1.5">
                        <svg class="size-4 text-warning-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>Agenda Terdekat</span>
                    </h2>
                    <button type="button" @click="selectTab('agenda')" class="text-[11px] font-bold text-brand-700 dark:text-warning-400 cursor-pointer">
                        Lihat Semua
                    </button>
                </div>

                @foreach($upcomingAgendas as $ev)
                    @php
                        $ts = strtotime((string) ($ev->start_date ?? 'now'));
                        $dayNum = date('d', $ts);
                        $monIndo = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][(int) date('n', $ts) - 1] ?? 'Jan';
                    @endphp
                    <div class="mobile-surface-card flex items-center gap-3.5 rounded-2xl p-3">
                        <div class="mobile-gold-badge flex size-12 shrink-0 flex-col items-center justify-center rounded-xl">
                            <span class="text-base font-extrabold leading-none">{{ $dayNum }}</span>
                            <span class="text-[10px] font-extrabold uppercase">{{ $monIndo }}</span>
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
