@props([
    'actionUrl',
    'backUrl' => null,
    'submitLabel' => 'Simpan Data',
    'isAdmin' => false,
    'method' => 'POST',
    'pageGtk' => null,
    'gtk' => null,
    'account' => null,
    'school' => null,
    'active_year' => null,
    'dokumenList' => [],
    'agamaList' => collect(),
    'statusKawinList' => collect(),
    'pekerjaanList' => collect(),
    'statusPegawaiList' => collect(),
    'jenjangPendidikanList' => collect(),
    'jenisPtkList' => collect(),
    'lembagaAngkatList' => collect(),
    'pangkatGolonganList' => collect(),
    'sumberGajiList' => collect(),
    'bankList' => collect(),
    'kebutuhanKhususList' => collect(),
    'kategoriKaryaTulisList' => collect(),
    'tugasTambahanList' => collect(),
    'assignedTasks' => [],
    'assignedMapel' => collect(),
    'mapelList' => collect(),
    'kelasList' => collect(),
    'riwayatPendidikan' => collect(),
    'riwayatSertifikasi' => collect(),
    'riwayatKepangkatan' => collect(),
    'riwayatBeasiswa' => collect(),
    'riwayatDiklat' => collect(),
    'riwayatKaryaTulis' => collect(),
    'riwayatPenghargaan' => collect(),
    'riwayatGajiBerkala' => collect(),
    'riwayatBuku' => collect(),
    'riwayatTunjangan' => collect(),
    'dataAnak' => collect(),
    'riwayatStruktural' => collect(),
    'riwayatFungsional' => collect(),
    'riwayatKarir' => collect(),
    'completion' => ['percent' => 0, 'filled' => 0, 'total' => 14, 'missing' => []],
])

@php
    $initialTab = session('active_tab', old('active_tab', request()->query('tab', 'identitas')));
    $jenjangOpts = $jenjangPendidikanList->pluck('nama', 'nama')->all();
    $kategoriOpts = $kategoriKaryaTulisList->pluck('nama', 'nama')->all();
    $mapelOpts = $mapelList->mapWithKeys(fn ($m) => [(string) $m->id => trim($m->nama . (!empty($m->kode) ? " ({$m->kode})" : ''))])->all();
    $kelasOpts = $kelasList->mapWithKeys(fn ($k) => [(string) $k->id => $k->nama])->all();

    $tabs = [
        ['key' => 'identitas', 'label' => 'Identitas'],
        ['key' => 'pribadi', 'label' => 'Pribadi'],
        ['key' => 'kepegawaian', 'label' => 'Kepegawaian'],
        ['key' => 'kompetensi', 'label' => 'Kompetensi'],
        ['key' => 'pendidikan', 'label' => 'Pendidikan'],
        ['key' => 'sertifikasi', 'label' => 'Sertifikasi'],
        ['key' => 'kepangkatan', 'label' => 'Kepangkatan'],
        ['key' => 'anak', 'label' => 'Anak'],
        ['key' => 'beasiswa', 'label' => 'Beasiswa'],
        ['key' => 'diklat', 'label' => 'Diklat'],
        ['key' => 'karya_tulis', 'label' => 'Karya Tulis'],
        ['key' => 'penghargaan', 'label' => 'Penghargaan'],
        ['key' => 'gaji_berkala', 'label' => 'Gaji Berkala'],
        ['key' => 'buku', 'label' => 'Buku'],
        ['key' => 'tunjangan', 'label' => 'Tunjangan'],
        ['key' => 'berkas', 'label' => 'Berkas'],
    ];

    if ($isAdmin) {
        $tabs[] = ['key' => 'mengajar', 'label' => 'Mengajar'];
        $tabs[] = ['key' => 'keluar', 'label' => 'Keluar', 'danger' => true];
    } else {
        $tabs[] = ['key' => 'struktural', 'label' => 'Struktural'];
        $tabs[] = ['key' => 'fungsional', 'label' => 'Fungsional'];
        $tabs[] = ['key' => 'karir', 'label' => 'Karir'];
    }
