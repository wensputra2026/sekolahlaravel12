# MATRIKS PEMETAAN MODUL WEB LARAVEL KE ANDROID v2.0 & DESAIN ARSITEKTUR KOTLIN JETPACK COMPOSE

Tanggal Audit: 8 Desember 2026  
Total Route Web Terdaftar: **957 route** (`routes/public.php`, `routes/web.php`, `routes/admin.php`, `routes/gtk.php`, `routes/siswa.php`).

---

## 1. Inventaris Role, Guard, & Aturan Akses Web Laravel

### A. Role & Data Pengguna Aktual (`users` & `gtk`)
- **Total Akun `users`**: `492` akun: `Siswa` (`442`), `GTK` (`48`), `Operator` (`1`), `Admin` (`1`).
- **Breakdown `gtk.jenis_ptk`**: `Guru` (`41`), `Kepala Sekolah` (`1`), `Tenaga Kependidikan` (`6`).
- **13 Canonical Roles di `App\Models\User.php` & `EnforcePortalAccess`**:
  1. `admin` (mencakup `Admin`, `Superadmin`, `Operator`)
  2. `gtk` (Guru Mata Pelajaran / Pegawai dasar)
  3. `kepala-sekolah` (Kepala Sekolah)
  4. `wali-kelas` (Wali Kelas — berasal dari `kelas.wali_kelas_id` pada TA aktif)
  5. `kurikulum` (Wakasek / Tim Kurikulum)
  6. `perpustakaan` (Pustakawan)
  7. `tata-usaha` (Tenaga Administrasi / TU)
  8. `kesiswaan` (Wakasek / Tim Kesiswaan)
  9. `humas` (Wakasek / Tim Humas)
  10. `sarpras` (Wakasek / Tim Sarpras)
  11. `bk` (Guru Bimbingan & Konseling)
  12. `bendahara-bos` (Bendahara BOS)
  13. `siswa` (Peserta Didik)
  - *Catatan*: **Guru Wali** saat ini merupakan peran kontekstual di bawah `gtk` (`/gtk/guru-wali`), dikelola oleh `admin` & `tata-usaha` (`/admin/master/guru_wali`).

### B. Middleware & Batasan Akses Penting
- **`EnforcePortalAccess`**: membatasi route per role, mewajibkan ganti password default pada siswa, dan **memblokir akses web browser biasa untuk role `Siswa`** kecuali terdeteksi APK resmi (`is_strict_native_apk()` berbasis `User-Agent`).
- **`EnforceArchiveYearLock`**: mengunci modifikasi/POST (termasuk `gtk/guru-wali*`) apabila pengguna sedang membuka Tahun Ajaran arsip (bukan TA aktif).
- **Multi-Role Switching (`POST/GET /switch-role/{role}`)**: satu GTK dengan tugas tambahan dapat berpindah peran secara dinamis; perilaku ini dipetakan langsung ke layar **"Pilih Peran Pengguna"** di mockup SMAN BENLUTU Mobile v2.0.

---

## 2. Matriks Pemetaan Lengkap Modul Web -> Android v2.0

