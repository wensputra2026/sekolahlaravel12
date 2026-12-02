@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ addOpen: false, stokMap: @js($stokMap), selectedBukuId: '', stokFisik: 0 }" @keydown.escape.window="addOpen = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Pemeriksaan kesesuaian stok fisik rak dengan stok sistem katalog.</p>
        </div>
        <button type="button" @click="addOpen = true" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Catat Stock Opname</span>
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-gray-500 uppercase dark:border-gray-800 dark:bg-gray-900/50">
                        <th class="px-4 py-3 text-start">Tanggal Cek</th>
                        <th class="px-4 py-3 text-start">Judul Buku</th>
                        <th class="px-4 py-3 text-center">Stok Sistem</th>
                        <th class="px-4 py-3 text-center">Stok Fisik</th>
                        <th class="px-4 py-3 text-center">Selisih</th>
                        <th class="px-4 py-3 text-start">Keterangan</th>
                        <th class="px-4 py-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($opname as $row)
                        <tr>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $row->tgl_check }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900 dark:text-white">{{ $row->judul_buku ?? '-' }}</div>
                                <div class="text-[11px] font-mono text-gray-400">{{ $row->kode_buku ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-center font-semibold">{{ $row->stok_sistem }}</td>
                            <td class="px-4 py-3 text-center font-semibold">{{ $row->stok_fisik }}</td>
                            <td class="px-4 py-3 text-center">
                                <x-ui.badge variant="light" :color="$row->selisih == 0 ? 'success' : 'error'" size="sm">{{ $row->selisih > 0 ? '+' . $row->selisih : $row->selisih }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-gray-500">{{ $row->keterangan ?: '-' }}</td>
                            <td class="px-4 py-3 text-end">
                                <form action="{{ url('gtk/perpustakaan/stock-opname/delete/' . $row->id) }}" method="POST" onsubmit="return confirm('Hapus riwayat opname ini?');" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-gray-200 p-1.5 text-error-500 hover:bg-error-50 dark:border-gray-700 cursor-pointer"><x-svg.trash class="size-3.5" /></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-gray-400">Belum ada catatan stock opname.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($opname->hasPages())
            <div class="border-t border-gray-100 px-4 py-3 dark:border-gray-800">{{ $opname->links() }}</div>
        @endif
    </div>

    <!-- Modal Catat Stock Opname -->
    <div x-show="addOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="addOpen = false" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 overflow-visible">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Catat Stock Opname Buku</h3>
                <button type="button" @click="addOpen = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ url('gtk/perpustakaan/stock-opname/store') }}" method="POST" class="p-5 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Pilih Buku *</label>
                    <x-ui.searchable-select name="buku_id" :options="$bukuOpts" :required="true" placeholder="-- Pilih Buku --" searchPlaceholder="Ketik judul atau kode buku..." />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label class="block text-xs font-semibold mb-1">Stok Fisik Ditemukan *</label><input type="number" name="stok_fisik" x-model="stokFisik" min="0" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Tanggal Cek *</label><input type="date" name="tgl_check" value="{{ date('Y-m-d') }}" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                </div>
                <div><label class="block text-xs font-semibold mb-1">Keterangan</label><input type="text" name="keterangan" placeholder="Contoh: 1 buku rusak / hilang" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <label class="flex items-center gap-2 text-xs font-medium"><input type="checkbox" name="sync_stok" value="1" class="size-4 rounded"> <span>Sesuaikan stok katalog buku dengan stok fisik</span></label>
                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="addOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Opname</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
