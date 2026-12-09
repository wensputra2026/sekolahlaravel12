@php
    $sec = fn (string $label) => '<li class="pt-3 pb-1 list-none"><h2 class="text-[11px] uppercase flex leading-[18px] text-gray-400 dark:text-gray-500 font-bold tracking-wider"><span class="truncate px-3" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">' . $label . '</span><span x-cloak class="truncate text-center w-full tracking-widest" x-show="!$store.sidebar.isExpanded && !$store.sidebar.isHovered && !$store.sidebar.isMobileOpen">&#8226;&#8226;&#8226;</span></h2></li>';
    $isDashActive = request()->is('admin') || request()->is('admin/dashboard') || request()->is('ecommerce');
    $isMasterOpen = ((request()->is('admin/master/*') || request()->is('admin/alumni*')) && !request()->is('admin/master/ref*') && !request()->is('admin/master/agama*'));
    $isRefOpen = (request()->is('admin/master/ref*') || request()->is('admin/master/agama*'));
    $isAkadOpen = request()->is('admin/akademik*') || request()->is('calendar*') || request()->is('admin/materi*') || request()->is('admin/kelulusan*');
    $isPpdbOpen = request()->is('admin/ppdb*');
    $isMonOpen = request()->is('admin/jurnal*') || request()->is('admin/asesmen*') || request()->is('admin/erapor-nilai*') || request()->is('admin/remedial*') || request()->is('admin/monitoring*');
    $isAbsenOpen = request()->is('admin/absensi*');
    $isPubOpen = (request()->is('admin/halaman*') || request()->is('admin/post*') || request()->is('admin/agenda*') || request()->is('admin/polling*') || request()->is('admin/kategori*') || request()->is('admin/tag*') || request()->is('admin/quote*') || request()->is('admin/sambutan*') || request()->is('admin/struktur-organisasi*') || request()->is('admin/komentar*') || request()->is('admin/link*') || request()->is('admin/ekstrakurikuler*') || request()->is('admin/prestasi*') || request()->is('admin/fasilitas*'));
    $isMediaOpen = (request()->is('admin/galeri*') || request()->is('admin/slider*') || request()->is('admin/download*'));
    $isInteraksiOpen = (request()->is('admin/bukutamu*') || request()->is('admin/kontak*'));
    $isUsersOpen = request()->is('admin/users*');
    $isActOpen = request()->is('admin/activity*');
@endphp