| Modul Web | Role | Fitur | Route | Controller | API Android | Status |
|---|---|---|---|---|---|---|
| **Autentikasi & SSO** | Semua | Login username/password, captcha, Google OAuth, Switch Role, Force Ganti Password, Logout | `/signin`, `/logout`, `/switch-role/{role}`, `/auth/google*`, `/siswa/ganti-password` | `Auth\LoginController`, `SiswaPortalController` | `/api/v2/auth/login`, `/api/v2/auth/google`, `/api/v2/auth/switch-role`, `/api/v2/auth/me`, `/api/v2/auth/logout` | **Belum Ada (Harus Dibuat — Fase 1)** |
| **Updater APK & Notif Core** | Semua | Cek versi APK, unduh APK biner, polling pengingat jadwal/absen/pengumuman/chat, mark read | `/api/mobile/version`, `/download-apk/file`, `/api/mobile/notifications/poll`, `/api/v1/notifications*` | `MobileAppController`, `NotificationController` | `/api/mobile/version` (compat), `/api/v2/devices/fcm-token`, `/api/v2/notifications*` | **Ada Sebagian (Tambah FCM)** |
| **Portal Mobile Shell** | Semua | Bootstrap user, dashboard summary, menu cepat per role | `/app`, `/api/v1/bootstrap`, `/api/v1/dashboard/summary` | `MobilePortalController` | `/api/v2/bootstrap`, `/api/v2/dashboard` | **Ada (Upgrade ke v2.0)** |
| **Website Publik & Layanan** | Publik / Siswa / GTK | Profil sekolah, sambutan, berita, pengumuman, agenda, galeri foto/video, prestasi, buku tamu, PPDB info, kontak | `/`, `/berita*`, `/pengumuman*`, `/agenda*`, `/galeri*`, `/ppdb*`, `/unduhan*`, `/kontak`, `/layanan-mobile` | `PublicController`, `SeoController` | `/api/v2/public/home`, `/api/v2/public/posts`, `/api/v2/public/announcements`, `/api/v2/public/gallery` | **Belum Ada REST JSON (Fase 2/3)** |
| **Chat Internal** | Semua Auth | Daftar percakapan (Direct + Grup Kelas/Guru Wali/GTK), daftar kontak, kirim & baca pesan, online presence | `/chat`, `/chat/conversations`, `/chat/contacts`, `/chat/direct`, `/chat/{id}/messages`, `/chat/{id}/send` | `ChatController` (`ChatService`) | `/api/v2/chat/conversations`, `/api/v2/chat/contacts`, `/api/v2/chat/direct`, `/api/v2/chat/{id}/messages` | **Web AJAX Ada (Bungkus v2 + FCM)** |
| **Dashboard Admin** | `admin` | KPI kehadiran GTK & Siswa real-time, log absensi terbaru, ringkasan sistem | `/admin/dashboard`, `/admin/get_attendance_stats` | `Admin\DashboardController` | `/api/v2/admin/dashboard` | **Belum Ada API v2 (Fase 1)** |
| **Master Data Akademik** | `admin`, `tata-usaha`, `kurikulum` | Mapel, Jurusan, Tahun Ajaran (switch/active/lock), Kelas, Jadwal (cek bentrok/impor/ekspor), Agama, Referensi | `/admin/master/{mata_pelajaran,jurusan,tahun_ajaran,kelas,jadwal,agama,referensi}/*` | `MataPelajaranController`, `JurusanController`, `TahunAjaranController`, `KelasController`, `JadwalController`, `AgamaController`, `ReferenceController` | `/api/v2/master/tahun-ajaran`, `/api/v2/master/kelas`, `/api/v2/master/jadwal`, dst. | **Belum Ada API v2 (Fase 2/3)** |
| **Master Data GTK & Siswa** | `admin`, `tata-usaha` | CRUD GTK & Siswa, detail tabs, reset password, copy data TA, nilai rapor & leger, impor/ekspor Excel, Sync Dapodik | `/admin/master/gtk/*`, `/admin/master/siswa/*` | `Admin\GtkController`, `Admin\SiswaController` | `/api/v2/master/gtk*`, `/api/v2/master/siswa*` | **Belum Ada API v2 (Fase 3)** |
| **Manajemen Guru Wali (Admin)** | `admin`, `tata-usaha` | Pembagian siswa bimbingan per GTK, mode tahunan/semester, Sync BDC, Import Dapodik (Preview+Confirm), SK & Laporan Rekap | `/admin/master/guru_wali/*`, `/gtk/tata-usaha/guru-wali*` | `Admin\GuruWaliController` | `/api/v2/admin/guru-wali/*` | **JSON Parsial Ada (Ekspansi Fase 2)** |
| **Alumni & Kelulusan** | `admin`, `tata-usaha`, `siswa` | Data alumni (ekspor Excel/PDF), proses kelulusan, SKL, e-Ijazah, jadwal buka kelulusan | `/admin/alumni/*`, `/admin/kelulusan/*`, `/siswa/{kelulusan,skl,e_ijazah}` | `Admin\AlumniController`, `Admin\KelulusanController`, `SiswaPortalController` | `/api/v2/kelulusan/*`, `/api/v2/alumni` | **Belum Ada API v2 (Fase 3)** |
| **Kenaikan & Pindah Kelas** | `admin`, `tata-usaha` | Pindah kelas dalam TA, kenaikan kelas / tinggal kelas / lulus | `/admin/akademik/{pindah_kelas,kenaikan_kelas}` | `Admin\AkademikController` | `/api/v2/admin/akademik/*` | **Belum Ada API v2 (Fase 3)** |
| **Manajemen Absensi & Wajah (Admin)** | `admin`, `tata-usaha`, `wali-kelas` | Pengaturan radius/jam/face threshold/liveness, daftar descriptor wajah GTK & Siswa, rekap harian/bulanan, verifikasi izin/sakit/DL | `/admin/absensi/*`, `/admin/absensi/wajah/*`, `/gtk/wali-kelas/wajah/*`, `/gtk/wajah-mandiri/*` | `Admin\AbsensiAdminController`, `Admin\FaceEnrollmentController` | `/api/v2/absensi/config`, `/api/v2/absensi/verify`, `/api/v2/face/enroll`, `/api/v2/face/descriptor` | **Belum Ada API v2 (Fase 1/2)** |
| **Monitoring & Supervisi (Admin/Kurikulum)** | `admin`, `kurikulum` | Monitoring KBM, Jurnal Mengajar, Asesmen, Remedial | `/admin/monitoring/*`, `/admin/jurnal/*`, `/admin/asesmen`, `/admin/remedial`, `/gtk/kurikulum/*` | `Admin\MonitoringController`, `Admin\KurikulumController` | `/api/v2/monitoring/*`, `/api/v2/kurikulum/*` | **Belum Ada API v2 (Fase 3)** |
| **PPDB Admin** | `admin` | Pendaftaran siswa baru, kuota, jalur, gelombang, verifikasi berkas | `/admin/ppdb/*` | `Admin\PpdbAdminController` | `/api/v2/admin/ppdb/*` | **Belum Ada API v2 (Fase 3)** |
| **LMS, Publikasi, Media, Info Sekolah** | `admin`, `humas`, `kesiswaan`, `gtk`, `siswa` | Materi belajar, blog/berita, agenda, kategori/tag, galeri, slider, fasilitas, ekstrakurikuler, prestasi, struktur organisasi, buku tamu, permintaan ubah data | `/admin/{materi,post,agenda,galeri,slider,fasilitas,ekstrakurikuler,prestasi,struktur-organisasi,profil_sekolah,bukutamu,perubahan_data}/*` | `Admin\LmsController`, `PublikasiController`, `MediaController`, `SchoolInfoController`, `OrganizationStructureController` | `/api/v2/lms/*`, `/api/v2/publikasi/*`, `/api/v2/perubahan-data/*` | **Belum Ada API v2 (Fase 3)** |
| **Sistem, User, Backup & BDC Sync** | `admin` | User & role, Activity Logs (`/admin/activity`), Utility/Settings (termasuk upload APK), Sync BENLUTU DATA CENTER, Backup & Restore SQL | `/admin/users/*`, `/admin/activity*`, `/admin/utility/*`, `/admin/syncdata/*`, `/admin/backup/*` | `UserController`, `ActivityController`, `UtilityController`, `SyncDataController`, `BackupController` | `/api/v2/admin/activity`, `/api/v2/admin/users`, `/api/v2/admin/sync` (Backup tetap Web/Admin Console) | **Belum Ada API v2 (Fase 3/4)** |
| **Dashboard & Inti GTK** | `gtk` (semua pendidik) | Dashboard GTK, **Absensi Mandiri (GPS + Face + Liveness + Izin/Sakit/DL)**, Jadwal Mengajar, Jurnal Mengajar & Presensi Kelas, Materi, Perangkat Pembelajaran, Asesmen, Remedial, E-Rapor Nilai, Log Aktivitas, Profil | `/gtk/dashboard`, `/gtk/absensi*`, `/gtk/jadwal*`, `/gtk/jurnal*`, `/gtk/materi*`, `/gtk/perangkat*`, `/gtk/asesmen*`, `/gtk/remedial*`, `/gtk/erapor-nilai*`, `/gtk/activity_log`, `/gtk/profile` | `Gtk\GtkCoreController`, `EraporPenilaianController` | `/api/v2/gtk/dashboard`, `/api/v2/gtk/absensi*`, `/api/v2/gtk/jadwal`, `/api/v2/gtk/jurnal*`, `/api/v2/gtk/asesmen*`, `/api/v2/gtk/perangkat*`, `/api/v2/gtk/erapor*` | **Sebagian Web JSON (`absensi`) -> Buat v2 (Fase 1-2)** |
| **Guru Wali (8 Tugas)** | `gtk`, `bk`, `wali-kelas` (ditugaskan) | Daftar siswa bimbingan, 8 Tugas Pendampingan, Catatan Pendampingan, Rencana & Laporan Bulanan/Semester/Tahunan, Kolaborasi Wali Kelas/BK/Ortu | `/gtk/guru-wali*` | `Gtk\GtkCoreController` (`HandlesGtkGuruWali`) | `/api/v2/gtk/guru-wali/*` (summary, students, catatan, rencana, kolaborasi, komunikasi, laporan) | **JSON Parsial Ada -> Ekspansi Penuh (Fase 2)** |
| **Kepala Sekolah** | `kepala-sekolah` | Dashboard Eksekutif, Monitoring Kehadiran GTK/Siswa, Kinerja & Supervisi Guru/Kurikulum, Laporan BOS, Persetujuan/Dokumen | `/gtk/kepala-sekolah/*` (`kepala_sekolah/*`) | `Gtk\KepalaSekolahController` | `/api/v2/kepsek/*` | **Belum Ada API v2 (Fase 2)** |
| **Wali Kelas** | `wali-kelas` | Dashboard Kelas, Daftar Siswa & Enroll Wajah Siswa, Rekap Absensi Siswa (Excel/PDF), Catatan Wali Kelas, Leger & Rapor | `/gtk/wali-kelas/*` (`wali_kelas/*`) | `Gtk\WaliKelasController`, `Admin\FaceEnrollmentController` | `/api/v2/wali-kelas/*` | **Belum Ada API v2 (Fase 2)** |
| **Perpustakaan** | `perpustakaan` | Dashboard, Buku, Kategori, Anggota + Kartu, Peminjaman/Pengembalian + Denda, **Scan Barcode/QR Cepat**, Stock Opname, Serial Control, Laporan | `/gtk/perpustakaan/*`, `/gtk/pustakawan` | `Gtk\PerpustakaanController` | `/api/v2/perpustakaan/*` (khusus `/scan` + sirkulasi di Fase 2) | **Lookup JSON Ada -> Buat v2 (Fase 2-3)** |
| **Tata Usaha (TU)** | `tata-usaha` | Dashboard TU, Surat Masuk/Keluar, Notulen Rapat, Masa Kerja GTK, Verifikasi Perubahan Data, Rekap Absensi, Operasional Master Data | `/gtk/tata-usaha/*` (`tata_usaha/*`) | `Gtk\TataUsahaController` (+ controller Admin terkait) | `/api/v2/tu/*` | **Belum Ada API v2 (Fase 3)** |
| **Bimbingan & Konseling (BK)** | `bk` | Dashboard BK, Konseling Privat (Rahasia), Catatan Pelanggaran & Poin, Home Visit (+ foto), Referensi Pelanggaran, Terima Rujukan Guru Wali (status ringkas) | `/gtk/bk/*`, `/gtk/bimbingan_konseling` | `Gtk\BkController` | `/api/v2/bk/*` | **Belum Ada API v2 (Fase 2-3)** |
| **Sarpras** | `sarpras` | Inventaris Tanah & Bangunan, Ruang, Alat, Komputer, Buku, Angkutan, Peminjaman Sarpras | `/gtk/sarpras/*` | `Gtk\SarprasController` | `/api/v2/sarpras/*` | **Belum Ada API v2 (Fase 3)** |
| **Humas & Kesiswaan** | `humas`, `kesiswaan` | Program Humas/Kesiswaan, Prestasi, Ekskul, Galeri Foto/Video, Agenda | `/gtk/humas/*`, `/gtk/kesiswaan/*` | `Gtk\HumasKesiswaanController`, `PublikasiController`, `MediaController` | `/api/v2/humas/*`, `/api/v2/kesiswaan/*` | **Belum Ada API v2 (Fase 3)** |
| **Bendahara BOS** | `bendahara-bos` | Dashboard BOS, Pemasukan, Pengeluaran, Laporan BOS | `/gtk/bendahara-bos/*` (`bendahara_bos/*`) | `Gtk\BosController` | `/api/v2/bos/*` | **Belum Ada API v2 (Fase 3)** |
| **Portal Siswa** | `siswa` | Dashboard Siswa, **Absensi Mandiri (GPS+Wajah+Ekspor)**, Jadwal Pelajaran, Mapel, Materi Belajar, Profil Wali Kelas, **Bimbingan (Guru Wali + BK)**, Ekstrakurikuler, Nilai/Rapor, SKL/E-Ijazah/Kelulusan, Profil | `/siswa/*` (`34` route) | `Siswa\SiswaPortalController` | `/api/v2/siswa/*` | **Belum Ada API v2 (Fase 1-2)** |

