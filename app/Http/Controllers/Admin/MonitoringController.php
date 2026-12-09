<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StandarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MonitoringController extends Controller
{
    public function jurnal(Request $request)
    {
        $activeYear = function_exists('active_school_year') ? active_school_year() : null;
        $activeYearId = $activeYear?->id;
        $tanggal = $request->input('tanggal') ?: $request->input('date');
        $gtkId = $request->input('gtk_id');
        $kelasId = $request->input('kelas_id');

        $query = DB::table('jurnal_mengajar')
            ->leftJoin('gtk', 'gtk.id', '=', 'jurnal_mengajar.gtk_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->when($activeYearId, fn ($q) => $q->where(fn ($sub) => $sub->where('guru_mapel.tahun_ajaran_id', $activeYearId)->orWhereNull('guru_mapel.tahun_ajaran_id')))
            ->select(
                'jurnal_mengajar.*',
                'gtk.nama as nama_guru',
                'gtk.nip as nip_guru',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas'
            );

        if (!empty($tanggal)) {
            $query->where('jurnal_mengajar.tanggal', $tanggal);
        }

        if (!empty($gtkId)) {
            $query->where('jurnal_mengajar.gtk_id', $gtkId);
        }

        if (!empty($kelasId)) {
            $query->where('guru_mapel.kelas_id', $kelasId);
        }

        $jurnal = $query
            ->orderBy('jurnal_mengajar.tanggal', 'desc')
            ->orderBy('jurnal_mengajar.id', 'desc')
            ->paginate(10)
            ->withQueryString();

        $gtkList = DB::table('gtk')->orderBy('nama', 'asc')->get();
        $kelasList = DB::table('kelas')
            ->when($activeYearId && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
            ->orderBy('nama', 'asc')
            ->get();

        return view('pages.admin.monitoring.jurnal', [
            'title' => 'Monitoring Jurnal Mengajar / Harian',
            'jurnal' => $jurnal,
            'gtkList' => $gtkList,
            'kelasList' => $kelasList,
            'tanggal' => $tanggal,
            'gtk_id' => $gtkId,
            'kelas_id' => $kelasId,
        ]);
    }

    public function jurnalExportExcel(Request $request)
    {
        $activeYearId = function_exists('active_school_year') ? active_school_year()?->id : null;
        $tanggal = $request->input('tanggal') ?: $request->input('date');
        $gtkId = $request->input('gtk_id');
        $kelasId = $request->input('kelas_id');

        $rows = DB::table('jurnal_mengajar')
            ->leftJoin('gtk', 'gtk.id', '=', 'jurnal_mengajar.gtk_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->when($activeYearId, fn ($q) => $q->where(fn ($sub) => $sub->where('guru_mapel.tahun_ajaran_id', $activeYearId)->orWhereNull('guru_mapel.tahun_ajaran_id')))
            ->select(
                'jurnal_mengajar.*',
                'gtk.nama as nama_guru',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas'
            )
            ->when(!empty($tanggal), fn ($q) => $q->where('jurnal_mengajar.tanggal', $tanggal))
            ->when(!empty($gtkId), fn ($q) => $q->where('jurnal_mengajar.gtk_id', $gtkId))
            ->when(!empty($kelasId), fn ($q) => $q->where('guru_mapel.kelas_id', $kelasId))
            ->orderBy('jurnal_mengajar.tanggal', 'desc')
            ->orderBy('jurnal_mengajar.id', 'desc')
            ->get();

        $data = [];
        foreach ($rows as $idx => $r) {
            $kehadiran = json_decode($r->kehadiran_json ?? '[]', true);
            $h = 0;
            $s = 0;
            $i = 0;
            $a = 0;
            if (is_array($kehadiran)) {
                foreach ($kehadiran as $v) {
                    $st = strtoupper((string) $v);
                    if ($st === 'H') {
                        $h++;
                    } elseif ($st === 'S') {
                        $s++;
                    } elseif ($st === 'I') {
                        $i++;
                    } elseif ($st === 'A') {
                        $a++;
                    }
                }
            }
            $ketKehadiran = "H:{$h}, S:{$s}, I:{$i}, A:{$a}";

            $data[] = [
                $idx + 1,
                format_tanggal_indo($r->tanggal),
                $r->nama_guru ?: '-',
                $r->nama_mapel ?: '-',
                $r->nama_kelas ?: '-',
                $r->materi ?? ($r->topik ?? '-'),
                $r->metode ?: '-',
                $ketKehadiran,
                $r->catatan ?? '-',
            ];
        }

        return \App\Support\ExcelHelper::download(
            'monitoring_jurnal_mengajar_' . date('YmdHis') . '.xlsx',
            ['No', 'Tanggal', 'Guru Pengampu', 'Mata Pelajaran', 'Kelas', 'Materi / Topik', 'Metode', 'Kehadiran (H/S/I/A)', 'Catatan'],
            $data,
            'Jurnal Mengajar & Harian',
            'Laporan Monitoring Jurnal Mengajar / Harian'
        );
    }

    public function jurnalExportPdf(Request $request)
    {
        $activeYearId = function_exists('active_school_year') ? active_school_year()?->id : null;
        $tanggal = $request->input('tanggal') ?: $request->input('date');
        $gtkId = $request->input('gtk_id');
        $kelasId = $request->input('kelas_id');

        $rows = DB::table('jurnal_mengajar')
            ->leftJoin('gtk', 'gtk.id', '=', 'jurnal_mengajar.gtk_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->when($activeYearId, fn ($q) => $q->where(fn ($sub) => $sub->where('guru_mapel.tahun_ajaran_id', $activeYearId)->orWhereNull('guru_mapel.tahun_ajaran_id')))
            ->select(
                'jurnal_mengajar.*',
                'gtk.nama as nama_guru',
                'gtk.nip as nip_guru',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas'
            )
            ->when(!empty($tanggal), fn ($q) => $q->where('jurnal_mengajar.tanggal', $tanggal))
            ->when(!empty($gtkId), fn ($q) => $q->where('jurnal_mengajar.gtk_id', $gtkId))
            ->when(!empty($kelasId), fn ($q) => $q->where('guru_mapel.kelas_id', $kelasId))
            ->orderBy('jurnal_mengajar.tanggal', 'desc')
            ->orderBy('jurnal_mengajar.id', 'desc')
            ->get();

        $guru = null;
        if (!empty($gtkId)) {
            $guru = DB::table('gtk')->where('id', $gtkId)->first();
        }

        // Collect absent student names
        $absentIds = [];
        foreach ($rows as $j) {
            $kehadiran = json_decode($j->kehadiran_json ?? '[]', true);
            if (is_array($kehadiran)) {
                foreach ($kehadiran as $sid => $status) {
                    if (strtoupper((string) $status) !== 'H') {
                        $absentIds[] = $sid;
                    }
                }
            }
        }

        $studentNames = [];
        if (!empty($absentIds) && Schema::hasTable('siswa')) {
            $students = DB::table('siswa')
                ->whereIn('id', array_unique($absentIds))
                ->get(['id', 'nama']);
            foreach ($students as $s) {
                $studentNames[$s->id] = $s->nama;
            }
        }

        $school = Schema::hasTable('school_identity') ? DB::table('school_identity')->first() : null;
        if ($school && empty($school->nama_kepsek) && Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan')) {
            $kepsek = DB::table('gtk_tugas')
                ->join('gtk', 'gtk.id', '=', 'gtk_tugas.gtk_id')
                ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                ->where('tugas_tambahan.nama_tugas', 'Kepala Sekolah')
                ->select('gtk.nama', 'gtk.nip')
                ->first();
            if ($kepsek) {
                $school->nama_kepsek = $kepsek->nama;
                $school->nip_kepsek = $kepsek->nip;
            }
        }

        return view('pages.admin.monitoring.jurnal_print', [
            'title' => 'Laporan Monitoring Jurnal Mengajar / Harian',
            'periode_label' => !empty($tanggal) ? format_tanggal_indo($tanggal) : 'Semua Periode',
            'jurnals' => $rows,
            'guru' => $guru,
            'student_names' => $studentNames,
            'school' => $school,
        ]);
    }

    public function jurnal_detail($id)
    {
        $item = DB::table('jurnal_mengajar')
            ->leftJoin('gtk', 'gtk.id', '=', 'jurnal_mengajar.gtk_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'jurnal_mengajar.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('jurnal_mengajar.id', $id)
            ->select(
                'jurnal_mengajar.*',
                'gtk.nama as nama_guru',
                'gtk.nip as nip_guru',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas'
            )
            ->first();

        if (!$item) {
            abort(404);
        }

        $kehadiranRaw = json_decode($item->kehadiran_json ?? '[]', true);
        $kehadiran = is_array($kehadiranRaw) ? $kehadiranRaw : [];

        $siswaList = collect();
        if (!empty($kehadiran) && Schema::hasTable('siswa')) {
            $ids = array_keys($kehadiran);
            if (!empty($ids)) {
                $siswaList = DB::table('siswa')
                    ->whereIn('id', $ids)
                    ->orderBy('nama', 'asc')
                    ->get();
            }
        }

        $counts = ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0];
        foreach ($kehadiran as $st) {
            $code = strtoupper((string) $st);
            if (isset($counts[$code])) {
                $counts[$code]++;
            }
        }

        return view('pages.admin.monitoring.jurnal_detail', [
            'title' => 'Detail Jurnal Mengajar / Harian',
            'item' => $item,
            'kehadiran' => $kehadiran,
            'siswaList' => $siswaList,
            'counts' => $counts,
        ]);
    }

    public function asesmen(Request $request)
    {
        $activeYearId = function_exists('active_school_year') ? active_school_year()?->id : null;
        $query = DB::table('penilaian_siswa')
            ->leftJoin('gtk', 'gtk.id', '=', 'penilaian_siswa.gtk_id')
            ->leftJoin('siswa', 'siswa.id', '=', 'penilaian_siswa.siswa_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'penilaian_siswa.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->when($activeYearId, fn ($q) => $q->where(fn ($sub) => $sub->where('guru_mapel.tahun_ajaran_id', $activeYearId)->orWhereNull('guru_mapel.tahun_ajaran_id')))
            ->select(
                'penilaian_siswa.*',
                'gtk.nama as nama_guru',
                'siswa.nama as nama_siswa',
                'siswa.nipd',
                'siswa.nisn',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas'
            );

        if ($request->filled('gtk_id')) {
            $query->where('penilaian_siswa.gtk_id', $request->gtk_id);
        }

        if ($request->filled('kelas_id')) {
            $query->where('guru_mapel.kelas_id', $request->kelas_id);
        }

        if ($request->filled('mapel_id')) {
            $query->where('guru_mapel.mata_pelajaran_id', $request->mapel_id);
        }

        if ($request->filled('jenis_nilai')) {
            $query->where('penilaian_siswa.jenis_nilai', $request->jenis_nilai);
        }

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(function ($q) use ($kw) {
                $q->where('siswa.nama', 'like', "%{$kw}%")
                  ->orWhere('siswa.nisn', 'like', "%{$kw}%")
                  ->orWhere('siswa.nipd', 'like', "%{$kw}%")
                  ->orWhere('mata_pelajaran.nama', 'like', "%{$kw}%")
                  ->orWhere('gtk.nama', 'like', "%{$kw}%");
            });
        }

        $asesmen = $query->orderBy('penilaian_siswa.id', 'desc')->paginate(10)->withQueryString();

        $gtkList = DB::table('gtk')->orderBy('nama', 'asc')->get(['id', 'nama']);
        $kelasList = DB::table('kelas')
            ->when($activeYearId && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
            ->orderBy('nama', 'asc')
            ->get(['id', 'nama']);
        $mapelList = DB::table('mata_pelajaran')->orderBy('nama', 'asc')->get(['id', 'nama']);
        $jenisList = DB::table('penilaian_siswa')
            ->whereNotNull('jenis_nilai')
            ->where('jenis_nilai', '!=', '')
            ->distinct()
            ->pluck('jenis_nilai')
            ->all();

        if (empty($jenisList)) {
            $jenisList = ['Tugas', 'UH', 'UTS', 'UAS', 'Formatif', 'Sumatif'];
        }

        return view('pages.admin.monitoring.asesmen', [
            'title' => 'Monitoring Asesmen & Penilaian',
            'asesmen' => $asesmen,
            'gtkList' => $gtkList,
            'kelasList' => $kelasList,
            'mapelList' => $mapelList,
            'jenisList' => $jenisList,
            'gtk_id' => $request->gtk_id,
            'kelas_id' => $request->kelas_id,
            'mapel_id' => $request->mapel_id,
            'jenis_nilai' => $request->jenis_nilai,
            'keyword' => $request->keyword,
        ]);
    }

    public function remedial(Request $request)
    {
        $activeYearId = function_exists('active_school_year') ? active_school_year()?->id : null;
        $query = DB::table('remedial_pengayaan')
            ->leftJoin('penilaian_siswa', 'penilaian_siswa.id', '=', 'remedial_pengayaan.penilaian_siswa_id')
            ->leftJoin('siswa', 'siswa.id', '=', 'penilaian_siswa.siswa_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'penilaian_siswa.gtk_id')
            ->leftJoin('guru_mapel', 'guru_mapel.id', '=', 'penilaian_siswa.guru_mapel_id')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->when($activeYearId, fn ($q) => $q->where(fn ($sub) => $sub->where('guru_mapel.tahun_ajaran_id', $activeYearId)->orWhereNull('guru_mapel.tahun_ajaran_id')))
            ->select(
                'remedial_pengayaan.*',
                'penilaian_siswa.jenis_nilai',
                'penilaian_siswa.nilai as nilai_awal',
                'siswa.nama as nama_siswa',
                'siswa.nisn',
                'siswa.nipd',
                'gtk.nama as nama_guru',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas'
            );

        if ($request->filled('gtk_id')) {
            $query->where('penilaian_siswa.gtk_id', $request->gtk_id);
        }

        if ($request->filled('jenis')) {
            $query->where('remedial_pengayaan.jenis', $request->jenis);
        }

        if ($request->filled('keyword')) {
            $kw = trim((string) $request->keyword);
            $query->where(function ($q) use ($kw) {
                $q->where('siswa.nama', 'like', "%{$kw}%")
                  ->orWhere('siswa.nisn', 'like', "%{$kw}%")
                  ->orWhere('mata_pelajaran.nama', 'like', "%{$kw}%")
                  ->orWhere('gtk.nama', 'like', "%{$kw}%");
            });
        }

        $remedial = $query->orderBy('remedial_pengayaan.id', 'desc')->paginate(10)->withQueryString();
        $gtkList = DB::table('gtk')->orderBy('nama', 'asc')->get(['id', 'nama']);

        return view('pages.admin.monitoring.remedial', [
            'title' => 'Monitoring Remedial & Pengayaan',
            'remedial' => $remedial,
            'gtkList' => $gtkList,
            'gtk_id' => $request->gtk_id,
            'jenis' => $request->jenis,
            'keyword' => $request->keyword,
        ]);
    }

    public function standar(Request $request)
    {
        $service = app(StandarService::class);
        $activeYear = function_exists('active_school_year') ? active_school_year() : null;
        $tahunAjaranId = $activeYear?->id ?? session('active_tahun_ajaran_id') ?? session('tahun_ajaran_id');
        $tahunAjaranNama = $activeYear
            ? trim(($activeYear->year ?? '') . ' - Semester ' . ($activeYear->semester ?? 'Ganjil'))
            : (session('tahun_ajaran_nama') ?? 'Semua Periode');

        $standar = $service->getAllStandar($tahunAjaranId);
        $scores = array_column($standar, 'persentase');
        $averageScore = count($scores) > 0 ? (int) round(array_sum($scores) / count($scores)) : 0;
        $overallStatus = $service->getStatus($averageScore);

        return view('pages.admin.monitoring.standar', [
            'title' => 'Monitoring 8 Standar Nasional Pendidikan',
            'standar' => $standar,
            'standars' => $standar,
            'tahun_ajaran' => $tahunAjaranId,
            'tahun_ajaran_nama' => $tahunAjaranNama,
            'averageScore' => $averageScore,
            'overallStatus' => $overallStatus,
        ]);
    }

    public function standarDetail($id)
    {
        $service = app(StandarService::class);
        $activeYear = function_exists('active_school_year') ? active_school_year() : null;
        $tahunAjaranId = $activeYear?->id ?? session('active_tahun_ajaran_id') ?? session('tahun_ajaran_id');

        $data = $service->getStandarByKeyOrId($id, $tahunAjaranId);
        if (!$data) {
            abort(404, 'Standar Nasional Pendidikan tidak ditemukan.');
        }

        return view('pages.admin.monitoring.standar_detail', [
            'title' => 'Detail ' . ($data['title'] ?? $data['nama']),
            'num' => $data['num'] ?? $id,
            'type' => $data['key'] ?? $id,
            'data' => $data,
            'standar' => $data,
            'metrics' => $data['metrics'] ?? [],
        ]);
    }

    public function standarExportPdf(Request $request)
    {
        $service = app(StandarService::class);
        $activeYear = function_exists('active_school_year') ? active_school_year() : null;
        $tahunAjaranId = $activeYear?->id ?? session('active_tahun_ajaran_id') ?? session('tahun_ajaran_id');
        $tahunAjaranNama = $activeYear
            ? trim(($activeYear->year ?? '') . ' - Semester ' . ($activeYear->semester ?? 'Ganjil'))
            : (session('tahun_ajaran_nama') ?? 'Semua Periode');

        $standar = $service->getAllStandar($tahunAjaranId);
        $school = Schema::hasTable('school_identity') ? DB::table('school_identity')->first() : null;

        return view('pages.admin.monitoring.standar_print', [
            'title' => 'Laporan Capaian 8 Standar Nasional Pendidikan',
            'standar' => $standar,
            'tahun_ajaran_id' => $tahunAjaranId,
            'tahun_ajaran_nama' => $tahunAjaranNama,
            'school' => $school,
            'date' => format_tanggal_indo(now()),
        ]);
    }

    public function export_pdf(Request $request)
    {
        return $this->standarExportPdf($request);
    }
}