{{-- 1. UTAMA --}}
{!! $sec('Utama') !!}
<li class="relative">
    <a href="{{ url('admin/dashboard') }}" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group {{ $isDashActive ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isDashActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.dashboard class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Beranda</span>
        </span>
    </a>
</li>

{{-- 2. AKADEMIK & KESISWAAN --}}
{!! $sec('Akademik & Kesiswaan') !!}

{{-- Master Data --}}
<li class="relative" x-data="{ open: {{ $isMasterOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isMasterOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isMasterOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.database class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Master Data</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isMasterOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('admin/master/mata_pelajaran') }}" class="menu-dropdown-item {{ request()->is('admin/master/mata_pelajaran*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.book class="size-4 shrink-0 opacity-80" /><span>Mata Pelajaran</span></a></li>
            <li><a href="{{ url('admin/master/jurusan') }}" class="menu-dropdown-item {{ request()->is('admin/master/jurusan*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.building class="size-4 shrink-0 opacity-80" /><span>Jurusan</span></a></li>
            <li><a href="{{ url('admin/master/tahun_ajaran') }}" class="menu-dropdown-item {{ request()->is('admin/master/tahun_ajaran*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.calendar class="size-4 shrink-0 opacity-80" /><span>Tahun Ajaran</span></a></li>
            <li><a href="{{ url('admin/master/kelas') }}" class="menu-dropdown-item {{ request()->is('admin/master/kelas*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.box class="size-4 shrink-0 opacity-80" /><span>Kelas</span></a></li>
            <li><a href="{{ url('admin/master/jadwal') }}" class="menu-dropdown-item {{ request()->is('admin/master/jadwal*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.time class="size-4 shrink-0 opacity-80" /><span>Jadwal Pelajaran</span></a></li>
            <li><a href="{{ url('admin/master/gtk') }}" class="menu-dropdown-item {{ request()->is('admin/master/gtk*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.user-circle class="size-4 shrink-0 opacity-80" /><span>Data GTK</span></a></li>
            <li><a href="{{ url('admin/master/guru_wali') }}" class="menu-dropdown-item {{ request()->is('admin/master/guru_wali*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.user class="size-4 shrink-0 opacity-80" /><span>Guru Wali</span></a></li>
            <li><a href="{{ url('admin/master/siswa') }}" class="menu-dropdown-item {{ request()->is('admin/master/siswa') || (request()->is('admin/master/siswa/*') && !request()->is('admin/master/siswa/leger_rapor*')) ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.users class="size-4 shrink-0 opacity-80" /><span>Data Siswa</span></a></li>
            <li><a href="{{ url('admin/master/siswa/leger_rapor') }}" class="menu-dropdown-item {{ request()->is('admin/master/siswa/leger_rapor*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.table class="size-4 shrink-0 opacity-80" /><span>Leger Rapor Siswa</span></a></li>
            <li><a href="{{ url('admin/alumni') }}" class="menu-dropdown-item {{ request()->is('admin/alumni*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.graduation-cap class="size-4 shrink-0 opacity-80" /><span>Data Alumni</span></a></li>
        </ul>
    </div>
</li>

{{-- Referensi --}}
<li class="relative" x-data="{ open: {{ $isRefOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isRefOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isRefOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.list class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Referensi</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isRefOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            @foreach([
                ['admin/master/agama', 'globe', 'Data Agama'],
                ['admin/master/ref/status_pegawai', 'check-circle', 'Status Pegawai'],
                ['admin/master/ref/jenis_ptk', 'list', 'Jenis PTK'],
                ['admin/master/ref/tugas_tambahan', 'list', 'Tugas Tambahan'],
                ['admin/master/ref/pangkat_golongan', 'award', 'Pangkat/Gol'],
                ['admin/master/ref/sumber_gaji', 'bar-chart', 'Sumber Gaji'],
                ['admin/master/ref/status_kawin', 'check-circle', 'Status Kawin'],
                ['admin/master/ref/pekerjaan', 'building', 'Pekerjaan'],
                ['admin/master/ref/lembaga_angkat', 'building', 'Lembaga Angkat'],
                ['admin/master/ref/bank', 'bar-chart', 'Bank'],
                ['admin/master/ref/jenis_tinggal', 'list', 'Jenis Tinggal'],
                ['admin/master/ref/jenjang_pendidikan', 'graduation-cap', 'Jenjang Pendidikan'],
                ['admin/master/ref/penghasilan', 'bar-chart', 'Penghasilan'],
                ['admin/master/ref/kategori_karya_tulis', 'book', 'Kategori Karya Tulis'],
                ['admin/master/ref/moda_transportasi', 'list', 'Moda Transportasi'],
                ['admin/master/ref/kebutuhan_khusus', 'list', 'Kebutuhan Khusus'],
                ['admin/master/ref/alasan_keluar', 'list', 'Alasan Keluar'],
            ] as [$rUrl, $rIcon, $rLbl])
                <li><a href="{{ url($rUrl) }}" class="menu-dropdown-item {{ request()->is($rUrl . '*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-dynamic-component :component="'svg.' . $rIcon" class="size-4 shrink-0 opacity-80" /><span>{{ $rLbl }}</span></a></li>
            @endforeach
        </ul>
    </div>
</li>

{{-- Proses Akademik (gabungan Akademik + LMS + Kelulusan) --}}
<li class="relative" x-data="{ open: {{ $isAkadOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isAkadOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isAkadOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.calendar class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Proses Akademik</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isAkadOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('calendar') }}" class="menu-dropdown-item {{ request()->is('calendar*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.calendar class="size-4 shrink-0 opacity-80" /><span>Kalender Akademik</span></a></li>
            <li><a href="{{ url('admin/akademik/pindah_kelas') }}" class="menu-dropdown-item {{ request()->is('admin/akademik/pindah_kelas*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.arrow-right class="size-4 shrink-0 opacity-80" /><span>Pindah Kelas</span></a></li>
            <li><a href="{{ url('admin/akademik/kenaikan_kelas') }}" class="menu-dropdown-item {{ request()->is('admin/akademik/kenaikan_kelas*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.arrow-up class="size-4 shrink-0 opacity-80" /><span>Kenaikan Kelas</span></a></li>
            <li><a href="{{ url('admin/materi') }}" class="menu-dropdown-item {{ request()->is('admin/materi*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.book class="size-4 shrink-0 opacity-80" /><span>Materi Belajar (LMS)</span></a></li>
            <li><a href="{{ url('admin/kelulusan') }}" class="menu-dropdown-item {{ request()->is('admin/kelulusan*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.graduation-cap class="size-4 shrink-0 opacity-80" /><span>Kelulusan Kelas XII</span></a></li>
        </ul>
    </div>
