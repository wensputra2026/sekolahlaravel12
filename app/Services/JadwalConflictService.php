<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Analyzes and prevents schedule conflicts (duplicate, class, teacher)
 * while allowing concurrent parallel Religion classes (Katolik, Protestan, Islam, etc.)
 * in the same class & time slot when taught by different teachers.
 */
class JadwalConflictService
{
    /**
     * Detect whether a subject name represents a Religion class (Agama / Budi Pekerti).
     */
    public function isReligionSubject(?string $mapelName): bool
    {
        $name = trim((string) $mapelName);
        if ($name === '') {
            return false;
        }

        return (bool) preg_match(
            '/(agama|budi\s*pekerti|katolik|protestan|kristen|islam|hindu|buddha|budha|konghucu|\bpai\b|\bpak\b|\bpah\b|\bpab\b)/i',
            $name
        );
    }

    /**
     * Extract normalized religion denomination if explicitly named in subject title.
     * Returns null for generic titles like "Pendidikan Agama dan Budi Pekerti".
     */
    public function extractReligionDenomination(?string $mapelName): ?string
    {
        $lower = strtolower(trim((string) $mapelName));
        if ($lower === '') {
            return null;
        }

        if (str_contains($lower, 'katolik')) {
            return 'katolik';
        }
        if (str_contains($lower, 'protestan') || str_contains($lower, 'kristen') || preg_match('/\bpak\b/', $lower)) {
            return 'protestan';
        }
        if (str_contains($lower, 'islam') || preg_match('/\bpai\b/', $lower)) {
            return 'islam';
        }
        if (str_contains($lower, 'hindu') || preg_match('/\bpah\b/', $lower)) {
            return 'hindu';
        }
        if (str_contains($lower, 'buddha') || str_contains($lower, 'budha') || preg_match('/\bpab\b/', $lower)) {
            return 'buddha';
        }
        if (str_contains($lower, 'konghucu') || str_contains($lower, 'khonghucu')) {
            return 'konghucu';
        }

        return null;
    }

    /**
     * Determine whether two overlapping schedules in the same class are valid concurrent Religion classes:
     * - Both subjects must be Religion subjects
     * - Must be taught by different teachers (gtk_id differs)
     * - Must not specify the exact same denomination (e.g. Katolik + Katolik in the same class & hour is blocked,
     *   whereas Katolik + Protestan + Islam or generic "Pendidikan Agama" with different teachers are allowed).
     */
    public function isAllowedParallelReligion(
        ?string $mapelNameA,
        ?int $mapelIdA,
        ?int $gtkIdA,
        ?string $mapelNameB,
        ?int $mapelIdB,
        ?int $gtkIdB
    ): bool {
        if (!$this->isReligionSubject($mapelNameA) || !$this->isReligionSubject($mapelNameB)) {
            return false;
        }

        // Same teacher cannot teach two parallel sessions at the exact same hour
        if ($gtkIdA && $gtkIdB && $gtkIdA === $gtkIdB) {
            return false;
        }

        $denomA = $this->extractReligionDenomination($mapelNameA);
        $denomB = $this->extractReligionDenomination($mapelNameB);

        // If both explicitly name the exact same denomination (e.g. both Katolik), treat as conflict
        if ($denomA !== null && $denomB !== null && $denomA === $denomB) {
            return false;
        }

        // Different religion subjects (Katolik vs Protestan vs Islam) OR generic Religion with different teachers
        if ($mapelIdA !== null && $mapelIdB !== null && $mapelIdA !== $mapelIdB) {
            return true;
        }

        return $gtkIdA !== null && $gtkIdB !== null && $gtkIdA !== $gtkIdB;
    }

    /**
     * Validate that end time is strictly greater than start time.
     */
    public function validateTimeRange(?string $jamMulai, ?string $jamSelesai): ?string
    {
        if (empty($jamMulai) || empty($jamSelesai)) {
            return null;
        }

        if (strtotime($jamMulai) >= strtotime($jamSelesai)) {
            return 'Validasi waktu gagal: jam selesai harus lebih besar dari jam mulai.';
        }

        return null;
    }

