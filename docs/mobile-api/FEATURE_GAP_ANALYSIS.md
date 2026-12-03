# FEATURE GAP ANALYSIS & ROOT CAUSE BUG PRODUKSI

> **Cakupan:** Analisis kesenjangan antara kondisi existing **SMAN BENLUTU MOBILE** dengan standar target Fase 2–7, serta **akar masalah (root cause) 5 bug live produksi** yang dilaporkan langsung oleh pengguna.

---

## 1. Root Cause Analysis — 5 Bug Produksi yang Dilaporkan Pengguna

| # | Keluhan / Bug Live | Root Cause Terverifikasi di Source Code | Dampak | Rencana Perbaikan |
|---|---|---|---|---|
| **B1** | **Rekam Wajah tidak berhasil** | **4 penyebab simultan:**<br>1. **Kolom DB belum ada di VPS:** Migrasi `2026_12_02_000002_add_face_recognition_columns.php` belum dijalankan pada database produksi `utama`, sehingga simpan descriptor gagal (`SQLSTATE 42S22` / kolom `face_descriptor` tidak ada).<br>2. **Bug lifecycle kamera video:** Di `wajah_mandiri.blade.php` (L152–156) dan `face_enrollment.blade.php` (L485–495), `v.srcObject = stream` dipasang *sebelum* `v.onloadedmetadata` dan **`await v.play()` tidak dipanggil**, sehingga di Android WebView/browser mobile video sering hitam/pause dan `cameraReady` tetap `false`.<br>3. **Ketergantungan CDN tunggal:** `face-api.js` dan 3 model weight hanya dimuat dari `cdn.jsdelivr.net` tanpa fallback lokal di `public/vendor/face-api/`.<br>4. **CSRF statis:** `face_enrollment.blade.php` (L439) meng-hardcode `@json(csrf_token())` alih-alih membaca `<meta name="csrf-token">`. | GTK & Wali Kelas gagal mendaftarkan wajah untuk absensi biometrik. | **Fase 5:** (a) Minta izin user jalankan migrasi aditif non-destruktif `2026_12_02_000002` di VPS; (b) Perbaiki urutan `onloadedmetadata` + `await v.play()` + `playsinline muted`; (c) Host lokal fallback model `face-api.js`; (d) Baca CSRF dinamis + pesan error diagnostik jelas. |
| **B2** | **Share post gambar unggulan (`og:image`) tidak tampil** | `resources/views/layouts/public.blade.php` (L11–14) membaca variabel `$og_image` dan `$metaDescription`, namun `app/Services/PublicSiteData.php` (L320–386, blok `case 'news'|'articles'|'announcements'|'posts'`) **tidak pernah mengisi `$data['og_image']` maupun `$data['meta_description']`**. Selain itu, `og:type` di-hardcode `website` (bukan `article`) dan belum ada `og:image:width`/`height` serta `twitter:image` absolut HTTPS. | Link berita/pengumuman yang dibagikan ke WhatsApp/Facebook hanya menampilkan logo default sekolah, bukan foto berita. | **Fase 5:** Isi `$data['og_image']` (URL absolut HTTPS gambar unggulan post), `$data['meta_description']` (ringkasan bersih bebas HTML), `og:type = article`, dan tag Twitter Card lengkap. |
| **B3** | **Klik submenu Direktori Publik (GTK, Siswa, Alumni) mengarah ke Sign In** | `app/Http/Middleware/EnforcePortalAccess.php` (L95–109) memasukkan `'gtk'`, `'gtk/*'`, `'siswa'`, `'siswa/*'` ke dalam daftar rute terproteksi auth! Ini **bertabrakan langsung** dengan rute direktori publik di `routes/public.php` (L21–23: `GET /gtk`, `GET /siswa`, `GET /siswa/detail/{id}`). Untuk `/alumni`, perlu diverifikasi URL di tabel `menus` (jika mengarah ke `/admin/master/alumni` atau `/gtk/...`, juga terpental ke `/signin`). | Masyarakat/orang tua tidak dapat melihat direktori Guru, Siswa, dan Alumni di website publik. | **Fase 5:** Kecualikan rute publik (`GET /gtk`, `GET /siswa`, `GET /siswa/detail/*`, `GET /alumni`, `GET /alumni/detail/*`) secara eksplisit di `EnforcePortalAccess` tanpa melemahkan proteksi `/gtk/*` & `/siswa/*` portal internal. |
| **B4** | **Voting/Polling pada `/berita/` (`https://smanben.sch.id/berita/`, `http://127.0.0.1:8000//berita/`) error** | 1. `resources/views/components/public/sidebar.blade.php` (L135) memakai form POST sinkron standar (berbeda dari `home.blade.php` L654 yang memakai AJAX `fetch`).<br>2. `PublicController::pollingSubmit()` (L153–191) **tidak menyetel cookie `poll_{id}`** (padahal `sidebar.blade.php` L114 mengecek `cookie('poll_' . $polling->id)`) dan selalu `redirect('/#polling')` keluar dari `/berita/`.<br>3. URL `//berita/` muncul bila entri tabel `menus` menyimpan path berawalan `/` yang digabung secara ganda, dan `POST /polling/submit` berada di dalam middleware `MinifyPublicHtml`. | Vote dari sidebar halaman berita tidak mulus, melempar user ke beranda, dan status sudah memilih tidak tersimpan. | **Fase 5:** Samakan widget polling `sidebar.blade.php` menggunakan AJAX `fetch` (dengan fallback `back()`), set cookie `poll_{id}` di `PublicController::pollingSubmit()`, keluarkan endpoint POST dari `MinifyPublicHtml`, dan normalisasi path menu agar tidak menghasilkan `//`. |
| **B5** | **APK Android terasa seperti pembungkus web (PWA) & ikon tidak rapi** | 1. `MainActivity.kt` hanya menampilkan 1 `WebView` full-screen tanpa native chrome/navigation bar, tanpa native SplashScreen API, dan tanpa transisi/skeleton.<br>2. Ikon launcher hanya berupa PNG mentah di `mipmap-xxxhdpi/ic_launcher.png` tanpa **Adaptive Icon (`mipmap-anydpi-v26`)** dengan safe-zone padding 66/108dp.<br>3. `smallIcon` notifikasi (`NotificationHelper.kt` L97) memakai `R.mipmap.ic_launcher` berwarna, bukan ikon monokrom.<br>4. Halaman web sub-fitur (`/gtk/*`, `/siswa/*`) saat dibuka dari `/app` menampilkan sidebar desktop TailAdmin sehingga terasa keluar dari pengalaman aplikasi mobile. | Pengguna merasa aplikasi kurang "native", ikon launcher terpotong di beberapa HP, dan pengalaman navigasi tidak konsisten antara `/app` dan sub-halaman. | **Fase 2 & Fase 3:** Redesign UI/UX `/app` (Navy/White/Gold, Outfit, skeleton, empty/error state, dashboard per role), deteksi mode native app di layout sub-halaman (app-bar back mobile yang rapi), Adaptive Icon Android + monochrome notification icon + Android 12+ SplashScreen API + native bottom bar/offline shell. |

