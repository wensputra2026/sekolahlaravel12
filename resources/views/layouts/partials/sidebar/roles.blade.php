@if($currentRole === 'kepala-sekolah')
<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-slate-500/10 border border-slate-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider block">Pimpinan Sekolah</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Kepala Sekolah</span>
    </div>
</li>
<li class="relative"><a href="{{ url('gtk/kepala-sekolah') }}" class="menu-item group {{ request()->is('gtk/kepala-sekolah') || request()->is('gtk/kepala_sekolah') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.dashboard class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dashboard KS</span></span></a></li>
<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"><span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Supervisi &amp; Validasi</span></li>
<li class="relative"><a href="{{ url('gtk/kepala-sekolah/supervisi-akademik') }}" class="menu-item group {{ request()->is('gtk/kepala-sekolah/supervisi*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.check-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Supervisi Akademik</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/kepala-sekolah/validasi-dokumen') }}" class="menu-item group {{ request()->is('gtk/kepala-sekolah/validasi*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.file class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Validasi Dokumen</span></span></a></li>
<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"><span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Monitoring &amp; Laporan</span></li>
<li class="relative"><a href="{{ url('gtk/kepala-sekolah/laporan-kinerja') }}" class="menu-item group {{ request()->is('gtk/kepala-sekolah/laporan-kinerja*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.bar-chart class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Laporan Kinerja</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/kepala-sekolah/monitoring-absensi') }}" class="menu-item group {{ request()->is('gtk/kepala-sekolah/monitoring-absensi*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.users class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Monitoring Absensi</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/kepala-sekolah/monitoring-jurnal') }}" class="menu-item group {{ request()->is('gtk/kepala-sekolah/monitoring-jurnal*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.book class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Monitoring Jurnal / Harian</span></span></a></li>
<li class="relative"><a href="{{ url('admin/monitoring') }}" class="menu-item group {{ request()->is('admin/monitoring*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.target class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">8 Standar Pendidikan</span></span></a></li>

@elseif($currentRole === 'wali-kelas')
<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-sky-500/10 border border-sky-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-sky-600 dark:text-sky-400 uppercase tracking-wider block">Tugas Tambahan</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Wali Kelas</span>
    </div>
</li>
<li class="pt-2 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"><span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Data Kelas</span></li>
<li class="relative"><a href="{{ url('gtk/wali-kelas') }}" class="menu-item group {{ request()->is('gtk/wali-kelas') || request()->is('gtk/wali_kelas') || request()->is('gtk/wali-kelas/catatan*') || request()->is('gtk/wali_kelas/catatan*') || request()->is('gtk/wali-kelas/req*') || request()->is('gtk/wali_kelas/req*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.users class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Data Siswa Kelas</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/wali-kelas/guru') }}" class="menu-item group {{ request()->is('gtk/wali-kelas/guru*') || request()->is('gtk/wali_kelas/guru*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.user-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Guru Pengajar</span></span></a></li>
<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"><span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Kehadiran</span></li>
<li class="relative"><a href="{{ url('gtk/wali-kelas/absensi') }}" class="menu-item group {{ request()->is('gtk/wali-kelas/absensi*') || request()->is('gtk/wali_kelas/absensi*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.check-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Absensi Kolektif</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/wali-kelas/rekap-harian') }}" class="menu-item group {{ request()->is('gtk/wali-kelas/rekap*') || request()->is('gtk/wali_kelas/rekap*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.bar-chart class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Monitoring Harian</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/wali-kelas/wajah') }}" class="menu-item group {{ request()->is('gtk/wali-kelas/wajah*') || request()->is('gtk/wali_kelas/wajah*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.camera class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Pendaftaran Wajah</span></span></a></li>
<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"><span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Akademik &amp; Berkas</span></li>
<li class="relative"><a href="{{ url('gtk/wali-kelas/leger') }}" class="menu-item group {{ request()->is('gtk/wali-kelas/leger') || request()->is('gtk/wali_kelas/leger') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.table class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Leger Nilai</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/wali-kelas/leger-rapor') }}" class="menu-item group {{ request()->is('gtk/wali-kelas/leger-rapor*') || request()->is('gtk/wali_kelas/leger_rapor*') || request()->is('admin/master/siswa/leger_rapor*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.file class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Leger Rapor (Sm 1-6)</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/wali-kelas/riwayat-perubahan') }}" class="menu-item group {{ request()->is('gtk/wali-kelas/riwayat*') || request()->is('gtk/wali_kelas/riwayat*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.history class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Riwayat Pengajuan</span></span></a></li>

