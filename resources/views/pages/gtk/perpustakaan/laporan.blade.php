@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Rekap transaksi peminjaman, pengembalian &amp; total denda perpustakaan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('gtk/perpustakaan/laporan/excel') . (request()->getQueryString() ? '?' . request()->getQueryString() : '') }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-success-200 bg-success-50 px-3.5 py-2 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
                <x-svg.download class="size-3.5" />
                <span>Export Excel</span>
            </a>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 cursor-pointer">
                <x-svg.printer class="size-3.5" />
                <span>Cetak</span>
            </button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs text-gray-500">Total Judul Buku</span>
            <h4 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['total_judul']) }}</h4>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs text-gray-500">Transaksi (Filter)</span>
            <h4 class="mt-1 text-2xl font-bold text-brand-500">{{ number_format($summary['total_transaksi']) }}</h4>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs text-gray-500">Sudah Kembali</span>
            <h4 class="mt-1 text-2xl font-bold text-success-600">{{ number_format($summary['sudah_kembali']) }}</h4>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs text-gray-500">Total Denda</span>
            <h4 class="mt-1 text-2xl font-bold text-error-600">Rp {{ number_format($summary['total_denda'], 0, ',', '.') }}</h4>
        </div>
    </div>

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <!-- Date & Status Filter -->
        <div class="border-b border-gray-100 p-4 dark:border-gray-800 print:hidden">
            <form action="{{ url('gtk/perpustakaan/laporan') }}" method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-4 items-end">
                <div><label class="block text-[11px] font-semibold mb-1">Tanggal Awal</label><input type="date" name="tgl_awal" value="{{ $tglAwal }}" class="h-9 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"></div>
                <div><label class="block text-[11px] font-semibold mb-1">Tanggal Akhir</label><input type="date" name="tgl_akhir" value="{{ $tglAkhir }}" class="h-9 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white"></div>
                <div>
                    <label class="block text-[11px] font-semibold mb-1">Status</label>
                    <select name="status" class="h-9 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="">-- Semua Status --</option>
                        <option value="Dipinjam" @selected($selectedStatus === 'Dipinjam')>Dipinjam</option>
                        <option value="Dikembalikan" @selected($selectedStatus === 'Dikembalikan')>Dikembalikan</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="h-9 flex-1 rounded-xl bg-brand-500 px-3 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Tampilkan</button>
                    @if($tglAwal || $tglAkhir || $selectedStatus)
                        <a href="{{ url('gtk/perpustakaan/laporan') }}" class="inline-flex h-9 items-center rounded-xl border border-gray-200 px-3 text-xs text-gray-600 dark:border-gray-700 dark:text-gray-300">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-gray-500 uppercase dark:border-gray-800 dark:bg-gray-900/50">
                        <th class="px-4 py-3 text-start">Tgl Pinjam</th>
                        <th class="px-4 py-3 text-start">Anggota</th>
                        <th class="px-4 py-3 text-start">Judul Buku</th>
                        <th class="px-4 py-3 text-center">Jatuh Tempo</th>
                        <th class="px-4 py-3 text-center">Tgl Kembali</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-end">Denda</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($rows as $row)
                        @php $done = strtolower((string) $row->status) === 'dikembalikan'; @endphp
                        <tr>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $row->tgl_pinjam }}</td>
                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ $row->nama_anggota ?? '-' }}</td>
                            <td class="px-4 py-3 text-gray-700 dark:text-gray-300">{{ $row->judul_buku ?? '-' }}</td>
                            <td class="px-4 py-3 text-center text-gray-500">{{ $row->tgl_kembali_seharusnya }}</td>
                            <td class="px-4 py-3 text-center text-gray-500">{{ $row->tgl_kembali_aktual ?: '-' }}</td>
                            <td class="px-4 py-3 text-center"><x-ui.badge variant="light" :color="$done ? 'success' : 'warning'" size="sm">{{ $row->status }}</x-ui.badge></td>
                            <td class="px-4 py-3 text-end font-semibold">Rp {{ number_format((float) ($row->denda ?? 0), 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-gray-400">Tidak ada data transaksi pada rentang filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->hasPages())
            <div class="border-t border-gray-100 px-4 py-3 dark:border-gray-800 print:hidden">{{ $rows->links() }}</div>
        @endif
    </div>
</div>
@endsection
