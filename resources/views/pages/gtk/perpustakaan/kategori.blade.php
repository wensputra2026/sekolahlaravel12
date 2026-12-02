@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ addOpen: false, editOpen: false, editItem: {} }" @keydown.escape.window="addOpen = false; editOpen = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Kelola pengelompokan kategori koleksi buku perpustakaan.</p>
        </div>
        <button type="button" @click="addOpen = true" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Kategori</span>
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
                        <th class="px-5 py-3.5 text-start w-16">No</th>
                        <th class="px-5 py-3.5 text-start">Nama Kategori</th>
                        <th class="px-5 py-3.5 text-center">Jumlah Judul Buku</th>
                        <th class="px-5 py-3.5 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($kategori as $idx => $row)
                        <tr>
                            <td class="px-5 py-3.5 text-gray-500">{{ ($kategori->firstItem() ?? 1) + $idx }}</td>
                            <td class="px-5 py-3.5 font-semibold text-gray-900 dark:text-white">{{ $row->nama_kategori }}</td>
                            <td class="px-5 py-3.5 text-center"><x-ui.badge variant="light" color="brand" size="sm">{{ $row->jumlah_buku }}</x-ui.badge></td>
                            <td class="px-5 py-3.5 text-end">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" @click='editItem = @json($row); editOpen = true' class="rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:border-brand-500 dark:border-gray-700 dark:text-gray-300 cursor-pointer"><x-svg.edit class="size-3.5" /></button>
                                    <form action="{{ url('gtk/perpustakaan/kategori/delete/' . $row->id) }}" method="POST" onsubmit="return confirm('Hapus kategori ini?');" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-gray-200 p-1.5 text-error-500 hover:bg-error-50 dark:border-gray-700 cursor-pointer"><x-svg.trash class="size-3.5" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-gray-400">Belum ada kategori buku.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah -->
    <div x-show="addOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="addOpen = false" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Tambah Kategori Buku</h3>
            <form action="{{ url('gtk/perpustakaan/kategori/store') }}" method="POST" class="space-y-4">
                @csrf
                <div><label class="block text-xs font-semibold mb-1">Nama Kategori *</label><input type="text" name="nama_kategori" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="addOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit -->
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="editOpen = false" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <h3 class="text-base font-bold text-gray-900 dark:text-white mb-4">Edit Kategori Buku</h3>
            <form :action="'{{ url('gtk/perpustakaan/kategori/update') }}/' + editItem.id" method="POST" class="space-y-4">
                @csrf
                <div><label class="block text-xs font-semibold mb-1">Nama Kategori *</label><input type="text" name="nama_kategori" x-model="editItem.nama_kategori" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="editOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Perbarui</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
