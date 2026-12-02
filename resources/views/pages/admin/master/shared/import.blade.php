@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">{{ $title }}</h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm dark:text-gray-400">{{ $subtitle ?? 'Impor massal data dari file Microsoft Excel (.xlsx)' }}</p>
        </div>
    </div>

    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            {{ session('error') }}
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <ul class="list-disc ps-5 space-y-1 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 space-y-6">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Unggah File Excel</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Gunakan template resmi Excel (.xlsx) agar susunan kolom sesuai dengan database.</p>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-xl border border-success-200 bg-success-50/80 p-4 dark:border-success-500/20 dark:bg-success-500/10">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-success-500 text-white">
                        <x-svg.download class="size-5" />
                    </span>
                    <div>
                        <h4 class="text-xs sm:text-sm font-bold text-success-900 dark:text-success-200">Unduh Template Format Excel (.xlsx)</h4>
                        <p class="text-[11px] text-success-700 dark:text-success-300">Susunan kolom telah disesuaikan dengan database resmi sekolah.</p>
                    </div>
                </div>
                <a href="{{ $templateUrl }}"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-success-600 hover:bg-success-700 px-4 py-2.5 text-xs font-bold text-white shadow-theme-xs transition-all shrink-0">
                    <x-svg.download class="size-4 text-white" />
                    <span>Download Template Excel</span>
                </a>
            </div>

            <form action="{{ $importUrl }}" method="POST" enctype="multipart/form-data" class="space-y-5 pt-3 border-t border-gray-100 dark:border-gray-800">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Pilih File Excel (.xlsx) <span class="text-error-500">*</span>
                    </label>
                    <input type="file" name="file_excel" accept=".xlsx,.csv,.txt" required
                        class="block w-full text-xs text-gray-500 dark:text-gray-400 file:me-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 dark:file:bg-brand-500/10 dark:file:text-brand-400 border border-gray-200 dark:border-gray-800 rounded-xl bg-white dark:bg-gray-900 p-2 cursor-pointer shadow-theme-xs">
                    <p class="text-[11px] text-gray-400 mt-1.5">Maksimal ukuran file: 10 MB. Mendukung file Microsoft Excel (.xlsx).</p>
                </div>

                <div class="flex items-center gap-3 pt-3">
                    <button type="submit"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition-all cursor-pointer">
                        <x-svg.check class="size-4" />
                        <span>Proses Import</span>
                    </button>
                    <a href="{{ $backUrl }}"
                        class="inline-flex h-11 items-center justify-center rounded-xl border border-gray-200 bg-white px-5 text-xs sm:text-sm font-semibold text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-white/5 transition-all">
                        Kembali
                    </a>
                </div>
            </form>
        </div>

        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 space-y-4">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Susunan Header Kolom</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Urutan kolom yang digunakan pada file Excel:</p>
            </div>
            <ol class="space-y-2 text-xs text-gray-700 dark:text-gray-300 ps-4 list-decimal">
                @foreach($headers as $h)
                    <li class="font-medium">
                        <span class="rounded bg-gray-100 dark:bg-gray-800 px-2 py-0.5 font-mono text-[11px] text-gray-800 dark:text-gray-200">{{ $h }}</span>
                    </li>
                @endforeach
            </ol>
            @if(!empty($notes))
                <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 text-xs text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300 space-y-1">
                    <p class="font-bold">Catatan:</p>
                    <ul class="list-disc ps-4 space-y-0.5 text-[11px]">
                        @foreach($notes as $note)
                            <li>{{ $note }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
