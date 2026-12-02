@extends('layouts.mobile-app')

@section('mobile_content')
    {{-- Royal Blue Header Bar --}}
    <header class="mobile-school-header px-4 sm:px-6 pt-4 pb-3 text-white">
        <div class="mx-auto max-w-4xl flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="flex size-11 sm:size-12 shrink-0 items-center justify-center rounded-xl bg-white/15 p-1.5 ring-1 ring-white/25 backdrop-blur-xs">
                    <img src="{{ $logoUrl }}" alt="{{ $schoolName }}" class="size-full object-contain">
                </div>
                <div class="min-w-0">
                    <h1 class="text-base sm:text-lg font-extrabold tracking-tight leading-tight truncate">{{ $schoolName }}</h1>
                    <p class="text-[11px] sm:text-xs text-white/80 truncate">{{ $schoolMotto }}</p>
                </div>
            </div>
            <a href="{{ route('mobile.pesan') }}"
               aria-label="Notifikasi"
               class="relative flex size-10 shrink-0 items-center justify-center rounded-full bg-white/15 hover:bg-white/25 transition">
                <svg class="size-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 22c1.1 0 2-.9 2-2h-4a2 2 0 002 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4a1.5 1.5 0 00-3 0v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
                </svg>
                @if(($unreadCount ?? 0) > 0)
                    <span class="absolute top-1.5 end-1.5 size-2.5 rounded-full bg-error-500 ring-2 ring-white"></span>
                @endif
            </a>
        </div>
    </header>

    {{-- School Hero Banner + Gold Accent Wave --}}
    <div class="relative">
        <div class="relative h-40 sm:h-56 md:h-64 w-full overflow-hidden bg-brand-900">
            <img src="{{ $heroImage }}" alt="{{ $schoolName }}" class="size-full object-cover object-center">
            <div class="absolute inset-0 bg-gradient-to-t from-black/45 via-transparent to-black/15"></div>
        </div>
        <div class="mobile-gold-stripe h-2 w-full"></div>

        {{-- Floating Welcome Card --}}
        <div class="mx-auto max-w-4xl px-4 sm:px-6 -mt-9 sm:-mt-11 relative z-10">
            <a href="{{ route('mobile.profil') }}"
               class="flex items-center gap-3.5 sm:gap-4 rounded-2xl border border-gray-100 bg-white p-3.5 sm:p-4 shadow-theme-md transition active:scale-[0.99] dark:border-gray-800 dark:bg-gray-900">
                <img src="{{ $user->avatar_url }}"
                     alt="{{ $user->full_name }}"
                     class="size-12 sm:size-14 shrink-0 rounded-full object-cover ring-2 ring-brand-100 dark:ring-brand-500/30 bg-gray-100">
                <div class="min-w-0 flex-1">
                    <span class="block text-[11px] sm:text-xs font-medium text-gray-500 dark:text-gray-400">Selamat Datang</span>
                    <p class="text-sm sm:text-base font-extrabold text-gray-900 dark:text-white truncate">{{ $user->full_name }}</p>
                    <p class="mt-0.5 text-[11px] sm:text-xs font-medium text-gray-500 dark:text-gray-400 truncate">
                        {{ $roleLabel }} &bull; {{ $taLabel }}
                    </p>
                </div>
                <svg class="size-5 shrink-0 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>
    </div>

    {{-- Main Content Area --}}
    <main class="mx-auto max-w-4xl px-4 sm:px-6 pt-4 sm:pt-5 space-y-4 sm:space-y-5">
        {{-- Live Attendance Status Pill (GTK & Siswa) --}}
        @if(!empty($todayAttendance))
            <a href="{{ $user->isSiswa() ? route('siswa.absensi') : route('gtk.absensi') }}"
               class="flex items-center justify-between gap-3 rounded-2xl border px-4 py-2.5 sm:py-3 text-xs sm:text-sm transition active:scale-[0.99]
                   {{ $todayAttendance['checked_in'] ? 'border-success-200 bg-success-50/80 text-success-800 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300' : 'border-warning-200 bg-warning-50/90 text-warning-900 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-200' }}">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="size-2.5 shrink-0 rounded-full {{ $todayAttendance['checked_in'] ? 'bg-success-500' : 'bg-warning-500 animate-pulse' }}"></span>
                    <span class="font-semibold truncate">
                        @if($todayAttendance['checked_in'])
                            Absensi Hari Ini: {{ $todayAttendance['status'] }} ({{ $todayAttendance['time'] }})
                        @else
                            Belum Absen Masuk Hari Ini — Ketuk untuk Absen
                        @endif
                    </span>
                </div>
                <svg class="size-4 shrink-0 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>
        @endif

        {{-- Responsive Menu Grid (3 cols phone, 4-5 cols tablet) --}}
        <section aria-label="Menu Utama">
            <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-3 sm:gap-4">
                @foreach($quickMenu as $item)
                    <a href="{{ $item['href'] }}"
                       class="group flex flex-col items-center justify-center gap-2 rounded-2xl border border-gray-100 bg-white px-2 py-4 text-center shadow-theme-xs hover:shadow-theme-sm transition active:scale-95 dark:border-gray-800 dark:bg-gray-900">
                        <x-mobile.menu-icon :icon="$item['icon']" :tone="$item['tone']" />
                        <span class="text-[11.5px] font-bold text-gray-800 dark:text-gray-100 leading-tight line-clamp-2">
                            {{ $item['label'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Bottom Royal Blue Promo / CTA Banner --}}
        <section class="mobile-promo-banner relative overflow-hidden rounded-2xl p-4 text-white shadow-theme-md">
            <div class="relative z-10 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <span class="inline-block rounded-full bg-white/15 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-warning-300">
                        Portal Resmi Sekolah
                    </span>
                    <h2 class="mt-1.5 text-sm font-extrabold leading-snug">{{ $schoolName }}</h2>
                    <p class="mt-0.5 text-[11px] text-white/80 leading-relaxed">
                        @if(!empty($needFaceEnroll))
                            Wajah Anda belum terdaftar. Daftarkan 1&times; untuk Absensi Wajah cepat!
                        @else
                            {{ $schoolMotto }} — Cepat, Ringan &amp; Terintegrasi.
                        @endif
                    </p>
                </div>
                @if(!empty($needFaceEnroll))
                    <a href="{{ route('gtk.wajah_mandiri') }}"
                       class="shrink-0 rounded-xl bg-warning-400 px-3 py-2 text-[11px] font-extrabold text-gray-950 shadow-theme-xs">
                        Daftar Wajah
                    </a>
                @else
                    <a href="{{ route('mobile.informasi') }}"
                       class="shrink-0 rounded-xl bg-white/20 hover:bg-white/30 px-3 py-2 text-[11px] font-bold text-white backdrop-blur-xs transition">
                        Info Sekolah
                    </a>
                @endif
            </div>
            <div class="mobile-gold-stripe absolute bottom-0 inset-x-0 h-1.5"></div>
        </section>
    </main>
@endsection
