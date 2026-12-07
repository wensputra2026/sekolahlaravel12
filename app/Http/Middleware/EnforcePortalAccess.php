<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforcePortalAccess
{
    /**
     * Admin endpoints legitimately shared with GTK roles
     * (Wali Kelas, Kurikulum, Kepala Sekolah, Tata Usaha, dan switcher Tahun Ajaran).
     */
    private const GTK_ALLOWED_ADMIN_PATHS = [
        'admin/master/tahun_ajaran/switch',
        'admin/master/siswa/leger_rapor',
        'admin/master/siswa/leger_rapor/*',
        'admin/master/siswa/save_nilai_rapor',
        'admin/master/siswa/download_template_leger/*',
        'admin/master/siswa/import_leger_rapor',
        'admin/master/mata_pelajaran',
        'admin/master/mata_pelajaran/*',
        'admin/monitoring',
        'admin/monitoring/*',
        'admin/absensi/logs',
        'admin/absensi/logs/*',
        'admin/absensi/settings',
        'admin/absensi/settings/*',
        'admin/absensi/wajah',
        'admin/absensi/wajah/*',
        'admin/absensi/confirm/*',
        'admin/absensi/reject/*',
        'admin/absensi/delete/*',
        'admin/absensi/export/*',
        'admin/absensi/rekap*',
        'admin/post/upload_image',
    ];

    /**
     * Admin endpoints shared specifically when GTK is operating in Tata Usaha role.
     */
    private const TU_ALLOWED_ADMIN_PATHS = [
        'admin/master/mata_pelajaran',
        'admin/master/mata_pelajaran/*',
        'admin/master/jurusan',
        'admin/master/jurusan/*',
        'admin/master/tahun_ajaran',
        'admin/master/tahun_ajaran/*',
        'admin/master/kelas',
        'admin/master/kelas/*',
        'admin/master/jadwal',
        'admin/master/jadwal/*',
        'admin/master/gtk',
        'admin/master/gtk/*',
        'admin/master/siswa',
        'admin/master/siswa/*',
        'admin/master/guru_wali',
        'admin/master/guru_wali/*',
        'admin/alumni',
        'admin/alumni/*',
        'admin/akademik',
        'admin/akademik/*',
        'admin/materi',
        'admin/materi/*',
        'admin/perubahan_data',
        'admin/perubahan_data/*',
        'admin/jurnal',
        'admin/jurnal/*',
        'admin/asesmen',
        'admin/asesmen/*',
        'admin/erapor-nilai',
        'admin/erapor-nilai/*',
        'admin/remedial',
        'admin/remedial/*',
        'admin/kelulusan',
        'admin/kelulusan/*',
    ];

    /**
     * Demo / template UI routes that must not be publicly exposed.
     */
    private const DEMO_ONLY_PATHS = [
        'signup',
        'alerts',
        'avatars',
        'badge',
        'badges',
        'buttons',
        'images',
        'videos',
        'spinners',
        'ui-elements/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $path = ltrim($request->path(), '/');

        // 1. Hide TailAdmin demo/template routes from non-admins (and 404 in production)
        foreach (self::DEMO_ONLY_PATHS as $demoPattern) {
            if ($request->is($demoPattern)) {
                if (app()->isProduction() || !auth()->check() || !auth()->user()?->isAdmin()) {
                    abort(404);
                }
                break;
            }
        }

        // 1b. Explicitly allow public directory GET routes that share prefix names with internal portals
        if ($request->isMethod('GET') && (
            $request->is('gtk', 'siswa', 'siswa/detail/*', 'alumni', 'alumni/detail/*')
        )) {
            return $next($request);
        }

        // 2. Check if route belongs to any protected portal or mobile API
        $isProtected = $request->is(
            'app',
            'app/*',
            'api/v1/*',
            'admin',
            'admin/*',
            'gtk',
            'gtk/*',
            'siswa',
            'siswa/*',
            'profile',
            'profile/*',
            'notifications',
            'notifications/*',
            'chat',
            'chat/*',
            'auth/select_role',
            'switch-role/*',
            'auth/switch-role/*'
        );

        if (!$isProtected) {
            return $next($request);
        }

        // 3. Must be authenticated
        if (!auth()->check()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
            }
            return redirect()->guest(route('signin'))->with('error', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        }

        $user = auth()->user();
        if (strtolower((string) ($user->status ?? 'active')) !== 'active') {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('signin')->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi administrator sekolah.');
        }

        // Track active foreground presence for Chat online indicators regardless of SESSION_DRIVER
        app(\App\Services\ChatService::class)->touchPresence($user);

        // Block direct web browser portal access for Siswa accounts — Siswa must use native APK (Admin & GTK exempt)
        $isRealSiswa = !$user->isAdmin() && strtolower((string) ($user->role ?? '')) === 'siswa';
        if ($isRealSiswa && !is_strict_native_apk($request) && !$request->is('logout', 'auth/logout')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Akses akun Siswa hanya diizinkan melalui aplikasi Android resmi (APK) SMAN Benlutu.',
                ], 403);
            }
            auth()->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }
            return redirect()->route('signin')
                ->with('siswa_apk_only_error', true)
                ->withErrors([
                    'email' => 'Akses akun Siswa hanya dapat dibuka melalui aplikasi Android resmi (APK) SMAN Benlutu, tidak melalui browser web.',
                ]);
        }

        // Enforce mandatory first-login password change for Siswa ONLY (GTK & Admin are exempt)
        $isSiswaRole = strtolower((string) ($user->role ?? '')) === 'siswa';
        $mustChangeSiswaPass = $isSiswaRole && ((bool) ($user->must_change_password ?? false) || (bool) session('must_change_password'));
        if ($mustChangeSiswaPass && !$request->is('siswa/ganti-password', 'logout', 'auth/logout')) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => 'Anda wajib mengganti kata sandi default (NISN) sebelum melanjutkan.',
                    'redirect' => route('siswa.force_password'),
                ], 403);
            }
            return redirect()->route('siswa.force_password');
        }

        // Auto-hydrate role session keys when user is seamlessly restored via persistent Remember-Me cookie (APK / PWA)
        if (!session()->has('current_role') || !session()->has('available_roles') || !session('isLoggedIn')) {
            $availableRoles = $user->getAvailableRoles();
            $defaultRole = $user->isAdmin() ? 'admin' : ($user->isSiswa() ? 'siswa' : 'gtk');
            $cookieRole = \App\Models\User::normalizeRoleSlug((string) $request->cookie('smanben_last_role', ''));
            $allowedSlugs = collect($availableRoles)->pluck('slug')->all();
            $resolvedRole = ($cookieRole !== '' && ($user->isAdmin() || in_array($cookieRole, $allowedSlugs, true)))
                ? $cookieRole
                : $defaultRole;

            session([
                'current_role' => $resolvedRole,
                'available_roles' => $availableRoles,
                'isLoggedIn' => true,
            ]);
        }

        // 4. For GTK & Siswa accessing portal from a Mobile Phone / Tablet web browser (outside native APK/iOS app),
        //    automatically route to Smart APK Launcher (/buka-aplikasi) which opens the installed APK or redirects to /download-apk.
        if (
            !$user->isAdmin()
            && $request->isMethod('GET')
            && !$request->expectsJson()
            && !$request->ajax()
            && $request->is('app', 'app/*', 'gtk', 'gtk/*', 'siswa', 'siswa/*', 'chat', 'chat/*')
            && $this->isMobileOrTabletWebBrowser($request)
        ) {
            return redirect()->route('public.launch_mobile', [
                'next' => ltrim((string) $request->getRequestUri(), '/'),
            ]);
        }

        // 4b. Mobile App UI (/app/*), Chat (/chat/*), and /api/v1/* are shared across all authenticated roles (Admin, GTK, Siswa)
        if ($request->is('app', 'app/*', 'chat', 'chat/*', 'api/v1/*')) {
            return $next($request);
        }

        // 5. Admins (Admin / Superadmin / Operator) can access all portals
        if ($user->isAdmin()) {
            return $next($request);
        }

        $roleLower = strtolower((string) $user->role);
        $isSiswa = ($roleLower === 'siswa');

        // 5. Siswa role restrictions
        if ($isSiswa) {
            if ($request->is('siswa', 'siswa/*', 'profile', 'profile/*', 'notifications', 'notifications/*')) {
                return $next($request);
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses ditolak untuk akun Siswa.'], 403);
            }
            return redirect()->to('/siswa/dashboard')->with('error', 'Anda tidak memiliki hak akses ke halaman tersebut.');
        }

        // 6. GTK / Guru role restrictions
        if ($request->is('admin', 'admin/*')) {
            foreach (self::GTK_ALLOWED_ADMIN_PATHS as $allowedPattern) {
                if ($request->is($allowedPattern)) {
                    return $next($request);
                }
            }

            $activeSubRole = strtolower((string) session('current_role', ''));
            if (in_array($activeSubRole, ['tata-usaha', 'tata_usaha', 'tu'], true)) {
                foreach (self::TU_ALLOWED_ADMIN_PATHS as $tuPattern) {
                    if ($request->is($tuPattern)) {
                        return $next($request);
                    }
                }
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses khusus Administrator.'], 403);
            }
            return redirect()->to('/gtk/dashboard')->with('error', 'Halaman tersebut khusus untuk Administrator.');
        }

        if ($request->is('siswa', 'siswa/*')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Halaman khusus portal Siswa.'], 403);
            }
            return redirect()->to('/gtk/dashboard')->with('error', 'Halaman tersebut khusus untuk portal Siswa.');
        }

        return $next($request);
    }

    /**
     * Detect mobile phones & tablets running a standard web browser (NOT inside SMANBenlutuApp / SMANBenlutuIOS).
     */
    private function isMobileOrTabletWebBrowser(Request $request): bool
    {
        if (is_native_mobile_app($request)) {
            return false;
        }
        $ua = (string) $request->userAgent();
        if ($ua === '') {
            return false;
        }

        return (bool) preg_match('/android|iphone|ipad|ipod|mobile|tablet|silk|playbook|harmonyos|miui|samsungbrowser/i', $ua);
    }
}
