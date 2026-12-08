<?php

use App\Http\Controllers\EraporPenilaianController;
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


// Master Data: Mata Pelajaran
Route::prefix('admin/master/mata_pelajaran')->name('admin.master.mata_pelajaran.')->group(function () {
    Route::get('/', [MataPelajaranController::class, 'index'])->name('index');
    Route::get('/create', [MataPelajaranController::class, 'create'])->name('create');
    Route::post('/store', [MataPelajaranController::class, 'store'])->name('store');
    Route::post('/', [MataPelajaranController::class, 'store']);
    Route::get('/edit/{id}', [MataPelajaranController::class, 'edit'])->name('edit');
    Route::match(['post', 'put', 'patch'], '/update/{id}', [MataPelajaranController::class, 'update'])->name('update');
    Route::match(['post', 'delete'], '/delete/{id}', [MataPelajaranController::class, 'destroy'])->name('destroy');
    Route::get('/import_view', [MataPelajaranController::class, 'import_view'])->name('import_view');
    Route::post('/import', [MataPelajaranController::class, 'import'])->name('import');
    Route::get('/download_template', [MataPelajaranController::class, 'download_template'])->name('download_template');
});

// Master Data: Jurusan
Route::prefix('admin/master/jurusan')->name('admin.master.jurusan.')->group(function () {
    Route::get('/', [JurusanController::class, 'index'])->name('index');
    Route::get('/create', [JurusanController::class, 'create'])->name('create');
    Route::post('/store', [JurusanController::class, 'store'])->name('store');
    Route::post('/', [JurusanController::class, 'store']);
    Route::get('/edit/{id}', [JurusanController::class, 'edit'])->name('edit');
    Route::match(['post', 'put', 'patch'], '/update/{id}', [JurusanController::class, 'update'])->name('update');
    Route::match(['post', 'delete'], '/delete/{id}', [JurusanController::class, 'destroy'])->name('destroy');
    Route::get('/import_view', [JurusanController::class, 'import_view'])->name('import_view');
    Route::post('/import', [JurusanController::class, 'import'])->name('import');
    Route::get('/download_template', [JurusanController::class, 'download_template'])->name('download_template');
});

// Master Data: Tahun Ajaran
Route::prefix('admin/master/tahun_ajaran')->name('admin.master.tahun_ajaran.')->group(function () {
    Route::get('/', [TahunAjaranController::class, 'index'])->name('index');
    Route::get('/create', [TahunAjaranController::class, 'create'])->name('create');
    Route::post('/store', [TahunAjaranController::class, 'store'])->name('store');
    Route::get('/edit/{id}', [TahunAjaranController::class, 'edit'])->name('edit');
    Route::match(['post', 'put', 'patch'], '/update/{id}', [TahunAjaranController::class, 'update'])->name('update');
    Route::match(['post', 'delete'], '/delete/{id}', [TahunAjaranController::class, 'destroy'])->name('destroy');
    Route::post('/set_active/{id}', [TahunAjaranController::class, 'setActive'])->name('setActive');
    Route::post('/toggle-lock/{id}', [TahunAjaranController::class, 'toggleLock'])->name('toggleLock');
    Route::post('/switch', [TahunAjaranController::class, 'switchYear'])->name('switch');
});

// Master Data: Kelas
Route::prefix('admin/master/kelas')->name('admin.master.kelas.')->group(function () {
    Route::get('/', [KelasController::class, 'index'])->name('index');
    Route::get('/create', [KelasController::class, 'create'])->name('create');
    Route::post('/store', [KelasController::class, 'store'])->name('store');
    Route::get('/edit/{id}', [KelasController::class, 'edit'])->name('edit');
    Route::match(['post', 'put', 'patch'], '/update/{id}', [KelasController::class, 'update'])->name('update');
    Route::match(['post', 'delete'], '/delete/{id}', [KelasController::class, 'destroy'])->name('destroy');
    Route::post('/bulk_delete', [KelasController::class, 'bulkDelete'])->name('bulk_delete');
    Route::post('/copy_data', [KelasController::class, 'copyData'])->name('copy_data');
    Route::get('/import_view', [KelasController::class, 'import_view'])->name('import_view');
    Route::post('/import', [KelasController::class, 'import'])->name('import');
    Route::get('/download_template', [KelasController::class, 'download_template'])->name('download_template');
    Route::get('/get_list_json', [KelasController::class, 'getListJson'])->name('get_list_json');
    Route::get('/students/{id}', [KelasController::class, 'getStudents'])->name('students');
});

// Master Data: Guru Wali
Route::prefix('admin/master/guru_wali')->name('admin.master.guru_wali.')->group(function () {
    Route::get('/', [GuruWaliController::class, 'index'])->name('index');
    Route::get('/json/{id}', [GuruWaliController::class, 'studentsJson'])->name('json');
    Route::get('/input/{id}', [GuruWaliController::class, 'input'])->name('input');
    Route::post('/save/{id}', [GuruWaliController::class, 'save'])->name('save');
    Route::post('/policy', [GuruWaliController::class, 'savePolicy'])->name('policy');
    Route::post('/sk/store', [GuruWaliController::class, 'storeSk'])->name('sk.store');
    Route::post('/inherit', [GuruWaliController::class, 'inheritContinuity'])->name('inherit');
    Route::post('/sync-bdc', [GuruWaliController::class, 'syncFromBdc'])->name('sync_bdc');
    Route::post('/import-dapodik', [GuruWaliController::class, 'importAbsensiDapodik'])->name('import_dapodik');
    Route::post('/import-dapodik/preview', [GuruWaliController::class, 'previewDapodikImport'])->name('import_dapodik.preview');
    Route::post('/import-dapodik/confirm', [GuruWaliController::class, 'confirmDapodikImport'])->name('import_dapodik.confirm');
    Route::get('/export/excel', [GuruWaliController::class, 'exportExcel'])->name('export.excel');
    Route::get('/export/pdf', [GuruWaliController::class, 'exportPdf'])->name('export.pdf');
});

