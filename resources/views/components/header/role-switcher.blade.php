@php
$authUser = auth()->user();
$rawRole = strtolower($authUser?->role ?? 'admin');
$isRealAdmin = !$authUser || in_array($rawRole, ['admin', 'superadmin', 'operator'], true);
$currentRole = strtolower(session('current_role', $rawRole));

$roleLabels = [
    'admin' => 'Administrator',
    'gtk' => 'Guru / GTK',
    'guru' => 'Guru / GTK',
    'siswa' => 'Siswa',
    'kepala-sekolah' => 'Kepala Sekolah',
    'wali-kelas' => 'Wali Kelas',
    'kurikulum' => 'Kurikulum',
    'perpustakaan' => 'Perpustakaan',
    'tata-usaha' => 'Tata Usaha',
    'kesiswaan' => 'Kesiswaan',
    'humas' => 'Humas',
    'sarpras' => 'Sarana & Prasarana',
    'bk' => 'Bimbingan Konseling',
    'bendahara-bos' => 'Bendahara BOS',
];

$currentRoleLabel = $roleLabels[$currentRole] ?? ucwords(str_replace('-', ' ', $currentRole));

// Untuk Admin: tampilkan seluruh 13 peran ("Tukar Pengguna" di level Admin).
// Untuk Guru/GTK multi-peran: HANYA tampilkan peran tugas milik guru tersebut.
$ownRoles = (!$isRealAdmin && $authUser) ? $authUser->getAvailableRoles() : [];
$canSwitchOwnRoles = !$isRealAdmin && count($ownRoles) > 1;
$showSwitcher = $isRealAdmin || $canSwitchOwnRoles;

$roleGroups = $isRealAdmin ? [
    [
        'category' => 'Akses Utama',
        'items' => [
            [
                'key' => 'admin',
                'name' => 'Administrator',
                'desc' => 'Dashboard Utama & Data Master',
                'color' => 'bg-brand-500/10 text-brand-600 dark:text-brand-400',
            ],
            [
                'key' => 'gtk',
                'name' => 'Guru / GTK',
                'desc' => 'Presensi, LMS, Jurnal & Nilai Guru',
                'color' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
            ],
            [
                'key' => 'siswa',
                'name' => 'Siswa',
                'desc' => 'Portal Belajar, Absensi & Jadwal Siswa',
                'color' => 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400',
            ],
        ],
    ],
    [
        'category' => 'Tugas Tambahan GTK',
        'items' => [
            [
                'key' => 'kepala-sekolah',
                'name' => 'Kepala Sekolah',
                'desc' => 'Supervisi, Validasi & Monitoring Sekolah',
                'color' => 'bg-slate-500/10 text-slate-700 dark:text-slate-300',
            ],
            [
                'key' => 'wali-kelas',
                'name' => 'Wali Kelas',
                'desc' => 'Siswa Kelas, Absensi & Leger Nilai',
                'color' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
            ],
            [
                'key' => 'kurikulum',
                'name' => 'Kurikulum',
                'desc' => 'PK, Dokumen KTSP & Verifikasi',
                'color' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400',
            ],
            [
                'key' => 'perpustakaan',
                'name' => 'Perpustakaan',
                'desc' => 'Data Buku, Anggota & Peminjaman',
                'color' => 'bg-cyan-500/10 text-cyan-600 dark:text-cyan-400',
            ],
            [
                'key' => 'tata-usaha',
                'name' => 'Tata Usaha (TU)',
                'desc' => 'Surat Masuk/Keluar, Rekap Absen & Notulen',
                'color' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
            ],
            [
                'key' => 'kesiswaan',
                'name' => 'Kesiswaan',
                'desc' => 'Pembinaan Siswa & Ekstrakurikuler',
                'color' => 'bg-teal-500/10 text-teal-600 dark:text-teal-400',
            ],
            [
                'key' => 'humas',
                'name' => 'Humas',
                'desc' => 'Hubungan Masyarakat & Program Kerja',
                'color' => 'bg-orange-500/10 text-orange-600 dark:text-orange-400',
            ],
            [
                'key' => 'sarpras',
                'name' => 'Sarana & Prasarana',
                'desc' => 'Inventaris, Bangunan, Aset & Alat',
                'color' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
            ],
            [
                'key' => 'bk',
                'name' => 'Bimbingan Konseling',
                'desc' => 'Pelanggaran, Konseling & Home Visit',
                'color' => 'bg-pink-500/10 text-pink-600 dark:text-pink-400',
            ],
            [
                'key' => 'bendahara-bos',
                'name' => 'Bendahara BOS',
                'desc' => 'Pemasukan, Pengeluaran & Laporan BOS',
                'color' => 'bg-green-500/10 text-green-600 dark:text-green-400',
            ],
        ],
    ],
] : [
    [
        'category' => 'Peran & Tugas Tambahan Saya',
        'items' => collect($ownRoles)->map(fn ($r) => [
            'key' => $r['slug'],
            'name' => $r['name'],
            'desc' => $r['desc'] ?? 'Akses portal peran ini',
            'color' => $r['color'] ?? 'bg-brand-500/10 text-brand-600 dark:text-brand-400',
        ])->all(),
    ],
];
@endphp

