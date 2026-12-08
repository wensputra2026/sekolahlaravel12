<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'first_name',
        'last_name',
        'email',
        'phone',
        'bio',
        'country',
        'city_state',
        'postal_code',
        'tax_id',
        'social_links',
        'two_factor_enabled',
        'password',
        'role',
        'status',
        'photo',
        'cover_photo',
        'id_gtk',
        'id_siswa',
        'password_plain',
        'must_change_password',
        'remember_token',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'password_plain',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'social_links'         => 'array',
            'two_factor_enabled'   => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    /**
     * Resolve associated NISN (or fallback NIPD) when this user is a Siswa account.
     */
    public function resolveSiswaNisn(): string
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('siswa')) {
            return '';
        }

        $q = \Illuminate\Support\Facades\DB::table('siswa');
        if (!empty($this->id_siswa)) {
            $s = (clone $q)->where('id', $this->id_siswa)->first(['nisn', 'nipd']);
            if ($s) {
                return trim((string) ($s->nisn ?: $s->nipd ?: ''));
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('siswa', 'user_id')) {
            $s = (clone $q)->where('user_id', $this->id)->first(['nisn', 'nipd']);
            if ($s) {
                return trim((string) ($s->nisn ?: $s->nipd ?: ''));
            }
        }

        $emailPrefix = trim((string) strstr((string) ($this->email ?? ''), '@', true) ?: (string) ($this->email ?? ''));
        if ($emailPrefix !== '') {
            $s = (clone $q)->where('nisn', $emailPrefix)->orWhere('nipd', $emailPrefix)->first(['nisn', 'nipd']);
            if ($s) {
                return trim((string) ($s->nisn ?: $s->nipd ?: ''));
            }
        }

        return '';
    }

    public function getFirstNameAttribute($value)
    {
        if (!empty($value)) return $value;
        $parts = explode(' ', $this->name ?? '', 2);
        return $parts[0] ?? '';
    }

    public function getLastNameAttribute($value)
    {
        if (!empty($value)) return $value;
        $parts = explode(' ', $this->name ?? '', 2);
        return $parts[1] ?? '';
    }

    public function getFullNameAttribute()
    {
        $fn = trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
        return $fn ?: ($this->name ?? 'User Profile');
    }

    public function getAvatarUrlAttribute()
    {
        $rawUserPhoto = trim((string) ($this->photo ?? ''));
        if (in_array(strtolower(basename($rawUserPhoto)), ['', 'default.png', 'default.jpg', 'default-profile.png', 'avatar.png', 'no-image.png', 'no-image.jpg'], true)) {
            $rawUserPhoto = '';
        }

        $folder = $this->isSiswa() ? 'siswa' : ($this->isAdmin() ? 'users' : 'gtk');
        $userResolved = \App\Services\PhotoSyncService::resolveExistingRelativePath($rawUserPhoto, $folder);

        $gender = null;
        $entityResolved = null;

        try {
            if ($this->isSiswa() && \Illuminate\Support\Facades\Schema::hasTable('siswa')) {
                $siswa = \App\Services\PhotoSyncService::resolveActiveSiswaForUser($this);
                if ($siswa) {
                    $gender = $siswa->jk ?? ($siswa->jenis_kelamin ?? null);
                    $entityResolved = \App\Services\PhotoSyncService::resolveSiswaPhoto($siswa, $this);
                }
            } elseif (!$this->isAdmin() && \Illuminate\Support\Facades\Schema::hasTable('gtk')) {
                $gtk = \Illuminate\Support\Facades\DB::table('gtk')
                    ->where(function ($q) {
                        if (!empty($this->id_gtk)) {
                            $q->where('id', $this->id_gtk);
                        }
                        if (\Illuminate\Support\Facades\Schema::hasColumn('gtk', 'user_id')) {
                            $q->orWhere('user_id', $this->id);
                        }
                        if (!empty($this->email)) {
                            $q->orWhere('email', $this->email);
                        }
                    })
                    ->first();
                if ($gtk) {
                    $gender = $gtk->jk ?? ($gtk->jenis_kelamin ?? null);
                    $entityResolved = \App\Services\PhotoSyncService::resolveExistingRelativePath($gtk->foto ?? null, 'gtk');
                }
            }
        } catch (\Throwable $e) {
        }

        // Choose whichever file exists on disk and was updated most recently
        $chosen = $entityResolved ?: $userResolved;
        if ($entityResolved && $userResolved && $entityResolved !== $userResolved) {
            $entityTime = @filemtime(public_path($entityResolved)) ?: 0;
            $userTime = @filemtime(public_path($userResolved)) ?: 0;
            $chosen = $userTime > $entityTime ? $userResolved : $entityResolved;
        }

        if (function_exists('person_avatar')) {
            return person_avatar($chosen, $gender, $folder);
        }

        if ($chosen) {
            if (str_starts_with($chosen, 'http://') || str_starts_with($chosen, 'https://') || str_starts_with($chosen, '/')) {
                return $chosen;
            }
            $ver = @filemtime(public_path($chosen)) ?: '';
            return asset($chosen) . ($ver ? '?v=' . $ver : '');
        }

        return asset('assets/images/user/owner.png');
    }

    public function getLocationAttribute()
    {
        $loc = trim(($this->city_state ?? '') . ($this->country ? ', ' . $this->country : ''));
        return $loc ?: 'Indonesia';
    }

    public function getRoleTitleAttribute()
    {
        $role = strtolower($this->role ?? 'user');
        if (in_array($role, ['admin', 'superadmin', 'administrator'])) return 'Administrator';
        if ($role === 'gtk' || $role === 'guru') return 'Guru / Tenaga Kependidikan';
        if ($role === 'siswa') return 'Peserta Didik';
        return ucfirst($this->role ?? 'Pengguna');
    }

    // ────────────────────────────────────────────────────────────────
    //  Role Helper Methods
    // ────────────────────────────────────────────────────────────────

    /**
     * Get the user's role (normalised to lowercase).
     */
    public function getRoleLower(): string
    {
        return strtolower($this->role ?? '');
    }

    /**
     * Returns the "active role" — checks session first, then falls back to
     * the persisted role on the model.
     */
    public function getActiveRole(): string
    {
        // If called in an HTTP context, try the session
        if (function_exists('session') && session()->has('current_role')) {
            return strtolower(session('current_role', ''));
        }

        return $this->getRoleLower();
    }

    // ── Broad role checks ──────────────────────────────────────────

    public function isAdmin(): bool
    {
        return in_array($this->getRoleLower(), ['admin', 'superadmin', 'operator']);
    }

    public function isSuperAdmin(): bool
    {
        return $this->getRoleLower() === 'superadmin';
    }

    public function isOperator(): bool
    {
        return $this->getRoleLower() === 'operator';
    }

    public function isGtk(): bool
    {
        return in_array($this->getRoleLower(), [
            'gtk', 'guru', 'wali_kelas', 'bk', 'tata_usaha',
            'kepala_sekolah', 'perpustakaan', 'sarpras',
        ]) || ! empty($this->id_gtk);
    }

    public function isSiswa(): bool
    {
        return $this->getRoleLower() === 'siswa' || ! empty($this->id_siswa);
    }

    // ── GTK sub-role checks ────────────────────────────────────────

    public function isGuru(): bool
    {
        $role = $this->getActiveRole();

        return $role === 'guru' || ($this->isGtk() && $role === 'gtk');
    }

    public function isWaliKelas(): bool
    {
        $role = $this->getActiveRole();
        if (in_array($role, ['wali_kelas', 'wali-kelas', 'walkel'])) {
            return true;
        }

        if (! empty($this->id_gtk)) {
            try {
                return \Illuminate\Support\Facades\DB::table('kelas')->where('wali_kelas_id', $this->id_gtk)->exists();
            } catch (\Throwable $e) {
                return false;
            }
        }

        return false;
    }

    /**
     * Normalize any role / tugas_tambahan slug into a canonical role key.
     */
    public static function normalizeRoleSlug(string $slug): string
    {
        $clean = str_replace('_', '-', strtolower(trim($slug)));

        if (str_contains($clean, 'kepala-sekolah') || $clean === 'kepsek') {
            return 'kepala-sekolah';
        }
        if (str_contains($clean, 'wali-kelas') || $clean === 'walkel') {
            return 'wali-kelas';
        }
        if (str_contains($clean, 'kurikulum')) {
            return 'kurikulum';
        }
        if (str_contains($clean, 'perpustakaan') || str_contains($clean, 'perpus') || str_contains($clean, 'pustakawan')) {
            return 'perpustakaan';
        }
        if (str_contains($clean, 'tata-usaha') || $clean === 'tu' || str_contains($clean, 'administrasi')) {
            return 'tata-usaha';
        }
        if (str_contains($clean, 'kesiswaan')) {
            return 'kesiswaan';
        }
        if (str_contains($clean, 'humas')) {
            return 'humas';
        }
        if (str_contains($clean, 'sarpras') || str_contains($clean, 'sarana')) {
            return 'sarpras';
        }
        if ($clean === 'bk' || str_contains($clean, 'konseling') || str_contains($clean, 'guru-bk')) {
            return 'bk';
        }
        if (str_contains($clean, 'bendahara') || $clean === 'bos') {
            return 'bendahara-bos';
        }
        if (in_array($clean, ['admin', 'superadmin', 'operator', 'administrator'], true)) {
            return 'admin';
        }
        if (str_contains($clean, 'siswa')) {
            return 'siswa';
        }
        if (in_array($clean, ['gtk', 'guru'], true)) {
            return 'gtk';
        }

        return $clean;
    }

    /**
     * Get all switchable roles for this user.
     */
    public function getAvailableRoles(): array
    {
        $roles = [];
        $idGtk = $this->getGtkId();
        $knownTaskSlugs = [
            'kepala-sekolah', 'wali-kelas', 'kurikulum', 'perpustakaan',
            'tata-usaha', 'kesiswaan', 'humas', 'sarpras', 'bk', 'bendahara-bos',
        ];

        // 1. Admin roles
        if ($this->isAdmin()) {
            $roles[] = [
                'slug' => 'admin',
                'name' => 'Administrator',
                'desc' => 'Dashboard Utama & Data Master',
                'icon' => 'bi-shield-check',
                'color' => 'bg-brand-500/10 text-brand-600 dark:text-brand-400',
            ];
        }

        // 2. GTK roles
        if ($idGtk || $this->isGtk()) {
            // Guru Mata Pelajaran / Profil GTK
            $roles[] = [
                'slug' => 'gtk',
                'name' => 'Guru / GTK',
                'desc' => 'Presensi, LMS, Jurnal & Nilai Guru',
                'icon' => 'bi-person-workspace',
                'color' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
            ];

            // Check if assigned as Wali Kelas in any class
            if (! empty($idGtk)) {
                try {
                    $isWali = \Illuminate\Support\Facades\DB::table('kelas')->where('wali_kelas_id', $idGtk)->exists();
                    if ($isWali) {
                        $roles[] = [
                            'slug' => 'wali-kelas',
                            'name' => 'Wali Kelas',
                            'desc' => 'Siswa Kelas, Absensi & Leger Nilai',
                            'icon' => 'bi-mortarboard',
                            'color' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400',
                        ];
                    }
                } catch (\Throwable $e) {
                }
            }

            // Tugas Tambahan from gtk_tugas
            if (! empty($idGtk) && \Illuminate\Support\Facades\Schema::hasTable('gtk_tugas') && \Illuminate\Support\Facades\Schema::hasTable('tugas_tambahan')) {
                try {
                    $activeYearId = null;
                    if (\Illuminate\Support\Facades\Schema::hasTable('tahun_ajaran')) {
                        $activeYear = \Illuminate\Support\Facades\DB::table('tahun_ajaran')->where('is_active', 1)->first();
                        $activeYearId = $activeYear?->id;
                    }
                    if (!$activeYearId && \Illuminate\Support\Facades\Schema::hasTable('school_years')) {
                        $activeYear = \Illuminate\Support\Facades\DB::table('school_years')->where('status', 'Active')->first();
                        $activeYearId = $activeYear?->id;
                    }

                    $taskQuery = \Illuminate\Support\Facades\DB::table('gtk_tugas')
                        ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                        ->where('gtk_tugas.gtk_id', $idGtk);

                    if ($activeYearId) {
                        $hasActiveTasks = (clone $taskQuery)->where('gtk_tugas.tahun_ajaran_id', $activeYearId)->exists();
                        if ($hasActiveTasks) {
                            $taskQuery->where('gtk_tugas.tahun_ajaran_id', $activeYearId);
                        } else {
                            $taskQuery->where(function ($q) use ($activeYearId) {
                                $q->whereNull('gtk_tugas.tahun_ajaran_id')
                                  ->orWhere('gtk_tugas.tahun_ajaran_id', $activeYearId);
                            });
                        }
                    }

                    $tasks = $taskQuery->select('tugas_tambahan.nama_tugas', 'tugas_tambahan.slug', 'tugas_tambahan.id')
                        ->distinct()
                        ->get();

                    $meta = [
                        'kepala-sekolah' => ['name' => 'Kepala Sekolah', 'desc' => 'Supervisi, Validasi & Monitoring Sekolah', 'color' => 'bg-slate-500/10 text-slate-700 dark:text-slate-300'],
                        'wali-kelas' => ['name' => 'Wali Kelas', 'desc' => 'Siswa Kelas, Absensi & Leger Nilai', 'color' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400'],
                        'kurikulum' => ['name' => 'Kurikulum', 'desc' => 'PK, Dokumen KTSP & Verifikasi', 'color' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400'],
                        'perpustakaan' => ['name' => 'Perpustakaan', 'desc' => 'Data Buku, Anggota & Peminjaman', 'color' => 'bg-cyan-500/10 text-cyan-600 dark:text-cyan-400'],
                        'tata-usaha' => ['name' => 'Tata Usaha (TU)', 'desc' => 'Surat Masuk/Keluar, Rekap Absen & Notulen', 'color' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'],
                        'kesiswaan' => ['name' => 'Kesiswaan', 'desc' => 'Pembinaan Siswa & Ekstrakurikuler', 'color' => 'bg-teal-500/10 text-teal-600 dark:text-teal-400'],
                        'humas' => ['name' => 'Humas', 'desc' => 'Hubungan Masyarakat & Program Kerja', 'color' => 'bg-orange-500/10 text-orange-600 dark:text-orange-400'],
                        'sarpras' => ['name' => 'Sarana & Prasarana', 'desc' => 'Inventaris, Bangunan, Aset & Alat', 'color' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400'],
                        'bk' => ['name' => 'Bimbingan Konseling', 'desc' => 'Pelanggaran, Konseling & Home Visit', 'color' => 'bg-pink-500/10 text-pink-600 dark:text-pink-400'],
                        'bendahara-bos' => ['name' => 'Bendahara BOS', 'desc' => 'Pemasukan, Pengeluaran & Laporan BOS', 'color' => 'bg-green-500/10 text-green-600 dark:text-green-400'],
                    ];

                    foreach ($tasks as $task) {
                        $rawSlug = ! empty($task->slug) ? $task->slug : \Illuminate\Support\Str::slug($task->nama_tugas);
                        $canonical = self::normalizeRoleSlug($rawSlug);
                        if (! in_array($canonical, $knownTaskSlugs, true)) {
                            $canonical = self::normalizeRoleSlug($task->nama_tugas);
                        }
                        if (in_array($canonical, $knownTaskSlugs, true) && ! collect($roles)->contains('slug', $canonical)) {
                            $m = $meta[$canonical];
                            $roles[] = [
                                'slug' => $canonical,
                                'name' => $m['name'],
                                'desc' => $m['desc'],
                                'icon' => 'bi-briefcase',
                                'color' => $m['color'],
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        // 3. Siswa role
        if ($this->isSiswa()) {
            $roles[] = [
                'slug' => 'siswa',
                'name' => 'Siswa',
                'desc' => 'Portal Belajar, Absensi & Jadwal Siswa',
                'icon' => 'bi-mortarboard-fill',
                'color' => 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400',
            ];
        }

        return $roles;
    }

    public function isBk(): bool
    {
        $active = str_replace('-', '_', strtolower($this->getActiveRole()));
        $role = str_replace('-', '_', strtolower($this->getRoleLower()));
        return in_array($active, ['bk', 'guru_bk', 'bimbingan_konseling'], true) || in_array($role, ['bk', 'guru_bk', 'bimbingan_konseling'], true);
    }

    public function isTataUsaha(): bool
    {
        $active = str_replace('-', '_', strtolower($this->getActiveRole()));
        $role = str_replace('-', '_', strtolower($this->getRoleLower()));
        if (in_array($active, ['tata_usaha', 'tu', 'tenaga_administrasi'], true) || in_array($role, ['tata_usaha', 'tu', 'tenaga_administrasi'], true)) {
            return true;
        }

        // Check assigned task if GTK
        if (!empty($this->id_gtk) && \Illuminate\Support\Facades\Schema::hasTable('gtk_tugas') && \Illuminate\Support\Facades\Schema::hasTable('tugas_tambahan')) {
            try {
                return \Illuminate\Support\Facades\DB::table('gtk_tugas')
                    ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                    ->where('gtk_tugas.gtk_id', $this->id_gtk)
                    ->where(function ($q) {
                        $q->where('tugas_tambahan.slug', 'like', '%tata%')
                          ->orWhere('tugas_tambahan.slug', 'like', '%tu%')
                          ->orWhere('tugas_tambahan.nama_tugas', 'like', '%Tata Usaha%');
                    })
                    ->exists();
            } catch (\Throwable $e) {}
        }

        return false;
    }

    public function isKepalaSekolah(): bool
    {
        $active = str_replace('-', '_', strtolower($this->getActiveRole()));
        $role = str_replace('-', '_', strtolower($this->getRoleLower()));

        // Explicit guard: Wakasek is NEVER Kepala Sekolah
        if (str_contains($active, 'wakil') || str_contains($active, 'waka') || str_contains($role, 'wakil') || str_contains($role, 'waka')) {
            return false;
        }

        if (in_array($active, ['kepala_sekolah', 'kepsek'], true) || in_array($role, ['kepala_sekolah', 'kepsek'], true)) {
            return true;
        }

        // Check assigned task if GTK
        if (!empty($this->id_gtk) && \Illuminate\Support\Facades\Schema::hasTable('gtk_tugas') && \Illuminate\Support\Facades\Schema::hasTable('tugas_tambahan')) {
            try {
                return \Illuminate\Support\Facades\DB::table('gtk_tugas')
                    ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                    ->where('gtk_tugas.gtk_id', $this->id_gtk)
                    ->where(function ($q) {
                        $q->whereIn('tugas_tambahan.slug', ['kepala-sekolah', 'kepala_sekolah', 'kepsek'])
                          ->orWhere('tugas_tambahan.nama_tugas', 'Kepala Sekolah');
                    })
                    ->where('tugas_tambahan.nama_tugas', 'not like', '%wakil%')
                    ->exists();
            } catch (\Throwable $e) {}
        }

        return false;
    }

    public function isPerpustakaan(): bool
    {
        $active = str_replace('-', '_', strtolower($this->getActiveRole()));
        $role = str_replace('-', '_', strtolower($this->getRoleLower()));
        if (in_array($active, ['perpustakaan', 'perpus', 'pustakawan', 'kepala_perpustakaan'], true) || in_array($role, ['perpustakaan', 'perpus', 'pustakawan', 'kepala_perpustakaan'], true)) {
            return true;
        }

        if (!empty($this->id_gtk) && \Illuminate\Support\Facades\Schema::hasTable('gtk_tugas') && \Illuminate\Support\Facades\Schema::hasTable('tugas_tambahan')) {
            try {
                return \Illuminate\Support\Facades\DB::table('gtk_tugas')
                    ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                    ->where('gtk_tugas.gtk_id', $this->id_gtk)
                    ->where(function ($q) {
                        $q->where('tugas_tambahan.slug', 'like', '%perpus%')
                          ->orWhere('tugas_tambahan.nama_tugas', 'like', '%Perpustakaan%');
                    })
                    ->exists();
            } catch (\Throwable $e) {}
        }

        return false;
    }

    public function isSarpras(): bool
    {
        $active = str_replace('-', '_', strtolower($this->getActiveRole()));
        $role = str_replace('-', '_', strtolower($this->getRoleLower()));
        if (in_array($active, ['sarpras', 'waka_sarpras', 'wakil_kepala_sekolah_sarpras', 'sarana_prasarana'], true) || in_array($role, ['sarpras', 'waka_sarpras', 'wakil_kepala_sekolah_sarpras', 'sarana_prasarana'], true)) {
            return true;
        }

        if (!empty($this->id_gtk) && \Illuminate\Support\Facades\Schema::hasTable('gtk_tugas') && \Illuminate\Support\Facades\Schema::hasTable('tugas_tambahan')) {
            try {
                return \Illuminate\Support\Facades\DB::table('gtk_tugas')
                    ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                    ->where('gtk_tugas.gtk_id', $this->id_gtk)
                    ->where(function ($q) {
                        $q->where('tugas_tambahan.slug', 'like', '%sarpras%')
                          ->orWhere('tugas_tambahan.nama_tugas', 'like', '%Sarpras%');
                    })
                    ->exists();
            } catch (\Throwable $e) {}
        }

        return false;
    }

    public function isKurikulum(): bool
    {
        $active = str_replace('-', '_', strtolower($this->getActiveRole()));
        $role = str_replace('-', '_', strtolower($this->getRoleLower()));
        if (in_array($active, ['kurikulum', 'waka_kurikulum', 'wakil_kepala_sekolah_kurikulum'], true) || in_array($role, ['kurikulum', 'waka_kurikulum', 'wakil_kepala_sekolah_kurikulum'], true)) {
            return true;
        }

        if (!empty($this->id_gtk) && \Illuminate\Support\Facades\Schema::hasTable('gtk_tugas') && \Illuminate\Support\Facades\Schema::hasTable('tugas_tambahan')) {
            try {
                return \Illuminate\Support\Facades\DB::table('gtk_tugas')
                    ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                    ->where('gtk_tugas.gtk_id', $this->id_gtk)
                    ->where(function ($q) {
                        $q->where('tugas_tambahan.slug', 'like', '%kurikulum%')
                          ->orWhere('tugas_tambahan.nama_tugas', 'like', '%Kurikulum%');
                    })
                    ->exists();
            } catch (\Throwable $e) {}
        }

        return false;
    }

    public function isHumas(): bool
    {
        $active = str_replace('-', '_', strtolower($this->getActiveRole()));
        $role = str_replace('-', '_', strtolower($this->getRoleLower()));
        if (in_array($active, ['humas', 'waka_humas', 'wakil_kepala_sekolah_humas'], true) || in_array($role, ['humas', 'waka_humas', 'wakil_kepala_sekolah_humas'], true)) {
            return true;
        }

        if (!empty($this->id_gtk) && \Illuminate\Support\Facades\Schema::hasTable('gtk_tugas') && \Illuminate\Support\Facades\Schema::hasTable('tugas_tambahan')) {
            try {
                return \Illuminate\Support\Facades\DB::table('gtk_tugas')
                    ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                    ->where('gtk_tugas.gtk_id', $this->id_gtk)
                    ->where(function ($q) {
                        $q->where('tugas_tambahan.slug', 'like', '%humas%')
                          ->orWhere('tugas_tambahan.nama_tugas', 'like', '%Humas%');
                    })
                    ->exists();
            } catch (\Throwable $e) {}
        }

        return false;
    }

    public function isKesiswaan(): bool
    {
        $active = str_replace('-', '_', strtolower($this->getActiveRole()));
        $role = str_replace('-', '_', strtolower($this->getRoleLower()));
        if (in_array($active, ['kesiswaan', 'waka_kesiswaan', 'wakil_kepala_sekolah_kesiswaan'], true) || in_array($role, ['kesiswaan', 'waka_kesiswaan', 'wakil_kepala_sekolah_kesiswaan'], true)) {
            return true;
        }

        if (!empty($this->id_gtk) && \Illuminate\Support\Facades\Schema::hasTable('gtk_tugas') && \Illuminate\Support\Facades\Schema::hasTable('tugas_tambahan')) {
            try {
                return \Illuminate\Support\Facades\DB::table('gtk_tugas')
                    ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                    ->where('gtk_tugas.gtk_id', $this->id_gtk)
                    ->where(function ($q) {
                        $q->where('tugas_tambahan.slug', 'like', '%kesiswaan%')
                          ->orWhere('tugas_tambahan.nama_tugas', 'like', '%Kesiswaan%');
                    })
                    ->exists();
            } catch (\Throwable $e) {}
        }

        return false;
    }

    public function isBendaharaBos(): bool
    {
        $active = str_replace('-', '_', strtolower($this->getActiveRole()));
        $role = str_replace('-', '_', strtolower($this->getRoleLower()));
        return in_array($active, ['bendahara_bos', 'bendahara', 'bos'], true) || in_array($role, ['bendahara_bos', 'bendahara', 'bos'], true);
    }


    // ── Convenience ───────────────────────────────────────────────

    /**
     * Check whether the user has any of the given roles.
     * Usage: $user->hasRole('admin', 'operator')
     */
    public function hasRole(string ...$roles): bool
    {
        $userRole = $this->getRoleLower();
        foreach ($roles as $role) {
            if ($userRole === strtolower(trim($role))) {
                return true;
            }
        }

        return false;
    }

    public function getGtkId(): ?int
    {
        return ! empty($this->id_gtk) ? (int) $this->id_gtk : null;
    }

    public function getSiswaId(): ?int
    {
        return ! empty($this->id_siswa) ? (int) $this->id_siswa : null;
    }

    /**
     * Relationships
     */
    public function gtk()
    {
        return $this->belongsTo(\App\Models\Gtk::class, 'id_gtk');
    }

    /**
     * Get the user's photo URL with automatic fallback resolution.
     */
    public function getPhotoUrlAttribute(): string
    {
        $photo = $this->photo;
        if (! empty($photo) && $photo !== 'default.png') {
            $candidates = [
                public_path('uploads/users/'.$photo) => asset('uploads/users/'.$photo),
                public_path('uploads/images/'.$photo) => asset('uploads/images/'.$photo),
                public_path('uploads/gtk/'.$photo) => asset('uploads/gtk/'.$photo),
                public_path($photo) => asset($photo),
            ];
            foreach ($candidates as $filePath => $url) {
                if (file_exists($filePath)) {
                    return $url;
                }
            }
            if (str_starts_with($photo, 'http://') || str_starts_with($photo, 'https://')) {
                return $photo;
            }
        }

        // Check linked GTK photo if available
        if (! empty($this->id_gtk)) {
            try {
                $gtkPhoto = \Illuminate\Support\Facades\DB::table('gtk')->where('id', (int) $this->id_gtk)->value('foto');
                if (! empty($gtkPhoto) && $gtkPhoto !== 'default.png') {
                    $gtkCandidates = [
                        public_path('uploads/gtk/'.$gtkPhoto) => asset('uploads/gtk/'.$gtkPhoto),
                        public_path('uploads/images/'.$gtkPhoto) => asset('uploads/images/'.$gtkPhoto),
                        public_path($gtkPhoto) => asset($gtkPhoto),
                    ];
                    foreach ($gtkCandidates as $filePath => $url) {
                        if (file_exists($filePath)) {
                            return $url;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // Check linked Siswa photo if available
        if (! empty($this->id_siswa)) {
            try {
                $siswaPhoto = \Illuminate\Support\Facades\DB::table('siswa')->where('id', (int) $this->id_siswa)->value('foto');
                if (! empty($siswaPhoto) && $siswaPhoto !== 'default.png') {
                    $siswaCandidates = [
                        public_path('uploads/siswa/'.$siswaPhoto) => asset('uploads/siswa/'.$siswaPhoto),
                        public_path('uploads/images/'.$siswaPhoto) => asset('uploads/images/'.$siswaPhoto),
                        public_path($siswaPhoto) => asset($siswaPhoto),
                    ];
                    foreach ($siswaCandidates as $filePath => $url) {
                        if (file_exists($filePath)) {
                            return $url;
                        }
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return 'https://ui-avatars.com/api/?name='.urlencode($this->name ?? 'User').'&color=0d9488&background=ccfbf1&bold=true&size=128';
    }

    public function siswa()
    {
        return $this->belongsTo(\App\Models\Siswa::class, 'id_siswa');
    }
}
