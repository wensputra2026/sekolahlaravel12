# INVENTARIS FITUR APK LAMA (v1.4.2 Build 8) & REKOMENDASI MIGRASI v2.0

Inventaris ini mencakup:
1. Fitur native wrapper Android di `mobile-android/`.
2. Fitur portal mobile `/app/*` yang dimuat langsung saat APK dibuka (`MobilePortalController` + `MobileMenuRegistry`).
3. Fitur seluruh role web yang dapat diakses melalui WebView di dalam APK v1.4.2.

---

## A. Fitur Native Android Wrapper (`mobile-android/`)

| No | Fitur | Implementasi v1.4.2-b8 | Status di v2.0 Native |
|---|---|---|---|
| 1 | **Splash & Branding Sekolah** | Background navy `#071B4D`, logo `school_logo`, tagline *"Ilmu Untuk Masa Depanku"* | Upgrade ke Android 12+ SplashScreen API + Jetpack Compose animated splash (sesuai mockup v2.0) |
| 2 | **Login & Multi-Role Switch** | Form web `/signin` + Google Sign-In di WebView; switch peran via `/switch-role/{role}` | Native Compose Login Screen (Username/NISN/NIP + Password + Captcha/Rate-limit + Google Sign-In) + Screen **"Pilih Peran Pengguna"** sesuai mockup |
| 3 | **Session Cookie Encryption** | `SecurePrefs` menyimpan cookie di AndroidKeyStore AES-256-GCM + sinkron WebView `CookieManager` | Upgrade ke Sanctum Bearer Token + Refresh Token terenkripsi di `EncryptedSharedPreferences` / Tink DataStore |
| 4 | **Deep Link & Intent Launcher** | App Links `https://smanben.sch.id/{app,chat,gtk,siswa,pengumuman,berita}` & `smanben://open` | Pertahankan & petakan langsung ke Jetpack Compose Navigation deep link URI |
| 5 | **Self-Updater In-App (OTA)** | Polling `/api/mobile/version`, banner update / force dialog, download + verifikasi SHA-256 + `FileProvider` install | **WAJIB DIPERTAHANKAN** (atau ditingkatkan dengan UI Compose modal + progress bar download) |
| 6 | **Notifikasi Real-Time & Jadwal** | Polling `/api/mobile/notifications/poll` (10s FG, 20s `ChatSyncService`, 2m `AlarmReceiver`, 15m `WorkManager`) | Ganti polling agresif menjadi **FCM Push Notification** + fallback sinkronisasi ringan `WorkManager` |
| 7 | **JS Bridge Native (`SMANBenApp`)** | `notifyNativeLoginSuccess()`, `syncSessionCookies()`, `triggerPollNow()`, `getAppVersionCode()`, `requestAppUpdateCheck()`, `openExternalUrl()`, `vibrateShort()` | Hapus ketergantungan WebView bridge untuk modul native; pertahankan hanya jika ada sub-halaman fallback WebView khusus |
| 8 | **Media Upload & File Download** | `onShowFileChooser` (Kamera + Galeri + normalisasi MIME `.xlsx/.xls/.pdf/.doc`) + `DownloadManager` + Blob JS saver | Ganti menjadi Android Photo Picker / Document Picker (`ActivityResultContracts`) + Download Manager dengan preview PDF/Excel |
| 9 | **Offline Fallback Screen** | Tampilan `offlineOverlay` saat `onReceivedError` / offline | Upgrade menjadi Offline-First banner + **Room Cache** (jadwal, profil, daftar siswa/catatan tetap terbaca saat sinyal lemah) |

---

## B. Fitur Portal Mobile `/app` (Web Shell dalam APK v1.4.2)

Saat user membuka `/app`, Laravel merender shell portal seluler (`MobilePortalController` + `MobileMenuRegistry`) dengan tab/modul per role:

1. **Bottom Navigation & Drawer Mobile Shell**:
   - Beranda (`/app`), Jadwal (`/app/jadwal` atau rute role), Menu/Layanan (`/app/menu`), Chat (`/chat`), Notifikasi, Profil (`/app/profil`), Ganti Peran (`/switch-role/{role}`).
