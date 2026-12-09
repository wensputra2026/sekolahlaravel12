<?php

namespace App\Http\Controllers\Gtk\Concerns;

use App\Models\GuruWaliKolaborasi;
use App\Models\GuruWaliKomunikasiOrtu;
use App\Models\GuruWaliLaporan;
use App\Models\GuruWaliRencana;
use App\Models\GuruWaliSk;
use App\Models\MasterProgramPrioritas;
use App\Services\GuruWaliService;
use App\Services\PortalNotificationService;
use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

trait HandlesGtkGuruWali
{
    public function guruWali(Request $request)
    {
        if ($request->filled('catatan_siswa_id')) {
            return $this->guruWaliCatatan($request, $request->input('catatan_siswa_id'));
        }

        $gtk = $this->resolveGtk($request);
        $gtkId = (int) ($gtk->id ?? 0);
        $activeYear = $this->activeYear();
        $gwService = app(GuruWaliService::class);
        $policy = $gwService->getPolicySettings();

        $students = $gwService->buildMenteeSummaries($gtkId, $activeYear);

        $filterTugas = $request->query('tugas_ke');
        $filterStatusTl = $request->query('status_tl');

        $catatan = DB::table('catatan_pendampingan')
            ->leftJoin('siswa', 'siswa.id', '=', 'catatan_pendampingan.siswa_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->leftJoin('master_program_prioritas as mpp', 'mpp.id', '=', 'catatan_pendampingan.program_prioritas_id')
            ->where('catatan_pendampingan.guru_wali_id', $gtkId)
            ->when(Schema::hasColumn('catatan_pendampingan', 'archived_at'), fn ($q) => $q->whereNull('catatan_pendampingan.archived_at'))
            ->when($filterTugas !== null && $filterTugas !== '', fn ($q) => $q->where('catatan_pendampingan.tugas_ke', (int) $filterTugas))
            ->when($filterStatusTl !== null && $filterStatusTl !== '', fn ($q) => $q->where('catatan_pendampingan.status_tindak_lanjut', $filterStatusTl))
            ->select(
                'catatan_pendampingan.*',
                'siswa.nama as nama_siswa',
                'siswa.nisn',
                'kelas.nama as nama_kelas',
                'mpp.nama_program as nama_program_prioritas'
            )
            ->orderByDesc('catatan_pendampingan.tanggal')
            ->orderByDesc('catatan_pendampingan.id')
            ->paginate(15)
            ->withQueryString();

        $programs = Schema::hasTable('master_program_prioritas')
            ? MasterProgramPrioritas::where('is_active', true)->orderBy('urutan')->get()
            : collect();

        $skActive = Schema::hasTable('guru_wali_sk') && $activeYear
            ? GuruWaliSk::where('tahun_pelajaran', $activeYear->year)->orderByDesc('id')->first()
            : null;

        $rencanaList = Schema::hasTable('guru_wali_rencana')
            ? GuruWaliRencana::where('gtk_id', $gtkId)->orderByDesc('id')->limit(10)->get()
            : collect();

        $kolaborasiKeluar = Schema::hasTable('guru_wali_kolaborasi')
            ? DB::table('guru_wali_kolaborasi as gk')
                ->leftJoin('siswa', 'siswa.id', '=', 'gk.siswa_id')
                ->leftJoin('gtk as tg', 'tg.id', '=', 'gk.target_gtk_id')
                ->where('gk.guru_wali_id', $gtkId)
                ->select('gk.*', 'siswa.nama as nama_siswa', 'tg.nama as nama_target')
                ->orderByDesc('gk.id')
                ->limit(25)
                ->get()
            : collect();

        $kolaborasiMasuk = collect();
        if (Schema::hasTable('guru_wali_kolaborasi') && $gtkId > 0) {
            $activeRole = strtolower((string) session('current_role', auth()->user()?->role ?? 'gtk'));
            $isBk = $activeRole === 'bk' || auth()->user()?->hasRole('bk');
            $isKepsek = $activeRole === 'kepala-sekolah' || auth()->user()?->hasRole('kepala-sekolah');
            $waliKelasIds = Schema::hasTable('kelas')
                ? DB::table('kelas')
                    ->where('wali_kelas_id', $gtkId)
                    ->when($activeYear && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYear->id))
                    ->pluck('id')
                    ->all()
                : [];

            $kolaborasiMasuk = DB::table('guru_wali_kolaborasi as gk')
                ->leftJoin('siswa', 'siswa.id', '=', 'gk.siswa_id')
                ->leftJoin('gtk as gw', 'gw.id', '=', 'gk.guru_wali_id')
                ->when($activeYear && Schema::hasColumn('guru_wali_kolaborasi', 'school_year_id'), fn ($q) => $q->where(fn ($w) => $w->where('gk.school_year_id', $activeYear->id)->orWhereNull('gk.school_year_id')))
                ->where(function ($q) use ($gtkId, $isBk, $isKepsek, $waliKelasIds) {
                    $q->where('gk.target_gtk_id', $gtkId);
                    if ($isBk) {
                        $q->orWhere('gk.pihak_tujuan', 'guru_bk');
                    }
                    if ($isKepsek) {
                        $q->orWhere('gk.pihak_tujuan', 'kepala_sekolah');
                    }
                    if (!empty($waliKelasIds)) {
                        $q->orWhere(function ($wk) use ($waliKelasIds) {
                            $wk->where('gk.pihak_tujuan', 'wali_kelas')
                                ->whereIn('siswa.id_kelas', $waliKelasIds);
                        });
                    }
                })
                ->select('gk.*', 'siswa.nama as nama_siswa', 'gw.nama as nama_guru_wali')
                ->orderByDesc('gk.id')
                ->limit(25)
                ->get();
        }

        $komunikasiList = Schema::hasTable('guru_wali_komunikasi_ortu')
            ? DB::table('guru_wali_komunikasi_ortu as gko')
                ->leftJoin('siswa', 'siswa.id', '=', 'gko.siswa_id')
                ->where('gko.guru_wali_id', $gtkId)
                ->select('gko.*', 'siswa.nama as nama_siswa')
                ->orderByDesc('gko.tanggal')
                ->orderByDesc('gko.id')
                ->limit(25)
                ->get()
            : collect();

        $laporanList = Schema::hasTable('guru_wali_laporan')
            ? GuruWaliLaporan::where('gtk_id', $gtkId)->orderByDesc('id')->limit(15)->get()
            : collect();

        $tugasRecap = [];
        foreach (GuruWaliService::TUGAS_UTAMA as $num => $meta) {
            $tugasRecap[$num] = array_merge($meta, [
                'num' => $num,
                'count' => (int) DB::table('catatan_pendampingan')
                    ->where('guru_wali_id', $gtkId)
                    ->where('tugas_ke', $num)
                    ->when(Schema::hasColumn('catatan_pendampingan', 'archived_at'), fn ($q) => $q->whereNull('archived_at'))
                    ->count(),
            ]);
        }

        return view('pages.gtk.guru_wali', [
            'title' => 'Siswa Bimbingan (Guru Wali)',
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'policy' => $policy,
            'skActive' => $skActive,
            'students' => $students,
            'catatan' => $catatan,
            'programs' => $programs,
            'tugasList' => GuruWaliService::TUGAS_UTAMA,
            'tugasRecap' => $tugasRecap,
            'rencanaList' => $rencanaList,
            'kolaborasiKeluar' => $kolaborasiKeluar,
            'kolaborasiMasuk' => $kolaborasiMasuk,
            'komunikasiList' => $komunikasiList,
            'laporanList' => $laporanList,
            'filterTugas' => $filterTugas,
            'filterStatusTl' => $filterStatusTl,
        ]);
    }

