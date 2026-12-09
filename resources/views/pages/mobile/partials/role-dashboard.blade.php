@php
    $kpis = $roleDashboard['kpis'] ?? [];
    $schedules = $roleDashboard['schedules'] ?? [];
    $highlight = $roleDashboard['highlight'] ?? null;
    $hariIni = $roleDashboard['hari_ini'] ?? '';
    $tanggalIndo = $roleDashboard['tanggal_indo'] ?? '';
@endphp

{{-- Role-Specific Highlight CTA (e.g. Admin Web Panel / Perpustakaan Barcode Scan) --}}
@if(!empty($highlight))
    <a href="{{ $highlight['href'] }}"
       class="mobile-promo-banner relative flex items-center justify-between gap-3 overflow-hidden rounded-2xl p-4 text-white shadow-theme-md transition active:scale-[0.99] mobile-fade-up">
        <div class="relative z-10 min-w-0">
            <span class="inline-block rounded-full bg-warning-400/20 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-warning-300 ring-1 ring-warning-400/35">
                {{ $highlight['badge'] }}
            </span>
            <h2 class="mt-1.5 text-sm sm:text-base font-extrabold leading-snug">{{ $highlight['title'] }}</h2>
            <p class="mt-0.5 text-[11px] sm:text-xs text-white/80 leading-relaxed">{{ $highlight['desc'] }}</p>
        </div>
        <span class="relative z-10 shrink-0 rounded-xl bg-warning-400 px-3.5 py-2 text-[11px] font-extrabold text-gray-950 shadow-theme-xs">
            {{ $highlight['cta'] }}
        </span>
        <div class="mobile-gold-stripe absolute bottom-0 inset-x-0 h-1"></div>
    </a>
@endif

{{-- Role-Specific Live KPI Cards --}}
@if(!empty($kpis))
    <section aria-label="Ringkasan {{ $roleLabel }}" class="space-y-2.5 mobile-fade-up">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-brand-900 dark:text-warning-400">
                Ringkasan {{ $roleLabel }}
            </h2>
            <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">{{ $tanggalIndo }}</span>
        </div>
        <div class="grid grid-cols-2 {{ count($kpis) >= 4 ? 'sm:grid-cols-4' : 'sm:grid-cols-2' }} gap-3">
            @foreach($kpis as $kpi)
                @php
                    $accentBar = match ($kpi['tone'] ?? 'navy') {
                        'emerald' => 'bg-success-500',
                        'gold', 'amber' => 'bg-warning-500',
                        'rose' => 'bg-error-500',
                        'teal' => 'bg-success-600',
                        'blue' => 'bg-blue-light-600',
                        default => 'bg-brand-800',
                    };
                    $valColor = match ($kpi['tone'] ?? 'navy') {
                        'emerald' => 'text-success-700 dark:text-success-400',
                        'gold', 'amber' => 'text-warning-700 dark:text-warning-300',
                        'rose' => 'text-error-600 dark:text-error-400',
                        default => 'text-brand-900 dark:text-white',
                    };
                @endphp
                <a href="{{ $kpi['href'] }}"
                   class="mobile-surface-card relative overflow-hidden rounded-2xl p-3.5 transition hover:shadow-theme-sm active:scale-[0.98]">
                    <span class="absolute inset-y-0 start-0 w-1 {{ $accentBar }}"></span>
                    <div class="ps-1.5">
                        <span class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 truncate">{{ $kpi['label'] }}</span>
                        <span class="mt-1 block text-lg sm:text-xl font-extrabold tracking-tight {{ $valColor }} truncate">{{ $kpi['value'] }}</span>
                        <span class="mt-0.5 block text-[10.5px] font-medium text-gray-500 dark:text-gray-400 truncate">{{ $kpi['sub'] }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endif

{{-- Live Today's Schedule Widget (GTK & Siswa — 5 hari sekolah Senin–Jumat) --}}
@if(!$user->isAdmin() && !in_array($hariIni, ['Sabtu', 'Minggu'], true) && ($activeRoleSlug === 'gtk' || $activeRoleSlug === 'siswa' || !empty($schedules)))
    <section aria-label="Jadwal Hari Ini" class="space-y-2.5 mobile-fade-up">
        <div class="flex items-center justify-between px-1">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-brand-900 dark:text-warning-400">
                Jadwal {{ $user->isSiswa() ? 'Pelajaran' : 'Mengajar' }} &bull; {{ $hariIni }}
            </h2>
            <a href="{{ $user->isSiswa() ? route('siswa.jadwal') : route('gtk.jadwal') }}"
               class="text-[11px] font-bold text-brand-700 hover:underline dark:text-warning-400">
                Lihat Semua
            </a>
        </div>

        @if(!empty($schedules))
            <div class="flex gap-2.5 overflow-x-auto pb-1 no-scrollbar snap-x">
                @foreach($schedules as $sc)
                    <a href="{{ $sc['href'] }}"
                       class="mobile-surface-card snap-start shrink-0 w-56 sm:w-64 rounded-2xl p-3.5 transition active:scale-[0.98]">
                        <div class="flex items-center justify-between gap-2">
                            <span class="mobile-gold-badge inline-flex items-center rounded-lg px-2 py-0.5 text-[10px] font-extrabold">
                                {{ $sc['time'] }}
                            </span>
                            <svg class="size-3.5 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                        </div>
                        <h3 class="mt-2 text-xs sm:text-sm font-extrabold text-gray-900 dark:text-white truncate">{{ $sc['title'] }}</h3>
                        <p class="mt-0.5 text-[11px] font-medium text-gray-500 dark:text-gray-400 truncate">{{ $sc['subtitle'] }}</p>
                    </a>
                @endforeach
            </div>
        @else
            <div class="mobile-surface-card rounded-2xl px-4 py-3 text-xs text-gray-500 dark:text-gray-400 flex items-center gap-2.5">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </span>
                <span>Tidak ada jadwal {{ $user->isSiswa() ? 'pelajaran' : 'mengajar' }} terjadwal untuk hari {{ $hariIni }}.</span>
            </div>
        @endif
    </section>
@endif

{{-- Video Panduan Penggunaan Aplikasi (Otomatis sesuai peran Siswa / GTK / Pimpinan) --}}
@php
    $mobileVideoAudience = $user->isSiswa()
        ? 'siswa'
        : ($activeRoleSlug === 'admin'
            ? 'admin'
            : (in_array($activeRoleSlug, ['kepala-sekolah', 'kurikulum'], true)
                ? 'pimpinan'
                : ($activeRoleSlug === 'gtk' ? 'gtk' : 'tugas-tambahan')));
@endphp
<div class="mobile-fade-up">
    <x-common.video-guide-card :audience="$mobileVideoAudience" :compact="true" />
</div>
