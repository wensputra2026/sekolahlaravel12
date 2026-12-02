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
                {{ isset($kelas) ? 'Perbarui informasi data rombongan belajar' : 'Tambahkan data kelas baru pada tahun ajaran aktif' }}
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
                Formulir Data Rombongan Belajar (Kelas)
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Tahun Ajaran: <strong>{{ $active_year ? $active_year->year . ' (' . $active_year->semester . ')' : 'Belum diatur' }}</strong>
            </p>
        </div>

        <form action="{{ isset($kelas) ? route('admin.master.kelas.update', $kelas->id) : route('admin.master.kelas.store') }}" method="POST" class="p-6 space-y-5">
            @csrf
            @if(isset($kelas))
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <!-- Nama Kelas -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Nama Kelas <span class="text-error-500">*</span>
                    </label>
                    <input type="text" name="nama" value="{{ old('nama', $kelas->nama ?? '') }}" placeholder="Contoh: X-1, XI IPA 1, XII IPS 2" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">
                </div>

                <!-- Tingkat -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Tingkat Kelas <span class="text-error-500">*</span>
                    </label>
                    <select name="tingkat" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <option value="">-- Pilih Tingkat --</option>
                        <option value="X" {{ old('tingkat', $kelas->tingkat ?? '') === 'X' ? 'selected' : '' }}>Tingkat X (Sepuluh)</option>
                        <option value="XI" {{ old('tingkat', $kelas->tingkat ?? '') === 'XI' ? 'selected' : '' }}>Tingkat XI (Sebelas)</option>
                        <option value="XII" {{ old('tingkat', $kelas->tingkat ?? '') === 'XII' ? 'selected' : '' }}>Tingkat XII (Dua Belas)</option>
                    </select>
                </div>

                <!-- Kode Kelas -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Kode Kelas
                    </label>
                    <input type="text" name="kode" value="{{ old('kode', $kelas->kode ?? '') }}" placeholder="Contoh: X1, XIIPA1 (Opsional)"
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">
                    <span class="text-[11px] text-gray-400 mt-1 block">Otomatis jika dikosongkan.</span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <!-- Jurusan -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Jurusan / Program
                    </label>
                    <select name="jurusan_id"
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <option value="">-- Umum / Tanpa Jurusan --</option>
                        @foreach($jurusan_list as $j)
                            <option value="{{ $j->id }}" {{ old('jurusan_id', $kelas->jurusan_id ?? '') == $j->id ? 'selected' : '' }}>
                                {{ $j->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Wali Kelas -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Wali Kelas (GTK)
                    </label>
                    <select name="wali_kelas_id"
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <option value="">-- Pilih Wali Kelas --</option>
                        @foreach($gtk_list as $g)
                            <option value="{{ $g->id }}" {{ old('wali_kelas_id', $kelas->wali_kelas_id ?? '') == $g->id ? 'selected' : '' }}>
                                {{ $g->nama }} ({{ $g->nip ?? $g->jenis_ptk ?? 'GTK' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Status <span class="text-error-500">*</span>
                    </label>
                    <select name="status" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <option value="Active" {{ old('status', $kelas->status ?? 'Active') === 'Active' ? 'selected' : '' }}>Active (Aktif)</option>
                        <option value="Inactive" {{ old('status', $kelas->status ?? '') === 'Inactive' ? 'selected' : '' }}>Inactive (Nonaktif)</option>
                    </select>
                </div>
            </div>

            <!-- Keterangan -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                    Keterangan
                </label>
                <textarea name="keterangan" rows="3" placeholder="Keterangan tambahan rombongan belajar (opsional)"
                    class="w-full rounded-xl border border-gray-200 bg-white p-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">{{ old('keterangan', $kelas->keterangan ?? '') }}</textarea>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <a href="{{ route('admin.master.kelas.index') }}"
                    class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition cursor-pointer">
                    <x-svg.check class="size-4" />
                    <span>{{ isset($kelas) ? 'Simpan Perubahan' : 'Tambah Kelas' }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