    public function guruWaliCatatan(Request $request, $siswaId)
    {
        $gtk = $this->resolveGtk($request);
        $gtkId = (int) ($gtk->id ?? 0);
        $activeYear = $this->activeYear();
        $gwService = app(GuruWaliService::class);
        $isAdminOrKepsek = (bool) (auth()->user()?->isAdmin() || auth()->user()?->hasRole('kepala-sekolah'));

        $siswa = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->where('siswa.id', $siswaId)
            ->select('siswa.*', 'kelas.nama as nama_kelas')
            ->first();

        if (!$siswa || (!$isAdminOrKepsek && (!$gtk || !$gwService->canGtkAccessStudentHistory($gtkId, $siswa)))) {
            return redirect()->route('gtk.guru_wali')->with('error', 'Data siswa tidak ditemukan atau Anda tidak memiliki akses bimbingan untuk siswa ini.');
        }

        $canWrite = $isAdminOrKepsek || ($gtk && $gwService->canGtkMentorActively($gtkId, $siswa, $activeYear));
        $continuity = $gwService->buildStudentContinuityReport($siswa, $canWrite ? null : $gtkId);

        $programs = Schema::hasTable('master_program_prioritas')
            ? MasterProgramPrioritas::where('is_active', true)->orderBy('urutan')->get()
            : collect();

        // Read-only attendance & discipline summary (STRICTLY NO bk_konseling access!)
        $candidateIds = $gwService->candidateSiswaIds($siswa);
        $absensiSummary = Schema::hasTable('absensi')
            ? DB::table('absensi')
                ->whereIn('id_siswa', $candidateIds)
                ->where('tanggal', '>=', now()->subDays(90)->toDateString())
                ->select('status', DB::raw('count(*) as cnt'))
                ->groupBy('status')
                ->pluck('cnt', 'status')
                ->toArray()
            : [];

        $poinTataTertib = Schema::hasTable('bk_pelanggaran')
            ? (int) DB::table('bk_pelanggaran')->whereIn('siswa_id', $candidateIds)->sum('poin')
            : 0;

        $targetTeachers = $gwService->eligibleGuruQuery()->orderBy('nama')->get(['id', 'nama', 'jenis_ptk', 'tugas_tambahan']);

        return view('pages.gtk.guru_wali_catatan', [
            'title' => 'Catatan Pendampingan: ' . $siswa->nama,
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'siswa' => $siswa,
            'canWrite' => $canWrite,
            'catatan' => $continuity['notes'],
            'assignments' => $continuity['assignments'],
            'komunikasiOrtu' => $continuity['komunikasi'],
            'kolaborasiList' => $continuity['kolaborasi'],
            'programs' => $programs,
            'tugasList' => GuruWaliService::TUGAS_UTAMA,
            'absensiSummary' => $absensiSummary,
            'poinTataTertib' => $poinTataTertib,
            'targetTeachers' => $targetTeachers,
        ]);
    }

