@extends('layouts.app')

@section('content')
@php
    $isSiswaTab = $isWali || $tab === 'siswa';
    $totalActive = $isSiswaTab ? ($stats['siswa_total'] ?? 0) : ($stats['gtk_total'] ?? 0);
    $enrolledActive = $isSiswaTab ? ($stats['siswa_enrolled'] ?? 0) : ($stats['gtk_enrolled'] ?? 0);
    $pendingActive = max(0, $totalActive - $enrolledActive);
    $pctActive = $totalActive > 0 ? round(($enrolledActive / $totalActive) * 100, 1) : 0;
@endphp

<div class="space-y-6" x-data="window.__faceEnrollApp()" @keydown.escape.window="closeModal()">
    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
                @if($isWali && $waliKelas)
                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                        Kelas {{ $waliKelas->nama }}
                    </span>
                @endif
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ !empty($faceSettings['enabled']) ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                    <span class="size-1.5 rounded-full {{ !empty($faceSettings['enabled']) ? 'bg-success-500' : 'bg-gray-400' }}"></span>
                    {{ !empty($faceSettings['enabled']) ? 'Face Recognition Aktif' : 'Face Recognition Nonaktif' }}
                </span>
            </div>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                @if($isWali)
                    Daftarkan data biometrik wajah (vektor 128-D) siswa kelas binaan Anda melalui kamera langsung (depan/belakang) atau foto jelas agar absensi bebas titip absen.
                @else
                    Kelola pendaftaran vektor wajah (128-D) GTK dan Siswa. Selain Admin, GTK Wali Kelas juga dapat mendaftarkan wajah siswa di kelas binaannya sendiri.
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(!$isWali)
                <a href="{{ route('admin.absensi.settings') }}"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 transition">
                    <x-svg.gear class="size-4" />
                    <span>Pengaturan Absensi</span>
                </a>
            @else
                <a href="{{ url('gtk/wali-kelas/absensi') }}"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 transition">
                    <x-svg.check-circle class="size-4" />
                    <span>Absensi Kolektif</span>
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 px-4 py-3 text-sm text-success-800 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 px-4 py-3 text-sm text-error-800 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    {{-- Wali Kelas Self GTK Enrollment Card --}}
    @if($isWali && $selfGtk)
        @php
            $selfEnrolled = !empty($selfGtk->face_descriptor);
            $selfAvatar = person_avatar($selfGtk->foto ?? null, $selfGtk->jk ?? null, 'gtk');
            $selfHasRealPhoto = !empty($selfGtk->foto) && !str_contains($selfAvatar, '/avatars/');
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-brand-200 bg-brand-50/40 p-4 dark:border-brand-500/30 dark:bg-brand-500/10">
            <div class="flex items-center gap-3.5">
                <img src="{{ $selfAvatar }}" alt="{{ $selfGtk->nama }}" class="size-12 rounded-full border-2 border-white object-cover shadow-xs dark:border-gray-700 shrink-0" />
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $selfGtk->nama }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $selfEnrolled ? 'bg-success-100 text-success-700 dark:bg-success-500/20 dark:text-success-300' : 'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-300' }}">
                            {{ $selfEnrolled ? 'Wajah GTK Terdaftar' : 'Wajah GTK Belum Terdaftar' }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">
                        Wali Kelas {{ $waliKelas->nama ?? '-' }} &bull;
                        {{ $selfEnrolled && !empty($selfGtk->face_enrolled_at) ? 'Terdaftar: ' . format_tanggal_indo($selfGtk->face_enrolled_at, true) : 'Daftarkan wajah Anda sendiri untuk Absensi Mandiri GTK.' }}
                    </p>
                </div>
            </div>
            <button type="button"
                @click="openEnroll(@js([
                    'type' => 'gtk',
                    'id' => (int) $selfGtk->id,
                    'nama' => $selfGtk->nama,
                    'sub' => 'Wali Kelas (GTK)',
                    'photo' => $selfHasRealPhoto ? $selfAvatar : '',
                    'enrolled' => $selfEnrolled,
                ]))"
                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                <x-svg.camera class="size-4" />
                <span>{{ $selfEnrolled ? 'Perbarui Wajah Saya' : 'Daftarkan Wajah Saya' }}</span>
            </button>
        </div>
    @endif

    {{-- Admin Tabs (Siswa / GTK) + Progress Cards --}}
    @if(!$isWali)
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ $baseUrl }}?tab=siswa"
                class="inline-flex min-h-10 items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition {{ $tab === 'siswa' ? 'bg-brand-500 text-white shadow-theme-xs' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300' }}">
                <span>Siswa</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $tab === 'siswa' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300' }}">
                    {{ $stats['siswa_enrolled'] }}/{{ $stats['siswa_total'] }}
                </span>
            </a>
            <a href="{{ $baseUrl }}?tab=gtk"
                class="inline-flex min-h-10 items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold transition {{ $tab === 'gtk' ? 'bg-brand-500 text-white shadow-theme-xs' : 'border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300' }}">
                <span>GTK / Guru</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $tab === 'gtk' ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300' }}">
                    {{ $stats['gtk_enrolled'] }}/{{ $stats['gtk_total'] }}
                </span>
            </a>
        </div>
    @endif

    {{-- 3 Progress KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">
                Total {{ $isSiswaTab ? ($isWali ? 'Siswa Kelas Binaan' : 'Siswa Aktif') : 'GTK Aktif' }}
            </div>
            <div class="mt-1.5 text-2xl font-extrabold text-gray-900 dark:text-white">{{ $totalActive }}</div>
        </div>
        <a href="{{ $baseUrl }}?tab={{ $tab }}&status=sudah"
            class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-success-400 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-success-600 dark:text-success-400">Wajah Terdaftar</div>
            <div class="mt-1.5 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-success-600 dark:text-success-400">{{ $enrolledActive }}</span>
                <span class="text-xs font-bold text-success-700 dark:text-success-300">{{ $pctActive }}%</span>
            </div>
            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                <div class="h-full rounded-full bg-success-500" style="width: {{ min(100, $pctActive) }}%"></div>
            </div>
        </a>
        <a href="{{ $baseUrl }}?tab={{ $tab }}&status=belum"
            class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-warning-400 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-warning-600 dark:text-warning-400">Belum Didaftarkan</div>
            <div class="mt-1.5 text-2xl font-extrabold text-warning-600 dark:text-warning-400">{{ $pendingActive }}</div>
            <p class="mt-1 text-[11px] text-gray-400">Klik untuk filter yang belum terdaftar</p>
        </a>
    </div>

    @if($isWali && !$waliKelas)
        <div class="rounded-2xl border border-warning-200 bg-warning-50/80 p-6 text-center text-sm text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300">
            Akun GTK Anda belum ditetapkan sebagai Wali Kelas pada tahun pelajaran aktif. Hubungi Admin untuk penetapan kelas binaan.
        </div>
    @else
        {{-- Table Card --}}
        <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-4 dark:border-gray-800 sm:px-6">
                <form action="{{ $baseUrl }}" method="GET" class="flex flex-wrap items-center gap-2.5">
                    @if(!$isWali)
                        <input type="hidden" name="tab" value="{{ $tab }}" />
                    @endif
                    <select name="per_page" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="10" {{ ($filters['per_page'] ?? '10') == '10' ? 'selected' : '' }}>10 / hal</option>
                        <option value="25" {{ ($filters['per_page'] ?? '') == '25' ? 'selected' : '' }}>25 / hal</option>
                        <option value="50" {{ ($filters['per_page'] ?? '') == '50' ? 'selected' : '' }}>50 / hal</option>
                        <option value="all" {{ ($filters['per_page'] ?? '') === 'all' ? 'selected' : '' }}>Semua</option>
                    </select>

                    @if(!$isWali && $isSiswaTab)
                        <select name="id_kelas" onchange="this.form.submit()"
                            class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                            <option value="">Semua Kelas</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}" {{ (string)($filters['id_kelas'] ?? '') === (string)$k->id ? 'selected' : '' }}>{{ $k->nama }}</option>
                            @endforeach
                        </select>
                    @endif

                    <select name="status" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="">Semua Status Wajah</option>
                        <option value="sudah" {{ ($filters['status'] ?? '') === 'sudah' ? 'selected' : '' }}>Sudah Terdaftar</option>
                        <option value="belum" {{ ($filters['status'] ?? '') === 'belum' ? 'selected' : '' }}>Belum Terdaftar</option>
                    </select>

                    <div class="relative">
                        <input type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="Cari nama / NISN / NIP..."
                            class="h-9 w-48 sm:w-60 rounded-lg border border-gray-300 bg-transparent ps-8 pe-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white" />
                        <span class="pointer-events-none absolute inset-y-0 start-2.5 flex items-center text-gray-400">
                            <x-svg.search class="size-3.5" />
                        </span>
                    </div>

                    @if(!empty($filters['keyword']) || !empty($filters['status']) || !empty($filters['id_kelas']))
                        <a href="{{ $baseUrl }}?tab={{ $tab }}"
                            class="inline-flex h-9 items-center rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs font-semibold text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <div class="max-w-full overflow-x-auto">
                <table class="w-full text-start border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/80 text-start text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-900/60 dark:text-gray-400">
                            <th class="px-4 py-3.5 w-14">No</th>
                            <th class="px-4 py-3.5">{{ $isSiswaTab ? 'Nama Siswa' : 'Nama GTK' }}</th>
                            <th class="px-4 py-3.5">{{ $isSiswaTab ? 'NISN / Kelas' : 'NIP / Jenis GTK' }}</th>
                            <th class="px-4 py-3.5 text-center">Status Wajah</th>
                            <th class="px-4 py-3.5">Terdaftar Oleh &amp; Waktu</th>
                            <th class="px-4 py-3.5 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs sm:text-sm dark:divide-gray-800">
                        @forelse($records as $idx => $row)
                            @php
                                $targetType = $isSiswaTab ? 'siswa' : 'gtk';
                                $enrolled = !empty($row->face_descriptor);
                                $avatar = person_avatar($row->foto ?? null, $row->jk ?? null, $targetType);
                                $hasRealPhoto = !empty($row->foto) && !str_contains($avatar, '/avatars/');
                                $subText = $isSiswaTab
                                    ? (($row->nama_kelas ?? '-') . ' • NISN: ' . ($row->nisn ?: '-'))
                                    : (($row->jenis_ptk ?? 'GTK') . ' • NIP: ' . ($row->nip ?: '-'));
                            @endphp
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                                <td class="px-4 py-3.5 text-gray-500 dark:text-gray-400 font-medium">
                                    {{ $records->firstItem() + $idx }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $avatar }}" alt="{{ $row->nama }}" class="size-9 rounded-full border border-gray-200 object-cover shrink-0 dark:border-gray-700" loading="lazy" />
                                        <div class="font-bold text-gray-900 dark:text-white/90">{{ $row->nama }}</div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-gray-600 dark:text-gray-300">
                                    @if($isSiswaTab)
                                        <div class="font-semibold text-brand-600 dark:text-brand-400">{{ $row->nama_kelas ?? '-' }}</div>
                                        <div class="font-mono text-[11px] text-gray-400">{{ $row->nisn ?: '-' }}</div>
                                    @else
                                        <div class="font-semibold text-gray-800 dark:text-gray-200">{{ $row->jenis_ptk ?: 'GTK' }}</div>
                                        <div class="font-mono text-[11px] text-gray-400">{{ $row->nip ?: ($row->nuptk ?: '-') }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    @if($enrolled)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-400">
                                            <span class="size-1.5 rounded-full bg-success-500"></span>
                                            Terdaftar
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-warning-50 px-2.5 py-1 text-xs font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">
                                            <span class="size-1.5 rounded-full bg-warning-500"></span>
                                            Belum Daftar
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                    @if($enrolled)
                                        <div class="font-medium text-gray-800 dark:text-gray-200">{{ $row->face_enrolled_by ?: 'Admin' }}</div>
                                        <div class="text-[11px] text-gray-400">{{ !empty($row->face_enrolled_at) ? format_tanggal_indo($row->face_enrolled_at, true) : '-' }}</div>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-end whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button type="button"
                                            @click="openEnroll(@js([
                                                'type' => $targetType,
                                                'id' => (int) $row->id,
                                                'nama' => $row->nama,
                                                'sub' => $subText,
                                                'photo' => $hasRealPhoto ? $avatar : '',
                                                'enrolled' => $enrolled,
                                            ]))"
                                            class="inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-xs font-semibold transition cursor-pointer {{ $enrolled ? 'border border-brand-200 bg-brand-50 text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300' : 'bg-brand-500 text-white hover:bg-brand-600' }}">
                                            <x-svg.camera class="size-3.5" />
                                            <span>{{ $enrolled ? 'Daftar Ulang' : 'Daftarkan Wajah' }}</span>
                                        </button>

                                        @if($enrolled)
                                            <form action="{{ $baseUrl }}/reset/{{ $targetType }}/{{ $row->id }}" method="POST"
                                                onsubmit="return confirm('Reset data wajah {{ $row->nama }}?');" class="inline">
                                                @csrf
                                                <button type="submit" title="Reset Data Wajah"
                                                    class="inline-flex items-center rounded-xl border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-error-600 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 dark:text-error-400 transition cursor-pointer">
                                                    Reset
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12">
                                    <x-common.empty-state title="Tidak Ada Data" description="Tidak ada data yang cocok dengan filter pencarian." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($records->hasPages())
                <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">
                    {{ $records->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Modal Pendaftaran Wajah (Kamera Depan/Belakang + Upload Foto / Ekstrak Foto Profil) --}}
    <div x-show="modalOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/70 backdrop-blur-xs" @click="closeModal()"></div>
        <div class="relative z-10 w-full max-w-lg max-h-[92vh] overflow-y-auto custom-scrollbar rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white truncate" x-text="'Daftar Wajah: ' + (target.nama || '')"></h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 truncate" x-text="target.sub || ''"></p>
                </div>
                <button type="button" @click="closeModal()" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>

            <div class="p-5 space-y-4">
                {{-- Mode Switcher --}}
                <div class="grid grid-cols-2 gap-2 rounded-xl bg-gray-100 p-1 dark:bg-gray-800">
                    <button type="button" @click="switchMode('camera')"
                        class="min-h-10 rounded-lg text-xs font-bold transition cursor-pointer"
                        :class="mode === 'camera' ? 'bg-white text-brand-600 shadow-xs dark:bg-gray-900 dark:text-brand-400' : 'text-gray-600 dark:text-gray-400'">
                        Scan Kamera Langsung
                    </button>
                    <button type="button" @click="switchMode('photo')"
                        class="min-h-10 rounded-lg text-xs font-bold transition cursor-pointer"
                        :class="mode === 'photo' ? 'bg-white text-brand-600 shadow-xs dark:bg-gray-900 dark:text-brand-400' : 'text-gray-600 dark:text-gray-400'">
                        Upload / Foto Profil
                    </button>
                </div>

                {{-- Status AI Banner --}}
                <div class="rounded-xl border px-3.5 py-2.5 text-xs font-semibold flex items-center justify-between gap-2"
                    :class="statusType === 'error'
                        ? 'border-error-200 bg-error-50 text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300'
                        : (statusType === 'success'
                            ? 'border-success-200 bg-success-50 text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300'
                            : 'border-brand-200 bg-brand-50/70 text-brand-700 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300')">
                    <span x-text="statusMsg"></span>
                    <span x-show="busy" class="size-4 shrink-0 animate-spin rounded-full border-2 border-current border-t-transparent"></span>
                </div>

                {{-- Mode 1: Live Camera --}}
                <div x-show="mode === 'camera'" class="space-y-3">
                    <div class="relative overflow-hidden rounded-2xl bg-gray-950 aspect-[4/3] flex items-center justify-center">
                        <video x-ref="enrollVideo" class="h-full w-full object-cover" autoplay muted playsinline :style="facingMode === 'user' ? 'transform: scaleX(-1);' : ''"></video>
                        <canvas x-ref="enrollOverlay" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>
                        <button type="button" @click="flipCamera()" title="Ganti Kamera Depan / Belakang"
                            class="absolute end-3 top-3 inline-flex min-h-9 items-center gap-1.5 rounded-xl bg-black/60 px-3 py-1.5 text-[11px] font-semibold text-white backdrop-blur-xs hover:bg-black/80 cursor-pointer">
                            <span x-text="facingMode === 'user' ? 'Kamera Depan' : 'Kamera Belakang'"></span>
                        </button>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Pastikan hanya 1 wajah menghadap kamera dengan cahaya cukup. Sistem mengambil <strong>3 sampel otomatis</strong> lalu merata-ratakan vektor 128-D agar akurat.
                    </p>
                    <button type="button" @click="captureFromCamera()" :disabled="busy || !modelsReady || !cameraReady"
                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5 text-sm font-bold text-white hover:bg-brand-600 disabled:opacity-50 transition cursor-pointer">
                        <x-svg.camera class="size-4" />
                        <span x-text="busy ? 'Memindai & Menyimpan...' : 'Pindai 3 Sampel & Simpan Wajah'"></span>
                    </button>
                </div>

                {{-- Mode 2: Upload Photo / Existing Profile Photo --}}
                <div x-show="mode === 'photo'" x-cloak class="space-y-3">
                    <div x-show="target.photo" class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3 dark:border-gray-700 dark:bg-gray-800/50">
                        <div class="flex items-center gap-3 min-w-0">
                            <img :src="target.photo" alt="Foto Profil" class="size-12 rounded-xl object-cover shrink-0 border border-gray-200 dark:border-gray-700" />
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-gray-800 dark:text-white">Foto Profil Tersedia</div>
                                <div class="text-[11px] text-gray-500">Ekstrak langsung tanpa perlu foto ulang</div>
                            </div>
                        </div>
                        <button type="button" @click="enrollFromUrl(target.photo)" :disabled="busy || !modelsReady"
                            class="shrink-0 rounded-xl bg-success-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-success-700 disabled:opacity-50 cursor-pointer">
                            Gunakan Foto Ini
                        </button>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Atau Pilih Foto Wajah Jelas (JPG/PNG)</label>
                        <input type="file" accept="image/*" @change="enrollFromFile($event)" :disabled="busy || !modelsReady"
                            class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
