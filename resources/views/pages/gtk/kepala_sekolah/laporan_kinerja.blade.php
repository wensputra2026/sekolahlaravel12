@extends('layouts.app')

@section('content')
@php
    $bulanOpts = [0 => 'Semua Bulan', 1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
@endphp
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Rekap capaian jurnal mengajar, kehadiran, dan kelengkapan perangkat ajar seluruh GTK.</p>
    </div>

    <form method="GET" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-wrap items-center gap-3">
        <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari nama GTK, NIP, atau jenis PTK..." class="h-9 flex-1 min-w-[200px] rounded-lg border border-gray-300 bg-transparent px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
        <select name="bulan" class="h-9 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            @foreach($bulanOpts as $k => $v)
                <option value="{{ $k }}" {{ (int)($bulan ?? 0) === $k ? 'selected' : '' }}>{{ $v }}</option>
            @endforeach
        </select>
        <select name="tahun" class="h-9 rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90">
            @for($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--)
                <option value="{{ $y }}" {{ (int)($tahun ?? date('Y')) === $y ? 'selected' : '' }}>{{ $y }}</option>
            @endfor
        </select>
        <button type="submit" class="h-9 rounded-lg bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 transition">Tampilkan</button>
    </form>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                        <th class="py-3.5 px-4 text-start">Nama GTK</th>
                        <th class="py-3.5 px-4 text-start">Jenis PTK</th>
                        <th class="py-3.5 px-4 text-center">Absensi</th>
                        <th class="py-3.5 px-4 text-center">Jurnal Mengajar</th>
                        <th class="py-3.5 px-4 text-center">Perangkat Ajar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($kinerja as $k)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $k->nama }}</div>
                                @if(!empty($k->nip))<div class="text-[11px] font-mono text-gray-400">NIP. {{ $k->nip }}</div>@endif
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">{{ $k->jenis_ptk ?: '-' }}</td>
                            <td class="py-3 px-4 text-center"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400">{{ $k->total_absen ?? 0 }}</span></td>
                            <td class="py-3 px-4 text-center"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ $k->total_jurnal ?? 0 }}</span></td>
                            <td class="py-3 px-4 text-center"><span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ $k->total_perangkat ?? 0 }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Data Tidak Ditemukan" description="Tidak ada data GTK yang sesuai filter." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($kinerja->hasPages())<div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $kinerja->links() }}</div>@endif
    </div>
</div>
@endsection
