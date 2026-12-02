@props([
    'tahunAjaranNama' => '-',
    'averageScore' => 0,
    'overallStatus' => 'Baik',
])

<div class="rounded-2xl border border-brand-200 bg-gradient-to-r from-brand-50/90 via-white to-brand-50/40 p-5 sm:p-6 shadow-theme-xs dark:border-brand-500/20 dark:from-brand-500/10 dark:via-gray-900 dark:to-brand-500/5">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div class="space-y-1.5">
            <div class="inline-flex items-center gap-2 rounded-full bg-brand-500/10 px-3 py-1 text-xs font-semibold text-brand-600 dark:bg-brand-500/20 dark:text-brand-300">
                <span class="size-2 rounded-full bg-brand-500 animate-pulse"></span>
                <span>Ringkasan Mutu Sekolah (Real-Time)</span>
            </div>
            <h3 class="text-base sm:text-lg font-bold text-gray-800 dark:text-white">
                Integrasi Indikator 8 Standar Nasional Pendidikan
            </h3>
            <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 max-w-3xl">
                Berdasarkan integrasi data operasional langsung dari seluruh modul aplikasi (Kurikulum, Perangkat Ajar, Jurnal Mengajar, GTK, Sarpras, Keuangan BOS, dan Penilaian).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-4 md:text-end shrink-0">
            <div class="rounded-xl border border-gray-200/80 bg-white/90 px-4 py-3 dark:border-gray-800 dark:bg-gray-900/80">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400">Tahun Ajaran Aktif</span>
                <span class="mt-0.5 block text-sm sm:text-base font-bold text-brand-600 dark:text-brand-400">
                    {{ $tahunAjaranNama ?: 'Semua Periode' }}
                </span>
            </div>

            <div class="rounded-xl border border-gray-200/80 bg-white/90 px-4 py-3 dark:border-gray-800 dark:bg-gray-900/80">
                <span class="block text-[11px] font-semibold uppercase tracking-wider text-gray-400">Rata-Rata Capaian</span>
                <div class="mt-0.5 flex items-center gap-2">
                    <span class="text-lg font-extrabold text-gray-900 dark:text-white">{{ $averageScore }}%</span>
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $averageScore >= 85 ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : ($averageScore >= 75 ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400' : ($averageScore >= 60 ? 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400' : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400')) }}">
                        {{ $overallStatus }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>