> **Klarifikasi Pengguna (Terverifikasi)**:
> - **CBT**: Memiliki subdomain terpisah di `https://cbt.smanben.sch.id/` (tidak berada di route controller repo Laravel ini) dan akan ditautkan di layar **Layanan Sekolah** / launcher aman Android v2.0.
> - **Package ID v2.0**: Tetap menggunakan `com.smanbenlutu.portal` agar dapat langsung meng-upgrade APK `v1.4.2-b8` di perangkat guru dan siswa.
> - **Notifikasi Tahap Awal Track B**: Menggunakan REST API + `WorkManager` polling ringan terlebih dahulu, dengan arsitektur siap upgrade ke Firebase Cloud Messaging (FCM).

---

## 3. Desain Arsitektur Aplikasi Android Native (SMAN BENLUTU MOBILE v2.0)

### A. Teknologi Target
- **Bahasa**: Kotlin 2.x + Kotlin Coroutines + `StateFlow` / `SharedFlow`
- **UI**: Jetpack Compose + Material Design 3 + Compose Navigation (type-safe routes) + Coil (gambar) + Vico / Compose Canvas (grafik dashboard sesuai mockup)
- **Arsitektur**: Clean Architecture (`domain` <-> `data` <-> `feature` MVVM) + Multi-module Gradle Kotlin DSL
- **DI**: Hilt (`@HiltAndroidApp`, `@HiltViewModel`)
- **Networking**: Retrofit + OkHttp + Kotlinx Serialization (atau Moshi) + AuthInterceptor (Bearer Token + device signature) + TokenAuthenticator
- **Local Persistence**: Room Database (cache offline jadwal, profil, daftar siswa, draft catatan bimbingan, antrean sinkronisasi) + Jetpack DataStore / EncryptedPrefs (token, active role, tema)
- **Hardware & AI On-Device**:
  - **CameraX** + **Google ML Kit Face Detection** (+ TFLite FaceNet/MobileFaceNet 128-D / konverter kompatibel atau verifikasi pose+liveness untuk disinkronkan dengan `FaceRecognitionService` server)
  - **CameraX** + **Google ML Kit Barcode Scanning** (Perpustakaan QR/Barcode)
  - **FusedLocationProviderClient** (`play-services-location`) + validasi mock GPS & akurasi koordinat
