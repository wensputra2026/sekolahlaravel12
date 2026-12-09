<?php

namespace App\Http\Controllers;

use App\Services\AbsensiService;
use App\Services\MobileAppService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MobileAppController extends Controller
{
    public function __construct(
        private readonly MobileAppService $mobileAppService,
        private readonly AbsensiService $absensiService
    ) {
    }

    /**
     * Public JSON endpoint polled by the Android APK on startup to check for updates.
     */
    public function version(): JsonResponse
    {
        $info = $this->mobileAppService->getReleaseInfo();

        return response()->json([
            'app_name' => 'Portal SMA Negeri Benlutu',
            'version_code' => $info['version_code'],
            'version_name' => $info['version_name'],
            'has_apk' => $info['has_apk'],
            'apk_url' => $info['apk_url'],
            'file_size_bytes' => $info['file_size_bytes'],
            'file_size_human' => $info['file_size_human'],
            'sha256' => $info['sha256'],
            'force_update' => $info['force_update'],
            'changelog' => $info['changelog'],
            'updated_at' => $info['updated_at'],
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    /**
     * Public landing page for downloading the Android APK or installing PWA on iOS.
     */
    public function downloadPage(Request $request)
    {
        $info = $this->mobileAppService->getReleaseInfo();

        return view('public.download-apk', [
            'title' => 'Unduh Aplikasi Mobile',
            'apk' => $info,
            'fromMobileGate' => $request->query('from') === 'mobile',
        ]);
    }

    /**
     * Smart mobile/tablet launcher for GTK & Siswa:
     * - If SMAN BENLUTU MOBILE APK is already installed -> automatically opens native APK via Android Intent / URI scheme.
     * - If APK is not yet installed -> automatically falls back to `/download-apk` to install the APK.
     */
    public function launchMobile(Request $request)
    {
        if (is_native_mobile_app($request)) {
            return auth()->check()
                ? redirect()->route('mobile.home')
                : redirect()->route('signin');
        }
        $ua = (string) $request->userAgent();

        $info = $this->mobileAppService->getReleaseInfo();
        $rawNext = trim((string) $request->query('next', 'app'));
        $cleanNext = ltrim($rawNext, '/');
        if ($cleanNext === '' || str_starts_with($cleanNext, 'http://') || str_starts_with($cleanNext, 'https://') || str_contains($cleanNext, '..')) {
            $cleanNext = 'app';
        }

        $isIos = (bool) preg_match('/iphone|ipad|ipod/i', $ua);
        $isAndroid = (bool) preg_match('/android/i', $ua);
        $fallbackUrl = route('public.download_apk', ['from' => 'mobile']);
        $androidIntentUrl = 'intent://open/' . $cleanNext
            . '#Intent;scheme=smanben;package=com.smanbenlutu.portal;'
            . 'S.browser_fallback_url=' . rawurlencode($fallbackUrl) . ';end';
        $customSchemeUrl = 'smanben://open/' . $cleanNext;

        return view('public.launch-mobile', [
            'title' => 'Buka SMAN BENLUTU MOBILE',
            'apk' => $info,
            'isAndroid' => $isAndroid,
            'isIos' => $isIos,
            'androidIntentUrl' => $androidIntentUrl,
            'customSchemeUrl' => $customSchemeUrl,
            'fallbackUrl' => $fallbackUrl,
            'targetPath' => '/' . $cleanNext,
        ]);
    }

    /**
     * Stream the latest uploaded .apk file with Android-safe headers.
     */
    public function downloadFile(): BinaryFileResponse
    {
        $info = $this->mobileAppService->getReleaseInfo();
        if (!$info['has_apk'] || !is_file($info['abs_path'])) {
            abort(404, 'File APK belum tersedia. Silakan unggah terlebih dahulu di Panel Admin -> Utility & Settings.');
        }

        $downloadName = 'SMAN-Benlutu-v' . $info['version_name'] . '.apk';

        return response()->download($info['abs_path'], $downloadName, [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Real-time notification feed polled by the Android APK (foreground 30s & background WorkManager).
     */
    public function pollNotifications(Request $request): JsonResponse
    {
        $user = auth()->user();
        if (!$user) {
            return response()->json([
                'authenticated' => false,
                'notifications' => [],
            ], 200, ['Cache-Control' => 'no-store, no-cache, must-revalidate']);
        }

        // Foreground WebView/browser heartbeat marks user online for Chat indicators (without triggering from background service polls)
        if ($request->boolean('fg') && is_chat_enabled()) {
            app(\App\Services\ChatService::class)->touchPresence($user);
        }

        $now = Carbon::now();
        $today = $now->format('Y-m-d');
        $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 0 => 'Minggu'];
        $hariIni = $hariMap[$now->dayOfWeek] ?? 'Minggu';
        $items = [];

        try {
            // 1. Pengingat Jadwal Mengajar (GTK) & Jadwal Pelajaran (Siswa) 15 menit sebelum mulai (Senin-Jumat)
            $activeTa = official_school_year();
            if (!in_array($hariIni, ['Sabtu', 'Minggu'], true) && !empty($user->id_gtk) && Schema::hasTable('jadwal_pelajaran') && Schema::hasTable('guru_mapel')) {
                $schedules = DB::table('jadwal_pelajaran as jp')
                    ->join('guru_mapel as gm', 'gm.id', '=', 'jp.guru_mapel_id')
                    ->join('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                    ->join('kelas', 'kelas.id', '=', 'gm.kelas_id')
                    ->where('gm.gtk_id', $user->id_gtk)
                    ->when($activeTa && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $activeTa->id))
                    ->where('jp.hari', $hariIni)
                    ->where('jp.jam_mulai', '>=', $now->format('H:i:s'))
                    ->where('jp.jam_mulai', '<=', $now->copy()->addMinutes(15)->format('H:i:s'))
                    ->select('jp.id', 'jp.jam_mulai', 'jp.jam_selesai', 'mp.nama as mapel', 'kelas.nama as kelas')
                    ->get();

                foreach ($schedules as $sc) {
                    $mulai = substr((string) $sc->jam_mulai, 0, 5);
                    $selesai = substr((string) $sc->jam_selesai, 0, 5);
                    $items[] = [
                        'id' => "sched_{$today}_{$sc->id}",
                        'title' => 'Pengingat Jadwal Mengajar',
                        'body' => "{$sc->mapel} di kelas {$sc->kelas} dimulai pukul {$mulai}–{$selesai}. Mohon bersiap masuk kelas.",
                        'url' => '/gtk/jadwal',
                    ];
                }
            }

            if (!in_array($hariIni, ['Sabtu', 'Minggu'], true) && $user->isSiswa() && Schema::hasTable('jadwal_pelajaran') && Schema::hasTable('guru_mapel')) {
                $activeSiswaSched = \App\Services\PhotoSyncService::resolveActiveSiswaForUser($user);
                if ($activeSiswaSched && !empty($activeSiswaSched->id_kelas)) {
                    $siswaScheds = DB::table('jadwal_pelajaran as jp')
                        ->join('guru_mapel as gm', 'gm.id', '=', 'jp.guru_mapel_id')
                        ->join('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
                        ->leftJoin('gtk', 'gtk.id', '=', 'gm.gtk_id')
                        ->where('gm.kelas_id', $activeSiswaSched->id_kelas)
                        ->when($activeTa && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $activeTa->id))
                        ->where('jp.hari', $hariIni)
                        ->where('jp.jam_mulai', '>=', $now->format('H:i:s'))
                        ->where('jp.jam_mulai', '<=', $now->copy()->addMinutes(15)->format('H:i:s'))
                        ->select('jp.id', 'jp.jam_mulai', 'jp.jam_selesai', 'mp.nama as mapel', 'gtk.nama as guru')
                        ->get();

                    foreach ($siswaScheds as $sc) {
                        $mulai = substr((string) $sc->jam_mulai, 0, 5);
                        $selesai = substr((string) $sc->jam_selesai, 0, 5);
                        $items[] = [
                            'id' => "siswa_sched_{$today}_{$sc->id}",
                            'title' => 'Jadwal Pelajaran Segera Dimulai',
                            'body' => "{$sc->mapel} pukul {$mulai}–{$selesai}" . (!empty($sc->guru) ? " bersama {$sc->guru}" : '') . '.',
                            'url' => '/siswa/jadwal',
                        ];
                    }
                }
            }

            // 2. Pengingat Belum Absen Masuk & Pulang (Senin-Jumat)
            if (!in_array($hariIni, ['Sabtu', 'Minggu'], true) && Schema::hasTable('absensi')) {
                $absSettings = $this->absensiService->getSettings();
                $jamMulai = substr((string) ($absSettings->jam_masuk_mulai ?? '06:30:00'), 0, 5);
                $jamPulang = substr((string) ($absSettings->jam_pulang_mulai ?? '13:00:00'), 0, 5);
                $hmNow = $now->format('H:i');

                $activeSiswaAbs = $user->isSiswa() ? \App\Services\PhotoSyncService::resolveActiveSiswaForUser($user) : null;
                $siswaAbsId = $activeSiswaAbs?->id ?: ($user->id_siswa ?? null);

                if ($hmNow >= $jamMulai && $hmNow <= '11:30') {
                    if ($user->isSiswa() && !empty($siswaAbsId)) {
                        $done = DB::table('absensi')->where('tanggal', $today)->where('id_siswa', $siswaAbsId)->exists();
                        if (!$done) {
                            $items[] = [
                                'id' => "absen_siswa_{$today}_{$user->id}",
                                'title' => 'Pengingat Absensi Masuk',
                                'body' => 'Anda belum tercatat absen masuk hari ini. Ketuk untuk melakukan absensi sekarang.',
                                'url' => '/siswa/absensi',
                            ];
                        }
                    } elseif ($user->isGtk() && !empty($user->id_gtk)) {
                        $done = DB::table('absensi')->where('tanggal', $today)->where('id_gtk', $user->id_gtk)->exists();
                        $isDl = Schema::hasTable('dinas_luar')
                            && DB::table('dinas_luar')
                                ->where('id_gtk', $user->id_gtk)
                                ->where('tanggal_mulai', '<=', $today)
                                ->where('tanggal_selesai', '>=', $today)
                                ->exists();
                        if (!$done && !$isDl) {
                            $items[] = [
                                'id' => "absen_gtk_{$today}_{$user->id}",
                                'title' => 'Pengingat Absensi GTK',
                                'body' => 'Anda belum melakukan absensi masuk hari ini. Ketuk untuk membuka halaman absensi.',
                                'url' => '/gtk/absensi',
                            ];
                        }
                    }
                } elseif ($hmNow >= $jamPulang) {
                    if ($user->isSiswa() && !empty($siswaAbsId)) {
                        $hasMasuk = DB::table('absensi')->where('tanggal', $today)->where('id_siswa', $siswaAbsId)->where('jenis', 'Masuk')->exists();
                        $hasPulang = DB::table('absensi')->where('tanggal', $today)->where('id_siswa', $siswaAbsId)->where('jenis', 'Pulang')->exists();
                        if ($hasMasuk && !$hasPulang) {
                            $items[] = [
                                'id' => "absen_pulang_siswa_{$today}_{$user->id}",
                                'title' => 'Pengingat Absen Pulang',
                                'body' => 'Sudah memasuki waktu pulang sekolah. Ketuk untuk mencatat absen pulang.',
                                'url' => '/siswa/absensi',
                            ];
                        }
                    } elseif ($user->isGtk() && !empty($user->id_gtk)) {
                        $hasMasuk = DB::table('absensi')->where('tanggal', $today)->where('id_gtk', $user->id_gtk)->where('jenis', 'Masuk')->exists();
                        $hasPulang = DB::table('absensi')->where('tanggal', $today)->where('id_gtk', $user->id_gtk)->where('jenis', 'Pulang')->exists();
                        $isDl = Schema::hasTable('dinas_luar')
                            && DB::table('dinas_luar')
                                ->where('id_gtk', $user->id_gtk)
                                ->where('tanggal_mulai', '<=', $today)
                                ->where('tanggal_selesai', '>=', $today)
                                ->exists();
                        if ($hasMasuk && !$hasPulang && !$isDl) {
                            $items[] = [
                                'id' => "absen_pulang_gtk_{$today}_{$user->id}",
                                'title' => 'Pengingat Absen Pulang GTK',
                                'body' => 'Jam kerja hari ini memasuki waktu pulang. Jangan lupa absen pulang.',
                                'url' => '/gtk/absensi',
                            ];
                        }
                    }
                }
            }

            // 3. Pengumuman Sekolah Terbaru (24 jam terakhir)
            if (Schema::hasTable('posts')) {
                $recentAnnouncements = DB::table('posts')
                    ->where('type', 'pengumuman')
                    ->where('status', 'Publish')
                    ->where('created_at', '>=', $now->copy()->subHours(24)->format('Y-m-d H:i:s'))
                    ->orderByDesc('id')
                    ->limit(3)
                    ->get(['id', 'title', 'slug']);

                foreach ($recentAnnouncements as $ann) {
                    $items[] = [
                        'id' => "pengumuman_{$ann->id}",
                        'title' => 'Pengumuman Sekolah Terbaru',
                        'body' => (string) $ann->title,
                        'url' => '/pengumuman/' . $ann->slug,
                    ];
                }
            }

            // 4. Notifikasi Persetujuan Pending untuk Admin (izin/sakit atau perubahan data)
            if ($user->isAdmin() && Schema::hasTable('absensi')) {
                $pendingIzin = DB::table('absensi')
                    ->where('tanggal', $today)
                    ->where('status_konfirmasi', 'Menunggu')
                    ->count();
                if ($pendingIzin > 0) {
                    $items[] = [
                        'id' => "pending_izin_{$today}_{$pendingIzin}",
                        'title' => 'Pengajuan Izin/Sakit Menunggu',
                        'body' => "Terdapat {$pendingIzin} pengajuan izin/sakit hari ini yang menunggu konfirmasi.",
                        'url' => '/admin/absensi/logs',
                    ];
                }
            }
            // 5. Pesan Chat Internal Belum Dibaca (TailAdmin Chat Web & APK — only when Chat enabled)
            if (is_chat_enabled()) {
                $chatUnread = app(\App\Services\ChatService::class)->unreadNotificationsFor($user, 10);
                foreach ($chatUnread['items'] as $chatNotif) {
                    $items[] = $chatNotif;
                }
            }
        } catch (\Throwable $e) {
            // Keep endpoint resilient
        }

        // Sync with central user_notifications table so read state on Web & APK is unified
        $unreadItems = $items;
        $unreadCount = count($items);
        try {
            if (Schema::hasTable('user_notifications') && !empty($items)) {
                $syncRows = [];
                $keys = [];
                foreach ($items as $it) {
                    $k = (string) ($it['id'] ?? '');
                    if ($k === '') continue;
                    $keys[] = $k;
                    $syncRows[] = [
                        'user_id' => (int) $user->id,
                        'notif_key' => $k,
                        'type' => 'info',
                        'tag' => 'Mobile',
                        'title' => mb_substr((string) ($it['title'] ?? 'Notifikasi'), 0, 255),
                        'body' => (string) ($it['body'] ?? ''),
                        'url' => (string) ($it['url'] ?? '/app'),
                        'is_read' => false,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                if (!empty($syncRows)) {
                    DB::table('user_notifications')->insertOrIgnore($syncRows);
                    $readKeys = DB::table('user_notifications')
                        ->where('user_id', (int) $user->id)
                        ->whereIn('notif_key', $keys)
                        ->where('is_read', true)
                        ->pluck('notif_key')
                        ->all();
                    $unreadItems = array_values(array_filter($items, fn ($it) => !in_array((string) ($it['id'] ?? ''), $readKeys, true)));
                }
                $unreadCount = DB::table('user_notifications')
                    ->where('user_id', (int) $user->id)
                    ->where('is_read', false)
                    ->count();
            }
        } catch (\Throwable) {
        }

        return response()->json([
            'authenticated' => true,
            'server_time' => $now->format('Y-m-d H:i:s'),
            'unread_count' => $unreadCount,
            'notifications' => $unreadItems,
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }
}
