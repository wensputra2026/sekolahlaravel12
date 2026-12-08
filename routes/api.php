<?php

use App\Http\Controllers\Api\V2\AbsensiApiController;
use App\Http\Controllers\Api\V2\AuthController;
use App\Http\Controllers\Api\V2\DashboardController;
use App\Http\Controllers\Api\V2\GuruWaliApiController;
use App\Http\Controllers\Api\V2\PerpustakaanApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| SMAN BENLUTU MOBILE v2.0 — Stateless REST API Routes (/api/v2/...)
|--------------------------------------------------------------------------
| Zero impact on existing web routes (routes/web.php, admin.php, gtk.php, siswa.php)
| and backward-compatible with legacy v1.4.2 endpoints (/api/mobile/*).
*/

Route::prefix('v2')->group(function () {
    // Public Auth, Services & News
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::get('/school-services', [DashboardController::class, 'schoolServices']);
    Route::get('/informasi', [DashboardController::class, 'informasi']);

    // Protected via Laravel Sanctum Bearer Token
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/switch-role', [AuthController::class, 'switchRole']);
        Route::post('/auth/web-token', [AuthController::class, 'webToken']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/bootstrap', [DashboardController::class, 'bootstrap']);
        Route::get('/dashboard', [DashboardController::class, 'dashboard']);
        Route::get('/jadwal', [DashboardController::class, 'jadwal']);
        Route::get('/notifications', [DashboardController::class, 'notifications']);
        Route::post('/notifications/read', [DashboardController::class, 'markNotificationRead']);

        Route::get('/absensi/status', [AbsensiApiController::class, 'status']);
        Route::get('/absensi/rekap', [AbsensiApiController::class, 'rekap']);
        Route::post('/absensi/submit', [AbsensiApiController::class, 'submit']);

        Route::post('/perpustakaan/lookup', [PerpustakaanApiController::class, 'lookup']);
        Route::post('/perpustakaan/transaksi', [PerpustakaanApiController::class, 'transaksi']);

        // Guru Wali v2 (8 Tugas Utama + Pendampingan Berkelanjutan)
        Route::prefix('guru-wali')->group(function () {
            Route::get('/summary', [GuruWaliApiController::class, 'summary']);
            Route::get('/programs', [GuruWaliApiController::class, 'programs']);
            Route::get('/students', [GuruWaliApiController::class, 'students']);
            Route::get('/students/{siswaId}/catatan', [GuruWaliApiController::class, 'studentCatatan']);
            Route::post('/catatan', [GuruWaliApiController::class, 'storeCatatan']);
            Route::post('/catatan/{id}/archive', [GuruWaliApiController::class, 'archiveCatatan']);
            Route::post('/kolaborasi', [GuruWaliApiController::class, 'storeKolaborasi']);
            Route::post('/komunikasi-ortu', [GuruWaliApiController::class, 'storeKomunikasi']);
        });

        // Siswa Portal Bimbingan
        Route::get('/siswa/bimbingan', [GuruWaliApiController::class, 'siswaBimbingan']);
    });
});
