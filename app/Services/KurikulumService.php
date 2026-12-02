<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KurikulumService
{
    public const SNP_CATEGORIES = [
        'Standar Isi',
        'Standar Proses',
        'Standar Kompetensi Lulusan',
        'Standar Pendidik dan Tenaga Kependidikan',
        'Standar Sarana dan Prasarana',
        'Standar Pengelolaan',
        'Standar Pembiayaan',
        'Standar Penilaian Pendidikan',
    ];

    public const KTSP_CATEGORIES = [
        'Buku 1 (Dokumen 1 KOSP/KTSP)',
        'Buku 2 (Silabus / ATP)',
        'Buku 3 (RPP / Modul Ajar)',
        'Peraturan Akademik',
        'Kalender Pendidikan',
        'Lainnya',
    ];

    public const REQUIRED_PERANGKAT = [
        'Program Tahunan (Prota)' => 'Prota',
        'Program Semester (Promes)' => 'Promes',
        'ATP (Alur Tujuan Pembelajaran)' => 'ATP',
        'Modul Ajar (MA)' => 'MA',
        'KKTP' => 'KKTP',
    ];

    /**
     * Resolve active school year record.
     */
    public function getActiveYear(): ?object
    {
        if (!Schema::hasTable('school_years')) {
            return null;
        }
        $sessionYearId = session('active_tahun_ajaran_id') ?? session('tahun_ajaran_id');
        if ($sessionYearId) {
            $found = DB::table('school_years')->where('id', $sessionYearId)->first();
            if ($found) return $found;
        }
        return DB::table('school_years')->where('status', 'Active')->first()
            ?: DB::table('school_years')->orderByDesc('id')->first();
    }

    /**
     * Compute the 8-indicator Per-Teacher Comprehensive Progress Matrix
     * (5 required Perangkat + 3 teaching activities: Jurnal, Penilaian, Remedial).
     */
    public function getTeacherProgressMatrix(?int $tahunAjaranId = null): array
    {
        if (!Schema::hasTable('gtk')) {
            return [];
        }

        // All active teachers (Guru & Kepala Sekolah)
        $teachers = DB::table('gtk')
            ->where(fn ($q) => $q->whereNull('keluar_karena')->orWhere('keluar_karena', ''))
            ->where(function ($q) {
                $q->where('jenis_ptk', 'like', '%Guru%')
                  ->orWhere('jenis_ptk', 'like', '%Kepala Sekolah%')
                  ->orWhereNull('jenis_ptk');
            })
            ->orderBy('nama')
            ->get(['id', 'nama', 'nuptk', 'nip', 'foto']);

        // Uploaded perangkat by teacher
        $uploadsQuery = DB::table('perangkat_pembelajaran');
        if ($tahunAjaranId) {
            $uploadsQuery->where(fn ($q) => $q->where('tahun_ajaran_id', $tahunAjaranId)->orWhereNull('tahun_ajaran_id'));
        }
        $uploadsByGtk = $uploadsQuery->get()->groupBy('gtk_id');

        // Subjects taught per teacher
        $teacherSubjects = [];
        if (Schema::hasTable('guru_mapel') && Schema::hasTable('mata_pelajaran')) {
            $subRows = DB::table('guru_mapel')
                ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                ->when($tahunAjaranId, fn ($q) => $q->where(fn ($sq) => $sq->where('guru_mapel.tahun_ajaran_id', $tahunAjaranId)->orWhereNull('guru_mapel.tahun_ajaran_id')))
                ->select('guru_mapel.gtk_id', 'mata_pelajaran.nama as nama_mapel')
                ->distinct()
                ->get();
            foreach ($subRows as $r) {
                $teacherSubjects[$r->gtk_id][] = $r->nama_mapel;
            }
        }

        // Jurnal Mengajar count per teacher
        $jurnalCounts = Schema::hasTable('jurnal_mengajar')
            ? DB::table('jurnal_mengajar')
                ->select('gtk_id', DB::raw('COUNT(*) as total'))
                ->groupBy('gtk_id')
                ->pluck('total', 'gtk_id')
                ->all()
            : [];

        // Penilaian Siswa count per teacher
        $penilaianCounts = Schema::hasTable('penilaian_siswa')
            ? DB::table('penilaian_siswa')
                ->select('gtk_id', DB::raw('COUNT(*) as total'))
                ->groupBy('gtk_id')
                ->pluck('total', 'gtk_id')
                ->all()
            : [];

        // Remedial & Pengayaan count per teacher
        $remedialCounts = (Schema::hasTable('remedial_pengayaan') && Schema::hasTable('penilaian_siswa'))
            ? DB::table('remedial_pengayaan')
                ->join('penilaian_siswa', 'penilaian_siswa.id', '=', 'remedial_pengayaan.penilaian_siswa_id')
                ->select('penilaian_siswa.gtk_id', DB::raw('COUNT(remedial_pengayaan.id) as total'))
                ->groupBy('penilaian_siswa.gtk_id')
                ->pluck('total', 'gtk_id')
                ->all()
            : [];

        $requiredTypes = self::REQUIRED_PERANGKAT;
        $totalRequired = count($requiredTypes) + 3; // 5 + 3 = 8 indicators

        $matrix = [];
        foreach ($teachers as $t) {
            $tUploads = $uploadsByGtk->get($t->id, collect());
            $uploadedTypes = $tUploads->pluck('jenis_perangkat')->unique()->all();

            $uploadedDisplay = [];
            $missingDisplay = [];

            foreach ($requiredTypes as $fullLabel => $shortLabel) {
                $matched = false;
                foreach ($uploadedTypes as $uType) {
                    if (strcasecmp($uType, $fullLabel) === 0 || stripos($uType, $shortLabel) !== false) {
                        $matched = true;
                        break;
                    }
                }
                if ($matched) {
                    $uploadedDisplay[] = $shortLabel;
                } else {
                    $missingDisplay[] = $shortLabel;
                }
            }

            if (($jurnalCounts[$t->id] ?? 0) > 0) {
                $uploadedDisplay[] = 'Jurnal';
            } else {
                $missingDisplay[] = 'Jurnal';
            }

            if (($penilaianCounts[$t->id] ?? 0) > 0) {
                $uploadedDisplay[] = 'Penilaian';
            } else {
                $missingDisplay[] = 'Penilaian';
            }

            if (($remedialCounts[$t->id] ?? 0) > 0) {
                $uploadedDisplay[] = 'Remedial/Pengayaan';
            } else {
                $missingDisplay[] = 'Remedial/Pengayaan';
            }

            $completedCount = count($uploadedDisplay);
            $percentage = $totalRequired > 0 ? (int) round(($completedCount / $totalRequired) * 100) : 0;

            $matrix[] = [
                'id' => $t->id,
                'nama' => $t->nama,
                'nuptk' => $t->nuptk ?: ($t->nip ?: '-'),
                'photo' => $t->foto,
                'progress' => $percentage,
                'uploaded_count' => $completedCount,
                'total_required' => $totalRequired,
                'uploaded_items' => $uploadedDisplay,
                'missing_items' => $missingDisplay,
                'subjects' => array_values(array_unique($teacherSubjects[$t->id] ?? [])),
            ];
        }

        return $matrix;
    }
}
