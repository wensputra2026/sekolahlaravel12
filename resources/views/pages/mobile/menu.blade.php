@extends('layouts.mobile-app')

@section('mobile_content')
    {{-- Deep Navy Sticky App Bar --}}
    <header class="mobile-school-header sticky top-0 z-20 px-4 sm:px-6 pt-4 pb-3.5 text-white shadow-theme-xs">
        <div class="mx-auto max-w-4xl flex items-center gap-3">
            <a href="{{ route('mobile.home') }}"
               aria-label="Kembali"
               class="flex size-9 items-center justify-center rounded-xl bg-white/15 hover:bg-white/25 ring-1 ring-white/15 transition active:scale-95">
                <svg class="size-5 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div class="min-w-0 flex-1">
                <h1 class="text-base sm:text-lg font-extrabold tracking-tight truncate">{{ $menuTitle }}</h1>
                <p class="text-[11px] text-warning-200/90 truncate">{{ $schoolName }} &bull; {{ $taLabel }}</p>
            </div>
        </div>
    </header>

    <main x-data="{ q: '' }" class="mx-auto max-w-4xl px-4 sm:px-6 py-4 space-y-5">
        {{-- Quick Search Input --}}
        <div class="relative">
            <svg class="pointer-events-none absolute start-3.5 top-1/2 -translate-y-1/2 size-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
            </svg>
            <input type="search" x-model.trim="q" placeholder="Cari layanan atau menu..."
                   class="mobile-surface-card h-11 w-full rounded-2xl ps-10 pe-4 text-sm text-gray-900 placeholder:text-gray-400 focus:border-brand-600 focus:outline-hidden dark:text-white dark:placeholder:text-gray-500">
        </div>

        {{-- Categorized Menu Sections --}}
        @foreach($menuSections as $section)
            @php
                $labelsLower = collect($section['items'])->pluck('label')->map(fn ($l) => mb_strtolower((string) $l))->implode('|');
            @endphp
            <section x-show="!q || @js($labelsLower).includes(q.toLowerCase())" class="space-y-3 mobile-fade-up">
                <h2 class="px-1 text-xs font-extrabold uppercase tracking-wider text-brand-900 dark:text-warning-400">
                    {{ $section['heading'] }}
                </h2>
                <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3 sm:gap-3.5">
                    @foreach($section['items'] as $item)
                        @php $itemKey = mb_strtolower((string) $item['label']); @endphp
                        <a href="{{ $item['href'] }}"
                           x-show="!q || @js($itemKey).includes(q.toLowerCase())"
                           class="mobile-surface-card group flex flex-col items-center justify-center gap-2 rounded-2xl px-2 py-3.5 text-center hover:shadow-theme-sm transition active:scale-95">
                            <x-mobile.menu-icon :icon="$item['icon']" :tone="$item['tone']" />
                            <span class="text-[11.5px] font-bold text-gray-800 dark:text-gray-100 leading-tight line-clamp-2">
                                {{ $item['label'] }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach

        {{-- Safe POST Multi-Role Switcher (CSRF Protected) --}}
        @if(!empty($availableRoles) && count($availableRoles) > 1)
            <section class="mobile-surface-card rounded-2xl p-4 space-y-3 mobile-fade-up">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-brand-900 dark:text-warning-400">
                    Ganti Peran / Tugas Tambahan
                </h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($availableRoles as $r)
                        @php
                            $slug = (string) ($r['slug'] ?? 'gtk');
                            $isActiveRole = $slug === $activeRoleSlug;
                        @endphp
                        <form method="POST" action="{{ route('switch.role', $slug) }}" class="inline">
                            @csrf
                            <button type="submit"
                                class="rounded-xl px-3.5 py-2 text-xs font-bold transition active:scale-95 cursor-pointer {{ $isActiveRole ? 'bg-brand-800 text-white shadow-theme-xs ring-1 ring-warning-400/60' : 'bg-gray-100 text-gray-700 hover:bg-brand-50 hover:text-brand-800 dark:bg-gray-800 dark:text-gray-200' }}">
                                {{ $r['name'] ?? ucwords(str_replace('-', ' ', $slug)) }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </section>
        @endif
    </main>
@endsection
