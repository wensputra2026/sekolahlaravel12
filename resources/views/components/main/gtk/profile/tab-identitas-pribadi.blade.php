@props([
    'gtk' => null,
    'school' => null,
    'agamaList' => collect(),
    'statusKawinList' => collect(),
    'pekerjaanList' => collect(),
    'statusPegawaiList' => collect(),
    'jenisPtkList' => collect(),
    'isAdmin' => false,
])

@php
    $dateVal = static fn (?string $d) => ($d && $d !== '0000-00-00') ? $d : '';
    $inputCls = 'h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white';
    $labelCls = 'block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5';
@endphp

{{-- TAB: IDENTITAS --}}
<div x-show="activeTab === 'identitas'" x-cloak class="space-y-6">
    <div class="border-b border-gray-100 pb-3 dark:border-gray-800">
        <h4 class="text-sm font-bold uppercase tracking-wide text-brand-600 dark:text-brand-400">Identitas Satuan Pendidikan &amp; PTK</h4>
        <p class="text-xs text-gray-500 dark:text-gray-400">Informasi sekolah induk dan identitas kependudukan resmi Dapodik.</p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <label class="{{ $labelCls }}">Nama Sekolah Induk</label>
            <input type="text" name="nama_sekolah" value="{{ old('nama_sekolah', $gtk->nama_sekolah ?? ($school->nama_sekolah ?? 'SMA Negeri Benlutu')) }}" readonly
                   class="{{ $inputCls }} bg-gray-50! dark:bg-gray-800! text-gray-500!">
        </div>
        <div>
            <label class="{{ $labelCls }}">NPSN</label>
            <input type="text" name="npsn" value="{{ old('npsn', $gtk->npsn ?? ($school->npsn ?? '')) }}" readonly
                   class="{{ $inputCls }} bg-gray-50! dark:bg-gray-800! text-gray-500!">
        </div>
        <div>
            <label class="{{ $labelCls }}">Alamat Sekolah</label>
            <input type="text" name="alamat_sekolah" value="{{ old('alamat_sekolah', $gtk->alamat_sekolah ?? ($school->alamat ?? '')) }}" readonly
                   class="{{ $inputCls }} bg-gray-50! dark:bg-gray-800! text-gray-500!">
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label class="{{ $labelCls }}">Nama Lengkap (Tanpa Gelar / Sesuai KTP) <span class="text-error-500">*</span></label>
            <input type="text" name="nama" required
                   oninput="const el = document.getElementById('gtkPreviewNama'); if (el) el.textContent = this.value || 'Nama Lengkap GTK';"
                   value="{{ old('nama', $gtk->nama ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">NIK / No. KITAS @if($isAdmin) <span class="text-error-500">*</span> @endif</label>
            <input type="text" name="nik" {{ $isAdmin ? 'required' : '' }} value="{{ old('nik', $gtk->nik ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Jenis Kelamin <span class="text-error-500">*</span></label>
            <x-ui.searchable-select
                name="jk"
                :options="['L' => 'Laki-laki', 'P' => 'Perempuan']"
                :selected="old('jk', $gtk->jk ?? 'L')"
                :clearable="false"
                placeholder="-- Pilih Jenis Kelamin --" />
        </div>
        <div>
            <label class="{{ $labelCls }}">NUPTK</label>
            <input type="text" name="nuptk" value="{{ old('nuptk', $gtk->nuptk ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Tempat Lahir</label>
            <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $gtk->tempat_lahir ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $dateVal($gtk->tanggal_lahir ?? null)) }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Nama Ibu Kandung</label>
            <input type="text" name="nama_ibu_kandung" value="{{ old('nama_ibu_kandung', $gtk->nama_ibu_kandung ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Email Aktif</label>
            <input type="email" name="email" value="{{ old('email', $gtk->email ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Nomor HP / WhatsApp</label>
            <input type="text" name="hp" value="{{ old('hp', $gtk->hp ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Telepon Rumah</label>
            <input type="text" name="telepon" value="{{ old('telepon', $gtk->telepon ?? '') }}" class="{{ $inputCls }}">
        </div>
    </div>
</div>

