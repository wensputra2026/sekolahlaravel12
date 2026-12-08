# AUDIT APK LAMA — SMAN BENLUTU MOBILE v1.4.2 (Build 8)

Tanggal Audit: 8 Desember 2026  
Sumber Audit: Source code Gradle/Kotlin di `mobile-android/`, biner release `public/uploads/apk/SMAN-Benlutu-v1.4.2-b8.apk`, dan endpoint backend Laravel di `app/Http/Controllers/MobileAppController.php` & `app/Services/MobileAppService.php`.

---

## 1. Identitas & Konfigurasi Build APK

| Atribut | Nilai Terverifikasi | Sumber |
|---|---|---|
| **Package ID (`applicationId` & `namespace`)** | `com.smanbenlutu.portal` | `mobile-android/app/build.gradle.kts` |
| **Version Name** | `1.4.2` | `mobile-android/app/build.gradle.kts` |
| **Version Code** | `8` | `mobile-android/app/build.gradle.kts` |
| **Min SDK** | `24` (Android 7.0 Nougat) | `mobile-android/app/build.gradle.kts` |
| **Target SDK & Compile SDK** | `34` (Android 14) | `mobile-android/app/build.gradle.kts` |
| **JVM Target & Bahasa** | Kotlin (`jvmTarget = "17"`), Java 17 compatibility | `mobile-android/app/build.gradle.kts` |
| **UI Toolkit** | XML Views (`activity_main.xml`), Material Components `1.12.0`, `SwipeRefreshLayout 1.1.0`, `WebView` | `mobile-android/app/build.gradle.kts`, `res/values/themes.xml` |
| **Arsitektur** | Single-Activity WebView Wrapper + Background Polling Services (bukan native screen per modul) | `MainActivity.kt` (841 baris) |
| **Ukuran APK Rilis** | `5.376.128` bytes (~5,13 MB) | `public/uploads/apk/SMAN-Benlutu-v1.4.2-b8.apk` |
| **Catatan Inkonsistensi DB Lokal** | Tabel `settings` lokal masih menyimpan metadata `v1.4.0` (`version_code=6`, `SMAN-Benlutu-v1.4.0-b6.apk`), sedangkan source `mobile-android/` & file `public/uploads/apk/` sudah pada `v1.4.2-b8`. | Tabel `settings`, `MobileAppService.php` |

---

## 2. Daftar Dependensi APK Lama (`build.gradle.kts`)

- `androidx.core:core-ktx:1.13.1`
- `androidx.appcompat:appcompat:1.7.0`
- `com.google.android.material:material:1.12.0`
- `androidx.swiperefreshlayout:swiperefreshlayout:1.1.0`
- `androidx.webkit:webkit:1.11.0`
- `androidx.work:work-runtime-ktx:2.9.1`

**Library yang BELUM ada pada APK v1.4.2**:
- Belum menggunakan Jetpack Compose / Material 3.
- Belum menggunakan Hilt / Koin (DI).
- Belum menggunakan Retrofit / OkHttp / Kotlin Serialization / Moshi (saat ini hanya `HttpURLConnection` manual).
- Belum menggunakan Room Database atau Preferences DataStore.
- Belum menggunakan Navigation Compose.
- Belum menggunakan CameraX, Google ML Kit Face Detection, Google ML Kit Barcode Scanning, atau Firebase Cloud Messaging (FCM).

---

## 3. Struktur Komponen Android (`AndroidManifest.xml` & Source Kotlin)

Total hanya terdapat **6 file Kotlin** di `mobile-android/app/src/main/java/com/smanbenlutu/portal/`:

1. **`MainActivity.kt`** (Single Activity, `launchMode="singleTop"`, `exported="true"`):
   - Menangani intent launcher (`MAIN`/`LAUNCHER`) dan deep link App Links/URI Scheme:
     - HTTPS (`autoVerify="true"`): `https://smanben.sch.id` dan `https://www.smanben.sch.id` untuk prefix `/app`, `/chat`, `/gtk`, `/siswa`, `/pengumuman`, `/berita`.
     - Custom scheme: `smanben://open`.
   - Memuat URL awal `https://smanben.sch.id/app` (atau `last_portal_url` / target deep link yang lolos validasi origin `smanben.sch.id`).
   - Memodifikasi `User-Agent` menjadi `<defaultUA> SMANBenlutuApp/1.4.2` agar middleware Laravel `EnforcePortalAccess` dan helper `is_strict_native_apk()` mengenali klien sebagai APK resmi (penting karena portal `/siswa/*` memblokir akses browser biasa).
   - Mendaftarkan JavaScript Bridge bernama `SMANBenApp` (`NativeAppBridge`).
   - Mengelola `SwipeRefreshLayout` (dinonaktifkan otomatis jika scroll Y > 0), offline overlay (`offlineOverlay`), progress bar atas (`progressBar`), serta persistent update banner (`updateBanner`).
