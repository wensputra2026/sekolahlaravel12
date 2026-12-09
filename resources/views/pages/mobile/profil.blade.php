@extends('layouts.mobile-app')

@section('mobile_content')
@php
    $profilApk = app(\App\Services\MobileAppService::class)->inspectClientApkStatus(request()->userAgent());
    $displayVer = $profilApk['is_apk'] ? ('v' . $profilApk['installed_version']) : ($appVersionLabel ?? ('v' . $profilApk['latest_version']));
@endphp
    <header class="mobile-school-header px-4 sm:px-6 pt-5 pb-14 text-white">
        <div class="mx-auto max-w-3xl flex items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold tracking-tight">Profil Saya</h1>
                <p class="mt-0.5 text-xs text-warning-200/90">{{ $schoolName }} &bull; {{ $taLabel }}</p>
            </div>
            <span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold {{ $profilApk['needs_update'] ? 'bg-warning-400 text-gray-950' : 'bg-white/15 text-white ring-1 ring-white/20' }}">
                APK {{ $displayVer }}
            </span>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 sm:px-6 -mt-9 space-y-4 mobile-fade-up">
        {{-- Identity Card with Gold Ring --}}
        <div class="mobile-surface-card rounded-2xl p-5 shadow-theme-md">
            <div class="flex items-center gap-4">
                <img src="{{ $user->avatar_url }}" alt="{{ $user->full_name }}"
                     class="size-16 shrink-0 rounded-2xl object-cover ring-2 ring-warning-400/80 bg-gray-100 dark:bg-gray-800">
                <div class="min-w-0 flex-1">
                    <span class="mobile-gold-badge inline-block rounded-full px-2.5 py-0.5 text-[10px] font-extrabold">
                        {{ $roleLabel }}
                    </span>
                    <h2 class="mt-1 text-base font-extrabold text-gray-900 dark:text-white truncate">{{ $user->full_name }}</h2>
                    <p class="text-xs font-semibold text-brand-700 dark:text-brand-300 truncate">{{ $subDetail }}</p>
                    <p class="mt-1 text-[11px] font-mono text-gray-500 dark:text-gray-400 truncate">
                        {{ $identityLabel ?? 'ID' }}: {{ $identityNumber }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Safe POST Multi-Role Switcher (untuk GTK dengan Tugas Tambahan) --}}
        @if(!empty($availableRoles) && count($availableRoles) > 1)
            <div class="mobile-surface-card rounded-2xl p-4 space-y-2.5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider text-brand-900 dark:text-warning-400">
                    Ganti Peran / Tugas Tambahan
                </h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($availableRoles as $r)
                        @php
                            $slug = (string) ($r['slug'] ?? '');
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
            </div>
        @endif

        {{-- Account Action List --}}
        <div class="mobile-surface-card rounded-2xl divide-y divide-gray-100 overflow-hidden dark:divide-gray-800">
            <a href="{{ $editProfileUrl }}" class="flex items-center justify-between px-4 py-3.5 text-sm font-semibold text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                <span>Ubah Profil &amp; Kata Sandi</span>
                <svg class="size-4 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>

            @if(!empty($activityLogUrl))
                <a href="{{ $activityLogUrl }}" class="flex items-center justify-between px-4 py-3.5 text-start text-sm font-semibold text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                    <div>
                        <span class="block">Riwayat Aktivitas Saya</span>
                        <span class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">Rekam aktivitas Web &amp; APK khusus akun Anda</span>
                    </div>
                    <svg class="size-4 shrink-0 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </a>
            @endif

            @if($user->isGtk())
                <a href="{{ route('gtk.wajah_mandiri') }}" class="flex items-center justify-between px-4 py-3.5 text-sm font-semibold text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                    <span>Daftar Wajah Mandiri</span>
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold {{ !empty($needFaceEnroll) ? 'bg-warning-100 text-warning-800 dark:bg-warning-500/20 dark:text-warning-300' : 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-300' }}">
                        {{ !empty($needFaceEnroll) ? 'Belum Terdaftar' : 'Sudah Terdaftar' }}
                    </span>
                </a>
            @endif

            <button type="button" x-data @click="$store.theme.toggle()"
                class="w-full flex items-center justify-between px-4 py-3.5 text-sm font-semibold text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer transition">
                <span>Mode Gelap / Terang</span>
                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-bold text-brand-800 dark:bg-brand-500/15 dark:text-warning-300" x-text="$store.theme.theme === 'dark' ? 'Gelap' : 'Terang'">Terang</span>
            </button>

            <a href="{{ $webDashboardUrl }}" class="flex items-center justify-between px-4 py-3.5 text-sm font-semibold text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition">
                <span>Buka Tampilan Web Lengkap</span>
                <svg class="size-4 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>

            <button type="button"
                onclick="if (window.SMANBenApp && typeof window.SMANBenApp.checkForUpdate === 'function') { window.SMANBenApp.checkForUpdate(); } else { window.location.href = '{{ $profilApk['needs_update'] ? $profilApk['apk_url'] : $profilApk['download_page_url'] }}'; }"
                class="w-full flex items-center justify-between px-4 py-3.5 text-start text-sm font-semibold text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer transition">
                <div>
                    <span class="block">Versi Aplikasi Android</span>
                    <span class="block text-[11px] font-medium text-gray-500 dark:text-gray-400">
                        Terpasang: <strong class="font-mono">{{ $displayVer }}</strong> &bull; Terbaru: <strong class="font-mono">v{{ $profilApk['latest_version'] }} (Build {{ $profilApk['latest_code'] }})</strong>
                    </span>
                </div>
                <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-extrabold {{ $profilApk['needs_update'] ? 'bg-warning-400 text-gray-950' : 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300' }}">
                    {{ $profilApk['needs_update'] ? 'Perbarui' : 'Cek Update' }}
                </span>
            </button>
        </div>

        {{-- School Identity Footer Stamp --}}
        <p class="text-center text-[11px] font-medium text-gray-400 dark:text-gray-500">
            SMAN BENLUTU MOBILE &bull; {{ $schoolMotto }}
        </p>

        {{-- Logout Button --}}
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit"
                class="w-full rounded-2xl border border-error-200 bg-error-50 hover:bg-error-100 py-3.5 text-sm font-extrabold text-error-600 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-400 transition active:scale-[0.99] cursor-pointer">
                Keluar dari Akun
            </button>
        </form>
    </main>
@endsection
