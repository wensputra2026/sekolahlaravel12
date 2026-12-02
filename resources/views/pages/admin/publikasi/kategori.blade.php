@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    modalOpen: false,
    isEdit: false,
    editId: null,
    form: { name: '', description: '' },
    openCreate() {
        this.isEdit = false;
        this.editId = null;
        this.form = { name: '', description: '' };
        this.modalOpen = true;
    },
    openEdit(cat) {
        this.isEdit = true;
        this.editId = cat.id;
        this.form = { name: cat.name || '', description: cat.description || '' };
        this.modalOpen = true;
    },
    get formAction() {
        return this.isEdit
            ? '{{ url('admin/kategori/update') }}/' + this.editId
            : '{{ url('admin/kategori/store') }}';
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Kategori Berita &amp; Halaman</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Pengelompokan artikel, publikasi, dan berita sekolah ({{ number_format($categories->total()) }} kategori).</p>
        </div>
        <button type="button" @click="openCreate()" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Kategori</span>
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="px-4 py-4 sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <form action="{{ url('admin/kategori') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
                <div class="relative flex-1 sm:flex-none sm:w-72">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari kategori atau slug..."
                        class="h-9 w-full rounded-xl border border-gray-200 bg-gray-50/60 ps-9 pe-3 text-xs text-gray-800 placeholder-gray-400 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    <span class="absolute inset-y-0 start-0 flex items-center ps-3 text-gray-400">
                        <x-svg.search class="size-3.5" />
                    </span>
                </div>
                <button type="submit" class="h-9 rounded-xl bg-gray-100 px-3.5 text-xs font-semibold text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 transition cursor-pointer">Cari</button>
                @if(!empty($keyword))
                    <a href="{{ url('admin/kategori') }}" class="h-9 inline-flex items-center px-2.5 text-xs font-semibold text-gray-500 hover:text-gray-800">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/30 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 text-start">Nama Kategori</th>
                        <th class="py-3.5 px-4 text-center w-36">Jumlah Posting</th>
                        <th class="py-3.5 px-4 text-start">Slug</th>
                        <th class="py-3.5 px-4 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($categories as $idx => $cat)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                            <td class="py-3 px-4 text-center text-gray-400 font-medium">{{ $categories->firstItem() + $idx }}</td>
                            <td class="py-3 px-4">
                                <div class="font-semibold text-gray-800 dark:text-white">{{ $cat->name }}</div>
                                @if(!empty($cat->description))
                                    <div class="text-xs text-gray-400 line-clamp-1 mt-0.5">{{ $cat->description }}</div>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center rounded-full bg-brand-50 px-3 py-0.5 text-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                                    {{ number_format($cat->post_count ?? 0) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-brand-600 dark:text-brand-400 italic">{{ $cat->slug }}</td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" @click="openEdit(@js(['id' => $cat->id, 'name' => $cat->name, 'description' => $cat->description]))"
                                        class="flex size-8 items-center justify-center rounded-lg bg-warning-50 text-warning-600 hover:bg-warning-100 dark:bg-warning-500/15 dark:text-warning-400 transition cursor-pointer" title="Edit">
                                        <x-svg.edit class="size-4" />
                                    </button>
                                    <form action="{{ url('admin/kategori/delete/' . $cat->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus kategori ini?')">
                                        @csrf
                                        <button type="submit" class="flex size-8 items-center justify-center rounded-lg bg-error-50 text-error-600 hover:bg-error-100 dark:bg-error-500/15 dark:text-error-400 transition cursor-pointer" title="Hapus">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-12"><x-common.empty-state title="Belum Ada Kategori" description="Data kategori belum tersedia." icon="list" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($categories->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">{{ $categories->links() }}</div>
        @endif
    </div>

    <!-- Modal Tambah / Edit Kategori -->
    <div x-cloak x-show="modalOpen" @keydown.escape.window="modalOpen = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="modalOpen = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4" x-text="isEdit ? 'Edit Kategori' : 'Tambah Kategori Baru'"></h3>
            <form :action="formAction" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Kategori *</label>
                    <input type="text" name="name" x-model="form.name" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Deskripsi (Opsional)</label>
                    <textarea name="description" x-model="form.description" rows="3" class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="modalOpen = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 text-gray-700 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 transition cursor-pointer" x-text="isEdit ? 'Simpan Perubahan' : 'Simpan'"></button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
