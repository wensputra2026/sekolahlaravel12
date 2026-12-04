<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ChatService
{
    public function tablesReady(): bool
    {
        try {
            return Schema::hasTable('chat_conversations')
                && Schema::hasTable('chat_participants')
                && Schema::hasTable('chat_messages');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Automatically enroll the authenticated user into their official school groups:
     * - Admin & GTK -> "Grup GTK & Staf Sekolah", active-year class groups (Wali Kelas / Guru Mapel),
     *   and "Grup Guru Wali" if assigned as Guru Wali for active-year students.
     * - Siswa -> active-year "Grup Kelas ..." (with Wali Kelas) & "Grup Guru Wali ..." (with Guru Wali).
     */
    public function ensureDefaultGroupsForUser(User $user): void
    {
        if (!$this->tablesReady()) {
            return;
        }

        $now = now();
        $activeYearId = official_school_year()?->id ?? active_school_year()?->id;
        $yearSuffix = $activeYearId ? '_y' . $activeYearId : '';
        $hasSiswaSy = Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'school_year_id');
        $hasGuruWaliCol = Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'guru_wali_id');

        // 1. Grup GTK & Staf Sekolah (Admin + GTK)
        if ($user->isAdmin() || $user->isGtk()) {
            $convId = $this->firstOrCreateGroup('gtk_all', 'group_gtk', 'Grup GTK & Staf Sekolah', null, (int) $user->id);
            $this->ensureParticipant($convId, (int) $user->id, $now);
        }

        // 2. Grup Kelas (Wali Kelas <-> Siswa) & Grup Bimbingan Guru Wali (Guru Wali <-> Siswa Bimbingan)
        if ($user->isSiswa() && !empty($user->id_siswa) && Schema::hasTable('siswa') && Schema::hasTable('kelas')) {
            $siswa = $this->resolveActiveSiswaForUser($user, $activeYearId);

            if ($siswa && !empty($siswa->id_kelas) && !empty($siswa->kelas_nama)) {
                $convId = $this->firstOrCreateGroup(
                    'kelas_' . $siswa->id_kelas,
                    'group_kelas',
                    'Grup Kelas ' . $siswa->kelas_nama,
                    (int) $siswa->id_kelas,
                    (int) $user->id
                );
                $this->ensureParticipant($convId, (int) $user->id, $now);
                // Enroll Wali Kelas into the class group automatically
                if (!empty($siswa->wali_kelas_id)) {
                    $wkUserId = DB::table('users')
                        ->where('id_gtk', $siswa->wali_kelas_id)
                        ->where('status', 'active')
                        ->value('id');
                    if ($wkUserId) {
                        $this->ensureParticipant($convId, (int) $wkUserId, $now, false);
                    }
                }
            }

            // Enroll Siswa & their Guru Wali into Grup Bimbingan Guru Wali
            if ($hasGuruWaliCol && $siswa && !empty($siswa->guru_wali_id) && Schema::hasTable('gtk')) {
                $gwId = (int) $siswa->guru_wali_id;
                $gwNama = (string) (DB::table('gtk')->where('id', $gwId)->value('nama') ?: 'Guru Wali');
                $gwConvId = $this->firstOrCreateGroup(
                    'guru_wali_' . $gwId . $yearSuffix,
                    'group_guru_wali',
                    'Grup Guru Wali — ' . $gwNama,
                    null,
                    (int) $user->id
                );
                $this->ensureParticipant($gwConvId, (int) $user->id, $now);
                $gwUserId = DB::table('users')
                    ->where('id_gtk', $gwId)
                    ->where('status', 'active')
                    ->value('id');
                if ($gwUserId) {
                    $this->ensureParticipant($gwConvId, (int) $gwUserId, $now, false);
                }
            }
        } elseif ($user->isGtk() && !empty($user->id_gtk) && Schema::hasTable('kelas')) {
            $waliKelasIds = DB::table('kelas')
                ->where('wali_kelas_id', $user->id_gtk)
                ->when($activeYearId && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->all();

            $kelasIds = $waliKelasIds;

            if (Schema::hasTable('guru_mapel')) {
                $taughtIds = DB::table('guru_mapel')
                    ->where('gtk_id', $user->id_gtk)
                    ->when($activeYearId && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
                    ->pluck('kelas_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();
                $kelasIds = array_values(array_unique(array_merge($kelasIds, $taughtIds)));
            }

            if (!empty($kelasIds)) {
                $classes = DB::table('kelas')->whereIn('id', $kelasIds)->orderBy('nama')->get(['id', 'nama']);
                foreach ($classes as $kl) {
                    $convId = $this->firstOrCreateGroup(
                        'kelas_' . $kl->id,
                        'group_kelas',
                        'Grup Kelas ' . $kl->nama,
                        (int) $kl->id,
                        (int) $user->id
                    );
                    $this->ensureParticipant($convId, (int) $user->id, $now);
                    // Sync all active students in homeroom class so Wali Kelas can message them right away
                    if (in_array((int) $kl->id, $waliKelasIds, true)) {
                        $this->syncClassStudentParticipants($convId, (int) $kl->id, $activeYearId, $now);
                    }
                }
            }

            // Grup Bimbingan Guru Wali (for GTK assigned as Guru Wali on active-year siswa)
            if ($hasGuruWaliCol && Schema::hasTable('gtk')) {
                $menteeQuery = DB::table('siswa')
                    ->where('guru_wali_id', $user->id_gtk)
                    ->where('status', 'Aktif')
                    ->when($activeYearId && $hasSiswaSy, fn ($q) => $q->where('school_year_id', $activeYearId));

                if ($menteeQuery->exists()) {
                    $gwNama = (string) (DB::table('gtk')->where('id', $user->id_gtk)->value('nama') ?: $user->name);
                    $gwConvId = $this->firstOrCreateGroup(
                        'guru_wali_' . (int) $user->id_gtk . $yearSuffix,
                        'group_guru_wali',
                        'Grup Guru Wali — ' . $gwNama,
                        null,
                        (int) $user->id
                    );
                    $this->ensureParticipant($gwConvId, (int) $user->id, $now);
                    $this->syncGuruWaliStudentParticipants($gwConvId, (int) $user->id_gtk, $activeYearId, $now);
                }
            }
        }
    }

    /**
     * Resolve a student user's active-year siswa record (handles promoted students whose
     * users.id_siswa still points to a prior school_year_id by bridging via NISN / NIPD).
     */
    private function resolveActiveSiswaForUser(User $user, ?int $activeYearId): ?object
    {
        if (empty($user->id_siswa) || !Schema::hasTable('siswa')) {
            return null;
        }
        $hasSy = Schema::hasColumn('siswa', 'school_year_id');
        $hasGw = Schema::hasColumn('siswa', 'guru_wali_id');

        $baseCols = ['siswa.id', 'siswa.nisn', 'siswa.nipd', 'siswa.id_kelas', 'kelas.nama as kelas_nama', 'kelas.wali_kelas_id'];
        if ($hasSy) {
            $baseCols[] = 'siswa.school_year_id';
        }
        if ($hasGw) {
            $baseCols[] = 'siswa.guru_wali_id';
        }

        $linked = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->where('siswa.id', $user->id_siswa)
            ->select($baseCols)
            ->first();

        if (!$linked) {
            return null;
        }

        if ($activeYearId && $hasSy && (int) ($linked->school_year_id ?? 0) !== (int) $activeYearId) {
            $nisn = trim((string) ($linked->nisn ?? ''));
            $nipd = trim((string) ($linked->nipd ?? ''));
            if ($nisn !== '' || $nipd !== '') {
                $activeRow = DB::table('siswa')
                    ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                    ->where('siswa.school_year_id', $activeYearId)
                    ->where('siswa.status', 'Aktif')
                    ->where(function ($q) use ($nisn, $nipd) {
                        if ($nisn !== '') {
                            $q->where('siswa.nisn', $nisn);
                        }
                        if ($nipd !== '') {
                            if ($nisn !== '') {
                                $q->orWhere('siswa.nipd', $nipd);
                            } else {
                                $q->where('siswa.nipd', $nipd);
                            }
                        }
                    })
                    ->orderByDesc('siswa.id')
                    ->select($baseCols)
                    ->first();
                if ($activeRow) {
                    return $activeRow;
                }
            }
        }

        return $linked;
    }

    /**
     * Resolve active user IDs corresponding to a set of active-year siswa rows
     * (matches both direct users.id_siswa and promoted students via NISN).
     */
    private function resolveUserIdsForActiveSiswa(array $activeSiswaIds, array $activeNisns): array
    {
        $activeSiswaIds = array_values(array_unique(array_filter(array_map('intval', $activeSiswaIds))));
        $activeNisns = array_values(array_unique(array_filter(array_map(fn ($v) => trim((string) $v), $activeNisns))));

        if (empty($activeSiswaIds) && empty($activeNisns)) {
            return [];
        }

        $userIds = [];
        if (!empty($activeSiswaIds)) {
            $direct = DB::table('users')
                ->where('status', 'active')
                ->whereRaw("LOWER(role) = 'siswa'")
                ->whereIn('id_siswa', $activeSiswaIds)
                ->pluck('id')
                ->map(fn ($v) => (int) $v)
                ->all();
            $userIds = array_merge($userIds, $direct);
        }

        if (!empty($activeNisns) && Schema::hasTable('siswa')) {
            $bridged = DB::table('users as u')
                ->join('siswa as s_link', 's_link.id', '=', 'u.id_siswa')
                ->where('u.status', 'active')
                ->whereRaw("LOWER(u.role) = 'siswa'")
                ->whereIn('s_link.nisn', $activeNisns)
                ->pluck('u.id')
                ->map(fn ($v) => (int) $v)
                ->all();
            $userIds = array_merge($userIds, $bridged);
        }

        return array_values(array_unique($userIds));
    }

    private function activeSiswaUserIdsByClass(array $kelasIds, ?int $activeYearId): array
    {
        if (empty($kelasIds) || !Schema::hasTable('siswa')) {
            return [];
        }
        $hasSiswaSy = Schema::hasColumn('siswa', 'school_year_id');
        $rows = DB::table('siswa')
            ->where('status', 'Aktif')
            ->whereIn('id_kelas', $kelasIds)
            ->when($activeYearId && $hasSiswaSy, fn ($q) => $q->where('school_year_id', $activeYearId))
            ->get(['id', 'nisn']);

        return $this->resolveUserIdsForActiveSiswa(
            $rows->pluck('id')->all(),
            $rows->pluck('nisn')->all()
        );
    }

    private function activeSiswaUserIdsByGuruWali(int $gtkId, ?int $activeYearId): array
    {
        if ($gtkId <= 0 || !Schema::hasTable('siswa') || !Schema::hasColumn('siswa', 'guru_wali_id')) {
            return [];
        }
        $hasSiswaSy = Schema::hasColumn('siswa', 'school_year_id');
        $rows = DB::table('siswa')
            ->where('status', 'Aktif')
            ->where('guru_wali_id', $gtkId)
            ->when($activeYearId && $hasSiswaSy, fn ($q) => $q->where('school_year_id', $activeYearId))
            ->get(['id', 'nisn']);

        return $this->resolveUserIdsForActiveSiswa(
            $rows->pluck('id')->all(),
            $rows->pluck('nisn')->all()
        );
    }

    private function syncClassStudentParticipants(int $conversationId, int $kelasId, ?int $activeYearId, $now): void
    {
        foreach ($this->activeSiswaUserIdsByClass([$kelasId], $activeYearId) as $uid) {
            $this->ensureParticipant($conversationId, $uid, $now, false);
        }
    }

    private function syncGuruWaliStudentParticipants(int $conversationId, int $gtkId, ?int $activeYearId, $now): void
    {
        foreach ($this->activeSiswaUserIdsByGuruWali($gtkId, $activeYearId) as $uid) {
            $this->ensureParticipant($conversationId, $uid, $now, false);
        }
    }

    /**
     * Metadata for quick contact filter tabs (Wali Kelas homeroom students & Guru Wali mentees).
     */
    public function contactScopeMeta(User $me): array
    {
        $activeYearId = official_school_year()?->id ?? active_school_year()?->id;
        $hasGuruWaliCol = Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'guru_wali_id');

        $meta = [
            'is_wali_kelas' => false,
            'wali_kelas_names' => [],
            'wali_kelas_count' => 0,
            'is_guru_wali' => false,
            'guru_wali_count' => 0,
        ];

        if (!$me->isGtk() || empty($me->id_gtk)) {
            return $meta;
        }

        if (Schema::hasTable('kelas')) {
            $wkClasses = DB::table('kelas')
                ->where('wali_kelas_id', $me->id_gtk)
                ->when($activeYearId && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
                ->get(['id', 'nama']);

            if ($wkClasses->isNotEmpty()) {
                $meta['is_wali_kelas'] = true;
                $meta['wali_kelas_names'] = $wkClasses->pluck('nama')->all();
                $meta['wali_kelas_count'] = count($this->activeSiswaUserIdsByClass($wkClasses->pluck('id')->all(), $activeYearId));
            }
        }

        if ($hasGuruWaliCol) {
            $gwUserIds = $this->activeSiswaUserIdsByGuruWali((int) $me->id_gtk, $activeYearId);
            if (!empty($gwUserIds)) {
                $meta['is_guru_wali'] = true;
                $meta['guru_wali_count'] = count($gwUserIds);
            }
        }

        return $meta;
    }

    private function firstOrCreateGroup(string $groupKey, string $type, string $title, ?int $kelasId, int $creatorId): int
    {
        $existing = DB::table('chat_conversations')->where('group_key', $groupKey)->value('id');
        if ($existing) {
            return (int) $existing;
        }

        try {
            return (int) DB::table('chat_conversations')->insertGetId([
                'type' => $type,
                'title' => $title,
                'group_key' => $groupKey,
                'kelas_id' => $kelasId,
                'created_by' => $creatorId,
                'last_message_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable) {
            return (int) DB::table('chat_conversations')->where('group_key', $groupKey)->value('id');
        }
    }

    private function ensureParticipant(int $conversationId, int $userId, $now, bool $markAsRead = true): void
    {
        if ($conversationId <= 0) {
            return;
        }
        DB::table('chat_participants')->insertOrIgnore([
            'conversation_id' => $conversationId,
            'user_id' => $userId,
            'last_read_at' => $markAsRead ? $now : null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Record foreground user activity in cache and database so online indicators work reliably across all drivers and APK WebViews.
     */
    public function touchPresence(?User $user, bool $force = false): void
    {
        if (!$user || !$user->id) {
            return;
        }

        $nowUnix = time();
        try {
            $key = 'chat:presence:' . (int) $user->id;
            $cachedAt = (int) Cache::get($key, 0);
            if ($force || ($nowUnix - $cachedAt) >= 20) {
                Cache::put($key, $nowUnix, now()->addMinutes(5));
            }
        } catch (\Throwable) {
        }

        try {
            if (Schema::hasColumn('users', 'last_seen_at')) {
                $lastDbAt = $user->last_seen_at ? Carbon::parse($user->last_seen_at)->timestamp : 0;
                if ($force || ($nowUnix - $lastDbAt) >= 20) {
                    $now = now();
                    DB::table('users')->where('id', $user->id)->update(['last_seen_at' => $now]);
                    $user->last_seen_at = $now;
                }
            }
        } catch (\Throwable) {
        }
    }

    /**
     * Check whether a user was active in the foreground or sent a message within the last 5 minutes.
     */
    public function isUserOnline(int $userId, array $onlineSet = []): bool
    {
        if (isset($onlineSet[$userId])) {
            return true;
        }

        try {
            if ((int) Cache::get('chat:presence:' . $userId, 0) >= (time() - 300)) {
                return true;
            }
        } catch (\Throwable) {
        }

        return false;
    }

    /**
     * Resolve set of currently online user IDs from users.last_seen_at, active DB sessions, and recent chat activity (last 5 minutes).
     */
    public function onlineUserIds(): array
    {
        $ids = [];
        $cutoff = now()->subMinutes(5);
        try {
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'last_seen_at')) {
                $seenIds = DB::table('users')
                    ->whereNotNull('last_seen_at')
                    ->where('last_seen_at', '>=', $cutoff)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $ids = array_merge($ids, $seenIds);
            }
            if (Schema::hasTable('sessions')) {
                $sessIds = DB::table('sessions')
                    ->whereNotNull('user_id')
                    ->where('last_activity', '>=', time() - 300)
                    ->distinct()
                    ->pluck('user_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $ids = array_merge($ids, $sessIds);
            }
            if (Schema::hasTable('chat_messages')) {
                $recentSenders = DB::table('chat_messages')
                    ->where('created_at', '>=', $cutoff)
                    ->distinct()
                    ->pluck('sender_id')
                    ->map(fn ($id) => (int) $id)
                    ->all();
                $ids = array_merge($ids, $recentSenders);
            }
        } catch (\Throwable) {
        }

        return array_values(array_unique($ids));
    }

    /**
     * Detect whether a candidate user row represents the same person as the logged-in user
     * (prevents self-chatting even if the same person holds linked/duplicate accounts).
     */
    private function isSamePerson(User $me, object $other): bool
    {
        if ((int) ($other->id ?? 0) === (int) $me->id) {
            return true;
        }
        if (! empty($me->id_gtk) && ! empty($other->id_gtk) && (int) $me->id_gtk === (int) $other->id_gtk) {
            return true;
        }
        if (! empty($me->id_siswa) && ! empty($other->id_siswa)) {
            if ((int) $me->id_siswa === (int) $other->id_siswa) {
                return true;
            }
            if (Schema::hasTable('siswa')) {
                $myNisn = trim((string) (DB::table('siswa')->where('id', $me->id_siswa)->value('nisn') ?? ''));
                $otherNisn = trim((string) (DB::table('siswa')->where('id', $other->id_siswa)->value('nisn') ?? ''));
                if ($myNisn !== '' && $otherNisn !== '' && $myNisn === $otherNisn) {
                    return true;
                }
            }
        }
        $myEmail = strtolower(trim((string) ($me->email ?? '')));
        $otherEmail = strtolower(trim((string) ($other->email ?? '')));
        if ($myEmail !== '' && $otherEmail !== '' && $myEmail === $otherEmail) {
            return true;
        }

        return false;
    }

    /**
     * List currently online accounts that the viewer is allowed to chat with directly (never includes self).
     */
    public function onlineContactsFor(User $me, int $limit = 30): array
    {
        $this->touchPresence($me);

        $onlineIds = array_values(array_filter(
            $this->onlineUserIds(),
            static fn ($id) => (int) $id > 0 && (int) $id !== (int) $me->id
        ));

        if (empty($onlineIds)) {
            return [];
        }

        if ($me->isSiswa()) {
            $allowed = $this->allowedContactsFor($me, '', 250, 'all');
            $onlineLookup = array_fill_keys($onlineIds, true);
            $onlineAllowed = array_values(array_filter(
                $allowed,
                static fn ($c) => (int) ($c['id'] ?? 0) !== (int) $me->id
                    && (!empty($c['is_online']) || isset($onlineLookup[(int) ($c['id'] ?? 0)]))
            ));
            return array_slice($onlineAllowed, 0, $limit);
        }

        $query = DB::table('users')
            ->whereIn('id', $onlineIds)
            ->where('id', '!=', $me->id)
            ->where('status', 'active')
            ->orderByRaw("CASE WHEN LOWER(role) IN ('admin','superadmin','operator') THEN 1 WHEN LOWER(role) != 'siswa' THEN 2 ELSE 3 END");

        if (Schema::hasColumn('users', 'last_seen_at')) {
            $query->orderByDesc('last_seen_at');
        }

        $users = $query
            ->orderBy('name')
            ->limit($limit + 5)
            ->get(['id', 'name', 'email', 'role', 'photo', 'id_gtk', 'id_siswa'])
            ->reject(fn ($u) => $this->isSamePerson($me, $u))
            ->take($limit)
            ->values();

        if ($users->isEmpty()) {
            return [];
        }

        $onlineSet = array_fill_keys($onlineIds, true);
        return $this->hydrateUserSummaries($users, $onlineSet);
    }

    /**
     * Build role-safe contact list that the current user is allowed to chat with directly.
     * Supports scope filters: 'all' | 'wali_kelas' | 'guru_wali' | 'gtk'
     */
    public function allowedContactsFor(User $me, string $search = '', int $limit = 50, string $scope = 'all'): array
    {
        $search = trim($search);
        $scope = strtolower(trim($scope));
        $activeYearId = official_school_year()?->id ?? active_school_year()?->id;
        $hasSiswaSy = Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'school_year_id');
        $hasGuruWaliCol = Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'guru_wali_id');
        $onlineSet = array_flip($this->onlineUserIds());

        $query = DB::table('users')
            ->where('users.status', 'active')
            ->where('users.id', '!=', $me->id);

        $studentWaliKelasGtkId = null;
        $studentGuruWaliGtkId = null;

        if ($me->isSiswa()) {
            // Siswa can chat with: Admin/Operator, Wali Kelas, Guru Wali, Guru Mapel di kelasnya (TA aktif), dan Guru BK
            $allowedGtkIds = [];
            $kelasId = null;
            $sRow = $this->resolveActiveSiswaForUser($me, $activeYearId);
            if ($sRow) {
                $kelasId = $sRow->id_kelas ?? null;
                if ($hasGuruWaliCol && !empty($sRow->guru_wali_id)) {
                    $studentGuruWaliGtkId = (int) $sRow->guru_wali_id;
                    $allowedGtkIds[] = $studentGuruWaliGtkId;
                }
                if (!empty($sRow->wali_kelas_id)) {
                    $studentWaliKelasGtkId = (int) $sRow->wali_kelas_id;
                    $allowedGtkIds[] = $studentWaliKelasGtkId;
                }
            }
            if ($kelasId && Schema::hasTable('guru_mapel')) {
                $gmGtk = DB::table('guru_mapel')
                    ->where('kelas_id', $kelasId)
                    ->when($activeYearId && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
                    ->pluck('gtk_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();
                $allowedGtkIds = array_merge($allowedGtkIds, $gmGtk);
            }
            // Add Guru BK
            if (Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan')) {
                $bkIds = DB::table('gtk_tugas as gt')
                    ->join('tugas_tambahan as tt', 'tt.id', '=', 'gt.tugas_tambahan_id')
                    ->whereRaw("LOWER(tt.nama_tugas) LIKE '%bk%' OR LOWER(tt.nama_tugas) LIKE '%bimbingan%' OR LOWER(tt.nama_tugas) LIKE '%konseling%'")
                    ->pluck('gt.gtk_id')
                    ->map(fn ($v) => (int) $v)
                    ->all();
                $allowedGtkIds = array_merge($allowedGtkIds, $bkIds);
            }
            $allowedGtkIds = array_values(array_unique(array_filter($allowedGtkIds)));

            $query->where(function ($q) use ($allowedGtkIds) {
                $q->whereRaw("LOWER(users.role) IN ('admin','superadmin','operator')");
                if (!empty($allowedGtkIds)) {
                    $q->orWhereIn('users.id_gtk', $allowedGtkIds);
                }
            });
        } else {
            // Admin & GTK: support targeted scopes for Wali Kelas homeroom students, Guru Wali mentees, or GTK/Admin
            if ($scope === 'wali_kelas' && $me->isGtk() && !empty($me->id_gtk) && Schema::hasTable('kelas')) {
                $wkKelasIds = DB::table('kelas')
                    ->where('wali_kelas_id', $me->id_gtk)
                    ->when($activeYearId && Schema::hasColumn('kelas', 'tahun_ajaran_id'), fn ($q) => $q->where('tahun_ajaran_id', $activeYearId))
                    ->pluck('id')
                    ->all();
                $targetUserIds = $this->activeSiswaUserIdsByClass($wkKelasIds, $activeYearId);
                if (empty($targetUserIds)) {
                    return [];
                }
                $query->whereIn('users.id', $targetUserIds);
            } elseif ($scope === 'guru_wali' && $me->isGtk() && !empty($me->id_gtk) && $hasGuruWaliCol) {
                $targetUserIds = $this->activeSiswaUserIdsByGuruWali((int) $me->id_gtk, $activeYearId);
                if (empty($targetUserIds)) {
                    return [];
                }
                $query->whereIn('users.id', $targetUserIds);
            } elseif ($scope === 'gtk') {
                $query->whereRaw("LOWER(users.role) != 'siswa'");
            } else {
                // 'all': all active Admin/GTK + active-year Siswa (bridged via NISN)
                $activeSiswaUserIds = [];
                if (Schema::hasTable('siswa')) {
                    $rows = DB::table('siswa')
                        ->where('status', 'Aktif')
                        ->when($activeYearId && $hasSiswaSy, fn ($sq) => $sq->where('school_year_id', $activeYearId))
                        ->get(['id', 'nisn']);
                    $activeSiswaUserIds = $this->resolveUserIdsForActiveSiswa(
                        $rows->pluck('id')->all(),
                        $rows->pluck('nisn')->all()
                    );
                }
                $query->where(function ($q) use ($activeSiswaUserIds) {
                    $q->whereRaw("LOWER(users.role) != 'siswa'");
                    if (!empty($activeSiswaUserIds)) {
                        $q->orWhereIn('users.id', $activeSiswaUserIds);
                    }
                });
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                  ->orWhere('users.email', 'like', "%{$search}%")
                  ->orWhere('users.role', 'like', "%{$search}%");
            });
        }

        $users = $query
            ->orderByRaw("CASE WHEN LOWER(users.role) IN ('admin','superadmin','operator') THEN 1 WHEN LOWER(users.role) != 'siswa' THEN 2 ELSE 3 END")
            ->orderBy('users.name')
            ->limit($limit + 5)
            ->get(['users.id', 'users.name', 'users.email', 'users.role', 'users.photo', 'users.id_gtk', 'users.id_siswa'])
            ->reject(fn ($u) => $this->isSamePerson($me, $u))
            ->take($limit)
            ->values();

        $summaries = $this->hydrateUserSummaries($users, $onlineSet);

        // Annotate Wali Kelas / Guru Wali badges for Siswa so they recognize them immediately
        if ($me->isSiswa() && ($studentWaliKelasGtkId || $studentGuruWaliGtkId)) {
            $gtkByUser = $users->pluck('id_gtk', 'id')->all();
            foreach ($summaries as &$item) {
                $gtkId = (int) ($gtkByUser[$item['id']] ?? 0);
                if ($gtkId > 0 && $gtkId === $studentWaliKelasGtkId && $gtkId === $studentGuruWaliGtkId) {
                    $item['subtitle'] = 'Wali Kelas & Guru Wali Anda';
                } elseif ($gtkId > 0 && $gtkId === $studentWaliKelasGtkId) {
                    $item['subtitle'] = 'Wali Kelas Anda';
                } elseif ($gtkId > 0 && $gtkId === $studentGuruWaliGtkId) {
                    $item['subtitle'] = 'Guru Wali Bimbingan Anda';
                }
            }
            unset($item);
        }

        // Sort online contacts first so users immediately see who is active right now
        usort($summaries, static function (array $a, array $b): int {
            $oa = !empty($a['is_online']) ? 1 : 0;
            $ob = !empty($b['is_online']) ? 1 : 0;
            if ($oa !== $ob) {
                return $ob <=> $oa;
            }
            return strcasecmp((string) ($a['name'] ?? ''), (string) ($b['name'] ?? ''));
        });

        return $summaries;
    }

    public function canDirectChatWith(User $me, int $targetUserId): bool
    {
        if ($targetUserId <= 0 || $targetUserId === (int) $me->id) {
            return false;
        }
        $target = User::where('id', $targetUserId)->where('status', 'active')->first();
        if (!$target || $this->isSamePerson($me, $target)) {
            return false;
        }
        if ($me->isAdmin() || $me->isGtk()) {
            return true;
        }
        // Siswa: check against allowed contact IDs
        $allowed = collect($this->allowedContactsFor($me, '', 200))->pluck('id')->all();
        return in_array((int) $targetUserId, $allowed, true);
    }

    public function getOrCreateDirectConversation(User $me, int $targetUserId): ?int
    {
        if (!$this->tablesReady() || !$this->canDirectChatWith($me, $targetUserId)) {
            return null;
        }

        $existingId = DB::table('chat_conversations as c')
            ->join('chat_participants as p1', 'p1.conversation_id', '=', 'c.id')
            ->join('chat_participants as p2', 'p2.conversation_id', '=', 'c.id')
            ->where('c.type', 'direct')
            ->where('p1.user_id', $me->id)
            ->where('p2.user_id', $targetUserId)
            ->value('c.id');

        if ($existingId) {
            return (int) $existingId;
        }

        $now = now();
        $convId = (int) DB::table('chat_conversations')->insertGetId([
            'type' => 'direct',
            'title' => null,
            'group_key' => null,
            'kelas_id' => null,
            'created_by' => $me->id,
            'last_message_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $this->ensureParticipant($convId, (int) $me->id, $now, true);
        $this->ensureParticipant($convId, $targetUserId, $now, false);

        return $convId;
    }

    public function canAccessConversation(User $me, int $conversationId): bool
    {
        if (!$this->tablesReady()) {
            return false;
        }
        if (DB::table('chat_participants')->where('conversation_id', $conversationId)->where('user_id', $me->id)->exists()) {
            return true;
        }
        // Admins may view/join school groups seamlessly
        if ($me->isAdmin()) {
            $conv = DB::table('chat_conversations')->where('id', $conversationId)->first();
            if ($conv && $conv->type !== 'direct') {
                $this->ensureParticipant($conversationId, (int) $me->id, now());
                return true;
            }
        }
        return false;
    }

    /**
     * List all conversations for current user with last message, unread count, avatar, and online status.
     */
    public function listConversationsFor(User $me): array
    {
        if (!$this->tablesReady()) {
            return [];
        }

        $this->ensureDefaultGroupsForUser($me);

        $rows = DB::table('chat_participants as cp')
            ->join('chat_conversations as c', 'c.id', '=', 'cp.conversation_id')
            ->where('cp.user_id', $me->id)
            ->select('c.*', 'cp.last_read_at')
            ->orderByRaw('COALESCE(c.last_message_at, c.created_at) DESC')
            ->limit(60)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $convIds = $rows->pluck('id')->map(fn ($v) => (int) $v)->all();
        $onlineSet = array_flip($this->onlineUserIds());

        // Fetch peer users for direct conversations
        $directConvIds = $rows->where('type', 'direct')->pluck('id')->all();
        $peerByConv = [];
        if (!empty($directConvIds)) {
            $peerLinks = DB::table('chat_participants')
                ->whereIn('conversation_id', $directConvIds)
                ->where('user_id', '!=', $me->id)
                ->get(['conversation_id', 'user_id']);
            $peerUserIds = $peerLinks->pluck('user_id')->unique()->all();
            $peerUsers = !empty($peerUserIds)
                ? DB::table('users')->whereIn('id', $peerUserIds)->get(['id', 'name', 'role', 'photo', 'id_gtk', 'id_siswa'])
                : collect();
            $hydratedPeers = collect($this->hydrateUserSummaries($peerUsers, $onlineSet))->keyBy('id');
            foreach ($peerLinks as $pl) {
                if ($hydratedPeers->has((int) $pl->user_id)) {
                    $peerByConv[(int) $pl->conversation_id] = $hydratedPeers->get((int) $pl->user_id);
                }
            }
        }

        // Latest message per conversation
        $lastMsgIds = DB::table('chat_messages')
            ->whereIn('conversation_id', $convIds)
            ->select('conversation_id', DB::raw('MAX(id) as max_id'))
            ->groupBy('conversation_id')
            ->pluck('max_id', 'conversation_id')
            ->all();
        $lastMsgs = !empty($lastMsgIds)
            ? DB::table('chat_messages as m')
                ->leftJoin('users as u', 'u.id', '=', 'm.sender_id')
                ->whereIn('m.id', array_values($lastMsgIds))
                ->select('m.*', 'u.name as sender_name')
                ->get()
                ->keyBy('conversation_id')
            : collect();

        // Member counts for group conversations
        $memberCounts = DB::table('chat_participants')
            ->whereIn('conversation_id', $convIds)
            ->select('conversation_id', DB::raw('COUNT(*) as total'))
            ->groupBy('conversation_id')
            ->pluck('total', 'conversation_id')
            ->all();

        $result = [];
        foreach ($rows as $c) {
            $cid = (int) $c->id;
            $lastMsg = $lastMsgs->get($cid);

            $unreadQuery = DB::table('chat_messages')
                ->where('conversation_id', $cid)
                ->where('sender_id', '!=', $me->id);
            if (!empty($c->last_read_at)) {
                $unreadQuery->where('created_at', '>', $c->last_read_at);
            }
            $unread = $unreadQuery->count();

            $isGroup = $c->type !== 'direct';
            $peer = $peerByConv[$cid] ?? null;
            if (! $isGroup && (! $peer || (int) ($peer['id'] ?? 0) === (int) $me->id)) {
                continue;
            }

            $name = $isGroup
                ? ($c->title ?: 'Grup Sekolah')
                : ($peer['name'] ?? 'Pengguna');
            $subtitle = $isGroup
                ? match ($c->type) {
                    'group_gtk' => 'Grup Resmi GTK & Staf • ' . ($memberCounts[$cid] ?? 1) . ' anggota',
                    'group_guru_wali' => 'Grup Bimbingan Guru Wali • ' . ($memberCounts[$cid] ?? 1) . ' anggota',
                    default => 'Grup Wali Kelas & Siswa • ' . ($memberCounts[$cid] ?? 1) . ' anggota',
                }
                : ($peer['subtitle'] ?? 'Pengguna Portal');
            $avatar = $isGroup
                ? (function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png'))
                : ($peer['avatar'] ?? person_avatar(null, null, 'gtk'));

            $preview = 'Belum ada pesan';
            $timeLabel = '';
            if ($lastMsg) {
                $txt = trim((string) ($lastMsg->body ?? ''));
                if ($txt === '' && !empty($lastMsg->attachment_name)) {
                    $txt = '📎 ' . $lastMsg->attachment_name;
                }
                $prefix = ((int) $lastMsg->sender_id === (int) $me->id)
                    ? 'Anda: '
                    : ($isGroup && !empty($lastMsg->sender_name) ? Str::before($lastMsg->sender_name, ' ') . ': ' : '');
                $preview = Str::limit($prefix . $txt, 48);
                $timeLabel = $this->shortTimeLabel($lastMsg->created_at);
            }

            $result[] = [
                'id' => $cid,
                'type' => (string) $c->type,
                'is_group' => $isGroup,
                'name' => $name,
                'subtitle' => $subtitle,
                'avatar' => $avatar,
                'is_online' => $isGroup ? true : (bool) ($peer['is_online'] ?? false),
                'last_message' => $preview,
                'last_time' => $timeLabel,
                'unread_count' => $unread,
                'member_count' => (int) ($memberCounts[$cid] ?? 2),
            ];
        }

        return $result;
    }

    public function fetchMessages(User $me, int $conversationId, int $afterId = 0): array
    {
        if (!$this->canAccessConversation($me, $conversationId)) {
            return [];
        }

        // Mark as read for current user
        DB::table('chat_participants')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $me->id)
            ->update(['last_read_at' => now(), 'updated_at' => now()]);

        $msgs = DB::table('chat_messages as m')
            ->leftJoin('users as u', 'u.id', '=', 'm.sender_id')
            ->where('m.conversation_id', $conversationId)
            ->when($afterId > 0, fn ($q) => $q->where('m.id', '>', $afterId))
            ->select('m.*', 'u.name as sender_name', 'u.role as sender_role', 'u.photo as sender_photo', 'u.id_gtk as sender_id_gtk', 'u.id_siswa as sender_id_siswa')
            ->orderBy('m.id', 'asc')
            ->limit(150)
            ->get();

        if ($msgs->isEmpty()) {
            return [];
        }

        $avatarMap = $this->resolveAvatarMap($msgs->map(fn ($m) => (object) [
            'id' => $m->sender_id,
            'photo' => $m->sender_photo,
            'id_gtk' => $m->sender_id_gtk,
            'id_siswa' => $m->sender_id_siswa,
        ]));

        // Batch-load replied-to messages (zero N+1)
        $replyMap = [];
        $replyIds = $msgs->pluck('reply_to_id')->filter()->map(fn ($v) => (int) $v)->unique()->values()->all();
        if (! empty($replyIds)) {
            $repliedRows = DB::table('chat_messages as rm')
                ->leftJoin('users as ru', 'ru.id', '=', 'rm.sender_id')
                ->where('rm.conversation_id', $conversationId)
                ->whereIn('rm.id', $replyIds)
                ->select('rm.id', 'rm.sender_id', 'rm.body', 'rm.attachment_name', 'rm.attachment_mime', 'ru.name as sender_name')
                ->get();
            foreach ($repliedRows as $rm) {
                $rMime = (string) ($rm->attachment_mime ?? '');
                $replyMap[(int) $rm->id] = [
                    'id' => (int) $rm->id,
                    'sender_id' => (int) $rm->sender_id,
                    'sender_name' => ((int) $rm->sender_id === (int) $me->id) ? 'Anda' : (string) ($rm->sender_name ?: 'Pengguna'),
                    'body' => Str::limit(trim((string) ($rm->body ?? '')), 120),
                    'attachment_name' => $rm->attachment_name,
                    'is_image' => str_starts_with($rMime, 'image/'),
                ];
            }
        }

        return $msgs->map(function ($m) use ($me, $avatarMap, $replyMap) {
            $mime = (string) ($m->attachment_mime ?? '');
            $isImage = str_starts_with($mime, 'image/');
            $attUrl = !empty($m->attachment_path) ? asset($m->attachment_path) : null;
            $replyId = !empty($m->reply_to_id) ? (int) $m->reply_to_id : null;

            return [
                'id' => (int) $m->id,
                'sender_id' => (int) $m->sender_id,
                'sender_name' => (string) ($m->sender_name ?: 'Pengguna'),
                'sender_avatar' => $avatarMap[(int) $m->sender_id] ?? person_avatar(null, null, 'gtk'),
                'is_mine' => (int) $m->sender_id === (int) $me->id,
                'body' => (string) ($m->body ?? ''),
                'attachment_url' => $attUrl,
                'attachment_name' => $m->attachment_name,
                'is_image' => $isImage,
                'reply_to_id' => $replyId,
                'reply_to' => ($replyId && isset($replyMap[$replyId])) ? $replyMap[$replyId] : null,
                'time' => $m->created_at ? Carbon::parse($m->created_at)->format('H:i') : '',
                'date_label' => $m->created_at ? $this->dateGroupLabel($m->created_at) : '',
            ];
        })->values()->all();
    }

    public function sendMessage(User $me, int $conversationId, ?string $body, ?UploadedFile $attachment = null, ?int $replyToId = null): ?array
    {
        if (!$this->canAccessConversation($me, $conversationId)) {
            return null;
        }

        // Prevent sending to a corrupted self-only direct conversation
        $convType = DB::table('chat_conversations')->where('id', $conversationId)->value('type');
        if ($convType === 'direct') {
            $hasOther = DB::table('chat_participants')
                ->where('conversation_id', $conversationId)
                ->where('user_id', '!=', $me->id)
                ->exists();
            if (! $hasOther) {
                return null;
            }
        }

        $cleanBody = trim((string) ($body ?? ''));
        $attPath = null;
        $attName = null;
        $attMime = null;

        if ($attachment && $attachment->isValid()) {
            $dir = public_path('uploads/chat');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $ext = strtolower($attachment->getClientOriginalExtension());
            $safeName = time() . '_' . Str::random(8) . '.' . $ext;
            $attMime = (string) ($attachment->getMimeType() ?: 'application/octet-stream');
            $attName = Str::limit($attachment->getClientOriginalName(), 200, '');
            $attachment->move($dir, $safeName);
            $attPath = 'uploads/chat/' . $safeName;
        }

        if ($cleanBody === '' && $attPath === null) {
            return null;
        }

        $validReplyId = null;
        if ($replyToId && $replyToId > 0 && Schema::hasColumn('chat_messages', 'reply_to_id')) {
            $existsInConv = DB::table('chat_messages')
                ->where('id', $replyToId)
                ->where('conversation_id', $conversationId)
                ->exists();
            if ($existsInConv) {
                $validReplyId = $replyToId;
            }
        }

        $now = now();
        $insertData = [
            'conversation_id' => $conversationId,
            'sender_id' => $me->id,
            'body' => $cleanBody !== '' ? $cleanBody : null,
            'attachment_path' => $attPath,
            'attachment_name' => $attName,
            'attachment_mime' => $attMime,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if (Schema::hasColumn('chat_messages', 'reply_to_id')) {
            $insertData['reply_to_id'] = $validReplyId;
        }

        $msgId = (int) DB::table('chat_messages')->insertGetId($insertData);

        DB::table('chat_conversations')->where('id', $conversationId)->update([
            'last_message_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('chat_participants')
            ->where('conversation_id', $conversationId)
            ->where('user_id', $me->id)
            ->update(['last_read_at' => $now, 'updated_at' => $now]);

        $this->touchPresence($me, true);

        $messages = $this->fetchMessages($me, $conversationId, $msgId - 1);
        return $messages[0] ?? null;
    }

    /**
     * Unread chat messages for Android APK notification poller & header badges.
     */
    public function unreadNotificationsFor(User $me, int $limit = 5): array
    {
        if (!$this->tablesReady()) {
            return ['total_unread' => 0, 'items' => []];
        }

        $rows = DB::table('chat_messages as m')
            ->join('chat_participants as cp', 'cp.conversation_id', '=', 'm.conversation_id')
            ->join('chat_conversations as c', 'c.id', '=', 'm.conversation_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.sender_id')
            ->where('cp.user_id', $me->id)
            ->where('m.sender_id', '!=', $me->id)
            ->where(function ($q) {
                $q->whereNull('cp.last_read_at')
                  ->orWhereColumn('m.created_at', '>', 'cp.last_read_at');
            })
            ->select('m.id', 'm.conversation_id', 'm.body', 'm.attachment_name', 'm.created_at', 'c.type', 'c.title', 'u.name as sender_name')
            ->orderByDesc('m.id')
            ->limit(50)
            ->get();

        $total = $rows->count();
        $items = [];
        foreach ($rows->take($limit) as $r) {
            $sender = $r->sender_name ?: 'Pengguna';
            $title = $r->type !== 'direct'
                ? "Pesan di {$r->title}"
                : "Pesan baru dari {$sender}";
            $body = trim((string) ($r->body ?? ''));
            if ($body === '' && !empty($r->attachment_name)) {
                $body = 'Mengirim lampiran: ' . $r->attachment_name;
            }
            if ($r->type !== 'direct') {
                $body = "{$sender}: {$body}";
            }
            $items[] = [
                'id' => 'chat_msg_' . $r->id,
                'type' => 'chat',
                'title' => $title,
                'body' => Str::limit($body, 120),
                'url' => '/chat?c=' . $r->conversation_id,
            ];
        }

        return ['total_unread' => $total, 'items' => $items];
    }

    private function hydrateUserSummaries($users, array $onlineSet): array
    {
        $avatarMap = $this->resolveAvatarMap($users);
        $kelasBySiswa = [];
        $siswaIds = $users->pluck('id_siswa')->filter()->unique()->all();
        if (!empty($siswaIds) && Schema::hasTable('siswa') && Schema::hasTable('kelas')) {
            $linkedRows = DB::table('siswa')
                ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                ->whereIn('siswa.id', $siswaIds)
                ->get(['siswa.id', 'siswa.nisn', 'kelas.nama as kelas_nama']);

            $nisnToOldIds = [];
            foreach ($linkedRows as $lr) {
                if (!empty($lr->kelas_nama)) {
                    $kelasBySiswa[$lr->id] = $lr->kelas_nama;
                }
                if (!empty($lr->nisn)) {
                    $nisnToOldIds[$lr->nisn][] = (int) $lr->id;
                }
            }

            $activeYearId = official_school_year()?->id;
            if ($activeYearId && !empty($nisnToOldIds) && Schema::hasColumn('siswa', 'school_year_id')) {
                $activeRows = DB::table('siswa')
                    ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                    ->where('siswa.school_year_id', $activeYearId)
                    ->whereIn('siswa.nisn', array_keys($nisnToOldIds))
                    ->get(['siswa.nisn', 'kelas.nama as kelas_nama']);
                foreach ($activeRows as $ar) {
                    if (!empty($ar->kelas_nama) && isset($nisnToOldIds[$ar->nisn])) {
                        foreach ($nisnToOldIds[$ar->nisn] as $oldId) {
                            $kelasBySiswa[$oldId] = $ar->kelas_nama;
                        }
                    }
                }
            }
        }
        $ptkByGtk = [];
        $gtkIds = $users->pluck('id_gtk')->filter()->unique()->all();
        if (!empty($gtkIds) && Schema::hasTable('gtk')) {
            $ptkByGtk = DB::table('gtk')->whereIn('id', $gtkIds)->pluck('jenis_ptk', 'id')->all();
        }

        return $users->map(function ($u) use ($avatarMap, $onlineSet, $kelasBySiswa, $ptkByGtk) {
            $roleLower = strtolower((string) ($u->role ?? 'user'));
            if (in_array($roleLower, ['admin', 'superadmin', 'operator'], true)) {
                $sub = 'Administrator Sekolah';
            } elseif ($roleLower === 'siswa') {
                $kls = $kelasBySiswa[$u->id_siswa ?? 0] ?? '';
                $sub = 'Siswa' . ($kls ? ' • ' . $kls : '');
            } else {
                $sub = $ptkByGtk[$u->id_gtk ?? 0] ?? 'Guru / GTK';
            }

            return [
                'id' => (int) $u->id,
                'name' => (string) $u->name,
                'role' => $roleLower,
                'subtitle' => $sub,
                'avatar' => $avatarMap[(int) $u->id] ?? person_avatar(null, null, 'gtk'),
                'is_online' => $this->isUserOnline((int) $u->id, $onlineSet),
            ];
        })->values()->all();
    }

    private function resolveAvatarMap($users): array
    {
        $gtkIds = $users->pluck('id_gtk')->filter()->unique()->all();
        $siswaIds = $users->pluck('id_siswa')->filter()->unique()->all();

        $gtkPhotos = (!empty($gtkIds) && Schema::hasTable('gtk'))
            ? DB::table('gtk')->whereIn('id', $gtkIds)->get(['id', 'foto', 'jk'])->keyBy('id')
            : collect();
        $siswaPhotos = (!empty($siswaIds) && Schema::hasTable('siswa'))
            ? DB::table('siswa')->whereIn('id', $siswaIds)->get(['id', 'foto', 'jk'])->keyBy('id')
            : collect();

        $map = [];
        $siswaResolvedMap = $siswaPhotos->isNotEmpty()
            ? PhotoSyncService::batchResolveSiswaPhotos($siswaPhotos->values())
            : [];

        foreach ($users as $u) {
            $uid = (int) $u->id;
            if (!empty($u->id_gtk) && $gtkPhotos->has($u->id_gtk)) {
                $g = $gtkPhotos->get($u->id_gtk);
                $gtkRel = PhotoSyncService::resolveExistingRelativePath($g->foto ?? null, 'gtk');
                $userRel = PhotoSyncService::resolveExistingRelativePath($u->photo ?? null, 'gtk');
                $chosen = ($gtkRel && $userRel && $gtkRel !== $userRel)
                    ? ((@filemtime(public_path($userRel)) ?: 0) > (@filemtime(public_path($gtkRel)) ?: 0) ? $userRel : $gtkRel)
                    : ($gtkRel ?: $userRel);
                $map[$uid] = person_avatar($chosen, $g->jk ?? null, 'gtk');
            } elseif (!empty($u->id_siswa) && $siswaPhotos->has($u->id_siswa)) {
                $s = $siswaPhotos->get($u->id_siswa);
                $siswaRel = $siswaResolvedMap[(int) $s->id] ?? PhotoSyncService::resolveExistingRelativePath($s->foto ?? null, 'siswa');
                $userRel = PhotoSyncService::resolveExistingRelativePath($u->photo ?? null, 'siswa');
                $chosen = ($siswaRel && $userRel && $siswaRel !== $userRel)
                    ? ((@filemtime(public_path($userRel)) ?: 0) > (@filemtime(public_path($siswaRel)) ?: 0) ? $userRel : $siswaRel)
                    : ($siswaRel ?: $userRel);
                $map[$uid] = person_avatar($chosen, $s->jk ?? null, 'siswa');
            } elseif (!empty($u->photo)) {
                $folder = strtolower((string) ($u->role ?? '')) === 'siswa' ? 'siswa' : 'gtk';
                $map[$uid] = person_avatar($u->photo, null, $folder);
            } else {
                $map[$uid] = person_avatar(null, null, strtolower((string) ($u->role ?? '')) === 'siswa' ? 'siswa' : 'gtk');
            }
        }
        return $map;
    }

    private function shortTimeLabel($timestamp): string
    {
        try {
            $dt = Carbon::parse($timestamp);
            if ($dt->isToday()) {
                return $dt->format('H:i');
            }
            if ($dt->isYesterday()) {
                return 'Kemarin';
            }
            return $dt->format('d/m');
        } catch (\Throwable) {
            return '';
        }
    }

    private function dateGroupLabel($timestamp): string
    {
        try {
            $dt = Carbon::parse($timestamp);
            if ($dt->isToday()) {
                return 'Hari Ini';
            }
            if ($dt->isYesterday()) {
                return 'Kemarin';
            }
            return function_exists('format_tanggal_indo') ? format_tanggal_indo($dt->toDateString()) : $dt->format('d M Y');
        } catch (\Throwable) {
            return '';
        }
    }
}
