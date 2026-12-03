# SECURITY REVIEW — SMAN BENLUTU MOBILE & BACKEND LARAVEL

> **Tanggal Review:** 3 Desember 2026  
> **Lingkup:** Laravel 12 Backend (`app/`, `routes/`, `bootstrap/`), Android Kotlin (`mobile-android/`), iOS SwiftUI (`mobile-ios/`), dan CI/CD (`.github/workflows/build-apk.yml`).  
> **Status:** *Read-only audit* — seluruh temuan didokumentasikan untuk dimitigasi pada Fase 3–7.

---

## 1. Ringkasan Temuan Berdasarkan Tingkat Risiko

| ID | Risiko | Komponen | Judul Temuan | Lokasi Kode |
|---|---|---|---|---|
| **SEC-01** | **HIGH** | Android (`AppUpdateManager.kt`) | Unduhan APK Auto-Update tidak memverifikasi checksum `sha256` sebelum instalasi | `AppUpdateManager.kt` L40–42, L73–87, L164–184 |
| **SEC-02** | **HIGH** | Android (`AndroidManifest.xml`, `MainActivity.kt`) | `android:allowBackup="true"` + cookie sesi (`auth_cookie_cache`) disimpan plaintext di `SharedPreferences` | `AndroidManifest.xml` L25; `MainActivity.kt` L278–289; `NotificationHelper.kt` L177–187 |
| **SEC-03** | **HIGH** | Android (`build.gradle.kts`, `build-apk.yml`) | Build `release` otomatis fallback ke `debug` keystore bila secret signing kosong | `build.gradle.kts` L64–68; `.github/workflows/build-apk.yml` L45–66 |
| **SEC-04** | **HIGH** | Laravel (`LoginController.php`) | Fallback perbandingan password plaintext (`password_plain`) dan belum ada rate-limiting brute-force pada `POST /signin` | `app/Http/Controllers/Auth/LoginController.php` L69 |
| **SEC-05** | **MEDIUM** | Android (`MainActivity.kt`) | `@JavascriptInterface NativeAppBridge.notify()` tidak memvalidasi host/origin WebView sebelum menampilkan notifikasi | `MainActivity.kt` L172–180, L188 |
| **SEC-06** | **MEDIUM** | Laravel (`routes/web.php`) | Endpoint ganti peran `/switch-role/{role}` mengizinkan method `GET` (rentan CSRF state-change) | `routes/web.php` L258, L297 |
| **SEC-07** | **MEDIUM** | Laravel (`EnforcePortalAccess.php`) | Salah konfigurasi pattern proteksi (`gtk`, `siswa`) memblokir halaman direktori publik; perlu pemisahan tegas antara rute publik vs portal terautentikasi | `app/Http/Middleware/EnforcePortalAccess.php` L95–109 |
| **SEC-08** | **MEDIUM** | Laravel (`MobileMenuRegistry.php`) | Otorisasi UI Siswa Kelas XII (`kelulusan`, `skl`, `e_ijazah`) tidak dicek di mobile menu (walaupun controller/middleware harus tetap menjadi benteng akhir) | `app/Services/MobileMenuRegistry.php` L21–22, L63–65 |
| **SEC-09** | **MEDIUM** | Android (`MainActivity.kt`) | `webView.settings.allowFileAccess = true` dan `setAcceptThirdPartyCookies(webView, true)` lebih permisif dari kebutuhan | `MainActivity.kt` L186, L194 |
| **SEC-10** | **LOW** | iOS (`WebViewContainer.swift`, `NotificationPoller.swift`) | `HTTPCookieStorage.shared` digunakan lintas `WKWebView` & `URLSession`; belum ada pembersihan cookie eksplisit saat logout terdeteksi | `WebViewContainer.swift` L75–82; `NotificationPoller.swift` L27–42 |
| **SEC-11** | **LOW** | Laravel (`CheckMaintenanceMode.php`) | Endpoint `/api/mobile/version` tidak dikecualikan dari mode maintenance, sehingga auto-update tidak dapat mengecek rilis darurat saat maintenance aktif | `app/Http/Middleware/CheckMaintenanceMode.php` L17 |
| **SEC-12** | **LOW** | Laravel (`face_enrollment.blade.php`) | Token CSRF di-hardcode saat initial render (`@json(csrf_token())`) dan tidak membaca `<meta name="csrf-token">` | `resources/views/pages/admin/absensi/face_enrollment.blade.php` L439 |

---

## 2. Analisis Detail & Rekomendasi Mitigasi

