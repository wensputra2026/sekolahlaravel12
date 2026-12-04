@extends('layouts.app')

@section('content')
@php
    $taLabel = $activeYear->year ?? $activeYear->name ?? (date('Y') . '/' . (date('Y') + 1));
    $queryParams = array_filter([
        'id_kelas' => $filters['id_kelas'] ?? '',
        'cek' => $filters['cek'] ?? '',
        'status' => $filters['status'] ?? '',
        'keyword' => $filters['keyword'] ?? '',
    ], fn ($v) => $v !== '' && $v !== null);
@endphp

<div class="space-y-6"
     x-data="{
        openSettings: false,
        bulkSklModal: false,
        uploadSklModal: false,
        uploadSklAction: '',
        uploadSklNama: '',
        uploadSklNisn: '',
        uploadSklKelas: '',
        uploadSklHasFile: false,
        editModal: false,
        editAction: '',
        editNama: '',
        editNisn: '',
        editKelas: '',
        editStatus: 'LULUS',
        editCatatan: '',
        openEdit(row) {
            this.editAction = '{{ $baseUrl }}/status/' + row.id;
            this.editNama = row.nama;
            this.editNisn = row.nisn || '-';
            this.editKelas = row.kelas || 'Kelas XII';
            this.editStatus = row.status || 'LULUS';
            this.editCatatan = row.catatan || '';
            this.editModal = true;
        },
        openUploadSkl(row) {
            this.uploadSklAction = '{{ $baseUrl }}/skl/upload/' + row.id;
            this.uploadSklNama = row.nama;
            this.uploadSklNisn = row.nisn || '-';
            this.uploadSklKelas = row.kelas || 'Kelas XII';
            this.uploadSklHasFile = Boolean(row.has_skl);
            this.uploadSklModal = true;
        }
     }"
     @keydown.escape.window="editModal = false; uploadSklModal = false; bulkSklModal = false">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                    Kelulusan Kelas XII &amp; Laporan Cek
                </h2>
                <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                    Khusus Kelas XII &bull; TP {{ $taLabel }}
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $settings['siswa_kelulusan_enabled'] ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                    <span class="size-1.5 rounded-full {{ $settings['siswa_kelulusan_enabled'] ? 'bg-success-500' : 'bg-gray-400' }}"></span>
                    {{ $settings['siswa_kelulusan_enabled'] ? 'Pengumuman Dibuka' : 'Pengumuman Ditutup' }}
                </span>
            </div>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Kelola pengumuman kelulusan, penetapan status, dan pantau laporan siswa Kelas XII yang sudah maupun belum mengecek kelulusan secara real-time (terintegrasi Admin &amp; Tata Usaha).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="bulkSklModal = true"
                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-success-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-success-700 transition cursor-pointer">
                <x-svg.upload class="size-4" />
                <span>Upload SKL PDF (e-Rapor)</span>
            </button>
            <button type="button" @click="openSettings = !openSettings"
                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition cursor-pointer"
                :class="openSettings
                    ? 'border-brand-500 bg-brand-50 text-brand-700 dark:border-brand-400 dark:bg-brand-500/15 dark:text-brand-300'
                    : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200'">
                <x-svg.gear class="size-4" />
                <span>Pengaturan Pengumuman</span>
            </button>
            <a href="{{ $baseUrl . '/export/excel' . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '') }}"
                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 transition">
                <x-svg.download class="size-4" />
                <span>Export Excel</span>
            </a>
            <a href="{{ $baseUrl . '/export/pdf' . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '') }}" target="_blank"
                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-brand-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition">
                <x-svg.printer class="size-4" />
                <span>Cetak Laporan PDF</span>
            </a>
        </div>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="flex items-center justify-between rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            <span class="font-medium">{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-success-600 hover:text-success-800 cursor-pointer"><x-svg.x class="size-4" /></button>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center justify-between rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <span class="font-medium">{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-error-600 hover:text-error-800 cursor-pointer"><x-svg.x class="size-4" /></button>
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-xs text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <p class="font-bold mb-1">Gagal memproses permintaan:</p>
            <ul class="list-disc ps-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @if(session('skl_unmatched') && is_array(session('skl_unmatched')) && count(session('skl_unmatched')) > 0)
        <div class="rounded-xl border border-warning-200 bg-warning-50/80 p-4 text-xs text-warning-900 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-200">
            <p class="font-bold">File SKL PDF berikut belum cocok otomatis (silakan unggah satuan pada baris siswa):</p>
            <p class="mt-1 font-mono text-[11px] break-all">{{ implode(', ', session('skl_unmatched')) }}</p>
        </div>
    @endif

    {{-- Collapsible Pengaturan Pengumuman Kelulusan --}}
    <div x-show="openSettings" x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="rounded-2xl border border-brand-200 bg-white p-5 shadow-theme-xs dark:border-brand-500/30 dark:bg-gray-900">
        <div class="mb-4 flex items-center justify-between border-b border-gray-100 pb-3 dark:border-gray-800">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Pengaturan Pengumuman &amp; Dokumen Kelulusan Kelas XII</h3>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Perubahan di sini langsung tersinkron antara Admin, Tata Usaha, dan Portal Siswa Kelas XII (Siswa Kelas X &amp; XI tetap terfilter tidak dapat mengakses).
                </p>
            </div>
            <button type="button" @click="openSettings = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>

        <form action="{{ $baseUrl }}/settings" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                <label class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/60 cursor-pointer">
                    <div>
                        <span class="block text-xs font-bold text-gray-800 dark:text-white">Menu Info Kelulusan</span>
                        <span class="block text-[11px] text-gray-500 dark:text-gray-400">Tampilkan pengumuman di portal Kelas XII</span>
                    </div>
                    <input type="checkbox" name="siswa_kelulusan_enabled" value="1" {{ $settings['siswa_kelulusan_enabled'] ? 'checked' : '' }}
                        class="size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                </label>

                <label class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/60 cursor-pointer">
                    <div>
                        <span class="block text-xs font-bold text-gray-800 dark:text-white">Menu SKL Digital</span>
                        <span class="block text-[11px] text-gray-500 dark:text-gray-400">Izinkan siswa Kelas XII cetak SKL</span>
                    </div>
                    <input type="checkbox" name="siswa_skl_enabled" value="1" {{ $settings['siswa_skl_enabled'] ? 'checked' : '' }}
                        class="size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                </label>

                <label class="flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50/70 p-3.5 dark:border-gray-700 dark:bg-gray-800/60 cursor-pointer">
                    <div>
                        <span class="block text-xs font-bold text-gray-800 dark:text-white">Menu E-Ijazah Digital</span>
                        <span class="block text-[11px] text-gray-500 dark:text-gray-400">Izinkan siswa Kelas XII akses E-Ijazah</span>
                    </div>
                    <input type="checkbox" name="siswa_e_ijazah_enabled" value="1" {{ $settings['siswa_e_ijazah_enabled'] ? 'checked' : '' }}
                        class="size-5 rounded border-gray-300 text-brand-500 focus:ring-brand-500" />
                </label>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Jadwal Buka Pengumuman / Countdown <span class="font-normal text-gray-400">(opsional)</span>
                    </label>
                    <input type="datetime-local" name="siswa_kelulusan_open_at" value="{{ $settings['siswa_kelulusan_open_at'] }}"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    <p class="mt-1 text-[11px] text-gray-400">Kosongkan agar amplop bisa langsung dibuka kapan saja setelah diaktifkan.</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Nomor SK Kelulusan</label>
                    <input type="text" name="siswa_kelulusan_sk" value="{{ $settings['siswa_kelulusan_sk'] }}" placeholder="Contoh: 421.3/120/SMAN.BLT/V/2026"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Pesan / Arahan Kelulusan</label>
                <textarea name="siswa_kelulusan_pesan" rows="2"
                    class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">{{ $settings['siswa_kelulusan_pesan'] }}</textarea>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" @click="openSettings = false"
                    class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                    Tutup
                </button>
                <button type="submit"
                    class="rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>

    {{-- 4 Summary Cards (Klik cepat untuk filter Sudah Cek / Belum Cek) --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <a href="{{ $baseUrl }}"
            class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-brand-400 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Total Siswa Kelas XII</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $stats['total'] }}</span>
                <span class="text-xs font-semibold text-brand-600 dark:text-brand-400">{{ $kelasXiiList->count() }} Rombel</span>
            </div>
            <p class="mt-1 text-[11px] text-gray-400">Hanya menampilkan Kelas XII</p>
        </a>

        <a href="{{ $baseUrl }}?cek=sudah"
            class="rounded-2xl border p-4 shadow-theme-xs transition {{ ($filters['cek'] ?? '') === 'sudah' ? 'border-success-500 bg-success-50/40 dark:bg-success-500/10' : 'border-gray-200 bg-white hover:border-success-400 dark:border-gray-800 dark:bg-white/[0.03]' }}">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-success-600 dark:text-success-400">Sudah Cek Kelulusan</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-success-600 dark:text-success-400">{{ $stats['sudah_cek'] }}</span>
                <span class="text-xs font-bold text-success-700 dark:text-success-300">{{ $stats['persen_cek'] }}%</span>
            </div>
            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                <div class="h-full rounded-full bg-success-500" style="width: {{ min(100, $stats['persen_cek']) }}%"></div>
            </div>
        </a>

        <a href="{{ $baseUrl }}?cek=belum"
            class="rounded-2xl border p-4 shadow-theme-xs transition {{ ($filters['cek'] ?? '') === 'belum' ? 'border-error-500 bg-error-50/40 dark:bg-error-500/10' : 'border-gray-200 bg-white hover:border-error-400 dark:border-gray-800 dark:bg-white/[0.03]' }}">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-error-600 dark:text-error-400">Belum Cek Kelulusan</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-error-600 dark:text-error-400">{{ $stats['belum_cek'] }}</span>
                <span class="text-xs font-bold text-error-600 dark:text-error-400">
                    {{ $stats['total'] > 0 ? round(($stats['belum_cek'] / $stats['total']) * 100, 1) : 0 }}%
                </span>
            </div>
            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Klik untuk lihat daftar belum cek</p>
        </a>

        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Penetapan &amp; SKL PDF</div>
            <div class="mt-2 flex items-baseline justify-between">
                <span class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $stats['lulus'] }}</span>
                <span class="text-xs font-semibold text-success-600 dark:text-success-400">LULUS</span>
            </div>
            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                SKL PDF e-Rapor: <strong class="text-brand-600 dark:text-brand-400">{{ $stats['skl_uploaded'] ?? 0 }}/{{ $stats['total'] }}</strong> &bull; Tunda: <strong>{{ $stats['ditunda'] }}</strong>
            </p>
        </div>
    </div>

    {{-- Rekap Singkat Per Rombel Kelas XII --}}
    @if($rekapPerKelas->isNotEmpty())
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    Progress Cek Kelulusan per Rombel Kelas XII
                </h3>
                <a href="{{ $baseUrl }}?cek=belum" class="text-xs font-semibold text-error-600 hover:underline dark:text-error-400">
                    Lihat Semua yang Belum Cek ({{ $stats['belum_cek'] }}) &rarr;
                </a>
            </div>
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($rekapPerKelas as $rk)
                    <a href="{{ $baseUrl }}?id_kelas={{ $rk->id_kelas }}"
                       class="rounded-xl border p-3 transition {{ (string)($filters['id_kelas'] ?? '') === (string)$rk->id_kelas ? 'border-brand-500 bg-brand-50/50 dark:bg-brand-500/10' : 'border-gray-100 bg-gray-50/60 hover:border-brand-300 dark:border-gray-800 dark:bg-gray-900/60' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-gray-800 dark:text-white">{{ $rk->kelas }}</span>
                            <span class="text-[11px] font-bold {{ $rk->belum_cek === 0 ? 'text-success-600 dark:text-success-400' : 'text-brand-600 dark:text-brand-400' }}">
                                {{ $rk->sudah_cek }}/{{ $rk->total }} cek
                            </span>
                        </div>
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                            <div class="h-full rounded-full {{ $rk->belum_cek === 0 ? 'bg-success-500' : 'bg-brand-500' }}" style="width: {{ min(100, $rk->persen_cek) }}%"></div>
                        </div>
                        <div class="mt-1.5 flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
                            <span>Sudah: <strong class="text-success-600 dark:text-success-400">{{ $rk->sudah_cek }}</strong></span>
                            <span>Belum: <strong class="text-error-600 dark:text-error-400">{{ $rk->belum_cek }}</strong></span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Main Table Card: Daftar Siswa Kelas XII + Status Cek --}}
    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-col gap-3 border-b border-gray-100 px-4 py-4 dark:border-gray-800 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <form action="{{ $baseUrl }}" method="GET" class="flex flex-wrap items-center gap-2.5">
                    <select name="per_page" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="10" {{ ($filters['per_page'] ?? '10') == '10' ? 'selected' : '' }}>10 / hal</option>
                        <option value="25" {{ ($filters['per_page'] ?? '') == '25' ? 'selected' : '' }}>25 / hal</option>
                        <option value="50" {{ ($filters['per_page'] ?? '') == '50' ? 'selected' : '' }}>50 / hal</option>
                        <option value="all" {{ ($filters['per_page'] ?? '') === 'all' ? 'selected' : '' }}>Semua</option>
                    </select>

                    <select name="id_kelas" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="">Semua Rombel XII</option>
                        @foreach($kelasXiiList as $k)
                            <option value="{{ $k->id }}" {{ (string)($filters['id_kelas'] ?? '') === (string)$k->id ? 'selected' : '' }}>{{ $k->nama }}</option>
                        @endforeach
                    </select>

                    <select name="cek" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="">Semua Status Cek</option>
                        <option value="sudah" {{ ($filters['cek'] ?? '') === 'sudah' ? 'selected' : '' }}>Sudah Cek Kelulusan</option>
                        <option value="belum" {{ ($filters['cek'] ?? '') === 'belum' ? 'selected' : '' }}>Belum Cek Kelulusan</option>
                    </select>

                    <select name="status" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                        <option value="">Semua Status Kelulusan</option>
                        <option value="LULUS" {{ ($filters['status'] ?? '') === 'LULUS' ? 'selected' : '' }}>LULUS</option>
                        <option value="DITUNDA" {{ ($filters['status'] ?? '') === 'DITUNDA' ? 'selected' : '' }}>DITUNDA</option>
                        <option value="TIDAK LULUS" {{ ($filters['status'] ?? '') === 'TIDAK LULUS' ? 'selected' : '' }}>TIDAK LULUS</option>
                    </select>

                    <div class="relative">
                        <input type="text" name="keyword" value="{{ $filters['keyword'] ?? '' }}" placeholder="Cari nama / NISN / NIPD..."
                            class="h-9 w-48 sm:w-56 rounded-lg border border-gray-300 bg-transparent ps-8 pe-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white" />
                        <span class="pointer-events-none absolute inset-y-0 start-2.5 flex items-center text-gray-400">
                            <x-svg.search class="size-3.5" />
                        </span>
                    </div>

                    @if(!empty($queryParams))
                        <a href="{{ $baseUrl }}"
                            class="inline-flex h-9 items-center rounded-lg border border-gray-200 bg-gray-50 px-3 text-xs font-semibold text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                            Reset
                        </a>
                    @endif
                </form>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ $baseUrl }}/export/pdf?cek=belum{{ !empty($filters['id_kelas']) ? '&id_kelas=' . $filters['id_kelas'] : '' }}" target="_blank"
                        class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-error-200 bg-error-50/70 px-3 text-xs font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300 transition">
                        <x-svg.printer class="size-3.5" />
                        <span>Cetak Belum Cek</span>
                    </a>

                    <form action="{{ $baseUrl }}/bulk-status" method="POST"
                        onsubmit="return confirm('Tetapkan seluruh siswa Kelas XII pada filter ini berstatus LULUS?');" class="inline">
                        @csrf
                        <input type="hidden" name="status_kelulusan" value="LULUS" />
                        @if(!empty($filters['id_kelas']))
                            <input type="hidden" name="id_kelas" value="{{ $filters['id_kelas'] }}" />
                        @endif
                        <button type="submit"
                            class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-success-600 px-3.5 text-xs font-semibold text-white hover:bg-success-700 transition cursor-pointer">
                            <x-svg.check class="size-3.5" />
                            <span>Set Semua Lulus</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="max-w-full overflow-x-auto">
            <table class="w-full text-start border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/80 text-start text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-900/60 dark:text-gray-400">
                        <th class="px-4 py-3.5 w-14">No</th>
                        <th class="px-4 py-3.5">Nama Siswa (Kelas XII)</th>
                        <th class="px-4 py-3.5">NISN / NIPD</th>
                        <th class="px-4 py-3.5">Kelas</th>
                        <th class="px-4 py-3.5 text-center">Kelulusan</th>
                        <th class="px-4 py-3.5 text-center">File SKL PDF</th>
                        <th class="px-4 py-3.5 text-center">Status Cek</th>
                        <th class="px-4 py-3.5">Waktu Cek</th>
                        <th class="px-4 py-3.5 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm dark:divide-gray-800">
                    @forelse($students as $idx => $row)
                        @php
                            $st = strtoupper((string) ($row->status_kelulusan ?: 'LULUS'));
                            $sudah = ! empty($row->checked_at);
                            $kelasNama = $row->nama_kelas ?: ($row->rombel_saat_ini ?: 'Kelas XII');
                            $avatarUrl = person_avatar($row->foto ?? null, $row->jk ?? null, 'siswa');
                        @endphp
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-4 py-3.5 text-gray-500 dark:text-gray-400 font-medium">
                                {{ $students->firstItem() + $idx }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    <img src="{{ $avatarUrl }}" alt="{{ $row->nama }}"
                                        class="size-9 rounded-full border border-gray-200 object-cover shrink-0 dark:border-gray-700" loading="lazy" />
                                    <div class="min-w-0">
                                        <div class="font-bold text-gray-900 dark:text-white/90">{{ $row->nama }}</div>
                                        @if(!empty($row->catatan_kelulusan))
                                            <div class="text-[11px] text-gray-500 dark:text-gray-400 line-clamp-1">{{ $row->catatan_kelulusan }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-gray-600 dark:text-gray-300">
                                <div>{{ $row->nisn ?: '-' }}</div>
                                @if(!empty($row->nipd))
                                    <div class="text-[11px] text-gray-400">NIPD: {{ $row->nipd }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-brand-600 dark:text-brand-400 whitespace-nowrap">
                                {{ $kelasNama }}
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                @if($st === 'LULUS')
                                    <span class="inline-flex items-center rounded-full bg-success-50 px-2.5 py-1 text-xs font-bold text-success-700 dark:bg-success-500/15 dark:text-success-400">
                                        LULUS
                                    </span>
                                @elseif($st === 'DITUNDA')
                                    <span class="inline-flex items-center rounded-full bg-warning-50 px-2.5 py-1 text-xs font-bold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">
                                        DITUNDA
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-error-50 px-2.5 py-1 text-xs font-bold text-error-700 dark:bg-error-500/15 dark:text-error-400">
                                        TIDAK LULUS
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                @if(!empty($row->skl_file))
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ $baseUrl }}/skl/view/{{ $row->id }}" target="_blank"
                                            title="{{ $row->skl_original_name ?: 'Lihat SKL PDF' }}"
                                            class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-1 text-[11px] font-bold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300">
                                            <x-svg.file class="size-3.5" />
                                            <span>Lihat PDF</span>
                                        </a>
                                        <button type="button"
                                            @click="openUploadSkl(@js(['id' => $row->id, 'nama' => $row->nama, 'nisn' => $row->nisn, 'kelas' => $kelasNama, 'has_skl' => true]))"
                                            class="rounded-lg border border-gray-200 px-2 py-1 text-[11px] font-semibold text-gray-600 hover:border-brand-500 hover:text-brand-600 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                                            Ganti
                                        </button>
                                        <form action="{{ $baseUrl }}/skl/delete/{{ $row->id }}" method="POST"
                                            onsubmit="return confirm('Hapus file SKL PDF milik {{ $row->nama }}?');" class="inline">
                                            @csrf
                                            <button type="submit" title="Hapus SKL PDF"
                                                class="rounded-lg border border-error-200 px-1.5 py-1 text-[11px] font-semibold text-error-600 hover:bg-error-50 dark:border-error-500/30 dark:text-error-400 cursor-pointer">
                                                &times;
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <button type="button"
                                        @click="openUploadSkl(@js(['id' => $row->id, 'nama' => $row->nama, 'nisn' => $row->nisn, 'kelas' => $kelasNama, 'has_skl' => false]))"
                                        class="inline-flex items-center gap-1 rounded-lg border border-dashed border-gray-300 px-2.5 py-1 text-[11px] font-semibold text-gray-500 hover:border-brand-500 hover:text-brand-600 dark:border-gray-700 dark:text-gray-400 transition cursor-pointer">
                                        <x-svg.upload class="size-3.5" />
                                        <span>Upload PDF</span>
                                    </button>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                @if($sudah)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-2.5 py-1 text-xs font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-400">
                                        <span class="size-1.5 rounded-full bg-success-500"></span>
                                        Sudah Cek ({{ (int) ($row->check_count ?: 1) }}x)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-error-50 px-2.5 py-1 text-xs font-semibold text-error-700 dark:bg-error-500/15 dark:text-error-400">
                                        <span class="size-1.5 rounded-full bg-error-500"></span>
                                        Belum Cek
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                @if($sudah)
                                    <div class="font-medium text-gray-800 dark:text-gray-200">{{ format_tanggal_indo($row->checked_at, true) }}</div>
                                    @if(!empty($row->last_checked_at) && $row->last_checked_at !== $row->checked_at)
                                        <div class="text-[11px] text-gray-400">Terakhir: {{ format_tanggal_indo($row->last_checked_at, true) }}</div>
                                    @endif
                                @else
                                    <span class="text-gray-400">Belum membuka amplop</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-end whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button type="button"
                                        @click="openEdit(@js([
                                            'id' => $row->id,
                                            'nama' => $row->nama,
                                            'nisn' => $row->nisn,
                                            'kelas' => $kelasNama,
                                            'status' => $st,
                                            'catatan' => $row->catatan_kelulusan ?? '',
                                        ]))"
                                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 hover:border-brand-500 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 transition cursor-pointer">
                                        <x-svg.edit class="size-3.5" />
                                        <span>Status</span>
                                    </button>
                                    @if($sudah)
                                        <form action="{{ $baseUrl }}/reset-cek/{{ $row->id }}" method="POST"
                                            onsubmit="return confirm('Reset status cek kelulusan {{ $row->nama }} menjadi Belum Cek?');" class="inline">
                                            @csrf
                                            <button type="submit" title="Reset Log Cek"
                                                class="inline-flex items-center rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs font-semibold text-gray-500 hover:border-warning-500 hover:text-warning-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 transition cursor-pointer">
                                                Reset
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12">
                                <x-common.empty-state
                                    title="Tidak Ada Data Siswa Kelas XII"
                                    description="Tidak ada siswa Kelas XII yang cocok dengan filter yang dipilih."
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($students->hasPages())
            <div class="border-t border-gray-100 px-5 py-4 dark:border-gray-800">
                {{ $students->links() }}
            </div>
        @endif
    </div>

    {{-- Modal Edit Status Kelulusan Individual --}}
    <div x-show="editModal" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Ubah Status Kelulusan</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="editNama"></span>
                        &bull; <span x-text="editKelas"></span> &bull; NISN: <span class="font-mono" x-text="editNisn"></span>
                    </p>
                </div>
                <button type="button" @click="editModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>

            <form :action="editAction" method="POST" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Status Kelulusan</label>
                    <select name="status_kelulusan" x-model="editStatus" required
                        class="h-11 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm font-semibold text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="LULUS">LULUS</option>
                        <option value="DITUNDA">DITUNDA</option>
                        <option value="TIDAK LULUS">TIDAK LULUS</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Catatan Khusus <span class="font-normal text-gray-400">(opsional, tampil di amplop siswa)</span>
                    </label>
                    <textarea name="catatan" x-model="editCatatan" rows="3" placeholder="Contoh: Harap menghubungi Wali Kelas / Tata Usaha untuk melengkapi administrasi..."
                        class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false"
                        class="min-h-10 rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="min-h-10 rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                        Simpan Status
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Upload SKL PDF Individual --}}
    <div x-show="uploadSklModal" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="uploadSklModal = false"></div>
        <div class="relative z-10 w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="uploadSklHasFile ? 'Ganti File SKL PDF (e-Rapor)' : 'Upload File SKL PDF (e-Rapor)'"></h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        <span class="font-semibold text-gray-800 dark:text-gray-200" x-text="uploadSklNama"></span>
                        &bull; <span x-text="uploadSklKelas"></span> &bull; NISN: <span class="font-mono" x-text="uploadSklNisn"></span>
                    </p>
                </div>
                <button type="button" @click="uploadSklModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>

            <form :action="uploadSklAction" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Pilih File SKL PDF dari e-Rapor *</label>
                    <input type="file" name="skl_pdf" accept="application/pdf,.pdf" required
                        class="w-full rounded-xl border border-gray-200 bg-white p-2.5 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200" />
                    <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">Format PDF (.pdf), maksimal 10 MB. File ini langsung dapat dilihat &amp; diunduh oleh siswa yang bersangkutan di Portal Web maupun APK saat Menu SKL aktif.</p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="uploadSklModal = false"
                        class="min-h-10 rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="min-h-10 rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                        Simpan File SKL
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Upload Massal SKL PDF dari e-Rapor (Multi-PDF / ZIP Auto-Match) --}}
    <div x-show="bulkSklModal" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="bulkSklModal = false"></div>
        <div class="relative z-10 w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">Upload Massal SKL PDF dari e-Rapor</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Otomatis mencocokkan setiap file PDF ke data siswa Kelas XII berdasarkan NISN, NIPD, atau Nama Lengkap.</p>
                </div>
                <button type="button" @click="bulkSklModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>

            <form action="{{ $baseUrl }}/skl/bulk-upload" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                <div class="rounded-xl border border-brand-200 bg-brand-50/60 p-3.5 text-xs text-brand-900 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200 space-y-1">
                    <p class="font-bold">Cara Penamaan File e-Rapor (Auto-Match):</p>
                    <ul class="list-disc ps-4 space-y-0.5 text-[11px]">
                        <li>Bisa memilih <strong>banyak file PDF sekaligus</strong> atau <strong>1 file arsip .ZIP</strong> berisi PDF SKL dari e-Rapor.</li>
                        <li>Contoh nama file yang otomatis dikenali: <code>SKL_0081234567_Budi_Santoso.pdf</code>, <code>0081234567.pdf</code>, atau <code>Budi Santoso.pdf</code>.</li>
                        <li>Sistem mencocokkan urutan: <strong>NISN &rarr; NIPD &rarr; Nama Siswa</strong>.</li>
                    </ul>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">Pilih File PDF (Bisa Banyak) atau Arsip ZIP *</label>
                    <input type="file" name="skl_files[]" accept="application/pdf,.pdf,application/zip,.zip" multiple required
                        class="w-full rounded-xl border border-gray-200 bg-white p-2.5 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200" />
                    <p class="mt-1 text-[11px] text-gray-400">Maksimal 50 MB per berkas. Jika ada yang belum cocok otomatis, Anda tetap dapat mengunggahnya satuan pada baris siswa.</p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="bulkSklModal = false"
                        class="min-h-10 rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="min-h-10 rounded-xl bg-success-600 px-5 py-2 text-xs font-semibold text-white hover:bg-success-700 transition cursor-pointer">
                        Proses &amp; Cocokkan SKL PDF
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
