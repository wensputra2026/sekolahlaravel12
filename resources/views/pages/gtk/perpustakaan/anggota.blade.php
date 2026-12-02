@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ addOpen: false, editOpen: false, editItem: {} }" @keydown.escape.window="addOpen = false; editOpen = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Kelola anggota perpustakaan (Siswa, GTK &amp; Umum) serta cetak kartu anggota ber-barcode.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ url('gtk/perpustakaan/anggota/sync') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-success-200 bg-success-50 px-3.5 py-2 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300 cursor-pointer">
                    <x-svg.history class="size-3.5" />
                    <span>Sinkron Siswa &amp; GTK</span>
                </button>
            </form>
            <button type="button" @click="addOpen = true" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                <x-svg.plus class="size-4" />
                <span>Tambah Anggota</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="border-b border-gray-100 p-4 dark:border-gray-800">
            <form action="{{ url('gtk/perpustakaan/anggota') }}" method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-12 items-center">
                <div class="sm:col-span-6">
                    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari nomor anggota atau nama..."
                           class="h-9 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <div class="sm:col-span-3">
                    <select name="tipe" onchange="this.form.submit()" class="h-9 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">-- Semua Tipe --</option>
                        @foreach(['Siswa', 'GTK', 'Umum'] as $tp)
                            <option value="{{ $tp }}" @selected($selectedTipe === $tp)>{{ $tp }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3 flex items-center gap-2">
                    <button type="submit" class="h-9 flex-1 rounded-xl bg-brand-500 px-3 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Cari</button>
                    @if($keyword || $selectedTipe)
                        <a href="{{ url('gtk/perpustakaan/anggota') }}" class="inline-flex h-9 items-center rounded-xl border border-gray-200 px-3 text-xs text-gray-600 dark:border-gray-700 dark:text-gray-300">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-gray-500 uppercase dark:border-gray-800 dark:bg-gray-900/50">
                        <th class="px-4 py-3 text-start">No. Anggota</th>
                        <th class="px-4 py-3 text-start">Nama Anggota</th>
                        <th class="px-4 py-3 text-center">Tipe</th>
                        <th class="px-4 py-3 text-start">Telepon</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($anggota as $row)
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3 font-mono font-bold text-gray-900 dark:text-white">{{ $row->nomor_anggota }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900 dark:text-white">{{ $row->nama }}</div>
                                @if($row->alamat)<div class="text-[11px] text-gray-400 truncate max-w-xs">{{ $row->alamat }}</div>@endif
                            </td>
                            <td class="px-4 py-3 text-center"><x-ui.badge variant="light" color="info" size="sm">{{ $row->tipe_anggota }}</x-ui.badge></td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $row->telepon ?: '-' }}</td>
                            <td class="px-4 py-3 text-center"><x-ui.badge variant="light" :color="$row->is_active ? 'success' : 'error'" size="sm">{{ $row->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.badge></td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ url('gtk/perpustakaan/anggota/card/' . $row->id) }}" target="_blank" title="Cetak Kartu"
                                       class="inline-flex items-center gap-1 rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1.5 text-[11px] font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300">
                                        <x-svg.printer class="size-3.5" />
                                        <span>Kartu</span>
                                    </a>
                                    <button type="button" @click='editItem = @json($row); editOpen = true' class="rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:border-brand-500 dark:border-gray-700 dark:text-gray-300 cursor-pointer"><x-svg.edit class="size-3.5" /></button>
                                    <form action="{{ url('gtk/perpustakaan/anggota/delete/' . $row->id) }}" method="POST" onsubmit="return confirm('Hapus anggota ini?');" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-gray-200 p-1.5 text-error-500 hover:bg-error-50 dark:border-gray-700 cursor-pointer"><x-svg.trash class="size-3.5" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-gray-400">Belum ada anggota perpustakaan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($anggota->hasPages())
            <div class="border-t border-gray-100 px-4 py-3 dark:border-gray-800">{{ $anggota->links() }}</div>
        @endif
    </div>

    <!-- Modal Tambah -->
    <div x-show="addOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="addOpen = false" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Tambah Anggota Perpustakaan</h3>
            <form action="{{ url('gtk/perpustakaan/anggota/store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div><label class="block text-xs font-semibold mb-1">Nomor Anggota *</label><input type="text" name="nomor_anggota" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <div><label class="block text-xs font-semibold mb-1">Nama Lengkap *</label><input type="text" name="nama" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <div><label class="block text-xs font-semibold mb-1">Tipe Anggota</label><select name="tipe_anggota" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"><option value="Siswa">Siswa</option><option value="GTK">GTK</option><option value="Umum">Umum</option></select></div>
                <div><label class="block text-xs font-semibold mb-1">Telepon</label><input type="text" name="telepon" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <div><label class="block text-xs font-semibold mb-1">Alamat</label><textarea name="alamat" rows="2" class="w-full rounded-xl border border-gray-200 p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea></div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="editOpen = false" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Edit Anggota Perpustakaan</h3>
            <form :action="'{{ url('gtk/perpustakaan/anggota/update') }}/' + editItem.id" method="POST" class="space-y-3.5">
                @csrf
                <div><label class="block text-xs font-semibold mb-1">Nomor Anggota *</label><input type="text" name="nomor_anggota" x-model="editItem.nomor_anggota" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <div><label class="block text-xs font-semibold mb-1">Nama Lengkap *</label><input type="text" name="nama" x-model="editItem.nama" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <div><label class="block text-xs font-semibold mb-1">Tipe Anggota</label><select name="tipe_anggota" x-model="editItem.tipe_anggota" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"><option value="Siswa">Siswa</option><option value="GTK">GTK</option><option value="Umum">Umum</option></select></div>
                <div><label class="block text-xs font-semibold mb-1">Telepon</label><input type="text" name="telepon" x-model="editItem.telepon" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <div><label class="block text-xs font-semibold mb-1">Alamat</label><textarea name="alamat" x-model="editItem.alamat" rows="2" class="w-full rounded-xl border border-gray-200 p-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea></div>
                <label class="flex items-center gap-2 text-xs font-medium"><input type="checkbox" name="is_active" value="1" :checked="editItem.is_active == 1" class="size-4 rounded"> <span>Anggota Aktif</span></label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
