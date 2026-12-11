<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\MobileMenuRegistry;
use App\Support\SchemaCache as Schema;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly MobileMenuRegistry $menuRegistry,
        private readonly AuthController $authController
    ) {
    }

    public function bootstrap(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $activeRole = $this->authController->resolveActiveRole($request, $user);
        $year = TahunAjaran::current();
        $school = Cache::remember('api_v2_school_identity', 300, function () {
            return Schema::hasTable('school_identity') ? DB::table('school_identity')->first() : null;
        });

        try {
            app(\App\Services\PortalNotificationService::class)->forUser($user, $activeRole);
        } catch (\Throwable) {
        }

        $unreadNotifications = Schema::hasTable('user_notifications')
            ? DB::table('user_notifications')->where('user_id', $user->id)->where('is_read', false)->count()
            : 0;

        $logoUrl = function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png');
        if ($logoUrl !== '' && !str_starts_with($logoUrl, 'http')) {
            $logoUrl = url($logoUrl);
        }

        return $this->ok([
            'school' => [
                'name' => trim((string) ($school->nama_sekolah ?? 'SMA Negeri Benlutu')) ?: 'SMA Negeri Benlutu',
                'motto' => trim((string) ($school->motto ?? $school->tagline ?? 'Ilmu Untuk Masa Depanku')) ?: 'Ilmu Untuk Masa Depanku',
                'npsn' => $school->npsn ?? null,
                'logo_url' => $logoUrl,
            ],
            'user' => $this->authController->formatUserPayload($user, $activeRole),
            'active_role' => $activeRole,
            'role_label' => $this->menuRegistry->roleLabel($activeRole),
            'available_roles' => $this->authController->formatAvailableRoles($user->getAvailableRoles()),
            'active_year' => $year ? [
                'id' => (int) $year->id,
                'year' => $year->year,
                'semester' => $year->semester,
            ] : null,
            'unread_notifications' => $unreadNotifications,
            'chat_enabled' => function_exists('is_chat_enabled') ? is_chat_enabled() : true,
            'quick_menus' => $this->normalizeMenuItems($this->menuRegistry->homeGrid($user, $activeRole)),
            'menu_sections' => $this->normalizeMenuSections($this->menuRegistry->fullMenuSections($user, $activeRole)),
            'services' => $this->buildSchoolServicesPayload(),
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $activeRole = $this->authController->resolveActiveRole($request, $user);
        $year = TahunAjaran::current();
        $today = now()->toDateString();

        $metrics = [];
        $todaySchedules = [];

        if ($activeRole === 'admin' || $activeRole === 'kepala-sekolah') {
            $metrics = [
                'siswa_aktif' => Schema::hasTable('siswa')
                    ? DB::table('siswa')->where('status', 'Aktif')->when($year, fn ($q) => $q->where('school_year_id', $year->id))->count()
                    : 0,
                'gtk_total' => Schema::hasTable('gtk') ? DB::table('gtk')->count() : 0,
                'kelas_total' => Schema::hasTable('kelas')
                    ? DB::table('kelas')->when($year, fn ($q) => $q->where('tahun_ajaran_id', $year->id))->count()
                    : 0,
                'absensi_gtk_hari_ini' => Schema::hasTable('absensi')
                    ? DB::table('absensi')->where('tanggal', $today)->whereNotNull('id_gtk')->distinct('id_gtk')->count('id_gtk')
                    : 0,
                'absensi_siswa_hari_ini' => Schema::hasTable('absensi')
                    ? DB::table('absensi')->where('tanggal', $today)->whereNotNull('id_siswa')->distinct('id_siswa')->count('id_siswa')
                    : 0,
            ];
        } elseif ($activeRole === 'siswa') {
            $siswaId = $user->getSiswaId();
            $siswa = $siswaId ? DB::table('siswa')->where('id', $siswaId)->first() : null;
            $metrics = [
                'hadir_bulan_ini' => $siswaId && Schema::hasTable('absensi')
                    ? DB::table('absensi')->where('id_siswa', $siswaId)->whereMonth('tanggal', now()->month)->count()
                    : 0,
                'guru_wali_id' => $siswa?->guru_wali_id ? (int) $siswa->guru_wali_id : 0,
            ];
            if ($siswa && $siswa->id_kelas && Schema::hasTable('jadwal_pelajaran')) {
                $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];
                $hariIni = $hariMap[now()->dayOfWeek] ?? 'Senin';
                $todaySchedules = DB::table('jadwal_pelajaran as jp')
                    ->join('guru_mapel as gm', 'gm.id', '=', 'jp.guru_mapel_id')
                    ->join('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                    ->leftJoin('gtk', 'gtk.id', '=', 'gm.gtk_id')
                    ->where('gm.kelas_id', $siswa->id_kelas)
                    ->where('jp.hari', $hariIni)
                    ->when($year && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $year->id))
                    ->orderBy('jp.jam_mulai')
                    ->get(['jp.id', 'jp.jam_mulai', 'jp.jam_selesai', 'mp.nama as mapel', 'gtk.nama as guru'])
                    ->toArray();
            }
        } else {
            $gtkId = $user->getGtkId();
            $metrics = [
                'siswa_bimbingan' => $gtkId && Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'guru_wali_id')
                    ? DB::table('siswa')->where('guru_wali_id', $gtkId)->where('status', 'Aktif')->when($year, fn ($q) => $q->where('school_year_id', $year->id))->count()
                    : 0,
                'absen_hari_ini' => $gtkId && Schema::hasTable('absensi')
                    ? DB::table('absensi')->where('id_gtk', $gtkId)->where('tanggal', $today)->count()
                    : 0,
            ];
            if ($gtkId && Schema::hasTable('jadwal_pelajaran')) {
                $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];
                $hariIni = $hariMap[now()->dayOfWeek] ?? 'Senin';
                $todaySchedules = DB::table('jadwal_pelajaran as jp')
                    ->join('guru_mapel as gm', 'gm.id', '=', 'jp.guru_mapel_id')
                    ->join('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                    ->join('kelas', 'kelas.id', '=', 'gm.kelas_id')
                    ->where('gm.gtk_id', $gtkId)
                    ->where('jp.hari', $hariIni)
                    ->when($year && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $year->id))
                    ->orderBy('jp.jam_mulai')
                    ->get(['jp.id', 'jp.jam_mulai', 'jp.jam_selesai', 'mp.nama as mapel', 'kelas.nama as kelas'])
                    ->toArray();
            }
        }

        $unreadNotifications = Schema::hasTable('user_notifications')
            ? DB::table('user_notifications')->where('user_id', $user->id)->where('is_read', false)->count()
            : 0;
        $chatEnabled = function_exists('is_chat_enabled') ? is_chat_enabled() : true;
        $unreadChatCount = 0;
        if ($chatEnabled) {
            try {
                $unreadChatCount = (int) (app(\App\Services\ChatService::class)->unreadNotificationsFor($user, 1)['total_unread'] ?? 0);
            } catch (\Throwable) {
            }
        }

        $videoAudience = $user->isSiswa()
            ? 'siswa'
            : (in_array($activeRole, ['admin', 'superadmin', 'operator'], true)
                ? 'admin'
                : (in_array($activeRole, ['kepala-sekolah', 'kurikulum'], true)
                    ? 'pimpinan'
                    : ($activeRole === 'gtk' ? 'gtk' : 'tugas-tambahan')));
        $videoGuideData = \App\Support\VideoGuideHelper::resolveForAudience($videoAudience);
        $localGuideFile = public_path('uploads/panduan-video/Panduan-Sosialisasi-Lengkap-SMAN-Benlutu.html');
        $videoGuidePageUrl = is_file($localGuideFile)
            ? url('uploads/panduan-video/Panduan-Sosialisasi-Lengkap-SMAN-Benlutu.html') . '?level=' . urlencode($videoAudience)
            : null;
        $videoGuides = array_map(static fn (array $v): array => [
            'key' => (string) ($v['key'] ?? ''),
            'badge' => (string) ($v['badge'] ?? ''),
            'title' => (string) ($v['title'] ?? ''),
            'desc' => (string) ($v['desc'] ?? ''),
            'yt_id' => (string) ($v['ytId'] ?? ''),
            'watch_url' => (string) ($v['watchUrl'] ?? ''),
            'thumb_url' => (string) ($v['thumbUrl'] ?? ''),
            'embed_url' => (string) ($v['embedUrl'] ?? ''),
        ], $videoGuideData['videos'] ?? []);

        return $this->ok([
            'active_role' => $activeRole,
            'role_label' => $this->menuRegistry->roleLabel($activeRole),
            'user' => $this->authController->formatUserPayload($user, $activeRole),
            'available_roles' => $this->authController->formatAvailableRoles($user->getAvailableRoles()),
            'active_year' => $year ? [
                'id' => (int) $year->id,
                'year' => $year->year,
                'semester' => $year->semester,
                'status' => $year->status,
            ] : null,
            'unread_notifications' => $unreadNotifications,
            'chat_enabled' => $chatEnabled,
            'unread_chat_count' => $unreadChatCount,
            'today_attendance' => ($user->isAdmin() && !$user->getGtkId()) ? null : $this->buildTodayAttendanceSummary($user),
            'metrics' => $metrics,
            'role_kpis' => $this->buildRoleKpis($user, $activeRole, $year),
            'today_schedules' => $todaySchedules,
            'quick_menus' => $this->normalizeMenuItems($this->menuRegistry->homeGrid($user, $activeRole)),
            'menu_sections' => $this->normalizeMenuSections($this->menuRegistry->fullMenuSections($user, $activeRole)),
            'siswa_senior_flags' => $user->isSiswa() ? $this->menuRegistry->siswaSeniorFlags($user) : null,
            'video_guides_enabled' => (bool) ($videoGuideData['enabled'] ?? false),
            'video_guide_page_url' => $videoGuidePageUrl,
            'video_guides' => $videoGuides,
        ]);
    }

    public function jadwal(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $year = TahunAjaran::current();
        $daysOrder = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $rows = collect();

        if (Schema::hasTable('jadwal_pelajaran') && Schema::hasTable('guru_mapel')) {
            if ($user->isSiswa()) {
                $siswaId = $user->getSiswaId();
                $kelasId = $siswaId ? DB::table('siswa')->where('id', $siswaId)->value('id_kelas') : null;
                if ($kelasId) {
                    $rows = DB::table('jadwal_pelajaran as jp')
                        ->join('guru_mapel as gm', 'gm.id', '=', 'jp.guru_mapel_id')
                        ->join('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                        ->leftJoin('gtk', 'gtk.id', '=', 'gm.gtk_id')
                        ->where('gm.kelas_id', $kelasId)
                        ->when($year && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $year->id))
                        ->orderBy('jp.jam_mulai')
                        ->get(['jp.id', 'jp.hari', 'jp.jam_mulai', 'jp.jam_selesai', 'mp.nama as mapel', 'gtk.nama as guru']);
                }
            } elseif ($gtkId = $user->getGtkId()) {
                $rows = DB::table('jadwal_pelajaran as jp')
                    ->join('guru_mapel as gm', 'gm.id', '=', 'jp.guru_mapel_id')
                    ->join('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                    ->join('kelas', 'kelas.id', '=', 'gm.kelas_id')
                    ->where('gm.gtk_id', $gtkId)
                    ->when($year && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $year->id))
                    ->orderBy('jp.jam_mulai')
                    ->get(['jp.id', 'jp.hari', 'jp.jam_mulai', 'jp.jam_selesai', 'mp.nama as mapel', 'kelas.nama as kelas']);
            }
        }

        $grouped = [];
        foreach ($daysOrder as $day) {
            $dayRows = $rows->filter(fn ($r) => strcasecmp((string) $r->hari, $day) === 0)->values();
            if ($dayRows->isNotEmpty()) {
                $grouped[] = [
                    'hari' => $day,
                    'items' => $dayRows->map(fn ($r) => [
                        'id' => (int) $r->id,
                        'jam_mulai' => (string) $r->jam_mulai,
                        'jam_selesai' => (string) $r->jam_selesai,
                        'mapel' => (string) $r->mapel,
                        'kelas' => $r->kelas ?? null,
                        'guru' => $r->guru ?? null,
                    ])->all(),
                ];
            }
        }

        return $this->ok([
            'days' => $grouped,
            'total_slots' => $rows->count(),
        ]);
    }

    public function informasi(): JsonResponse
    {
        $payload = Cache::remember('api_v2_informasi_feed_v3', 120, function () {
            $berita = [];
            $pengumuman = [];
            $agendas = [];

            if (Schema::hasTable('posts')) {
                $resolveImage = static function ($post): ?string {
                    $raw = trim((string) ($post->thumbnail ?? $post->image ?? $post->featured_image ?? ''));
                    if ($raw === '' && !empty($post->content)) {
                        if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', (string) $post->content, $m)) {
                            $raw = trim((string) $m[1]);
                        }
                    }
                    if ($raw === '') {
                        return null;
                    }
                    if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
                        return $raw;
                    }
                    $clean = ltrim($raw, '/');
                    if (str_starts_with($clean, 'uploads/')) {
                        return url($clean);
                    }
                    foreach (['uploads/posts/' . $clean, 'uploads/images/' . $clean, 'uploads/content/' . $clean, $clean] as $cand) {
                        if (is_file(public_path($cand))) {
                            return url($cand);
                        }
                    }
                    return url('uploads/posts/' . $clean);
                };

                $berita = DB::table('posts')
                    ->where('status', 'Publish')
                    ->whereIn('type', ['berita', 'artikel'])
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->limit(15)
                    ->get()
                    ->map(function ($p) use ($resolveImage) {
                        $isArtikel = strtolower((string) ($p->type ?? '')) === 'artikel';
                        $url = $isArtikel ? route('public.articles.detail', $p->slug) : route('public.news.detail', $p->slug);
                        $excerpt = Str::limit(trim(strip_tags((string) ($p->excerpt ?? $p->content ?? ''))), 140);
                        return [
                            'id' => (int) $p->id,
                            'title' => (string) $p->title,
                            'type' => (string) ($p->type ?? 'berita'),
                            'excerpt' => $excerpt,
                            'date_label' => function_exists('format_tanggal_indo') ? format_tanggal_indo($p->published_at ?: $p->created_at) : substr((string) ($p->published_at ?: $p->created_at), 0, 10),
                            'location' => '',
                            'image_url' => $resolveImage($p),
                            'url' => $url,
                        ];
                    })->values()->all();

                $pengumuman = DB::table('posts')
                    ->where('status', 'Publish')
                    ->where('type', 'pengumuman')
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->limit(15)
                    ->get()
                    ->map(fn ($p) => [
                        'id' => (int) $p->id,
                        'title' => (string) $p->title,
                        'type' => 'pengumuman',
                        'excerpt' => Str::limit(trim(strip_tags((string) ($p->excerpt ?? $p->content ?? ''))), 140),
                        'date_label' => function_exists('format_tanggal_indo') ? format_tanggal_indo($p->published_at ?: $p->created_at) : substr((string) ($p->published_at ?: $p->created_at), 0, 10),
                        'location' => '',
                        'image_url' => $resolveImage($p),
                        'url' => route('public.announcements.detail', $p->slug),
                    ])->values()->all();
            }

            if (Schema::hasTable('events')) {
                $agendas = DB::table('events')
                    ->whereIn('status', ['Aktif', 'Active'])
                    ->orderByDesc('start_date')
                    ->limit(12)
                    ->get()
                    ->map(fn ($e) => [
                        'id' => (int) $e->id,
                        'title' => (string) ($e->title ?? $e->name ?? $e->nama ?? 'Agenda Sekolah'),
                        'type' => 'agenda',
                        'excerpt' => '',
                        'location' => (string) ($e->location ?? $e->lokasi ?? 'SMA Negeri Benlutu'),
                        'date_label' => function_exists('format_tanggal_indo') && !empty($e->start_date) ? format_tanggal_indo($e->start_date) : (string) ($e->start_date ?? '-'),
                        'image_url' => null,
                        'url' => url('/agenda'),
                    ])->values()->all();
            }

            return [
                'berita' => $berita,
                'pengumuman' => $pengumuman,
                'agendas' => $agendas,
            ];
        });

        return $this->ok($payload);
    }

    public function notifications(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $activeRole = $this->authController->resolveActiveRole($request, $user);

        // Generate & sync live GTK / Siswa / Admin notifications (absensi masuk/pulang, jadwal mengajar/pelajaran, jurnal, materi, BK, Guru Wali, izin pending)
        $liveItems = [];
        try {
            $liveItems = app(\App\Services\PortalNotificationService::class)->forUser($user, $activeRole);
        } catch (\Throwable) {
        }

        // Auto-clear stale "belum absen masuk/pulang" notifications if the user has already recorded attendance today
        $today = now()->toDateString();
        if (Schema::hasTable('user_notifications') && Schema::hasTable('absensi')) {
            try {
                $todayAtt = $this->buildTodayAttendanceSummary($user);
                if ($todayAtt && ($todayAtt['checked_in'] ?? false)) {
                    DB::table('user_notifications')
                        ->where('user_id', $user->id)
                        ->where('is_read', false)
                        ->where('notif_key', 'like', "%absen_masuk_{$today}%")
                        ->update(['is_read' => true, 'updated_at' => now()]);
                }
                if ($todayAtt && ($todayAtt['checked_out'] ?? false)) {
                    DB::table('user_notifications')
                        ->where('user_id', $user->id)
                        ->where('is_read', false)
                        ->where('notif_key', 'like', "%absen_pulang_{$today}%")
                        ->update(['is_read' => true, 'updated_at' => now()]);
                }
            } catch (\Throwable) {
            }
        }

        $rows = Schema::hasTable('user_notifications')
            ? DB::table('user_notifications')
                ->where('user_id', $user->id)
                ->orderBy('is_read')
                ->orderByDesc('id')
                ->limit(40)
                ->get()
            : collect();

        $items = $rows->map(fn ($r) => [
            'id' => (int) $r->id,
            'notif_key' => $r->notif_key ?? ('db_' . $r->id),
            'title' => (string) ($r->title ?? 'Notifikasi'),
            'body' => (string) ($r->message ?? $r->body ?? ''),
            'url' => $r->url ?? null,
            'is_read' => (bool) ($r->is_read ?? false),
        ])->values()->all();

        // Fallback if user_notifications table is not available in DB
        if (empty($items) && !empty($liveItems)) {
            foreach ($liveItems as $idx => $li) {
                $items[] = [
                    'id' => 910000 + $idx,
                    'notif_key' => (string) ($li['notif_key'] ?? ('live_' . $idx)),
                    'title' => (string) ($li['title'] ?? 'Notifikasi'),
                    'body' => (string) ($li['desc'] ?? $li['body'] ?? ''),
                    'url' => $li['url'] ?? null,
                    'is_read' => (bool) ($li['is_read'] ?? false),
                ];
            }
        }

        $unread = collect($items)->where('is_read', false)->count();

        return $this->ok([
            'unread_count' => $unread,
            'items' => $items,
        ]);
    }

    public function markNotificationRead(Request $request): JsonResponse
    {
        $user = $request->user();
        if (Schema::hasTable('user_notifications')) {
            $id = $request->input('id');
            $markAll = $request->boolean('mark_all', false);
            $query = DB::table('user_notifications')->where('user_id', $user->id);
            if (!$markAll && $id !== null && $id !== '') {
                $query->where(function ($inner) use ($id) {
                    if (is_numeric($id)) {
                        $inner->where('id', (int) $id)->orWhere('notif_key', (string) $id);
                    } else {
                        $inner->where('notif_key', (string) $id);
                    }
                });
            }
            $query->update(['is_read' => true, 'updated_at' => now()]);
        }

        return $this->ok(null, 'Notifikasi ditandai sudah dibaca.');
    }

    public function schoolServices(): JsonResponse
    {
        return $this->ok($this->buildSchoolServicesPayload());
    }

    private function buildTodayAttendanceSummary(User $user): ?array
    {
        if (!Schema::hasTable('absensi')) {
            return null;
        }
        $today = Carbon::now()->toDateString();
        $siswaId = $user->isSiswa() ? $user->getSiswaId() : null;
        $gtkId = !$user->isSiswa() ? $user->getGtkId() : null;
        if (!$siswaId && !$gtkId) {
            return null;
        }

        $query = DB::table('absensi')
            ->where('tanggal', $today)
            ->where(function ($q) use ($siswaId, $gtkId, $user) {
                if ($siswaId) {
                    $q->where('id_siswa', $siswaId)->orWhere('user_id', $user->id);
                } else {
                    $q->where('id_gtk', $gtkId)->orWhere('user_id', $user->id);
                }
            });

        $rows = $query->orderBy('id')->get();
        if ($rows->isEmpty()) {
            return [
                'checked_in' => false,
                'checked_out' => false,
                'status' => now()->isWeekend() ? 'Hari Libur Akhir Pekan' : 'Belum Absen Hari Ini',
                'time' => null,
                'checkout_time' => null,
                'is_weekend' => now()->isWeekend(),
            ];
        }

        $checkinRow = $rows->first(function ($r) {
            $jenis = strtolower((string) ($r->jenis ?? ''));
            return !str_contains($jenis, 'pulang') && !str_contains($jenis, 'keluar');
        }) ?: $rows->first();

        $checkoutRow = $rows->first(function ($r) {
            $jenis = strtolower((string) ($r->jenis ?? ''));
            return str_contains($jenis, 'pulang') || str_contains($jenis, 'keluar');
        });

        return [
            'checked_in' => true,
            'checked_out' => $checkoutRow !== null,
            'status' => (string) ($checkinRow->status ?? 'Hadir'),
            'time' => substr((string) ($checkinRow->jam ?? ''), 0, 5),
            'checkout_time' => $checkoutRow ? substr((string) ($checkoutRow->jam ?? ''), 0, 5) : null,
            'is_weekend' => now()->isWeekend(),
        ];
    }

    private function buildRoleKpis(User $user, string $role, ?object $year): array
    {
        $today = now()->toDateString();
        try {
            if ($role === 'wali-kelas') {
                return $this->buildWaliKelasKpis($user, $today);
            }
            if ($role === 'siswa') {
                return $this->buildSiswaKpis($user);
            }
            if ($role === 'gtk') {
                return $this->buildGtkDefaultKpis($user, $year);
            }

            // Shared school-wide KPIs cached 45s so hundreds of concurrent logins hit DB only once
            $cacheKey = "api_v2_role_kpis:{$role}:{$today}:" . ($year->id ?? 0);
            return Cache::remember($cacheKey, 45, function () use ($user, $role, $year, $today): array {
                return match ($role) {
                    'admin' => [
                        ['label' => 'GTK Terdaftar', 'value' => number_format(Schema::hasTable('gtk') ? DB::table('gtk')->count() : 0), 'sub' => 'Pendidik & Tendik', 'tone' => 'indigo', 'href' => url('/admin/master/gtk')],
                        ['label' => 'Siswa Aktif', 'value' => number_format(Schema::hasTable('siswa') ? DB::table('siswa')->where('status', 'Aktif')->when($year && Schema::hasColumn('siswa', 'school_year_id'), fn ($q) => $q->where('school_year_id', $year->id))->count() : 0), 'sub' => 'Peserta Didik', 'tone' => 'blue', 'href' => url('/admin/master/siswa')],
                        ['label' => 'Absensi Hari Ini', 'value' => number_format(Schema::hasTable('absensi') ? DB::table('absensi')->where('tanggal', $today)->count() : 0), 'sub' => 'Log tercatat', 'tone' => 'emerald', 'href' => url('/admin/absensi/logs')],
                        ['label' => 'Perubahan Data', 'value' => number_format(Schema::hasTable('student_data_requests') ? DB::table('student_data_requests')->whereIn('status', ['Pending', 'Menunggu'])->count() : 0), 'sub' => 'Menunggu tinjauan', 'tone' => 'amber', 'href' => url('/admin/perubahan_data')],
                    ],
                    'kepala-sekolah' => [
                        ['label' => 'GTK Hadir', 'value' => number_format(Schema::hasTable('absensi') ? DB::table('absensi')->where('tanggal', $today)->whereNotNull('id_gtk')->count() : 0), 'sub' => 'Hari ini', 'tone' => 'emerald', 'href' => url('/gtk/kepala-sekolah/monitoring-absensi')],
                        ['label' => 'Siswa Hadir', 'value' => number_format(Schema::hasTable('absensi') ? DB::table('absensi')->where('tanggal', $today)->whereNotNull('id_siswa')->count() : 0), 'sub' => 'Hari ini', 'tone' => 'blue', 'href' => url('/gtk/kepala-sekolah/monitoring-absensi')],
                        ['label' => 'Jurnal KBM', 'value' => number_format(Schema::hasTable('jurnal_mengajar') ? DB::table('jurnal_mengajar')->whereDate('tanggal', $today)->count() : 0), 'sub' => 'Terisi hari ini', 'tone' => 'indigo', 'href' => url('/gtk/kepala-sekolah/monitoring-jurnal')],
                        ['label' => 'Validasi Dok.', 'value' => number_format(Schema::hasTable('perangkat_pembelajaran') ? DB::table('perangkat_pembelajaran')->whereIn('status', ['Menunggu', 'Pending', 'Diajukan'])->count() : 0), 'sub' => 'Menunggu', 'tone' => 'amber', 'href' => url('/gtk/kepala-sekolah/validasi-dokumen')],
                    ],
                    'kurikulum' => [
                        ['label' => 'Verif. Perangkat', 'value' => number_format(Schema::hasTable('perangkat_pembelajaran') ? DB::table('perangkat_pembelajaran')->whereIn('status', ['Menunggu', 'Pending', 'Diajukan'])->count() : 0), 'sub' => 'Menunggu verifikasi', 'tone' => 'amber', 'href' => url('/gtk/kurikulum/verifikasi_perangkat')],
                        ['label' => 'Jurnal KBM', 'value' => number_format(Schema::hasTable('jurnal_mengajar') ? DB::table('jurnal_mengajar')->whereDate('tanggal', $today)->count() : 0), 'sub' => 'Terisi hari ini', 'tone' => 'indigo', 'href' => url('/gtk/kurikulum/jurnal')],
                        ['label' => 'Mata Pelajaran', 'value' => number_format(Schema::hasTable('mata_pelajaran') ? DB::table('mata_pelajaran')->count() : 0), 'sub' => 'Kurikulum aktif', 'tone' => 'blue', 'href' => url('/admin/master/mata_pelajaran')],
                        ['label' => 'Slot Jadwal', 'value' => number_format(Schema::hasTable('jadwal_pelajaran') ? DB::table('jadwal_pelajaran')->count() : 0), 'sub' => 'Terjadwal KBM', 'tone' => 'teal', 'href' => url('/gtk/kurikulum')],
                    ],
                    'perpustakaan' => [
                        ['label' => 'Koleksi Buku', 'value' => number_format(Schema::hasTable('perpus_buku') ? DB::table('perpus_buku')->count() : 0), 'sub' => 'Judul terdaftar', 'tone' => 'indigo', 'href' => url('/gtk/perpustakaan/buku')],
                        ['label' => 'Sedang Dipinjam', 'value' => number_format(Schema::hasTable('perpus_peminjaman') ? DB::table('perpus_peminjaman')->whereIn('status', ['Dipinjam', 'Aktif', 'Pinjam'])->count() : 0), 'sub' => 'Sirkulasi aktif', 'tone' => 'amber', 'href' => url('/gtk/perpustakaan/pinjam')],
                    ],
                    'tata-usaha' => [
                        ['label' => 'Surat Masuk', 'value' => number_format(Schema::hasTable('surat_masuk') ? DB::table('surat_masuk')->count() : 0), 'sub' => 'Arsip masuk', 'tone' => 'indigo', 'href' => url('/gtk/tata-usaha/surat-masuk')],
                        ['label' => 'Surat Keluar', 'value' => number_format(Schema::hasTable('surat_keluar') ? DB::table('surat_keluar')->count() : 0), 'sub' => 'Arsip keluar', 'tone' => 'blue', 'href' => url('/gtk/tata-usaha/surat-keluar')],
                        ['label' => 'Perubahan Data', 'value' => number_format(Schema::hasTable('student_data_requests') ? DB::table('student_data_requests')->whereIn('status', ['Pending', 'Menunggu'])->count() : 0), 'sub' => 'Menunggu proses', 'tone' => 'amber', 'href' => url('/gtk/tata-usaha/perubahan-data')],
                        ['label' => 'GTK Hadir', 'value' => number_format(Schema::hasTable('absensi') ? DB::table('absensi')->where('tanggal', $today)->whereNotNull('id_gtk')->count() : 0), 'sub' => 'Hari ini', 'tone' => 'emerald', 'href' => url('/gtk/tata-usaha/rekap-absen-gtk')],
                    ],
                    'sarpras' => [
                        ['label' => 'Aset Inventaris', 'value' => number_format(Schema::hasTable('sarpras_inventaris') ? DB::table('sarpras_inventaris')->count() : 0), 'sub' => 'Item terdata', 'tone' => 'indigo', 'href' => url('/gtk/sarpras/inventaris')],
                        ['label' => 'Ruangan', 'value' => number_format(Schema::hasTable('sarpras_ruang') ? DB::table('sarpras_ruang')->count() : 0), 'sub' => 'Prasarana sekolah', 'tone' => 'teal', 'href' => url('/gtk/sarpras/ruang')],
                    ],
                    'bk' => [
                        ['label' => 'Sesi Konseling', 'value' => number_format(Schema::hasTable('bk_konseling') ? DB::table('bk_konseling')->count() : 0), 'sub' => 'Layanan BK tercatat', 'tone' => 'indigo', 'href' => url('/gtk/bk/konseling')],
                        ['label' => 'Catatan Disiplin', 'value' => number_format(Schema::hasTable('bk_pelanggaran') ? DB::table('bk_pelanggaran')->count() : 0), 'sub' => 'Pembinaan siswa', 'tone' => 'rose', 'href' => url('/gtk/bk/pelanggaran')],
                    ],
                    'humas' => [
                        ['label' => 'Agenda Aktif', 'value' => number_format(Schema::hasTable('events') ? DB::table('events')->whereIn('status', ['Aktif', 'Active'])->count() : 0), 'sub' => 'Jadwal publikasi', 'tone' => 'indigo', 'href' => url('/gtk/humas/agenda')],
                        ['label' => 'Prestasi Sekolah', 'value' => number_format(Schema::hasTable('achievements') ? DB::table('achievements')->count() : 0), 'sub' => 'Capaian', 'tone' => 'amber', 'href' => url('/gtk/humas/prestasi')],
                    ],
                    'kesiswaan' => [
                        ['label' => 'Ekstrakurikuler', 'value' => number_format(Schema::hasTable('extracurriculars') ? DB::table('extracurriculars')->count() : 0), 'sub' => 'Unit kegiatan', 'tone' => 'teal', 'href' => url('/gtk/kesiswaan/ekskul')],
                        ['label' => 'Prestasi Siswa', 'value' => number_format(Schema::hasTable('achievements') ? DB::table('achievements')->count() : 0), 'sub' => 'Pencapaian', 'tone' => 'amber', 'href' => url('/gtk/kesiswaan/prestasi')],
                    ],
                    'bendahara-bos' => [
                        ['label' => 'Total Pemasukan', 'value' => 'Rp ' . number_format((float) (Schema::hasTable('bos_pemasukan') ? DB::table('bos_pemasukan')->sum('jumlah') : 0), 0, ',', '.'), 'sub' => 'Dana BOS', 'tone' => 'emerald', 'href' => url('/gtk/bendahara-bos/pemasukan')],
                        ['label' => 'Total Pengeluaran', 'value' => 'Rp ' . number_format((float) (Schema::hasTable('bos_pengeluaran') ? DB::table('bos_pengeluaran')->sum('jumlah') : 0), 0, ',', '.'), 'sub' => 'Realisasi belanja', 'tone' => 'rose', 'href' => url('/gtk/bendahara-bos/pengeluaran')],
                    ],
                    default => $this->buildGtkDefaultKpis($user, $year),
                };
            });
        } catch (\Throwable) {
            return [];
        }
    }

    private function buildWaliKelasKpis(User $user, string $today): array
    {
        $gtkId = $user->getGtkId();
        $kelas = ($gtkId && Schema::hasTable('kelas'))
            ? DB::table('kelas')->where('wali_kelas_id', $gtkId)->orderByDesc('id')->first()
            : null;
        $siswaIds = ($kelas && Schema::hasTable('siswa'))
            ? DB::table('siswa')->where('id_kelas', $kelas->id)->where('status', 'Aktif')->pluck('id')
            : collect();
        $hadirKelas = ($siswaIds->isNotEmpty() && Schema::hasTable('absensi'))
            ? DB::table('absensi')->where('tanggal', $today)->whereIn('id_siswa', $siswaIds)->distinct('id_siswa')->count('id_siswa')
            : 0;

        return [
            ['label' => 'Kelas Binaan', 'value' => (string) ($kelas->nama ?? '-'), 'sub' => $siswaIds->count() . ' siswa aktif', 'tone' => 'navy', 'href' => url('/gtk/wali-kelas')],
            ['label' => 'Hadir Hari Ini', 'value' => $hadirKelas . '/' . $siswaIds->count(), 'sub' => 'Absensi kelas', 'tone' => 'emerald', 'href' => url('/gtk/wali-kelas/rekap-harian')],
        ];
    }

    private function buildSiswaKpis(User $user): array
    {
        $siswaId = $user->getSiswaId();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $hadirBulan = ($siswaId && Schema::hasTable('absensi'))
            ? DB::table('absensi')->where('id_siswa', $siswaId)->whereBetween('tanggal', [$monthStart, $monthEnd])->count()
            : 0;
        $nilaiCount = ($siswaId && Schema::hasTable('penilaian_siswa'))
            ? DB::table('penilaian_siswa')->where('siswa_id', $siswaId)->count()
            : 0;

        return [
            ['label' => 'Absen Bulan Ini', 'value' => (string) $hadirBulan, 'sub' => 'Riwayat kehadiran', 'tone' => 'emerald', 'href' => url('/siswa/absensi')],
            ['label' => 'Nilai Tercatat', 'value' => (string) $nilaiCount, 'sub' => 'Asesmen & tugas', 'tone' => 'blue', 'href' => url('/siswa/nilai')],
        ];
    }

    private function buildGtkDefaultKpis(User $user, ?object $year): array
    {
        $gtkId = $user->getGtkId();
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $bimbingan = ($gtkId && Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'guru_wali_id'))
            ? DB::table('siswa')->where('guru_wali_id', $gtkId)->where('status', 'Aktif')->when($year && Schema::hasColumn('siswa', 'school_year_id'), fn ($q) => $q->where('school_year_id', $year->id))->count()
            : 0;
        $absenBulan = ($gtkId && Schema::hasTable('absensi'))
            ? DB::table('absensi')->where('id_gtk', $gtkId)->whereBetween('tanggal', [$monthStart, $monthEnd])->count()
            : 0;

        return [
            ['label' => 'Absen Bulan Ini', 'value' => (string) $absenBulan, 'sub' => 'Riwayat kehadiran', 'tone' => 'emerald', 'href' => url('/gtk/absensi/rekap')],
            ['label' => 'Siswa Dampingan', 'value' => (string) $bimbingan, 'sub' => 'Perwalian Guru Wali', 'tone' => 'blue', 'href' => url('/gtk/guru-wali')],
        ];
    }

    private function normalizeMenuItems(array $items): array
    {
        return array_values(array_map(function ($it) {
            $href = (string) ($it['href'] ?? '');
            $parsedPath = parse_url($href, PHP_URL_PATH) ?: '/';
            $query = parse_url($href, PHP_URL_QUERY);
            $relPath = $parsedPath . ($query ? ('?' . $query) : '');
            return [
                'label' => (string) ($it['label'] ?? ''),
                'href' => $href,
                'path' => $relPath,
                'icon' => (string) ($it['icon'] ?? 'grid'),
                'tone' => (string) ($it['tone'] ?? 'navy'),
            ];
        }, $items));
    }

    private function normalizeMenuSections(array $sections): array
    {
        return array_values(array_map(fn ($sec) => [
            'heading' => (string) ($sec['heading'] ?? 'Menu'),
            'items' => $this->normalizeMenuItems($sec['items'] ?? []),
        ], $sections));
    }

    private function buildSchoolServicesPayload(): array
    {
        return [
            ['key' => 'website', 'label' => 'Website Sekolah', 'url' => url('/')],
            ['key' => 'ppdb', 'label' => 'PPDB Online', 'url' => url('/ppdb')],
            ['key' => 'perpustakaan', 'label' => 'Perpustakaan', 'url' => url('/gtk/perpustakaan')],
            ['key' => 'elearning', 'label' => 'e-Learning', 'url' => url('/siswa/materi')],
            ['key' => 'cbt', 'label' => 'CBT / Ujian Sekolah', 'url' => 'https://cbt.smanben.sch.id/'],
            ['key' => 'dokumen', 'label' => 'Dokumen & Unduhan', 'url' => url('/unduhan')],
            ['key' => 'galeri', 'label' => 'Galeri Sekolah', 'url' => url('/galeri')],
            ['key' => 'kontak', 'label' => 'Hubungi Sekolah', 'url' => url('/kontak')],
        ];
    }
}