// Master Data: GTK
Route::prefix('admin/master/gtk')->name('admin.master.gtk.')->group(function () {
    Route::get('/', [GtkController::class, 'index'])->name('index');
    Route::get('/create', [GtkController::class, 'create'])->name('create');
    Route::post('/store', [GtkController::class, 'store'])->name('store');
    Route::get('/show/{id}', [GtkController::class, 'show'])->name('show');
    Route::get('/edit/{id}', [GtkController::class, 'edit'])->name('edit');
    Route::match(['post', 'put', 'patch'], '/update/{id}', [GtkController::class, 'update'])->name('update');
    Route::match(['post', 'delete'], '/delete/{id}', [GtkController::class, 'destroy'])->name('destroy');
    Route::get('/import_view', [GtkController::class, 'import_view'])->name('import_view');
    Route::post('/import', [GtkController::class, 'import'])->name('import');
    Route::post('/sync_dapodik', [GtkController::class, 'syncDapodik'])->name('sync_dapodik');
    Route::get('/download_template', [GtkController::class, 'download_template'])->name('download_template');
    Route::post('/copy_data', [GtkController::class, 'copyData'])->name('copy_data');
});

// Master Data: Siswa & Leger Rapor
Route::prefix('admin/master/siswa')->name('admin.master.siswa.')->group(function () {
    Route::get('/', [SiswaController::class, 'index'])->name('index');
    Route::get('/create', [SiswaController::class, 'create'])->name('create');
    Route::post('/store', [SiswaController::class, 'store'])->name('store');
    Route::get('/edit/{id}', [SiswaController::class, 'edit'])->name('edit');
    Route::match(['post', 'put', 'patch'], '/update/{id}', [SiswaController::class, 'update'])->name('update');
    Route::match(['post', 'delete'], '/delete/{id}', [SiswaController::class, 'destroy'])->name('destroy');
    Route::post('/bulk_delete', [SiswaController::class, 'bulkDelete'])->name('bulk_delete');
    Route::get('/import_view', [SiswaController::class, 'import_view'])->name('import_view');
    Route::post('/import', [SiswaController::class, 'import'])->name('import');
    Route::post('/sync_dapodik', [SiswaController::class, 'syncDapodik'])->name('sync_dapodik');
    Route::get('/download_template', [SiswaController::class, 'download_template'])->name('download_template');
    Route::post('/copy_data', [SiswaController::class, 'copyData'])->name('copy_data');
    Route::get('/nilai_rapor/{id}', [SiswaController::class, 'nilaiRapor'])->name('nilai_rapor');
    Route::post('/save_nilai_rapor', [SiswaController::class, 'saveNilaiRapor'])->name('save_nilai_rapor');
    Route::get('/download_template_leger/{id_kelas}', [SiswaController::class, 'downloadTemplateLeger'])->name('download_template_leger');
    Route::post('/import_leger_rapor', [SiswaController::class, 'importLegerRapor'])->name('import_leger_rapor');
    Route::get('/leger_rapor/{id_kelas?}', [SiswaController::class, 'leger_rapor'])->name('leger_rapor');
});

// Master Data: Jadwal Pelajaran
Route::prefix('admin/master/jadwal')->name('admin.master.jadwal.')->group(function () {
    Route::get('/', [JadwalController::class, 'index'])->name('index');
    Route::get('/create', [JadwalController::class, 'create'])->name('create');
    Route::post('/store', [JadwalController::class, 'store'])->name('store');
    Route::post('/check-conflict', [JadwalController::class, 'checkConflictAjax'])->name('check_conflict');
    Route::post('/copy-year', [JadwalController::class, 'copyFromYear'])->name('copy_year');
    Route::get('/edit/{id}', [JadwalController::class, 'edit'])->name('edit');
    Route::match(['post', 'put', 'patch'], '/update/{id}', [JadwalController::class, 'update'])->name('update');
    Route::match(['post', 'delete'], '/delete/{id}', [JadwalController::class, 'destroy'])->name('destroy');
    Route::get('/exportExcel', [JadwalController::class, 'exportExcel'])->name('exportExcel');
    Route::get('/exportPdf', [JadwalController::class, 'exportPdf'])->name('exportPdf');
    Route::get('/import_view', [JadwalController::class, 'import_view'])->name('import_view');
    Route::post('/import', [JadwalController::class, 'import'])->name('import');
    Route::get('/download_template', [JadwalController::class, 'download_template'])->name('download_template');
});

// Data Alumni
Route::prefix('admin/alumni')->name('admin.alumni.')->group(function () {
    Route::get('/', [AlumniController::class, 'index'])->name('index');
    Route::get('/create', [AlumniController::class, 'create'])->name('create');
    Route::post('/store', [AlumniController::class, 'store'])->name('store');
    Route::get('/edit/{id}', [AlumniController::class, 'edit'])->name('edit');
    Route::match(['post', 'put', 'patch'], '/update/{id}', [AlumniController::class, 'update'])->name('update');
    Route::match(['post', 'delete'], '/delete/{id}', [AlumniController::class, 'destroy'])->name('destroy');
    Route::get('/import_view', [AlumniController::class, 'import_view'])->name('import_view');
    Route::post('/import', [AlumniController::class, 'import'])->name('import');
    Route::get('/download_template', [AlumniController::class, 'download_template'])->name('download_template');
    Route::get('/export-excel', [AlumniController::class, 'exportExcel'])->name('export_excel');
    Route::get('/export-pdf', [AlumniController::class, 'exportPdf'])->name('export_pdf');
});

