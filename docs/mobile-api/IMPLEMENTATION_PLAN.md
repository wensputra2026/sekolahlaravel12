# IMPLEMENTATION PLAN — REDESIGN & PENYEMPURNAAN SMAN BENLUTU MOBILE

> **Status:** Rencana siap eksekusi setelah **Fase 1 (Audit)** diperiksa dan disetujui pengguna.  
> **Prinsip Mutlak:** Pertahankan **Laravel 12 + Native Android Kotlin + Native iOS SwiftUI + MySQL existing + Portal `/app`**. Tanpa Flutter, tanpa merusak dashboard web existing, tanpa menghapus fitur yang sudah berjalan, tanpa `migrate:fresh` / `db:wipe`.

---

## Prasyarat Keputusan Pengguna Sebelum Masuk Fase 2

Sebelum kode mulai diubah, mohon konfirmasi 2 poin berikut:

1. **Akses Portal Mobile `/app` untuk Role Super Admin / Admin / Operator:**
   - **Rekomendasi:** Aktifkan **Executive Mobile Dashboard Admin** di `/app` (ringkasan statistik harian, antrean izin/sakit & perubahan data, shortcut Utility/APK, plus tombol 1-klik "Buka Panel Web Admin Lengkap" ke `/admin/dashboard`). Dashboard web `/admin/dashboard` tetap 100% utuh dan tidak berubah.
   - **Alternatif:** Tetap redirect Admin dari `/app` ke `/admin/dashboard`.
2. **Persetujuan Migrasi Kolom Face Recognition di Database VPS (`utama`):**
   - Menjalankan migrasi aditif non-destruktif existing (`database/migrations/2026_12_02_000002_add_face_recognition_columns.php` — hanya `ALTER TABLE ADD COLUMN` dengan pengecekan `Schema::hasColumn`) pada DB produksi VPS agar fitur **Rekam Wajah** tidak error. Tidak ada penghapusan/modifikasi kolom lama.

---

## FASE 2 — REDESIGN UI/UX MOBILE (`/app` & Mobile Mode Sub-Pages)

**Tujuan:** Menghadirkan identitas visual premium **SMA Negeri Benlutu** (*Navy Blue `#0A2463`/`#0B3D91`, White, Gold `#D4AF37`/`#F59E0B`, Font Outfit, Logo Resmi, Slogan "Ilmu Untuk Masa Depanku"*) dengan dashboard spesifik per role dan pengalaman serasa aplikasi native.

### Ruang Lingkup Pekerjaan Fase 2
1. **Sistem Desain Mobile (`resources/css/app.css` & `resources/views/layouts/mobile-app.blade.php`):**
   - Definisikan token & utility resmi Navy Blue–White–Gold (termasuk Dark Mode serasi).
   - Tambahkan **Loading Skeleton** (shimmer cards) pada transisi halaman & tab filter.
   - Tambahkan komponen reusable:
     - `resources/views/components/mobile/empty-state.blade.php` (ikon + judul + deskripsi + tombol CTA).
     - `resources/views/components/mobile/error-state.blade.php` (offline / gagal muat + tombol Coba Lagi).
     - `resources/views/components/mobile/skeleton-card.blade.php`.
     - `resources/views/components/mobile/native-subbar.blade.php` (app-bar mobile dengan tombol Kembali ke `/app` untuk sub-halaman `/gtk/*`, `/siswa/*`, `/admin/*` saat diakses via `SMANBenlutuApp` / `SMANBenlutuIOS`, tanpa menyentuh tampilan desktop web!).
   - Perhalus Bottom Navigation 4 Tab (`Beranda`, `Informasi`, `Pesan`, `Profil`) dengan indikator aktif emas/navy, safe-area inset iOS/Android, dan animasi sentuh ringan (`active:scale-95`).
