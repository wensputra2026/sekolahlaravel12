@props([
    'siswa' => null,
    'kelasList' => collect(),
    'gtkList' => collect(),
])

@php
    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white';
    $labelClass = 'block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5';
@endphp

<div class="space-y-6">
    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            Penempatan Rombongan Belajar &amp; Guru Wali
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="{{ $labelClass }}">Rombel / Kelas Saat Ini <span class="text-error-500">*</span></label>
                <select name="id_kelas" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" {{ old('id_kelas', $siswa->id_kelas ?? '') == $k->id ? 'selected' : '' }}>
                            {{ $k->nama }} (Tingkat {{ $k->tingkat }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Status Siswa <span class="text-error-500">*</span></label>
                <select name="status" class="{{ $inputClass }} cursor-pointer">
                    @foreach(['Aktif' => 'Aktif', 'Lulus' => 'Lulus', 'Keluar' => 'Keluar / DO', 'Pindah' => 'Pindah Sekolah'] as $stKey => $stLabel)
                        <option value="{{ $stKey }}" {{ old('status', $siswa->status ?? 'Aktif') === $stKey ? 'selected' : '' }}>{{ $stLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Guru Wali / Pembimbing Akademik</label>
                <select name="guru_wali_id" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Guru Wali --</option>
                    @foreach($gtkList as $g)
                        <option value="{{ $g->id }}" {{ old('guru_wali_id', $siswa->guru_wali_id ?? '') == $g->id ? 'selected' : '' }}>
                            {{ $g->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            Riwayat Pendaftaran &amp; Sekolah Asal (SMP / MTs)
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="{{ $labelClass }}">Jenis Pendaftaran</label>
                <select name="jenis_pendaftaran" class="{{ $inputClass }} cursor-pointer">
                    @foreach(['Siswa Baru', 'Pindahan', 'Kembali Bersekolah'] as $jp)
                        <option value="{{ $jp }}" {{ old('jenis_pendaftaran', $siswa->jenis_pendaftaran ?? 'Siswa Baru') === $jp ? 'selected' : '' }}>{{ $jp }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Tanggal Masuk Sekolah</label>
                <input type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', $siswa->tanggal_masuk ?? ($siswa->tanggal_registrasi ?? '')) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Sekolah Asal (SMP/MTs)</label>
                <input type="text" name="sekolah_asal" value="{{ old('sekolah_asal', $siswa->sekolah_asal ?? '') }}" placeholder="Nama SMP / MTs Asal" class="{{ $inputClass }}">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mt-4">
            <div>
                <label class="{{ $labelClass }}">No. Peserta Ujian Nasional (SMP)</label>
                <input type="text" name="no_peserta_ujian_nasional" value="{{ old('no_peserta_ujian_nasional', $siswa->no_peserta_ujian_nasional ?? '') }}" placeholder="Nomor Peserta UN" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">No. Seri Ijazah SMP</label>
                <input type="text" name="no_seri_ijazah" value="{{ old('no_seri_ijazah', $siswa->no_seri_ijazah ?? '') }}" placeholder="DN-XX DI XXXXXXX" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">No. Seri SKHUN</label>
                <input type="text" name="skhun" value="{{ old('skhun', $siswa->skhun ?? '') }}" placeholder="Nomor SKHUN" class="{{ $inputClass }}">
            </div>
        </div>
    </div>
</div>
