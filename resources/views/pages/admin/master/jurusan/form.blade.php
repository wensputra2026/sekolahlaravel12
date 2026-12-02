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
                {{ isset($jurusan) ? 'Perbarui informasi data jurusan sekolah' : 'Tambahkan data jurusan atau program kurikulum baru ke dalam sistem' }}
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
                Formulir Data Jurusan
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Silakan lengkapi data jurusan di bawah ini.
            </p>
        </div>

        <form action="{{ isset($jurusan) ? url('admin/master/jurusan/update/' . $jurusan->id) : url('admin/master/jurusan/store') }}" method="POST" class="p-6 space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Kode Jurusan -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Kode Jurusan
                    </label>
                    <input type="text" name="kode" value="{{ old('kode', $jurusan?->kode) }}" placeholder="Contoh: KURMER, K13, IPA, IPS"
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">
                    <span class="text-[11px] text-gray-400 mt-1 block">Jika dikosongkan, kode akan dibuat secara otomatis.</span>
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Status <span class="text-error-500">*</span>
                    </label>
                    <select name="status" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                        <option value="aktif" {{ old('status', $jurusan?->status ?? 'aktif') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ old('status', $jurusan?->status) === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Nama Jurusan -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                    Nama Jurusan <span class="text-error-500">*</span>
                </label>
                <input type="text" name="nama" value="{{ old('nama', $jurusan?->nama) }}" placeholder="Contoh: Kurikulum SMA Merdeka / Ilmu Pengetahuan Alam" required
                    class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">
            </div>

            <!-- Keterangan -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                    Keterangan
                </label>
                <textarea name="keterangan" rows="4" placeholder="Catatan atau deskripsi jurusan (opsional)..."
                    class="w-full rounded-xl border border-gray-200 bg-white p-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">{{ old('keterangan', $jurusan?->keterangan) }}</textarea>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <button type="submit"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition-all cursor-pointer">
                    <x-svg.check class="size-4" />
                    <span>{{ isset($jurusan) ? 'Simpan Perubahan' : 'Simpan Jurusan' }}</span>
                </button>
                <a href="{{ url('admin/master/jurusan') }}"
                    class="inline-flex h-11 items-center justify-center rounded-xl border border-gray-200 bg-white px-5 text-xs sm:text-sm font-semibold text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-white/5 transition-all no-underline">
                    Batal
                </a>
            </div>

        </form>

    </div>

</div>
@endsection
