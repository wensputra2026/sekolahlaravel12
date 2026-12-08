@extends('layouts.app')

@section('content')
@php
    $exportParams = array_filter([
        'bulan' => $period['bulan'],
        'tahun' => $period['bulan'] ? $period['tahun'] : null,
        'keyword' => $keyword,
    ], fn ($v) => $v !== null && $v !== '');
    $baseYear = (int) now()->format('Y');
    $yearOptions = range($baseYear + 1, max(2020, $baseYear - 5));
@endphp

<div class="space-y-6" x-data="{
    editModal: false,
    editId: null,
    editName: '',
    editDate: '',
    editDapodik: '',
    openEdit(id, name, lockedDate, dapodikDate) {
        this.editId = id;
        this.editName = name;
        this.editDate = lockedDate || dapodikDate || '';
        this.editDapodik = dapodikDate || '-';
        this.editModal = true;
    }
}" @keydown.escape.window="editModal = false">

    <!-- Header -->
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Rekap Masa Kerja GTK di Sekolah
            </h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Menggunakan <strong>Tanggal Awal di Sekolah (Terkunci)</strong> agar tidak pernah tertimpa saat sinkronisasi Dapodik/BDC. Periode aktif: <span class="font-semibold text-brand-600 dark:text-brand-400">{{ $period['period_label'] }}</span>.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('gtk/tata-usaha/masa-kerja/excel') . ($exportParams ? '?' . http_build_query($exportParams) : '') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-success-200 bg-success-50 px-3.5 py-2 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-400 transition">
                <x-svg.download class="size-3.5" />
                <span>Export Excel (Kop)</span>
            </a>
            <a href="{{ url('gtk/tata-usaha/masa-kerja/print') . ($exportParams ? '?' . http_build_query($exportParams) : '') }}" target="_blank" rel="noopener"
                class="inline-flex items-center gap-1.5 rounded-xl border border-error-200 bg-error-50 px-3.5 py-2 text-xs font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/30 dark:bg-error-500/15 dark:text-error-400 transition">
                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>Cetak PDF (Kop)</span>
            </a>
        </div>
    </div>

    <!-- Flash Alerts -->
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
    @if(session('error'))
        <div class="flex items-center justify-between rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300" role="alert">
            <span class="font-medium">{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-error-600 hover:text-error-800 dark:text-error-400 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
    @endif

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Total GTK</div>
            <div class="mt-1 text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($stats['total']) }}</div>
        </div>
        <div class="rounded-2xl border border-success-200 bg-success-50/40 p-4 dark:border-success-500/20 dark:bg-success-500/10">
            <div class="text-xs font-medium text-success-700 dark:text-success-400">Terkunci (Anti-Overwrite)</div>
            <div class="mt-1 text-2xl font-bold text-success-700 dark:text-success-300">{{ number_format($stats['locked']) }}</div>
        </div>
        <div class="rounded-2xl border border-warning-200 bg-warning-50/40 p-4 dark:border-warning-500/20 dark:bg-warning-500/10">
            <div class="text-xs font-medium text-warning-700 dark:text-warning-400">Fallback Dapodik</div>
            <div class="mt-1 text-2xl font-bold text-warning-700 dark:text-warning-300">{{ number_format($stats['fallback']) }}</div>
        </div>
        <div class="rounded-2xl border border-brand-200 bg-brand-50/40 p-4 dark:border-brand-500/20 dark:bg-brand-500/10">
            <div class="text-xs font-medium text-brand-700 dark:text-brand-400">Tanggal Akhir Hitung</div>
            <div class="mt-1 text-base font-bold text-brand-700 dark:text-brand-300">{{ format_tanggal_indo($period['end_date']->toDateString()) }}</div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <!-- Filter Bar -->
        <div class="border-b border-gray-100 px-4 py-4 sm:px-6 dark:border-gray-800">
            <form action="{{ url('gtk/tata-usaha/masa-kerja') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
                <select name="per_page" onchange="this.form.submit()"
                    class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                    <option value="10" {{ (string) $perPage === '10' ? 'selected' : '' }}>10 / hal</option>
                    <option value="25" {{ (string) $perPage === '25' ? 'selected' : '' }}>25 / hal</option>
                    <option value="50" {{ (string) $perPage === '50' ? 'selected' : '' }}>50 / hal</option>
                    <option value="all" {{ $perPage === 'all' ? 'selected' : '' }}>Semua</option>
                </select>

                <select name="bulan" onchange="this.form.submit()"
                    class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                    <option value="">Periode: Hari Ini (Real-Time)</option>
                    @foreach($period['bulan_names'] as $num => $bName)
                        <option value="{{ $num }}" {{ (int) $period['bulan'] === $num ? 'selected' : '' }}>
                            Akhir Bulan {{ $bName }}
                        </option>
                    @endforeach
                </select>

                <select name="tahun" onchange="this.form.submit()"
                    class="h-9 rounded-lg border border-gray-300 bg-transparent px-2.5 text-xs font-medium text-gray-700 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                    @foreach($yearOptions as $yr)
                        <option value="{{ $yr }}" {{ (int) $period['tahun'] === (int) $yr ? 'selected' : '' }}>Tahun {{ $yr }}</option>
                    @endforeach
                </select>

                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari nama / NIP / No. Surat Tugas..."
                        class="h-9 w-52 sm:w-64 rounded-lg border border-gray-300 bg-transparent ps-8 pe-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:text-white">
                    <span class="absolute inset-y-0 start-2.5 flex items-center text-gray-400">
                        <x-svg.search class="size-3.5" />
                    </span>
                </div>

                <button type="submit"
                    class="h-9 rounded-lg border border-brand-200 bg-brand-50 px-3 text-xs font-semibold text-brand-600 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-400 transition cursor-pointer">
                    Terapkan
                </button>
                @if($period['bulan'] || !empty($keyword))
                    <a href="{{ url('gtk/tata-usaha/masa-kerja') }}"
                        class="inline-flex h-9 items-center rounded-lg border border-gray-200 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-400 dark:hover:bg-gray-800 transition">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Table -->
        <div class="max-w-full overflow-x-auto">
            <table class="w-full text-start border-collapse">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-start text-xs font-semibold text-gray-500 uppercase tracking-wider dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="px-4 py-3.5 text-center w-12">No</th>
                        <th class="px-4 py-3.5 text-start">Nama GTK &amp; NIP/NUPTK</th>
                        <th class="px-4 py-3.5 text-start">Status</th>
                        <th class="px-4 py-3.5 text-start">Tanggal Awal di Sekolah</th>
                        <th class="px-4 py-3.5 text-start">Referensi Dapodik</th>
                        <th class="px-4 py-3.5 text-start">Tanggal Akhir</th>
                        <th class="px-4 py-3.5 text-start">Masa Kerja di Sekolah</th>
                        <th class="px-4 py-3.5 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs sm:text-sm dark:divide-gray-800">
                    @forelse($rows as $idx => $r)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                            <td class="px-4 py-3.5 text-center font-medium text-gray-500 dark:text-gray-400">
                                {{ $rows->firstItem() + $idx }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-gray-800 dark:text-white/90">{{ $r->nama }}</div>
                                <div class="font-mono text-[11px] text-gray-500 dark:text-gray-400">{{ $r->nip_nuptk }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    {{ $r->status_kepegawaian ?: '-' }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-gray-800 dark:text-white">
                                    {{ $r->tmt_awal ? format_tanggal_indo($r->tmt_awal) : '-' }}
                                </div>
                                @if($r->tmt_source === 'sekolah')
                                    <span class="mt-0.5 inline-flex items-center gap-1 rounded-full bg-success-50 px-2 py-0.5 text-[10px] font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-400">
                                        <svg class="size-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                        Terkunci (Sekolah)
                                    </span>
                                @elseif($r->tmt_source === 'dapodik')
                                    <span class="mt-0.5 inline-flex items-center rounded-full bg-warning-50 px-2 py-0.5 text-[10px] font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-400">
                                        Fallback Dapodik
                                    </span>
                                @else
                                    <span class="mt-0.5 inline-flex items-center rounded-full bg-error-50 px-2 py-0.5 text-[10px] font-semibold text-error-700 dark:bg-error-500/15 dark:text-error-400">
                                        Belum Diisi
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-[11px] text-gray-500 dark:text-gray-400">
                                <div>Tgl Surat: <span class="font-medium text-gray-700 dark:text-gray-300">{{ $r->tgl_surat_tugas_display ? format_tanggal_indo($r->tgl_surat_tugas_display) : '-' }}</span></div>
                                <div>TMT Tugas: <span class="font-medium text-gray-700 dark:text-gray-300">{{ $r->tmt_tugas_display ? format_tanggal_indo($r->tmt_tugas_display) : '-' }}</span></div>
                            </td>
                            <td class="px-4 py-3.5 text-xs text-gray-600 dark:text-gray-300">
                                {{ format_tanggal_indo($r->tanggal_akhir) }}
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex rounded-lg bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                    {{ $r->masa_kerja }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-end">
                                <button type="button"
                                    @click="openEdit({{ $r->id }}, @js($r->nama), @js($r->tmt_mulai_sekolah_display), @js($r->tgl_surat_tugas_display ?: $r->tmt_tugas_display))"
                                    class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:border-brand-500 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:border-brand-400 dark:hover:text-brand-400 transition cursor-pointer">
                                    <x-svg.edit class="size-3.5" />
                                    <span>Atur TMT</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                Tidak ada data GTK yang sesuai pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($rows->hasPages())
            <div class="border-t border-gray-100 px-6 py-4 dark:border-gray-800">
                {{ $rows->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Edit TMT Mulai di Sekolah -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="editModal = false" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-gray-800 dark:text-white">Atur Tanggal Awal Tugas di Sekolah</h3>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400" x-text="editName"></p>
                </div>
                <button type="button" @click="editModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>

            <form :action="'{{ url('gtk/tata-usaha/masa-kerja') }}/' + editId + '/tmt-sekolah'" method="POST" class="mt-5 space-y-4">
                @csrf
                <div class="rounded-xl border border-success-200 bg-success-50/70 p-3 text-xs text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
                    Tanggal ini <strong>terkunci di database lokal</strong> dan <strong>tidak akan berubah</strong> saat Anda menarik data ulang dari Dapodik / BDC.
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Tanggal Pertama Mulai Bertugas di Sekolah Ini
                    </label>
                    <input type="date" name="tmt_mulai_sekolah" x-model="editDate"
                        class="h-10 w-full rounded-xl border border-gray-300 bg-transparent px-3 text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                        Referensi Tgl Surat/TMT Dapodik: <span class="font-mono font-semibold" x-text="editDapodik"></span>. Kosongkan lalu simpan bila ingin kembali memakai tanggal Dapodik.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false"
                        class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                        Simpan &amp; Kunci Tanggal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
