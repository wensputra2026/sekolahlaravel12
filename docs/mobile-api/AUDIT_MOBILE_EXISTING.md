# AUDIT MOBILE EXISTING — SMAN BENLUTU MOBILE

> **Tanggal Audit:** 3 Desember 2026  
> **Repository:** `https://github.com/wensputra2026/sekolahlaravel12` (branch `main`, commit `59940ce`)  
> **Target Aplikasi:** **SMAN BENLUTU MOBILE** (*"Ilmu Untuk Masa Depanku"*)  
> **Keputusan Arsitektur:** Pertahankan **Laravel 12 + Native Android Kotlin (`mobile-android/`) + Native iOS SwiftUI (`mobile-ios/`) + MySQL existing + Portal `/app`**. **TIDAK migrasi ke Flutter.**  
> **Status Fase 1:** *Read-only audit* — tidak ada perubahan kode, dependency, konfigurasi, maupun database.

---

## 1. Ringkasan Eksekutif

Aplikasi mobile **SMAN BENLUTU MOBILE** sudah memiliki pondasi lintas-platform yang berjalan di produksi (`https://smanben.sch.id`) dengan arsitektur **Hybrid Native-Shell + Dedicated Mobile Portal (`/app`)**:

| Lapisan | Lokasi di Repo | Teknologi | Versi / Status Aktual |
|---|---|---|---|
| **Backend & Portal Web/Mobile** | `app/`, `routes/`, `resources/views/` | Laravel 12, PHP ^8.4, Tailwind CSS v4, Alpine.js v3, Vite 7, MySQL + Redis | Aktif produksi (`https://smanben.sch.id`), **tanpa `routes/api.php` dan tanpa `laravel/sanctum`** |
| **Portal Mobile Khusus** | `/app` (`MobilePortalController`, `MobileMenuRegistry`) | Blade (`layouts/mobile-app.blade.php`) | 5 route aktif (`/app`, `/app/menu`, `/app/informasi`, `/app/pesan`, `/app/profil`) — saat ini Admin di-redirect keluar ke `/admin/dashboard` |
| **Android Native** | `mobile-android/` | Kotlin, Android SDK 34 (`minSdk 24`), WebView + WorkManager + DownloadManager + FileProvider | `com.smanbenlutu.portal` v`1.1.0` (`versionCode = 3`), APK 5.11 MB tersimpan di `public/uploads/apk/SMAN-Benlutu-v1.1.0-b3.apk` |
| **iOS Native** | `mobile-ios/` | SwiftUI, `WKWebView`, `UserNotifications`, `HTTPCookieStorage` | `com.smanbenlutu.portal` v`1.1.0` (`CFBundleVersion = 3`), polling foreground via `Timer` (30s) |
| **CI/CD Build APK** | `.github/workflows/build-apk.yml` | GitHub Actions (`ubuntu-latest`, JDK 17, Gradle 8.7) | Aktif, tetapi **default input `version_code='1'` & `version_name='1.0.0'`** tidak sinkron dengan `build.gradle.kts` (`3` / `1.1.0`) |

---

## 2. Audit Backend Laravel 12

### 2.1 Bootstrap, Dependency & Middleware (`bootstrap/app.php`, `composer.json`)

