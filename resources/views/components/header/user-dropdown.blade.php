@php
$user = auth()->user();
if (!$user && session()->has('user')) {
    $user = (object) session('user');
}
if (!$user) {
    $user = \App\Models\User::where('role', 'like', '%admin%')->orWhere('role', 'like', '%super%')->first()
            ?? \App\Models\User::find(567)
            ?? \App\Models\User::first();
}

$userName = $user?->name ?? 'Administrator';
$userEmail = $user?->email ?? '-';
$rawRole = strtolower((string) ($user?->role ?? 'admin'));
$activeRole = strtolower((string) session('current_role', $rawRole));
$isRealAdmin = str_contains($rawRole, 'admin') || str_contains($rawRole, 'super') || $rawRole === 'operator';
$isActiveAdmin = in_array($activeRole, ['admin', 'operator', 'superadmin'], true);
$isActiveSiswa = $activeRole === 'siswa';

$userRole = $isActiveAdmin
    ? (str_contains($rawRole, 'super') ? 'Super Admin' : 'Administrator')
    : ucwords(str_replace(['_', '-'], ' ', $activeRole));

$profileUrl = $isActiveSiswa
    ? url('siswa/profil')
    : ($isActiveAdmin ? url('profile') : url('gtk/profile'));

$activityUrl = $isActiveAdmin ? url('admin/activity') : (!$isActiveSiswa ? url('gtk/activity_log') : null);

// Resolve photo & gender from user / siswa / gtk so missing photos use gender-specific avatar
$rawPhoto = $user?->photo ?? null;
$gender = null;
$folder = $isActiveSiswa ? 'siswa' : ($isActiveAdmin ? 'users' : 'gtk');

if ($isActiveSiswa && $user) {
    $siswaRec = \Illuminate\Support\Facades\DB::table('siswa')
        ->where(function ($q) use ($user) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('siswa', 'user_id')) {
                $q->where('user_id', $user->id);
            }
            if (!empty($user->username)) {
                $q->orWhere('nisn', $user->username)->orWhere('nipd', $user->username);
            }
            if (!empty($user->email)) {
                $q->orWhere('email', $user->email);
            }
        })
        ->first();
    if ($siswaRec) {
        $rawPhoto = $rawPhoto ?: ($siswaRec->foto ?? null);
        $gender = $siswaRec->jk ?? $siswaRec->jenis_kelamin ?? null;
    }
} elseif (!$isActiveAdmin && $user) {
    $gtkRec = \Illuminate\Support\Facades\DB::table('gtk')
        ->where(function ($q) use ($user) {
            if (\Illuminate\Support\Facades\Schema::hasColumn('gtk', 'user_id')) {
                $q->where('user_id', $user->id);
            }
            if (!empty($user->username)) {
                $q->orWhere('nip', $user->username)->orWhere('nuptk', $user->username)->orWhere('nik', $user->username);
            }
            if (!empty($user->email)) {
                $q->orWhere('email', $user->email);
            }
        })
        ->first();
    if ($gtkRec) {
        $rawPhoto = $rawPhoto ?: ($gtkRec->foto ?? null);
        $gender = $gtkRec->jk ?? $gtkRec->jenis_kelamin ?? null;
    }
}

$userPhotoUrl = person_avatar($rawPhoto, $gender, $folder);
@endphp

<x-ui.dropdown-menu>
    <x-ui.dropdown-menu.trigger class="dropdown-toggle flex max-w-full items-center text-gray-700 dark:text-gray-400 cursor-pointer">
        <span class="me-2 lg:me-2.5 h-10 w-10 overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 shrink-0 shadow-xs">
            <img width="40" height="40" src="{{ $userPhotoUrl }}" alt="{{ $userName }}" class="h-full w-full object-cover" onerror="this.onerror=null; this.src='/assets/images/user/owner.png';" />
        </span>

        <div class="hidden sm:flex flex-col text-start me-1 min-w-0 max-w-[115px] lg:max-w-[165px]">
            <span class="block text-xs font-bold text-gray-800 dark:text-white truncate">{{ $userName }}</span>
            <span class="text-[10px] text-brand-600 dark:text-brand-400 font-semibold truncate">{{ $userRole }}</span>
        </div>

        <x-svg.chevron-down class="size-4 shrink-0 text-gray-400 duration-200 dark:text-gray-400" x-bind:class="open ? 'rotate-180 text-brand-500' : 'rotate-0'" />
    </x-ui.dropdown-menu.trigger>

    <x-ui.dropdown-menu.content align="end" :side-offset="12" class="w-72 p-3">
        <!-- User Info Header -->
        <div class="px-3 py-2.5 border-b border-gray-100 dark:border-gray-800 pb-3 mb-1">
            <div class="flex items-center gap-3">
                <span class="h-10 w-10 overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 shrink-0">
                    <img width="40" height="40" src="{{ $userPhotoUrl }}" alt="{{ $userName }}" class="h-full w-full object-cover" onerror="this.onerror=null; this.src='/assets/images/user/owner.png';" />
                </span>
                <div class="min-w-0 text-start">
                    <span class="block text-xs font-bold text-gray-900 dark:text-white leading-snug truncate">{{ $userName }}</span>
                    <span class="block text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ $userEmail }}</span>
                    <span class="mt-0.5 inline-flex items-center rounded bg-brand-50 px-1.5 py-0.5 text-[9px] font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400">
                        {{ $userRole }}
                    </span>
                </div>
            </div>
        </div>

        <x-ui.dropdown-menu.item :to="$profileUrl">
            <x-svg.user-circle class="size-5" />
            <span>Profil Saya</span>
        </x-ui.dropdown-menu.item>

        <x-ui.dropdown-menu.item to="/notifications">
            <x-svg.bell class="size-5" />
            <span>Pusat Pemberitahuan</span>
        </x-ui.dropdown-menu.item>

        @if($activityUrl)
            <x-ui.dropdown-menu.item :to="$activityUrl">
                <x-svg.history class="size-5" />
                <span>Riwayat Aktivitas</span>
            </x-ui.dropdown-menu.item>
        @endif

        @if($isActiveAdmin)
            <x-ui.dropdown-menu.item to="/admin/utility">
                <x-svg.gear class="size-5" />
                <span>Pengaturan Sistem</span>
            </x-ui.dropdown-menu.item>
        @endif

        @if($isRealAdmin && !$isActiveAdmin)
            <x-ui.dropdown-menu.item to="/switch-role/admin">
                <x-svg.users class="size-5" />
                <span>Kembali ke Administrator</span>
            </x-ui.dropdown-menu.item>
        @endif

        <x-ui.dropdown-menu.separator />

        <x-ui.dropdown-menu.item variant="destructive"
            x-on:click.prevent="$dispatch('open-confirm-modal', {
                action: '{{ route('logout') }}',
                method: 'POST',
                title: 'Konfirmasi Keluar Aplikasi',
                message: 'Apakah Anda yakin ingin mengakhiri sesi ini dan keluar dari sistem manajemen?',
                variant: 'logout',
                confirmText: 'Ya, Keluar Aplikasi',
                cancelText: 'Batal'
            })">
            <x-svg.log-out class="size-5" />
            <span>Keluar Aplikasi</span>
        </x-ui.dropdown-menu.item>
    </x-ui.dropdown-menu.content>
</x-ui.dropdown-menu>