> **Bug Tambahan Terdeteksi di `storage/logs/laravel.log`:**  
> - `resources/views/pages/gtk/wali_kelas/req_perubahan.blade.php`: `Undefined property: stdClass::$nama_ayah` (akan diperbaiki di Fase 5 agar fitur Wali Kelas bebas crash).

---

## 2. Kesenjangan UI/UX Mobile (Target Fase 2)

| Aspek Desain (Syarat Master Task) | Kondisi Existing | Gap / Yang Harus Dibangun |
|---|---|---|
| **Palet Warna Resmi (Navy Blue, White, Gold)** | Header memakai biru (`#0b3d91`) + garis tipis emas, tetapi kartu/aksen masih dominan warna generik TailAdmin (`brand-600`, `slate-50`) | Konsistensikan sistem desain resmi **SMAN Benlutu**: Deep Navy (`#0A2463` / `#0B3D91`), Clean White (`#FFFFFF` / `#F8FAFC`), Prestigious Gold (`#D4AF37` / `#F59E0B`) + dukungan Dark Mode penuh. |
| **Tipografi Font Outfit** | Sudah memuat `font-outfit` dari `resources/css/app.css` | Perbaiki hierarki skala huruf mobile (heading, KPI angka, label menu, caption) agar mudah dibaca di layar 320px–430px maupun tablet. |
| **Identitas Resmi (Logo + Slogan)** | Logo + *"Ilmu Untuk Masa Depanku"* tampil di header Beranda | Tampilkan konsisten pada Splash Screen Android/iOS, halaman Login Mobile, Header Beranda, dan Kartu Profil. |
| **Dashboard Terpisah Sesuai Role** | Semua role memakai 1 template `pages/mobile/home.blade.php` yang sama (hanya mengganti grid ikon) | Bangun **widget/section dashboard khusus per kelompok peran**: Admin (ringkasan sekolah & approval pending), Kepala Sekolah (supervisi, validasi, rekap kehadiran), Guru/GTK (status absen masuk/pulang + jadwal mengajar hari ini + jurnal belum diisi), Wali Kelas (kehadiran kelas binaan hari ini), Kurikulum (verifikasi perangkat pending), Perpustakaan (sirkulasi/keterlambatan + scan cepat), TU/Sarpras/BK/Humas/Kesiswaan/BOS (KPI inti masing-masing), Siswa (jadwal hari ini + absensi + materi terbaru). |
| **Bottom Navigation & Ikon Konsisten** | 4 tab (`Beranda`, `Informasi`, `Pesan`, `Profil`) hanya tampil di `/app/*` — hilang begitu user masuk ke `/gtk/*` atau `/siswa/*` | Pertahankan 4 tab utama di `/app/*`, tambahkan **Mobile Native App Bar** (tombol kembali ke `/app` + judul halaman) ketika sub-halaman `/gtk/*`, `/siswa/*`, atau `/admin/*` dibuka dari User-Agent `SMANBenlutuApp` / `SMANBenlutuIOS`, dan samakan gaya ikon SVG stroke-weight. |
| **Loading Skeleton** | **Belum ada** (halaman blank putih saat transisi di WebView) | Tambahkan shimmer loading skeleton pada transisi tab, pemuatan daftar berita/pesan, dan kartu KPI dashboard. |
| **Empty State & Error State** | Empty state masih berupa kotak teks polos; Error state hanya overlay offline generik di Android (dan **tidak ada sama sekali di iOS**) | Buat komponen Blade & native empty-state berilustrasi + CTA, serta error state (offline, timeout, 500, sesi habis) dengan tombol *Coba Lagi*. |
| **Animasi Ringan & Responsif Semua HP** | Responsif tablet sudah diperbaiki, tetapi belum ada micro-interaction halus & safe-area konsisten untuk layar notch/punch-hole kecil (`360px`) | Tambahkan transisi ringan (CSS GPU-accelerated, hemat baterai), safe-area padding penuh, dan uji viewport 320px, 390px, 430px, 768px, 1024px. |

