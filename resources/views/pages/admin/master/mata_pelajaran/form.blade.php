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
                {{ isset($mata_pelajaran) ? 'Perbarui informasi mata pelajaran' : 'Tambahkan mata pelajaran baru ke dalam sistem' }}
            </p>
        </div>
    </div>

    <!-- Error Validation Alert -->
    @if(isset($errors) && $errors->any())
        <x-ui.alert variant="destructive" class="p-4 shadow-theme-xs">
            <x-svg.octagon-alert class="size-5 text-error-500" />
            <x-ui.alert.title class="font-bold">Terjadi kesalahan pengisian form:</x-ui.alert.title>
            <x-ui.alert.description>
                <ul class="list-disc pl-5 space-y-1 text-xs mt-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </x-ui.alert.description>
        </x-ui.alert>
    @endif

    <!-- Form Card -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-gray-900 overflow-hidden">
        
        <div class="p-6 border-b border-gray-100 dark:border-gray-800">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                Formulir Mata Pelajaran
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Isi form di bawah ini dengan lengkap dan benar.
            </p>
        </div>

        <form action="{{ isset($mata_pelajaran) ? url('admin/master/mata_pelajaran/update/' . $mata_pelajaran->id) : url('admin/master/mata_pelajaran/store') }}" method="POST" class="p-6 space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <!-- Kode Mapel -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Kode Mata Pelajaran
                    </label>
                    <input type="text" name="kode" value="{{ old('kode', $mata_pelajaran?->kode) }}" placeholder="Contoh: MP001 (opsional)"
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">
                    <span class="text-[11px] text-gray-400 mt-1 block">Jika kosong, kode akan digenerate otomatis.</span>
                </div>

                <!-- Nama Mapel -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Nama Mata Pelajaran <span class="text-error-500">*</span>
                    </label>
                    <input type="text" name="nama" value="{{ old('nama', $mata_pelajaran?->nama) }}" placeholder="Contoh: Matematika Wajib" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">
                </div>

                <!-- Fase -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Fase Kurikulum
                    </label>
                    <select name="fase"
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                        <option value="E/F" {{ old('fase', $mata_pelajaran?->fase) === 'E/F' ? 'selected' : '' }}>Fase E / F (Semua)</option>
                        <option value="E" {{ old('fase', $mata_pelajaran?->fase) === 'E' ? 'selected' : '' }}>Fase E (Kelas X)</option>
                        <option value="F" {{ old('fase', $mata_pelajaran?->fase) === 'F' ? 'selected' : '' }}>Fase F (Kelas XI - XII)</option>
                    </select>
                </div>

                <!-- Kelompok -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Kelompok Mapel
                    </label>
                    <input type="text" name="kelompok" value="{{ old('kelompok', $mata_pelajaran?->kelompok ?? 'A. Umum/Wajib') }}" placeholder="Contoh: A. Umum/Wajib, Peminatan, Mulok"
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">
                </div>

                <!-- Urutan -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Nomor Urutan Raport
                    </label>
                    <input type="number" name="urutan" value="{{ old('urutan', $mata_pelajaran?->urutan ?? 99) }}" min="1"
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                </div>

                <!-- Status -->
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Status <span class="text-error-500">*</span>
                    </label>
                    <select name="status" required
                        class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                        <option value="aktif" {{ old('status', $mata_pelajaran?->status ?? 'aktif') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="nonaktif" {{ old('status', $mata_pelajaran?->status) === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                </div>
            </div>

            <!-- Keterangan -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                    Keterangan
                </label>
                <textarea name="keterangan" rows="3" placeholder="Tambahkan catatan atau keterangan tambahan mapel..."
                    class="w-full rounded-xl border border-gray-200 bg-white p-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white dark:placeholder:text-gray-500">{{ old('keterangan', $mata_pelajaran?->keterangan) }}</textarea>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <a href="{{ url('admin/master/mata_pelajaran') }}"
                    class="inline-flex h-11 items-center justify-center rounded-xl border border-gray-200 bg-white px-5 text-xs sm:text-sm font-semibold text-gray-700 shadow-theme-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-white/5 transition-all no-underline">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition-all cursor-pointer">
                    <x-svg.check class="size-4" />
                    <span>{{ isset($mata_pelajaran) ? 'Simpan Perubahan' : 'Simpan Data' }}</span>
                </button>
            </div>

        </form>

    </div>

</div>
@endsection