{{-- TAB: PRIBADI & DOMISILI --}}
<div x-show="activeTab === 'pribadi'" x-cloak class="space-y-6">
    <div class="border-b border-gray-100 pb-3 dark:border-gray-800">
        <h4 class="text-sm font-bold uppercase tracking-wide text-brand-600 dark:text-brand-400">Data Pribadi, Domisili &amp; Keluarga</h4>
        <p class="text-xs text-gray-500 dark:text-gray-400">Alamat domisili, koordinat lokasi rumah, NPWP, dan status keluarga.</p>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <div class="sm:col-span-2 lg:col-span-3">
            <label class="{{ $labelCls }}">Alamat Jalan</label>
            <textarea name="alamat_jalan" rows="2"
                      class="w-full rounded-xl border border-gray-200 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('alamat_jalan', $gtk->alamat_jalan ?? '') }}</textarea>
        </div>
        <div>
            <label class="{{ $labelCls }}">RT</label>
            <input type="text" name="rt" value="{{ old('rt', $gtk->rt ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">RW</label>
            <input type="text" name="rw" value="{{ old('rw', $gtk->rw ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Nama Dusun</label>
            <input type="text" name="nama_dusun" value="{{ old('nama_dusun', $gtk->nama_dusun ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Desa / Kelurahan</label>
            <input type="text" name="desa_kelurahan" value="{{ old('desa_kelurahan', $gtk->desa_kelurahan ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Kecamatan</label>
            <input type="text" name="kecamatan" value="{{ old('kecamatan', $gtk->kecamatan ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Kode Pos</label>
            <input type="text" name="kode_pos" value="{{ old('kode_pos', $gtk->kode_pos ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Lintang (Latitude)</label>
            <input type="text" name="lintang" placeholder="-9.8928" value="{{ old('lintang', $gtk->lintang ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Bujur (Longitude)</label>
            <input type="text" name="bujur" placeholder="124.2170" value="{{ old('bujur', $gtk->bujur ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">No. Kartu Keluarga (KK)</label>
            <input type="text" name="no_kk" value="{{ old('no_kk', $gtk->no_kk ?? '') }}" class="{{ $inputCls }}">
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 border-t border-gray-100 pt-5 dark:border-gray-800">
        <div>
            <label class="{{ $labelCls }}">Agama</label>
            <x-ui.searchable-select
                name="agama"
                :options="$agamaList->map(fn($r) => ['value' => $r->nama, 'label' => $r->nama])->all()"
                :selected="old('agama', $gtk->agama ?? '')"
                placeholder="-- Pilih Agama --"
                searchPlaceholder="Cari agama..." />
        </div>
        <div>
            <label class="{{ $labelCls }}">NPWP</label>
            <input type="text" name="npwp" value="{{ old('npwp', $gtk->npwp ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Nama Wajib Pajak</label>
            <input type="text" name="nama_wajib_pajak" value="{{ old('nama_wajib_pajak', $gtk->nama_wajib_pajak ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Kewarganegaraan</label>
            <x-ui.searchable-select
                name="kewarganegaraan"
                :options="['Indonesia (WNI)' => 'Indonesia (WNI)', 'Asing (WNA)' => 'Asing (WNA)']"
                :selected="old('kewarganegaraan', $gtk->kewarganegaraan ?? 'Indonesia (WNI)')"
                :clearable="false" />
        </div>
        <div>
            <label class="{{ $labelCls }}">Negara Asal (jika WNA)</label>
            <input type="text" name="kewarganegaraan_negara" value="{{ old('kewarganegaraan_negara', $gtk->kewarganegaraan_negara ?? 'Indonesia') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Status Perkawinan</label>
            <x-ui.searchable-select
                name="status_perkawinan"
                :options="$statusKawinList->map(fn($r) => ['value' => $r->nama, 'label' => $r->nama])->all()"
                :selected="old('status_perkawinan', $gtk->status_perkawinan ?? '')"
                placeholder="-- Pilih Status --"
                searchPlaceholder="Cari status..." />
        </div>
        <div>
            <label class="{{ $labelCls }}">Nama Suami / Istri</label>
            <input type="text" name="nama_suami_istri" value="{{ old('nama_suami_istri', $gtk->nama_suami_istri ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">NIP Suami / Istri</label>
            <input type="text" name="nip_suami_istri" value="{{ old('nip_suami_istri', $gtk->nip_suami_istri ?? '') }}" class="{{ $inputCls }}">
        </div>
        <div>
            <label class="{{ $labelCls }}">Pekerjaan Suami / Istri</label>
            <x-ui.searchable-select
                name="pekerjaan_suami_istri"
                :options="$pekerjaanList->map(fn($r) => ['value' => $r->nama, 'label' => $r->nama])->all()"
                :selected="old('pekerjaan_suami_istri', $gtk->pekerjaan_suami_istri ?? '')"
                placeholder="-- Pilih Pekerjaan --"
                searchPlaceholder="Ketik pekerjaan..." />
        </div>
    </div>
</div>
