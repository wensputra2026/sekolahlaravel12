# Portal SMA Negeri Benlutu — Aplikasi Android (APK)

Proyek Android Kotlin resmi untuk **GTK & Siswa SMA Negeri Benlutu** dengan fitur:
- **Auto-Update Fitur Real-Time (99% perubahan)**: langsung memuat tampilan & fitur terbaru dari server VPS Laravel tanpa install ulang APK.
- **In-App Auto-Update APK**: setiap kali aplikasi dibuka, `AppUpdateManager` mengecek `GET /api/mobile/version`. Jika Admin mengunggah APK dengan `version_code` lebih baru, pengguna otomatis mendapat dialog pembaruan dan unduh+pasang langsung.
- **Kamera (Face Recognition) & GPS (Radius Absensi)** siap jalan di HTTPS.
- **Upload File/Foto**, **Unduh PDF/Excel**, **Pull-to-Refresh**, **Layar Offline**, dan buka WhatsApp/Telepon/Email ke aplikasi native Android.

---

## 1. Mengganti Domain Produksi (VPS)

Domain default saat ini adalah `https://smanben.sch.id`. Anda bisa mengubahnya dengan salah satu cara:
- **Via GitHub Actions (paling mudah)**: saat klik **Run workflow**, isi kolom `base_url` dengan domain HTTPS VPS Anda.
- **Via kode lokal**: ubah baris `appBaseUrl` di `mobile-android/app/build.gradle.kts`.

> **Penting:** Wajib menggunakan **HTTPS (SSL aktif)** agar kamera pengenalan wajah dan GPS absensi diizinkan oleh Android.

---

## 2. Build File `.apk` Otomatis di Cloud (Tanpa Install Android Studio)

1. Push proyek ini ke repository GitHub Anda.
2. Buka tab **Actions** → pilih **Build Android APK** → klik **Run workflow**.
3. Isi parameter:
   - `base_url`: contoh `https://smanben.sch.id`
   - `version_code`: contoh `1` (naikkan menjadi `2`, `3`, dst. setiap kali merilis APK baru)
   - `version_name`: contoh `1.0.0`
4. Tunggu ±2–3 menit → unduh file `.apk` dari bagian **Artifacts** di halaman workflow.
5. Buka **Admin → Utility & Settings → tab Aplikasi Mobile (APK)** lalu unggah file `.apk` tersebut agar:
   - Tersedia di halaman publik `/download-apk`, dan
   - Semua HP GTK & Siswa yang sudah memakai versi lama otomatis menerima notifikasi update!

### Opsional: Release Signing (Direkomendasikan agar Update Tidak Minta Uninstall)
Buat keystore sekali saja:
```bash
keytool -genkey -v -keystore smanbenlutu-release.jks -alias smanbenlutu -keyalg RSA -keysize 2048 -validity 10000
```
Lalu simpan 4 secrets di **GitHub Repo → Settings → Secrets and variables → Actions**:
- `ANDROID_KEYSTORE_BASE64` (hasil `base64 -w 0 smanbenlutu-release.jks`)
- `ANDROID_KEYSTORE_PASSWORD`
- `ANDROID_KEY_ALIAS` (`smanbenlutu`)
- `ANDROID_KEY_PASSWORD`

---

## 3. Build Lokal (Jika Menggunakan Android Studio)

Buka folder `mobile-android/` di Android Studio (JDK 17, Android SDK 34), lalu jalankan:
```bash
gradle assembleRelease -PBASE_URL=https://smanben.sch.id -PVERSION_CODE=1 -PVERSION_NAME=1.0.0
```
Hasil APK berada di `mobile-android/app/build/outputs/apk/release/`.
