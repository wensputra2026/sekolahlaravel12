@extends('layouts.mobile-app')

@section('mobile_content')
@php
    $homeApkStatus = app(\App\Services\MobileAppService::class)->inspectClientApkStatus(request()->userAgent());
@endphp
    {{-- Deep Navy & Gold Official Header Bar --}}
    <header class="mobile-school-header px-4 sm:px-6 pt-4 pb-3.5 text-white">
        <div class="mx-auto max-w-4xl flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="flex size-11 sm:size-12 shrink-0 items-center justify-center rounded-xl bg-white/15 p-1.5 ring-1 ring-warning-300/45 backdrop-blur-xs shadow-theme-xs">
                    <img src="{{ $logoUrl }}" alt="{{ $schoolName }}" class="size-full object-contain">
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <h1 class="text-base sm:text-lg font-extrabold tracking-tight leading-tight truncate">{{ $schoolName }}</h1>
                        @if($homeApkStatus['is_apk'])
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold {{ $homeApkStatus['needs_update'] ? 'bg-warning-400 text-gray-950' : 'bg-white/15 text-warning-200 ring-1 ring-white/20' }}">
                                v{{ $homeApkStatus['installed_version'] }}
                            </span>
                        @endif
                    </div>
                    <p class="text-[11px] sm:text-xs font-medium text-warning-200/95 truncate">{{ $schoolMotto }}</p>
                </div>
            </div>
            <a href="{{ route('mobile.pesan') }}"
               aria-label="Notifikasi"
               class="relative flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/12 hover:bg-white/20 ring-1 ring-white/15 transition active:scale-95">
                <svg class="size-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 22c1.1 0 2-.9 2-2h-4a2 2 0 002 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4a1.5 1.5 0 00-3 0v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                </svg>
                @if(($unreadCount ?? 0) > 0)
                    <span class="absolute top-1.5 end-1.5 size-2.5 rounded-full bg-warning-400 ring-2 ring-brand-900"></span>
                @endif
            </a>
        </div>
    </header>

    {{-- School Hero Banner + Prestigious Gold Accent Stripe --}}
    <div class="relative">
        <div class="relative h-36 sm:h-52 md:h-60 w-full overflow-hidden bg-brand-950">
            <img src="{{ $heroImage }}" alt="{{ $schoolName }}" class="size-full object-cover object-center">
            <div class="absolute inset-0 bg-gradient-to-t from-brand-950/65 via-brand-950/15 to-brand-950/20"></div>
        </div>
        <div class="mobile-gold-stripe h-1.5 w-full"></div>

        {{-- Floating User Identity Card --}}
        <div class="mx-auto max-w-4xl px-4 sm:px-6 -mt-9 sm:-mt-11 relative z-10">
            <a href="{{ route('mobile.profil') }}"
               class="mobile-surface-card flex items-center gap-3.5 sm:gap-4 rounded-2xl p-3.5 sm:p-4 shadow-theme-md transition active:scale-[0.99]">
                <img src="{{ $user->avatar_url }}"
                     alt="{{ $user->full_name }}"
                     class="size-12 sm:size-14 shrink-0 rounded-2xl object-cover ring-2 ring-warning-400/70 bg-gray-100 dark:bg-gray-800">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-medium text-gray-500 dark:text-gray-400">Selamat Datang</span>
                        <span class="mobile-gold-badge rounded-full px-2 py-0.5 text-[10px] font-extrabold truncate max-w-[140px]">
                            {{ $roleLabel }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-sm sm:text-base font-extrabold text-gray-900 dark:text-white truncate">{{ $user->full_name }}</p>
                    <p class="text-[11px] font-medium text-gray-500 dark:text-gray-400 truncate">
                        {{ $taLabel }}
                    </p>
                </div>
                <svg class="size-5 shrink-0 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>
    </div>

    {{-- Main Content Area --}}
    <main class="mx-auto max-w-4xl px-4 sm:px-6 pt-4 sm:pt-5 space-y-5">
        {{-- Live Attendance Status Card (GTK & Siswa — Masuk + Pulang, 5-day school week) --}}
        @if(!empty($todayAttendance))
            @php $isMobileWeekend = now()->isWeekend(); @endphp
            @if($isMobileWeekend && !$todayAttendance['checked_in'])
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-brand-200 bg-brand-50/90 px-4 py-3 text-xs sm:text-sm text-brand-900 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200 mobile-fade-up">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-500/15 text-brand-700 dark:text-brand-300">
                            <span class="size-2.5 rounded-full bg-brand-500"></span>
                        </span>
                        <div class="min-w-0">
                            <p class="font-extrabold truncate">Hari Libur Akhir Pekan</p>
                            <p class="text-[11px] opacity-85 truncate">Sekolah 5 hari kerja (Senin – Jumat) &bull; Absensi libur Sabtu &amp; Minggu</p>
                        </div>
                    </div>
                </div>
            @else
                <a href="{{ $user->isSiswa() ? route('siswa.absensi') : route('gtk.absensi') }}"
                   class="flex items-center justify-between gap-3 rounded-2xl border px-4 py-3 text-xs sm:text-sm transition active:scale-[0.99] mobile-fade-up
                       {{ $todayAttendance['checked_in']
                           ? 'border-success-200 bg-success-50/90 text-success-900 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-200'
                           : 'border-warning-300 bg-warning-50/95 text-warning-900 dark:border-warning-500/35 dark:bg-warning-500/12 dark:text-warning-200' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $todayAttendance['checked_in'] ? 'bg-success-500/15 text-success-700 dark:text-success-300' : 'bg-warning-500/20 text-warning-800 dark:text-warning-300' }}">
                            <span class="size-2.5 rounded-full {{ $todayAttendance['checked_in'] ? 'bg-success-500' : 'bg-warning-500 animate-pulse' }}"></span>
                        </span>
                        <div class="min-w-0">
                            <p class="font-extrabold truncate">
                                @if($todayAttendance['checked_in'])
                                    Absensi Hari Ini: {{ $todayAttendance['status'] }}
                                @else
                                    Belum Absen Masuk Hari Ini
                                @endif
                            </p>
                            <p class="text-[11px] opacity-85 truncate">
                                @if($todayAttendance['checked_in'])
                                    Masuk {{ $todayAttendance['time'] ?: '-' }} WITA
                                    @if(!empty($todayAttendance['checkout_time']))
                                        &bull; Pulang {{ $todayAttendance['checkout_time'] }} WITA
                                    @else
                                        &bull; Ketuk untuk absen pulang / detail
                                    @endif
                                @else
                                    Ketuk untuk melakukan absensi GPS &amp; pengenalan wajah
                                @endif
                            </p>
                        </div>
                    </div>
                    <svg class="size-4 shrink-0 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            @endif
        @endif

        {{-- Automatic Kelas XII Graduation & SKL PDF Highlight Banner (with live server-synced countdown in APK) --}}
        @if($user->isSiswa() && (!empty($siswaSeniorFlags['kelulusan']) || !empty($siswaSeniorFlags['skl']) || !empty($siswaSeniorFlags['e_ijazah'])))
            <section class="mobile-promo-banner relative overflow-hidden rounded-2xl p-4 text-white shadow-theme-md mobile-fade-up"
                x-data="{
                    locked: {{ !empty($kelulusanCountdownLocked) ? 'true' : 'false' }},
                    targetIso: @js($kelulusanOpenAtIso ?? null),
                    serverNowIso: @js($serverNowIso ?? null),
                    clockOffsetMs: 0,
                    days: '00',
                    hours: '00',
                    minutes: '00',
                    seconds: '00',
                    timer: null,
                    init() {
                        if (this.serverNowIso) {
                            this.clockOffsetMs = new Date(this.serverNowIso).getTime() - Date.now();
                        }
                        if (this.locked && this.targetIso) {
                            this.tick();
                            this.timer = setInterval(() => this.tick(), 1000);
                        }
                    },
                    tick() {
                        const diff = new Date(this.targetIso).getTime() - (Date.now() + this.clockOffsetMs);
                        if (diff <= 0) {
                            this.locked = false;
                            this.days = '00';
                            this.hours = '00';
                            this.minutes = '00';
                            this.seconds = '00';
                            if (this.timer) clearInterval(this.timer);
                            return;
                        }
                        const pad = (n) => String(Math.floor(n)).padStart(2, '0');
                        this.days = pad(diff / 86400000);
                        this.hours = pad((diff % 86400000) / 3600000);
                        this.minutes = pad((diff % 3600000) / 60000);
                        this.seconds = pad((diff % 60000) / 1000);
                    }
                }">
                <div class="relative z-10 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-warning-400/20 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-warning-300 ring-1 ring-warning-400/35">
                                <span class="size-1.5 rounded-full bg-warning-300 animate-pulse"></span>
                                <span x-text="locked ? 'Menuju Pembukaan Amplop' : 'Khusus Kelas XII'"></span>
                            </span>
                            <h2 class="mt-1.5 text-sm sm:text-base font-extrabold leading-snug">
                                @if(!empty($siswaSeniorFlags['kelulusan']) && !empty($siswaSeniorFlags['skl']))
                                    Pengumuman Kelulusan &amp; SKL Digital
                                @elseif(!empty($siswaSeniorFlags['kelulusan']))
                                    Pengumuman Kelulusan Kelas XII
                                @elseif(!empty($siswaSeniorFlags['skl']))
                                    Surat Keterangan Lulus (SKL)
                                @else
                                    Dokumen Kelulusan Kelas XII
                                @endif
                            </h2>
                            <p x-show="locked" x-cloak class="mt-0.5 text-[11px] text-white/85 leading-relaxed">
                                Amplop kelulusan masih terkunci dan otomatis dapat dibuka pada
                                <strong class="text-warning-300">{{ $kelulusanOpenAtFormatted ?? '-' }} WITA</strong>.
                            </p>
                            <p x-show="!locked" class="mt-0.5 text-[11px] text-white/85 leading-relaxed">
                                @if(!empty($siswaSeniorFlags['skl']) && !empty($siswaHasSklPdf))
                                    File SKL PDF resmi dari e-Rapor sudah tersedia untuk Anda lihat dan unduh.
                                @elseif(!empty($siswaSeniorFlags['kelulusan']))
                                    Pengumuman resmi kelulusan sudah dibuka oleh sekolah. Ketuk tombol di bawah untuk membuka amplop.
                                @else
                                    Akses dokumen resmi kelulusan Anda langsung dari aplikasi.
                                @endif
                            </p>
                        </div>
                    </div>

                    {{-- Live Countdown Timer (Hari : Jam : Menit : Detik) while locked --}}
                    <div x-show="locked" x-cloak class="grid grid-cols-4 gap-2 pt-0.5">
                        <div class="rounded-xl bg-white/12 px-2 py-2 text-center ring-1 ring-white/20 backdrop-blur-xs">
                            <div class="text-lg sm:text-xl font-black font-mono leading-none text-warning-300" x-text="days">00</div>
                            <div class="mt-1 text-[9px] font-bold uppercase tracking-wider text-white/80">Hari</div>
                        </div>
                        <div class="rounded-xl bg-white/12 px-2 py-2 text-center ring-1 ring-white/20 backdrop-blur-xs">
                            <div class="text-lg sm:text-xl font-black font-mono leading-none text-warning-300" x-text="hours">00</div>
                            <div class="mt-1 text-[9px] font-bold uppercase tracking-wider text-white/80">Jam</div>
                        </div>
                        <div class="rounded-xl bg-white/12 px-2 py-2 text-center ring-1 ring-white/20 backdrop-blur-xs">
                            <div class="text-lg sm:text-xl font-black font-mono leading-none text-warning-300" x-text="minutes">00</div>
                            <div class="mt-1 text-[9px] font-bold uppercase tracking-wider text-white/80">Menit</div>
                        </div>
                        <div class="rounded-xl bg-white/12 px-2 py-2 text-center ring-1 ring-white/20 backdrop-blur-xs">
                            <div class="text-lg sm:text-xl font-black font-mono leading-none text-warning-300" x-text="seconds">00</div>
                            <div class="mt-1 text-[9px] font-bold uppercase tracking-wider text-white/80">Detik</div>
                        </div>
                    </div>

                    <div x-show="locked" x-cloak class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('siswa.kelulusan') }}" data-no-spa
                           class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 px-3.5 py-2 text-xs font-bold text-white ring-1 ring-white/25 backdrop-blur-xs transition no-underline">
                            <span>Amplop Terkunci &bull; Lihat Hitung Mundur</span>
                        </a>
                    </div>

                    <div x-show="!locked" class="flex flex-wrap items-center gap-2">
                        @if(!empty($siswaSeniorFlags['kelulusan']))
                            <a href="{{ route('siswa.kelulusan') }}" data-no-spa
                               class="inline-flex items-center gap-1.5 rounded-xl bg-warning-400 px-3.5 py-2 text-xs font-extrabold text-gray-950 shadow-theme-xs active:scale-95 transition no-underline">
                                <span>Buka Amplop Kelulusan</span>
                            </a>
                        @endif
                        @if(!empty($siswaSeniorFlags['skl']))
                            <a href="{{ route('siswa.skl') }}" data-no-spa
                               class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 hover:bg-white/25 px-3.5 py-2 text-xs font-bold text-white ring-1 ring-white/25 backdrop-blur-xs active:scale-95 transition no-underline">
                                <span>{{ !empty($siswaHasSklPdf) ? 'Lihat / Unduh SKL PDF' : 'Buka Menu SKL' }}</span>
                            </a>
                        @endif
                        @if(!empty($siswaSeniorFlags['e_ijazah']))
                            <a href="{{ route('siswa.e_ijazah') }}" data-no-spa
                               class="inline-flex items-center gap-1.5 rounded-xl bg-white/15 hover:bg-white/25 px-3.5 py-2 text-xs font-bold text-white ring-1 ring-white/25 backdrop-blur-xs active:scale-95 transition no-underline">
                                <span>E-Ijazah</span>
                            </a>
                        @endif
                    </div>
                </div>
                <div class="mobile-gold-stripe absolute bottom-0 inset-x-0 h-1"></div>
            </section>
        @endif

        {{-- Role-Specific Dashboard KPIs & Schedule --}}
        @include('pages.mobile.partials.role-dashboard')

        {{-- Responsive Menu Grid (3 cols phone, 4-5 cols tablet) --}}
        <section aria-label="Menu Utama" class="space-y-2.5 mobile-fade-up">
            <div class="flex items-center justify-between px-1">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-brand-900 dark:text-warning-400">
                    Layanan Cepat
                </h2>
                <a href="{{ route('mobile.menu') }}" class="text-[11px] font-bold text-brand-700 hover:underline dark:text-warning-400">
                    Semua Menu
                </a>
            </div>
            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3 sm:gap-3.5">
                @foreach($quickMenu as $item)
                    <a href="{{ $item['href'] }}"
                       class="mobile-surface-card group flex flex-col items-center justify-center gap-2 rounded-2xl px-2 py-3.5 text-center hover:shadow-theme-sm transition active:scale-95">
                        <x-mobile.menu-icon :icon="$item['icon']" :tone="$item['tone']" />
                        <span class="text-[11.5px] font-bold text-gray-800 dark:text-gray-100 leading-tight line-clamp-2">
                            {{ $item['label'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Bottom Navy & Gold Promo / Face-Enroll CTA Banner --}}
        @if(!empty($needFaceEnroll) || empty($roleDashboard['highlight']))
            <section class="mobile-promo-banner relative overflow-hidden rounded-2xl p-4 text-white shadow-theme-md mobile-fade-up">
                <div class="relative z-10 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <span class="inline-block rounded-full bg-warning-400/20 px-2.5 py-0.5 text-[10px] font-extrabold uppercase tracking-wider text-warning-300 ring-1 ring-warning-400/30">
                            {{ !empty($needFaceEnroll) ? 'Biometrik Wajah' : 'SMAN Benlutu Mobile' }}
                        </span>
                        <h2 class="mt-1.5 text-sm font-extrabold leading-snug">{{ $schoolName }}</h2>
                        <p class="mt-0.5 text-[11px] text-white/80 leading-relaxed">
                            @if(!empty($needFaceEnroll))
                                Wajah Anda belum terdaftar. Daftarkan 1&times; untuk Absensi Wajah cepat!
                            @else
                                {{ $schoolMotto }} — Cepat, Aman &amp; Terintegrasi.
                            @endif
                        </p>
                    </div>
                    @if(!empty($needFaceEnroll))
                        <a href="{{ route('gtk.wajah_mandiri') }}"
                           class="shrink-0 rounded-xl bg-warning-400 px-3.5 py-2 text-[11px] font-extrabold text-gray-950 shadow-theme-xs active:scale-95 transition">
                            Daftar Wajah
                        </a>
                    @else
                        <a href="{{ route('mobile.informasi') }}"
                           class="shrink-0 rounded-xl bg-white/15 hover:bg-white/25 px-3.5 py-2 text-[11px] font-bold text-white ring-1 ring-white/20 backdrop-blur-xs transition active:scale-95">
                            Info Sekolah
                        </a>
                    @endif
                </div>
                <div class="mobile-gold-stripe absolute bottom-0 inset-x-0 h-1"></div>
            </section>
        @endif
    </main>
@endsection
