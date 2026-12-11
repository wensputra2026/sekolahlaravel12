<?php

use App\Http\Controllers\Api\V2\AbsensiApiController;
use App\Http\Controllers\Api\V2\AuthController;
use App\Http\Controllers\Api\V2\ChatApiController;
use App\Http\Controllers\Api\V2\DashboardController;
use App\Http\Controllers\Api\V2\GuruWaliApiController;
use App\Http\Controllers\Api\V2\PerpustakaanApiController;
use App\Http\Controllers\Api\V2\PortalModulesApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SMAN BENLUTU MOBILE v2.0 — Stateless REST API Routes (/api/v2/...)
|--------------------------------------------------------------------------
| Zero impact on existing web routes (routes/web.php, admin.php, gtk.php, siswa.php)
| and backward-compatible with legacy v1.4.2 endpoints (/api/mobile/*).
*/

Route::prefix('v2')->group(function () {
    // Public Auth, Services & News (rate-limited)
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:15,1');
    Route::get('/school-services', [DashboardController::class, 'schoolServices'])->middleware('throttle:60,1');
    Route::get('/informasi', [DashboardController::class, 'informasi'])->middleware('throttle:60,1');
    Route::get('/informasi/{id}', [PortalModulesApiController::class, 'informasiDetail'])->whereNumber('id')->middleware('throttle:60,1');

    // Protected via Laravel Sanctum Bearer Token
    Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/switch-role', [AuthController::class, 'switchRole'])->middleware('throttle:30,1');
        Route::post('/auth/web-token', [AuthController::class, 'webToken'])->middleware('throttle:25,1');
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/bootstrap', [DashboardController::class, 'bootstrap']);
        Route::get('/dashboard', [DashboardController::class, 'dashboard']);
        Route::get('/jadwal', [DashboardController::class, 'jadwal']);
        Route::get('/notifications', [DashboardController::class, 'notifications']);
        Route::post('/notifications/read', [DashboardController::class, 'markNotificationRead']);

        Route::get('/absensi/status', [AbsensiApiController::class, 'status']);
        Route::get('/absensi/rekap', [AbsensiApiController::class, 'rekap']);
        Route::get('/absensi/face-status', [AbsensiApiController::class, 'faceStatus']);
        Route::post('/absensi/face-enroll', [AbsensiApiController::class, 'faceEnroll'])->middleware('throttle:15,1');
        Route::post('/absensi/face-reset', [AbsensiApiController::class, 'faceReset'])->middleware('throttle:20,1');
        Route::post('/absensi/submit', [AbsensiApiController::class, 'submit'])->middleware('throttle:10,1');

        Route::post('/perpustakaan/lookup', [PerpustakaanApiController::class, 'lookup'])->middleware('throttle:60,1');
        Route::post('/perpustakaan/transaksi', [PerpustakaanApiController::class, 'transaksi'])->middleware('throttle:30,1');

        // Native School Chat v2 (backed by unified ChatService)
        Route::prefix('chat')->group(function () {
            Route::get('/conversations', [ChatApiController::class, 'conversations']);
            Route::get('/contacts', [ChatApiController::class, 'contacts']);
            Route::post('/direct', [ChatApiController::class, 'startDirect'])->middleware('throttle:30,1');
            Route::get('/{conversationId}/messages', [ChatApiController::class, 'messages'])->whereNumber('conversationId');
            Route::post('/{conversationId}/send', [ChatApiController::class, 'send'])
                ->whereNumber('conversationId')
                ->middleware('throttle:30,1');
        });

        // Guru Wali v2 (8 Tugas Utama + Pendampingan Berkelanjutan)
        Route::prefix('guru-wali')->group(function () {
            Route::get('/summary', [GuruWaliApiController::class, 'summary']);
            Route::get('/programs', [GuruWaliApiController::class, 'programs']);
            Route::get('/students', [GuruWaliApiController::class, 'students']);
            Route::get('/students/{siswaId}/catatan', [GuruWaliApiController::class, 'studentCatatan'])->whereNumber('siswaId');
            Route::post('/catatan', [GuruWaliApiController::class, 'storeCatatan'])->middleware('throttle:30,1');
            Route::post('/catatan/{id}/archive', [GuruWaliApiController::class, 'archiveCatatan'])->whereNumber('id')->middleware('throttle:20,1');
            Route::post('/kolaborasi', [GuruWaliApiController::class, 'storeKolaborasi'])->middleware('throttle:20,1');
            Route::post('/komunikasi-ortu', [GuruWaliApiController::class, 'storeKomunikasi'])->middleware('throttle:20,1');
        });

        // Siswa Portal Bimbingan
        Route::get('/siswa/bimbingan', [GuruWaliApiController::class, 'siswaBimbingan']);

        // Native Daily Modules v2 (eliminates WebView fallbacks for core workflows)
        Route::get('/activity', [PortalModulesApiController::class, 'activity']);
        Route::get('/jurnal', [PortalModulesApiController::class, 'jurnalIndex']);
        Route::post('/jurnal', [PortalModulesApiController::class, 'jurnalStore'])->middleware('throttle:30,1');
        Route::get('/materi', [PortalModulesApiController::class, 'materi']);
        Route::post('/materi', [PortalModulesApiController::class, 'materiStore'])->middleware('throttle:30,1');
        Route::get('/remedial', [PortalModulesApiController::class, 'remedialIndex']);
        Route::post('/remedial', [PortalModulesApiController::class, 'remedialStore'])->middleware('throttle:30,1');
        Route::get('/perangkat', [PortalModulesApiController::class, 'perangkatIndex']);
        Route::post('/perangkat', [PortalModulesApiController::class, 'perangkatStore'])->middleware('throttle:30,1');
        Route::get('/asesmen', [PortalModulesApiController::class, 'asesmenIndex']);
        Route::post('/asesmen', [PortalModulesApiController::class, 'asesmenStore'])->middleware('throttle:30,1');
        Route::get('/nilai', [PortalModulesApiController::class, 'nilai']);
        Route::post('/profile/password', [PortalModulesApiController::class, 'changePassword'])->middleware('throttle:10,1');
        Route::get('/monitoring/absensi', [PortalModulesApiController::class, 'monitoringAbsensi']);
        Route::get('/directory/{type}', [PortalModulesApiController::class, 'directory'])->whereIn('type', ['gtk', 'siswa']);
    });
});