### SEC-01 — Verifikasi Integritas APK (SHA-256) pada Auto-Update [HIGH]
- **Masalah:** Endpoint `/api/mobile/version` (`MobileAppController.php` L37) sudah mengirimkan hash `sha256` dari file APK resmi. Namun `AppUpdateManager.kt` mengabaikan field `sha256` tersebut dan langsung membuka `FileProvider` installer pada `ACTION_DOWNLOAD_COMPLETE`. Jika file di `ExternalFilesDir/Downloads` korup atau dimodifikasi sebelum instalasi, aplikasi tetap mencoba memasangnya.
- **Mitigasi (Fase 3):**
  1. Baca field `sha256` dari respons `/api/mobile/version`.
  2. Validasi juga bahwa `apk_url` berawalan `https://` dan memiliki host yang sama dengan `BuildConfig.BASE_URL` (mencegah open-redirect/spoofed APK URL).
  3. Hitung SHA-256 `pendingApkFile` di background thread sebelum memanggil `launchApkInstaller()`. Jika tidak cocok, hapus file dan tampilkan pesan gagal verifikasi.

### SEC-02 — Kebocoran Sesi & Cookie via `allowBackup` dan `SharedPreferences` Plaintext [HIGH]
- **Masalah:** `AndroidManifest.xml` L25 menyetel `android:allowBackup="true"`, sementara `MainActivity.kt` L281 menyimpan seluruh header cookie (`laravel_session` + `remember_web_*`) sebagai string plaintext di `smanben_prefs.xml` (`auth_cookie_cache`). Pada perangkat yang terhubung Google Auto Backup atau akses ADB backup, cookie sesi permanen dapat ikut tersalin.
- **Mitigasi (Fase 3):**
  1. Set `android:allowBackup="false"` (atau sediakan `data_extraction_rules.xml` & `full_backup_content.xml` yang mengecualikan seluruh prefs & database WebView).
  2. Pindahkan penyimpanan `auth_cookie_cache` ke **Android Keystore / `EncryptedSharedPreferences`** (atau hanya simpan di memori/WebView `CookieManager` jika `WorkManager` dapat mengakses cookie aman) serta hapus seluruh cookie & cache pada saat URL `/logout` terdeteksi.

### SEC-03 — Fallback Debug Signing pada Build Release [HIGH]
- **Masalah:** Di `mobile-android/app/build.gradle.kts` L64–68, jika env var keystore tidak disetel, `assembleRelease` secara diam-diam menandatangani APK dengan `debug` key. Hal ini berbahaya untuk distribusi produksi karena:
  - Pengguna yang menginstal APK debug-signed tidak akan bisa auto-update ke APK release-signed di masa depan tanpa uninstall total (signature mismatch di Android PackageInstaller).
  - Debug key bersifat publik/tidak aman untuk distribusi sekolah.
- **Mitigasi (Fase 7):**
  1. Buat 1 Release Keystore resmi SMAN Benlutu yang disimpan aman oleh administrator sekolah (dan di GitHub Repository Secrets: `ANDROID_KEYSTORE_BASE64`, `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS`, `ANDROID_KEY_PASSWORD`).
  2. Pada CI/CD `.github/workflows/build-apk.yml`, beri peringatan tegas atau fail-fast untuk rilis produksi bila secret signing kosong.

### SEC-04 — Plaintext Password Fallback & Brute-Force Login [HIGH]
- **Masalah:** `app/Http/Controllers/Auth/LoginController.php` L69 masih menerima login dengan perbandingan langsung `$user->password_plain === $password` (kompatibilitas migrasi dari CI4). Selain itu, `POST /signin` hanya mengandalkan CAPTCHA sesi tanpa rate-limiting eksplisit (`RateLimiter` / `throttle:login`).
- **Mitigasi (Fase 5):**
  1. Tambahkan `RateLimiter` per kombinasi `username|IP` (mis. maks 10 percobaan / menit, lockout sementara) di `LoginController::store()`.
  2. Bila login berhasil lewat `password_plain`, secara otomatis re-hash ke `users.password` (`Hash::make($password)`) — **tanpa menghapus kolom DB** sesuai aturan menjaga skema existing — dan rencanakan penghapusan fallback `password_plain` setelah seluruh akun aktif bermigrasi hash.

