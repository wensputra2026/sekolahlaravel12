@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    openAdd: false,
    openEdit: false,
    addPreview: '',
    editId: null,
    editTitle: '',
    editUrl: '',
    editTarget: '_blank',
    editType: 'link',
    editOrder: 0,
    editPreview: '',
    startEdit(item) {
        this.editId = item.id;
        this.editTitle = item.link_title || '';
        this.editUrl = item.link_url || '';
        this.editTarget = item.link_target || '_blank';
        this.editType = item.link_type || 'link';
        this.editOrder = item.order_index ?? 0;
        this.editPreview = item.image_url || '';
        this.openEdit = true;
    },
    previewFile(event, target) {
        const f = event.target.files?.[0];
        if (f) this[target] = URL.createObjectURL(f);
    }
}" @keydown.escape.window="openAdd = false; openEdit = false">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Link Tautan Terkait</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Kelola tautan eksternal dan banner instansi terkait di website sekolah.</p>
        </div>
        <button type="button" @click="openAdd = true"
            class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white shadow-theme-xs transition hover:bg-brand-600 cursor-pointer">
            <x-svg.plus class="size-4" />
            <span>Tambah Link</span>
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
        {{-- Header & Search --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <span class="inline-flex size-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                    <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                    </svg>
                </span>
                <h3 class="text-sm font-semibold text-gray-800 dark:text-white/90">Daftar Link</h3>
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    {{ $links->total() }}
                </span>
            </div>

            <form action="{{ route('admin.link.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari judul atau URL..."
                        class="h-9 w-56 rounded-xl border border-gray-200 bg-white ps-3.5 pe-9 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 sm:w-64" />
                    <button type="submit" title="Cari"
                        class="absolute inset-y-0 end-0 flex items-center pe-3 text-gray-400 hover:text-brand-500 cursor-pointer">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 11 11Z" />
                        </svg>
                    </button>
                </div>
                @if(!empty($keyword))
                    <a href="{{ route('admin.link.index') }}"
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
                        <th class="w-12 px-5 py-3 text-center">No</th>
                        <th class="px-5 py-3 text-start">Judul Link</th>
                        <th class="px-5 py-3 text-start">URL</th>
                        <th class="w-28 px-5 py-3 text-center">Target</th>
                        <th class="w-28 px-5 py-3 text-center">Tipe</th>
                        <th class="w-32 px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($links as $idx => $link)
                        @php
                            $imgUrl = !empty($link->link_image) ? upload_url($link->link_image, 'links') : '';
                            $linkType = $link->link_type ?? 'link';
                        @endphp
                        <tr class="transition hover:bg-gray-50/60 dark:hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400">
                                {{ $links->firstItem() + $idx }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-gray-800 dark:text-white/90">{{ $link->link_title }}</div>
                                @if($imgUrl)
                                    <div class="mt-1.5">
                                        <img src="{{ $imgUrl }}" alt="{{ $link->link_title }}" class="h-8 rounded border border-gray-200 object-contain dark:border-gray-700" loading="lazy" />
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <a href="{{ $link->link_url }}" target="_blank" rel="noopener noreferrer"
                                    class="break-all text-xs font-medium text-brand-600 hover:underline dark:text-brand-400">
                                    {{ \Illuminate\Support\Str::limit($link->link_url, 55) }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 font-mono text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                    {{ $link->link_target ?: '_blank' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">
                                    {{ ucfirst($linkType) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                        @click="startEdit(@js([
                                            'id' => $link->id,
                                            'link_title' => $link->link_title,
                                            'link_url' => $link->link_url,
                                            'link_target' => $link->link_target ?: '_blank',
                                            'link_type' => $linkType,
                                            'order_index' => $link->order_index ?? 0,
                                            'image_url' => $imgUrl,
                                        ]))"
                                        title="Edit Link"
                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-warning-600 transition hover:border-warning-300 hover:bg-warning-50 dark:border-gray-700 dark:bg-gray-800 dark:text-warning-400 dark:hover:bg-warning-500/10 cursor-pointer">
                                        <x-svg.pencil class="size-4" />
                                    </button>
                                    <form action="{{ route('admin.link.delete', $link->id) }}" method="POST" class="inline"
                                        onsubmit="return confirm('Apakah Anda yakin ingin menghapus link ini?')">
                                        @csrf
                                        <button type="submit" title="Hapus Link"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-error-600 transition hover:border-error-300 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-800 dark:text-error-400 dark:hover:bg-error-500/10 cursor-pointer">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                Data link belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer & Pagination --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">
            <div class="text-xs text-gray-500 dark:text-gray-400">
                @if($links->total() > 0)
                    Menampilkan <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $links->firstItem() }}</span>–<span class="font-semibold text-gray-700 dark:text-gray-200">{{ $links->lastItem() }}</span> dari <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $links->total() }}</span> link
                @else
                    Menampilkan 0 link
                @endif
            </div>
            <div>
                {{ $links->links() }}
            </div>
        </div>
    </div>

    {{-- Modal Tambah Link --}}
    <div x-show="openAdd" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
        <div @click.outside="openAdd = false" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Tambah Link Baru</h3>
                <button type="button" @click="openAdd = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer">&times;</button>
            </div>
            <form action="{{ route('admin.link.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Judul Link <span class="text-error-500">*</span></label>
                    <input type="text" name="link_title" required placeholder="Contoh: Kemendikbudristek"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">URL <span class="text-error-500">*</span></label>
                    <input type="text" name="link_url" required placeholder="https://..."
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Target</label>
                        <select name="link_target" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90">
                            <option value="_blank">_blank (Tab baru)</option>
                            <option value="_self">_self (Tab sama)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Tipe</label>
                        <select name="link_type" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90">
                            <option value="link">Link Teks</option>
                            <option value="banner">Banner (Gambar)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Urutan</label>
                        <input type="number" name="order_index" value="0"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Gambar Banner (Opsional)</label>
                    <input type="file" name="link_image" accept="image/*" @change="previewFile($event, 'addPreview')"
                        class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
                    <template x-if="addPreview">
                        <img :src="addPreview" alt="Preview" class="mt-2 max-h-20 rounded-lg border border-gray-200 object-contain dark:border-gray-700" />
                    </template>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="openAdd = false"
                        class="rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">
                        Simpan Link
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Edit Link --}}
    <div x-show="openEdit" x-cloak class="fixed inset-0 z-99999 flex items-center justify-center bg-gray-900/50 p-4 backdrop-blur-xs">
        <div @click.outside="openEdit = false" class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white/90">Edit Link</h3>
                <button type="button" @click="openEdit = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer">&times;</button>
            </div>
            <form :action="'{{ url('/admin/link/update') }}/' + editId" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Judul Link <span class="text-error-500">*</span></label>
                    <input type="text" name="link_title" x-model="editTitle" required
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">URL <span class="text-error-500">*</span></label>
                    <input type="text" name="link_url" x-model="editUrl" required
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Target</label>
                        <select name="link_target" x-model="editTarget" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90">
                            <option value="_blank">_blank (Tab baru)</option>
                            <option value="_self">_self (Tab sama)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Tipe</label>
                        <select name="link_type" x-model="editType" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90">
                            <option value="link">Link Teks</option>
                            <option value="banner">Banner (Gambar)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Urutan</label>
                        <input type="number" name="order_index" x-model="editOrder"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                    </div>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">Gambar Banner (Opsional)</label>
                    <input type="file" name="link_image" accept="image/*" @change="previewFile($event, 'editPreview')"
                        class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
                    <template x-if="editPreview">
                        <img :src="editPreview" alt="Preview" class="mt-2 max-h-20 rounded-lg border border-gray-200 object-contain dark:border-gray-700" />
                    </template>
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
