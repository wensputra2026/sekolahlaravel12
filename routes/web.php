<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\JurusanController;
use App\Http\Controllers\Admin\MataPelajaranController;
use App\Http\Controllers\Admin\TahunAjaranController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\GuruWaliController;
use App\Http\Controllers\Admin\GtkController;
use App\Http\Controllers\Admin\SiswaController;
use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\AlumniController;
use App\Http\Controllers\Admin\AgamaController;
use App\Http\Controllers\Admin\ReferenceController;
use App\Http\Controllers\Admin\AkademikController;
use App\Http\Controllers\Admin\LmsController;
use App\Http\Controllers\Admin\MonitoringController;
use App\Http\Controllers\Admin\AbsensiAdminController;
use App\Http\Controllers\Admin\PublikasiController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\SchoolInfoController;
use App\Http\Controllers\Admin\PpdbAdminController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UtilityController;
use App\Http\Controllers\Admin\SyncDataController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\KurikulumController;
use App\Http\Controllers\Admin\KelulusanController;
use App\Http\Controllers\Admin\FaceEnrollmentController;
use App\Http\Controllers\Gtk\GtkCoreController;
use App\Http\Controllers\Gtk\KepalaSekolahController;
use App\Http\Controllers\Gtk\WaliKelasController;
use App\Http\Controllers\Gtk\PerpustakaanController;
use App\Http\Controllers\Gtk\TataUsahaController;
use App\Http\Controllers\Gtk\SarprasController;
use App\Http\Controllers\Gtk\BkController;
use App\Http\Controllers\Gtk\HumasKesiswaanController;
use App\Http\Controllers\Gtk\BosController;
use App\Http\Controllers\Siswa\SiswaPortalController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

// dashboard pages
require __DIR__ . '/public.php';

Route::get('/admin', function () {
    return redirect()->route('admin.dashboard');
})->name('admin');

Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
Route::get('/admin/get_attendance_stats', [DashboardController::class, 'getAttendanceStats'])->name('admin.attendance.stats');

Route::get('/admin/profile', function () {
    return redirect()->route('profile');
})->name('admin.profile');

Route::get('/ecommerce', function () {
    return redirect()->route('admin.dashboard');
})->name('ecommerce');

// calendar pages
Route::get('/calendar', function () {
    return view('pages.calendar', ['title' => 'Calendar']);
})->name('calendar');

// profile pages
Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'index'])->name('profile');
Route::post('/profile/personal-info', [\App\Http\Controllers\ProfileController::class, 'updatePersonalInfo'])->name('profile.personal_info.update');
Route::post('/profile/address', [\App\Http\Controllers\ProfileController::class, 'updateAddress'])->name('profile.address.update');
Route::post('/profile/change-password', [\App\Http\Controllers\ProfileController::class, 'changePassword'])->name('profile.password.update');
Route::post('/profile/toggle-2fa', [\App\Http\Controllers\ProfileController::class, 'toggleTwoFactor'])->name('profile.2fa.toggle');
Route::post('/profile/logout-devices', [\App\Http\Controllers\ProfileController::class, 'logoutOtherDevices'])->name('profile.logout_devices');
Route::post('/profile/delete-account', [\App\Http\Controllers\ProfileController::class, 'deleteAccount'])->name('profile.delete_account');

// form pages
Route::get('/form-elements', function () {
    return view('pages.forms.form-elements', ['title' => 'Form Elements']);
})->name('form-elements');

// tables pages
Route::get('/basic-tables', function () {
    return view('pages.tables.basic-tables', ['title' => 'Basic Tables']);
})->name('basic-tables');

Route::get('/data-tables', function () {
    return view('pages.tables.data-tables', ['title' => 'Data Tables']);
})->name('data-tables');

// pages
Route::get('/blank', function () {
    return view('pages.pages.blank', ['title' => 'Blank']);
})->name('blank');

// error pages
Route::get('/error-404', function () {
    return view('pages.errors.error-404', ['title' => 'Error 404']);
})->name('error-404');

Route::get('/error-500', function () {
    return view('pages.errors.error-500', ['title' => 'Error 500']);
})->name('error-500');

