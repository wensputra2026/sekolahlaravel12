@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    editId: null,
    editTitle: '',
    editDesc: '',
    editLink: '',
    editOrder: 1,
    editStatus: 'Active',
    previewSrc: '',
    previewTitle: '',
    startEdit(s) {
        this.editId = s.id;
        this.editTitle = s.title || '';
        this.editDesc = s.description || '';
        this.editLink = s.link || '';
        this.editOrder = s.order_index ?? 1;
        this.editStatus = (s.status === 'Inactive') ? 'Inactive' : 'Active';
        this.editModal = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Slider &amp; Banner Beranda</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola gambar banner utama (hero slider) yang tampil di beranda website sekolah ({{ count($sliders) }} Slide).</p>
        </div>
        <button type="button" @click="addModal = true" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Slider</span>
        </button>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @forelse($sliders as $s)
            @php $imgSrc = !empty($s->image) ? upload_url($s->image) : null; @endphp
            <div class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs hover:shadow-theme-md transition dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between group">
                <div>
                    <div class="relative aspect-video bg-gray-100 dark:bg-gray-800 overflow-hidden cursor-pointer"
                         @if($imgSrc) @click="previewSrc = @js($imgSrc); previewTitle = @js($s->title ?: ('Slide #' . $s->order_index))" @endif>
                        @if($imgSrc)
                            <img src="{{ $imgSrc }}" alt="{{ $s->title ?: 'Slider #' . $s->order_index }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                            <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                <span class="rounded-full bg-black/65 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur-xs">Klik untuk perbesar</span>
                            </div>
                        @else
                            <div class="w-full h-full flex items-center justify-center text-xs text-gray-400">Belum ada gambar</div>
                        @endif
                        <span class="absolute top-3 start-3 rounded-full bg-black/75 px-2.5 py-0.5 text-[11px] font-bold text-white backdrop-blur-xs">
                            Slide #{{ $s->order_index }}
                        </span>
                        <span class="absolute top-3 end-3 rounded-full bg-success-500/90 px-2.5 py-0.5 text-[10px] font-bold text-white">
                            {{ $s->status ?? 'Aktif' }}
                        </span>
                    </div>

                    @if(!empty($s->title) || !empty($s->description))
                        <div class="px-4 pt-3.5 pb-1">
                            @if(!empty($s->title))
                                <h3 class="text-sm font-bold text-gray-800 dark:text-white line-clamp-1">{{ $s->title }}</h3>
                            @endif
                            @if(!empty($s->description))
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-2">{{ $s->description }}</p>
                            @endif
                        </div>
                    @endif
                </div>

                <div class="px-4 py-3 mt-2 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2">
                    @if($imgSrc)
                        <button type="button" @click="previewSrc = @js($imgSrc); previewTitle = @js($s->title ?: ('Slide #' . $s->order_index))"
                            class="text-xs font-semibold text-brand-600 hover:underline cursor-pointer">
                            Lihat Banner
                        </button>
                    @else
                        <span class="text-xs text-gray-400">Tanpa gambar</span>
                    @endif

                    <div class="flex items-center gap-3">
                        <button type="button"
                            @click="startEdit(@js(['id' => $s->id, 'title' => $s->title, 'description' => $s->description, 'link' => $s->link, 'order_index' => $s->order_index, 'status' => $s->status ?? 'Active']))"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-warning-600 hover:text-warning-700 cursor-pointer">
                            <x-svg.pencil class="size-3.5" />
                            <span>Edit</span>
                        </button>
                        <form action="{{ route('admin.slider.delete', $s->id) }}" method="POST" onsubmit="return confirm('Hapus slider ini?')">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1 text-xs font-semibold text-error-600 hover:text-error-800 cursor-pointer">
                                <x-svg.trash class="size-3.5" />
                                <span>Hapus</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-gray-200 bg-white py-12 dark:border-gray-800 dark:bg-white/[0.03]">
                <x-common.empty-state title="Belum Ada Slider" description="Klik Tambah Slider untuk mengunggah banner beranda." />
            </div>
        @endforelse
    </div>

    <!-- Modal Tambah Slider -->
    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Tambah Slider Baru</h3>
            <form action="{{ route('admin.slider.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Banner *</label>
                    <input type="text" name="title" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Gambar Banner</label>
                    <input type="file" name="image" accept="image/*" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Deskripsi</label>
                    <textarea name="description" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautan (Opsional)</label>
                        <input type="text" name="link" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Urutan</label>
                        <input type="number" name="order_index" value="{{ count($sliders) + 1 }}" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Slider -->
    <div x-cloak x-show="editModal" @keydown.escape.window="editModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <h3 class="text-base font-bold text-gray-800 dark:text-white mb-4">Edit Slider</h3>
            <form :action="'{{ url('/admin/slider/update') }}/' + editId" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul Banner</label>
                    <input type="text" name="title" x-model="editTitle" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Ganti Gambar Banner (Opsional)</label>
                    <input type="file" name="image" accept="image/*" class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Deskripsi</label>
                    <textarea name="description" x-model="editDesc" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautan</label>
                        <input type="text" name="link" x-model="editLink" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Urutan</label>
                        <input type="number" name="order_index" x-model="editOrder" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Status</label>
                        <select name="status" x-model="editStatus" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2 text-xs dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Active">Active</option>
                            <option value="Inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Preview Banner -->
    <div x-cloak x-show="previewSrc !== ''" @keydown.escape.window="previewSrc = ''" @click.self="previewSrc = ''" class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-black/85 backdrop-blur-xs">
        <div class="relative max-w-4xl w-full rounded-2xl overflow-hidden bg-gray-950 shadow-2xl border border-white/10" @click.stop>
            <button type="button" @click="previewSrc = ''" class="absolute top-3 end-3 z-10 p-2 rounded-full bg-black/60 text-white hover:bg-black/80 cursor-pointer">
                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            <img :src="previewSrc" :alt="previewTitle" class="w-full max-h-[80vh] object-contain bg-black">
            <div class="px-5 py-3 bg-white dark:bg-gray-900 text-sm font-semibold text-gray-800 dark:text-white" x-text="previewTitle"></div>
        </div>
    </div>
</div>
@endsection