window.__faceApiLoader = window.__faceApiLoader || (function () {
    const SCRIPT_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/dist/face-api.js';
    const MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.14/model';
    let promise = null;

    return function loadFaceApi() {
        if (promise) return promise;
        promise = new Promise((resolve, reject) => {
            const initModels = async () => {
                try {
                    await Promise.all([
                        window.faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
                        window.faceapi.nets.faceLandmark68TinyNet.loadFromUri(MODEL_URL),
                        window.faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
                    ]);
                    resolve(window.faceapi);
                } catch (err) {
                    promise = null;
                    reject(err);
                }
            };
            if (window.faceapi && window.faceapi.nets) {
                initModels();
                return;
            }
            const s = document.createElement('script');
            s.src = SCRIPT_URL;
            s.async = true;
            s.onload = initModels;
            s.onerror = () => {
                promise = null;
                reject(new Error('Gagal memuat pustaka AI pengenalan wajah. Pastikan koneksi internet aktif pada muatan pertama.'));
            };
            document.head.appendChild(s);
        });
        return promise;
    };
})();

window.__faceEnrollApp = function () {
    const SAVE_URL = @json($baseUrl . '/save');
    const getCsrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());

    return {
        modalOpen: false,
        mode: 'camera',
        facingMode: 'user',
        target: {},
        modelsReady: false,
        cameraReady: false,
        busy: false,
        statusMsg: 'Memuat model AI pengenalan wajah...',
        statusType: 'info',
        stream: null,

        setStatus(msg, type = 'info') {
            this.statusMsg = msg;
            this.statusType = type;
        },

        async openEnroll(t) {
            this.target = t;
            this.mode = 'camera';
            this.modalOpen = true;
            this.busy = true;
            this.setStatus('Memuat model AI pengenalan wajah (hanya sekali, setelah itu tersimpan di cache browser)...', 'info');

            try {
                await window.__faceApiLoader();
                this.modelsReady = true;
                this.busy = false;
                this.setStatus('Model AI siap. Arahkan wajah menghadap kamera lalu klik Pindai.', 'info');
                await this.startCamera();
            } catch (e) {
                this.busy = false;
                this.setStatus(e.message || 'Gagal memuat model AI wajah.', 'error');
            }
        },

        async startCamera() {
            this.stopCamera();
            this.cameraReady = false;
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.setStatus('Kamera tidak tersedia. Gunakan tab Upload / Foto Profil.', 'error');
                return;
            }
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: this.facingMode, width: { ideal: 640 }, height: { ideal: 480 } },
                    audio: false,
                });
                const v = this.$refs.enrollVideo;
                if (v) {
                    const markReady = async () => {
                        try { await v.play(); } catch (_) {}
                        this.cameraReady = true;
                    };
                    v.onloadedmetadata = markReady;
                    v.srcObject = this.stream;
                    if (v.readyState >= 2) {
                        await markReady();
                    } else {
                        try { await v.play(); } catch (_) {}
                    }
                }
            } catch (err) {
                this.setStatus('Izin kamera ditolak atau kamera tidak ditemukan. Anda dapat menggunakan tab Upload / Foto Profil.', 'error');
            }
        },

        stopCamera() {
            if (this.stream) {
                this.stream.getTracks().forEach(t => t.stop());
                this.stream = null;
            }
            this.cameraReady = false;
        },

        async flipCamera() {
            this.facingMode = this.facingMode === 'user' ? 'environment' : 'user';
            await this.startCamera();
        },

        async switchMode(m) {
            this.mode = m;
            if (m === 'camera') {
                await this.startCamera();
            } else {
                this.stopCamera();
            }
        },

        closeModal() {
            this.stopCamera();
            this.modalOpen = false;
        },

        async captureFromCamera() {
            const v = this.$refs.enrollVideo;
            if (!v || !this.modelsReady || !this.cameraReady) return;
            this.busy = true;
            const samples = [];
            const opts = new window.faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });

            try {
                for (let attempt = 1; attempt <= 6 && samples.length < 3; attempt++) {
                    this.setStatus('Memindai sampel wajah ' + (samples.length + 1) + ' dari 3...', 'info');
                    const det = await window.faceapi
                        .detectSingleFace(v, opts)
                        .withFaceLandmarks(true)
                        .withFaceDescriptor();
                    if (det && det.descriptor) {
                        samples.push(Array.from(det.descriptor));
                    }
                    await new Promise(r => setTimeout(r, 320));
                }

                if (samples.length < 2) {
                    this.busy = false;
                    this.setStatus('Wajah tidak terdeteksi jelas. Pastikan wajah menghadap kamera dengan cahaya cukup.', 'error');
                    return;
                }

                // Average the 128-D descriptors for higher accuracy
                const avg = new Array(128).fill(0);
                for (const s of samples) {
                    for (let i = 0; i < 128; i++) avg[i] += s[i];
                }
                for (let i = 0; i < 128; i++) avg[i] = Number((avg[i] / samples.length).toFixed(6));

                await this.submitDescriptor(avg);
            } catch (err) {
                this.busy = false;
                this.setStatus('Terjadi kesalahan saat memindai kamera: ' + (err.message || err), 'error');
            }
        },

        async enrollFromUrl(url) {
            if (!url || !this.modelsReady) return;
            this.busy = true;
            this.setStatus('Mengekstrak vektor wajah dari foto profil...', 'info');
            try {
                const img = await window.faceapi.fetchImage(url);
                await this.extractAndSaveFromImage(img);
            } catch (err) {
                this.busy = false;
                this.setStatus('Gagal membaca foto profil. Coba unggah foto langsung atau gunakan kamera.', 'error');
            }
        },

        async enrollFromFile(e) {
            const file = e.target.files && e.target.files[0];
            if (!file || !this.modelsReady) return;
            this.busy = true;
            this.setStatus('Mengekstrak vektor wajah dari foto yang diunggah...', 'info');
            try {
                const img = await window.faceapi.bufferToImage(file);
                await this.extractAndSaveFromImage(img);
            } catch (err) {
                this.busy = false;
                this.setStatus('Gagal memproses file foto. Pastikan format JPG/PNG yang valid.', 'error');
            } finally {
                e.target.value = '';
            }
        },

        async extractAndSaveFromImage(imgEl) {
            const opts = new window.faceapi.TinyFaceDetectorOptions({ inputSize: 416, scoreThreshold: 0.4 });
            const det = await window.faceapi
                .detectSingleFace(imgEl, opts)
                .withFaceLandmarks(true)
                .withFaceDescriptor();
            if (!det || !det.descriptor) {
                this.busy = false;
                this.setStatus('Wajah tidak ditemukan di foto tersebut. Gunakan foto wajah menghadap depan yang jelas.', 'error');
                return;
            }
            const vec = Array.from(det.descriptor).map(v => Number(v.toFixed(6)));
            await this.submitDescriptor(vec);
        },

        async submitDescriptor(vector) {
            this.setStatus('Menyimpan vektor wajah 128-D ke database...', 'info');
            try {
                const res = await fetch(SAVE_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': getCsrfToken(),
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: JSON.stringify({
                        target_type: this.target.type,
                        target_id: this.target.id,
                        descriptor: vector,
                    }),
                });
                const data = await res.json();
                if (res.ok && data.ok) {
                    this.setStatus(data.message || 'Wajah berhasil didaftarkan!', 'success');
                    this.busy = false;
                    setTimeout(() => location.reload(), 800);
                } else {
                    this.busy = false;
                    this.setStatus(data.message || 'Gagal menyimpan data wajah.', 'error');
                }
            } catch (err) {
                this.busy = false;
                this.setStatus('Kesalahan koneksi saat menyimpan vektor wajah.', 'error');
            }
        }
    };
};
</script>
@endsection
