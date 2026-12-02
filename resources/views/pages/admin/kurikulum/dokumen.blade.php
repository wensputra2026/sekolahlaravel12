@extends('layouts.app')

@section('content')
@php
    $isGtk = !empty($isGtkContext);
    $storeUrl = $isGtk ? url('gtk/kurikulum/perencanaan/dokumen/store') : route('admin.kurikulum.dokumen.store');
    $updateBaseUrl = $isGtk ? url('gtk/kurikulum/dokumen/update') : url('admin/kurikulum/dokumen/update');
    $deleteBaseUrl = $isGtk ? url('gtk/kurikulum/dokumen/delete') : url('admin/kurikulum/dokumen/delete');
    $categories = $ktspCategories ?? \App\Services\KurikulumService::KTSP_CATEGORIES;
@endphp

<div class="space-y-6" x-data="{
    addModal: false,
    editModal: false,
    editForm: { id: null, nama_dokumen: '', kategori: '{{ $categories[0] ?? 'Buku 1 (Dokumen 1 KOSP/KTSP)' }}' },
    openEdit(data) {
        this.editForm = Object.assign({ id: null, nama_dokumen: '', kategori: '{{ $categories[0] ?? 'Buku 1 (Dokumen 1 KOSP/KTSP)' }}' }, data);
        this.editModal = true;
    }
}">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                {{ $title }}
                @if(!empty($activeYear))
                    <span class="text-sm font-normal text-gray-500 dark:text-gray-400">(T.A. {{ $activeYear->year }} {{ $activeYear->semester }})</span>
                @endif
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Arsip dokumen KOSP, KTSP, kalender pendidikan, dan pedoman akademik sekolah.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if(!empty($allYears))
                <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-2">
                    <select name="tahun_ajaran_id" onchange="this.form.submit()" class="h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="all" {{ ($selectedYearParam ?? '') === 'all' ? 'selected' : '' }}>Semua Tahun Ajaran</option>
                        @foreach($allYears as $yr)
                            <option value="{{ $yr->id }}" {{ (string) ($selectedYearParam ?? '') === (string) $yr->id ? 'selected' : '' }}>
                                T.A. {{ $yr->year }} ({{ $yr->semester }})
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
            <button type="button" @click="addModal = true"
                class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 cursor-pointer">
                <x-svg.plus class="size-4" />
                <span>Unggah Dokumen</span>
            </button>
        </div>
    </div>

    @if(!empty($showingArchiveFallback))
        <div class="rounded-xl border border-blue-200 bg-blue-50/70 px-4 py-3 text-xs text-blue-800 dark:border-blue-500/20 dark:bg-blue-500/10 dark:text-blue-200">
            Belum ada dokumen yang diunggah khusus pada T.A. {{ $activeYear?->year }} ({{ $activeYear?->semester }}). Menampilkan arsip dokumen KOSP/KTSP dari tahun ajaran sebelumnya.
        </div>
    @endif

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <!-- Dokumen KTSP Table Component -->
    <x-main.kurikulum.dokumen-ktsp-card :docs="$docs" :deleteBaseUrl="$deleteBaseUrl" />

    <!-- Modal Tambah Dokumen -->
    <div x-cloak x-show="addModal" @keydown.escape.window="addModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="addModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800 mb-4">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Unggah Dokumen KOSP / KTSP</h3>
                <button type="button" @click="addModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form action="{{ $storeUrl }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Dokumen <span class="text-error-500">*</span></label>
                    <input type="text" name="nama_dokumen" required placeholder="Contoh: Dokumen 1 KOSP SMAN Benlutu 2026/2027"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kategori Dokumen <span class="text-error-500">*</span></label>
                    <select name="kategori" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">File Dokumen (PDF / DOC / DOCX)</label>
                    <input type="file" name="file_dokumen" accept=".pdf,.doc,.docx"
                        class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Unggah</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Dokumen -->
    <div x-cloak x-show="editModal" @keydown.escape.window="editModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="editModal = false"></div>
        <div class="relative w-full max-w-md rounded-2xl bg-white shadow-2xl dark:bg-gray-900 p-6 z-10">
            <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-800 mb-4">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Edit Dokumen KOSP / KTSP</h3>
                <button type="button" @click="editModal = false" class="text-gray-400 hover:text-gray-600 cursor-pointer"><x-svg.x class="size-5" /></button>
            </div>
            <form :action="'{{ $updateBaseUrl }}/' + editForm.id" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Nama Dokumen <span class="text-error-500">*</span></label>
                    <input type="text" name="nama_dokumen" x-model="editForm.nama_dokumen" required
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kategori Dokumen <span class="text-error-500">*</span></label>
                    <select name="kategori" x-model="editForm.kategori" required class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Ganti File Dokumen (Opsional - PDF / DOC / DOCX)</label>
                    <input type="file" name="file_dokumen" accept=".pdf,.doc,.docx"
                        class="w-full text-xs border border-gray-200 dark:border-gray-700 rounded-xl p-2" />
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModal = false" class="px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 dark:border-gray-700 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl text-xs font-semibold bg-brand-500 text-white hover:bg-brand-600 cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
