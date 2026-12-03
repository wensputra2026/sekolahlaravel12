@extends('layouts.public')

@section('content')
@php
    $publicSite = $publicSite ?? app(\App\Services\PublicSiteData::class)->globalData();
    $school = data_get($publicSite, 'school', []);
    $schoolName = data_get($school, 'nama_sekolah', 'SMA Negeri Benlutu');
    $schoolMotto = data_get($school, 'motto', 'Ilmu Untuk Masa Depanku');
    $logoUrl = function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png');
    $ua = (string) request()->userAgent();
    $isAndroidDevice = (bool) preg_match('/android/i', $ua);
    $openAppUrl = $isAndroidDevice
        ? 'intent://open/app#Intent;scheme=smanben;package=com.smanbenlutu.portal;end'
        : 'smanben://open/app';
@endphp

<section class="public-navy-bg relative text-white py-8 sm:py-11 overflow-hidden">
    <div class="public-container relative z-10">
        <nav class="flex items-center gap-2 text-xs text-white/75 mb-2.5" aria-label="Breadcrumb">
            <a href="{{ url('/') }}" class="hover:text-warning-300 transition">Beranda</a>
            <span class="text-white/40">/</span>
            <span class="font-bold text-warning-300">Portal Mobile</span>
        </nav>
        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-white tracking-tight">SMAN BENLUTU MOBILE</h1>
        <p class="mt-1.5 text-xs sm:text-sm text-warning-200/90 max-w-2xl">{{ $schoolMotto }} &mdash; Aplikasi resmi GTK &amp; Siswa di HP dan Tablet.</p>
    </div>
    <div class="public-gold-bar absolute bottom-0 inset-x-0 h-1"></div>
</section>