---

## 3. Kesenjangan Android Native Kotlin (Target Fase 3)

| Fitur Wajib Fase 3 | Kondisi Existing (`mobile-android/`) | Gap / Aksi Penyempurnaan |
|---|---|---|
| **Splash Screen** | Custom overlay `LinearLayout` di `activity_main.xml` | Upgrade ke `androidx.core:core-splashscreen` (Android 12+ compliant) + branding Navy/Gold/Logo + *"Ilmu Untuk Masa Depanku"*. |
| **Adaptive Icon & Status Bar Icon** | Raw PNG di `mipmap-*`; `smallIcon` notifikasi berwarna | Buat Adaptive Icon XML (`ic_launcher_foreground.xml` + `#0B3D91` background + safe padding) dan vector monochrome `ic_stat_notification.xml`. |
| **Login & Session Persistence** | CookieManager + `last_portal_url` + Remember-Me Laravel | Tambah enkripsi `EncryptedSharedPreferences`, sinkronisasi logout bersih (hapus cookie + cache URL + seen IDs saat logout). |
| **Navigasi Native & Deep Links** | Belum ada `VIEW` intent-filter; navigasi murni WebView | Tambahkan Deep Link (`https://smanben.sch.id/app*` & `smanben://`), native back-navigation aware (kembali ke `/app` sebelum exit), dan native top/bottom progress polish. |
| **Notifikasi** | Foreground polling 30s + `NotificationWorker` 15m | Perbaiki `smallIcon` monokrom, tambah kategori channel terpisah (Absensi/Jadwal vs Pengumuman), dan validasi host URL saat tap notifikasi. |
| **GPS & Kamera** | Runtime permission untuk WebView `onPermissionRequest` & `onGeolocationPermissionsShowPrompt` | Tambah cek status GPS device aktif (arahkan ke Location Settings jika mati), dukungan kamera depan/belakang untuk face recognition, dan *rationale dialog* ramah pengguna bila izin ditolak permanen. |
| **Upload File & Download Dokumen** | `onShowFileChooser` (picker saja) + `DownloadManager` | Dukung **capture foto langsung dari kamera** + galeri/PDF di `onShowFileChooser`; pastikan `DownloadManager` menangani nama file UTF-8, auth cookie, dan toast/open file setelah selesai. |
| **Offline State** | `offlineOverlay` muncul saat `onReceivedError` | Cek `ConnectivityManager` sebelum reload, tampilkan status jaringan real-time, bedakan offline vs server error. |
| **Auto-Update APK** | Poll `/api/mobile/version` + `DownloadManager` + `FileProvider` | **Wajib tambah verifikasi SHA-256** sebelum instalasi, tampilkan ukuran file & progress unduhan, dan perbaiki fallback signing / versi di CI/CD. |

---

## 4. Kesenjangan iOS Native SwiftUI (Target Fase 4 — Sesuai Batasan Apple iOS)