- **`composer.json`**: Hanya menginstal `php: ^8.4`, `laravel/framework: ^12.0`, `laravel/tinker: ^2.10.1`. **Konfirmasi: `laravel/sanctum` dan `laravel/passport` BELUM terinstal.**
- **`bootstrap/app.php`**: Hanya mendaftarkan `routes/web.php`, `routes/console.php`, dan health check `/up`. **Konfirmasi: file `routes/api.php` BELUM ada.**
- **Global Web Middleware Stack**:
  1. `CheckMaintenanceMode` (`app/Http/Middleware/CheckMaintenanceMode.php`): Mengizinkan endpoint auth, `/admin/*`, `/up`, dan asset statis; admin tetap bisa akses saat maintenance mode aktif. **Catatan:** `/api/mobile/*` belum masuk daftar pengecualian eksplisit, sehingga saat maintenance mode aktif endpoint update APK (`/api/mobile/version`) mengembalikan HTTP `503`.
  2. `EnforcePortalAccess` (`app/Http/Middleware/EnforcePortalAccess.php`): Mengatur proteksi autentikasi & otorisasi prefix portal (`/admin`, `/gtk`, `/siswa`, `/app`, `/profile`). **Temuan Kritis:** L95–109 memproteksi `'gtk'`, `'gtk/*'`, `'siswa'`, `'siswa/*'` sehingga **bertabrakan dengan route direktori publik** (`GET /gtk`, `GET /siswa`, `GET /siswa/detail/{id}` di `routes/public.php` L21–23) — pengunjung publik terpental ke `/signin`.
  3. `EnforceArchiveYearLock` (`app/Http/Middleware/EnforceArchiveYearLock.php`): Mengunci mutasi (`POST/PUT/PATCH/DELETE`) data akademik pada tahun ajaran arsip (HTTP `423` untuk JSON/AJAX). Sudah mengecualikan `gtk/wajah-mandiri*`, `switch-role/*`, dan `profile*`.
  4. `MinifyPublicHtml` (`app/Http/Middleware/MinifyPublicHtml.php`): Diterapkan pada grup route publik (`routes/public.php` L13), mengecualikan `/api/mobile/version`, `/api/mobile/notifications/poll`, dan `/download-apk/file`.

### 2.2 Inventaris Route (`routes/`)

| File Route | Cakupan Utama | Catatan Audit Mobile |
|---|---|---|
| `routes/web.php` | Auth (`/signin`, `/signin/captcha`, `/login`, `/logout`, `/auth/logout`), Profile (`/profile*`), Notifikasi (`/notifications`), Role Switcher (`/switch-role/{role}`, `/auth/switch-role/{slug}`), **Mobile Portal (`/app`, `/app/menu`, `/app/informasi`, `/app/pesan`, `/app/profil`)**, serta include `admin.php`, `gtk.php`, `siswa.php`, `public.php` | `/signin` (L137–138) mendeteksi User-Agent `SMANBenlutuApp` / `SMANBenlutuIOS` dan langsung mengarahkan user login ke `route('mobile.home')`. `/switch-role/{role}` mendukung `GET` & `POST` (risiko CSRF pada `GET`). |
| `routes/public.php` | Website publik + 3 endpoint mobile JSON/binary: `GET /api/mobile/version`, `GET /api/mobile/notifications/poll`, `GET /download-apk/file`, plus halaman `/download-apk` | Route publik `/gtk`, `/siswa`, `/siswa/detail/{id}` terblokir oleh `EnforcePortalAccess`. Route `POST /polling/submit` berada di dalam middleware `MinifyPublicHtml`. |
| `routes/admin.php` | Seluruh modul Panel Admin (Dashboard, Master Data, Akademik, LMS, Kurikulum, Kelulusan, Monitoring 8 Standar, Absensi + Face Enrollment, Publikasi, Media, PPDB, User/Role, Activity, Dapodik Sync, Utility & Mobile APK Manager, Backup) | Lengkap; diakses oleh `admin`/`superadmin`/`operator`, serta beberapa route lintas-peran (mis. `admin/monitoring` oleh Kepala Sekolah/Kurikulum, `admin/absensi/*` oleh Tata Usaha). |
| `routes/gtk.php` | Portal Guru/GTK (`/gtk/dashboard`, `/gtk/absensi`, `/gtk/wajah-mandiri`, `/gtk/jurnal`, `/gtk/asesmen`, `/gtk/perangkat`, `/gtk/jadwal`, `/gtk/materi`, `/gtk/remedial`, `/gtk/guru-wali`, `/gtk/blog`) + 10 prefix Tugas Tambahan (`kepala-sekolah`, `wali-kelas`, `kurikulum`, `perpustakaan`, `tata-usaha`, `sarpras`, `bk`, `humas`, `kesiswaan`, `bendahara-bos`) | Semua URL `MobileMenuRegistry` untuk 10 peran tugas tambahan sudah cocok dengan route di `routes/gtk.php`, namun beberapa halaman web masih memiliki layout desktop-first saat dibuka dari mobile. |
| `routes/siswa.php` | Portal Siswa (`/siswa/dashboard`, `/siswa/absensi`, `/siswa/jadwal`, `/siswa/mata_pelajaran`, `/siswa/materi`, `/siswa/wali_kelas`, `/siswa/profil`, `/siswa/blog`, `/siswa/agenda`, `/siswa/kategori`, `/siswa/tag`, `/siswa/komentar`, `/siswa/kelulusan`, `/siswa/skl`, `/siswa/e_ijazah`) | Menu `kelulusan`, `skl`, `e_ijazah` bersifat kondisional (hanya kelas XII + setting aktif) di sidebar web, tetapi di `MobileMenuRegistry` ditampilkan untuk semua siswa tanpa cek kondisi. |
| `routes/console.php` | Scheduler Laravel (termasuk `SendAttendanceReminders` via Fonnte WA tiap menit di VPS) | Aktif di VPS via Cron. |

