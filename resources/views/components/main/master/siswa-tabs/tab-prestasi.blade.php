@props([
    'siswa' => null,
])

@php
    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white';
    $labelClass = 'block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5';
@endphp

<div class="space-y-6">
    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            Catatan Prestasi &amp; Beasiswa
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="{{ $labelClass }}">Jenis Prestasi</label>
                <select name="jenis_prestasi" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Tidak Ada --</option>
                    @foreach(['Sains', 'Seni', 'Olahraga', 'Lain-lain'] as $jp)
                        <option value="{{ $jp }}" {{ old('jenis_prestasi', $siswa->jenis_prestasi ?? '') === $jp ? 'selected' : '' }}>{{ $jp }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Tingkat Prestasi</label>
                <select name="tingkat_prestasi" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Tidak Ada --</option>
                    @foreach(['Sekolah', 'Kecamatan', 'Kabupaten/Kota', 'Provinsi', 'Nasional', 'Internasional'] as $tp)
                        <option value="{{ $tp }}" {{ old('tingkat_prestasi', $siswa->tingkat_prestasi ?? '') === $tp ? 'selected' : '' }}>{{ $tp }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Jenis Beasiswa</label>
                <input type="text" name="jenis_beasiswa" value="{{ old('jenis_beasiswa', $siswa->jenis_beasiswa ?? '') }}" placeholder="Contoh: Anak Berprestasi / PIP" class="{{ $inputClass }}">
            </div>
        </div>
    </div>

    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            Kesejahteraan &amp; Program Bantuan Pemerintah (KPS / KIP / PIP)
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-5">
            <div>
                <label class="{{ $labelClass }}">Penerima KPS / PKH</label>
                <select name="penerima_kps" class="{{ $inputClass }} cursor-pointer">
                    <option value="Tidak" {{ old('penerima_kps', $siswa->penerima_kps ?? 'Tidak') === 'Tidak' ? 'selected' : '' }}>Tidak</option>
                    <option value="Ya" {{ old('penerima_kps', $siswa->penerima_kps ?? '') === 'Ya' ? 'selected' : '' }}>Ya</option>
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Nomor KPS / PKH</label>
                <input type="text" name="no_kps" value="{{ old('no_kps', $siswa->no_kps ?? '') }}" placeholder="Nomor Kartu KPS / PKH" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Penerima KIP</label>
                <select name="penerima_kip" class="{{ $inputClass }} cursor-pointer">
                    <option value="Tidak" {{ old('penerima_kip', $siswa->penerima_kip ?? 'Tidak') === 'Tidak' ? 'selected' : '' }}>Tidak</option>
                    <option value="Ya" {{ old('penerima_kip', $siswa->penerima_kip ?? '') === 'Ya' ? 'selected' : '' }}>Ya</option>
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Nomor KIP</label>
                <input type="text" name="nomor_kip" value="{{ old('nomor_kip', $siswa->nomor_kip ?? '') }}" placeholder="Nomor Kartu Indonesia Pintar" class="{{ $inputClass }}">
            </div>
        </div>
    </div>
</div>