Route::get('/error-503', function () {
    return view('pages.errors.error-503', ['title' => 'Error 503']);
})->name('error-503');

Route::get('/maintenance', function () {
    return view('pages.errors.maintenance', ['title' => 'Maintenance']);
})->name('maintenance');

Route::get('/coming-soon', function () {
    return view('pages.errors.coming-soon', ['title' => 'Coming Soon']);
})->name('coming-soon');

Route::get('/notifications', [\App\Http\Controllers\NotificationController::class, 'index'])
    ->middleware('auth')
    ->name('notifications.index');
Route::post('/notifications/mark-read', [\App\Http\Controllers\NotificationController::class, 'markRead'])
    ->middleware('auth')
    ->name('notifications.mark_read');
Route::post('/notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])
    ->middleware('auth')
    ->name('notifications.mark_all_read');

// TailAdmin Chat (Web Desktop, Tablet & Native APK — Admin, GTK, Siswa)
Route::middleware('auth')->prefix('chat')->name('chat.')->group(function () {
    Route::get('/', [\App\Http\Controllers\ChatController::class, 'index'])->name('index');
    Route::get('/conversations', [\App\Http\Controllers\ChatController::class, 'conversations'])->name('conversations');
    Route::get('/contacts', [\App\Http\Controllers\ChatController::class, 'contacts'])->name('contacts');
    Route::post('/direct', [\App\Http\Controllers\ChatController::class, 'startDirect'])->name('direct');
    Route::get('/{conversationId}/messages', [\App\Http\Controllers\ChatController::class, 'messages'])->whereNumber('conversationId')->name('messages');
    Route::post('/{conversationId}/send', [\App\Http\Controllers\ChatController::class, 'send'])->whereNumber('conversationId')->name('send');
});

// chart pages
Route::get('/line-chart', function () {
    return view('pages.chart.line-chart', ['title' => 'Line Chart']);
})->name('line-chart');

Route::get('/bar-chart', function () {
    return view('pages.chart.bar-chart', ['title' => 'Bar Chart']);
})->name('bar-chart');

// authentication pages
Route::get('/signin', function (\Illuminate\Http\Request $request) {
    if (auth()->check()) {
        $user = auth()->user();
        $ua = (string) $request->userAgent();
        if (is_native_mobile_app($request)) {
            return redirect()->route('mobile.home');
        }
        if ($user->isAdmin()) {
            return redirect('/admin/dashboard');
        }
        if ((bool) preg_match('/android|iphone|ipad|ipod|mobile|tablet|silk|playbook|harmonyos|miui|samsungbrowser/i', $ua)) {
            return redirect()->route('public.launch_mobile', ['next' => 'app']);
        }
        if ($user->isSiswa()) {
            return redirect('/siswa/dashboard');
        }

        $roleRedirects = [
            'gtk' => '/gtk/dashboard',
            'kepala-sekolah' => '/gtk/kepala-sekolah',
            'wali-kelas' => '/gtk/wali-kelas',
            'kurikulum' => '/gtk/kurikulum',
            'perpustakaan' => '/gtk/perpustakaan',
            'tata-usaha' => '/gtk/tata-usaha',
            'kesiswaan' => '/gtk/kesiswaan',
            'humas' => '/gtk/humas',
            'sarpras' => '/gtk/sarpras',
            'bk' => '/gtk/bk',
            'bendahara-bos' => '/gtk/bendahara-bos',
        ];
        $savedRole = \App\Models\User::normalizeRoleSlug((string) (session('current_role') ?: $request->cookie('smanben_last_role', 'gtk')));
        $allowedSlugs = collect($user->getAvailableRoles())->pluck('slug')->all();
        $activeRole = in_array($savedRole, $allowedSlugs, true) ? $savedRole : 'gtk';
        session([
            'current_role' => $activeRole,
            'available_roles' => $user->getAvailableRoles(),
            'isLoggedIn' => true,
        ]);

        return redirect($roleRedirects[$activeRole] ?? '/gtk/dashboard');
    }

    return view('pages.auth.signin', ['title' => 'Masuk']);
})->name('signin');

// Mobile App UI (Android APK & iOS Native)
Route::prefix('app')->name('mobile.')->group(function () {
    Route::get('/', [\App\Http\Controllers\MobilePortalController::class, 'home'])->name('home');
    Route::get('/menu', [\App\Http\Controllers\MobilePortalController::class, 'menu'])->name('menu');
    Route::get('/informasi', [\App\Http\Controllers\MobilePortalController::class, 'informasi'])->name('informasi');
    Route::get('/pesan', [\App\Http\Controllers\MobilePortalController::class, 'pesan'])->name('pesan');
    Route::get('/profil', [\App\Http\Controllers\MobilePortalController::class, 'profil'])->name('profil');
    Route::get('/aktivitas', [\App\Http\Controllers\UserActivityController::class, 'index'])->name('aktivitas');
});

// Lightweight Mobile JSON API v1 (reuses existing web session auth & business logic, zero table duplication)
Route::prefix('api/v1')->name('api.v1.')->group(function () {
    Route::get('/bootstrap', [\App\Http\Controllers\MobilePortalController::class, 'apiBootstrap'])->name('bootstrap');
    Route::get('/dashboard/summary', [\App\Http\Controllers\MobilePortalController::class, 'apiDashboardSummary'])->name('dashboard.summary');
    Route::get('/notifications', [\App\Http\Controllers\MobileAppController::class, 'pollNotifications'])->name('notifications');
    Route::post('/notifications/read', [\App\Http\Controllers\NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllRead'])->name('notifications.read_all');
});

Route::post('/signin', [LoginController::class, 'store'])->name('signin.store');

// Single-use SSO handoff consumed by native mobile v2 WebView when opening full web modules
Route::get('/mobile-sso/{token}', [\App\Http\Controllers\Api\V2\AuthController::class, 'consumeWebHandoff'])
    ->where('token', '[A-Za-z0-9]{32,80}')
    ->middleware('throttle:20,1')
    ->name('mobile.sso.consume');

Route::get('/signin/captcha', function () {
    $chars = '23456789ABCDEFGHKLMNPRSTUVWXY';
    $code = '';
    for ($i = 0; $i < 5; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    session(['captcha_login_code' => $code]);

    return response()->json(['code' => $code], 200, [
        'Cache-Control' => 'no-store, no-cache, must-revalidate',
    ]);
})->name('signin.captcha');

Route::redirect('/login', '/signin')->name('login');

Route::get('/signup', function () {
    return view('pages.auth.signup', ['title' => 'Sign Up']);
})->name('signup');

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
Route::get('/logout', fn () => auth()->check() ? redirect('/') : redirect()->route('signin'));

// ui elements pages
Route::get('/alerts', function () {
    return view('pages.ui-elements.alerts', ['title' => 'Alerts']);
})->name('alerts');

Route::get('/avatars', function () {
    return view('pages.ui-elements.avatars', ['title' => 'Avatars']);
})->name('avatars');

Route::get('/badge', function () {
    return view('pages.ui-elements.badge', ['title' => 'Badges']);
})->name('badge');

Route::get('/buttons', function () {
    return view('pages.ui-elements.buttons', ['title' => 'Buttons']);
})->name('buttons');

Route::get('/images', function () {
    return view('pages.ui-elements.images', ['title' => 'Images']);
})->name('images');

Route::get('/videos', function () {
    return view('pages.ui-elements.videos', ['title' => 'Videos']);
})->name('videos');

Route::get('/spinners', function () {
    return view('pages.ui-elements.spinners', ['title' => 'Spinners']);
})->name('spinners');
Route::redirect('/ui-elements/spinners', '/spinners');

// legacy URLs
Route::redirect('/badges', '/badge');

// Pilih Peran (untuk GTK multi-peran saat login, sama seperti CI4 /auth/select_role)
Route::get('/auth/select_role', function () {
    $user = auth()->user();
    if (!$user) {
        return redirect()->route('signin');
    }
    $roles = $user->getAvailableRoles();
    if (count($roles) <= 1) {
        return redirect($user->isAdmin() ? '/admin/dashboard' : ($user->isSiswa() ? '/siswa/dashboard' : '/gtk/dashboard'));
    }
    return view('pages.auth.select-role', [
        'title' => 'Pilih Peran Aktif',
        'roles' => $roles,
        'user' => $user,
    ]);
})->name('auth.select_role');

// Role Switcher:
// - Admin: penuh 13 peran ("Tukar Pengguna" dipertahankan di level Admin)
// - GTK multi-peran: HANYA boleh berpindah antar peran tugas tambahan miliknya sendiri
Route::match(['get', 'post'], '/switch-role/{role}', function ($role) {
    $user = auth()->user();
    $cleanRole = \App\Models\User::normalizeRoleSlug((string) $role);

    if ($user && !$user->isAdmin()) {
        $allowedSlugs = collect($user->getAvailableRoles())->pluck('slug')->all();
        if (!in_array($cleanRole, $allowedSlugs, true)) {
            abort(403, 'Anda tidak memiliki hak akses untuk peran tersebut.');
        }
    }

    session(['current_role' => $cleanRole]);

    $redirects = [
        'admin' => '/admin/dashboard',
        'gtk' => '/gtk/dashboard',
        'siswa' => '/siswa/dashboard',
        'kepala-sekolah' => '/gtk/kepala-sekolah',
        'wali-kelas' => '/gtk/wali-kelas',
        'kurikulum' => '/gtk/kurikulum',
        'perpustakaan' => '/gtk/perpustakaan',
        'tata-usaha' => '/gtk/tata-usaha',
        'kesiswaan' => '/gtk/kesiswaan',
        'humas' => '/gtk/humas',
        'sarpras' => '/gtk/sarpras',
        'bk' => '/gtk/bk',
        'bendahara-bos' => '/gtk/bendahara-bos',
    ];

    $ua = (string) request()->userAgent();
    $isNativeApp = str_contains($ua, 'SMANBenlutuApp') || str_contains($ua, 'SMANBenlutuIOS');
    $target = ($isNativeApp && $user)
        ? route('mobile.home')
        : ($redirects[$cleanRole] ?? '/gtk/dashboard');
    return redirect($target)
        ->withCookie(cookie('smanben_last_role', $cleanRole, 60 * 24 * 365))
        ->with('success', 'Peran aktif dialihkan ke ' . ucwords(str_replace('-', ' ', $cleanRole)));
})->name('switch.role');

Route::match(['get', 'post'], '/auth/switch-role/{slug}', function ($slug) {
    return redirect()->route('switch.role', ['role' => $slug]);
})->name('auth.switch_role');

Route::post('/auth/logout', [LoginController::class, 'destroy'])->name('auth.logout');

require __DIR__ . '/admin.php';
require __DIR__ . '/gtk.php';
require __DIR__ . '/siswa.php';

// Fallback route to serve uploaded assets requested at root level (e.g. /{filename})
Route::get('/{filename}', function ($filename) {
    $subfolders = [
        '',
        'sambutan/',
        'image_sliders/',
        'sliders/',
        'posts/',
        'posts/thumbnail/',
        'posts/medium/',
        'posts/large/',
        'berita/',
        'gtk/',
        'school/',
        'images/',
        'facility/',
        'facility/gallery/',
        'fasilitas/',
        'ekstrakurikuler/',
        'extracurricular/',
        'extracurricular/gallery/',
        'achievement/',
        'prestasi/',
        'albums/',
        'albums/medium/',
        'albums/large/',
        'albums/thumbnail/',
        'gallery/',
        'banners/',
        'content/',
        'links/',
        'perpustakaan/',
        'background/',
        'backgrounds/',
        'backrgound/',
        'artikel/',
        'pengumuman/',
        'users/',
        'siswa/',
        'jurnal/',
        'absensi/',
        'ppdb/',
    ];

    foreach ($subfolders as $sub) {
        $path = public_path('uploads/' . $sub . $filename);
        if (file_exists($path)) {
            return response()->file($path);
        }
    }

    if (str_contains($filename, 'logo') || $filename === '1789480049_92e19bc5d04b734d2482.png') {
        $logo = public_path('uploads/images/logo.png');
        if (file_exists($logo)) {
            return response()->file($logo);
        }
    }

    abort(404);
})->where('filename', '[a-zA-Z0-9_\-\.]+\.(png|jpg|jpeg|webp|gif|svg|ico)');
