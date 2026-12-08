<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gtk;
use App\Models\GuruWaliPenugasan;
use App\Models\GuruWaliSk;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Services\ActivityLogService;
use App\Services\GuruWaliService;
use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GuruWaliController extends Controller
{
    public function __construct(private readonly GuruWaliService $guruWaliService)
    {
    }

    public function index(Request $request)
    {
        $activeYear = TahunAjaran::current();
        $policy = $this->guruWaliService->getPolicySettings();

        $query = $this->guruWaliService->eligibleGuruQuery()
            ->withCount(['anakWali' => function ($q) use ($activeYear) {
                $q->where('status', 'Aktif');
                if ($activeYear) {
                    $q->where('school_year_id', $activeYear->id);
                }
            }]);

        if ($request->filled('keyword')) {
            $keyword = trim((string) $request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('nama', 'like', "%{$keyword}%")
                    ->orWhere('nip', 'like', "%{$keyword}%")
                    ->orWhere('nuptk', 'like', "%{$keyword}%");
            });
        }

        $gtk_list = $query->orderBy('nama', 'asc')->get()->map(function ($g) {
            $g->jabatan_tampil = $this->guruWaliService->formatGtkJabatan($g);
            return $g;
        });

        $activeStudentsCount = Siswa::where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->count();

        $assignedStudentsCount = Siswa::where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->whereNotNull('guru_wali_id')
            ->count();

        $skList = Schema::hasTable('guru_wali_sk')
            ? GuruWaliSk::orderByDesc('tanggal_sk')->orderByDesc('id')->limit(10)->get()
            : collect();

        $recentHistory = Schema::hasTable('guru_wali_penugasan')
            ? DB::table('guru_wali_penugasan as gwp')
                ->leftJoin('gtk', 'gtk.id', '=', 'gwp.gtk_id')
                ->leftJoin('siswa', 'siswa.id', '=', 'gwp.siswa_id')
                ->select('gwp.*', 'gtk.nama as nama_guru', 'siswa.nama as nama_siswa', 'siswa.nisn')
                ->orderByDesc('gwp.id')
                ->limit(15)
                ->get()
            : collect();

        $schoolYears = Schema::hasTable('school_years')
            ? DB::table('school_years')->orderByDesc('id')->get()
            : collect();

        return view('pages.admin.master.guru_wali.index', [
            'title' => 'Manajemen Guru Wali',
            'gtk_list' => $gtk_list,
            'active_year' => $activeYear,
            'keyword' => $request->keyword,
            'policy' => $policy,
            'activeStudentsCount' => $activeStudentsCount,
            'assignedStudentsCount' => $assignedStudentsCount,
            'unassignedStudentsCount' => max(0, $activeStudentsCount - $assignedStudentsCount),
            'skList' => $skList,
            'recentHistory' => $recentHistory,
            'schoolYears' => $schoolYears,
            'dapodikPreview' => session('guru_wali_dapodik_preview'),
        ]);
    }

    public function studentsJson($id_gtk)
    {
        $gtk = Gtk::findOrFail($id_gtk);
        $activeYear = TahunAjaran::current();
        $students = Siswa::with('kelas')
            ->where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->orderBy('nama', 'asc')
            ->get()
            ->map(fn ($s) => [
                'id' => (int) $s->id,
                'nama' => $s->nama,
                'nisn' => $s->nisn ?: '-',
                'nipd' => $s->nipd ?: '-',
                'jk' => $s->jk ?: '-',
                'kelas' => $s->kelas?->nama ?: '-',
                'guru_wali_id' => $s->guru_wali_id ? (int) $s->guru_wali_id : null,
            ])
            ->values();

        $assigned = $students
            ->where('guru_wali_id', (int) $id_gtk)
            ->sortBy([
                ['kelas', 'asc'],
                ['nama', 'asc'],
            ])
            ->values();

        return response()->json([
            'status' => 'ok',
            'guru' => [
                'id' => $gtk->id,
                'nama' => $gtk->nama,
                'nip' => $gtk->nip ?: ($gtk->nuptk ?: '-'),
                'jabatan' => $this->guruWaliService->formatGtkJabatan($gtk),
            ],
            'selected_ids' => $assigned->pluck('id')->values(),
            'assigned_students' => $assigned,
            'students' => $students,
        ]);
    }

    public function input($id_gtk)
    {
        $gtk = Gtk::findOrFail($id_gtk);
        $gtk->jabatan_tampil = $this->guruWaliService->formatGtkJabatan($gtk);
        $activeYear = TahunAjaran::current();
        $policy = $this->guruWaliService->getPolicySettings();

        $students_in_wali = Siswa::with('kelas')
            ->where('guru_wali_id', $id_gtk)
            ->where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->orderBy('nama', 'asc')
            ->get();

        $students_available = Siswa::with('kelas')
            ->where('status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
            ->where(function ($q) use ($id_gtk) {
                $q->whereNull('guru_wali_id')
                    ->orWhere('guru_wali_id', '!=', $id_gtk);
            })
            ->orderBy('nama', 'asc')
            ->get();

        $skList = Schema::hasTable('guru_wali_sk')
            ? GuruWaliSk::orderByDesc('tanggal_sk')->orderByDesc('id')->get()
            : collect();

        return view('pages.admin.master.guru_wali.form', [
            'title' => 'Atur Anak Wali - ' . $gtk->nama,
            'gtk' => $gtk,
            'active_year' => $activeYear,
            'policy' => $policy,
            'skList' => $skList,
            'students_in_wali' => $students_in_wali,
            'students_available' => $students_available,
        ]);
    }

    public function save(Request $request, $id_gtk)
    {
        $gtk = Gtk::findOrFail($id_gtk);
        $activeYear = TahunAjaran::current();
        $selectedStudentIds = $request->input('student_ids', []);

        $res = $this->guruWaliService->assignStudentsToGuru(
            (int) $gtk->id,
            is_array($selectedStudentIds) ? $selectedStudentIds : [],
            $activeYear,
            [
                'periode_type' => $request->input('periode_type'),
                'sk_id' => $request->input('sk_id'),
                'alasan_perubahan' => $request->input('alasan_perubahan'),
                'sumber' => 'manual',
                'assigned_by' => auth()->id(),
            ]
        );

        ActivityLogService::log(
            'atur_guru_wali',
            "Memperbarui penugasan Guru Wali untuk {$gtk->nama} (+{$res['assigned']} baru, {$res['reassigned']} pindah wali, {$res['detached']} dilepas)."
        );

        return redirect()->route('admin.master.guru_wali.index')
            ->with('success', "Penugasan Anak Wali untuk {$gtk->nama} tersimpan (+{$res['assigned']} baru, {$res['reassigned']} dialihkan, {$res['detached']} dilepas).");
    }

    public function savePolicy(Request $request)
    {
        $validated = $request->validate([
            'assignment_mode' => 'required|in:tahunan,semester',
            'default_jtm' => 'required|integer|min:1|max:6',
            'ew_alpha_threshold' => 'required|integer|min:1|max:30',
            'ew_terlambat_threshold' => 'required|integer|min:1|max:30',
        ]);

        $this->guruWaliService->updatePolicySettings($validated);
        ActivityLogService::log(
            'ubah_kebijakan_guru_wali',
            'Mengubah kebijakan Guru Wali ke mode ' . strtoupper($validated['assignment_mode']) . ' (' . $validated['default_jtm'] . ' JTM).'
        );

        return redirect()->route('admin.master.guru_wali.index')
            ->with('success', 'Kebijakan Penugasan Guru Wali (Mode ' . ucfirst($validated['assignment_mode']) . ' & ' . $validated['default_jtm'] . ' JTM) berhasil disimpan.');
    }

    public function storeSk(Request $request)
    {
        $v = $request->validate([
            'nomor_sk' => 'required|string|max:120',
            'tanggal_sk' => 'required|date',
            'judul' => 'required|string|max:255',
            'periode_type' => 'required|in:tahunan,semester',
            'ekuivalensi_jtm' => 'required|integer|min:1|max:6',
            'catatan' => 'nullable|string|max:1000',
            'file_sk' => 'nullable|file|extensions:pdf,jpg,jpeg,png|max:10240',
        ]);

        $activeYear = TahunAjaran::current();
        $filePath = null;
        if ($request->hasFile('file_sk') && $request->file('file_sk')->isValid()) {
            $dir = public_path('uploads/guru_wali/sk');
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $ext = $request->file('file_sk')->getClientOriginalExtension();
            $fname = 'sk_guru_wali_' . time() . '.' . $ext;
            $request->file('file_sk')->move($dir, $fname);
            $filePath = 'uploads/guru_wali/sk/' . $fname;
        }

        GuruWaliSk::create([
            'nomor_sk' => $v['nomor_sk'],
            'tanggal_sk' => $v['tanggal_sk'],
            'school_year_id' => $activeYear?->id,
            'tahun_pelajaran' => $activeYear?->year ?? (date('Y') . '/' . (date('Y') + 1)),
            'periode_type' => $v['periode_type'],
            'judul' => $v['judul'],
            'file_sk_path' => $filePath,
            'ekuivalensi_jtm' => (int) $v['ekuivalensi_jtm'],
            'catatan' => $v['catatan'] ?? null,
            'created_by' => auth()->id(),
        ]);

        ActivityLogService::log('tambah_sk_guru_wali', 'Mencatat SK Penugasan Guru Wali No. ' . $v['nomor_sk']);

        return redirect()->route('admin.master.guru_wali.index')
            ->with('success', 'SK Penetapan Guru Wali No. ' . $v['nomor_sk'] . ' berhasil ditambahkan.');
    }

    public function inheritContinuity(Request $request)
    {
        $activeYear = TahunAjaran::current();
        $res = $this->guruWaliService->inheritContinuityForYear($activeYear, auth()->id());

        ActivityLogService::log(
            'wariskan_guru_wali',
            "Mewariskan penugasan Guru Wali berkelanjutan: {$res['inherited']} siswa diwariskan, {$res['already_assigned']} sudah ada."
        );

        return redirect()->route('admin.master.guru_wali.index')->with(
            'success',
            "Pewarisan Pendampingan Berkelanjutan selesai: {$res['inherited']} siswa otomatis melanjutkan Guru Wali sebelumnya, {$res['already_assigned']} sudah terhubung, {$res['skipped_no_history']} belum memiliki riwayat."
        );
    }

    public function syncFromBdc(\App\Services\BenlutuDataCenterSyncService $bdc)
    {
        try {
            $activeYear = TahunAjaran::current();
            $report = $bdc->syncAll(['guru_wali'], [
                'school_year_id' => $activeYear?->id,
                'dry_run' => false,
                'sync_gtk_details' => false,
            ]);
            $gw = $report['entities']['guru_wali'] ?? [];

            if (!empty($gw['error'])) {
                return redirect()->route('admin.master.guru_wali.index')
                    ->with('error', 'Gagal menarik Guru Wali dari BENLUTU DATA CENTER: ' . $gw['error']);
            }
            if (!empty($report['errors'])) {
                return redirect()->route('admin.master.guru_wali.index')
                    ->with('error', 'Gagal sinkronisasi: ' . implode(' | ', $report['errors']));
            }

            $fetched = (int) ($gw['fetched'] ?? 0);
            $updated = (int) ($gw['updated'] ?? 0);
            $unchanged = (int) ($gw['unchanged'] ?? 0);
            $note = trim((string) ($gw['note'] ?? ''));

            if ($fetched === 0) {
                return redirect()->route('admin.master.guru_wali.index')
                    ->with('error', 'Data Guru Wali di BENLUTU DATA CENTER masih kosong. Pastikan file Absensi Dapodik sudah diunggah/push ke Data Center terlebih dahulu.');
            }

            $msg = "Sinkronisasi Guru Wali dari BENLUTU DATA CENTER berhasil! {$updated} siswa diperbarui, {$unchanged} sudah sesuai" . ($note !== '' ? " ({$note})" : '.');

            return redirect()->route('admin.master.guru_wali.index')->with('success', $msg);
        } catch (\Throwable $e) {
            return redirect()->route('admin.master.guru_wali.index')
                ->with('error', 'Gagal menghubungi BENLUTU DATA CENTER: ' . $e->getMessage());
        }
    }

    /**
     * Stage 1: Parse Excel Absensi Dapodik & store non-mutating preview in session.
     */
    public function previewDapodikImport(Request $request)
    {
        $request->validate([
            'absensi_file' => 'required|file|extensions:xls,xlsx|max:20480',
        ], [
            'absensi_file.required' => 'Pilih file Absensi Dapodik (.xls / .xlsx) terlebih dahulu.',
            'absensi_file.extensions' => 'File harus berformat Excel (.xls / .xlsx) hasil ekspor Absensi Dapodik.',
        ]);

        $file = $request->file('absensi_file');
        $activeYear = TahunAjaran::current();

        try {
            $preview = $this->guruWaliService->previewDapodikImport($file->getRealPath(), $activeYear);
        } catch (\Throwable $e) {
            return redirect()->route('admin.master.guru_wali.index')
                ->with('error', 'Gagal membaca file Absensi Dapodik: ' . $e->getMessage());
        }

        if (($preview['total_groups'] ?? 0) === 0) {
            return redirect()->route('admin.master.guru_wali.index')
                ->with('error', 'Tidak ditemukan sheet Guru Wali (Jenis Rombel: 18) di dalam file yang diunggah.');
        }

        session()->put('guru_wali_dapodik_preview', $preview);

        return redirect()->route('admin.master.guru_wali.index')
            ->with('success', 'Pratinjau Impor Dapodik siap: ' . count($preview['new_assignments']) . ' baru, ' . count($preview['reassignments']) . ' berpindah guru, ' . count($preview['unchanged']) . ' tetap. Silakan konfirmasi di bawah.');
    }

    /**
     * Stage 2: Execute validated Dapodik preview transactionally.
     */
    public function confirmDapodikImport(Request $request)
    {
        $preview = session()->get('guru_wali_dapodik_preview');
        if (!is_array($preview)) {
            return redirect()->route('admin.master.guru_wali.index')
                ->with('error', 'Sesi pratinjau impor Dapodik telah berakhir. Silakan unggah ulang file Excel untuk pratinjau.');
        }

        $activeYear = TahunAjaran::current();
        $res = $this->guruWaliService->confirmDapodikImport($preview, $activeYear, [
            'periode_type' => $request->input('periode_type'),
            'sk_id' => $request->input('sk_id'),
            'alasan_perubahan' => $request->input('alasan_perubahan', 'Konfirmasi impor Excel Absensi Dapodik'),
            'detach_unlisted' => $request->boolean('detach_unlisted'),
            'assigned_by' => auth()->id(),
        ]);

        session()->forget('guru_wali_dapodik_preview');

        ActivityLogService::log(
            'import_guru_wali_dapodik',
            "Konfirmasi impor Dapodik Guru Wali: {$res['updated']} diperbarui, {$res['unchanged']} sesuai, {$res['detached']} dilepas."
        );

        return redirect()->route('admin.master.guru_wali.index')
            ->with('success', "Impor Dapodik dikonfirmasi! {$res['updated']} siswa diperbarui, {$res['unchanged']} sudah sesuai, {$res['detached']} dilepas.");
    }

    /**
     * Backward-compatible route alias for `/import-dapodik`: triggers safe Stage 1 Preview first.
     */
    public function importAbsensiDapodik(Request $request)
    {
        return $this->previewDapodikImport($request);
    }

    public function exportExcel(Request $request)
    {
        $activeYear = TahunAjaran::current();
        $policy = $this->guruWaliService->getPolicySettings();
        $gurus = $this->guruWaliService->eligibleGuruQuery()
            ->withCount(['anakWali' => function ($q) use ($activeYear) {
                $q->where('status', 'Aktif');
                if ($activeYear) {
                    $q->where('school_year_id', $activeYear->id);
                }
            }])
            ->orderBy('nama')
            ->get();

        $school = DB::table('school_identity')->first();
        $kopLines = array_values(array_filter([
            'PEMERINTAH PROVINSI NUSA TENGGARA TIMUR',
            'DINAS PENDIDIKAN DAN KEBUDAYAAN',
            strtoupper((string) ($school->nama_sekolah ?? 'SMA NEGERI BENLUTU')),
            $school->alamat ?? null,
        ]));

        $rows = [];
        foreach ($gurus as $i => $g) {
            $noteCount = DB::table('catatan_pendampingan')
                ->where('guru_wali_id', $g->id)
                ->when(Schema::hasColumn('catatan_pendampingan', 'archived_at'), fn ($q) => $q->whereNull('archived_at'))
                ->count();
            $rows[] = [
                $i + 1,
                $g->nama,
                $g->nip ?: ($g->nuptk ?: '-'),
                $this->guruWaliService->formatGtkJabatan($g),
                (int) $g->anak_wali_count,
                $policy['default_jtm'] . ' JTM',
                $noteCount,
            ];
        }

        return ExcelHelper::download(
            'Rekap_Guru_Wali_' . date('Ymd_Hi') . '.xlsx',
            ['No', 'Nama Guru Wali', 'NIP / NUPTK', 'Jabatan / Tugas', 'Jumlah Anak Wali', 'Ekuivalensi Beban Kerja', 'Total Catatan'],
            $rows,
            'Rekap Guru Wali',
            'REKAPITULASI PENUGASAN GURU WALI — T.A. ' . ($activeYear?->year ?? '-') . ' (' . ($activeYear?->semester ?? '-') . ')',
            $kopLines
        );
    }

    public function exportPdf(Request $request)
    {
        $activeYear = TahunAjaran::current();
        $policy = $this->guruWaliService->getPolicySettings();
        $school = DB::table('school_identity')->first();
        $gurus = $this->guruWaliService->eligibleGuruQuery()
            ->withCount(['anakWali' => function ($q) use ($activeYear) {
                $q->where('status', 'Aktif');
                if ($activeYear) {
                    $q->where('school_year_id', $activeYear->id);
                }
            }])
            ->orderBy('nama')
            ->get()
            ->map(function ($g) use ($activeYear) {
                $g->jabatan_tampil = $this->guruWaliService->formatGtkJabatan($g);
                $g->catatan_count = DB::table('catatan_pendampingan')
                    ->where('guru_wali_id', $g->id)
                    ->when(Schema::hasColumn('catatan_pendampingan', 'archived_at'), fn ($q) => $q->whereNull('archived_at'))
                    ->count();
                $g->students_list = Siswa::with('kelas')
                    ->where('guru_wali_id', $g->id)
                    ->where('status', 'Aktif')
                    ->when($activeYear, fn ($q) => $q->where('school_year_id', $activeYear->id))
                    ->orderBy('nama')
                    ->get();
                return $g;
            });

        $sk = Schema::hasTable('guru_wali_sk') && $activeYear
            ? GuruWaliSk::where('tahun_pelajaran', $activeYear->year)->orderByDesc('id')->first()
            : null;

        return view('pages.admin.master.guru_wali.report_pdf', [
            'title' => 'Laporan Rekap Guru Wali Sekolah',
            'school' => $school,
            'activeYear' => $activeYear,
            'policy' => $policy,
            'sk' => $sk,
            'gurus' => $gurus,
        ]);
    }
}
