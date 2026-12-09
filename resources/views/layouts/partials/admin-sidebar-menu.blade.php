@php
$authUser = auth()->user();
$rawRole = strtolower($authUser?->role ?? 'admin');
$currentRole = strtolower(session('current_role', $rawRole));

$currentRole = match ($currentRole) {
    'kepala_sekolah', 'kepsek' => 'kepala-sekolah',
    'wali_kelas' => 'wali-kelas',
    'pustakawan', 'koordinator-perpustakaan', 'koordinator_perpustakaan' => 'perpustakaan',
    'tata_usaha', 'tu' => 'tata-usaha',
    'bimbingan_konseling' => 'bk',
    'bendahara_bos' => 'bendahara-bos',
    default => $currentRole,
};

$isAdmin = in_array($currentRole, ['admin', 'operator', 'superadmin'], true);
$isSiswa = in_array($currentRole, ['siswa'], true);
$isExtraRole = in_array($currentRole, ['kepala-sekolah', 'wali-kelas', 'kurikulum', 'perpustakaan', 'tata-usaha', 'kesiswaan', 'humas', 'sarpras', 'bk', 'bendahara-bos'], true);

$_chevron = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen" class="ms-auto h-5 w-5 shrink-0 transition-transform duration-200" :class="{ \'rotate-180 text-brand-500\': open }"><path d="M4.792 7.396L10 12.604l5.208-5.208" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
@endphp

@if($isAdmin)
    @include('layouts.partials.sidebar.admin')
@elseif($isExtraRole)
    @include('layouts.partials.sidebar.roles')
    <li class="pt-3 pb-1 px-3 list-none" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">
        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Akun Saya</span>
    </li>
    <li class="relative"><a href="{{ url('gtk/profile') }}" class="menu-item group {{ request()->is('gtk/profile*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.user-circle class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Profil Saya</span></span></a></li>
    <li class="relative"><a href="{{ url('gtk/activity_log') }}" class="menu-item group {{ request()->is('gtk/activity_log*') || request()->is('gtk/aktivitas*') ? 'menu-item-active' : 'menu-item-inactive' }}"><span class="flex items-center gap-3"><x-svg.history class="size-6" /><span class="menu-item-text" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Riwayat Aktivitas</span></span></a></li>
@elseif($isSiswa)
    @include('layouts.partials.sidebar.siswa')
@else
    @include('layouts.partials.sidebar.gtk')
@endif

@if(!$isAdmin)
<li class="pt-6 pb-2 list-none space-y-1">
    <div class="border-t border-gray-100 dark:border-gray-800 pt-3">
        @if(!$authUser || $authUser->isAdmin())
        <a href="{{ route('switch.role', ['role' => 'admin']) }}"
            class="flex items-center gap-2.5 rounded-xl bg-brand-50 hover:bg-brand-100 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400 px-3 py-2.5 text-xs font-semibold transition-all no-underline mb-2"
            :class="(!$store.sidebar.isExpanded && !$store.sidebar.isHovered) ? 'justify-center' : 'justify-start'">
            <x-svg.arrow-left class="size-4 shrink-0" />
            <span class="truncate" x-show="$store.sidebar.isExpanded || $store.sidebar.isHovered || $store.sidebar.isMobileOpen">Kembali ke Admin</span>
        </a>
        @endif
        <button type="button"
            @click.prevent="$dispatch('open-confirm-modal', {
                action: '{{ route('logout') }}',
                method: 'POST',
                title: 'Konfirmasi Keluar Aplikasi',
                message: 'Apakah Anda yakin ingin mengakhiri sesi ini dan keluar dari sistem?',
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
    </div>
</li>
@endif
