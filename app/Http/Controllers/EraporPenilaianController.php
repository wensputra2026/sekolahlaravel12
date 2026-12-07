<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ResolvesPortalContext;
use App\Services\EraporExcelService;
use App\Services\KurikulumMerdekaGradingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class EraporPenilaianController extends Controller
{
    use ResolvesPortalContext;

    public function __construct(
        private readonly KurikulumMerdekaGradingService $grading,
        private readonly EraporExcelService $excel,
    ) {
    }

    private function isAdminScope(Request $request): bool
    {
        $user = $request->user();
        if (!$user) {
            return false;
        }
        $role = strtolower((string) session('current_role', $user->role ?? ''));
        return $request->is('admin/*') && ($user->isAdmin() || in_array($role, ['tata-usaha', 'tata_usaha', 'kurikulum', 'wakasek-kurikulum', 'kepala-sekolah'], true));
    }

    private function routePrefix(Request $request): string
    {
        return $this->isAdminScope($request) ? 'admin.erapor' : 'gtk.erapor';
    }

    private function activeSemesterNumber(?object $activeYear): int
    {
        $sem = strtolower(trim((string) ($activeYear->semester ?? '')));
        return str_contains($sem, 'genap') || $sem === '2' ? 2 : 1;
    }

    private function loadAuthorizedGuruMapelList(Request $request, ?object $activeYear, bool $isAdmin, ?object $gtk, bool $applyAdminFilters = false)
    {
        $filterGtk = $applyAdminFilters && $isAdmin ? (int) $request->query('filter_gtk_id', 0) : 0;
        $filterKelas = $applyAdminFilters && $isAdmin ? (int) $request->query('filter_kelas_id', 0) : 0;
        $filterMapel = $applyAdminFilters && $isAdmin ? (int) $request->query('filter_mapel_id', 0) : 0;

        return DB::table('guru_mapel')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'guru_mapel.gtk_id')
            ->when(!$isAdmin, fn ($q) => $q->where('guru_mapel.gtk_id', $gtk->id ?? 0))
            ->when($activeYear, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $activeYear->id))
            ->when($filterGtk > 0, fn ($q) => $q->where('guru_mapel.gtk_id', $filterGtk))
            ->when($filterKelas > 0, fn ($q) => $q->where('guru_mapel.kelas_id', $filterKelas))
            ->when($filterMapel > 0, fn ($q) => $q->where('guru_mapel.mata_pelajaran_id', $filterMapel))
            ->select(
                'guru_mapel.id',
                'guru_mapel.gtk_id',
                'guru_mapel.kelas_id',
                'guru_mapel.mata_pelajaran_id',
                'guru_mapel.tahun_ajaran_id',
                'guru_mapel.kkm',
                'mata_pelajaran.nama as nama_mapel',
                'mata_pelajaran.kode as kode_mapel',
                'kelas.nama as nama_kelas',
                'kelas.tingkat',
                'gtk.nama as nama_guru'
            )
            ->orderBy('kelas.nama')
            ->orderBy('mata_pelajaran.nama')
            ->get();
    }

    private function resolveSelectedGuruMapel(Request $request, $guruMapelList): ?object
    {
        $gmId = (int) ($request->input('guru_mapel_id') ?: $request->query('guru_mapel_id', 0));
        if ($gmId > 0) {
            $found = $guruMapelList->firstWhere('id', $gmId);
            if ($found) {
                return $found;
            }
        }
        return $guruMapelList->first();
    }

    private function getSkema(object $gm, ?object $activeYear): object
    {
        $taId = $activeYear?->id ?? $gm->tahun_ajaran_id ?? null;
        $row = Schema::hasTable('penilaian_skema')
            ? DB::table('penilaian_skema')
                ->where('guru_mapel_id', $gm->id)
                ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
                ->first()
            : null;

        return $row ?: $this->grading->defaultSkema((int) ($gm->kkm ?? 75));
    }

    private function loadTpsForGm(object $gm, ?object $activeYear)
    {
        $tingkat = $this->grading->normalizeTingkat($gm->tingkat ?? $gm->nama_kelas ?? 10);
        $semester = $this->activeSemesterNumber($activeYear);
        $taId = $activeYear?->id ?? $gm->tahun_ajaran_id ?? null;

        return DB::table('tujuan_pembelajaran')
            ->where('mata_pelajaran_id', $gm->mata_pelajaran_id)
            ->where('tingkat', $tingkat)
            ->where('semester', $semester)
            ->when($taId, fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $taId)->orWhereNull('tahun_ajaran_id')))
            ->where('is_active', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    public function index(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $semesterNum = $this->activeSemesterNumber($activeYear);

        $allGuruMapelForFilters = $isAdmin
            ? $this->loadAuthorizedGuruMapelList($request, $activeYear, true, null, false)
            : collect();
        $guruMapelList = $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk, true);
        $selectedGm = $this->resolveSelectedGuruMapel($request, $guruMapelList);

        $filterGtkList = $isAdmin
            ? $allGuruMapelForFilters->filter(fn ($g) => !empty($g->gtk_id))->unique('gtk_id')->sortBy('nama_guru', SORT_NATURAL | SORT_FLAG_CASE)->values()
            : collect();
        $filterKelasList = $isAdmin
            ? $allGuruMapelForFilters->filter(fn ($g) => !empty($g->kelas_id))->unique('kelas_id')->sortBy('nama_kelas', SORT_NATURAL | SORT_FLAG_CASE)->values()
            : collect();
        $filterMapelList = $isAdmin
            ? $allGuruMapelForFilters->filter(fn ($g) => !empty($g->mata_pelajaran_id))->unique('mata_pelajaran_id')->sortBy('nama_mapel', SORT_NATURAL | SORT_FLAG_CASE)->values()
            : collect();

        $selectedFilterGtk = $isAdmin ? (int) $request->query('filter_gtk_id', 0) : 0;
        $selectedFilterKelas = $isAdmin ? (int) $request->query('filter_kelas_id', 0) : 0;
        $selectedFilterMapel = $isAdmin ? (int) $request->query('filter_mapel_id', 0) : 0;

        $activeTab = (string) $request->query('tab', 'tp');
        if (!in_array($activeTab, ['tp', 'nilai', 'olah', 'ekspor'], true)) {
            $activeTab = 'tp';
        }

        $tingkat = $selectedGm ? $this->grading->normalizeTingkat($selectedGm->tingkat ?? $selectedGm->nama_kelas ?? 10) : 10;
        $fase = $this->grading->resolveFaseFromTingkat($tingkat);
        $skema = $selectedGm ? $this->getSkema($selectedGm, $activeYear) : $this->grading->defaultSkema();
        $tps = $selectedGm ? $this->loadTpsForGm($selectedGm, $activeYear) : collect();

        $students = $selectedGm
            ? DB::table('siswa')
                ->where('id_kelas', $selectedGm->kelas_id)
                ->where('status', 'Aktif')
                ->orderBy('nama')
                ->get(['id', 'nama', 'nisn', 'nipd', 'jk'])
            : collect();

        $rawAssessments = $selectedGm
            ? DB::table('penilaian_siswa')
                ->where('guru_mapel_id', $selectedGm->id)
                ->orderByDesc('tanggal_asesmen')
                ->orderByDesc('id')
                ->get()
            : collect();

        // Build grouped assessment sessions for Tab 2
        $tpMapById = $tps->keyBy('id');
        $sessions = [];
        foreach ($rawAssessments as $a) {
            $cls = $this->grading->classifyAssessment($a->kategori ?? null, $a->teknik ?? null, $a->jenis_nilai ?? null);
            $judul = trim((string) ($a->judul_asesmen ?? '')) ?: (string) ($a->jenis_nilai ?? 'Penilaian');
            $tpId = $a->tujuan_pembelajaran_id ? (int) $a->tujuan_pembelajaran_id : 0;
            $tgl = (string) ($a->tanggal_asesmen ?? substr((string) ($a->created_at ?? ''), 0, 10));
            $key = $cls['kategori'] . '|' . $cls['teknik'] . '|' . $tpId . '|' . mb_strtolower($judul);

            if (!isset($sessions[$key])) {
                $sessions[$key] = [
                    'key' => $key,
                    'kategori' => $cls['kategori'],
                    'teknik' => $cls['teknik'],
                    'tp_id' => $tpId ?: null,
                    'tp_kode' => $tpId && isset($tpMapById[$tpId]) ? ($tpMapById[$tpId]->kode_tp ?: 'TP#' . $tpId) : null,
                    'jurnal_id' => !empty($a->jurnal_mengajar_id) ? (int) $a->jurnal_mengajar_id : null,
                    'judul' => $judul,
                    'tanggal' => $tgl,
                    'count' => 0,
                    'belum_ikut_count' => 0,
                    'susulan_count' => 0,
                    'sum' => 0.0,
                    'scores' => [],
                    'remedials' => [],
                    'statuses' => [],
                    'susulan_dates' => [],
                ];
            }

            $statusPeserta = (string) ($a->status_peserta ?? 'hadir');
            $sessions[$key]['statuses'][(int) $a->siswa_id] = $statusPeserta;
            if (!empty($a->tanggal_susulan)) {
                $sessions[$key]['susulan_dates'][(int) $a->siswa_id] = (string) $a->tanggal_susulan;
            }
            if ($statusPeserta === 'belum_ikut') {
                $sessions[$key]['belum_ikut_count']++;
            } elseif ($statusPeserta === 'susulan') {
                $sessions[$key]['susulan_count']++;
            }

            if ($a->nilai !== null) {
                $eff = $a->nilai_final !== null
                    ? (float) $a->nilai_final
                    : $this->grading->resolveEffectiveScore((float) $a->nilai, $a->nilai_remedial !== null ? (float) $a->nilai_remedial : null, (int) $skema->kktp, (string) $skema->remedial_policy);

                $sessions[$key]['count']++;
                $sessions[$key]['sum'] += $eff;
                $sessions[$key]['scores'][(int) $a->siswa_id] = (float) $a->nilai;
            }
            if ($a->nilai_remedial !== null) {
                $sessions[$key]['remedials'][(int) $a->siswa_id] = (float) $a->nilai_remedial;
            }
        }
        $assessmentSessions = collect(array_values($sessions))->map(function ($s) {
            $s['avg'] = $s['count'] > 0 ? round($s['sum'] / $s['count'], 1) : 0;
            return $s;
        });

        // Pre-fill context when redirected from Jurnal Mengajar ("Input Nilai Pertemuan Ini")
        $prefillJurnalId = (int) $request->query('jurnal_id', 0);
        $prefillJurnal = ($selectedGm && $prefillJurnalId > 0)
            ? DB::table('jurnal_mengajar')
                ->where('id', $prefillJurnalId)
                ->where('guru_mapel_id', $selectedGm->id)
                ->first()
            : null;
        $initialTanggal = (string) ($request->query('tanggal') ?: ($prefillJurnal?->tanggal ?: now()->toDateString()));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $initialTanggal)) {
            $initialTanggal = now()->toDateString();
        }
        $initialTpId = (int) ($request->query('tp_id') ?: ($prefillJurnal?->tujuan_pembelajaran_id ?? 0));
        $initialJudul = $prefillJurnal ? ('Asesmen: ' . Str::limit(trim((string) $prefillJurnal->materi), 80)) : '';

        $jurnalsForGm = $selectedGm
            ? DB::table('jurnal_mengajar')
                ->where('guru_mapel_id', $selectedGm->id)
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->limit(40)
                ->get(['id', 'tanggal', 'materi', 'metode', 'jam_mulai', 'jam_selesai', 'tujuan_pembelajaran_id', 'kehadiran_json'])
            : collect();

        $initialAttendanceContext = $selectedGm
            ? $this->buildAttendanceContextForDate($selectedGm, $students, $initialTanggal)
            : ['is_weekend' => false, 'guru_status' => '-', 'jurnal' => null, 'warnings' => [], 'students' => []];

        $processSummary = $selectedGm
            ? $this->buildLearningProcessSummary($selectedGm, $students, $rawAssessments, $assessmentSessions, $skema)
            : null;

        // Load rapor_nilai_akhir rows & validate against official e-Rapor rule
        $taId = $activeYear?->id ?? $selectedGm?->tahun_ajaran_id ?? null;
        $raporMap = $selectedGm
            ? DB::table('rapor_nilai_akhir')
                ->where('guru_mapel_id', $selectedGm->id)
                ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
                ->get()
                ->keyBy('siswa_id')
            : collect();

        $raporValidCount = 0;
        $raporValidatedCount = 0;
        $raporCheckBySiswa = [];
        foreach ($students as $st) {
            $rec = $raporMap->get($st->id);
            $marks = $rec && !empty($rec->tp_capaian_json) ? (json_decode($rec->tp_capaian_json, true) ?: []) : [];
            $chk = $this->grading->validateEraporRowRule($rec?->nilai_akhir !== null ? (int) $rec->nilai_akhir : null, $marks);
            $raporCheckBySiswa[$st->id] = $chk + [
                'marks' => $marks,
                'is_validated' => (bool) ($rec?->is_validated ?? false),
            ];
            if ($chk['valid']) {
                $raporValidCount++;
            }
            if (!empty($rec?->is_validated)) {
                $raporValidatedCount++;
            }
        }

        // Load uploaded official e-Rapor templates (Nilai & TP)
        $nilaiTemplate = $selectedGm
            ? DB::table('erapor_templates')
                ->where('template_type', 'nilai')
                ->where('guru_mapel_id', $selectedGm->id)
                ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
                ->orderByDesc('id')
                ->first()
            : null;

        $tpTemplate = $selectedGm
            ? DB::table('erapor_templates')
                ->where('template_type', 'tp')
                ->where('mata_pelajaran_id', $selectedGm->mata_pelajaran_id)
                ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
                ->orderByDesc('id')
                ->first()
            : null;

        $templateMatchSummary = null;
        if ($nilaiTemplate && !empty($nilaiTemplate->students_meta_json)) {
            $tplStudents = json_decode($nilaiTemplate->students_meta_json, true) ?: [];
            $tplTps = json_decode((string) ($nilaiTemplate->tp_meta_json ?? '[]'), true) ?: [];
            $nisnSet = $students->map(fn ($s) => $this->excel->normalizeNisn($s->nisn))->filter()->flip()->all();
            $nameSet = $students->map(fn ($s) => $this->excel->normalizeName($s->nama))->filter()->flip()->all();
            $matched = 0;
            $missing = [];
            foreach ($tplStudents as $ts) {
                $nk = $this->excel->normalizeNisn($ts['nisn'] ?? '');
                $nm = $this->excel->normalizeName($ts['nama'] ?? '');
                if (($nk !== '' && isset($nisnSet[$nk])) || ($nm !== '' && isset($nameSet[$nm]))) {
                    $matched++;
                } else {
                    $missing[] = ($ts['nama'] ?? '-') . ' (' . ($ts['nisn'] ?? '-') . ')';
                }
            }
            $templateMatchSummary = [
                'total_tpl_students' => count($tplStudents),
                'matched_students' => $matched,
                'missing_students' => $missing,
                'tpl_tps' => $tplTps,
            ];
        }

        return view('pages.erapor.index', [
            'title' => 'Pengolahan Nilai Kurikulum Merdeka & Ekspor e-Rapor',
            'isAdmin' => $isAdmin,
            'routePrefix' => $this->routePrefix($request),
            'activeYear' => $activeYear,
            'semesterNum' => $semesterNum,
            'guruMapelList' => $guruMapelList,
            'filterGtkList' => $filterGtkList,
            'filterKelasList' => $filterKelasList,
            'filterMapelList' => $filterMapelList,
            'selectedFilterGtk' => $selectedFilterGtk,
            'selectedFilterKelas' => $selectedFilterKelas,
            'selectedFilterMapel' => $selectedFilterMapel,
            'selectedGm' => $selectedGm,
            'activeTab' => $activeTab,
            'tingkat' => $tingkat,
            'fase' => $fase,
            'skema' => $skema,
            'tps' => $tps,
            'students' => $students,
            'assessmentSessions' => $assessmentSessions,
            'raporMap' => $raporMap,
            'raporCheckBySiswa' => $raporCheckBySiswa,
            'raporValidCount' => $raporValidCount,
            'raporValidatedCount' => $raporValidatedCount,
            'nilaiTemplate' => $nilaiTemplate,
            'tpTemplate' => $tpTemplate,
            'templateMatchSummary' => $templateMatchSummary,
            'jurnalsForGm' => $jurnalsForGm,
            'initialTanggal' => $initialTanggal,
            'initialJurnalId' => $prefillJurnal?->id ? (int) $prefillJurnal->id : 0,
            'initialTpId' => $initialTpId,
            'initialJudul' => $initialJudul,
            'initialAttendanceContext' => $initialAttendanceContext,
            'processSummary' => $processSummary,
            'kategoriLabels' => KurikulumMerdekaGradingService::KATEGORI_LABELS,
            'teknikLabels' => KurikulumMerdekaGradingService::TEKNIK_LABELS,
        ]);
    }

    public function storeTp(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Pilih kelas & mata pelajaran terlebih dahulu.');
        }

        $v = $request->validate([
            'tp_id' => 'nullable|integer',
            'tingkat' => 'required|in:10,11,12',
            'semester' => 'required|in:1,2',
            'kode_tp' => 'nullable|string|max:30',
            'deskripsi' => 'required|string|max:100',
        ], [
            'deskripsi.required' => 'Deskripsi Tujuan Pembelajaran wajib diisi.',
            'deskripsi.max' => 'Deskripsi TP maksimal 100 karakter sesuai aturan validasi resmi e-Rapor SMA.',
        ]);

        $tingkat = (int) $v['tingkat'];
        $fase = $this->grading->resolveFaseFromTingkat($tingkat);
        $semester = (int) $v['semester'];
        $taId = $activeYear?->id ?? $gm->tahun_ajaran_id ?? null;
        $desc = trim(preg_replace('/\s+/u', ' ', (string) $v['deskripsi']));

        if (mb_strlen($desc) > 100) {
            return back()->withInput()->with('error', 'Deskripsi TP melebihi batas maksimal 100 karakter e-Rapor.');
        }

        if (!empty($v['tp_id'])) {
            DB::table('tujuan_pembelajaran')
                ->where('id', (int) $v['tp_id'])
                ->where('mata_pelajaran_id', $gm->mata_pelajaran_id)
                ->update([
                    'tingkat' => $tingkat,
                    'fase' => $fase,
                    'semester' => $semester,
                    'kode_tp' => trim((string) ($v['kode_tp'] ?? '')) ?: null,
                    'deskripsi' => $desc,
                    'updated_at' => now(),
                ]);
            $msg = 'Tujuan Pembelajaran berhasil diperbarui.';
        } else {
            $nextUrutan = ((int) DB::table('tujuan_pembelajaran')
                ->where('mata_pelajaran_id', $gm->mata_pelajaran_id)
                ->where('tingkat', $tingkat)
                ->where('semester', $semester)
                ->max('urutan')) + 1;

            $kodeTp = trim((string) ($v['kode_tp'] ?? ''));
            if ($kodeTp === '') {
                $kodeTp = 'TP.' . $tingkat . $semester . $nextUrutan;
            }

            DB::table('tujuan_pembelajaran')->insert([
                'tahun_ajaran_id' => $taId,
                'mata_pelajaran_id' => $gm->mata_pelajaran_id,
                'gtk_id' => $gm->gtk_id,
                'tingkat' => $tingkat,
                'fase' => $fase,
                'semester' => $semester,
                'kode_tp' => $kodeTp,
                'deskripsi' => $desc,
                'urutan' => $nextUrutan,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $msg = 'Tujuan Pembelajaran berhasil ditambahkan.';
        }

        return redirect()->route($this->routePrefix($request) . '.index', [
            'guru_mapel_id' => $gm->id,
            'tab' => 'tp',
        ])->with('success', $msg);
    }

    public function deleteTp(Request $request, int $id)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Akses ditolak.');
        }

        DB::table('tujuan_pembelajaran')
            ->where('id', $id)
            ->where('mata_pelajaran_id', $gm->mata_pelajaran_id)
            ->delete();

        return redirect()->route($this->routePrefix($request) . '.index', [
            'guru_mapel_id' => $gm->id,
            'tab' => 'tp',
        ])->with('success', 'Tujuan Pembelajaran berhasil dihapus.');
    }

    public function saveSkema(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Pilih kelas & mata pelajaran terlebih dahulu.');
        }

        $v = $request->validate([
            'kktp' => 'required|integer|min:50|max:95',
            'mode_hitung' => 'required|in:rata_rata,pembobotan',
            'bobot_sumatif' => 'required|integer|min:0|max:100',
            'bobot_sts' => 'required|integer|min:0|max:100',
            'bobot_sas' => 'required|integer|min:0|max:100',
            'include_sts' => 'nullable|boolean',
            'remedial_policy' => 'required|in:terbaik,maks_kktp',
        ]);

        $includeSts = $request->boolean('include_sts');
        $bSum = (int) $v['bobot_sumatif'];
        $bSts = $includeSts ? (int) $v['bobot_sts'] : 0;
        $bSas = (int) $v['bobot_sas'];

        if ($v['mode_hitung'] === 'pembobotan' && ($bSum + $bSts + $bSas) !== 100) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'nilai',
            ])->with('error', 'Total bobot (Sumatif LM + STS + SAS) harus tepat 100%.');
        }

        $taId = $activeYear?->id ?? $gm->tahun_ajaran_id ?? null;
        DB::table('penilaian_skema')->updateOrInsert(
            ['tahun_ajaran_id' => $taId, 'guru_mapel_id' => $gm->id],
            [
                'kktp' => (int) $v['kktp'],
                'mode_hitung' => $v['mode_hitung'],
                'bobot_sumatif' => $bSum,
                'bobot_sts' => $bSts,
                'bobot_sas' => $bSas,
                'include_sts' => $includeSts,
                'remedial_policy' => $v['remedial_policy'],
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        DB::table('guru_mapel')->where('id', $gm->id)->update(['kkm' => (int) $v['kktp'], 'updated_at' => now()]);

        return redirect()->route($this->routePrefix($request) . '.index', [
            'guru_mapel_id' => $gm->id,
            'tab' => 'nilai',
        ])->with('success', 'Skema KKTP & rumus pengolahan nilai Kurikulum Merdeka berhasil disimpan.');
    }

    public function storeBulkAssessment(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Pilih kelas & mata pelajaran terlebih dahulu.');
        }

        $v = $request->validate([
            'kategori' => 'required|in:formatif,sumatif_lm,sts,sas',
            'teknik' => 'required|in:tes_tertulis,praktik,proyek,produk,portofolio,tugas,kuis,observasi',
            'tujuan_pembelajaran_id' => 'nullable|integer',
            'jurnal_mengajar_id' => 'nullable|integer',
            'judul_asesmen' => 'required|string|max:160',
            'tanggal_asesmen' => 'nullable|date',
            'scores' => 'nullable|array',
            'remedials' => 'nullable|array',
            'status_peserta' => 'nullable|array',
            'tanggal_susulan' => 'nullable|array',
        ]);

        $skema = $this->getSkema($gm, $activeYear);
        $judul = trim((string) $v['judul_asesmen']);
        $kategori = $v['kategori'];
        $teknik = $v['teknik'];
        $tpId = !empty($v['tujuan_pembelajaran_id']) ? (int) $v['tujuan_pembelajaran_id'] : null;
        $jurnalId = !empty($v['jurnal_mengajar_id']) ? (int) $v['jurnal_mengajar_id'] : null;
        $tanggal = $v['tanggal_asesmen'] ?: now()->toDateString();

        // Enforce 5-day school week on assessment date (Mon–Fri)
        if (\Carbon\Carbon::parse($tanggal)->isWeekend()) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'nilai',
                'tanggal' => $tanggal,
            ])->with('error', 'Tanggal asesmen (' . $tanggal . ') jatuh pada hari libur akhir pekan (Sabtu/Minggu). Sekolah menerapkan 5 hari kerja (Senin–Jumat), silakan pilih tanggal hari efektif.');
        }

        // Auto-link matching Jurnal Mengajar on the same date if not manually picked
        if (!$jurnalId) {
            $autoJurnal = DB::table('jurnal_mengajar')
                ->where('guru_mapel_id', $gm->id)
                ->where('tanggal', $tanggal)
                ->orderByDesc('id')
                ->first(['id']);
            if ($autoJurnal) {
                $jurnalId = (int) $autoJurnal->id;
            }
        }

        $legacyJenis = match ($kategori) {
            'formatif' => 'Formatif',
            'sts' => 'STS',
            'sas' => 'SAS',
            default => ucfirst(str_replace('_', ' ', $teknik)),
        };

        $validStudentIds = DB::table('siswa')
            ->where('id_kelas', $gm->kelas_id)
            ->where('status', 'Aktif')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
        $validSet = array_flip($validStudentIds);

        $saved = 0;
        $belumIkutCount = 0;
        $scores = $request->input('scores', []);
        $remedials = $request->input('remedials', []);
        $statuses = $request->input('status_peserta', []);
        $susulanDates = $request->input('tanggal_susulan', []);
        $hasProcessCols = Schema::hasColumn('penilaian_siswa', 'status_peserta');

        foreach ($validStudentIds as $sid) {
            $rawVal = $scores[$sid] ?? $scores[(string) $sid] ?? null;
            $remRaw = $remedials[$sid] ?? $remedials[(string) $sid] ?? null;
            $stRaw = strtolower(trim((string) ($statuses[$sid] ?? $statuses[(string) $sid] ?? 'hadir')));
            if (!in_array($stRaw, ['hadir', 'susulan', 'belum_ikut'], true)) {
                $stRaw = 'hadir';
            }
            $susulanTglRaw = trim((string) ($susulanDates[$sid] ?? $susulanDates[(string) $sid] ?? ''));
            $susulanTgl = ($susulanTglRaw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $susulanTglRaw)) ? $susulanTglRaw : null;

            $hasScore = ($rawVal !== null && $rawVal !== '' && is_numeric($rawVal));
            if (!$hasScore && $stRaw !== 'belum_ikut') {
                continue;
            }

            if (!$hasScore && $stRaw === 'belum_ikut') {
                $score = null;
                $remScore = null;
                $finalScore = null;
                $belumIkutCount++;
            } else {
                $score = max(0.0, min(100.0, (float) $rawVal));
                $remScore = ($remRaw !== null && $remRaw !== '' && is_numeric($remRaw)) ? max(0.0, min(100.0, (float) $remRaw)) : null;
                $finalScore = $this->grading->resolveEffectiveScore($score, $remScore, (int) $skema->kktp, (string) $skema->remedial_policy);
                if ($stRaw === 'belum_ikut') {
                    // Teacher typed a score for a previously absent student -> treat as susulan
                    $stRaw = 'susulan';
                }
                if ($stRaw === 'susulan' && !$susulanTgl) {
                    $susulanTgl = now()->toDateString();
                }
            }

            $existing = DB::table('penilaian_siswa')
                ->where('guru_mapel_id', $gm->id)
                ->where('siswa_id', $sid)
                ->where('kategori', $kategori)
                ->where('judul_asesmen', $judul)
                ->first();

            $payload = [
                'gtk_id' => $gm->gtk_id,
                'jenis_nilai' => $legacyJenis,
                'kategori' => $kategori,
                'teknik' => $teknik,
                'tujuan_pembelajaran_id' => $tpId,
                'judul_asesmen' => $judul,
                'tanggal_asesmen' => $tanggal,
                'nilai' => $score,
                'nilai_remedial' => $remScore,
                'nilai_final' => $finalScore,
                'updated_at' => now(),
            ];
            if ($hasProcessCols) {
                $payload['jurnal_mengajar_id'] = $jurnalId;
                $payload['status_peserta'] = $stRaw;
                $payload['tanggal_susulan'] = $stRaw === 'susulan' ? $susulanTgl : null;
            }

            if ($existing) {
                DB::table('penilaian_siswa')->where('id', $existing->id)->update($payload);
            } else {
                DB::table('penilaian_siswa')->insert($payload + [
                    'guru_mapel_id' => $gm->id,
                    'siswa_id' => $sid,
                    'created_at' => now(),
                ]);
            }
            $saved++;
        }

        // Automatically recalculate final rapor summary after daily grades saved
        if ($saved > 0) {
            $this->runRecalculation($gm, $activeYear, false);
        }

        $msg = "Berhasil menyimpan sesi \"{$judul}\" ({$tanggal}) untuk {$saved} siswa";
        if ($belumIkutCount > 0) {
            $msg .= " (termasuk {$belumIkutCount} siswa ditandai Belum Ikut / Perlu Susulan)";
        }
        $msg .= ' & memperbarui kalkulasi Nilai Akhir.';

        return redirect()->route($this->routePrefix($request) . '.index', [
            'guru_mapel_id' => $gm->id,
            'tab' => 'nilai',
        ])->with('success', $msg);
    }

    public function deleteAssessmentSession(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Akses ditolak.');
        }

        $judul = trim((string) $request->input('judul_asesmen', ''));
        $kategori = trim((string) $request->input('kategori', ''));

        $q = DB::table('penilaian_siswa')->where('guru_mapel_id', $gm->id);
        if ($judul !== '') {
            $q->where(fn ($sub) => $sub->where('judul_asesmen', $judul)->orWhere('jenis_nilai', $judul));
        }
        if ($kategori !== '') {
            $q->where(fn ($sub) => $sub->where('kategori', $kategori)->orWhereNull('kategori'));
        }
        $deleted = $q->delete();

        $this->runRecalculation($gm, $activeYear, false);

        return redirect()->route($this->routePrefix($request) . '.index', [
            'guru_mapel_id' => $gm->id,
            'tab' => 'nilai',
        ])->with('success', "Sesi penilaian \"{$judul}\" ({$deleted} baris nilai) berhasil dihapus.");
    }

    public function downloadDailyTemplate(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Pilih kelas & mata pelajaran terlebih dahulu.');
        }

        $skema = $this->getSkema($gm, $activeYear);
        $tps = $this->loadTpsForGm($gm, $activeYear);
        $students = DB::table('siswa')
            ->where('id_kelas', $gm->kelas_id)
            ->where('status', 'Aktif')
            ->orderBy('nama')
            ->get(['id', 'nisn', 'nama']);

        // Pre-fill existing scores & dates into matching template columns so teacher can continue seamlessly
        $existingScores = [];
        $existingDates = [];
        $rawGrades = DB::table('penilaian_siswa')
            ->where('guru_mapel_id', $gm->id)
            ->orderBy('id')
            ->get();

        foreach ($rawGrades as $g) {
            $cls = $this->grading->classifyAssessment($g->kategori ?? null, $g->teknik ?? null, $g->jenis_nilai ?? null);
            $tpId = !empty($g->tujuan_pembelajaran_id) ? (int) $g->tujuan_pembelajaran_id : 0;
            $key = $cls['kategori'] . '|' . $cls['teknik'] . '|' . $tpId;
            $altKey = $cls['kategori'] . '|tes_tertulis|' . $tpId;
            $entry = [
                'nilai' => $g->nilai !== null ? (float) $g->nilai : null,
                'remedial' => $g->nilai_remedial !== null ? (float) $g->nilai_remedial : null,
            ];
            $existingScores[$key][(int) $g->siswa_id] = $entry;
            if (!isset($existingScores[$altKey][(int) $g->siswa_id])) {
                $existingScores[$altKey][(int) $g->siswa_id] = $entry;
            }
            if (!empty($g->tanggal_asesmen)) {
                $existingDates[$key] = (string) $g->tanggal_asesmen;
                if (!isset($existingDates[$altKey])) {
                    $existingDates[$altKey] = (string) $g->tanggal_asesmen;
                }
            }
        }

        $taLabel = $activeYear ? (($activeYear->year ?? $activeYear->tahun ?? '-') . ' ' . ($activeYear->semester ?? '')) : '-';
        $outDir = storage_path('app/private/erapor_exports');
        if (!is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }
        $tmpOut = $outDir . DIRECTORY_SEPARATOR . 'template_nilai_harian_' . $gm->id . '_' . time() . '.xlsx';

        $this->excel->generateDailyGradesTemplate($tmpOut, [
            'kelas' => (string) ($gm->nama_kelas ?? '-'),
            'mapel' => (string) ($gm->nama_mapel ?? '-'),
            'tahun_ajaran' => trim($taLabel),
            'kktp' => (int) ($skema->kktp ?? 75),
            'include_sts' => (bool) ($skema->include_sts ?? true),
            'tps' => $tps->map(fn ($t) => [
                'id' => (int) $t->id,
                'kode_tp' => (string) ($t->kode_tp ?? ''),
                'tingkat' => (int) ($t->tingkat ?? 10),
                'fase' => (string) ($t->fase ?? 'E'),
                'semester' => (int) ($t->semester ?? 1),
                'deskripsi' => (string) ($t->deskripsi ?? ''),
            ])->all(),
            'students' => $students->map(fn ($s) => [
                'id' => (int) $s->id,
                'nisn' => (string) ($s->nisn ?? ''),
                'nama' => (string) ($s->nama ?? ''),
            ])->all(),
            'existing_scores' => $existingScores,
            'existing_dates' => $existingDates,
        ]);

        $downloadName = 'Template_Nilai_Harian_' . Str::slug((string) ($gm->nama_kelas ?? 'kelas')) . '_' . Str::slug((string) ($gm->nama_mapel ?? 'mapel')) . '.xlsx';

        return response()->download($tmpOut, $downloadName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ])->deleteFileAfterSend(true);
    }

    public function importDailyExcel(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Pilih kelas & mata pelajaran terlebih dahulu.');
        }

        $request->validate([
            'daily_excel_file' => 'required|file|extensions:xlsx,xls|max:10240',
        ], [
            'daily_excel_file.required' => 'Pilih file Excel Template Nilai Harian terlebih dahulu.',
            'daily_excel_file.extensions' => 'File import nilai harian harus berformat Excel (.xlsx / .xls).',
        ]);

        try {
            $parsed = $this->excel->parseDailyGradesImport($request->file('daily_excel_file')->getRealPath());
        } catch (\Throwable $e) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'nilai',
            ])->with('error', 'Gagal membaca file Excel nilai harian: ' . $e->getMessage());
        }

        $skema = $this->getSkema($gm, $activeYear);
        $validTpIds = $this->loadTpsForGm($gm, $activeYear)->pluck('id')->map(fn ($id) => (int) $id)->flip()->all();

        $students = DB::table('siswa')
            ->where('id_kelas', $gm->kelas_id)
            ->where('status', 'Aktif')
            ->get(['id', 'nisn', 'nama']);

        $byNisn = [];
        $byNisnTrimmed = [];
        $byName = [];
        foreach ($students as $st) {
            $nk = $this->excel->normalizeNisn($st->nisn);
            if ($nk !== '') {
                $byNisn[$nk] = (int) $st->id;
                $trimmed = ltrim($nk, '0');
                if ($trimmed !== '') {
                    $byNisnTrimmed[$trimmed] = (int) $st->id;
                }
            }
            $nm = $this->excel->normalizeName($st->nama);
            if ($nm !== '') {
                $byName[$nm] = (int) $st->id;
            }
        }

        $savedCells = 0;
        $remedialCells = 0;
        $belumIkutCells = 0;
        $touchedStudents = [];
        $activeSessions = 0;
        $today = now()->toDateString();
        $hasProcessCols = Schema::hasColumn('penilaian_siswa', 'status_peserta');

        // Pre-index Jurnal Mengajar by tanggal so Excel imports auto-link to real class journals on the same date
        $jurnalByDate = DB::table('jurnal_mengajar')
            ->where('guru_mapel_id', $gm->id)
            ->orderByDesc('id')
            ->get(['id', 'tanggal'])
            ->keyBy('tanggal');

        DB::transaction(function () use (
            $parsed, $validTpIds, $gm, $skema, $byNisn, $byNisnTrimmed, $byName, $today, $hasProcessCols, $jurnalByDate,
            &$savedCells, &$remedialCells, &$belumIkutCells, &$touchedStudents, &$activeSessions
        ) {
            foreach ($parsed['assessments'] as $asm) {
                if (empty($asm['rows'])) {
                    continue;
                }
                $activeSessions++;
                $kategori = (string) $asm['kategori'];
                $teknik = (string) $asm['teknik'];
                $tpId = (!empty($asm['tp_id']) && isset($validTpIds[(int) $asm['tp_id']])) ? (int) $asm['tp_id'] : null;
                $judul = (string) $asm['judul'];
                $colTanggal = !empty($asm['tanggal']) ? (string) $asm['tanggal'] : null;

                $legacyJenis = match ($kategori) {
                    'formatif' => 'Formatif',
                    'sts' => 'STS',
                    'sas' => 'SAS',
                    default => ucfirst(str_replace('_', ' ', $teknik)),
                };

                foreach ($asm['rows'] as $row) {
                    $nk = $this->excel->normalizeNisn($row['nisn'] ?? '');
                    $nkTrim = ltrim($nk, '0');
                    $nm = $this->excel->normalizeName($row['nama'] ?? '');
                    $sid = null;
                    if ($nk !== '' && isset($byNisn[$nk])) {
                        $sid = $byNisn[$nk];
                    } elseif ($nkTrim !== '' && isset($byNisnTrimmed[$nkTrim])) {
                        $sid = $byNisnTrimmed[$nkTrim];
                    } elseif ($nm !== '' && isset($byName[$nm])) {
                        $sid = $byName[$nm];
                    }
                    if (!$sid) {
                        continue;
                    }

                    $existing = DB::table('penilaian_siswa')
                        ->where('guru_mapel_id', $gm->id)
                        ->where('siswa_id', $sid)
                        ->where('kategori', $kategori)
                        ->where('judul_asesmen', $judul)
                        ->first();

                    $rowStatus = $row['status_peserta'] ?? null;
                    $resolvedDate = $colTanggal ?: ($existing?->tanggal_asesmen ?: $today);
                    $linkedJurnalId = $jurnalByDate->get($resolvedDate)?->id ?? ($existing?->jurnal_mengajar_id ?? null);

                    if ($row['nilai'] === null && $rowStatus === 'belum_ikut') {
                        $payload = [
                            'gtk_id' => $gm->gtk_id,
                            'jenis_nilai' => $legacyJenis,
                            'kategori' => $kategori,
                            'teknik' => $teknik,
                            'tujuan_pembelajaran_id' => $tpId ?? ($existing?->tujuan_pembelajaran_id),
                            'judul_asesmen' => $judul,
                            'tanggal_asesmen' => $resolvedDate,
                            'nilai' => null,
                            'nilai_remedial' => null,
                            'nilai_final' => null,
                            'updated_at' => now(),
                        ];
                        if ($hasProcessCols) {
                            $payload['jurnal_mengajar_id'] = $linkedJurnalId;
                            $payload['status_peserta'] = 'belum_ikut';
                            $payload['tanggal_susulan'] = null;
                        }
                        if ($existing) {
                            DB::table('penilaian_siswa')->where('id', $existing->id)->update($payload);
                        } else {
                            DB::table('penilaian_siswa')->insert($payload + [
                                'guru_mapel_id' => $gm->id,
                                'siswa_id' => $sid,
                                'created_at' => now(),
                            ]);
                        }
                        $belumIkutCells++;
                        $savedCells++;
                        $touchedStudents[$sid] = true;
                        continue;
                    }

                    $rawScore = $row['nilai'] !== null ? (float) $row['nilai'] : ($existing && $existing->nilai !== null ? (float) $existing->nilai : null);
                    if ($rawScore === null) {
                        continue;
                    }
                    $remScore = $row['remedial'] !== null ? (float) $row['remedial'] : ($existing && $existing->nilai_remedial !== null ? (float) $existing->nilai_remedial : null);
                    if ($row['remedial'] !== null) {
                        $remedialCells++;
                    }

                    $finalScore = $this->grading->resolveEffectiveScore($rawScore, $remScore, (int) $skema->kktp, (string) $skema->remedial_policy);

                    $payload = [
                        'gtk_id' => $gm->gtk_id,
                        'jenis_nilai' => $legacyJenis,
                        'kategori' => $kategori,
                        'teknik' => $teknik,
                        'tujuan_pembelajaran_id' => $tpId ?? ($existing?->tujuan_pembelajaran_id),
                        'judul_asesmen' => $judul,
                        'tanggal_asesmen' => $resolvedDate,
                        'nilai' => $rawScore,
                        'nilai_remedial' => $remScore,
                        'nilai_final' => $finalScore,
                        'updated_at' => now(),
                    ];
                    if ($hasProcessCols) {
                        $payload['jurnal_mengajar_id'] = $linkedJurnalId;
                        $payload['status_peserta'] = ($existing && ($existing->status_peserta ?? '') === 'belum_ikut') ? 'susulan' : ($existing?->status_peserta ?: 'hadir');
                        $payload['tanggal_susulan'] = $payload['status_peserta'] === 'susulan' ? ($existing?->tanggal_susulan ?: $today) : null;
                    }

                    if ($existing) {
                        DB::table('penilaian_siswa')->where('id', $existing->id)->update($payload);
                    } else {
                        DB::table('penilaian_siswa')->insert($payload + [
                            'guru_mapel_id' => $gm->id,
                            'siswa_id' => $sid,
                            'created_at' => now(),
                        ]);
                    }

                    $savedCells++;
                    $touchedStudents[$sid] = true;
                }
            }
        });

        if ($savedCells === 0) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'nilai',
            ])->with('error', 'Tidak ada nilai yang berhasil diimpor. Pastikan minimal satu kolom nilai diisi angka 0–100 (atau S/I/A/Belum) dan NISN/Nama siswa sesuai.');
        }

        $this->runRecalculation($gm, $activeYear, false);

        $studentCount = count($touchedStudents);
        $extra = $belumIkutCells > 0 ? ", {$belumIkutCells} belum ikut/susulan" : '';
        return redirect()->route($this->routePrefix($request) . '.index', [
            'guru_mapel_id' => $gm->id,
            'tab' => 'nilai',
        ])->with('success', "Import Excel berhasil! {$savedCells} entri ({$activeSessions} kolom penilaian, {$remedialCells} remedial{$extra}) untuk {$studentCount} siswa tersimpan & Nilai Akhir otomatis dihitung ulang.");
    }

    public function recalculateRapor(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Pilih kelas & mata pelajaran terlebih dahulu.');
        }

        $resetManual = $request->boolean('reset_manual_tp');
        $count = $this->runRecalculation($gm, $activeYear, $resetManual);

        return redirect()->route($this->routePrefix($request) . '.index', [
            'guru_mapel_id' => $gm->id,
            'tab' => 'olah',
        ])->with('success', "Nilai Akhir & saran T/R ketercapaian TP untuk {$count} siswa berhasil dihitung ulang sesuai Kurikulum Merdeka.");
    }

    public function saveRaporOverrides(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Pilih kelas & mata pelajaran terlebih dahulu.');
        }

        $action = (string) $request->input('action', 'save'); // save | validate | unlock
        $taId = $activeYear?->id ?? $gm->tahun_ajaran_id ?? null;
        $tps = $this->loadTpsForGm($gm, $activeYear);
        $tpTextById = $tps->pluck('deskripsi', 'id')->all();

        $nilaiInputs = $request->input('nilai_akhir', []);
        $tpInputs = $request->input('tp_capaian', []);

        $students = DB::table('siswa')
            ->where('id_kelas', $gm->kelas_id)
            ->where('status', 'Aktif')
            ->get(['id', 'nama']);

        $invalidNames = [];
        $updated = 0;

        foreach ($students as $st) {
            $sid = (int) $st->id;
            $rawNilai = $nilaiInputs[$sid] ?? null;
            $nilaiAkhir = ($rawNilai !== null && $rawNilai !== '') ? max(1, min(100, (int) round((float) $rawNilai))) : null;

            $marks = [];
            foreach ($tps as $tp) {
                $m = strtoupper(trim((string) ($tpInputs[$sid][$tp->id] ?? '')));
                $marks[(string) $tp->id] = in_array($m, ['T', 'R'], true) ? $m : '';
            }

            $chk = $this->grading->validateEraporRowRule($nilaiAkhir, $marks);
            $descs = $this->grading->buildDescriptions($nilaiAkhir, $marks, $tpTextById);

            if ($action === 'validate' && $nilaiAkhir !== null && !$chk['valid']) {
                $invalidNames[] = $st->nama . ' (' . $chk['reason'] . ')';
            }

            $existing = DB::table('rapor_nilai_akhir')
                ->where('guru_mapel_id', $gm->id)
                ->where('siswa_id', $sid)
                ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
                ->first();

            $isValidated = match ($action) {
                'validate' => $chk['valid'],
                'unlock' => false,
                default => (bool) ($existing?->is_validated ?? false),
            };

            DB::table('rapor_nilai_akhir')->updateOrInsert(
                ['guru_mapel_id' => $gm->id, 'siswa_id' => $sid, 'tahun_ajaran_id' => $taId],
                [
                    'kelas_id' => $gm->kelas_id,
                    'mata_pelajaran_id' => $gm->mata_pelajaran_id,
                    'gtk_id' => $gm->gtk_id,
                    'nilai_akhir' => $nilaiAkhir,
                    'tp_capaian_json' => json_encode($marks, JSON_UNESCAPED_UNICODE),
                    'deskripsi_tertinggi' => $descs['deskripsi_tertinggi'],
                    'deskripsi_terendah' => $descs['deskripsi_terendah'],
                    'is_validated' => $isValidated,
                    'validated_at' => $isValidated ? now() : null,
                    'validated_by' => $isValidated ? auth()->id() : null,
                    'updated_at' => now(),
                    'created_at' => $existing?->created_at ?? now(),
                ]
            );
            $updated++;
        }

        $redirect = redirect()->route($this->routePrefix($request) . '.index', [
            'guru_mapel_id' => $gm->id,
            'tab' => $action === 'validate' && empty($invalidNames) ? 'ekspor' : 'olah',
        ]);

        if (!empty($invalidNames)) {
            return $redirect->with('error', 'Sebagian siswa belum lolos validasi e-Rapor: ' . implode('; ', array_slice($invalidNames, 0, 3)) . (count($invalidNames) > 3 ? ' ...' : ''));
        }

        $msg = match ($action) {
            'validate' => "Semua nilai ({$updated} siswa) tervalidasi & siap diekspor ke template resmi e-Rapor!",
            'unlock' => 'Status validasi dibuka kembali untuk penyuntingan.',
            default => "Perubahan nilai akhir & tanda T/R untuk {$updated} siswa berhasil disimpan.",
        };

        return $redirect->with('success', $msg);
    }

    public function uploadNilaiTemplate(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Pilih kelas & mata pelajaran terlebih dahulu.');
        }

        $request->validate([
            'template_file' => 'required|file|extensions:xlsx|max:10240',
        ], [
            'template_file.required' => 'Pilih file template resmi f_nilai_*.xlsx dari e-Rapor terlebih dahulu.',
            'template_file.extensions' => 'File template e-Rapor wajib berformat .xlsx.',
        ]);

        $file = $request->file('template_file');
        try {
            $meta = $this->excel->inspectNilaiTemplate($file->getRealPath());
        } catch (\Throwable $e) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'ekspor',
            ])->with('error', 'Gagal membaca template e-Rapor: ' . $e->getMessage());
        }

        $taId = $activeYear?->id ?? $gm->tahun_ajaran_id ?? null;
        $dir = storage_path('app/private/erapor_templates/nilai');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $safeName = 'gm_' . $gm->id . '_' . time() . '_' . Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) . '.xlsx';
        $file->move($dir, $safeName);
        $relPath = 'private/erapor_templates/nilai/' . $safeName;

        DB::table('erapor_templates')->insert([
            'tahun_ajaran_id' => $taId,
            'guru_mapel_id' => $gm->id,
            'mata_pelajaran_id' => $gm->mata_pelajaran_id,
            'kelas_id' => $gm->kelas_id,
            'template_type' => 'nilai',
            'original_filename' => $file->getClientOriginalName(),
            'storage_path' => $relPath,
            'erapor_rombel_uuid' => $meta['rombel_uuid'],
            'erapor_mapel_code' => $meta['mapel_code'],
            'erapor_title' => $meta['title'],
            'total_students' => $meta['total_students'],
            'tp_meta_json' => json_encode($meta['tps'], JSON_UNESCAPED_UNICODE),
            'students_meta_json' => json_encode($meta['students'], JSON_UNESCAPED_UNICODE),
            'uploaded_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Auto-sync TP list from Row 4-6 of official e-Rapor template into tujuan_pembelajaran
        $tingkat = $this->grading->normalizeTingkat($gm->tingkat ?? $gm->nama_kelas ?? 10);
        $fase = $this->grading->resolveFaseFromTingkat($tingkat);
        $semester = $this->activeSemesterNumber($activeYear);
        $syncedTps = 0;

        foreach ($meta['tps'] as $idx => $tp) {
            $desc = mb_substr(trim((string) $tp['text']), 0, 100);
            if ($desc === '') {
                continue;
            }
            $existing = DB::table('tujuan_pembelajaran')
                ->where('mata_pelajaran_id', $gm->mata_pelajaran_id)
                ->where('tingkat', $tingkat)
                ->where('semester', $semester)
                ->where(function ($q) use ($tp, $desc) {
                    if ($tp['uuid'] !== '') {
                        $q->where('erapor_tp_uuid', $tp['uuid']);
                    }
                    if ($tp['code'] !== '') {
                        $q->orWhere('kode_tp', $tp['code']);
                    }
                    $q->orWhere('deskripsi', $desc);
                })
                ->first();

            if ($existing) {
                DB::table('tujuan_pembelajaran')->where('id', $existing->id)->update([
                    'erapor_tp_uuid' => $tp['uuid'] ?: $existing->erapor_tp_uuid,
                    'kode_tp' => $tp['code'] ?: $existing->kode_tp,
                    'deskripsi' => $desc,
                    'urutan' => $idx + 1,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('tujuan_pembelajaran')->insert([
                    'tahun_ajaran_id' => $taId,
                    'mata_pelajaran_id' => $gm->mata_pelajaran_id,
                    'gtk_id' => $gm->gtk_id,
                    'tingkat' => $tingkat,
                    'fase' => $fase,
                    'semester' => $semester,
                    'kode_tp' => $tp['code'] ?: ('TP.' . $tingkat . $semester . ($idx + 1)),
                    'erapor_tp_uuid' => $tp['uuid'] ?: null,
                    'deskripsi' => $desc,
                    'urutan' => $idx + 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $syncedTps++;
        }

        // Recalculate rapor suggestions against synced TP list
        $this->runRecalculation($gm, $activeYear, false);

        return redirect()->route($this->routePrefix($request) . '.index', [
            'guru_mapel_id' => $gm->id,
            'tab' => 'ekspor',
        ])->with('success', "Template resmi e-Rapor berhasil diunggah ({$meta['total_students']} siswa, {$syncedTps} TP otomatis disinkronkan dari Baris 4–6).");
    }

    public function exportNilaiExcel(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Pilih kelas & mata pelajaran terlebih dahulu.');
        }

        $taId = $activeYear?->id ?? $gm->tahun_ajaran_id ?? null;
        $tpl = DB::table('erapor_templates')
            ->where('template_type', 'nilai')
            ->where('guru_mapel_id', $gm->id)
            ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
            ->orderByDesc('id')
            ->first();

        if (!$tpl || !is_file(storage_path('app/' . $tpl->storage_path))) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'ekspor',
            ])->with('error', 'Template resmi f_nilai_*.xlsx dari e-Rapor belum diunggah untuk kelas & mapel ini.');
        }

        $tps = $this->loadTpsForGm($gm, $activeYear)->values();
        $students = DB::table('siswa')
            ->where('id_kelas', $gm->kelas_id)
            ->where('status', 'Aktif')
            ->get(['id', 'nama', 'nisn']);

        $raporMap = DB::table('rapor_nilai_akhir')
            ->where('guru_mapel_id', $gm->id)
            ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
            ->get()
            ->keyBy('siswa_id');

        if ($raporMap->isEmpty()) {
            $this->runRecalculation($gm, $activeYear, false);
            $raporMap = DB::table('rapor_nilai_akhir')
                ->where('guru_mapel_id', $gm->id)
                ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
                ->get()
                ->keyBy('siswa_id');
        }

        $payloads = [];
        foreach ($students as $st) {
            $rec = $raporMap->get($st->id);
            if (!$rec || $rec->nilai_akhir === null) {
                continue;
            }
            $marks = !empty($rec->tp_capaian_json) ? (json_decode($rec->tp_capaian_json, true) ?: []) : [];

            $byUuid = [];
            $byCode = [];
            $byText = [];
            $byIndex = [];

            foreach ($tps as $idx => $tp) {
                $m = strtoupper(trim((string) ($marks[(string) $tp->id] ?? $marks[$tp->id] ?? '')));
                if (!in_array($m, ['T', 'R'], true)) {
                    $m = '';
                }
                if (!empty($tp->erapor_tp_uuid)) {
                    $byUuid[(string) $tp->erapor_tp_uuid] = $m;
                }
                if (!empty($tp->kode_tp)) {
                    $byCode[(string) $tp->kode_tp] = $m;
                }
                $byText[$this->excel->normalizeText($tp->deskripsi)] = $m;
                $byIndex[$idx] = $m;
            }

            $payloads[] = [
                'nisn' => $st->nisn,
                'nama' => $st->nama,
                'nilai_akhir' => (int) $rec->nilai_akhir,
                'tp_marks_by_uuid' => $byUuid,
                'tp_marks_by_code' => $byCode,
                'tp_marks_by_text' => $byText,
                'tp_marks_by_index' => $byIndex,
            ];
        }

        if (empty($payloads)) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'olah',
            ])->with('error', 'Belum ada nilai akhir rapor yang siap diekspor. Silakan input nilai sumatif dan klik Hitung Ulang terlebih dahulu.');
        }

        $outDir = storage_path('app/private/erapor_exports');
        if (!is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }
        $tmpOut = $outDir . DIRECTORY_SEPARATOR . 'export_nilai_' . $gm->id . '_' . time() . '.xlsx';

        try {
            $this->excel->fillNilaiTemplate(storage_path('app/' . $tpl->storage_path), $tmpOut, $payloads);
        } catch (\Throwable $e) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'ekspor',
            ])->with('error', 'Gagal menghasilkan Excel e-Rapor: ' . $e->getMessage());
        }

        $downloadName = $tpl->original_filename ?: ('f_nilai_' . Str::slug($gm->nama_kelas . '_' . $gm->nama_mapel) . '.xlsx');

        return response()->download($tmpOut, $downloadName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ])->deleteFileAfterSend(true);
    }

    public function uploadTpTemplate(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Pilih kelas & mata pelajaran terlebih dahulu.');
        }

        $request->validate([
            'tp_template_file' => 'required|file|extensions:xlsx|max:10240',
        ], [
            'tp_template_file.required' => 'Pilih file template resmi f_tp_*.xlsx dari e-Rapor terlebih dahulu.',
            'tp_template_file.extensions' => 'File template TP e-Rapor wajib berformat .xlsx.',
        ]);

        $file = $request->file('tp_template_file');
        try {
            $meta = $this->excel->inspectTpTemplate($file->getRealPath());
        } catch (\Throwable $e) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'tp',
            ])->with('error', 'Gagal membaca template TP e-Rapor: ' . $e->getMessage());
        }

        $taId = $activeYear?->id ?? $gm->tahun_ajaran_id ?? null;
        $dir = storage_path('app/private/erapor_templates/tp');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $safeName = 'tp_mapel_' . $gm->mata_pelajaran_id . '_' . time() . '.xlsx';
        $file->move($dir, $safeName);

        DB::table('erapor_templates')->insert([
            'tahun_ajaran_id' => $taId,
            'guru_mapel_id' => $gm->id,
            'mata_pelajaran_id' => $gm->mata_pelajaran_id,
            'kelas_id' => $gm->kelas_id,
            'template_type' => 'tp',
            'original_filename' => $file->getClientOriginalName(),
            'storage_path' => 'private/erapor_templates/tp/' . $safeName,
            'erapor_mapel_code' => $meta['mapel_code'],
            'erapor_title' => $meta['title'],
            'total_students' => 0,
            'uploaded_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route($this->routePrefix($request) . '.index', [
            'guru_mapel_id' => $gm->id,
            'tab' => 'tp',
        ])->with('success', "Template resmi Format Import TP e-Rapor berhasil diunggah (Kode Mapel: {$meta['mapel_code']}).");
    }

    public function exportTpExcel(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return back()->with('error', 'Pilih kelas & mata pelajaran terlebih dahulu.');
        }

        $taId = $activeYear?->id ?? $gm->tahun_ajaran_id ?? null;
        $tpl = DB::table('erapor_templates')
            ->where('template_type', 'tp')
            ->where('mata_pelajaran_id', $gm->mata_pelajaran_id)
            ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
            ->orderByDesc('id')
            ->first();

        if (!$tpl || !is_file(storage_path('app/' . $tpl->storage_path))) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'tp',
            ])->with('error', 'Unggah dulu file template kosong f_tp_*.xlsx resmi dari e-Rapor untuk mata pelajaran ini.');
        }

        $allMapelTps = DB::table('tujuan_pembelajaran')
            ->where('mata_pelajaran_id', $gm->mata_pelajaran_id)
            ->when($taId, fn ($q) => $q->where(fn ($sub) => $sub->where('tahun_ajaran_id', $taId)->orWhereNull('tahun_ajaran_id')))
            ->where('is_active', true)
            ->orderBy('tingkat')
            ->orderBy('semester')
            ->orderBy('urutan')
            ->get();

        if ($allMapelTps->isEmpty()) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'tp',
            ])->with('error', 'Belum ada Tujuan Pembelajaran (TP) yang diinput untuk mata pelajaran ini.');
        }

        $rows = $allMapelTps->map(fn ($t) => [
            'tingkat' => (int) $t->tingkat,
            'fase' => (string) $t->fase,
            'semester' => (int) $t->semester,
            'deskripsi' => (string) $t->deskripsi,
        ])->all();

        $outDir = storage_path('app/private/erapor_exports');
        if (!is_dir($outDir)) {
            mkdir($outDir, 0755, true);
        }
        $tmpOut = $outDir . DIRECTORY_SEPARATOR . 'export_tp_' . $gm->mata_pelajaran_id . '_' . time() . '.xlsx';

        try {
            $this->excel->fillTpTemplate(storage_path('app/' . $tpl->storage_path), $tmpOut, $rows);
        } catch (\Throwable $e) {
            return redirect()->route($this->routePrefix($request) . '.index', [
                'guru_mapel_id' => $gm->id,
                'tab' => 'tp',
            ])->with('error', 'Gagal mengekspor Excel TP: ' . $e->getMessage());
        }

        $downloadName = $tpl->original_filename ?: ('f_tp_' . Str::slug($gm->nama_mapel) . '.xlsx');

        return response()->download($tmpOut, $downloadName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ])->deleteFileAfterSend(true);
    }

    private function runRecalculation(object $gm, ?object $activeYear, bool $resetManualTp): int
    {
        $taId = $activeYear?->id ?? $gm->tahun_ajaran_id ?? null;
        $skema = $this->getSkema($gm, $activeYear);
        $tps = $this->loadTpsForGm($gm, $activeYear);
        $orderedTpIds = $tps->pluck('id')->all();
        $tpTextById = $tps->pluck('deskripsi', 'id')->all();

        $students = DB::table('siswa')
            ->where('id_kelas', $gm->kelas_id)
            ->where('status', 'Aktif')
            ->get(['id']);

        $allGrades = DB::table('penilaian_siswa')
            ->where('guru_mapel_id', $gm->id)
            ->get()
            ->groupBy('siswa_id');

        $existingRapor = DB::table('rapor_nilai_akhir')
            ->where('guru_mapel_id', $gm->id)
            ->when($taId, fn ($q) => $q->where('tahun_ajaran_id', $taId))
            ->get()
            ->keyBy('siswa_id');

        $count = 0;
        foreach ($students as $st) {
            $sid = (int) $st->id;
            $grades = $allGrades->get($sid, collect());

            $formatifScores = [];
            $sumatifLmScores = [];
            $stsScores = [];
            $sasScores = [];
            $tpBucket = [];

            foreach ($grades as $g) {
                if ($g->nilai === null && $g->nilai_final === null) {
                    continue;
                }
                $cls = $this->grading->classifyAssessment($g->kategori ?? null, $g->teknik ?? null, $g->jenis_nilai ?? null);
                $eff = $g->nilai_final !== null
                    ? (float) $g->nilai_final
                    : $this->grading->resolveEffectiveScore((float) $g->nilai, $g->nilai_remedial !== null ? (float) $g->nilai_remedial : null, (int) $skema->kktp, (string) $skema->remedial_policy);

                if ($cls['kategori'] === KurikulumMerdekaGradingService::KATEGORI_FORMATIF) {
                    $formatifScores[] = $eff;
                } elseif ($cls['kategori'] === KurikulumMerdekaGradingService::KATEGORI_STS) {
                    $stsScores[] = $eff;
                } elseif ($cls['kategori'] === KurikulumMerdekaGradingService::KATEGORI_SAS) {
                    $sasScores[] = $eff;
                } else {
                    $sumatifLmScores[] = $eff;
                    if (!empty($g->tujuan_pembelajaran_id)) {
                        $tpBucket[(int) $g->tujuan_pembelajaran_id][] = $eff;
                    }
                }
            }

            $rataFormatif = !empty($formatifScores) ? round(array_sum($formatifScores) / count($formatifScores), 2) : null;
            $stsAvg = !empty($stsScores) ? round(array_sum($stsScores) / count($stsScores), 2) : null;
            $sasAvg = !empty($sasScores) ? round(array_sum($sasScores) / count($sasScores), 2) : null;

            $calc = $this->grading->calculateFinalScore($sumatifLmScores, $stsAvg, $sasAvg, $skema);

            $tpAvgMap = [];
            foreach ($tpBucket as $tpId => $arr) {
                $tpAvgMap[$tpId] = round(array_sum($arr) / count($arr), 2);
            }

            $prev = $existingRapor->get($sid);
            $prevMarks = ($prev && !empty($prev->tp_capaian_json)) ? (json_decode($prev->tp_capaian_json, true) ?: []) : [];

            $shouldKeepManual = !$resetManualTp && !empty($prevMarks) && $this->grading->validateEraporRowRule($calc['nilai_akhir'], $prevMarks)['valid'];
            $tpMarks = $shouldKeepManual
                ? $prevMarks
                : $this->grading->suggestTpCapaian($calc['nilai_akhir'], $tpAvgMap, $orderedTpIds, (int) $skema->kktp);

            $descs = $this->grading->buildDescriptions($calc['nilai_akhir'], $tpMarks, $tpTextById);

            DB::table('rapor_nilai_akhir')->updateOrInsert(
                ['guru_mapel_id' => $gm->id, 'siswa_id' => $sid, 'tahun_ajaran_id' => $taId],
                [
                    'kelas_id' => $gm->kelas_id,
                    'mata_pelajaran_id' => $gm->mata_pelajaran_id,
                    'gtk_id' => $gm->gtk_id,
                    'rata_formatif' => $rataFormatif,
                    'rata_sumatif_lm' => $calc['rata_sumatif_lm'],
                    'nilai_sts' => $calc['nilai_sts'],
                    'nilai_sas' => $calc['nilai_sas'],
                    'nilai_akhir' => $calc['nilai_akhir'],
                    'tp_capaian_json' => json_encode($tpMarks, JSON_UNESCAPED_UNICODE),
                    'deskripsi_tertinggi' => $descs['deskripsi_tertinggi'],
                    'deskripsi_terendah' => $descs['deskripsi_terendah'],
                    'is_validated' => false,
                    'validated_at' => null,
                    'validated_by' => null,
                    'updated_at' => now(),
                    'created_at' => $prev?->created_at ?? now(),
                ]
            );
            $count++;
        }

        return $count;
    }

    /**
     * AJAX endpoint returning teacher/student attendance & Jurnal Mengajar context for a specific date.
     */
    public function attendanceStatus(Request $request)
    {
        $isAdmin = $this->isAdminScope($request);
        $gtk = $isAdmin ? null : $this->resolveGtk($request);
        $activeYear = $this->activeYear();
        $gm = $this->resolveSelectedGuruMapel($request, $this->loadAuthorizedGuruMapelList($request, $activeYear, $isAdmin, $gtk));
        if (!$gm) {
            return response()->json(['error' => 'Akses ditolak.'], 403);
        }

        $tanggal = (string) $request->query('tanggal', now()->toDateString());
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = now()->toDateString();
        }

        $students = DB::table('siswa')
            ->where('id_kelas', $gm->kelas_id)
            ->where('status', 'Aktif')
            ->orderBy('nama')
            ->get(['id', 'nama', 'nisn']);

        return response()->json($this->buildAttendanceContextForDate($gm, $students, $tanggal));
    }

    /**
     * Public helper so HandlesGtkRemedial can sync & recalculate final scores immediately.
     */
    public function recalculateForGuruMapelId(int $guruMapelId): int
    {
        $gm = DB::table('guru_mapel')
            ->leftJoin('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->where('guru_mapel.id', $guruMapelId)
            ->select(
                'guru_mapel.*',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas',
                'kelas.tingkat'
            )
            ->first();

        if (!$gm) {
            return 0;
        }

        $activeYear = $this->activeYear();
        return $this->runRecalculation($gm, $activeYear, false);
    }

    private function buildAttendanceContextForDate(object $gm, $students, string $tanggal): array
    {
        $isWeekend = \Carbon\Carbon::parse($tanggal)->isWeekend();
        $warnings = [];

        if ($isWeekend) {
            $warnings[] = 'Tanggal ' . $tanggal . ' jatuh pada hari libur akhir pekan (Sabtu/Minggu). Sekolah menerapkan 5 hari kerja (Senin–Jumat).';
        }

        // 1. Check teacher attendance & Dinas Luar on this date
        $guruStatus = 'Belum Absen';
        if (!empty($gm->gtk_id) && Schema::hasTable('absensi')) {
            $gtkAbs = DB::table('absensi')
                ->where('id_gtk', $gm->gtk_id)
                ->where('tanggal', $tanggal)
                ->orderByDesc('id')
                ->first(['status']);
            if ($gtkAbs && !empty($gtkAbs->status)) {
                $guruStatus = (string) $gtkAbs->status;
            } elseif (Schema::hasTable('dinas_luar')) {
                $dl = DB::table('dinas_luar')
                    ->where('id_gtk', $gm->gtk_id)
                    ->where('tanggal_mulai', '<=', $tanggal)
                    ->where('tanggal_selesai', '>=', $tanggal)
                    ->first(['keterangan']);
                if ($dl) {
                    $guruStatus = 'Dinas Luar';
                }
            }
        }

        if (!$isWeekend && in_array($guruStatus, ['Sakit', 'Izin', 'Dinas Luar', 'Belum Absen'], true)) {
            $warnings[] = "Catatan kehadiran guru pada {$tanggal}: {$guruStatus}. Tetap dapat disimpan (mis. penugasan/susulan), namun akan tercatat pada jejak supervisi.";
        }

        // 2. Check matching Jurnal Mengajar on this date
        $jurnal = DB::table('jurnal_mengajar')
            ->where('guru_mapel_id', $gm->id)
            ->where('tanggal', $tanggal)
            ->orderByDesc('id')
            ->first(['id', 'tanggal', 'materi', 'metode', 'jam_mulai', 'jam_selesai', 'tujuan_pembelajaran_id', 'kehadiran_json']);

        if (!$isWeekend && !$jurnal) {
            $warnings[] = "Belum ditemukan Jurnal Mengajar KBM untuk kelas {$gm->nama_kelas} ({$gm->nama_mapel}) pada tanggal {$tanggal}.";
        }

        $jurnalKehadiran = [];
        if ($jurnal && !empty($jurnal->kehadiran_json)) {
            $decoded = json_decode((string) $jurnal->kehadiran_json, true);
            if (is_array($decoded)) {
                $jurnalKehadiran = $decoded;
            }
        }

        // 3. Fallback gate/wali kelas attendance from `absensi` table
        $studentIds = $students->pluck('id')->all();
        $gateAbsMap = [];
        if (!empty($studentIds) && Schema::hasTable('absensi')) {
            $gateRows = DB::table('absensi')
                ->whereIn('id_siswa', $studentIds)
                ->where('tanggal', $tanggal)
                ->orderByDesc('id')
                ->get(['id_siswa', 'status']);
            foreach ($gateRows as $gr) {
                if (!isset($gateAbsMap[(int) $gr->id_siswa])) {
                    $gateAbsMap[(int) $gr->id_siswa] = (string) $gr->status;
                }
            }
        }

        $studentMap = [];
        foreach ($students as $st) {
            $sid = (int) $st->id;
            $code = '';
            $label = 'Belum Absen';
            $source = '';

            if (isset($jurnalKehadiran[$sid]) || isset($jurnalKehadiran[(string) $sid])) {
                $raw = strtoupper(trim((string) ($jurnalKehadiran[$sid] ?? $jurnalKehadiran[(string) $sid])));
                $code = in_array($raw, ['H', 'S', 'I', 'A'], true) ? $raw : 'H';
                $label = match ($code) {
                    'S' => 'Sakit',
                    'I' => 'Izin',
                    'A' => 'Alfa',
                    default => 'Hadir',
                };
                $source = 'jurnal';
            } elseif (isset($gateAbsMap[$sid])) {
                $stText = strtolower($gateAbsMap[$sid]);
                if (str_contains($stText, 'sakit')) {
                    $code = 'S';
                    $label = 'Sakit';
                } elseif (str_contains($stText, 'izin')) {
                    $code = 'I';
                    $label = 'Izin';
                } elseif (str_contains($stText, 'alp') || str_contains($stText, 'alf')) {
                    $code = 'A';
                    $label = 'Alfa';
                } else {
                    $code = 'H';
                    $label = $gateAbsMap[$sid];
                }
                $source = 'absensi';
            }

            $studentMap[$sid] = [
                'code' => $code,
                'label' => $label,
                'source' => $source,
                'is_absent' => in_array($code, ['S', 'I', 'A'], true),
            ];
        }

        return [
            'tanggal' => $tanggal,
            'is_weekend' => $isWeekend,
            'guru_status' => $guruStatus,
            'jurnal' => $jurnal ? [
                'id' => (int) $jurnal->id,
                'materi' => (string) $jurnal->materi,
                'metode' => (string) ($jurnal->metode ?? ''),
                'tp_id' => $jurnal->tujuan_pembelajaran_id ? (int) $jurnal->tujuan_pembelajaran_id : null,
            ] : null,
            'warnings' => $warnings,
            'students' => $studentMap,
        ];
    }

    private function buildLearningProcessSummary(object $gm, $students, $rawAssessments, $assessmentSessions, object $skema): array
    {
        $jurnals = DB::table('jurnal_mengajar')
            ->where('guru_mapel_id', $gm->id)
            ->orderByDesc('tanggal')
            ->get(['id', 'tanggal', 'kehadiran_json']);

        $attTotals = ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0];
        $studentAtt = [];
        foreach ($students as $st) {
            $studentAtt[(int) $st->id] = ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0];
        }

        foreach ($jurnals as $j) {
            if (empty($j->kehadiran_json)) {
                continue;
            }
            $decoded = json_decode((string) $j->kehadiran_json, true);
            if (!is_array($decoded)) {
                continue;
            }
            foreach ($decoded as $sid => $codeRaw) {
                $c = strtoupper(trim((string) $codeRaw));
                if (!in_array($c, ['H', 'S', 'I', 'A'], true)) {
                    continue;
                }
                $attTotals[$c]++;
                $sidInt = (int) $sid;
                if (isset($studentAtt[$sidInt])) {
                    $studentAtt[$sidInt][$c]++;
                }
            }
        }

        $sessionCounts = ['formatif' => 0, 'sumatif_lm' => 0, 'sts' => 0, 'sas' => 0];
        foreach ($assessmentSessions as $s) {
            $k = (string) ($s['kategori'] ?? 'sumatif_lm');
            if (isset($sessionCounts[$k])) {
                $sessionCounts[$k]++;
            }
        }

        $belumIkut = 0;
        $susulanDone = 0;
        $belowKktpUnremediated = 0;
        $kktp = (int) ($skema->kktp ?? 75);
        $assessmentIds = [];

        foreach ($rawAssessments as $a) {
            $assessmentIds[] = (int) $a->id;
            $stP = (string) ($a->status_peserta ?? 'hadir');
            if ($stP === 'belum_ikut') {
                $belumIkut++;
            } elseif ($stP === 'susulan') {
                $susulanDone++;
            }
            $cls = $this->grading->classifyAssessment($a->kategori ?? null, $a->teknik ?? null, $a->jenis_nilai ?? null);
            if ($cls['kategori'] !== KurikulumMerdekaGradingService::KATEGORI_FORMATIF && $a->nilai !== null) {
                $eff = $a->nilai_final !== null ? (float) $a->nilai_final : (float) $a->nilai;
                if ($eff < $kktp && $a->nilai_remedial === null) {
                    $belowKktpUnremediated++;
                }
            }
        }

        $remedialProgramCount = (!empty($assessmentIds) && Schema::hasTable('remedial_pengayaan'))
            ? DB::table('remedial_pengayaan')->whereIn('penilaian_siswa_id', $assessmentIds)->count()
            : 0;

        $totalAttMarks = array_sum($attTotals);
        $hadirPct = $totalAttMarks > 0 ? round(($attTotals['H'] / $totalAttMarks) * 100, 1) : null;

        return [
            'jurnal_count' => $jurnals->count(),
            'jurnal_last_date' => $jurnals->first()?->tanggal,
            'att_totals' => $attTotals,
            'hadir_pct' => $hadirPct,
            'student_att' => $studentAtt,
            'session_counts' => $sessionCounts,
            'total_sessions' => $assessmentSessions->count(),
            'belum_ikut_count' => $belumIkut,
            'susulan_done_count' => $susulanDone,
            'below_kktp_unremediated' => $belowKktpUnremediated,
            'remedial_program_count' => $remedialProgramCount,
        ];
    }
}