2. **Dashboard Terpisah Sesuai Role (`MobilePortalController.php`, `MobileMenuRegistry.php`, `resources/views/pages/mobile/partials/dashboards/*.blade.php`):**
   - `admin.blade.php`: Ringkasan kehadiran hari ini, badge izin/sakit menunggu, permintaan perubahan data pending, status rilis APK + tombol Panel Web Lengkap.
   - `kepala-sekolah.blade.php`: Ringkasan kehadiran GTK & Siswa, dokumen menunggu validasi, jurnal harian + shortcut 8 Standar Pendidikan.
   - `gtk.blade.php`: Status absen Masuk & Pulang hari ini, kartu **Jadwal Mengajar Hari Ini** (live dari `jadwal_pelajaran`), CTA daftar wajah jika belum terdaftar.
   - `wali-kelas.blade.php`: Ringkasan kehadiran siswa kelas binaan hari ini + shortcut Absen Kolektif, Leger & Pendaftaran Wajah Siswa.
   - `kurikulum.blade.php`: Jumlah perangkat ajar menunggu verifikasi, monitoring jurnal KBM hari ini, shortcut Mapel & 8 Standar.
   - `perpustakaan.blade.php`: Ringkasan peminjaman aktif/terlambat + tombol besar **Scan Cepat Barcode**.
   - `tata-usaha.blade.php`: Ringkasan surat masuk/keluar, perubahan data siswa pending, akses cepat Data GTK/Siswa/Absensi.
   - `sarpras.blade.php`, `bk.blade.php`, `humas.blade.php`, `kesiswaan.blade.php`, `bendahara-bos.blade.php`: Kartu KPI ringkas sesuai modul masing-masing dari database nyata.
   - `siswa.blade.php`: Status absen Masuk/Pulang, kartu **Jadwal Pelajaran Hari Ini**, materi LMS terbaru; menu `Kelulusan`/`SKL`/`e-Ijazah` **hanya tampil untuk Kelas XII saat fitur aktif di `settings`**.
3. **Penyempurnaan Halaman Login Mobile (`resources/views/pages/auth/signin.blade.php`):**
   - Responsif dan bermerek Navy/Gold/Logo + *"Ilmu Untuk Masa Depanku"* saat dibuka di mobile/APK (tetap mempertahankan tampilan web desktop dan CAPTCHA).
4. **Verifikasi Fase 2:** `npm run build` sukses tanpa error; pengecekan tampilan viewport HP (360px, 390px, 430px) dan Tablet (768px, 1024px) serta uji regresi dashboard web desktop.

---

## FASE 3 — PENYEMPURNAAN ANDROID NATIVE KOTLIN (`mobile-android/`)

**Tujuan:** Menghilangkan kesan "sekadar pembungkus web", memperbaiki ikon launcher & notifikasi, dan menambal seluruh temuan keamanan Android.

### Ruang Lingkup Pekerjaan Fase 3
1. **Branding, Ikon & Splash Screen Native:**
   - Buat **Android Adaptive Icon** (`mipmap-anydpi-v26/ic_launcher.xml` & `ic_launcher_round.xml`, foreground ber-padding aman + background `#0B3D91`).
   - Buat **Monochrome Notification Small Icon** (`drawable/ic_stat_notification.xml`) agar ikon notifikasi di status bar tampil tajam (bukan kotak putih).
   - Terapkan `androidx.core:core-splashscreen` + Splash Screen Navy/Gold dengan Logo resmi & slogan *"Ilmu Untuk Masa Depanku"*.
2. **Navigasi Native, Deep Link & Offline Shell:**
   - Tambahkan Deep Link intent-filter (`https://smanben.sch.id/app*` dan custom scheme `smanben://`) di `AndroidManifest.xml`.
   - Tambahkan pemeriksaan konektivitas (`ConnectivityManager`) untuk membedakan offline vs server error dengan layar Error State Navy/Gold yang informatif.
   - Tambah progress bar halus & manajemen history back-navigation yang rapi (kembali ke `/app` sebelum konfirmasi keluar).
3. **Kamera, GPS, Upload File & Download Dokumen:**
   - Validasi `request.origin?.host` di `onPermissionRequest` sebelum memberi izin kamera/audio (`SEC-09`).
   - Tingkatkan `onShowFileChooser` agar mendukung **pengambilan foto langsung dari kamera** (`ACTION_IMAGE_CAPTURE` via `FileProvider`) sekaligus pilih dari galeri/dokumen PDF.
   - Tambahkan pengecekan GPS/Location Services aktif + dialog edukasi jika izin Kamera/GPS ditolak permanen (mengarahkan ke App Settings).
   - Rapikan `DownloadManager` untuk nama file UTF-8 + notifikasi unduhan selesai.
4. **Keamanan & Auto-Update (`SEC-01`, `SEC-02`, `SEC-05`):**
   - Set `android:allowBackup="false"` di `AndroidManifest.xml`.
   - Enkripsi cache cookie untuk `NotificationWorker` menggunakan `EncryptedSharedPreferences` dan bersihkan total saat logout (`/logout`).
   - Validasi origin host di `NativeAppBridge.notify()` dan target URL di `NotificationHelper`.
   - **Tambahkan verifikasi SHA-256 checksum & validasi host HTTPS** di `AppUpdateManager.kt` sebelum menjalankan `FileProvider` installer, plus tampilkan ukuran file di dialog update.

---

