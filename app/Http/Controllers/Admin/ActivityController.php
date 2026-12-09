<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActivityController extends Controller
{
    private const GTK_ROLES = [
        'gtk', 'guru', 'wali_kelas', 'bk', 'tata_usaha',
        'kepala_sekolah', 'perpustakaan', 'sarpras', 'kurikulum', 'kesiswaan', 'humas',
    ];

    private const ADMIN_ROLES = ['admin', 'superadmin', 'administrator', 'operator'];

    public function index(Request $request, ?string $roleFilter = null)
    {
        $activeRole = $roleFilter ?: (string) $request->input('role', '');
        $category = strtolower(trim((string) $request->input('category', '')));
        $device = strtolower(trim((string) $request->input('device', '')));
        $date = trim((string) $request->input('date', ''));
        $keyword = trim((string) $request->input('keyword', ''));

        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [15, 25, 50, 100], true)) {
            $perPage = 25;
        }

        // View mode: 'users' (default: per GTK/Siswa/Admin) vs 'all' (timeline global)
        $rawView = strtolower(trim((string) $request->input('view', 'users')));
        $viewMode = $rawView === 'all' ? 'all' : 'users';

        // Selected user drilldown (e.g. ?user_id=12 or ?user_id=0 for System)
        $rawUserId = $request->query('user_id');
        $hasSelectedUser = $rawUserId !== null && $rawUserId !== '';
        $selectedUserId = $hasSelectedUser ? (int) $rawUserId : null;
        $selectedUserProfile = null;
        $userGroups = null;
        $logs = null;

        if ($hasSelectedUser) {
            // Detail Mode: tampilkan seluruh detail aktivitas milik 1 GTK / Siswa / Admin terpilih
            $detailQuery = $this->baseFilteredQuery($activeRole, $category, $device, $date, $keyword);
            if ($selectedUserId === 0) {
                $detailQuery->whereNull('activity_logs.user_id');
            } else {
                $detailQuery->where('activity_logs.user_id', $selectedUserId);
            }

            $logs = $detailQuery->orderByDesc('activity_logs.id')->paginate($perPage)->withQueryString();
            $this->hydrateLogItems($logs->items());

            $summaryBase = $this->baseFilteredQuery($activeRole, $category, $device, $date, $keyword, false);
            if ($selectedUserId === 0) {
                $summaryBase->whereNull('activity_logs.user_id');
            } else {
                $summaryBase->where('activity_logs.user_id', $selectedUserId);
            }

            $summaryAgg = $summaryBase
                ->selectRaw('COUNT(*) as total_logs')
                ->selectRaw("SUM(CASE WHEN activity_logs.action = 'login' THEN 1 ELSE 0 END) as login_count")
                ->selectRaw('MAX(activity_logs.created_at) as last_activity_at')
                ->first();

            $uModel = $selectedUserId > 0 ? User::find($selectedUserId) : null;
            $firstLog = $logs->items()[0] ?? null;
            $selectedUserProfile = (object) [
                'user_id' => $selectedUserId,
                'name' => $uModel?->full_name ?: ($uModel?->name ?: ($firstLog->user_name ?? 'System')),
                'email' => $uModel?->email ?: ($firstLog->user_email ?? '-'),
                'role' => strtoupper((string) ($uModel?->role ?: ($firstLog->role ?? 'SYSTEM'))),
                'role_group' => $this->resolveRoleGroup((string) ($uModel?->role ?: ($firstLog->role ?? ''))),
                'avatar_url' => $uModel?->avatar_url ?? person_avatar(null, null, 'gtk'),
                'total_logs' => (int) ($summaryAgg->total_logs ?? 0),
                'login_count' => (int) ($summaryAgg->login_count ?? 0),
                'last_activity_at' => $summaryAgg->last_activity_at ?? null,
            ];
        } elseif ($viewMode === 'users') {
            // Default Master Mode: daftar per GTK / Siswa / Admin (klik nama untuk buka detail aktivitasnya)
            $groupQuery = $this->baseFilteredQuery($activeRole, $category, $device, $date, $keyword, false)
                ->selectRaw('COALESCE(activity_logs.user_id, 0) as grp_user_id')
                ->selectRaw('COUNT(*) as total_logs')
                ->selectRaw("SUM(CASE WHEN activity_logs.action = 'login' THEN 1 ELSE 0 END) as login_count")
                ->selectRaw('MAX(activity_logs.id) as latest_log_id')
                ->selectRaw('MAX(activity_logs.created_at) as last_activity_at')
                ->groupBy(DB::raw('COALESCE(activity_logs.user_id, 0)'))
                ->orderByDesc('last_activity_at');

            $userGroups = $groupQuery->paginate($perPage)->withQueryString();

            $grpUserIds = collect($userGroups->items())->pluck('grp_user_id')->filter(fn ($id) => (int) $id > 0)->unique()->all();
            $latestLogIds = collect($userGroups->items())->pluck('latest_log_id')->filter()->unique()->all();

            $userModels = !empty($grpUserIds) ? User::whereIn('id', $grpUserIds)->get()->keyBy('id') : collect();
            $latestLogs = !empty($latestLogIds) ? DB::table('activity_logs')->whereIn('id', $latestLogIds)->get()->keyBy('id') : collect();

            foreach ($userGroups->items() as $grp) {
                $uid = (int) $grp->grp_user_id;
                $uModel = $uid > 0 ? $userModels->get($uid) : null;
                $latest = $latestLogs->get($grp->latest_log_id);
                $parsed = ActivityLogService::parseDescription($latest->description ?? '');
                $meta = $parsed['meta'] ?? [];
                $rawRole = (string) ($meta['active_role'] ?? $latest->role ?? $uModel?->role ?? 'System');

                $grp->name = $uModel?->full_name ?: ($uModel?->name ?: 'System');
                $grp->email = $uModel?->email ?: '-';
                $grp->role_display = strtoupper($rawRole ?: '-');
                $grp->role_group = $this->resolveRoleGroup((string) ($uModel?->role ?? $latest->role ?? ''));
                $grp->avatar_url = $uModel?->avatar_url ?? person_avatar(null, null, 'gtk');
                $grp->last_action_badge = $this->resolveActionBadge((string) ($latest->action ?? ''), $meta);
                $grp->last_description = $parsed['text'] ?: ($latest->description ?? '-');
                $grp->last_device = $meta['device'] ?? null;
                $grp->last_ip = $latest->ip_address ?? '-';
            }
        } else {
            // Mode Timeline Global (opsional bila admin memilih "Semua Log")
            $allQuery = $this->baseFilteredQuery($activeRole, $category, $device, $date, $keyword);
            $logs = $allQuery->orderByDesc('activity_logs.id')->paginate($perPage)->withQueryString();
            $this->hydrateLogItems($logs->items());
        }

        // Today summary stats
        $today = now()->toDateString();
        $stats = [
            'today_total' => 0,
            'today_gtk' => 0,
            'today_siswa' => 0,
            'today_login' => 0,
        ];
        if (Schema::hasTable('activity_logs')) {
            $todayBase = DB::table('activity_logs')->whereDate('created_at', $today);
            $stats['today_total'] = (clone $todayBase)->count();
            $stats['today_gtk'] = (clone $todayBase)->whereIn(DB::raw('LOWER(COALESCE(role, ""))'), self::GTK_ROLES)->count();
            $stats['today_siswa'] = (clone $todayBase)->whereRaw('LOWER(COALESCE(role, "")) = ?', ['siswa'])->count();
            $stats['today_login'] = (clone $todayBase)->where('action', 'login')->count();
        }

        return view('pages.admin.system.activity', [
            'title' => $roleFilter === 'GTK' ? 'Aktivitas GTK' : 'Riwayat Aktivitas Sistem',
            'viewMode' => $viewMode,
            'hasSelectedUser' => $hasSelectedUser,
            'selectedUserId' => $selectedUserId,
            'selectedUserProfile' => $selectedUserProfile,
            'userGroups' => $userGroups,
            'logs' => $logs,
            'stats' => $stats,
            'roleFilter' => $roleFilter,
            'selectedRole' => $activeRole,
            'selectedCategory' => $category,
            'selectedDevice' => $device,
            'selectedDate' => $date,
            'perPage' => $perPage,
            'keyword' => $keyword,
        ]);
    }

    public function gtk(Request $request)
    {
        return $this->index($request, 'GTK');
    }

    public function clearLogs(Request $request)
    {
        $days = (int) $request->input('days', 30);
        if ($days <= 0) {
            DB::table('activity_logs')->delete();
            return redirect()->back()->with('success', 'Seluruh riwayat aktivitas berhasil dibersihkan.');
        }

        $deleted = DB::table('activity_logs')->where('created_at', '<', now()->subDays($days))->delete();
        return redirect()->back()->with('success', "{$deleted} log aktivitas lebih lama dari {$days} hari berhasil dihapus.");
    }

    private function baseFilteredQuery(
        string $activeRole,
        string $category,
        string $device,
        string $date,
        string $keyword,
        bool $selectFull = true
    ) {
        $query = DB::table('activity_logs')
            ->leftJoin('users', 'users.id', '=', 'activity_logs.user_id');

        if ($selectFull) {
            $query->select(
                'activity_logs.*',
                'users.name as user_name',
                'users.email as user_email',
                'users.role as user_role',
                'users.id_gtk as user_id_gtk',
                'users.id_siswa as user_id_siswa'
            );
        }

        if ($activeRole !== '') {
            $roleKey = strtolower(trim($activeRole));
            if ($roleKey === 'gtk') {
                $query->whereIn(DB::raw('LOWER(COALESCE(activity_logs.role, users.role, ""))'), self::GTK_ROLES);
            } elseif ($roleKey === 'admin') {
                $query->whereIn(DB::raw('LOWER(COALESCE(activity_logs.role, users.role, ""))'), self::ADMIN_ROLES);
            } else {
                $query->whereRaw('LOWER(COALESCE(activity_logs.role, users.role, "")) = ?', [$roleKey]);
            }
        }

        if ($category !== '') {
            match ($category) {
                'auth' => $query->whereIn('activity_logs.action', ['login', 'logout']),
                'absensi' => $query->where('activity_logs.action', 'like', '%absensi%'),
                'profil' => $query->where(function ($q) {
                    $q->where('activity_logs.action', 'like', '%profil%')
                        ->orWhere('activity_logs.action', 'like', '%foto%')
                        ->orWhere('activity_logs.action', 'like', '%password%')
                        ->orWhere('activity_logs.action', 'like', '%wajah%')
                        ->orWhere('activity_logs.action', 'like', '%akun%');
                }),
                'pembelajaran' => $query->where(function ($q) {
                    $q->where('activity_logs.action', 'like', '%materi%')
                        ->orWhere('activity_logs.action', 'like', '%jurnal%')
                        ->orWhere('activity_logs.action', 'like', '%jadwal%')
                        ->orWhere('activity_logs.action', 'like', '%nilai%')
                        ->orWhere('activity_logs.action', 'like', '%erapor%')
                        ->orWhere('activity_logs.action', 'like', '%tp%')
                        ->orWhere('activity_logs.action', 'like', '%remedial%')
                        ->orWhere('activity_logs.action', 'like', '%skema%')
                        ->orWhere('activity_logs.action', 'like', '%bimbingan%');
                }),
                'sinkron' => $query->where(function ($q) {
                    $q->where('activity_logs.action', 'like', '%bdc%')
                        ->orWhere('activity_logs.action', 'like', '%dapodik%')
                        ->orWhere('activity_logs.action', 'like', '%guru_wali%')
                        ->orWhere('activity_logs.action', 'like', '%rombel%');
                }),
                'sistem' => $query->where(function ($q) {
                    $q->where('activity_logs.action', 'like', '%apk%')
                        ->orWhere('activity_logs.action', 'like', '%video_panduan%')
                        ->orWhere('activity_logs.action', 'like', '%utility%')
                        ->orWhere('activity_logs.action', 'like', '%pengaturan%')
                        ->orWhere('activity_logs.action', 'like', '%cache%')
                        ->orWhere('activity_logs.action', 'like', '%maintenance%')
                        ->orWhere('activity_logs.action', 'like', '%kelulusan%');
                }),
                'chat' => $query->where('activity_logs.action', 'like', '%chat%'),
                'halaman' => $query->where(function ($q) {
                    $q->where('activity_logs.action', 'like', 'buka_%')
                        ->orWhere('activity_logs.action', 'like', 'lihat_%')
                        ->orWhere('activity_logs.action', 'like', 'kunjungan_%')
                        ->orWhere('activity_logs.action', 'like', 'akses_%')
                        ->orWhere('activity_logs.action', 'like', 'baca_%');
                }),
                default => null,
            };
        }

        if ($device === 'apk') {
            $query->where('activity_logs.description', 'like', '%APK Android%');
        } elseif ($device === 'web') {
            $query->where(function ($q) {
                $q->where('activity_logs.description', 'like', '%Web Desktop%')
                    ->orWhere('activity_logs.description', 'like', '%Browser Mobile%');
            });
        }

        if ($date !== '') {
            $query->whereDate('activity_logs.created_at', $date);
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('activity_logs.action', 'like', "%{$keyword}%")
                    ->orWhere('activity_logs.description', 'like', "%{$keyword}%")
                    ->orWhere('users.name', 'like', "%{$keyword}%")
                    ->orWhere('users.email', 'like', "%{$keyword}%")
                    ->orWhere('activity_logs.ip_address', 'like', "%{$keyword}%");
            });
        }

        return $query;
    }

    private function hydrateLogItems(array $items): void
    {
        $userIds = collect($items)->pluck('user_id')->filter()->unique()->all();
        $userModels = !empty($userIds) ? User::whereIn('id', $userIds)->get()->keyBy('id') : collect();

        foreach ($items as $item) {
            $parsed = ActivityLogService::parseDescription($item->description ?? '');
            $item->clean_description = $parsed['text'];
            $item->meta = $parsed['meta'];
            $uModel = $item->user_id ? $userModels->get($item->user_id) : null;
            $item->avatar_url = $uModel?->avatar_url ?? person_avatar(null, null, 'gtk');
            $item->action_badge = $this->resolveActionBadge((string) $item->action, $item->meta);
        }
    }

    private function resolveRoleGroup(string $role): string
    {
        $r = strtolower(trim($role));
        if (in_array($r, self::ADMIN_ROLES, true)) {
            return 'Admin';
        }
        if ($r === 'siswa') {
            return 'Siswa';
        }
        if (in_array($r, self::GTK_ROLES, true)) {
            return 'GTK';
        }
        return 'Sistem';
    }

    /**
     * Map action key into label and Tailwind theme tone for clean badges.
     *
     * @return array{label: string, tone: string}
     */
    private function resolveActionBadge(string $action, array $meta = []): array
    {
        $a = strtolower($action);
        if ($a === 'login') {
            return ['label' => 'Masuk Sistem', 'tone' => 'success'];
        }
        if ($a === 'logout') {
            return ['label' => 'Keluar Sistem', 'tone' => 'gray'];
        }
        if (str_contains($a, 'absensi')) {
            return ['label' => 'Absensi', 'tone' => 'brand'];
        }
        if (str_contains($a, 'password')) {
            return ['label' => 'Kata Sandi', 'tone' => 'warning'];
        }
        if (str_contains($a, 'foto') || str_contains($a, 'profil') || str_contains($a, 'wajah') || str_contains($a, 'akun')) {
            return ['label' => 'Profil & Foto', 'tone' => 'blue'];
        }
        if (str_contains($a, 'bdc') || str_contains($a, 'dapodik') || str_contains($a, 'rombel')) {
            return ['label' => 'Sinkron BDC/Dapodik', 'tone' => 'brand'];
        }
        if (str_contains($a, 'guru_wali') || str_contains($a, 'bimbingan')) {
            return ['label' => 'Guru Wali', 'tone' => 'blue'];
        }
        if (str_contains($a, 'erapor') || str_contains($a, 'remedial') || str_contains($a, 'skema') || str_contains($a, 'tp_')) {
            return ['label' => 'e-Rapor & Nilai', 'tone' => 'brand'];
        }
        if (str_contains($a, 'apk') || str_contains($a, 'video_panduan')) {
            return ['label' => 'APK & Panduan', 'tone' => 'warning'];
        }
        if (str_contains($a, 'kelulusan')) {
            return ['label' => 'Kelulusan', 'tone' => 'success'];
        }
        if (str_contains($a, 'materi') || str_contains($a, 'jurnal') || str_contains($a, 'nilai') || str_contains($a, 'jadwal')) {
            return ['label' => 'Akademik', 'tone' => 'brand'];
        }
        if (str_contains($a, 'chat')) {
            return ['label' => 'Chat', 'tone' => 'success'];
        }
        if (($meta['method'] ?? 'GET') !== 'GET' || str_starts_with($a, 'aksi_')) {
            return ['label' => 'Ubah Data', 'tone' => 'warning'];
        }
        return ['label' => 'Kunjungan', 'tone' => 'gray'];
    }
}