// Referensi: Data Agama
Route::prefix('admin/master/agama')->name('admin.master.agama.')->group(function () {
    Route::get('/', [AgamaController::class, 'index'])->name('index');
    Route::post('/store', [AgamaController::class, 'store'])->name('store');
    Route::post('/', [AgamaController::class, 'store']);
    Route::match(['post', 'put', 'patch'], '/update/{id}', [AgamaController::class, 'update'])->name('update');
    Route::match(['post', 'delete'], '/delete/{id}', [AgamaController::class, 'destroy'])->name('destroy');
});

// Referensi: Data Referensi Lainnya
Route::prefix('admin/master/ref')->name('admin.master.ref.')->group(function () {
    Route::get('/{table}', [ReferenceController::class, 'index'])->name('index');
    Route::post('/{table}/store', [ReferenceController::class, 'store'])->name('store');
    Route::match(['post', 'put', 'patch'], '/{table}/update/{id}', [ReferenceController::class, 'update'])->name('update');
    Route::match(['post', 'delete'], '/{table}/delete/{id}', [ReferenceController::class, 'destroy'])->name('destroy');
});

// Akademik: Pindah & Kenaikan Kelas
Route::prefix('admin/akademik')->name('admin.akademik.')->group(function () {
    Route::get('/pindah_kelas', [AkademikController::class, 'pindah_kelas'])->name('pindah_kelas');
    Route::post('/process_pindah_kelas', [AkademikController::class, 'process_pindah_kelas'])->name('process_pindah_kelas');
    Route::get('/kenaikan_kelas', [AkademikController::class, 'kenaikan_kelas'])->name('kenaikan_kelas');
    Route::post('/process_kenaikan_kelas', [AkademikController::class, 'process_kenaikan_kelas'])->name('process_kenaikan_kelas');
});

// Materi Belajar (LMS)
Route::prefix('admin/materi')->name('admin.materi.')->group(function () {
    Route::get('/', [LmsController::class, 'index'])->name('index');
    Route::post('/store', [LmsController::class, 'store'])->name('store');
    Route::post('/update/{id}', [LmsController::class, 'update'])->name('update');
    Route::post('/delete/{id}', [LmsController::class, 'destroy'])->name('destroy');
});

// Monitoring & Evaluasi
Route::prefix('admin')->group(function () {
    Route::get('/jurnal', [MonitoringController::class, 'jurnal'])->name('admin.jurnal.index');
    Route::get('/jurnal/export_excel', [MonitoringController::class, 'jurnalExportExcel'])->name('admin.jurnal.export_excel');
    Route::get('/jurnal/export_pdf', [MonitoringController::class, 'jurnalExportPdf'])->name('admin.jurnal.export_pdf');
    Route::get('/jurnal/detail/{id}', [MonitoringController::class, 'jurnal_detail'])->name('admin.jurnal.detail');
    Route::get('/asesmen', [MonitoringController::class, 'asesmen'])->name('admin.asesmen.index');
    Route::get('/remedial', [MonitoringController::class, 'remedial'])->name('admin.remedial.index');

    // Pengolahan Nilai Kurikulum Merdeka & Ekspor Format Resmi e-Rapor SMA v2025.1 (Admin / Operator)
    Route::prefix('erapor-nilai')->name('admin.erapor.')->group(function () {
        Route::get('/', [EraporPenilaianController::class, 'index'])->name('index');
        Route::post('/tp/store', [EraporPenilaianController::class, 'storeTp'])->name('tp.store');
        Route::post('/tp/delete/{id}', [EraporPenilaianController::class, 'deleteTp'])->name('tp.delete');
        Route::post('/tp/upload-template', [EraporPenilaianController::class, 'uploadTpTemplate'])->name('tp.upload_template');
        Route::get('/tp/export-excel', [EraporPenilaianController::class, 'exportTpExcel'])->name('tp.export_excel');
        Route::post('/skema/save', [EraporPenilaianController::class, 'saveSkema'])->name('skema.save');
        Route::post('/nilai/bulk', [EraporPenilaianController::class, 'storeBulkAssessment'])->name('nilai.bulk');
        Route::post('/nilai/delete-session', [EraporPenilaianController::class, 'deleteAssessmentSession'])->name('nilai.delete_session');
        Route::get('/nilai/download-template', [EraporPenilaianController::class, 'downloadDailyTemplate'])->name('nilai.download_template');
        Route::post('/nilai/import-excel', [EraporPenilaianController::class, 'importDailyExcel'])->name('nilai.import_excel');
        Route::get('/nilai/attendance-status', [EraporPenilaianController::class, 'attendanceStatus'])->name('nilai.attendance_status');
        Route::post('/olah/recalculate', [EraporPenilaianController::class, 'recalculateRapor'])->name('olah.recalculate');
        Route::post('/olah/save', [EraporPenilaianController::class, 'saveRaporOverrides'])->name('olah.save');
        Route::post('/nilai/upload-template', [EraporPenilaianController::class, 'uploadNilaiTemplate'])->name('nilai.upload_template');
        Route::get('/nilai/export-excel', [EraporPenilaianController::class, 'exportNilaiExcel'])->name('nilai.export_excel');
    });
    Route::get('/referensi/get_siswa_list', [AbsensiAdminController::class, 'getSiswaList'])->name('admin.referensi.get_siswa_list');
    Route::get('/monitoring', [MonitoringController::class, 'standar'])->name('admin.monitoring.index');
    Route::get('/monitoring/standar/{id}', [MonitoringController::class, 'standarDetail'])->name('admin.monitoring.standar');
    Route::get('/monitoring/standar/export/pdf', [MonitoringController::class, 'standarExportPdf'])->name('admin.monitoring.export_pdf');
    Route::get('/monitoring/export_pdf', [MonitoringController::class, 'export_pdf'])->name('admin.monitoring.standar_pdf');
});

