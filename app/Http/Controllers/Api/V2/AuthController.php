<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\MobileMenuRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly MobileMenuRegistry $menuRegistry)
    {
    }

    public function login(Request $request): JsonResponse
    {
        $v = $request->validate([
            'login' => 'required_without:email|string|max:180',
            'email' => 'required_without:login|string|max:180',
            'password' => 'required|string|max:255',
            'device_name' => 'nullable|string|max:120',
            'app_version' => 'nullable|string|max:40',
        ]);

        $loginInput = trim((string) ($v['login'] ?? $v['email'] ?? ''));
        $password = (string) $v['password'];
        $throttleKey = 'api_v2_login:' . Str::lower($loginInput) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            return $this->fail("Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.", 429);
        }

        $user = $this->resolveUserByLoginInput($loginInput);
        $matchedHash = $user ? Hash::check($password, $user->password) : false;
        $matchedLegacyPlain = $user && !$matchedHash && !empty($user->password_plain)
            && hash_equals((string) $user->password_plain, $password);

        // Optional BDC SSO fallback for GTK accounts
        if ((!$user || (!$matchedHash && !$matchedLegacyPlain && !$user->isAdmin() && !$user->isSiswa()))) {
            try {
                $ssoUser = app(\App\Services\BenlutuDataCenterSyncService::class)->verifyGtkSsoAndSync($loginInput, $password);
                if ($ssoUser) {
                    $user = $ssoUser;
                    $matchedHash = true;
                    $matchedLegacyPlain = false;
                }
            } catch (\Throwable) {
            }
        }

        if (!$user || (!$matchedHash && !$matchedLegacyPlain)) {
            RateLimiter::hit($throttleKey, 60);
            ActivityLogService::log(
                'login_gagal_api',
                "Percobaan login API v2 gagal untuk akun {$loginInput}",
                $user,
                $request,
                ['app_version' => $v['app_version'] ?? '2.0.0']
            );
            return $this->fail('Email, Username, NISN, atau kata sandi tidak sesuai.', 401);
        }

        if ($matchedLegacyPlain || !empty($user->password_plain)) {
            try {
                if ($matchedLegacyPlain) {
                    $user->password = Hash::make($password);
                }
                if (Schema::hasColumn('users', 'password_plain')) {
                    $user->password_plain = null;
                }
                $user->save();
            } catch (\Throwable) {
            }
        }

        RateLimiter::clear($throttleKey);

        if (strtolower((string) $user->status) !== 'active') {
            return $this->fail('Akun Anda sedang nonaktif. Hubungi administrator sekolah.', 403);
        }

        $available = $user->getAvailableRoles();
        $defaultRole = $user->isAdmin()
            ? 'admin'
            : ($user->isSiswa() ? 'siswa' : (string) ($available[0]['slug'] ?? 'gtk'));

        $deviceName = Str::limit(trim((string) ($v['device_name'] ?? 'SMANBenlutuMobileV2')), 100, '');

        // Prune duplicate tokens for the same device and cap stale mobile tokens (keep latest 4 + new = max 5)
        try {
            $user->tokens()->where('name', $deviceName)->delete();
            $excessIds = $user->tokens()->orderByDesc('id')->skip(4)->take(50)->pluck('id');
            if ($excessIds->isNotEmpty()) {
                $user->tokens()->whereIn('id', $excessIds)->delete();
            }
        } catch (\Throwable) {
        }

        $expiresAt = Schema::hasColumn('personal_access_tokens', 'expires_at')
            ? now()->addDays(30)
            : null;
        $token = $user->createToken($deviceName, ['mobile:v2'], $expiresAt)->plainTextToken;

        ActivityLogService::log(
            'login',
            "{$user->name} masuk melalui SMAN BENLUTU MOBILE v2.0 ({$deviceName})",
            $user,
            $request,
            ['app_version' => $v['app_version'] ?? '2.0.0']
        );

        return $this->ok([
            'token_type' => 'Bearer',
            'access_token' => $token,
            'user' => $this->formatUserPayload($user, $defaultRole),
            'available_roles' => $this->formatAvailableRoles($available),
            'active_year' => $this->formatActiveYear(),
        ], 'Login berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $activeRole = $this->resolveActiveRole($request, $user);

        return $this->ok([
            'user' => $this->formatUserPayload($user, $activeRole),
            'available_roles' => $this->formatAvailableRoles($user->getAvailableRoles()),
            'active_role' => $activeRole,
            'active_year' => $this->formatActiveYear(),
        ]);
    }

    public function switchRole(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $v = $request->validate([
            'role' => 'required|string|max:50',
        ]);

        $targetRole = User::normalizeRoleSlug((string) $v['role']);
        $available = $user->getAvailableRoles();
        $allowedSlugs = array_column($available, 'slug');

        if (!in_array($targetRole, $allowedSlugs, true)) {
            return $this->fail('Anda tidak memiliki hak akses untuk peran tersebut.', 403);
        }

        ActivityLogService::log(
            'ganti_peran_api',
            "{$user->name} beralih peran aktif ke {$targetRole} via API v2",
            $user,
            $request
        );

        return $this->ok([
            'active_role' => $targetRole,
            'available_roles' => $this->formatAvailableRoles($available),
            'user' => $this->formatUserPayload($user, $targetRole),
        ], 'Peran aktif berhasil diperbarui.');
    }

    /**
     * Issue a short-lived single-use SSO handoff URL so the native Android app
     * can open any full Laravel web module inside its in-app WebView without re-login.
     */
    public function webToken(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $activeRole = $this->resolveActiveRole($request, $user);
        $rawTarget = trim((string) $request->input('redirect', '/app'));
        $safeRedirect = $this->sanitizeRedirectTarget($rawTarget, $request);

        $nonce = Str::random(48);
        Cache::put('mobile_web_sso:' . $nonce, [
            'user_id' => (int) $user->id,
            'role' => $activeRole,
            'redirect' => $safeRedirect,
            'ip' => $request->ip(),
        ], now()->addMinutes(2));

        return $this->ok([
            'sso_url' => url('/mobile-sso/' . $nonce),
            'target_url' => url($safeRedirect),
            'expires_in' => 120,
        ]);
    }

    /**
     * Web-middleware endpoint called by Android WebView to establish a live Laravel session.
     */
    public function consumeWebHandoff(Request $request, string $token): RedirectResponse
    {
        if (!preg_match('/^[A-Za-z0-9]{32,80}$/', $token)) {
            return redirect()->route('signin')->with('error', 'Token jembatan portal tidak valid.');
        }

        $payload = Cache::pull('mobile_web_sso:' . $token);
        if (!is_array($payload) || empty($payload['user_id'])) {
            return redirect()->route('signin')->with('error', 'Sesi jembatan portal sudah kedaluwarsa. Silakan buka ulang menu.');
        }

        $user = User::find((int) $payload['user_id']);
        if (!$user || strtolower((string) $user->status) !== 'active') {
            return redirect()->route('signin')->with('error', 'Akun tidak aktif.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $available = $user->getAvailableRoles();
        $allowedSlugs = array_column($available, 'slug');
        $requestedRole = User::normalizeRoleSlug((string) ($payload['role'] ?? $user->role));
        $finalRole = ($user->isAdmin() || in_array($requestedRole, $allowedSlugs, true))
            ? $requestedRole
            : (string) ($allowedSlugs[0] ?? ($user->isSiswa() ? 'siswa' : 'gtk'));

        session([
            'current_role' => $finalRole,
            'available_roles' => $available,
            'isLoggedIn' => true,
        ]);

        $target = (string) ($payload['redirect'] ?? '/app');

        return redirect($target)
            ->withCookie(cookie('smanben_last_role', $finalRole, 60 * 24 * 30))
            ->withCookie(cookie('smanben_native_app', '1', 60 * 24 * 30));
    }

    public function logout(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $token = $user?->currentAccessToken();
        if ($token) {
            $token->delete();
        }

        ActivityLogService::log('logout', "{$user->name} keluar dari SMAN BENLUTU MOBILE v2.0", $user, $request);

        return $this->ok(null, 'Berhasil keluar.');
    }

    public function formatAvailableRoles(array $roles): array
    {
        return array_values(array_map(function ($r) {
            $slug = (string) ($r['slug'] ?? '');
            $name = (string) ($r['name'] ?? $r['label'] ?? $this->menuRegistry->roleLabel($slug));
            return array_merge($r, [
                'slug' => $slug,
                'name' => $name,
                'label' => $name,
            ]);
        }, $roles));
    }

    public function formatUserPayload(User $user, ?string $activeRole = null): array
    {
        $gtkId = method_exists($user, 'getGtkId') ? $user->getGtkId() : $user->id_gtk;
        $siswaId = method_exists($user, 'getSiswaId') ? $user->getSiswaId() : $user->id_siswa;

        $resolvedRole = $activeRole
            ? User::normalizeRoleSlug($activeRole)
            : ($user->isAdmin() ? 'admin' : ($user->isSiswa() ? 'siswa' : 'gtk'));

        $isGuruWali = $gtkId && Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'guru_wali_id')
            ? DB::table('siswa')->where('guru_wali_id', $gtkId)->where('status', 'Aktif')->exists()
            : false;

        $identityLabel = 'Akun';
        $identityNumber = (string) ($user->email ?: $user->name ?: '-');
        $subDetail = $this->menuRegistry->roleLabel($resolvedRole);
        $needsFaceEnroll = false;

        if ($user->isAdmin()) {
            $identityLabel = 'Akun';
            $identityNumber = (string) ($user->email ?: '-');
            $subDetail = $user->isSuperAdmin() ? 'Super Administrator' : ($user->isOperator() ? 'Operator Sekolah' : 'Administrator');
        } elseif ($user->isSiswa() && $siswaId && Schema::hasTable('siswa')) {
            $identityLabel = 'NISN';
            $siswa = DB::table('siswa')
                ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                ->where('siswa.id', $siswaId)
                ->select('siswa.*', 'kelas.nama as nama_kelas')
                ->first();
            $identityNumber = (string) ($siswa?->nisn ?: ($siswa?->nipd ?: '-'));
            if (!empty($siswa?->nama_kelas)) {
                $subDetail = 'Siswa • Kelas ' . $siswa->nama_kelas;
            }
            $needsFaceEnroll = Schema::hasColumn('siswa', 'face_descriptor') && empty($siswa?->face_descriptor);
        } elseif ($gtkId && Schema::hasTable('gtk')) {
            $identityLabel = 'NIP / NUPTK';
            $gtk = DB::table('gtk')->where('id', $gtkId)->first();
            $identityNumber = (string) (($gtk->nip ?? null) ?: (($gtk->nuptk ?? null) ?: '-'));
            $pos = ($gtk->jabatan ?? null) ?: ($gtk->jenis_ptk ?? null);
            if (!empty($pos)) {
                $subDetail = (string) $pos;
            }
            $needsFaceEnroll = Schema::hasColumn('gtk', 'face_descriptor') && empty($gtk?->face_descriptor);
        }

        $avatarUrl = (string) ($user->avatar_url ?? '');
        if ($avatarUrl !== '' && !str_starts_with($avatarUrl, 'http://') && !str_starts_with($avatarUrl, 'https://')) {
            $avatarUrl = url($avatarUrl);
        }

        return [
            'id' => (int) $user->id,
            'name' => (string) ($user->full_name ?: $user->name),
            'email' => (string) ($user->email ?? ''),
            'role' => (string) $user->role,
            'active_role' => $resolvedRole,
            'role_label' => $this->menuRegistry->roleLabel($resolvedRole),
            'identity_label' => $identityLabel,
            'identity_number' => $identityNumber,
            'sub_detail' => $subDetail,
            'avatar_url' => $avatarUrl !== '' ? $avatarUrl : null,
            'id_gtk' => $gtkId ? (int) $gtkId : null,
            'id_siswa' => $siswaId ? (int) $siswaId : null,
            'is_guru_wali' => $isGuruWali,
            'needs_face_enroll' => $needsFaceEnroll,
            'must_change_password' => (bool) ($user->must_change_password ?? false),
        ];
    }

    public function resolveActiveRole(Request $request, User $user): string
    {
        $available = $user->getAvailableRoles();
        $allowedSlugs = array_column($available, 'slug');
        $rawHeader = (string) ($request->header('X-Active-Role') ?: '');
        if ($rawHeader !== '') {
            $candidate = User::normalizeRoleSlug($rawHeader);
            if ($user->isAdmin() && $candidate === 'admin') {
                return 'admin';
            }
            if (in_array($candidate, $allowedSlugs, true)) {
                return $candidate;
            }
        }
        return $user->isAdmin()
            ? 'admin'
            : ($user->isSiswa() ? 'siswa' : (string) ($allowedSlugs[0] ?? 'gtk'));
    }

    private function sanitizeRedirectTarget(string $rawTarget, Request $request): string
    {
        if ($rawTarget === '') {
            return '/app';
        }
        if (str_starts_with($rawTarget, '/')) {
            return str_starts_with($rawTarget, '//') ? '/app' : $rawTarget;
        }
        $parsed = parse_url($rawTarget);
        if (!is_array($parsed) || empty($parsed['host'])) {
            return '/app';
        }
        $allowedHosts = array_filter([
            strtolower((string) $request->getHost()),
            strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)),
            'smanben.sch.id',
            'www.smanben.sch.id',
        ]);
        if (!in_array(strtolower((string) $parsed['host']), $allowedHosts, true)) {
            return '/app';
        }
        $path = ($parsed['path'] ?? '/app') ?: '/app';
        $query = !empty($parsed['query']) ? ('?' . $parsed['query']) : '';
        return $path . $query;
    }

    private function resolveUserByLoginInput(string $loginInput): ?User
    {
        $user = User::where('email', $loginInput)->first();
        if ($user) {
            return $user;
        }

        if (Schema::hasTable('siswa')) {
            $nisn = str_replace('@smanben.sch.id', '', $loginInput);
            $student = DB::table('siswa')->where('nisn', $nisn)->orWhere('nipd', $nisn)->first();
            if ($student) {
                if (!empty($student->user_id)) {
                    $user = User::find($student->user_id);
                }
                if (!$user && !empty($student->nisn)) {
                    $user = User::where('email', $student->nisn . '@smanben.sch.id')
                        ->orWhere('email', $student->nisn)
                        ->orWhere('id_siswa', $student->id)
                        ->first();
                }
                if ($user) {
                    return $user;
                }
            }
        }

        $user = User::where('name', $loginInput)->first();
        if ($user) {
            return $user;
        }

        if (Schema::hasTable('gtk')) {
            $gtk = DB::table('gtk')
                ->where('username', $loginInput)
                ->orWhere('nip', $loginInput)
                ->orWhere('email', $loginInput)
                ->first();
            if ($gtk) {
                return User::where('id_gtk', $gtk->id)->first();
            }
        }

        return null;
    }

    private function formatActiveYear(): ?array
    {
        $year = TahunAjaran::current();
        if (!$year) {
            return null;
        }
        return [
            'id' => (int) $year->id,
            'year' => $year->year,
            'semester' => $year->semester,
            'status' => $year->status,
        ];
    }
}