### 2.3 Inventaris Controller (`app/Http/Controllers/` — 60 File)

- **Mobile & Auth Core (7 file):** `MobilePortalController`, `MobileAppController`, `Auth\LoginController`, `AuthController`, `NotificationController`, `ProfileController`, `PublicController` (+ trait `Concerns\ResolvesPortalContext`).
- **Admin Controllers (28 controller + 4 concern traits):** `DashboardController`, `AbsensiAdminController`, `FaceEnrollmentController`, `ActivityController`, `AgamaController`, `AkademikController`, `AlumniController`, `BackupController`, `GtkController`, `GuruWaliController`, `JadwalController`, `JurusanController`, `KelasController`, `KelulusanController`, `KurikulumController`, `LmsController`, `MataPelajaranController`, `MediaController`, `MonitoringController`, `PpdbAdminController`, `PublikasiController` (+ 4 `HandlesPublikasi*` traits), `ReferenceController`, `SchoolInfoController`, `SiswaController`, `SyncDataController`, `TahunAjaranController`, `UserController`, `UtilityController`.
- **GTK & Tugas Tambahan Controllers (10 controller + 10 concern traits):** `GtkCoreController` (+ 6 `HandlesGtk*` traits), `WaliKelasController` (+ 3 `HandlesWaliKelas*` traits), `KepalaSekolahController`, `PerpustakaanController`, `TataUsahaController`, `SarprasController`, `BkController`, `HumasKesiswaanController`, `BosController`.
- **Siswa Controller (1 file):** `Siswa\SiswaPortalController`.

### 2.4 Audit `MobilePortalController`, `MobileMenuRegistry` & `MobileAppController`

1. **`app/Http/Controllers/MobilePortalController.php` (316 baris)**:
   - Melayani 5 halaman Blade: `home()`, `menu()`, `informasi()`, `pesan()`, `profil()`.
   - **Pembatasan Admin (L20–22, 39–41, 57–59, 108–110, 123–125):** Jika `auth()->user()->isAdmin()`, langsung `redirect('/admin/dashboard')`. Artinya Admin/Super Admin **belum memiliki pengalaman portal mobile `/app`** meski masuk daftar target pengguna Master Task.
   - `baseContext()` membaca `school_identity`, `active_school_year()`, `session('current_role')`, dan `collectLiveNotifications($user)`.
   - `collectLiveNotifications()` mengambil: jadwal mengajar GTK hari ini (maks 5), pengingat belum absen masuk (GTK/Siswa, Senin–Sabtu), dan 4 pengumuman terbaru. **Celah:** belum ada notifikasi khusus untuk peran pimpinan/admin (mis. pengajuan izin menunggu, pengajuan perubahan data siswa, perangkat ajar menunggu verifikasi kurikulum).
   - `getTodayAttendanceSummary()` hanya mengecek absen masuk (record pertama hari ini); belum menampilkan status **absen pulang / jam pulang**.
   - `profil()` sudah sinkron foto GTK/Siswa melalui `$user->avatar_url` dan sudah memperbaiki kolom `jabatan` → fallback ke `jenis_ptk` (L145).

