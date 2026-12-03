@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    editId: null,
    editName: '',
    editDesc: '',
    startEdit(a) {
        this.editId = a.id;
        this.editName = a.name || '';
        this.editDesc = a.description || '';
        this.editModal = true;
    }
}" @keydown.escape.window="addModal = false; editModal = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Galeri Foto Kegiatan</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Dokumentasi album foto agenda dan aktivitas sekolah.</p>
        </div>
        <button type="button" @click="addModal = true" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Buat Album Foto</span>
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
        @forelse($albums as $alb)
            @php
                $coverSrc = !empty($alb->cover)
                    ? upload_url($alb->cover)
                    : (!empty($firstPhotos[$alb->id] ?? null) ? upload_url($firstPhotos[$alb->id]) : null);
            @endphp
            <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs hover:shadow-theme-md transition dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between group">
                <div>
                    <a href="{{ route('admin.galeri.album.detail', $alb->id) }}" class="relative block aspect-video bg-gray-100 dark:bg-gray-800 overflow-hidden">
                        @if($coverSrc)
                            <img src="{{ $coverSrc }}" alt="{{ $alb->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-gray-400 text-xs">Belum ada foto</div>
                        @endif
                        <span class="absolute top-2.5 end-2.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-black/70 text-white backdrop-blur-xs">
                            {{ $itemCounts[$alb->id] ?? 0 }} Foto
                        </span>
                    </a>
                    <div class="p-4 pb-2">
                        <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-1 line-clamp-2">{{ $alb->name }}</h3>
                        <p class="text-xs text-gray-500 line-clamp-2">{{ $alb->description ?: '-' }}</p>
                    </div>
                </div>
                <div class="px-4 py-3 mt-2 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                    <a href="{{ route('admin.galeri.album.detail', $alb->id) }}" class="text-xs font-semibold text-brand-600 hover:underline">Kelola Foto &rarr;</a>
                    <div class="flex items-center gap-2.5">
                        <button type="button" @click="startEdit(@js(['id' => $alb->id, 'name' => $alb->name, 'description' => $alb->description]))"
                            class="text-xs font-semibold text-warning-600 hover:underline cursor-pointer">Edit</button>
                        <form action="{{ route('admin.galeri.album.delete', $alb->id) }}" method="POST" onsubmit="return confirm('Hapus album beserta seluruh isinya?')">
                            @csrf
                            <button type="submit" class="text-xs font-semibold text-error-600 hover:underline cursor-pointer">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-4 py-12"><x-common.empty-state title="Belum Ada Album Foto" description="Belum ada album dokumentasi foto yang diunggah." icon="image" /></div>
        @endforelse
    </div>

    @if($albums->hasPages())
        <div>{{ $albums->links() }}</div>
    @endif

    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Buat Album Foto Baru</h3>
            <form action="{{ route('admin.galeri.album.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <input type="hidden" name="type" value="Foto">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Album *</label>
                    <input type="text" name="name" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Cover Album</label>
                    <input type="file" name="cover" accept="image/*" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div x-cloak x-show="editModal" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Edit Album Foto</h3>
            <form :action="'{{ url('/admin/galeri/album/update') }}/' + editId" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Album *</label>
                    <input type="text" name="name" x-model="editName" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Ganti Cover Album (Opsional)</label>
                    <input type="file" name="cover" accept="image/*" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Deskripsi</label>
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
