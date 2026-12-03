<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ResolvesPortalContext;
use App\Http\Controllers\Controller;
use App\Services\FaceRecognitionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FaceEnrollmentController extends Controller
{
    use ResolvesPortalContext;

    public function __construct(private readonly FaceRecognitionService $faceService)
    {
    }

    private function isWaliKelasContext(Request $request): bool
    {
        return $request->is('gtk/wali-kelas/*') || $request->is('gtk/wali_kelas/*');
    }

    private function baseUrl(Request $request): string
    {
        return $this->isWaliKelasContext($request)
            ? url('gtk/wali-kelas/wajah')
            : url('admin/absensi/wajah');
    }

    public function index(Request $request)
    {
        $isWali = $this->isWaliKelasContext($request);
        $baseUrl = $this->baseUrl($request);
        $activeYear = $this->activeYear();
        $faceSettings = $this->faceService->getSettings();

        $tab = $isWali ? 'siswa' : (in_array($request->get('tab'), ['siswa', 'gtk'], true) ? $request->get('tab') : 'siswa');
        $statusFilter = strtolower(trim((string) $request->get('status', '')));
        $keyword = trim((string) $request->get('keyword', ''));
        $perPage = $request->get('per_page', '10');

        $waliKelasObj = null;
        $selfGtk = null;
        $kelasList = collect();

        if ($isWali) {
            $waliKelasObj = $this->resolveWaliKelas($request);
            $selfGtk = $this->resolveGtk($request);
            if ($waliKelasObj) {
                $kelasList = collect([$waliKelasObj]);
            }
        } else {
            if (Schema::hasTable('kelas')) {
                $qKelas = DB::table('kelas')->orderBy('tingkat')->orderBy('nama');
                if ($activeYear && Schema::hasColumn('kelas', 'tahun_ajaran_id')) {
                    $forYear = (clone $qKelas)->where('tahun_ajaran_id', $activeYear->id)->get();
                    $kelasList = $forYear->isNotEmpty() ? $forYear : $qKelas->get();
                } else {
                    $kelasList = $qKelas->get();
                }
            }
        }

        // Summary stats
        $siswaBase = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->where(function ($q) {
                $q->whereNull('siswa.status')
                    ->orWhereNotIn(DB::raw('LOWER(TRIM(siswa.status))'), ['keluar', 'pindah', 'mutasi', 'do', 'lulus', 'alumni']);
            });

        if ($isWali) {
            $siswaBase->where('siswa.id_kelas', $waliKelasObj->id ?? -1);
        } elseif ($activeYear && Schema::hasColumn('siswa', 'school_year_id')) {
            $hasYearRows = DB::table('siswa')->where('school_year_id', $activeYear->id)->exists();
            if ($hasYearRows) {
                $siswaBase->where('siswa.school_year_id', $activeYear->id);
            }
        }

        $totalSiswa = (clone $siswaBase)->count();
        $enrolledSiswa = (clone $siswaBase)->whereNotNull('siswa.face_descriptor')->where('siswa.face_descriptor', '!=', '')->count();

        $totalGtk = 0;
        $enrolledGtk = 0;
        if (! $isWali) {
            $gtkBase = DB::table('gtk')
                ->where(fn ($q) => $q->whereNull('status_kepegawaian')->orWhere('status_kepegawaian', '!=', 'Pensiun'));
            $totalGtk = (clone $gtkBase)->count();
            $enrolledGtk = (clone $gtkBase)->whereNotNull('face_descriptor')->where('face_descriptor', '!=', '')->count();
        }

        // Build paginated listing
        if ($tab === 'gtk' && ! $isWali) {
            $query = DB::table('gtk')
                ->where(fn ($q) => $q->whereNull('status_kepegawaian')->orWhere('status_kepegawaian', '!=', 'Pensiun'))
                ->select([
                    'id', 'nama', 'nip', 'nuptk', 'jk', 'foto', 'jenis_ptk',
                    'face_descriptor', 'face_enrolled_at', 'face_enrolled_by',
                ]);

            if ($statusFilter === 'sudah') {
                $query->whereNotNull('face_descriptor')->where('face_descriptor', '!=', '');
            } elseif ($statusFilter === 'belum') {
                $query->where(fn ($q) => $q->whereNull('face_descriptor')->orWhere('face_descriptor', ''));
            }

            if ($keyword !== '') {
                $query->where(fn ($q) => $q->where('nama', 'like', "%{$keyword}%")->orWhere('nip', 'like', "%{$keyword}%")->orWhere('nuptk', 'like', "%{$keyword}%"));
            }

            $query->orderByRaw("CASE WHEN face_descriptor IS NULL OR face_descriptor = '' THEN 0 ELSE 1 END ASC")
                ->orderBy('nama');

            $limit = $perPage === 'all' ? max($totalGtk, 1) : (in_array((int) $perPage, [10, 25, 50], true) ? (int) $perPage : 10);
            $records = $query->paginate($limit)->withQueryString();
        } else {
            $query = (clone $siswaBase)->select([
                'siswa.id', 'siswa.nama', 'siswa.nisn', 'siswa.nipd', 'siswa.jk', 'siswa.foto',
                'siswa.id_kelas', 'kelas.nama as nama_kelas',
                'siswa.face_descriptor', 'siswa.face_enrolled_at', 'siswa.face_enrolled_by',
            ]);

            if (! $isWali && $request->filled('id_kelas')) {
                $query->where('siswa.id_kelas', (int) $request->get('id_kelas'));
            }

            if ($statusFilter === 'sudah') {
                $query->whereNotNull('siswa.face_descriptor')->where('siswa.face_descriptor', '!=', '');
            } elseif ($statusFilter === 'belum') {
                $query->where(fn ($q) => $q->whereNull('siswa.face_descriptor')->orWhere('siswa.face_descriptor', ''));
            }

            if ($keyword !== '') {
                $query->where(fn ($q) => $q->where('siswa.nama', 'like', "%{$keyword}%")->orWhere('siswa.nisn', 'like', "%{$keyword}%")->orWhere('siswa.nipd', 'like', "%{$keyword}%"));
            }

            $query->orderByRaw("CASE WHEN siswa.face_descriptor IS NULL OR siswa.face_descriptor = '' THEN 0 ELSE 1 END ASC")
                ->orderBy('kelas.nama')
                ->orderBy('siswa.nama');

            $limit = $perPage === 'all' ? max($totalSiswa, 1) : (in_array((int) $perPage, [10, 25, 50], true) ? (int) $perPage : 10);
            $records = $query->paginate($limit)->withQueryString();
        }

        return view('pages.admin.absensi.face_enrollment', [
            'title' => $isWali ? 'Pendaftaran Wajah Siswa (Wali Kelas)' : 'Pendaftaran Wajah Absensi (GTK & Siswa)',
            'isWali' => $isWali,
            'baseUrl' => $baseUrl,
            'waliKelas' => $waliKelasObj,
            'selfGtk' => $selfGtk,
            'kelasList' => $kelasList,
            'tab' => $tab,
            'records' => $records,
            'faceSettings' => $faceSettings,
            'stats' => [
                'siswa_total' => $totalSiswa,
                'siswa_enrolled' => $enrolledSiswa,
                'siswa_pending' => max(0, $totalSiswa - $enrolledSiswa),
                'gtk_total' => $totalGtk,
                'gtk_enrolled' => $enrolledGtk,
                'gtk_pending' => max(0, $totalGtk - $enrolledGtk),
            ],
            'filters' => [
                'id_kelas' => $request->get('id_kelas', ''),
                'status' => $statusFilter,
                'keyword' => $keyword,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function saveFace(Request $request)
    {
        $isWali = $this->isWaliKelasContext($request);
        $targetType = strtolower(trim((string) $request->input('target_type', 'siswa')));
        $targetId = (int) $request->input('target_id', 0);

        if (! in_array($targetType, ['siswa', 'gtk'], true) || $targetId <= 0) {
            return response()->json(['ok' => false, 'message' => 'Target pendaftaran wajah tidak valid.'], 422);
        }

        // Strict scope enforcement for Wali Kelas
        if ($isWali) {
            if ($targetType === 'gtk') {
                $selfGtk = $this->resolveGtk($request);
                if (! $selfGtk || (int) $selfGtk->id !== $targetId) {
                    return response()->json(['ok' => false, 'message' => 'Wali Kelas hanya dapat mendaftarkan wajahnya sendiri untuk akun GTK.'], 403);
                }
            } else {
                $waliKelas = $this->resolveWaliKelas($request);
                $inClass = $waliKelas && DB::table('siswa')
                    ->where('id', $targetId)
                    ->where('id_kelas', $waliKelas->id)
                    ->exists();
                if (! $inClass) {
                    return response()->json(['ok' => false, 'message' => 'Anda hanya diizinkan mendaftarkan wajah siswa di kelas binaan Anda.'], 403);
                }
            }
        }

        $vector = $this->faceService->parseDescriptor($request->input('descriptor'));
        if (! $vector) {
            return response()->json(['ok' => false, 'message' => 'Vektor wajah (128-D) tidak valid. Ulangi pemindaian wajah dengan pencahayaan jelas.'], 422);
        }

        $actor = auth()->user()?->name ?? auth()->user()?->username ?? ($isWali ? 'Wali Kelas' : 'Admin');
        $table = $targetType === 'gtk' ? 'gtk' : 'siswa';

        if (! Schema::hasColumn($table, 'face_descriptor')) {
            return response()->json([
                'ok' => false,
                'message' => 'Kolom biometrik wajah (face_descriptor) belum tersedia di database server. Minta Admin menjalankan migrasi database terlebih dahulu.',
            ], 503);
        }

        $payload = [
            'face_descriptor' => $this->faceService->encodeDescriptor($vector),
        ];
        if (Schema::hasColumn($table, 'face_enrolled_at')) {
            $payload['face_enrolled_at'] = now();
        }
        if (Schema::hasColumn($table, 'face_enrolled_by')) {
            $payload['face_enrolled_by'] = $actor;
        }
        if (Schema::hasColumn($table, 'updated_at')) {
            $payload['updated_at'] = now();
        }

        $updated = DB::table($table)->where('id', $targetId)->update($payload);

        if (! $updated) {
            return response()->json(['ok' => false, 'message' => 'Data tidak ditemukan di database.'], 404);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Wajah berhasil didaftarkan dan siap digunakan untuk absensi pengenalan wajah.',
            'enrolled_at' => format_tanggal_indo(now(), true),
            'enrolled_by' => $actor,
        ]);
    }

    public function resetFace(Request $request, string $targetType, int $targetId)
    {
        $isWali = $this->isWaliKelasContext($request);
        $targetType = strtolower(trim($targetType));

        if (! in_array($targetType, ['siswa', 'gtk'], true)) {
            return redirect()->back()->with('error', 'Target reset tidak valid.');
        }

        if ($isWali) {
            if ($targetType === 'gtk') {
                $selfGtk = $this->resolveGtk($request);
                if (! $selfGtk || (int) $selfGtk->id !== $targetId) {
                    return redirect()->back()->with('error', 'Akses ditolak.');
                }
            } else {
                $waliKelas = $this->resolveWaliKelas($request);
                $inClass = $waliKelas && DB::table('siswa')
                    ->where('id', $targetId)
                    ->where('id_kelas', $waliKelas->id)
                    ->exists();
                if (! $inClass) {
                    return redirect()->back()->with('error', 'Anda hanya dapat mereset data wajah siswa di kelas binaan Anda.');
                }
            }
        }

        $table = $targetType === 'gtk' ? 'gtk' : 'siswa';
        $resetPayload = [
            'face_descriptor' => null,
        ];
        if (Schema::hasColumn($table, 'face_enrolled_at')) {
            $resetPayload['face_enrolled_at'] = null;
        }
        if (Schema::hasColumn($table, 'face_enrolled_by')) {
            $resetPayload['face_enrolled_by'] = null;
        }
        if (Schema::hasColumn($table, 'updated_at')) {
            $resetPayload['updated_at'] = now();
        }
        DB::table($table)->where('id', $targetId)->update($resetPayload);

        return redirect()->back()->with('success', 'Data pengenalan wajah berhasil direset. Silakan daftarkan ulang.');
    }

    /**
     * Self-enrollment page for GTK (1x enroll then locked; only Admin can reset).
     */
    public function gtkSelfEnroll(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        if (!$gtk) {
            return redirect()->route('gtk.dashboard')->with('error', 'Data GTK untuk akun Anda tidak ditemukan.');
        }

        return view('pages.gtk.wajah_mandiri', [
            'title' => 'Pendaftaran Wajah Mandiri (GTK)',
            'gtk' => $gtk,
            'isEnrolled' => !empty($gtk->face_descriptor),
            'faceSettings' => $this->faceService->getSettings(),
        ]);
    }

    /**
     * Persist GTK self-enrolled 128-D face descriptor once; reject if already locked.
     */
    public function gtkSelfEnrollSave(Request $request)
    {
        $gtk = $this->resolveGtk($request);
        if (!$gtk) {
            return response()->json(['ok' => false, 'message' => 'Data GTK tidak ditemukan.'], 404);
        }

        if (!empty($gtk->face_descriptor)) {
            return response()->json([
                'ok' => false,
                'message' => 'Data wajah Anda sudah terdaftar dan terkunci. Hubungi Administrator apabila perlu reset ulang.',
            ], 423);
        }

        $vector = $this->faceService->parseDescriptor($request->input('descriptor'));
        if (!$vector) {
            return response()->json([
                'ok' => false,
                'message' => 'Vektor wajah (128-D) tidak valid. Ulangi pemindaian di tempat bercahaya cukup.',
            ], 422);
        }

        if (! Schema::hasColumn('gtk', 'face_descriptor')) {
            return response()->json([
                'ok' => false,
                'message' => 'Kolom biometrik wajah belum aktif di database server. Minta Admin menjalankan migrasi database terlebih dahulu.',
            ], 503);
        }

        $actor = 'Mandiri (' . ($gtk->nama ?: (auth()->user()?->name ?? 'GTK')) . ')';
        $payload = [
            'face_descriptor' => $this->faceService->encodeDescriptor($vector),
        ];
        if (Schema::hasColumn('gtk', 'face_enrolled_at')) {
            $payload['face_enrolled_at'] = now();
        }
        if (Schema::hasColumn('gtk', 'face_enrolled_by')) {
            $payload['face_enrolled_by'] = $actor;
        }
        if (Schema::hasColumn('gtk', 'updated_at')) {
            $payload['updated_at'] = now();
        }
        DB::table('gtk')->where('id', $gtk->id)->update($payload);

        return response()->json([
            'ok' => true,
            'message' => 'Wajah Anda berhasil didaftarkan dan dikunci. Anda siap menggunakan absensi pengenalan wajah.',
            'enrolled_at' => format_tanggal_indo(now(), true),
        ]);
    }
}