2. **`app/Services/MobileMenuRegistry.php` (251 baris)**:
   - Menyediakan `homeGrid($user, $activeRole)` (9 item: 8 shortcut + 1 "Semua Menu") dan `fullMenuSections($user, $activeRole)`.
   - Mendukung `siswa`, `gtk`, serta 10 peran tugas tambahan (`wali-kelas`, `perpustakaan`, `tata-usaha`, `kepala-sekolah`, `kurikulum`, `sarpras`, `bk`, `humas`, `kesiswaan`, `bendahara-bos`).
   - **Celah:** Tidak memiliki definisi menu untuk `admin`/`superadmin`/`operator`; menu `siswa` menampilkan `Kelulusan`, `SKL`, `e-Ijazah` secara permanen tanpa memeriksa `is_siswa_kelas_xii()` dan feature flag di tabel `settings`; serta beberapa submenu penting web (seperti `8 Standar Pendidikan` untuk Kepsek, `Perubahan Data Siswa`/`Data GTK`/`Data Siswa` untuk TU, `Kategori`/`Serial Control`/`Pengaturan` untuk Perpus, `Tanah & Bangunan`/`Angkutan`/`Inventaris Buku` untuk Sarpras, `Publikasi` untuk Siswa) belum dipetakan di `/app/menu`.

3. **`app/Http/Controllers/MobileAppController.php` (208 baris) & `MobileAppService.php`**:
   - `GET /api/mobile/version`: Mengembalikan metadata rilis APK (`version_code`, `version_name`, `has_apk`, `apk_url`, `file_size_bytes`, `sha256`, `force_update`, `changelog`, `updated_at`) dengan header `Cache-Control: no-store`.
   - `GET /api/mobile/notifications/poll`: Mengembalikan JSON notifikasi real-time berdasarkan cookie sesi Laravel (`authenticated: true/false`, `notifications: [...]`). Mendukung 4 jenis notifikasi: jadwal mengajar GTK (H-15 menit), belum absen masuk GTK/Siswa (`jam_masuk_mulai` s.d. `11:30`), pengumuman 24 jam terakhir, dan izin/sakit pending untuk Admin.
   - `GET /download-apk` & `GET /download-apk/file`: Halaman unduhan publik dan streaming file `.apk` dengan MIME `application/vnd.android.package-archive`.

### 2.5 Audit Model `User`, Autentikasi, dan Relasi Database

- **Model (`app/Models/` — 10 file):** `User`, `Gtk`, `Siswa`, `Alumni`, `Kelas`, `Jurusan`, `MataPelajaran`, `GuruMapel`, `JadwalPelajaran`, `TahunAjaran`.
- **Role & Otorisasi di `app/Models/User.php`**:
  - `normalizeRoleSlug()` menormalisasi variasi penulisan role menjadi 13 slug kanonis (`admin`, `gtk`, `kepala-sekolah`, `wali-kelas`, `kurikulum`, `perpustakaan`, `tata-usaha`, `kesiswaan`, `humas`, `sarpras`, `bk`, `bendahara-bos`, `siswa`).
  - `isAdmin()` mencakup `admin`, `superadmin`, `operator` (dengan sub-helper `isSuperAdmin()` dan `isOperator()`).
  - `getAvailableRoles()` mendeteksi multi-role GTK secara dinamis dari `kelas.wali_kelas_id` dan tabel pivot `gtk_tugas` + `tugas_tambahan`.
  - **Bug Potensial di `User.php` L361:** `getAvailableRoles()` mengecek `Schema::hasTable('school_years')` dengan `status = 'Active'`, padahal tabel tahun ajaran utama di schema ini adalah `tahun_ajaran` (`is_active = 1`). Jika tabel `school_years` tidak ada atau kosong, filter tahun ajaran aktif pada `gtk_tugas` bisa terlewati.
  - `getAvatarUrlAttribute()` sudah menyinkronkan foto profil dari `users.avatar` → `gtk.foto` → `siswa.foto` (fallback ke avatar default).
- **Autentikasi (`app/Http/Controllers/Auth/LoginController.php`)**:
  - Login permanen sudah aktif menggunakan Laravel Remember-Me cookie (`remember` default `true`, disinkronkan dengan `CookieManager.flush()` di Android dan `WKWebsiteDataStore.default()` di iOS).
  - Login mendukung `username` / `email` / `NIP` / `NISN`, verifikasi CAPTCHA (`/signin/captcha`), dan pengecekan `Hash::check()` + fallback `password_plain` (dicatat di `SECURITY_REVIEW.md`).
