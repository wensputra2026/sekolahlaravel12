<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ActivityLogService
{
    private const EXCLUDED_PREFIXES = [
        'up',
        'api/v1/chat/poll',
        'api/v1/chat/unread',
        'api/v1/notifications',
        'api/v1/bootstrap',
        'api/v1/dashboard/summary',
        'chat/poll',
        'chat/unread',
        'livewire',
        '_debugbar',
        'build/',
        'public-build/',
        'assets/',
        'uploads/',
        'storage/',
    ];

    /**
     * Record a manual or domain-specific activity log entry safely.
     */
    public static function log(
        string $action,
        string $description,
        ?User $user = null,
        ?Request $request = null,
        array $meta = []
    ): void {
        try {
            if (!Schema::hasTable('activity_logs')) {
                return;
            }

            $request ??= request();
            $user ??= Auth::user();
            $role = $user?->role ?? (session('role') ?? 'guest');
            $activeRole = session('current_role', $role);
            $device = self::detectDevice($request);

            $baseMeta = array_filter(array_merge([
                'device' => $device,
                'active_role' => $activeRole,
                'url' => $request ? '/' . ltrim($request->path(), '/') : null,
                'method' => $request ? strtoupper($request->method()) : null,
                'user_agent' => $request ? Str::limit((string) $request->userAgent(), 180, '') : null,
            ], $meta), static fn ($v) => $v !== null && $v !== '' && $v !== []);

            $fullDesc = trim($description);
            if (!empty($baseMeta)) {
                $encoded = json_encode($baseMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($encoded !== false) {
                    $fullDesc .= ' [META]' . $encoded;
                }
            }

            DB::table('activity_logs')->insert([
                'user_id' => $user?->id,
                'role' => Str::limit((string) $role, 50, ''),
                'action' => Str::limit($action, 100, ''),
                'description' => $fullDesc,
                'ip_address' => $request?->ip() ?? '127.0.0.1',
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('ActivityLogService::log failed: ' . $e->getMessage());
        }
    }

    /**
     * Automatically track authenticated GTK, Siswa, and Admin actions & page visits.
     */
    public static function recordRequest(Request $request, Response $response): void
    {
        try {
            if (!Auth::check() || !Schema::hasTable('activity_logs')) {
                return;
            }

            $path = ltrim($request->path(), '/');
            $pathLower = strtolower($path);
            $method = strtoupper($request->method());

            foreach (self::EXCLUDED_PREFIXES as $prefix) {
                if (str_starts_with($pathLower, $prefix) || $pathLower === rtrim($prefix, '/')) {
                    return;
                }
            }

            // Skip login/logout POSTs because LoginController already records richer entries
            if (in_array($pathLower, ['signin', 'login', 'logout', 'auth/logout'], true) && $method === 'POST') {
                return;
            }

            // Skip static/asset extensions
            if (preg_match('/\.(css|js|map|png|jpg|jpeg|webp|gif|svg|ico|woff2?|ttf|eot|apk)$/i', $pathLower)) {
                return;
            }

            // Skip background XHR polling GETs
            if ($method === 'GET' && ($request->ajax() || $request->wantsJson() || $request->boolean('ajax'))) {
                return;
            }

            $status = $response->getStatusCode();
            if ($status >= 500) {
                return;
            }

            // Deduplicate identical GET page visits per user within 45 seconds
            if ($method === 'GET') {
                if ($request->hasSession()) {
                    $visitKey = 'act_visit:' . md5($pathLower . '?' . ($request->getQueryString() ?? ''));
                    $lastTs = (int) $request->session()->get($visitKey, 0);
                    if ($lastTs > 0 && (time() - $lastTs) < 45) {
                        return;
                    }
                    $request->session()->put($visitKey, time());
                }
            }

            /** @var User $user */
            $user = Auth::user();
            [$action, $summary] = self::describeAction($request, $user, $status);

            $meta = [
                'route' => $request->route()?->getName(),
                'status' => $status,
                'query' => $request->query() ? self::sanitizeArray($request->query()) : null,
            ];

            if ($method !== 'GET') {
                $inputs = self::extractSafeInputSummary($request);
                if (!empty($inputs)) {
                    $meta['inputs'] = $inputs;
                }
                $files = self::extractUploadedFileNames($request);
                if (!empty($files)) {
                    $meta['files'] = $files;
                }
            }

            self::log($action, $summary, $user, $request, $meta);
        } catch (\Throwable $e) {
            Log::warning('ActivityLogService::recordRequest failed: ' . $e->getMessage());
        }
    }

    /**
     * Split stored description into readable prose and decoded metadata array.
     *
     * @return array{text: string, meta: array<string, mixed>}
     */
    public static function parseDescription(?string $description): array
    {
        $raw = (string) ($description ?? '');
        $pos = strpos($raw, ' [META]');
        if ($pos === false) {
            return [
                'text' => self::translateLegacyDescription($raw),
                'meta' => [],
            ];
        }

        $text = trim(substr($raw, 0, $pos));
        $json = trim(substr($raw, $pos + 7));
        $decoded = json_decode($json, true);

        return [
            'text' => self::translateLegacyDescription($text),
            'meta' => is_array($decoded) ? $decoded : [],
        ];
    }

    /**
     * Normalize legacy English activity log phrases at display time without mutating historical DB rows.
     */
    public static function translateLegacyDescription(string $text): string
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return $trimmed;
        }

        $exactMap = [
            'User logged in' => 'Pengguna masuk (login) ke sistem',
            'User logged out' => 'Pengguna keluar (logout) dari sistem',
            'Logged in' => 'Pengguna masuk (login) ke sistem',
            'Logged out' => 'Pengguna keluar (logout) dari sistem',
            'Login successful' => 'Login ke sistem berhasil',
            'Password changed' => 'Pengguna mengubah kata sandi akun',
            'Profile updated' => 'Pengguna memperbarui data profil',
        ];

        if (isset($exactMap[$trimmed])) {
            return $exactMap[$trimmed];
        }

        $lower = strtolower($trimmed);
        if (str_starts_with($lower, 'user logged in via ')) {
            $via = trim(substr($trimmed, strlen('User logged in via ')));
            return 'Pengguna masuk (login) ke sistem melalui ' . $via;
        }
        if (str_starts_with($lower, 'user logged out via ')) {
            $via = trim(substr($trimmed, strlen('User logged out via ')));
            return 'Pengguna keluar (logout) dari sistem melalui ' . $via;
        }

        return $trimmed;
    }

    public static function detectDevice(?Request $request): string
    {
        if (!$request) {
            return 'System';
        }
        if (function_exists('is_native_mobile_app') && is_native_mobile_app($request)) {
            return 'APK Android';
        }
        $ua = (string) $request->userAgent();
        if (preg_match('/android|iphone|ipad|ipod|mobile|tablet/i', $ua)) {
            return 'Browser Mobile';
        }
        return 'Web Desktop';
    }

    /**
     * Map route/path & method into a concise action key and detailed Indonesian summary.
     *
     * @return array{0: string, 1: string}
     */
    private static function describeAction(Request $request, User $user, int $status): array
    {
        $path = ltrim($request->path(), '/');
        $lower = strtolower($path);
        $method = strtoupper($request->method());
        $device = self::detectDevice($request);
        $actorName = $user->name ?: $user->email ?: 'Pengguna';
        $activeRole = strtoupper((string) session('current_role', $user->role ?? 'user'));
        $outcome = match (true) {
            $status === 403 => 'Ditolak (403)',
            $status === 422 => 'Validasi Gagal (422)',
            $status >= 400 => "Gagal ({$status})",
            default => 'Berhasil',
        };

        // --- Explicit POST/PUT/DELETE mutations ---
        if ($method !== 'GET') {
            if (str_starts_with($lower, 'siswa/absensi') || str_starts_with($lower, 'gtk/absensi')) {
                $jenis = ucfirst((string) ($request->input('jenis') ?: $request->input('status') ?: 'Absensi'));
                $isGtk = str_starts_with($lower, 'gtk/');
                $action = $isGtk ? 'absensi_gtk' : 'absensi_siswa';
                $detailParts = [];
                if ($request->filled('lat') && $request->filled('lng')) {
                    $detailParts[] = 'GPS: ' . round((float) $request->input('lat'), 5) . ', ' . round((float) $request->input('lng'), 5);
                }
                if ($request->filled('keterangan')) {
                    $detailParts[] = 'Ket: ' . Str::limit((string) $request->input('keterangan'), 60);
                }
                $extra = $detailParts ? ' (' . implode(' | ', $detailParts) . ')' : '';
                return [$action, "{$actorName} [{$activeRole}] mengirim {$jenis} via {$device}{$extra} — {$outcome}"];
            }

            if (str_starts_with($lower, 'siswa/profil')) {
                $hasPhoto = $request->hasFile('foto');
                $action = $hasPhoto ? 'ubah_foto_profil_siswa' : 'ubah_biodata_siswa';
                $what = $hasPhoto ? 'mengunggah/mengganti foto profil dan memperbarui biodata siswa' : 'memperbarui biodata profil siswa';
                return [$action, "{$actorName} {$what} via {$device} — {$outcome}"];
            }

            if (str_starts_with($lower, 'profile/personal-info')) {
                $hasPhoto = $request->hasFile('photo');
                $action = $hasPhoto ? 'ubah_foto_akun' : 'ubah_info_akun';
                $what = $hasPhoto ? 'mengunggah/mengganti foto & profil akun' : 'memperbarui informasi akun';
                return [$action, "{$actorName} [{$activeRole}] {$what} via {$device} — {$outcome}"];
            }

            if (str_starts_with($lower, 'siswa/ganti-password') || str_starts_with($lower, 'profile/change-password')) {
                $isFirst = str_starts_with($lower, 'siswa/ganti-password');
                return [
                    $isFirst ? 'ganti_password_pertama' : 'ubah_password',
                    "{$actorName} [{$activeRole}] " . ($isFirst ? 'mengganti password default NISN pada login pertama' : 'mengganti kata sandi akun') . " via {$device} — {$outcome}",
                ];
            }

            if (str_starts_with($lower, 'gtk/profile')) {
                $hasPhoto = $request->hasFile('foto');
                return [
                    $hasPhoto ? 'ubah_foto_profil_gtk' : 'ubah_profil_gtk',
                    "{$actorName} [{$activeRole}] " . ($hasPhoto ? 'mengganti foto profil & memperbarui data Dapodik GTK' : 'memperbarui data Dapodik / dokumen GTK') . " via {$device} — {$outcome}",
                ];
            }

            if (str_starts_with($lower, 'gtk/wajah')) {
                return ['daftar_wajah_gtk', "{$actorName} mengirim data pendaftaran biometrik wajah mandiri via {$device} — {$outcome}"];
            }

            if (str_contains($lower, 'materi')) {
                $judul = trim((string) ($request->input('judul') ?? ''));
                $extra = $judul !== '' ? " (\"{$judul}\")" : '';
                return ['kelola_materi', "{$actorName} [{$activeRole}] menyimpan/mengubah materi belajar{$extra} via {$device} — {$outcome}"];
            }

            if (str_contains($lower, 'jurnal')) {
                return ['isi_jurnal_mengajar', "{$actorName} [{$activeRole}] menyimpan/mengubah jurnal mengajar via {$device} — {$outcome}"];
            }

            if (str_contains($lower, 'erapor-nilai')) {
                if (str_contains($lower, '/tp/')) {
                    $sub = str_contains($lower, 'delete') ? 'menghapus' : (str_contains($lower, 'upload') ? 'mengimpor template' : 'menyimpan');
                    return ['kelola_tp_erapor', "{$actorName} [{$activeRole}] {$sub} Tujuan Pembelajaran (TP) e-Rapor via {$device} — {$outcome}"];
                }
                if (str_contains($lower, '/skema/')) {
                    return ['ubah_skema_penilaian', "{$actorName} [{$activeRole}] menyimpan skema & bobot penilaian Kurikulum Merdeka via {$device} — {$outcome}"];
                }
                if (str_contains($lower, '/olah/')) {
                    return ['olah_nilai_rapor', "{$actorName} [{$activeRole}] mengolah / menghitung ulang Nilai Akhir Rapor via {$device} — {$outcome}"];
                }
                $sub = str_contains($lower, 'import') || str_contains($lower, 'upload')
                    ? 'mengimpor nilai Excel'
                    : (str_contains($lower, 'delete') ? 'menghapus sesi asesmen' : 'menyimpan nilai asesmen harian');
                return ['kelola_nilai_erapor', "{$actorName} [{$activeRole}] {$sub} di modul e-Rapor via {$device} — {$outcome}"];
            }

            if (str_contains($lower, 'remedial')) {
                return ['kelola_remedial', "{$actorName} [{$activeRole}] menyimpan/memperbarui data Remedial & Pengayaan via {$device} — {$outcome}"];
            }

            if (str_starts_with($lower, 'admin/master/guru_wali')) {
                if (str_contains($lower, 'sync-bdc')) {
                    return ['sinkron_guru_wali_bdc', "{$actorName} [{$activeRole}] menarik data Anggota Guru Wali langsung dari BENLUTU DATA CENTER via {$device} — {$outcome}"];
                }
                if (str_contains($lower, 'import-dapodik')) {
                    return ['import_guru_wali_dapodik', "{$actorName} [{$activeRole}] mengimpor Anggota Guru Wali (Jenis Rombel 18) dari Excel Absensi Dapodik via {$device} — {$outcome}"];
                }
                return ['atur_guru_wali', "{$actorName} [{$activeRole}] mengatur daftar siswa bimbingan Guru Wali via {$device} — {$outcome}"];
            }

            if (str_starts_with($lower, 'admin/ekstrakurikuler/sync-bdc')) {
                return ['sinkron_ekskul_bdc', "{$actorName} [{$activeRole}] menarik data Ekstrakurikuler (Pembina & Anggota) dari BENLUTU DATA CENTER via {$device} — {$outcome}"];
            }

            if (str_starts_with($lower, 'gtk/sarpras/sync-bdc')) {
                return ['sinkron_sarpras_bdc', "{$actorName} [{$activeRole}] menarik data Sarana, Prasarana & Profil Pelengkap dari BENLUTU DATA CENTER via {$device} — {$outcome}"];
            }

            if (str_starts_with($lower, 'gtk/guru-wali')) {
                return ['bimbingan_guru_wali', "{$actorName} [{$activeRole}] mencatat/memperbarui pembinaan Siswa Bimbingan (Guru Wali) via {$device} — {$outcome}"];
            }

            if (str_starts_with($lower, 'admin/utility/dapodik') || $lower === 'admin/utility/sync_classes') {
                if (str_contains($lower, 'bdc-pull')) {
                    $mode = strtolower((string) $request->input('action_mode', 'commit')) === 'preview' ? 'Simulasi Preview' : 'Tarik & Simpan';
                    $entList = is_array($request->input('entities')) ? implode(', ', $request->input('entities')) : 'semua';
                    return ['sinkron_bdc', "{$actorName} [{$activeRole}] menjalankan {$mode} BENLUTU DATA CENTER ({$entList}) via {$device} — {$outcome}"];
                }
                if (str_contains($lower, 'bdc-config')) {
                    return ['konfigurasi_bdc', "{$actorName} [{$activeRole}] menyimpan pengaturan koneksi API BENLUTU DATA CENTER via {$device} — {$outcome}"];
                }
                if (str_contains($lower, 'bdc-test')) {
                    return ['tes_koneksi_bdc', "{$actorName} [{$activeRole}] menguji koneksi API BENLUTU DATA CENTER via {$device} — {$outcome}"];
                }
                if ($lower === 'admin/utility/sync_classes') {
                    return ['sinkron_rombel_dapodik', "{$actorName} [{$activeRole}] menjalankan sinkronisasi otomatis Rombel & Siswa via {$device} — {$outcome}"];
                }
                return ['import_dapodik_excel', "{$actorName} [{$activeRole}] mengimpor data Dapodik melalui Excel manual via {$device} — {$outcome}"];
            }

            if ($lower === 'admin/utility/mobile-app') {
                $vName = trim((string) $request->input('version_name', ''));
                $vCode = trim((string) $request->input('version_code', ''));
                $vLabel = $vName !== '' ? " v{$vName}" . ($vCode !== '' ? " (Build #{$vCode})" : '') : '';
                return ['rilis_apk_android', "{$actorName} [{$activeRole}] mempublikasikan/memperbarui rilis Aplikasi Android APK{$vLabel} via {$device} — {$outcome}"];
            }

            if (str_starts_with($lower, 'admin/utility/')) {
                if ($lower === 'admin/utility/save' && ($request->has('video_guides') || $request->input('tab') === 'video')) {
                    return ['kelola_video_panduan', "{$actorName} [{$activeRole}] memperbarui daftar Video Panduan YouTube portal via {$device} — {$outcome}"];
                }
                if ($lower === 'admin/utility/clear_cache') {
                    return ['bersihkan_cache_sistem', "{$actorName} [{$activeRole}] membersihkan cache sistem & view via {$device} — {$outcome}"];
                }
                if ($lower === 'admin/utility/maintenance') {
                    return ['ubah_mode_maintenance', "{$actorName} [{$activeRole}] mengubah status Mode Pemeliharaan (Maintenance) via {$device} — {$outcome}"];
                }
                return ['ubah_pengaturan_sistem', "{$actorName} [{$activeRole}] memperbarui pengaturan Utility Sistem (/{$path}) via {$device} — {$outcome}"];
            }

            if (str_starts_with($lower, 'admin/kelulusan')) {
                return ['kelola_kelulusan', "{$actorName} [{$activeRole}] memperbarui data Kelulusan / SKL siswa via {$device} — {$outcome}"];
            }

            if (str_starts_with($lower, 'chat') || str_starts_with($lower, 'api/v1/chat')) {
                if (str_contains($lower, 'read') || str_contains($lower, 'typing')) {
                    return ['chat_status', "{$actorName} [{$activeRole}] membaca percakapan chat via {$device}"];
                }
                $hasAttach = $request->hasFile('attachment') || $request->hasFile('file');
                return ['kirim_pesan_chat', "{$actorName} [{$activeRole}] mengirim pesan" . ($hasAttach ? ' + lampiran' : '') . " di ruang Chat via {$device} — {$outcome}"];
            }

            if (str_starts_with($lower, 'switch-role')) {
                $target = trim((string) Str::after($lower, 'switch-role/'));
                return ['ganti_peran', "{$actorName} beralih peran aktif ke " . strtoupper($target ?: '-') . " via {$device} — {$outcome}"];
            }

            $prefix = str_starts_with($lower, 'admin') ? 'aksi_admin' : (str_starts_with($lower, 'siswa') ? 'aksi_siswa' : 'aksi_gtk');
            return [$prefix, "{$actorName} [{$activeRole}] melakukan aksi {$method} ke /{$path} via {$device} — {$outcome}"];
        }

        // --- GET Page Visits ---
        $visitMap = [
            'app' => ['buka_beranda_apk', 'Membuka Beranda APK'],
            'app/menu' => ['buka_menu_apk', 'Membuka Daftar Menu APK'],
            'app/pesan' => ['buka_notifikasi_apk', 'Membuka Tab Pesan & Notifikasi APK'],
            'app/profil' => ['buka_profil_apk', 'Membuka Tab Profil Saya di APK'],
            'app/informasi' => ['buka_informasi_apk', 'Membuka Berita, Pengumuman & Agenda Sekolah'],
            'siswa/dashboard' => ['buka_dashboard_siswa', 'Membuka Dashboard Portal Siswa'],
            'siswa/absensi' => ['buka_absensi_siswa', 'Membuka Halaman Absensi Siswa'],
            'siswa/jadwal' => ['lihat_jadwal_siswa', 'Melihat Jadwal Pelajaran Siswa'],
            'siswa/materi' => ['akses_materi_siswa', 'Membuka Daftar Materi Belajar'],
            'siswa/nilai' => ['lihat_nilai_siswa', 'Melihat Nilai Asesmen & Progres Belajar'],
            'siswa/bimbingan' => ['lihat_bimbingan_siswa', 'Melihat Catatan Bimbingan Guru Wali & BK'],
            'siswa/ekstrakurikuler' => ['lihat_ekskul_siswa', 'Melihat Daftar Ekstrakurikuler Saya'],
            'siswa/profil' => ['buka_edit_profil_siswa', 'Membuka Halaman Edit Biodata & Foto Siswa'],
            'siswa/activity_log' => ['lihat_aktivitas_siswa', 'Melihat Riwayat Aktivitas Pribadi Siswa'],
            'siswa/aktivitas' => ['lihat_aktivitas_siswa', 'Melihat Riwayat Aktivitas Pribadi Siswa'],
            'siswa/ganti-password' => ['buka_ganti_password_siswa', 'Membuka Halaman Wajib Ganti Password NISN'],
            'siswa/kelulusan' => ['buka_kelulusan_siswa', 'Membuka Info Pengumuman Kelulusan'],
            'siswa/skl' => ['buka_skl_siswa', 'Membuka Dokumen SKL'],
            'siswa/e-ijazah' => ['buka_ijazah_siswa', 'Membuka Dokumen E-Ijazah'],
            'gtk/dashboard' => ['buka_dashboard_gtk', 'Membuka Dashboard Portal GTK'],
            'gtk/absensi' => ['buka_absensi_gtk', 'Membuka Halaman Absensi GTK'],
            'gtk/profile' => ['buka_profil_gtk', 'Membuka Halaman Profil & Dapodik GTK'],
            'gtk/activity_log' => ['lihat_aktivitas_gtk', 'Melihat Riwayat Aktivitas Pribadi GTK'],
            'gtk/aktivitas' => ['lihat_aktivitas_gtk', 'Melihat Riwayat Aktivitas Pribadi GTK'],
            'app/aktivitas' => ['lihat_aktivitas_saya', 'Melihat Riwayat Aktivitas Akun Saya'],
            'gtk/wajah_mandiri' => ['buka_daftar_wajah_gtk', 'Membuka Pendaftaran Wajah Mandiri GTK'],
            'gtk/materi' => ['buka_materi_gtk', 'Membuka Modul Materi Belajar GTK'],
            'gtk/jurnal' => ['buka_jurnal_gtk', 'Membuka Modul Jurnal Mengajar GTK'],
            'gtk/jadwal' => ['lihat_jadwal_gtk', 'Melihat Jadwal Mengajar GTK'],
            'gtk/erapor-nilai' => ['buka_erapor_nilai', 'Membuka Pengolahan Nilai & e-Rapor (GTK)'],
            'gtk/remedial' => ['buka_remedial', 'Membuka Modul Remedial & Pengayaan'],
            'gtk/guru-wali' => ['buka_guru_wali_gtk', 'Membuka Daftar Siswa Bimbingan (Guru Wali)'],
            'gtk/sarpras' => ['buka_sarpras_gtk', 'Membuka Dashboard Sarana, Prasarana & Data Pelengkap'],
            'admin/erapor-nilai' => ['buka_erapor_nilai', 'Membuka Pengolahan Nilai & e-Rapor (Admin)'],
            'admin/master/guru_wali' => ['buka_master_guru_wali', 'Membuka Manajemen Guru Wali'],
            'admin/utility/dapodik' => ['buka_sinkron_dapodik', 'Membuka Halaman Sinkronisasi Dapodik & BDC'],
            'admin/utility' => ['buka_utility_sistem', 'Membuka Utility, Rilis APK & Video Panduan'],
            'admin/kelulusan' => ['buka_kelulusan', 'Membuka Manajemen Kelulusan & SKL'],
            'chat' => ['buka_chat', 'Membuka Ruang Chat Sekolah'],
            'notifications' => ['buka_notifikasi', 'Membuka Pusat Pemberitahuan'],
            'profile' => ['buka_profil_akun', 'Membuka Halaman Profil Akun'],
        ];

        if (str_contains($lower, 'erapor-nilai/') && (str_contains($lower, 'export-excel') || str_contains($lower, 'download-template'))) {
            $jenis = str_contains($lower, '/tp/') ? 'Template TP e-Rapor' : (str_contains($lower, 'download-template') ? 'Template Nilai Harian' : 'Nilai e-Rapor Resmi');
            return ['ekspor_erapor', "{$actorName} [{$activeRole}] mengunduh/ekspor {$jenis} via {$device}"];
        }

        if (isset($visitMap[$lower])) {
            [$act, $label] = $visitMap[$lower];
            return [$act, "{$actorName} [{$activeRole}] {$label} via {$device}"];
        }

        if (str_starts_with($lower, 'siswa/materi/')) {
            return ['baca_materi_siswa', "{$actorName} membuka detail materi (/{$path}) via {$device}"];
        }
        if (str_starts_with($lower, 'gtk/')) {
            $seg = Str::headline((string) Str::of($lower)->after('gtk/')->before('/'));
            return ['kunjungan_gtk', "{$actorName} [{$activeRole}] mengakses modul GTK {$seg} (/{$path}) via {$device}"];
        }
        if (str_starts_with($lower, 'siswa/')) {
            $seg = Str::headline((string) Str::of($lower)->after('siswa/')->before('/'));
            return ['kunjungan_siswa', "{$actorName} mengakses menu Siswa {$seg} (/{$path}) via {$device}"];
        }

        return ['kunjungan_halaman', "{$actorName} [{$activeRole}] mengakses /{$path} via {$device}"];
    }

    private static function extractSafeInputSummary(Request $request): array
    {
        $raw = $request->except([
            '_token', '_method', 'password', 'password_confirmation',
            'current_password', 'new_password', 'new_password_confirmation',
            'face_descriptor', 'descriptor', 'foto_base64', 'selfie_base64', 'image_base64',
        ]);

        return self::sanitizeArray($raw);
    }

    private static function sanitizeArray(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            $keyStr = (string) $k;
            if (preg_match('/(password|secret|token|descriptor|base64)/i', $keyStr)) {
                continue;
            }
            if ($v instanceof UploadedFile) {
                $out[$keyStr] = '[file: ' . $v->getClientOriginalName() . ']';
            } elseif (is_array($v)) {
                $sub = self::sanitizeArray(array_slice($v, 0, 15, true));
                if (!empty($sub)) {
                    $out[$keyStr] = $sub;
                }
            } elseif (is_scalar($v) && $v !== '') {
                $str = (string) $v;
                if (str_starts_with($str, 'data:image/') || strlen($str) > 300) {
                    $out[$keyStr] = Str::limit($str, 100, '... (' . strlen($str) . ' chars)');
                } else {
                    $out[$keyStr] = $str;
                }
            }
            if (count($out) >= 15) {
                break;
            }
        }
        return $out;
    }

    private static function extractUploadedFileNames(Request $request): array
    {
        $names = [];
        foreach ($request->allFiles() as $field => $file) {
            if (is_array($file)) {
                foreach ($file as $f) {
                    if ($f instanceof UploadedFile) {
                        $names[$field][] = $f->getClientOriginalName();
                    }
                }
            } elseif ($file instanceof UploadedFile) {
                $names[$field] = $file->getClientOriginalName();
            }
        }
        return $names;
    }
}
