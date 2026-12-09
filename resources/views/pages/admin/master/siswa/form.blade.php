@extends('layouts.app')

@section('content')
@php
    $isEdit = isset($siswa) && $siswa->exists;
    $initialTab = session('active_tab', old('active_tab', request()->query('tab', 'identitas')));
    $fotoPreviewUrl = person_avatar($effective_foto ?? ($siswa->foto ?? null), $siswa->jk ?? 'L', 'siswa');
    $hasCustomFoto = !empty($effective_foto);
    $percent = (int) ($completion['percent'] ?? 0);
    $percentColor = $percent >= 80 ? 'bg-success-500' : ($percent >= 50 ? 'bg-warning-500' : 'bg-error-500');

    $berkasItems = [
        'file_kk' => 'Kartu Keluarga (KK)',
        'ijazah_sd' => 'Ijazah SD / Sederajat',
        'ijazah_smp' => 'Ijazah SMP / MTs',
        'ijazah_sma' => 'Ijazah SMA',
        'skl' => 'Surat Keterangan Lulus (SKL)',
        'e_ijazah' => 'E-Ijazah Digital',
        'file_sktm' => 'Surat Keterangan Tidak Mampu (SKTM)',
        'file_slip_gaji' => 'Slip Gaji / Penghasilan Orang Tua',
        'file_bansos' => 'Kartu Bansos / KIP / PKH / KKS',
    ];

    $tabs = [
        ['key' => 'identitas', 'label' => 'Identitas'],
        ['key' => 'akademik', 'label' => 'Kelas & Akademik'],
        ['key' => 'alamat', 'label' => 'Alamat & Kontak'],
        ['key' => 'ortu', 'label' => 'Ayah, Ibu & Wali'],
        ['key' => 'periodik', 'label' => 'Periodik & PIP/KIP'],
        ['key' => 'berkas', 'label' => 'Berkas Digital'],
    ];
    if ($isEdit) {
        $tabs[] = ['key' => 'riwayat', 'label' => 'Riwayat Kelas (' . $history->count() . ')'];
    }
@endphp

