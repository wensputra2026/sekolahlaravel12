@extends('layouts.app')

@section('content')
@php
    $isEdit = isset($sambutan) && $sambutan;
    $currentPhoto = ($isEdit && !empty($sambutan->photo) && $sambutan->photo !== 'default.png')
        ? upload_url($sambutan->photo, 'sambutan')
        : '';
    $currentStatus = old('status', $isEdit ? (in_array(strtolower((string) ($sambutan->status ?? '')), ['aktif', 'active', '1'], true) ? 'Aktif' : 'Tidak Aktif') : 'Aktif');
@endphp

<div class="space-y-6" x-data="{
    previewUrl: @js($currentPhoto),
    onFileChange(event) {
        const file = event.target.files?.[0];
        if (file) {
            this.previewUrl = URL.createObjectURL(file);
        }
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                {{ $isEdit ? 'Edit Sambutan Kepala Sekolah' : 'Tambah Sambutan Kepala Sekolah' }}
            </h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Lengkapi informasi kepala sekolah dan isi sambutan resmi untuk halaman utama website.
            </p>
        </div>
        <a href="{{ route('admin.sambutan.index') }}"
            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700 sm:text-sm">
            <span>Kembali</span>
        </a>
    </div>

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
        <form action="{{ $isEdit ? route('admin.sambutan.update', $sambutan->id) : route('admin.sambutan.store') }}"
            method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Nama Lengkap <span class="text-error-500">*</span>
                    </label>
                    <input type="text" id="name" name="name" required
                        value="{{ old('name', $sambutan->name ?? '') }}"
                        placeholder="Nama Kepala Sekolah"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                </div>

                <div>
                    <label for="position" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Jabatan <span class="text-error-500">*</span>
                    </label>
                    <input type="text" id="position" name="position" required
                        value="{{ old('position', $sambutan->position ?? 'Kepala Sekolah') }}"
                        placeholder="Contoh: Kepala Sekolah"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90" />
                </div>
            </div>

            <div>
                <label for="sambutan-content" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                    Isi Sambutan <span class="text-error-500">*</span>
                </label>
                <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
                    <textarea id="sambutan-content" name="content" rows="10"
                        placeholder="Masukkan isi sambutan..."
                        class="w-full bg-white p-4 text-sm text-gray-800 focus:outline-none dark:bg-gray-900 dark:text-white/90">{{ old('content', $sambutan->content ?? '') }}</textarea>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="photo" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Foto Kepala Sekolah
                    </label>
                    <input type="file" id="photo" name="photo" accept="image/*" @change="onFileChange($event)"
                        class="block w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-brand-600 hover:file:bg-brand-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:file:bg-brand-500/15 dark:file:text-brand-400" />
                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Format JPG/PNG/WebP, maks 4MB.</p>

                    <template x-if="previewUrl">
                        <div class="mt-3 flex items-center gap-3 rounded-xl border border-gray-100 bg-gray-50/60 p-3 dark:border-gray-800 dark:bg-gray-900/40">
                            <img :src="previewUrl" alt="Preview Foto" class="h-24 w-24 rounded-xl border border-gray-200 object-cover dark:border-gray-700" />
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                <p class="font-semibold text-gray-700 dark:text-gray-200">Preview Foto</p>
                                <p class="mt-0.5">Foto akan ditampilkan pada kartu sambutan beranda.</p>
                            </div>
                        </div>
                    </template>
                </div>

                <div>
                    <label for="status" class="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Status
                    </label>
                    <select id="status" name="status"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-sm text-gray-800 focus:border-brand-500 focus:outline-none dark:border-gray-700 dark:bg-gray-800 dark:text-white/90">
                        <option value="Aktif" {{ $currentStatus === 'Aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="Tidak Aktif" {{ $currentStatus === 'Tidak Aktif' ? 'selected' : '' }}>Tidak Aktif</option>
                    </select>
                    <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                        Hanya satu sambutan berstatus <strong>Aktif</strong> yang tampil di beranda website. Mengaktifkan sambutan ini otomatis menonaktifkan sambutan lain.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-5 dark:border-gray-800">
                <a href="{{ route('admin.sambutan.index') }}"
                    class="rounded-xl border border-gray-200 px-5 py-2.5 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 sm:text-sm">
                    Batal
                </a>
                <button type="submit"
                    class="rounded-xl bg-brand-500 px-6 py-2.5 text-xs font-semibold text-white shadow-theme-xs transition hover:bg-brand-600 cursor-pointer sm:text-sm">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Sambutan' }}
                </button>
            </div>
        </form>
    </div>
</div>

<x-common.summernote-init
    selector="#sambutan-content"
    :height="340"
    placeholder="Tulis isi sambutan Kepala Sekolah di sini..."
/>
@endsection
