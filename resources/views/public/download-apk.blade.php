@extends('layouts.public')

@section('content')
@php
    $publicSite = $publicSite ?? app(\App\Services\PublicSiteData::class)->globalData();
    $school = data_get($publicSite, 'school', []);
    $schoolName = data_get($school, 'nama_sekolah', 'SMA Negeri Benlutu');
    $logoUrl = function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png');
@endphp

<section class="py-12 sm:py-16 bg-gradient-to-b from-slate-50 to-white dark:from-gray-950 dark:to-gray-900">
    <div class="public-container max-w-4xl">
        <div class="rounded-3xl border border-gray-200 bg-white p-6 sm:p-10 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900">
            <div class="flex flex-col md:flex-row items-center gap-6 sm:gap-8">
                <div class="flex size-24 sm:size-28 shrink-0 items-center justify-center rounded-3xl bg-brand-50 border border-brand-100 p-4 shadow-theme-sm dark:bg-brand-500/10 dark:border-brand-500/20">
                    <img src="{{ $logoUrl }}" alt="{{ $schoolName }}" class="size-full object-contain">
                </div>
                <div class="text-center md:text-start flex-1">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                        Aplikasi Resmi GTK &amp; Siswa
                    </span>
                    <h1 class="mt-2.5 text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">
                        Portal {{ $schoolName }}
                    </h1>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                        Akses Absensi GPS &amp; Pengenalan Wajah, Jadwal Pelajaran, Jurnal Mengajar, Materi LMS, dan Informasi Akademik lebih cepat langsung dari HP Android maupun iPhone.
                    </p>
                </div>
            </div>

            {{-- Metadata Strip --}}
            <div class="mt-7 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-2xl border border-gray-100 bg-gray-50/80 p-3.5 text-center dark:border-gray-800 dark:bg-gray-800/50">
                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Versi</span>
                    <span class="mt-1 block text-base font-extrabold text-gray-900 dark:text-white">v{{ $apk['version_name'] }}</span>
                </div>
                <div class="rounded-2xl border border-gray-100 bg-gray-50/80 p-3.5 text-center dark:border-gray-800 dark:bg-gray-800/50">
                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Build</span>
                    <span class="mt-1 block text-base font-extrabold text-gray-900 dark:text-white">#{{ $apk['version_code'] }}</span>
                </div>
                <div class="rounded-2xl border border-gray-100 bg-gray-50/80 p-3.5 text-center dark:border-gray-800 dark:bg-gray-800/50">
                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Ukuran</span>
                    <span class="mt-1 block text-base font-extrabold text-gray-900 dark:text-white">{{ $apk['file_size_human'] }}</span>
                </div>
                <div class="rounded-2xl border border-gray-100 bg-gray-50/80 p-3.5 text-center dark:border-gray-800 dark:bg-gray-800/50">
                    <span class="block text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Minimum OS</span>
                    <span class="mt-1 block text-xs sm:text-sm font-bold text-gray-900 dark:text-white">{{ $apk['min_android'] }}</span>
                </div>
            </div>

            {{-- Download CTA --}}
            <div class="mt-7 flex flex-col sm:flex-row items-center gap-3">
                @if($apk['has_apk'])
                    <a href="{{ route('public.download_apk.file') }}"
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 rounded-2xl bg-brand-600 hover:bg-brand-700 px-6 py-3.5 text-sm font-bold text-white shadow-theme-md transition">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4" />
                        </svg>
                        <span>Unduh Aplikasi Android (.APK)</span>
                    </a>
                @else
                    <div class="w-full sm:flex-1 rounded-2xl border border-warning-200 bg-warning-50/80 px-4 py-3 text-xs sm:text-sm text-warning-900 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-200">
                        File <strong>.APK</strong> belum diunggah oleh Admin sekolah. Anda tetap bisa langsung memasang versi <strong>Web App (PWA)</strong> lewat tombol Login di samping.
                    </div>
                @endif

                <a href="{{ url('/signin') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-2xl border border-gray-200 bg-white hover:bg-gray-50 px-5 py-3.5 text-sm font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 transition">
                    <span>Buka Portal Login</span>
                    <svg class="size-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            @if(!empty($apk['changelog']))
                <div class="mt-6 rounded-2xl border border-gray-200/80 bg-gray-50/70 p-4 dark:border-gray-800 dark:bg-gray-800/40">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Catatan Rilis v{{ $apk['version_name'] }}</h2>
                    <p class="mt-1.5 text-xs sm:text-sm text-gray-600 dark:text-gray-300 whitespace-pre-line leading-relaxed">{{ $apk['changelog'] }}</p>
                </div>
            @endif

            {{-- Panduan Install Android & iOS --}}
            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-gray-200 p-5 dark:border-gray-800">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="flex size-7 items-center justify-center rounded-lg bg-success-100 text-success-700 dark:bg-success-500/15 dark:text-success-400 text-xs font-extrabold">A</span>
                        <span>Cara Pasang di Android (APK)</span>
                    </h3>
                    <ol class="mt-3 space-y-2 text-xs text-gray-600 dark:text-gray-300 list-decimal ps-4 leading-relaxed">
                        <li>Tekan tombol <strong>Unduh Aplikasi Android (.APK)</strong> di atas.</li>
                        <li>Buka file <code>SMAN-Benlutu.apk</code> setelah selesai diunduh.</li>
                        <li>Jika diminta izin <em>"Install dari sumber tidak dikenal"</em>, pilih <strong>Izinkan</strong> lalu ketuk <strong>Pasang</strong>.</li>
                        <li>Pembaruan fitur &amp; versi baru selanjutnya akan muncul otomatis saat aplikasi dibuka.</li>
                    </ol>
                </div>

                <div class="rounded-2xl border border-gray-200 p-5 dark:border-gray-800">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="flex size-7 items-center justify-center rounded-lg bg-brand-100 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400 text-xs font-extrabold">i</span>
                        <span>Pengguna iPhone / iOS (PWA)</span>
                    </h3>
                    <ol class="mt-3 space-y-2 text-xs text-gray-600 dark:text-gray-300 list-decimal ps-4 leading-relaxed">
                        <li>Buka <strong>{{ url('/signin') }}</strong> menggunakan browser <strong>Safari</strong> di iPhone.</li>
                        <li>Ketuk ikon <strong>Bagikan (Share)</strong> di bagian bawah layar.</li>
                        <li>Pilih <strong>Tambahkan ke Layar Utama (Add to Home Screen)</strong>.</li>
                        <li>Ikon sekolah akan muncul di layar iPhone seperti aplikasi native &amp; selalu terbarui otomatis.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