<div class="w-full max-w-full min-w-0 space-y-6">

    <!-- Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 sm:text-2xl dark:text-white">
                {{ $title }}
            </h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm dark:text-gray-400">
                {{ $isEdit ? 'Kelola foto profil, biodata lengkap Dapodik, orang tua/wali, berkas ijazah, dan akun APK peserta didik.' : 'Tambahkan data peserta didik baru ke dalam pangkalan data siswa.' }}
            </p>
        </div>
        <a href="{{ route('admin.master.siswa.index') }}"
            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 transition">
            <span>Kembali ke Daftar Siswa</span>
        </a>
    </div>

    <!-- Alerts -->
    @if(session('success'))
        <div class="flex items-center justify-between rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300" role="alert">
            <div class="flex items-center gap-3">
                <span class="flex size-8 items-center justify-center rounded-lg bg-success-500 text-white shrink-0">
                    <x-svg.check class="size-4" />
                </span>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-success-600 hover:text-success-800 dark:text-success-400 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">
            <div class="flex items-center gap-2 font-bold mb-1">
                <x-svg.alert class="size-4 text-error-500" />
                <span>Terjadi kesalahan pengisian formulir:</span>
            </div>
            <ul class="list-disc ps-5 space-y-1 text-xs">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ $isEdit ? route('admin.master.siswa.update', $siswa->id) : route('admin.master.siswa.store') }}"
          method="POST"
          enctype="multipart/form-data"
          x-data="{
              activeTab: @js($initialTab),
              fotoPreview: @js($fotoPreviewUrl),
              hapusFoto: false
          }"
          class="space-y-6">
        @csrf
        @if($isEdit)
            @method('PUT')
        @endif
        <input type="hidden" name="active_tab" :value="activeTab">

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-12 items-start">

            <!-- Left Column: Foto Siswa, Ringkasan, Akun Login APK -->
            <div class="xl:col-span-3 space-y-5">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex flex-col items-center text-center">
                        <div class="relative size-32 overflow-hidden rounded-2xl border-4 border-brand-50 bg-gray-100 shadow-theme-sm dark:border-gray-800 dark:bg-gray-800">
                            <img :src="hapusFoto ? @js(person_avatar(null, $siswa->jk ?? 'L', 'siswa')) : fotoPreview"
                                 alt="{{ $siswa->nama ?? 'Foto Siswa' }}"
                                 class="h-full w-full object-cover">
                        </div>

                        <h3 class="mt-3.5 text-base font-bold text-gray-900 dark:text-white leading-snug">
                            {{ $siswa->nama ?? 'Peserta Didik Baru' }}
                        </h3>
                        <p class="mt-0.5 text-xs font-mono text-gray-500 dark:text-gray-400">
                            NISN: {{ !empty($siswa->nisn) ? $siswa->nisn : '-' }}
                        </p>
                        @if(!empty($siswa->nipd))
                            <p class="text-[11px] font-mono text-gray-400">NIPD: {{ $siswa->nipd }}</p>
                        @endif

                        @if($isEdit)
                            <div class="mt-2 flex flex-wrap justify-center gap-1.5">
                                <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                    {{ $siswa->kelas?->nama ?? ($siswa->rombel_saat_ini ?: 'Belum Ada Kelas') }}
                                </span>
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ ($siswa->status ?? 'Aktif') === 'Aktif' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                    {{ $siswa->status ?? 'Aktif' }}
                                </span>
                            </div>
                        @endif
                    </div>

                    @if($isEdit)
                        <div class="mt-5 border-t border-gray-100 pt-4 dark:border-gray-800">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-medium text-gray-600 dark:text-gray-400">Kelengkapan Biodata</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ $percent }}%</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                <div class="h-full rounded-full transition-all duration-300 {{ $percentColor }}" style="width: {{ $percent }}%"></div>
                            </div>
                            <p class="mt-1.5 text-[11px] text-gray-400">
                                {{ $completion['filled'] ?? 0 }} dari {{ $completion['total'] ?? 12 }} poin utama terisi.
                            </p>
                        </div>
                    @endif

                    <!-- Upload & Hapus Foto -->
                    <div class="mt-5 border-t border-gray-100 pt-4 space-y-2.5 dark:border-gray-800">
                        <label for="siswaFotoInput" class="block text-xs font-semibold text-gray-700 dark:text-gray-300">
                            Upload / Ganti Foto Siswa
                        </label>
                        <input type="file"
                               id="siswaFotoInput"
                               name="foto"
                               accept="image/jpeg,image/png,image/webp"
                               @change="const f = $event.target.files?.[0]; if (f) { fotoPreview = URL.createObjectURL(f); hapusFoto = false; }"
                               class="block w-full text-xs text-gray-500 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:text-gray-400 dark:file:bg-brand-500/15 dark:file:text-brand-300 cursor-pointer">
                        <p class="text-[11px] text-gray-400">Format: JPG, PNG, WebP (Maks 4MB). Otomatis tersinkron ke APK &amp; Chat.</p>

                        @if($isEdit && $hasCustomFoto)
                            <label class="flex items-center gap-2 pt-1 text-xs font-medium text-error-600 dark:text-error-400 cursor-pointer">
                                <input type="checkbox" name="hapus_foto" value="1" x-model="hapusFoto"
                                       class="size-4 rounded border-gray-300 text-error-600 focus:ring-error-500">
                                <span>Hapus foto saat ini (kembali ke avatar)</span>
                            </label>
                        @endif
                    </div>
                </div>

                <!-- Card Akun Portal APK Siswa -->
                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex items-center gap-2 border-b border-gray-100 pb-3 mb-3.5 dark:border-gray-800">
                        <span class="flex size-7 items-center justify-center rounded-lg bg-blue-light-50 text-blue-light-600 dark:bg-blue-light-500/15 dark:text-blue-light-400">
                            <x-svg.key class="size-4" />
                        </span>
                        <div>
                            <h4 class="text-sm font-bold text-gray-900 dark:text-white">Akun Portal APK</h4>
                            <p class="text-[11px] text-gray-400">Login eksklusif APK Android</p>
                        </div>
                    </div>

                    @if($isEdit && $account)
                        <div class="space-y-2.5 text-xs">
                            <div>
                                <span class="block text-[11px] text-gray-400">Username / NISN Login</span>
                                <span class="font-mono font-bold text-gray-800 dark:text-white">{{ $account->username ?? ($siswa->nisn ?: $account->email) }}</span>
                            </div>
                            <div>
                                <span class="block text-[11px] text-gray-400">Email Terdaftar</span>
                                <span class="text-gray-700 dark:text-gray-300 break-all">{{ $account->email }}</span>
                            </div>
                            <div>
                                <span class="block text-[11px] text-gray-400">Status Sandi Pertama</span>
                                @if(!empty($account->must_change_password))
                                    <span class="mt-0.5 inline-flex rounded-full bg-warning-50 px-2 py-0.5 text-[10px] font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">Belum Ganti Sandi NISN</span>
                                @else
                                    <span class="mt-0.5 inline-flex rounded-full bg-success-50 px-2 py-0.5 text-[10px] font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-400">Sudah Mengubah Sandi</span>
                                @endif
                            </div>

                            <label class="flex items-start gap-2 pt-2 border-t border-gray-100 dark:border-gray-800 text-xs font-medium text-gray-700 dark:text-gray-300 cursor-pointer">
                                <input type="checkbox" name="reset_password_nisn" value="1" class="mt-0.5 size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                                <span>Reset password akun ke <strong>NISN</strong> &amp; wajibkan ganti sandi saat login</span>
                            </label>
                        </div>
                    @else
                        <div class="space-y-3 text-xs text-gray-600 dark:text-gray-400">
                            <p>{{ $isEdit ? 'Siswa ini belum memiliki akun login APK.' : 'Akun login siswa menggunakan NISN sebagai username & sandi awal.' }}</p>
                            <label class="flex items-center gap-2 font-medium text-gray-700 dark:text-gray-300 cursor-pointer">
                                <input type="checkbox" name="create_account" value="1" {{ !$isEdit ? 'checked' : '' }} class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500">
                                <span>Buat akun login APK (NISN)</span>
                            </label>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right Column: Multi-Tab Form -->
            <div class="xl:col-span-9 min-w-0">
                <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">

                    <!-- Tab Bar -->
                    <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-800">
                        <div class="flex flex-wrap gap-1.5 max-md:flex-nowrap max-md:overflow-x-auto no-scrollbar" role="tablist">
                            @foreach($tabs as $tab)
                                <button type="button"
                                        @click="activeTab = '{{ $tab['key'] }}'"
                                        :class="activeTab === '{{ $tab['key'] }}'
                                            ? 'bg-brand-500 text-white shadow-theme-xs'
                                            : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                                        class="whitespace-nowrap rounded-xl px-3.5 py-2 text-xs font-semibold transition cursor-pointer">
                                    {{ $tab['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="p-6 space-y-6">

                        <!-- TAB 1: IDENTITAS -->
                        <div x-show="activeTab === 'identitas'" x-cloak class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Nama Lengkap <span class="text-error-500">*</span></label>
                                    <input type="text" name="nama" value="{{ old('nama', $siswa->nama ?? '') }}" required
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">NISN</label>
                                    <input type="text" name="nisn" value="{{ old('nisn', $siswa->nisn ?? '') }}" placeholder="10 Digit NISN"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 font-mono text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">NIPD / No. Induk</label>
                                    <input type="text" name="nipd" value="{{ old('nipd', $siswa->nipd ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 font-mono text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">NIK (16 Digit)</label>
                                    <input type="text" name="nik" value="{{ old('nik', $siswa->nik ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 font-mono text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Nomor Kartu Keluarga (KK)</label>
                                    <input type="text" name="no_kk" value="{{ old('no_kk', $siswa->no_kk ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 font-mono text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">No. Registrasi Akta Lahir</label>
                                    <input type="text" name="no_registrasi_akta_lahir" value="{{ old('no_registrasi_akta_lahir', $siswa->no_registrasi_akta_lahir ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jenis Kelamin <span class="text-error-500">*</span></label>
                                    <select name="jk" required class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                        <option value="L" {{ old('jk', $siswa->jk ?? '') === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
                                        <option value="P" {{ old('jk', $siswa->jk ?? '') === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Agama</label>
                                    @php
                                        $selectedAgama = old('agama', \App\Support\ReferenceMatcher::matchAgama($siswa->agama ?? '', $agama_list ?? []));
                                    @endphp
                                    <select name="agama" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                        <option value="">-- Pilih Agama --</option>
                                        @foreach($agama_list ?? [] as $ag)
                                            @php $agName = is_object($ag) ? $ag->nama : $ag; @endphp
                                            <option value="{{ $agName }}" {{ $selectedAgama === $agName ? 'selected' : '' }}>{{ $agName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Anak Ke-</label>
                                    <input type="number" name="anak_ke" value="{{ old('anak_ke', $siswa->anak_ke ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tempat Lahir</label>
                                    <input type="text" name="tempat_lahir" value="{{ old('tempat_lahir', $siswa->tempat_lahir ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tanggal Lahir</label>
                                    <input type="date" name="tanggal_lahir" value="{{ old('tanggal_lahir', $siswa->tanggal_lahir ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Berkebutuhan Khusus</label>
                                    <select name="kebutuhan_khusus" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                        @foreach($kebutuhan_khusus_list ?? [] as $kk)
                                            @php $kkName = is_object($kk) ? $kk->nama : $kk; @endphp
                                            <option value="{{ $kkName }}" {{ old('kebutuhan_khusus', $siswa->kebutuhan_khusus ?? 'Tidak') === $kkName ? 'selected' : '' }}>{{ $kkName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Kewarganegaraan</label>
                                    <input type="text" name="kewarganegaraan" value="{{ old('kewarganegaraan', $siswa->kewarganegaraan ?? 'WNI') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Nama Negara</label>
                                    <input type="text" name="nama_negara" value="{{ old('nama_negara', $siswa->nama_negara ?? 'Indonesia') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: KELAS & AKADEMIK -->
                        <div x-show="activeTab === 'akademik'" x-cloak class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Rombel / Kelas</label>
                                    <select name="id_kelas" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                        <option value="">-- Pilih Kelas --</option>
                                        @foreach($kelasList as $k)
                                            <option value="{{ $k->id }}" {{ old('id_kelas', $siswa->id_kelas ?? '') == $k->id ? 'selected' : '' }}>
                                                {{ $k->nama }} (Tingkat {{ $k->tingkat }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Guru Wali</label>
                                    <select name="guru_wali_id" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                        <option value="">-- Belum Ditentukan --</option>
                                        @foreach($gtk_list ?? [] as $g)
                                            <option value="{{ $g->id }}" {{ old('guru_wali_id', $siswa->guru_wali_id ?? '') == $g->id ? 'selected' : '' }}>{{ $g->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Status Siswa <span class="text-error-500">*</span></label>
                                    <select name="status" required class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                        @foreach(['Aktif' => 'Aktif', 'Lulus' => 'Lulus', 'Keluar' => 'Keluar / DO', 'Pindah' => 'Pindah Sekolah', 'Nonaktif' => 'Nonaktif'] as $stVal => $stLbl)
                                            <option value="{{ $stVal }}" {{ old('status', $siswa->status ?? 'Aktif') === $stVal ? 'selected' : '' }}>{{ $stLbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jenis Pendaftaran</label>
                                    <input type="text" name="jenis_pendaftaran" value="{{ old('jenis_pendaftaran', $siswa->jenis_pendaftaran ?? '') }}" placeholder="Siswa Baru / Pindahan"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tanggal Masuk / Registrasi</label>
                                    <input type="date" name="tanggal_masuk" value="{{ old('tanggal_masuk', $siswa->tanggal_masuk ?? ($siswa->tanggal_registrasi ?? '')) }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Sekolah Asal (SMP/MTs)</label>
                                    <input type="text" name="sekolah_asal" value="{{ old('sekolah_asal', $siswa->sekolah_asal ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">No. Peserta UN</label>
                                    <input type="text" name="no_peserta_ujian_nasional" value="{{ old('no_peserta_ujian_nasional', $siswa->no_peserta_ujian_nasional ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 font-mono text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">No. Seri Ijazah</label>
                                    <input type="text" name="no_seri_ijazah" value="{{ old('no_seri_ijazah', $siswa->no_seri_ijazah ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 font-mono text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">SKHUN</label>
                                    <input type="text" name="skhun" value="{{ old('skhun', $siswa->skhun ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 font-mono text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                            </div>

                            <div class="pt-4 border-t border-gray-100 dark:border-gray-800">
                                <h4 class="text-xs font-bold text-gray-600 dark:text-gray-400 uppercase tracking-wider mb-3">Mutasi / Keluar (Jika Lulus / Pindah / Keluar)</h4>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Keluar Karena</label>
                                        <select name="keluar_karena" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                            <option value="">-- Tidak Ada --</option>
                                            @foreach($alasan_keluar_list ?? [] as $ak)
                                                @php $akName = is_object($ak) ? $ak->nama : $ak; @endphp
                                                <option value="{{ $akName }}" {{ old('keluar_karena', $siswa->keluar_karena ?? '') === $akName ? 'selected' : '' }}>{{ $akName }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tanggal Keluar</label>
                                        <input type="date" name="tanggal_keluar" value="{{ old('tanggal_keluar', $siswa->tanggal_keluar ?? '') }}"
                                            class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Keterangan Keluar</label>
                                        <input type="text" name="alasan_keluar" value="{{ old('alasan_keluar', $siswa->alasan_keluar ?? '') }}"
                                            class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: ALAMAT & KONTAK -->
                        <div x-show="activeTab === 'alamat'" x-cloak class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">No. HP / WA Siswa</label>
                                    <input type="text" name="hp" value="{{ old('hp', $siswa->hp ?? '') }}" placeholder="08XXXXXXXXXX"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">No. WA / Telepon Orang Tua</label>
                                    <input type="text" name="no_wa_ortu" value="{{ old('no_wa_ortu', $siswa->no_wa_ortu ?? ($siswa->telepon ?? '')) }}" placeholder="08XXXXXXXXXX"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Email Siswa</label>
                                    <input type="email" name="email" value="{{ old('email', $siswa->email ?? '') }}"
                                        class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Alamat Lengkap</label>
                                <textarea name="alamat" rows="2" class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('alamat', $siswa->alamat ?? '') }}</textarea>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">RT</label>
                                    <input type="text" name="rt" value="{{ old('rt', $siswa->rt ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">RW</label>
                                    <input type="text" name="rw" value="{{ old('rw', $siswa->rw ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Dusun</label>
                                    <input type="text" name="dusun" value="{{ old('dusun', $siswa->dusun ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Desa / Kelurahan</label>
                                    <input type="text" name="kelurahan" value="{{ old('kelurahan', $siswa->kelurahan ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Kecamatan</label>
                                    <input type="text" name="kecamatan" value="{{ old('kecamatan', $siswa->kecamatan ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Kode Pos</label>
                                    <input type="text" name="kode_pos" value="{{ old('kode_pos', $siswa->kode_pos ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jenis Tinggal</label>
                                    <select name="jenis_tinggal" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                        <option value="">-- Pilih --</option>
                                        @foreach($jenis_tinggal_list ?? [] as $jt)
                                            @php $jtName = is_object($jt) ? $jt->nama : $jt; @endphp
                                            <option value="{{ $jtName }}" {{ old('jenis_tinggal', $siswa->jenis_tinggal ?? ($siswa->tempat_tinggal ?? '')) === $jtName ? 'selected' : '' }}>{{ $jtName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Alat Transportasi</label>
                                    <select name="alat_transportasi" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                        <option value="">-- Pilih --</option>
                                        @foreach($moda_transportasi_list ?? [] as $mt)
                                            @php $mtName = is_object($mt) ? $mt->nama : $mt; @endphp
                                            <option value="{{ $mtName }}" {{ old('alat_transportasi', $siswa->alat_transportasi ?? ($siswa->moda_transportasi ?? '')) === $mtName ? 'selected' : '' }}>{{ $mtName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jarak ke Sekolah (km)</label>
                                    <input type="text" name="jarak_rumah_ke_sekolah_km" value="{{ old('jarak_rumah_ke_sekolah_km', $siswa->jarak_rumah_ke_sekolah_km ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Waktu Tempuh (Menit)</label>
                                    <input type="number" name="waktu_tempuh_menit" value="{{ old('waktu_tempuh_menit', $siswa->waktu_tempuh_menit ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Lintang (Latitude)</label>
                                    <input type="text" name="lintang" value="{{ old('lintang', $siswa->lintang ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 font-mono text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Bujur (Longitude)</label>
                                    <input type="text" name="bujur" value="{{ old('bujur', $siswa->bujur ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 font-mono text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                            </div>
                        </div>

                        <!-- TAB 4: AYAH, IBU & WALI -->
                        <div x-show="activeTab === 'ortu'" x-cloak class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                            @foreach(['ayah' => 'Data Ayah Kandung', 'ibu' => 'Data Ibu Kandung', 'wali' => 'Data Wali (Opsional)'] as $ok => $ol)
                                <div class="space-y-3 rounded-2xl border border-gray-100 bg-gray-50/40 p-4 dark:border-gray-800 dark:bg-gray-900/40">
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-brand-600 dark:text-brand-400">{{ $ol }}</h4>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Nama</label>
                                        <input type="text" name="{{ $ok }}_nama" value="{{ old($ok . '_nama', $siswa->{$ok . '_nama'} ?? '') }}"
                                            class="w-full h-9 rounded-lg border border-gray-200 bg-white px-3 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2.5">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">NIK</label>
                                            <input type="text" name="{{ $ok }}_nik" value="{{ old($ok . '_nik', $siswa->{$ok . '_nik'} ?? '') }}"
                                                class="w-full h-9 rounded-lg border border-gray-200 bg-white px-2.5 font-mono text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Tahun Lahir</label>
                                            <input type="text" name="{{ $ok }}_tahun_lahir" value="{{ old($ok . '_tahun_lahir', $siswa->{$ok . '_tahun_lahir'} ?? '') }}" placeholder="YYYY"
                                                class="w-full h-9 rounded-lg border border-gray-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Pendidikan Terakhir</label>
                                        <select name="{{ $ok }}_jenjang_pendidikan" class="w-full h-9 rounded-lg border border-gray-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                            <option value="">-- Pilih --</option>
                                            @foreach($jenjang_pendidikan_list ?? [] as $jp)
                                                @php $jpName = is_object($jp) ? $jp->nama : $jp; @endphp
                                                <option value="{{ $jpName }}" {{ old($ok . '_jenjang_pendidikan', $siswa->{$ok . '_jenjang_pendidikan'} ?? '') === $jpName ? 'selected' : '' }}>{{ $jpName }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Pekerjaan</label>
                                        <select name="{{ $ok }}_pekerjaan" class="w-full h-9 rounded-lg border border-gray-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                            <option value="">-- Pilih --</option>
                                            @foreach($pekerjaan_list ?? [] as $pk)
                                                @php $pkName = is_object($pk) ? $pk->nama : $pk; @endphp
                                                <option value="{{ $pkName }}" {{ old($ok . '_pekerjaan', $siswa->{$ok . '_pekerjaan'} ?? '') === $pkName ? 'selected' : '' }}>{{ $pkName }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Penghasilan</label>
                                        <select name="{{ $ok }}_penghasilan" class="w-full h-9 rounded-lg border border-gray-200 bg-white px-2.5 text-xs dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                            <option value="">-- Pilih --</option>
                                            @foreach($penghasilan_list ?? [] as $ph)
                                                @php $phName = is_object($ph) ? $ph->nama : $ph; @endphp
                                                <option value="{{ $phName }}" {{ old($ok . '_penghasilan', $siswa->{$ok . '_penghasilan'} ?? '') === $phName ? 'selected' : '' }}>{{ $phName }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <!-- TAB 5: PERIODIK & PIP/KIP -->
                        <div x-show="activeTab === 'periodik'" x-cloak class="space-y-5">
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tinggi Badan (cm)</label>
                                    <input type="text" name="tinggi_badan" value="{{ old('tinggi_badan', $siswa->tinggi_badan ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Berat Badan (kg)</label>
                                    <input type="text" name="berat_badan" value="{{ old('berat_badan', $siswa->berat_badan ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Lingkar Kepala (cm)</label>
                                    <input type="text" name="lingkar_kepala" value="{{ old('lingkar_kepala', $siswa->lingkar_kepala ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Jumlah Saudara Kandung</label>
                                    <input type="text" name="jml_saudara_kandung" value="{{ old('jml_saudara_kandung', $siswa->jml_saudara_kandung ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-gray-100 dark:border-gray-800">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Penerima KIP</label>
                                    <select name="penerima_kip" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                        <option value="">-- Pilih --</option>
                                        <option value="Ya" {{ old('penerima_kip', $siswa->penerima_kip ?? '') === 'Ya' ? 'selected' : '' }}>Ya</option>
                                        <option value="Tidak" {{ old('penerima_kip', $siswa->penerima_kip ?? '') === 'Tidak' ? 'selected' : '' }}>Tidak</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Nomor KIP</label>
                                    <input type="text" name="nomor_kip" value="{{ old('nomor_kip', $siswa->nomor_kip ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 font-mono text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Nama Tertera di KIP</label>
                                    <input type="text" name="nama_di_kip" value="{{ old('nama_di_kip', $siswa->nama_di_kip ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Nomor KKS</label>
                                    <input type="text" name="nomor_kks" value="{{ old('nomor_kks', $siswa->nomor_kks ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 font-mono text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Layak PIP</label>
                                    <select name="layak_pip" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                                        <option value="">-- Pilih --</option>
                                        <option value="Ya" {{ old('layak_pip', $siswa->layak_pip ?? '') === 'Ya' ? 'selected' : '' }}>Ya</option>
                                        <option value="Tidak" {{ old('layak_pip', $siswa->layak_pip ?? '') === 'Tidak' ? 'selected' : '' }}>Tidak</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Alasan Layak PIP</label>
                                    <input type="text" name="alasan_layak_pip" value="{{ old('alasan_layak_pip', $siswa->alasan_layak_pip ?? '') }}" class="w-full h-10 rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                            </div>
                        </div>

                        <!-- TAB 6: BERKAS DIGITAL -->
                        <div x-show="activeTab === 'berkas'" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($berkasItems as $bField => $bLabel)
                                @php
                                    $existingVal = $isEdit ? ($siswa->{$bField} ?? null) : null;
                                    $existingRel = $existingVal ? \App\Services\PhotoSyncService::resolveExistingRelativePath($existingVal, 'siswa') : null;
                                @endphp
                                <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-800 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <label class="text-xs font-semibold text-gray-800 dark:text-white">{{ $bLabel }}</label>
                                        @if($existingRel)
                                            <a href="{{ asset($existingRel) }}" target="_blank" class="text-[11px] font-semibold text-brand-600 hover:underline dark:text-brand-400">Lihat File</a>
                                        @elseif($existingVal)
                                            <span class="text-[11px] text-warning-600">Tercatat ({{ basename($existingVal) }})</span>
                                        @else
                                            <span class="text-[11px] text-gray-400">Belum diunggah</span>
                                        @endif
                                    </div>
                                    <input type="file" name="{{ $bField }}" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                        class="block w-full text-xs text-gray-500 file:me-3 file:rounded-lg file:border-0 file:bg-gray-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-gray-700 dark:text-gray-400 dark:file:bg-gray-800 dark:file:text-gray-200 cursor-pointer">
                                </div>
                            @endforeach
                        </div>

                        <!-- TAB 7: RIWAYAT KELAS -->
                        @if($isEdit)
                            <div x-show="activeTab === 'riwayat'" x-cloak>
                                <div class="overflow-x-auto rounded-xl border border-gray-100 dark:border-gray-800">
                                    <table class="w-full text-start text-xs sm:text-sm">
                                        <thead>
                                            <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/30">
                                                <th class="px-4 py-3 text-start">Tahun Ajaran</th>
                                                <th class="px-4 py-3 text-start">Semester</th>
                                                <th class="px-4 py-3 text-start">Kelas</th>
                                                <th class="px-4 py-3 text-start">Status</th>
                                                <th class="px-4 py-3 text-end">Arsip</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                            @forelse($history as $h)
                                                <tr>
                                                    <td class="px-4 py-3 font-medium text-gray-800 dark:text-white">{{ $h->tahun_ajaran ?: '-' }}</td>
                                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $h->semester ?: '-' }}</td>
                                                    <td class="px-4 py-3 font-semibold text-brand-600 dark:text-brand-400">{{ $h->nama_kelas ?: '-' }}</td>
                                                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300">{{ $h->status ?: '-' }}</td>
                                                    <td class="px-4 py-3 text-end">
                                                        @if((int) $h->id === (int) $siswa->id)
                                                            <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[10px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">Sedang Diedit</span>
                                                        @else
                                                            <a href="{{ route('admin.master.siswa.edit', $h->id) }}" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400">Buka Data TA Ini</a>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="5" class="px-4 py-6 text-center text-xs text-gray-400">Belum ada riwayat kelas di tahun ajaran lain.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                    </div>

                    <!-- Form Footer Actions -->
                    <div class="flex flex-wrap items-center justify-end gap-3 px-6 py-4 border-t border-gray-100 bg-gray-50/40 dark:border-gray-800 dark:bg-gray-900/40">
                        <a href="{{ route('admin.master.siswa.index') }}"
                            class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-xs sm:text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Kembali
                        </a>
                        <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-500 px-6 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition cursor-pointer">
                            <x-svg.check class="size-4" />
                            <span>{{ $isEdit ? 'Simpan Perubahan Siswa' : 'Tambah Siswa' }}</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>
@endsection
