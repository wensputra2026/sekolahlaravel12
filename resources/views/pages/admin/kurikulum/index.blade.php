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
    $verifikasiUrl = !empty($isGtkContext) ? url('gtk/kurikulum/verifikasi_perangkat') : route('admin.kurikulum.verifikasi');
    $resetAbsensiUrl = !empty($isGtkContext) ? url('gtk/kurikulum') : route('admin.kurikulum.index');
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Manajemen program kerja kurikulum, dokumen KOSP/KTSP, matriks progres perangkat guru, dan monitoring log kehadiran.
                @if(!empty($activeYear))
                    &bull; <strong class="text-brand-600 dark:text-brand-400">T.A. {{ $activeYear->year }} ({{ $activeYear->semester }})</strong>
                @endif
            </p>
        </div>
    </div>

    <!-- 1. 4 Small-Box Shortcut Stat Cards (PK, KTSP, Verifikasi, Monitoring Jurnal) -->
    <x-main.kurikulum.stat-cards :stats="$stats" :isGtkContext="$isGtkContext ?? false" />

    <!-- 2. Per-Teacher 8-Indicator Progress Matrix (Prota, Promes, ATP, MA, KKTP + Jurnal, Penilaian, Remedial) -->
    <x-main.kurikulum.teacher-progress-matrix :teacherProgress="$teacherProgress ?? []" :verifikasiUrl="$verifikasiUrl" />

    <!-- 3. Daftar Log Absensi GTK & Siswa (Monthly Filter + Export Excel & PDF + Split GTK/Siswa Columns) -->
    <div class="space-y-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm sm:text-base font-bold text-gray-800 dark:text-white flex items-center gap-2">
                    <x-svg.list class="size-4 text-brand-500" />
                    <span>Daftar Log Absensi Bulanan ({{ $months[$selectedMonth] ?? '' }} {{ $selectedYear }})</span>
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Pantau dan verifikasi log kehadiran guru serta siswa langsung dari dashboard Kurikulum.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ url()->current() }}" class="flex flex-wrap items-center gap-2">
                    <select name="month" class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        @foreach($months as $mNum => $mName)
                            <option value="{{ $mNum }}" {{ $selectedMonth === $mNum ? 'selected' : '' }}>{{ $mName }}</option>
                        @endforeach
                    </select>
                    <select name="year" class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        @for($y = max((int) date('Y') + 1, $selectedYear); $y >= (int) date('Y') - 5; $y--)
                            <option value="{{ $y }}" {{ $selectedYear === $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                    <button type="submit" class="h-9 rounded-xl bg-brand-500 px-3.5 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ $resetAbsensiUrl }}" class="h-9 inline-flex items-center rounded-xl border border-gray-200 bg-gray-50 px-3 text-xs font-semibold text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        Reset
                    </a>
                </form>

                <div class="flex items-center gap-1.5">
                    <a href="{{ route('admin.absensi.export.excel', ['month' => $selectedMonth, 'year' => $selectedYear]) }}"
                        class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-success-600 px-3 text-xs font-semibold text-white hover:bg-success-700 transition">
                        <x-svg.download class="size-3.5" />
                        <span>Export Excel</span>
                    </a>
                    <a href="{{ route('admin.absensi.export.pdf', ['month' => $selectedMonth, 'year' => $selectedYear]) }}" target="_blank"
                        class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-error-600 px-3 text-xs font-semibold text-white hover:bg-error-700 transition">
                        <x-svg.file class="size-3.5" />
                        <span>PDF</span>
                    </a>
                </div>
            </div>
        </div>

        @if(isset($logs))
            <x-main.absensi.split-logs-cards :logs="$logs" />
            @if($logs instanceof \Illuminate\Pagination\AbstractPaginator && $logs->hasPages())
                <div class="rounded-2xl border border-gray-200 bg-white px-5 py-3.5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    {{ $logs->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