2. **`SecurePrefs.kt`**:
   - Mengenkripsi cookie autentikasi (`auth_cookie_gcm_v1`) menggunakan **AndroidKeyStore** (`AES/GCM/NoPadding`, key alias `smanben_cookie_aes_v1`) sebelum disimpan ke `SharedPreferences` (`smanben_secure_prefs`).
   - Menyimpan URL terakhir (`last_portal_url`), histori ID notifikasi terbaca (maksimum 200 ID terakhir), serta timestamp terakhir pengingat update.
   - **Celah arsitektur auth**: Session tidak memakai Bearer token / OAuth2 / Sanctum; seluruh autentikasi bergantung pada Laravel session cookie (`laravel_session`, `XSRF-TOKEN`) di `android.webkit.CookieManager`.
3. **`NotificationHelper.kt`**:
   - Mengelola 3 kanal notifikasi Android 8+ (`Oreo`):
     - `smanben_alerts_high_v1` (Importance HIGH — jadwal, presensi, pengumuman, izin).
     - `smanben_chat_high_v1` (Importance HIGH — pesan chat internal; deteksi dari prefix `chat_msg_`).
     - `smanben_bg_sync_silent_v1` (Importance MIN — notifikasi foreground service sinkronisasi chat).
   - Mengambil notifikasi via `HttpURLConnection` `GET` ke `https://smanben.sch.id/api/mobile/notifications/poll?fg=1` (atau `fg=0` saat di latar belakang) dengan header `Cookie` gabungan dari `CookieManager` + `SecurePrefs` dan `User-Agent` `SMANBenlutuApp/1.4.2`.
4. **`ChatSyncService.kt`**:
   - `ForegroundService` bertipe `dataSync` (khusus Android 14 harus mendeklarasikan `foregroundServiceType="dataSync"` + permission `FOREGROUND_SERVICE_DATA_SYNC`).
   - Menjalankan `ScheduledExecutorService` setiap **20 detik** untuk memanggil `NotificationHelper.pollAndShow()`.
   - Mengkonsumsi baterai lebih besar dibanding FCM push notification dan dapat dihentikan oleh agresivitas Doze/OEM battery saver (Xiaomi, Oppo, Vivo, Samsung).
5. **`NotificationWorker.kt` & `NotificationAlarmReceiver.kt` & `BootReceiver.kt`**:
   - `NotificationWorker` (`WorkManager` periodic interval **15 menit** saat network `CONNECTED`).
   - `NotificationAlarmReceiver` (`AlarmManager.setAndAllowWhileIdle` berulang setiap **2 menit** untuk polling cepat ketika app ditutup; dibangkitkan ulang saat `BOOT_COMPLETED`, `QUICKBOOT_POWERON`, atau `MY_PACKAGE_REPLACED` oleh `BootReceiver`).
6. **`AppUpdateManager.kt`**:
   - Memanggil `GET https://smanben.sch.id/api/mobile/version`.
   - Membandingkan `versionCode` terpasang (saat ini `8`) dengan `remoteCode`.
   - Jika `forceUpdate == true` -> menampilkan `AlertDialog` non-cancelable (`setCancelable(false)`).
   - Mengunduh `.apk` lewat `android.app.DownloadManager` ke `Environment.DIRECTORY_DOWNLOADS` private app, memvalidasi checksum **SHA-256** (`verifySha256`), lalu memicu instalasi APK lewat `FileProvider` (`com.smanbenlutu.portal.fileprovider`).

---

## 4. Audit Keamanan Jaringan & Konfigurasi Manifest

