@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addOpen: false,
    importOpen: false,
    editOpen: false,
    editItem: {},
    openEdit(item) {
        this.editItem = Object.assign({}, item);
        this.editOpen = true;
    }
}" @keydown.escape.window="addOpen = false; importOpen = false; editOpen = false">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Kelola koleksi buku, ISBN, kategori, lokasi rak, stok, dan impor Excel massal.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ url('gtk/perpustakaan/buku/download_template') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                <x-svg.download class="size-3.5" />
                <span>Template Excel</span>
            </a>
            <button type="button" @click="importOpen = true" class="inline-flex items-center gap-1.5 rounded-xl border border-success-200 bg-success-50 px-3 py-2 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300 cursor-pointer">
                <x-svg.upload class="size-3.5" />
                <span>Import Excel</span>
            </button>
            <button type="button" @click="addOpen = true" class="inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                <x-svg.plus class="size-4" />
                <span>Tambah Buku</span>
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    @php
        $katOptions = $kategoriList->map(fn ($k) => ['value' => (string) $k->id, 'label' => $k->nama_kategori])->all();
    @endphp

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <!-- Filter Bar -->
        <div class="border-b border-gray-100 p-4 dark:border-gray-800">
            <form action="{{ url('gtk/perpustakaan/buku') }}" method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-12 items-center">
                <div class="sm:col-span-5">
                    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari judul, kode buku, penulis, atau ISBN..."
                           class="h-9 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <div class="sm:col-span-3">
                    <x-ui.searchable-select name="kategori_id" size="sm" :options="$katOptions" :selected="$selectedKategori" :autoSubmit="true" placeholder="-- Semua Kategori --" searchPlaceholder="Cari kategori..." />
                </div>
                <div class="sm:col-span-2">
                    <select name="kondisi" onchange="this.form.submit()" class="h-9 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">-- Semua Kondisi --</option>
                        @foreach(['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'] as $kd)
                            <option value="{{ $kd }}" @selected($selectedKondisi === $kd)>{{ $kd }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2 flex items-center gap-2">
                    <button type="submit" class="h-9 flex-1 rounded-xl bg-brand-500 px-3 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Cari</button>
                    @if($keyword || $selectedKategori || $selectedKondisi)
                        <a href="{{ url('gtk/perpustakaan/buku') }}" class="inline-flex h-9 items-center rounded-xl border border-gray-200 px-3 text-xs text-gray-600 dark:border-gray-700 dark:text-gray-300">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/75 text-gray-500 uppercase dark:border-gray-800 dark:bg-gray-900/50">
                        <th class="px-4 py-3 text-center w-12">No</th>
                        <th class="px-4 py-3 text-center w-14">Cover</th>
                        <th class="px-4 py-3 text-start">Kode / ISBN</th>
                        <th class="px-4 py-3 text-start">Judul &amp; Penulis</th>
                        <th class="px-4 py-3 text-start">Kategori</th>
                        <th class="px-4 py-3 text-start">Penerbit / Thn</th>
                        <th class="px-4 py-3 text-center">Rak</th>
                        <th class="px-4 py-3 text-center">Stok</th>
                        <th class="px-4 py-3 text-center">Kondisi</th>
                        <th class="px-4 py-3 text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @php $no = ($buku->firstItem() ?? 1); @endphp
                    @forelse($buku as $row)
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-3 text-center text-gray-500">{{ $no++ }}</td>
                            <td class="px-4 py-3 text-center">
                                @if(!empty($row->cover) && file_exists(public_path('uploads/perpustakaan/' . $row->cover)))
                                    <img src="{{ asset('uploads/perpustakaan/' . $row->cover) }}" alt="Cover" class="mx-auto h-11 w-8 rounded object-cover border border-gray-200 dark:border-gray-700">
                                @else
                                    <span class="mx-auto flex h-11 w-8 items-center justify-center rounded border border-gray-200 bg-gray-50 text-gray-400 dark:border-gray-700 dark:bg-gray-800">
                                        <x-svg.book class="size-4" />
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $row->kode_buku }}</div>
                                @if($row->isbn)<div class="text-gray-400">ISBN: {{ $row->isbn }}</div>@endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-gray-900 dark:text-white">{{ $row->judul }}</div>
                                <div class="text-[11px] text-gray-500">{{ $row->penulis ?: '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge variant="light" color="brand" size="sm">{{ $row->nama_kategori ?: 'Umum' }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $row->penerbit ?: '-' }} ({{ $row->tahun_terbit ?: '-' }})</td>
                            <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-300">{{ $row->rak ?: '-' }}</td>
                            <td class="px-4 py-3 text-center">
                                <x-ui.badge variant="light" :color="$row->stok > 0 ? 'success' : 'error'" size="sm">{{ $row->stok }}</x-ui.badge>
                            </td>
                            <td class="px-4 py-3 text-center">{{ $row->kondisi ?: 'Baik' }}</td>
                            <td class="px-4 py-3 text-end">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button" @click='openEdit(@json($row))' class="rounded-lg border border-gray-200 p-1.5 text-gray-600 hover:border-brand-500 hover:text-brand-500 dark:border-gray-700 dark:text-gray-300 cursor-pointer"><x-svg.edit class="size-3.5" /></button>
                                    <form action="{{ url('gtk/perpustakaan/buku/delete/' . $row->id) }}" method="POST" onsubmit="return confirm('Hapus buku ini?');" class="inline">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-gray-200 p-1.5 text-error-500 hover:bg-error-50 dark:border-gray-700 cursor-pointer"><x-svg.trash class="size-3.5" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-4 py-10 text-center text-gray-400">Belum ada data buku.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($buku->hasPages())
            <div class="border-t border-gray-100 px-4 py-3 dark:border-gray-800">{{ $buku->links() }}</div>
        @endif
    </div>

    <!-- Modal Tambah Buku -->
    <div x-show="addOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="addOpen = false" class="w-full max-w-2xl rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 overflow-visible">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Tambah Buku Baru</h3>
                <button type="button" @click="addOpen = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ url('gtk/perpustakaan/buku/store') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label class="block text-xs font-semibold mb-1">Kode Buku *</label><input type="text" name="kode_buku" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Kategori</label><x-ui.searchable-select name="kategori_id" size="sm" :options="$katOptions" placeholder="-- Pilih Kategori --" /></div>
                    <div class="sm:col-span-2"><label class="block text-xs font-semibold mb-1">Judul Buku *</label><input type="text" name="judul" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Penulis</label><input type="text" name="penulis" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Penerbit</label><input type="text" name="penerbit" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Tahun Terbit</label><input type="number" name="tahun_terbit" value="{{ date('Y') }}" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">ISBN</label><input type="text" name="isbn" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Jumlah Stok *</label><input type="number" name="stok" value="1" min="0" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Lokasi Rak</label><input type="text" name="rak" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div class="sm:col-span-2"><label class="block text-xs font-semibold mb-1">Cover Buku (Opsional)</label><input type="file" name="cover" accept="image/*" class="block w-full text-xs text-gray-500 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600"></div>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="addOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Simpan Buku</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Buku -->
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="editOpen = false" class="w-full max-w-2xl rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Edit Data Buku</h3>
                <button type="button" @click="editOpen = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form :action="'{{ url('gtk/perpustakaan/buku/update') }}/' + editItem.id" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label class="block text-xs font-semibold mb-1">Kode Buku *</label><input type="text" name="kode_buku" x-model="editItem.kode_buku" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kategori</label>
                        <select name="kategori_id" x-model="editItem.kategori_id" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($kategoriList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama_kategori }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2"><label class="block text-xs font-semibold mb-1">Judul Buku *</label><input type="text" name="judul" x-model="editItem.judul" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Penulis</label><input type="text" name="penulis" x-model="editItem.penulis" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Penerbit</label><input type="text" name="penerbit" x-model="editItem.penerbit" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Tahun Terbit</label><input type="number" name="tahun_terbit" x-model="editItem.tahun_terbit" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">ISBN</label><input type="text" name="isbn" x-model="editItem.isbn" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Stok *</label><input type="number" name="stok" x-model="editItem.stok" min="0" required class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div><label class="block text-xs font-semibold mb-1">Rak</label><input type="text" name="rak" x-model="editItem.rak" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white"></div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kondisi</label>
                        <select name="kondisi" x-model="editItem.kondisi" class="h-10 w-full rounded-xl border border-gray-200 px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach(['Baik', 'Rusak Ringan', 'Rusak Berat', 'Hilang'] as $kd)
                                <option value="{{ $kd }}">{{ $kd }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Ganti Cover Buku (Opsional)</label>
                        <input type="file" name="cover" accept="image/*" class="block w-full text-xs text-gray-500 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="editOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Perbarui</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Import Excel Buku (CI4 Parity) -->
    <div x-show="importOpen" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/60 p-4 backdrop-blur-xs">
        <div @click.outside="importOpen = false" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-100 bg-brand-500 px-5 py-4 text-white dark:border-gray-800">
                <h3 class="text-base font-bold">Import Data Buku</h3>
                <button type="button" @click="importOpen = false" class="text-white/80 hover:text-white cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ url('gtk/perpustakaan/buku/import') }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4">
                @csrf
                <div class="rounded-xl border border-warning-200 bg-warning-50 p-4 text-xs text-warning-900 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-200 space-y-2">
                    <div class="flex items-center gap-1.5 font-bold">
                        <x-svg.alert class="size-4 text-warning-600" />
                        <span>Petunjuk Import:</span>
                    </div>
                    <ul class="list-disc ps-5 space-y-1">
                        <li>Format file harus <strong>.xlsx</strong> atau <strong>.xls</strong></li>
                        <li>Gunakan layout kolom:
                            <div class="mt-0.5 font-medium">1. Kode Buku, 2. Judul, 3. Pengarang, 4. Penerbit, 5. Tahun Terbit, 6. ISBN, 7. Jumlah, 8. Kondisi, 9. Nama Kategori, 10. Keterangan</div>
                        </li>
                        <li>Jika kategori tidak ditemukan di sistem, akan otomatis dibuat baru.</li>
                    </ul>
                    <div class="pt-1">
                        <a href="{{ url('gtk/perpustakaan/buku/download_template') }}"
                           class="inline-flex items-center gap-1.5 rounded-lg bg-success-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-success-700 transition">
                            <x-svg.download class="size-3.5" />
                            <span>Download Template Excel</span>
                        </a>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">Pilih File Excel</label>
                    <input type="file" name="file" accept=".xlsx,.xls" required
                           class="block w-full rounded-xl border border-gray-200 p-2 text-xs text-gray-600 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:text-gray-300">
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" @click="importOpen = false" class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Mulai Import</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
