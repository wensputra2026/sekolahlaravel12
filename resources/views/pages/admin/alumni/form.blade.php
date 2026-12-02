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
                {{ isset($alumni) ? 'Perbarui informasi data penelusuran lulusan' : 'Tambahkan data penelusuran lulusan baru ke dalam pangkalan data' }}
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
                Formulir Data Alumni (Tracer Study)
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Silakan lengkapi data identitas lulusan, tahun kelulusan, dan status kegiatan terkini.
            </p>
        </div>

        <form action="{{ isset($alumni) ? route('admin.alumni.update', $alumni->id) : route('admin.alumni.store') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
            @csrf
            @if(isset($alumni))
                @method('PUT')
            @endif

            <!-- Section 1: Identitas Alumni -->
            <div>
                <h4 class="text-xs font-bold text-brand-600 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
                    1. Identitas Pokok Lulusan
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Nama Lengkap <span class="text-error-500">*</span>
                        </label>
                        <input type="text" name="nama" value="{{ old('nama', $alumni->nama ?? '') }}" placeholder="Nama Lengkap Lulusan" required
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            NIPD / Nomor Induk <span class="text-error-500">*</span>
                        </label>
                        <input type="text" name="nipd" value="{{ old('nipd', $alumni->nipd ?? '') }}" placeholder="Nomor Induk saat bersekolah" required
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            NISN
                        </label>
                        <input type="text" name="nisn" value="{{ old('nisn', $alumni->nisn ?? '') }}" placeholder="10 Digit NISN"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mt-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Jenis Kelamin <span class="text-error-500">*</span>
                        </label>
                        <select name="jk" required
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white cursor-pointer">
                            <option value="L" {{ old('jk', $alumni->jk ?? '') === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                            <option value="P" {{ old('jk', $alumni->jk ?? '') === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Tahun Kelulusan
                        </label>
                        <input type="text" name="tahun_lulus" value="{{ old('tahun_lulus', $alumni->tahun_lulus ?? '') }}" placeholder="Contoh: 2024"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Nomor Seri Ijazah
                        </label>
                        <input type="text" name="no_ijazah" value="{{ old('no_ijazah', $alumni->no_ijazah ?? '') }}" placeholder="DN-XX/XX/XXXX"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>
            </div>

            <!-- Section 2: Penelusuran Aktivitas Lulusan -->
            <div>
                <h4 class="text-xs font-bold text-brand-600 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
                    2. Tracer Study (Bekerja / Kuliah)
                </h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Nama Perusahaan / Instansi Kerja
                        </label>
                        <input type="text" name="bekerja_nama_perusahaan" value="{{ old('bekerja_nama_perusahaan', $alumni->bekerja_nama_perusahaan ?? '') }}" placeholder="Jika bekerja, isi nama instansi / perusahaan"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Pekerjaan / Jabatan
                        </label>
                        <input type="text" name="bekerja_pekerjaan" value="{{ old('bekerja_pekerjaan', $alumni->bekerja_pekerjaan ?? '') }}" placeholder="Contoh: Staff Keuangan, Wiraswasta"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mt-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Nama Perguruan Tinggi / Kampus
                        </label>
                        <input type="text" name="kuliah_nama_perguruan_tinggi" value="{{ old('kuliah_nama_perguruan_tinggi', $alumni->kuliah_nama_perguruan_tinggi ?? '') }}" placeholder="Jika kuliah, isi nama universitas"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Program Studi / Jurusan
                        </label>
                        <input type="text" name="kuliah_program_studi" value="{{ old('kuliah_program_studi', $alumni->kuliah_program_studi ?? '') }}" placeholder="Contoh: S1 Ilmu Komputer, D3 Kebidanan"
                            class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                <a href="{{ route('admin.alumni.index') }}"
                    class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                    Batal
                </a>
                <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition cursor-pointer">
                    <x-svg.check class="size-4" />
                    <span>{{ isset($alumni) ? 'Simpan Perubahan' : 'Tambah Alumni' }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