// Manajemen Absensi
Route::prefix('admin/absensi')->name('admin.absensi.')->group(function () {
    Route::get('/settings', [AbsensiAdminController::class, 'settings'])->name('settings');
    Route::post('/settings/update', [AbsensiAdminController::class, 'updateSettings'])->name('settings.update');
    Route::match(['get', 'post'], '/settings/test-wa', [AbsensiAdminController::class, 'testWa'])->name('settings.test_wa');
    Route::match(['get', 'post'], '/settings/test-wa-send', [AbsensiAdminController::class, 'testWaSend'])->name('settings.test_wa_send');
    Route::match(['get', 'post'], '/test_wa', [AbsensiAdminController::class, 'testWa']);
    Route::match(['get', 'post'], '/test_schedule_wa', [AbsensiAdminController::class, 'testScheduleWa']);
    Route::match(['get', 'post'], '/test_notification_siswa', [AbsensiAdminController::class, 'testNotificationSiswa']);
    Route::match(['get', 'post'], '/settings/test-schedule-wa', [AbsensiAdminController::class, 'testScheduleWa'])->name('settings.test_schedule_wa');
    Route::match(['get', 'post'], '/settings/test-notification-siswa', [AbsensiAdminController::class, 'testNotificationSiswa'])->name('settings.test_notification_siswa');
    Route::get('/logs', [AbsensiAdminController::class, 'logs'])->name('logs');
    Route::post('/logs/store_manual', [AbsensiAdminController::class, 'storeManual'])->name('logs.store_manual');
    Route::post('/logs/confirm/{id}', [AbsensiAdminController::class, 'confirm'])->name('logs.confirm');
    Route::post('/logs/reject/{id}', [AbsensiAdminController::class, 'reject'])->name('logs.reject');
    Route::post('/dinas_luar/store', [AbsensiAdminController::class, 'storeDinasLuar'])->name('dinas_luar.store');
    Route::post('/dinas_luar/delete/{id}', [AbsensiAdminController::class, 'deleteDinasLuar'])->name('dinas_luar.delete');
    Route::get('/export/excel', [AbsensiAdminController::class, 'exportExcel'])->name('export.excel');
    Route::get('/export/pdf', [AbsensiAdminController::class, 'exportPdf'])->name('export.pdf');
    Route::get('/get_siswa_list', [AbsensiAdminController::class, 'getSiswaList'])->name('get_siswa_list');
    Route::get('/get_gtk_list', [AbsensiAdminController::class, 'getGtkList'])->name('get_gtk_list');

    // Pendaftaran Wajah (Face Recognition Enrollment — Admin)
    Route::get('/wajah', [FaceEnrollmentController::class, 'index'])->name('wajah.index');
    Route::post('/wajah/save', [FaceEnrollmentController::class, 'saveFace'])->name('wajah.save');
    Route::post('/wajah/reset/{targetType}/{targetId}', [FaceEnrollmentController::class, 'resetFace'])->name('wajah.reset');
});

