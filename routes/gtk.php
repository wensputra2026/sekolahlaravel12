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


// =========================================================================
// PORTAL GTK: Core, Kepala Sekolah, Wali Kelas
// =========================================================================
Route::prefix('gtk')->group(function () {
    Route::get('/dashboard', [GtkCoreController::class, 'dashboard'])->name('gtk.dashboard');
    Route::get('/profile', [GtkCoreController::class, 'profile'])->name('gtk.profile');
    Route::post('/profile/update', [GtkCoreController::class, 'updateProfile'])->name('gtk.profile.update');
    Route::get('/activity_log', [GtkCoreController::class, 'activityLog'])->name('gtk.activity_log');
    Route::get('/aktivitas', [GtkCoreController::class, 'activityLog']);

    Route::get('/materi', [GtkCoreController::class, 'materi'])->name('gtk.materi');
    Route::post('/materi/store', [GtkCoreController::class, 'storeMateri'])->name('gtk.materi.store');
    Route::post('/materi/update/{id}', [GtkCoreController::class, 'updateMateri'])->name('gtk.materi.update');
    Route::post('/materi/delete/{id}', [GtkCoreController::class, 'deleteMateri'])->name('gtk.materi.delete');
    Route::post('/materi/upload-image', [GtkCoreController::class, 'uploadMateriImage'])->name('gtk.materi.upload_image');

    Route::get('/absensi', [GtkCoreController::class, 'absensi'])->name('gtk.absensi');
    Route::get('/wajah-mandiri', [FaceEnrollmentController::class, 'gtkSelfEnroll'])->name('gtk.wajah_mandiri');
    Route::post('/wajah-mandiri/save', [FaceEnrollmentController::class, 'gtkSelfEnrollSave'])->name('gtk.wajah_mandiri.save');
    Route::post('/absensi/submit', [GtkCoreController::class, 'submitAbsensi'])->name('gtk.absensi.submit');
    Route::get('/absensi/rekap', [GtkCoreController::class, 'absensiRekap'])->name('gtk.absensi.rekap');
    Route::get('/absensi/rekap/pdf', [GtkCoreController::class, 'absensiRekapPdf'])->name('gtk.absensi.rekap.pdf');
    Route::get('/absensi/rekap/excel', [GtkCoreController::class, 'absensiRekapExcel'])->name('gtk.absensi.rekap.excel');

    Route::get('/guru-wali', [GtkCoreController::class, 'guruWali'])->name('gtk.guru_wali');
    Route::get('/guru_wali', [GtkCoreController::class, 'guruWali']);
    Route::get('/guru-wali/catatan/{id}/json', [GtkCoreController::class, 'guruWaliCatatanJson'])->name('gtk.guru_wali.catatan.json');
    Route::get('/guru_wali/catatan/{id}/json', [GtkCoreController::class, 'guruWaliCatatanJson']);
    Route::get('/guru-wali/catatan/{id}', [GtkCoreController::class, 'guruWaliCatatan'])->name('gtk.guru_wali.catatan');
    Route::get('/guru_wali/catatan/{id}', [GtkCoreController::class, 'guruWaliCatatan']);
    Route::post('/guru-wali/catatan/store', [GtkCoreController::class, 'storeCatatanPendampingan'])->name('gtk.guru_wali.catatan.store');
    Route::post('/guru-wali/simpan_catatan', [GtkCoreController::class, 'storeCatatanPendampingan']);
    Route::post('/guru-wali/catatan/delete/{id}', [GtkCoreController::class, 'deleteCatatanPendampingan'])->name('gtk.guru_wali.catatan.delete');
    Route::post('/guru-wali/hapus_catatan/{id}', [GtkCoreController::class, 'deleteCatatanPendampingan']);
    Route::post('/guru-wali/rencana/store', [GtkCoreController::class, 'storeRencanaGuruWali'])->name('gtk.guru_wali.rencana.store');
    Route::post('/guru-wali/kolaborasi/store', [GtkCoreController::class, 'storeKolaborasiGuruWali'])->name('gtk.guru_wali.kolaborasi.store');
    Route::post('/guru-wali/kolaborasi/{id}/reply', [GtkCoreController::class, 'replyKolaborasiGuruWali'])->name('gtk.guru_wali.kolaborasi.reply');
    Route::post('/guru-wali/komunikasi-ortu/store', [GtkCoreController::class, 'storeKomunikasiOrtuGuruWali'])->name('gtk.guru_wali.komunikasi_ortu.store');
    Route::post('/guru-wali/laporan/store', [GtkCoreController::class, 'storeLaporanGuruWali'])->name('gtk.guru_wali.laporan.store');
    Route::get('/guru-wali/laporan/cetak', [GtkCoreController::class, 'exportLaporanGuruWali'])->name('gtk.guru_wali.laporan.cetak');

    Route::get('/perangkat', [GtkCoreController::class, 'perangkat'])->name('gtk.perangkat');
    Route::get('/perangkat-ajar', [GtkCoreController::class, 'perangkat']);
    Route::get('/perangkat_ajar', [GtkCoreController::class, 'perangkat']);
    Route::post('/perangkat/store', [GtkCoreController::class, 'storePerangkat'])->name('gtk.perangkat.store');
    Route::post('/perangkat/update/{id}', [GtkCoreController::class, 'updatePerangkat'])->name('gtk.perangkat.update');
    Route::post('/perangkat/delete/{id}', [GtkCoreController::class, 'deletePerangkat'])->name('gtk.perangkat.delete');
    Route::post('/perangkat/pendukung/store', [GtkCoreController::class, 'storePendukung'])->name('gtk.perangkat.pendukung.store');
    Route::post('/perangkat/pendukung/delete/{id}', [GtkCoreController::class, 'deletePendukung'])->name('gtk.perangkat.pendukung.delete');

    Route::get('/jadwal', [GtkCoreController::class, 'jadwal'])->name('gtk.jadwal');
    Route::get('/jadwal/export_excel', [GtkCoreController::class, 'jadwalExportExcel'])->name('gtk.jadwal.export_excel');
    Route::get('/jadwal/export_pdf', [GtkCoreController::class, 'jadwalExportPdf'])->name('gtk.jadwal.export_pdf');
    Route::get('/jurnal', [GtkCoreController::class, 'jurnal'])->name('gtk.jurnal');
    Route::get('/jurnal/create', [GtkCoreController::class, 'createJurnal'])->name('gtk.jurnal.create');
    Route::get('/jurnal/edit/{id}', [GtkCoreController::class, 'editJurnal'])->name('gtk.jurnal.edit');
    Route::get('/jurnal/students/{guruMapelId}', [GtkCoreController::class, 'getJurnalStudents'])->name('gtk.jurnal.students');
    Route::get('/jurnal/export_excel', [GtkCoreController::class, 'jurnalExportExcel'])->name('gtk.jurnal.export_excel');
    Route::get('/jurnal/export_pdf', [GtkCoreController::class, 'jurnalExportPdf'])->name('gtk.jurnal.export_pdf');
    Route::post('/jurnal/store', [GtkCoreController::class, 'storeJurnal'])->name('gtk.jurnal.store');
    Route::post('/jurnal/update/{id}', [GtkCoreController::class, 'updateJurnal'])->name('gtk.jurnal.update');
    Route::post('/jurnal/delete/{id}', [GtkCoreController::class, 'deleteJurnal'])->name('gtk.jurnal.delete');

    Route::get('/asesmen', [GtkCoreController::class, 'asesmen'])->name('gtk.asesmen');
    Route::post('/asesmen/store', [GtkCoreController::class, 'storeAsesmen'])->name('gtk.asesmen.store');
    Route::post('/asesmen/bulk', [GtkCoreController::class, 'storeBulkAsesmen'])->name('gtk.asesmen.bulk');
    Route::post('/asesmen/update/{id}', [GtkCoreController::class, 'updateAsesmen'])->name('gtk.asesmen.update');
    Route::post('/asesmen/update_kkm', [GtkCoreController::class, 'updateKkm'])->name('gtk.asesmen.update_kkm');
    Route::get('/asesmen/template', [GtkCoreController::class, 'downloadTemplateAsesmen'])->name('gtk.asesmen.template');
    Route::post('/asesmen/import', [GtkCoreController::class, 'importAsesmen'])->name('gtk.asesmen.import');
    Route::post('/asesmen/delete/{id}', [GtkCoreController::class, 'deleteAsesmen'])->name('gtk.asesmen.delete');

    Route::get('/remedial', [GtkCoreController::class, 'remedial'])->name('gtk.remedial');
    Route::post('/remedial/store', [GtkCoreController::class, 'storeRemedial'])->name('gtk.remedial.store');
    Route::post('/remedial/update/{id}', [GtkCoreController::class, 'updateRemedial'])->name('gtk.remedial.update');
    Route::post('/remedial/delete/{id}', [GtkCoreController::class, 'deleteRemedial'])->name('gtk.remedial.delete');

    // Pengolahan Nilai Kurikulum Merdeka & Ekspor Format Resmi e-Rapor SMA v2025.1
    Route::prefix('erapor-nilai')->name('gtk.erapor.')->group(function () {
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

    // GTK Publikasi (delegates cleanly to PublikasiController)
    Route::get('/blog', [PublikasiController::class, 'posts'])->defaults('type', 'post')->name('gtk.blog');
    Route::get('/agenda', [PublikasiController::class, 'agenda'])->name('gtk.agenda');
    Route::get('/kategori', [PublikasiController::class, 'kategori'])->name('gtk.kategori');
    Route::get('/tag', [PublikasiController::class, 'tag'])->name('gtk.tag');
    Route::get('/komentar', [PublikasiController::class, 'komentar'])->name('gtk.komentar');

    // Kepala Sekolah
    foreach (['kepala-sekolah', 'kepala_sekolah'] as $ksPrefix) {
        Route::prefix($ksPrefix)->group(function () {
            Route::get('/', [KepalaSekolahController::class, 'index']);
            Route::get('/supervisi-akademik', [KepalaSekolahController::class, 'supervisiAkademik']);
            Route::get('/supervisi_akademik', [KepalaSekolahController::class, 'supervisiAkademik']);
            Route::post('/supervisi-akademik/status/{id}', [KepalaSekolahController::class, 'updateSupervisiStatus']);
            Route::get('/validasi-dokumen', [KepalaSekolahController::class, 'validasiDokumen']);
            Route::get('/validasi_dokumen', [KepalaSekolahController::class, 'validasiDokumen']);
            Route::post('/validasi-dokumen/program/{id}', [KepalaSekolahController::class, 'updateProgramStatus']);
            Route::get('/laporan-kinerja', [KepalaSekolahController::class, 'laporanKinerja']);
            Route::get('/laporan_kinerja', [KepalaSekolahController::class, 'laporanKinerja']);
            Route::get('/monitoring-absensi', [KepalaSekolahController::class, 'monitoringAbsensi']);
            Route::get('/monitoring_absensi', [KepalaSekolahController::class, 'monitoringAbsensi']);
            Route::get('/monitoring-jurnal', [KepalaSekolahController::class, 'monitoringJurnal']);
            Route::get('/monitoring_jurnal', [KepalaSekolahController::class, 'monitoringJurnal']);
        });
    }

    // Wali Kelas
    Route::post('/wali-kelas/absensi/submit', [WaliKelasController::class, 'submitAbsensi'])->name('gtk.wali_kelas.absensi.submit');
    Route::post('/wali-kelas/absensi/confirm/{id}', [WaliKelasController::class, 'confirmAbsensi'])->name('gtk.wali_kelas.absensi.confirm');
    Route::post('/wali-kelas/absensi/reject/{id}', [WaliKelasController::class, 'rejectAbsensi'])->name('gtk.wali_kelas.absensi.reject');
    Route::post('/wali-kelas/perubahan/store', [WaliKelasController::class, 'storePerubahan'])->name('gtk.wali_kelas.perubahan.store');
    Route::post('/wali-kelas/update_contact', [WaliKelasController::class, 'updateContact'])->name('gtk.wali_kelas.update_contact');
    Route::post('/wali-kelas/upload_ijazah', [WaliKelasController::class, 'uploadIjazah'])->name('gtk.wali_kelas.upload_ijazah');
    Route::post('/wali-kelas/req_perubahan_submit', [WaliKelasController::class, 'reqPerubahanSubmit'])->name('gtk.wali_kelas.req_perubahan.submit');
    Route::post('/wali-kelas/generate_student_users', [WaliKelasController::class, 'generateStudentUsers'])->name('gtk.wali_kelas.generate_users');
    foreach (['wali-kelas', 'wali_kelas'] as $wkPrefix) {
        Route::prefix($wkPrefix)->group(function () use ($wkPrefix) {
            Route::get('/', [WaliKelasController::class, 'index']);
            Route::get('/get_attendance_stats', [WaliKelasController::class, 'getAttendanceStats']);
            Route::get('/guru', [WaliKelasController::class, 'guru']);
            Route::get('/absensi', [WaliKelasController::class, 'absensi']);
            Route::get('/rekap-harian', [WaliKelasController::class, 'rekapHarian']);
            Route::get('/rekap_harian', [WaliKelasController::class, 'rekapHarian']);
            Route::get('/rekap_harian/export/excel', [WaliKelasController::class, 'exportRekapHarianExcel']);
            Route::get('/rekap_harian/export/pdf', [WaliKelasController::class, 'printRekapHarian']);
            Route::get('/leger', [WaliKelasController::class, 'leger']);
            Route::get('/export_students_excel', [WaliKelasController::class, 'exportStudentsExcel']);
            Route::get('/export_students_pdf', [WaliKelasController::class, 'exportStudentsPdf']);
            Route::get('/export_leger_excel', [WaliKelasController::class, 'exportLegerExcel']);
            Route::get('/export_leger_pdf', [WaliKelasController::class, 'exportLegerPdf']);
            Route::get('/generate_student_users', [WaliKelasController::class, 'generateStudentUsers']);
            Route::get('/catatan/{id}/json', [WaliKelasController::class, 'catatanJson']);
            Route::get('/catatan/{id}', [WaliKelasController::class, 'catatan']);
            Route::post('/simpan_catatan', [WaliKelasController::class, 'simpanCatatan']);
            Route::post('/hapus_catatan/{id}', [WaliKelasController::class, 'hapusCatatan']);
            Route::get('/leger-rapor', [WaliKelasController::class, 'legerRapor']);
            Route::get('/leger_rapor', [WaliKelasController::class, 'legerRapor']);
            Route::get('/riwayat_perubahan', [WaliKelasController::class, 'riwayatPerubahan']);
            Route::get('/riwayat-perubahan', [WaliKelasController::class, 'riwayatPerubahan']);
            Route::get('/req_perubahan/{id}', [WaliKelasController::class, 'reqPerubahan']);
            Route::get('/req-perubahan/{id}', [WaliKelasController::class, 'reqPerubahan']);
            if ($wkPrefix === 'wali_kelas') {
                Route::post('/absensi/submit', [WaliKelasController::class, 'submitAbsensi']);
                Route::post('/absensi/confirm/{id}', [WaliKelasController::class, 'confirmAbsensi']);
                Route::post('/absensi/reject/{id}', [WaliKelasController::class, 'rejectAbsensi']);
                Route::post('/req_perubahan_submit', [WaliKelasController::class, 'reqPerubahanSubmit']);
                Route::post('/upload_ijazah', [WaliKelasController::class, 'uploadIjazah']);
                Route::post('/update_contact', [WaliKelasController::class, 'updateContact']);
            }
            Route::get('/wajah', [FaceEnrollmentController::class, 'index']);
            Route::post('/wajah/save', [FaceEnrollmentController::class, 'saveFace']);
            Route::post('/wajah/reset/{targetType}/{targetId}', [FaceEnrollmentController::class, 'resetFace']);
        });
    }

    // Kurikulum (Tugas Tambahan)
    Route::prefix('kurikulum')->group(function () {
        Route::get('/', [KurikulumController::class, 'index']);
        Route::get('/perencanaan/pk', [KurikulumController::class, 'pk']);
        Route::post('/perencanaan/pk/store', [KurikulumController::class, 'storePk']);
        Route::post('/perencanaan/pk/update/{id}', [KurikulumController::class, 'updatePk']);
        Route::post('/perencanaan/pk/delete/{id}', [KurikulumController::class, 'deletePk']);
        Route::get('/perencanaan/dokumen', [KurikulumController::class, 'dokumen']);
        Route::post('/perencanaan/dokumen/store', [KurikulumController::class, 'storeDokumen']);
        Route::post('/perencanaan/dokumen/update/{id}', [KurikulumController::class, 'updateDokumen']);
        Route::post('/perencanaan/dokumen/delete/{id}', [KurikulumController::class, 'deleteDokumen']);
        Route::get('/pk', [KurikulumController::class, 'pk']);
        Route::post('/pk/store', [KurikulumController::class, 'storePk']);
        Route::post('/pk/update/{id}', [KurikulumController::class, 'updatePk']);
        Route::post('/pk/delete/{id}', [KurikulumController::class, 'deletePk']);
        Route::get('/dokumen', [KurikulumController::class, 'dokumen']);
        Route::post('/dokumen/store', [KurikulumController::class, 'storeDokumen']);
        Route::post('/dokumen/update/{id}', [KurikulumController::class, 'updateDokumen']);
        Route::post('/dokumen/delete/{id}', [KurikulumController::class, 'deleteDokumen']);
        Route::get('/verifikasi_perangkat', [KurikulumController::class, 'verifikasiPerangkat']);
        Route::post('/verifikasi_perangkat/approve/{id}', [KurikulumController::class, 'approvePerangkat']);
        Route::post('/verifikasi_perangkat/reject/{id}', [KurikulumController::class, 'rejectPerangkat']);
        Route::post('/verifikasi_perangkat/{id}', [KurikulumController::class, 'updateVerifikasi']);
        Route::get('/jurnal', [MonitoringController::class, 'jurnal']);
        Route::get('/monitoring', [MonitoringController::class, 'standar']);
        Route::get('/monitoring/standar/{id}', [MonitoringController::class, 'standarDetail']);
    });

    // Perpustakaan
    Route::get('/pustakawan', [PerpustakaanController::class, 'index']);
    Route::prefix('perpustakaan')->group(function () {
        Route::get('/', [PerpustakaanController::class, 'index']);
        Route::get('/index', [PerpustakaanController::class, 'index']);
        Route::get('/scan', [PerpustakaanController::class, 'scan']);
        Route::post('/scan/lookup', [PerpustakaanController::class, 'scanLookup']);
        Route::post('/scan/store', [PerpustakaanController::class, 'scanStore']);
        Route::get('/buku', [PerpustakaanController::class, 'buku']);
        Route::get('/buku/download_template', [PerpustakaanController::class, 'downloadTemplateBuku']);
        Route::post('/buku/import', [PerpustakaanController::class, 'importBuku']);
        Route::post('/buku/store', [PerpustakaanController::class, 'storeBuku']);
        Route::post('/buku/update/{id}', [PerpustakaanController::class, 'updateBuku']);
        Route::post('/buku/delete/{id}', [PerpustakaanController::class, 'deleteBuku']);
        Route::get('/kategori', [PerpustakaanController::class, 'kategori']);
        Route::post('/kategori/store', [PerpustakaanController::class, 'storeKategori']);
        Route::post('/kategori/update/{id}', [PerpustakaanController::class, 'updateKategori']);
        Route::post('/kategori/delete/{id}', [PerpustakaanController::class, 'deleteKategori']);
        Route::get('/anggota', [PerpustakaanController::class, 'anggota']);
        Route::post('/anggota/sync', [PerpustakaanController::class, 'syncAnggota']);
        Route::get('/anggota/card/{id}', [PerpustakaanController::class, 'cardAnggota']);
        Route::post('/anggota/store', [PerpustakaanController::class, 'storeAnggota']);
        Route::post('/anggota/update/{id}', [PerpustakaanController::class, 'updateAnggota']);
        Route::post('/anggota/delete/{id}', [PerpustakaanController::class, 'deleteAnggota']);
        Route::get('/pinjam', [PerpustakaanController::class, 'pinjam']);
        Route::post('/pinjam/store', [PerpustakaanController::class, 'storePinjam']);
        Route::post('/pinjam/delete/{id}', [PerpustakaanController::class, 'deletePinjam']);
        Route::get('/kembali', [PerpustakaanController::class, 'kembali']);
        Route::post('/kembali/proses/{id}', [PerpustakaanController::class, 'prosesKembali']);
        Route::get('/stock-opname', [PerpustakaanController::class, 'stockOpname']);
        Route::post('/stock-opname/store', [PerpustakaanController::class, 'storeStockOpname']);
        Route::post('/stock-opname/delete/{id}', [PerpustakaanController::class, 'deleteStockOpname']);
        Route::get('/serial-control', [PerpustakaanController::class, 'serialControl']);
        Route::post('/serial-control/store', [PerpustakaanController::class, 'storeSerial']);
        Route::post('/serial-control/update/{id}', [PerpustakaanController::class, 'updateSerial']);
        Route::post('/serial-control/delete/{id}', [PerpustakaanController::class, 'deleteSerial']);
        Route::get('/laporan', [PerpustakaanController::class, 'laporan']);
        Route::get('/laporan/excel', [PerpustakaanController::class, 'laporanExcel']);
        Route::get('/pengaturan', [PerpustakaanController::class, 'pengaturan']);
        Route::post('/pengaturan/save', [PerpustakaanController::class, 'savePengaturan']);
    });

    // Tata Usaha
    foreach (['tata-usaha', 'tata_usaha'] as $tuPrefix) {
        Route::prefix($tuPrefix)->group(function () {
            Route::get('/', [TataUsahaController::class, 'index']);
            Route::get('/surat-masuk', [TataUsahaController::class, 'suratMasuk']);
            Route::get('/surat-masuk/print', [TataUsahaController::class, 'printSuratMasuk']);
            Route::get('/surat-masuk/excel', [TataUsahaController::class, 'exportSuratMasukExcel']);
            Route::post('/surat-masuk/store', [TataUsahaController::class, 'storeSuratMasuk']);
            Route::post('/surat-masuk/update/{id}', [TataUsahaController::class, 'updateSuratMasuk']);
            Route::post('/surat-masuk/delete/{id}', [TataUsahaController::class, 'deleteSuratMasuk']);
            Route::get('/surat-keluar', [TataUsahaController::class, 'suratKeluar']);
            Route::get('/surat-keluar/print', [TataUsahaController::class, 'printSuratKeluar']);
            Route::get('/surat-keluar/excel', [TataUsahaController::class, 'exportSuratKeluarExcel']);
            Route::post('/surat-keluar/store', [TataUsahaController::class, 'storeSuratKeluar']);
            Route::post('/surat-keluar/update/{id}', [TataUsahaController::class, 'updateSuratKeluar']);
            Route::post('/surat-keluar/delete/{id}', [TataUsahaController::class, 'deleteSuratKeluar']);
            Route::get('/notulen-rapat', [TataUsahaController::class, 'notulenRapat']);
            Route::get('/notulen-rapat/excel', [TataUsahaController::class, 'exportNotulenExcel']);
            Route::get('/notulen-rapat/print/{id}', [TataUsahaController::class, 'printNotulen']);
            Route::get('/notulen-rapat/print-absensi/{id}', [TataUsahaController::class, 'printNotulenAbsensi']);
            Route::post('/notulen-rapat/store', [TataUsahaController::class, 'storeNotulen']);
            Route::post('/notulen-rapat/update/{id}', [TataUsahaController::class, 'updateNotulen']);
            Route::post('/notulen-rapat/delete/{id}', [TataUsahaController::class, 'deleteNotulen']);
            Route::get('/masa-kerja', [TataUsahaController::class, 'masaKerja']);
            Route::post('/masa-kerja/{id}/tmt-sekolah', [TataUsahaController::class, 'updateTmtMulaiSekolah']);
            Route::get('/masa-kerja/print', [TataUsahaController::class, 'printMasaKerja']);
            Route::get('/masa-kerja/excel', [TataUsahaController::class, 'exportMasaKerjaExcel']);
            Route::get('/kartu-pelajar', [TataUsahaController::class, 'kartuPelajar']);
            Route::post('/kartu-pelajar/update-template', [TataUsahaController::class, 'updateTemplateKartuPelajar']);
            Route::get('/kartu-pelajar/print', [TataUsahaController::class, 'printKartuPelajar']);
            Route::get('/rekap-absen-siswa', [TataUsahaController::class, 'rekapAbsen'])->defaults('target', 'siswa');
            Route::get('/rekap-absen-siswa/print', [TataUsahaController::class, 'printRekapAbsen'])->defaults('target', 'siswa');
            Route::get('/rekap-absen-siswa/excel', [TataUsahaController::class, 'exportRekapAbsenExcel'])->defaults('target', 'siswa');
            Route::get('/rekap-absen-gtk', [TataUsahaController::class, 'rekapAbsen'])->defaults('target', 'gtk');
            Route::get('/rekap-absen-gtk/print', [TataUsahaController::class, 'printRekapAbsen'])->defaults('target', 'gtk');
            Route::get('/rekap-absen-gtk/excel', [TataUsahaController::class, 'exportRekapAbsenExcel'])->defaults('target', 'gtk');
            Route::get('/perubahan-data', [SchoolInfoController::class, 'perubahan_data']);
            Route::get('/gtk', [GtkController::class, 'index']);
            Route::get('/siswa', [SiswaController::class, 'index']);
            Route::get('/jadwal', [JadwalController::class, 'index']);
            Route::post('/jadwal/store', [JadwalController::class, 'store']);
            Route::post('/jadwal/check-conflict', [JadwalController::class, 'checkConflictAjax']);
            Route::match(['post', 'put', 'patch'], '/jadwal/update/{id}', [JadwalController::class, 'update']);
            Route::match(['post', 'delete'], '/jadwal/delete/{id}', [JadwalController::class, 'destroy']);
            Route::get('/guru-wali', [GuruWaliController::class, 'index']);
            Route::get('/jurnal', [MonitoringController::class, 'jurnal']);
            Route::get('/asesmen', [MonitoringController::class, 'asesmen']);
            Route::get('/remedial', [MonitoringController::class, 'remedial']);
            Route::get('/kelulusan', [KelulusanController::class, 'index']);
            Route::post('/kelulusan/settings', [KelulusanController::class, 'saveSettings']);
            Route::post('/kelulusan/status/{siswaId}', [KelulusanController::class, 'updateStatus']);
            Route::post('/kelulusan/bulk-status', [KelulusanController::class, 'bulkSetStatus']);
            Route::post('/kelulusan/reset-cek/{siswaId}', [KelulusanController::class, 'resetCheck']);
            Route::post('/kelulusan/skl/upload/{siswaId}', [KelulusanController::class, 'uploadSkl']);
            Route::post('/kelulusan/skl/bulk-upload', [KelulusanController::class, 'bulkUploadSkl']);
            Route::post('/kelulusan/skl/delete/{siswaId}', [KelulusanController::class, 'deleteSkl']);
            Route::get('/kelulusan/skl/view/{siswaId}', [KelulusanController::class, 'viewSkl']);
            Route::get('/kelulusan/export/excel', [KelulusanController::class, 'exportExcel']);
            Route::get('/kelulusan/export/pdf', [KelulusanController::class, 'printReport']);
        });
    }

    // Sarana & Prasarana
    Route::prefix('sarpras')->group(function () {
        Route::get('/', [SarprasController::class, 'index'])->name('gtk.sarpras.index');
        Route::post('/sync-bdc', [SarprasController::class, 'syncFromBdc'])->name('gtk.sarpras.sync_bdc');
        Route::get('/export/excel/{type}', [SarprasController::class, 'exportExcel'])->name('gtk.sarpras.export.excel');
        Route::get('/export/print/{type}', [SarprasController::class, 'printReport'])->name('gtk.sarpras.export.print');
        Route::post('/peminjaman/kembalikan/{id}', [SarprasController::class, 'kembalikanPeminjaman']);
        foreach (['tanah_bangunan', 'ruang', 'alat', 'angkutan', 'buku', 'komputer', 'inventaris', 'peminjaman', 'laporan_peminjaman'] as $sarType) {
            Route::get('/' . $sarType, [SarprasController::class, 'listResource'])->defaults('type', $sarType);
            Route::post('/' . $sarType . '/store', [SarprasController::class, 'storeResource'])->defaults('type', $sarType);
            Route::post('/' . $sarType . '/update/{id}', [SarprasController::class, 'updateResource'])->defaults('type', $sarType);
            Route::post('/' . $sarType . '/delete/{id}', [SarprasController::class, 'deleteResource'])->defaults('type', $sarType);
        }
    });

    // Bimbingan Konseling (BK)
    Route::get('/bimbingan_konseling', [BkController::class, 'index']);
    Route::prefix('bk')->group(function () {
        Route::get('/', [BkController::class, 'index']);
        Route::get('/pelanggaran', [BkController::class, 'pelanggaran']);
        Route::post('/pelanggaran/store', [BkController::class, 'storePelanggaran']);
        Route::post('/pelanggaran/update/{id}', [BkController::class, 'updatePelanggaran']);
        Route::post('/pelanggaran/delete/{id}', [BkController::class, 'deletePelanggaran']);
        Route::get('/konseling', [BkController::class, 'konseling']);
        Route::post('/konseling/store', [BkController::class, 'storeKonseling']);
        Route::post('/konseling/update/{id}', [BkController::class, 'updateKonseling']);
        Route::post('/konseling/delete/{id}', [BkController::class, 'deleteKonseling']);
        Route::get('/home_visit', [BkController::class, 'homeVisit']);
        Route::post('/home_visit/store', [BkController::class, 'storeHomeVisit']);
        Route::post('/home_visit/update/{id}', [BkController::class, 'updateHomeVisit']);
        Route::post('/home_visit/delete/{id}', [BkController::class, 'deleteHomeVisit']);
        Route::get('/referensi', [BkController::class, 'referensi']);
        Route::post('/referensi/store', [BkController::class, 'storeReferensi']);
        Route::post('/referensi/update/{id}', [BkController::class, 'updateReferensi']);
        Route::post('/referensi/delete/{id}', [BkController::class, 'deleteReferensi']);
    });

    // Humas & Kesiswaan
    Route::prefix('humas')->group(function () {
        Route::get('/', [HumasKesiswaanController::class, 'humasIndex']);
        Route::get('/index', [HumasKesiswaanController::class, 'humasIndex']);
        Route::get('/program', [HumasKesiswaanController::class, 'humasProgram']);
        Route::post('/program/store', [HumasKesiswaanController::class, 'storeHumasProgram']);
        Route::post('/program/update/{id}', [HumasKesiswaanController::class, 'updateHumasProgram']);
        Route::post('/program/delete/{id}', [HumasKesiswaanController::class, 'deleteHumasProgram']);
        Route::get('/prestasi', [PublikasiController::class, 'prestasi']);
        Route::get('/agenda', [PublikasiController::class, 'agenda']);
        Route::get('/galeri/foto', [MediaController::class, 'foto']);
        Route::get('/galeri/video', [MediaController::class, 'video']);
    });

    Route::prefix('kesiswaan')->group(function () {
        Route::get('/', [HumasKesiswaanController::class, 'kesiswaanIndex']);
        Route::get('/program', [PublikasiController::class, 'agenda']);
        Route::get('/ekskul', [PublikasiController::class, 'ekstrakurikuler']);
        Route::get('/prestasi', [PublikasiController::class, 'prestasi']);
    });

    // Bendahara BOS
    foreach (['bendahara-bos', 'bendahara_bos'] as $bosPrefix) {
        Route::prefix($bosPrefix)->group(function () {
            Route::get('/', [BosController::class, 'index']);
            Route::get('/pemasukan', [BosController::class, 'listByType'])->defaults('tipe', 'pemasukan');
            Route::get('/pengeluaran', [BosController::class, 'listByType'])->defaults('tipe', 'pengeluaran');
            Route::get('/laporan', [BosController::class, 'laporan']);
            Route::get('/laporan/excel', [BosController::class, 'laporanExcel']);
            Route::get('/laporan/print', [BosController::class, 'laporanPrint']);
            Route::post('/store/{tipe}', [BosController::class, 'store']);
            Route::post('/update/{id}', [BosController::class, 'update']);
            Route::post('/delete/{id}', [BosController::class, 'destroy']);
        });
    }
});

