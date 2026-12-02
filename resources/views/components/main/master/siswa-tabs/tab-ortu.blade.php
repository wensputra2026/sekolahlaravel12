@props([
    'siswa' => null,
    'jenjangPendidikanList' => collect(),
    'pekerjaanList' => collect(),
    'penghasilanList' => collect(),
])

@php
    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white';
    $labelClass = 'block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5';
@endphp

<div class="space-y-8">
    <!-- Data Ayah Kandung -->
    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            1. Data Ayah Kandung
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="{{ $labelClass }}">Nama Ayah Kandung</label>
                <input type="text" name="nama_ayah" value="{{ old('nama_ayah', $siswa->nama_ayah ?? ($siswa->ayah_nama ?? '')) }}" placeholder="Nama lengkap ayah" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">NIK Ayah</label>
                <input type="text" name="nik_ayah" value="{{ old('nik_ayah', $siswa->nik_ayah ?? ($siswa->ayah_nik ?? '')) }}" placeholder="16 Digit NIK Ayah" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Tahun Lahir Ayah</label>
                <input type="number" name="tahun_lahir_ayah" value="{{ old('tahun_lahir_ayah', $siswa->tahun_lahir_ayah ?? ($siswa->ayah_tahun_lahir ?? '')) }}" placeholder="Contoh: 1978" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Jenjang Pendidikan Ayah</label>
                <select name="jenjang_pendidikan_ayah" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Pendidikan --</option>
                    @foreach($jenjangPendidikanList as $jp)
                        @php $val = $jp->nama ?? ''; @endphp
                        <option value="{{ $val }}" {{ old('jenjang_pendidikan_ayah', $siswa->jenjang_pendidikan_ayah ?? ($siswa->ayah_jenjang_pendidikan ?? '')) == $val ? 'selected' : '' }}>{{ $val }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Pekerjaan Ayah</label>
                <select name="pekerjaan_ayah" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Pekerjaan --</option>
                    @foreach($pekerjaanList as $pk)
                        @php $val = $pk->nama ?? ''; @endphp
                        <option value="{{ $val }}" {{ old('pekerjaan_ayah', $siswa->pekerjaan_ayah ?? ($siswa->ayah_pekerjaan ?? '')) == $val ? 'selected' : '' }}>{{ $val }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Penghasilan Bulanan Ayah</label>
                <select name="penghasilan_ayah" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Penghasilan --</option>
                    @foreach($penghasilanList as $ph)
                        @php $val = $ph->nama ?? ''; @endphp
                        <option value="{{ $val }}" {{ old('penghasilan_ayah', $siswa->penghasilan_ayah ?? ($siswa->ayah_penghasilan ?? '')) == $val ? 'selected' : '' }}>{{ $val }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- Data Ibu Kandung -->
    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            2. Data Ibu Kandung
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="{{ $labelClass }}">Nama Ibu Kandung</label>
                <input type="text" name="nama_ibu" value="{{ old('nama_ibu', $siswa->nama_ibu ?? ($siswa->ibu_nama ?? '')) }}" placeholder="Nama lengkap ibu kandung" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">NIK Ibu</label>
                <input type="text" name="nik_ibu" value="{{ old('nik_ibu', $siswa->nik_ibu ?? ($siswa->ibu_nik ?? '')) }}" placeholder="16 Digit NIK Ibu" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Tahun Lahir Ibu</label>
                <input type="number" name="tahun_lahir_ibu" value="{{ old('tahun_lahir_ibu', $siswa->tahun_lahir_ibu ?? ($siswa->ibu_tahun_lahir ?? '')) }}" placeholder="Contoh: 1982" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Jenjang Pendidikan Ibu</label>
                <select name="jenjang_pendidikan_ibu" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Pendidikan --</option>
                    @foreach($jenjangPendidikanList as $jp)
                        @php $val = $jp->nama ?? ''; @endphp
                        <option value="{{ $val }}" {{ old('jenjang_pendidikan_ibu', $siswa->jenjang_pendidikan_ibu ?? ($siswa->ibu_jenjang_pendidikan ?? '')) == $val ? 'selected' : '' }}>{{ $val }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Pekerjaan Ibu</label>
                <select name="pekerjaan_ibu" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Pekerjaan --</option>
                    @foreach($pekerjaanList as $pk)
                        @php $val = $pk->nama ?? ''; @endphp
                        <option value="{{ $val }}" {{ old('pekerjaan_ibu', $siswa->pekerjaan_ibu ?? ($siswa->ibu_pekerjaan ?? '')) == $val ? 'selected' : '' }}>{{ $val }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Penghasilan Bulanan Ibu</label>
                <select name="penghasilan_ibu" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Penghasilan --</option>
                    @foreach($penghasilanList as $ph)
                        @php $val = $ph->nama ?? ''; @endphp
                        <option value="{{ $val }}" {{ old('penghasilan_ibu', $siswa->penghasilan_ibu ?? ($siswa->ibu_penghasilan ?? '')) == $val ? 'selected' : '' }}>{{ $val }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <!-- Data Wali -->
    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            3. Data Wali (Opsional)
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="{{ $labelClass }}">Nama Wali</label>
                <input type="text" name="nama_wali" value="{{ old('nama_wali', $siswa->nama_wali ?? ($siswa->wali_nama ?? '')) }}" placeholder="Kosongkan jika bersama orang tua" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">NIK Wali</label>
                <input type="text" name="nik_wali" value="{{ old('nik_wali', $siswa->nik_wali ?? ($siswa->wali_nik ?? '')) }}" placeholder="16 Digit NIK Wali" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Tahun Lahir Wali</label>
                <input type="number" name="tahun_lahir_wali" value="{{ old('tahun_lahir_wali', $siswa->tahun_lahir_wali ?? ($siswa->wali_tahun_lahir ?? '')) }}" placeholder="Contoh: 1975" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Jenjang Pendidikan Wali</label>
                <select name="jenjang_pendidikan_wali" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Pendidikan --</option>
                    @foreach($jenjangPendidikanList as $jp)
                        @php $val = $jp->nama ?? ''; @endphp
                        <option value="{{ $val }}" {{ old('jenjang_pendidikan_wali', $siswa->jenjang_pendidikan_wali ?? ($siswa->wali_jenjang_pendidikan ?? '')) == $val ? 'selected' : '' }}>{{ $val }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Pekerjaan Wali</label>
                <select name="pekerjaan_wali" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Pekerjaan --</option>
                    @foreach($pekerjaanList as $pk)
                        @php $val = $pk->nama ?? ''; @endphp
                        <option value="{{ $val }}" {{ old('pekerjaan_wali', $siswa->pekerjaan_wali ?? ($siswa->wali_pekerjaan ?? '')) == $val ? 'selected' : '' }}>{{ $val }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Penghasilan Bulanan Wali</label>
                <select name="penghasilan_wali" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Penghasilan --</option>
                    @foreach($penghasilanList as $ph)
                        @php $val = $ph->nama ?? ''; @endphp
                        <option value="{{ $val }}" {{ old('penghasilan_wali', $siswa->penghasilan_wali ?? ($siswa->wali_penghasilan ?? '')) == $val ? 'selected' : '' }}>{{ $val }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</div>
