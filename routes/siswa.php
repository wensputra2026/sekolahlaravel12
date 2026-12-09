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


// =========================================================================
// PORTAL SISWA
// =========================================================================
Route::prefix('siswa')->group(function () {
    Route::get('/ganti-password', [SiswaPortalController::class, 'showForcePassword'])->name('siswa.force_password');
    Route::post('/ganti-password', [SiswaPortalController::class, 'updateForcePassword'])->name('siswa.force_password.update');
    Route::get('/dashboard', [SiswaPortalController::class, 'dashboard'])->name('siswa.dashboard');
    Route::get('/profil', [SiswaPortalController::class, 'profil'])->name('siswa.profil');
    Route::get('/profile', [SiswaPortalController::class, 'profil']);
    Route::post('/profil/update', [SiswaPortalController::class, 'updateProfil'])->name('siswa.profil.update');
    Route::get('/activity_log', [SiswaPortalController::class, 'activityLog'])->name('siswa.activity_log');
    Route::get('/aktivitas', [SiswaPortalController::class, 'activityLog']);
    Route::get('/skl', [SiswaPortalController::class, 'skl'])->name('siswa.skl');
    Route::get('/skl/file', [SiswaPortalController::class, 'sklFile'])->name('siswa.skl.file');
    Route::get('/e_ijazah', [SiswaPortalController::class, 'eIjazah'])->name('siswa.e_ijazah');
    Route::get('/kelulusan', [SiswaPortalController::class, 'kelulusan'])->name('siswa.kelulusan');
    Route::post('/kelulusan/cek', [SiswaPortalController::class, 'logCekKelulusan'])->name('siswa.kelulusan.cek');
    Route::get('/materi', [SiswaPortalController::class, 'materi'])->name('siswa.materi');
    Route::get('/materi/akses/{id}', [SiswaPortalController::class, 'aksesMateri'])->name('siswa.materi.akses');
    Route::get('/mata_pelajaran', [SiswaPortalController::class, 'mataPelajaran'])->name('siswa.mata_pelajaran');
    Route::get('/mata-pelajaran', [SiswaPortalController::class, 'mataPelajaran']);
    Route::get('/wali_kelas', [SiswaPortalController::class, 'waliKelas'])->name('siswa.wali_kelas');
    Route::get('/wali-kelas', [SiswaPortalController::class, 'waliKelas']);
    Route::get('/bimbingan', [SiswaPortalController::class, 'bimbingan'])->name('siswa.bimbingan');
    Route::get('/guru-wali', [SiswaPortalController::class, 'bimbingan']);
    Route::get('/bk', [SiswaPortalController::class, 'bimbingan']);
    Route::get('/ekstrakurikuler', [SiswaPortalController::class, 'ekstrakurikuler'])->name('siswa.ekstrakurikuler');
    Route::get('/ekskul', [SiswaPortalController::class, 'ekstrakurikuler']);
    Route::get('/nilai', [SiswaPortalController::class, 'nilai'])->name('siswa.nilai');
    Route::get('/jadwal', [SiswaPortalController::class, 'jadwal'])->name('siswa.jadwal');
    Route::get('/absensi', [SiswaPortalController::class, 'absensi'])->name('siswa.absensi');
    Route::get('/absensi/export/excel', [SiswaPortalController::class, 'absensiExportExcel'])->name('siswa.absensi.export.excel');
    Route::get('/absensi/export/pdf', [SiswaPortalController::class, 'absensiExportPdf'])->name('siswa.absensi.export.pdf');
    Route::post('/absensi/submit', [SiswaPortalController::class, 'submitAbsensi'])->name('siswa.absensi.submit');

    // Publikasi Siswa
    Route::get('/blog', [PublikasiController::class, 'posts'])->defaults('type', 'post')->name('siswa.blog');
    Route::get('/agenda', [PublikasiController::class, 'agenda'])->name('siswa.agenda');
    Route::get('/kategori', [PublikasiController::class, 'kategori'])->name('siswa.kategori');
    Route::get('/tag', [PublikasiController::class, 'tag'])->name('siswa.tag');
    Route::get('/komentar', [PublikasiController::class, 'komentar'])->name('siswa.komentar');
});

