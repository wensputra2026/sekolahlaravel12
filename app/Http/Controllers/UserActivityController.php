<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UserActivityController extends Controller
{
    /**
     * Strictly self-scoped activity log for the currently authenticated GTK or Siswa user.
     * Never accepts user_id/role overrides from query parameters so activities never mix between accounts.
     */
    public function index(Request $request, ?string $portal = null)
    {
        /** @var User|null $user */
        $user = auth()->user();
        if (!$user || !(int) $user->id) {
            abort(403, 'Silakan login terlebih dahulu untuk melihat riwayat aktivitas Anda.');
        }

        $userId = (int) $user->id;
        $isSiswaPortal = $portal === 'siswa' || ($portal === null && $user->isSiswa());
        $portalType = $isSiswaPortal ? 'siswa' : 'gtk';

        $category = strtolower(trim((string) $request->input('category', '')));
        $device = strtolower(trim((string) $request->input('device', '')));
        if (!in_array($device, ['', 'apk', 'web'], true)) {
            $device = '';
        }

        $date = trim((string) $request->input('date', ''));
        if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = '';
        }

        $keyword = trim((string) $request->input('keyword', ''));
        $perPage = (int) $request->input('per_page', 25);
        if (!in_array($perPage, [15, 25, 50], true)) {
            $perPage = 25;
        }

        $stats = [
            'total_all' => 0,
            'today_total' => 0,
            'apk_total' => 0,
            'web_total' => 0,
        ];

        if (!Schema::hasTable('activity_logs')) {
            $logs = new LengthAwarePaginator([], 0, $perPage, 1, ['path' => $request->url()]);
        } else {
            // Strictly bound to auth()->id() — unconditional WHERE user_id = $userId
            $selfBase = DB::table('activity_logs')->where('activity_logs.user_id', $userId);

            $stats['total_all'] = (clone $selfBase)->count();
            $stats['today_total'] = (clone $selfBase)->whereDate('activity_logs.created_at', now()->toDateString())->count();
            $stats['apk_total'] = (clone $selfBase)->where('activity_logs.description', 'like', '%APK Android%')->count();
            $stats['web_total'] = (clone $selfBase)
                ->where(function ($q) {
                    $q->where('activity_logs.description', 'not like', '%APK Android%')
                        ->where('activity_logs.description', 'not like', '%"device":"System"%');
                })
                ->count();

            $query = DB::table('activity_logs')
                ->where('activity_logs.user_id', $userId);

            if ($category !== '') {
                match ($category) {
                    'auth' => $query->whereIn('activity_logs.action', ['login', 'logout']),
                    'absensi' => $query->where('activity_logs.action', 'like', '%absensi%'),
                    'profil' => $query->where(function ($q) {
                        $q->where('activity_logs.action', 'like', '%profil%')
                            ->orWhere('activity_logs.action', 'like', '%foto%')
                            ->orWhere('activity_logs.action', 'like', '%password%')
                            ->orWhere('activity_logs.action', 'like', '%wajah%')
                            ->orWhere('activity_logs.action', 'like', '%akun%');
                    }),
                    'pembelajaran' => $query->where(function ($q) {
                        $q->where('activity_logs.action', 'like', '%materi%')
                            ->orWhere('activity_logs.action', 'like', '%jurnal%')
                            ->orWhere('activity_logs.action', 'like', '%jadwal%')
                            ->orWhere('activity_logs.action', 'like', '%nilai%')
                            ->orWhere('activity_logs.action', 'like', '%erapor%')
                            ->orWhere('activity_logs.action', 'like', '%tp%')
                            ->orWhere('activity_logs.action', 'like', '%remedial%')
                            ->orWhere('activity_logs.action', 'like', '%skema%')
                            ->orWhere('activity_logs.action', 'like', '%bimbingan%')
                            ->orWhere('activity_logs.action', 'like', '%guru_wali%')
                            ->orWhere('activity_logs.action', 'like', '%ekskul%')
                            ->orWhere('activity_logs.action', 'like', '%kelulusan%')
                            ->orWhere('activity_logs.action', 'like', '%skl%')
                            ->orWhere('activity_logs.action', 'like', '%ijazah%');
                    }),
                    'chat' => $query->where(function ($q) {
                        $q->where('activity_logs.action', 'like', '%chat%')
                            ->orWhere('activity_logs.action', 'like', '%notifikasi%');
                    }),
                    'halaman' => $query->where(function ($q) {
                        $q->where('activity_logs.action', 'like', 'buka_%')
                            ->orWhere('activity_logs.action', 'like', 'lihat_%')
                            ->orWhere('activity_logs.action', 'like', 'kunjungan_%')
                            ->orWhere('activity_logs.action', 'like', 'akses_%')
                            ->orWhere('activity_logs.action', 'like', 'baca_%');
                    }),
                    default => null,
                };
            }

            if ($device === 'apk') {
                $query->where('activity_logs.description', 'like', '%APK Android%');
            } elseif ($device === 'web') {
                $query->where(function ($q) {
                    $q->where('activity_logs.description', 'not like', '%APK Android%')
                        ->where('activity_logs.description', 'not like', '%"device":"System"%');
                });
            }

            if ($date !== '') {
                $query->whereDate('activity_logs.created_at', $date);
            }

            if ($keyword !== '') {
                $query->where(function ($q) use ($keyword) {
                    $q->where('activity_logs.action', 'like', "%{$keyword}%")
                        ->orWhere('activity_logs.description', 'like', "%{$keyword}%")
                        ->orWhere('activity_logs.ip_address', 'like', "%{$keyword}%");
                });
            }

            $logs = $query
                ->orderByDesc('activity_logs.id')
                ->paginate($perPage)
                ->withQueryString();

            foreach ($logs->items() as $item) {
                $parsed = ActivityLogService::parseDescription($item->description ?? '');
                $meta = $parsed['meta'] ?? [];
                $item->clean_description = $parsed['text'];
                $item->meta = $meta;

                $rawDevice = (string) ($meta['device'] ?? '');
                if ($rawDevice === '') {
                    $rawDevice = str_contains((string) ($item->description ?? ''), 'APK Android')
                        ? 'APK Android'
                        : 'Web Browser';
                }
                $item->device_label = $rawDevice;
                $item->is_apk = str_contains($rawDevice, 'APK');
                $item->action_badge = $this->resolveActionBadge((string) $item->action, $meta);
            }
        }

        $activeRoleLabel = $isSiswaPortal
            ? 'Siswa'
            : ucwords(str_replace(['_', '-'], ' ', (string) session('current_role', $user->role ?: 'GTK')));

        $resetUrl = $isSiswaPortal ? route('siswa.activity_log') : route('gtk.activity_log');

        return view('pages.shared.my_activity_log', [
            'title' => $isSiswaPortal ? 'Riwayat Aktivitas Siswa' : 'Riwayat Aktivitas Saya',
            'portalType' => $portalType,
            'user' => $user,
            'activeRoleLabel' => $activeRoleLabel,
            'logs' => $logs,
            'stats' => $stats,
            'selectedCategory' => $category,
            'selectedDevice' => $device,
            'selectedDate' => $date,
            'perPage' => $perPage,
            'keyword' => $keyword,
            'resetUrl' => $resetUrl,
        ]);
    }

    /**
     * Map action key into Indonesian badge label and Tailwind theme tone.
     *
     * @return array{label: string, tone: string}
     */
    private function resolveActionBadge(string $action, array $meta = []): array
    {
        $a = strtolower($action);
        if ($a === 'login') {
            return ['label' => 'Masuk Sistem', 'tone' => 'success'];
        }
        if ($a === 'logout') {
            return ['label' => 'Keluar Sistem', 'tone' => 'gray'];
        }
        if (str_contains($a, 'absensi')) {
            return ['label' => 'Absensi', 'tone' => 'brand'];
        }
        if (str_contains($a, 'password')) {
            return ['label' => 'Kata Sandi', 'tone' => 'warning'];
        }
        if (str_contains($a, 'foto') || str_contains($a, 'profil') || str_contains($a, 'wajah') || str_contains($a, 'akun')) {
            return ['label' => 'Profil & Foto', 'tone' => 'blue'];
        }
        if (str_contains($a, 'guru_wali') || str_contains($a, 'bimbingan')) {
            return ['label' => 'Bimbingan & Wali', 'tone' => 'blue'];
        }
        if (str_contains($a, 'erapor') || str_contains($a, 'remedial') || str_contains($a, 'skema') || str_contains($a, 'tp_')) {
            return ['label' => 'e-Rapor & Nilai', 'tone' => 'brand'];
        }
        if (str_contains($a, 'kelulusan') || str_contains($a, 'skl') || str_contains($a, 'ijazah')) {
            return ['label' => 'Kelulusan', 'tone' => 'success'];
        }
        if (str_contains($a, 'materi') || str_contains($a, 'jurnal') || str_contains($a, 'nilai') || str_contains($a, 'jadwal') || str_contains($a, 'ekskul')) {
            return ['label' => 'Akademik', 'tone' => 'brand'];
        }
        if (str_contains($a, 'chat') || str_contains($a, 'notifikasi')) {
            return ['label' => 'Chat & Pesan', 'tone' => 'success'];
        }
        if (($meta['method'] ?? 'GET') !== 'GET' || str_starts_with($a, 'aksi_')) {
            return ['label' => 'Ubah Data', 'tone' => 'warning'];
        }
        return ['label' => 'Kunjungan', 'tone' => 'gray'];
    }
}
