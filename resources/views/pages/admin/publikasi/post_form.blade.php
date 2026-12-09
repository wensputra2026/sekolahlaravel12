@extends('layouts.app')

@section('content')
@php
    $curType = old('type', $post->type ?? ($type === 'halaman' ? 'halaman' : 'berita'));
    $curStatus = old('status', $post->status ?? 'Publish');
    $pubVal = old('published_at', (!empty($post->published_at) && $post->published_at !== '0000-00-00 00:00:00') ? date('Y-m-d\TH:i', strtotime($post->published_at)) : date('Y-m-d\TH:i'));
    $existingThumb = !empty($post->thumbnail) ? upload_url($post->thumbnail) : '';
@endphp

<div class="space-y-6" x-data="{
    postType: @js($curType),
    thumbPreview: @js($existingThumb),
    onThumbChange(e) {
        const f = e.target.files && e.target.files[0];
        if (!f) return;
        const reader = new FileReader();
        reader.onload = (ev) => { this.thumbPreview = ev.target.result; };
        reader.readAsDataURL(f);
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tulis atau perbarui konten publikasi website resmi sekolah dengan editor lengkap.</p>
        </div>
        <a href="{{ url('admin/' . ($type === 'halaman' ? 'halaman' : 'post')) }}"
            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
            &larr; Kembali
        </a>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-xs text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <ul class="list-disc ps-4 space-y-1">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $post ? route('admin.post.update', $post->id) : route('admin.post.store') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        @csrf

        <!-- Kolom Utama: Judul, Editor WYSIWYG, Kutipan -->
        <div class="lg:col-span-8 space-y-5 rounded-2xl border border-gray-200 bg-white p-5 sm:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">Judul Konten *</label>
                <input type="text" name="title" value="{{ old('title', $post->title ?? '') }}" required placeholder="Masukkan judul tulisan..."
                    class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm font-semibold text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">Isi Konten *</label>
                <div class="rounded-xl overflow-hidden border border-gray-300 dark:border-gray-700">
                    <textarea id="post-content-editor" name="content" rows="14" required class="w-full p-3 text-sm text-gray-800 dark:bg-gray-900 dark:text-white">{{ old('content', $post->content ?? '') }}</textarea>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">Kutipan / Ringkasan (Excerpt)</label>
                <textarea name="excerpt" rows="3" placeholder="Ringkasan singkat artikel (opsional, otomatis dibuat jika kosong)..."
                    class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('excerpt', $post->excerpt ?? '') }}</textarea>
            </div>
        </div>

        <!-- Kolom Pengaturan Samping -->
        <div class="lg:col-span-4 space-y-5">
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-4 overflow-visible">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white border-b border-gray-100 pb-2.5 dark:border-gray-800">Pengaturan Publikasi</h3>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tipe Tulisan *</label>
                    <select name="type" x-model="postType" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="berita">Berita</option>
                        <option value="artikel">Artikel</option>
                        <option value="pengumuman">Pengumuman</option>
                        <option value="halaman">Halaman (Statis)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Penulis</label>
                    <x-ui.searchable-select name="author_choice" :options="$authorOptions ?? []" :value="old('author_choice', $selectedAuthor ?? '')" placeholder="Pilih Penulis" />
                </div>

                <div x-show="postType !== 'halaman' && postType !== 'page'">
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kategori</label>
                    <x-ui.searchable-select name="category_id" :options="collect($categories ?? [])->pluck('name', 'id')->toArray()" :value="old('category_id', $post->category_id ?? '')" placeholder="-- Tanpa Kategori --" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tags (Pisahkan dengan koma)</label>
                    <input type="text" name="tags" value="{{ old('tags', $tagsString ?? '') }}" placeholder="Contoh: pendidikan, prestasi, sekolah"
                        class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tanggal Publikasi</label>
                    <input type="datetime-local" name="published_at" value="{{ $pubVal }}"
                        class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Status</label>
                    <select name="status" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="Publish" {{ strtolower($curStatus) === 'publish' ? 'selected' : '' }}>Terbit (Publish)</option>
                        <option value="Draft" {{ strtolower($curStatus) === 'draft' ? 'selected' : '' }}>Draf</option>
                        <option value="Pending" {{ strtolower($curStatus) === 'pending' ? 'selected' : '' }}>Menunggu</option>
                        <option value="Arsip" {{ strtolower($curStatus) === 'arsip' ? 'selected' : '' }}>Arsip</option>
                    </select>
                </div>

                <label class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300 cursor-pointer pt-1">
                    <input type="checkbox" name="is_featured" value="1" {{ old('is_featured', $post->is_featured ?? 0) ? 'checked' : '' }} class="rounded border-gray-300 text-brand-500" />
                    <span>Tampilkan di Beranda (Featured)</span>
                </label>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-3">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white">Gambar Utama (Thumbnail)</h3>
                <template x-if="thumbPreview">
                    <div class="aspect-video w-full rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 bg-gray-100">
                        <img :src="thumbPreview" alt="Thumbnail Preview" class="w-full h-full object-cover">
                    </div>
                </template>
                <input type="file" name="thumbnail" accept="image/*" @change="onThumbChange($event)"
                    class="block w-full text-xs text-gray-500 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100" />
            </div>

            <button type="submit" class="w-full py-3 rounded-xl text-sm font-semibold bg-brand-500 text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
                {{ $post ? 'Simpan Perubahan' : 'Publikasikan Konten' }}
            </button>
        </div>
    </form>
</div>

<x-common.summernote-init
    selector="#post-content-editor"
    :height="420"
    placeholder="Tulis isi artikel, berita, atau halaman di sini..."
/>
@endsection
