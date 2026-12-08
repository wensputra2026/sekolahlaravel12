<?php

namespace App\Services;

use App\Models\CatatanPendampingan;
use App\Models\Gtk;
use App\Models\GuruWaliKolaborasi;
use App\Models\GuruWaliKomunikasiOrtu;
use App\Models\GuruWaliLaporan;
use App\Models\GuruWaliPenugasan;
use App\Models\GuruWaliRencana;
use App\Models\GuruWaliSk;
use App\Models\MasterProgramPrioritas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GuruWaliService
{
    /**
     * 8 Tugas Utama Guru Wali sesuai Permendikdasmen No. 11/2025 Pasal 9
     * & Kepmendikdasmen No. 221/P/2025 Lampiran C.
     */
    public const TUGAS_UTAMA = [
        1 => [
            'kode' => 'AKADEMIK',
            'judul' => 'Pendampingan Akademik Menyeluruh & Berkelanjutan',
            'kategori_bidang' => 'akademik',
            'ringkas' => 'Memantau capaian belajar, ketuntasan, kehadiran kelas, dan rencana perbaikan nilai.',
        ],
        2 => [
            'kode' => 'MINAT_BAKAT',
            'judul' => 'Pengembangan Kompetensi, Minat, Bakat & Keterampilan',
            'kategori_bidang' => 'minat_bakat',
            'ringkas' => 'Menggali potensi diri, keikutsertaan ekskul, lomba, dan kesiapan studi lanjut.',
        ],
        3 => [
            'kode' => 'PRIORITAS_NASIONAL',
            'judul' => 'Pengamalan Program Prioritas Nasional',
            'kategori_bidang' => 'prioritas_nasional',
            'ringkas' => 'Mendampingi 7 Kebiasaan Anak Indonesia Hebat, anti-kekerasan, literasi-numerasi, dll.',
        ],
        4 => [
            'kode' => 'KARAKTER_PSIKOSOSIAL',
            'judul' => 'Perkembangan Sosial, Psikologis, Spiritual & Karakter',
            'kategori_bidang' => 'karakter',
            'ringkas' => 'Pembinaan karakter, sikap, spiritualitas, ketahanan emosi, dan rujukan BK bila perlu.',
        ],
        5 => [
            'kode' => 'IDENTIFIKASI_DINI',
            'judul' => 'Identifikasi Dini Potensi Masalah Belajar/Kehadiran/Perilaku',
            'kategori_bidang' => 'kehadiran',
            'ringkas' => 'Deteksi dini tren alfa/terlambat, penurunan nilai, atau pelanggaran tata tertib.',
        ],
        6 => [
            'kode' => 'RUANG_AMAN',
            'judul' => 'Membangun Kedekatan, Kepercayaan & Ruang Aman Murid',
            'kategori_bidang' => 'sosial_emosional',
            'ringkas' => 'Komunikasi personal empatik agar murid nyaman berkonsultasi tanpa takut.',
        ],
        7 => [
            'kode' => 'KOLABORASI_TIM',
            'judul' => 'Kerja Sama dengan Guru Mapel, Wali Kelas & Guru BK',
            'kategori_bidang' => 'kolaborasi',
            'ringkas' => 'Koordinasi lintas pendidik dan Kepala Sekolah (dengan tetap menjaga kerahasiaan BK).',
        ],
        8 => [
            'kode' => 'KOMUNIKASI_ORTU',
            'judul' => 'Komunikasi Berkala dengan Orang Tua/Wali Murid',
            'kategori_bidang' => 'kehidupan_bermasyarakat',
            'ringkas' => 'Menjaga kemitraan sekolah dan keluarga secara rutin dan terdokumentasi.',
        ],
    ];

    public function studentKeyFor(object $siswa): string
    {
        $nisn = trim((string) ($siswa->nisn ?? ''));
        if ($nisn !== '') {
            return 'NISN:' . $nisn;
        }
        $nipd = trim((string) ($siswa->nipd ?? ''));
        if ($nipd !== '') {
            return 'NIPD:' . $nipd;
        }
        return 'ROW:' . (int) ($siswa->id ?? 0);
    }

    /**
     * Resolve candidate `siswa.id` values belonging to the same student across school years.
     *
     * @return int[]
     */
    public function candidateSiswaIds(object $siswa): array
    {
        $ids = [(int) $siswa->id];
        if (!Schema::hasTable('siswa')) {
            return $ids;
        }

        $nisn = trim((string) ($siswa->nisn ?? ''));
        $nipd = trim((string) ($siswa->nipd ?? ''));

        if ($nisn !== '') {
            $more = DB::table('siswa')->where('nisn', $nisn)->pluck('id')->map(fn ($v) => (int) $v)->all();
            $ids = array_merge($ids, $more);
        } elseif ($nipd !== '') {
            $more = DB::table('siswa')->where('nipd', $nipd)->pluck('id')->map(fn ($v) => (int) $v)->all();
            $ids = array_merge($ids, $more);
        }

        return array_values(array_unique(array_filter($ids)));
    }

    public function getPolicySettings(): array
    {
        $stored = Schema::hasTable('settings') && Schema::hasColumn('settings', 'setting_key')
            ? DB::table('settings')
                ->whereIn('setting_key', [
                    'guru_wali_assignment_mode',
                    'guru_wali_default_jtm',
                    'guru_wali_early_warning_alpha',
                    'guru_wali_early_warning_terlambat',
                ])
                ->pluck('value', 'setting_key')
                ->toArray()
            : [];

        $mode = ($stored['guru_wali_assignment_mode'] ?? 'tahunan') === 'semester' ? 'semester' : 'tahunan';

        return [
            'assignment_mode' => $mode,
            'default_jtm' => max(1, (int) ($stored['guru_wali_default_jtm'] ?? 2)),
            'ew_alpha_threshold' => max(1, (int) ($stored['guru_wali_early_warning_alpha'] ?? 3)),
            'ew_terlambat_threshold' => max(1, (int) ($stored['guru_wali_early_warning_terlambat'] ?? 5)),
        ];
    }

    public function updatePolicySettings(array $data): array
    {
        if (!Schema::hasTable('settings') || !Schema::hasColumn('settings', 'setting_key')) {
            return $this->getPolicySettings();
        }

        $mode = ($data['assignment_mode'] ?? 'tahunan') === 'semester' ? 'semester' : 'tahunan';
        $jtm = max(1, min(6, (int) ($data['default_jtm'] ?? 2)));
        $alpha = max(1, min(30, (int) ($data['ew_alpha_threshold'] ?? 3)));
        $terlambat = max(1, min(30, (int) ($data['ew_terlambat_threshold'] ?? 5)));

        $pairs = [
            'guru_wali_assignment_mode' => $mode,
            'guru_wali_default_jtm' => (string) $jtm,
            'guru_wali_early_warning_alpha' => (string) $alpha,
            'guru_wali_early_warning_terlambat' => (string) $terlambat,
        ];

        $hasUpdatedAt = Schema::hasColumn('settings', 'updated_at');
        foreach ($pairs as $k => $v) {
            $payload = ['value' => $v];
            if ($hasUpdatedAt) {
                $payload['updated_at'] = now();
            }
            DB::table('settings')->updateOrInsert(['setting_key' => $k], $payload);
        }

        return $this->getPolicySettings();
    }

    /**
     * Query eligible GTK educators (Guru Mapel + Guru BK), excluding Kepala Sekolah & non-teaching staff.
     */
    public function eligibleGuruQuery()
    {
        return Gtk::query()
            ->where(function ($q) {
                $q->where('jenis_ptk', 'like', '%Guru%');
            })
            ->where(function ($q) {
                $q->whereNull('jenis_ptk')
                    ->orWhereRaw("LOWER(jenis_ptk) NOT LIKE '%kepala sekolah%'");
            })
            ->where(function ($q) {
                $q->whereNull('status_kepegawaian')
                    ->orWhere('status_kepegawaian', '!=', 'Pensiun');
            });
    }

    public function formatGtkJabatan(object $gtk): string
    {
        $tugas = trim((string) ($gtk->tugas_tambahan ?? ''));
        if ($tugas !== '') {
            return $tugas;
        }
        $jenis = trim((string) ($gtk->jenis_ptk ?? ''));
        return $jenis === 'Guru' || $jenis === '' ? 'Guru Mata Pelajaran' : $jenis;
    }

    /**
     * Transactional, policy-aware assignment for a single Guru Wali.
     * Supports hybrid periods (`tahunan` & `semester`) and preserves prior assignment history.
     *
     * @return array{assigned: int, detached: int, reassigned: int}
     */
    public function assignStudentsToGuru(
        int $gtkId,
        array $selectedSiswaIds,
        ?object $year = null,
        array $options = []
    ): array {
        $gtk = Gtk::findOrFail($gtkId);
        $year ??= TahunAjaran::current();
        $policy = $this->getPolicySettings();

        $periodeType = in_array(($options['periode_type'] ?? null), ['tahunan', 'semester'], true)
            ? $options['periode_type']
            : $policy['assignment_mode'];
        $sumber = (string) ($options['sumber'] ?? 'manual');
        $skId = !empty($options['sk_id']) ? (int) $options['sk_id'] : null;
        $alasan = trim((string) ($options['alasan_perubahan'] ?? ''));
        $assignedBy = !empty($options['assigned_by']) ? (int) $options['assigned_by'] : auth()->id();

        $selectedIds = collect($selectedSiswaIds)
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v > 0)
            ->unique()
            ->values()
            ->all();

        $tahunPelajaran = (string) ($year->year ?? date('Y') . '/' . (date('Y') + 1));
        $semester = $year->semester ?? 'Ganjil';
        $schoolYearId = $year->id ?? null;
        $today = now()->toDateString();

        $stats = ['assigned' => 0, 'detached' => 0, 'reassigned' => 0];

        DB::transaction(function () use (
            $gtk, $selectedIds, $schoolYearId, $tahunPelajaran, $semester,
            $periodeType, $sumber, $skId, $alasan, $assignedBy, $today, &$stats
        ) {
            $hasPenugasanTable = Schema::hasTable('guru_wali_penugasan');

            // 1. Validate selected students belong to target scope (active siswa)
            $validStudents = empty($selectedIds)
                ? collect()
                : Siswa::whereIn('id', $selectedIds)
                    ->where('status', 'Aktif')
                    ->when($schoolYearId, fn ($q) => $q->where('school_year_id', $schoolYearId))
                    ->lockForUpdate()
                    ->get();

            $validIds = $validStudents->pluck('id')->map(fn ($v) => (int) $v)->all();

            // 2. Detach students previously assigned to THIS gtk in active year who were unchecked
            $toDetachQuery = Siswa::where('guru_wali_id', $gtk->id)
                ->where('status', 'Aktif')
                ->when($schoolYearId, fn ($q) => $q->where('school_year_id', $schoolYearId))
                ->when(!empty($validIds), fn ($q) => $q->whereNotIn('id', $validIds));

            $toDetach = (clone $toDetachQuery)->lockForUpdate()->get();
            if ($toDetach->isNotEmpty()) {
                $detachIds = $toDetach->pluck('id')->all();
                Siswa::whereIn('id', $detachIds)->update([
                    'guru_wali_id' => null,
                    'updated_at' => now(),
                ]);

                if ($hasPenugasanTable) {
                    $detachKeys = $toDetach->map(fn ($s) => $this->studentKeyFor($s))->unique()->values()->all();
                    GuruWaliPenugasan::where('gtk_id', $gtk->id)
                        ->where('status', 'aktif')
                        ->where(function ($q) use ($detachIds, $detachKeys) {
                            $q->whereIn('siswa_id', $detachIds)
                                ->orWhereIn('student_key', $detachKeys);
                        })
                        ->when($periodeType === 'tahunan', fn ($q) => $q->where('tahun_pelajaran', $tahunPelajaran))
                        ->when($periodeType === 'semester' && $schoolYearId, fn ($q) => $q->where('school_year_id', $schoolYearId))
                        ->update([
                            'status' => 'selesai',
                            'tanggal_selesai' => $today,
                            'alasan_perubahan' => $alasan !== '' ? $alasan : 'Dilepas dari daftar siswa bimbingan pada pembaruan penugasan',
                            'updated_at' => now(),
                        ]);
                }
                $stats['detached'] = count($detachIds);
            }

            // 3. Assign / reassign selected students
            foreach ($validStudents as $st) {
                $sKey = $this->studentKeyFor($st);
                $oldGtkId = $st->guru_wali_id ? (int) $st->guru_wali_id : null;

                if ($oldGtkId !== $gtk->id) {
                    if ($oldGtkId !== null) {
                        $stats['reassigned']++;
                    } else {
                        $stats['assigned']++;
                    }

                    DB::table('siswa')->where('id', $st->id)->update([
                        'guru_wali_id' => $gtk->id,
                        'updated_at' => now(),
                    ]);
                }

                if ($hasPenugasanTable) {
                    // Close conflicting active assignments in the same period scope for other GTK
                    $conflictQuery = GuruWaliPenugasan::where('status', 'aktif')
                        ->where('gtk_id', '!=', $gtk->id)
                        ->where(function ($q) use ($st, $sKey) {
                            $q->where('siswa_id', $st->id)->orWhere('student_key', $sKey);
                        });

                    if ($periodeType === 'tahunan') {
                        $conflictQuery->where('tahun_pelajaran', $tahunPelajaran);
                    } elseif ($schoolYearId) {
                        $conflictQuery->where('school_year_id', $schoolYearId);
                    }

                    $conflictQuery->update([
                        'status' => 'diganti',
                        'tanggal_selesai' => $today,
                        'alasan_perubahan' => $alasan !== '' ? $alasan : 'Dialihkan ke ' . $gtk->nama,
                        'updated_at' => now(),
                    ]);

                    // Check if active assignment already exists for THIS gtk & period (school_year_id)
                    $existingActive = GuruWaliPenugasan::where('gtk_id', $gtk->id)
                        ->where('status', 'aktif')
                        ->where(function ($q) use ($st, $sKey) {
                            $q->where('siswa_id', $st->id)->orWhere('student_key', $sKey);
                        })
                        ->when($schoolYearId, fn ($q) => $q->where('school_year_id', $schoolYearId))
                        ->first();

                    if ($existingActive) {
                        $updates = ['siswa_id' => $st->id, 'periode_type' => $periodeType];
                        if ($skId) {
                            $updates['sk_id'] = $skId;
                        }
                        if ($schoolYearId && !$existingActive->school_year_id) {
                            $updates['school_year_id'] = $schoolYearId;
                        }
                        $existingActive->update($updates);
                    } else {
                        GuruWaliPenugasan::create([
                            'gtk_id' => $gtk->id,
                            'siswa_id' => $st->id,
                            'student_key' => $sKey,
                            'school_year_id' => $schoolYearId,
                            'tahun_pelajaran' => $tahunPelajaran,
                            'semester' => $semester,
                            'periode_type' => $periodeType,
                            'sk_id' => $skId,
                            'status' => 'aktif',
                            'tanggal_mulai' => $today,
                            'tanggal_selesai' => null,
                            'sumber' => $sumber,
                            'alasan_perubahan' => $alasan !== '' ? $alasan : null,
                            'assigned_by' => $assignedBy,
                        ]);
                    }
                }
            }
        });

        return $stats;
    }

    /**
     * Record a batch assignment update from BDC Sync / Dapodik Excel / Inheritance
     * without detaching unrelated teachers' students unless explicitly requested.
     */
    public function upsertSingleAssignment(
        int $gtkId,
        object $student,
        ?object $year,
        string $sumber,
        ?string $periodeType = null,
        ?int $skId = null,
        ?string $alasan = null,
        ?int $actorId = null
    ): string {
        $year ??= TahunAjaran::current();
        $policy = $this->getPolicySettings();
        $mode = in_array($periodeType, ['tahunan', 'semester'], true) ? $periodeType : $policy['assignment_mode'];
        $tahunPelajaran = (string) ($year->year ?? date('Y') . '/' . (date('Y') + 1));
        $semester = $year->semester ?? 'Ganjil';
        $schoolYearId = $year->id ?? null;
        $today = now()->toDateString();
        $sKey = $this->studentKeyFor($student);

        $wasSame = (int) ($student->guru_wali_id ?? 0) === $gtkId;

        if (!$wasSame) {
            DB::table('siswa')->where('id', $student->id)->update([
                'guru_wali_id' => $gtkId,
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('guru_wali_penugasan')) {
            GuruWaliPenugasan::where('status', 'aktif')
                ->where('gtk_id', '!=', $gtkId)
                ->where(fn ($q) => $q->where('siswa_id', $student->id)->orWhere('student_key', $sKey))
                ->when($mode === 'tahunan', fn ($q) => $q->where('tahun_pelajaran', $tahunPelajaran))
                ->when($mode === 'semester' && $schoolYearId, fn ($q) => $q->where('school_year_id', $schoolYearId))
                ->update([
                    'status' => 'diganti',
                    'tanggal_selesai' => $today,
                    'alasan_perubahan' => $alasan ?: "Diperbarui melalui {$sumber}",
                    'updated_at' => now(),
                ]);

            $existing = GuruWaliPenugasan::where('gtk_id', $gtkId)
                ->where('status', 'aktif')
                ->where(fn ($q) => $q->where('siswa_id', $student->id)->orWhere('student_key', $sKey))
                ->when($schoolYearId, fn ($q) => $q->where('school_year_id', $schoolYearId))
                ->first();

            if ($existing) {
                $existing->update([
                    'siswa_id' => $student->id,
                    'school_year_id' => $schoolYearId ?: $existing->school_year_id,
                    'periode_type' => $mode,
                    'sk_id' => $skId ?: $existing->sk_id,
                ]);
            } else {
                GuruWaliPenugasan::create([
                    'gtk_id' => $gtkId,
                    'siswa_id' => $student->id,
                    'student_key' => $sKey,
                    'school_year_id' => $schoolYearId,
                    'tahun_pelajaran' => $tahunPelajaran,
                    'semester' => $semester,
                    'periode_type' => $mode,
                    'sk_id' => $skId,
                    'status' => 'aktif',
                    'tanggal_mulai' => $today,
                    'tanggal_selesai' => null,
                    'sumber' => $sumber,
                    'alasan_perubahan' => $alasan,
                    'assigned_by' => $actorId ?? auth()->id(),
                ]);
            }
        }

        return $wasSame ? 'unchanged' : 'updated';
    }

    /**
     * Pendampingan Berkelanjutan:
     * Mewariskan Guru Wali dari periode/tahun sebelumnya untuk siswa aktif yang belum memiliki Guru Wali
     * di tahun/semester target (kecuali ada perubahan SK sah), serta mendukung mode Tahunan lintas Ganjil -> Genap.
     *
     * @return array{inherited: int, skipped_no_history: int, skipped_inactive_gtk: int, already_assigned: int}
     */
    public function inheritContinuityForYear(?object $targetYear = null, ?int $actorId = null): array
    {
        $targetYear ??= TahunAjaran::current();
        $result = [
            'inherited' => 0,
            'skipped_no_history' => 0,
            'skipped_inactive_gtk' => 0,
            'already_assigned' => 0,
        ];

        if (!$targetYear || !Schema::hasTable('siswa') || !Schema::hasColumn('siswa', 'guru_wali_id')) {
            return $result;
        }

        $eligibleGtkIds = $this->eligibleGuruQuery()->pluck('id')->map(fn ($v) => (int) $v)->flip()->all();
        $policy = $this->getPolicySettings();

        $targetStudents = Siswa::where('status', 'Aktif')
            ->where('school_year_id', $targetYear->id)
            ->get();

        DB::transaction(function () use ($targetStudents, $targetYear, $eligibleGtkIds, $policy, $actorId, &$result) {
            foreach ($targetStudents as $st) {
                $sKey = $this->studentKeyFor($st);

                if (!empty($st->guru_wali_id) && isset($eligibleGtkIds[(int) $st->guru_wali_id])) {
                    // Ensure `guru_wali_penugasan` has an active record for this period
                    if (Schema::hasTable('guru_wali_penugasan')) {
                        $hasRec = GuruWaliPenugasan::where('gtk_id', $st->guru_wali_id)
                            ->where('status', 'aktif')
                            ->where('school_year_id', $targetYear->id)
                            ->where(fn ($q) => $q->where('siswa_id', $st->id)->orWhere('student_key', $sKey))
                            ->exists();
                        if (!$hasRec) {
                            $this->upsertSingleAssignment(
                                (int) $st->guru_wali_id,
                                $st,
                                $targetYear,
                                'warisan_berkelanjutan',
                                $policy['assignment_mode'],
                                null,
                                'Sinkronisasi penugasan berkelanjutan dari data siswa aktif',
                                $actorId
                            );
                        }
                    }
                    $result['already_assigned']++;
                    continue;
                }

                // Look for previous assignment by student_key or older siswa rows with same NISN/NIPD
                $priorGtkId = null;
                $priorPeriode = $policy['assignment_mode'];

                if (Schema::hasTable('guru_wali_penugasan')) {
                    $prior = GuruWaliPenugasan::where('student_key', $sKey)
                        ->whereIn('status', ['aktif', 'selesai'])
                        ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
                        ->orderByDesc('id')
                        ->first();
                    if ($prior) {
                        $priorGtkId = (int) $prior->gtk_id;
                        $priorPeriode = $prior->periode_type ?: $policy['assignment_mode'];
                    }
                }

                if (!$priorGtkId) {
                    $candidateIds = $this->candidateSiswaIds($st);
                    $olderRow = DB::table('siswa')
                        ->whereIn('id', $candidateIds)
                        ->where('id', '!=', $st->id)
                        ->whereNotNull('guru_wali_id')
                        ->orderByDesc('school_year_id')
                        ->orderByDesc('id')
                        ->first(['guru_wali_id']);
                    if ($olderRow) {
                        $priorGtkId = (int) $olderRow->guru_wali_id;
                    }
                }

                if (!$priorGtkId) {
                    $result['skipped_no_history']++;
                    continue;
                }

                if (!isset($eligibleGtkIds[$priorGtkId])) {
                    $result['skipped_inactive_gtk']++;
                    continue;
                }

                // Honor policy: if mode = 'semester', only auto-inherit if crossing tahun or explicitly requested via continuity tool;
                // inheritContinuityForYear is explicitly invoked for continuity so we proceed cleanly.
                $this->upsertSingleAssignment(
                    $priorGtkId,
                    $st,
                    $targetYear,
                    'warisan_berkelanjutan',
                    $priorPeriode,
                    null,
                    'Warisan otomatis pendampingan berkelanjutan antar periode',
                    $actorId
                );
                $result['inherited']++;
            }
        });

        return $result;
    }

    /**
     * Stage 1 of Dapodik Excel Import: Parse and compare WITHOUT mutating the database.
     */
    public function previewDapodikImport(string $filePath, ?object $year = null): array
    {
        $year ??= TahunAjaran::current();
        $groups = $this->parseDapodikAbsensiGuruWali($filePath);

        $normalize = static function (string $s): string {
            $c = mb_strtolower(trim($s));
            $c = preg_replace('/[^a-z0-9\s]/u', ' ', $c) ?? $c;
            return trim(preg_replace('/\s+/u', ' ', $c) ?? $c);
        };

        $gtkRows = $this->eligibleGuruQuery()->get(['id', 'nama', 'nip', 'nuptk']);
        $gtkByName = [];
        $gtkNamesById = [];
        foreach ($gtkRows as $g) {
            $gtkNamesById[(int) $g->id] = $g->nama;
            $norm = $normalize((string) $g->nama);
            if ($norm !== '') {
                $gtkByName[$norm] = (int) $g->id;
            }
        }
        foreach (Gtk::select('id', 'nama')->get() as $allG) {
            if (!isset($gtkNamesById[(int) $allG->id])) {
                $gtkNamesById[(int) $allG->id] = $allG->nama;
            }
        }

        $students = Siswa::with('kelas')
            ->where('status', 'Aktif')
            ->when($year, fn ($q) => $q->where('school_year_id', $year->id))
            ->get(['id', 'nisn', 'nipd', 'nama', 'id_kelas', 'guru_wali_id']);

        $stByNisn = [];
        $stByNisnTrim = [];
        $stByNipd = [];
        $stByName = [];
        foreach ($students as $st) {
            $nisn = preg_replace('/[^0-9]/', '', (string) ($st->nisn ?? '')) ?? '';
            if ($nisn !== '') {
                $stByNisn[$nisn] = $st;
                $trim = ltrim($nisn, '0');
                if ($trim !== '') {
                    $stByNisnTrim[$trim] = $st;
                }
            }
            $nipd = preg_replace('/[^0-9]/', '', (string) ($st->nipd ?? '')) ?? '';
            if ($nipd !== '') {
                $stByNipd[$nipd] = $st;
            }
            $norm = $normalize((string) $st->nama);
            if ($norm !== '') {
                $stByName[$norm] = $st;
            }
        }

        $matchedGroups = 0;
        $unmatchedTeachers = [];
        $unmatchedStudents = [];
        $newAssignments = [];
        $reassignments = [];
        $unchanged = [];
        $matchedStudentIds = [];

        foreach ($groups as $grp) {
            $gwName = trim((string) ($grp['guru_wali_name'] ?? ''));
            $gtkId = $gtkByName[$normalize($gwName)] ?? null;
            if (!$gtkId) {
                if ($gwName !== '') {
                    $unmatchedTeachers[] = $gwName;
                }
                continue;
            }
            $matchedGroups++;

            foreach ($grp['students'] as $row) {
                $nisn = preg_replace('/[^0-9]/', '', (string) ($row['nisn'] ?? '')) ?? '';
                $nisnTrim = ltrim($nisn, '0');
                $nis = preg_replace('/[^0-9]/', '', (string) ($row['nis'] ?? '')) ?? '';
                $nm = $normalize((string) ($row['nama'] ?? ''));

                $st = null;
                if ($nisn !== '' && isset($stByNisn[$nisn])) {
                    $st = $stByNisn[$nisn];
                } elseif ($nisnTrim !== '' && isset($stByNisnTrim[$nisnTrim])) {
                    $st = $stByNisnTrim[$nisnTrim];
                } elseif ($nis !== '' && isset($stByNipd[$nis])) {
                    $st = $stByNipd[$nis];
                } elseif ($nm !== '' && isset($stByName[$nm])) {
                    $st = $stByName[$nm];
                }

                if (!$st) {
                    $unmatchedStudents[] = [
                        'nama' => $row['nama'] ?? '-',
                        'nisn' => $row['nisn'] ?? '-',
                        'nis' => $row['nis'] ?? '-',
                        'guru_wali' => $gwName,
                    ];
                    continue;
                }

                $matchedStudentIds[$st->id] = true;
                $oldGtkId = $st->guru_wali_id ? (int) $st->guru_wali_id : null;
                $entry = [
                    'siswa_id' => (int) $st->id,
                    'nama_siswa' => $st->nama,
                    'nisn' => $st->nisn ?: '-',
                    'kelas' => $st->kelas?->nama ?: '-',
                    'new_gtk_id' => $gtkId,
                    'new_gtk_nama' => $gtkNamesById[$gtkId] ?? $gwName,
                    'old_gtk_id' => $oldGtkId,
                    'old_gtk_nama' => $oldGtkId ? ($gtkNamesById[$oldGtkId] ?? ('GTK #' . $oldGtkId)) : null,
                ];

                if ($oldGtkId === $gtkId) {
                    $unchanged[] = $entry;
                } elseif ($oldGtkId === null) {
                    $newAssignments[] = $entry;
                } else {
                    $reassignments[] = $entry;
                }
            }
        }

        // Students currently assigned in DB who did NOT appear in the uploaded file (kept safe by default)
        $existingUnlisted = [];
        foreach ($students as $st) {
            if (!empty($st->guru_wali_id) && !isset($matchedStudentIds[$st->id])) {
                $existingUnlisted[] = [
                    'siswa_id' => (int) $st->id,
                    'nama_siswa' => $st->nama,
                    'nisn' => $st->nisn ?: '-',
                    'kelas' => $st->kelas?->nama ?: '-',
                    'old_gtk_id' => (int) $st->guru_wali_id,
                    'old_gtk_nama' => $gtkNamesById[(int) $st->guru_wali_id] ?? ('GTK #' . $st->guru_wali_id),
                ];
            }
        }

        return [
            'total_groups' => count($groups),
            'matched_groups' => $matchedGroups,
            'unmatched_teachers' => array_values(array_unique($unmatchedTeachers)),
            'unmatched_students' => $unmatchedStudents,
            'new_assignments' => $newAssignments,
            'reassignments' => $reassignments,
            'unchanged' => $unchanged,
            'existing_unlisted' => $existingUnlisted,
        ];
    }

    /**
     * Stage 2 of Dapodik Excel Import: Commit validated changes transactionally.
     */
    public function confirmDapodikImport(
        array $preview,
        ?object $year = null,
        array $options = []
    ): array {
        $year ??= TahunAjaran::current();
        $policy = $this->getPolicySettings();
        $periodeType = in_array(($options['periode_type'] ?? null), ['tahunan', 'semester'], true)
            ? $options['periode_type']
            : $policy['assignment_mode'];
        $skId = !empty($options['sk_id']) ? (int) $options['sk_id'] : null;
        $alasan = trim((string) ($options['alasan_perubahan'] ?? 'Impor Excel Absensi Dapodik (Jenis Rombel 18)'));
        $detachUnlisted = !empty($options['detach_unlisted']);
        $actorId = !empty($options['assigned_by']) ? (int) $options['assigned_by'] : auth()->id();

        $toApply = array_merge($preview['new_assignments'] ?? [], $preview['reassignments'] ?? []);
        $unchangedItems = $preview['unchanged'] ?? [];
        $updated = 0;
        $unchangedCount = 0;
        $detachedCount = 0;

        DB::transaction(function () use (
            $toApply, $unchangedItems, $preview, $year, $periodeType, $skId, $alasan,
            $detachUnlisted, $actorId, &$updated, &$unchangedCount, &$detachedCount
        ) {
            foreach (array_merge($toApply, $unchangedItems) as $row) {
                $st = Siswa::find((int) ($row['siswa_id'] ?? 0));
                if (!$st) {
                    continue;
                }
                $res = $this->upsertSingleAssignment(
                    (int) $row['new_gtk_id'],
                    $st,
                    $year,
                    'dapodik_excel',
                    $periodeType,
                    $skId,
                    $alasan,
                    $actorId
                );
                if ($res === 'updated') {
                    $updated++;
                } else {
                    $unchangedCount++;
                }
            }

            if ($detachUnlisted && !empty($preview['existing_unlisted'])) {
                $unlistedIds = array_map(fn ($r) => (int) $r['siswa_id'], $preview['existing_unlisted']);
                Siswa::whereIn('id', $unlistedIds)->update([
                    'guru_wali_id' => null,
                    'updated_at' => now(),
                ]);

                if (Schema::hasTable('guru_wali_penugasan')) {
                    GuruWaliPenugasan::whereIn('siswa_id', $unlistedIds)
                        ->where('status', 'aktif')
                        ->update([
                            'status' => 'selesai',
                            'tanggal_selesai' => now()->toDateString(),
                            'alasan_perubahan' => 'Dilepas saat konfirmasi impor Dapodik (opsi lepas siswa tak tercantum)',
                            'updated_at' => now(),
                        ]);
                }
                $detachedCount = count($unlistedIds);
            }
        });

        return [
            'updated' => $updated,
            'unchanged' => $unchangedCount,
            'detached' => $detachedCount,
        ];
    }

    public function parseDapodikAbsensiGuruWali(string $filePath): array
    {
        $sig = @file_get_contents($filePath, false, null, 0, 4);
        $groups = [];

        if ($sig === "PK\x03\x04" && class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive();
            if ($zip->open($filePath) === true) {
                try {
                    $shared = [];
                    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
                    if ($ssXml !== false && ($sx = @simplexml_load_string($ssXml))) {
                        foreach ($sx->si as $si) {
                            if (isset($si->t)) {
                                $shared[] = (string) $si->t;
                            } else {
                                $buf = '';
                                foreach ($si->r as $r) {
                                    $buf .= (string) ($r->t ?? '');
                                }
                                $shared[] = $buf;
                            }
                        }
                    }
                    $rels = [];
                    $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
                    if ($relsXml !== false && ($rx = @simplexml_load_string($relsXml))) {
                        foreach ($rx->Relationship as $rel) {
                            $a = $rel->attributes();
                            $rid = (string) ($a['Id'] ?? '');
                            $tgt = ltrim((string) ($a['Target'] ?? ''), '/');
                            if (!str_starts_with($tgt, 'xl/')) {
                                $tgt = 'xl/' . $tgt;
                            }
                            if ($rid !== '') {
                                $rels[$rid] = $tgt;
                            }
                        }
                    }
                    $wbXml = $zip->getFromName('xl/workbook.xml');
                    if ($wbXml !== false && ($wb = @simplexml_load_string($wbXml)) && isset($wb->sheets)) {
                        foreach ($wb->sheets->sheet as $shNode) {
                            $rAttrs = $shNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                            $tgt = $rels[(string) ($rAttrs['id'] ?? '')] ?? null;
                            if (!$tgt) {
                                continue;
                            }
                            $wsXml = $zip->getFromName($tgt);
                            if ($wsXml === false || !($wx = @simplexml_load_string($wsXml)) || !isset($wx->sheetData)) {
                                continue;
                            }

                            $rows = [];
                            foreach ($wx->sheetData->row as $rowNode) {
                                $rNum = (int) ($rowNode->attributes()['r'] ?? 0);
                                foreach ($rowNode->c as $cNode) {
                                    $ca = $cNode->attributes();
                                    if (!preg_match('/^([A-D])(\d+)$/', (string) ($ca['r'] ?? ''), $m)) {
                                        continue;
                                    }
                                    $t = (string) ($ca['t'] ?? '');
                                    $val = $t === 's' ? ($shared[(int) ($cNode->v ?? -1)] ?? '') : ($t === 'inlineStr' ? (string) ($cNode->is->t ?? '') : (string) ($cNode->v ?? ''));
                                    $val = trim($val);
                                    if ($val !== '') {
                                        $rows[$rNum][$m[1]] = $val;
                                    }
                                }
                            }
                            $a4 = (string) ($rows[4]['A'] ?? '');
                            if (!preg_match('/Jenis\s+Rombel\s*:\s*(?:18\b|Guru\s+Wali\b)/i', $a4)) {
                                continue;
                            }
                            $gwName = preg_match('/(?:Wali\s+Kelas|Guru\s+Wali)\s*:\s*(.+)$/i', $a4, $wm) ? trim($wm[1]) : '';
                            $stRows = [];
                            ksort($rows);
                            foreach ($rows as $rn => $cols) {
                                if ($rn < 9) {
                                    continue;
                                }
                                $a = $cols['A'] ?? '';
                                if (stripos($a, 'keterangan') !== false) {
                                    break;
                                }
                                if (!is_numeric($a)) {
                                    continue;
                                }
                                $b = $cols['B'] ?? '';
                                $nisn = $b;
                                $nis = '';
                                if (str_contains($b, '/')) {
                                    [$nisn, $nis] = array_map('trim', explode('/', $b, 2));
                                }
                                $stRows[] = ['nisn' => $nisn, 'nis' => $nis, 'nama' => $cols['C'] ?? ''];
                            }
                            if ($stRows !== []) {
                                $groups[] = ['guru_wali_name' => $gwName, 'students' => $stRows];
                            }
                        }
                    }
                    return $groups;
                } finally {
                    $zip->close();
                }
            }
        }

        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        if (method_exists($reader, 'setReadFilter')) {
            $reader->setReadFilter(new class implements \PhpOffice\PhpSpreadsheet\Reader\IReadFilter {
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return in_array($columnAddress, ['A', 'B', 'C', 'D'], true);
                }
            });
        }
        $sp = $reader->load($filePath);
        foreach ($sp->getAllSheets() as $sh) {
            $a4 = trim((string) $sh->getCell('A4')->getValue());
            if (!preg_match('/Jenis\s+Rombel\s*:\s*(?:18\b|Guru\s+Wali\b)/i', $a4)) {
                continue;
            }
            $gwName = preg_match('/(?:Wali\s+Kelas|Guru\s+Wali)\s*:\s*(.+)$/i', $a4, $wm) ? trim($wm[1]) : '';
            $stRows = [];
            for ($r = 10; $r <= $sh->getHighestRow(); $r++) {
                $a = trim((string) $sh->getCell('A' . $r)->getValue());
                if (stripos($a, 'keterangan') !== false) {
                    break;
                }
                if (!is_numeric($a)) {
                    continue;
                }
                $b = trim((string) $sh->getCell('B' . $r)->getValue());
                $nisn = $b;
                $nis = '';
                if (str_contains($b, '/')) {
                    [$nisn, $nis] = array_map('trim', explode('/', $b, 2));
                }
                $stRows[] = ['nisn' => $nisn, 'nis' => $nis, 'nama' => trim((string) $sh->getCell('C' . $r)->getValue())];
            }
            if ($stRows !== []) {
                $groups[] = ['guru_wali_name' => $gwName, 'students' => $stRows];
            }
        }
        $sp->disconnectWorksheets();
        return $groups;
    }

    /**
     * Check whether a GTK educator can READ historical guidance notes for a student:
     * allowed if currently mentoring OR ever assigned in `guru_wali_penugasan` OR authored a note for that student.
     */
    public function canGtkAccessStudentHistory(int $gtkId, object $student): bool
    {
        if ((int) ($student->guru_wali_id ?? 0) === $gtkId) {
            return true;
        }
        $sKey = $this->studentKeyFor($student);
        $candidateIds = $this->candidateSiswaIds($student);

        if (Schema::hasTable('guru_wali_penugasan')) {
            $hadAssignment = DB::table('guru_wali_penugasan')
                ->where('gtk_id', $gtkId)
                ->where(fn ($q) => $q->whereIn('siswa_id', $candidateIds)->orWhere('student_key', $sKey))
                ->exists();
            if ($hadAssignment) {
                return true;
            }
        }

        if (Schema::hasTable('catatan_pendampingan')) {
            return DB::table('catatan_pendampingan')
                ->where('guru_wali_id', $gtkId)
                ->where(fn ($q) => $q->whereIn('siswa_id', $candidateIds)->orWhere('student_key', $sKey))
                ->exists();
        }

        return false;
    }

    /**
     * Check whether a GTK educator can ADD a NEW guidance note / collaboration / parent log
     * for the given student (must be the active mentor in the current period).
     */
    public function canGtkMentorActively(int $gtkId, object $student, ?object $year = null): bool
    {
        if ((int) ($student->guru_wali_id ?? 0) === $gtkId) {
            return true;
        }
        if (!Schema::hasTable('guru_wali_penugasan')) {
            return false;
        }

        $year ??= TahunAjaran::current();
        $sKey = $this->studentKeyFor($student);

        return DB::table('guru_wali_penugasan')
            ->where('gtk_id', $gtkId)
            ->where('status', 'aktif')
            ->where(fn ($q) => $q->where('siswa_id', $student->id)->orWhere('student_key', $sKey))
            ->when($year, function ($q) use ($year) {
                $q->where(function ($sub) use ($year) {
                    $sub->where('school_year_id', $year->id)
                        ->orWhere(function ($tahunan) use ($year) {
                            $tahunan->where('periode_type', 'tahunan')
                                ->where('tahun_pelajaran', $year->year);
                        });
                });
            })
            ->exists();
    }

    /**
     * Aggregate active mentored students with Early Warning badges (attendance, grades, non-confidential discipline points).
     * NEVER queries private `bk_konseling` notes.
     */
    public function buildMenteeSummaries(int $gtkId, ?object $activeYear = null): Collection
    {
        $activeYear ??= TahunAjaran::current();
        $policy = $this->getPolicySettings();

        $students = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->where('siswa.guru_wali_id', $gtkId)
            ->where('siswa.status', 'Aktif')
            ->when($activeYear, fn ($q) => $q->where('siswa.school_year_id', $activeYear->id))
            ->select('siswa.*', 'kelas.nama as nama_kelas')
            ->orderBy('kelas.nama')
            ->orderBy('siswa.nama')
            ->get();

        if ($students->isEmpty()) {
            return collect();
        }

        $studentIds = $students->pluck('id')->map(fn ($v) => (int) $v)->all();
        $studentKeys = $students->map(fn ($s) => $this->studentKeyFor($s))->unique()->values()->all();

        // Counts of non-archived catatan across continuous student_key
        $noteCounts = [];
        $openFollowUpCounts = [];
        if (Schema::hasTable('catatan_pendampingan')) {
            $notesQ = DB::table('catatan_pendampingan')
                ->where(fn ($q) => $q->whereIn('siswa_id', $studentIds)->orWhereIn('student_key', $studentKeys))
                ->when(Schema::hasColumn('catatan_pendampingan', 'archived_at'), fn ($q) => $q->whereNull('archived_at'))
                ->get(['id', 'siswa_id', 'student_key', 'status_tindak_lanjut']);
            foreach ($notesQ as $n) {
                $k = $n->student_key ?: ('ROW:' . $n->siswa_id);
                $noteCounts[$k] = ($noteCounts[$k] ?? 0) + 1;
                if (($n->status_tindak_lanjut ?? 'selesai') !== 'selesai') {
                    $openFollowUpCounts[$k] = ($openFollowUpCounts[$k] ?? 0) + 1;
                }
            }
        }

        // Attendance stats (alpha & terlambat this semester / last 90 days)
        $alphaBySiswa = [];
        $lateBySiswa = [];
        if (Schema::hasTable('absensi')) {
            $absRows = DB::table('absensi')
                ->whereIn('id_siswa', $studentIds)
                ->where('tanggal', '>=', now()->subDays(90)->toDateString())
                ->select('id_siswa', 'status', DB::raw('count(*) as cnt'))
                ->groupBy('id_siswa', 'status')
                ->get();
            foreach ($absRows as $ar) {
                $stLower = strtolower(trim((string) ($ar->status ?? '')));
                if (in_array($stLower, ['alpa', 'alpha', 'tanpa keterangan'], true)) {
                    $alphaBySiswa[(int) $ar->id_siswa] = ($alphaBySiswa[(int) $ar->id_siswa] ?? 0) + (int) $ar->cnt;
                } elseif (str_contains($stLower, 'terlambat')) {
                    $lateBySiswa[(int) $ar->id_siswa] = ($lateBySiswa[(int) $ar->id_siswa] ?? 0) + (int) $ar->cnt;
                }
            }
        }

        // Public school discipline points ONLY (never bk_konseling!)
        $poinBySiswa = [];
        if (Schema::hasTable('bk_pelanggaran')) {
            $poinRows = DB::table('bk_pelanggaran')
                ->whereIn('siswa_id', $studentIds)
                ->select('siswa_id', DB::raw('COALESCE(SUM(poin), 0) as total_poin'))
                ->groupBy('siswa_id')
                ->get();
            foreach ($poinRows as $pr) {
                $poinBySiswa[(int) $pr->siswa_id] = (int) $pr->total_poin;
            }
        }

        // Remedial counts (joined safely via penilaian_siswa when using normalized schema)
        $remedialBySiswa = [];
        if (Schema::hasTable('remedial_pengayaan')) {
            if (Schema::hasColumn('remedial_pengayaan', 'siswa_id')) {
                $remRows = DB::table('remedial_pengayaan')
                    ->whereIn('siswa_id', $studentIds)
                    ->select('siswa_id', DB::raw('count(*) as cnt'))
                    ->groupBy('siswa_id')
                    ->get();
                foreach ($remRows as $rr) {
                    $remedialBySiswa[(int) $rr->siswa_id] = (int) $rr->cnt;
                }
            } elseif (Schema::hasColumn('remedial_pengayaan', 'penilaian_siswa_id') && Schema::hasTable('penilaian_siswa')) {
                $remRows = DB::table('remedial_pengayaan as rp')
                    ->join('penilaian_siswa as ps', 'ps.id', '=', 'rp.penilaian_siswa_id')
                    ->whereIn('ps.siswa_id', $studentIds)
                    ->whereRaw("LOWER(COALESCE(rp.jenis, 'remedial')) = ?", ['remedial'])
                    ->select('ps.siswa_id', DB::raw('count(*) as cnt'))
                    ->groupBy('ps.siswa_id')
                    ->get();
                foreach ($remRows as $rr) {
                    $remedialBySiswa[(int) $rr->siswa_id] = (int) $rr->cnt;
                }
            }
        }

        return $students->map(function ($s) use (
            $noteCounts, $openFollowUpCounts, $alphaBySiswa, $lateBySiswa,
            $poinBySiswa, $remedialBySiswa, $policy
        ) {
            $sKey = $this->studentKeyFor($s);
            $sid = (int) $s->id;
            $alpha = $alphaBySiswa[$sid] ?? 0;
            $late = $lateBySiswa[$sid] ?? 0;
            $poin = $poinBySiswa[$sid] ?? 0;
            $remedial = $remedialBySiswa[$sid] ?? 0;
            $openFollow = $openFollowUpCounts[$sKey] ?? 0;

            $flags = [];
            if ($alpha >= $policy['ew_alpha_threshold']) {
                $flags[] = "Alpa {$alpha}x";
            }
            if ($late >= $policy['ew_terlambat_threshold']) {
                $flags[] = "Terlambat {$late}x";
            }
            if ($poin > 0) {
                $flags[] = "Poin Tata Tertib: {$poin}";
            }
            if ($remedial >= 2) {
                $flags[] = "Remedial {$remedial}x";
            }
            if ($openFollow > 0) {
                $flags[] = "{$openFollow} Tindak Lanjut Terbuka";
            }

            $s->student_key = $sKey;
            $s->catatan_count = $noteCounts[$sKey] ?? 0;
            $s->open_tindak_lanjut = $openFollow;
            $s->alpha_count = $alpha;
            $s->terlambat_count = $late;
            $s->poin_pelanggaran = $poin;
            $s->remedial_count = $remedial;
            $s->early_warning_flags = $flags;
            $s->needs_attention = !empty($flags);

            return $s;
        });
    }

    /**
     * Build 4 official report datasets (Bulanan, Semester, Tahunan, Riwayat per Siswa).
     */
    public function buildPeriodReportData(int $gtkId, string $jenis, ?object $year = null, ?int $bulan = null): array
    {
        $year ??= TahunAjaran::current();
        $gtk = Gtk::find($gtkId);
        $tahunPelajaran = (string) ($year->year ?? '2026/2027');
        $policy = $this->getPolicySettings();

        $students = $this->buildMenteeSummaries($gtkId, $year);
        $studentKeys = $students->pluck('student_key')->filter()->unique()->values()->all();
        $studentIds = $students->pluck('id')->map(fn ($v) => (int) $v)->all();

        $notesQuery = DB::table('catatan_pendampingan')
            ->leftJoin('siswa', 'siswa.id', '=', 'catatan_pendampingan.siswa_id')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->leftJoin('master_program_prioritas as mpp', 'mpp.id', '=', 'catatan_pendampingan.program_prioritas_id')
            ->where('catatan_pendampingan.guru_wali_id', $gtkId)
            ->when(Schema::hasColumn('catatan_pendampingan', 'archived_at'), fn ($q) => $q->whereNull('catatan_pendampingan.archived_at'));

        if ($jenis === 'bulanan' && $bulan) {
            $notesQuery->whereMonth('catatan_pendampingan.tanggal', $bulan);
        } elseif ($jenis === 'semester' && $year) {
            $notesQuery->where('catatan_pendampingan.tahun_ajaran_id', $year->id);
        } elseif ($jenis === 'tahunan') {
            $syIds = Schema::hasTable('school_years')
                ? DB::table('school_years')->where('year', $tahunPelajaran)->pluck('id')->all()
                : [];
            if (!empty($syIds)) {
                $notesQuery->whereIn('catatan_pendampingan.tahun_ajaran_id', $syIds);
            }
        }

        $notes = $notesQuery
            ->select(
                'catatan_pendampingan.*',
                'siswa.nama as nama_siswa',
                'siswa.nisn',
                'kelas.nama as nama_kelas',
                'mpp.nama_program as nama_program_prioritas'
            )
            ->orderByDesc('catatan_pendampingan.tanggal')
            ->orderByDesc('catatan_pendampingan.id')
            ->get();

        $tugasRecap = [];
        foreach (self::TUGAS_UTAMA as $num => $meta) {
            $tugasRecap[$num] = [
                'tugas_ke' => $num,
                'judul' => $meta['judul'],
                'jumlah' => $notes->where('tugas_ke', $num)->count(),
            ];
        }

        $komunikasi = Schema::hasTable('guru_wali_komunikasi_ortu')
            ? DB::table('guru_wali_komunikasi_ortu')
                ->leftJoin('siswa', 'siswa.id', '=', 'guru_wali_komunikasi_ortu.siswa_id')
                ->where('guru_wali_komunikasi_ortu.guru_wali_id', $gtkId)
                ->when($jenis === 'bulanan' && $bulan, fn ($q) => $q->whereMonth('guru_wali_komunikasi_ortu.tanggal', $bulan))
                ->select('guru_wali_komunikasi_ortu.*', 'siswa.nama as nama_siswa')
                ->orderByDesc('guru_wali_komunikasi_ortu.tanggal')
                ->get()
            : collect();

        $kolaborasi = Schema::hasTable('guru_wali_kolaborasi')
            ? DB::table('guru_wali_kolaborasi')
                ->leftJoin('siswa', 'siswa.id', '=', 'guru_wali_kolaborasi.siswa_id')
                ->where('guru_wali_kolaborasi.guru_wali_id', $gtkId)
                ->select('guru_wali_kolaborasi.*', 'siswa.nama as nama_siswa')
                ->orderByDesc('guru_wali_kolaborasi.id')
                ->get()
            : collect();

        $sk = Schema::hasTable('guru_wali_sk')
            ? GuruWaliSk::where('tahun_pelajaran', $tahunPelajaran)->orderByDesc('id')->first()
            : null;

        return [
            'gtk' => $gtk,
            'year' => $year,
            'tahun_pelajaran' => $tahunPelajaran,
            'jenis' => $jenis,
            'bulan' => $bulan,
            'policy' => $policy,
            'sk' => $sk,
            'students' => $students,
            'notes' => $notes,
            'tugas_recap' => $tugasRecap,
            'komunikasi' => $komunikasi,
            'kolaborasi' => $kolaborasi,
        ];
    }

    public function buildStudentContinuityReport(object $student, ?int $filterGtkId = null): array
    {
        $sKey = $this->studentKeyFor($student);
        $candidateIds = $this->candidateSiswaIds($student);

        $assignments = Schema::hasTable('guru_wali_penugasan')
            ? DB::table('guru_wali_penugasan as gwp')
                ->leftJoin('gtk', 'gtk.id', '=', 'gwp.gtk_id')
                ->leftJoin('guru_wali_sk as sk', 'sk.id', '=', 'gwp.sk_id')
                ->where(fn ($q) => $q->whereIn('gwp.siswa_id', $candidateIds)->orWhere('gwp.student_key', $sKey))
                ->when($filterGtkId, fn ($q) => $q->where('gwp.gtk_id', $filterGtkId))
                ->select('gwp.*', 'gtk.nama as nama_guru_wali', 'gtk.nip as nip_guru_wali', 'sk.nomor_sk')
                ->orderByDesc('gwp.id')
                ->get()
            : collect();

        $notes = DB::table('catatan_pendampingan as cp')
            ->leftJoin('gtk', 'gtk.id', '=', 'cp.guru_wali_id')
            ->leftJoin('school_years as sy', 'sy.id', '=', 'cp.tahun_ajaran_id')
            ->leftJoin('master_program_prioritas as mpp', 'mpp.id', '=', 'cp.program_prioritas_id')
            ->where(fn ($q) => $q->whereIn('cp.siswa_id', $candidateIds)->orWhere('cp.student_key', $sKey))
            ->when(Schema::hasColumn('catatan_pendampingan', 'archived_at'), fn ($q) => $q->whereNull('cp.archived_at'))
            ->when($filterGtkId, fn ($q) => $q->where('cp.guru_wali_id', $filterGtkId))
            ->select(
                'cp.*',
                'gtk.nama as nama_guru_wali',
                'sy.year as tahun_ajaran',
                'sy.semester as semester_ajaran',
                'mpp.nama_program as nama_program_prioritas'
            )
            ->orderByDesc('cp.tanggal')
            ->orderByDesc('cp.id')
            ->get();

        $komunikasi = Schema::hasTable('guru_wali_komunikasi_ortu')
            ? DB::table('guru_wali_komunikasi_ortu as gko')
                ->leftJoin('gtk', 'gtk.id', '=', 'gko.guru_wali_id')
                ->where(fn ($q) => $q->whereIn('gko.siswa_id', $candidateIds)->orWhere('gko.student_key', $sKey))
                ->when($filterGtkId, fn ($q) => $q->where('gko.guru_wali_id', $filterGtkId))
                ->select('gko.*', 'gtk.nama as nama_guru_wali')
                ->orderByDesc('gko.tanggal')
                ->get()
            : collect();

        $kolaborasi = Schema::hasTable('guru_wali_kolaborasi')
            ? DB::table('guru_wali_kolaborasi as gk')
                ->leftJoin('gtk as gw', 'gw.id', '=', 'gk.guru_wali_id')
                ->where(fn ($q) => $q->whereIn('gk.siswa_id', $candidateIds)->orWhere('gk.student_key', $sKey))
                ->when($filterGtkId, fn ($q) => $q->where('gk.guru_wali_id', $filterGtkId))
                ->select('gk.*', 'gw.nama as nama_guru_wali')
                ->orderByDesc('gk.id')
                ->get()
            : collect();

        return [
            'student_key' => $sKey,
            'assignments' => $assignments,
            'notes' => $notes,
            'komunikasi' => $komunikasi,
            'kolaborasi' => $kolaborasi,
        ];
    }

    public function syncUserFromSanctumOrGtk(int $gtkId, string $action, string $detail): void
    {
        ActivityLogService::log($action, $detail);
    }
}