@if($showSwitcher)
<div class="relative" x-data="{ openRoleMenu: false }">
    <!-- Trigger Button -->
    <button type="button" @click="openRoleMenu = !openRoleMenu"
        class="inline-flex h-9 sm:h-10 items-center gap-1.5 xl:gap-2 rounded-xl border border-gray-200 bg-white px-2 xl:px-3 text-xs font-medium text-gray-700 shadow-theme-xs hover:border-brand-500 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-white/5 transition-all cursor-pointer">
        <!-- Icon -->
        <span class="hidden lg:flex h-6 w-6 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400 shrink-0">
            <x-svg.users class="size-3.5" />
        </span>

        <!-- Role Info -->
        <div class="flex items-center gap-1.5 text-start">
            <span class="hidden xl:inline text-[11px] text-gray-400 dark:text-gray-500">Peran:</span>
            <span class="font-bold text-gray-800 dark:text-white max-w-[78px] lg:max-w-[105px] xl:max-w-[125px] truncate">{{ $currentRoleLabel }}</span>
        </div>

        <!-- Chevron Down -->
        <x-svg.chevron-down class="size-3.5 sm:size-4 text-gray-400 transition-transform duration-200 shrink-0" ::class="openRoleMenu ? 'rotate-180 text-brand-500' : ''" />
    </button>

    <!-- Dropdown Menu -->
    <div x-show="openRoleMenu" x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave-end="opacity-0 translate-y-1 scale-95"
        @click.outside="openRoleMenu = false"
        class="fixed inset-x-3 top-17 w-auto sm:absolute sm:inset-x-auto sm:top-auto sm:end-0 sm:mt-2 sm:w-80 rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900 z-99999 max-h-[80vh] overflow-y-auto custom-scrollbar">

        <!-- Header Title -->
        <div class="px-2 py-1.5 border-b border-gray-100 dark:border-gray-800 pb-2.5 mb-2">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-brand-500 text-white font-bold text-xs shadow-xs">
                        <x-svg.users class="size-4" />
                    </span>
                    <div>
                        <h3 class="text-xs font-bold text-gray-800 dark:text-white leading-tight">{{ $isRealAdmin ? 'Tukar Pengguna' : 'Ganti Peran Tugas' }}</h3>
                        <p class="text-[10px] text-gray-500 dark:text-gray-400">{{ $isRealAdmin ? 'Pilih peran akun yang ingin diakses' : 'Berpindah antar peran tugas Anda' }}</p>
                    </div>
                </div>
                <span class="inline-flex items-center rounded-md bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                    Aktif: {{ $currentRoleLabel }}
                </span>
            </div>
        </div>

        <!-- Role Items by Category -->
        <div class="space-y-3">
            @foreach($roleGroups as $group)
                <div>
                    <div class="px-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500">
                        {{ $group['category'] }}
                    </div>
                    <div class="space-y-1">
                        @foreach($group['items'] as $item)
                            @php $isActive = ($currentRole === $item['key']); @endphp
                            <a href="{{ route('switch.role', ['role' => $item['key']]) }}"
                                class="flex min-h-11 items-center justify-between gap-3 rounded-xl p-2.5 transition-all no-underline {{ $isActive ? 'bg-brand-50/70 border border-brand-200/80 dark:bg-brand-500/10 dark:border-brand-500/20' : 'hover:bg-gray-50 dark:hover:bg-white/5 border border-transparent' }}">
                                <div class="flex items-center gap-2.5 overflow-hidden">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg font-bold {{ $item['color'] }}">
                                        @if($item['key'] === 'admin')
                                            <x-svg.database class="size-4" />
                                        @elseif($item['key'] === 'kepala-sekolah')
                                            <x-svg.shield class="size-4" />
                                        @elseif($item['key'] === 'wali-kelas')
                                            <x-svg.graduation-cap class="size-4" />
                                        @elseif($item['key'] === 'kurikulum' || $item['key'] === 'perpustakaan')
                                            <x-svg.book class="size-4" />
                                        @elseif($item['key'] === 'tata-usaha')
                                            <x-svg.file class="size-4" />
                                        @elseif($item['key'] === 'kesiswaan')
                                            <x-svg.users class="size-4" />
                                        @elseif($item['key'] === 'humas')
                                            <x-svg.chat class="size-4" />
                                        @elseif($item['key'] === 'sarpras')
                                            <x-svg.box class="size-4" />
                                        @elseif($item['key'] === 'bk')
                                            <x-svg.user-circle class="size-4" />
                                        @elseif($item['key'] === 'bendahara-bos')
                                            <x-svg.bar-chart class="size-4" />
                                        @elseif($item['key'] === 'siswa')
                                            <x-svg.user class="size-4" />
                                        @else
                                            <x-svg.dashboard class="size-4" />
                                        @endif
                                    </span>
                                    <div class="text-start overflow-hidden">
                                        <div class="text-xs font-semibold {{ $isActive ? 'text-brand-600 dark:text-brand-400' : 'text-gray-800 dark:text-gray-200' }} truncate">
                                            {{ $item['name'] }}
                                        </div>
                                        <div class="text-[10px] text-gray-500 dark:text-gray-400 truncate">
                                            {{ $item['desc'] }}
                                        </div>
                                    </div>
                                </div>

                                @if($isActive)
                                    <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-brand-500 text-white">
                                        <x-svg.check class="size-3" />
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif
