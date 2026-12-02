<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Analyzes and prevents schedule conflicts (duplicate, class, teacher)
 * matching SMAN Benlutu CI4 JadwalController conflict rules.
 */
class JadwalConflictService
{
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

        // 1. Class conflict (allowing concurrent distinct Religion classes)
        $conflictClass = DB::table('jadwal_pelajaran')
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
                'kelas.nama as nama_kelas',
                'mata_pelajaran.nama as nama_mapel',
                'gtk.nama as nama_guru'
            )
            ->first();

        if ($conflictClass) {
            $isAgamaNew = stripos((string) $guruMapel->nama_mapel, 'Agama') !== false;
            $isAgamaOld = stripos((string) $conflictClass->nama_mapel, 'Agama') !== false;
            $isDifferentMapel = ((int) $guruMapel->mata_pelajaran_id !== (int) $conflictClass->conflict_mata_pelajaran_id);

            if (!($isAgamaNew && $isAgamaOld && $isDifferentMapel)) {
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
        if ($timeErr = $this->validateTimeRange($jamMulai, $jamSelesai)) {
            return $timeErr;
        }

        $mapelName = (string) (DB::table('mata_pelajaran')->where('id', $mapelId)->value('nama') ?? '');

        $conflictClass = DB::table('jadwal_pelajaran')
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
            ->select('jadwal_pelajaran.id', 'guru_mapel.mata_pelajaran_id', 'kelas.nama as nama_kelas', 'mata_pelajaran.nama as nama_mapel', 'gtk.nama as nama_guru')
            ->first();

        if ($conflictClass) {
            $isAgamaNew = stripos($mapelName, 'Agama') !== false;
            $isAgamaOld = stripos((string) $conflictClass->nama_mapel, 'Agama') !== false;
            $isDiffMapel = ($mapelId !== (int) $conflictClass->mata_pelajaran_id);
            if (!($isAgamaNew && $isAgamaOld && $isDiffMapel)) {
                $teacher = $conflictClass->nama_guru ?: 'Guru Belum Ditentukan';
                return "Bentrok kelas: Kelas {$conflictClass->nama_kelas} sudah ada jadwal {$conflictClass->nama_mapel} oleh {$teacher} pada jam tersebut.";
            }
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
            return "Bentrok guru: {$conflictGuru->nama_guru} sudah mengajar {$conflictGuru->nama_mapel} di kelas {$conflictGuru->nama_kelas} pada jam tersebut.";
        }

        return null;
    }

    /**
     * Annotate each schedule model/item in $filteredItems against all schedules in $allItems.
     */
    public function analyzeCollection(Collection $filteredItems, Collection $allItems): Collection
    {
        return $filteredItems->map(function ($item) use ($allItems) {
            $conflicts = [];
            $flags = [];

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

                    if ($itemKelasId && $otherKelasId && (int) $itemKelasId === (int) $otherKelasId) {
                        $isAgama1 = stripos($itemMapel, 'Agama') !== false;
                        $isAgama2 = stripos($otherMapel, 'Agama') !== false;

                        if (!($isAgama1 && $isAgama2 && (int) $itemMapelId !== (int) $otherMapelId)) {
                            $flags['class'] = 'Bentrok kelas';
                            $guruLabel = $otherGuru ?: 'Guru Belum Ditentukan';
                            $conflicts[] = "Bentrok kelas dengan jadwal ID #{$other->id}: {$otherMapel} oleh {$guruLabel}";
                        }
                    } elseif ($itemGuruId && $otherGuruId && (int) $itemGuruId === (int) $otherGuruId) {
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

            $item->setAttribute('conflicts', $conflicts);
            $item->setAttribute('status_flags', $flags);
            $item->setAttribute('status_badges', $badges);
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
