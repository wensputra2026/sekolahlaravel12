@props([
    'gtk' => null,
    'settings' => null,
    'todayLogs' => collect(),
    'dinasLuar' => null,
    'izinLabel' => 'Lapor Izin / Sakit / Dinas Luar',
    'showIzinTerlambat' => true,
    'faceConfig' => null,
    'strictSchoolOnly' => true,
])

@php
    $hasMasuk = $todayLogs->contains(fn ($l) => ($l->jenis ?? '') === 'Masuk');
    $hasPulang = $todayLogs->contains(fn ($l) => ($l->jenis ?? '') === 'Pulang');
    $allowOutside = empty($strictSchoolOnly) && (int) ($gtk->allow_outside_attendance ?? 0) === 1;
    $faceEnabled = !empty($faceConfig['enabled']);
    $faceEnrolled = !empty($faceConfig['enrolled']);
    $faceBlocksSubmit = $faceEnabled && !$faceEnrolled;
    $isWeekend = now()->isWeekend();
@endphp

<div class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
    <div class="flex items-center justify-between gap-3 bg-brand-600 px-5 py-3.5 text-white">
        <div class="flex items-center gap-2 font-bold text-sm">
            <x-svg.camera class="size-5 shrink-0" />
            <span>Kamera Verifikasi Presensi</span>
        </div>
        <div class="flex items-center gap-2">
            <span id="gps-status" class="inline-flex items-center rounded-full bg-amber-400/90 px-2.5 py-0.5 text-[11px] font-bold text-gray-900">
                Mencari GPS...
            </span>
            <button type="button" onclick="location.reload()" title="Muat Ulang Kamera & GPS"
                    class="inline-flex size-7 items-center justify-center rounded-lg bg-white/15 hover:bg-white/25 text-white transition cursor-pointer">
                <x-svg.history class="size-4" />
            </button>
        </div>
    </div>

    <div class="p-5 space-y-4">
        @if($isWeekend)
            <div class="rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-xs text-brand-900 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200">
                <strong class="block font-bold">Hari Libur Akhir Pekan (Sabtu &amp; Minggu)</strong>
                <p class="mt-0.5">
                    Sekolah menerapkan sistem <strong>5 hari kerja (Senin – Jumat)</strong>. Absensi mandiri tidak dibuka pada hari Sabtu dan Minggu.
                </p>
            </div>
        @endif
        @if($faceBlocksSubmit)
            <div class="rounded-xl border border-warning-300 bg-warning-50 px-4 py-3 text-xs text-warning-900 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-200">
                <strong class="block font-bold">Wajah Anda Belum Terdaftar</strong>
                <p class="mt-0.5">
                    Sistem pengenalan wajah aktif untuk mencegah titip absensi. Silakan hubungi <strong>Admin</strong> atau <strong>Wali Kelas</strong> Anda untuk mendaftarkan wajah terlebih dahulu sebelum melakukan Absen Masuk/Pulang.
                </p>
            </div>
        @endif

        {{-- Live Webcam Frame with Face Guide, Face Match Pill, Clock & GPS Distance --}}
        <div class="relative overflow-hidden rounded-2xl bg-gray-900 aspect-[4/3] flex items-center justify-center">
            <video id="video" class="h-full w-full object-cover" autoplay muted playsinline style="transform: scaleX(-1);"></video>
            <canvas id="canvas" class="hidden"></canvas>

            @if($faceEnabled && $faceEnrolled)
                {{-- Top Face Verification Pill --}}
                <div class="pointer-events-none absolute inset-x-3 top-3 z-10 flex items-center justify-between gap-2">
                    <span id="face-status-badge"
                          class="inline-flex items-center gap-1.5 rounded-full bg-gray-900/80 px-3 py-1 text-[11px] font-bold text-amber-300 backdrop-blur-xs">
                        Memuat AI Wajah...
                    </span>
                    <span id="liveness-badge"
                          class="hidden inline-flex items-center rounded-full bg-gray-900/80 px-2.5 py-1 text-[10px] font-bold text-white/90 backdrop-blur-xs">
                        Uji Gerak
                    </span>
                </div>

                {{-- Center Oval Guide --}}
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <div id="face-guide-ring"
                         class="h-48 w-36 sm:h-56 sm:w-44 rounded-full border-2 border-dashed border-white/50 transition-colors duration-300"></div>
                </div>
            @endif

            <div id="camera-loading" class="absolute inset-0 flex flex-col items-center justify-center bg-gray-900/80 text-white text-center px-4 z-20">
                <div class="size-8 animate-spin rounded-full border-2 border-white/30 border-t-white mb-2"></div>
                <p class="text-xs font-medium">Menghubungkan kamera perangkat...</p>
                <p class="text-[11px] text-gray-300 mt-1">Izinkan akses Kamera &amp; Lokasi di browser Anda.</p>
            </div>

            {{-- Bottom Overlay: Live Clock + GPS Distance --}}
            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/85 via-black/50 to-transparent p-4 text-white flex items-end justify-between gap-3">
                <div>
                    <div id="live-clock" class="text-2xl font-extrabold font-mono tracking-tight leading-none">{{ now()->format('H:i:s') }}</div>
                    <div id="live-date" class="text-[11px] text-white/80 mt-1">{{ formatTanggalIndonesia() }}</div>
                </div>
                <div class="text-end">
                    <div id="distance-info" class="text-xs font-bold text-amber-300">Menghitung Jarak...</div>
                    <div id="accuracy-info" class="text-[10px] text-white/75 mt-0.5">Akurasi: --</div>
                    @if($allowOutside)
                        <span class="inline-block mt-1 rounded bg-emerald-500/90 px-1.5 py-0.5 text-[10px] font-bold text-white">Bebas Radius Aktif</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Action Controls --}}
        <div id="absen-controls" class="space-y-3">
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                <button type="button" id="btn-absen-masuk"
                        onclick="takeSnapshot('Masuk')"
                        @disabled($isWeekend || $hasMasuk || $dinasLuar || $faceBlocksSubmit)
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white shadow-theme-xs hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer">
                    <x-svg.check-circle class="size-5 shrink-0" />
                    <span>{{ $isWeekend ? 'Libur Akhir Pekan' : ($hasMasuk ? 'Sudah Absen Masuk' : 'Absen Masuk') }}</span>
                </button>

                <button type="button" id="btn-absen-pulang"
                        onclick="takeSnapshot('Pulang')"
                        @disabled($isWeekend || !$hasMasuk || $hasPulang || $dinasLuar || $faceBlocksSubmit)
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-3 text-sm font-bold text-white shadow-theme-xs hover:bg-sky-700 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer">
                    <x-svg.log-out class="size-5 shrink-0" />
                    <span>{{ $hasPulang ? 'Sudah Absen Pulang' : 'Absen Pulang' }}</span>
                </button>
            </div>

            <div class="grid grid-cols-1 gap-2.5 {{ $showIzinTerlambat ? 'sm:grid-cols-2' : '' }}">
                <button type="button"
                        @click="$dispatch('open-izin-modal')"
                        @disabled($isWeekend || $hasMasuk || $dinasLuar)
                        class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-gray-300 bg-gray-100 px-4 py-2.5 text-xs font-bold text-gray-800 hover:bg-gray-200 disabled:opacity-50 disabled:cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition cursor-pointer">
                    <x-svg.file class="size-4 shrink-0" />
                    <span>{{ $izinLabel }}</span>
                </button>

                @if($showIzinTerlambat)
                    <button type="button" id="btn-izin-terlambat"
                            @click="$dispatch('open-izin-terlambat-modal')"
                            @disabled($isWeekend || $hasMasuk || $dinasLuar)
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-amber-500 px-4 py-2.5 text-xs font-bold text-white hover:bg-amber-600 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer">
                        <x-svg.time class="size-4 shrink-0" />
                        <span>Izin Terlambat (Dengan Foto)</span>
                    </button>
                @endif
            </div>

            <div id="status-error" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300"></div>
            <div id="status-success" class="hidden rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300"></div>
        </div>
    </div>
</div>