// Publikasi Konten
Route::prefix('admin')->group(function () {
    Route::get('/halaman', [PublikasiController::class, 'posts'])->defaults('type', 'halaman')->name('admin.halaman.index');
    Route::get('/halaman/create', [PublikasiController::class, 'create_post'])->defaults('type', 'halaman')->name('admin.halaman.create');
    Route::get('/post', [PublikasiController::class, 'posts'])->defaults('type', 'post')->name('admin.post.index');
    Route::get('/post/create', [PublikasiController::class, 'create_post'])->defaults('type', 'post')->name('admin.post.create');
    Route::post('/post/store', [PublikasiController::class, 'store_post'])->name('admin.post.store');
    Route::get('/post/edit/{id}', [PublikasiController::class, 'edit_post'])->name('admin.post.edit');
    Route::post('/post/update/{id}', [PublikasiController::class, 'update_post'])->name('admin.post.update');
    Route::post('/post/delete/{id}', [PublikasiController::class, 'delete_post'])->name('admin.post.delete');
    Route::post('/post/upload_image', [PublikasiController::class, 'upload_post_image'])->name('admin.post.upload_image');

    Route::get('/agenda', [PublikasiController::class, 'agenda'])->name('admin.agenda.index');
    Route::post('/agenda/store', [PublikasiController::class, 'store_agenda'])->name('admin.agenda.store');
    Route::post('/agenda/update/{id}', [PublikasiController::class, 'update_agenda'])->name('admin.agenda.update');
    Route::post('/agenda/delete/{id}', [PublikasiController::class, 'delete_agenda'])->name('admin.agenda.delete');

    Route::get('/polling', [PublikasiController::class, 'polling'])->name('admin.polling.index');
    Route::post('/polling/store', [PublikasiController::class, 'store_polling'])->name('admin.polling.store');
    Route::post('/polling/update/{id}', [PublikasiController::class, 'update_polling'])->name('admin.polling.update');
    Route::post('/polling/toggle/{id}', [PublikasiController::class, 'toggle_polling'])->name('admin.polling.toggle');
    Route::post('/polling/delete/{id}', [PublikasiController::class, 'delete_polling'])->name('admin.polling.delete');

    Route::get('/kategori', [PublikasiController::class, 'kategori'])->name('admin.kategori.index');
    Route::post('/kategori/store', [PublikasiController::class, 'store_kategori'])->name('admin.kategori.store');
    Route::post('/kategori/update/{id}', [PublikasiController::class, 'update_kategori'])->name('admin.kategori.update');
    Route::post('/kategori/delete/{id}', [PublikasiController::class, 'delete_kategori'])->name('admin.kategori.delete');

    Route::get('/tag', [PublikasiController::class, 'tag'])->name('admin.tag.index');
    Route::post('/tag/store', [PublikasiController::class, 'store_tag'])->name('admin.tag.store');
    Route::post('/tag/update/{id}', [PublikasiController::class, 'update_tag'])->name('admin.tag.update');
    Route::post('/tag/delete/{id}', [PublikasiController::class, 'delete_tag'])->name('admin.tag.delete');

    Route::get('/quote', [PublikasiController::class, 'quote'])->name('admin.quote.index');
    Route::post('/quote/store', [PublikasiController::class, 'store_quote'])->name('admin.quote.store');
    Route::post('/quote/update/{id}', [PublikasiController::class, 'update_quote'])->name('admin.quote.update');
    Route::post('/quote/delete/{id}', [PublikasiController::class, 'delete_quote'])->name('admin.quote.delete');

    Route::get('/sambutan', [PublikasiController::class, 'sambutan'])->name('admin.sambutan.index');
    Route::get('/sambutan/create', [PublikasiController::class, 'create_sambutan'])->name('admin.sambutan.create');
    Route::post('/sambutan/store', [PublikasiController::class, 'store_sambutan'])->name('admin.sambutan.store');
    Route::get('/sambutan/edit/{id}', [PublikasiController::class, 'edit_sambutan'])->name('admin.sambutan.edit');
    Route::post('/sambutan/update/{id?}', [PublikasiController::class, 'update_sambutan'])->name('admin.sambutan.update');
    Route::post('/sambutan/delete/{id}', [PublikasiController::class, 'delete_sambutan'])->name('admin.sambutan.delete');

    // Struktur Organisasi (CRUD & Visual Bagan Designer)
    Route::get('/struktur-organisasi', [\App\Http\Controllers\Admin\OrganizationStructureController::class, 'index'])->name('admin.struktur_organisasi.index');
    Route::get('/struktur-organisasi/cetak', [\App\Http\Controllers\Admin\OrganizationStructureController::class, 'printChart'])->name('admin.struktur_organisasi.print');
    Route::post('/struktur-organisasi/store', [\App\Http\Controllers\Admin\OrganizationStructureController::class, 'store'])->name('admin.struktur_organisasi.store');
    Route::post('/struktur-organisasi/update/{id}', [\App\Http\Controllers\Admin\OrganizationStructureController::class, 'update'])->name('admin.struktur_organisasi.update');
    Route::delete('/struktur-organisasi/delete/{id}', [\App\Http\Controllers\Admin\OrganizationStructureController::class, 'destroy'])->name('admin.struktur_organisasi.delete');
    Route::post('/struktur-organisasi/save-design', [\App\Http\Controllers\Admin\OrganizationStructureController::class, 'saveDesign'])->name('admin.struktur_organisasi.save_design');
    Route::post('/struktur-organisasi/sync-gtk', [\App\Http\Controllers\Admin\OrganizationStructureController::class, 'syncFromGtk'])->name('admin.struktur_organisasi.sync_gtk');

    Route::get('/komentar', [PublikasiController::class, 'komentar'])->name('admin.komentar.index');
    Route::post('/komentar/approve/{id}', [PublikasiController::class, 'approve_komentar'])->name('admin.komentar.approve');
    Route::post('/komentar/reject/{id}', [PublikasiController::class, 'reject_komentar'])->name('admin.komentar.reject');
    Route::post('/komentar/reply/{id}', [PublikasiController::class, 'reply_komentar'])->name('admin.komentar.reply');
    Route::post('/komentar/delete/{id}', [PublikasiController::class, 'delete_komentar'])->name('admin.komentar.delete');

    Route::get('/link', [PublikasiController::class, 'link'])->name('admin.link.index');
    Route::post('/link/store', [PublikasiController::class, 'store_link'])->name('admin.link.store');
    Route::post('/link/update/{id}', [PublikasiController::class, 'update_link'])->name('admin.link.update');
    Route::post('/link/delete/{id}', [PublikasiController::class, 'delete_link'])->name('admin.link.delete');

    Route::get('/ekstrakurikuler', [PublikasiController::class, 'ekstrakurikuler'])->name('admin.ekstrakurikuler.index');
    Route::post('/ekstrakurikuler/sync-bdc', [PublikasiController::class, 'sync_ekstrakurikuler_bdc'])->name('admin.ekstrakurikuler.sync_bdc');
    Route::get('/ekstrakurikuler/create', [PublikasiController::class, 'create_ekstrakurikuler'])->name('admin.ekstrakurikuler.create');
    Route::post('/ekstrakurikuler/store', [PublikasiController::class, 'store_ekstrakurikuler'])->name('admin.ekstrakurikuler.store');
    Route::get('/ekstrakurikuler/edit/{id}', [PublikasiController::class, 'edit_ekstrakurikuler'])->name('admin.ekstrakurikuler.edit');
    Route::post('/ekstrakurikuler/update/{id}', [PublikasiController::class, 'update_ekstrakurikuler'])->name('admin.ekstrakurikuler.update');
    Route::post('/ekstrakurikuler/delete/{id}', [PublikasiController::class, 'delete_ekstrakurikuler'])->name('admin.ekstrakurikuler.delete');
    Route::post('/ekstrakurikuler/delete_image/{id}', [PublikasiController::class, 'delete_ekstrakurikuler_image'])->name('admin.ekstrakurikuler.delete_image');

    Route::get('/prestasi', [PublikasiController::class, 'prestasi'])->name('admin.prestasi.index');
    Route::get('/prestasi/create', [PublikasiController::class, 'create_prestasi'])->name('admin.prestasi.create');
    Route::post('/prestasi/store', [PublikasiController::class, 'store_prestasi'])->name('admin.prestasi.store');
    Route::get('/prestasi/edit/{id}', [PublikasiController::class, 'edit_prestasi'])->name('admin.prestasi.edit');
    Route::post('/prestasi/update/{id}', [PublikasiController::class, 'update_prestasi'])->name('admin.prestasi.update');
    Route::post('/prestasi/delete/{id}', [PublikasiController::class, 'delete_prestasi'])->name('admin.prestasi.delete');
    Route::post('/prestasi/delete_image/{id}', [PublikasiController::class, 'delete_prestasi_image'])->name('admin.prestasi.delete_image');

    Route::get('/fasilitas', [PublikasiController::class, 'fasilitas'])->name('admin.fasilitas.index');
    Route::get('/fasilitas/create', [PublikasiController::class, 'create_fasilitas'])->name('admin.fasilitas.create');
    Route::post('/fasilitas/store', [PublikasiController::class, 'store_fasilitas'])->name('admin.fasilitas.store');
    Route::get('/fasilitas/edit/{id}', [PublikasiController::class, 'edit_fasilitas'])->name('admin.fasilitas.edit');
    Route::post('/fasilitas/update/{id}', [PublikasiController::class, 'update_fasilitas'])->name('admin.fasilitas.update');
    Route::post('/fasilitas/delete/{id}', [PublikasiController::class, 'delete_fasilitas'])->name('admin.fasilitas.delete');
    Route::post('/fasilitas/delete_image/{id}', [PublikasiController::class, 'delete_fasilitas_image'])->name('admin.fasilitas.delete_image');
});

