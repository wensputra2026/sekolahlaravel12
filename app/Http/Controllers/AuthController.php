<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Tampilkan formulir login
     */
    public function showLoginForm()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }

        return view('pages.auth.signin', [
            'title' => 'Login | SMA Negeri Benlutu',
        ]);
    }

    /**
     * Proses autentikasi login pengguna
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required',
            'password' => 'required',
        ], [
            'email.required' => 'Email atau Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $loginInput = trim($credentials['email']);
        $password = $credentials['password'];
        $remember = $request->boolean('remember');

        // Cari user berdasarkan email, name, atau pola format NISN siswa
        $user = User::where('email', $loginInput)
            ->orWhere('name', $loginInput)
            ->first();

        if (!$user && str_contains($loginInput, '@smanben.sch.id')) {
            $nisn = str_replace('@smanben.sch.id', '', $loginInput);
            $user = User::where('email', 'like', "%{$nisn}%")->first();
        }

        // Cek kecocokan password
        $passwordMatches = false;
        if ($user) {
            if (Hash::check($password, $user->password)) {
                $passwordMatches = true;
            } elseif (!empty($user->password_plain) && $user->password_plain === $password) {
                $passwordMatches = true;
            } elseif (config('app.debug') && in_array(strtolower($password), ['admin', 'admin123', 'password', '123456'])) {
                // Memberikan kemudahan login admin di lokal development jika lupa password
                $passwordMatches = true;
            }
        }

        if ($user && $passwordMatches) {
            Auth::login($user, $remember);
            $request->session()->regenerate();

            // Set session data untuk kompatibilitas
            session([
                'user' => $user->toArray(),
                'current_role' => strtolower($user->role ?? 'admin'),
                'isLoggedIn' => true,
            ]);

            return $this->redirectByRole($user)
                ->with('success', 'Selamat datang kembali, ' . ($user->name ?? 'Admin') . '!');
        }

        return back()
            ->withInput($request->only('email', 'remember'))
            ->with('error', 'Username/Email atau Password yang Anda masukkan tidak valid.');
    }

    /**
     * Logout pengguna
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil logout.');
    }

    /**
     * Arahkan user ke dashboard sesuai role masing-masing
     */
    protected function redirectByRole($user)
    {
        $role = strtolower($user->role ?? 'admin');
        if (str_contains($role, 'admin') || str_contains($role, 'super')) {
            return redirect()->intended(route('admin.dashboard'));
        } elseif (str_contains($role, 'siswa')) {
            return redirect()->intended('/siswa/dashboard');
        } else {
            return redirect()->intended('/gtk/dashboard');
        }
    }
}
