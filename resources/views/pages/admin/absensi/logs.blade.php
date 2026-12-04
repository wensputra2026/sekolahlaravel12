@extends('layouts.app')

@section('content')
@php
    $months = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];
    $selectedMonth = (int) ($month ?? date('n'));
    $selectedYear = (int) ($year ?? date('Y'));
    $gtkSelectOptions = collect($gtkList)->map(fn ($g) => [
        'value' => (string) $g->id,
        'label' => $g->nama . ' (' . ($g->nip ?: '-') . ')',
    ])->values()->all();
    $siswaSelectOptions = collect($siswaList)->map(fn ($s) => [
        'value' => (string) $s->id,
        'label' => $s->nama . ' (' . ($s->nisn ?: '-') . ')',
    ])->values()->all();
@endphp

<div class="space-y-6" x-data="{
    manualModal: false,
    dinasModal: false,
    manualType: 'GTK',
    manualError: '',
    autoRefresh: true,
    refreshingLogs: false,
    lastSyncTime: @js(now()->format('H:i:s')),
    lastLogsHtml: '',
    pollTimer: null,
    init() {
        const container = this.$refs.liveLogsContainer;
        if (container) {
            this.lastLogsHtml = container.innerHTML;
        }
        this.pollTimer = setInterval(() => {
            this.fetchLatestLogs();
        }, 10000);
    },
    destroy() {
        if (this.pollTimer) clearInterval(this.pollTimer);
    },
    async fetchLatestLogs(force = false) {
        if (!force) {
            if (!this.autoRefresh || document.visibilityState !== 'visible') return;
            if (this.manualModal || window.__absensiDinasModalOpen || window.__absensiPhotoModalOpen) return;
        }
        if (this.refreshingLogs) return;
        this.refreshingLogs = true;
        try {
            const url = new URL(window.location.href);
            url.searchParams.set('partial', '1');
            const res = await fetch(url.toString(), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                credentials: 'same-origin'
            });
            if (!res.ok) return;
            const data = await res.json();
            const container = this.$refs.liveLogsContainer;
            if (data && typeof data.html === 'string' && container && data.html !== this.lastLogsHtml) {
                container.innerHTML = data.html;
                this.lastLogsHtml = data.html;
                if (typeof window.__bindConfirmForms === 'function') {
                    window.__bindConfirmForms(container);
                }
            }
            if (data && data.updated_at) {
                this.lastSyncTime = data.updated_at;
            }
        } catch (_) {
        } finally {
            this.refreshingLogs = false;
        }
    }
}">
    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                {{ $title }}
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Rekapitulasi kehadiran, verifikasi izin/sakit, bukti selfie & surat, serta penugasan Dinas Luar GTK.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="autoRefresh = !autoRefresh"
                class="inline-flex items-center gap-2 rounded-xl border px-3 py-1.5 text-xs font-semibold transition cursor-pointer"
                :class="autoRefresh
                    ? 'border-success-200 bg-success-50 text-success-700 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-300'
                    : 'border-gray-200 bg-gray-50 text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                title="Klik untuk jeda atau aktifkan pembaruan otomatis tiap 10 detik">
                <span class="size-2 rounded-full" :class="autoRefresh ? 'bg-success-500 animate-pulse' : 'bg-gray-400'"></span>
                <span x-text="autoRefresh ? 'Live Otomatis (10d)' : 'Live Dijeda'"></span>
                <span class="font-mono text-[10px] opacity-80" x-text="'• ' + lastSyncTime"></span>
            </button>
            <button type="button" @click="fetchLatestLogs(true)" :disabled="refreshingLogs"
                class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 cursor-pointer disabled:opacity-50"
                title="Muat ulang data log sekarang">
                <svg class="size-3.5" :class="refreshingLogs ? 'animate-spin' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Segarkan</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <!-- Filter & Action Toolbar -->
    <div class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <form method="GET" action="{{ route('admin.absensi.logs') }}" class="flex flex-wrap items-center gap-2.5">
                <select name="month" class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    @foreach($months as $mNum => $mName)
                        <option value="{{ $mNum }}" {{ $selectedMonth === $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                    @endforeach
                </select>

                <select name="year" class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    @for($y = max((int) date('Y') + 1, $selectedYear); $y >= (int) date('Y') - 5; $y--)
                        <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>

                <input type="date" name="tanggal" value="{{ $tanggal }}" title="Filter tanggal spesifik (opsional)"
                    class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />

                <select name="status" class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua Status</option>
                    @foreach(['Hadir', 'Tepat Waktu', 'Terlambat', 'Pulang Cepat', 'Izin', 'Sakit', 'Dinas Luar'] as $stOpt)
                        <option value="{{ $stOpt }}" {{ $status === $stOpt ? 'selected' : '' }}>{{ $stOpt }}</option>
                    @endforeach
                </select>

                <button type="submit" class="h-10 px-4 rounded-xl bg-brand-500 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                    Filter
                </button>
                <a href="{{ route('admin.absensi.logs') }}" class="h-10 inline-flex items-center px-3.5 rounded-xl border border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    Reset
                </a>
            </form>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="manualModal = true"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                    <x-svg.plus class="size-3.5" />
                    <span>Konfirmasi Ketidakhadiran</span>
                </button>
                <a href="{{ route('admin.absensi.export.excel', ['month' => $selectedMonth, 'year' => $selectedYear, 'tanggal' => $tanggal, 'status' => $status]) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    <x-svg.download class="size-3.5" />
                    <span>Export Excel</span>
                </a>
                <a href="{{ route('admin.absensi.export.pdf', ['month' => $selectedMonth, 'year' => $selectedYear, 'tanggal' => $tanggal, 'status' => $status]) }}" target="_blank"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    <x-svg.file class="size-3.5" />
                    <span>Cetak PDF</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Side-by-Side Split Cards: Log Absensi GTK & Log Absensi Siswa (Auto-Refresh Target) -->
    <div x-ref="liveLogsContainer">
        <x-main.absensi.split-logs-cards :logs="$logs" />
    </div>

    @if($logs->hasPages())
        <div class="rounded-2xl border border-gray-200 bg-white px-5 py-3.5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            {{ $logs->links() }}
        </div>
    @endif

    <!-- Manajemen Dinas Luar GTK Card -->
    <x-main.absensi.dinas-luar-card :dinasLuarList="$dinasLuar" :gtkList="$gtkList" />

    <!-- Modal Konfirmasi Ketidakhadiran / Input Manual (with File Lampiran Upload) -->
    <div x-cloak x-show="manualModal" @keydown.escape.window="manualModal = false"
        class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="manualModal = false"></div>
        <div class="relative w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl dark:bg-gray-900 z-10">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800 mb-4">
                <h4 class="text-base font-bold text-gray-800 dark:text-white">Konfirmasi Ketidakhadiran / Input Manual</h4>
                <button type="button" @click="manualModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">
                    <x-svg.x class="size-5" />
                </button>
            </div>

            <form action="{{ route('admin.absensi.logs.store_manual') }}" method="POST" enctype="multipart/form-data"
                @submit="
                    manualError = '';
                    const fieldName = manualType === 'GTK' ? 'target_id_gtk' : 'target_id_siswa';
                    const val = ($el.querySelector('[name=' + fieldName + ']')?.value || '').trim();
                    if (!val) {
                        $event.preventDefault();
                        manualError = 'Silakan cari dan pilih nama ' + (manualType === 'GTK' ? 'GTK' : 'Siswa') + ' terlebih dahulu.';
                    }
                "
                class="space-y-4">
                @csrf
                <div x-show="manualError" x-cloak class="rounded-xl border border-error-200 bg-error-50 px-3.5 py-2.5 text-xs font-medium text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300" x-text="manualError"></div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tipe Anggota <span class="text-error-500">*</span></label>
                    <select name="type" x-model="manualType" @change="manualError = ''" required
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="GTK">Guru & Tenaga Kependidikan (GTK)</option>
                        <option value="Siswa">Siswa</option>
                    </select>
                </div>

                <div x-show="manualType === 'GTK'">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Cari &amp; Pilih Nama GTK <span class="text-error-500">*</span></label>
                    <x-ui.searchable-select
                        name="target_id_gtk"
                        :options="$gtkSelectOptions"
                        placeholder="-- Cari / Pilih Nama GTK --"
                        searchPlaceholder="Ketik nama atau NIP GTK..."
                        size="sm"
                    />
                </div>

                <div x-show="manualType === 'Siswa'" x-cloak>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Cari &amp; Pilih Nama Siswa <span class="text-error-500">*</span></label>
                    <x-ui.searchable-select
                        name="target_id_siswa"
                        :options="$siswaSelectOptions"
                        placeholder="-- Cari / Pilih Nama Siswa --"
                        searchPlaceholder="Ketik nama atau NISN siswa..."
                        size="sm"
                    />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Keterangan Status <span class="text-error-500">*</span></label>
                        <select name="status" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Izin">Izin</option>
                            <option value="Sakit">Sakit</option>
                            <option value="Dinas Luar">Dinas Luar</option>
                            <option value="Hadir">Hadir</option>
                            <option value="Terlambat">Terlambat</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Tanggal <span class="text-error-500">*</span></label>
                        <input type="date" name="tanggal" value="{{ date('Y-m-d') }}" required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Catatan / Alasan</label>
                    <textarea name="keterangan" rows="2" placeholder="Contoh: Mengikuti MGMP atau Sakit"
                        class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Upload Bukti / Surat (Opsional)</label>
                    <input type="file" name="lampiran" accept="image/*,application/pdf"
                        class="w-full rounded-xl border border-gray-200 bg-white p-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
                    <span class="text-[11px] text-gray-400 mt-0.5 block">Format: Gambar (JPG/PNG) atau PDF. Maksimal 2 MB.</span>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="manualModal = false"
                        class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit"
                        class="rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Record</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
