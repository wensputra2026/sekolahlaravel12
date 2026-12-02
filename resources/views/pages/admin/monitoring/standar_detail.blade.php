@extends('layouts.app')

@section('content')
@php
    $persentase = (int) ($data['persentase'] ?? 0);
    $status = $data['status'] ?? 'Kurang';
    $nama = $data['nama'] ?? ($data['title'] ?? 'Standar Nasional Pendidikan');
    $detail = $data['detail'] ?? [];

    if ($persentase >= 85) {
        $badgeClass = 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400';
        $barClass = 'bg-success-500';
    } elseif ($persentase >= 75) {
        $badgeClass = 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400';
        $barClass = 'bg-brand-500';
    } elseif ($persentase >= 60) {
        $badgeClass = 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400';
        $barClass = 'bg-warning-500';
    } else {
        $badgeClass = 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400';
        $barClass = 'bg-error-500';
    }
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $data['desc'] ?? '' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ url('admin/monitoring/export_pdf') }}" target="_blank"
                class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                <x-svg.printer class="size-3.5" />
                <span>Cetak PDF</span>
            </a>
            <a href="{{ route('admin.monitoring.index') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition">
                <span>&larr; Kembali ke Dashboard SNP</span>
            </a>
        </div>
    </div>

    <!-- Main Capaian Card + Indicator Table -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Percentage Score Card -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-col items-center justify-center text-center">
            <span class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">Skor Capaian Standar</span>
            <div class="text-5xl font-extrabold text-gray-900 dark:text-white my-2">
                {{ $persentase }}%
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">Status Kualifikasi Mutu</p>
            <span class="inline-flex items-center gap-1.5 rounded-full px-4 py-1.5 text-xs font-bold {{ $badgeClass }}">
                <span class="size-2 rounded-full {{ $barClass }}"></span>
                {{ $status }}
            </span>

            <div class="w-full h-2.5 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden mt-5">
                <div class="h-full rounded-full {{ $barClass }}" style="width: {{ min(100, max(0, $persentase)) }}%"></div>
            </div>
        </div>

        <!-- Indicator Breakdown Table -->
        <div class="lg:col-span-2 rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <h3 class="text-sm sm:text-base font-bold text-gray-800 dark:text-white">Rincian Data Indikator Utama</h3>
                <span class="text-xs text-gray-400">Sumber: Database Operasional</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs sm:text-sm">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                            <th class="py-3 px-5 text-start">Nama Indikator</th>
                            <th class="py-3 px-5 text-end">Nilai / Jumlah</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @if(!empty($detail))
                            @foreach($detail as $k => $v)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                                    <td class="py-3.5 px-5 font-medium text-gray-700 dark:text-gray-300">
                                        {{ ucwords(str_replace('_', ' ', $k)) }}
                                    </td>
                                    <td class="py-3.5 px-5 text-end font-bold text-gray-900 dark:text-white font-mono">
                                        @if(in_array($k, ['total_anggaran', 'realisasi']))
                                            Rp {{ number_format((float) $v, 0, ',', '.') }}
                                        @else
                                            {{ is_numeric($v) ? number_format((float) $v, 0, ',', '.') : $v }}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="2" class="py-6 text-center text-gray-400">Data rincian indikator terintegrasi dengan modul terkait di bawah ini.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Linked Operational Modules Grid -->
    @if(!empty($metrics))
        <div>
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-3">Pintasan Modul Terkait</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($metrics as $m)
                    <a href="{{ $m['link'] }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] hover:border-brand-500/60 transition block">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $m['label'] }}</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ is_numeric($m['value']) ? number_format((float) $m['value'], 0, ',', '.') : $m['value'] }}</p>
                        <span class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-brand-600 dark:text-brand-400">
                            <span>Buka Modul</span>
                            <span>&rarr;</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Conditional Recommendations (<85% vs >=85%) -->
    <x-main.monitoring.snp-recommendation-card
        :nama="$nama"
        :persentase="$persentase"
    />
</div>
@endsection
