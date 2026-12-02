@props(['stats' => [], 'isGtkContext' => false])

@php
    $prefix = $isGtkContext ? url('gtk/kurikulum') : url('admin/kurikulum');
    $pkUrl = $isGtkContext ? url('gtk/kurikulum/perencanaan/pk') : route('admin.kurikulum.pk');
    $dokUrl = $isGtkContext ? url('gtk/kurikulum/perencanaan/dokumen') : route('admin.kurikulum.dokumen');
    $verUrl = $isGtkContext ? url('gtk/kurikulum/verifikasi_perangkat') : route('admin.kurikulum.verifikasi');
    $jurnalUrl = $isGtkContext ? url('gtk/kurikulum/jurnal') : url('admin/jurnal');
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
    <!-- 1. PK Kurikulum -->
    <a href="{{ $pkUrl }}" class="group rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-brand-400 hover:shadow-theme-md transition dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-600 dark:text-brand-400">PK Kurikulum</p>
                <h3 class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['pk'] ?? 0 }}</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Program Kerja Kurikulum</p>
            </div>
            <span class="flex size-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600 group-hover:bg-brand-500 group-hover:text-white transition dark:bg-brand-500/15 dark:text-brand-400">
                <x-svg.target class="size-5" />
            </span>
        </div>
        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-xs font-semibold text-brand-600 dark:text-brand-400">
            <span>Kelola Program</span>
            <x-svg.arrow-right class="size-3.5 rtl:rotate-180" />
        </div>
    </a>

    <!-- 2. Dokumen KTSP / KOSP -->
    <a href="{{ $dokUrl }}" class="group rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-purple-400 hover:shadow-theme-md transition dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-purple-600 dark:text-purple-400">KOSP / KTSP</p>
                <h3 class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['dokumen'] ?? 0 }}</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Dokumen KTSP & Kurikulum</p>
            </div>
            <span class="flex size-11 items-center justify-center rounded-xl bg-purple-50 text-purple-600 group-hover:bg-purple-600 group-hover:text-white transition dark:bg-purple-500/15 dark:text-purple-400">
                <x-svg.book class="size-5" />
            </span>
        </div>
        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-xs font-semibold text-purple-600 dark:text-purple-400">
            <span>Kelola Dokumen</span>
            <x-svg.arrow-right class="size-3.5 rtl:rotate-180" />
        </div>
    </a>

    <!-- 3. Verifikasi Perangkat -->
    <a href="{{ $verUrl }}" class="group rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-success-400 hover:shadow-theme-md transition dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-success-600 dark:text-success-400">Verifikasi Perangkat</p>
                <h3 class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">
                    {{ $stats['perangkat_total'] ?? 0 }}
                    @if(($stats['perangkat_pending'] ?? 0) > 0)
                        <span class="ms-1.5 rounded-full bg-warning-100 px-2 py-0.5 text-[11px] font-bold text-warning-700">{{ $stats['perangkat_pending'] }} Pending</span>
                    @endif
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Perangkat Pembelajaran Guru</p>
            </div>
            <span class="flex size-11 items-center justify-center rounded-xl bg-success-50 text-success-600 group-hover:bg-success-600 group-hover:text-white transition dark:bg-success-500/15 dark:text-success-400">
                <x-svg.check-circle class="size-5" />
            </span>
        </div>
        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-xs font-semibold text-success-600 dark:text-success-400">
            <span>Mulai Verifikasi</span>
            <x-svg.arrow-right class="size-3.5 rtl:rotate-180" />
        </div>
    </a>

    <!-- 4. Monitoring Jurnal -->
    <a href="{{ $jurnalUrl }}" class="group rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:border-orange-400 hover:shadow-theme-md transition dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between">
        <div class="flex items-start justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-orange-600 dark:text-orange-400">Monitoring Jurnal</p>
                <h3 class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['jurnal_total'] ?? 0 }}</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Rekap Jurnal Mengajar Guru</p>
            </div>
            <span class="flex size-11 items-center justify-center rounded-xl bg-orange-50 text-orange-600 group-hover:bg-orange-500 group-hover:text-white transition dark:bg-orange-500/15 dark:text-orange-400">
                <x-svg.calendar class="size-5" />
            </span>
        </div>
        <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-xs font-semibold text-orange-600 dark:text-orange-400">
            <span>Lihat Data Jurnal</span>
            <x-svg.arrow-right class="size-3.5 rtl:rotate-180" />
        </div>
    </a>
</div>
