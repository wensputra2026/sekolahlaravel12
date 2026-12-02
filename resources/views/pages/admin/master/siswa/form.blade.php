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
                {{ isset($siswa) ? 'Perbarui informasi data peserta didik' : 'Tambahkan data peserta didik baru ke dalam pangkalan data siswa' }}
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
                Formulir Biodata Peserta Didik
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Silakan lengkapi identitas siswa, kelas rombongan belajar, dan data pendukung.
            </p>
        </div>

        <form action="{{ isset($siswa) ? route('admin.master.siswa.update', $siswa->id) : route('admin.master.siswa.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
            @csrf
            @if(isset($siswa))
                @method('PUT')
            @endif

            <!-- Section 1: Identitas Pokok -->
            <div>
                <h4 class="text-xs font-bold text-brand-600 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
                    1. Identitas Peserta Didik
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Nama Lengkap <span class="text-error-500">*</span>
                        </label>
                        <input type="text" name="nama" value="{{ old('nama', $siswa->nama ?? '') }}" placeholder="Nama sesuai ijazah / akta" required
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            NISN (Nomor Induk Siswa Nasional)
                        </label>
                        <input type="text" name="nisn" value="{{ old('nisn', $siswa->nisn ?? '') }}" placeholder="10 Digit NISN"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            NIPD / No. Induk Sekolah
                        </label>
                        <input type="text" name="nipd" value="{{ old('nipd', $siswa->nipd ?? '') }}" placeholder="Nomor Induk Sekolah"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-5 mt-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Jenis Kelamin <span class="text-error-500">*</span>
                        </label>
                        <select name="jk" required
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                            <option value="L" {{ old('jk', $siswa->jk ?? '') === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                            <option value="P" {{ old('jk', $siswa->jk ?? '') === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Agama
                        </label>
                        <select name="agama"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                            @foreach(['Kristen Protestan', 'Katolik', 'Islam', 'Hindu', 'Buddha', 'Konghucu'] as $ag)
                                <option value="{{ $ag }}" {{ old('agama', $siswa->agama ?? '') === $ag ? 'selected' : '' }}>{{ $ag }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Tempat Lahir
                        </label>
                        <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $siswa->tempat_lahir ?? '') }}" placeholder="Kota Kelahiran"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Tanggal Lahir
                        </label>
                        <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $siswa->tanggal_lahir ?? '') }}"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>
            </div>

            <!-- Section 2: Kelas & Status -->
            <div>
                <h4 class="text-xs font-bold text-brand-600 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
                    2. Rombongan Belajar &amp; Status Kesiswaan
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Rombel / Kelas <span class="text-error-500">*</span>
                        </label>
                        <select name="id_kelas" required
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach($kelasList as $k)
                                <option value="{{ $k->id }}" {{ old('id_kelas', $siswa->id_kelas ?? '') == $k->id ? 'selected' : '' }}>
                                    {{ $k->nama }} (Tingkat {{ $k->tingkat }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Status Siswa <span class="text-error-500">*</span>
                        </label>
                        <select name="status" required
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                            <option value="Aktif" {{ old('status', $siswa->status ?? 'Aktif') === 'Aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="Lulus" {{ old('status', $siswa->status ?? '') === 'Lulus' ? 'selected' : '' }}>Lulus</option>
                            <option value="Keluar" {{ old('status', $siswa->status ?? '') === 'Keluar' ? 'selected' : '' }}>Keluar / DO</option>
                            <option value="Pindah" {{ old('status', $siswa->status ?? '') === 'Pindah' ? 'selected' : '' }}>Pindah Sekolah</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Foto Siswa (Pas Foto)
                        </label>
                        <input type="file" name="foto" accept="image/*"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white file:mr-3 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700">
                    </div>
                </div>
            </div>

            <!-- Section 3: Kontak & Alamat -->
            <div>
                <h4 class="text-xs font-bold text-brand-600 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
                    3. Kontak &amp; Alamat
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            No. Handphone / WhatsApp Siswa
                        </label>
                        <input type="text" name="hp" value="{{ old('hp', $siswa->hp ?? '') }}" placeholder="08XXXXXXXXXX"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            No. Telepon / WhatsApp Orang Tua
                        </label>
                        <input type="text" name="telepon" value="{{ old('telepon', $siswa->telepon ?? ($siswa->no_wa_ortu ?? '')) }}" placeholder="08XXXXXXXXXX"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                        Alamat Tempat Tinggal
                    </label>
                    <textarea name="alamat" rows="2" placeholder="Nama Jalan, RT/RW, Dusun, Desa/Kelurahan..."
                        class="w-full rounded-xl border border-gray-200 bg-white p-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">{{ old('alamat', $siswa->alamat ?? '') }}</textarea>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <a href="{{ route('admin.master.siswa.index') }}"
                    class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition cursor-pointer">
                    <x-svg.check class="size-4" />
                    <span>{{ isset($siswa) ? 'Simpan Perubahan' : 'Tambah Siswa' }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