@elseif($currentRole === 'kurikulum')
<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-purple-500/10 border border-purple-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-purple-600 dark:text-purple-400 uppercase tracking-wider block">Tugas Tambahan</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Kurikulum</span>
    </div>
</li>
<li class="relative"><a href="{{ url('gtk/kurikulum') }}" class="menu-item group {{ request()->is('admin/kurikulum') || request()->is('gtk/kurikulum') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.dashboard class="size-6 shrink-0" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dashboard Overview</span></span></a></li>
<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"><span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Perencanaan</span></li>
<li class="relative"><a href="{{ url('gtk/kurikulum/perencanaan/pk') }}" class="menu-item group {{ request()->is('*kurikulum*/pk*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.book class="size-6 shrink-0" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">PK Kurikulum</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/kurikulum/perencanaan/dokumen') }}" class="menu-item group {{ request()->is('*kurikulum*/dokumen*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.file class="size-6 shrink-0" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dokumen KTSP</span></span></a></li>
<li class="relative"><a href="{{ url('admin/master/mata_pelajaran') }}" class="menu-item group {{ request()->is('admin/master/mata_pelajaran*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.book class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Mata Pelajaran</span></span></a></li>
<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"><span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Verifikasi &amp; Monitoring</span></li>
<li class="relative"><a href="{{ url('gtk/kurikulum/verifikasi_perangkat') }}" class="menu-item group {{ request()->is('*verifikasi_perangkat*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.check-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Verifikasi Perangkat</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/kurikulum/jurnal') }}" class="menu-item group {{ request()->is('gtk/kurikulum/jurnal*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.calendar class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Monitoring Jurnal / Harian</span></span></a></li>
<li class="relative"><a href="{{ url('admin/monitoring') }}" class="menu-item group {{ request()->is('admin/monitoring*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.target class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">8 Standar Pendidikan</span></span></a></li>

@elseif($currentRole === 'perpustakaan')
@php
    $isPerpusKatOpen = request()->is('gtk/perpustakaan/buku*') || request()->is('gtk/perpustakaan/kategori*') || request()->is('gtk/perpustakaan/anggota*') || request()->is('gtk/perpustakaan/pinjam*') || request()->is('gtk/perpustakaan/kembali*');
    $isPerpusInvOpen = request()->is('gtk/perpustakaan/stock-opname*') || request()->is('gtk/perpustakaan/serial-control*') || request()->is('gtk/perpustakaan/laporan*') || request()->is('gtk/perpustakaan/pengaturan*');
@endphp
<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-cyan-500/10 border border-cyan-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-cyan-600 dark:text-cyan-400 uppercase tracking-wider block">Tugas Tambahan</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Perpustakaan</span>
    </div>
