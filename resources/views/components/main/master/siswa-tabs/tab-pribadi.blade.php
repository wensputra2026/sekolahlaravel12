@props([
    'siswa' => null,
    'agamaList' => collect(),
    'jenisTinggalList' => collect(),
    'modaTransportasiList' => collect(),
    'kebutuhanKhususList' => collect(),
])

@php
    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white';
    $labelClass = 'block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5';
@endphp

<div class="space-y-6">
    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            Identitas Utama Peserta Didik
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="{{ $labelClass }}">Nama Lengkap <span class="text-error-500">*</span></label>
                <input type="text" name="nama" value="{{ old('nama', $siswa->nama ?? '') }}" placeholder="Nama sesuai ijazah / akta" required class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">NISN (Nomor Induk Siswa Nasional)</label>
                <input type="text" name="nisn" value="{{ old('nisn', $siswa->nisn ?? '') }}" placeholder="10 Digit NISN" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">NIPD / No. Induk Sekolah</label>
                <input type="text" name="nipd" value="{{ old('nipd', $siswa->nipd ?? '') }}" placeholder="Nomor Induk Sekolah" class="{{ $inputClass }}">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-5 mt-4">
            <div>
                <label class="{{ $labelClass }}">Jenis Kelamin <span class="text-error-500">*</span></label>
                <select name="jk" required class="{{ $inputClass }} cursor-pointer">
                    <option value="L" {{ old('jk', $siswa->jk ?? 'L') === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                    <option value="P" {{ old('jk', $siswa->jk ?? '') === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">NIK (Nomor Induk Kependudukan)</label>
                <input type="text" name="nik" value="{{ old('nik', $siswa->nik ?? '') }}" placeholder="16 Digit NIK KTP/KK" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Nomor Kartu Keluarga (No. KK)</label>
                <input type="text" name="no_kk" value="{{ old('no_kk', $siswa->no_kk ?? '') }}" placeholder="16 Digit No. KK" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">No. Registrasi Akta Lahir</label>
                <input type="text" name="no_registrasi_akta_lahir" value="{{ old('no_registrasi_akta_lahir', $siswa->no_registrasi_akta_lahir ?? '') }}" placeholder="Nomor Akta Kelahiran" class="{{ $inputClass }}">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-5 mt-4">
            <div>
                <label class="{{ $labelClass }}">Tempat Lahir</label>
                <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $siswa->tempat_lahir ?? '') }}" placeholder="Kota / Kabupaten Kelahiran" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $siswa->tanggal_lahir ?? '') }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Agama</label>
                <select name="agama" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Agama --</option>
                    @foreach($agamaList as $ag)
                        @php $agVal = $ag->nama ?? $ag->nama_agama ?? ''; @endphp
                        <option value="{{ $agVal }}" {{ old('agama', $siswa->agama ?? '') == $agVal ? 'selected' : '' }}>{{ $agVal }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Kewarganegaraan</label>
                <input type="text" name="kewarganegaraan" value="{{ old('kewarganegaraan', $siswa->kewarganegaraan ?? 'Indonesia (WNI)') }}" placeholder="Indonesia (WNI)" class="{{ $inputClass }}">
            </div>
        </div>
    </div>

    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            Alamat Domisili &amp; Geografis
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div class="sm:col-span-2">
                <label class="{{ $labelClass }}">Alamat Jalan</label>
                <input type="text" name="alamat" value="{{ old('alamat', $siswa->alamat ?? ($siswa->alamat_jalan ?? '')) }}" placeholder="Nama jalan / kompleks / perumahan" class="{{ $inputClass }}">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="{{ $labelClass }}">RT</label>
                    <input type="text" name="rt" value="{{ old('rt', $siswa->rt ?? '') }}" placeholder="001" class="{{ $inputClass }}">
                </div>
                <div>
                    <label class="{{ $labelClass }}">RW</label>
                    <input type="text" name="rw" value="{{ old('rw', $siswa->rw ?? '') }}" placeholder="002" class="{{ $inputClass }}">
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-5 mt-4">
            <div>
                <label class="{{ $labelClass }}">Nama Dusun</label>
                <input type="text" name="dusun" value="{{ old('dusun', $siswa->dusun ?? '') }}" placeholder="Dusun" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Desa / Kelurahan</label>
                <input type="text" name="kelurahan" value="{{ old('kelurahan', $siswa->kelurahan ?? '') }}" placeholder="Desa / Kelurahan" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Kecamatan</label>
                <input type="text" name="kecamatan" value="{{ old('kecamatan', $siswa->kecamatan ?? '') }}" placeholder="Kecamatan" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Kode Pos</label>
                <input type="text" name="kode_pos" value="{{ old('kode_pos', $siswa->kode_pos ?? '') }}" placeholder="85511" class="{{ $inputClass }}">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-4 gap-5 mt-4">
            <div>
                <label class="{{ $labelClass }}">Tempat Tinggal</label>
                <select name="tempat_tinggal" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Jenis Tinggal --</option>
                    @foreach($jenisTinggalList as $jt)
                        @php $jtVal = $jt->nama ?? ''; @endphp
                        <option value="{{ $jtVal }}" {{ old('tempat_tinggal', $siswa->tempat_tinggal ?? ($siswa->jenis_tinggal ?? '')) == $jtVal ? 'selected' : '' }}>{{ $jtVal }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Moda Transportasi</label>
                <select name="moda_transportasi" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Pilih Transportasi --</option>
                    @foreach($modaTransportasiList as $mt)
                        @php $mtVal = $mt->nama ?? ''; @endphp
                        <option value="{{ $mtVal }}" {{ old('moda_transportasi', $siswa->moda_transportasi ?? ($siswa->alat_transportasi ?? '')) == $mtVal ? 'selected' : '' }}>{{ $mtVal }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Lintang (Latitude)</label>
                <input type="text" name="lintang" value="{{ old('lintang', $siswa->lintang ?? '') }}" placeholder="-9.865432" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Bujur (Longitude)</label>
                <input type="text" name="bujur" value="{{ old('bujur', $siswa->bujur ?? '') }}" placeholder="124.283456" class="{{ $inputClass }}">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 mt-4 items-center">
            <div>
                <label class="{{ $labelClass }}">Foto Siswa (Pas Foto)</label>
                <input type="file" name="foto" accept="image/*"
                    class="w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white file:me-3 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700">
            </div>
            @if(!empty($siswa?->foto))
                <div class="flex items-center gap-3 pt-4">
                    <img src="{{ asset('uploads/siswa/' . $siswa->foto) }}" alt="Foto Siswa" class="size-14 rounded-xl object-cover border border-gray-200 dark:border-gray-700">
                    <div class="text-xs text-gray-500 dark:text-gray-400">
                        <div class="font-semibold text-gray-700 dark:text-gray-200">Foto Saat Ini</div>
                        <div>Unggah file baru jika ingin mengganti foto.</div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
