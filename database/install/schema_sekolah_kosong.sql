-- ============================================================================
-- Sistem Informasi Manajemen & Portal Sekolah Terpadu (Laravel 12)
-- Schema Database Kosong (Struktur Tabel Saja — Tanpa Data Pribadi Sekolah)
-- Kompatibel: MySQL 8.0+ dan MariaDB 10.6+ (UTF8MB4)
-- Cara Pakai (Sekolah Baru):
--   1. Impor file ini ke database kosong via phpMyAdmin / CLI MySQL.
--   2. Jalankan: php artisan migrate --force
--   3. Jalankan: php artisan db:seed --class=SchoolInstallSeeder
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Struktur tabel `absensi`
CREATE TABLE IF NOT EXISTS `absensi` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `id_gtk` int unsigned DEFAULT NULL,
  `id_siswa` int unsigned DEFAULT NULL,
  `tanggal` date NOT NULL,
  `jam` time NOT NULL,
  `jenis` enum('Masuk','Pulang') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Hadir','Terlambat','Pulang Cepat','Tepat Waktu','Izin','Sakit','Dinas Luar') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_konfirmasi` enum('Disetujui','Pending','Ditolak') COLLATE utf8mb4_unicode_ci DEFAULT 'Disetujui',
  `konfirmasi_oleh` int DEFAULT NULL,
  `konfirmasi_at` datetime DEFAULT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lampiran` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jarak` decimal(10,2) NOT NULL,
  `device_info` text COLLATE utf8mb4_unicode_ci,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `face_verified` tinyint(1) NOT NULL DEFAULT '0',
  `face_score` decimal(5,2) DEFAULT NULL,
  `liveness_verified` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_user_tanggal` (`user_id`,`tanggal`),
  KEY `idx_gtk_tanggal` (`id_gtk`,`tanggal`),
  KEY `idx_siswa_tanggal` (`id_siswa`,`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `absensi_kelas`
CREATE TABLE IF NOT EXISTS `absensi_kelas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `jadwal_id` int unsigned NOT NULL,
  `guru_id` int unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `jurnal_materi` text COLLATE utf8mb4_general_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur tabel `absensi_kelas_detail`
CREATE TABLE IF NOT EXISTS `absensi_kelas_detail` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `absensi_kelas_id` int unsigned NOT NULL,
  `siswa_id` int unsigned NOT NULL,
  `status` enum('Hadir','Sakit','Izin','Alpa') COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Hadir',
  `keterangan` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_absensi_kelas_id` (`absensi_kelas_id`),
  KEY `fk_siswa_id` (`siswa_id`),
  CONSTRAINT `fk_absensi_kelas` FOREIGN KEY (`absensi_kelas_id`) REFERENCES `absensi_kelas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur tabel `absensi_settings`
CREATE TABLE IF NOT EXISTS `absensi_settings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `radius` int NOT NULL DEFAULT '100',
  `fonnte_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fonnte_group_target` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_birthday_check` date DEFAULT NULL,
  `allow_outside_siswa` tinyint(1) DEFAULT '0',
  `jam_masuk_mulai` time NOT NULL,
  `jam_masuk_selesai` time NOT NULL,
  `jam_pulang_mulai` time NOT NULL,
  `jam_pulang_selesai` time NOT NULL,
  `jam_pulang_jumat_mulai` time DEFAULT '11:00:00',
  `jam_pulang_jumat_selesai` time DEFAULT '14:00:00',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `face_recognition_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `face_liveness_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `face_threshold` decimal(4,2) NOT NULL DEFAULT '0.50',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `achievement_images`
CREATE TABLE IF NOT EXISTS `achievement_images` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `achievement_id` int unsigned NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `achievement_images_achievement_id_foreign` (`achievement_id`),
  CONSTRAINT `achievement_images_achievement_id_foreign` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `achievements`
CREATE TABLE IF NOT EXISTS `achievements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year` year DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `cover_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `achievements_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `activity_logs`
CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL,
  `role` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `agama`
CREATE TABLE IF NOT EXISTS `agama` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `alasan_keluar`
CREATE TABLE IF NOT EXISTS `alasan_keluar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `albums`
CREATE TABLE IF NOT EXISTS `albums` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `cover` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` enum('Foto','Video') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Foto',
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `alumni`
CREATE TABLE IF NOT EXISTS `alumni` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nipd` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jk` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nisn` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tempat_lahir` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `nik` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agama` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kebutuhan_khusus` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `rt` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rw` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dusun` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kelurahan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kecamatan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kode_pos` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_tinggal` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alat_transportasi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telepon` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hp` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `skhun` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penerima_kps` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_kps` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ayah_nama` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ayah_tahun_lahir` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ayah_jenjang_pendidikan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ayah_pekerjaan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ayah_penghasilan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ayah_kebutuhan_khusus` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ibu_nama` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ibu_tahun_lahir` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ibu_jenjang_pendidikan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ibu_pekerjaan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ibu_penghasilan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ibu_kebutuhan_khusus` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wali_nama` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wali_tahun_lahir` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wali_jenjang_pendidikan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wali_pekerjaan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wali_penghasilan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keluar_karena` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_keluar` date DEFAULT NULL,
  `tahun_lulus` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kelas_terakhir_id` int unsigned DEFAULT NULL,
  `jurusan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_ijazah` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_ijazah` date DEFAULT NULL,
  `foto_ijazah` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prestasi` text COLLATE utf8mb4_unicode_ci,
  `bekerja_nama_perusahaan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bekerja_bidang_usaha` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bekerja_pekerjaan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bekerja_penghasilan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bekerja_ikatan_kerja` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bekerja_sesuai_kompetensi` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kuliah_nama_perguruan_tinggi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kuliah_program_studi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_masuk_kerja_kuliah` date DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `alumni_kelas_history`
CREATE TABLE IF NOT EXISTS `alumni_kelas_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `alumni_id` int NOT NULL,
  `kelas_id` int unsigned DEFAULT NULL,
  `nama_kelas` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `tahun_ajaran_id` int unsigned DEFAULT NULL,
  `tahun_ajaran` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `tingkat` varchar(10) COLLATE utf8mb4_general_ci NOT NULL,
  `semester` enum('Ganjil','Genap','1','2') COLLATE utf8mb4_general_ci DEFAULT 'Ganjil',
  `wali_kelas` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur tabel `alumni_nilai_rapor`