- **Background & Push**: Firebase Cloud Messaging (FCM) + `WorkManager` (sinkronisasi offline draft & cek update APK SHA-256)

### B. Struktur Modul Gradle Kotlin DSL

```text
smanbenlutu-mobile-v2/
├── build.gradle.kts / settings.gradle.kts / gradle/libs.versions.toml (Version Catalog)
├── app/                         # Application class (@HiltAndroidApp), MainActivity, FCM Service, DeepLink dispatcher
├── designsystem/                # Tema Material 3 (Navy #071B4D, Primary #0B3D91, Emerald, Gold #F59E0B), TopBar, BottomBar, Drawer, Cards, StatusBadge
├── navigation/                  # AppNavHost, Role-based TopLevelDestination, DeepLink URI mapping (smanben:// & https://smanben.sch.id)
├── di/                          # Hilt NetworkModule, DatabaseModule, RepositoryBindings
├── core/
│   ├── common/                  # Result/Resource wrapper, DispatcherProvider, Date/Indo formatter, MockGPS detector
│   ├── network/                 # Retrofit client, AuthInterceptor, Envelope DTO, ApiErrorMapper
│   ├── datastore/               # Encrypted token storage, activeRole, preferences
│   ├── database/                # Room DB, DAOs, Entities (Cache & Offline Outbox)
│   └── camera/                  # Reusable CameraX + ML Kit Face Analyzer & Barcode Analyzer
├── domain/
│   ├── model/                   # Pure Kotlin domain models (User, Role, Attendance, GuruWali, Schedule, Book, Chat, dsb.)
│   ├── repository/              # Repository interfaces
│   └── usecase/                 # Business logic (VerifyAttendanceRadiusUseCase, SyncOutboxUseCase, SwitchRoleUseCase, dll.)
├── data/
│   ├── remote/                  # Retrofit API interfaces per domain & DTOs
│   ├── local/                   # Room data sources
│   └── repository/              # Offline-first Repository implementations
└── feature/
    ├── auth/                    # Splash, Login, Google Sign-In, Pilih Peran Pengguna (sesuai mockup)
    ├── dashboard/               # Beranda adaptif per role (Admin, Kepsek, Guru/GTK, Tendik/TU, Siswa) + Drawer
    ├── attendance/              # Presensi Wajah + Liveness + Peta/Radius 50-100m + Pengajuan Izin/Sakit/DL + Riwayat
    ├── guruwali/                # Modul Guru Wali (8 Tugas Utama, Daftar Siswa Bimbingan, Catatan Pendampingan, Rencana, Kolaborasi, Laporan)
    ├── academic/                # Jadwal, Jurnal Mengajar, Materi/LMS, Asesmen, E-Rapor, Wali Kelas, Kurikulum
    ├── library/                 # Perpustakaan & Native Barcode/QR Scanner
    ├── counseling/              # Modul BK (terpisah dengan proteksi privasi ekstra)
    ├── administration/          # TU (Persuratan, Masa Kerja), Sarpras, BOS, Humas, Kesiswaan, PPDB, Alumni/Kelulusan
    ├── chat/                    # Internal Messaging Real-time + Grup Guru Wali/Kelas
    ├── notifications/           # Pusat Notifikasi & Badge
    ├── schoolservices/          # Layanan Sekolah (Website, Berita, PPDB, Perpus, E-Learning, CBT/Asesmen, Dokumen, Galeri, Kontak)
    └── settings/                # Profil, Enrol Wajah Mandiri, Ganti Password, Tentang & OTA Updater APK
```

