<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MobileAppService;
use App\Services\MobileMenuRegistry;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobilePortalController extends Controller
{
    public function __construct(
        private readonly MobileMenuRegistry $menuRegistry,
        private readonly MobileAppService $mobileAppService
    ) {
    }

    public function home(Request $request)
    {
        $ctx = $this->baseContext();
        $user = $ctx['user'];

        $siswaSeniorFlags = $user->isSiswa()
            ? $this->menuRegistry->siswaSeniorFlags($user)
            : ['is_xii' => false, 'kelulusan' => false, 'skl' => false, 'e_ijazah' => false];

        $siswaHasSklPdf = false;
        if (!empty($siswaSeniorFlags['skl']) && Schema::hasTable('kelulusan_siswa') && Schema::hasColumn('kelulusan_siswa', 'skl_file')) {
            $activeSiswa = \App\Services\PhotoSyncService::resolveActiveSiswaForUser($user);
            if ($activeSiswa) {
                $candidateIds = [(int) $activeSiswa->id];
                if (!empty($activeSiswa->nisn) && Schema::hasTable('siswa')) {
                    $sameIds = DB::table('siswa')->where('nisn', $activeSiswa->nisn)->pluck('id')->map(fn ($v) => (int) $v)->all();
                    $candidateIds = array_values(array_unique(array_merge($candidateIds, $sameIds)));
                }
                $activeYearId = official_school_year()?->id;
                $sklFile = DB::table('kelulusan_siswa')
                    ->whereIn('siswa_id', $candidateIds)
                    ->when($activeYearId, fn ($q) => $q->where(function ($w) use ($activeYearId) {
                        $w->where('school_year_id', $activeYearId)->orWhereNull('school_year_id');
                    }))
                    ->whereNotNull('skl_file')
                    ->where('skl_file', '!=', '')
                    ->orderByDesc('id')
                    ->value('skl_file');
                $siswaHasSklPdf = !empty($sklFile) && is_file(storage_path('app/' . ltrim((string) $sklFile, '/')));
            }
        }

        $kelulusanOpenAtIso = null;
        $kelulusanOpenAtFormatted = null;
        $kelulusanCountdownLocked = false;
        if (!empty($siswaSeniorFlags['kelulusan']) && Schema::hasTable('settings')) {
            $openAtRaw = trim((string) (DB::table('settings')->where('setting_key', 'siswa_kelulusan_open_at')->value('value') ?? ''));
            if ($openAtRaw !== '') {
                try {
                    $tz = (string) config('app.timezone', 'Asia/Makassar');
                    $openAt = Carbon::parse($openAtRaw, $tz);
                    $kelulusanOpenAtIso = $openAt->toIso8601String();
                    $kelulusanOpenAtFormatted = function_exists('format_tanggal_indo') ? format_tanggal_indo($openAt, true) : $openAt->format('d M Y H:i');
                    $kelulusanCountdownLocked = now($tz)->lt($openAt);
                } catch (\Throwable) {
                }
            }
        }

        return view('pages.mobile.home', $ctx + [
            'title' => 'Beranda',
            'activeTab' => 'home',
            'heroImage' => $this->resolveSchoolHeroImage(),
            'todayAttendance' => $user->isAdmin() ? null : $this->getTodayAttendanceSummary($user),
            'roleDashboard' => $this->buildRoleDashboardData($user, $ctx['activeRoleSlug']),
            'quickMenu' => $this->menuRegistry->homeGrid($user, $ctx['activeRoleSlug']),
            'needFaceEnroll' => $this->needsGtkFaceEnroll($user),
            'siswaSeniorFlags' => $siswaSeniorFlags,
            'siswaHasSklPdf' => $siswaHasSklPdf,
            'kelulusanOpenAtIso' => $kelulusanOpenAtIso,
            'kelulusanOpenAtFormatted' => $kelulusanOpenAtFormatted,
            'kelulusanCountdownLocked' => $kelulusanCountdownLocked,
            'serverNowIso' => now(config('app.timezone', 'Asia/Makassar'))->toIso8601String(),
        ]);
    }

    public function menu(Request $request)
    {
        $ctx = $this->baseContext();
        $user = $ctx['user'];
        $menuTitle = $user->isAdmin()
            ? 'Menu Administrator'
            : ($user->isSiswa() ? 'Menu Siswa' : ('Menu ' . $ctx['roleLabel']));

        return view('pages.mobile.menu', $ctx + [
            'title' => $menuTitle,
            'menuTitle' => $menuTitle,
            'activeTab' => 'home',
            'menuSections' => $this->menuRegistry->fullMenuSections($user, $ctx['activeRoleSlug']),
            'availableRoles' => $user->isAdmin() || $user->isSiswa() ? [] : $user->getAvailableRoles(),
        ]);
    }

    public function informasi(Request $request)
    {
        $ctx = $this->baseContext();
        $tab = in_array($request->get('tab'), ['berita', 'pengumuman', 'agenda'], true)
            ? (string) $request->get('tab')
            : 'berita';

        $berita = collect();
        $pengumuman = collect();
        if (Schema::hasTable('posts')) {
            $berita = DB::table('posts')
                ->where('status', 'Publish')
                ->whereIn('type', ['berita', 'artikel'])
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(20)
                ->get();

            $pengumuman = DB::table('posts')
                ->where('status', 'Publish')
                ->where('type', 'pengumuman')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(20)
                ->get();
        }

        $agendas = collect();
        if (Schema::hasTable('events')) {
            $agendas = DB::table('events')
                ->whereIn('status', ['Aktif', 'Active'])
                ->orderByDesc('start_date')
                ->limit(20)
                ->get();
        }

        return view('pages.mobile.informasi', $ctx + [
            'title' => 'Informasi',
            'activeTab' => 'informasi',
            'infoTab' => $tab,
            'berita' => $berita,
            'pengumuman' => $pengumuman,
            'agendas' => $agendas,
            'upcomingAgendas' => $agendas->take(3),
        ]);
    }

    public function pesan(Request $request)
    {
        $ctx = $this->baseContext();
        $chatEnabled = is_chat_enabled();
        $chatConversations = [];
        $onlineUsers = [];
        $chatUnread = 0;
        if ($chatEnabled) {
            $chatService = app(\App\Services\ChatService::class);
            $chatConversations = $chatService->listConversationsFor($ctx['user']);
            $onlineUsers = array_values(array_filter(
                $chatService->onlineContactsFor($ctx['user'], 25),
                static fn ($u) => (int) ($u['id'] ?? 0) !== (int) $ctx['user']->id
            ));
            $chatUnread = collect($chatConversations)->sum('unread_count');
        }

        return view('pages.mobile.pesan', $ctx + [
            'title' => $chatEnabled ? 'Pesan & Chat' : 'Notifikasi Sekolah',
            'activeTab' => 'pesan',
            'chatEnabled' => $chatEnabled,
            'notifications' => $ctx['liveNotifications'],
            'chatConversations' => $chatConversations,
            'onlineUsers' => $onlineUsers,
            'chatUnread' => $chatUnread,
            'unreadCount' => (int) ($ctx['unreadCount'] ?? 0) + (int) $chatUnread,
        ]);
    }

    public function profil(Request $request)
    {
        $ctx = $this->baseContext();
        $user = $ctx['user'];

        $identityLabel = 'ID Pengguna';
        $identityNumber = (string) ($user->username ?: $user->email ?: '-');
        $subDetail = $ctx['roleLabel'];

        if ($user->isAdmin()) {
            $identityLabel = 'Akun';
            $identityNumber = (string) ($user->email ?: $user->username ?: '-');
            $subDetail = $user->isSuperAdmin() ? 'Super Administrator' : ($user->isOperator() ? 'Operator Sekolah' : 'Administrator');
        } elseif ($user->isSiswa() && !empty($user->id_siswa) && Schema::hasTable('siswa')) {
            $identityLabel = 'NISN';
            $siswa = DB::table('siswa')
                ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                ->where('siswa.id', $user->id_siswa)
                ->select('siswa.nisn', 'siswa.nipd', 'kelas.nama as nama_kelas')
                ->first();
            $identityNumber = $siswa?->nisn ?: ($siswa?->nipd ?: '-');
            if (!empty($siswa?->nama_kelas)) {
                $subDetail = 'Siswa • Kelas ' . $siswa->nama_kelas;
            }
        } elseif (!empty($user->id_gtk) && Schema::hasTable('gtk')) {
            $identityLabel = 'NIP / NUPTK';
            $gtk = DB::table('gtk')->where('id', $user->id_gtk)->first();
            $identityNumber = ($gtk->nip ?? null) ?: (($gtk->nuptk ?? null) ?: '-');
            $pos = ($gtk->jabatan ?? null) ?: ($gtk->jenis_ptk ?? null);
            if (!empty($pos)) {
                $subDetail = (string) $pos;
            }
        }

        $webDashboardUrl = match (true) {
            $user->isAdmin() => url('/admin/dashboard'),
            $user->isSiswa() => url('/siswa/dashboard'),
            default => $ctx['activeRoleSlug'] === 'gtk'
                ? url('/gtk/dashboard')
                : url('/gtk/' . $ctx['activeRoleSlug']),
        };

        $editProfileUrl = match (true) {
            $user->isAdmin() => url('/admin/profile'),
            $user->isSiswa() => route('siswa.profil'),
            default => route('gtk.profile'),
        };

        $activityLogUrl = match (true) {
            $user->isAdmin() => url('/admin/activity'),
            $user->isSiswa() => route('siswa.activity_log'),
            default => route('gtk.activity_log'),
        };

        $apkInfo = $this->mobileAppService->getReleaseInfo();

        return view('pages.mobile.profil', $ctx + [
            'title' => 'Profil Saya',
            'activeTab' => 'profil',
            'identityLabel' => $identityLabel,
            'identityNumber' => $identityNumber,
            'subDetail' => $subDetail,
            'availableRoles' => $user->isAdmin() || $user->isSiswa() ? [] : $user->getAvailableRoles(),
            'needFaceEnroll' => $this->needsGtkFaceEnroll($user),
            'webDashboardUrl' => $webDashboardUrl,
            'editProfileUrl' => $editProfileUrl,
            'activityLogUrl' => $activityLogUrl,
            'appVersionLabel' => 'v' . ($apkInfo['version_name'] ?? '1.2.0'),
        ]);
    }

    /**
     * Build lightweight JSON payload for `/api/v1/bootstrap` & `/api/v1/dashboard/summary`.
     */
    public function apiBootstrap(Request $request)
    {
        $ctx = $this->baseContext();
        $user = $ctx['user'];
        $apk = $this->mobileAppService->getReleaseInfo();

        return response()->json([
            'ok' => true,
            'school' => [
                'name' => $ctx['schoolName'],
                'motto' => $ctx['schoolMotto'],
                'logo_url' => $ctx['logoUrl'],
                'school_year' => $ctx['taLabel'],
            ],
            'user' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'avatar_url' => $user->avatar_url,
                'active_role' => $ctx['activeRoleSlug'],
                'role_label' => $ctx['roleLabel'],
                'available_roles' => $user->isAdmin() || $user->isSiswa() ? [] : $user->getAvailableRoles(),
            ],
            'unread_count' => $ctx['unreadCount'],
            'app_release' => [
                'version_code' => $apk['version_code'],
                'version_name' => $apk['version_name'],
                'force_update' => $apk['force_update'],
            ],
        ], 200, ['Cache-Control' => 'no-store, no-cache, must-revalidate']);
    }

    public function apiDashboardSummary(Request $request)
    {
        $ctx = $this->baseContext();
        $user = $ctx['user'];

        return response()->json([
            'ok' => true,
            'role' => $ctx['activeRoleSlug'],
            'role_label' => $ctx['roleLabel'],
            'today_attendance' => $user->isAdmin() ? null : $this->getTodayAttendanceSummary($user),
            'dashboard' => $this->buildRoleDashboardData($user, $ctx['activeRoleSlug']),
            'unread_count' => $ctx['unreadCount'],
        ], 200, ['Cache-Control' => 'no-store, no-cache, must-revalidate']);
    }

    private function baseContext(): array
    {
        /** @var User $user */
        $user = auth()->user();
        $school = Schema::hasTable('school_identity') ? DB::table('school_identity')->first() : null;
        $schoolName = trim((string) ($school->nama_sekolah ?? 'SMA Negeri Benlutu')) ?: 'SMA Negeri Benlutu';
        $schoolMotto = trim((string) ($school->motto ?? $school->tagline ?? 'Ilmu Untuk Masa Depanku')) ?: 'Ilmu Untuk Masa Depanku';
        $logoUrl = function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png');

        $ta = function_exists('active_school_year') ? active_school_year() : null;
        $taLabel = $ta ? ('Tahun Ajaran ' . $ta->year) : ('Tahun Ajaran ' . date('Y') . '/' . ((int) date('Y') + 1));

        $defaultRole = $user->isAdmin() ? 'admin' : ($user->isSiswa() ? 'siswa' : 'gtk');
        $activeRoleSlug = $user->isAdmin()
            ? 'admin'
            : User::normalizeRoleSlug((string) session('current_role', $defaultRole));
        $roleLabel = $this->menuRegistry->roleLabel($activeRoleSlug);
        $liveNotifications = $this->collectLiveNotifications($user, $activeRoleSlug);

        return [
            'user' => $user,
            'schoolName' => $schoolName,
            'schoolMotto' => $schoolMotto,
            'logoUrl' => $logoUrl,
            'taLabel' => $taLabel,
            'activeRoleSlug' => $activeRoleSlug,
            'roleLabel' => $roleLabel,
            'liveNotifications' => $liveNotifications,
            'unreadCount' => count($liveNotifications),
        ];
    }

    private function resolveSchoolHeroImage(): string
    {
        if (Schema::hasTable('sliders')) {
            $images = DB::table('sliders')
                ->where('status', 'Active')
                ->whereNotNull('image')
                ->where('image', '!=', '')
                ->orderBy('order_index')
                ->pluck('image');

            foreach ($images as $rawImg) {
                $img = trim((string) $rawImg);
                if ($img === '') {
                    continue;
                }
                if (str_starts_with($img, 'http://') || str_starts_with($img, 'https://')) {
                    return $img;
                }
                $clean = ltrim($img, '/');
                foreach (["uploads/image_sliders/{$clean}", "uploads/sliders/{$clean}", $clean, "uploads/{$clean}"] as $cand) {
                    if (is_file(public_path($cand))) {
                        return asset($cand);
                    }
                }
            }
        }
        return asset('uploads/images/logo.png');
    }

    private function getTodayAttendanceSummary(User $user): ?array
    {
        if (!Schema::hasTable('absensi')) {
            return null;
        }
        $today = Carbon::now()->format('Y-m-d');
        $query = DB::table('absensi')->where('tanggal', $today);
        if ($user->isSiswa() && !empty($user->id_siswa)) {
            $query->where('id_siswa', $user->id_siswa);
        } elseif (!empty($user->id_gtk)) {
            $query->where('id_gtk', $user->id_gtk);
        } else {
            return null;
        }

        $rows = $query->orderBy('id')->get();
        if ($rows->isEmpty()) {
            return [
                'checked_in' => false,
                'checked_out' => false,
                'status' => 'Belum Absen Hari Ini',
                'time' => null,
                'checkout_time' => null,
            ];
        }

        $first = $rows->first();
        $checkoutRow = $rows->first(function ($r) {
            $jenis = strtolower((string) ($r->jenis ?? $r->tipe ?? ''));
            return str_contains($jenis, 'pulang') || str_contains($jenis, 'keluar');
        });
        $checkoutTime = null;
        if (!empty($first->jam_pulang)) {
            $checkoutTime = substr((string) $first->jam_pulang, 0, 5);
        } elseif ($checkoutRow && !empty($checkoutRow->jam)) {
            $checkoutTime = substr((string) $checkoutRow->jam, 0, 5);
        }

        return [
            'checked_in' => true,
            'checked_out' => !empty($checkoutTime),
            'status' => (string) ($first->status ?? 'Hadir'),
            'time' => substr((string) ($first->jam ?? $first->jam_masuk ?? ''), 0, 5),
            'checkout_time' => $checkoutTime,
        ];
    }

    /**
     * Build role-tailored live KPI cards & today schedule widget from real database tables.
     */
    private function buildRoleDashboardData(User $user, string $role): array
    {
        $today = Carbon::now()->format('Y-m-d');
        $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];
        $hariIni = $hariMap[Carbon::now()->dayOfWeek] ?? 'Minggu';
        $activeTa = Schema::hasTable('tahun_ajaran')
            ? DB::table('tahun_ajaran')->where('is_active', 1)->first(['id'])
            : null;

        $kpis = [];
        $schedules = [];
        $highlight = null;

        try {
            if ($role === 'admin') {
                $totalGtk = Schema::hasTable('gtk') ? DB::table('gtk')->count() : 0;
                $activeSyId = active_school_year()?->id;
        $totalSiswa = Schema::hasTable('siswa')
            ? DB::table('siswa')
                ->where('status', 'Aktif')
                ->when($activeSyId && Schema::hasColumn('siswa', 'school_year_id'), fn ($q) => $q->where('school_year_id', $activeSyId))
                ->count()
            : 0;
                $pendingIzin = Schema::hasTable('absensi')
                    ? DB::table('absensi')->where('tanggal', $today)->where('status_konfirmasi', 'Menunggu')->count()
                    : 0;
                $pendingData = Schema::hasTable('student_data_requests')
                    ? DB::table('student_data_requests')->whereIn('status', ['Pending', 'Menunggu'])->count()
                    : 0;
                $absenHariIni = Schema::hasTable('absensi')
                    ? DB::table('absensi')->where('tanggal', $today)->count()
                    : 0;

                $kpis = [
                    ['label' => 'GTK Terdaftar', 'value' => number_format($totalGtk), 'sub' => 'Pendidik & Tendik', 'tone' => 'navy', 'href' => url('/admin/master/gtk')],
                    ['label' => 'Siswa Aktif', 'value' => number_format($totalSiswa), 'sub' => 'Peserta Didik', 'tone' => 'blue', 'href' => url('/admin/master/siswa')],
                    ['label' => 'Absensi Hari Ini', 'value' => number_format($absenHariIni), 'sub' => $pendingIzin > 0 ? "{$pendingIzin} izin menunggu" : 'Semua terkonfirmasi', 'tone' => $pendingIzin > 0 ? 'amber' : 'emerald', 'href' => url('/admin/absensi/logs')],
                    ['label' => 'Perubahan Data', 'value' => number_format($pendingData), 'sub' => 'Pengajuan menunggu', 'tone' => $pendingData > 0 ? 'rose' : 'teal', 'href' => url('/admin/perubahan_data')],
                ];
                $highlight = [
                    'badge' => 'Mode Executive Admin',
                    'title' => 'Panel Web Admin Lengkap',
                    'desc' => 'Akses seluruh pengaturan master data, Dapodik, backup, dan rilis APK.',
                    'cta' => 'Buka Web Admin',
                    'href' => url('/admin/dashboard'),
                ];
            } elseif ($role === 'kepala-sekolah') {
                $gtkHadir = Schema::hasTable('absensi') ? DB::table('absensi')->where('tanggal', $today)->whereNotNull('id_gtk')->count() : 0;
                $siswaHadir = Schema::hasTable('absensi') ? DB::table('absensi')->where('tanggal', $today)->whereNotNull('id_siswa')->count() : 0;
                $jurnalToday = Schema::hasTable('jurnal_guru') ? DB::table('jurnal_guru')->whereDate('tanggal', $today)->count() : 0;
                $docPending = Schema::hasTable('perangkat_ajar')
                    ? DB::table('perangkat_ajar')->whereIn('status', ['Menunggu', 'Pending', 'Diajukan'])->count()
                    : 0;

                $kpis = [
                    ['label' => 'GTK Hadir', 'value' => number_format($gtkHadir), 'sub' => 'Tercatat hari ini', 'tone' => 'emerald', 'href' => url('/gtk/kepala-sekolah/monitoring-absensi')],
                    ['label' => 'Siswa Hadir', 'value' => number_format($siswaHadir), 'sub' => 'Tercatat hari ini', 'tone' => 'blue', 'href' => url('/gtk/kepala-sekolah/monitoring-absensi')],
                    ['label' => 'Jurnal KBM', 'value' => number_format($jurnalToday), 'sub' => 'Terisi hari ini', 'tone' => 'navy', 'href' => url('/gtk/kepala-sekolah/monitoring-jurnal')],
                    ['label' => 'Validasi Dok.', 'value' => number_format($docPending), 'sub' => 'Menunggu tinjauan', 'tone' => $docPending > 0 ? 'gold' : 'teal', 'href' => url('/gtk/kepala-sekolah/validasi-dokumen')],
                ];
            } elseif ($role === 'wali-kelas' && !empty($user->id_gtk)) {
                $activeYearId = function_exists('active_school_year') ? active_school_year()?->id : null;
                $kelas = Schema::hasTable('kelas')
                    ? DB::table('kelas')
                        ->where('wali_kelas_id', $user->id_gtk)
                        ->when($activeYearId && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
                        ->orderByDesc('id')
                        ->first()
                    : null;
                $siswaIds = ($kelas && Schema::hasTable('siswa'))
                    ? DB::table('siswa')->where('id_kelas', $kelas->id)->where('status', 'Aktif')->pluck('id')
                    : collect();
                $hadirKelas = ($siswaIds->isNotEmpty() && Schema::hasTable('absensi'))
                    ? DB::table('absensi')->where('tanggal', $today)->whereIn('id_siswa', $siswaIds)->distinct('id_siswa')->count('id_siswa')
                    : 0;
                $belumWajah = ($siswaIds->isNotEmpty() && Schema::hasColumn('siswa', 'face_descriptor'))
                    ? DB::table('siswa')->whereIn('id', $siswaIds)->whereNull('face_descriptor')->count()
                    : 0;

                $kpis = [
                    ['label' => 'Kelas Binaan', 'value' => $kelas->nama ?? '-', 'sub' => $siswaIds->count() . ' siswa aktif', 'tone' => 'navy', 'href' => url('/gtk/wali-kelas')],
                    ['label' => 'Hadir Hari Ini', 'value' => $hadirKelas . '/' . $siswaIds->count(), 'sub' => 'Absensi harian kelas', 'tone' => 'emerald', 'href' => url('/gtk/wali-kelas/rekap-harian')],
                    ['label' => 'Belum Daftar Wajah', 'value' => number_format($belumWajah), 'sub' => 'Biometrik siswa', 'tone' => $belumWajah > 0 ? 'gold' : 'teal', 'href' => url('/gtk/wali-kelas/wajah')],
                    ['label' => 'Leger & Rapor', 'value' => 'Buka', 'sub' => 'Rekap nilai kelas', 'tone' => 'blue', 'href' => url('/gtk/wali-kelas/leger-rapor')],
                ];
            } elseif ($role === 'kurikulum') {
                $perangkatPending = Schema::hasTable('perangkat_ajar')
                    ? DB::table('perangkat_ajar')->whereIn('status', ['Menunggu', 'Pending', 'Diajukan'])->count()
                    : 0;
                $jurnalToday = Schema::hasTable('jurnal_guru') ? DB::table('jurnal_guru')->whereDate('tanggal', $today)->count() : 0;
                $totalMapel = Schema::hasTable('mata_pelajaran') ? DB::table('mata_pelajaran')->count() : 0;
                $totalJadwal = Schema::hasTable('jadwal_pelajaran') ? DB::table('jadwal_pelajaran')->count() : 0;

                $kpis = [
                    ['label' => 'Verif. Perangkat', 'value' => number_format($perangkatPending), 'sub' => 'Menunggu verifikasi', 'tone' => $perangkatPending > 0 ? 'gold' : 'emerald', 'href' => url('/gtk/kurikulum/verifikasi_perangkat')],
                    ['label' => 'Jurnal KBM', 'value' => number_format($jurnalToday), 'sub' => 'Terisi hari ini', 'tone' => 'navy', 'href' => url('/gtk/kurikulum/jurnal')],
                    ['label' => 'Mata Pelajaran', 'value' => number_format($totalMapel), 'sub' => 'Kurikulum aktif', 'tone' => 'blue', 'href' => url('/admin/master/mata_pelajaran')],
                    ['label' => 'Slot Jadwal', 'value' => number_format($totalJadwal), 'sub' => 'Terjadwal KBM', 'tone' => 'teal', 'href' => url('/gtk/kurikulum')],
                ];
            } elseif ($role === 'perpustakaan') {
                $totalBuku = Schema::hasTable('perpus_buku') ? DB::table('perpus_buku')->count() : 0;
                $pinjamAktif = Schema::hasTable('perpus_peminjaman')
                    ? DB::table('perpus_peminjaman')->whereIn('status', ['Dipinjam', 'Aktif', 'Pinjam'])->count()
                    : 0;
                $kpis = [
                    ['label' => 'Koleksi Buku', 'value' => number_format($totalBuku), 'sub' => 'Judul terdaftar', 'tone' => 'navy', 'href' => url('/gtk/perpustakaan/buku')],
                    ['label' => 'Sedang Dipinjam', 'value' => number_format($pinjamAktif), 'sub' => 'Sirkulasi aktif', 'tone' => 'gold', 'href' => url('/gtk/perpustakaan/pinjam')],
                ];
                $highlight = [
                    'badge' => 'Aksi Cepat Pustakawan',
                    'title' => 'Scan Barcode Buku & Anggota',
                    'desc' => 'Gunakan kamera HP untuk peminjaman & pengembalian instan.',
                    'cta' => 'Mulai Scan',
                    'href' => url('/gtk/perpustakaan/scan'),
                ];
            } elseif ($role === 'tata-usaha') {
                $pendingReq = Schema::hasTable('student_data_requests')
                    ? DB::table('student_data_requests')->whereIn('status', ['Pending', 'Menunggu'])->count()
                    : 0;
                $suratMasuk = Schema::hasTable('surat_masuk') ? DB::table('surat_masuk')->count() : 0;
                $suratKeluar = Schema::hasTable('surat_keluar') ? DB::table('surat_keluar')->count() : 0;
                $gtkHadir = Schema::hasTable('absensi') ? DB::table('absensi')->where('tanggal', $today)->whereNotNull('id_gtk')->count() : 0;

                $kpis = [
                    ['label' => 'Surat Masuk', 'value' => number_format($suratMasuk), 'sub' => 'Arsip persuratan', 'tone' => 'navy', 'href' => url('/gtk/tata-usaha/surat-masuk')],
                    ['label' => 'Surat Keluar', 'value' => number_format($suratKeluar), 'sub' => 'Dokumen keluar', 'tone' => 'blue', 'href' => url('/gtk/tata-usaha/surat-keluar')],
                    ['label' => 'Perubahan Data', 'value' => number_format($pendingReq), 'sub' => 'Menunggu proses', 'tone' => $pendingReq > 0 ? 'gold' : 'emerald', 'href' => url('/gtk/tata-usaha/perubahan-data')],
                    ['label' => 'GTK Hadir', 'value' => number_format($gtkHadir), 'sub' => 'Tercatat hari ini', 'tone' => 'teal', 'href' => url('/gtk/tata-usaha/rekap-absen-gtk')],
                ];
            } elseif ($role === 'sarpras') {
                $totalInv = Schema::hasTable('sarpras_inventaris') ? DB::table('sarpras_inventaris')->count() : 0;
                $totalRuang = Schema::hasTable('sarpras_ruang') ? DB::table('sarpras_ruang')->count() : 0;
                $kpis = [
                    ['label' => 'Aset Inventaris', 'value' => number_format($totalInv), 'sub' => 'Item terdata', 'tone' => 'navy', 'href' => url('/gtk/sarpras/inventaris')],
                    ['label' => 'Ruangan', 'value' => number_format($totalRuang), 'sub' => 'Prasarana sekolah', 'tone' => 'teal', 'href' => url('/gtk/sarpras/ruang')],
                ];
            } elseif ($role === 'bk') {
                $konseling = Schema::hasTable('bk_konseling') ? DB::table('bk_konseling')->count() : 0;
                $pelanggaran = Schema::hasTable('bk_pelanggaran') ? DB::table('bk_pelanggaran')->count() : 0;
                $kpis = [
                    ['label' => 'Sesi Konseling', 'value' => number_format($konseling), 'sub' => 'Layanan BK tercatat', 'tone' => 'navy', 'href' => url('/gtk/bk/konseling')],
                    ['label' => 'Catatan Disiplin', 'value' => number_format($pelanggaran), 'sub' => 'Pembinaan siswa', 'tone' => 'rose', 'href' => url('/gtk/bk/pelanggaran')],
                ];
            } elseif ($role === 'humas') {
                $agendaAktif = Schema::hasTable('events') ? DB::table('events')->whereIn('status', ['Aktif', 'Active'])->count() : 0;
                $prestasi = Schema::hasTable('achievements') ? DB::table('achievements')->count() : 0;
                $kpis = [
                    ['label' => 'Agenda Aktif', 'value' => number_format($agendaAktif), 'sub' => 'Jadwal publikasi', 'tone' => 'navy', 'href' => url('/gtk/humas/agenda')],
                    ['label' => 'Prestasi Sekolah', 'value' => number_format($prestasi), 'sub' => 'Capaian siswa & GTK', 'tone' => 'gold', 'href' => url('/gtk/humas/prestasi')],
                ];
            } elseif ($role === 'kesiswaan') {
                $ekskul = Schema::hasTable('extracurriculars') ? DB::table('extracurriculars')->count() : 0;
                $prestasi = Schema::hasTable('achievements') ? DB::table('achievements')->count() : 0;
                $kpis = [
                    ['label' => 'Ekstrakurikuler', 'value' => number_format($ekskul), 'sub' => 'Unit kegiatan siswa', 'tone' => 'teal', 'href' => url('/gtk/kesiswaan/ekskul')],
                    ['label' => 'Prestasi Siswa', 'value' => number_format($prestasi), 'sub' => 'Rekam pencapaian', 'tone' => 'gold', 'href' => url('/gtk/kesiswaan/prestasi')],
                ];
            } elseif ($role === 'bendahara-bos') {
                $masuk = 0;
                $keluar = 0;
                if (Schema::hasTable('bos_pemasukan')) {
                    $masuk = (float) DB::table('bos_pemasukan')->sum('jumlah');
                }
                if (Schema::hasTable('bos_pengeluaran')) {
                    $keluar = (float) DB::table('bos_pengeluaran')->sum('jumlah');
                }
                $kpis = [
                    ['label' => 'Total Pemasukan', 'value' => 'Rp ' . number_format($masuk, 0, ',', '.'), 'sub' => 'Dana BOS tercatat', 'tone' => 'emerald', 'href' => url('/gtk/bendahara-bos/pemasukan')],
                    ['label' => 'Total Pengeluaran', 'value' => 'Rp ' . number_format($keluar, 0, ',', '.'), 'sub' => 'Realisasi belanja', 'tone' => 'rose', 'href' => url('/gtk/bendahara-bos/pengeluaran')],
                ];
            } elseif ($role === 'siswa' && !empty($user->id_siswa)) {
                $siswa = Schema::hasTable('siswa')
                    ? DB::table('siswa')->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')->where('siswa.id', $user->id_siswa)->select('siswa.id_kelas', 'kelas.nama as nama_kelas')->first()
                    : null;

                if ($siswa && !empty($siswa->id_kelas) && !in_array($hariIni, ['Sabtu', 'Minggu'], true) && Schema::hasTable('jadwal_pelajaran') && Schema::hasTable('guru_mapel')) {
                    $rows = DB::table('jadwal_pelajaran as jp')
                        ->join('guru_mapel as gm', 'gm.id', '=', 'jp.guru_mapel_id')
                        ->join('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                        ->leftJoin('gtk', 'gtk.id', '=', 'gm.gtk_id')
                        ->where('gm.kelas_id', $siswa->id_kelas)
                        ->when($activeTa, fn ($q) => $q->where('gm.tahun_ajaran_id', $activeTa->id))
                        ->where('jp.hari', $hariIni)
                        ->orderBy('jp.jam_mulai')
                        ->limit(6)
                        ->select('jp.jam_mulai', 'jp.jam_selesai', 'mp.nama as mapel', 'gtk.nama as guru')
                        ->get();

                    foreach ($rows as $r) {
                        $schedules[] = [
                            'time' => substr((string) $r->jam_mulai, 0, 5) . ' – ' . substr((string) $r->jam_selesai, 0, 5),
                            'title' => (string) $r->mapel,
                            'subtitle' => (string) ($r->guru ?: 'Guru Mapel'),
                            'href' => route('siswa.jadwal'),
                        ];
                    }
                }
            }

            // Live Teaching Schedule for GTK (primary role or any GTK additional role)
            if ($role !== 'admin' && $role !== 'siswa' && !empty($user->id_gtk) && !in_array($hariIni, ['Sabtu', 'Minggu'], true)
                && Schema::hasTable('jadwal_pelajaran') && Schema::hasTable('guru_mapel')) {
                $rows = DB::table('jadwal_pelajaran as jp')
                    ->join('guru_mapel as gm', 'gm.id', '=', 'jp.guru_mapel_id')
                    ->join('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                    ->join('kelas', 'kelas.id', '=', 'gm.kelas_id')
                    ->where('gm.gtk_id', $user->id_gtk)
                    ->when($activeTa, fn ($q) => $q->where('gm.tahun_ajaran_id', $activeTa->id))
                    ->where('jp.hari', $hariIni)
                    ->orderBy('jp.jam_mulai')
                    ->limit(6)
                    ->select('jp.jam_mulai', 'jp.jam_selesai', 'mp.nama as mapel', 'kelas.nama as kelas')
                    ->get();

                foreach ($rows as $r) {
                    $schedules[] = [
                        'time' => substr((string) $r->jam_mulai, 0, 5) . ' – ' . substr((string) $r->jam_selesai, 0, 5),
                        'title' => (string) $r->mapel,
                        'subtitle' => 'Kelas ' . (string) $r->kelas,
                        'href' => route('gtk.jadwal'),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Keep dashboard resilient if optional role tables vary
        }

        return [
            'hari_ini' => $hariIni,
            'tanggal_indo' => function_exists('format_tanggal_indo') ? format_tanggal_indo($today) : $today,
            'kpis' => $kpis,
            'schedules' => $schedules,
            'highlight' => $highlight,
        ];
    }

    private function needsGtkFaceEnroll(User $user): bool
    {
        if (!$user->isGtk() || empty($user->id_gtk) || !Schema::hasTable('gtk') || !Schema::hasColumn('gtk', 'face_descriptor')) {
            return false;
        }
        return empty(DB::table('gtk')->where('id', $user->id_gtk)->value('face_descriptor'));
    }

    private function collectLiveNotifications(User $user, string $activeRole = 'gtk'): array
    {
        $now = Carbon::now();
        $today = $now->format('Y-m-d');
        $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];
        $hariIni = $hariMap[$now->dayOfWeek] ?? 'Minggu';
        $items = [];

        try {
            // Admin / TU / Kepsek pending approvals
            if ($user->isAdmin() || in_array($activeRole, ['tata-usaha', 'kepala-sekolah'], true)) {
                if (Schema::hasTable('absensi')) {
                    $pendingIzin = DB::table('absensi')
                        ->where('tanggal', $today)
                        ->where('status_konfirmasi', 'Menunggu')
                        ->count();
                    if ($pendingIzin > 0) {
                        $items[] = [
                            'category' => 'Persetujuan',
                            'tone' => 'rose',
                            'title' => "{$pendingIzin} Pengajuan Izin/Sakit Menunggu",
                            'body' => 'Ketuk untuk meninjau dan mengonfirmasi pengajuan absensi hari ini.',
                            'time' => 'Hari ini',
                            'url' => url('/admin/absensi/logs'),
                        ];
                    }
                }
                if (Schema::hasTable('student_data_requests')) {
                    $pendingData = DB::table('student_data_requests')
                        ->whereIn('status', ['Pending', 'Menunggu'])
                        ->count();
                    if ($pendingData > 0) {
                        $items[] = [
                            'category' => 'Perubahan Data',
                            'tone' => 'amber',
                            'title' => "{$pendingData} Permintaan Perubahan Data Siswa",
                            'body' => 'Ada pengajuan pembaruan data siswa yang menunggu verifikasi.',
                            'time' => 'Menunggu',
                            'url' => $user->isAdmin() ? url('/admin/perubahan_data') : url('/gtk/tata-usaha/perubahan-data'),
                        ];
                    }
                }
            }

            if (!in_array($hariIni, ['Sabtu', 'Minggu'], true) && !empty($user->id_gtk) && Schema::hasTable('jadwal_pelajaran') && Schema::hasTable('guru_mapel')) {
                $activeTa = DB::table('tahun_ajaran')->where('is_active', 1)->first(['id']);
                $schedules = DB::table('jadwal_pelajaran as jp')
                    ->join('guru_mapel as gm', 'gm.id', '=', 'jp.guru_mapel_id')
                    ->join('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                    ->join('kelas', 'kelas.id', '=', 'gm.kelas_id')
                    ->where('gm.gtk_id', $user->id_gtk)
                    ->when($activeTa, fn ($q) => $q->where('gm.tahun_ajaran_id', $activeTa->id))
                    ->where('jp.hari', $hariIni)
                    ->orderBy('jp.jam_mulai')
                    ->limit(5)
                    ->select('jp.id', 'jp.jam_mulai', 'jp.jam_selesai', 'mp.nama as mapel', 'kelas.nama as kelas')
                    ->get();

                foreach ($schedules as $sc) {
                    $items[] = [
                        'category' => 'Jadwal Hari Ini',
                        'tone' => 'amber',
                        'title' => $sc->mapel . ' — ' . $sc->kelas,
                        'body' => 'Jadwal mengajar pukul ' . substr((string) $sc->jam_mulai, 0, 5) . ' – ' . substr((string) $sc->jam_selesai, 0, 5) . ' WITA.',
                        'time' => substr((string) $sc->jam_mulai, 0, 5),
                        'url' => route('gtk.jadwal'),
                    ];
                }
            }

            if (!$user->isAdmin()) {
                $att = $this->getTodayAttendanceSummary($user);
                if ($att && !$att['checked_in'] && !in_array($hariIni, ['Sabtu', 'Minggu'], true)) {
                    $items[] = [
                        'category' => 'Absensi',
                        'tone' => 'rose',
                        'title' => 'Anda Belum Absen Masuk Hari Ini',
                        'body' => 'Ketuk untuk segera melakukan absensi GPS & pengenalan wajah.',
                        'time' => 'Hari ini',
                        'url' => $user->isSiswa() ? route('siswa.absensi') : route('gtk.absensi'),
                    ];
                }
            }

            if (Schema::hasTable('posts')) {
                $posts = DB::table('posts')
                    ->where('status', 'Publish')
                    ->where('type', 'pengumuman')
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->limit(4)
                    ->get(['title', 'slug', 'published_at', 'created_at']);

                foreach ($posts as $p) {
                    $items[] = [
                        'category' => 'Pengumuman',
                        'tone' => 'blue',
                        'title' => (string) $p->title,
                        'body' => 'Pengumuman resmi sekolah — ketuk untuk membaca selengkapnya.',
                        'time' => format_tanggal_indo($p->published_at ?: $p->created_at),
                        'url' => route('public.announcements.detail', $p->slug),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Keep resilient
        }

        return $items;
    }
}
