# DAFTAR PERMISSION ANDROID — APK LAMA (v1.4.2-b8) vs REKOMENDASI v2.0

Sumber Audit: `mobile-android/app/src/main/AndroidManifest.xml` (Compile/Target SDK 34, Min SDK 24).

---

## 1. Inventaris Permission di `AndroidManifest.xml` (v1.4.2-b8)

| No | Permission / Feature | Kategori Android | Tujuan Aktual di v1.4.2-b8 | Rekomendasi untuk v2.0 |
|---|---|---|---|---|
| 1 | `android.permission.INTERNET` | Normal | Akses API, polling notifikasi, & memuat web portal `smanben.sch.id` | **Pertahankan** (wajib untuk REST API & FCM) |
| 2 | `android.permission.ACCESS_NETWORK_STATE` | Normal | Deteksi status koneksi Wi-Fi / Seluler sebelum polling & tampilkan layar offline | **Pertahankan** (via `ConnectivityManager` NetworkCallback) |
| 3 | `android.permission.CAMERA` (+ `<uses-feature android:name="android.hardware.camera" android:required="false" />`) | Dangerous (Runtime) | Selfie WebRTC (`getUserMedia`) presensi wajah, scan barcode perpustakaan, foto via picker | **Pertahankan + Scope Native**: dipakai langsung oleh CameraX + ML Kit Face & Barcode |
| 4 | `android.permission.ACCESS_FINE_LOCATION` | Dangerous (Runtime) | Validasi jarak GPS presensi GTK & Siswa dalam radius sekolah (default 50–100 m) | **Pertahankan**: gunakan `FusedLocationProviderClient` + deteksi Mock Location |
| 5 | `android.permission.ACCESS_COARSE_LOCATION` | Dangerous (Runtime) | Fallback lokasi GPS di dalam ruangan | **Pertahankan** (wajib diminta berpasangan dengan `ACCESS_FINE_LOCATION` pada Android 12+) |
| 6 | `android.permission.READ_EXTERNAL_STORAGE` (`maxSdkVersion="32"`) | Dangerous (Runtime) | Akses lampiran dokumen/foto pada Android 12 ke bawah | **Pertahankan** untuk kompatibilitas API 24–32 |
| 7 | `android.permission.WRITE_EXTERNAL_STORAGE` (`maxSdkVersion="28"`) | Dangerous (Runtime) | Simpan unduhan PDF/Excel lama pada Android 9 ke bawah | **Pertahankan** (`maxSdkVersion="28"`) |
| 8 | `android.permission.READ_MEDIA_IMAGES` | Dangerous (Runtime, Android 13+) | Mengganti `READ_EXTERNAL_STORAGE` untuk upload gambar/dokumen di Android 13–14 | **Evaluasi**: gunakan Android Photo Picker (`PickVisualMedia`) agar tidak perlu permission penuh jika hanya pilih 1–5 foto |
| 9 | `android.permission.POST_NOTIFICATIONS` | Dangerous (Runtime, Android 13+) | Menampilkan push/polling alert jadwal, presensi, pengumuman, chat, dan catatan bimbingan | **Pertahankan** (minta izin dengan dialog penjelasan kontekstual setelah login) |
| 10 | `android.permission.REQUEST_INSTALL_PACKAGES` | Special App Access | Memungkinkan OTA in-app updater menginstal file `.apk` dari `/download-apk/file` | **Pertahankan** (wajib untuk distribusi APK mandiri sekolah di luar Play Store) |
| 11 | `android.permission.RECEIVE_BOOT_COMPLETED` | Normal | Mengaktifkan ulang jadwal notifikasi setelah HP restart via `BootReceiver` | **Pertahankan** jika `WorkManager` / alarm pengingat jadwal lokal tetap dipakai |
| 12 | `android.permission.VIBRATE` | Normal | Umpan balik haptik (`vibrateShort`) saat scan/login/absensi | **Pertahankan** |
| 13 | `android.permission.FOREGROUND_SERVICE` & `android.permission.FOREGROUND_SERVICE_DATA_SYNC` | Normal / FGS (Android 14) | Menjaga `ChatSyncService` berjalan di latar belakang tiap 20 detik | **HAPUS di v2.0** bila bermigrasi penuh ke **Firebase Cloud Messaging (FCM)** — menghemat baterai & bebas notifikasi "sedang berjalan" persisten |
| 14 | `android.permission.WAKE_LOCK` | Normal | Menahan CPU sebentar saat `NotificationAlarmReceiver` & `WorkManager` berjalan | **Kurangi / Kelola via WorkManager & FCM** |

---

## 2. FileProvider & Storage Paths (`res/xml/file_paths.xml`)

- Authority: `${applicationId}.fileprovider` (`com.smanbenlutu.portal.fileprovider`)
- Paths terdaftar:
  - `<external-files-path name="apk_downloads" path="Download/" />` — untuk file APK update yang diunduh.
  - `<cache-path name="camera_cache" path="." />` — untuk foto sementara kamera & ekspor dokumen cache.
- **Rekomendasi v2.0**: Tambahkan permission/konfigurasi scoped cache yang jelas serta bersihkan file cache kamera (`camera_cache`) secara periodik via `WorkManager` setelah upload berhasil agar storage perangkat tidak membengkak.

---

## 3. Kebijakan Permission v2.0 (Best Practice Android 14/15)

1. **Just-in-Time Permission Prompt**: Jangan meminta izin Kamera & Lokasi sekaligus saat pertama kali buka aplikasi; minta hanya saat pengguna menekan fitur **Presensi**, **Scan Barcode**, atau **Unggah Lampiran**, disertai *rationale screen* dalam Bahasa Indonesia yang jelas.
2. **Target SDK 35 (Android 15) Readiness**: Mulai Google Play / ekosistem Android modern, arsitektur Compose harus siap edge-to-edge (`enableEdgeToEdge()`) dan `WindowInsets` agar UI tidak tertutup status bar / navigation bar seperti pada beberapa perangkat Android 14+.
3. **Audio (`RECORD_AUDIO`)**: Saat ini **tidak diperlukan** dan tidak dideklarasikan di v1.4.2; jangan tambahkan kecuali ada fitur pesan suara di masa depan.
