@extends('layouts.app')

@section('content')
@php
    $legerColumns = [
        ['key' => 'nama', 'label' => 'Nama Siswa', 'priority' => 'primary'],
        ['key' => 'rata_rata', 'label' => 'Rata-Rata', 'priority' => 'primary', 'align' => 'center'],
        ['key' => 'predikat', 'label' => 'Predikat', 'priority' => 'primary', 'align' => 'center'],
    ];

    foreach ($subjects as $sub) {
        $kkm = (float) ($sub->kkm ?? 75);
        $legerColumns[] = [
            'key' => 'mapel_' . $sub->guru_mapel_id,
            'label' => $sub->nama_mapel . ' (KKM ' . $kkm . ')',
            'shortLabel' => strtoupper(substr((string) $sub->nama_mapel, 0, 3)),
            'title' => $sub->nama_mapel . ' (KKM ' . $kkm . ')',
            'priority' => 'secondary',
            'align' => 'center',
            'dangerBelow' => $kkm,
        ];
    }

    $legerRows = [];
    foreach ($leger as $row) {
        $s = $row['student'];
        $avg = (float) ($row['rata_rata'] ?? 0);
        $pred = $avg >= 90 ? 'A (Sangat Baik)' : ($avg >= 80 ? 'B (Baik)' : ($avg >= 70 ? 'C (Cukup)' : ($avg > 0 ? 'D (Perlu Bimbingan)' : 'Belum Dinilai')));
        $hasBelowKkm = false;

        $item = [
            'id' => $s->id,
            'nama' => $s->nama,
            'nisn' => 'NISN: ' . ($s->nisn ?: '-'),
            'rata_rata' => $avg > 0 ? number_format($avg, 2) : '-',
            'predikat' => $pred,
        ];

        foreach ($subjects as $sub) {
            $grade = (float) ($row['grades'][$sub->guru_mapel_id] ?? 0);
            $kkm = (float) ($sub->kkm ?? 75);
            if ($grade > 0 && $grade < $kkm) {
                $hasBelowKkm = true;
            }
            $item['mapel_' . $sub->guru_mapel_id] = $grade > 0 ? number_format($grade, 0) : '-';
        }

        $item['_has_below_kkm'] = $hasBelowKkm;
        $legerRows[] = $item;
    }

    $legerFilters = array_values(array_unique(array_merge(
        ['Perlu Perhatian (< KKM)'],
        array_map(fn ($r) => $r['predikat'], $legerRows)
    )));
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Matriks nilai asesmen per mata pelajaran kelas <strong>{{ $kelas->nama ?? '-' }}</strong>. Nilai di bawah KKM ditandai merah.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('gtk/wali-kelas/leger-rapor') }}" class="inline-flex min-h-11 items-center rounded-xl bg-brand-500 px-3.5 text-xs font-semibold text-white hover:bg-brand-600 shadow-theme-xs transition">Leger Rapor (Sm 1-6)</a>
            <a href="{{ url('gtk/wali-kelas/export_leger_excel') }}" class="inline-flex min-h-11 items-center rounded-xl bg-success-500 px-3.5 text-xs font-semibold text-white hover:bg-success-600 shadow-theme-xs transition">Export Excel</a>
            <a href="{{ url('gtk/wali-kelas/export_leger_pdf') }}" target="_blank" class="inline-flex min-h-11 items-center rounded-xl bg-error-500 px-3.5 text-xs font-semibold text-white hover:bg-error-600 shadow-theme-xs transition">Export PDF</a>
            <button type="button" onclick="window.print()" class="inline-flex min-h-11 items-center rounded-xl border border-gray-300 bg-white px-3.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">Cetak</button>
        </div>
    </div>

    @if($subjects->isNotEmpty())
        <div class="hidden md:block rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-[11px] font-bold uppercase tracking-wider text-gray-400 mb-2">Keterangan Singkatan Mata Pelajaran ({{ $subjects->count() }} Mapel)</p>
            <div class="flex flex-wrap gap-1.5">
                @foreach($subjects as $sub)
                    <span class="inline-flex items-center gap-1 rounded-lg bg-gray-100 px-2 py-1 text-[11px] text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <strong class="text-brand-600 dark:text-brand-400">{{ strtoupper(substr($sub->nama_mapel, 0, 3)) }}</strong>
                        <span>{{ $sub->nama_mapel }} (KKM {{ $sub->kkm ?? 75 }})</span>
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    <x-ui.responsive-data-table
        :columns="$legerColumns"
        :rows="$legerRows"
        id-key="id"
        title-key="nama"
        subtitle-key="nisn"
        status-key="predikat"
        highlight-key="rata_rata"
        :filter-options="$legerFilters"
        search-placeholder="Cari nama siswa, NISN, atau predikat..."
        :per-page="20"
        :selectable="false"
        secondary-layout="grid"
        empty-text="Belum ada data nilai siswa di kelas ini."
    />
</div>
@endsection
