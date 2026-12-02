<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\MobileMenuRegistry;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobilePortalController extends Controller
{
    public function __construct(private readonly MobileMenuRegistry $menuRegistry)
    {
    }

    public function home(Request $request)
    {
        if (auth()->user()?->isAdmin()) {
            return redirect('/admin/dashboard');
        }

        $ctx = $this->baseContext();
        $user = $ctx['user'];

        return view('pages.mobile.home', $ctx + [
            'title' => 'Beranda',
            'activeTab' => 'home',
            'heroImage' => $this->resolveSchoolHeroImage(),
            'todayAttendance' => $this->getTodayAttendanceSummary($user),
            'quickMenu' => $this->menuRegistry->homeGrid($user, $ctx['activeRoleSlug']),
            'needFaceEnroll' => $this->needsGtkFaceEnroll($user),
        ]);
    }

    public function menu(Request $request)
    {
        if (auth()->user()?->isAdmin()) {
            return redirect('/admin/dashboard');
        }

        $ctx = $this->baseContext();
        $user = $ctx['user'];
        $menuTitle = $user->isSiswa() ? 'Menu Siswa' : ('Menu ' . $ctx['roleLabel']);

        return view('pages.mobile.menu', $ctx + [
            'title' => $menuTitle,
            'menuTitle' => $menuTitle,
            'activeTab' => 'home',
            'menuSections' => $this->menuRegistry->fullMenuSections($user, $ctx['activeRoleSlug']),
        ]);
    }

    public function informasi(Request $request)
    {
        if (auth()->user()?->isAdmin()) {
            return redirect('/admin/dashboard');
        }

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
                ->limit(15)
                ->get();

            $pengumuman = DB::table('posts')
                ->where('status', 'Publish')
                ->where('type', 'pengumuman')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(15)
                ->get();
        }

        $agendas = collect();
        if (Schema::hasTable('events')) {
            $agendas = DB::table('events')
                ->whereIn('status', ['Aktif', 'Active'])
                ->orderByDesc('start_date')
                ->limit(15)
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
        if (auth()->user()?->isAdmin()) {
            return redirect('/admin/dashboard');
        }

        $ctx = $this->baseContext();

        return view('pages.mobile.pesan', $ctx + [
            'title' => 'Pesan & Notifikasi',
            'activeTab' => 'pesan',
            'notifications' => $ctx['liveNotifications'],
        ]);
    }

    public function profil(Request $request)
    {
        if (auth()->user()?->isAdmin()) {
            return redirect('/admin/dashboard');
        }

        $ctx = $this->baseContext();
        $user = $ctx['user'];

        $identityNumber = '-';
        $subDetail = $ctx['roleLabel'];
        if ($user->isSiswa() && !empty($user->id_siswa) && Schema::hasTable('siswa')) {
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
            $gtk = DB::table('gtk')->where('id', $user->id_gtk)->first();
            $identityNumber = ($gtk->nip ?? null) ?: (($gtk->nuptk ?? null) ?: '-');
            $pos = ($gtk->jabatan ?? null) ?: ($gtk->jenis_ptk ?? null);
            if (!empty($pos)) {
                $subDetail = (string) $pos;
            }
        }

        return view('pages.mobile.profil', $ctx + [
            'title' => 'Profil Saya',
            'activeTab' => 'profil',
            'identityNumber' => $identityNumber,
            'subDetail' => $subDetail,
            'availableRoles' => $user->getAvailableRoles(),
            'needFaceEnroll' => $this->needsGtkFaceEnroll($user),
            'webDashboardUrl' => $user->isSiswa() ? url('/siswa/dashboard') : url('/gtk/dashboard'),
            'editProfileUrl' => $user->isSiswa() ? route('siswa.profil') : route('gtk.profile'),
        ]);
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

        $activeRoleSlug = User::normalizeRoleSlug((string) session('current_role', $user->isSiswa() ? 'siswa' : 'gtk'));
        $roleLabel = $this->menuRegistry->roleLabel($activeRoleSlug);
        $liveNotifications = $this->collectLiveNotifications($user);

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
            $img = trim((string) (DB::table('sliders')->where('status', 'Active')->orderBy('order_index')->value('image') ?? ''));
            if ($img !== '') {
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
        $row = $user->isSiswa() && !empty($user->id_siswa)
            ? DB::table('absensi')->where('tanggal', $today)->where('id_siswa', $user->id_siswa)->orderBy('id')->first()
            : (!empty($user->id_gtk) ? DB::table('absensi')->where('tanggal', $today)->where('id_gtk', $user->id_gtk)->orderBy('id')->first() : null);

        if ($row) {
            return [
                'checked_in' => true,
                'status' => (string) ($row->status ?? 'Hadir'),
                'time' => substr((string) ($row->jam ?? ''), 0, 5),
            ];
        }

        return [
            'checked_in' => false,
            'status' => 'Belum Absen Hari Ini',
            'time' => null,
        ];
    }

    private function needsGtkFaceEnroll(User $user): bool
    {
        if (!$user->isGtk() || empty($user->id_gtk) || !Schema::hasTable('gtk') || !Schema::hasColumn('gtk', 'face_descriptor')) {
            return false;
        }
        return empty(DB::table('gtk')->where('id', $user->id_gtk)->value('face_descriptor'));
    }

    private function collectLiveNotifications(User $user): array
    {
        $now = Carbon::now();
        $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];
        $hariIni = $hariMap[$now->dayOfWeek] ?? 'Minggu';
        $items = [];

        try {
            if ($hariIni !== 'Minggu' && !empty($user->id_gtk) && Schema::hasTable('jadwal_pelajaran') && Schema::hasTable('guru_mapel')) {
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

            $att = $this->getTodayAttendanceSummary($user);
            if ($att && !$att['checked_in'] && $hariIni !== 'Minggu') {
                $items[] = [
                    'category' => 'Absensi',
                    'tone' => 'rose',
                    'title' => 'Anda Belum Absen Masuk Hari Ini',
                    'body' => 'Ketuk untuk segera melakukan absensi GPS & pengenalan wajah.',
                    'time' => 'Hari ini',
                    'url' => $user->isSiswa() ? route('siswa.absensi') : route('gtk.absensi'),
                ];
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
