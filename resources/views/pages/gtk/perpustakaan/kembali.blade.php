@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Daftar pinjaman aktif dengan kalkulasi otomatis keterlambatan &amp; denda (tarif Rp {{ number_format($cfg->denda_per_hari ?? 500, 0, ',', '.') }}/hari).
            </p>
        </div>
        <a href="{{ url('gtk/perpustakaan/scan') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition">
            <x-svg.search class="size-4" />
            <span>Scan Pengembalian</span>
        </a>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="border-b border-gray-100 p-4 dark:border-gray-800">
            <form action="{{ url('gtk/perpustakaan/kembali') }}" method="GET" class="flex flex-wrap items-center gap-2 max-w-md">
                <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari nama anggota, no. anggota, judul, atau kode buku..."
                       class="h-9 flex-1 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                <button type="submit" class="h-9 rounded-xl bg-brand-500 px-3.5 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Cari</button>
                @if($keyword)
                    <a href="{{ url('gtk/perpustakaan/kembali') }}" class="inline-flex h-9 items-center rounded-xl border border-gray-200 px-3 text-xs text-gray-600 dark:border-gray-700 dark:text-gray-300">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-gray-500 uppercase dark:border-gray-800 dark:bg-gray-900/50">
                        <th class="px-4 py-3 text-start">Peminjam</th>
                        <th class="px-4 py-3 text-start">Judul Buku</th>
                        <th class="px-4 py-3 text-center">Tgl Pinjam</th>
                        <th class="px-4 py-3 text-center">Jatuh Tempo</th>
                        <th class="px-4 py-3 text-center">Keterlambatan &amp; Denda</th>
                        <th class="px-4 py-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($peminjaman as $row)
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900 dark:text-white">{{ $row->nama_anggota ?? '-' }}</div>
                                <div class="text-[11px] font-mono text-gray-400">{{ $row->nomor_anggota ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-800 dark:text-gray-200">{{ $row->judul_buku ?? '-' }}</div>
                                <div class="text-[11px] font-mono text-gray-400">{{ $row->kode_buku ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-300">{{ $row->tgl_pinjam }}</td>
                            <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-300">{{ $row->tgl_kembali_seharusnya }}</td>
                            <td class="px-4 py-3 text-center">
                                @if($row->hari_terlambat > 0)
                                    <x-ui.badge variant="light" color="error" size="sm">Telat {{ $row->hari_terlambat }} hari</x-ui.badge>
                                    <div class="mt-0.5 text-[11px] font-bold text-error-600">Rp {{ number_format($row->estimasi_denda, 0, ',', '.') }}</div>
                                @else
                                    <x-ui.badge variant="light" color="success" size="sm">Tepat Waktu (Rp 0)</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <form action="{{ url('gtk/perpustakaan/kembali/proses/' . $row->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-xl bg-success-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-success-600 cursor-pointer">
                                        <x-svg.check class="size-3.5" />
                                        <span>Proses Kembali</span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">Tidak ada buku yang sedang dipinjam.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($peminjaman->hasPages())
            <div class="border-t border-gray-100 px-4 py-3 dark:border-gray-800">{{ $peminjaman->links() }}</div>
        @endif
    </div>
</div>
@endsection