### SEC-05 — Validasi Origin pada Android `@JavascriptInterface` [MEDIUM]
- **Masalah:** `MainActivity.kt` L188 mendaftarkan `SMANBenApp` pada WebView. Meskipun `shouldOverrideUrlLoading` mengarahkan domain eksternal ke browser luar, redirect iframe atau sub-resource tetap perlu dicegah agar tidak memanggil `SMANBenApp.notify()` untuk spoof notifikasi dengan URL target arbitrer.
- **Mitigasi (Fase 3):**
  1. Di `NativeAppBridge.notify()`, verifikasi `webView.url` (via main thread / atomic cached current host) benar-benar berasal dari `BuildConfig.BASE_URL` host.
  2. Validasi parameter `url` pada `NotificationHelper.showNotification()` agar hanya menerima path relatif atau URL dengan host yang sama dengan `BuildConfig.BASE_URL`.

### SEC-06 — `GET /switch-role/{role}` Rentan CSRF [MEDIUM]
- **Masalah:** `routes/web.php` L258 menerima `GET` untuk mengubah `session('current_role')` dan cookie `smanben_last_role`. Situs eksternal dapat memicu pergantian peran secara diam-diam.
- **Mitigasi (Fase 5):**
  - Konversi semua tombol switch-role di sidebar web dan mobile `/app/profil` & `/app/menu` menjadi form `POST` dengan `@csrf`, lalu nonaktifkan atau validasi ulang `GET` setelah seluruh link terkonversi.

### SEC-07 & SEC-08 — Pengerasan Otorisasi Rute & Menu [MEDIUM]
- **EnforcePortalAccess:** Pastikan pengecualian publik untuk `GET /gtk`, `GET /siswa`, `GET /siswa/detail/{id}`, `GET /alumni`, `GET /alumni/detail/{id}` menggunakan pencocokan path & HTTP method (`$request->isMethod('GET')`) yang ketat, sehingga seluruh rute portal internal (`/gtk/dashboard`, `/gtk/absensi`, `/siswa/dashboard`, `/siswa/absensi`, dsb.) tetap 100% terproteksi auth + cek role.
- **Siswa Kelas XII (`kelulusan`, `skl`, `e_ijazah`):** Pastikan validasi `is_siswa_kelas_xii($user)` + setting flag diterapkan baik di layer **UI (`MobileMenuRegistry`)** maupun di layer **Controller (`SiswaPortalController`)** agar siswa kelas X/XI tidak bisa mengakses lewat URL langsung.

### SEC-09 & SEC-10 — Hardening WebView Android & iOS [MEDIUM / LOW]
- **Android:** Set `allowFileAccess = false` (upload file tetap bekerja via `allowContentAccess = true` dan `onShowFileChooser`), dan pertimbangkan menonaktifkan `setAcceptThirdPartyCookies` bila tidak ada widget pihak ketiga yang memerlukan cookie lintas domain.
- **Android (`onPermissionRequest`):** Di `MainActivity.kt` L320, validasi `request.origin?.host` sama dengan `BuildConfig.BASE_URL` host sebelum memanggil `request.grant(request.resources)`! Saat ini L322–328 langsung men-grant tanpa mengecek `request.origin` (berbeda dari iOS `WebViewContainer.swift` L92 yang sudah memeriksa `origin.host == parent.baseHost`).
- **iOS:** Saat `WKWebView` berpindah ke `/logout` atau `/signin`, bersihkan `HTTPCookieStorage.shared` untuk domain `smanben.sch.id` agar `NotificationPoller` segera berhenti mengirim cookie sesi lama.

---

## 3. Aspek Keamanan yang Sudah Baik (Wajib Dipertahankan)

1. **HTTPS Wajib:** `android:usesCleartextTraffic="false"` di Android dan App Transport Security (ATS) default HTTPS-only di iOS.
2. **External Host Isolation:** Baik Android (`shouldOverrideUrlLoading`) maupun iOS (`decidePolicyFor`) memaksa domain di luar `smanben.sch.id` terbuka di browser eksternal.
3. **CSRF Protection Laravel:** Seluruh form `POST` portal menggunakan `@csrf` dan cookie terenkripsi Laravel (`EncryptCookies`) dengan Redis session driver di VPS.
4. **Archive Year Lock:** `EnforceArchiveYearLock` mencegah mutasi tidak sengaja pada data tahun ajaran arsip.
5. **Upload Validation:** `MobileAppService` hanya menerima ekstensi `.apk` dengan sanitasi nama file dan menghitung hash SHA-256 otomatis.
6. **iOS Media Capture Origin Check:** `WebViewContainer.swift` L92 memvalidasi `origin.host.lowercased() == parent.baseHost` sebelum memberi izin kamera/mikrofon.
