@extends('layouts.app')

@section('content')
<div class="w-full max-w-full min-w-0 space-y-6">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">
                {{ $title }}
            </h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                {{ isset($tahun) ? 'Perbarui informasi tahun ajaran dan semester' : 'Tambahkan tahun ajaran baru ke dalam sistem akademik sekolah' }}
            </p>
        </div>
    </div>

    <!-- Error Validation Alert -->
    @if(isset($errors) && $errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <div class="flex items-center gap-2 font-bold mb-1">
                <x-svg.alert class="size-4 text-error-500" />
                <span>Terjadi kesalahan pengisian formulir:</span>
            </div>
            <ul class="list-disc pl-5 space-y-1 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Form Card -->
    <div class="w-full rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
        
        <div class="p-6 border-b border-gray-100 dark:border-gray-800">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                Formulir Tahun Ajaran
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pastikan hanya satu tahun ajaran dan semester yang berstatus Aktif.
            </p>
        </div>

        <form action="{{ isset($tahun) ? route('admin.master.tahun_ajaran.update', $tahun->id) : route('admin.master.tahun_ajaran.store') }}" method="POST" class="p-6 space-y-5">
            @csrf
            @if(isset($tahun))
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <!-- Tahun Ajaran -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Tahun Ajaran <span class="text-error-500">*</span>
                    </label>
                    <input type="text" name="year" value="{{ old('year', $tahun->year ?? '') }}" placeholder="Contoh: 2026/2027" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">
                    <span class="text-[11px] text-gray-400 mt-1 block">Format: YYYY/YYYY (contoh: 2026/2027)</span>
                </div>

                <!-- Semester -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Semester <span class="text-error-500">*</span>
                    </label>
                    <select name="semester" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <option value="Ganjil" {{ old('semester', $tahun->semester ?? '') === 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                        <option value="Genap" {{ old('semester', $tahun->semester ?? '') === 'Genap' ? 'selected' : '' }}>Genap</option>
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Status <span class="text-error-500">*</span>
                    </label>
                    <select name="status" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <option value="Active" {{ old('status', $tahun->status ?? 'Active') === 'Active' ? 'selected' : '' }}>Active (Aktif)</option>
                        <option value="Inactive" {{ old('status', $tahun->status ?? '') === 'Inactive' ? 'selected' : '' }}>Inactive (Tidak Aktif)</option>
                    </select>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <a href="{{ route('admin.master.tahun_ajaran.index') }}"
                    class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition cursor-pointer">
                    <x-svg.check class="size-4" />
                    <span>{{ isset($tahun) ? 'Simpan Perubahan' : 'Tambah Tahun Ajaran' }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