## FASE 4 — PENYEMPURNAAN iOS NATIVE SWIFTUI (`mobile-ios/`)

**Tujuan:** Mengoptimalkan aplikasi SwiftUI existing secara realistis sesuai pedoman & batasan OS iOS (tanpa mengklaim background polling tak terbatas).

### Ruang Lingkup Pekerjaan Fase 4
1. **Splash Screen & Branding SwiftUI (`SMANBenlutuApp.swift`):**
   - Tambah tampilan Splash Screen SwiftUI Navy/White/Gold + Logo + *"Ilmu Untuk Masa Depanku"* yang bertransisi halus saat halaman utama selesai dimuat.
   - Tambah slim top loading bar & tombol Back/Home native ringan saat berada di sub-halaman luar `/app`.
2. **WebView, Session & Download (`WebViewContainer.swift`):**
   - Perbaiki `updateUIView` agar tidak memicu reload berulang saat redirect autentikasi.
   - Tangani `createWebViewWith` (`target="_blank"`), `WKDownloadDelegate` (iOS 14.5+) untuk simpan PDF/rapor/unduhan ke Apple Files / Share Sheet.
   - Bersihkan `HTTPCookieStorage.shared` domain `smanben.sch.id` saat mendeteksi logout (`/logout`).
3. **Error Handling & Offline State:**
   - Gunakan `NWPathMonitor` + handler `didFail` / `didFailProvisionalNavigation` dengan SwiftUI Error/Offline View + tombol *Coba Lagi*.
4. **Camera, Location & Notification Honesty:**
   - Tambahkan helper pemeriksaan izin `AVCaptureDevice` & `CLLocationManager` dengan pesan pengarah ke Settings iOS bila ditolak.
   - Optimalkan `NotificationPoller.swift` untuk foreground polling + opsional `BGAppRefreshTask` terjadwal best-effort OS, serta dokumentasikan jalur **APNs (Push Notification)** jika sekolah kelak mengaktifkan Apple Developer Program.

---

## FASE 5 — BACKEND, PERBAIKAN 4 BUG WEB/DB & INTEGRASI API

**Tujuan:** Memperbaiki seluruh bug live produksi yang teridentifikasi pada audit, memperkuat keamanan backend, dan menyediakan endpoint ringan `/api/v1` bila diperlukan tanpa merusak sesi web atau skema DB.

### Ruang Lingkup Pekerjaan Fase 5
1. **Perbaikan Bug Produksi Terverifikasi:**
   - **B1 — Rekam Wajah:**
     - Perbaiki urutan `onloadedmetadata` + `await video.play()` + `playsinline muted` pada `wajah_mandiri.blade.php`, `face_enrollment.blade.php`, dan `face-verify-script.blade.php`.
     - Sediakan fallback lokal model `face-api.js` di `public/vendor/face-api/` bila CDN lambat/diblokir.
     - Baca CSRF token dinamis dari `<meta name="csrf-token">`.
     - Jalankan migrasi aditif `2026_12_02_000002_add_face_recognition_columns` pada VPS **setelah persetujuan eksplisit user**.
   - **B2 — `og:image` Share Post:**
     - Lengkapi `$data['og_image']`, `$data['meta_description']`, `og:type = article`, dan Twitter Card di `PublicSiteData.php` & `layouts/public.blade.php`.
   - **B3 — Direktori Publik `/gtk`, `/siswa`, `/alumni`:**
     - Kecualikan `GET /gtk`, `GET /siswa`, `GET /siswa/detail/*`, `GET /alumni`, `GET /alumni/detail/*` di `EnforcePortalAccess.php` agar publik tidak dilempar ke `/signin`, sambil menjaga seluruh rute portal internal tetap terkunci.
   - **B4 — Polling di `/berita/`:**
     - Upgrade widget polling `resources/views/components/public/sidebar.blade.php` ke AJAX `fetch` (dengan fallback `back()`), set cookie `poll_{id}` di `PublicController::pollingSubmit()`, keluarkan route `POST /polling/*` dari `MinifyPublicHtml`, dan pastikan link menu tidak menghasilkan double-slash `//`.
   - **Bug Tambahan (`req_perubahan.blade.php`):** Perbaiki akses aman properti opsional (`$siswa->nama_ayah ?? ''`) agar halaman Wali Kelas tidak error.
   - **Bug Deteksi Multi-Role (`User.php` L361):** Selaraskan query tahun ajaran aktif dari `school_years` → `tahun_ajaran` (`is_active = 1`).
