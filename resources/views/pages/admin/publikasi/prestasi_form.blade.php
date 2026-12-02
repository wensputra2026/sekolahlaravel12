@extends('layouts.app')

@section('content')
@php
    $isEdit = isset($achievement) && $achievement;
    $imgFile = $isEdit ? ($achievement->cover_image ?: ($achievement->photo ?? null)) : null;
    $currentCover = !empty($imgFile) ? upload_url($imgFile, 'achievement') : '';
    $selectedLevel = old('level', $achievement->level ?? '');
@endphp

<div class="space-y-6" x-data="{
    coverPreview: @js($currentCover),
    onCoverChange(event) {
        const file = event.target.files?.[0];
        if (file) this.coverPreview = URL.createObjectURL(file);
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                {{ $isEdit ? 'Edit Prestasi' : 'Tambah Prestasi' }}
            </h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Isi detail prestasi/lomba, tingkat kejuaraan, tahun, deskripsi, dan galeri foto.</p>
        </div>
        <a href="{{ route('admin.prestasi.index') }}"
            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 sm:text-sm">
            <span>Kembali</span>
        </a>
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

    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <form action="{{ $isEdit ? route('admin.prestasi.update', $achievement->id) : route('admin.prestasi.store') }}"
            method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 gap-5 md:grid-cols-12">
                <div class="md:col-span-6">
                    <label for="name" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Nama Prestasi / Lomba <span class="text-error-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" required
                        value="{{ old('name', $achievement->name ?? '') }}"
                        placeholder="Contoh: Juara 1 Olimpiade Matematika"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                </div>

                <div class="md:col-span-3">
                    <label for="level" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Tingkat <span class="text-error-500">*</span>
                    </label>
                    <select id="level" name="level" required
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90">
                        <option value="">-- Pilih Tingkat --</option>
                        @foreach(['Sekolah', 'Kecamatan', 'Kabupaten', 'Provinsi', 'Nasional', 'Internasional'] as $lvl)
                            <option value="{{ $lvl }}" {{ $selectedLevel === $lvl ? 'selected' : '' }}>{{ $lvl }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label for="year" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Tahun <span class="text-error-500">*</span>
                    </label>
                    <input type="number" id="year" name="year" required
                        value="{{ old('year', $achievement->year ?? date('Y')) }}"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                </div>
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                    Deskripsi
                </label>
                <textarea id="description" name="description" rows="8"
                    class="summernote-editor w-full rounded-xl border border-gray-200 bg-white p-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90">{{ old('description', $achievement->description ?? '') }}</textarea>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="cover_image" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Foto Cover
                    </label>
                    <input type="file" id="cover_image" name="cover_image" accept="image/*" @change="onCoverChange($event)"
                        class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
                    <template x-if="coverPreview">
                        <div class="mt-3 rounded-xl border border-gray-100 bg-gray-50/60 p-3 dark:border-gray-800 dark:bg-gray-900/40">
                            <img :src="coverPreview" alt="Preview Cover" class="mx-auto max-h-44 rounded-lg object-cover" />
                        </div>
                    </template>
                </div>

                <div>
                    <label for="gallery_images" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Galeri Foto (Bisa pilih banyak)
                    </label>
                    <input type="file" id="gallery_images" name="gallery_images[]" accept="image/*" multiple
                        class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300" />
                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Bisa mengunggah lebih dari satu foto sekaligus.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-5 dark:border-gray-800">
                <a href="{{ route('admin.prestasi.index') }}"
                    class="rounded-xl border border-gray-200 px-5 py-2.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 sm:text-sm">
                    Batal
                </a>
                <button type="submit"
                    class="rounded-xl bg-brand-500 px-6 py-2.5 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 cursor-pointer sm:text-sm">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Data' }}
                </button>
            </div>
        </form>
    </div>

    @if(isset($gallery) && $gallery->isNotEmpty())
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="mb-4 text-sm font-semibold text-gray-800 dark:text-white/90">Galeri Foto Saat Ini ({{ $gallery->count() }})</h3>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 md:grid-cols-6">
                @foreach($gallery as $img)
                    <div class="group relative overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
                        <img src="{{ upload_url($img->image_path, 'achievement/gallery') }}" alt="Galeri"
                            class="h-28 w-full object-cover" loading="lazy" />
                        <form action="{{ route('admin.prestasi.delete_image', $img->id) }}" method="POST"
                            onsubmit="return confirm('Hapus foto ini?')"
                            class="absolute end-1.5 top-1.5">
                            @csrf
                            <button type="submit" title="Hapus Foto"
                                class="inline-flex size-6 items-center justify-center rounded-full bg-error-600 text-xs font-bold text-white shadow-theme-xs hover:bg-error-700 cursor-pointer">
                                &times;
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

<x-common.summernote-init
    selector=".summernote-editor"
    :height="260"
    placeholder="Tuliskan deskripsi lengkap mengenai prestasi yang diraih..."
/>
@endsection
