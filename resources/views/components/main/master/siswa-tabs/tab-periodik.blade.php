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
            Data Periodik Fisik &amp; Jarak Sekolah
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-5">
            <div>
                <label class="{{ $labelClass }}">Tinggi Badan (cm)</label>
                <input type="number" name="tinggi_badan" value="{{ old('tinggi_badan', $siswa->tinggi_badan ?? '') }}" placeholder="Contoh: 162" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Berat Badan (kg)</label>
                <input type="number" name="berat_badan" value="{{ old('berat_badan', $siswa->berat_badan ?? '') }}" placeholder="Contoh: 52" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Lingkar Kepala (cm)</label>
                <input type="number" name="lingkar_kepala" value="{{ old('lingkar_kepala', $siswa->lingkar_kepala ?? '') }}" placeholder="Contoh: 54" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Anak Ke- (Berdasarkan KK)</label>
                <input type="number" name="anak_ke" value="{{ old('anak_ke', $siswa->anak_ke ?? '') }}" placeholder="1" class="{{ $inputClass }}">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mt-4">
            <div>
                <label class="{{ $labelClass }}">Jumlah Saudara Kandung</label>
                <input type="number" name="jml_saudara_kandung" value="{{ old('jml_saudara_kandung', $siswa->jml_saudara_kandung ?? '') }}" placeholder="2" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Jarak Rumah ke Sekolah (km)</label>
                <input type="number" step="0.1" name="jarak_rumah_ke_sekolah_km" value="{{ old('jarak_rumah_ke_sekolah_km', $siswa->jarak_rumah_ke_sekolah_km ?? '') }}" placeholder="Contoh: 2.5" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Waktu Tempuh ke Sekolah (Menit)</label>
                <input type="number" name="waktu_tempuh_menit" value="{{ old('waktu_tempuh_menit', $siswa->waktu_tempuh_menit ?? '') }}" placeholder="Contoh: 15" class="{{ $inputClass }}">
            </div>
        </div>
    </div>

    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            Kontak Siswa &amp; Orang Tua
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="{{ $labelClass }}">Nomor HP / WhatsApp Siswa</label>
                <input type="text" name="hp" value="{{ old('hp', $siswa->hp ?? '') }}" placeholder="08XXXXXXXXXX" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Nomor Telepon Rumah</label>
                <input type="text" name="no_telp" value="{{ old('no_telp', $siswa->no_telp ?? ($siswa->telepon ?? '')) }}" placeholder="Nomor Telepon" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Nomor WhatsApp Orang Tua / Wali</label>
                <input type="text" name="no_wa_ortu" value="{{ old('no_wa_ortu', $siswa->no_wa_ortu ?? '') }}" placeholder="08XXXXXXXXXX (Digunakan untuk notifikasi presensi)" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">Alamat Email Siswa</label>
                <input type="email" name="email" value="{{ old('email', $siswa->email ?? '') }}" placeholder="siswa@sma.belajar.id" class="{{ $inputClass }}">
            </div>
        </div>
    </div>
</div>