2. **Penguatan Keamanan Backend (`SEC-04`, `SEC-06`, `SEC-08`, `SEC-11`):**
   - Tambah `RateLimiter` login di `LoginController::store()` + auto-rehash `password_plain` saat login berhasil.
   - Konversi link `/switch-role/{role}` ke `POST` dengan `@csrf`.
   - Pastikan validasi Kelas XII & setting flag aktif di `MobileMenuRegistry` dan `SiswaPortalController`.
   - Kecualikan `/api/mobile/version` dari `CheckMaintenanceMode`.
3. **Integrasi Endpoint Ringan `/api/v1` (Tanpa Duplikasi Tabel & Tanpa Memaksa Sanctum Bila Tidak Perlu):**
   - Tambah endpoint read-only berbasis sesi web terautentikasi (dengan tetap mempertahankan `/api/mobile/*` untuk backward compatibility):
     - `GET /api/v1/bootstrap`
     - `GET /api/v1/dashboard/summary`
     - `GET /api/v1/notifications`
   - *Catatan:* Apabila di masa depan dibutuhkan pure native JSON login tanpa WebView, baru diajukan instalasi `laravel/sanctum` dengan persetujuan user.

---

## FASE 6 — PENGUJIAN MENYELURUH (13 ROLE + WEBSITE REGRESSION)

Matriks pengujian wajib sebelum rilis APK:

| Kategori Uji | Skenario Pengujian | Kriteria Lulus |
|---|---|---|
| **Autentikasi & Sesi** | Login CAPTCHA, Remember-Me (tutup & buka ulang app), Rate Limit gagal login, Logout bersih | Sesi bertahan saat restart APK; logout menghapus sesi & cookie |
| **13 Role & Otorisasi** | Uji login & dashboard + menu + blokir akses lintas-role untuk seluruh 13 role (`admin`, `kepala-sekolah`, `gtk`, `wali-kelas`, `kurikulum`, `perpustakaan`, `tata-usaha`, `kesiswaan`, `humas`, `sarpras`, `bk`, `bendahara-bos`, `siswa` kelas X/XI/XII) | Setiap role melihat dashboard & menu yang tepat; akses ilegal mendapat 403/redirect; siswa X/XI tidak melihat menu Kelas XII |
| **Absensi, GPS & Kamera** | Daftar wajah mandiri GTK, pendaftaran wajah siswa oleh Wali Kelas/Admin, absensi GPS + kamera di Android | Video kamera langsung tampil, descriptor tersimpan di MySQL, skor verifikasi tercatat |
| **Modul Akademik Inti** | Jurnal mengajar, input nilai/asesmen, leger rapor, materi LMS, barcode perpustakaan, download PDF | Semua CRUD & unduhan file berjalan lancar di mobile maupun desktop |
| **Informasi, Notifikasi & Update** | Tab Informasi (Berita/Pengumuman/Agenda), notifikasi foreground 30s & WorkManager 15m, simulasi dialog auto-update + verifikasi SHA-256 | Notifikasi berbunyi dengan smallIcon rapi; update menolak file korup & memasang APK valid |
| **Regresi Website Publik & Admin** | Homepage, `/berita/` + polling, share post `og:image`, `/gtk`, `/siswa`, `/alumni`, `/unduhan`, dan `/admin/dashboard` desktop | Tidak ada regresi layout/fungsionalitas pada website & dashboard admin |

---

## FASE 7 — APK RELEASE & DISTRIBUSI

1. **Sinkronisasi Versi & Workflow CI/CD (`.github/workflows/build-apk.yml` & `build.gradle.kts`):**
   - Naikkan `versionCode` (dari `3` → `4`) dan `versionName` (dari `1.1.0` → `1.2.0`).
   - Perbaiki bug fallback `version_code='1'` pada trigger `push` di `.github/workflows/build-apk.yml` agar membaca default dari `build.gradle.kts` saat input tidak diberikan.
   - Outputkan checksum `sha256` di log & artifact GitHub Actions.
2. **Release Keystore Signing:**
   - Bangun APK release bertanda tangan keystore produksi resmi (bukan debug key), verifikasi dengan `apksigner verify`.
3. **Verifikasi Konfigurasi Rilis:**
   - Cek `BASE_URL=https://smanben.sch.id`, `usesCleartextTraffic=false`, permissions minimal & tepat guna, Adaptive Icon, dan SHA-256.
4. **Upload ke Server Produksi & Uji Perangkat Nyata:**
   - Unggah APK v`1.2.0` (build `4`) melalui Panel Admin → Utility & Settings → Mobile App Manager (atau deploy terverifikasi), pastikan `/api/mobile/version` melaporkan versi baru + `sha256` valid, dan uji auto-update langsung pada perangkat Android fisik.