// Media & Galeri
Route::prefix('admin')->group(function () {
    Route::get('/galeri/foto', [MediaController::class, 'foto'])->name('admin.galeri.foto');
    Route::get('/galeri/video', [MediaController::class, 'video'])->name('admin.galeri.video');
    Route::post('/galeri/album/store', [MediaController::class, 'store_album'])->name('admin.galeri.album.store');
    Route::post('/galeri/album/update/{id}', [MediaController::class, 'update_album'])->name('admin.galeri.album.update');
    Route::post('/galeri/album/delete/{id}', [MediaController::class, 'delete_album'])->name('admin.galeri.album.delete');
    Route::get('/galeri/album/{id}', [MediaController::class, 'album_detail'])->name('admin.galeri.album.detail');
    Route::post('/galeri/album/{id}/item/store', [MediaController::class, 'store_item'])->name('admin.galeri.item.store');
    Route::post('/galeri/item/delete/{id}', [MediaController::class, 'delete_item'])->name('admin.galeri.item.delete');

    Route::get('/slider', [MediaController::class, 'slider'])->name('admin.slider.index');
    Route::post('/slider/store', [MediaController::class, 'store_slider'])->name('admin.slider.store');
    Route::post('/slider/update/{id}', [MediaController::class, 'update_slider'])->name('admin.slider.update');
    Route::post('/slider/delete/{id}', [MediaController::class, 'delete_slider'])->name('admin.slider.delete');

    Route::get('/download', [MediaController::class, 'download'])->name('admin.download.index');
    Route::post('/download/store', [MediaController::class, 'store_download'])->name('admin.download.store');
    Route::post('/download/update/{id}', [MediaController::class, 'update_download'])->name('admin.download.update');
    Route::post('/download/delete/{id}', [MediaController::class, 'delete_download'])->name('admin.download.delete');
});

// Profil Sekolah & Interaksi & Permintaan Data
Route::prefix('admin')->group(function () {
    Route::get('/profil_sekolah', [SchoolInfoController::class, 'profil'])->name('admin.profil_sekolah');
    Route::post('/profil_sekolah/update', [SchoolInfoController::class, 'updateProfil'])->name('admin.profil_sekolah.update');

    Route::get('/bukutamu', [SchoolInfoController::class, 'bukutamu'])->name('admin.bukutamu.index');
    Route::post('/bukutamu/toggle/{id}', [SchoolInfoController::class, 'toggleBukutamu'])->name('admin.bukutamu.toggle');
    Route::post('/bukutamu/delete/{id}', [SchoolInfoController::class, 'deleteBukutamu'])->name('admin.bukutamu.delete');

    Route::get('/kontak', [SchoolInfoController::class, 'kontak'])->name('admin.kontak.index');
    Route::post('/kontak/read/{id}', [SchoolInfoController::class, 'markReadKontak'])->name('admin.kontak.read');
    Route::post('/kontak/delete/{id}', [SchoolInfoController::class, 'deleteKontak'])->name('admin.kontak.delete');

    Route::get('/perubahan_data', [SchoolInfoController::class, 'perubahan_data'])->name('admin.perubahan_data.index');
    Route::post('/perubahan_data/approve/{id}', [SchoolInfoController::class, 'approve_perubahan'])->name('admin.perubahan_data.approve');
    Route::post('/perubahan_data/reject/{id}', [SchoolInfoController::class, 'reject_perubahan'])->name('admin.perubahan_data.reject');
});

