@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    editId: null,
    editTitle: '',
    editDesc: '',
    editAccess: 'Public',
    editStatus: 'Active',
    startEdit(d) {
        this.editId = d.id;
        this.editTitle = d.title || '';
        this.editDesc = d.description || '';
        this.editAccess = d.access === 'Private' ? 'Private' : 'Public';
        this.editStatus = (d.status === 'Inactive') ? 'Inactive' : 'Active';
        this.editModal = true;
    }
}" @keydown.escape.window="addModal = false; editModal = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Pusat Unduhan &amp; Dokumen</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola dokumen resmi, brosur, edaran, dan berkas publik untuk diunduh.</p>
        </div>
        <button type="button" @click="addModal = true" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Unggah Dokumen</span>
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Daftar Dokumen</h3>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $downloads->total() }}</span>
            </div>
            <form method="GET" action="{{ route('admin.download.index') }}" class="flex items-center gap-2">
                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari dokumen..."
                        class="h-9 w-56 rounded-xl border border-gray-200 bg-white ps-3.5 pe-9 text-xs text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" />
                    <button type="submit" class="absolute inset-y-0 end-0 flex items-center pe-3 text-gray-400 hover:text-brand-500 cursor-pointer">
                        <x-svg.search class="size-3.5" />
                    </button>
                </div>
                @if(!empty($keyword))
                    <a href="{{ route('admin.download.index') }}" class="inline-flex h-9 items-center rounded-xl border border-gray-200 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                        <th class="py-3 px-4 text-center w-12">No</th>
                        <th class="py-3 px-4 text-start">Judul Dokumen</th>
                        <th class="py-3 px-4 text-center">Tipe / Ukuran</th>
                        <th class="py-3 px-4 text-center">Akses</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Diunduh</th>
                        <th class="py-3 px-4 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($downloads as $idx => $d)
                        @php $isActive = in_array(strtolower((string) ($d->status ?? 'Active')), ['active', 'aktif', '1'], true); @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                            <td class="py-3 px-4 text-center text-gray-400">{{ $downloads->firstItem() + $idx }}</td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $d->title }}</div>
                                <div class="text-[11px] text-gray-400">{{ $d->file }}</div>
                            </td>
                            <td class="py-3 px-4 text-center text-xs text-gray-500">{{ $d->type ?: 'FILE' }} {{ $d->size ? '('.$d->size.')' : '' }}</td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ ($d->access ?? 'Public') === 'Private' ? 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300' : 'bg-blue-light-50 text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300' }}">
                                    {{ $d->access ?: 'Public' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $isActive ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                    {{ $isActive ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center font-mono text-gray-600 dark:text-gray-300">{{ number_format($d->download_count ?? 0) }}</td>
                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button" @click="startEdit(@js(['id' => $d->id, 'title' => $d->title, 'description' => $d->description, 'access' => $d->access ?? 'Public', 'status' => $isActive ? 'Active' : 'Inactive']))"
                                        title="Edit" class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-warning-600 hover:bg-warning-50 dark:border-gray-700 dark:bg-gray-800 dark:text-warning-400 cursor-pointer">
                                        <x-svg.pencil class="size-4" />
                                    </button>
                                    <form action="{{ route('admin.download.delete', $d->id) }}" method="POST" class="inline" onsubmit="return confirm('Hapus dokumen ini?')">
                                        @csrf
                                        <button type="submit" title="Hapus" class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 dark:text-error-400 cursor-pointer">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12"><x-common.empty-state title="Belum Ada Dokumen" description="Unggah file resmi untuk ditampilkan di halaman Unduhan." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($downloads->hasPages())
            <div class="border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">{{ $downloads->links() }}</div>
        @endif
    </div>

    {{-- Modal Tambah --}}
    <div x-cloak x-show="addModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Unggah Dokumen Baru</h3>
            <form action="{{ route('admin.download.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Dokumen *</label>
                    <input type="text" name="title" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Pilih Berkas (maks 20MB) *</label>
                    <input type="file" name="file" required class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Akses</label>
                        <select name="access" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Public">Public</option>
                            <option value="Private">Private</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Status</label>
                        <select name="status" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Keterangan</label>
                    <textarea name="description" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Unggah</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit --}}
    <div x-cloak x-show="editModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Edit Dokumen</h3>
            <form :action="'{{ url('/admin/download/update') }}/' + editId" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Dokumen *</label>
                    <input type="text" name="title" x-model="editTitle" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Ganti Berkas (Opsional)</label>
                    <input type="file" name="file" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Akses</label>
                        <select name="access" x-model="editAccess" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Public">Public</option>
                            <option value="Private">Private</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Status</label>
                        <select name="status" x-model="editStatus" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Keterangan</label>
                    <textarea name="description" x-model="editDesc" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
