@php
    $isGtkPubOpen = request()->is('gtk/blog*') || request()->is('gtk/agenda*') || request()->is('gtk/kategori*') || request()->is('gtk/tag*') || request()->is('gtk/komentar*');
@endphp
<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-blue-500/10 border border-blue-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-blue-600 dark:text-blue-400 uppercase tracking-wider block">Portal GTK</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Guru / GTK</span>
    </div>
</li>

<li class="relative"><a href="{{ url('gtk/dashboard') }}" class="menu-item group {{ request()->is('gtk/dashboard') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.dashboard class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dashboard</span></span></a></li>

<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Kehadiran</span>
</li>
<li class="relative"><a href="{{ url('gtk/absensi') }}" class="menu-item group {{ request()->is('gtk/absensi') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.time class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Absensi</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/absensi/rekap') }}" class="menu-item group {{ request()->is('gtk/absensi/rekap*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.check-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Rekap Absensi</span></span></a></li>

<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Pembelajaran &amp; Wali</span>
</li>
<li class="relative"><a href="{{ url('gtk/jadwal') }}" class="menu-item group {{ request()->is('gtk/jadwal*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.calendar class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Jadwal Mengajar</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/materi') }}" class="menu-item group {{ request()->is('gtk/materi*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.book class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Materi Belajar (LMS)</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/perangkat') }}" class="menu-item group {{ request()->is('gtk/perangkat*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.file class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Perangkat &amp; Pendukung</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/jurnal') }}" class="menu-item group {{ request()->is('gtk/jurnal*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.book class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Jurnal Mengajar / Harian</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/erapor-nilai') }}" class="menu-item group {{ request()->is('gtk/erapor-nilai*') || request()->is('gtk/asesmen*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.graduation-cap class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Penilaian &amp; Ekspor e-Rapor</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/remedial') }}" class="menu-item group {{ request()->is('gtk/remedial*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.check-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Remedial &amp; Pengayaan</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/guru-wali') }}" class="menu-item group {{ request()->is('gtk/guru-wali*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.users class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Siswa Bimbingan (Wali)</span></span></a></li>

<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Konten &amp; Akun</span>
</li>
<li class="relative" x-data="{ open: {{ $isGtkPubOpen ? 'true' : 'false' }} }">
    <button type="button" @click="if (!$store.sidebar.isExpanded && !$store.sidebar.isHovered) { $store.sidebar.isExpanded = true; localStorage.setItem('sidebarExpanded', 'true'); } open = !open" :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-between'" class="menu-item group w-full {{ $isGtkPubOpen ? 'menu-item-active' : 'menu-item-inactive' }}">
        <span class="flex items-center gap-3">
            <span class="{{ $isGtkPubOpen ? 'menu-item-icon-active' : 'menu-item-icon-inactive' }}"><x-svg.pencil class="size-6" /></span>
            <span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Publikasi</span>
        </span>
        {!! $_chevron !!}
    </button>
    <div @if(!$isGtkPubOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('gtk/blog') }}" class="menu-dropdown-item {{ request()->is('gtk/blog*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.pencil class="size-4 shrink-0 opacity-80" /><span>Blog</span></a></li>
            <li><a href="{{ url('gtk/agenda') }}" class="menu-dropdown-item {{ request()->is('gtk/agenda*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.calendar class="size-4 shrink-0 opacity-80" /><span>Agenda</span></a></li>
            <li><a href="{{ url('gtk/kategori') }}" class="menu-dropdown-item {{ request()->is('gtk/kategori*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.list class="size-4 shrink-0 opacity-80" /><span>Kategori</span></a></li>
            <li><a href="{{ url('gtk/tag') }}" class="menu-dropdown-item {{ request()->is('gtk/tag*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.tag class="size-4 shrink-0 opacity-80" /><span>Tag</span></a></li>
            <li><a href="{{ url('gtk/komentar') }}" class="menu-dropdown-item {{ request()->is('gtk/komentar*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.chat class="size-4 shrink-0 opacity-80" /><span>Komentar</span></a></li>
        </ul>
    </div>
</li>
<li class="relative"><a href="{{ url('gtk/profile') }}" class="menu-item group {{ request()->is('gtk/profile*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.user-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Profil Saya</span></span></a></li>
<li class="relative"><a href="{{ url('gtk/activity_log') }}" class="menu-item group {{ request()->is('gtk/activity_log*') || request()->is('gtk/aktivitas*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.history class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Riwayat Aktivitas</span></span></a></li>
