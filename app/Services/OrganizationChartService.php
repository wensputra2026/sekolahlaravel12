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
}
