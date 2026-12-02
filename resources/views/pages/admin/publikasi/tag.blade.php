@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    openAdd: false,
    openEdit: false,
    editId: null,
    editName: '',
    startEdit(item) {
        this.editId = item.id;
        this.editName = item.name || '';
        this.openEdit = true;
    }
}" @keydown.escape.window="openAdd = false; openEdit = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Daftar Tag</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Kelola label penanda topik artikel dan berita website sekolah.</p>
        </div>
        <button type="button" @click="openAdd = true"
            class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-xs transition hover:bg-brand-600 cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Tag</span>
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <ul class="list-disc ps-5 space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        {{-- Header & Search Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                    <x-svg.tag class="size-4" />
                </span>
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Daftar Tag</h3>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ $tags->total() }}
                </span>
            </div>

            <form action="{{ route('admin.tag.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari tag..."
                        class="h-9 w-56 rounded-xl border border-gray-200 bg-white ps-3.5 pe-9 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 sm:w-64" />
                    <button type="submit" title="Cari"
                        class="absolute inset-y-0 end-0 flex items-center pe-3 text-gray-400 hover:text-brand-500 cursor-pointer">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 11 11Z" />
                        </svg>
                    </button>
                </div>
                @if(!empty($keyword))
                    <a href="{{ route('admin.tag.index') }}"
                        class="inline-flex h-9 items-center rounded-xl border border-gray-200 px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="w-full text-start text-sm">
                <thead class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                    <tr>
                        <th class="w-14 px-5 py-3 text-center">No</th>
                        <th class="px-5 py-3 text-start">Nama Tag</th>
                        <th class="w-1/3 px-5 py-3 text-start">Slug</th>
                        <th class="w-32 px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($tags as $idx => $tag)
                        <tr class="transition hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ $tags->firstItem() + $idx }}
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-gray-50 px-3 py-1 text-xs font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white/90">
                                    <x-svg.tag class="size-3 text-brand-500" />
                                    <span>{{ $tag->name }}</span>
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="font-mono text-xs italic text-brand-600 dark:text-brand-400">{{ $tag->slug }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        @click="startEdit(@js(['id' => $tag->id, 'name' => $tag->name]))"
                                        title="Edit Tag"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-warning-600 transition hover:border-warning-300 hover:bg-warning-50 dark:border-gray-700 dark:bg-gray-800 dark:text-warning-400 dark:hover:bg-warning-500/10 cursor-pointer">
                                        <x-svg.pencil class="size-4" />
                                    </button>
                                    <form action="{{ route('admin.tag.delete', $tag->id) }}" method="POST" class="inline"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus tag ini?')">
                                        @csrf
                                        <button type="submit" title="Hapus Tag"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 transition hover:border-error-300 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 dark:text-error-400 dark:hover:bg-error-500/10 cursor-pointer">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                Data tag belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer & Pagination --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">
                @if($tags->total() > 0)
                    Menampilkan <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $tags->firstItem() }}</span>–<span class="font-semibold text-gray-700 dark:text-gray-200">{{ $tags->lastItem() }}</span> dari <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $tags->total() }}</span> tag
                @else
                    Menampilkan 0 tag
                @endif
            </div>
            <div>
                {{ $tags->links() }}
            </div>
        </div>
    </div>

    {{-- Modal Tambah Tag --}}
    <div x-show="openAdd" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
        <div @click.outside="openAdd = false" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Tambah Tag Baru</h3>
                <button type="button" @click="openAdd = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer">&times;</button>
            </div>
            <form action="{{ route('admin.tag.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Nama Tag <span class="text-error-500">*</span></label>
                    <input type="text" name="name" required placeholder="Contoh: Prestasi, OSIS, PPDB..."
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="openAdd = false"
                        class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                        Simpan Tag
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Tag --}}
    <div x-show="openEdit" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
        <div @click.outside="openEdit = false" class="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Edit Tag</h3>
                <button type="button" @click="openEdit = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer">&times;</button>
            </div>
            <form :action="'{{ url('/admin/tag/update') }}/' + editId" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Nama Tag <span class="text-error-500">*</span></label>
                    <input type="text" name="name" x-model="editName" required
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="openEdit = false"
                        class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