CREATE TABLE IF NOT EXISTS `alumni_nilai_rapor` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `alumni_id` int NOT NULL,
  `mata_pelajaran_id` int unsigned NOT NULL,
  `semester` int DEFAULT NULL,
  `nilai` decimal(5,2) DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_general_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `alumni_id` (`alumni_id`),
  KEY `mata_pelajaran_id` (`mata_pelajaran_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur tabel `bank`
CREATE TABLE IF NOT EXISTS `bank` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `bk_home_visit`
CREATE TABLE IF NOT EXISTS `bk_home_visit` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `siswa_id` int unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `petugas` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alasan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `hasil` text COLLATE utf8mb4_unicode_ci,
  `foto_dokumentasi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bk_home_visit_siswa_id_foreign` (`siswa_id`),
  CONSTRAINT `bk_home_visit_siswa_id_foreign` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `bk_konseling`
CREATE TABLE IF NOT EXISTS `bk_konseling` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `siswa_id` int unsigned NOT NULL,
  `gtk_id` int unsigned DEFAULT NULL,
  `tanggal` date NOT NULL,
  `jenis_layanan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permasalahan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `hasil` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Proses',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bk_konseling_siswa_id_foreign` (`siswa_id`),
  CONSTRAINT `bk_konseling_siswa_id_foreign` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `bk_pelanggaran`
CREATE TABLE IF NOT EXISTS `bk_pelanggaran` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `siswa_id` int unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `jenis_pelanggaran` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `poin` int NOT NULL DEFAULT '0',
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `penanganan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('Baru','Proses','Selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Baru',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bk_pelanggaran_siswa_id_foreign` (`siswa_id`),
  CONSTRAINT `bk_pelanggaran_siswa_id_foreign` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `bk_ref_pelanggaran`
CREATE TABLE IF NOT EXISTS `bk_ref_pelanggaran` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `jenis` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `poin` int NOT NULL DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `blogs`
CREATE TABLE IF NOT EXISTS `blogs` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_gtk` int unsigned NOT NULL,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ringkasan` text COLLATE utf8mb4_unicode_ci,
  `konten` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `gambar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `id_gtk` (`id_gtk`),
  KEY `status` (`status`),
  CONSTRAINT `blogs_id_gtk_foreign` FOREIGN KEY (`id_gtk`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `bos_transaksi`
CREATE TABLE IF NOT EXISTS `bos_transaksi` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `tipe` enum('pemasukan','pengeluaran') COLLATE utf8mb4_general_ci NOT NULL,
  `kategori` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `sumber_tujuan` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `uraian` text COLLATE utf8mb4_general_ci,
  `jumlah` decimal(15,2) NOT NULL DEFAULT '0.00',
  `bukti` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur tabel `cache`
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `cache_locks`
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `catatan_pendampingan`
CREATE TABLE IF NOT EXISTS `catatan_pendampingan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `guru_wali_id` int unsigned NOT NULL,
  `siswa_id` int unsigned NOT NULL,
  `tahun_ajaran_id` int unsigned DEFAULT NULL,
  `tanggal` date NOT NULL,
  `topik` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permasalahan` text COLLATE utf8mb4_unicode_ci,
  `solusi_tindakan` text COLLATE utf8mb4_unicode_ci,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `guru_wali_id_siswa_id` (`guru_wali_id`,`siswa_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `catatan_wali_kelas`
CREATE TABLE IF NOT EXISTS `catatan_wali_kelas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `wali_kelas_id` int unsigned NOT NULL,
  `siswa_id` int unsigned NOT NULL,
  `tahun_ajaran_id` int unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `perkembangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wali_kelas_id_siswa_id` (`wali_kelas_id`,`siswa_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `categories`
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_gtk` int unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'lainnya',
  `description` text COLLATE utf8mb4_unicode_ci,
  `order_index` int NOT NULL DEFAULT '0',
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `id_siswa` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `chat_conversations`
CREATE TABLE IF NOT EXISTS `chat_conversations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'direct',
  `title` varchar(160) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `group_key` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kelas_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `last_message_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chat_conversations_group_key_unique` (`group_key`),
  KEY `chat_conversations_type_index` (`type`),
  KEY `chat_conversations_kelas_id_index` (`kelas_id`),
  KEY `chat_conversations_last_message_at_index` (`last_message_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `chat_messages`
CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint unsigned NOT NULL,
  `sender_id` bigint unsigned NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci,
  `attachment_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_mime` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_chat_conv_msg` (`conversation_id`,`id`),
  KEY `chat_messages_conversation_id_index` (`conversation_id`),
  KEY `chat_messages_sender_id_index` (`sender_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `chat_participants`
CREATE TABLE IF NOT EXISTS `chat_participants` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `conversation_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `last_read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_chat_conv_user` (`conversation_id`,`user_id`),
  KEY `chat_participants_conversation_id_index` (`conversation_id`),
  KEY `chat_participants_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `comments`
CREATE TABLE IF NOT EXISTS `comments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `post_id` int unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Pending','Approved','Spam') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `comments_post_id_foreign` (`post_id`),
  CONSTRAINT `comments_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `contact_messages`
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `whatsapp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Read','Unread') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Unread',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `dinas_luar`
CREATE TABLE IF NOT EXISTS `dinas_luar` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_gtk` int unsigned NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `keterangan` text,
  `nomor_surat` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- Struktur tabel `dokumen_ktsp`
CREATE TABLE IF NOT EXISTS `dokumen_ktsp` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_dokumen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun_ajaran_id` int unsigned DEFAULT NULL,
  `uploaded_by` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dokumen_ktsp_tahun_ajaran_id_foreign` (`tahun_ajaran_id`),
  KEY `dokumen_ktsp_uploaded_by_foreign` (`uploaded_by`),
  CONSTRAINT `dokumen_ktsp_tahun_ajaran_id_foreign` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `school_years` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `dokumen_ktsp_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `gtk` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `downloads`
CREATE TABLE IF NOT EXISTS `downloads` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `download_count` int DEFAULT '0',
  `category_id` int unsigned DEFAULT NULL,
  `size` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `access` enum('Public','Login') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Public',
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `downloads_category_id_foreign` (`category_id`),
  CONSTRAINT `downloads_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `events`
CREATE TABLE IF NOT EXISTS `events` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_gtk` int unsigned DEFAULT '1',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `organizer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Aktif','Selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Aktif',
  `show_on_home` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `id_siswa` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_events_gtk` (`id_gtk`),
  CONSTRAINT `fk_events_gtk` FOREIGN KEY (`id_gtk`) REFERENCES `gtk` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `extracurricular_images`
CREATE TABLE IF NOT EXISTS `extracurricular_images` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `extracurricular_id` int unsigned NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `extracurricular_images_extracurricular_id_foreign` (`extracurricular_id`),
  CONSTRAINT `extracurricular_images_extracurricular_id_foreign` FOREIGN KEY (`extracurricular_id`) REFERENCES `extracurriculars` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `extracurriculars`
CREATE TABLE IF NOT EXISTS `extracurriculars` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `cover_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `facilities`
CREATE TABLE IF NOT EXISTS `facilities` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `cover_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `facilities_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `facility_images`
CREATE TABLE IF NOT EXISTS `facility_images` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `facility_id` int unsigned NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `facility_images_facility_id_foreign` (`facility_id`),
  CONSTRAINT `facility_images_facility_id_foreign` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `failed_jobs`
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gallery_items`
CREATE TABLE IF NOT EXISTS `gallery_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `album_id` int unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Can be image path or video URL',
  `thumbnail` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'For videos',
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `gallery_items_album_id_foreign` (`album_id`),
  CONSTRAINT `gallery_items_album_id_foreign` FOREIGN KEY (`album_id`) REFERENCES `albums` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk`
CREATE TABLE IF NOT EXISTS `gtk` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `npsn` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat_sekolah` text COLLATE utf8mb4_unicode_ci,
  `tahun_ajaran_id` int unsigned DEFAULT NULL,
  `nama_sekolah` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Path to foto file',
  `nama` mediumtext COLLATE utf8mb4_unicode_ci,
  `nuptk` mediumtext COLLATE utf8mb4_unicode_ci,
  `jk` mediumtext COLLATE utf8mb4_unicode_ci,
  `tempat_lahir` mediumtext COLLATE utf8mb4_unicode_ci,
  `tanggal_lahir` mediumtext COLLATE utf8mb4_unicode_ci,
  `nip` mediumtext COLLATE utf8mb4_unicode_ci,
  `niy_nigk` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_kepegawaian` mediumtext COLLATE utf8mb4_unicode_ci,
  `allow_outside_attendance` tinyint(1) DEFAULT '0',
  `jenis_ptk` mediumtext COLLATE utf8mb4_unicode_ci,
  `agama` mediumtext COLLATE utf8mb4_unicode_ci,
  `alamat_jalan` mediumtext COLLATE utf8mb4_unicode_ci,
  `rt` mediumtext COLLATE utf8mb4_unicode_ci,
  `rw` mediumtext COLLATE utf8mb4_unicode_ci,
  `nama_dusun` mediumtext COLLATE utf8mb4_unicode_ci,
  `desa_kelurahan` mediumtext COLLATE utf8mb4_unicode_ci,
  `kecamatan` mediumtext COLLATE utf8mb4_unicode_ci,
  `kode_pos` mediumtext COLLATE utf8mb4_unicode_ci,
  `telepon` mediumtext COLLATE utf8mb4_unicode_ci,
  `hp` mediumtext COLLATE utf8mb4_unicode_ci,
  `email` mediumtext COLLATE utf8mb4_unicode_ci,
  `tugas_tambahan` mediumtext COLLATE utf8mb4_unicode_ci,
  `sk_cpns` mediumtext COLLATE utf8mb4_unicode_ci,
  `tanggal_cpns` mediumtext COLLATE utf8mb4_unicode_ci,
  `sk_pengangkatan` mediumtext COLLATE utf8mb4_unicode_ci,
  `tmt_pengangkatan` mediumtext COLLATE utf8mb4_unicode_ci,
  `lembaga_pengangkatan` mediumtext COLLATE utf8mb4_unicode_ci,
  `pangkat_golongan` mediumtext COLLATE utf8mb4_unicode_ci,
  `sumber_gaji` mediumtext COLLATE utf8mb4_unicode_ci,
  `nama_ibu_kandung` mediumtext COLLATE utf8mb4_unicode_ci,
  `status_perkawinan` mediumtext COLLATE utf8mb4_unicode_ci,
  `nama_suami_istri` mediumtext COLLATE utf8mb4_unicode_ci,
  `nip_suami_istri` mediumtext COLLATE utf8mb4_unicode_ci,
  `pekerjaan_suami_istri` mediumtext COLLATE utf8mb4_unicode_ci,
  `tmt_pns` mediumtext COLLATE utf8mb4_unicode_ci,
  `sudah_lisensi_kepala_sekolah` mediumtext COLLATE utf8mb4_unicode_ci,
  `pernah_diklat_kepengawasan` mediumtext COLLATE utf8mb4_unicode_ci,
  `keahlian_braille` mediumtext COLLATE utf8mb4_unicode_ci,
  `keahlian_bahasa_isyarat` mediumtext COLLATE utf8mb4_unicode_ci,
  `npwp` mediumtext COLLATE utf8mb4_unicode_ci,
  `nama_wajib_pajak` mediumtext COLLATE utf8mb4_unicode_ci,
  `kewarganegaraan` mediumtext COLLATE utf8mb4_unicode_ci,
  `nama_negara` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kewarganegaraan_negara` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank` mediumtext COLLATE utf8mb4_unicode_ci,
  `nomor_rekening_bank` mediumtext COLLATE utf8mb4_unicode_ci,
  `rekening_atas_nama` mediumtext COLLATE utf8mb4_unicode_ci,
  `nik` mediumtext COLLATE utf8mb4_unicode_ci,
  `no_kk` mediumtext COLLATE utf8mb4_unicode_ci,
  `karpeg` mediumtext COLLATE utf8mb4_unicode_ci,
  `karis_karsu` mediumtext COLLATE utf8mb4_unicode_ci,
  `lintang` mediumtext COLLATE utf8mb4_unicode_ci,
  `bujur` mediumtext COLLATE utf8mb4_unicode_ci,
  `nuks` mediumtext COLLATE utf8mb4_unicode_ci,
  `keahlian_laboratorium` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mampu_menangani_kebutuhan_khusus` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_ktp` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_kk` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_ijazah_sd` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_ijazah_smp` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_ijazah_sma` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_ijazah_s1` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_ijazah_s2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_sertifikat_pendidik` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_npwp` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_nuptk` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_sertifikat_kegiatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_diklat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_sk_cpns` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_sk_pns` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_gaji_berkala` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_sk_pangkat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_surat_tugas` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_surat_tugas` date DEFAULT NULL,
  `tmt_tugas` date DEFAULT NULL,
  `status_sekolah_induk` enum('Ya','Tidak') COLLATE utf8mb4_unicode_ci DEFAULT 'Ya',
  `keluar_karena` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_tes` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenjang_pendidikan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kependidikan_lptk` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `masih_studi` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_keluar` date DEFAULT NULL,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qr_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_seri` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nomor_sertifikat` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun_sertifikasi` int DEFAULT NULL,
  `bidang_studi_sertifikasi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nrg` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nomor_peserta` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_sertifikasi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `satuan_pendidikan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fakultas` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun_masuk` int DEFAULT NULL,
  `tahun_lulus` int DEFAULT NULL,
  `nim_nisn` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `semester` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ipk_nilai_akhir` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bidang_studi_pendidikan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gelar_akademik` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_akte_kelahiran` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_karsu_karis` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_kis` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `face_descriptor` longtext COLLATE utf8mb4_unicode_ci,
  `face_enrolled_at` timestamp NULL DEFAULT NULL,
  `face_enrolled_by` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_anak`
CREATE TABLE IF NOT EXISTS `gtk_anak` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `status_anak` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenjang_pendidikan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nisn` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jk` enum('L','P') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tempat_lahir` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `tahun_masuk` year DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `gtk_id` (`gtk_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_beasiswa`
CREATE TABLE IF NOT EXISTS `gtk_beasiswa` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `jenis_beasiswa` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `tahun_mulai` int DEFAULT NULL,
  `tahun_selesai` int DEFAULT NULL,
  `masih_menerima` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_buku`
CREATE TABLE IF NOT EXISTS `gtk_buku` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun` int DEFAULT NULL,
  `penerbit` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `isbn` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_diklat`
CREATE TABLE IF NOT EXISTS `gtk_diklat` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `jenis_diklat` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_diklat` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penyelenggara` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun` int DEFAULT NULL,
  `peran` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tingkat` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jumlah_jam` int DEFAULT NULL,
  `sertifikat` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_gaji_berkala`
CREATE TABLE IF NOT EXISTS `gtk_gaji_berkala` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `pangkat_golongan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nomor_sk` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_sk` date DEFAULT NULL,
  `tmt_kgb` date DEFAULT NULL,
  `masa_kerja_tahun` int DEFAULT NULL,
  `masa_kerja_bulan` int DEFAULT NULL,
  `gaji_pokok` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_jabatan_fungsional`
CREATE TABLE IF NOT EXISTS `gtk_jabatan_fungsional` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gtk_id` int unsigned NOT NULL,
  `jabatan_fungsional` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sk_jabatan_fungsional` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tmt_jabatan` date DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `gtk_jabatan_fungsional_gtk_id_foreign` (`gtk_id`),
  CONSTRAINT `gtk_jabatan_fungsional_gtk_id_foreign` FOREIGN KEY (`gtk_id`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_jabatan_struktural`
CREATE TABLE IF NOT EXISTS `gtk_jabatan_struktural` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gtk_id` int unsigned NOT NULL,
  `jabatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sk_struktural` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tmt_jabatan` date DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `gtk_jabatan_struktural_gtk_id_foreign` (`gtk_id`),
  CONSTRAINT `gtk_jabatan_struktural_gtk_id_foreign` FOREIGN KEY (`gtk_id`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_karya_tulis`
CREATE TABLE IF NOT EXISTS `gtk_karya_tulis` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kategori` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun` int DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_kepangkatan`
CREATE TABLE IF NOT EXISTS `gtk_kepangkatan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `pangkat_golongan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nomor_sk` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_sk` date DEFAULT NULL,
  `tmt_pangkat` date DEFAULT NULL,
  `masa_kerja_tahun` int DEFAULT NULL,
  `masa_kerja_bulan` int DEFAULT NULL,
  `file_sk` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_pendidikan`
CREATE TABLE IF NOT EXISTS `gtk_pendidikan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `jenjang_pendidikan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `satuan_pendidikan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fakultas` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun_masuk` int DEFAULT NULL,
  `tahun_lulus` int DEFAULT NULL,
  `nim_nisn` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bidang_studi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gelar_akademik` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_ijazah` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `semester` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ipk_nilai_akhir` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kependidikan_lptk` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT 'Tidak',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `gtk_id` (`gtk_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_penghargaan`
CREATE TABLE IF NOT EXISTS `gtk_penghargaan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `jenis_penghargaan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_penghargaan` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun` int DEFAULT NULL,
  `instansi` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_riwayat_karir`
CREATE TABLE IF NOT EXISTS `gtk_riwayat_karir` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gtk_id` int unsigned NOT NULL,
  `jenjang_pendidikan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_lembaga` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_kepegawaian` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_ptk` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lembaga_pengangkat` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_sk_kerja` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tgl_sk_kerja` date DEFAULT NULL,
  `tmt_kerja` date DEFAULT NULL,
  `tst_kerja` date DEFAULT NULL,
  `tempat_kerja` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ttd_sk_kerja` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mapel_diajarkan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `gtk_riwayat_karir_gtk_id_foreign` (`gtk_id`),
  CONSTRAINT `gtk_riwayat_karir_gtk_id_foreign` FOREIGN KEY (`gtk_id`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_sertifikasi`
CREATE TABLE IF NOT EXISTS `gtk_sertifikasi` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `jenis_sertifikasi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nomor_sertifikat` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun_sertifikasi` int DEFAULT NULL,
  `bidang_studi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nrg` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nomor_peserta` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_sertifikat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_tugas`
CREATE TABLE IF NOT EXISTS `gtk_tugas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gtk_id` int unsigned NOT NULL,
  `tugas_tambahan_id` int unsigned NOT NULL,
  `tahun_ajaran_id` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `gtk_tunjangan`
CREATE TABLE IF NOT EXISTS `gtk_tunjangan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `jenis_tunjangan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_tunjangan` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `instansi` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sk_tunjangan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_sk` date DEFAULT NULL,
  `semester` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nominal` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `guestbooks`
CREATE TABLE IF NOT EXISTS `guestbooks` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Show','Hide') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Show',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `guru_mapel`
CREATE TABLE IF NOT EXISTS `guru_mapel` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gtk_id` int unsigned NOT NULL,
  `mata_pelajaran_id` int unsigned NOT NULL,
  `kelas_id` int unsigned NOT NULL,
  `tahun_ajaran_id` int unsigned NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `kkm` int DEFAULT '75' COMMENT 'Kriteria Ketuntasan Minimal',
  PRIMARY KEY (`id`),
  KEY `guru_mapel_gtk_id_foreign` (`gtk_id`),
  KEY `guru_mapel_mata_pelajaran_id_foreign` (`mata_pelajaran_id`),
  KEY `guru_mapel_kelas_id_foreign` (`kelas_id`),
  KEY `guru_mapel_tahun_ajaran_id_foreign` (`tahun_ajaran_id`),
  CONSTRAINT `guru_mapel_gtk_id_foreign` FOREIGN KEY (`gtk_id`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `guru_mapel_kelas_id_foreign` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `guru_mapel_mata_pelajaran_id_foreign` FOREIGN KEY (`mata_pelajaran_id`) REFERENCES `mata_pelajaran` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `guru_mapel_tahun_ajaran_id_foreign` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `school_years` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `jadwal_pelajaran`
CREATE TABLE IF NOT EXISTS `jadwal_pelajaran` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `guru_mapel_id` int unsigned NOT NULL,
  `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Senin',
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL,
  `ruangan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `jadwal_pelajaran_guru_mapel_id_foreign` (`guru_mapel_id`),
  CONSTRAINT `jadwal_pelajaran_guru_mapel_id_foreign` FOREIGN KEY (`guru_mapel_id`) REFERENCES `guru_mapel` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `jenis_ptk`
CREATE TABLE IF NOT EXISTS `jenis_ptk` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `jenis_tinggal`
CREATE TABLE IF NOT EXISTS `jenis_tinggal` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `jenjang_pendidikan`
CREATE TABLE IF NOT EXISTS `jenjang_pendidikan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `job_batches`
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `jobs`
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `jurnal_mengajar`
CREATE TABLE IF NOT EXISTS `jurnal_mengajar` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gtk_id` int unsigned NOT NULL,
  `guru_mapel_id` int unsigned DEFAULT NULL,
  `tanggal` date NOT NULL,
  `materi` text COLLATE utf8mb4_unicode_ci,
  `tempat_kegiatan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Di Dalam Kelas',
  `metode` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `foto_kegiatan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL,
  `kehadiran_json` longtext COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `jurnal_mengajar_gtk_id_foreign` (`gtk_id`),
  KEY `jurnal_mengajar_guru_mapel_id_foreign` (`guru_mapel_id`),
  CONSTRAINT `jurnal_mengajar_gtk_id_foreign` FOREIGN KEY (`gtk_id`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `jurnal_mengajar_guru_mapel_id_foreign` FOREIGN KEY (`guru_mapel_id`) REFERENCES `guru_mapel` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `jurusan`
CREATE TABLE IF NOT EXISTS `jurusan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `kalender_log`
CREATE TABLE IF NOT EXISTS `kalender_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kalender_id` int DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `jenis_lama` varchar(50) DEFAULT NULL,
  `jenis_baru` varchar(50) DEFAULT NULL,
  `keterangan_lama` text,
  `keterangan_baru` text,
  `user_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- Struktur tabel `kalender_pendidikan`
CREATE TABLE IF NOT EXISTS `kalender_pendidikan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `tahun_ajaran_id` int unsigned DEFAULT NULL,
  `jenis` varchar(50) NOT NULL,
  `keterangan` text,
  `minggu_ke` int DEFAULT '0',
  `is_locked` tinyint(1) DEFAULT '0',
  `warna` varchar(20) DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_kal_ta` (`tahun_ajaran_id`),
  CONSTRAINT `fk_kal_ta` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `school_years` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;

-- Struktur tabel `kategori_karya_tulis`
CREATE TABLE IF NOT EXISTS `kategori_karya_tulis` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `kategoris`
CREATE TABLE IF NOT EXISTS `kategoris` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_gtk` int unsigned NOT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `id_gtk` (`id_gtk`),
  CONSTRAINT `kategoris_id_gtk_foreign` FOREIGN KEY (`id_gtk`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `kebutuhan_khusus`
CREATE TABLE IF NOT EXISTS `kebutuhan_khusus` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `kelas`
CREATE TABLE IF NOT EXISTS `kelas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tahun_ajaran_id` int unsigned DEFAULT NULL,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tingkat` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jurusan_id` int unsigned DEFAULT NULL,
  `wali_kelas_id` int unsigned DEFAULT NULL,
  `keterangan` mediumtext COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `kelulusan_siswa`
CREATE TABLE IF NOT EXISTS `kelulusan_siswa` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `siswa_id` bigint unsigned NOT NULL,
  `school_year_id` bigint unsigned DEFAULT NULL,
  `status_kelulusan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'LULUS',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `checked_at` timestamp NULL DEFAULT NULL,
  `last_checked_at` timestamp NULL DEFAULT NULL,
  `check_count` int unsigned NOT NULL DEFAULT '0',
  `last_ip` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_by` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kelulusan_siswa_unique` (`siswa_id`,`school_year_id`),
  KEY `kelulusan_year_status_idx` (`school_year_id`,`status_kelulusan`),
  KEY `kelulusan_checked_at_idx` (`checked_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `komentars`
CREATE TABLE IF NOT EXISTS `komentars` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_blog` int unsigned NOT NULL,
  `id_gtk_moderator` int unsigned DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `konten` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `balasan` longtext COLLATE utf8mb4_unicode_ci,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `komentars_id_gtk_moderator_foreign` (`id_gtk_moderator`),
  KEY `id_blog` (`id_blog`),
  KEY `status` (`status`),
  CONSTRAINT `komentars_id_blog_foreign` FOREIGN KEY (`id_blog`) REFERENCES `blogs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `komentars_id_gtk_moderator_foreign` FOREIGN KEY (`id_gtk_moderator`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `laporan_darurat`
CREATE TABLE IF NOT EXISTS `laporan_darurat` (
  `id` int NOT NULL AUTO_INCREMENT,
  `report_id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `victim_info` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `report_id` (`report_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `lembaga_angkat`
CREATE TABLE IF NOT EXISTS `lembaga_angkat` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `links`
CREATE TABLE IF NOT EXISTS `links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `link_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `link_target` enum('_blank','_self','_parent','_top') COLLATE utf8mb4_unicode_ci DEFAULT '_blank',
  `link_image` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `link_type` enum('link','banner') COLLATE utf8mb4_unicode_ci DEFAULT 'link',
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at` datetime DEFAULT NULL,
  `restored_at` datetime DEFAULT NULL,
  `created_by` bigint DEFAULT '0',
  `updated_by` bigint DEFAULT '0',
  `deleted_by` bigint DEFAULT '0',
  `restored_by` bigint DEFAULT '0',
  `is_deleted` enum('true','false') COLLATE utf8mb4_unicode_ci DEFAULT 'false',
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'Active',
  `order_index` int DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_field` (`link_url`,`link_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `majors`
CREATE TABLE IF NOT EXISTS `majors` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abbreviation` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `mata_pelajaran`
CREATE TABLE IF NOT EXISTS `mata_pelajaran` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fase` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT 'E/F',
  `kelompok` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Umum',
  `urutan` int DEFAULT '99',
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `materi_belajar`
CREATE TABLE IF NOT EXISTS `materi_belajar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gtk_id` int NOT NULL,
  `mata_pelajaran_id` int NOT NULL,
  `kelas_id` int NOT NULL,
  `judul` varchar(255) COLLATE utf8mb4_general_ci NOT NULL,
  `deskripsi` text COLLATE utf8mb4_general_ci,
  `tipe` enum('file','link','youtube') COLLATE utf8mb4_general_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `link_url` text COLLATE utf8mb4_general_ci,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur tabel `materi_belajar_komentar`
CREATE TABLE IF NOT EXISTS `materi_belajar_komentar` (
  `id` int NOT NULL AUTO_INCREMENT,
  `materi_id` int NOT NULL,
  `user_type` enum('gtk','siswa') COLLATE utf8mb4_general_ci NOT NULL,
  `user_id` int NOT NULL,
  `komentar` text COLLATE utf8mb4_general_ci NOT NULL,
  `is_read_gtk` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur tabel `materi_belajar_log`
CREATE TABLE IF NOT EXISTS `materi_belajar_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `materi_id` int NOT NULL,
  `siswa_id` int NOT NULL,
  `accessed_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur tabel `materi_belajar_logs`
CREATE TABLE IF NOT EXISTS `materi_belajar_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `materi_id` int NOT NULL,
  `siswa_id` int NOT NULL,
  `accessed_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur tabel `menus`
CREATE TABLE IF NOT EXISTS `menus` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int unsigned NOT NULL DEFAULT '0',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_index` int NOT NULL DEFAULT '0',
  `target` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '_self',
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `migrations`
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `group` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `namespace` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `time` int NOT NULL,
  `batch` int unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `migrations_laravel`
CREATE TABLE IF NOT EXISTS `migrations_laravel` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `moda_transportasi`
CREATE TABLE IF NOT EXISTS `moda_transportasi` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `notulen_rapat`
CREATE TABLE IF NOT EXISTS `notulen_rapat` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal` date NOT NULL,
  `waktu_mulai` time DEFAULT NULL,
  `waktu_selesai` time DEFAULT NULL,
  `tempat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pimpinan_rapat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notulis` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `peserta_hadir` text COLLATE utf8mb4_unicode_ci,
  `agenda` text COLLATE utf8mb4_unicode_ci,
  `isi_rapat` longtext COLLATE utf8mb4_unicode_ci,
  `tindak_lanjut` text COLLATE utf8mb4_unicode_ci,
  `dokumentasi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `organization_structure`
CREATE TABLE IF NOT EXISTS `organization_structure` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `order_index` int NOT NULL DEFAULT '0',
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `pangkat_golongan`
CREATE TABLE IF NOT EXISTS `pangkat_golongan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `password_reset_tokens`
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `pekerjaan`
CREATE TABLE IF NOT EXISTS `pekerjaan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `penghasilan`
CREATE TABLE IF NOT EXISTS `penghasilan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `penilaian_siswa`
CREATE TABLE IF NOT EXISTS `penilaian_siswa` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gtk_id` int unsigned NOT NULL,
  `siswa_id` int unsigned NOT NULL,
  `guru_mapel_id` int unsigned NOT NULL,
  `jenis_nilai` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai` decimal(5,2) NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `penilaian_siswa_gtk_id_foreign` (`gtk_id`),
  KEY `penilaian_siswa_siswa_id_foreign` (`siswa_id`),
  KEY `penilaian_siswa_guru_mapel_id_foreign` (`guru_mapel_id`),
  CONSTRAINT `penilaian_siswa_gtk_id_foreign` FOREIGN KEY (`gtk_id`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `penilaian_siswa_guru_mapel_id_foreign` FOREIGN KEY (`guru_mapel_id`) REFERENCES `guru_mapel` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `penilaian_siswa_siswa_id_foreign` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `perangkat_pembelajaran`
CREATE TABLE IF NOT EXISTS `perangkat_pembelajaran` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gtk_id` int unsigned NOT NULL,
  `tahun_ajaran_id` int unsigned NOT NULL,
  `jenis_perangkat` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link_drive` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `catatan_kurikulum` text COLLATE utf8mb4_unicode_ci,
  `verified_by` int unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `is_read_gtk` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `perangkat_pembelajaran_gtk_id_foreign` (`gtk_id`),
  KEY `perangkat_pembelajaran_tahun_ajaran_id_foreign` (`tahun_ajaran_id`),
  KEY `perangkat_pembelajaran_verified_by_foreign` (`verified_by`),
  CONSTRAINT `perangkat_pembelajaran_gtk_id_foreign` FOREIGN KEY (`gtk_id`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `perangkat_pembelajaran_tahun_ajaran_id_foreign` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `school_years` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `perangkat_pembelajaran_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `perangkat_pendukung`
CREATE TABLE IF NOT EXISTS `perangkat_pendukung` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `gtk_id` int unsigned NOT NULL,
  `tahun_ajaran_id` int unsigned NOT NULL,
  `jenis` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `link_url` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `perangkat_pendukung_gtk_id_foreign` (`gtk_id`),
  KEY `perangkat_pendukung_tahun_ajaran_id_foreign` (`tahun_ajaran_id`),
  CONSTRAINT `perangkat_pendukung_gtk_id_foreign` FOREIGN KEY (`gtk_id`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `perangkat_pendukung_tahun_ajaran_id_foreign` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `school_years` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `perpus_anggota`
CREATE TABLE IF NOT EXISTS `perpus_anggota` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nomor_anggota` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe_anggota` enum('siswa','gtk','umum') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'umum',
  `user_id` int unsigned DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `telepon` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nomor_anggota` (`nomor_anggota`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `perpus_buku`
CREATE TABLE IF NOT EXISTS `perpus_buku` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kategori_id` int unsigned DEFAULT NULL,
  `kode_buku` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `penulis` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penerbit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun_terbit` year DEFAULT NULL,
  `isbn` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stok` int NOT NULL DEFAULT '0',
  `kondisi` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Baik',
  `rak` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `cover` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_buku` (`kode_buku`),
  KEY `perpus_buku_kategori_id_foreign` (`kategori_id`),
  CONSTRAINT `perpus_buku_kategori_id_foreign` FOREIGN KEY (`kategori_id`) REFERENCES `perpus_kategori` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `perpus_kategori`
CREATE TABLE IF NOT EXISTS `perpus_kategori` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `perpus_peminjaman`
CREATE TABLE IF NOT EXISTS `perpus_peminjaman` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `buku_id` int unsigned NOT NULL,
  `anggota_id` int unsigned NOT NULL,
  `tgl_pinjam` date NOT NULL,
  `tgl_kembali_seharusnya` date NOT NULL,
  `tgl_kembali_aktual` date DEFAULT NULL,
  `status` enum('dipinjam','dikembalikan','terlambat','hilang') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dipinjam',
  `denda` decimal(10,2) NOT NULL DEFAULT '0.00',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `perpus_peminjaman_buku_id_foreign` (`buku_id`),
  KEY `perpus_peminjaman_anggota_id_foreign` (`anggota_id`),
  CONSTRAINT `perpus_peminjaman_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `perpus_anggota` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `perpus_peminjaman_buku_id_foreign` FOREIGN KEY (`buku_id`) REFERENCES `perpus_buku` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `perpus_pengaturan`
CREATE TABLE IF NOT EXISTS `perpus_pengaturan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_perpustakaan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Perpustakaan Sekolah',
  `kepala_perpustakaan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nip_kepala_perpustakaan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `maks_buku_pinjam` int NOT NULL DEFAULT '3',
  `lama_pinjam` int NOT NULL DEFAULT '7',
  `denda_per_hari` decimal(10,2) NOT NULL DEFAULT '500.00',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `bg_kartu_depan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bg_kartu_belakang` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `perpus_serial_control`
CREATE TABLE IF NOT EXISTS `perpus_serial_control` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_serial` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issn` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `frekuensi` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tgl_terbit` date DEFAULT NULL,
  `edisi_nomor` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stok` int NOT NULL DEFAULT '0',
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `perpus_stock_opname`
CREATE TABLE IF NOT EXISTS `perpus_stock_opname` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `buku_id` int unsigned NOT NULL,
  `stok_sistem` int NOT NULL,
  `stok_fisik` int NOT NULL,
  `selisih` int NOT NULL,
  `tgl_check` date NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `perpus_stock_opname_buku_id_foreign` (`buku_id`),
  CONSTRAINT `perpus_stock_opname_buku_id_foreign` FOREIGN KEY (`buku_id`) REFERENCES `perpus_buku` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `perubahan_identitas_siswa`
CREATE TABLE IF NOT EXISTS `perubahan_identitas_siswa` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `siswa_id` int unsigned NOT NULL,
  `gtk_id` int unsigned NOT NULL,
  `data_perubahan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_kk` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('Pending','Disetujui','Ditolak') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `catatan_admin` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `perubahan_identitas_siswa_siswa_id_foreign` (`siswa_id`),
  KEY `perubahan_identitas_siswa_gtk_id_foreign` (`gtk_id`),
  CONSTRAINT `perubahan_identitas_siswa_gtk_id_foreign` FOREIGN KEY (`gtk_id`) REFERENCES `gtk` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `perubahan_identitas_siswa_siswa_id_foreign` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `pk_humas`
CREATE TABLE IF NOT EXISTS `pk_humas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kategori` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_program` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `uraian_kegiatan` text COLLATE utf8mb4_unicode_ci,
  `tujuan_kegiatan` text COLLATE utf8mb4_unicode_ci,
  `indikator_ketercapaian` text COLLATE utf8mb4_unicode_ci,
  `unsur_terlibat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `penanggung_jawab` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `waktu` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun_ajaran_id` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `status` enum('Draft','Pending','Approved','Rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `pk_kurikulum`
CREATE TABLE IF NOT EXISTS `pk_kurikulum` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kategori` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_program` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `uraian_kegiatan` text COLLATE utf8mb4_unicode_ci,
  `tujuan_kegiatan` text COLLATE utf8mb4_unicode_ci,
  `indikator_ketercapaian` text COLLATE utf8mb4_unicode_ci,
  `unsur_terlibat` text COLLATE utf8mb4_unicode_ci,
  `penanggung_jawab` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `waktu` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun_ajaran_id` int unsigned DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `status` enum('Draft','Pending','Approved','Rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pk_kurikulum_tahun_ajaran_id_foreign` (`tahun_ajaran_id`),
  KEY `pk_kurikulum_created_by_foreign` (`created_by`),
  CONSTRAINT `pk_kurikulum_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `gtk` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `pk_kurikulum_tahun_ajaran_id_foreign` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `school_years` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `polling_options`
CREATE TABLE IF NOT EXISTS `polling_options` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `polling_id` int unsigned NOT NULL,
  `option_text` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `votes` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `polling_options_polling_id_foreign` (`polling_id`),
  CONSTRAINT `polling_options_polling_id_foreign` FOREIGN KEY (`polling_id`) REFERENCES `pollings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `pollings`
CREATE TABLE IF NOT EXISTS `pollings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `question` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `polls`
CREATE TABLE IF NOT EXISTS `polls` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `question` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'JSON encoded options',
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `post_tags`
CREATE TABLE IF NOT EXISTS `post_tags` (
  `post_id` int unsigned NOT NULL,
  `tag_id` int unsigned NOT NULL,
  KEY `post_tags_tag_id_foreign` (`tag_id`),
  KEY `post_id_tag_id` (`post_id`,`tag_id`),
  CONSTRAINT `post_tags_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `post_tags_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `posts`
CREATE TABLE IF NOT EXISTS `posts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `excerpt` text COLLATE utf8mb4_unicode_ci,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `views` int DEFAULT '0',
  `category_id` int unsigned DEFAULT NULL,
  `thumbnail` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `video_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Draft','Publish','Arsip') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `author_id` int unsigned DEFAULT NULL,
  `author_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` text COLLATE utf8mb4_unicode_ci,
  `type` enum('berita','artikel','pengumuman','halaman','page') COLLATE utf8mb4_unicode_ci DEFAULT 'berita',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `posts_category_id_foreign` (`category_id`),
  KEY `posts_author_id_foreign` (`author_id`),
  CONSTRAINT `posts_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `posts_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `ppdb_paths`
CREATE TABLE IF NOT EXISTS `ppdb_paths` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` enum('0','1') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `ppdb_quotas`
CREATE TABLE IF NOT EXISTS `ppdb_quotas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `path_id` int unsigned NOT NULL,
  `major_id` int unsigned DEFAULT NULL,
  `quota` int NOT NULL DEFAULT '0',
  `year` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `ppdb_registrations`
CREATE TABLE IF NOT EXISTS `ppdb_registrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `registration_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nisn` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gender` enum('L','P') COLLATE utf8mb4_unicode_ci NOT NULL,
  `birth_place` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `birth_date` date NOT NULL,
  `religion` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `school_origin` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `school_origin_address` text COLLATE utf8mb4_unicode_ci,
  `exam_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `has_paud` enum('Ya','Tidak') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `has_tk` enum('Ya','Tidak') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `skhun_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `diploma_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hobby` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ambition` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `father_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `father_job` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mother_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mother_job` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `major_choice` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Pending','Verified','Rejected','Accepted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `registration_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registration_path` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `major_choice_1` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `major_choice_2` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `registration_number` (`registration_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `ppdb_settings`
CREATE TABLE IF NOT EXISTS `ppdb_settings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `is_active` enum('0','1') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '0',
  `show_announcement` enum('0','1') COLLATE utf8mb4_unicode_ci DEFAULT '0',
  `year` varchar(9) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `info_text` text COLLATE utf8mb4_unicode_ci,
  `brochure_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `guide_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `ppdb_waves`
CREATE TABLE IF NOT EXISTS `ppdb_waves` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `phase_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `is_active` enum('0','1') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `quotes`
CREATE TABLE IF NOT EXISTS `quotes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `author` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `remedial_pengayaan`
CREATE TABLE IF NOT EXISTS `remedial_pengayaan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `penilaian_siswa_id` int unsigned NOT NULL,
  `jenis` enum('Remedial','Pengayaan') COLLATE utf8mb4_unicode_ci NOT NULL,
  `bentuk_kegiatan` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai_hasil` decimal(5,2) NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `remedial_pengayaan_penilaian_siswa_id_foreign` (`penilaian_siswa_id`),
  CONSTRAINT `remedial_pengayaan_penilaian_siswa_id_foreign` FOREIGN KEY (`penilaian_siswa_id`) REFERENCES `penilaian_siswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `sarpras_alat`
CREATE TABLE IF NOT EXISTS `sarpras_alat` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_alat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `spesifikasi` text COLLATE utf8mb4_unicode_ci,
  `jumlah` int NOT NULL DEFAULT '0',
  `kondisi` enum('Baik','Rusak Ringan','Rusak Berat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Baik',
  `ruang_id` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `sarpras_angkutan`
CREATE TABLE IF NOT EXISTS `sarpras_angkutan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_angkutan` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `merk` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `plat_nomor` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_bpkb` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun_pembuatan` year DEFAULT NULL,
  `kondisi` enum('Baik','Rusak Ringan','Rusak Berat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Baik',
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Tersedia',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `sarpras_buku`
CREATE TABLE IF NOT EXISTS `sarpras_buku` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `penerbit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tahun` year DEFAULT NULL,
  `jumlah` int NOT NULL DEFAULT '0',
  `sumber_dana` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `sarpras_inventaris`
CREATE TABLE IF NOT EXISTS `sarpras_inventaris` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_barang` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_barang` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `harga` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tgl_pembelian` date DEFAULT NULL,
  `sumber_dana` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lokasi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `sarpras_komputer`
CREATE TABLE IF NOT EXISTS `sarpras_komputer` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_komputer` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `spesifikasi` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `os` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ruang_id` int unsigned DEFAULT NULL,
  `kondisi` enum('Baik','Rusak Ringan','Rusak Berat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Baik',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `sarpras_peminjaman`
CREATE TABLE IF NOT EXISTS `sarpras_peminjaman` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `peminjam_nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `peminjam_tipe` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Siswa',
  `item_tabel` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_id` int unsigned NOT NULL,
  `jumlah` int NOT NULL DEFAULT '1',
  `tgl_pinjam` date DEFAULT NULL,
  `tgl_kembali_rencana` date DEFAULT NULL,
  `tgl_kembali_realisasi` date DEFAULT NULL,
  `status` enum('Dipinjam','Dikembalikan','Terlambat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Dipinjam',
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `sarpras_ruang`
CREATE TABLE IF NOT EXISTS `sarpras_ruang` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kode_ruang` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_ruang` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kapasitas` int NOT NULL DEFAULT '0',
  `luas` decimal(10,2) DEFAULT NULL,
  `lokasi_lantai` int NOT NULL DEFAULT '1',
  `kondisi` enum('Baik','Rusak Ringan','Rusak Berat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Baik',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `sarpras_tanah_bangunan`
CREATE TABLE IF NOT EXISTS `sarpras_tanah_bangunan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis` enum('Tanah','Bangunan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Tanah',
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `luas` decimal(10,2) DEFAULT NULL,
  `lokasi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_sertifikat` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_kepemilikan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `harga_perolehan` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tgl_perolehan` date DEFAULT NULL,
  `kondisi` enum('Baik','Rusak Ringan','Rusak Berat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Baik',
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `school_identity`
CREATE TABLE IF NOT EXISTS `school_identity` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_sekolah` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `npsn` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `kecamatan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kabupaten_kota` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provinsi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kode_pos` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telepon` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `visi` longtext COLLATE utf8mb4_unicode_ci,
  `misi` longtext COLLATE utf8mb4_unicode_ci,
  `logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ttd_kepsek` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nip_kepsek` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_kepsek` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `favicon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `background` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `bg_kartu_pelajar_depan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bg_kartu_pelajar_belakang` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `school_years`
CREATE TABLE IF NOT EXISTS `school_years` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `year` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `semester` enum('Ganjil','Genap') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Inactive',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `sessions`
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `settings`
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `siswa`
CREATE TABLE IF NOT EXISTS `siswa` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nipd` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jk` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nisn` mediumtext COLLATE utf8mb4_unicode_ci,
  `tempat_lahir` mediumtext COLLATE utf8mb4_unicode_ci,
  `tanggal_lahir` mediumtext COLLATE utf8mb4_unicode_ci,
  `nik` mediumtext COLLATE utf8mb4_unicode_ci,
  `kewarganegaraan` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_negara` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `agama` mediumtext COLLATE utf8mb4_unicode_ci,
  `alamat` mediumtext COLLATE utf8mb4_unicode_ci,
  `rt` mediumtext COLLATE utf8mb4_unicode_ci,
  `rw` mediumtext COLLATE utf8mb4_unicode_ci,
  `dusun` mediumtext COLLATE utf8mb4_unicode_ci,
  `kelurahan` mediumtext COLLATE utf8mb4_unicode_ci,
  `kecamatan` mediumtext COLLATE utf8mb4_unicode_ci,
  `kode_pos` mediumtext COLLATE utf8mb4_unicode_ci,
  `jenis_tinggal` mediumtext COLLATE utf8mb4_unicode_ci,
  `alat_transportasi` mediumtext COLLATE utf8mb4_unicode_ci,
  `telepon` mediumtext COLLATE utf8mb4_unicode_ci,
  `hp` mediumtext COLLATE utf8mb4_unicode_ci,
  `email` mediumtext COLLATE utf8mb4_unicode_ci,
  `skhun` mediumtext COLLATE utf8mb4_unicode_ci,
  `penerima_kps` mediumtext COLLATE utf8mb4_unicode_ci,
  `no_kps` mediumtext COLLATE utf8mb4_unicode_ci,
  `ayah_nama` mediumtext COLLATE utf8mb4_unicode_ci,
  `ayah_tahun_lahir` mediumtext COLLATE utf8mb4_unicode_ci,
  `ayah_jenjang_pendidikan` mediumtext COLLATE utf8mb4_unicode_ci,
  `ayah_pekerjaan` mediumtext COLLATE utf8mb4_unicode_ci,
  `ayah_penghasilan` mediumtext COLLATE utf8mb4_unicode_ci,
  `ayah_kebutuhan_khusus` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ayah_nik` mediumtext COLLATE utf8mb4_unicode_ci,
  `ibu_nama` mediumtext COLLATE utf8mb4_unicode_ci,
  `ibu_tahun_lahir` mediumtext COLLATE utf8mb4_unicode_ci,
  `ibu_jenjang_pendidikan` mediumtext COLLATE utf8mb4_unicode_ci,
  `ibu_pekerjaan` mediumtext COLLATE utf8mb4_unicode_ci,
  `ibu_penghasilan` mediumtext COLLATE utf8mb4_unicode_ci,
  `ibu_kebutuhan_khusus` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ibu_nik` mediumtext COLLATE utf8mb4_unicode_ci,
  `wali_nama` mediumtext COLLATE utf8mb4_unicode_ci,
  `wali_tahun_lahir` mediumtext COLLATE utf8mb4_unicode_ci,
  `wali_jenjang_pendidikan` mediumtext COLLATE utf8mb4_unicode_ci,
  `wali_pekerjaan` mediumtext COLLATE utf8mb4_unicode_ci,
  `wali_penghasilan` mediumtext COLLATE utf8mb4_unicode_ci,
  `wali_nik` mediumtext COLLATE utf8mb4_unicode_ci,
  `rombel_saat_ini` mediumtext COLLATE utf8mb4_unicode_ci,
  `no_peserta_ujian_nasional` mediumtext COLLATE utf8mb4_unicode_ci,
  `no_seri_ijazah` mediumtext COLLATE utf8mb4_unicode_ci,
  `penerima_kip` mediumtext COLLATE utf8mb4_unicode_ci,
  `nomor_kip` mediumtext COLLATE utf8mb4_unicode_ci,
  `punya_kip` enum('Ya','Tidak') COLLATE utf8mb4_unicode_ci DEFAULT 'Tidak',
  `tetap_menerima_kip` enum('Ya','Tidak') COLLATE utf8mb4_unicode_ci DEFAULT 'Tidak',
  `nama_di_kip` mediumtext COLLATE utf8mb4_unicode_ci,
  `nomor_kks` mediumtext COLLATE utf8mb4_unicode_ci,
  `no_registrasi_akta_lahir` mediumtext COLLATE utf8mb4_unicode_ci,
  `bank` mediumtext COLLATE utf8mb4_unicode_ci,
  `nomor_rekening_bank` mediumtext COLLATE utf8mb4_unicode_ci,
  `rekening_atas_nama` mediumtext COLLATE utf8mb4_unicode_ci,
  `layak_pip` mediumtext COLLATE utf8mb4_unicode_ci,
  `alasan_layak_pip` mediumtext COLLATE utf8mb4_unicode_ci,
  `alasan_menolak_pip` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kebutuhan_khusus` mediumtext COLLATE utf8mb4_unicode_ci,
  `sekolah_asal` mediumtext COLLATE utf8mb4_unicode_ci,
  `anak_ke` mediumtext COLLATE utf8mb4_unicode_ci,
  `lintang` mediumtext COLLATE utf8mb4_unicode_ci,
  `bujur` mediumtext COLLATE utf8mb4_unicode_ci,
  `tempat_tinggal` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `moda_transportasi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_kk` mediumtext COLLATE utf8mb4_unicode_ci,
  `berat_badan` mediumtext COLLATE utf8mb4_unicode_ci,
  `tinggi_badan` mediumtext COLLATE utf8mb4_unicode_ci,
  `lingkar_kepala` mediumtext COLLATE utf8mb4_unicode_ci,
  `jml_saudara_kandung` mediumtext COLLATE utf8mb4_unicode_ci,
  `jarak_rumah_ke_sekolah_km` mediumtext COLLATE utf8mb4_unicode_ci,
  `waktu_tempuh_jam` int DEFAULT '0',
  `waktu_tempuh_menit` int DEFAULT '0',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `allow_edit_identitas` enum('0','1') COLLATE utf8mb4_unicode_ci DEFAULT '0' COMMENT '0=tidak boleh edit, 1=boleh edit',
  `user_id` int DEFAULT NULL,
  `class_id` int unsigned DEFAULT NULL,
  `school_year_id` int unsigned DEFAULT NULL,
  `no_telp` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_wa_ortu` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ijazah_sd` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ijazah_smp` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ijazah_sma` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_kelas` int unsigned DEFAULT NULL,
  `guru_wali_id` int unsigned DEFAULT NULL,
  `jenis_pendaftaran` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Aktif','Lulus','Pindah','Keluar','Nonaktif') COLLATE utf8mb4_unicode_ci DEFAULT 'Aktif',
  `keluar_karena` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_keluar` date DEFAULT NULL,
  `alasan_keluar` text COLLATE utf8mb4_unicode_ci,
  `jenis_prestasi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tingkat_prestasi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_beasiswa` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_kesejahteraan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qr_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_seri` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_formulir` date DEFAULT NULL,
  `tanggal_registrasi` date DEFAULT NULL,
  `tanggal_masuk` date DEFAULT NULL,
  `tingkat` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `program` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `npsn_sekolah_asal` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kabupaten` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provinsi` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat_jalan` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_kk` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_sktm` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_slip_gaji` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_bansos` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_bansos` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `skl` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `e_ijazah` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `face_descriptor` longtext COLLATE utf8mb4_unicode_ci,
  `face_enrolled_at` timestamp NULL DEFAULT NULL,
  `face_enrolled_by` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_siswa_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `siswa_kelas_history`
CREATE TABLE IF NOT EXISTS `siswa_kelas_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `siswa_id` int unsigned NOT NULL COMMENT 'ID Siswa dari tabel siswa',
  `kelas_id` int unsigned NOT NULL COMMENT 'ID Kelas dari tabel kelas',
  `tahun_ajaran_id` int unsigned NOT NULL COMMENT 'ID Tahun Ajaran',
  `tingkat` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'X, XI, XII',
  `semester` enum('Ganjil','Genap','1','2') COLLATE utf8mb4_unicode_ci DEFAULT 'Ganjil',
  `tanggal_masuk` date DEFAULT NULL,
  `tanggal_keluar` date DEFAULT NULL,
  `status` enum('Aktif','Pindah','Lulus','Keluar') COLLATE utf8mb4_unicode_ci DEFAULT 'Aktif',
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_siswa_id` (`siswa_id`),
  KEY `idx_kelas_id` (`kelas_id`),
  KEY `idx_tahun_ajaran_id` (`tahun_ajaran_id`),
  CONSTRAINT `fk_skh_kelas` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_skh_siswa` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `siswa_nilai_rapor`
CREATE TABLE IF NOT EXISTS `siswa_nilai_rapor` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `siswa_id` int unsigned NOT NULL,
  `mata_pelajaran_id` int unsigned NOT NULL,
  `semester` int NOT NULL,
  `nilai` decimal(5,2) DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `siswa_nilai_rapor_siswa_id_foreign` (`siswa_id`),
  KEY `siswa_nilai_rapor_mata_pelajaran_id_foreign` (`mata_pelajaran_id`),
  CONSTRAINT `siswa_nilai_rapor_mata_pelajaran_id_foreign` FOREIGN KEY (`mata_pelajaran_id`) REFERENCES `mata_pelajaran` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `siswa_nilai_rapor_siswa_id_foreign` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `sliders`
CREATE TABLE IF NOT EXISTS `sliders` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `link` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `button_1_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `button_1_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `button_2_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `button_2_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `order_index` int DEFAULT '0',
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'Active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `status_kawin`
CREATE TABLE IF NOT EXISTS `status_kawin` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `status_pegawai`
CREATE TABLE IF NOT EXISTS `status_pegawai` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `subscribers`
CREATE TABLE IF NOT EXISTS `subscribers` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `sumber_gaji`
CREATE TABLE IF NOT EXISTS `sumber_gaji` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `status` enum('aktif','nonaktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `surat_keluar`
CREATE TABLE IF NOT EXISTS `surat_keluar` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nomor_surat` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_surat` date NOT NULL,
  `tujuan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `perihal` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `penandatangan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_surat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Draft','Disetujui','Dikirim') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draft',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `surat_masuk`
CREATE TABLE IF NOT EXISTS `surat_masuk` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nomor_surat` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_surat` date NOT NULL,
  `tanggal_diterima` date NOT NULL,
  `pengirim` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `perihal` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `sifat` enum('Biasa','Penting','Rahasia') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Biasa',
  `file_surat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Baru','Didisposisi','Selesai') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Baru',
  `disposisi_ke` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan_disposisi` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `tags`
CREATE TABLE IF NOT EXISTS `tags` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_gtk` int unsigned DEFAULT '1',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `id_siswa` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `fk_tags_gtk` (`id_gtk`),
  CONSTRAINT `fk_tags_gtk` FOREIGN KEY (`id_gtk`) REFERENCES `gtk` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `tugas_tambahan`
CREATE TABLE IF NOT EXISTS `tugas_tambahan` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nama_tugas` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `user_notifications`
CREATE TABLE IF NOT EXISTS `user_notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `notif_key` varchar(140) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'info',
  `tag` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Sistem',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci,
  `url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_notif_key` (`user_id`,`notif_key`),
  KEY `idx_user_notif_unread` (`user_id`,`is_read`),
  KEY `user_notifications_user_id_index` (`user_id`),
  KEY `user_notifications_is_read_index` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `user_tokens`
CREATE TABLE IF NOT EXISTS `user_tokens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_general_ci NOT NULL,
  `device_name` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `token` (`token`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `user_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Struktur tabel `users`
CREATE TABLE IF NOT EXISTS `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `id_gtk` int unsigned DEFAULT NULL,
  `id_siswa` int unsigned DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `country` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city_state` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `social_links` json DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_plain` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'admin',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `two_factor_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'default.png',
  `cover_photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `remember_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `visitors`
CREATE TABLE IF NOT EXISTS `visitors` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `url` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Struktur tabel `welcome_speech`
CREATE TABLE IF NOT EXISTS `welcome_speech` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('Aktif','Tidak Aktif') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Aktif',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