    public function guruWaliCatatanJson(Request $request, $siswaId)
    {
        $gtk = $this->resolveGtk($request);
        $gtkId = (int) ($gtk->id ?? 0);
        $activeYear = $this->activeYear();
        $gwService = app(GuruWaliService::class);
        $isAdmin = (bool) auth()->user()?->isAdmin();

        $siswa = DB::table('siswa')->where('id', $siswaId)->first();
        if (!$siswa || (!$isAdmin && (!$gtk || !$gwService->canGtkAccessStudentHistory($gtkId, $siswa)))) {
            return response()->json(['status' => 'error', 'message' => 'Siswa tidak ditemukan atau akses ditolak.'], 403);
        }

        $canWrite = $isAdmin || ($gtk && $gwService->canGtkMentorActively($gtkId, $siswa, $activeYear));
        $continuity = $gwService->buildStudentContinuityReport($siswa, $canWrite ? null : $gtkId);

        return response()->json([
            'status' => 'ok',
            'can_write' => $canWrite,
            'items' => $continuity['notes']->take(25)->map(fn ($c) => [
                'id' => $c->id,
                'tanggal_indo' => format_tanggal_indo($c->tanggal),
                'tugas_ke' => (int) ($c->tugas_ke ?? 1),
                'tugas_judul' => GuruWaliService::TUGAS_UTAMA[(int) ($c->tugas_ke ?? 1)]['judul'] ?? 'Pendampingan',
                'program_prioritas' => $c->nama_program_prioritas ?? null,
                'topik' => $c->topik,
                'status_tindak_lanjut' => $c->status_tindak_lanjut ?? 'selesai',
                'visibilitas_siswa' => (bool) ($c->visibilitas_siswa ?? true),
                'permasalahan_html' => render_rich_note($c->permasalahan),
                'solusi_html' => render_rich_note($c->solusi_tindakan),
                'catatan_html' => render_rich_note($c->catatan),
                'can_archive' => $isAdmin || ((int) ($c->guru_wali_id ?? 0) === $gtkId),
                'delete_url' => route('gtk.guru_wali.catatan.delete', $c->id),
            ])->values(),
        ]);
    }

