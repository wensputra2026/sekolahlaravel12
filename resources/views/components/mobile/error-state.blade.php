@props([
    'title' => 'Gagal Memuat Data',
    'description' => 'Periksa koneksi internet Anda lalu coba muat ulang halaman.',
    'retryLabel' => 'Coba Lagi',
])

<div class="mobile-surface-card rounded-2xl border border-error-200/80 px-6 py-8 text-center dark:border-error-500/30 mobile-fade-up" role="alert">
    <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-400">
        <svg class="size-7" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
        </svg>
    </div>
    <h3 class="mt-3.5 text-sm font-extrabold text-gray-900 dark:text-white">{{ $title }}</h3>
    <p class="mx-auto mt-1 max-w-xs text-xs leading-relaxed text-gray-500 dark:text-gray-400">{{ $description }}</p>
    <button type="button" onclick="window.location.reload()"
            class="mt-4 inline-flex items-center gap-1.5 rounded-xl bg-brand-700 px-4 py-2.5 text-xs font-bold text-white shadow-theme-xs hover:bg-brand-800 transition active:scale-95 cursor-pointer">
        <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        <span>{{ $retryLabel }}</span>
    </button>
</div>