    /**
     * Check if storing/updating a schedule introduces a duplicate, class, or teacher conflict.
     */
    public function checkConflict(
        int|string $guruMapelId,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        int|string|null $ignoreId = null
    ): ?string {
        $guruMapel = $this->getGuruMapelDetail((int) $guruMapelId);
        if (!$guruMapel) {
            return 'Data Guru Mapel tidak valid.';
        }

        $duplicate = DB::table('jadwal_pelajaran')
            ->where('guru_mapel_id', $guruMapelId)
            ->where('hari', $hari)
            ->where('jam_mulai', $jamMulai)
            ->where('jam_selesai', $jamSelesai)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->first();

        if ($duplicate) {
            return "Duplikat: Jadwal yang sama sudah ada pada ID #{$duplicate->id} untuk {$guruMapel->nama_guru} - {$guruMapel->nama_mapel} di kelas {$guruMapel->nama_kelas}.";
        }

        // 1. Class conflict — inspect ALL overlapping sessions in this class (supporting 2+ parallel Religion classes)
        $overlappingClassRows = DB::table('jadwal_pelajaran')
            ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
            ->join('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'guru_mapel.gtk_id')
            ->where('jadwal_pelajaran.hari', $hari)
            ->where('guru_mapel.kelas_id', $guruMapel->kelas_id)
            ->where('jadwal_pelajaran.jam_mulai', '<', $jamSelesai)
            ->where('jadwal_pelajaran.jam_selesai', '>', $jamMulai)
            ->when($guruMapel->tahun_ajaran_id, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $guruMapel->tahun_ajaran_id))
            ->when($ignoreId, fn ($q) => $q->where('jadwal_pelajaran.id', '!=', $ignoreId))
            ->select(
                'jadwal_pelajaran.id',
                'guru_mapel.mata_pelajaran_id as conflict_mata_pelajaran_id',
                'guru_mapel.gtk_id as conflict_gtk_id',
                'kelas.nama as nama_kelas',
                'mata_pelajaran.nama as nama_mapel',
                'gtk.nama as nama_guru'
            )
            ->get();

        foreach ($overlappingClassRows as $conflictClass) {
            $allowedParallel = $this->isAllowedParallelReligion(
                (string) $guruMapel->nama_mapel,
                (int) $guruMapel->mata_pelajaran_id,
                $guruMapel->gtk_id ? (int) $guruMapel->gtk_id : null,
                (string) $conflictClass->nama_mapel,
                (int) $conflictClass->conflict_mata_pelajaran_id,
                $conflictClass->conflict_gtk_id ? (int) $conflictClass->conflict_gtk_id : null
            );

            if (!$allowedParallel) {
                $teacher = $conflictClass->nama_guru ?: 'Guru Belum Ditentukan';
                return "Bentrok kelas: Kelas {$conflictClass->nama_kelas} sudah memiliki jadwal ID #{$conflictClass->id} ({$conflictClass->nama_mapel} oleh {$teacher}) pada jam tersebut.";
            }
        }

        // 2. Teacher conflict
        $conflictGuru = DB::table('jadwal_pelajaran')
            ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
            ->join('gtk', 'gtk.id', '=', 'guru_mapel.gtk_id')
            ->join('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->where('jadwal_pelajaran.hari', $hari)
            ->where('guru_mapel.gtk_id', $guruMapel->gtk_id)
            ->where('jadwal_pelajaran.jam_mulai', '<', $jamSelesai)
            ->where('jadwal_pelajaran.jam_selesai', '>', $jamMulai)
            ->when($guruMapel->tahun_ajaran_id, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $guruMapel->tahun_ajaran_id))
            ->when($ignoreId, fn ($q) => $q->where('jadwal_pelajaran.id', '!=', $ignoreId))
            ->select(
                'jadwal_pelajaran.id',
                'gtk.nama as nama_guru',
                'kelas.nama as nama_kelas',
                'mata_pelajaran.nama as nama_mapel'
            )
            ->first();

        if ($conflictGuru) {
            return "Bentrok guru: Guru {$conflictGuru->nama_guru} sudah memiliki jadwal ID #{$conflictGuru->id} ({$conflictGuru->nama_mapel} di kelas {$conflictGuru->nama_kelas}) pada jam tersebut.";
        }

        return null;
    }