</li>

{{-- PPDB Online --}}
<li class="relative" x-data="{ open: {{ $isPpdbOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isPpdbOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isPpdbOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.users class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">PPDB Online</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isPpdbOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('admin/ppdb/settings') }}" class="menu-dropdown-item {{ request()->is('admin/ppdb/settings*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.gear class="size-4 shrink-0 opacity-80" /><span>Pengaturan</span></a></li>
            <li><a href="{{ url('admin/ppdb/registrations') }}" class="menu-dropdown-item {{ request()->is('admin/ppdb/registrations*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.users class="size-4 shrink-0 opacity-80" /><span>Calon PD Baru</span></a></li>
            <li><a href="{{ url('admin/ppdb/waves') }}" class="menu-dropdown-item {{ request()->is('admin/ppdb/waves*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.calendar class="size-4 shrink-0 opacity-80" /><span>Gel. Pendaftaran</span></a></li>
            <li><a href="{{ url('admin/ppdb/quotas') }}" class="menu-dropdown-item {{ request()->is('admin/ppdb/quotas*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.pie-chart class="size-4 shrink-0 opacity-80" /><span>Kuota Penerimaan</span></a></li>
            <li><a href="{{ url('admin/ppdb/paths') }}" class="menu-dropdown-item {{ request()->is('admin/ppdb/paths*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.list class="size-4 shrink-0 opacity-80" /><span>Jalur Pendaftaran</span></a></li>
            <li><a href="{{ url('admin/ppdb/selection') }}" class="menu-dropdown-item {{ request()->is('admin/ppdb/selection*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.check-circle class="size-4 shrink-0 opacity-80" /><span>Proses Seleksi</span></a></li>
            <li><a href="{{ url('admin/ppdb/accepted') }}" class="menu-dropdown-item {{ request()->is('admin/ppdb/accepted*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.check class="size-4 shrink-0 text-success-500 opacity-80" /><span>Pendaftar Diterima</span></a></li>
            <li><a href="{{ url('admin/ppdb/rejected') }}" class="menu-dropdown-item {{ request()->is('admin/ppdb/rejected*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.x class="size-4 shrink-0 text-error-500 opacity-80" /><span>Pendaftar Tidak Diterima</span></a></li>
        </ul>
    </div>
</li>

{{-- Monitoring KBM & Evaluasi --}}
<li class="relative" x-data="{ open: {{ $isMonOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isMonOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isMonOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.bar-chart class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Monitoring KBM</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isMonOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('admin/jurnal') }}" class="menu-dropdown-item {{ request()->is('admin/jurnal*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.book class="size-4 shrink-0 opacity-80" /><span>Jurnal Mengajar / Harian</span></a></li>
            <li><a href="{{ url('admin/asesmen') }}" class="menu-dropdown-item {{ request()->is('admin/asesmen*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.bar-chart class="size-4 shrink-0 opacity-80" /><span>Asesmen &amp; Nilai</span></a></li>
            <li><a href="{{ url('admin/erapor-nilai') }}" class="menu-dropdown-item {{ request()->is('admin/erapor-nilai*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.graduation-cap class="size-4 shrink-0 opacity-80" /><span>Nilai &amp; Ekspor e-Rapor</span></a></li>
            <li><a href="{{ url('admin/remedial') }}" class="menu-dropdown-item {{ request()->is('admin/remedial*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.check-circle class="size-4 shrink-0 opacity-80" /><span>Remedial &amp; Pengayaan</span></a></li>
            <li><a href="{{ url('admin/monitoring') }}" class="menu-dropdown-item {{ request()->is('admin/monitoring*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.target class="size-4 shrink-0 opacity-80" /><span>8 Standar Pendidikan</span></a></li>
        </ul>
    </div>
</li>

{{-- 3. KEHADIRAN --}}
{!! $sec('Kehadiran') !!}
<li class="relative" x-data="{ open: {{ $isAbsenOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isAbsenOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isAbsenOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.camera class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Manajemen Absensi</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isAbsenOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('admin/absensi/settings') }}" class="menu-dropdown-item {{ request()->is('admin/absensi/settings*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.gear class="size-4 shrink-0 opacity-80" /><span>Pengaturan Lokasi</span></a></li>
            <li><a href="{{ url('admin/absensi/wajah') }}" class="menu-dropdown-item {{ request()->is('admin/absensi/wajah*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.camera class="size-4 shrink-0 opacity-80" /><span>Pendaftaran Wajah</span></a></li>
            <li><a href="{{ url('admin/absensi/logs') }}" class="menu-dropdown-item {{ request()->is('admin/absensi/logs*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.time class="size-4 shrink-0 opacity-80" /><span>Log Absensi</span></a></li>
        </ul>
    </div>
</li>

{{-- 4. WEBSITE & INTERAKSI --}}
{!! $sec('Website & Interaksi') !!}
<li class="relative" x-data="{ open: {{ $isPubOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isPubOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isPubOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.pencil class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Publikasi</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isPubOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            @foreach([
                ['admin/halaman', 'file', 'Halaman Statis'],
                ['admin/post', 'book', 'Blog'],
                ['admin/agenda', 'calendar', 'Agenda'],
                ['admin/polling', 'bar-chart', 'Polling / Jajak Pendapat'],
                ['admin/kategori', 'list', 'Kategori'],
                ['admin/tag', 'flag', 'Tag'],
                ['admin/quote', 'text', 'Quote'],
                ['admin/sambutan', 'chat', 'Sambutan Kepsek'],
                ['admin/struktur-organisasi', 'users', 'Struktur Organisasi'],
                ['admin/komentar', 'chat', 'Komentar'],
                ['admin/link', 'link', 'Link Terkait'],
                ['admin/ekstrakurikuler', 'star', 'Ekstrakurikuler'],
                ['admin/prestasi', 'award', 'Prestasi'],
                ['admin/fasilitas', 'building', 'Fasilitas Sekolah'],
            ] as [$pUrl, $pIcon, $pLbl])
                <li><a href="{{ url($pUrl) }}" class="menu-dropdown-item {{ request()->is($pUrl . '*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-dynamic-component :component="'svg.' . $pIcon" class="size-4 shrink-0 opacity-80" /><span>{{ $pLbl }}</span></a></li>
            @endforeach
        </ul>
    </div>
</li>

<li class="relative" x-data="{ open: {{ $isMediaOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isMediaOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isMediaOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.image class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Media &amp; Galeri</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isMediaOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('admin/galeri/foto') }}" class="menu-dropdown-item {{ request()->is('admin/galeri/foto*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.image class="size-4 shrink-0 opacity-80" /><span>Galeri Foto</span></a></li>
            <li><a href="{{ url('admin/galeri/video') }}" class="menu-dropdown-item {{ request()->is('admin/galeri/video*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.video class="size-4 shrink-0 opacity-80" /><span>Galeri Video</span></a></li>
            <li><a href="{{ url('admin/slider') }}" class="menu-dropdown-item {{ request()->is('admin/slider*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.horizontal-slide class="size-4 shrink-0 opacity-80" /><span>Slider</span></a></li>
            <li><a href="{{ url('admin/download') }}" class="menu-dropdown-item {{ request()->is('admin/download*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.download class="size-4 shrink-0 opacity-80" /><span>Download</span></a></li>
        </ul>
    </div>
</li>

@php $isProfilActive = request()->is('admin/profil_sekolah*'); @endphp
<li class="relative">
    <a href="{{ url('admin/profil_sekolah') }}" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group {{ $isProfilActive ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isProfilActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.page class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Profil Sekolah</span>
        </span>
    </a>
</li>

<li class="relative" x-data="{ open: {{ $isInteraksiOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isInteraksiOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isInteraksiOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.chat class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Interaksi</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isInteraksiOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('admin/bukutamu') }}" class="menu-dropdown-item {{ request()->is('admin/bukutamu*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.book class="size-4 shrink-0 opacity-80" /><span>Buku Tamu</span></a></li>
            <li><a href="{{ url('admin/kontak') }}" class="menu-dropdown-item {{ request()->is('admin/kontak*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.envelope class="size-4 shrink-0 opacity-80" /><span>Pesan Hubungi Kami</span></a></li>
        </ul>
    </div>
</li>

@php $isPerubahanDataActive = request()->is('admin/perubahan_data*'); @endphp
<li class="relative">
    <a href="{{ url('admin/perubahan_data') }}" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group {{ $isPerubahanDataActive ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isPerubahanDataActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.file class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Permintaan Data</span>
        </span>
    </a>
</li>

{{-- 5. SISTEM & AKUN --}}
{!! $sec('Sistem & Akun') !!}
<li class="relative" x-data="{ open: {{ $isUsersOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isUsersOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isUsersOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.users class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Manajemen Pengguna</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isUsersOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('admin/users/admin') }}" class="menu-dropdown-item {{ request()->is('admin/users/admin*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.shield class="size-4 shrink-0 opacity-80" /><span>Admin</span></a></li>
            <li><a href="{{ url('admin/users/gtk') }}" class="menu-dropdown-item {{ request()->is('admin/users/gtk*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.user-circle class="size-4 shrink-0 opacity-80" /><span>GTK</span></a></li>
            <li><a href="{{ url('admin/users/siswa') }}" class="menu-dropdown-item {{ request()->is('admin/users/siswa*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.users class="size-4 shrink-0 opacity-80" /><span>Siswa</span></a></li>
            <li><a href="{{ url('admin/users/role') }}" class="menu-dropdown-item {{ request()->is('admin/users/role*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.shield class="size-4 shrink-0 opacity-80" /><span>Role &amp; Hak Akses</span></a></li>
        </ul>
    </div>
</li>

<li class="relative" x-data="{ open: {{ $isActOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isActOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isActOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.history class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Riwayat Aktivitas</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isActOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('admin/activity') }}" class="menu-dropdown-item {{ request()->is('admin/activity') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.list class="size-4 shrink-0 opacity-80" /><span>Semua Aktivitas</span></a></li>
            <li><a href="{{ url('admin/activity/gtk') }}" class="menu-dropdown-item {{ request()->is('admin/activity/gtk*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.users class="size-4 shrink-0 opacity-80" /><span>Aktivitas GTK</span></a></li>
        </ul>
    </div>
</li>

@php
    $isDapodikActive = request()->is('admin/utility/dapodik*') || request()->is('admin/syncdata*') || request()->is('admin/utility/sync-ipp*');
    $isUtilActive = request()->is('admin/utility') || request()->is('admin/utility/menus*');
    $isBackupActive = request()->is('admin/backup*');
    $isProfileActive = request()->is('admin/profile*') || request()->is('profile*');
@endphp
<li class="relative">
    <a href="{{ url('admin/utility/dapodik') }}" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group {{ $isDapodikActive ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isDapodikActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.upload class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Sinkronisasi Dapodik</span>
        </span>
    </a>
</li>
<li class="relative">
    <a href="{{ url('admin/utility') }}" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group {{ $isUtilActive ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isUtilActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.gear class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Utilitas &amp; Pengaturan</span>
        </span>
    </a>
</li>
<li class="relative">
    <a href="{{ url('admin/backup') }}" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group {{ $isBackupActive ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isBackupActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.database class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Backup &amp; Restore</span>
        </span>
    </a>
</li>
<li class="relative">
    <a href="{{ url('admin/profile') }}" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group {{ $isProfileActive ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isProfileActive ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.user-circle class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Profil Akun</span>
        </span>
    </a>
</li>
<li class="relative">
    <button type="button"
        @click.prevent="$dispatch('open-confirm-modal', {
            action: '{{ route('logout') }}',
            method: 'POST',
            title: 'Konfirmasi Keluar Aplikasi',
            message: 'Apakah Anda yakin ingin mengakhiri sesi ini dan keluar dari sistem manajemen?',
            variant: 'logout',
            confirmText: 'Ya, Keluar Aplikasi',
            cancelText: 'Batal'
        })"
        :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'"
        class="menu-item group w-full text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 cursor-pointer">
        <span class="flex items-center gap-3">
            <span class="text-red-500"><x-svg.log-out class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Keluar</span>
        </span>
    </button>
</li>
