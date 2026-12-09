@props([
    'summary' => ['manual_reports' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0],
    'dinasLuar' => null,
    'todayLogs' => collect(),
])

@php
    $hasPending = $todayLogs->contains(fn ($l) => ($l->status_konfirmasi ?? '') === 'Pending');
@endphp

<div class="space-y-4">
    @if($dinasLuar)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-200">
            <div class="font-bold flex items-center gap-2">
                <x-svg.alert class="size-5 shrink-0 text-amber-600" />
                <span>Peringatan Kehadiran: Anda Tercatat Dinas Luar Hari Ini</span>
            </div>
            <p class="mt-1 text-xs">
                Periode {{ formatTanggalIndonesia($dinasLuar->tanggal_mulai ?? now()->toDateString()) }} s.d. {{ formatTanggalIndonesia($dinasLuar->tanggal_selesai ?? now()->toDateString()) }}
                @if(!empty($dinasLuar->nomor_surat)) • No. Surat: <strong>{{ $dinasLuar->nomor_surat }}</strong> @endif
                @if(!empty($dinasLuar->keterangan)) — {{ $dinasLuar->keterangan }} @endif
            </p>
        </div>
    @elseif($hasPending)
        <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-200">
            <div class="font-bold flex items-center gap-2">
                <x-svg.time class="size-5 shrink-0 text-blue-600" />
                <span>Menunggu Verifikasi Admin / TU</span>
            </div>
            <p class="mt-1 text-xs">Laporan ketidakhadiran Anda hari ini telah diterima dan sedang menunggu konfirmasi dari Admin atau Tata Usaha.</p>
        </div>
    @endif

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Laporan Manual</div>
            <div class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $summary['manual_reports'] ?? 0 }}</div>
            <div class="text-[11px] text-gray-400">Bulan ini</div>
        </div>
        <div class="rounded-2xl border border-amber-200/80 bg-amber-50/40 p-4 shadow-theme-xs dark:border-amber-500/20 dark:bg-amber-500/10">
            <div class="text-xs font-medium text-amber-700 dark:text-amber-300">Menunggu Verifikasi</div>
            <div class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">{{ $summary['pending'] ?? 0 }}</div>
            <div class="text-[11px] text-amber-600/70 dark:text-amber-300/70">Status Menunggu</div>
        </div>
        <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/40 p-4 shadow-theme-xs dark:border-emerald-500/20 dark:bg-emerald-500/10">
            <div class="text-xs font-medium text-emerald-700 dark:text-emerald-300">Disetujui</div>
            <div class="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ $summary['approved'] ?? 0 }}</div>
            <div class="text-[11px] text-emerald-600/70 dark:text-emerald-300/70">Terverifikasi</div>
        </div>
        <div class="rounded-2xl border border-rose-200/80 bg-rose-50/40 p-4 shadow-theme-xs dark:border-rose-500/20 dark:bg-rose-500/10">
            <div class="text-xs font-medium text-rose-700 dark:text-rose-300">Ditolak</div>
            <div class="mt-1 text-2xl font-bold text-rose-600 dark:text-rose-400">{{ $summary['rejected'] ?? 0 }}</div>
            <div class="text-[11px] text-rose-600/70 dark:text-rose-300/70">Perlu perbaikan</div>
        </div>
    </div>
</div>
