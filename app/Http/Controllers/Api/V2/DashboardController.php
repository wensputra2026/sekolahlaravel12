<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Services\MobileMenuRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    use ApiResponse;

    public function bootstrap(Request $request): JsonResponse
    {
        $user = $request->user();
        $activeRole = \App\Models\User::normalizeRoleSlug((string) ($request->header('X-Active-Role') ?: $user->role));
        $year = TahunAjaran::current();
        $school = Schema::hasTable('school_identity') ? DB::table('school_identity')->first() : null;

        $unreadNotifications = Schema::hasTable('user_notifications')
            ? DB::table('user_notifications')->where('user_id', $user->id)->where('is_read', false)->count()
            : 0;

        return $this->ok([
            'school' => [
                'name' => $school->nama_sekolah ?? 'SMA Negeri Benlutu',
                'npsn' => $school->npsn ?? null,
                'logo_url' => function_exists('school_logo') ? school_logo() : null,
            ],
            'active_role' => $activeRole,
            'available_roles' => $user->getAvailableRoles(),
            'active_year' => $year ? [
                'id' => (int) $year->id,
                'year' => $year->year,
                'semester' => $year->semester,
            ] : null,
            'unread_notifications' => $unreadNotifications,
            'quick_menus' => app(MobileMenuRegistry::class)->forRole($activeRole, $user),
            'services' => $this->buildSchoolServicesPayload(),
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $activeRole = \App\Models\User::normalizeRoleSlug((string) ($request->header('X-Active-Role') ?: $user->role));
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
                'guru_wali_id' => $siswa?->guru_wali_id ? (int) $siswa->guru_wali_id : null,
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

        return $this->ok([
            'active_role' => $activeRole,
            'metrics' => $metrics,
            'today_schedules' => $todaySchedules,
            'quick_menus' => app(MobileMenuRegistry::class)->forRole($activeRole, $user),
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();
        $rows = Schema::hasTable('user_notifications')
            ? DB::table('user_notifications')
                ->where('user_id', $user->id)
                ->orderByDesc('id')
                ->limit(40)
                ->get()
            : collect();

        return $this->ok([
            'unread_count' => $rows->where('is_read', false)->count(),
            'items' => $rows->values(),
        ]);
    }

    public function markNotificationRead(Request $request): JsonResponse
    {
        $user = $request->user();
        if (Schema::hasTable('user_notifications')) {
            $id = $request->input('id');
            DB::table('user_notifications')
                ->where('user_id', $user->id)
                ->when($id, fn ($q) => $q->where('id', $id)->orWhere('notif_key', $id))
                ->update(['is_read' => true, 'updated_at' => now()]);
        }

        return $this->ok(null, 'Notifikasi ditandai sudah dibaca.');
    }

    public function schoolServices(): JsonResponse
    {
        return $this->ok($this->buildSchoolServicesPayload());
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
