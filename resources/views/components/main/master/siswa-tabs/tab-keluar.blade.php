@props([
    'siswa' => null,
    'alasanKeluarList' => collect(),
])

@php
    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white';
    $labelClass = 'block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5';
@endphp

<div class="space-y-6">
    <div>
        <h4 class="text-xs font-bold text-brand-600 dark:text-brand-400 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">
            Pencatatan Mutasi / Keluar Sekolah
        </h4>
        <p class="text-xs text-gray-500 dark:text-gray-400 mb-4">
            Bagian ini hanya diisi apabila peserta didik telah keluar, pindah sekolah (mutasi), atau lulus.
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
                <label class="{{ $labelClass }}">Keluar Karena</label>
                <select name="keluar_karena" class="{{ $inputClass }} cursor-pointer">
                    <option value="">-- Masih Aktif Bersekolah --</option>
                    @foreach($alasanKeluarList as $ak)
                        @php $akVal = $ak->nama ?? ''; @endphp
                        <option value="{{ $akVal }}" {{ old('keluar_karena', $siswa->keluar_karena ?? '') == $akVal ? 'selected' : '' }}>{{ $akVal }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">Tanggal Keluar</label>
                <input type="date" name="tanggal_keluar" value="{{ old('tanggal_keluar', $siswa->tanggal_keluar ?? '') }}" class="{{ $inputClass }}">
            </div>
        </div>

        <div class="mt-4">
            <label class="{{ $labelClass }}">Alasan / Keterangan Keluar</label>
            <textarea name="alasan_keluar" rows="3" placeholder="Tuliskan keterangan mutasi atau alasan keluar sekolah..."
                class="w-full rounded-xl border border-gray-200 bg-white p-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white">{{ old('alasan_keluar', $siswa->alasan_keluar ?? '') }}</textarea>
        </div>
    </div>
</div>