<section class="py-10 sm:py-14 bg-gradient-to-b from-slate-50 to-white">
    <div class="public-container max-w-4xl">
        @if(!empty($fromMobileGate))
            <div class="mb-6 rounded-2xl border border-warning-300 bg-warning-50 p-4 sm:p-5 text-xs sm:text-sm text-[#071b4d] shadow-xs flex items-start gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-warning-400 text-[#071b4d] font-extrabold">!</span>
                <div>
                    <p class="font-extrabold">Akses GTK &amp; Siswa di HP / Tablet Menggunakan Aplikasi Mobile</p>
                    <p class="mt-1 text-slate-700 leading-relaxed">
                        Silakan unduh dan pasang <strong>SMAN BENLUTU MOBILE (.APK)</strong> di bawah ini agar Absensi GPS, Pengenalan Wajah, Jadwal, dan Notifikasi berjalan lancar. Jika aplikasi sudah terpasang, tekan <strong>Buka Aplikasi Sekarang</strong>.
                    </p>
                </div>
            </div>
        @endif

        <div class="rounded-3xl border border-slate-200 bg-white p-6 sm:p-10 shadow-theme-lg">
            <div class="flex flex-col md:flex-row items-center gap-6 sm:gap-8">
                <div class="flex size-24 sm:size-28 shrink-0 items-center justify-center rounded-3xl bg-[#071b4d] border-2 border-warning-400/70 p-4 shadow-md">
                    <img src="{{ $logoUrl }}" alt="{{ $schoolName }}" class="size-full object-contain">
                </div>
                <div class="text-center md:text-start flex-1">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-[#0b3d91]/10 px-3 py-1 text-xs font-extrabold text-[#0b3d91]">
                        Aplikasi Resmi GTK &amp; Siswa
                    </span>
                    <h2 class="mt-2.5 text-2xl sm:text-3xl font-extrabold text-[#071b4d] tracking-tight">
                        Portal {{ $schoolName }}
                    </h2>
                    <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                        Akses Absensi GPS &amp; Pengenalan Wajah, Jadwal Pelajaran, Jurnal Mengajar, Materi LMS, Rapor, dan Pengumuman lebih cepat langsung dari HP &amp; Tablet Android maupun iPhone/iPad.
                    </p>
                </div>
            </div>

            {{-- Metadata Strip --}}
            <div class="mt-7 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50/80 p-3.5 text-center">
                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Versi</span>
                    <span class="mt-1 block text-base font-extrabold text-[#071b4d]">v{{ $apk['version_name'] }}</span>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50/80 p-3.5 text-center">
                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Build</span>
                    <span class="mt-1 block text-base font-extrabold text-[#071b4d]">#{{ $apk['version_code'] }}</span>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50/80 p-3.5 text-center">
                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Ukuran</span>
                    <span class="mt-1 block text-base font-extrabold text-[#071b4d]">{{ $apk['file_size_human'] }}</span>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50/80 p-3.5 text-center">
                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500">Minimum OS</span>
                    <span class="mt-1 block text-xs sm:text-sm font-bold text-[#071b4d]">{{ $apk['min_android'] }}</span>
                </div>
            </div>

            {{-- Download & Direct Open APK CTAs --}}
            <div class="mt-7 flex flex-col sm:flex-row flex-wrap items-center gap-3">
                @if($apk['has_apk'])
                    <a href="{{ route('public.download_apk.file') }}"
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 rounded-2xl bg-[#0b3d91] hover:bg-[#071b4d] px-6 py-3.5 text-sm font-bold text-white shadow-md transition">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4" />
                        </svg>
                        <span>Unduh Aplikasi Android (.APK)</span>
                    </a>
                @else
                    <div class="w-full sm:flex-1 rounded-2xl border border-warning-200 bg-warning-50/80 px-4 py-3 text-xs sm:text-sm text-warning-900">
                        File <strong>.APK</strong> belum diunggah oleh Admin sekolah.
                    </div>
                @endif

                <a href="{{ $openAppUrl }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl bg-warning-400 hover:bg-warning-300 px-5 py-3.5 text-sm font-extrabold text-[#071b4d] shadow-sm transition">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    <span>Sudah Instal? Buka Aplikasi</span>
                </a>
            </div>

            @if(!empty($apk['changelog']))
                <div class="mt-6 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0b3d91]">Catatan Rilis v{{ $apk['version_name'] }}</h3>
                    <p class="mt-1.5 text-xs sm:text-sm text-slate-600 whitespace-pre-line leading-relaxed">{{ $apk['changelog'] }}</p>
                </div>
            @endif

            {{-- Panduan Install Android & iOS --}}
            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 p-5">
                    <h3 class="text-sm font-bold text-[#071b4d] flex items-center gap-2">
                        <span class="flex size-7 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700 text-xs font-extrabold">A</span>
                        <span>Cara Pasang di HP / Tablet Android</span>
                    </h3>
                    <ol class="mt-3 space-y-2 text-xs text-slate-600 list-decimal ps-4 leading-relaxed">
                        <li>Tekan tombol <strong>Unduh Aplikasi Android (.APK)</strong> di atas.</li>
                        <li>Buka file <code>SMAN-Benlutu.apk</code> setelah selesai diunduh.</li>
                        <li>Jika diminta izin <em>"Install dari sumber tidak dikenal"</em>, pilih <strong>Izinkan</strong> lalu ketuk <strong>Pasang</strong>.</li>
                        <li>Setelah terpasang, setiap kali membuka portal sekolah dari browser HP/Tablet, aplikasi akan terbuka otomatis.</li>
                    </ol>
                </div>

                <div class="rounded-2xl border border-slate-200 p-5">
                    <h3 class="text-sm font-bold text-[#071b4d] flex items-center gap-2">
                        <span class="flex size-7 items-center justify-center rounded-lg bg-[#0b3d91]/10 text-[#0b3d91] text-xs font-extrabold">i</span>
                        <span>Pengguna iPhone / iPad (iOS)</span>
                    </h3>
                    <ol class="mt-3 space-y-2 text-xs text-slate-600 list-decimal ps-4 leading-relaxed">
                        <li>Buka <strong>{{ url('/signin') }}</strong> menggunakan browser <strong>Safari</strong> di iPhone/iPad.</li>
                        <li>Ketuk ikon <strong>Bagikan (Share)</strong> di bagian bawah layar.</li>
                        <li>Pilih <strong>Tambahkan ke Layar Utama (Add to Home Screen)</strong>.</li>
                        <li>Ikon sekolah akan muncul di layar perangkat iOS Anda &amp; selalu terbarui otomatis.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
