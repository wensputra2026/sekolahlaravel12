<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Api\V2\Concerns\ApiResponse;
use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    use ApiResponse;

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

        $deviceName = trim((string) ($v['device_name'] ?? 'SMANBenlutuMobileV2'));
        $token = $user->createToken($deviceName, ['*'])->plainTextToken;

        ActivityLogService::log(
            'login',
            "{$user->name} masuk melalui SMAN BENLUTU MOBILE v2.0 ({$deviceName})",
            $user,
            $request,
            ['app_version' => $v['app_version'] ?? '2.0']
        );

        return $this->ok([
            'token_type' => 'Bearer',
            'access_token' => $token,
            'user' => $this->formatUserPayload($user),
            'available_roles' => $user->getAvailableRoles(),
            'active_year' => $this->formatActiveYear(),
        ], 'Login berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $activeRole = User::normalizeRoleSlug((string) ($request->header('X-Active-Role') ?: $user->role));
        $available = $user->getAvailableRoles();
        $allowedSlugs = array_column($available, 'slug');
        if (!in_array($activeRole, $allowedSlugs, true) && !empty($allowedSlugs)) {
            $activeRole = $allowedSlugs[0];
        }

        return $this->ok([
            'user' => $this->formatUserPayload($user, $activeRole),
            'available_roles' => $available,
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
            'available_roles' => $available,
            'user' => $this->formatUserPayload($user, $targetRole),
        ], 'Peran aktif berhasil diperbarui.');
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

    private function formatUserPayload(User $user, ?string $activeRole = null): array
    {
        $gtkId = method_exists($user, 'getGtkId') ? $user->getGtkId() : $user->id_gtk;
        $siswaId = method_exists($user, 'getSiswaId') ? $user->getSiswaId() : $user->id_siswa;
        $isGuruWali = $gtkId && Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'guru_wali_id')
            ? DB::table('siswa')->where('guru_wali_id', $gtkId)->where('status', 'Aktif')->exists()
            : false;

        return [
            'id' => (int) $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'active_role' => $activeRole ?? User::normalizeRoleSlug((string) $user->role),
            'avatar_url' => $user->avatar_url ?? null,
            'id_gtk' => $gtkId ? (int) $gtkId : null,
            'id_siswa' => $siswaId ? (int) $siswaId : null,
            'is_guru_wali' => $isGuruWali,
            'must_change_password' => (bool) ($user->must_change_password ?? false),
        ];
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