// PPDB Online
Route::prefix('admin/ppdb')->name('admin.ppdb.')->group(function () {
    Route::get('/settings', [PpdbAdminController::class, 'settings'])->name('settings');
    Route::post('/updateSettings', [PpdbAdminController::class, 'updateSettings'])->name('updateSettings');
    Route::get('/registrations', [PpdbAdminController::class, 'registrations'])->name('registrations');
    Route::get('/export/excel', [PpdbAdminController::class, 'exportExcel'])->name('export.excel');
    Route::get('/export/pdf', [PpdbAdminController::class, 'exportPdf'])->name('export.pdf');
    Route::get('/detail/{id}', [PpdbAdminController::class, 'detail'])->name('detail');
    Route::post('/delete/{id}', [PpdbAdminController::class, 'destroyRegistration'])->name('delete');
    Route::get('/selection', [PpdbAdminController::class, 'registrations'])->defaults('filter', 'selection')->name('selection');
    Route::get('/accepted', [PpdbAdminController::class, 'registrations'])->defaults('filter', 'accepted')->name('accepted');
    Route::get('/rejected', [PpdbAdminController::class, 'registrations'])->defaults('filter', 'rejected')->name('rejected');
    Route::post('/updateStatus/{id}', [PpdbAdminController::class, 'updateStatus'])->name('updateStatus');
    Route::get('/waves', [PpdbAdminController::class, 'waves'])->name('waves');
    Route::post('/waves/store', [PpdbAdminController::class, 'storeWave'])->name('waves.store');
    Route::post('/waves/update/{id}', [PpdbAdminController::class, 'updateWave'])->name('waves.update');
    Route::post('/waves/delete/{id}', [PpdbAdminController::class, 'deleteWave'])->name('waves.delete');
    Route::get('/quotas', [PpdbAdminController::class, 'quotas'])->name('quotas');
    Route::post('/quotas/store', [PpdbAdminController::class, 'storeQuota'])->name('quotas.store');
    Route::post('/quotas/update/{id}', [PpdbAdminController::class, 'updateQuota'])->name('quotas.update');
    Route::post('/quotas/delete/{id}', [PpdbAdminController::class, 'deleteQuota'])->name('quotas.delete');
    Route::get('/paths', [PpdbAdminController::class, 'paths'])->name('paths');
    Route::post('/paths/store', [PpdbAdminController::class, 'storePath'])->name('paths.store');
    Route::post('/paths/update/{id}', [PpdbAdminController::class, 'updatePath'])->name('paths.update');
    Route::post('/paths/delete/{id}', [PpdbAdminController::class, 'deletePath'])->name('paths.delete');
});

