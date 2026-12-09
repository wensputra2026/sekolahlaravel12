<?php

namespace App\Http\Controllers\Gtk;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KepalaSekolahController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();
        $activeYear = active_school_year();
        $yearId = $activeYear?->id;
        $hasSiswaSy = Schema::hasColumn('siswa', 'school_year_id');
        $hasKelasTa = Schema::hasColumn('kelas', 'tahun_ajaran_id');
        $hasKelasSy = Schema::hasColumn('kelas', 'school_year_id');

        $siswaActiveCount = DB::table('siswa')
            ->where('status', 'Aktif')
            ->when($yearId && $hasSiswaSy, fn ($q) => $q->where('school_year_id', $yearId))
            ->count();
        $kelasActiveCount = DB::table('kelas')
            ->when($yearId && $hasKelasTa, fn ($q) => $q->where('tahun_ajaran_id', $yearId))
            ->when($yearId && !$hasKelasTa && $hasKelasSy, fn ($q) => $q->where('school_year_id', $yearId))
            ->count();

        $perangkatScope = fn ($q) => $q->when(
            $yearId && Schema::hasColumn('perangkat_pembelajaran', 'tahun_ajaran_id'),
            fn ($sub) => $sub->where(fn ($w) => $w->where('perangkat_pembelajaran.tahun_ajaran_id', $yearId)->orWhereNull('perangkat_pembelajaran.tahun_ajaran_id'))
        );

        $stats = [
            'gtk' => DB::table('gtk')->count(),
            'siswa' => $siswaActiveCount,
            'kelas' => $kelasActiveCount,
            'jurnal_bulan' => DB::table('jurnal_mengajar')
                ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
                ->when($yearId, fn ($q) => $q->where(fn ($w) => $w->where('guru_mapel.tahun_ajaran_id', $yearId)->orWhereNull('guru_mapel.tahun_ajaran_id')))
                ->whereMonth('jurnal_mengajar.tanggal', now()->month)
                ->whereYear('jurnal_mengajar.tanggal', now()->year)
                ->count(),
            'perangkat_total' => DB::table('perangkat_pembelajaran')->tap($perangkatScope)->count(),
            'perangkat_valid' => DB::table('perangkat_pembelajaran')->tap($perangkatScope)->whereIn('status', ['Disetujui', 'Approved', 'Valid'])->count(),
            'perangkat_pending' => DB::table('perangkat_pembelajaran')->tap($perangkatScope)->where(fn ($w) => $w->whereIn('status', ['Pending', 'Menunggu', 'Diajukan', ''])->orWhereNull('status'))->count(),
            'absensi_hari_ini' => DB::table('absensi')->where('tanggal', $today)->count(),
            'absensi_gtk_hari_ini' => DB::table('absensi')->where('tanggal', $today)->whereNotNull('id_gtk')->count(),
            'absensi_siswa_hari_ini' => DB::table('absensi')->where('tanggal', $today)->whereNotNull('id_siswa')->count(),
            'surat_masuk' => DB::table('surat_masuk')->count(),
        ];

        $recentJurnal = DB::table('jurnal_mengajar')
            ->leftJoin('gtk', 'gtk.id', '=', 'jurnal_mengajar.gtk_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->when($yearId, fn ($q) => $q->where(fn ($w) => $w->where('guru_mapel.tahun_ajaran_id', $yearId)->orWhereNull('guru_mapel.tahun_ajaran_id')))
            ->select('jurnal_mengajar.id', 'jurnal_mengajar.tanggal', 'jurnal_mengajar.materi', 'gtk.nama as nama_guru', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas')
            ->orderBy('jurnal_mengajar.tanggal', 'desc')
            ->orderBy('jurnal_mengajar.id', 'desc')
            ->limit(6)
            ->get();

        $pendingPerangkat = DB::table('perangkat_pembelajaran')
            ->leftJoin('gtk', 'gtk.id', '=', 'perangkat_pembelajaran.gtk_id')
            ->tap($perangkatScope)
            ->select('perangkat_pembelajaran.*', 'gtk.nama as nama_guru')
            ->orderBy('perangkat_pembelajaran.id', 'desc')
            ->limit(6)
            ->get();

        // Executive Analytics 1: 14-day attendance trend (GTK vs Siswa)
        $trendDates = [];
        $trendLabels = [];
        $trendGtk = [];
        $trendSiswa = [];
        $startTrend = now()->subDays(13)->toDateString();
        $attRows = Schema::hasTable('absensi')
            ? DB::table('absensi')
                ->whereBetween('tanggal', [$startTrend, $today])
                ->select(
                    'tanggal',
                    DB::raw('COUNT(DISTINCT CASE WHEN id_gtk IS NOT NULL THEN id_gtk END) as gtk_hadir'),
                    DB::raw('COUNT(DISTINCT CASE WHEN id_siswa IS NOT NULL THEN id_siswa END) as siswa_hadir')
                )
                ->groupBy('tanggal')
                ->get()
                ->keyBy('tanggal')
            : collect();

        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $key = $d->toDateString();
            $trendDates[] = $key;
            $trendLabels[] = $d->format('d/m');
            $rec = $attRows->get($key);
            $trendGtk[] = (int) ($rec->gtk_hadir ?? 0);
            $trendSiswa[] = (int) ($rec->siswa_hadir ?? 0);
        }

        // Executive Analytics 2: Monthly KBM Journal Compliance
        $jurnalActiveTeachers = Schema::hasTable('jurnal_mengajar')
            ? DB::table('jurnal_mengajar')
                ->whereMonth('tanggal', now()->month)
                ->whereYear('tanggal', now()->year)
                ->distinct('gtk_id')
                ->count('gtk_id')
            : 0;
        $totalGtk = max(1, (int) ($stats['gtk'] ?? 1));
        $jurnalCompliancePct = (int) min(100, round(($jurnalActiveTeachers / $totalGtk) * 100));

        $topJurnalTeachers = Schema::hasTable('jurnal_mengajar')
            ? DB::table('jurnal_mengajar')
                ->join('gtk', 'gtk.id', '=', 'jurnal_mengajar.gtk_id')
                ->whereMonth('jurnal_mengajar.tanggal', now()->month)
                ->whereYear('jurnal_mengajar.tanggal', now()->year)
                ->select('gtk.nama', DB::raw('COUNT(*) as total'))
                ->groupBy('gtk.id', 'gtk.nama')
                ->orderByDesc('total')
                ->limit(8)
                ->get()
            : collect();

        // Executive Analytics 3: Class Grade Mastery Map (KKM >= 75) from penilaian_siswa or siswa_nilai_rapor
        $ketuntasanKelas = collect();
        $scoreSource = null;
        if (Schema::hasTable('penilaian_siswa') && DB::table('penilaian_siswa')->exists()) {
            $scoreSource = 'Asesmen Guru';
            $ketuntasanKelas = DB::table('penilaian_siswa as ps')
                ->join('siswa', 'siswa.id', '=', 'ps.siswa_id')
                ->join('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                ->when($yearId && $hasKelasTa, fn ($q) => $q->where('kelas.tahun_ajaran_id', $yearId))
                ->select(
                    'kelas.nama as kelas_nama',
                    DB::raw('ROUND(AVG(ps.nilai), 1) as rata_rata'),
                    DB::raw('ROUND(SUM(CASE WHEN ps.nilai >= 75 THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 0) as pct_tuntas')
                )
                ->groupBy('kelas.id', 'kelas.nama')
                ->orderBy('kelas.nama')
                ->limit(12)
                ->get();
        } elseif (Schema::hasTable('siswa_nilai_rapor') && DB::table('siswa_nilai_rapor')->exists()) {
            $scoreSource = 'Nilai Rapor';
            $ketuntasanKelas = DB::table('siswa_nilai_rapor as nr')
                ->join('siswa', 'siswa.id', '=', 'nr.siswa_id')
                ->join('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                ->when($yearId && $hasKelasTa, fn ($q) => $q->where('kelas.tahun_ajaran_id', $yearId))
                ->whereNotNull('nr.nilai')
                ->select(
                    'kelas.nama as kelas_nama',
                    DB::raw('ROUND(AVG(nr.nilai), 1) as rata_rata'),
                    DB::raw('ROUND(SUM(CASE WHEN nr.nilai >= 75 THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 0) as pct_tuntas')
                )
                ->groupBy('kelas.id', 'kelas.nama')
                ->orderBy('kelas.nama')
                ->limit(12)
                ->get();
        }

        $analytics = [
            'trend_labels' => $trendLabels,
            'trend_gtk' => $trendGtk,
            'trend_siswa' => $trendSiswa,
            'jurnal_active_teachers' => $jurnalActiveTeachers,
            'jurnal_compliance_pct' => $jurnalCompliancePct,
            'top_jurnal_names' => $topJurnalTeachers->pluck('nama')->map(fn ($n) => \Illuminate\Support\Str::limit((string) $n, 18))->values()->all(),
            'top_jurnal_counts' => $topJurnalTeachers->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
            'ketuntasan_source' => $scoreSource,
            'ketuntasan_kelas' => $ketuntasanKelas->pluck('kelas_nama')->values()->all(),
            'ketuntasan_pct' => $ketuntasanKelas->pluck('pct_tuntas')->map(fn ($v) => (int) $v)->values()->all(),
            'ketuntasan_avg' => $ketuntasanKelas->pluck('rata_rata')->map(fn ($v) => (float) $v)->values()->all(),
        ];

        return view('pages.gtk.kepala_sekolah.index', [
            'title' => 'Dashboard Kepala Sekolah',
            'stats' => $stats,
            'recentJurnal' => $recentJurnal,
            'pendingPerangkat' => $pendingPerangkat,
            'analytics' => $analytics,
        ]);
    }

    public function supervisiAkademik(Request $request)
    {
        $query = DB::table('perangkat_pembelajaran')
            ->leftJoin('gtk', 'gtk.id', '=', 'perangkat_pembelajaran.gtk_id')
            ->select('perangkat_pembelajaran.*', 'gtk.nama as nama_guru', 'gtk.nip');

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('gtk.nama', 'like', "%{$kw}%")->orWhere('perangkat_pembelajaran.jenis_perangkat', 'like', "%{$kw}%")->orWhere('gtk.nip', 'like', "%{$kw}%"));
        }
        if ($request->filled('status')) {
            $st = $request->status;
            if ($st === 'Menunggu') {
                $query->where(fn ($q) => $q->whereIn('perangkat_pembelajaran.status', ['Pending', 'Menunggu', 'Diajukan', ''])->orWhereNull('perangkat_pembelajaran.status'));
            } else {
                $query->where('perangkat_pembelajaran.status', $st);
            }
        }

        $summary = [
            'total' => DB::table('perangkat_pembelajaran')->count(),
            'disetujui' => DB::table('perangkat_pembelajaran')->whereIn('status', ['Disetujui', 'Approved', 'Valid'])->count(),
            'menunggu' => DB::table('perangkat_pembelajaran')->where(fn ($q) => $q->whereIn('status', ['Pending', 'Menunggu', 'Diajukan', ''])->orWhereNull('status'))->count(),
            'ditolak' => DB::table('perangkat_pembelajaran')->whereIn('status', ['Ditolak', 'Rejected', 'Revisi'])->count(),
        ];

        return view('pages.gtk.kepala_sekolah.supervisi', [
            'title' => 'Supervisi Akademik GTK',
            'perangkat' => $query->orderBy('perangkat_pembelajaran.id', 'desc')->paginate(10)->withQueryString(),
            'summary' => $summary,
        ]);
    }

    public function updateSupervisiStatus(Request $request, $id)
    {
        $status = $request->input('status', 'Disetujui');
        $allowed = ['Disetujui', 'Revisi', 'Ditolak', 'Pending'];
        if (!in_array($status, $allowed, true)) {
            $status = 'Disetujui';
        }
        $data = ['status' => $status, 'updated_at' => now()];
        if (Schema::hasColumn('perangkat_pembelajaran', 'catatan_verifikasi') && $request->filled('catatan')) {
            $data['catatan_verifikasi'] = $request->input('catatan');
        } elseif (Schema::hasColumn('perangkat_pembelajaran', 'catatan') && $request->filled('catatan')) {
            $data['catatan'] = $request->input('catatan');
        }
        DB::table('perangkat_pembelajaran')->where('id', $id)->update($data);

        return redirect()->back()->with('success', "Status perangkat ajar diperbarui menjadi {$status}.");
    }

    public function validasiDokumen(Request $request)
    {
        $kw = trim((string) $request->get('keyword', ''));
        $dokQuery = DB::table('dokumen_ktsp');
        $progQuery = DB::table('pk_kurikulum');
        if ($kw !== '') {
            $dokQuery->where(fn ($q) => $q->where('nama_dokumen', 'like', "%{$kw}%")->orWhere('kategori', 'like', "%{$kw}%"));
            $progQuery->where(fn ($q) => $q->where('nama_program', 'like', "%{$kw}%")->orWhere('kategori', 'like', "%{$kw}%"));
        }

        return view('pages.gtk.kepala_sekolah.validasi', [
            'title' => 'Validasi Dokumen & Program Kerja',
            'dokumen' => $dokQuery->orderBy('id', 'desc')->get(),
            'program' => $progQuery->orderBy('id', 'desc')->get(),
            'keyword' => $kw,
        ]);
    }

    public function updateProgramStatus(Request $request, $id)
    {
        $status = $request->input('status', 'Approved');
        if (!in_array($status, ['Approved', 'Disetujui', 'Rejected', 'Ditolak', 'Pending'], true)) {
            $status = 'Approved';
        }
        DB::table('pk_kurikulum')->where('id', $id)->update(['status' => $status, 'updated_at' => now()]);

        return redirect()->back()->with('success', "Status program kerja diperbarui menjadi {$status}.");
    }

    public function laporanKinerja(Request $request)
    {
        $bulan = (int) $request->get('bulan', 0);
        $tahun = (int) $request->get('tahun', date('Y'));
        $kw = trim((string) $request->get('keyword', ''));

        $jurnalSub = DB::table('jurnal_mengajar')
            ->select('gtk_id', DB::raw('COUNT(*) as total_jurnal'))
            ->when($tahun > 0, fn ($q) => $q->whereYear('tanggal', $tahun))
            ->when($bulan > 0, fn ($q) => $q->whereMonth('tanggal', $bulan))
            ->groupBy('gtk_id');

        $absenSub = DB::table('absensi')
            ->select('id_gtk', DB::raw('COUNT(*) as total_absen'))
            ->whereNotNull('id_gtk')
            ->when($tahun > 0, fn ($q) => $q->whereYear('tanggal', $tahun))
            ->when($bulan > 0, fn ($q) => $q->whereMonth('tanggal', $bulan))
            ->groupBy('id_gtk');

        $perangkatSub = DB::table('perangkat_pembelajaran')
            ->select('gtk_id', DB::raw('COUNT(*) as total_perangkat'))
            ->groupBy('gtk_id');

        $query = DB::table('gtk')
            ->leftJoinSub($jurnalSub, 'jm', 'jm.gtk_id', '=', 'gtk.id')
            ->leftJoinSub($absenSub, 'ab', 'ab.id_gtk', '=', 'gtk.id')
            ->leftJoinSub($perangkatSub, 'pp', 'pp.gtk_id', '=', 'gtk.id')
            ->select(
                'gtk.id',
                'gtk.nama',
                'gtk.nip',
                'gtk.jenis_ptk',
                DB::raw('COALESCE(jm.total_jurnal, 0) as total_jurnal'),
                DB::raw('COALESCE(ab.total_absen, 0) as total_absen'),
                DB::raw('COALESCE(pp.total_perangkat, 0) as total_perangkat')
            );

        if ($kw !== '') {
            $query->where(fn ($q) => $q->where('gtk.nama', 'like', "%{$kw}%")->orWhere('gtk.nip', 'like', "%{$kw}%")->orWhere('gtk.jenis_ptk', 'like', "%{$kw}%"));
        }

        return view('pages.gtk.kepala_sekolah.laporan_kinerja', [
            'title' => 'Laporan Kinerja GTK',
            'kinerja' => $query->orderBy('gtk.nama')->paginate(10)->withQueryString(),
            'bulan' => $bulan,
            'tahun' => $tahun,
            'keyword' => $kw,
        ]);
    }

    public function monitoringAbsensi(Request $request)
    {
        $tanggal = $request->get('tanggal', now()->toDateString());
        $peran = $request->get('peran', '');
        $status = $request->get('status', '');
        $kw = trim((string) $request->get('keyword', ''));

        $base = DB::table('absensi')->where('absensi.tanggal', $tanggal);
        $summary = [
            'total' => (clone $base)->count(),
            'gtk' => (clone $base)->whereNotNull('id_gtk')->count(),
            'siswa' => (clone $base)->whereNotNull('id_siswa')->count(),
            'hadir' => (clone $base)->whereIn('status', ['Hadir', 'Tepat Waktu', 'Terlambat'])->count(),
        ];

        $query = DB::table('absensi')
            ->leftJoin('gtk', 'gtk.id', '=', 'absensi.id_gtk')
            ->leftJoin('siswa', 'siswa.id', '=', 'absensi.id_siswa')
            ->select(
                'absensi.*',
                DB::raw('COALESCE(gtk.nama, siswa.nama) as nama_lengkap'),
                DB::raw('CASE WHEN absensi.id_gtk IS NOT NULL THEN "GTK" ELSE "Siswa" END as peran')
            )
            ->where('absensi.tanggal', $tanggal);

        if ($peran === 'GTK') {
            $query->whereNotNull('absensi.id_gtk');
        } elseif ($peran === 'Siswa') {
            $query->whereNotNull('absensi.id_siswa');
        }
        if ($status !== '') {
            $query->where('absensi.status', $status);
        }
        if ($kw !== '') {
            $query->where(fn ($q) => $q->where('gtk.nama', 'like', "%{$kw}%")->orWhere('siswa.nama', 'like', "%{$kw}%"));
        }

        return view('pages.gtk.kepala_sekolah.monitoring_absensi', [
            'title' => 'Monitoring Absensi Harian',
            'tanggal' => $tanggal,
            'peran' => $peran,
            'status' => $status,
            'keyword' => $kw,
            'summary' => $summary,
            'logs' => $query->orderBy('absensi.jam', 'desc')->paginate(10)->withQueryString(),
        ]);
    }

    public function monitoringJurnal(Request $request)
    {
        $gtkList = DB::table('gtk')->orderBy('nama')->pluck('nama', 'id')->toArray();

        $query = DB::table('jurnal_mengajar')
            ->leftJoin('gtk', 'gtk.id', '=', 'jurnal_mengajar.gtk_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->select('jurnal_mengajar.*', 'gtk.nama as nama_guru', 'mata_pelajaran.nama as nama_mapel', 'kelas.nama as nama_kelas');

        if ($request->filled('gtk_id')) {
            $query->where('jurnal_mengajar.gtk_id', $request->gtk_id);
        }
        if ($request->filled('tgl_awal')) {
            $query->whereDate('jurnal_mengajar.tanggal', '>=', $request->tgl_awal);
        }
        if ($request->filled('tgl_akhir')) {
            $query->whereDate('jurnal_mengajar.tanggal', '<=', $request->tgl_akhir);
        }
        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(fn ($q) => $q->where('gtk.nama', 'like', "%{$kw}%")->orWhere('jurnal_mengajar.materi', 'like', "%{$kw}%")->orWhere('mata_pelajaran.nama', 'like', "%{$kw}%"));
        }

        return view('pages.gtk.kepala_sekolah.monitoring_jurnal', [
            'title' => 'Monitoring Jurnal Mengajar',
            'gtkList' => $gtkList,
            'jurnal' => $query->orderBy('jurnal_mengajar.tanggal', 'desc')->orderBy('jurnal_mengajar.id', 'desc')->paginate(10)->withQueryString(),
        ]);
    }
}
