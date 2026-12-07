<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
            'captcha_ans' => ['required', 'string'],
        ], [
            'email.required' => 'Email, Username, atau NISN wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
            'captcha_ans.required' => 'Kode keamanan (CAPTCHA) wajib diisi.',
        ]);

        $expectedCaptcha = (string) session('captcha_login_code', '');
        $givenCaptcha = trim((string) ($credentials['captcha_ans'] ?? ''));
        session()->forget('captcha_login_code');

        if ($expectedCaptcha === '' || strcasecmp($givenCaptcha, $expectedCaptcha) !== 0) {
            throw ValidationException::withMessages([
                'captcha_ans' => 'Kode keamanan (CAPTCHA) tidak sesuai. Silakan coba lagi.',
            ]);
        }

        $loginInput = trim($credentials['email']);
        $throttleKey = Str::lower($loginInput) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $password = $credentials['password'];
        $ua = (string) $request->userAgent();
        $isMobileApp = is_native_mobile_app($request);
        $remember = $isMobileApp ? true : $request->boolean('remember');

        // 1. Lookup by email
        $user = User::where('email', $loginInput)->first();

        // 2. Fallback: Siswa login via NISN or nisn@smanben.sch.id
        if (!$user && Schema::hasTable('siswa')) {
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
            }
        }

        // 3. Fallback: lookup by name or GTK username/NIP
        if (!$user) {
            $user = User::where('name', $loginInput)->first();
        }
        if (!$user && Schema::hasTable('gtk')) {
            $gtk = DB::table('gtk')->where('username', $loginInput)->orWhere('nip', $loginInput)->orWhere('email', $loginInput)->first();
            if ($gtk) {
                $user = User::where('id_gtk', $gtk->id)->first();
            }
        }

        $matchedHash = $user ? Hash::check($password, $user->password) : false;
        $matchedLegacyPlain = $user && !$matchedHash && !empty($user->password_plain) && hash_equals((string) $user->password_plain, $password);

        // 4. Fallback: Real-time SSO / User Login GTK verification against BENLUTU DATA CENTER
        // Strictly for GTK accounts (never overrides Admin/Superadmin/Operator/Siswa)
        if ((!$user || (!$matchedHash && !$matchedLegacyPlain && !$user->isAdmin() && !$user->isSiswa()))) {
            $ssoUser = app(\App\Services\BenlutuDataCenterSyncService::class)->verifyGtkSsoAndSync($loginInput, $password);
            if ($ssoUser) {
                $user = $ssoUser;
                $matchedHash = true;
                $matchedLegacyPlain = false;
            }
        }

        if (!$user || (!$matchedHash && !$matchedLegacyPlain)) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'email' => 'Email, NISN, atau kata sandi tidak sesuai.',
            ]);
        }

        // Automatically upgrade legacy plaintext passwords to bcrypt hash and clear password_plain on sign-in
        if ($matchedLegacyPlain || !empty($user->password_plain)) {
            try {
                if ($matchedLegacyPlain) {
                    $user->password = Hash::make($password);
                }
                if (Schema::hasColumn('users', 'password_plain')) {
                    $user->password_plain = null;
                }
                $user->save();
            } catch (\Throwable $e) {
            }
        }

        RateLimiter::clear($throttleKey);

        if (strtolower((string) $user->status) !== 'active') {
            throw ValidationException::withMessages([
                'email' => 'Akun ini tidak aktif. Hubungi administrator sekolah.',
            ]);
        }

        $role = strtolower((string) $user->role);
        $normalizedRole = match (true) {
            in_array($role, ['admin', 'superadmin', 'operator'], true) => 'admin',
            $role === 'siswa' => 'siswa',
            default => 'gtk',
        };

        // Khusus Siswa wajib login melalui Aplikasi Android Resmi (APK); Admin & GTK tetap bisa via Web
        if ($normalizedRole === 'siswa' && !is_strict_native_apk($request)) {
            return redirect()->route('signin')
                ->withInput($request->only('email'))
                ->with('siswa_apk_only_error', true)
                ->withErrors([
                    'email' => 'Akun Siswa hanya dapat login melalui aplikasi Android resmi (APK) SMAN Benlutu, tidak melalui browser web. Silakan gunakan APK.',
                ]);
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        $availableRoles = $user->getAvailableRoles();

        session()->forget(['active_tahun_ajaran_id', 'must_change_password']);
        session([
            'current_role' => $normalizedRole,
            'available_roles' => $availableRoles,
            'isLoggedIn' => true,
        ]);

        // Siswa wajib ganti password pada login pertama / jika masih menggunakan NISN default (GTK & Admin bebas)
        $forceSiswaPasswordChange = false;
        if ($normalizedRole === 'siswa') {
            $siswaNisn = $user->resolveSiswaNisn();
            $isStillNisnPass = $siswaNisn !== '' && $password === $siswaNisn;
            $hasFlag = Schema::hasColumn('users', 'must_change_password') && (bool) $user->must_change_password;

            if ($hasFlag || $isStillNisnPass) {
                $forceSiswaPasswordChange = true;
                if (!$hasFlag && Schema::hasColumn('users', 'must_change_password')) {
                    try {
                        DB::table('users')->where('id', $user->id)->update(['must_change_password' => 1]);
                    } catch (\Throwable) {
                    }
                }
                session(['must_change_password' => true]);
            }
        }

        // Log login activity
        $deviceLabel = \App\Services\ActivityLogService::detectDevice($request);
        $actorLabel = $user->name ?: ($user->email ?: 'Pengguna');
        $loginDesc = "{$actorLabel} berhasil login sebagai " . strtoupper((string) $user->role) . " via {$deviceLabel}";
        if ($forceSiswaPasswordChange) {
            $loginDesc .= ' (diarahkan wajib ganti password default NISN)';
        }
        \App\Services\ActivityLogService::log('login', $loginDesc, $user, $request, [
            'status' => 200,
            'identifier' => (string) ($request->input('email') ?? $user->username ?? $user->email ?? ''),
            'force_password_change' => $forceSiswaPasswordChange,
            'available_roles_count' => count($availableRoles),
        ]);

        if ($forceSiswaPasswordChange) {
            return redirect()->route('siswa.force_password');
        }

        if ($isMobileApp) {
            return redirect()->route('mobile.home');
        }
        if ($normalizedRole === 'admin') {
            return redirect()->intended('/admin/dashboard');
        }
        // GTK & Siswa signing in from a mobile phone or tablet browser -> auto-open APK or guide to install APK
        if ((bool) preg_match('/android|iphone|ipad|ipod|mobile|tablet|silk|playbook|harmonyos|miui|samsungbrowser/i', $ua)) {
            return redirect()->route('public.launch_mobile', ['next' => 'app']);
        }
        if ($normalizedRole === 'siswa') {
            return redirect()->intended('/siswa/dashboard');
        }

        // Jika Guru/GTK memiliki lebih dari 1 peran (mis. Guru + Wali Kelas / Kurikulum / BOS),
        // arahkan ke halaman Pilih Peran seperti pada alur CI4.
        if (count($availableRoles) > 1) {
            return redirect()->route('auth.select_role');
        }

        return redirect()->intended('/gtk/dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            $logoutUser = Auth::user();
            $deviceLabel = \App\Services\ActivityLogService::detectDevice($request);
            \App\Services\ActivityLogService::log(
                'logout',
                ($logoutUser->name ?: 'Pengguna') . ' keluar (logout) dari sistem via ' . $deviceLabel,
                $logoutUser,
                $request,
                ['status' => 200]
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('signin')
            ->withCookie(cookie()->forget('smanben_last_role'))
            ->with('success', 'Anda telah berhasil keluar.');
    }
}
