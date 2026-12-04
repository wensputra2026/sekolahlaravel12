<?php

use App\Services\PhotoSyncService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('siswa') || !Schema::hasTable('users')) {
            return;
        }

        $placeholders = ['', 'default.png', 'default.jpg', 'default-profile.png', 'avatar.png', 'no-image.png', 'no-image.jpg'];
        $isEmptyPhoto = static function (?string $val) use ($placeholders): bool {
            $clean = trim((string) ($val ?? ''));
            return $clean === '' || in_array(strtolower(basename($clean)), $placeholders, true);
        };

        // 1. Propagate any student's existing photo across all school-year sibling `siswa` rows & linked `users`
        $siswaWithPhotos = DB::table('siswa')
            ->whereNotNull('foto')
            ->where('foto', '!=', '')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get(['id', 'nisn', 'nipd', 'foto']);

        foreach ($siswaWithPhotos as $row) {
            if ($isEmptyPhoto($row->foto)) {
                continue;
            }
            $resolved = PhotoSyncService::resolveExistingRelativePath($row->foto, 'siswa');
            if (!$resolved) {
                continue;
            }

            $siblingIds = PhotoSyncService::siblingSiswaIds($row);
            if (!empty($siblingIds)) {
                $emptySiblingIds = DB::table('siswa')
                    ->whereIn('id', $siblingIds)
                    ->where(function ($q) {
                        $q->whereNull('foto')
                          ->orWhere('foto', '')
                          ->orWhere('foto', 'default.png');
                    })
                    ->pluck('id')
                    ->all();

                if (!empty($emptySiblingIds)) {
                    DB::table('siswa')->whereIn('id', $emptySiblingIds)->update(['foto' => $resolved]);
                }

                // Also fill empty `users.photo` for linked student accounts
                $emptyUsers = DB::table('users')
                    ->whereIn('id_siswa', $siblingIds)
                    ->where(function ($q) {
                        $q->whereNull('photo')
                          ->orWhere('photo', '')
                          ->orWhere('photo', 'default.png');
                    })
                    ->pluck('id')
                    ->all();

                if (!empty($emptyUsers)) {
                    DB::table('users')->whereIn('id', $emptyUsers)->update(['photo' => $resolved]);
                }
            }
        }

        // 2. Reverse fill: if `users.photo` has a student photo while linked `siswa.foto` is empty
        $userSelectCols = array_values(array_filter([
            'id',
            'id_siswa',
            Schema::hasColumn('users', 'username') ? 'username' : null,
            'email',
            'photo',
        ]));

        $siswaUsersWithPhoto = DB::table('users')
            ->whereRaw("LOWER(COALESCE(role, '')) = 'siswa'")
            ->whereNotNull('photo')
            ->where('photo', '!=', '')
            ->get($userSelectCols);

        foreach ($siswaUsersWithPhoto as $u) {
            if ($isEmptyPhoto($u->photo)) {
                continue;
            }
            $resolved = PhotoSyncService::resolveExistingRelativePath($u->photo, 'siswa');
            if (!$resolved) {
                continue;
            }
            $siswa = PhotoSyncService::resolveActiveSiswaForUser($u);
            if ($siswa && $isEmptyPhoto($siswa->foto ?? null)) {
                PhotoSyncService::syncSiswaPhoto((int) $siswa->id, $resolved, (int) $u->id);
            }
        }
    }

    public function down(): void
    {
        // Data backfill migration — no destructive rollback
    }
};