### C. Keselarasan Langsung dengan Mockup v2.0 (`media_1796738282112_7528a749.jpg`)
Desain UI Compose di atas meniru 1:1 seluruh layar pada mockup yang dilampirkan pengguna:
1. **Splash**: Logo SMAN Benlutu, tagline *"SMAN BENLUTU Mobile — Aplikasi Sekolah Terpadu"*, gradien biru-hijau dengan ilustrasi gedung sekolah.
2. **Masuk ke Akun**: Username, Password (toggle visibility), *Ingat saya*, *Lupa password?*, tombol hijau **Masuk**, divider *"atau"*, tombol **Masuk dengan Akun Google**.
3. **Pilih Peran Pengguna**: Daftar kartu peran (*Admin*, *Guru / GTK*, *Kepala Sekolah*, *Tenaga Kependidikan*, *Siswa* + opsi akses langsung tugas tambahan seperti Wali Kelas / Pustakawan / BK / Bendahara BOS / Guru Wali).
4. **Beranda Guru/GTK + Navigation Drawer**: Header profil guru, grid ikon warna-warni (*Jadwal, Absensi, Jurnal, Kelas, Nilai, Guru Wali, e-Learning, Lainnya*), kartu *Jadwal Hari Ini*, Bottom Navigation Bar dengan tombol tengah mengambang **Scan QR/Barcode**, serta Drawer dengan submenu **Guru Wali** (*Daftar Siswa Bimbingan, Catatan Pendampingan, Laporan*).
5. **Dashboard Admin, Kepala Sekolah, & Siswa**: Kartu metrik (*Siswa, Guru/GTK, Kelas, Tahun Ajaran*), grafik batang *Statistik Kehadiran*, daftar *Aktivitas Sistem*, serta grid layanan siswa (*Jadwal, Absensi, Nilai, e-Rapor, e-Learning, Perpustakaan, CBT/Asesmen, Pengumuman*).
6. **Presensi (Masuk/Pulang)**: Tab *Masuk | Pulang*, overlay lingkaran/bingkai hijau CameraX + badge *"Wajah Terverifikasi"*, informasi *Lokasi: Area Sekolah (Radius X m)* & *Waktu*, tombol **Simpan Presensi**.
7. **Guru Wali**: Header *Pendampingan Peserta Didik*, 4 kartu metrik (*Siswa Dampingan, Catatan Pendampingan, Rekap Pendampingan, Laporan Guru Wali*), dan daftar checklist **Tugas Guru Wali (8 Tugas Utama)** sesuai Kepmendikdasmen 221/P/2025.
8. **Layanan Sekolah**: Grid 2 kolom (*Website Sekolah, PPDB Online, Perpustakaan, e-Learning, CBT, Dokumen, Galeri, Kontak*).