- **Migrations (`database/migrations/` — 6 file)**:
  1. `0001_01_01_000000_create_users_table.php`
  2. `0001_01_01_000001_create_cache_table.php`
  3. `0001_01_01_000002_create_jobs_table.php`
  4. `2026_11_21_000001_add_profile_fields_to_users_table.php`
  5. `2026_12_02_000001_create_kelulusan_siswa_table.php`
  6. `2026_12_02_000002_add_face_recognition_columns.php` — menambahkan kolom `face_descriptor`, `face_enrolled_at`, `face_enrolled_by` pada `gtk` & `siswa`, konfigurasi face recognition pada `absensi_settings`, dan kolom verifikasi pada `absensi`.
  - **Temuan Kritis Database Produksi:** Database produksi VPS (`utama`) merupakan database legacy CI4 existing (~70+ tabel sekolah) sehingga migrasi `2026_12_02_000002_add_face_recognition_columns` **belum dijalankan di VPS**, menyebabkan fitur Rekam Wajah gagal menyimpan descriptor di produksi.

---

## 3. Audit Android Native Kotlin (`mobile-android/`)

### 3.1 Konfigurasi Gradle (`mobile-android/app/build.gradle.kts`)
- `namespace` & `applicationId`: `com.smanbenlutu.portal`
- `compileSdk = 34`, `targetSdk = 34`, `minSdk = 24` (Android 7.0+)
- `versionCode = 3`, `versionName = "1.1.0"` (dapat di-override via `-PBASE_URL`, `-PVERSION_CODE`, `-PVERSION_NAME`)
- `BuildConfig.BASE_URL = "https://smanben.sch.id"`, `BuildConfig.START_PATH = "/app"`
- `isMinifyEnabled = false` pada `release` (belum ada R8 shrinking/obfuscation)
- **Signing fallback (L64–68):** Jika env var `KEYSTORE_PATH` / `KEYSTORE_PASSWORD` / `KEY_ALIAS` / `KEY_PASSWORD` kosong, `release` otomatis memakai `signingConfigs.getByName("debug")`.
- **Dependencies:** `core-ktx:1.13.1`, `appcompat:1.7.0`, `material:1.12.0`, `swiperefreshlayout:1.1.0`, `webkit:1.11.0`, `work-runtime-ktx:2.9.1`. Belum menggunakan `core-splashscreen`, `security-crypto`, maupun `browser` (Custom Tabs).

### 3.2 `AndroidManifest.xml`
- **Permissions:** `INTERNET`, `ACCESS_NETWORK_STATE`, `CAMERA` (`required=false`), `ACCESS_FINE_LOCATION`, `ACCESS_COARSE_LOCATION`, `POST_NOTIFICATIONS`, `VIBRATE`, `REQUEST_INSTALL_PACKAGES`.
- **HTTPS Enforced:** `android:usesCleartextTraffic="false"` (bagus).
- **Backup Risk:** `android:allowBackup="true"` (L25) — berpotensi membocorkan `SharedPreferences` ke cloud backup.
- **Deep Link:** Hanya memiliki `MAIN/LAUNCHER` intent-filter; **belum ada Android App Links (`https://smanben.sch.id/app*`) atau custom URI scheme (`smanben://`)**.
- **FileProvider:** Sudah terkonfigurasi (`${applicationId}.fileprovider`, `@xml/file_paths`) untuk instalasi APK auto-update.
- **Icon:** Menggunakan raw PNG `@mipmap/ic_launcher` & `@mipmap/ic_launcher_round` — **belum memiliki Adaptive Icon (`mipmap-anydpi-v26/ic_launcher.xml`)** sehingga ikon sering terpotong/tidak proporsional pada launcher Android modern.