// Admin Sistem: Activity Logs, Users, Utility, Backup
Route::prefix('admin')->group(function () {
    Route::get('/activity', [ActivityController::class, 'index'])->name('admin.activity.index');
    Route::get('/activity/gtk', [ActivityController::class, 'gtk'])->name('admin.activity.gtk');
    Route::post('/activity/clear_logs', [ActivityController::class, 'clearLogs'])->name('admin.activity.clear');

    Route::get('/users/admin', [UserController::class, 'index'])->defaults('group', 'admin')->name('admin.users.admin');
    Route::get('/users/gtk', [UserController::class, 'index'])->defaults('group', 'gtk')->name('admin.users.gtk');
    Route::get('/users/siswa', [UserController::class, 'index'])->defaults('group', 'siswa')->name('admin.users.siswa');
    Route::get('/users/role', [UserController::class, 'roles'])->name('admin.users.role');
    Route::post('/users/store', [UserController::class, 'store'])->name('admin.users.store');
    Route::post('/users/update/{id}', [UserController::class, 'update'])->name('admin.users.update');
    Route::post('/users/delete/{id}', [UserController::class, 'destroy'])->name('admin.users.delete');
    Route::post('/users/reset_password/{id}', [UserController::class, 'resetPassword'])->name('admin.users.reset_password');
    Route::post('/users/toggle_status/{id}', [UserController::class, 'toggleStatus'])->name('admin.users.toggle_status');
    Route::post('/users/generate_class_users', [UserController::class, 'generateClassUsers'])->name('admin.users.generate_siswa');
    Route::post('/users/generate_gtk_users', [UserController::class, 'generateGtkUsers'])->name('admin.users.generate_gtk');
    Route::post('/users/sync_sso_gtk', [UserController::class, 'syncSsoGtk'])->name('admin.users.sync_sso_gtk');

    Route::get('/utility', [UtilityController::class, 'index'])->name('admin.utility.index');
    Route::get('/utility/dapodik', [SyncDataController::class, 'index'])->name('admin.utility.dapodik');
    Route::post('/utility/dapodik/sync', [SyncDataController::class, 'syncDapodik'])->name('admin.utility.dapodik.sync');
    Route::post('/utility/dapodik/bdc-config', [SyncDataController::class, 'saveBdcConfig'])->name('admin.utility.dapodik.bdc_config');
    Route::post('/utility/dapodik/bdc-test', [SyncDataController::class, 'testBdcConnection'])->name('admin.utility.dapodik.bdc_test');
    Route::post('/utility/dapodik/bdc-pull', [SyncDataController::class, 'pullFromBdc'])->name('admin.utility.dapodik.bdc_pull');
    Route::post('/utility/sync_classes', [SyncDataController::class, 'syncClasses'])->name('admin.utility.sync_classes');
    Route::get('/syncdata/import_gtk', [SyncDataController::class, 'index'])->name('admin.syncdata.import_gtk');
    Route::get('/syncdata/import_siswa', [SyncDataController::class, 'index'])->name('admin.syncdata.import_siswa');
    Route::post('/utility/save', [UtilityController::class, 'saveSettings'])->name('admin.utility.save');
    Route::post('/utility/mobile-app', [UtilityController::class, 'saveMobileApp'])->name('admin.utility.mobile_app');
    Route::post('/utility/maintenance', [UtilityController::class, 'toggleMaintenance'])->name('admin.utility.maintenance');
    Route::post('/utility/menu/store', [UtilityController::class, 'storeMenu'])->name('admin.utility.menu.store');
    Route::post('/utility/menu/update/{id}', [UtilityController::class, 'updateMenu'])->name('admin.utility.menu.update');
    Route::post('/utility/menu/reorder', [UtilityController::class, 'reorderMenus'])->name('admin.utility.menu.reorder');
    Route::post('/utility/menu/toggle/{id}', [UtilityController::class, 'toggleMenu'])->name('admin.utility.menu.toggle');
    Route::post('/utility/menu/delete/{id}', [UtilityController::class, 'deleteMenu'])->name('admin.utility.menu.delete');
    Route::post('/utility/clear_cache', [UtilityController::class, 'clearCache'])->name('admin.utility.clear_cache');
    Route::post('/utility/purge-plain-passwords', [UtilityController::class, 'purgePlainPasswords'])->name('admin.utility.purge_plain_passwords');

    Route::get('/backup', [BackupController::class, 'index'])->name('admin.backup.index');
    Route::post('/backup/create', [BackupController::class, 'create'])->name('admin.backup.create');
    Route::post('/backup/restore', [BackupController::class, 'restore'])->name('admin.backup.restore');
    Route::get('/backup/download/{filename}', [BackupController::class, 'download'])->name('admin.backup.download');
    Route::post('/backup/delete/{filename}', [BackupController::class, 'destroy'])->name('admin.backup.delete');
    Route::post('/backup/cloud-config', [BackupController::class, 'saveCloudConfig'])->name('admin.backup.cloud_config');
    Route::post('/backup/cloud-run', [BackupController::class, 'runCloudNow'])->name('admin.backup.cloud_run');

    // Admin Kurikulum
    Route::get('/kurikulum', [KurikulumController::class, 'index'])->name('admin.kurikulum.index');
    Route::get('/kurikulum/pk', [KurikulumController::class, 'pk'])->name('admin.kurikulum.pk');
    Route::post('/kurikulum/pk/store', [KurikulumController::class, 'storePk'])->name('admin.kurikulum.pk.store');
    Route::post('/kurikulum/pk/update/{id}', [KurikulumController::class, 'updatePk'])->name('admin.kurikulum.pk.update');
    Route::post('/kurikulum/pk/delete/{id}', [KurikulumController::class, 'deletePk'])->name('admin.kurikulum.pk.delete');
    Route::get('/kurikulum/dokumen', [KurikulumController::class, 'dokumen'])->name('admin.kurikulum.dokumen');
    Route::post('/kurikulum/dokumen/store', [KurikulumController::class, 'storeDokumen'])->name('admin.kurikulum.dokumen.store');
    Route::post('/kurikulum/dokumen/update/{id}', [KurikulumController::class, 'updateDokumen'])->name('admin.kurikulum.dokumen.update');
    Route::post('/kurikulum/dokumen/delete/{id}', [KurikulumController::class, 'deleteDokumen'])->name('admin.kurikulum.dokumen.delete');
    Route::get('/kurikulum/verifikasi_perangkat', [KurikulumController::class, 'verifikasiPerangkat'])->name('admin.kurikulum.verifikasi');
    Route::post('/kurikulum/verifikasi_perangkat/approve/{id}', [KurikulumController::class, 'approvePerangkat'])->name('admin.kurikulum.verifikasi.approve');
    Route::post('/kurikulum/verifikasi_perangkat/reject/{id}', [KurikulumController::class, 'rejectPerangkat'])->name('admin.kurikulum.verifikasi.reject');
    Route::post('/kurikulum/verifikasi_perangkat/{id}', [KurikulumController::class, 'updateVerifikasi'])->name('admin.kurikulum.verifikasi.update');

    // Kelulusan Kelas XII & Laporan Cek (terintegrasi Admin & Tata Usaha)
    Route::get('/kelulusan', [KelulusanController::class, 'index'])->name('admin.kelulusan.index');
    Route::post('/kelulusan/settings', [KelulusanController::class, 'saveSettings'])->name('admin.kelulusan.settings');
    Route::post('/kelulusan/status/{siswaId}', [KelulusanController::class, 'updateStatus'])->name('admin.kelulusan.status');
    Route::post('/kelulusan/bulk-status', [KelulusanController::class, 'bulkSetStatus'])->name('admin.kelulusan.bulk_status');
    Route::post('/kelulusan/reset-cek/{siswaId}', [KelulusanController::class, 'resetCheck'])->name('admin.kelulusan.reset_cek');
    Route::post('/kelulusan/skl/upload/{siswaId}', [KelulusanController::class, 'uploadSkl'])->name('admin.kelulusan.skl.upload');
    Route::post('/kelulusan/skl/bulk-upload', [KelulusanController::class, 'bulkUploadSkl'])->name('admin.kelulusan.skl.bulk_upload');
    Route::post('/kelulusan/skl/delete/{siswaId}', [KelulusanController::class, 'deleteSkl'])->name('admin.kelulusan.skl.delete');
    Route::get('/kelulusan/skl/view/{siswaId}', [KelulusanController::class, 'viewSkl'])->name('admin.kelulusan.skl.view');
    Route::get('/kelulusan/export/excel', [KelulusanController::class, 'exportExcel'])->name('admin.kelulusan.export.excel');
    Route::get('/kelulusan/export/pdf', [KelulusanController::class, 'printReport'])->name('admin.kelulusan.export.pdf');
});

