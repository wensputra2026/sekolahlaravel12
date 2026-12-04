<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PhotoSyncService
{
    private const PLACEHOLDERS = [
        '', 'default.png', 'default.jpg', 'default-profile.png',
        'avatar.png', 'no-image.png', 'no-image.jpg',
    ];

    /**
     * Resolve a stored photo filename or path to a verified relative public path (or remote URL).
     */
    public static function resolveExistingRelativePath(?string $raw, string $defaultFolder = 'siswa'): ?string
    {
        $clean = trim((string) ($raw ?? ''));
        if ($clean === '' || in_array(strtolower(basename($clean)), self::PLACEHOLDERS, true)) {
            return null;
        }

        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }

        $rel = ltrim($clean, '/');
        $base = basename($rel);
        $candidates = array_values(array_unique([
            $rel,
            'uploads/' . trim($defaultFolder, '/') . '/' . $base,
            'uploads/siswa/' . $base,
            'uploads/users/' . $base,
            'uploads/gtk/' . $base,
            'uploads/images/' . $base,
            'uploads/' . $base,
        ]));

        foreach ($candidates as $cand) {
            if ($cand !== '' && is_file(public_path($cand))) {
                return $cand;
            }
        }

        return null;
    }

    /**
     * Collect all sibling `siswa` rows belonging to the same student across school years.
     */
    public static function siblingSiswaIds(?object $siswa): array
    {
        if (!$siswa || !Schema::hasTable('siswa')) {
            return [];
        }

        $nisn = trim((string) ($siswa->nisn ?? ''));
        $nipd = trim((string) ($siswa->nipd ?? ''));
        $uid = !empty($siswa->user_id) ? (int) $siswa->user_id : null;

        $q = DB::table('siswa')->where(function ($w) use ($siswa, $nisn, $nipd, $uid) {
            $w->where('id', (int) $siswa->id);
            if ($nisn !== '') {
                $w->orWhere('nisn', $nisn);
            }
            if ($nipd !== '') {
                $w->orWhere('nipd', $nipd);
            }
            if ($uid) {
                $w->orWhere('user_id', $uid);
            }
        });

        return $q->pluck('id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /**
     * Resolve the best active-year `siswa` record for a User account.
     */
    public static function resolveActiveSiswaForUser(object $user): ?object
    {
        if (!Schema::hasTable('siswa')) {
            return null;
        }

        $activeYearId = function_exists('active_school_year') ? active_school_year()?->id : null;
        $nisn = method_exists($user, 'resolveSiswaNisn') ? $user->resolveSiswaNisn() : '';
        $hasUserIdCol = Schema::hasColumn('siswa', 'user_id');

        $rows = DB::table('siswa')
            ->where(function ($q) use ($user, $nisn, $hasUserIdCol) {
                $hasCond = false;
                if (!empty($user->id_siswa)) {
                    $q->where('id', (int) $user->id_siswa);
                    $hasCond = true;
                }
                if ($hasUserIdCol && !empty($user->id)) {
                    $hasCond ? $q->orWhere('user_id', (int) $user->id) : $q->where('user_id', (int) $user->id);
                    $hasCond = true;
                }
                if ($nisn !== '') {
                    $hasCond ? $q->orWhere('nisn', $nisn) : $q->where('nisn', $nisn);
                    $q->orWhere('nipd', $nisn);
                    $hasCond = true;
                }
                if (!empty($user->email)) {
                    $hasCond ? $q->orWhere('email', $user->email) : $q->where('email', $user->email);
                    $hasCond = true;
                }
                if (!$hasCond) {
                    $q->whereRaw('1 = 0');
                }
            })
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        // Prefer active school year + Aktif status + linked id_siswa
        return $rows->sortByDesc(function ($r) use ($activeYearId, $user) {
            $score = 0;
            if ($activeYearId && (int) ($r->school_year_id ?? 0) === (int) $activeYearId) {
                $score += 1000;
            }
            if (strcasecmp((string) ($r->status ?? ''), 'Aktif') === 0) {
                $score += 100;
            }
            if ((int) $r->id === (int) ($user->id_siswa ?? 0)) {
                $score += 50;
            }
            if (self::resolveExistingRelativePath($r->foto ?? null, 'siswa')) {
                $score += 10;
            }
            return ($score * 1000000) + (int) $r->id;
        })->first();
    }

    /**
     * Resolve effective photo for a single student row, checking sibling school-year rows and linked user account.
     */
    public static function resolveSiswaPhoto(?object $siswa, ?object $user = null): ?string
    {
        if (!$siswa && !$user) {
            return null;
        }

        $candidates = [];

        if ($siswa) {
            $direct = self::resolveExistingRelativePath($siswa->foto ?? null, 'siswa');
            if ($direct) {
                return $direct;
            }

            $siblingIds = self::siblingSiswaIds($siswa);
            if (!empty($siblingIds)) {
                $siblings = DB::table('siswa')
                    ->whereIn('id', $siblingIds)
                    ->whereNotNull('foto')
                    ->where('foto', '!=', '')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->get(['foto']);
                foreach ($siblings as $s) {
                    $p = self::resolveExistingRelativePath($s->foto ?? null, 'siswa');
                    if ($p) {
                        $candidates[] = $p;
                    }
                }
            }

            if (Schema::hasTable('users')) {
                $nisn = trim((string) ($siswa->nisn ?? ''));
                $nipd = trim((string) ($siswa->nipd ?? ''));
                $userRows = DB::table('users')
                    ->where(function ($q) use ($siswa, $siblingIds, $nisn, $nipd) {
                        $q->whereIn('id_siswa', !empty($siblingIds) ? $siblingIds : [(int) $siswa->id]);
                        if (!empty($siswa->user_id)) {
                            $q->orWhere('id', (int) $siswa->user_id);
                        }
                        if ($nisn !== '' && Schema::hasColumn('users', 'username')) {
                            $q->orWhere('username', $nisn);
                        }
                        if ($nipd !== '' && Schema::hasColumn('users', 'username')) {
                            $q->orWhere('username', $nipd);
                        }
                    })
                    ->orderByDesc('updated_at')
                    ->get(['photo']);
                foreach ($userRows as $ur) {
                    $p = self::resolveExistingRelativePath($ur->photo ?? null, 'siswa');
                    if ($p) {
                        $candidates[] = $p;
                    }
                }
            }
        }

        if ($user) {
            $p = self::resolveExistingRelativePath($user->photo ?? null, 'siswa');
            if ($p) {
                $candidates[] = $p;
            }
        }

        return $candidates[0] ?? null;
    }

    /**
     * Batch-resolve photos for a paginated list of Siswa rows without N+1 queries.
     *
     * @return array<int, ?string> keyed by siswa.id
     */
    public static function batchResolveSiswaPhotos(iterable $siswaRows): array
    {
        $rows = collect($siswaRows);
        if ($rows->isEmpty()) {
            return [];
        }

        $result = [];
        $missing = [];
        foreach ($rows as $row) {
            $id = (int) $row->id;
            $direct = self::resolveExistingRelativePath($row->foto ?? null, 'siswa');
            if ($direct) {
                $result[$id] = $direct;
            } else {
                $result[$id] = null;
                $missing[] = $row;
            }
        }

        if (empty($missing)) {
            return $result;
        }

        $nisns = collect($missing)->pluck('nisn')->filter()->map(fn ($v) => trim((string) $v))->unique()->values()->all();
        $nipds = collect($missing)->pluck('nipd')->filter()->map(fn ($v) => trim((string) $v))->unique()->values()->all();
        $rowIds = collect($missing)->pluck('id')->map(fn ($v) => (int) $v)->all();
        $userIds = collect($missing)->pluck('user_id')->filter()->map(fn ($v) => (int) $v)->unique()->all();

        // Lookup sibling siswa rows across school years with non-empty foto
        $siblingFotos = collect();
        if (!empty($nisns) || !empty($nipds)) {
            $siblingFotos = DB::table('siswa')
                ->whereNotNull('foto')
                ->where('foto', '!=', '')
                ->where(function ($q) use ($nisns, $nipds) {
                    if (!empty($nisns)) {
                        $q->whereIn('nisn', $nisns);
                    }
                    if (!empty($nipds)) {
                        !empty($nisns) ? $q->orWhereIn('nipd', $nipds) : $q->whereIn('nipd', $nipds);
                    }
                })
                ->orderByDesc('updated_at')
                ->orderByDesc('id')
                ->get(['id', 'nisn', 'nipd', 'foto']);
        }

        // Collect all siswa IDs related to those NISN/NIPD to match users.id_siswa even if pointing to old year
        $allRelatedIds = $rowIds;
        $relatedByKey = [];
        if (!empty($nisns) || !empty($nipds)) {
            $extraRows = DB::table('siswa')
                ->where(function ($q) use ($nisns, $nipds) {
                    if (!empty($nisns)) {
                        $q->whereIn('nisn', $nisns);
                    }
                    if (!empty($nipds)) {
                        !empty($nisns) ? $q->orWhereIn('nipd', $nipds) : $q->whereIn('nipd', $nipds);
                    }
                })
                ->get(['id', 'nisn', 'nipd']);
            foreach ($extraRows as $er) {
                $eid = (int) $er->id;
                $allRelatedIds[] = $eid;
                if (!empty($er->nisn)) {
                    $relatedByKey['nisn:' . trim((string) $er->nisn)][] = $eid;
                }
                if (!empty($er->nipd)) {
                    $relatedByKey['nipd:' . trim((string) $er->nipd)][] = $eid;
                }
            }
            $allRelatedIds = array_values(array_unique($allRelatedIds));
        }

        $hasUsername = Schema::hasTable('users') && Schema::hasColumn('users', 'username');
        $userSelect = array_values(array_filter(['id', 'id_siswa', $hasUsername ? 'username' : null, 'email', 'photo']));

        $userFotos = Schema::hasTable('users')
            ? DB::table('users')
                ->whereNotNull('photo')
                ->where('photo', '!=', '')
                ->where(function ($q) use ($allRelatedIds, $userIds, $nisns, $nipds, $hasUsername) {
                    $q->whereIn('id_siswa', $allRelatedIds ?: [0]);
                    if (!empty($userIds)) {
                        $q->orWhereIn('id', $userIds);
                    }
                    if ($hasUsername) {
                        if (!empty($nisns)) {
                            $q->orWhereIn('username', $nisns);
                        }
                        if (!empty($nipds)) {
                            $q->orWhereIn('username', $nipds);
                        }
                    }
                    if (!empty($nisns)) {
                        $q->orWhere(function ($eq) use ($nisns) {
                            foreach ($nisns as $n) {
                                $eq->orWhere('email', $n)->orWhere('email', 'like', $n . '@%');
                            }
                        });
                    }
                })
                ->get($userSelect)
            : collect();

        foreach ($missing as $row) {
            $id = (int) $row->id;
            $nisn = trim((string) ($row->nisn ?? ''));
            $nipd = trim((string) ($row->nipd ?? ''));
            $resolved = null;

            foreach ($siblingFotos as $sf) {
                if (($nisn !== '' && trim((string) $sf->nisn) === $nisn) || ($nipd !== '' && trim((string) $sf->nipd) === $nipd)) {
                    $p = self::resolveExistingRelativePath($sf->foto, 'siswa');
                    if ($p) {
                        $resolved = $p;
                        break;
                    }
                }
            }

            if (!$resolved) {
                $siblingIdsForRow = array_values(array_unique(array_merge(
                    [$id],
                    $nisn !== '' ? ($relatedByKey['nisn:' . $nisn] ?? []) : [],
                    $nipd !== '' ? ($relatedByKey['nipd:' . $nipd] ?? []) : []
                )));
                foreach ($userFotos as $uf) {
                    $emailPrefix = trim((string) (strstr((string) ($uf->email ?? ''), '@', true) ?: ($uf->email ?? '')));
                    $matches = (!empty($row->user_id) && (int) $uf->id === (int) $row->user_id)
                        || (!empty($uf->id_siswa) && in_array((int) $uf->id_siswa, $siblingIdsForRow, true))
                        || ($nisn !== '' && (trim((string) ($uf->username ?? '')) === $nisn || $emailPrefix === $nisn))
                        || ($nipd !== '' && (trim((string) ($uf->username ?? '')) === $nipd || $emailPrefix === $nipd));
                    if ($matches) {
                        $p = self::resolveExistingRelativePath($uf->photo, 'siswa');
                        if ($p) {
                            $resolved = $p;
                            break;
                        }
                    }
                }
            }

            $result[$id] = $resolved;
        }

        return $result;
    }

    /**
     * Propagate a student's updated/removed photo across ALL school-year `siswa` rows AND linked `users` accounts.
     */
    public static function syncSiswaPhoto(int $siswaId, ?string $photoPath, ?int $actorUserId = null): void
    {
        if (!Schema::hasTable('siswa')) {
            return;
        }

        $siswa = DB::table('siswa')->where('id', $siswaId)->first();
        if (!$siswa) {
            return;
        }

        $normalized = $photoPath ? ltrim(trim($photoPath), '/') : null;
        if ($normalized !== null && !str_contains($normalized, '/') && $normalized !== '') {
            $normalized = 'uploads/siswa/' . $normalized;
        }

        $siblingIds = self::siblingSiswaIds($siswa);
        if (empty($siblingIds)) {
            $siblingIds = [$siswaId];
        }

        $now = now();
        $siswaUpdate = ['foto' => $normalized];
        if (Schema::hasColumn('siswa', 'updated_at')) {
            $siswaUpdate['updated_at'] = $now;
        }
        DB::table('siswa')->whereIn('id', $siblingIds)->update($siswaUpdate);

        if (Schema::hasTable('users')) {
            $nisn = trim((string) ($siswa->nisn ?? ''));
            $nipd = trim((string) ($siswa->nipd ?? ''));
            $hasUsername = Schema::hasColumn('users', 'username');

            $userQuery = DB::table('users')->where(function ($q) use ($siblingIds, $siswa, $actorUserId, $nisn, $nipd, $hasUsername) {
                $q->whereIn('id_siswa', $siblingIds);
                if (!empty($siswa->user_id)) {
                    $q->orWhere('id', (int) $siswa->user_id);
                }
                if ($actorUserId) {
                    $q->orWhere('id', $actorUserId);
                }
                if ($nisn !== '') {
                    $q->orWhere(function ($sq) use ($nisn, $hasUsername) {
                        $sq->where('role', 'siswa');
                        $sq->where(function ($m) use ($nisn, $hasUsername) {
                            $m->where('email', $nisn)
                              ->orWhere('email', 'like', $nisn . '@%');
                            if ($hasUsername) {
                                $m->orWhere('username', $nisn);
                            }
                        });
                    });
                }
                if ($nipd !== '' && $hasUsername) {
                    $q->orWhere(fn ($sq) => $sq->where('role', 'siswa')->where('username', $nipd));
                }
            });

            $userIds = $userQuery->pluck('id')->all();
            if (!empty($userIds)) {
                $userUpdate = ['photo' => $normalized];
                if (Schema::hasColumn('users', 'updated_at')) {
                    $userUpdate['updated_at'] = $now;
                }
                DB::table('users')->whereIn('id', $userIds)->update($userUpdate);

                if (Auth::check() && in_array((int) Auth::id(), array_map('intval', $userIds), true)) {
                    Auth::user()->photo = $normalized;
                }
            }
        }
    }

    /**
     * Propagate a GTK member's updated/removed photo across `gtk` and linked `users` accounts.
     */
    public static function syncGtkPhoto(int $gtkId, ?string $photoPath, ?int $actorUserId = null): void
    {
        if (!Schema::hasTable('gtk')) {
            return;
        }

        $gtk = DB::table('gtk')->where('id', $gtkId)->first();
        if (!$gtk) {
            return;
        }

        $normalized = $photoPath ? ltrim(trim($photoPath), '/') : null;
        if ($normalized !== null && !str_contains($normalized, '/') && $normalized !== '') {
            $normalized = 'uploads/gtk/' . $normalized;
        }

        $gtkUpdate = ['foto' => $normalized ? basename($normalized) : null];
        if (Schema::hasColumn('gtk', 'updated_at')) {
            $gtkUpdate['updated_at'] = now();
        }
        DB::table('gtk')->where('id', $gtkId)->update($gtkUpdate);

        if (Schema::hasTable('users')) {
            $userIds = DB::table('users')
                ->where(function ($q) use ($gtkId, $gtk, $actorUserId) {
                    $q->where('id_gtk', $gtkId);
                    if (!empty($gtk->user_id)) {
                        $q->orWhere('id', (int) $gtk->user_id);
                    }
                    if ($actorUserId) {
                        $q->orWhere('id', $actorUserId);
                    }
                })
                ->pluck('id')
                ->all();

            if (!empty($userIds)) {
                $userUpdate = ['photo' => $normalized];
                if (Schema::hasColumn('users', 'updated_at')) {
                    $userUpdate['updated_at'] = now();
                }
                DB::table('users')->whereIn('id', $userIds)->update($userUpdate);

                if (Auth::check() && in_array((int) Auth::id(), array_map('intval', $userIds), true)) {
                    Auth::user()->photo = $normalized;
                }
            }
        }
    }
}