    public function storeCatatanPendampingan(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $gtkId = (int) ($gtk->id ?? 0);
        $activeYear = $this->activeYear();
        $gwService = app(GuruWaliService::class);
        $isAdmin = (bool) auth()->user()?->isAdmin();

        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'tanggal' => 'required|date',
            'topik' => 'required|string|max:200',
            'tugas_ke' => 'nullable|integer|min:1|max:8',
            'kategori_bidang' => 'nullable|string|max:50',
            'program_prioritas_id' => 'nullable|integer',
            'metode' => 'nullable|string|max:40',
            'permasalahan' => 'nullable|string',
            'solusi_tindakan' => 'nullable|string',
            'rencana_tindak_lanjut' => 'nullable|string',
            'target_tanggal_tindak_lanjut' => 'nullable|date',
            'status_tindak_lanjut' => 'nullable|in:terbuka,dipantau,selesai',
            'visibilitas_siswa' => 'nullable|boolean',
            'catatan' => 'nullable|string',
        ]);

        $student = DB::table('siswa')->where('id', $v['siswa_id'])->first();
        if (!$student || (!$isAdmin && (!$gtk || !$gwService->canGtkMentorActively($gtkId, $student, $activeYear)))) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'Siswa tersebut bukan siswa bimbingan aktif Anda.'], 403);
            }
            return redirect()->back()->with('error', 'Siswa tersebut bukan siswa bimbingan aktif Anda.');
        }

        $tugasKe = (int) ($v['tugas_ke'] ?? 1);
        $kategoriDefault = GuruWaliService::TUGAS_UTAMA[$tugasKe]['kategori_bidang'] ?? 'akademik';
        $sKey = $gwService->studentKeyFor($student);
        $activePenugasanId = Schema::hasTable('guru_wali_penugasan')
            ? DB::table('guru_wali_penugasan')
                ->where('gtk_id', $gtkId ?: (int) ($student->guru_wali_id ?? 0))
                ->where('status', 'aktif')
                ->where(fn ($q) => $q->where('siswa_id', $student->id)->orWhere('student_key', $sKey))
                ->value('id')
            : null;

        $permasalahan = sanitize_rich_note($v['permasalahan'] ?? null) ?: null;
        $solusi = sanitize_rich_note($v['solusi_tindakan'] ?? null) ?: null;
        $catatanText = sanitize_rich_note($v['catatan'] ?? null) ?: null;
        $visibilitasSiswa = $request->has('visibilitas_siswa') ? $request->boolean('visibilitas_siswa') : true;

        $payload = [
            'guru_wali_id' => $gtk->id ?? ($student->guru_wali_id ?? null),
            'siswa_id' => $v['siswa_id'],
            'tahun_ajaran_id' => $activeYear->id ?? null,
            'tanggal' => $v['tanggal'],
            'topik' => $v['topik'],
            'permasalahan' => $permasalahan,
            'solusi_tindakan' => $solusi,
            'catatan' => $catatanText,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('catatan_pendampingan', 'tugas_ke')) {
            $payload['penugasan_id'] = $activePenugasanId;
            $payload['student_key'] = $sKey;
            $payload['tugas_ke'] = $tugasKe;
            $payload['kategori_bidang'] = $v['kategori_bidang'] ?: $kategoriDefault;
            $payload['program_prioritas_id'] = !empty($v['program_prioritas_id']) ? (int) $v['program_prioritas_id'] : null;
            $payload['metode'] = $v['metode'] ?: 'tatap_muka';
            $payload['rencana_tindak_lanjut'] = $v['rencana_tindak_lanjut'] ?? null;
            $payload['target_tanggal_tindak_lanjut'] = $v['target_tanggal_tindak_lanjut'] ?? null;
            $payload['status_tindak_lanjut'] = $v['status_tindak_lanjut'] ?: 'selesai';
            $payload['visibilitas_siswa'] = $visibilitasSiswa;
        }

        $id = DB::table('catatan_pendampingan')->insertGetId($payload);
        $this->logGtkActivity('catatan_guru_wali', "Menambah catatan pendampingan (Tugas #{$tugasKe}) untuk {$student->nama}");

        if ($visibilitasSiswa) {
            PortalNotificationService::notifyStudentBySiswaId(
                (int) $v['siswa_id'],
                'gw_catatan_' . $id,
                'info',
                'Guru Wali',
                'Bimbingan Guru Wali: ' . Str::limit($v['topik'], 70),
                'Arahan baru dari ' . ($gtk->nama ?? 'Guru Wali') . ' (' . format_tanggal_indo($v['tanggal']) . '). Klik untuk membaca selengkapnya.',
                url('siswa/bimbingan?tab=guru_wali')
            );
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'ok',
                'message' => 'Catatan pendampingan siswa berhasil disimpan.',
                'item' => [
                    'id' => $id,
                    'tanggal_indo' => format_tanggal_indo($v['tanggal']),
                    'tugas_ke' => $tugasKe,
                    'tugas_judul' => GuruWaliService::TUGAS_UTAMA[$tugasKe]['judul'] ?? 'Pendampingan',
                    'topik' => $v['topik'],
                    'status_tindak_lanjut' => $payload['status_tindak_lanjut'] ?? 'selesai',
                    'visibilitas_siswa' => $visibilitasSiswa,
                    'permasalahan_html' => render_rich_note($permasalahan),
                    'solusi_html' => render_rich_note($solusi),
                    'catatan_html' => render_rich_note($catatanText),
                    'can_archive' => true,
                    'delete_url' => route('gtk.guru_wali.catatan.delete', $id),
                ],
            ]);
        }

        return redirect()->back()->with('success', 'Catatan pendampingan siswa berhasil disimpan.');
    }

    /**
     * Soft Archive (non-destructive) instead of hard deleting regulated mentoring history.
     */
    public function deleteCatatanPendampingan(Request $request, $id)
    {
        $gtk = $this->resolveGtk($request);
        $catatan = DB::table('catatan_pendampingan')->where('id', $id)->first();
        $isAdmin = (bool) auth()->user()?->isAdmin();

        if (!$catatan || (!$isAdmin && (!$gtk || (int) $catatan->guru_wali_id !== (int) $gtk->id))) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'Catatan tidak ditemukan atau akses ditolak.'], 403);
            }
            return redirect()->back()->with('error', 'Catatan pendampingan tidak ditemukan atau akses ditolak.');
        }

        if (Schema::hasColumn('catatan_pendampingan', 'archived_at')) {
            DB::table('catatan_pendampingan')->where('id', $id)->update([
                'archived_at' => now(),
                'archived_by' => auth()->id(),
                'alasan_arsip' => trim((string) $request->input('alasan', 'Diarsipkan oleh Guru Wali')),
                'updated_at' => now(),
            ]);
        } else {
            DB::table('catatan_pendampingan')->where('id', $id)->delete();
        }

        $this->logGtkActivity('arsip_catatan_guru_wali', 'Mengarsipkan catatan pendampingan ID #' . $id);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'ok', 'message' => 'Catatan pendampingan berhasil diarsipkan.']);
        }
        return redirect()->back()->with('success', 'Catatan pendampingan berhasil diarsipkan (riwayat audit tetap terjaga).');
    }

    public function storeRencanaGuruWali(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        if (!$gtk) {
            return redirect()->back()->with('error', 'Profil GTK tidak ditemukan.');
        }
        $activeYear = $this->activeYear();
        $policy = app(GuruWaliService::class)->getPolicySettings();

        $v = $request->validate([
            'judul' => 'required|string|max:200',
            'periode_type' => 'nullable|in:tahunan,semester',
            'target_akademik' => 'nullable|string',
            'target_karakter' => 'nullable|string',
            'target_prioritas_nasional' => 'nullable|string',
            'jadwal_pertemuan_berkala' => 'nullable|string',
        ]);

        GuruWaliRencana::create([
            'gtk_id' => $gtk->id,
            'school_year_id' => $activeYear?->id,
            'tahun_pelajaran' => $activeYear?->year ?? (date('Y') . '/' . (date('Y') + 1)),
            'periode_type' => $v['periode_type'] ?? $policy['assignment_mode'],
            'judul' => $v['judul'],
            'target_akademik' => $v['target_akademik'] ?? null,
            'target_karakter' => $v['target_karakter'] ?? null,
            'target_prioritas_nasional' => $v['target_prioritas_nasional'] ?? null,
            'jadwal_pertemuan_berkala' => $v['jadwal_pertemuan_berkala'] ?? null,
            'status' => 'berjalan',
        ]);

        $this->logGtkActivity('rencana_guru_wali', 'Menyimpan rencana kerja pendampingan Guru Wali: ' . $v['judul']);

        return redirect()->back()->with('success', 'Rencana pendampingan Guru Wali berhasil disimpan.');
    }

    public function storeKolaborasiGuruWali(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $gtkId = (int) ($gtk->id ?? 0);
        $activeYear = $this->activeYear();
        $gwService = app(GuruWaliService::class);
        $isAdmin = (bool) auth()->user()?->isAdmin();

        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'pihak_tujuan' => 'required|in:wali_kelas,guru_mapel,guru_bk,kepala_sekolah,kesiswaan',
            'target_gtk_id' => 'nullable|integer',
            'topik' => 'required|string|max:200',
            'ringkasan_koordinasi' => 'required|string',
        ]);

        $student = DB::table('siswa')->where('id', $v['siswa_id'])->first();
        if (!$student || (!$isAdmin && (!$gtk || !$gwService->canGtkMentorActively($gtkId, $student, $activeYear)))) {
            return redirect()->back()->with('error', 'Siswa bukan bimbingan aktif Anda.');
        }

        GuruWaliKolaborasi::create([
            'guru_wali_id' => $gtkId,
            'siswa_id' => $student->id,
            'student_key' => $gwService->studentKeyFor($student),
            'school_year_id' => $activeYear?->id,
            'pihak_tujuan' => $v['pihak_tujuan'],
            'target_gtk_id' => !empty($v['target_gtk_id']) ? (int) $v['target_gtk_id'] : null,
            'topik' => $v['topik'],
            'ringkasan_koordinasi' => $v['ringkasan_koordinasi'],
            'status_rujukan' => 'terkirim',
        ]);

        $this->logGtkActivity('kolaborasi_guru_wali', "Mengirim koordinasi/rujukan ({$v['pihak_tujuan']}) untuk {$student->nama}");

        return redirect()->back()->with('success', 'Permintaan kolaborasi / rujukan berhasil dikirim tanpa melanggar batas kerahasiaan BK.');
    }

    public function replyKolaborasiGuruWali(Request $request, $id)
    {
        $kolab = GuruWaliKolaborasi::findOrFail($id);
        $v = $request->validate([
            'status_rujukan' => 'required|in:diproses,selesai',
            'catatan_balasan' => 'required|string|max:2000',
        ]);

        $kolab->update([
            'status_rujukan' => $v['status_rujukan'],
            'catatan_balasan' => $v['catatan_balasan'],
            'ditindaklanjuti_oleh' => auth()->id(),
            'ditindaklanjuti_at' => now(),
        ]);

        $this->logGtkActivity('balas_kolaborasi_guru_wali', 'Memberikan umpan balik koordinasi non-konfidensial #' . $id);

        return redirect()->back()->with('success', 'Tindak lanjut kolaborasi berhasil disimpan.');
    }

    public function storeKomunikasiOrtuGuruWali(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $gtkId = (int) ($gtk->id ?? 0);
        $activeYear = $this->activeYear();
        $gwService = app(GuruWaliService::class);
        $isAdmin = (bool) auth()->user()?->isAdmin();

        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'tanggal' => 'required|date',
            'kanal' => 'required|in:whatsapp,telepon,tatap_muka_sekolah,home_visit,surat',
            'nama_orang_tua_wali' => 'nullable|string|max:150',
            'hubungan' => 'nullable|string|max:60',
            'ringkasan_pembicaraan' => 'required|string',
            'kesepakatan_bersama' => 'nullable|string',
        ]);

        $student = DB::table('siswa')->where('id', $v['siswa_id'])->first();
        if (!$student || (!$isAdmin && (!$gtk || !$gwService->canGtkMentorActively($gtkId, $student, $activeYear)))) {
            return redirect()->back()->with('error', 'Siswa bukan bimbingan aktif Anda.');
        }

        GuruWaliKomunikasiOrtu::create([
            'guru_wali_id' => $gtkId,
            'siswa_id' => $student->id,
            'student_key' => $gwService->studentKeyFor($student),
            'school_year_id' => $activeYear?->id,
            'tanggal' => $v['tanggal'],
            'kanal' => $v['kanal'],
            'nama_orang_tua_wali' => $v['nama_orang_tua_wali'] ?? ($student->nama_ayah ?: ($student->nama_ibu ?: 'Orang Tua/Wali')),
            'hubungan' => $v['hubungan'] ?? 'Orang Tua / Wali',
            'ringkasan_pembicaraan' => $v['ringkasan_pembicaraan'],
            'kesepakatan_bersama' => $v['kesepakatan_bersama'] ?? null,
        ]);

        $this->logGtkActivity('komunikasi_ortu_guru_wali', "Mencatat komunikasi orang tua ({$v['kanal']}) untuk {$student->nama}");

        return redirect()->back()->with('success', 'Log komunikasi dengan orang tua/wali berhasil dicatat.');
    }

    public function storeLaporanGuruWali(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        if (!$gtk) {
            return redirect()->back()->with('error', 'Profil GTK tidak ditemukan.');
        }
        $activeYear = $this->activeYear();

        $v = $request->validate([
            'jenis_laporan' => 'required|in:bulanan,semester,tahunan',
            'bulan' => 'nullable|integer|min:1|max:12',
            'ringkasan_capaian' => 'required|string',
            'kendala_umum' => 'nullable|string',
            'rekomendasi' => 'nullable|string',
            'submit_action' => 'nullable|in:draft,dikirim',
        ]);

        $status = ($v['submit_action'] ?? 'dikirim') === 'draft' ? 'draft' : 'dikirim';

        GuruWaliLaporan::create([
            'gtk_id' => $gtk->id,
            'school_year_id' => $activeYear?->id,
            'tahun_pelajaran' => $activeYear?->year ?? (date('Y') . '/' . (date('Y') + 1)),
            'jenis_laporan' => $v['jenis_laporan'],
            'bulan' => $v['jenis_laporan'] === 'bulanan' ? ($v['bulan'] ?? now()->month) : null,
            'ringkasan_capaian' => $v['ringkasan_capaian'],
            'kendala_umum' => $v['kendala_umum'] ?? null,
            'rekomendasi' => $v['rekomendasi'] ?? null,
            'status' => $status,
            'submitted_at' => $status === 'dikirim' ? now() : null,
        ]);

        $this->logGtkActivity('laporan_guru_wali', "Menyimpan laporan Guru Wali ({$v['jenis_laporan']}) berstatus {$status}");

        return redirect()->back()->with('success', 'Laporan Guru Wali (' . ucfirst($v['jenis_laporan']) . ') berhasil disimpan.');
    }

    public function exportLaporanGuruWali(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        $gtkId = (int) ($gtk->id ?? 0);
        $activeYear = $this->activeYear();
        $gwService = app(GuruWaliService::class);
        $school = DB::table('school_identity')->first();

        $jenis = (string) $request->query('jenis', 'semester');
        if (!in_array($jenis, ['bulanan', 'semester', 'tahunan', 'siswa'], true)) {
            $jenis = 'semester';
        }
        $format = strtolower((string) $request->query('format', 'pdf'));
        $bulan = $request->filled('bulan') ? (int) $request->query('bulan') : (int) now()->month;

        $kopLines = array_values(array_filter([
            'PEMERINTAH PROVINSI NUSA TENGGARA TIMUR',
            'DINAS PENDIDIKAN DAN KEBUDAYAAN',
            strtoupper((string) ($school->nama_sekolah ?? 'SMA NEGERI BENLUTU')),
            $school->alamat ?? null,
        ]));

        if ($jenis === 'siswa') {
            $siswaId = (int) $request->query('siswa_id', 0);
            $student = DB::table('siswa')
                ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                ->where('siswa.id', $siswaId)
                ->select('siswa.*', 'kelas.nama as nama_kelas')
                ->first();

            if (!$student || (!auth()->user()?->isAdmin() && !$gwService->canGtkAccessStudentHistory($gtkId, $student))) {
                return redirect()->route('gtk.guru_wali')->with('error', 'Siswa tidak ditemukan atau akses ditolak.');
            }

            $canWrite = auth()->user()?->isAdmin() || $gwService->canGtkMentorActively($gtkId, $student, $activeYear);
            $continuity = $gwService->buildStudentContinuityReport($student, $canWrite ? null : $gtkId);

            if ($format === 'excel') {
                $rows = [];
                foreach ($continuity['notes'] as $idx => $n) {
                    $rows[] = [
                        $idx + 1,
                        format_tanggal_indo($n->tanggal),
                        $n->tahun_ajaran ? ($n->tahun_ajaran . ' (' . ($n->semester_ajaran ?? '-') . ')') : '-',
                        'Tugas #' . ($n->tugas_ke ?? 1),
                        $n->topik,
                        strip_tags((string) ($n->permasalahan ?? '-')),
                        strip_tags((string) ($n->solusi_tindakan ?? '-')),
                        $n->status_tindak_lanjut ?? 'selesai',
                        $n->nama_guru_wali ?? '-',
                    ];
                }
                return ExcelHelper::download(
                    'Riwayat_Pendampingan_' . Str::slug($student->nama) . '.xlsx',
                    ['No', 'Tanggal', 'Tahun Ajaran', 'Tugas Utama', 'Topik', 'Permasalahan', 'Solusi / Tindak Lanjut', 'Status TL', 'Guru Wali'],
                    $rows,
                    'Riwayat Siswa',
                    'RIWAYAT PENDAMPINGAN BERKELANJUTAN — ' . strtoupper($student->nama),
                    $kopLines
                );
            }

            return view('pages.gtk.guru_wali_report_pdf', [
                'title' => 'Laporan Riwayat Pendampingan Siswa - ' . $student->nama,
                'jenis' => 'siswa',
                'school' => $school,
                'gtk' => $gtk,
                'activeYear' => $activeYear,
                'student' => $student,
                'continuity' => $continuity,
                'tugasList' => GuruWaliService::TUGAS_UTAMA,
            ]);
        }

        $report = $gwService->buildPeriodReportData($gtkId, $jenis, $activeYear, $bulan);

        if ($format === 'excel') {
            $rows = [];
            foreach ($report['notes'] as $idx => $n) {
                $rows[] = [
                    $idx + 1,
                    format_tanggal_indo($n->tanggal),
                    $n->nama_siswa ?? '-',
                    $n->nama_kelas ?? '-',
                    'Tugas #' . ($n->tugas_ke ?? 1),
                    $n->topik,
                    $n->nama_program_prioritas ?? '-',
                    strip_tags((string) ($n->solusi_tindakan ?? '-')),
                    $n->status_tindak_lanjut ?? 'selesai',
                ];
            }
            return ExcelHelper::download(
                'Laporan_Guru_Wali_' . ucfirst($jenis) . '_' . date('Ymd_Hi') . '.xlsx',
                ['No', 'Tanggal', 'Siswa', 'Kelas', 'Tugas Utama', 'Topik', 'Program Prioritas', 'Solusi / Tindak Lanjut', 'Status TL'],
                $rows,
                'Laporan ' . ucfirst($jenis),
                'LAPORAN PENDAMPINGAN GURU WALI (' . strtoupper($jenis) . ') — ' . strtoupper($gtk->nama ?? 'GTK'),
                $kopLines
            );
        }

        return view('pages.gtk.guru_wali_report_pdf', [
            'title' => 'Laporan Guru Wali (' . ucfirst($jenis) . ')',
            'jenis' => $jenis,
            'school' => $school,
            'gtk' => $gtk,
            'activeYear' => $activeYear,
            'report' => $report,
            'tugasList' => GuruWaliService::TUGAS_UTAMA,
        ]);
    }
}