@endphp

<form action="{{ $actionUrl }}"
      method="POST"
      enctype="multipart/form-data"
      x-data="{ activeTab: @js($initialTab) }"
      class="space-y-6">
    @csrf
    @if(strtoupper($method) !== 'POST')
        @method($method)
    @endif

    <input type="hidden" name="_form_submitted" value="1">
    <input type="hidden" name="active_tab" :value="activeTab">
    @if($pageGtk)
        <input type="hidden" name="page_gtk" value="{{ $pageGtk }}">
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12 items-start">
        {{-- Left Column: Avatar, Completion, Akun PTK --}}
        <div class="xl:col-span-3">
            <x-main.gtk.profile.sidebar-account-card
                :gtk="$gtk"
                :account="$account"
                :completion="$completion"
                :isAdmin="$isAdmin" />
        </div>

        {{-- Right Column: 18/19-Tab Dapodik Card --}}
        <div class="xl:col-span-9 min-w-0">
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-visible">

                {{-- Responsive Horizontal Pill Tabs --}}
                <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-800">
                    <div class="flex flex-wrap gap-1.5 max-md:flex-nowrap max-md:overflow-x-auto no-scrollbar" role="tablist">
                        @foreach($tabs as $tab)
                            @php $isDanger = !empty($tab['danger']); @endphp
                            <button type="button"
                                    @click="activeTab = '{{ $tab['key'] }}'"
                                    :class="activeTab === '{{ $tab['key'] }}'
                                        ? '{{ $isDanger ? 'bg-error-500 text-white shadow-theme-xs' : 'bg-brand-500 text-white shadow-theme-xs' }}'
                                        : '{{ $isDanger ? 'text-error-600 hover:bg-error-50 dark:text-error-400 dark:hover:bg-error-500/10' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5' }}'"
                                    class="shrink-0 whitespace-nowrap rounded-xl px-3 py-2 text-xs font-semibold transition cursor-pointer">
                                {{ $tab['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Tab Content Body --}}
                <div class="p-5 sm:p-6">
                    <x-main.gtk.profile.tab-identitas-pribadi
                        :gtk="$gtk"
                        :school="$school"
                        :agamaList="$agamaList"
                        :statusKawinList="$statusKawinList"
                        :pekerjaanList="$pekerjaanList"
                        :statusPegawaiList="$statusPegawaiList"
                        :jenisPtkList="$jenisPtkList"
                        :isAdmin="$isAdmin" />

                    <x-main.gtk.profile.tab-kepegawaian-kompetensi
                        :gtk="$gtk"
                        :statusPegawaiList="$statusPegawaiList"
                        :jenisPtkList="$jenisPtkList"
                        :lembagaAngkatList="$lembagaAngkatList"
                        :pangkatGolonganList="$pangkatGolonganList"
                        :sumberGajiList="$sumberGajiList"
                        :bankList="$bankList"
                        :kebutuhanKhususList="$kebutuhanKhususList"
                        :tugasTambahanList="$tugasTambahanList"
                        :assignedTasks="$assignedTasks"
                        :isAdmin="$isAdmin" />

                    <x-main.gtk.profile.tab-riwayat-repeater
                        tabKey="pendidikan"
                        name="riwayat_pendidikan"
                        title="Pendidikan Formal"
                        subtitle="Riwayat pendidikan dari jenjang dasar hingga perguruan tinggi."
                        :rows="$riwayatPendidikan"
                        emptyText="Belum ada data pendidikan formal."
                        :columns="[
                            ['key' => 'jenjang_pendidikan', 'label' => 'Jenjang', 'type' => 'select', 'options' => $jenjangOpts, 'assoc' => true],
                            ['key' => 'satuan_pendidikan', 'label' => 'Satuan Pendidikan / Kampus'],
                            ['key' => 'bidang_studi', 'label' => 'Fakultas / Prodi'],
                            ['key' => 'tahun_masuk', 'label' => 'Masuk', 'type' => 'number'],
                            ['key' => 'tahun_lulus', 'label' => 'Lulus', 'type' => 'number'],
                            ['key' => 'nim_nisn', 'label' => 'NIM/NISN'],
                            ['key' => 'semester', 'label' => 'Sem'],
                            ['key' => 'ipk_nilai_akhir', 'label' => 'IPK/Nilai'],
                            ['key' => 'gelar_akademik', 'label' => 'Gelar'],
                            ['key' => 'kependidikan_lptk', 'label' => 'LPTK?', 'type' => 'select', 'options' => ['Ya' => 'Ya', 'Tidak' => 'Tidak'], 'assoc' => true, 'default' => 'Tidak'],
                            ['key' => 'file_ijazah', 'label' => 'Ijazah PDF', 'type' => 'file', 'fileInput' => 'riwayat_pendidikan_file'],
                        ]" />

                    <x-main.gtk.profile.tab-riwayat-repeater
                        tabKey="sertifikasi"
                        name="riwayat_sertifikasi"
                        title="Riwayat Sertifikasi Pendidik / Keahlian"
                        :rows="$riwayatSertifikasi"
                        emptyText="Belum ada riwayat sertifikasi."
                        :columns="[
                            ['key' => 'jenis_sertifikasi', 'label' => 'Jenis Sertifikasi'],
                            ['key' => 'nomor_sertifikat', 'label' => 'No. Sertifikat'],
                            ['key' => 'tahun_sertifikasi', 'label' => 'Tahun', 'type' => 'number'],
                            ['key' => 'bidang_studi', 'label' => 'Bidang Studi'],
                            ['key' => 'nrg', 'label' => 'NRG'],
                            ['key' => 'nomor_peserta', 'label' => 'No. Peserta'],
                            ['key' => 'file_sertifikat', 'label' => 'File PDF', 'type' => 'file', 'fileInput' => 'riwayat_sertifikasi_file'],
                        ]" />

                    <x-main.gtk.profile.tab-riwayat-repeater
                        tabKey="kepangkatan"
                        name="riwayat_kepangkatan"
                        title="Riwayat Kepangkatan"
                        :rows="$riwayatKepangkatan"
                        emptyText="Belum ada riwayat kepangkatan."
                        :columns="[
                            ['key' => 'pangkat_golongan', 'label' => 'Pangkat / Golongan'],
                            ['key' => 'nomor_sk', 'label' => 'Nomor SK'],
                            ['key' => 'tanggal_sk', 'label' => 'Tanggal SK', 'type' => 'date'],
                            ['key' => 'tmt_pangkat', 'label' => 'TMT Pangkat', 'type' => 'date'],
                            ['key' => 'masa_kerja_tahun', 'label' => 'MK Thn', 'type' => 'number'],
                            ['key' => 'masa_kerja_bulan', 'label' => 'MK Bln', 'type' => 'number'],
                            ['key' => 'file_sk', 'label' => 'File SK', 'type' => 'file', 'fileInput' => 'riwayat_kepangkatan_file'],
                        ]" />

                    <x-main.gtk.profile.tab-riwayat-repeater
                        tabKey="anak"
                        name="data_anak"
                        title="Data Anak"
                        subtitle="Informasi detail anak dari PTK."
                        :rows="$dataAnak"
                        emptyText="Belum ada data anak."
                        :columns="[
                            ['key' => 'status_anak', 'label' => 'Status', 'placeholder' => 'Anak Kandung'],
                            ['key' => 'nama', 'label' => 'Nama Anak'],
                            ['key' => 'jk', 'label' => 'L/P', 'type' => 'select', 'options' => ['L' => 'L', 'P' => 'P'], 'assoc' => true, 'default' => 'L'],
                            ['key' => 'tempat_lahir', 'label' => 'Tempat Lahir'],
                            ['key' => 'tanggal_lahir', 'label' => 'Tanggal Lahir', 'type' => 'date'],
                            ['key' => 'jenjang_pendidikan', 'label' => 'Jenjang'],
                            ['key' => 'nisn', 'label' => 'NISN'],
                            ['key' => 'tahun_masuk', 'label' => 'Thn Masuk', 'type' => 'number'],
                        ]" />

                    <x-main.gtk.profile.tab-riwayat-repeater
                        tabKey="beasiswa"
                        name="riwayat_beasiswa"
                        title="Riwayat Beasiswa"
                        :rows="$riwayatBeasiswa"
                        :columns="[
                            ['key' => 'jenis_beasiswa', 'label' => 'Jenis Beasiswa'],
                            ['key' => 'keterangan', 'label' => 'Keterangan'],
                            ['key' => 'tahun_mulai', 'label' => 'Thn Mulai', 'type' => 'number'],
                            ['key' => 'tahun_selesai', 'label' => 'Thn Selesai', 'type' => 'number'],
                            ['key' => 'masih_menerima', 'label' => 'Masih Menerima?', 'type' => 'select', 'options' => ['0' => 'Tidak', '1' => 'Ya'], 'assoc' => true, 'default' => '0'],
                        ]" />

                    <x-main.gtk.profile.tab-riwayat-repeater
                        tabKey="diklat"
                        name="riwayat_diklat"
                        title="Riwayat Diklat / Pelatihan"
                        :rows="$riwayatDiklat"
                        :columns="[
                            ['key' => 'jenis_diklat', 'label' => 'Jenis Diklat'],
                            ['key' => 'nama_diklat', 'label' => 'Nama Diklat'],
                            ['key' => 'penyelenggara', 'label' => 'Penyelenggara'],
                            ['key' => 'tahun', 'label' => 'Tahun', 'type' => 'number'],
                            ['key' => 'jumlah_jam', 'label' => 'Jam', 'type' => 'number'],
                            ['key' => 'sertifikat', 'label' => 'Sertifikat PDF', 'type' => 'file', 'fileInput' => 'riwayat_diklat_file'],
                        ]" />

                    <x-main.gtk.profile.tab-riwayat-repeater
                        tabKey="karya_tulis"
                        name="riwayat_karya_tulis"
                        title="Riwayat Karya Tulis"
                        :rows="$riwayatKaryaTulis"
                        :columns="[
                            ['key' => 'judul', 'label' => 'Judul Karya Tulis'],
                            ['key' => 'kategori', 'label' => 'Kategori', 'type' => 'select', 'options' => $kategoriOpts, 'assoc' => true],
                            ['key' => 'tahun', 'label' => 'Tahun', 'type' => 'number'],
                            ['key' => 'keterangan', 'label' => 'Keterangan'],
                        ]" />

                    <x-main.gtk.profile.tab-riwayat-repeater
                        tabKey="penghargaan"
                        name="riwayat_penghargaan"
                        title="Riwayat Penghargaan"
                        :rows="$riwayatPenghargaan"
                        :columns="[
                            ['key' => 'jenis_penghargaan', 'label' => 'Jenis Penghargaan'],
                            ['key' => 'nama_penghargaan', 'label' => 'Nama Penghargaan'],
                            ['key' => 'tahun', 'label' => 'Tahun', 'type' => 'number'],
                            ['key' => 'instansi', 'label' => 'Instansi Pemberi'],
                        ]" />

                    <x-main.gtk.profile.tab-riwayat-repeater
                        tabKey="gaji_berkala"
                        name="riwayat_gaji_berkala"
                        title="Riwayat Kenaikan Gaji Berkala (KGB)"
                        :rows="$riwayatGajiBerkala"
                        :columns="[
                            ['key' => 'pangkat_golongan', 'label' => 'Pangkat / Golongan'],
                            ['key' => 'nomor_sk', 'label' => 'Nomor SK'],
                            ['key' => 'tanggal_sk', 'label' => 'Tanggal SK', 'type' => 'date'],
                            ['key' => 'tmt_kgb', 'label' => 'TMT KGB', 'type' => 'date'],
                            ['key' => 'masa_kerja_tahun', 'label' => 'MK Thn', 'type' => 'number'],
                            ['key' => 'masa_kerja_bulan', 'label' => 'MK Bln', 'type' => 'number'],
                            ['key' => 'gaji_pokok', 'label' => 'Gaji Pokok', 'type' => 'number'],
                        ]" />

                    <x-main.gtk.profile.tab-riwayat-repeater
                        tabKey="buku"
                        name="riwayat_buku"
                        title="Riwayat Penulisan Buku"
                        :rows="$riwayatBuku"
                        :columns="[
                            ['key' => 'judul', 'label' => 'Judul Buku'],
                            ['key' => 'tahun', 'label' => 'Tahun', 'type' => 'number'],
                            ['key' => 'penerbit', 'label' => 'Penerbit'],
                            ['key' => 'isbn', 'label' => 'ISBN'],
                        ]" />

                    <x-main.gtk.profile.tab-riwayat-repeater
                        tabKey="tunjangan"
                        name="riwayat_tunjangan"
                        title="Riwayat Tunjangan"
                        :rows="$riwayatTunjangan"
                        :columns="[
                            ['key' => 'jenis_tunjangan', 'label' => 'Jenis Tunjangan'],
                            ['key' => 'nama_tunjangan', 'label' => 'Nama Tunjangan'],
                            ['key' => 'instansi', 'label' => 'Instansi'],
                            ['key' => 'sk_tunjangan', 'label' => 'No. SK'],
                            ['key' => 'tanggal_sk', 'label' => 'Tgl SK', 'type' => 'date'],
                            ['key' => 'nominal', 'label' => 'Nominal (Rp)', 'type' => 'number'],
                        ]" />

                    <x-main.gtk.profile.tab-berkas :gtk="$gtk" :dokumenList="$dokumenList" />

                    @if($isAdmin)
                        <x-main.gtk.profile.tab-riwayat-repeater
                            tabKey="mengajar"
                            name="guru_mapel"
                            title="Tugas Mengajar (Plotting Guru Mapel)"
                            subtitle="Penugasan mata pelajaran &amp; kelas pada Tahun Ajaran aktif {{ $active_year?->year }} ({{ $active_year?->semester }})."
                            :rows="$assignedMapel"
                            emptyText="Belum ada tugas mengajar pada Tahun Ajaran aktif."
                            :columns="[
                                ['key' => 'mata_pelajaran_id', 'label' => 'Mata Pelajaran', 'type' => 'select', 'options' => $mapelOpts, 'assoc' => true],
                                ['key' => 'kelas_id', 'label' => 'Kelas', 'type' => 'select', 'options' => $kelasOpts, 'assoc' => true],
                            ]" />

                        {{-- TAB: KELUAR (Admin Only) --}}
                        <div x-show="activeTab === 'keluar'" x-cloak class="space-y-5">
                            <div class="border-b border-error-100 pb-3 dark:border-error-500/20">
                                <h4 class="text-sm font-bold uppercase tracking-wide text-error-600 dark:text-error-400">Pencatatan Mutasi / Keluar PTK</h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Kosongkan apabila PTK masih berstatus Aktif bertugas.</p>
                            </div>
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 max-w-2xl">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Keluar Karena</label>
                                    <x-ui.searchable-select
                                        name="keluar_karena"
                                        :options="['Mutasi' => 'Mutasi', 'Dikeluarkan' => 'Dikeluarkan', 'Mengundurkan Diri' => 'Mengundurkan Diri', 'Wafat' => 'Wafat', 'Hilang' => 'Hilang', 'Alih Fungsi' => 'Alih Fungsi', 'Pensiun' => 'Pensiun']"
                                        :selected="old('keluar_karena', $gtk->keluar_karena ?? '')"
                                        placeholder="-- Masih Aktif --" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Tanggal Keluar</label>
                                    <input type="date" name="tanggal_keluar"
                                           value="{{ old('tanggal_keluar', ($gtk?->tanggal_keluar && $gtk->tanggal_keluar !== '0000-00-00') ? $gtk->tanggal_keluar : '') }}"
                                           class="h-10.5 w-full rounded-xl border border-gray-200 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                </div>
                            </div>
                        </div>
                    @else
                        <x-main.gtk.profile.tab-riwayat-repeater
                            tabKey="struktural"
                            name="riwayat_struktural"
                            title="Riwayat Jabatan Struktural"
                            :rows="$riwayatStruktural"
                            :columns="[
                                ['key' => 'jabatan', 'label' => 'Jabatan Struktural'],
                                ['key' => 'sk_struktural', 'label' => 'SK Struktural'],
                                ['key' => 'tmt_jabatan', 'label' => 'TMT Jabatan', 'type' => 'date'],
                            ]" />

                        <x-main.gtk.profile.tab-riwayat-repeater
                            tabKey="fungsional"
                            name="riwayat_fungsional"
                            title="Riwayat Jabatan Fungsional"
                            :rows="$riwayatFungsional"
                            :columns="[
                                ['key' => 'jabatan_fungsional', 'label' => 'Jabatan Fungsional'],
                                ['key' => 'sk_jabatan_fungsional', 'label' => 'SK Jabatan'],
                                ['key' => 'tmt_jabatan', 'label' => 'TMT Jabatan', 'type' => 'date'],
                            ]" />

                        <x-main.gtk.profile.tab-riwayat-repeater
                            tabKey="karir"
                            name="riwayat_karir"
                            title="Riwayat Karir Guru"
                            :rows="$riwayatKarir"
                            :columns="[
                                ['key' => 'jenjang_pendidikan', 'label' => 'Jenjang'],
                                ['key' => 'jenis_lembaga', 'label' => 'Jenis Lembaga'],
                                ['key' => 'status_kepegawaian', 'label' => 'Status Pegawai'],
                                ['key' => 'jenis_ptk', 'label' => 'Jenis PTK'],
                                ['key' => 'lembaga_pengangkat', 'label' => 'Lembaga Pengangkat'],
                                ['key' => 'no_sk_kerja', 'label' => 'No. SK'],
                                ['key' => 'tgl_sk_kerja', 'label' => 'Tgl SK', 'type' => 'date'],
                                ['key' => 'tmt_kerja', 'label' => 'TMT', 'type' => 'date'],
                                ['key' => 'tst_kerja', 'label' => 'TST', 'type' => 'date'],
                                ['key' => 'tempat_kerja', 'label' => 'Tempat Kerja'],
                                ['key' => 'ttd_sk_kerja', 'label' => 'Penanda Tangan'],
                                ['key' => 'mapel_diajarkan', 'label' => 'Mapel'],
                            ]" />
                    @endif
                </div>

                {{-- Footer Save Bar --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 bg-gray-50/50 px-5 py-4 dark:border-gray-800 dark:bg-gray-900/30">
                    @if($backUrl)
                        <a href="{{ $backUrl }}"
                           class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs sm:text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 transition">
                            <x-svg.chevron-left class="size-4 rtl:rotate-180" />
                            <span>Kembali</span>
                        </a>
                    @else
                        <span class="text-xs text-gray-400">Pastikan data sudah benar sebelum menyimpan.</span>
                    @endif

                    <button type="submit"
                            class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 focus:outline-hidden transition cursor-pointer">
                        <x-svg.check class="size-4" />
                        <span>{{ $submitLabel }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
