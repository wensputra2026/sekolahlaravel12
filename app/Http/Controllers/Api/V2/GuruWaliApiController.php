<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\GuruWaliKolaborasi;
use App\Models\GuruWaliKomunikasiOrtu;
use App\Models\GuruWaliSk;
use App\Models\MasterProgramPrioritas;
use App\Models\TahunAjaran;
use App\Services\ActivityLogService;
use App\Services\GuruWaliService;
use App\Services\PortalNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GuruWaliApiController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly GuruWaliService $guruWaliService)
    {
    }

    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        if (!$gtkId) {
            return $this->fail('Akun Anda tidak terhubung dengan profil GTK.', 403);
        }

        $activeYear = TahunAjaran::current();
        $policy = $this->guruWaliService->getPolicySettings();
        $students = $this->guruWaliService->buildMenteeSummaries($gtkId, $activeYear);

        $sk = Schema::hasTable('guru_wali_sk') && $activeYear
            ? GuruWaliSk::where('tahun_pelajaran', $activeYear->year)->orderByDesc('id')->first()
            : null;

        // Single GROUP BY query replaces 8 individual COUNT queries (eliminates N+1)
        $countsByTugas = Schema::hasTable('catatan_pendampingan')
            ? DB::table('catatan_pendampingan')
                ->where('guru_wali_id', $gtkId)
                ->when(Schema::hasColumn('catatan_pendampingan', 'archived_at'), fn ($q) => $q->whereNull('archived_at'))
                ->select('tugas_ke', DB::raw('COUNT(*) as total'))
                ->groupBy('tugas_ke')
                ->pluck('total', 'tugas_ke')
                ->all()
            : [];

        $tugasRecap = [];
        foreach (GuruWaliService::TUGAS_UTAMA as $num => $meta) {
            $tugasRecap[] = [
                'tugas_ke' => $num,
                'kode' => $meta['kode'],
                'judul' => $meta['judul'],
                'ringkas' => $meta['ringkas'],
                'jumlah_catatan' => (int) ($countsByTugas[$num] ?? 0),
            ];
        }

        return $this->ok([
            'active_year' => $activeYear,
            'policy' => $policy,
            'sk' => $sk,
            'total_students' => $students->count(),
            'early_warning_students' => $students->where('needs_attention', true)->count(),
            'total_notes' => (int) $students->sum('catatan_count'),
            'tugas_utama' => $tugasRecap,
        ]);
    }

    public function students(Request $request): JsonResponse
    {
        $gtkId = (int) ($request->user()->getGtkId() ?? 0);
        if (!$gtkId) {
            return $this->fail('Akun Anda tidak terhubung dengan profil GTK.', 403);
        }

        $activeYear = TahunAjaran::current();
        $students = $this->guruWaliService->buildMenteeSummaries($gtkId, $activeYear);

        return $this->ok($students->map(fn ($s) => [
            'id' => (int) $s->id,
            'student_key' => $s->student_key,
            'nama' => $s->nama,
            'nisn' => $s->nisn,
            'nipd' => $s->nipd,
            'jk' => $s->jk,
            'kelas' => $s->nama_kelas ?? '-',
            'hp' => $s->hp ?? null,
            'no_wa_ortu' => $s->no_wa_ortu ?? null,
            'catatan_count' => (int) ($s->catatan_count ?? 0),
            'open_tindak_lanjut' => (int) ($s->open_tindak_lanjut ?? 0),
            'alpha_count' => (int) ($s->alpha_count ?? 0),
            'terlambat_count' => (int) ($s->terlambat_count ?? 0),
            'poin_pelanggaran' => (int) ($s->poin_pelanggaran ?? 0),
            'needs_attention' => (bool) ($s->needs_attention ?? false),
            'early_warning_flags' => $s->early_warning_flags ?? [],
        ])->values());
    }

    public function studentCatatan(Request $request, int $siswaId): JsonResponse
    {
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        $isAdmin = $user->isAdmin();

        $siswa = DB::table('siswa')->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->where('siswa.id', $siswaId)
            ->select('siswa.*', 'kelas.nama as nama_kelas')
            ->first();

        if (!$siswa || (!$isAdmin && (!$gtkId || !$this->guruWaliService->canGtkAccessStudentHistory($gtkId, $siswa)))) {
            return $this->fail('Anda tidak memiliki akses ke data pendampingan siswa ini.', 403);
        }

        $activeYear = TahunAjaran::current();
        $canWrite = $isAdmin || ($gtkId && $this->guruWaliService->canGtkMentorActively($gtkId, $siswa, $activeYear));
        $continuity = $this->guruWaliService->buildStudentContinuityReport($siswa, $canWrite ? null : $gtkId);

        return $this->ok([
            'can_write' => $canWrite,
            'student' => [
                'id' => (int) $siswa->id,
                'nama' => $siswa->nama,
                'nisn' => $siswa->nisn,
                'kelas' => $siswa->nama_kelas ?? '-',
                'no_wa_ortu' => $siswa->no_wa_ortu ?? null,
            ],
            'assignments' => $continuity['assignments'],
            'notes' => $continuity['notes'],
            'komunikasi' => $continuity['komunikasi'],
            'kolaborasi' => $continuity['kolaborasi'],
        ]);
    }

    public function storeCatatan(Request $request): JsonResponse
    {
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        $isAdmin = $user->isAdmin();

        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'tanggal' => 'required|date',
            'topik' => 'required|string|max:200',
            'tugas_ke' => 'nullable|integer|min:1|max:8',
            'program_prioritas_id' => 'nullable|integer',
            'metode' => 'nullable|string|max:40',
            'permasalahan' => 'nullable|string|max:4000',
            'solusi_tindakan' => 'nullable|string|max:4000',
            'status_tindak_lanjut' => 'nullable|in:terbuka,dipantau,selesai',
            'visibilitas_siswa' => 'nullable|boolean',
            'catatan' => 'nullable|string|max:4000',
        ]);

        $student = DB::table('siswa')->where('id', $v['siswa_id'])->first();
        $activeYear = TahunAjaran::current();

        if (!$student || (!$isAdmin && (!$gtkId || !$this->guruWaliService->canGtkMentorActively($gtkId, $student, $activeYear)))) {
            return $this->fail('Siswa tersebut bukan bimbingan aktif Anda.', 403);
        }

        $tugasKe = (int) ($v['tugas_ke'] ?? 1);
        $visibilitasSiswa = $request->has('visibilitas_siswa') ? $request->boolean('visibilitas_siswa') : true;

        $id = DB::table('catatan_pendampingan')->insertGetId([
            'guru_wali_id' => $gtkId ?: ($student->guru_wali_id ?? null),
            'siswa_id' => $student->id,
            'tahun_ajaran_id' => $activeYear?->id,
            'student_key' => $this->guruWaliService->studentKeyFor($student),
            'tanggal' => $v['tanggal'],
            'topik' => $v['topik'],
            'tugas_ke' => $tugasKe,
            'kategori_bidang' => GuruWaliService::TUGAS_UTAMA[$tugasKe]['kategori_bidang'] ?? 'akademik',
            'program_prioritas_id' => $v['program_prioritas_id'] ?? null,
            'metode' => $v['metode'] ?? 'tatap_muka',
            'permasalahan' => sanitize_rich_note($v['permasalahan'] ?? null) ?: null,
            'solusi_tindakan' => sanitize_rich_note($v['solusi_tindakan'] ?? null) ?: null,
            'status_tindak_lanjut' => $v['status_tindak_lanjut'] ?? 'selesai',
            'visibilitas_siswa' => $visibilitasSiswa,
            'catatan' => sanitize_rich_note($v['catatan'] ?? null) ?: null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        ActivityLogService::log('catatan_guru_wali', "Menambah catatan Guru Wali via API v2 untuk {$student->nama}", $user, $request);

        if ($visibilitasSiswa) {
            PortalNotificationService::notifyStudentBySiswaId(
                (int) $student->id,
                'gw_catatan_' . $id,
                'info',
                'Guru Wali',
                'Bimbingan Guru Wali: ' . Str::limit($v['topik'], 70),
                'Arahan baru dari Guru Wali (' . format_tanggal_indo($v['tanggal']) . ').',
                url('siswa/bimbingan?tab=guru_wali')
            );
        }

        return $this->ok(['id' => $id], 'Catatan pendampingan berhasil disimpan.', [], 201);
    }

    public function archiveCatatan(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        $catatan = DB::table('catatan_pendampingan')->where('id', $id)->first();

        if (!$catatan || (!$user->isAdmin() && (int) $catatan->guru_wali_id !== $gtkId)) {
            return $this->fail('Catatan tidak ditemukan atau akses ditolak.', 403);
        }

        DB::table('catatan_pendampingan')->where('id', $id)->update([
            'archived_at' => now(),
            'archived_by' => $user->id,
            'alasan_arsip' => trim((string) $request->input('alasan', 'Diarsipkan via Mobile v2')),
            'updated_at' => now(),
        ]);

        return $this->ok(null, 'Catatan berhasil diarsipkan.');
    }

    public function programs(): JsonResponse
    {
        return $this->ok([
            'tugas_utama' => array_values(GuruWaliService::TUGAS_UTAMA),
            'programs' => Schema::hasTable('master_program_prioritas')
                ? MasterProgramPrioritas::where('is_active', true)->orderBy('urutan')->get()
                : [],
        ]);
    }

    public function storeKolaborasi(Request $request): JsonResponse
    {
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'pihak_tujuan' => 'required|in:wali_kelas,guru_mapel,guru_bk,kepala_sekolah,kesiswaan',
            'topik' => 'required|string|max:200',
            'ringkasan_koordinasi' => 'required|string',
        ]);

        $student = DB::table('siswa')->where('id', $v['siswa_id'])->first();
        if (!$student || (!$user->isAdmin() && !$this->guruWaliService->canGtkMentorActively($gtkId, $student))) {
            return $this->fail('Siswa bukan bimbingan aktif Anda.', 403);
        }

        $row = GuruWaliKolaborasi::create([
            'guru_wali_id' => $gtkId,
            'siswa_id' => $student->id,
            'student_key' => $this->guruWaliService->studentKeyFor($student),
            'school_year_id' => TahunAjaran::current()?->id,
            'pihak_tujuan' => $v['pihak_tujuan'],
            'topik' => $v['topik'],
            'ringkasan_koordinasi' => $v['ringkasan_koordinasi'],
            'status_rujukan' => 'terkirim',
        ]);

        return $this->ok($row, 'Rujukan/koordinasi berhasil dikirim.', [], 201);
    }

    public function storeKomunikasi(Request $request): JsonResponse
    {
        $user = $request->user();
        $gtkId = (int) ($user->getGtkId() ?? 0);
        $v = $request->validate([
            'siswa_id' => 'required|integer',
            'tanggal' => 'required|date',
            'kanal' => 'required|in:whatsapp,telepon,tatap_muka_sekolah,home_visit,surat',
            'nama_orang_tua_wali' => 'nullable|string|max:150',
            'ringkasan_pembicaraan' => 'required|string',
            'kesepakatan_bersama' => 'nullable|string',
        ]);

        $student = DB::table('siswa')->where('id', $v['siswa_id'])->first();
        if (!$student || (!$user->isAdmin() && !$this->guruWaliService->canGtkMentorActively($gtkId, $student))) {
            return $this->fail('Siswa bukan bimbingan aktif Anda.', 403);
        }

        $row = GuruWaliKomunikasiOrtu::create([
            'guru_wali_id' => $gtkId,
            'siswa_id' => $student->id,
            'student_key' => $this->guruWaliService->studentKeyFor($student),
            'school_year_id' => TahunAjaran::current()?->id,
            'tanggal' => $v['tanggal'],
            'kanal' => $v['kanal'],
            'nama_orang_tua_wali' => $v['nama_orang_tua_wali'] ?? ($student->nama_ayah ?: 'Orang Tua/Wali'),
            'ringkasan_pembicaraan' => $v['ringkasan_pembicaraan'],
            'kesepakatan_bersama' => $v['kesepakatan_bersama'] ?? null,
        ]);

        return $this->ok($row, 'Log komunikasi orang tua berhasil disimpan.', [], 201);
    }

    public function siswaBimbingan(Request $request): JsonResponse
    {
        $user = $request->user();
        $siswaId = (int) ($user->getSiswaId() ?? 0);
        if (!$siswaId) {
            return $this->fail('Akun bukan profil siswa.', 403);
        }

        $siswa = DB::table('siswa')->where('id', $siswaId)->first();
        if (!$siswa) {
            return $this->fail('Data siswa tidak ditemukan.', 404);
        }

        $guruWali = $siswa->guru_wali_id ? DB::table('gtk')->where('id', $siswa->guru_wali_id)->first(['id', 'nama', 'nip', 'nuptk', 'hp', 'foto']) : null;
        $candidateIds = $this->guruWaliService->candidateSiswaIds($siswa);
        $sKey = $this->guruWaliService->studentKeyFor($siswa);

        $notes = DB::table('catatan_pendampingan as cp')
            ->leftJoin('gtk', 'gtk.id', '=', 'cp.guru_wali_id')
            ->leftJoin('master_program_prioritas as mpp', 'mpp.id', '=', 'cp.program_prioritas_id')
            ->where(fn ($q) => $q->whereIn('cp.siswa_id', $candidateIds)->orWhere('cp.student_key', $sKey))
            ->when(Schema::hasColumn('catatan_pendampingan', 'archived_at'), fn ($q) => $q->whereNull('cp.archived_at'))
            ->when(Schema::hasColumn('catatan_pendampingan', 'visibilitas_siswa'), fn ($q) => $q->where('cp.visibilitas_siswa', 1))
            ->select('cp.id', 'cp.tanggal', 'cp.tugas_ke', 'cp.topik', 'cp.permasalahan', 'cp.solusi_tindakan', 'cp.status_tindak_lanjut', 'gtk.nama as nama_guru_wali', 'mpp.nama_program as nama_program_prioritas')
            ->orderByDesc('cp.tanggal')
            ->orderByDesc('cp.id')
            ->get();

        return $this->ok([
            'guru_wali' => $guruWali,
            'notes' => $notes,
            'total_poin_tata_tertib' => Schema::hasTable('bk_pelanggaran')
                ? (int) DB::table('bk_pelanggaran')->whereIn('siswa_id', $candidateIds)->sum('poin')
                : 0,
        ]);
    }
}
