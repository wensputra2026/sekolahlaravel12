@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Pengaturan PPDB Online</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Konfigurasi periode tahun penerimaan dan pengumuman seleksi siswa baru.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif

    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <form action="{{ url('admin/ppdb/updateSettings') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tahun Ajaran PPDB *</label>
                    <input type="text" name="year" value="{{ old('year', $settings->year ?? '2026/2027') }}" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="flex items-center gap-6 pt-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ !empty($settings->is_active) ? 'checked' : '' }} class="size-4 rounded text-brand-500" />
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Buka Pendaftaran Online</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="show_announcement" value="1" {{ !empty($settings->show_announcement) ? 'checked' : '' }} class="size-4 rounded text-brand-500" />
                        <span class="text-xs font-semibold text-gray-700 dark:text-gray-300">Tampilkan Pengumuman Seleksi</span>
                    </label>
                </div>
            </div>
            <div>
                <label for="ppdb-info-editor" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Teks Panduan / Syarat Pendaftaran</label>
                <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700">
                    <textarea id="ppdb-info-editor" name="info_text" rows="6" class="w-full bg-white p-3 text-xs sm:text-sm text-gray-800 dark:bg-gray-900 dark:text-white">{{ old('info_text', $settings->info_text ?? '') }}</textarea>
                </div>
            </div>
            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs sm:text-sm font-semibold bg-brand-500 text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>
</div>

<x-common.summernote-init
    selector="#ppdb-info-editor"
    :height="260"
    placeholder="Tulis panduan, jadwal, dan syarat pendaftaran PPDB..."
/>
@endsection