| Fitur Wajib Fase 4 | Kondisi Existing (`mobile-ios/`) | Gap / Aksi Penyempurnaan (Realistis & Patuh Aturan iOS) |
|---|---|---|
| **Splash Screen** | Hanya `AccentColor` di `Info.plist` | Tambah SwiftUI launch/splash overlay bermerek Navy/Gold/Logo + *"Ilmu Untuk Masa Depanku"* yang fade-out saat `WKWebView` selesai load pertama kali. |
| **WebView, Session & Navigation** | `WKWebView` dasar + `UIRefreshControl` + `HTTPCookieStorage` sync | Tambah `WKUIDelegate` (`createWebViewWith` untuk `target="_blank"`), progress bar tipis di atas, penanganan `scenePhase` (re-sync cookie & refresh token saat kembali aktif), dan tombol Back/Home native opsional saat berada di luar `/app`. |
| **Push / Local Notifications** | `NotificationPoller` pakai `Timer` 30 detik (foreground only) | **Jujur terhadap batasan iOS:** `Timer` tidak berjalan saat app suspended/terminated. Fase 4 akan mengoptimalkan foreground poller + menambahkan registrasi **BGAppRefreshTask** (best-effort iOS) + dokumentasi kesiapan integrasi **APNs** bila akun Apple Developer Program tersedia (tanpa mengklaim background polling tanpa batas). |
| **Camera & Location Permissions** | `Info.plist` sudah punya usage descriptions; `WKWebView` iOS 15+ media grant | Tambahkan penanganan `CLLocationManager` & `AVCaptureDevice` status check dengan alert menuju Settings iOS jika izin ditolak, agar absensi wajah/GPS tidak gagal diam-diam. |
| **File Upload / Download** | Upload via `<input type="file">` bawaan `WKWebView`; **download belum ditangani** | Implementasikan `WKDownloadDelegate` (iOS 14.5+) + `UIDocumentInteractionController` / Share Sheet agar PDF rapor/SKL/unduhan dapat disimpan ke Apple Files. |
| **Error & Offline Handling** | **Belum ada** | Tambahkan `NWPathMonitor` (Network framework) + handler `didFail` / `didFailProvisionalNavigation` dengan layar Error/Offline SwiftUI bergaya Navy/Gold + tombol Coba Lagi. |

---

## 5. Audit Kebutuhan Backend API (Pra-Fase 5)

Sesuai instruksi Master Task: *"Audit kebutuhan API sebelum menambahkan REST API baru. Jangan menganggap `routes/api.php` dan Sanctum sudah tersedia."*

- **Kondisi Aktual:**
  - `routes/api.php`: **TIDAK ADA**.
  - `laravel/sanctum`: **TIDAK TERINSTAL**.
  - Endpoint JSON mobile saat ini hanya 2 (`GET /api/mobile/version` dan `GET /api/mobile/notifications/poll`), berjalan di atas **sesi web Laravel** (`auth:web` + Remember-Me cookie).
- **Evaluasi Kebutuhan `/api/v1`:**
  - Karena **SMAN BENLUTU MOBILE** mempertahankan portal `/app` Laravel + WebView native (bukan rewrite penuh ke native JSON client/Flutter), sebagian besar fitur operasional (absensi, jurnal, nilai, rapor, LMS, 10 modul tugas tambahan) **sudah bekerja langsung melalui sesi web existing tanpa menduplikasi puluhan endpoint CRUD**.
  - Namun, penambahan endpoint ringan terstruktur `/api/v1/*` (tetap menggunakan `auth` web session/cookie atau token scoped bila kelak diperlukan — **tanpa wajib menambah dependency baru bila belum disetujui**) sangat bermanfaat untuk:
    1. `GET /api/v1/bootstrap` — metadata identitas sekolah, versi aplikasi, profil user aktif, role aktif & daftar role, jumlah notifikasi belum dibaca (dipakai native header/shell Android & iOS).
    2. `GET /api/v1/dashboard/summary` — ringkasan KPI spesifik role (untuk loading skeleton & refresh cepat tanpa reload penuh).
    3. `GET /api/v1/notifications` — penyempurnaan feed notifikasi multi-role (menggantikan atau melengkapi `/api/mobile/notifications/poll` dengan tetap mempertahankan kompatibilitas mundur `/api/mobile/*` untuk APK v1.1.0).
  - **Keputusan Skema Database:** Tidak perlu menambah tabel baru untuk Fase 2–5. Satu-satunya aksi skema database yang dibutuhkan adalah persetujuan eksplisit user untuk menjalankan migrasi aditif existing `2026_12_02_000002_add_face_recognition_columns` pada DB produksi VPS agar fitur Rekam Wajah berfungsi.