</li>
<li class="relative"><a href="{{ url('gtk/perpustakaan') }}" class="menu-item group {{ request()->is('gtk/perpustakaan') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.dashboard class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dashboard</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/perpustakaan/scan') }}" class="menu-item group {{ request()->is('gtk/perpustakaan/scan*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.camera class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Scan Cepat (Barcode)</span></span></a></li>
<li class="relative" x-data="{ open: {{ $isPerpusKatOpen ? 'true' : 'false' }} }">
    <button type="button" @click="open = !open" class="menu-item group w-full {{ $isPerpusKatOpen ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.book class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Katalog &amp; Sirkulasi</span></span>{!! $_chevron !!}</button>
    <div @if(!$isPerpusKatOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('gtk/perpustakaan/buku') }}" class="menu-dropdown-item {{ request()->is('gtk/perpustakaan/buku*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.book class="size-4 opacity-80" /><span>Data Buku</span></a></li>
            <li><a href="{{ url('gtk/perpustakaan/kategori') }}" class="menu-dropdown-item {{ request()->is('gtk/perpustakaan/kategori*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.list class="size-4 opacity-80" /><span>Kategori</span></a></li>
            <li><a href="{{ url('gtk/perpustakaan/anggota') }}" class="menu-dropdown-item {{ request()->is('gtk/perpustakaan/anggota*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.users class="size-4 opacity-80" /><span>Anggota</span></a></li>
            <li><a href="{{ url('gtk/perpustakaan/pinjam') }}" class="menu-dropdown-item {{ request()->is('gtk/perpustakaan/pinjam*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.calendar class="size-4 opacity-80" /><span>Peminjaman</span></a></li>
            <li><a href="{{ url('gtk/perpustakaan/kembali') }}" class="menu-dropdown-item {{ request()->is('gtk/perpustakaan/kembali*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.check-circle class="size-4 opacity-80" /><span>Pengembalian</span></a></li>
        </ul>
    </div>
</li>
<li class="relative" x-data="{ open: {{ $isPerpusInvOpen ? 'true' : 'false' }} }">
    <button type="button" @click="open = !open" class="menu-item group w-full {{ $isPerpusInvOpen ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.box class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Inventaris &amp; Laporan</span></span>{!! $_chevron !!}</button>
    <div @if(!$isPerpusInvOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('gtk/perpustakaan/stock-opname') }}" class="menu-dropdown-item {{ request()->is('gtk/perpustakaan/stock-opname*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.box class="size-4 opacity-80" /><span>Stock Opname</span></a></li>
            <li><a href="{{ url('gtk/perpustakaan/serial-control') }}" class="menu-dropdown-item {{ request()->is('gtk/perpustakaan/serial-control*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.page class="size-4 opacity-80" /><span>Serial Control</span></a></li>
            <li><a href="{{ url('gtk/perpustakaan/laporan') }}" class="menu-dropdown-item {{ request()->is('gtk/perpustakaan/laporan*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.file class="size-4 opacity-80" /><span>Laporan</span></a></li>
            <li><a href="{{ url('gtk/perpustakaan/pengaturan') }}" class="menu-dropdown-item {{ request()->is('gtk/perpustakaan/pengaturan*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.gear class="size-4 opacity-80" /><span>Pengaturan</span></a></li>
        </ul>
    </div>
</li>

@elseif($currentRole === 'tata-usaha')
@php
    $isTuSuratOpen = request()->is('gtk/tata-usaha/surat*') || request()->is('gtk/tata-usaha/notulen*') || request()->is('gtk/tata-usaha/kartu-pelajar*') || request()->is('gtk/tata-usaha/masa-kerja*') || request()->is('gtk/tata-usaha/perubahan-data*');
    $isTuMasterOpen = (
        request()->is('admin/master/*') && !request()->is('admin/master/ref*') && !request()->is('admin/master/agama*')
    ) || request()->is('admin/alumni*') || request()->is('gtk/tata-usaha/gtk*') || request()->is('gtk/tata-usaha/siswa*') || request()->is('gtk/tata-usaha/jadwal*') || request()->is('gtk/tata-usaha/guru-wali*');
    $isTuAkadOpen = request()->is('calendar*') || request()->is('admin/akademik*') || request()->is('admin/materi*') || request()->is('gtk/tata-usaha/kelulusan*') || request()->is('admin/kelulusan*');
    $isTuMonOpen = request()->is('gtk/tata-usaha/rekap-absen*') || request()->is('gtk/tata-usaha/jurnal*') || request()->is('gtk/jurnal*') || request()->is('gtk/tata-usaha/asesmen*') || request()->is('admin/erapor-nilai*') || request()->is('gtk/tata-usaha/remedial*') || request()->is('admin/absensi/*');
@endphp
<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider block">Tugas Tambahan</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Tata Usaha</span>
    </div>
</li>
<li class="relative"><a href="{{ url('gtk/tata-usaha') }}" class="menu-item group {{ request()->is('gtk/tata-usaha') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.dashboard class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dashboard TU</span></span></a></li>
<li class="relative" x-data="{ open: {{ $isTuSuratOpen ? 'true' : 'false' }} }">
    <button type="button" @click="open = !open" class="menu-item group w-full {{ $isTuSuratOpen ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.envelope class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Persuratan &amp; Administrasi</span></span>{!! $_chevron !!}</button>
    <div @if(!$isTuSuratOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('gtk/tata-usaha/surat-masuk') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/surat-masuk*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.envelope class="size-4 opacity-80" /><span>Surat Masuk</span></a></li>
            <li><a href="{{ url('gtk/tata-usaha/surat-keluar') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/surat-keluar*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.send class="size-4 opacity-80" /><span>Surat Keluar</span></a></li>
            <li><a href="{{ url('gtk/tata-usaha/notulen-rapat') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/notulen-rapat*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.page class="size-4 opacity-80" /><span>Notulen Rapat</span></a></li>
            <li><a href="{{ url('gtk/tata-usaha/kartu-pelajar') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/kartu-pelajar*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.user-circle class="size-4 opacity-80" /><span>Kartu Pelajar</span></a></li>
            <li><a href="{{ url('gtk/tata-usaha/masa-kerja') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/masa-kerja*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.time class="size-4 opacity-80" /><span>Masa Kerja GTK</span></a></li>
            <li><a href="{{ url('gtk/tata-usaha/perubahan-data') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/perubahan-data*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.file class="size-4 opacity-80" /><span>Perubahan Data Siswa</span></a></li>
        </ul>
    </div>
</li>
<li class="relative" x-data="{ open: {{ $isTuMasterOpen ? 'true' : 'false' }} }">
    <button type="button" @click="open = !open" class="menu-item group w-full {{ $isTuMasterOpen ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.database class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Master Data</span></span>{!! $_chevron !!}</button>
    <div @if(!$isTuMasterOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('admin/master/mata_pelajaran') }}" class="menu-dropdown-item {{ request()->is('admin/master/mata_pelajaran*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.book class="size-4 shrink-0 opacity-80" /><span>Mata Pelajaran</span></a></li>
            <li><a href="{{ url('admin/master/jurusan') }}" class="menu-dropdown-item {{ request()->is('admin/master/jurusan*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.building class="size-4 shrink-0 opacity-80" /><span>Jurusan</span></a></li>
            <li><a href="{{ url('admin/master/tahun_ajaran') }}" class="menu-dropdown-item {{ request()->is('admin/master/tahun_ajaran*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.calendar class="size-4 shrink-0 opacity-80" /><span>Tahun Ajaran</span></a></li>
            <li><a href="{{ url('admin/master/kelas') }}" class="menu-dropdown-item {{ request()->is('admin/master/kelas*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.box class="size-4 shrink-0 opacity-80" /><span>Kelas</span></a></li>
            <li><a href="{{ url('admin/master/jadwal') }}" class="menu-dropdown-item {{ request()->is('admin/master/jadwal*') || request()->is('gtk/tata-usaha/jadwal*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.time class="size-4 shrink-0 opacity-80" /><span>Jadwal Pelajaran</span></a></li>
            <li><a href="{{ url('admin/master/gtk') }}" class="menu-dropdown-item {{ request()->is('admin/master/gtk*') || request()->is('gtk/tata-usaha/gtk*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.user-circle class="size-4 shrink-0 opacity-80" /><span>Data GTK</span></a></li>
            <li><a href="{{ url('admin/master/guru_wali') }}" class="menu-dropdown-item {{ request()->is('admin/master/guru_wali*') || request()->is('gtk/tata-usaha/guru-wali*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.user class="size-4 shrink-0 opacity-80" /><span>Guru Wali</span></a></li>
            <li><a href="{{ url('admin/master/siswa') }}" class="menu-dropdown-item {{ request()->is('admin/master/siswa') || (request()->is('admin/master/siswa/*') && !request()->is('admin/master/siswa/leger_rapor*')) || request()->is('gtk/tata-usaha/siswa*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.users class="size-4 shrink-0 opacity-80" /><span>Data Siswa</span></a></li>
            <li><a href="{{ url('admin/master/siswa/leger_rapor') }}" class="menu-dropdown-item {{ request()->is('admin/master/siswa/leger_rapor*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.table class="size-4 shrink-0 opacity-80" /><span>Leger Rapor Siswa</span></a></li>
            <li><a href="{{ url('admin/alumni') }}" class="menu-dropdown-item {{ request()->is('admin/alumni*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.graduation-cap class="size-4 shrink-0 opacity-80" /><span>Data Alumni</span></a></li>
        </ul>
    </div>
</li>
<li class="relative" x-data="{ open: {{ $isTuAkadOpen ? 'true' : 'false' }} }">
    <button type="button" @click="open = !open" class="menu-item group w-full {{ $isTuAkadOpen ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.calendar class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Proses Akademik</span></span>{!! $_chevron !!}</button>
    <div @if(!$isTuAkadOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('calendar') }}" class="menu-dropdown-item {{ request()->is('calendar*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.calendar class="size-4 shrink-0 opacity-80" /><span>Kalender Akademik</span></a></li>
            <li><a href="{{ url('admin/akademik/pindah_kelas') }}" class="menu-dropdown-item {{ request()->is('admin/akademik/pindah_kelas*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.arrow-right class="size-4 shrink-0 opacity-80" /><span>Pindah Kelas</span></a></li>
            <li><a href="{{ url('admin/akademik/kenaikan_kelas') }}" class="menu-dropdown-item {{ request()->is('admin/akademik/kenaikan_kelas*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.arrow-up class="size-4 shrink-0 opacity-80" /><span>Kenaikan Kelas</span></a></li>
            <li><a href="{{ url('admin/materi') }}" class="menu-dropdown-item {{ request()->is('admin/materi*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.book class="size-4 shrink-0 opacity-80" /><span>Materi Belajar (LMS)</span></a></li>
            <li><a href="{{ url('gtk/tata-usaha/kelulusan') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/kelulusan*') || request()->is('admin/kelulusan*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.graduation-cap class="size-4 shrink-0 opacity-80" /><span>Kelulusan Kelas XII</span></a></li>
        </ul>
    </div>
</li>
<li class="relative" x-data="{ open: {{ $isTuMonOpen ? 'true' : 'false' }} }">
    <button type="button" @click="open = !open" class="menu-item group w-full {{ $isTuMonOpen ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.check-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Absensi &amp; Monitoring</span></span>{!! $_chevron !!}</button>
    <div @if(!$isTuMonOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('gtk/tata-usaha/rekap-absen-siswa') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/rekap-absen-siswa*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.check-circle class="size-4 opacity-80" /><span>Rekapan Absen Siswa</span></a></li>
            <li><a href="{{ url('gtk/tata-usaha/rekap-absen-gtk') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/rekap-absen-gtk*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.check-circle class="size-4 opacity-80" /><span>Rekapan Absen GTK</span></a></li>
            <li><a href="{{ url('admin/absensi/logs') }}" class="menu-dropdown-item {{ request()->is('admin/absensi/logs*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.time class="size-4 opacity-80" /><span>Log &amp; Konfirmasi Absen</span></a></li>
            <li><a href="{{ url('admin/absensi/settings') }}" class="menu-dropdown-item {{ request()->is('admin/absensi/settings*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.gear class="size-4 opacity-80" /><span>Pengaturan Absensi</span></a></li>
            <li><a href="{{ url('gtk/jurnal') }}" class="menu-dropdown-item {{ request()->is('gtk/jurnal*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.pencil class="size-4 opacity-80" /><span>Jurnal Mengajar / Harian</span></a></li>
            <li><a href="{{ url('gtk/tata-usaha/jurnal') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/jurnal*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.book class="size-4 opacity-80" /><span>Monitoring Jurnal / Harian</span></a></li>
            <li><a href="{{ url('gtk/tata-usaha/asesmen') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/asesmen*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.bar-chart class="size-4 opacity-80" /><span>Asesmen &amp; Nilai</span></a></li>
            <li><a href="{{ url('admin/erapor-nilai') }}" class="menu-dropdown-item {{ request()->is('admin/erapor-nilai*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.graduation-cap class="size-4 opacity-80" /><span>Nilai &amp; Ekspor e-Rapor</span></a></li>
            <li><a href="{{ url('gtk/tata-usaha/remedial') }}" class="menu-dropdown-item {{ request()->is('gtk/tata-usaha/remedial*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.check-circle class="size-4 opacity-80" /><span>Remedial &amp; Pengayaan</span></a></li>
        </ul>
    </div>
</li>

@elseif($currentRole === 'sarpras')
@php
    $isSarAsetOpen = request()->is('gtk/sarpras/tanah_bangunan*') || request()->is('gtk/sarpras/ruang*') || request()->is('gtk/sarpras/alat*') || request()->is('gtk/sarpras/angkutan*') || request()->is('gtk/sarpras/buku*') || request()->is('gtk/sarpras/komputer*') || request()->is('gtk/sarpras/inventaris*');
@endphp
<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-amber-500/10 border border-amber-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-amber-600 dark:text-amber-400 uppercase tracking-wider block">Tugas Tambahan</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Sarana &amp; Prasarana</span>
    </div>
</li>
<li class="relative"><a href="{{ url('gtk/sarpras') }}" class="menu-item group {{ request()->is('gtk/sarpras') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.dashboard class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dashboard Sarpras</span></span></a></li>
<li class="relative" x-data="{ open: {{ $isSarAsetOpen ? 'true' : 'false' }} }">
    <button type="button" @click="open = !open" class="menu-item group w-full {{ $isSarAsetOpen ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.box class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Aset &amp; Inventaris</span></span>{!! $_chevron !!}</button>
    <div @if(!$isSarAsetOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('gtk/sarpras/tanah_bangunan') }}" class="menu-dropdown-item {{ request()->is('gtk/sarpras/tanah_bangunan*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.box class="size-4 opacity-80" /><span>Tanah &amp; Bangunan</span></a></li>
            <li><a href="{{ url('gtk/sarpras/ruang') }}" class="menu-dropdown-item {{ request()->is('gtk/sarpras/ruang*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.box class="size-4 opacity-80" /><span>Ruang</span></a></li>
            <li><a href="{{ url('gtk/sarpras/alat') }}" class="menu-dropdown-item {{ request()->is('gtk/sarpras/alat*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.gear class="size-4 opacity-80" /><span>Alat</span></a></li>
            <li><a href="{{ url('gtk/sarpras/angkutan') }}" class="menu-dropdown-item {{ request()->is('gtk/sarpras/angkutan*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.box class="size-4 opacity-80" /><span>Angkutan</span></a></li>
            <li><a href="{{ url('gtk/sarpras/buku') }}" class="menu-dropdown-item {{ request()->is('gtk/sarpras/buku*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.book class="size-4 opacity-80" /><span>Inventaris Buku</span></a></li>
            <li><a href="{{ url('gtk/sarpras/komputer') }}" class="menu-dropdown-item {{ request()->is('gtk/sarpras/komputer*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.box class="size-4 opacity-80" /><span>Komputer</span></a></li>
            <li><a href="{{ url('gtk/sarpras/inventaris') }}" class="menu-dropdown-item {{ request()->is('gtk/sarpras/inventaris*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.list class="size-4 opacity-80" /><span>Inventaris</span></a></li>
        </ul>
    </div>
</li>
<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"><span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Sirkulasi</span></li>
<li class="relative"><a href="{{ url('gtk/sarpras/peminjaman') }}" class="menu-item group {{ request()->is('gtk/sarpras/peminjaman*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.calendar class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Peminjaman</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/sarpras/laporan_peminjaman') }}" class="menu-item group {{ request()->is('gtk/sarpras/laporan_peminjaman*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.file class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Laporan Peminjaman</span></span></a></li>

@elseif($currentRole === 'kesiswaan')
<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-teal-500/10 border border-teal-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-teal-600 dark:text-teal-400 uppercase tracking-wider block">Tugas Tambahan</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Kesiswaan</span>
    </div>
</li>
<li class="relative"><a href="{{ url('gtk/kesiswaan') }}" class="menu-item group {{ request()->is('gtk/kesiswaan') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.dashboard class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dashboard Kesiswaan</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/kesiswaan/program') }}" class="menu-item group {{ request()->is('gtk/kesiswaan/program*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.book class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Program Kesiswaan</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/kesiswaan/ekskul') }}" class="menu-item group {{ request()->is('gtk/kesiswaan/ekskul*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.users class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Ekstrakurikuler</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/kesiswaan/prestasi') }}" class="menu-item group {{ request()->is('gtk/kesiswaan/prestasi*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.target class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Prestasi Siswa</span></span></a></li>

@elseif($currentRole === 'humas')
<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-orange-500/10 border border-orange-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-orange-600 dark:text-orange-400 uppercase tracking-wider block">Tugas Tambahan</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Humas</span>
    </div>
</li>
<li class="relative"><a href="{{ url('gtk/humas') }}" class="menu-item group {{ request()->is('gtk/humas') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.dashboard class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dashboard Humas</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/humas/program') }}" class="menu-item group {{ request()->is('gtk/humas/program*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.chat class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Program Kerja</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/humas/prestasi') }}" class="menu-item group {{ request()->is('gtk/humas/prestasi*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.award class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Prestasi</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/humas/agenda') }}" class="menu-item group {{ request()->is('gtk/humas/agenda*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.calendar class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Agenda</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/humas/galeri/foto') }}" class="menu-item group {{ request()->is('gtk/humas/galeri*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.image class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Galeri</span></span></a></li>

@elseif($currentRole === 'bk')
<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-pink-500/10 border border-pink-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-pink-600 dark:text-pink-400 uppercase tracking-wider block">Tugas Tambahan</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Bimbingan Konseling</span>
    </div>
</li>
<li class="relative"><a href="{{ url('gtk/bk') }}" class="menu-item group {{ request()->is('gtk/bk') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.dashboard class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dashboard BK</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/bk/pelanggaran') }}" class="menu-item group {{ request()->is('gtk/bk/pelanggaran*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.alert class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Data Pelanggaran</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/bk/konseling') }}" class="menu-item group {{ request()->is('gtk/bk/konseling*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.chat class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Konseling</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/bk/home_visit') }}" class="menu-item group {{ request()->is('gtk/bk/home_visit*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.user-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Home Visit</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/bk/referensi') }}" class="menu-item group {{ request()->is('gtk/bk/referensi*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.list class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Data Referensi</span></span></a></li>

@elseif($currentRole === 'bendahara-bos')
<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-green-500/10 border border-green-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-green-600 dark:text-green-400 uppercase tracking-wider block">Tugas Tambahan</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Bendahara BOS</span>
    </div>
</li>
<li class="relative"><a href="{{ url('gtk/bendahara-bos') }}" class="menu-item group {{ request()->is('gtk/bendahara-bos') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.dashboard class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dashboard BOS</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/bendahara-bos/pemasukan') }}" class="menu-item group {{ request()->is('gtk/bendahara-bos/pemasukan*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.arrow-down class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Data Pemasukan</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/bendahara-bos/pengeluaran') }}" class="menu-item group {{ request()->is('gtk/bendahara-bos/pengeluaran*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.arrow-up class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Data Pengeluaran</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/bendahara-bos/laporan') }}" class="menu-item group {{ request()->is('gtk/bendahara-bos/laporan*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.file class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Laporan BOS</span></span></a></li>
@endif
