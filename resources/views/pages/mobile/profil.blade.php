@extends('layouts.mobile-app')

@section('mobile_content')
    <header class="mobile-school-header px-4 sm:px-6 pt-5 pb-12 text-white">
        <div class="mx-auto max-w-3xl">
            <h1 class="text-xl font-extrabold tracking-tight">Profil Saya</h1>
            <p class="mt-0.5 text-xs text-white/80">{{ $schoolName }} &bull; {{ $taLabel }}</p>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 sm:px-6 -mt-8 space-y-4">
        {{-- Identity Card --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-theme-md dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center gap-4">
                <img src="{{ $user->avatar_url }}" alt="{{ $user->full_name }}"
                     class="size-16 shrink-0 rounded-2xl object-cover ring-2 ring-brand-100 dark:ring-brand-500/30 bg-gray-100">
                <div class="min-w-0 flex-1">
                    <h2 class="text-base font-extrabold text-gray-900 dark:text-white truncate">{{ $user->full_name }}</h2>
                    <p class="text-xs font-semibold text-brand-600 dark:text-brand-400 truncate">{{ $subDetail }}</p>
                    <p class="mt-1 text-[11px] font-mono text-gray-500 dark:text-gray-400">
                        {{ $user->isSiswa() ? 'NISN' : 'NIP/ID' }}: {{ $identityNumber }}
                    </p>
                </div>
            </div>
        </div>

        {{-- Multi-Role Switcher (untuk GTK dengan Tugas Tambahan) --}}
        @if(count($availableRoles) > 1)
            <div class="rounded-2xl border border-gray-100 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 space-y-2.5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Ganti Peran / Tugas Tambahan</h3>
                <div class="flex flex-wrap gap-2">
                    @foreach($availableRoles as $r)
                        @php
                            $slug = (string) ($r['slug'] ?? '');
                            $isActiveRole = $slug === $activeRoleSlug;
                        @endphp
                        <a href="{{ route('switch.role', $slug) }}"
                           class="rounded-xl px-3 py-2 text-xs font-bold transition {{ $isActiveRole ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-brand-50 hover:text-brand-600 dark:bg-gray-800 dark:text-gray-200' }}">
                            {{ $r['name'] ?? ucwords(str_replace('-', ' ', $slug)) }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Account Action List --}}
        <div class="rounded-2xl border border-gray-100 bg-white divide-y divide-gray-100 shadow-theme-xs overflow-hidden dark:border-gray-800 dark:bg-gray-900 dark:divide-gray-800">
            <a href="{{ $editProfileUrl }}" class="flex items-center justify-between px-4 py-3.5 text-sm font-semibold text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                <span>Ubah Profil &amp; Kata Sandi</span>
                <svg class="size-4 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>

            @if($user->isGtk())
                <a href="{{ route('gtk.wajah_mandiri') }}" class="flex items-center justify-between px-4 py-3.5 text-sm font-semibold text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                    <span>Daftar Wajah Mandiri</span>
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ !empty($needFaceEnroll) ? 'bg-warning-100 text-warning-800' : 'bg-success-100 text-success-700' }}">
                        {{ !empty($needFaceEnroll) ? 'Belum Terdaftar' : 'Sudah Terdaftar' }}
                    </span>
                </a>
            @endif

            <button type="button" x-data @click="$store.theme.toggle()"
                class="w-full flex items-center justify-between px-4 py-3.5 text-sm font-semibold text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-800/50 cursor-pointer">
                <span>Mode Gelap / Terang</span>
                <span class="text-xs font-bold text-brand-600 dark:text-brand-400" x-text="$store.theme.theme === 'dark' ? 'Gelap' : 'Terang'">Terang</span>
            </button>

            <a href="{{ $webDashboardUrl }}" class="flex items-center justify-between px-4 py-3.5 text-sm font-semibold text-gray-800 dark:text-gray-100 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                <span>Buka Tampilan Web Lengkap</span>
                <svg class="size-4 text-gray-400 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            </a>
        </div>

        {{-- Logout Button --}}
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit"
                class="w-full rounded-2xl border border-error-200 bg-error-50 hover:bg-error-100 py-3.5 text-sm font-bold text-error-600 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-400 transition cursor-pointer">
                Keluar dari Akun
            </button>
        </form>
    </main>
@endsection
