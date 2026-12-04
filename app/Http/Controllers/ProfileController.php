<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    /**
     * Get the current user (auth user or default admin fallback)
     */
    protected function getUser(): User
    {
        return Auth::user() 
            ?? User::whereIn('role', ['admin', 'superadmin', 'administrator'])->first() 
            ?? User::first() 
            ?? new User([
                'name' => 'Wensislaus Putra Wua',
                'first_name' => 'Wensislaus',
                'last_name' => 'Putra Wua',
                'email' => 'admin@smanbenlutu.sch.id',
                'role' => 'Administrator',
            ]);
    }

    /**
     * Display user profile
     */
    public function index()
    {
        $user = $this->getUser();

        $personalInfo = [
            'firstName' => $user->first_name ?: ($user->name ? explode(' ', $user->name)[0] : 'Admin'),
            'lastName' => $user->last_name ?: ($user->name && count(explode(' ', $user->name)) > 1 ? implode(' ', array_slice(explode(' ', $user->name), 1)) : ''),
            'fullName' => $user->full_name ?: $user->name,
            'email' => $user->email,
            'phone' => $user->phone ?: '+62 812-3456-7890',
            'bio' => $user->bio ?: 'Pengelola sistem informasi dan portal akademik SMA Negeri Benlutu.',
            'role' => $user->role_title,
            'location' => $user->location ?: 'Benlutu, Timor Tengah Selatan, NTT',
            'avatarUrl' => $user->avatar_url,
            'socialLinks' => array_merge([
                'facebook' => 'https://facebook.com',
                'x' => 'https://x.com',
                'linkedin' => 'https://linkedin.com',
                'instagram' => 'https://instagram.com',
            ], is_array($user->social_links) ? $user->social_links : []),
        ];

        $address = [
            'country' => $user->country ?: 'Indonesia',
            'cityState' => $user->city_state ?: 'Timor Tengah Selatan, NTT',
            'postalCode' => $user->postal_code ?: '85561',
            'taxId' => $user->tax_id ?: '08.123.456.7-922.000',
        ];

        $security = [
            'twoFactorEnabled' => (bool)$user->two_factor_enabled,
        ];

        return view('pages.profile', [
            'title' => 'Profile',
            'user' => $user,
            'personalInfo' => $personalInfo,
            'address' => $address,
            'security' => $security,
        ]);
    }

    /**
     * Update personal information
     */
    public function updatePersonalInfo(Request $request)
    {
        $user = $this->getUser();

        $validated = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'email' => 'required|email|max:191|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:30',
            'bio' => 'nullable|string|max:500',
            'facebook' => 'nullable|string|max:255',
            'x' => 'nullable|string|max:255',
            'linkedin' => 'nullable|string|max:255',
            'instagram' => 'nullable|string|max:255',
            'photo' => 'nullable|image|max:2048',
        ]);

        $user->first_name = $validated['first_name'];
        $user->last_name = $validated['last_name'] ?? '';
        $user->name = trim($validated['first_name'] . ' ' . ($validated['last_name'] ?? ''));
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->bio = $validated['bio'] ?? null;

        $socialLinks = [
            'facebook' => $validated['facebook'] ?? '',
            'x' => $validated['x'] ?? '',
            'linkedin' => $validated['linkedin'] ?? '',
            'instagram' => $validated['instagram'] ?? '',
        ];
        $user->social_links = $socialLinks;

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            if ($user->isSiswa()) {
                $siswa = \App\Services\PhotoSyncService::resolveActiveSiswaForUser($user);
                $dir = public_path('uploads/siswa');
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $filename = 'siswa_' . ($siswa?->id ?? $user->id) . '_' . time() . '_' . uniqid() . '.' . $ext;
                $file->move($dir, $filename);
                $relPath = 'uploads/siswa/' . $filename;
                $user->photo = $relPath;
                $user->save();
                if ($siswa) {
                    \App\Services\PhotoSyncService::syncSiswaPhoto((int) $siswa->id, $relPath, $user->id);
                }
            } elseif ($user->isGtk() && !empty($user->id_gtk)) {
                $dir = public_path('uploads/gtk');
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $filename = time() . '_' . uniqid() . '.' . $ext;
                $file->move($dir, $filename);
                $relPath = 'uploads/gtk/' . $filename;
                $user->photo = $relPath;
                $user->save();
                \App\Services\PhotoSyncService::syncGtkPhoto((int) $user->id_gtk, $relPath, $user->id);
            } else {
                $dir = public_path('uploads/users');
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $filename = time() . '_' . uniqid() . '.' . $ext;
                $file->move($dir, $filename);
                $user->photo = $filename;
                $user->save();
            }
        } else {
            $user->save();
        }

        return redirect()->route('profile')->with('success', 'Informasi personal berhasil diperbarui!');
    }

    /**
     * Update address
     */
    public function updateAddress(Request $request)
    {
        $user = $this->getUser();

        $validated = $request->validate([
            'country' => 'nullable|string|max:100',
            'city_state' => 'nullable|string|max:150',
            'postal_code' => 'nullable|string|max:20',
            'tax_id' => 'nullable|string|max:50',
        ]);

        $user->country = $validated['country'] ?? null;
        $user->city_state = $validated['city_state'] ?? null;
        $user->postal_code = $validated['postal_code'] ?? null;
        $user->tax_id = $validated['tax_id'] ?? null;
        $user->save();

        return redirect()->route('profile')->with('success', 'Alamat berhasil diperbarui!');
    }

    /**
     * Change password
     */
    public function changePassword(Request $request)
    {
        $user = $this->getUser();

        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:6|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            // Also check plain password fallback if imported legacy
            if ($user->password_plain !== $request->current_password) {
                return back()->with('error', 'Password saat ini tidak sesuai!');
            }
        }

        $user->password = Hash::make($request->new_password);
        $user->password_plain = null;
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'must_change_password')) {
            $user->must_change_password = false;
        }
        $user->save();
        session()->forget('must_change_password');

        return redirect()->route('profile')->with('success', 'Password berhasil diubah!');
    }

    /**
     * Toggle Two-Factor Authentication (2FA)
     */
    public function toggleTwoFactor(Request $request)
    {
        $user = $this->getUser();
        $user->two_factor_enabled = !$user->two_factor_enabled;
        $user->save();

        return response()->json([
            'success' => true,
            'two_factor_enabled' => (bool)$user->two_factor_enabled,
            'message' => $user->two_factor_enabled ? '2FA diaktifkan.' : '2FA dinonaktifkan.',
        ]);
    }

    /**
     * Logout other devices
     */
    public function logoutOtherDevices(Request $request)
    {
        if (Auth::check()) {
            Auth::logoutOtherDevices($request->input('password', 'password'));
        }

        return redirect()->route('profile')->with('success', 'Semua perangkat lain telah berhasil di-logout.');
    }

    /**
     * Delete account
     */
    public function deleteAccount(Request $request)
    {
        $user = $this->getUser();
        if ($user->role === 'admin' || $user->role === 'superadmin') {
            return back()->with('error', 'Akun Administrator utama tidak dapat dihapus untuk alasan keamanan sistem.');
        }

        $user->status = 'inactive';
        $user->save();
        Auth::logout();

        return redirect('/')->with('success', 'Akun Anda telah dinonaktifkan.');
    }
}
