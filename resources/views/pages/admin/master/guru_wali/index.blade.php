@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="window.__masterGuruWaliPage()">

    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Manajemen Guru Wali (Permendikdasmen 11/2025)
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Penugasan hibrida (Tahunan/Semester), pendampingan berkelanjutan lintas kelas, SK 2 JTM, Sinkron BDC, &amp; Impor Dapodik 2-Tahap.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('admin.master.guru_wali.inherit') }}" method="POST" onsubmit="return confirm('Wariskan otomatis Guru Wali dari periode sebelumnya untuk siswa aktif yang belum memiliki Guru Wali?')">
                @csrf
                <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-3.5 text-xs font-bold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                    <span>Wariskan Berkelanjutan</span>
                </button>
            </form>
            <form action="{{ route('admin.master.guru_wali.sync_bdc') }}" method="POST" x-data="{ syncing: false }" @submit="if (syncing) { $event.preventDefault(); return; } syncing = true;">
                @csrf
                <button type="submit" :disabled="syncing" :class="syncing ? 'opacity-60 cursor-wait' : ''"
                    class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand-600 px-4 text-xs font-bold text-white hover:bg-brand-700 shadow-theme-xs transition cursor-pointer">
                    <svg class="size-4" :class="syncing ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span x-text="syncing ? 'Menarik dari Data Center...' : 'Tarik Guru Wali BDC'"></span>
                </button>
            </form>
            <a href="{{ route('admin.master.guru_wali.export.excel') }}"
               class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-success-200 bg-success-50 px-3.5 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-300 transition">
                <span>Ekspor Excel</span>
            </a>
            <a href="{{ route('admin.master.guru_wali.export.pdf') }}" target="_blank"
               class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800 transition">
                <span>Cetak PDF</span>
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="flex items-center justify-between rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300" role="alert">
            <span class="font-medium">{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-error-600 hover:text-error-800 dark:text-error-400 cursor-pointer"><x-svg.x class="size-5" /></button>
        </div>
    @endif

    @if(session('success'))
        <div class="flex items-center justify-between rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300" role="alert">
            <div class="flex items-center gap-3">
                <span class="flex size-8 items-center justify-center rounded-lg bg-success-500 text-white shrink-0">
                    <x-svg.check class="size-4" />
                </span>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-success-600 hover:text-success-800 dark:text-success-400 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
    @endif

    <!-- Ringkasan KPI -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Guru Pembina Eligible</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ count($gtk_list) }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Guru Mapel &amp; Guru BK (Non-Kepsek)</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-success-600 dark:text-success-400">Siswa Sudah Punya Wali</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $assignedStudentsCount }} <span class="text-sm font-normal text-gray-400">/ {{ $activeStudentsCount }}</span></p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">T.A. {{ $active_year?->year ?? '-' }} ({{ $active_year?->semester ?? '-' }})</p>
        </div>
        <div class="rounded-2xl border {{ $unassignedStudentsCount > 0 ? 'border-warning-200 bg-warning-50/40 dark:border-warning-500/30 dark:bg-warning-500/10' : 'border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]' }} p-4 shadow-theme-xs">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-warning-700 dark:text-warning-300">Belum Punya Guru Wali</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $unassignedStudentsCount }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Siswa aktif perlu penugasan</p>
        </div>
        <div class="rounded-2xl border border-brand-200 bg-brand-50/40 p-4 shadow-theme-xs dark:border-brand-500/30 dark:bg-brand-500/10">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-700 dark:text-brand-300">Kebijakan Aktif</p>
            <p class="mt-1 text-lg font-bold text-brand-800 dark:text-white uppercase">Mode {{ $policy['assignment_mode'] ?? 'tahunan' }}</p>
            <p class="mt-0.5 text-[11px] text-brand-700/80 dark:text-brand-300">Ekuivalensi {{ $policy['default_jtm'] ?? 2 }} JTM / Guru Wali</p>
        </div>
    </div>

    <!-- Panel Pengaturan Hibrida, SK, & Impor Dapodik 2-Tahap -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- 1. Kebijakan Mode Hibrida & Early Warning -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-3">Kebijakan Periode &amp; Beban Kerja</h3>
            <form action="{{ route('admin.master.guru_wali.policy') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-gray-600 dark:text-gray-300 mb-1">Mode Penugasan Hibrida</label>
                    <select name="assignment_mode" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="tahunan" {{ ($policy['assignment_mode'] ?? 'tahunan') === 'tahunan' ? 'selected' : '' }}>Mode Tahunan (Ganjil + Genap Tetap)</option>
                        <option value="semester" {{ ($policy['assignment_mode'] ?? 'tahunan') === 'semester' ? 'selected' : '' }}>Mode Semester (Per Semester Terpisah)</option>
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block font-semibold text-gray-600 dark:text-gray-300 mb-1">JTM</label>
                        <input type="number" name="default_jtm" min="1" max="6" value="{{ $policy['default_jtm'] ?? 2 }}" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-600 dark:text-gray-300 mb-1">Alpa &ge;</label>
                        <input type="number" name="ew_alpha_threshold" min="1" max="30" value="{{ $policy['ew_alpha_threshold'] ?? 3 }}" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block font-semibold text-gray-600 dark:text-gray-300 mb-1">Telat &ge;</label>
                        <input type="number" name="ew_terlambat_threshold" min="1" max="30" value="{{ $policy['ew_terlambat_threshold'] ?? 5 }}" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>
                <button type="submit" class="w-full h-9 rounded-xl bg-brand-600 text-xs font-bold text-white hover:bg-brand-700 transition cursor-pointer">
                    Simpan Kebijakan
                </button>
            </form>
        </div>

        <!-- 2. SK Penetapan Guru Wali -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-3">SK Penetapan Guru Wali (2 JTM)</h3>
            <form action="{{ route('admin.master.guru_wali.sk.store') }}" method="POST" enctype="multipart/form-data" class="space-y-2.5 text-xs">
                @csrf
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="nomor_sk" required placeholder="Nomor SK..." class="h-9 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <input type="date" name="tanggal_sk" required value="{{ date('Y-m-d') }}" class="h-9 rounded-xl border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <input type="text" name="judul" required placeholder="Judul SK Penugasan Guru Wali..." class="h-9 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <div class="grid grid-cols-2 gap-2">
                    <select name="periode_type" class="h-9 rounded-xl border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="tahunan">Tahunan</option>
                        <option value="semester">Semester</option>
                    </select>
                    <input type="number" name="ekuivalensi_jtm" value="2" min="1" max="6" class="h-9 rounded-xl border border-gray-300 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white" title="Ekuivalensi JTM">
                </div>
                <input type="file" name="file_sk" accept=".pdf,.jpg,.jpeg,.png" class="block w-full text-[11px] text-gray-500 file:me-2 file:rounded-lg file:border-0 file:bg-gray-100 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold dark:file:bg-gray-800 dark:file:text-gray-200">
                <button type="submit" class="w-full h-9 rounded-xl border border-brand-500 text-xs font-bold text-brand-600 hover:bg-brand-50 dark:text-brand-300 dark:hover:bg-brand-500/15 transition cursor-pointer">
                    Simpan SK Penetapan
                </button>
            </form>
        </div>

        <!-- 3. Impor Excel Absensi Dapodik (2-Tahap Preview -> Confirm) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-1">Impor Excel Absensi Dapodik</h3>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 mb-3">Membaca sheet <em>Jenis Rombel: 18 (Guru Wali)</em> dengan tahap Pratinjau aman sebelum menyimpan.</p>
            <form action="{{ route('admin.master.guru_wali.import_dapodik.preview') }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
                @csrf
                <input type="file" name="absensi_file" accept=".xls,.xlsx" required class="block w-full rounded-xl border border-dashed border-gray-300 p-2 text-[11px] text-gray-600 dark:border-gray-700 dark:text-gray-300">
                <button type="submit" class="w-full h-9 rounded-xl bg-gray-800 text-xs font-bold text-white hover:bg-gray-900 dark:bg-white/10 dark:hover:bg-white/20 transition cursor-pointer">
                    1. Cek &amp; Pratinjau File Dapodik
                </button>
            </form>
            @if($skList->isNotEmpty())
                <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <div class="text-[11px] font-semibold text-gray-500 dark:text-gray-400">SK Terbaru:</div>
                    <div class="text-xs font-bold text-gray-800 dark:text-white truncate">{{ $skList->first()->nomor_sk }} ({{ format_tanggal_indo($skList->first()->tanggal_sk) }})</div>
                </div>
            @endif
        </div>
    </div>

    <!-- Hasil Pratinjau Impor Dapodik (Jika ada di Session) -->
    @if(!empty($dapodikPreview))
        <div class="rounded-2xl border-2 border-brand-400 bg-brand-50/40 p-5 shadow-theme-sm dark:border-brand-500/40 dark:bg-brand-500/10 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-base font-bold text-brand-900 dark:text-white">Pratinjau Impor Guru Wali Dapodik (Belum Disimpan ke Database)</h3>
                    <p class="text-xs text-gray-600 dark:text-gray-300">
                        Kelompok cocok: <strong>{{ $dapodikPreview['matched_groups'] }}/{{ $dapodikPreview['total_groups'] }}</strong> &bull;
                        Baru: <strong>{{ count($dapodikPreview['new_assignments']) }}</strong> &bull;
                        Berpindah Guru: <strong>{{ count($dapodikPreview['reassignments']) }}</strong> &bull;
                        Tetap: <strong>{{ count($dapodikPreview['unchanged']) }}</strong> &bull;
                        Tak tercantum di file (tetap aman): <strong>{{ count($dapodikPreview['existing_unlisted']) }}</strong>
                    </p>
                </div>
            </div>

            @if(!empty($dapodikPreview['unmatched_teachers']))
                <div class="rounded-xl border border-warning-200 bg-warning-50 p-3 text-xs text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300">
                    <strong>Guru belum cocok:</strong> {{ implode(', ', $dapodikPreview['unmatched_teachers']) }}
                </div>
            @endif

            <form action="{{ route('admin.master.guru_wali.import_dapodik.confirm') }}" method="POST" class="flex flex-wrap items-center justify-between gap-3 border-t border-brand-200 pt-3 dark:border-brand-500/30">
                @csrf
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <select name="periode_type" class="h-9 rounded-xl border border-gray-300 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="tahunan" {{ ($policy['assignment_mode'] ?? 'tahunan') === 'tahunan' ? 'selected' : '' }}>Terapkan Mode Tahunan</option>
                        <option value="semester" {{ ($policy['assignment_mode'] ?? 'tahunan') === 'semester' ? 'selected' : '' }}>Terapkan Mode Semester</option>
                    </select>
                    <label class="inline-flex items-center gap-1.5 text-gray-700 dark:text-gray-200 cursor-pointer">
                        <input type="checkbox" name="detach_unlisted" value="1" class="rounded border-gray-300 text-error-600">
                        <span>Lepas penugasan siswa yang tak tercantum di file ({{ count($dapodikPreview['existing_unlisted']) }})</span>
                    </label>
                </div>
                <button type="submit" class="h-10 rounded-xl bg-success-600 px-5 text-xs font-bold text-white hover:bg-success-700 transition cursor-pointer">
                    2. Konfirmasi &amp; Simpan Penugasan
                </button>
            </form>
        </div>
    @endif

    <!-- Data Table Container -->
    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-col gap-4 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <div>
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Daftar Guru Pembimbing Wali</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Total {{ count($gtk_list) }} Tenaga Pendidik (Guru &amp; Guru BK).</p>
            </div>
            <form action="{{ route('admin.master.guru_wali.index') }}" method="GET" class="relative">
                <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari nama / NIP guru..."
                    class="h-9 w-48 sm:w-64 rounded-lg border border-gray-300 bg-transparent ps-8 pe-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white">
                <span class="absolute inset-y-0 start-2.5 flex items-center text-gray-400">
                    <x-svg.search class="size-3.5" />
                </span>
            </form>
        </div>

        <div class="max-w-full overflow-x-auto">
            <table class="w-full text-start border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-start text-xs font-semibold text-gray-500 uppercase tracking-wider dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="px-5 py-3.5 text-start w-16">No</th>
                        <th class="px-5 py-3.5 text-start">Guru Pembina</th>
                        <th class="px-5 py-3.5 text-start">NIP / NUPTK</th>
                        <th class="px-5 py-3.5 text-start">Jabatan / Tugas</th>
                        <th class="px-5 py-3.5 text-center">Anak Wali ({{ $policy['default_jtm'] ?? 2 }} JTM)</th>
                        <th class="px-5 py-3.5 text-end">Aksi Penugasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm dark:divide-gray-800">
                    @forelse($gtk_list as $index => $row)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-5 py-4 text-gray-500 dark:text-gray-400 font-medium">{{ $index + 1 }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="size-9 rounded-full bg-brand-50 border border-brand-200 dark:bg-brand-500/10 dark:border-brand-500/20 text-brand-600 dark:text-brand-400 flex items-center justify-center font-bold text-xs shrink-0 overflow-hidden">
                                        @if($row->foto && file_exists(public_path('uploads/gtk/' . $row->foto)))
                                            <img src="{{ asset('uploads/gtk/' . $row->foto) }}" alt="{{ $row->nama }}" class="size-full object-cover">
                                        @else
                                            {{ strtoupper(substr($row->nama, 0, 2)) }}
                                        @endif
                                    </div>
                                    <div>
                                        <div class="font-bold text-gray-800 dark:text-white/90">{{ $row->nama }}</div>
                                        <div class="text-[11px] text-gray-400">{{ $row->jenis_ptk ?? 'Guru' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-gray-600 dark:text-gray-400">{{ $row->nip ?: ($row->nuptk ?: '-') }}</td>
                            <td class="px-5 py-4 text-gray-700 dark:text-gray-300">{{ $row->jabatan_tampil ?? 'Guru Mata Pelajaran' }}</td>
                            <td class="px-5 py-4 text-center">
                                @if($row->anak_wali_count > 0)
                                    <button type="button"
                                        data-id="{{ $row->id }}"
                                        data-nama="{{ $row->nama }}"
                                        data-nip="{{ $row->nip ?: ($row->nuptk ?: '-') }}"
                                        @click="openView($el.dataset.id, $el.dataset.nama, $el.dataset.nip)"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-600 border border-brand-200 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 dark:border-brand-500/20 transition cursor-pointer">
                                        {{ $row->anak_wali_count }} Siswa
                                    </button>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400">0 Siswa</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-end">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button"
                                        data-id="{{ $row->id }}"
                                        data-nama="{{ $row->nama }}"
                                        data-nip="{{ $row->nip ?: ($row->nuptk ?: '-') }}"
                                        @click="openView($el.dataset.id, $el.dataset.nama, $el.dataset.nip)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 transition cursor-pointer">
                                        <span>Lihat Siswa</span>
                                    </button>
                                    <button type="button"
                                        data-id="{{ $row->id }}"
                                        data-nama="{{ $row->nama }}"
                                        @click="openAssign($el.dataset.id, $el.dataset.nama)"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-brand-500 hover:bg-brand-600 text-white transition cursor-pointer">
                                        <span>Atur Anak Wali</span>
                                    </button>
                                    <a href="{{ route('admin.master.guru_wali.input', $row->id) }}"
                                       class="inline-flex items-center px-2.5 py-1.5 rounded-xl text-xs font-semibold border border-brand-200 text-brand-700 hover:bg-brand-50 dark:border-brand-500/30 dark:text-brand-300 transition">
                                        Detail
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12">
                                <x-common.empty-state title="Tidak Ada Data Guru" description="Tidak ditemukan data GTK Guru / Guru BK di sistem." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Log Jejak Penugasan Terbaru -->
    @if($recentHistory->isNotEmpty())
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Riwayat Penugasan Guru Wali Terbaru (Audit Trail)</h3>
                <span class="text-xs text-gray-400">15 aktivitas terakhir</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs">
                    <thead>
                        <tr class="bg-gray-50/70 dark:bg-gray-900/50 text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-800">
                            <th class="px-4 py-2.5 text-start">Siswa</th>
                            <th class="px-4 py-2.5 text-start">Guru Wali</th>
                            <th class="px-4 py-2.5 text-start">Periode &amp; Mode</th>
                            <th class="px-4 py-2.5 text-start">Status</th>
                            <th class="px-4 py-2.5 text-start">Sumber / Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($recentHistory as $h)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-gray-800 dark:text-white">{{ $h->nama_siswa ?? $h->student_key }}</td>
                                <td class="px-4 py-2.5 text-gray-700 dark:text-gray-300">{{ $h->nama_guru ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-gray-500 dark:text-gray-400">{{ $h->tahun_pelajaran }} ({{ ucfirst($h->periode_type) }})</td>
                                <td class="px-4 py-2.5">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $h->status === 'aktif' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                        {{ $h->status }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-gray-500 dark:text-gray-400">{{ $h->sumber }} {{ $h->alasan_perubahan ? '— ' . $h->alasan_perubahan : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @include('pages.admin.master.guru_wali.partials._modal-view')
    @include('pages.admin.master.guru_wali.partials._modal-assign')
</div>

<script>
window.__masterGuruWaliPage = function () {
    const jsonBase = @js(url('admin/master/guru_wali/json'));
    const saveBase = @js(url('admin/master/guru_wali/save'));
    return {
        viewModal: false,
        viewLoading: false,
        viewSearch: '',
        assignedStudents: [],
        guruNip: '-',
        assignModal: false,
        loading: false,
        guruId: null,
        guruNama: '',
        saveAction: '#',
        students: [],
        selectedIds: [],
        searchText: '',
        onlyUnassigned: false,
        async openView(id, nama, nip) {
            this.guruId = Number(id);
            this.guruNama = nama || '';
            this.guruNip = nip || '-';
            this.viewSearch = '';
            this.assignedStudents = [];
            this.viewModal = true;
            this.viewLoading = true;
            try {
                const res = await fetch(jsonBase + '/' + id, { headers: { 'Accept': 'application/json' } });
                const d = await res.json();
                if (d.guru && d.guru.nip) this.guruNip = d.guru.nip;
                this.assignedStudents = d.assigned_students || (d.students || []).filter((s) => Number(s.guru_wali_id) === Number(id));
            } catch (_) {
                this.assignedStudents = [];
            }
            this.viewLoading = false;
        },
        filteredAssigned() {
            const q = this.viewSearch.trim().toLowerCase();
            if (!q) return this.assignedStudents;
            return this.assignedStudents.filter((st) => {
                return (st.nama || '').toLowerCase().includes(q)
                    || (st.nisn || '').toLowerCase().includes(q)
                    || (st.nipd || '').toLowerCase().includes(q)
                    || (st.kelas || '').toLowerCase().includes(q);
            });
        },
        async openAssign(id, nama) {
            this.guruId = Number(id);
            this.guruNama = nama;
            this.saveAction = saveBase + '/' + id;
            this.searchText = '';
            this.onlyUnassigned = false;
            this.assignModal = true;
            this.loading = true;
            try {
                const res = await fetch(jsonBase + '/' + id, { headers: { 'Accept': 'application/json' } });
                const d = await res.json();
                this.students = d.students || [];
                this.selectedIds = (d.selected_ids || []).map(Number);
            } catch (_) {
                this.students = [];
                this.selectedIds = [];
            }
            this.loading = false;
        },
        isSelected(id) { return this.selectedIds.includes(Number(id)); },
        toggleId(id) {
            const num = Number(id);
            if (this.isSelected(num)) this.selectedIds = this.selectedIds.filter(x => x !== num);
            else this.selectedIds.push(num);
        },
        filteredStudents() {
            const q = this.searchText.trim().toLowerCase();
            return this.students.filter((st) => {
                if (this.onlyUnassigned && st.guru_wali_id && st.guru_wali_id !== this.guruId && !this.isSelected(st.id)) return false;
                if (!q) return true;
                return (st.nama || '').toLowerCase().includes(q)
                    || (st.nisn || '').toLowerCase().includes(q)
                    || (st.kelas || '').toLowerCase().includes(q);
            });
        }
    };
};
</script>
@endsection
