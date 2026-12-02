@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $cfg->nama_perpustakaan ?? 'Dashboard Perpustakaan' }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Ringkasan katalog, keanggotaan, sirkulasi peminjaman, keterlambatan &amp; estimasi denda berjalan.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('gtk/perpustakaan/scan') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition">
                <x-svg.search class="size-4" />
                <span>Scan Cepat Barcode</span>
            </a>
            <a href="{{ url('gtk/perpustakaan/pinjam') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                <x-svg.plus class="size-4" />
                <span>Catat Peminjaman</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <!-- 5 Summary Cards -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <a href="{{ url('gtk/perpustakaan/buku') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] transition">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Judul Buku</span>
            <h3 class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total_judul']) }}</h3>
            <span class="mt-1 block text-[11px] text-brand-500">Total {{ number_format($stats['total_eksemplar']) }} eksemplar &rarr;</span>
        </a>
        <a href="{{ url('gtk/perpustakaan/anggota') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] transition">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Anggota Aktif</span>
            <h3 class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['anggota_aktif']) }}</h3>
            <span class="mt-1 block text-[11px] text-brand-500">Kelola anggota &amp; kartu &rarr;</span>
        </a>
        <a href="{{ url('gtk/perpustakaan/pinjam') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03] transition">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Sedang Dipinjam</span>
            <h3 class="mt-1.5 text-2xl font-bold text-warning-600 dark:text-warning-400">{{ number_format($stats['sedang_dipinjam']) }}</h3>
            <span class="mt-1 block text-[11px] text-gray-500">Maks {{ $cfg->maks_buku_pinjam ?? 3 }} buku/anggota</span>
        </a>
        <a href="{{ url('gtk/perpustakaan/kembali') }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs hover:border-error-300 dark:border-gray-800 dark:bg-white/[0.03] transition">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Buku Terlambat</span>
            <h3 class="mt-1.5 text-2xl font-bold text-error-600 dark:text-error-400">{{ number_format($stats['buku_terlambat']) }}</h3>
            <span class="mt-1 block text-[11px] text-error-500">Proses pengembalian &rarr;</span>
        </a>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">Denda Berjalan</span>
            <h3 class="mt-1.5 text-xl font-bold text-error-600 dark:text-error-400">Rp {{ number_format($stats['denda_berjalan'], 0, ',', '.') }}</h3>
            <span class="mt-1 block text-[11px] text-gray-400">Tarif Rp {{ number_format($cfg->denda_per_hari ?? 500, 0, ',', '.') }}/hari</span>
        </div>
    </div>

    <!-- Quick Navigation Links -->
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach([
            ['Katalog Buku', url('gtk/perpustakaan/buku'), 'book'],
            ['Kategori', url('gtk/perpustakaan/kategori'), 'tag'],
            ['Data Anggota', url('gtk/perpustakaan/anggota'), 'users'],
            ['Stock Opname', url('gtk/perpustakaan/stock-opname'), 'check-circle'],
            ['Serial Control', url('gtk/perpustakaan/serial-control'), 'file'],
            ['Pengaturan', url('gtk/perpustakaan/pengaturan'), 'gear'],
        ] as [$lbl, $u, $ic])
            <a href="{{ $u }}" class="flex items-center gap-2.5 rounded-xl border border-gray-200 bg-white px-3.5 py-3 text-xs font-semibold text-gray-700 hover:border-brand-400 hover:text-brand-600 dark:border-gray-800 dark:bg-white/[0.03] dark:text-gray-200 transition">
                <x-dynamic-component :component="'svg.' . $ic" class="size-4 text-brand-500 shrink-0" />
                <span class="truncate">{{ $lbl }}</span>
            </a>
        @endforeach
    </div>

    <!-- Two Columns: Overdue Books & Recent Circulation -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <!-- Overdue -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Buku Terlambat Jatuh Tempo</h3>
                <a href="{{ url('gtk/perpustakaan/kembali') }}" class="text-xs font-semibold text-brand-500 hover:underline">Lihat Semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/75 text-gray-500 dark:border-gray-800 dark:bg-gray-900/50">
                            <th class="px-4 py-3 text-start">Peminjam</th>
                            <th class="px-4 py-3 text-start">Judul Buku</th>
                            <th class="px-4 py-3 text-center">Telat</th>
                            <th class="px-4 py-3 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($overdueList as $item)
                            <tr>
                                <td class="px-4 py-3 font-semibold text-gray-800 dark:text-white">{{ $item->nama_anggota }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $item->judul_buku }}</td>
                                <td class="px-4 py-3 text-center">
                                    <x-ui.badge variant="light" color="error" size="sm">{{ $item->hari_terlambat }} hr (Rp {{ number_format($item->estimasi_denda, 0, ',', '.') }})</x-ui.badge>
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <form action="{{ url('gtk/perpustakaan/kembali/proses/' . $item->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg bg-success-500 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-success-600 cursor-pointer">Kembali</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Tidak ada buku yang terlambat dikembalikan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Loans -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Sirkulasi Terbaru</h3>
                <a href="{{ url('gtk/perpustakaan/laporan') }}" class="text-xs font-semibold text-brand-500 hover:underline">Laporan Lengkap</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/75 text-gray-500 dark:border-gray-800 dark:bg-gray-900/50">
                            <th class="px-4 py-3 text-start">Anggota</th>
                            <th class="px-4 py-3 text-start">Buku</th>
                            <th class="px-4 py-3 text-center">Tgl Pinjam</th>
                            <th class="px-4 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($recentLoans as $loan)
                            @php $done = strtolower((string) $loan->status) === 'dikembalikan'; @endphp
                            <tr>
                                <td class="px-4 py-3 font-semibold text-gray-800 dark:text-white">{{ $loan->nama_anggota ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $loan->judul_buku ?? '-' }}</td>
                                <td class="px-4 py-3 text-center text-gray-500">{{ $loan->tgl_pinjam }}</td>
                                <td class="px-4 py-3 text-center">
                                    <x-ui.badge variant="light" :color="$done ? 'success' : 'warning'" size="sm">{{ $loan->status }}</x-ui.badge>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">Belum ada transaksi sirkulasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