---

## 4. Rencana Migrasi Bertahap (Phased Plan)

1. **Tahap 1 — Audit & Persetujuan (SELESAI / MENUNGGU APPROVAL)**: Finalisasi audit APK lama, pemetaan `957` route web, rancangan API v2, dan modul Guru Wali.
2. **Tahap 2 — Fondasi Backend REST API v2 + Android Core Shell**:
   - Instalasi & konfigurasi Laravel Sanctum, tabel `mobile_device_tokens`, serta scaffolding `routes/api.php` (`/api/v2/auth/*`, `/api/v2/bootstrap`, `/api/v2/dashboard`, `/api/v2/notifications/*`).
   - Inisialisasi proyek Kotlin Jetpack Compose multi-module di direktori terpisah (misal `mobile-android-v2/` atau branch khusus agar APK v1.4.2 tetap aman) + tema Material 3 + Login + Pilih Peran + Dashboard Admin/GTK/Kepsek/Siswa.
3. **Tahap 3 — Modul Inti Harian & Hardware (Zero WebView untuk Fitur Utama)**:
   - Native **Presensi Wajah + Liveness + GPS Anti-FakeGPS** (`CameraX` + `ML Kit` + `FusedLocationProvider`).
   - Native **Guru Wali (8 Tugas Utama)** & **Jadwal / Jurnal Mengajar / Absensi Mapel**.
   - Native **Chat Internal**, **FCM Push Notification**, dan **Perpustakaan Scan QR/Barcode**.
4. **Tahap 4 — Ekspansi Seluruh Role & Layanan**:
   - Modul Wali Kelas, Kurikulum, TU, BK (dengan enkripsi/privasi ketat), Sarpras, Humas/Kesiswaan, Bendahara BOS, PPDB, Kelulusan/Alumni, dan Layanan Sekolah Publik.
5. **Tahap 5 — QA, Keamanan, Kompatibilitas OTA & Rilis**:
   - Uji E2E API + APK pada berbagai level Android (API 24–35), uji mode offline Room, uji OTA update dari v1.4.2-b8 -> v2.0 via `/api/mobile/version`.
