@extends('layouts.app')

@section('content')
@php
    $col = collect($logs);
    $cntHadir = $col->filter(fn ($l) => in_array(strtolower($l->status ?? ''), ['hadir', 'tepat waktu']))->count();
    $cntTerlambat = $col->filter(fn ($l) => str_contains(strtolower($l->status ?? ''), 'terlambat'))->count();
    $cntIzinSakit = $col->filter(fn ($l) => str_contains(strtolower($l->status ?? ''), 'izin') || str_contains(strtolower($l->status ?? ''), 'sakit'))->count();
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Riwayat kehadiran bulanan GTK periode {{ format_bulan_tahun_indo($bulan) }}.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @php
                [$selYear, $selMonth] = array_pad(explode('-', (string) $bulan), 2, '');
                $selYear = (int) ($selYear ?: date('Y'));
                $selMonth = str_pad((string) ((int) ($selMonth ?: date('n'))), 2, '0', STR_PAD_LEFT);
                $bulanIndoOpts = [
                    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
                    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
                    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
                ];
                $yearOpts = range(max(2023, (int) date('Y') - 2), (int) date('Y') + 1);
                if (!in_array($selYear, $yearOpts, true)) {
                    $yearOpts[] = $selYear;
                    sort($yearOpts);
                }
            @endphp
            <a href="{{ url('gtk/absensi/rekap/excel?bulan=' . urlencode($bulan)) }}" class="inline-flex min-h-10 items-center gap-1.5 rounded-xl bg-success-500 px-3.5 py-2 text-xs font-semibold text-white hover:bg-success-600 transition">Export Excel</a>
            <form method="GET" class="flex items-center gap-2">
                <input type="hidden" name="bulan" value="{{ $selYear }}-{{ $selMonth }}">
                <select data-mo aria-label="Pilih Bulan"
                    onchange="var f=this.form; f.querySelector('input[name=bulan]').value = f.querySelector('[data-yr]').value + '-' + this.value; f.submit();"
                    class="h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs font-medium text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    @foreach($bulanIndoOpts as $mVal => $mLabel)
                        <option value="{{ $mVal }}" @selected($selMonth === $mVal)>{{ $mLabel }}</option>
                    @endforeach
                </select>
                <select data-yr aria-label="Pilih Tahun"
                    onchange="var f=this.form; f.querySelector('input[name=bulan]').value = this.value + '-' + f.querySelector('[data-mo]').value; f.submit();"
                    class="h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs font-medium text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    @foreach($yearOpts as $yr)
                        <option value="{{ $yr }}" @selected($selYear === (int) $yr)>{{ $yr }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Total Catatan</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $col->count() }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Hadir / Tepat Waktu</p>
            <p class="text-2xl font-bold text-success-600 dark:text-success-400 mt-1">{{ $cntHadir }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Terlambat</p>
            <p class="text-2xl font-bold text-warning-600 dark:text-warning-400 mt-1">{{ $cntTerlambat }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-xs text-gray-500">Izin / Sakit</p>
            <p class="text-2xl font-bold text-brand-600 dark:text-brand-400 mt-1">{{ $cntIzinSakit }}</p>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-start">Tanggal</th>
                        <th class="py-3.5 px-4 text-start">Jam</th>
                        <th class="py-3.5 px-4 text-center">Jenis</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-start">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($logs as $l)
                        <tr>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">{{ format_tanggal_indo($l->tanggal) }}</td>
                            <td class="py-3 px-4 font-mono text-gray-600 dark:text-gray-300">{{ substr($l->jam, 0, 5) }}</td>
                            <td class="py-3 px-4 text-center">{{ $l->jenis }}</td>
                            <td class="py-3 px-4 text-center"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400">{{ $l->status }}</span></td>
                            <td class="py-3 px-4 text-gray-500">{{ $l->keterangan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Belum Ada Rekap Absensi" description="Tidak ada data kehadiran pada bulan ini." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