- `android:usesCleartextTraffic="false"` (sudah memaksa HTTPS).
- `android:allowBackup="false"` (mencegah backup ADB atas data lokal/cookie).
- `network_security_config.xml` **tidak ada** di `res/xml/`, hanya mengandalkan default Android API 24+ (belum ada certificate pinning).
- `CookieManager`: menerima cookie + `setAcceptThirdPartyCookies(webView, true)` (aktif untuk pihak ketiga di WebView).
- **Filter domain WebView**: Hanya mengizinkan `smanben.sch.id`, `www.smanben.sch.id`, dan `accounts.google.com` tetap berada di dalam WebView (mendukung Google OAuth login); link eksternal dibuka dengan `Intent.ACTION_VIEW`.
- **Skema berbahaya**: `tel:`, `mailto:`, `whatsapp:`, `tg:`, `sms:` dialihkan ke aplikasi sistem terkait. `intent://` dibuka aman dan hanya menerima `fallbackUrl` dengan skema `http/https`.

---

## 5. Audit Cara Kerja Kamera, Pengenalan Wajah, GPS, & QR/Barcode pada APK Lama

1. **Kamera (`onShowFileChooser` & `onPermissionRequest`)**:
   - Seluruh akses kamera pada APK v1.4.2 berjalan di dalam browser WebView (`WebChromeClient`), **bukan CameraX native**.
   - Untuk `<input type="file">`: jika tipe adalah gambar (`image/*`), APK menawarkan opsi Kamera (`MediaStore.ACTION_IMAGE_CAPTURE` dengan URI sementara dari `FileProvider` `cache_path`) atau Galeri/File Picker. APK juga menormalkan ekstensi `.xlsx`, `.xls`, `.csv`, `.pdf`, `.doc`, `.docx` ke MIME type yang valid.
   - Untuk WebRTC `getUserMedia()` (presensi wajah & scan barcode): `WebChromeClient.onPermissionRequest()` memetakan `PermissionRequest.RESOURCE_VIDEO_CAPTURE` ke runtime permission `Manifest.permission.CAMERA`.
2. **Pengenalan Wajah**:
   - **Tidak ada ML Kit / TensorFlow Lite di sisi Kotlin.** Deteksi wajah, ekstraksi vektor 128-D (`face_descriptor`), dan liveness dilakukan di JavaScript WebView (halaman `/gtk/absensi`, `/siswa/absensi`, `/admin/absensi/wajah`, `/gtk/wali-kelas/wajah`), lalu dikirim ke server Laravel untuk dibandingkan memakai Euclidean Distance (`App\Services\FaceRecognitionService`).
   - Kelemahan WebView: waktu inisialisasi model JS di HP spek rendah lambat, penggunaan RAM WebView tinggi, serta bergantung pada stabilitas WebRTC `getUserMedia` di berbagai ROM Android.
3. **Presensi Berbasis Lokasi & Radius**:
   - Berjalan melalui HTML5 Geolocation API (`navigator.geolocation`) di dalam WebView yang dijembatani oleh `onGeolocationPermissionsShowPrompt()` ke runtime permission `ACCESS_FINE_LOCATION` / `ACCESS_COARSE_LOCATION`.
   - Validasi jarak Haversine + radius (default 100m di `AbsensiService`, atau batas `absensi_settings`) dilakukan server-side di `HandlesGtkAbsensi::submitAbsensi()` dan `SiswaPortalController::submitAbsensi()`.
   - Belum ada deteksi **Mock Location / Fake GPS** native (`Location.isFromMockProvider()` / `isMock()`) pada APK v1.4.2!
4. **QR / Barcode Scanner**:
   - Pada modul perpustakaan (`/gtk/perpustakaan/scan`) maupun presensi/verifikasi, scanning dilakukan via library JS di dalam WebView (`getUserMedia`), belum menggunakan **CameraX + ML Kit Barcode Scanning** native yang jauh lebih cepat dan responsif di kondisi minim cahaya.

---

## 6. Kesimpulan Teknis Audit APK Lama

APK v1.4.2 build 8 sangat baik sebagai fase transisi cepat karena langsung membungkus seluruh portal Laravel (`957` route web) dengan proteksi `SecurePrefs` (AES-256-GCM), self-updater SHA-256, dan polling notifikasi. Namun, untuk menjadi **SMAN BENLUTU MOBILE v2.0 (Full Native Kotlin + Jetpack Compose)**, pendekatan WebView dan 3 mekanisme polling agresif tidak dapat dipertahankan untuk modul inti. v2.0 harus memisahkan aplikasi menjadi arsitektur **Clean Architecture + MVVM** dengan REST API JSON stateless (Sanctum Bearer Token), CameraX + ML Kit (Wajah & Barcode), FusedLocationProvider + anti-mock GPS, Room offline cache, dan Firebase Cloud Messaging (FCM).