### 3.3 Komponen Kotlin Utama
| File | Baris | Fungsi Existing | Temuan Audit |
|---|---|---|---|
| `MainActivity.kt` | 422 | WebView container, `SwipeRefreshLayout`, custom splash overlay, offline overlay, runtime permission (Kamera, GPS, Notifikasi), file upload (`onShowFileChooser`), download (`DownloadManager`), JS bridge `SMANBenApp.notify()`, foreground polling 30 detik, cookie flush & `last_portal_url` | 1. Tampilan terasa seperti pembungkus web karena tidak ada chrome/toolbar/bottom-nav native atau transisi native.<br>2. `onShowFileChooser` (L355–369) tidak menyertakan opsi capture kamera langsung (`ACTION_IMAGE_CAPTURE`) untuk `<input type="file" accept="image/*">`.<br>3. `NativeAppBridge.notify()` (L172–180) tidak memvalidasi origin URL WebView.<br>4. `auth_cookie_cache` disimpan plaintext di `SharedPreferences` (L281).<br>5. `onReceivedError` (L300–307) menyembunyikan WebView dengan `offlineOverlay`, tetapi tidak mengecek konektivitas saat tombol Retry diklik atau membedakan error SSL/timeout/offline. |
| `AppUpdateManager.kt` | 211 | Poll `/api/mobile/version`, tampilkan `AlertDialog` (mendukung `force_update`), unduh via `DownloadManager`, pasang via `FileProvider` | 1. **Tidak memverifikasi checksum `sha256`** dari JSON `/api/mobile/version` sebelum memasang APK.<br>2. `registerReceiver(..., Context.RECEIVER_EXPORTED)` pada Android 13+ (L190) — `DownloadManager.ACTION_DOWNLOAD_COMPLETE` memang broadcast sistem, tetapi file tetap wajib diverifikasi integritasnya.<br>3. Tidak ada progress bar persentase unduhan di dalam aplikasi (hanya Toast + status bar). |
| `NotificationHelper.kt` | 206 | Channel high-priority (`smanben_alerts_high_v1`) dengan suara + getar + heads-up, polling `/api/mobile/notifications/poll`, deduplikasi 200 ID terakhir di `SharedPreferences` | 1. `.setSmallIcon(R.mipmap.ic_launcher)` (L97) — pada Android 8+, `smallIcon` harus drawable monokrom transparan (alpha-only); memakai PNG berwarna membuat ikon notifikasi di status bar tampil sebagai kotak putih polos.<br>2. Menggunakan `auth_cookie_cache` plaintext dari `SharedPreferences`. |
| `NotificationWorker.kt` | 46 | `PeriodicWorkRequest` setiap 15 menit (batas minimum Android `WorkManager`) dengan constraint `NetworkType.CONNECTED` | Sudah sesuai best practice Android WorkManager; tidak mengklaim eksekusi real-time di bawah 15 menit saat app tertutup. |

---

## 4. Audit iOS Native SwiftUI (`mobile-ios/`)

