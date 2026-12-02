@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">
                {{ $title }}
            </h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                Impor massal data jurusan sekolah dari file Microsoft Excel (.xlsx)
            </p>
        </div>
    </div>

    <!-- Error Validation Alert -->
    @if(isset($errors) && $errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <div class="flex items-center gap-2 font-bold mb-1">
                <x-svg.alert class="size-4 text-error-500" />
                <span>Gagal mengimpor file:</span>
            </div>
            <ul class="list-disc pl-5 space-y-1 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Form Card (2 Columns) -->
        <div class="lg:col-span-2 rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 space-y-6">
            
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">
                    Unggah File Spreadsheet
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Gunakan template resmi agar susunan kolom sesuai dengan database sistem.
                </p>
            </div>

            <!-- Panduan Alert -->
            <div class="rounded-xl border border-brand-200 bg-brand-50/60 p-4 text-xs text-brand-800 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300">
                <div class="flex items-center gap-2 font-bold mb-1.5 text-brand-900 dark:text-brand-200">
                    <x-svg.info-circle class="size-4 text-brand-500" />
                    <span>Langkah-langkah Import:</span>
                </div>
                <ol class="list-decimal pl-5 space-y-1 text-xs text-brand-700 dark:text-brand-300">
                    <li>Unduh template file melalui tombol <strong>"Unduh Template"</strong> di bawah.</li>
                    <li>Buka file template dan isi data jurusan (jangan ubah susunan nama baris kolom header).</li>
                    <li>Simpan file dalam format Microsoft Excel (.xlsx).</li>
                    <li>Pilih file tersebut pada formulir di bawah lalu klik <strong>"Proses Import"</strong>.</li>
                </ol>
            </div>

            <!-- Download Template Box -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-xl border border-success-200 bg-success-50/80 p-4 dark:border-success-500/20 dark:bg-success-500/10">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-success-500 text-white shadow-sm shadow-success-500/30">
                        <x-svg.download class="size-5" />
                    </span>
                    <div>
                        <h4 class="text-xs sm:text-sm font-bold text-success-900 dark:text-success-200">
                            Unduh Template Excel (.xlsx)
                        </h4>
                        <p class="text-[11px] text-success-700 dark:text-success-300">
                            Susunan kolom telah disesuaikan dengan database sistem.
                        </p>
                    </div>
                </div>
                <a href="{{ url('admin/master/jurusan/download_template') }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-success-600 hover:bg-success-700 px-4 py-2.5 text-xs font-bold text-white shadow-theme-xs transition-all no-underline shrink-0 cursor-pointer">
                    <x-svg.download class="size-4 text-white" />
                    <span>Download Template Excel</span>
                </a>
            </div>

            <!-- Upload Form -->
            <form action="{{ url('admin/master/jurusan/import') }}" method="POST" enctype="multipart/form-data" class="space-y-5 pt-3 border-t border-gray-100 dark:border-gray-800">
                @csrf

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Pilih File Excel (.xlsx) <span class="text-error-500">*</span>
                    </label>
                    <input type="file" name="file_excel" accept=".xlsx,.csv,.txt" required
                        class="block w-full text-xs text-gray-500 dark:text-gray-400 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400 border border-gray-200 dark:border-gray-800 rounded-xl bg-white dark:bg-gray-900 p-2 cursor-pointer shadow-theme-xs">
                    <p class="text-[11px] text-gray-400 mt-1.5">Maksimal ukuran file: 10 MB.</p>
                </div>

                <div class="flex items-center gap-3 pt-3">
                    <button type="submit"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition-all cursor-pointer">
                        <x-svg.check class="size-4" />
                        <span>Proses Import</span>
                    </button>
                    <a href="{{ url('admin/master/jurusan') }}"
                        class="inline-flex h-11 items-center justify-center rounded-xl border border-gray-200 bg-white px-5 text-xs sm:text-sm font-semibold text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-white/5 transition-all no-underline">
                        Kembali
                    </a>
                </div>
            </form>

        </div>

        <!-- Info Card (1 Column) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 space-y-4">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-warning-50 text-warning-600 dark:bg-warning-500/10 dark:text-warning-400">
                    <x-svg.info-circle class="size-4" />
                </span>
                <h4 class="text-sm font-bold text-gray-900 dark:text-white">Susunan Kolom Template</h4>
            </div>

            <ol class="list-decimal pl-5 space-y-2 text-xs text-gray-600 dark:text-gray-300">
                @foreach ($headers as $h)
                    <li class="font-semibold text-gray-800 dark:text-white">{{ $h }}</li>
                @endforeach
            </ol>

            <div class="rounded-xl border border-warning-200 bg-warning-50/60 p-4 text-xs text-warning-800 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-300 space-y-2">
                <p class="font-bold text-warning-900 dark:text-warning-200">Catatan Kolom:</p>
                <ul class="list-disc pl-4 space-y-1 text-[11px] leading-relaxed">
                    <li><strong>Kode:</strong> Opsional, jika kosong akan digenerate otomatis (misal: <code>JUR001</code>).</li>
                    <li><strong>Nama:</strong> Wajib diisi (misal: <code>Kurikulum SMA Merdeka</code>).</li>
                    <li><strong>Keterangan:</strong> Opsional catatan tambahan.</li>
                    <li><strong>Status:</strong> Diisi <code>aktif</code> atau <code>nonaktif</code> (default: aktif).</li>
                </ul>
            </div>
        </div>

    </div>

</div>
@endsection