    /**
     * Live conflict preview by raw (kelas_id, mata_pelajaran_id, gtk_id) without creating guru_mapel first.
     */
    public function checkConflictByTuple(
        int $kelasId,
        int $mapelId,
        int $gtkId,
        ?int $tahunAjaranId,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        int|string|null $ignoreId = null
    ): ?string {
        $detail = $this->inspectConflictByTuple($kelasId, $mapelId, $gtkId, $tahunAjaranId, $hari, $jamMulai, $jamSelesai, $ignoreId);
        return $detail['conflict'];
    }

    /**
     * Detailed live preview returning both conflict error (if any) and concurrent parallel Religion peers.
     *
     * @return array{conflict: ?string, parallel_agama: array<int, string>}
     */
    public function inspectConflictByTuple(
        int $kelasId,
        int $mapelId,
        int $gtkId,
        ?int $tahunAjaranId,
        string $hari,
        string $jamMulai,
        string $jamSelesai,
        int|string|null $ignoreId = null
    ): array {
        if ($timeErr = $this->validateTimeRange($jamMulai, $jamSelesai)) {
            return ['conflict' => $timeErr, 'parallel_agama' => []];
        }

        $mapelName = (string) (DB::table('mata_pelajaran')->where('id', $mapelId)->value('nama') ?? '');

        $overlappingClassRows = DB::table('jadwal_pelajaran')
            ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
            ->join('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'guru_mapel.gtk_id')
            ->where('jadwal_pelajaran.hari', $hari)
            ->where('guru_mapel.kelas_id', $kelasId)
            ->where('jadwal_pelajaran.jam_mulai', '<', $jamSelesai)
            ->where('jadwal_pelajaran.jam_selesai', '>', $jamMulai)
            ->when($tahunAjaranId, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $tahunAjaranId))
            ->when($ignoreId, fn ($q) => $q->where('jadwal_pelajaran.id', '!=', $ignoreId))
            ->select(
                'jadwal_pelajaran.id',
                'guru_mapel.mata_pelajaran_id',
                'guru_mapel.gtk_id',
                'kelas.nama as nama_kelas',
                'mata_pelajaran.nama as nama_mapel',
                'gtk.nama as nama_guru'
            )
            ->get();

        $parallelAgamaPeers = [];

        foreach ($overlappingClassRows as $conflictClass) {
            $allowedParallel = $this->isAllowedParallelReligion(
                $mapelName,
                $mapelId,
                $gtkId,
                (string) $conflictClass->nama_mapel,
                (int) $conflictClass->mata_pelajaran_id,
                $conflictClass->gtk_id ? (int) $conflictClass->gtk_id : null
            );

            if (!$allowedParallel) {
                $teacher = $conflictClass->nama_guru ?: 'Guru Belum Ditentukan';
                return [
                    'conflict' => "Bentrok kelas: Kelas {$conflictClass->nama_kelas} sudah ada jadwal {$conflictClass->nama_mapel} oleh {$teacher} pada jam tersebut.",
                    'parallel_agama' => [],
                ];
            }

            $teacher = $conflictClass->nama_guru ?: 'Guru lain';
            $parallelAgamaPeers[] = "{$conflictClass->nama_mapel} ({$teacher})";
        }

        $conflictGuru = DB::table('jadwal_pelajaran')
            ->join('guru_mapel', 'guru_mapel.id', '=', 'jadwal_pelajaran.guru_mapel_id')
            ->join('gtk', 'gtk.id', '=', 'guru_mapel.gtk_id')
            ->join('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->where('jadwal_pelajaran.hari', $hari)
            ->where('guru_mapel.gtk_id', $gtkId)
            ->where('jadwal_pelajaran.jam_mulai', '<', $jamSelesai)
            ->where('jadwal_pelajaran.jam_selesai', '>', $jamMulai)
            ->when($tahunAjaranId, fn ($q) => $q->where('guru_mapel.tahun_ajaran_id', $tahunAjaranId))
            ->when($ignoreId, fn ($q) => $q->where('jadwal_pelajaran.id', '!=', $ignoreId))
            ->select('jadwal_pelajaran.id', 'gtk.nama as nama_guru', 'kelas.nama as nama_kelas', 'mata_pelajaran.nama as nama_mapel')
            ->first();

        if ($conflictGuru) {
            return [
                'conflict' => "Bentrok guru: {$conflictGuru->nama_guru} sudah mengajar {$conflictGuru->nama_mapel} di kelas {$conflictGuru->nama_kelas} pada jam tersebut.",
                'parallel_agama' => [],
            ];
        }

        return [
            'conflict' => null,
            'parallel_agama' => array_values(array_unique($parallelAgamaPeers)),
        ];
    }

    /**
     * Annotate each schedule model/item in $filteredItems against all schedules in $allItems.
     */
    public function analyzeCollection(Collection $filteredItems, Collection $allItems): Collection
    {
        return $filteredItems->map(function ($item) use ($allItems) {
            $conflicts = [];
            $flags = [];
            $parallelAgamaPeers = [];

            $itemKelas = $item->guruMapel?->kelas?->nama ?? '';
            $itemKelasId = $item->guruMapel?->kelas_id;
            $itemMapel = $item->guruMapel?->mataPelajaran?->nama ?? '';
            $itemMapelId = $item->guruMapel?->mata_pelajaran_id;
            $itemGuru = $item->guruMapel?->gtk?->nama ?? '';
            $itemGuruId = $item->guruMapel?->gtk_id;

            foreach ($allItems as $other) {
                if ((int) $item->id === (int) $other->id) {
                    continue;
                }
                if ($item->hari !== $other->hari) {
                    continue;
                }

                if ($item->jam_mulai < $other->jam_selesai && $item->jam_selesai > $other->jam_mulai) {
                    if (
                        (int) $item->guru_mapel_id === (int) $other->guru_mapel_id &&
                        $item->jam_mulai === $other->jam_mulai &&
                        $item->jam_selesai === $other->jam_selesai
                    ) {
                        $flags['duplicate'] = "Duplikat data dengan jadwal ID #{$other->id}.";
                        continue;
                    }

                    $otherKelas = $other->guruMapel?->kelas?->nama ?? '';
                    $otherKelasId = $other->guruMapel?->kelas_id;
                    $otherMapel = $other->guruMapel?->mataPelajaran?->nama ?? '';
                    $otherMapelId = $other->guruMapel?->mata_pelajaran_id;
                    $otherGuru = $other->guruMapel?->gtk?->nama ?? '';
                    $otherGuruId = $other->guruMapel?->gtk_id;

                    $isSameClass = $itemKelasId && $otherKelasId && (int) $itemKelasId === (int) $otherKelasId;
                    $isSameTeacher = $itemGuruId && $otherGuruId && (int) $itemGuruId === (int) $otherGuruId;

                    if ($isSameClass) {
                        $allowedParallel = $this->isAllowedParallelReligion(
                            $itemMapel,
                            $itemMapelId ? (int) $itemMapelId : null,
                            $itemGuruId ? (int) $itemGuruId : null,
                            $otherMapel,
                            $otherMapelId ? (int) $otherMapelId : null,
                            $otherGuruId ? (int) $otherGuruId : null
                        );

                        if ($allowedParallel) {
                            $guruLabel = $otherGuru ?: 'Guru lain';
                            $parallelAgamaPeers[] = "{$otherMapel} ({$guruLabel})";
                        } else {
                            $flags['class'] = 'Bentrok kelas';
                            $guruLabel = $otherGuru ?: 'Guru Belum Ditentukan';
                            $conflicts[] = "Bentrok kelas dengan jadwal ID #{$other->id}: {$otherMapel} oleh {$guruLabel}";
                        }
                    }

                    if ($isSameTeacher) {
                        $flags['teacher'] = 'Guru perlu digeser';
                        $conflicts[] = "Guru perlu digeser: bentrok dengan jadwal ID #{$other->id} ({$otherMapel} di kelas {$otherKelas})";
                    }
                }
            }

            $badges = [];
            if (isset($flags['duplicate'])) {
                $badges[] = ['label' => 'Duplikat', 'color' => 'error'];
                $conflicts[] = $flags['duplicate'];
            }
            if (isset($flags['class'])) {
                $badges[] = ['label' => 'Bentrok Kelas', 'color' => 'warning'];
            }
            if (isset($flags['teacher'])) {
                $badges[] = ['label' => 'Perlu Geser', 'color' => 'brand'];
            }

            $parallelAgamaPeers = array_values(array_unique($parallelAgamaPeers));

            $item->setAttribute('conflicts', $conflicts);
            $item->setAttribute('status_flags', $flags);
            $item->setAttribute('status_badges', $badges);
            $item->setAttribute('parallel_agama_peers', $parallelAgamaPeers);
            $item->setAttribute('is_parallel_agama', !empty($parallelAgamaPeers) && empty($flags));
            $item->setAttribute('has_duplicate', isset($flags['duplicate']));
            $item->setAttribute('has_class_conflict', isset($flags['class']));
            $item->setAttribute('has_teacher_conflict', isset($flags['teacher']));
            $item->setAttribute('has_conflict', !empty($flags));
            $item->setAttribute('is_without_room', empty(trim((string) $item->ruangan)));

            return $item;
        });
    }

    /**
     * Build dashboard summary cards for analyzed schedules.
     */
    public function buildSummary(Collection $items): array
    {
        return [
            'total' => $items->count(),
            'conflict_total' => $items->where('has_conflict', true)->count(),
            'class_conflicts' => $items->where('has_class_conflict', true)->count(),
            'teacher_conflicts' => $items->where('has_teacher_conflict', true)->count(),
            'duplicates' => $items->where('has_duplicate', true)->count(),
            'without_room' => $items->where('is_without_room', true)->count(),
        ];
    }

    /**
     * Filter analyzed collection by conflict/room status.
     */
    public function applyStatusFilter(Collection $items, ?string $status): Collection
    {
        $status = strtolower(trim((string) $status));
        if ($status === '') {
            return $items;
        }

        return $items->filter(fn ($item) => match ($status) {
            'conflict' => (bool) $item->has_conflict,
            'class' => (bool) $item->has_class_conflict,
            'teacher' => (bool) $item->has_teacher_conflict,
            'duplicate' => (bool) $item->has_duplicate,
            'without-room' => (bool) $item->is_without_room,
            'clean' => !$item->has_conflict,
            default => true,
        })->values();
    }

    public function getGuruMapelDetail(int $guruMapelId): ?object
    {
        return DB::table('guru_mapel')
            ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
            ->join('kelas', 'kelas.id', '=', 'guru_mapel.kelas_id')
            ->leftJoin('gtk', 'gtk.id', '=', 'guru_mapel.gtk_id')
            ->where('guru_mapel.id', $guruMapelId)
            ->select(
                'guru_mapel.*',
                'mata_pelajaran.nama as nama_mapel',
                'kelas.nama as nama_kelas',
                'gtk.nama as nama_guru'
            )
            ->first();
    }
}