| File | Baris | Fungsi Existing | Temuan Audit & Batasan OS iOS |
|---|---|---|---|
| `SMANBenlutuApp.swift` | 69 | Entry point `@main`, `AppDelegate` (`UNUserNotificationCenterDelegate` foreground banner + tap deep-open URL via `NotificationCenter`), `ContentView` (`ZStack` Navy top safe-area + `WebViewContainer`) | Belum ada splash screen SwiftUI yang halus, belum ada loading indicator/skeleton, belum ada layar offline/error state dengan tombol Coba Lagi, belum ada tombol navigasi back/home native untuk halaman non-`/app`. |
| `WebViewContainer.swift` | 95 | `UIViewRepresentable` membungkus `WKWebView`, `UIRefreshControl`, cookie persistence (`WKWebsiteDataStore.default()` + sync ke `HTTPCookieStorage.shared`), `allowsBackForwardNavigationGestures = true`, `requestMediaCapturePermissionFor` iOS 15+ (origin check `smanben.sch.id`) | 1. `WKDownloadDelegate` / download dokumen PDF/Excel belum diimplementasikan (link download hanya membuka di WebView atau gagal simpan ke Files).<br>2. `webView(_:didFail:withError:)` dan `didFailProvisionalNavigation` belum di-handle → tidak ada UI error/offline state.<br>3. `updateUIView` (L34) membandingkan `uiView.url?.absoluteString != url.absoluteString` yang bisa memicu reload tak diinginkan saat redirect login.<br>4. Belum menangani `window.open` / `target="_blank"` (`createWebViewWith`).<br>5. Izin lokasi GPS di `WKWebView` belum diiringi `CLLocationManager` pre-prompt / penanganan status ditolak. |
| `NotificationPoller.swift` | 75 | `Timer.scheduledTimer` setiap 30 detik ke `/api/mobile/notifications/poll` menggunakan `URLSession.shared` (cookie dari `HTTPCookieStorage.shared`), deduplikasi 200 ID di `UserDefaults` | **Batasan iOS (Wajib Jujur):** `Timer` hanya berjalan saat aplikasi berada di **foreground**. Saat aplikasi di-background atau ditutup paksa (suspended/terminated), iOS menghentikan timer. Untuk notifikasi saat aplikasi tertutup di iOS, jalur resmi hanyalah **APNs (Apple Push Notification service)** dan/atau **BGAppRefreshTask** (best-effort terjadwal oleh OS, bukan polling tanpa batas). |
| `Info.plist` | 25 | Bundle ID `com.smanbenlutu.portal`, v`1.1.0` (build `3`), `NSCameraUsageDescription`, `NSLocationWhenInUseUsageDescription`, `NSPhotoLibraryUsageDescription`, `UILaunchScreen` | Tidak ada `Xcode project` (`.xcodeproj`) ter-commit di repo (hanya source Swift + `README.md`), belum ada `NSAppTransportSecurity` eksplisit (default ATS HTTPS-only sudah aman), dan belum ada `NSPhotoLibraryAddUsageDescription` jika nanti menyimpan file/gambar. |

---

## 5. Audit GitHub Actions Workflow Build APK (`.github/workflows/build-apk.yml`)

- **Trigger:** `workflow_dispatch` (manual dengan input `base_url`, `version_code`, `version_name`) dan `push` ke path `mobile-android/**` atau `.github/workflows/build-apk.yml`.
- **Pipeline:** `checkout@v4` → `setup-java@v4` (Temurin JDK 17) → `setup-android@v3` → `setup-gradle@v4` (Gradle 8.7) → decode `ANDROID_KEYSTORE_BASE64` (jika secret tersedia) → `gradle assembleRelease` → rename ke `dist/SMAN-Benlutu-v{VER}-b{CODE}.apk` → `upload-artifact@v4` (retensi 90 hari).
- **Temuan Penting:**
  1. **Version Downgrade Bug pada Trigger `push` (L13, L17, L60–61):** Saat workflow dipicu oleh `git push` (bukan `workflow_dispatch`), `inputs.version_code` kosong sehingga fallback ke `'1'` dan `'1.0.0'`, menimpa `versionCode = 3` / `versionName = "1.1.0"` di `build.gradle.kts`!
  2. **Tidak menghasilkan SHA-256 checksum artifact** di output workflow (padahal Panel Admin membutuhkan informasi versi & integritas untuk auto-update).
  3. **Belum ada verifikasi signing** (workflow tetap sukses hijau walau `ANDROID_KEYSTORE_BASE64` kosong dan APK ditandatangani dengan debug key).

---

## 6. Kesimpulan Status Audit

Pondasi **SMAN BENLUTU MOBILE** sudah solid dan tidak perlu ditulis ulang dengan Flutter. Fokus utama Fase 2–7 adalah:
1. Memperbaiki 5 temuan produksi yang dilaporkan pengguna (Rekam Wajah, `og:image` Share Post, bentrok middleware `/gtk` & `/siswa`, Polling di `/berita/`, dan tampilan/ikon APK).
2. Memperbaiki celah keamanan & integritas (APK SHA-256, `allowBackup`, cookie cache terenkripsi, `GET /switch-role`, rate-limiting login, dan `password_plain`).
3. Melakukan redesign menyeluruh tampilan mobile (Navy Blue, White, Gold, Outfit, dashboard terpisah per role, skeleton/empty/error states, serta peningkatan native Android Kotlin & iOS SwiftUI).
