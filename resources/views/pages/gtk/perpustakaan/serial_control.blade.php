@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ addOpen: false, editOpen: false, editItem: {} }" @keydown.escape.window="addOpen = false; editOpen = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Kelola majalah, koran, jurnal, dan terbitan berkala perpustakaan.</p>
        </div>
        <button type="button" @click="addOpen = true" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Serial</span>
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
                        <th class="px-4 py-3 text-start">Nama Serial</th>
                        <th class="px-4 py-3 text-start">ISSN</th>
                        <th class="px-4 py-3 text-center">Frekuensi</th>
                        <th class="px-4 py-3 text-center">Edisi / Tgl Terbit</th>
                        <th class="px-4 py-3 text-center">Stok</th>
                        <th class="px-4 py-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($serials as $row)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ $row->nama_serial }}</td>
                            <td class="px-4 py-3 font-mono text-gray-500">{{ $row->issn ?: '-' }}</td>
                            <td class="px-4 py-3 text-center"><x-ui.badge variant="light" color="info" size="sm">{{ $row->frekuensi }}</x-ui.badge></td>
                            <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-300">{{ $row->edisi_nomor ?: '-' }} ({{ $row->tgl_terbit ?: '-' }})</td>
                            <td class="px-4 py-3 text-center font-bold">{{ $row->stok }}</td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" @click='editItem = @json($row); editOpen = true' class="rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:border-brand-500 dark:border-gray-700 dark:text-gray-300 cursor-pointer"><x-svg.edit class="size-3.5" /></button>
                                    <form action="{{ url('gtk/perpustakaan/serial-control/delete/' . $row->id) }}" method="POST" onsubmit="return confirm('Hapus terbitan serial ini?');" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-gray-200 p-1.5 text-error-500 hover:bg-error-50 dark:border-gray-700 cursor-pointer"><x-svg.trash class="size-3.5" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">Belum ada data terbitan berkala.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($serials->hasPages())
            <div class="border-t border-gray-100 px-4 py-3 dark:border-gray-800">{{ $serials->links() }}</div>
        @endif
    </div>

    <!-- Modal Tambah -->
    <div x-show="addOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="addOpen = false" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Tambah Terbitan Serial</h3>
            <form action="{{ url('gtk/perpustakaan/serial-control/store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div><label class="block text-xs font-semibold mb-1">Nama Serial *</label><input type="text" name="nama_serial" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div><label class="block text-xs font-semibold mb-1">ISSN</label><input type="text" name="issn" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Frekuensi</label><select name="frekuensi" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"><option value="Harian">Harian</option><option value="Mingguan">Mingguan</option><option value="Bulanan" selected>Bulanan</option><option value="Triwulan">Triwulan</option><option value="Tahunan">Tahunan</option></select></div>
                    <div><label class="block text-xs font-semibold mb-1">Nomor Edisi</label><input type="text" name="edisi_nomor" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Tanggal Terbit</label><input type="date" name="tgl_terbit" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Stok</label><input type="number" name="stok" value="1" min="0" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="editOpen = false" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Edit Terbitan Serial</h3>
            <form :action="'{{ url('gtk/perpustakaan/serial-control/update') }}/' + editItem.id" method="POST" class="space-y-3.5">
                @csrf
                <div><label class="block text-xs font-semibold mb-1">Nama Serial *</label><input type="text" name="nama_serial" x-model="editItem.nama_serial" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div><label class="block text-xs font-semibold mb-1">ISSN</label><input type="text" name="issn" x-model="editItem.issn" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Frekuensi</label><select name="frekuensi" x-model="editItem.frekuensi" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"><option value="Harian">Harian</option><option value="Mingguan">Mingguan</option><option value="Bulanan">Bulanan</option><option value="Triwulan">Triwulan</option><option value="Tahunan">Tahunan</option></select></div>
                    <div><label class="block text-xs font-semibold mb-1">Nomor Edisi</label><input type="text" name="edisi_nomor" x-model="editItem.edisi_nomor" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Tanggal Terbit</label><input type="date" name="tgl_terbit" x-model="editItem.tgl_terbit" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Stok</label><input type="number" name="stok" x-model="editItem.stok" min="0" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
