@extends('layouts.app')

@section('content')
@php
    $baseRouteUrl = $roleFilter === 'GTK' ? route('admin.activity.gtk') : route('admin.activity.index');

    $resolveToneClass = static function (string $tone): string {
        return match ($tone) {
            'success' => 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400',
            'warning' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
            'blue' => 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300',
            'brand' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
            default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
        };
    };

    $resolveRoleGroupBadge = static function (string $roleGroup): string {
        return match ($roleGroup) {
            'GTK' => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
            'Siswa' => 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300',
            'Admin' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
            default => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
        };
    };

    $backToUsersUrl = request()->fullUrlWithQuery([
        'user_id' => null,
        'page' => null,
        'keyword' => null,
        'view' => null,
    ]);

    $hasActiveFilters = (bool) (
        (!$roleFilter && !empty($selectedRole))
        || !empty($selectedCategory)
        || !empty($selectedDevice)
        || !empty($selectedDate)
        || !empty($keyword)
    );
@endphp

<div class="space-y-6" x-data="{ detailModal: null, clearModal: false }" @keydown.escape.window="detailModal = null; clearModal = false">
    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                @if($hasSelectedUser && $selectedUserProfile)
                    Detail riwayat aktivitas milik <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $selectedUserProfile->name }}</span> ({{ $selectedUserProfile->role_group }}).
                @elseif($viewMode === 'users')
                    Riwayat aktivitas dikelompokkan per GTK, Siswa, dan Admin. Klik salah satu pengguna untuk melihat detail aktivitasnya.
                @else
                    Rekam jejak kronologis seluruh aktivitas login, absensi, profil, e-Rapor, Guru Wali, sinkronisasi, chat, dan navigasi.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(!$hasSelectedUser)
                <div class="inline-flex items-center rounded-xl border border-gray-200 bg-gray-50/80 p-1 dark:border-gray-800 dark:bg-gray-900/70">
                    <a href="{{ request()->fullUrlWithQuery(['view' => null, 'user_id' => null, 'page' => null]) }}"
                       class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $viewMode === 'users' ? 'bg-white text-brand-600 shadow-theme-xs dark:bg-gray-800 dark:text-brand-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}">
                        <x-svg.users class="size-3.5" />
                        <span>Per Pengguna</span>
                    </a>
                    <a href="{{ request()->fullUrlWithQuery(['view' => 'all', 'user_id' => null, 'page' => null]) }}"
                       class="inline-flex min-h-9 items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $viewMode === 'all' ? 'bg-white text-brand-600 shadow-theme-xs dark:bg-gray-800 dark:text-brand-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}">
                        <x-svg.list class="size-3.5" />
                        <span>Semua Log</span>
                    </a>
                </div>
            @endif

            <button type="button" @click="clearModal = true" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-error-200 bg-error-50 px-3.5 py-2 text-xs font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-400 cursor-pointer transition">
                <x-svg.trash class="size-3.5" />
                <span>Bersihkan Log &gt; 30 Hari</span>
            </button>
        </div>
    </div>

    <!-- Modal Konfirmasi Bersihkan Log -->
    <div x-cloak x-show="clearModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="clearModal = false"></div>
        <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="p-5">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Bersihkan Log Aktivitas Lama?</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                    Seluruh catatan log aktivitas yang berumur lebih dari <strong>30 hari</strong> akan dihapus permanen untuk menjaga kinerja database. Log 30 hari terakhir tetap tersimpan.
                </p>
            </div>
            <form action="{{ route('admin.activity.clear') }}" method="POST" class="flex items-center justify-end gap-2 border-t border-gray-100 bg-gray-50/70 px-5 py-3.5 dark:border-gray-800 dark:bg-white/[0.02]">
                @csrf
                <input type="hidden" name="days" value="30">
                <button type="button" @click="clearModal = false" class="min-h-10 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 cursor-pointer">Batal</button>
                <button type="submit" class="min-h-10 rounded-xl bg-error-600 px-4 py-2 text-xs font-semibold text-white hover:bg-error-700 cursor-pointer">Ya, Bersihkan Log</button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <!-- Today KPI Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ request()->fullUrlWithQuery(['role' => null, 'category' => null, 'user_id' => null, 'page' => null]) }}"
           class="block rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-gray-300 dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-gray-700">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Aktivitas Hari Ini</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['today_total'] ?? 0) }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Semua role &amp; perangkat</p>
        </a>
        <a href="{{ !$roleFilter ? request()->fullUrlWithQuery(['role' => 'GTK', 'user_id' => null, 'page' => null]) : request()->fullUrlWithQuery(['user_id' => null, 'page' => null]) }}"
           class="block rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-brand-500/40">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">Aktivitas GTK Hari Ini</p>
            <p class="mt-1 text-2xl font-bold text-brand-700 dark:text-brand-300">{{ number_format($stats['today_gtk'] ?? 0) }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Guru, Wali Kelas, BK, TU &amp; Kepsek</p>
        </a>
        <a href="{{ !$roleFilter ? request()->fullUrlWithQuery(['role' => 'Siswa', 'user_id' => null, 'page' => null]) : request()->fullUrlWithQuery(['user_id' => null, 'page' => null]) }}"
           class="block rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-blue-light-300 dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-blue-light-500/40">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-blue-light-600 dark:text-blue-light-400">Aktivitas Siswa Hari Ini</p>
            <p class="mt-1 text-2xl font-bold text-blue-light-700 dark:text-blue-light-300">{{ number_format($stats['today_siswa'] ?? 0) }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Login, absensi, profil, materi &amp; chat</p>
        </a>
        <a href="{{ request()->fullUrlWithQuery(['category' => 'auth', 'user_id' => null, 'page' => null]) }}"
           class="block rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-success-300 dark:border-gray-800 dark:bg-white/[0.03] dark:hover:border-success-500/40">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-success-600 dark:text-success-400">Login Hari Ini</p>
            <p class="mt-1 text-2xl font-bold text-success-700 dark:text-success-300">{{ number_format($stats['today_login'] ?? 0) }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Total sesi login berhasil</p>
        </a>
    </div>

    <!-- Main Container -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">

        {{-- Selected User Profile Banner (Detail Mode) --}}
        @if($hasSelectedUser && $selectedUserProfile)
            <div class="border-b border-gray-100 bg-gray-50/70 px-5 py-4 dark:border-gray-800 dark:bg-white/[0.02]">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-3.5">
                        <a href="{{ $backToUsersUrl }}"
                           class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 transition">
                            <x-svg.arrow-left class="size-4 rtl:rotate-180" />
                            <span>Kembali ke Daftar</span>
                        </a>
                        <div class="flex items-center gap-3">
                            <img src="{{ $selectedUserProfile->avatar_url }}" alt="{{ $selectedUserProfile->name }}"
                                 class="size-12 rounded-full border-2 border-white object-cover shadow-theme-xs dark:border-gray-800 shrink-0">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-gray-900 dark:text-white truncate">{{ $selectedUserProfile->name }}</h3>
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $resolveRoleGroupBadge($selectedUserProfile->role_group) }}">
                                        {{ $selectedUserProfile->role_group }}
                                    </span>
                                    @if(strcasecmp($selectedUserProfile->role, $selectedUserProfile->role_group) !== 0)
                                        <span class="inline-flex rounded-md bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                            {{ $selectedUserProfile->role }}
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 truncate">{{ $selectedUserProfile->email }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 sm:flex sm:items-center">
                        <div class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-start dark:border-gray-800 dark:bg-gray-900/70">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Total Log</p>
                            <p class="text-sm font-bold text-gray-900 dark:text-white">{{ number_format($selectedUserProfile->total_logs) }}</p>
                        </div>
                        <div class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-start dark:border-gray-800 dark:bg-gray-900/70">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Total Login</p>
                            <p class="text-sm font-bold text-success-600 dark:text-success-400">{{ number_format($selectedUserProfile->login_count) }}</p>
                        </div>
                        <div class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-start dark:border-gray-800 dark:bg-gray-900/70">
                            <p class="text-[10px] font-semibold uppercase tracking-wide text-gray-400">Terakhir Aktif</p>
                            <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 whitespace-nowrap">
                                {{ $selectedUserProfile->last_activity_at ? \Carbon\Carbon::parse($selectedUserProfile->last_activity_at)->format('d M Y, H:i') : '-' }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        @elseif(!$roleFilter)
            {{-- Quick Role Tabs (Semua / GTK / Siswa / Admin) --}}
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 bg-gray-50/40 px-5 py-3 dark:border-gray-800 dark:bg-white/[0.015]">
                <div class="flex flex-wrap items-center gap-1.5">
                    @php
                        $roleTabs = [
                            ['value' => '', 'label' => 'Semua Pengguna'],
                            ['value' => 'GTK', 'label' => 'GTK'],
                            ['value' => 'Siswa', 'label' => 'Siswa'],
                            ['value' => 'Admin', 'label' => 'Admin / Operator'],
                        ];
                    @endphp
                    @foreach($roleTabs as $tab)
                        @php
                            $isTabActive = ($tab['value'] === '' && empty($selectedRole))
                                || ($tab['value'] !== '' && strcasecmp((string) ($selectedRole ?? ''), $tab['value']) === 0);
                        @endphp
                        <a href="{{ request()->fullUrlWithQuery(['role' => $tab['value'] !== '' ? $tab['value'] : null, 'user_id' => null, 'page' => null]) }}"
                           class="inline-flex min-h-10 items-center rounded-xl px-3.5 py-1.5 text-xs font-semibold transition {{ $isTabActive ? 'bg-brand-500 text-white shadow-theme-xs' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800' }}">
                            {{ $tab['label'] }}
                        </a>
                    @endforeach
                </div>

                @if($viewMode === 'users' && $userGroups)
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        <span class="font-semibold text-gray-700 dark:text-gray-200">{{ number_format($userGroups->total()) }}</span> pengguna tercatat &middot; klik baris untuk lihat detail
                    </p>
                @endif
            </div>
        @endif

        <!-- Filter Controls -->
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800">
            <form method="GET" class="flex flex-wrap items-center gap-2.5">
                @if($hasSelectedUser)
                    <input type="hidden" name="user_id" value="{{ $selectedUserId }}">
                    @if(!$roleFilter && !empty($selectedRole))
                        <input type="hidden" name="role" value="{{ $selectedRole }}">
                    @endif
                @else
                    @if($viewMode === 'all')
                        <input type="hidden" name="view" value="all">
                    @endif
                    @if(!$roleFilter)
                        <select name="role" onchange="this.form.submit()" class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                            <option value="">Semua Role</option>
                            <option value="GTK" {{ strcasecmp($selectedRole ?? '', 'GTK') === 0 ? 'selected' : '' }}>GTK (Semua Tugas)</option>
                            <option value="Siswa" {{ strcasecmp($selectedRole ?? '', 'Siswa') === 0 ? 'selected' : '' }}>Siswa</option>
                            <option value="Admin" {{ strcasecmp($selectedRole ?? '', 'Admin') === 0 ? 'selected' : '' }}>Admin / Operator</option>
                        </select>
                    @endif
                @endif

                <select name="category" onchange="this.form.submit()" class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                    <option value="">Semua Kategori Aksi</option>
                    <option value="auth" {{ ($selectedCategory ?? '') === 'auth' ? 'selected' : '' }}>Login &amp; Logout</option>
                    <option value="absensi" {{ ($selectedCategory ?? '') === 'absensi' ? 'selected' : '' }}>Absensi (Masuk/Pulang/Izin)</option>
                    <option value="profil" {{ ($selectedCategory ?? '') === 'profil' ? 'selected' : '' }}>Profil, Foto, Wajah &amp; Sandi</option>
                    <option value="pembelajaran" {{ ($selectedCategory ?? '') === 'pembelajaran' ? 'selected' : '' }}>Materi, Jurnal, e-Rapor, Nilai &amp; Remedial</option>
                    <option value="sinkron" {{ ($selectedCategory ?? '') === 'sinkron' ? 'selected' : '' }}>Sinkronisasi BDC / Dapodik &amp; Guru Wali</option>
                    <option value="sistem" {{ ($selectedCategory ?? '') === 'sistem' ? 'selected' : '' }}>Rilis APK, Video Panduan, Kelulusan &amp; Sistem</option>
                    <option value="chat" {{ ($selectedCategory ?? '') === 'chat' ? 'selected' : '' }}>Chat &amp; Pesan</option>
                    <option value="halaman" {{ ($selectedCategory ?? '') === 'halaman' ? 'selected' : '' }}>Navigasi Halaman</option>
                </select>

                <select name="device" onchange="this.form.submit()" class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                    <option value="">Semua Perangkat</option>
                    <option value="apk" {{ ($selectedDevice ?? '') === 'apk' ? 'selected' : '' }}>APK Android</option>
                    <option value="web" {{ ($selectedDevice ?? '') === 'web' ? 'selected' : '' }}>Web Browser</option>
                </select>

                <input type="date" name="date" value="{{ $selectedDate ?? '' }}" onchange="this.form.submit()"
                    class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />

                <select name="per_page" onchange="this.form.submit()" class="h-10 rounded-xl border border-gray-200 bg-white px-2.5 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                    @foreach([15, 25, 50, 100] as $pp)
                        <option value="{{ $pp }}" {{ ($perPage ?? 25) == $pp ? 'selected' : '' }}>{{ $pp }} / hal</option>
                    @endforeach
                </select>

                <input type="text" name="keyword" value="{{ $keyword }}"
                    placeholder="{{ $hasSelectedUser ? 'Cari aksi, URL, IP pengguna ini...' : 'Cari nama GTK/Siswa, email, aksi, IP...' }}"
                    class="h-10 w-full sm:w-64 rounded-xl border border-gray-200 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:text-white" />

                <button type="submit" class="h-10 px-4 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer transition">Filter</button>

                @if($hasActiveFilters)
                    @php
                        $resetUrl = $hasSelectedUser
                            ? $baseRouteUrl . '?user_id=' . urlencode((string) $selectedUserId)
                            : ($viewMode === 'all' ? $baseRouteUrl . '?view=all' : $baseRouteUrl);
                    @endphp
                    <a href="{{ $resetUrl }}"
                       class="h-10 inline-flex items-center px-3 rounded-xl border border-gray-200 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">Reset</a>
                @endif
            </form>
        </div>

        {{-- =====================================================================
             MODE 1: MASTER LIST PER PENGGUNA (GTK / SISWA / ADMIN)
             ===================================================================== --}}
        @if(!$hasSelectedUser && $viewMode === 'users')
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-start text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                            <th class="py-3.5 px-4 text-start">Pengguna (GTK / Siswa)</th>
                            <th class="py-3.5 px-4 text-start">Role</th>
                            <th class="py-3.5 px-4 text-start">Jumlah Aktivitas</th>
                            <th class="py-3.5 px-4 text-start">Aktivitas Terakhir</th>
                            <th class="py-3.5 px-4 text-end">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($userGroups as $grp)
                            @php
                                $detailUrl = request()->fullUrlWithQuery([
                                    'user_id' => (int) $grp->grp_user_id,
                                    'page' => null,
                                    'keyword' => null,
                                    'view' => null,
                                ]);
                                $badge = $grp->last_action_badge ?? ['label' => 'Aktivitas', 'tone' => 'gray'];
                                $toneCls = $resolveToneClass($badge['tone'] ?? 'gray');
                                $roleGrpCls = $resolveRoleGroupBadge($grp->role_group ?? 'Sistem');
                            @endphp
                            <tr onclick="window.location.href=@js($detailUrl)"
                                class="group cursor-pointer hover:bg-brand-50/30 dark:hover:bg-white/[0.03] transition align-middle">
                                <td class="py-3.5 px-4">
                                    <a href="{{ $detailUrl }}" class="flex items-center gap-3" onclick="event.stopPropagation()">
                                        <img src="{{ $grp->avatar_url }}" alt="{{ $grp->name }}"
                                             class="size-9 rounded-full object-cover border border-gray-200 dark:border-gray-700 shrink-0">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-gray-900 group-hover:text-brand-600 dark:text-white dark:group-hover:text-brand-400 truncate max-w-[240px] transition">
                                                {{ $grp->name }}
                                            </div>
                                            <div class="text-[11px] text-gray-400 truncate max-w-[240px]">{{ $grp->email }}</div>
                                        </div>
                                    </a>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $roleGrpCls }}">
                                        {{ $grp->role_group }}
                                    </span>
                                    @if(strcasecmp((string) $grp->role_display, (string) $grp->role_group) !== 0 && $grp->role_display !== '-')
                                        <div class="mt-1 text-[10px] font-medium text-gray-400">{{ $grp->role_display }}</div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex items-center rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-bold text-gray-800 dark:bg-gray-800 dark:text-white">
                                            {{ number_format((int) $grp->total_logs) }} aktivitas
                                        </span>
                                        @if((int) $grp->login_count > 0)
                                            <span class="inline-flex items-center rounded-lg bg-success-50 px-2 py-1 text-[11px] font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-400">
                                                {{ number_format((int) $grp->login_count) }} login
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 max-w-md">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $toneCls }}">
                                            {{ $badge['label'] }}
                                        </span>
                                        @if(!empty($grp->last_device))
                                            <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-semibold {{ str_contains($grp->last_device, 'APK') ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                                {{ $grp->last_device }}
                                            </span>
                                        @endif
                                        <span class="font-mono text-[11px] text-gray-400">
                                            {{ $grp->last_activity_at ? \Carbon\Carbon::parse($grp->last_activity_at)->format('d M Y, H:i') . ' WITA' : '-' }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs text-gray-600 dark:text-gray-300 line-clamp-1">{{ $grp->last_description }}</p>
                                </td>
                                <td class="py-3.5 px-4 text-end whitespace-nowrap">
                                    <a href="{{ $detailUrl }}" onclick="event.stopPropagation()"
                                       class="inline-flex min-h-9 items-center gap-1 rounded-xl border border-brand-200 bg-brand-50/70 px-3 py-1.5 text-xs font-semibold text-brand-700 group-hover:bg-brand-500 group-hover:text-white group-hover:border-brand-500 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300 dark:group-hover:bg-brand-500 dark:group-hover:text-white transition">
                                        <span>Lihat Detail</span>
                                        <x-svg.chevron-right class="size-3.5 rtl:rotate-180" />
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12">
                                    <x-common.empty-state title="Belum Ada Aktivitas Pengguna" description="Belum ada GTK, Siswa, atau Admin yang tercatat sesuai filter saat ini." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Zero-Horizontal-Scroll Cards --}}
            <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($userGroups as $grp)
                    @php
                        $detailUrl = request()->fullUrlWithQuery([
                            'user_id' => (int) $grp->grp_user_id,
                            'page' => null,
                            'keyword' => null,
                            'view' => null,
                        ]);
                        $badge = $grp->last_action_badge ?? ['label' => 'Aktivitas', 'tone' => 'gray'];
                        $toneCls = $resolveToneClass($badge['tone'] ?? 'gray');
                        $roleGrpCls = $resolveRoleGroupBadge($grp->role_group ?? 'Sistem');
                    @endphp
                    <a href="{{ $detailUrl }}" class="block p-4 hover:bg-gray-50/80 active:bg-gray-100/70 dark:hover:bg-white/[0.02] transition">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <img src="{{ $grp->avatar_url }}" alt="{{ $grp->name }}"
                                     class="size-10 rounded-full object-cover border border-gray-200 dark:border-gray-700 shrink-0">
                                <div class="min-w-0">
                                    <p class="font-semibold text-sm text-gray-900 dark:text-white truncate">{{ $grp->name }}</p>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold {{ $roleGrpCls }}">
                                            {{ $grp->role_group }}
                                        </span>
                                        <span class="text-[11px] text-gray-400 truncate max-w-[160px]">{{ $grp->email }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="inline-flex items-center rounded-lg bg-brand-50 px-2.5 py-1 text-xs font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                    {{ number_format((int) $grp->total_logs) }}
                                </span>
                                <x-svg.chevron-right class="size-4 text-gray-400 rtl:rotate-180" />
                            </div>
                        </div>

                        <div class="mt-3 rounded-xl bg-gray-50/80 p-2.5 dark:bg-gray-800/40">
                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $toneCls }}">
                                        {{ $badge['label'] }}
                                    </span>
                                    @if(!empty($grp->last_device))
                                        <span class="inline-flex rounded px-1.5 py-0.5 text-[10px] font-semibold {{ str_contains($grp->last_device, 'APK') ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-white text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                            {{ $grp->last_device }}
                                        </span>
                                    @endif
                                </div>
                                <span class="font-mono text-[10px] text-gray-400">
                                    {{ $grp->last_activity_at ? \Carbon\Carbon::parse($grp->last_activity_at)->format('d M, H:i') : '-' }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-gray-600 dark:text-gray-300 line-clamp-2">{{ $grp->last_description }}</p>
                        </div>
                    </a>
                @empty
                    <div class="py-12 px-4">
                        <x-common.empty-state title="Belum Ada Aktivitas Pengguna" description="Belum ada GTK, Siswa, atau Admin yang tercatat sesuai filter saat ini." />
                    </div>
                @endforelse
            </div>

            @if($userGroups && $userGroups->hasPages())
                <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $userGroups->links() }}</div>
            @endif

        {{-- =====================================================================
             MODE 2 & 3: DETAIL AKTIVITAS 1 PENGGUNA ATAU TIMELINE GLOBAL (SEMUA LOG)
             ===================================================================== --}}
        @else
            {{-- Desktop Table --}}
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-start text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                            <th class="py-3.5 px-4 text-start">Waktu</th>
                            @if(!$hasSelectedUser)
                                <th class="py-3.5 px-4 text-start">Pengguna</th>
                            @endif
                            <th class="py-3.5 px-4 text-start">Role &amp; Perangkat</th>
                            <th class="py-3.5 px-4 text-start">Aksi</th>
                            <th class="py-3.5 px-4 text-start">Detail Aktivitas Lengkap</th>
                            <th class="py-3.5 px-4 text-start">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($logs as $log)
                            @php
                                $meta = $log->meta ?? [];
                                $badge = $log->action_badge ?? ['label' => 'Aktivitas', 'tone' => 'gray'];
                                $toneCls = $resolveToneClass($badge['tone'] ?? 'gray');
                                $deviceLabel = $meta['device'] ?? null;
                                $urlPath = $meta['url'] ?? null;
                                $httpMethod = $meta['method'] ?? null;
                                $inputs = $meta['inputs'] ?? [];
                                $files = $meta['files'] ?? [];
                                $hasExtraDetail = !empty($meta);
                                $roleDisplay = strtoupper((string) ($meta['active_role'] ?? $log->role ?: '-'));
                                $userDrillUrl = request()->fullUrlWithQuery([
                                    'user_id' => (int) ($log->user_id ?? 0),
                                    'view' => null,
                                    'page' => null,
                                    'keyword' => null,
                                ]);
                            @endphp
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] align-top">
                                <td class="py-3.5 px-4 text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                    <div class="font-medium">{{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d M Y') : '-' }}</div>
                                    <div class="font-mono text-[11px] text-gray-400">{{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('H:i:s') . ' WITA' : '' }}</div>
                                </td>
                                @if(!$hasSelectedUser)
                                    <td class="py-3.5 px-4">
                                        <a href="{{ $userDrillUrl }}" class="flex items-center gap-2.5 group">
                                            <img src="{{ $log->avatar_url }}" alt="{{ $log->user_name ?: 'System' }}" class="size-8 rounded-full object-cover border border-gray-200 dark:border-gray-700 shrink-0">
                                            <div class="min-w-0">
                                                <div class="font-semibold text-gray-800 group-hover:text-brand-600 dark:text-white dark:group-hover:text-brand-400 truncate max-w-[180px] transition">{{ $log->user_name ?: 'System' }}</div>
                                                <div class="text-[11px] text-gray-400 truncate max-w-[180px]">{{ $log->user_email ?: '-' }}</div>
                                            </div>
                                        </a>
                                    </td>
                                @endif
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                        {{ $roleDisplay }}
                                    </span>
                                    @if($deviceLabel)
                                        <div class="mt-1">
                                            <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-semibold {{ str_contains($deviceLabel, 'APK') ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                                {{ $deviceLabel }}
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $toneCls }}">
                                        {{ $badge['label'] }}
                                    </span>
                                    <div class="mt-1 font-mono text-[10px] text-gray-400">{{ $log->action }}</div>
                                </td>
                                <td class="py-3.5 px-4 text-xs text-gray-700 dark:text-gray-300 max-w-md">
                                    <p class="leading-relaxed">{{ $log->clean_description ?? $log->description }}</p>
                                    @if($urlPath || !empty($files) || !empty($inputs))
                                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                            @if($urlPath)
                                                <span class="inline-flex items-center rounded bg-gray-100 px-1.5 py-0.5 font-mono text-[10px] text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                                    {{ $httpMethod ? $httpMethod . ' ' : '' }}{{ $urlPath }}
                                                </span>
                                            @endif
                                            @if(!empty($files))
                                                <span class="inline-flex items-center rounded bg-blue-light-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300">
                                                    File: {{ is_array($files) ? implode(', ', array_map(fn ($v) => is_array($v) ? implode(', ', $v) : $v, $files)) : $files }}
                                                </span>
                                            @endif
                                            @if($hasExtraDetail)
                                                <button type="button"
                                                    @click="detailModal = @js([
                                                        'user' => $log->user_name ?: ($selectedUserProfile->name ?? 'System'),
                                                        'email' => $log->user_email ?: ($selectedUserProfile->email ?? '-'),
                                                        'role' => $roleDisplay,
                                                        'time' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d M Y H:i:s') : '-',
                                                        'action' => $log->action,
                                                        'description' => $log->clean_description ?? $log->description,
                                                        'ip' => $log->ip_address ?: '-',
                                                        'meta' => $meta,
                                                    ])"
                                                    class="inline-flex items-center rounded bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                                                    Lihat Detail Teknis
                                                </button>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 font-mono text-xs text-gray-400 whitespace-nowrap">{{ $log->ip_address ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $hasSelectedUser ? 5 : 6 }}" class="py-12">
                                    <x-common.empty-state title="Belum Ada Log Aktivitas" description="Belum ada catatan aktivitas yang sesuai dengan filter saat ini." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Mobile Zero-Horizontal-Scroll Cards (Detail & Global Mode) --}}
            <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-800">
                @forelse($logs as $log)
                    @php
                        $meta = $log->meta ?? [];
                        $badge = $log->action_badge ?? ['label' => 'Aktivitas', 'tone' => 'gray'];
                        $toneCls = $resolveToneClass($badge['tone'] ?? 'gray');
                        $deviceLabel = $meta['device'] ?? null;
                        $urlPath = $meta['url'] ?? null;
                        $httpMethod = $meta['method'] ?? null;
                        $hasExtraDetail = !empty($meta);
                        $roleDisplay = strtoupper((string) ($meta['active_role'] ?? $log->role ?: '-'));
                        $userDrillUrl = request()->fullUrlWithQuery([
                            'user_id' => (int) ($log->user_id ?? 0),
                            'view' => null,
                            'page' => null,
                            'keyword' => null,
                        ]);
                    @endphp
                    <div class="p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $toneCls }}">
                                    {{ $badge['label'] }}
                                </span>
                                @if($deviceLabel)
                                    <span class="inline-flex px-2 py-0.5 rounded-md text-[10px] font-semibold {{ str_contains($deviceLabel, 'APK') ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                        {{ $deviceLabel }}
                                    </span>
                                @endif
                            </div>
                            <span class="font-mono text-[11px] text-gray-400 shrink-0">
                                {{ $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d M Y, H:i') : '-' }}
                            </span>
                        </div>

                        @if(!$hasSelectedUser)
                            <a href="{{ $userDrillUrl }}" class="flex items-center gap-2.5">
                                <img src="{{ $log->avatar_url }}" alt="{{ $log->user_name ?: 'System' }}" class="size-7 rounded-full object-cover border border-gray-200 dark:border-gray-700 shrink-0">
                                <span class="text-xs font-semibold text-gray-900 dark:text-white truncate">{{ $log->user_name ?: 'System' }}</span>
                                <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ $roleDisplay }}</span>
                            </a>
                        @endif

                        <p class="text-xs leading-relaxed text-gray-700 dark:text-gray-300">{{ $log->clean_description ?? $log->description }}</p>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-mono text-[10px] text-gray-400">{{ $log->action }}</span>
                                <span class="text-gray-300 dark:text-gray-700">&bull;</span>
                                <span class="font-mono text-[10px] text-gray-400">IP {{ $log->ip_address ?: '-' }}</span>
                            </div>

                            @if($hasExtraDetail)
                                <button type="button"
                                    @click="detailModal = @js([
                                        'user' => $log->user_name ?: ($selectedUserProfile->name ?? 'System'),
                                        'email' => $log->user_email ?: ($selectedUserProfile->email ?? '-'),
                                        'role' => $roleDisplay,
                                        'time' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('d M Y H:i:s') : '-',
                                        'action' => $log->action,
                                        'description' => $log->clean_description ?? $log->description,
                                        'ip' => $log->ip_address ?: '-',
                                        'meta' => $meta,
                                    ])"
                                    class="inline-flex min-h-9 items-center rounded-lg bg-brand-50 px-2.5 py-1 text-[11px] font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                                    Lihat Detail Teknis
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="py-12 px-4">
                        <x-common.empty-state title="Belum Ada Log Aktivitas" description="Belum ada catatan aktivitas yang sesuai dengan filter saat ini." />
                    </div>
                @endforelse
            </div>

            @if($logs && $logs->hasPages())
                <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $logs->links() }}</div>
            @endif
        @endif
    </div>

    <!-- Modal Detail Aktivitas Teknis -->
    <div x-show="detailModal" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="detailModal = null" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white" x-text="detailModal?.user"></h3>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400" x-text="(detailModal?.role || '') + ' • ' + (detailModal?.time || '')"></p>
                </div>
                <button type="button" @click="detailModal = null" class="min-h-10 min-w-10 inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>
            <div class="p-5 space-y-3 text-xs max-h-[70vh] overflow-y-auto">
                <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60">
                    <p class="font-semibold text-gray-500 dark:text-gray-400 mb-1">Ringkasan Aktivitas</p>
                    <p class="text-gray-800 dark:text-white leading-relaxed" x-text="detailModal?.description"></p>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="rounded-xl border border-gray-100 p-2.5 dark:border-gray-800">
                        <span class="block text-[10px] uppercase text-gray-400">Perangkat</span>
                        <span class="font-semibold text-gray-800 dark:text-white" x-text="detailModal?.meta?.device || '-'"></span>
                    </div>
                    <div class="rounded-xl border border-gray-100 p-2.5 dark:border-gray-800">
                        <span class="block text-[10px] uppercase text-gray-400">IP Address</span>
                        <span class="font-mono text-gray-800 dark:text-white" x-text="detailModal?.ip || '-'"></span>
                    </div>
                    <div class="col-span-2 rounded-xl border border-gray-100 p-2.5 dark:border-gray-800">
                        <span class="block text-[10px] uppercase text-gray-400">Endpoint / URL</span>
                        <span class="font-mono text-gray-800 dark:text-white break-all" x-text="(detailModal?.meta?.method || '') + ' ' + (detailModal?.meta?.url || '-')"></span>
                    </div>
                </div>
                <template x-if="detailModal?.meta?.inputs && Object.keys(detailModal.meta.inputs).length > 0">
                    <div class="rounded-xl border border-gray-100 p-3 dark:border-gray-800">
                        <p class="text-[10px] font-bold uppercase text-gray-400 mb-1.5">Data / Field yang Dikirim</p>
                        <pre class="whitespace-pre-wrap break-all font-mono text-[11px] text-gray-700 dark:text-gray-300" x-text="JSON.stringify(detailModal.meta.inputs, null, 2)"></pre>
                    </div>
                </template>
                <template x-if="detailModal?.meta?.files && Object.keys(detailModal.meta.files).length > 0">
                    <div class="rounded-xl border border-gray-100 p-3 dark:border-gray-800">
                        <p class="text-[10px] font-bold uppercase text-gray-400 mb-1.5">Berkas / Foto Diunggah</p>
                        <pre class="whitespace-pre-wrap break-all font-mono text-[11px] text-gray-700 dark:text-gray-300" x-text="JSON.stringify(detailModal.meta.files, null, 2)"></pre>
                    </div>
                </template>
                <template x-if="detailModal?.meta?.user_agent">
                    <div class="rounded-xl border border-gray-100 p-2.5 dark:border-gray-800">
                        <span class="block text-[10px] uppercase text-gray-400">User-Agent</span>
                        <span class="font-mono text-[10px] text-gray-600 dark:text-gray-400 break-all" x-text="detailModal.meta.user_agent"></span>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
@endsection
