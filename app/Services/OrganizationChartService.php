<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrganizationChartService
{
    public function getNodes(bool $onlyActive = true): array
    {
        if (!Schema::hasTable('organization_structure')) {
            return [];
        }

        $hasGtkCol = Schema::hasColumn('organization_structure', 'gtk_id');
        $hasParentCol = Schema::hasColumn('organization_structure', 'parent_id');
        $hasNipCol = Schema::hasColumn('organization_structure', 'nip');
        $hasBranchCol = Schema::hasColumn('organization_structure', 'branch_side');
        $hasConnCol = Schema::hasColumn('organization_structure', 'connector_from');
        $hasPosX = Schema::hasColumn('organization_structure', 'position_x');
        $hasPosY = Schema::hasColumn('organization_structure', 'position_y');

        $query = DB::table('organization_structure as os');
        $select = [
            'os.id',
            'os.name',
            'os.position',
            'os.photo',
            'os.order_index',
            'os.status',
        ];
        if ($hasParentCol) $select[] = 'os.parent_id';
        if ($hasGtkCol) $select[] = 'os.gtk_id';
        if ($hasNipCol) $select[] = 'os.nip';
        if ($hasBranchCol) $select[] = 'os.branch_side';
        if ($hasConnCol) $select[] = 'os.connector_from';
        if ($hasPosX) $select[] = 'os.position_x';
        if ($hasPosY) $select[] = 'os.position_y';

        if ($hasGtkCol && Schema::hasTable('gtk')) {
            $query->leftJoin('gtk as g', 'g.id', '=', 'os.gtk_id');
            $select[] = 'g.nama as gtk_nama';
            $select[] = 'g.nip as gtk_nip';
            $select[] = 'g.foto as gtk_foto';
            $select[] = 'g.jk as gtk_jk';
        }

        if ($onlyActive) {
            $query->whereRaw("LOWER(COALESCE(os.status, 'active')) IN ('active', 'aktif', '1')");
        }

        $rows = $query
            ->select($select)
            ->orderBy('os.order_index')
            ->orderBy('os.id')
            ->get();

        return $rows->map(function ($r) {
            $displayName = trim((string) ($r->name ?: ($r->gtk_nama ?? '')));
            $nip = trim((string) (($r->nip ?? '') ?: ($r->gtk_nip ?? '')));
            $gender = $r->gtk_jk ?? null;

            // Resolve avatar: custom node photo -> linked GTK photo -> gender-based Guru avatar
            $avatarUrl = null;
            if (!empty($r->photo) && !in_array(strtolower(basename((string) $r->photo)), ['default.png', 'default.jpg'], true)) {
                $resolved = person_avatar($r->photo, $gender, 'gtk');
                if (!str_contains($resolved, 'assets/images/avatars/')) {
                    $avatarUrl = $resolved;
                } elseif (file_exists(public_path('uploads/organization/' . basename((string) $r->photo)))) {
                    $avatarUrl = asset('uploads/organization/' . basename((string) $r->photo));
                } elseif (file_exists(public_path('uploads/sambutan/' . basename((string) $r->photo)))) {
                    $avatarUrl = asset('uploads/sambutan/' . basename((string) $r->photo));
                }
            }
            if (!$avatarUrl) {
                $avatarUrl = person_avatar($r->gtk_foto ?? null, $gender, 'gtk');
            }

            return [
                'id' => (int) $r->id,
                'parent_id' => isset($r->parent_id) && $r->parent_id !== null ? (int) $r->parent_id : null,
                'gtk_id' => isset($r->gtk_id) && $r->gtk_id !== null ? (int) $r->gtk_id : null,
                'name' => $r->name,
                'display_name' => $displayName !== '' ? $displayName : (string) $r->position,
                'position' => (string) $r->position,
                'nip' => $nip !== '' ? $nip : null,
                'photo' => $r->photo,
                'avatar_url' => $avatarUrl,
                'order_index' => (int) ($r->order_index ?? 0),
                'branch_side' => (string) ($r->branch_side ?? 'center'),
                'connector_from' => (string) ($r->connector_from ?? 'bottom'),
                'position_x' => isset($r->position_x) && $r->position_x !== null ? (float) $r->position_x : null,
                'position_y' => isset($r->position_y) && $r->position_y !== null ? (float) $r->position_y : null,
                'status' => (string) ($r->status ?? 'Active'),
            ];
        })->values()->all();
    }

    /**
     * Build the official SMAN Benlutu multi-tier organization chart data 100% from database:
     * 1. Kepala Sekolah (root) & Komite Sekolah (right coordination)
     * 2. Kepala Tata Usaha (left staff branch)
     * 3. Wakasek (Kurikulum, Kesiswaan, Sarpras, Humas) & Kepala Lab / Perpustakaan (from organization_structure + gtk.tugas_tambahan)
     * 4. Jajaran Wali Kelas (from kelas + gtk)
     * 5. Peserta Didik (active-year count + student avatars)
     */
    public function getOfficialChartData(): array
    {
        $adminNodes = collect($this->getNodes(true));
        $activeYear = function_exists('official_school_year') ? official_school_year() : null;
        $activeYearId = $activeYear?->id;

        $gtkRowToNode = function ($g, string $positionLabel, string $branchSide = 'center', ?int $id = null): array {
            return [
                'id' => $id ?? ('gtk_' . (int) $g->id . '_' . md5($positionLabel)),
                'gtk_id' => (int) $g->id,
                'display_name' => trim((string) $g->nama),
                'position' => trim($positionLabel),
                'nip' => !empty($g->nip) ? trim((string) $g->nip) : null,
                'avatar_url' => person_avatar($g->foto ?? null, $g->jk ?? null, 'gtk'),
                'branch_side' => $branchSide,
            ];
        };

        // 1. Kepala Sekolah
        $kepsek = $adminNodes->first(fn ($n) => empty($n['parent_id']))
            ?: $adminNodes->first(fn ($n) => str_contains(strtolower($n['position']), 'kepala sekolah') && !str_contains(strtolower($n['position']), 'wakil'));

        if (!$kepsek && Schema::hasTable('gtk')) {
            $ksGtk = DB::table('gtk')
                ->whereRaw("LOWER(COALESCE(jenis_ptk,'')) LIKE '%kepala sekolah%' OR LOWER(COALESCE(tugas_tambahan,'')) LIKE '%kepala sekolah%'")
                ->first(['id', 'nama', 'nip', 'foto', 'jk']);
            if ($ksGtk) {
                $kepsek = $gtkRowToNode($ksGtk, 'Kepala Sekolah', 'center');
            }
        }
        if (!$kepsek) {
            $ws = Schema::hasTable('welcome_speech') ? DB::table('welcome_speech')->orderByDesc('id')->first() : null;
            $kepsek = [
                'id' => 'root_kepsek',
                'gtk_id' => null,
                'display_name' => $ws?->name ?: 'Kepala Sekolah',
                'position' => 'Kepala Sekolah',
                'nip' => null,
                'avatar_url' => $ws && !empty($ws->photo) ? upload_url($ws->photo) : person_avatar(null, 'P', 'gtk'),
                'branch_side' => 'center',
            ];
        }

        // 2. Komite Sekolah (Right coordination branch)
        $komite = $adminNodes->first(fn ($n) => ($n['branch_side'] ?? '') === 'left' || str_contains(strtolower($n['position']), 'komite'));
        if (!$komite) {
            $komite = [
                'id' => 'coord_komite',
                'gtk_id' => null,
                'display_name' => 'Ketua Komite Sekolah',
                'position' => 'Komite Sekolah',
                'nip' => null,
                'avatar_url' => person_avatar(null, 'L', 'gtk'),
                'branch_side' => 'left',
            ];
        }

        // 3. Kepala Tata Usaha (Left staff branch)
        $kepalaTu = $adminNodes->first(fn ($n) => ($n['branch_side'] ?? '') === 'right' || str_contains(strtolower($n['position']), 'tata usaha'));
        if (!$kepalaTu && Schema::hasTable('gtk')) {
            $tuGtk = DB::table('gtk')
                ->whereRaw("LOWER(COALESCE(tugas_tambahan,'')) LIKE '%kepala tata usaha%' OR LOWER(COALESCE(tugas_tambahan,'')) LIKE '%tata usaha%'")
                ->first(['id', 'nama', 'nip', 'foto', 'jk']);
            if (!$tuGtk && Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan')) {
                $tuGtk = DB::table('gtk_tugas as gt')
                    ->join('tugas_tambahan as tt', 'tt.id', '=', 'gt.tugas_tambahan_id')
                    ->join('gtk as g', 'g.id', '=', 'gt.gtk_id')
                    ->whereRaw("LOWER(tt.nama_tugas) LIKE '%tata usaha%'")
                    ->orderByRaw("CASE WHEN LOWER(g.nama) LIKE '%simon%' THEN 0 ELSE 1 END")
                    ->orderBy('g.id')
                    ->select('g.id', 'g.nama', 'g.nip', 'g.foto', 'g.jk')
                    ->first();
            }
            if ($tuGtk) {
                $kepalaTu = $gtkRowToNode($tuGtk, 'Kepala Tata Usaha', 'right');
            }
        }

        // 4. Jajaran Wakasek & Kepala Instalasi (Kurikulum, Kesiswaan, Sarpras, Humas, Kepala Lab, Kepala Perpus)
        $excludeIds = array_filter([$kepsek['id'] ?? null, $komite['id'] ?? null, $kepalaTu['id'] ?? null]);
        $pimpinanRow = $adminNodes
            ->filter(fn ($n) => !in_array($n['id'], $excludeIds, true) && ($n['branch_side'] ?? 'center') === 'center')
            ->values()
            ->all();

        // Auto-hydrate from gtk.tugas_tambahan & gtk_tugas when admin hasn't populated the leadership row yet
        if (count($pimpinanRow) === 0 && Schema::hasTable('gtk')) {
            $priorityRoles = [
                ['match' => ['kurikulum'], 'label' => 'Wakasek Bidang Kurikulum'],
                ['match' => ['kesiswaan'], 'label' => 'Wakasek Bidang Kesiswaan'],
                ['match' => ['sarpras', 'sarpen', 'sarana'], 'label' => 'Wakasek Bidang Sarpras'],
                ['match' => ['humas'], 'label' => 'Wakasek Bidang Humas'],
                ['match' => ['laboratorium', 'kepala lab'], 'label' => 'Kepala Laboratorium'],
                ['match' => ['perpustakaan', 'pustaka'], 'label' => 'Kepala Perpustakaan'],
            ];

            $allGtkWithTask = DB::table('gtk')
                ->where(fn ($q) => $q->whereNull('keluar_karena')->orWhere('keluar_karena', ''))
                ->get(['id', 'nama', 'nip', 'foto', 'jk', 'tugas_tambahan']);

            $gtkTugasRows = (Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan'))
                ? DB::table('gtk_tugas as gt')
                    ->join('tugas_tambahan as tt', 'tt.id', '=', 'gt.tugas_tambahan_id')
                    ->join('gtk as g', 'g.id', '=', 'gt.gtk_id')
                    ->select('g.id', 'g.nama', 'g.nip', 'g.foto', 'g.jk', 'tt.nama_tugas')
                    ->get()
                : collect();

            $usedGtkIds = [];
            foreach ($priorityRoles as $spec) {
                $found = $allGtkWithTask->first(function ($g) use ($spec, $usedGtkIds) {
                    if (in_array((int) $g->id, $usedGtkIds, true)) return false;
                    $t = strtolower(trim((string) ($g->tugas_tambahan ?? '')));
                    if ($t === '') return false;
                    foreach ($spec['match'] as $kw) {
                        if (str_contains($t, $kw)) return true;
                    }
                    return false;
                });

                if (!$found) {
                    $found = $gtkTugasRows->first(function ($g) use ($spec, $usedGtkIds) {
                        if (in_array((int) $g->id, $usedGtkIds, true)) return false;
                        $t = strtolower(trim((string) ($g->nama_tugas ?? '')));
                        foreach ($spec['match'] as $kw) {
                            if (str_contains($t, $kw)) return true;
                        }
                        return false;
                    });
                }

                if ($found) {
                    $usedGtkIds[] = (int) $found->id;
                    $pimpinanRow[] = $gtkRowToNode($found, $spec['label'], 'center');
                }
            }
        }

        // 5. Jajaran Wali Kelas (otomatis dari tabel kelas + gtk)
        $waliKelasRow = [];
        $waliKelasYearLabel = $activeYear ? trim(($activeYear->year ?? '') . ' ' . ($activeYear->semester ?? '')) : date('Y');
        if (Schema::hasTable('kelas') && Schema::hasTable('gtk')) {
            $hasTa = Schema::hasColumn('kelas', 'tahun_ajaran_id');
            $targetTaId = null;

            if ($activeYearId && $hasTa) {
                $hasActiveWk = DB::table('kelas')
                    ->where('tahun_ajaran_id', $activeYearId)
                    ->whereNotNull('wali_kelas_id')
                    ->exists();
                if ($hasActiveWk) {
                    $targetTaId = (int) $activeYearId;
                }
            }
            if ($targetTaId === null && $hasTa) {
                $targetTaId = DB::table('kelas')
                    ->whereNotNull('wali_kelas_id')
                    ->orderByDesc('tahun_ajaran_id')
                    ->value('tahun_ajaran_id');
            }

            $hasKelasStatus = Schema::hasColumn('kelas', 'status');
            $kelasRows = DB::table('kelas as k')
                ->join('gtk as g', 'g.id', '=', 'k.wali_kelas_id')
                ->when($hasKelasStatus, fn ($q) => $q->where('k.status', 'aktif'))
                ->when($targetTaId !== null && $hasTa, fn ($q) => $q->where('k.tahun_ajaran_id', $targetTaId))
                ->select('k.id as kelas_id', 'k.nama as kelas_nama', 'g.id as gtk_id', 'g.nama', 'g.nip', 'g.foto', 'g.jk')
                ->orderByRaw("CASE
                    WHEN k.nama LIKE 'X %' THEN 1
                    WHEN k.nama LIKE 'XI %' THEN 2
                    WHEN k.nama LIKE 'XII %' THEN 3
                    ELSE 4 END")
                ->orderBy('k.nama')
                ->get();

            foreach ($kelasRows as $kr) {
                $waliKelasRow[] = [
                    'id' => 'wk_' . (int) $kr->kelas_id,
                    'kelas_id' => (int) $kr->kelas_id,
                    'kelas_nama' => trim((string) $kr->kelas_nama),
                    'gtk_id' => (int) $kr->gtk_id,
                    'display_name' => trim((string) $kr->nama),
                    'position' => 'Wali Kelas ' . trim((string) $kr->kelas_nama),
                    'nip' => !empty($kr->nip) ? trim((string) $kr->nip) : null,
                    'avatar_url' => person_avatar($kr->foto ?? null, $kr->jk ?? null, 'gtk'),
                ];
            }
        }

        // 6. Peserta Didik Stats
        $siswaCount = 0;
        $rombelCount = 0;
        if (Schema::hasTable('siswa')) {
            $hasSiswaSy = Schema::hasColumn('siswa', 'school_year_id');
            $siswaCount = DB::table('siswa')
                ->where('status', 'Aktif')
                ->when($activeYearId && $hasSiswaSy, fn ($q) => $q->where('school_year_id', $activeYearId))
                ->count();
        }
        if (Schema::hasTable('kelas')) {
            $hasKelasTa = Schema::hasColumn('kelas', 'tahun_ajaran_id');
            $hasKelasStatus = Schema::hasColumn('kelas', 'status');
            $rombelCount = DB::table('kelas')
                ->when($hasKelasStatus, fn ($q) => $q->where('status', 'aktif'))
                ->when($activeYearId && $hasKelasTa, fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
                ->count();
        }

        return [
            'year_label' => $waliKelasYearLabel,
            'kepala_sekolah' => $kepsek,
            'komite_sekolah' => $komite,
            'kepala_tu' => $kepalaTu,
            'pimpinan_row' => $pimpinanRow,
            'wali_kelas_row' => $waliKelasRow,
            'peserta_didik' => [
                'total_siswa' => $siswaCount,
                'total_rombel' => $rombelCount ?: count($waliKelasRow),
                'avatar_l' => person_avatar(null, 'L', 'siswa'),
                'avatar_p' => person_avatar(null, 'P', 'siswa'),
            ],
        ];
    }
}
