@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Page Header & Actions -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Monitoring 8 Standar Nasional Pendidikan (SNP)
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Kesiapan penjaminan mutu dan akreditasi sekolah berdasarkan instrumen real-time 8 Standar Nasional Pendidikan.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ url('admin/monitoring/export_pdf') }}" target="_blank"
                class="inline-flex items-center gap-2 rounded-xl bg-error-600 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-error-700 transition">
                <x-svg.printer class="size-4" />
                <span>Cetak / Export PDF</span>
            </a>
        </div>
    </div>

    <!-- Overall Summary Banner -->
    <x-main.monitoring.snp-summary-banner
        :tahunAjaranNama="$tahun_ajaran_nama ?? '-'"
        :averageScore="$averageScore ?? 0"
        :overallStatus="$overallStatus ?? 'Baik'"
    />

    <!-- 8 Standar Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @php $idx = 1; @endphp
        @foreach($standar as $key => $val)
            <x-main.monitoring.snp-card
                :key="$key"
                :item="$val"
                :index="$idx++"
            />
        @endforeach
    </div>

    <!-- Read-Only Real-Time Info Alert -->
    <div class="rounded-2xl border border-brand-200 bg-brand-50/50 p-4 sm:p-5 dark:border-brand-500/20 dark:bg-brand-500/5">
        <div class="flex items-start gap-3">
            <span class="flex size-8 items-center justify-center rounded-xl bg-brand-500 text-white shrink-0 mt-0.5">
                <svg class="size-4 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
            </span>
            <div class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 space-y-1">
                <h4 class="font-bold text-gray-900 dark:text-white">Informasi Integrasi Data</h4>
                <p>
                    Data di atas bersifat <strong>Read-Only</strong> dan ditarik langsung dari database operasional sekolah secara real-time. Perubahan data di modul terkait (seperti pengisian Jurnal oleh Guru, verifikasi Perangkat Ajar, input Nilai Asesmen, atau realisasi Dana BOS) akan secara otomatis memperbarui indikator capaian di halaman ini.
                </p>
            </div>
        </div>
    </div>

</div>
@endsection
