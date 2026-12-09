@props([
    'audience' => 'gtk',
    'compact' => false,
])

@php
    $guideData = \App\Support\VideoGuideHelper::resolveForAudience($audience);
    $enabled = $guideData['enabled'];
    $videos = $guideData['videos'];
    $storageKey = 'smanben_video_guide_collapsed_' . $audience;
    $localGuidePath = public_path('uploads/panduan-video/Panduan-Sosialisasi-Lengkap-SMAN-Benlutu.html');
    $localGuideUrl = is_file($localGuidePath)
        ? asset('uploads/panduan-video/Panduan-Sosialisasi-Lengkap-SMAN-Benlutu.html') . '?level=' . urlencode($audience)
        : null;
@endphp

@if($enabled && !empty($videos))
<div class="rounded-2xl border border-brand-200/80 bg-white shadow-theme-xs dark:border-brand-500/25 dark:bg-white/[0.03] overflow-hidden"
     x-data="{
        videos: @js($videos),
        activeIdx: 0,
        playing: false,
        collapsed: false,
        init() {
            try {
                this.collapsed = localStorage.getItem(@js($storageKey)) === '1';
            } catch (e) {}
        },
        toggleCollapse() {
            this.collapsed = !this.collapsed;
            if (this.collapsed) this.playing = false;
            try {
                localStorage.setItem(@js($storageKey), this.collapsed ? '1' : '0');
            } catch (e) {}
        },
        selectVideo(idx) {
            this.activeIdx = idx;
            this.playing = false;
        },
        get current() {
            return this.videos[this.activeIdx] || this.videos[0];
        }
     }">
    {{-- Header Strip --}}
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 bg-brand-50/50 px-4 py-3 dark:border-gray-800 dark:bg-brand-500/10">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-xl bg-error-600 text-white shadow-theme-xs">
                <svg class="size-4 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
            </span>
            <div class="min-w-0">
                <h3 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white truncate">
                    Video Panduan Penggunaan Aplikasi
                </h3>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate" x-text="current.title"></p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @if($localGuideUrl)
                <a href="{{ $localGuideUrl }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1 rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1.5 text-[11px] font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 transition">
                    <span>Panduan Level Ini</span>
                </a>
            @endif
            <a :href="current.watchUrl" target="_blank" rel="noopener noreferrer"
               class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-gray-700 hover:border-brand-400 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 transition">
                <span>Buka YouTube</span>
            </a>
            <button type="button" @click="toggleCollapse()"
                class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer transition"
                x-text="collapsed ? 'Tampilkan Video' : 'Sembunyikan'"></button>
        </div>
    </div>

    {{-- Expandable Body --}}
    <div x-show="!collapsed" x-cloak class="p-4 {{ $compact ? 'space-y-3' : 'grid grid-cols-1 gap-4 lg:grid-cols-12 items-start' }}">
        {{-- Video Player / Lazy Thumbnail --}}
        <div class="{{ $compact ? '' : 'lg:col-span-7' }}">
            <div class="relative aspect-video w-full overflow-hidden rounded-xl bg-gray-950 shadow-theme-sm">
                <template x-if="!playing">
                    <button type="button" @click="playing = true" class="group relative block h-full w-full cursor-pointer text-start">
                        <img :src="current.thumbUrl" :alt="current.title" loading="lazy"
                             class="h-full w-full object-cover opacity-85 transition duration-300 group-hover:scale-105 group-hover:opacity-95">
                        <div class="absolute inset-0 bg-gradient-to-t from-gray-950/85 via-gray-950/25 to-transparent"></div>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="flex size-14 sm:size-16 items-center justify-center rounded-full bg-error-600 text-white shadow-theme-lg ring-4 ring-white/25 transition duration-200 group-hover:scale-110">
                                <svg class="size-7 ms-1 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            </span>
                        </div>
                        <div class="absolute inset-x-0 bottom-0 p-3.5 sm:p-4">
                            <span class="inline-block rounded-full bg-warning-400 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-gray-950" x-text="current.badge"></span>
                            <p class="mt-1 text-xs sm:text-sm font-bold text-white line-clamp-1" x-text="current.title"></p>
                        </div>
                    </button>
                </template>
                <template x-if="playing">
                    <iframe :src="current.embedUrl"
                            class="h-full w-full border-0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                            allowfullscreen></iframe>
                </template>
            </div>
        </div>

        {{-- Playlist / Description Side Panel --}}
        <div class="{{ $compact ? 'space-y-2' : 'lg:col-span-5 space-y-2.5' }}">
            <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-300" x-text="current.desc"></p>

            <template x-if="videos.length > 1">
                <div class="space-y-1.5 pt-1">
                    <span class="block text-[10px] font-bold uppercase tracking-wider text-gray-400">Pilih Seri Panduan</span>
                    <template x-for="(vid, idx) in videos" :key="vid.key">
                        <button type="button" @click="selectVideo(idx)"
                            :class="activeIdx === idx
                                ? 'border-brand-500 bg-brand-50/70 text-brand-800 dark:border-brand-400 dark:bg-brand-500/15 dark:text-brand-200'
                                : 'border-gray-200 bg-white text-gray-700 hover:border-brand-300 dark:border-gray-800 dark:bg-gray-900/60 dark:text-gray-300'"
                            class="flex w-full items-center justify-between gap-2 rounded-xl border px-3 py-2 text-start transition cursor-pointer">
                            <div class="min-w-0">
                                <span class="block text-[10px] font-bold uppercase tracking-wider opacity-75" x-text="vid.badge"></span>
                                <span class="block truncate text-xs font-bold" x-text="vid.title"></span>
                            </div>
                            <span class="shrink-0 text-[11px] font-bold" x-text="activeIdx === idx ? 'Aktif' : 'Putar'"></span>
                        </button>
                    </template>
                </div>
            </template>
        </div>
    </div>
</div>
@endif
