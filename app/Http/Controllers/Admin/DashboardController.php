<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. Current active user or fallback to Super Admin Wens Putra
        $user = auth()->user();
        if (!$user && session()->has('user')) {
            $user = (object) session('user');
        }
        if (!$user) {
            $user = User::where('role', 'like', '%admin%')->orWhere('role', 'like', '%super%')->first()
                    ?? User::find(567)
                    ?? User::first();
        }

        // 2. School Year
        $activeYear = active_school_year();
        $yearId = $activeYear ? $activeYear->id : 0;
        $tahun_ajaran_text = $activeYear ? ($activeYear->year . ' (' . ($activeYear->semester ?? 'Ganjil') . ')') : '2026/2027';

        // 3. Count Metrics
        $total_siswa = 0;
        if (Schema::hasTable('siswa')) {
            if (Schema::hasColumn('siswa', 'school_year_id')) {
                $total_siswa = DB::table('siswa')->where('school_year_id', $yearId)->count();
            }
            if ($total_siswa === 0) {
                $total_siswa = DB::table('siswa')->count();
            }
        }

        $total_guru = Schema::hasTable('gtk') ? DB::table('gtk')->count() : 0;
        $total_users = Schema::hasTable('users') ? DB::table('users')->count() : 0;

        $total_kelas = 0;
        if (Schema::hasTable('kelas')) {
            if (Schema::hasColumn('kelas', 'tahun_ajaran_id')) {
                $total_kelas = DB::table('kelas')->where('tahun_ajaran_id', $yearId)->count();
            } elseif (Schema::hasColumn('kelas', 'school_year_id')) {
                $total_kelas = DB::table('kelas')->where('school_year_id', $yearId)->count();
            }
            if ($total_kelas === 0) {
                $total_kelas = DB::table('kelas')->count();
            }
        }

        $total_berita = Schema::hasTable('posts') ? DB::table('posts')->count() : 0;
        $total_agenda = Schema::hasTable('events') ? DB::table('events')->count() : (Schema::hasTable('agendas') ? DB::table('agendas')->count() : 0);
        $total_alumni = Schema::hasTable('alumni') ? DB::table('alumni')->count() : 0;
        $total_prestasi = Schema::hasTable('achievements') ? DB::table('achievements')->count() : 0;
        $total_fasilitas = Schema::hasTable('facilities') ? DB::table('facilities')->count() : 0;
        $total_ekskul = Schema::hasTable('extracurriculars') ? DB::table('extracurriculars')->count() : 0;
        $total_download = Schema::hasTable('downloads') ? DB::table('downloads')->count() : 0;
        $total_galeri = Schema::hasTable('albums') ? DB::table('albums')->count() : 0;
        $total_pesan = Schema::hasTable('contact_messages') ? DB::table('contact_messages')->count() : 0;
        $total_visitor = Schema::hasTable('visitors') ? DB::table('visitors')->count() : 0;

        // 4. Attendance Today Stats
        $today = date('Y-m-d');
        $hasToday = Schema::hasTable('absensi') ? DB::table('absensi')->where('tanggal', $today)->exists() : false;
        // Use today, or fallback to the latest date if today hasn't recorded yet
        $attendanceDate = $hasToday ? $today : (Schema::hasTable('absensi') ? (DB::table('absensi')->max('tanggal') ?: $today) : $today);

        $gtk_stats = [
            'total' => 0,
            'hadir' => 0,
            'terlambat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'dinas_luar' => 0,
            'lainnya' => 0,
            'belum_absen' => $total_guru,
            'tepat_waktu_perc' => 0,
            'terlambat_perc' => 0,
            'izin_perc' => 0,
            'belum_absen_perc' => 100,
        ];

        $siswa_stats = [
            'total' => 0,
            'hadir' => 0,
            'terlambat' => 0,
            'pulang_cepat' => 0,
            'izin' => 0,
            'sakit' => 0,
            'lainnya' => 0,
            'belum_absen' => $total_siswa,
            'hadir_perc' => 0,
            'terlambat_perc' => 0,
            'izin_perc' => 0,
            'belum_absen_perc' => 100,
        ];

        $latest_attendance = collect([]);

        if (Schema::hasTable('absensi')) {
            // GTK
            $gtk_stats['total'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('jenis', 'Masuk')->count();
            $gtk_stats['hadir'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('status', 'Hadir')->count();
            $gtk_stats['terlambat'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('status', 'Terlambat')->count();
            $gtk_stats['izin'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('status', 'Izin')->count();
            $gtk_stats['sakit'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('status', 'Sakit')->count();
            $gtk_stats['dinas_luar'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('status', 'Dinas Luar')->count();
            $gtk_stats['lainnya'] = $gtk_stats['izin'] + $gtk_stats['sakit'] + $gtk_stats['dinas_luar'];
            $gtk_stats['belum_absen'] = max(0, $total_guru - $gtk_stats['total']);

            if ($total_guru > 0) {
                $gtk_stats['tepat_waktu_perc'] = round(($gtk_stats['hadir'] / $total_guru) * 100, 1);
                $gtk_stats['terlambat_perc'] = round(($gtk_stats['terlambat'] / $total_guru) * 100, 1);
                $gtk_stats['izin_perc'] = round(($gtk_stats['lainnya'] / $total_guru) * 100, 1);
                $gtk_stats['belum_absen_perc'] = round(($gtk_stats['belum_absen'] / $total_guru) * 100, 1);
            }

            // Siswa
            $siswa_stats['total'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->where('jenis', 'Masuk')->count();
            $siswa_stats['hadir'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->where('status', 'Hadir')->count();
            $siswa_stats['terlambat'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->where('status', 'Terlambat')->count();
            $siswa_stats['pulang_cepat'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->whereIn('status', ['Pulang Cepat', 'Pulang Duluan'])->count();
            $siswa_stats['izin'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->where('status', 'Izin')->count();
            $siswa_stats['sakit'] = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->where('status', 'Sakit')->count();
            $siswa_stats['lainnya'] = $siswa_stats['izin'] + $siswa_stats['sakit'];
            $siswa_stats['belum_absen'] = max(0, $total_siswa - $siswa_stats['total']);

            if ($total_siswa > 0) {
                $siswa_stats['hadir_perc'] = round(($siswa_stats['hadir'] / $total_siswa) * 100, 1);
                $siswa_stats['terlambat_perc'] = round((($siswa_stats['terlambat'] + $siswa_stats['pulang_cepat']) / $total_siswa) * 100, 1);
                $siswa_stats['izin_perc'] = round(($siswa_stats['lainnya'] / $total_siswa) * 100, 1);
                $siswa_stats['belum_absen_perc'] = round(($siswa_stats['belum_absen'] / $total_siswa) * 100, 1);
            }

            // Latest Attendance Log
            $latest_attendance = DB::table('absensi')
                ->leftJoin('gtk', 'absensi.id_gtk', '=', 'gtk.id')
                ->leftJoin('siswa', 'absensi.id_siswa', '=', 'siswa.id')
                ->select(
                    'absensi.id',
                    'absensi.tanggal',
                    'absensi.jam',
                    'absensi.jenis',
                    'absensi.status',
                    'absensi.id_gtk',
                    'absensi.id_siswa',
                    DB::raw('COALESCE(gtk.nama, siswa.nama, "Unknown") as person_name'),
                    DB::raw('COALESCE(gtk.foto, siswa.foto) as person_photo'),
                    DB::raw('COALESCE(gtk.nip, gtk.nuptk, siswa.nisn, siswa.nipd, "-") as person_identifier')
                )
                ->orderBy('absensi.id', 'desc')
                ->limit(10)
                ->get();
        }

        return view('pages.admin.dashboard', compact(
            'user',
            'tahun_ajaran_text',
            'attendanceDate',
            'total_siswa',
            'total_guru',
            'total_users',
            'total_kelas',
            'total_berita',
            'total_agenda',
            'total_alumni',
            'total_prestasi',
            'total_fasilitas',
            'total_ekskul',
            'total_download',
            'total_galeri',
            'total_pesan',
            'total_visitor',
            'gtk_stats',
            'siswa_stats',
            'latest_attendance'
        ));
    }

    public function getAttendanceStats()
    {
        $today = date('Y-m-d');
        $hasToday = Schema::hasTable('absensi') ? DB::table('absensi')->where('tanggal', $today)->exists() : false;
        $attendanceDate = $hasToday ? $today : (Schema::hasTable('absensi') ? (DB::table('absensi')->max('tanggal') ?: $today) : $today);

        $activeYear = active_school_year();
        $yearId = $activeYear ? $activeYear->id : 0;

        $total_guru = Schema::hasTable('gtk') ? DB::table('gtk')->count() : 0;
        $total_siswa = 0;
        if (Schema::hasTable('siswa')) {
            $siswaQuery = DB::table('siswa')->where('status', 'Aktif');
            if ($yearId && Schema::hasColumn('siswa', 'school_year_id')) {
                $total_siswa = (clone $siswaQuery)->where('school_year_id', $yearId)->count();
            }
            if ($total_siswa === 0) {
                $total_siswa = $siswaQuery->count() ?: DB::table('siswa')->count();
            }
        }

        $gtk_hadir = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('status', 'Hadir')->count();
        $gtk_terlambat = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('status', 'Terlambat')->count();
        $gtk_izin = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('status', 'Izin')->count();
        $gtk_sakit = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('status', 'Sakit')->count();
        $gtk_dl = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('status', 'Dinas Luar')->count();
        $gtk_izin_all = $gtk_izin + $gtk_sakit + $gtk_dl;
        $gtk_total = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_gtk')->where('jenis', 'Masuk')->count();
        $gtk_belum = max(0, $total_guru - $gtk_total);

        $siswa_hadir = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->where('status', 'Hadir')->count();
        $siswa_terlambat = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->where('status', 'Terlambat')->count();
        $siswa_cepat = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->whereIn('status', ['Pulang Cepat', 'Pulang Duluan'])->count();
        $siswa_izin = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->where('status', 'Izin')->count();
        $siswa_sakit = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->where('status', 'Sakit')->count();
        $siswa_izin_all = $siswa_izin + $siswa_sakit;
        $siswa_total = DB::table('absensi')->where('tanggal', $attendanceDate)->whereNotNull('id_siswa')->where('jenis', 'Masuk')->count();
        $siswa_belum = max(0, $total_siswa - $siswa_total);

        return response()->json([
            'status' => 'success',
            'attendanceDate' => $attendanceDate,
            'gtk' => [
                'hadir_total' => $gtk_hadir,
                'terlambat' => $gtk_terlambat,
                'izin_val' => $gtk_izin_all,
                'tepat_waktu_val' => $gtk_hadir,
                'tepat_waktu_text' => "$gtk_hadir/$total_guru",
                'tepat_waktu_perc' => $total_guru > 0 ? round(($gtk_hadir / $total_guru) * 100, 1) : 0,
                'terlambat_val' => $gtk_terlambat,
                'terlambat_perc' => $total_guru > 0 ? round(($gtk_terlambat / $total_guru) * 100, 1) : 0,
                'izin_perc' => $total_guru > 0 ? round(($gtk_izin_all / $total_guru) * 100, 1) : 0,
                'belum_absen_val' => $gtk_belum,
                'belum_absen_perc' => $total_guru > 0 ? round(($gtk_belum / $total_guru) * 100, 1) : 0,
            ],
            'siswa' => [
                'hadir_total' => $siswa_hadir,
                'terlambat_total' => $siswa_terlambat + $siswa_cepat,
                'terlambat_val' => $siswa_terlambat,
                'izin_val' => $siswa_izin_all,
                'hadir_val' => $siswa_hadir,
                'hadir_text' => "$siswa_hadir/$total_siswa",
                'hadir_perc' => $total_siswa > 0 ? round(($siswa_hadir / $total_siswa) * 100, 1) : 0,
                'terlambat_perc' => $total_siswa > 0 ? round((($siswa_terlambat + $siswa_cepat) / $total_siswa) * 100, 1) : 0,
                'izin_perc' => $total_siswa > 0 ? round(($siswa_izin_all / $total_siswa) * 100, 1) : 0,
                'belum_absen_val' => $siswa_belum,
                'belum_absen_perc' => $total_siswa > 0 ? round(($siswa_belum / $total_siswa) * 100, 1) : 0,
            ]
        ]);
    }
}
