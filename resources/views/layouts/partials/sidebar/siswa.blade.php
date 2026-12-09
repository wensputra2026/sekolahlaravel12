@php
    $isSiswaPubOpen = request()->is('siswa/blog*') || request()->is('siswa/agenda*') || request()->is('siswa/kategori*') || request()->is('siswa/tag*') || request()->is('siswa/komentar*');
    $isSiswaKelasXII = function_exists('is_siswa_kelas_xii') && is_siswa_kelas_xii($authUser);
    $siswaKelulusanEnabled = $isSiswaKelasXII
        && \Illuminate\Support\Facades\Schema::hasTable('settings')
        && (\Illuminate\Support\Facades\DB::table('settings')->where('setting_key', 'siswa_kelulusan_enabled')->value('value') === '1');
    $siswaSklEnabled = $isSiswaKelasXII
        && \Illuminate\Support\Facades\Schema::hasTable('settings')
        && (\Illuminate\Support\Facades\DB::table('settings')->where('setting_key', 'siswa_skl_enabled')->value('value') === '1');
    $siswaEijazahEnabled = $isSiswaKelasXII
        && \Illuminate\Support\Facades\Schema::hasTable('settings')
        && (\Illuminate\Support\Facades\DB::table('settings')->where('setting_key', 'siswa_e_ijazah_enabled')->value('value') === '1');
@endphp

<li class="pt-2 pb-1 list-none">
    <div class="rounded-xl bg-indigo-500/10 border border-indigo-500/20 p-2.5 mb-2" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider block">Portal Siswa</span>
        <span class="text-xs font-bold text-gray-800 dark:text-white">Siswa Aktif</span>
    </div>
</li>
<li class="relative"><a href="{{ url('siswa/dashboard') }}" class="menu-item group {{ request()->is('siswa/dashboard') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.dashboard class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Dashboard</span></span></a></li>

<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"><span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Akademik</span></li>
<li class="relative"><a href="{{ url('siswa/materi') }}" class="menu-item group {{ request()->is('siswa/materi*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.book class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Materi Belajar (LMS)</span></span></a></li>
<li class="relative"><a href="{{ url('siswa/mata_pelajaran') }}" class="menu-item group {{ request()->is('siswa/mata_pelajaran*') || request()->is('siswa/mata-pelajaran*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.book class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Mata Pelajaran</span></span></a></li>
<li class="relative"><a href="{{ url('siswa/jadwal') }}" class="menu-item group {{ request()->is('siswa/jadwal*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.calendar class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Jadwal Pelajaran</span></span></a></li>
<li class="relative"><a href="{{ url('siswa/nilai') }}" class="menu-item group {{ request()->is('siswa/nilai*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.award class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Nilai &amp; Asesmen</span></span></a></li>
<li class="relative"><a href="{{ url('siswa/bimbingan') }}" class="menu-item group {{ request()->is('siswa/bimbingan*') || request()->is('siswa/guru-wali*') || request()->is('siswa/bk*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.shield class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Bimbingan &amp; BK</span></span></a></li>
<li class="relative"><a href="{{ url('siswa/ekstrakurikuler') }}" class="menu-item group {{ request()->is('siswa/ekstrakurikuler*') || request()->is('siswa/ekskul*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.star class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Ekstrakurikuler</span></span></a></li>
<li class="relative"><a href="{{ url('siswa/wali_kelas') }}" class="menu-item group {{ request()->is('siswa/wali_kelas*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.user-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Wali Kelas</span></span></a></li>
<li class="relative"><a href="{{ url('siswa/absensi') }}" class="menu-item group {{ request()->is('siswa/absensi*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.check-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Absensi Mandiri</span></span></a></li>

<li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen"><span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Publikasi &amp; Pribadi</span></li>
<li class="relative" x-data="{ open: {{ $isSiswaPubOpen ? 'true' : 'false' }} }">
    <button type="button" @click="open = !open" class="menu-item group w-full {{ $isSiswaPubOpen ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.pencil class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Publikasi</span></span>{!! $_chevron !!}</button>
    <div @if(!$isSiswaPubOpen) x-cloak @endif x-show="open && ($store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen)">
        <ul class="mt-2 space-y-1 ms-9">
            <li><a href="{{ url('siswa/blog') }}" class="menu-dropdown-item {{ request()->is('siswa/blog*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.pencil class="size-4 opacity-80" /><span>Blog</span></a></li>
            <li><a href="{{ url('siswa/agenda') }}" class="menu-dropdown-item {{ request()->is('siswa/agenda*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.calendar class="size-4 opacity-80" /><span>Agenda</span></a></li>
            <li><a href="{{ url('siswa/kategori') }}" class="menu-dropdown-item {{ request()->is('siswa/kategori*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.list class="size-4 opacity-80" /><span>Kategori</span></a></li>
            <li><a href="{{ url('siswa/tag') }}" class="menu-dropdown-item {{ request()->is('siswa/tag*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.tag class="size-4 opacity-80" /><span>Tag</span></a></li>
            <li><a href="{{ url('siswa/komentar') }}" class="menu-dropdown-item {{ request()->is('siswa/komentar*') ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive' }}"><x-svg.chat class="size-4 opacity-80" /><span>Komentar</span></a></li>
        </ul>
    </div>
</li>
<li class="relative"><a href="{{ url('siswa/profil') }}" class="menu-item group {{ request()->is('siswa/profil*') || request()->is('siswa/profile*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.user-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Profil Saya</span></span></a></li>
<li class="relative"><a href="{{ url('siswa/activity_log') }}" class="menu-item group {{ request()->is('siswa/activity_log*') || request()->is('siswa/aktivitas*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.history class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Riwayat Aktivitas</span></span></a></li>
@if($siswaKelulusanEnabled)
<li class="relative"><a href="{{ url('siswa/kelulusan') }}" class="menu-item group {{ request()->is('siswa/kelulusan*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.award class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Info Kelulusan</span></span></a></li>
@endif
@if($siswaSklEnabled)
<li class="relative"><a href="{{ url('siswa/skl') }}" class="menu-item group {{ request()->is('siswa/skl*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.file class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">SKL</span></span></a></li>
@endif
@if($siswaEijazahEnabled)
<li class="relative"><a href="{{ url('siswa/e_ijazah') }}" class="menu-item group {{ request()->is('siswa/e_ijazah*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.graduation-cap class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">E-Ijazah</span></span></a></li>
@endif
