@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ addOpen: false }" @keydown.escape.window="addOpen = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Catat peminjaman buku anggota (maks {{ $cfg->maks_buku_pinjam ?? 3 }} buku aktif, durasi {{ $cfg->lama_pinjam ?? 7 }} hari).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('gtk/perpustakaan/scan') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                <x-svg.search class="size-4" />
                <span>Scan Barcode</span>
            </a>
            <button type="button" @click="addOpen = true" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                <x-svg.plus class="size-4" />
                <span>Catat Peminjaman</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 p-4 dark:border-gray-800">
            <form action="{{ url('gtk/perpustakaan/pinjam') }}" method="GET" class="flex items-center gap-2">
                <select name="status" onchange="this.form.submit()" class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    <option value="">-- Semua Status --</option>
                    <option value="Dipinjam" @selected($selectedStatus === 'Dipinjam')>Dipinjam</option>
                    <option value="Dikembalikan" @selected($selectedStatus === 'Dikembalikan')>Dikembalikan</option>
                </select>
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
                        <th class="px-4 py-3 text-center">Status &amp; Denda</th>
                        <th class="px-4 py-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($peminjaman as $row)
                        @php $done = strtolower((string) $row->status) === 'dikembalikan'; @endphp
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
                                @if($done)
                                    <x-ui.badge variant="light" color="success" size="sm">Dikembalikan</x-ui.badge>
                                    @if($row->denda > 0)
                                        <div class="mt-0.5 text-[11px] text-gray-500">Denda: Rp {{ number_format($row->denda, 0, ',', '.') }}</div>
                                    @endif
                                @elseif($row->hari_terlambat > 0)
                                    <x-ui.badge variant="light" color="error" size="sm">Terlambat {{ $row->hari_terlambat }} hari</x-ui.badge>
                                    <div class="mt-0.5 text-[11px] font-semibold text-error-600">Rp {{ number_format($row->estimasi_denda, 0, ',', '.') }}</div>
                                @else
                                    <x-ui.badge variant="light" color="warning" size="sm">Dipinjam</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    @if(!$done)
                                        <form action="{{ url('gtk/perpustakaan/kembali/proses/' . $row->id) }}" method="POST" class="inline">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-success-500 px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-success-600 cursor-pointer">Kembalikan</button>
                                        </form>
                                    @endif
                                    <form action="{{ url('gtk/perpustakaan/pinjam/delete/' . $row->id) }}" method="POST" onsubmit="return confirm('Hapus data peminjaman ini?');" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-gray-200 p-1.5 text-error-500 hover:bg-error-50 dark:border-gray-700 cursor-pointer"><x-svg.trash class="size-3.5" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">Belum ada transaksi peminjaman.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($peminjaman->hasPages())
            <div class="border-t border-gray-100 px-4 py-3 dark:border-gray-800">{{ $peminjaman->links() }}</div>
        @endif
    </div>

    <!-- Modal Catat Peminjaman (overflow-visible for searchable selects) -->
    <div x-show="addOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="addOpen = false" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 overflow-visible">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Catat Peminjaman Buku</h3>
                <button type="button" @click="addOpen = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ url('gtk/perpustakaan/pinjam/store') }}" method="POST" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Anggota Peminjam *</label>
                    <x-ui.searchable-select name="anggota_id" :options="$anggotaList" :required="true" placeholder="-- Pilih Anggota --" searchPlaceholder="Ketik nama atau nomor anggota..." />
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Buku (Stok Tersedia) *</label>
                    <x-ui.searchable-select name="buku_id" :options="$bukuList" :required="true" placeholder="-- Pilih Buku --" searchPlaceholder="Ketik judul atau kode buku..." />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label class="block text-xs font-semibold mb-1">Tanggal Pinjam *</label><input type="date" name="tgl_pinjam" value="{{ date('Y-m-d') }}" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Jatuh Tempo *</label><input type="date" name="tgl_kembali_seharusnya" value="{{ $defaultDueDate }}" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                </div>
                <div><label class="block text-xs font-semibold mb-1">Catatan</label><input type="text" name="catatan" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="addOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Peminjaman</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
