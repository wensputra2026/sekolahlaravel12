@props([
    'title' => 'Belum Ada Data',
    'description' => 'Data yang Anda cari belum tersedia saat ini.',
    'icon' => 'inbox',
    'ctaLabel' => null,
    'ctaHref' => null,
])

<div class="mobile-surface-card rounded-2xl px-6 py-10 text-center mobile-fade-up">
    <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-700 ring-1 ring-brand-100 dark:bg-brand-500/15 dark:text-brand-300 dark:ring-brand-500/20">
        @if($icon === 'calendar')
            <svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        @elseif($icon === 'bell')
            <svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 11-6 0"/></svg>
        @elseif($icon === 'search')
            <svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
        @else
            <svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-3.586a1 1 0 00-.707.293l-1.414 1.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-1.414-1.414A1 1 0 007.586 13H4"/></svg>
        @endif
    </div>
    <h3 class="mt-3.5 text-sm font-extrabold text-gray-900 dark:text-white">{{ $title }}</h3>
    <p class="mx-auto mt-1 max-w-xs text-xs leading-relaxed text-gray-500 dark:text-gray-400">{{ $description }}</p>
    @if($ctaLabel && $ctaHref)
        <a href="{{ $ctaHref }}"
           class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-brand-700 px-4 py-2 text-xs font-bold text-white shadow-theme-xs hover:bg-brand-800 transition active:scale-95">
            <span>{{ $ctaLabel }}</span>
        </a>
    @endif
</div>