2. **Fitur yang Tersedia Langsung per Role di `/app` & WebView**:
   - **Admin (`admin` / `operator`)**: Dashboard statistik kehadiran GTK & Siswa real-time, Manajemen User, Aktivitas Sistem, Master Data (Mapel, Jurusan, Tahun Ajaran, Kelas, Guru Wali, GTK, Siswa, Jadwal), Monitoring Jurnal/Asesmen/Remedial, Sinkronisasi Dapodik & BENLUTU DATA CENTER, Kelulusan, Alumni, PPDB, Absensi & Pendaftaran Wajah, Backup & Restore, Publikasi & Utility/Settings.
   - **GTK / Guru Mapel (`gtk`)**: Dashboard GTK, **Absensi Mandiri (GPS Radius + Wajah 128-D + Liveness + Pengajuan Izin/Sakit/Dinas Luar)**, Jadwal Mengajar, Jurnal Mengajar & Presensi Mapel per Pertemuan, Materi & LMS, Perangkat Pembelajaran (Upload/Download/Cetak), **Guru Wali (Daftar Siswa Bimbingan + Catatan Pendampingan)**, Asesmen (Sumatif/PTS/PAS), Remedial/Pengayaan, E-Rapor Nilai, Log Aktivitas, Profil & Pendaftaran Wajah Mandiri.
   - **Kepala Sekolah (`kepala-sekolah`)**: Dashboard Eksekutif Kepsek, Monitoring Kinerja & Kehadiran GTK/Siswa, Supervisi Jurnal/Asesmen/Perangkat/E-Rapor, Rekap Keuangan BOS, Profil & Rekap Dokumen.
   - **Wali Kelas (`wali-kelas`)**: Dashboard Kelas, Data Siswa Kelas, Pendaftaran Wajah Siswa Kelas (`gtk/wali-kelas/wajah`), Rekap Absensi Siswa (Harian/Bulanan/Ekspor Excel & PDF), Input Sikap/Catatan Wali Kelas, Leger & Rapor Siswa.
   - **Kurikulum (`kurikulum`)**: Penyusunan Jadwal & Deteksi Bentrok, Kalender Pendidikan, Perangkat Pembelajaran & Supervisi Guru, PK Kurikulum, Monitoring Asesmen & E-Rapor.
   - **Perpustakaan / Pustakawan (`perpustakaan`)**: Dashboard Perpus, Katalog Buku (Impor/Ekspor), Kategori, Anggota & Cetak Kartu Anggota, Peminjaman & Pengembalian + Hitung Denda Otomatis, **Scan Cepat Barcode/QR Sirkulasi**, Stock Opname, Serial Control, Laporan Excel.
   - **Tata Usaha (`tata-usaha`)**: Dashboard TU, Agenda Surat Masuk & Keluar, Notulen Rapat, Masa Kerja & Kepegawaian GTK, Permintaan Perubahan Data Siswa/GTK, Pengaturan & Log Rekap Absensi Sekolah, Akses Operasional Master Data (GTK, Siswa, Jadwal, Guru Wali, Kelulusan).
   - **Bimbingan Konseling (`bk`)**: Dashboard BK, Konseling Siswa, Catatan & Poin Pelanggaran (Referensi Pelanggaran), Home Visit (dengan foto dokumentasi), Laporan BK.
   - **Humas (`humas`)**: Program Humas, Publikasi Berita/Agenda/Galeri Foto & Video, Prestasi Sekolah.
   - **Kesiswaan (`kesiswaan`)**: Program Kesiswaan, Ekstrakurikuler, Prestasi Siswa, Pengajuan Perubahan Identitas/Tata Tertib.
   - **Sarpras (`sarpras`)**: Inventaris Tanah & Bangunan, Ruang, Alat, Komputer, Buku, Kendaraan/Angkutan, Peminjaman Sarpras.
   - **Bendahara BOS (`bendahara-bos`)**: Dashboard BOS, Transaksi Pemasukan, Pengeluaran, Laporan Pertanggungjawaban BOS.
   - **Siswa (`siswa`)**: Dashboard Siswa, **Absensi Mandiri Siswa (GPS + Wajah/Selfie + Ekspor Excel/PDF)**, Jadwal Pelajaran, Materi Belajar & Kuis/LMS, Mata Pelajaran, Profil Wali Kelas, **Bimbingan (Profil Guru Wali + Riwayat Catatan Pendampingan + Layanan BK)**, Ekstrakurikuler, Nilai & Leger/Rapor, SKL & E-Ijazah (Kelas XII terjadwal), Kelulusan, Profil & Ubah Password Wajib.
   - **Chat Internal Sekolah (`/chat`)**: Percakapan 1-on-1 & Grup otomatis (misal Grup Siswa Bimbingan Guru Wali `group_guru_wali`, Grup Kelas, Grup GTK), indikator online presence, dan notifikasi pesan masuk.

---

## C. Fitur Wajib Dipertahankan (Zero Regression Rule)

Sesuai instruksi proyek v2.0, **tidak boleh satu pun fitur lama di atas hilang**. Pada tahap transisi:
- Modul berfrekuensi tinggi & membutuhkan hardware perangkat (Login, Switch Role, Dashboard per Role, **Presensi Wajah + GPS Anti-FakeGPS**, **Scan QR/Barcode Perpustakaan**, **Guru Wali 8 Tugas**, Jadwal, Jurnal, Absensi Mapel, Notifikasi FCM, Chat, Profil) dibangun **100% Native Jetpack Compose**.
- Modul administratif berat (seperti Tabel Leger Massal, Backup Database SQL, WYSIWYG Blog, Pengaturan Dapodik Sync penuh) akan dilengkapi endpoint REST API bertahap hingga seluruh layar tuntas menjadi UI Compose native tanpa WebView pada rilis final v2.0.
