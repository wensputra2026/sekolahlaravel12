@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ tab: '{{ session('active_tab', 'pribadi') }}' }">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Kelola biodata pribadi, data orang tua/wali, data periodik, dan foto profil peserta didik.</p>
    </div>

    <form action="{{ route('siswa.profil.update') }}" method="POST" enctype="multipart/form-data" class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        @csrf
        <input type="hidden" name="active_tab" :value="tab">

        <div class="flex flex-wrap gap-1 border-b border-gray-200 bg-gray-50/50 px-4 pt-3 dark:border-gray-800 dark:bg-gray-800/30">
            @foreach(['pribadi' => 'Data Pribadi', 'ortu' => 'Ayah, Ibu & Wali', 'periodik' => 'Data Periodik & Kontak', 'foto' => 'Foto Profil'] as $tk => $tl)
                <button type="button" @click="tab = '{{ $tk }}'" :class="tab === '{{ $tk }}' ? 'border-brand-500 text-brand-600 bg-white dark:bg-gray-900 dark:text-brand-400' : 'border-transparent text-gray-500 hover:text-gray-700'" class="rounded-t-xl border-b-2 px-4 py-2.5 text-xs font-semibold transition">
                    {{ $tl }}
                </button>
            @endforeach
        </div>

        <div class="p-6">
            <div x-show="tab === 'pribadi'" class="space-y-4">
                <div class="rounded-xl border border-brand-200 bg-brand-50/70 p-3.5 text-xs text-brand-800 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300">
                    Data identitas utama (Nama Lengkap, NISN, Kelas) dikelola operator sekolah. Hubungi wali kelas atau TU jika terdapat kesalahan penulisan.
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Nama Lengkap</label>
                        <input type="text" value="{{ $siswa->nama ?? '' }}" disabled class="h-10 w-full rounded-lg border border-gray-200 bg-gray-100 px-3 text-sm text-gray-500 dark:border-gray-800 dark:bg-gray-800/50">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">NISN</label>
                            <input type="text" value="{{ $siswa->nisn ?? '' }}" disabled class="h-10 w-full rounded-lg border border-gray-200 bg-gray-100 px-3 text-sm font-mono text-gray-500 dark:border-gray-800 dark:bg-gray-800/50">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kelas</label>
                            <input type="text" value="{{ $kelas->nama ?? '-' }}" disabled class="h-10 w-full rounded-lg border border-gray-200 bg-gray-100 px-3 text-sm text-gray-500 dark:border-gray-800 dark:bg-gray-800/50">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">NIK</label>
                        <input type="text" name="nik" value="{{ old('nik', $siswa->nik ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">No. KK</label>
                        <input type="text" name="no_kk" value="{{ old('no_kk', $siswa->no_kk ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tempat Lahir</label>
                        <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $siswa->tempat_lahir ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $siswa->tanggal_lahir ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Agama</label>
                        @php
                            $siswaAgamaSelected = old('agama', \App\Support\ReferenceMatcher::matchAgama($siswa->agama ?? '', $agamaList ?? []));
                        @endphp
                        <select name="agama" class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="">-- Pilih --</option>
                            @foreach($agamaList ?? [] as $ag)
                                <option value="{{ $ag }}" {{ $siswaAgamaSelected === $ag ? 'selected' : '' }}>{{ $ag }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Alamat Jalan</label>
                        <input type="text" name="alamat" value="{{ old('alamat', $siswa->alamat ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>
            </div>

            <div x-show="tab === 'ortu'" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-6">
                @foreach(['ayah' => 'Data Ayah', 'ibu' => 'Data Ibu', 'wali' => 'Data Wali'] as $ok => $ol)
                    <div class="space-y-3 rounded-xl border border-gray-100 p-4 dark:border-gray-800">
                        <h4 class="text-xs font-bold uppercase text-brand-600">{{ $ol }}</h4>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Nama</label>
                            <input type="text" name="nama_{{ $ok }}" value="{{ old('nama_' . $ok, $siswa->{'nama_' . $ok} ?? '') }}" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">NIK</label>
                            <input type="text" name="nik_{{ $ok }}" value="{{ old('nik_' . $ok, $siswa->{'nik_' . $ok} ?? '') }}" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Pekerjaan</label>
                            <input type="text" name="pekerjaan_{{ $ok }}" value="{{ old('pekerjaan_' . $ok, $siswa->{'pekerjaan_' . $ok} ?? '') }}" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Pendidikan</label>
                            <input type="text" name="pendidikan_{{ $ok }}" value="{{ old('pendidikan_' . $ok, $siswa->{'pendidikan_' . $ok} ?? '') }}" class="h-9 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                    </div>
                @endforeach
            </div>

            <div x-show="tab === 'periodik'" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">No. HP / WhatsApp</label>
                    <input type="text" name="hp" value="{{ old('hp', $siswa->hp ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email', $siswa->email ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Telepon Rumah</label>
                    <input type="text" name="telepon" value="{{ old('telepon', $siswa->telepon ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tinggi Badan (cm)</label>
                    <input type="number" name="tinggi_badan" value="{{ old('tinggi_badan', $siswa->tinggi_badan ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Berat Badan (kg)</label>
                    <input type="number" name="berat_badan" value="{{ old('berat_badan', $siswa->berat_badan ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Jumlah Saudara</label>
                    <input type="number" name="jumlah_saudara" value="{{ old('jumlah_saudara', $siswa->jumlah_saudara ?? '') }}" class="h-10 w-full rounded-lg border border-gray-300 bg-transparent px-3 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
            </div>

            <div x-show="tab === 'foto'" x-cloak class="flex flex-col sm:flex-row items-center gap-6"
                 x-data="{ preview: @js(person_avatar($effectiveFoto ?? ($siswa->foto ?? null), $siswa->jk ?? $siswa->jenis_kelamin ?? null, 'siswa')) }">
                <div class="h-28 w-28 rounded-2xl border border-gray-200 bg-gray-50 overflow-hidden flex items-center justify-center dark:border-gray-700 dark:bg-gray-800 shrink-0">
                    <img :src="preview" alt="Foto Siswa" class="h-full w-full object-cover">
                </div>
                <div class="space-y-2.5">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Unggah Foto Profil Baru (JPG/PNG/WebP, maks 2MB)</label>
                    <input type="file" name="foto" accept="image/*" @change="const f = $event.target.files?.[0]; if (f) preview = URL.createObjectURL(f);"
                           class="block text-xs text-gray-600 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 cursor-pointer">
                    <p class="text-[11px] text-gray-400">Foto akan otomatis tersinkronisasi di Beranda APK, Profil, Chat, dan Data Induk Siswa.</p>
                </div>
            </div>
        </div>

        <div class="flex justify-end px-6 py-4 border-t border-gray-100 bg-gray-50/40 dark:border-gray-800 dark:bg-gray-800/20">
            <button type="submit" class="rounded-xl bg-brand-500 px-6 py-2.5 text-xs font-semibold text-white hover:bg-brand-600 transition">Simpan Perubahan Profil</button>
        </div>
    </form>
</div>
@endsection
