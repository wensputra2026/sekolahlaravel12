# Sistem Informasi Manajemen & Portal Sekolah Terpadu (Laravel 12)

Aplikasi manajemen sekolah modern berbasis **Laravel 12**, **Tailwind CSS v4**, **Alpine.js v3**, **Vite 7**, serta paket **Aplikasi Mobile Native Android (Kotlin)** dan **iOS (SwiftUI)**. Dirancang ringan, modular, aman, dan siap diinstal oleh SMA/SMK/MA/SMP di seluruh Indonesia.

---

## Fitur Utama

### 1. Website Publik Sekolah
- Beranda interaktif (Slider, Sambutan Kepala Sekolah, Berita/Artikel/Pengumuman, Agenda, Ekstrakurikuler, Fasilitas, Prestasi, Galeri Foto & Video, Direktori GTK/Siswa/Alumni, Polling, Buku Tamu, dan Statistik Pengunjung).
- **Pusat Unduhan (`/unduhan`)** lengkap dengan ukuran file, tanggal unggah, jumlah unduhan real-time, dan pencarian cepat.
- **PPDB Online (`/ppdb`)** (pendaftaran, cek status seleksi, cetak bukti, gelombang & kuota).
- **Halaman Unduh APK Resmi (`/download-apk`)** dengan deteksi versi otomatis.

### 2. Portal Administrator (`/admin`)
- **Master Data Berbasis Modal:** Mata Pelajaran, Jurusan, Tahun Ajaran, Kelas, Guru Wali, Data GTK, Data Siswa, Alumni, dan Leger Rapor Semester 1–6.
- **Manajemen Jadwal Pelajaran Cerdas:** Mode Tabel & Grid Mingguan, Auto-Plotting relasi Guru-Mapel-Kelas, Preset Jam Pelajaran, *Live Cek Bentrok* guru/kelas, Salin Jadwal antar Tahun Ajaran, dan Import Excel anti-bentrok.
- **Sistem Kunci Arsip Tahun Ajaran (*Archive Lock*):** Tahun ajaran non-aktif otomatis terkunci *read-only* agar data historis aman (Admin dapat membuka kunci sementara bila perlu).
- **Sinkronisasi Dapodik Aman:** Import Excel Dapodik untuk Siswa, GTK, Formulir PTK, dan Alumni dengan **Auto-Arsip Riwayat Pangkat & KGB** (tidak menimpa riwayat karier lama).
- **Absensi GPS + Pengenalan Wajah (*Face Recognition*):** Validasi radius koordinat sekolah, uji kehidupan (*liveness*), izin luar lokasi, Dinas Luar, dan **Scheduler Pengingat WA Fonnte** otomatis (jadwal mengajar & GTK/Siswa belum absen).
- **Manajemen Aplikasi Mobile (APK):** Unggah rilis `.apk` baru langsung dari menu *Utility & Settings → Aplikasi Mobile (APK)* dengan sistem **Auto-Update** otomatis ke seluruh HP GTK & Siswa.

### 3. Portal GTK & 11 Tugas Tambahan (`/gtk`)
- **Guru / GTK:** Absensi GPS + Wajah, Daftar Wajah Mandiri (1× daftar lalu terkunci), Rekap Absensi, Jadwal Mengajar, Jurnal Mengajar KBM (dengan pemilih jam 24 jam digital+analog), Asesmen & Nilai, Remedial & Pengayaan, Materi LMS, Perangkat Ajar, dan Guru Wali (modal catatan + mini editor).
- **Multi-Peran Tugas Tambahan:** Kepala Sekolah, Wali Kelas, Kurikulum, Perpustakaan (Scan Barcode + Kartu Anggota + Sirkulasi + Stock Opname), Tata Usaha (Surat Masuk/Keluar, Notulen Rapat, Kartu Pelajar CR80, Masa Kerja, Kelulusan), Sarpras, Bimbingan Konseling (BK), Humas, Kesiswaan, dan Bendahara BOS.

### 4. Portal Siswa (`/siswa`)
- Absensi GPS & Pengenalan Wajah, Jadwal Pelajaran, Mata Pelajaran, Materi LMS, Informasi Wali Kelas, Cek Kelulusan, SKL, e-Ijazah, dan Profil Siswa.

### 5. Aplikasi Mobile Native Android (`mobile-android/`) & iOS (`mobile-ios/`)
- Antarmuka mobile khusus (`/app`) dengan 4 tab utama (**Beranda**, **Informasi**, **Pesan**, **Profil**) dan menu otomatis adaptif sesuai level (khusus GTK & Siswa; Admin tetap di Web).
- **Login Permanen:** Sekali login tersimpan otomatis (Remember Me + flush cookie disk).
- **Notifikasi Real-Time Bersuara Jelas:** Channel prioritas tinggi (`IMPORTANCE_HIGH`) + getar + banner *heads-up* (cek tiap 30 detik saat aktif & background worker tiap 15 menit).
- **Auto-Update APK Otomatis** via `GET /api/mobile/version` + GitHub Actions auto-build di `.github/workflows/build-apk.yml`.

---

## Spesifikasi Server & VPS

| Kebutuhan | Minimum (≤ 300 User) | Rekomendasi (500–1.500 User) | Optimal / Skala Besar |
|---|---|---|---|
| **CPU** | 2 vCPU | 4 vCPU | 6+ vCPU |
| **RAM** | 2 GB | 4–8 GB | 16 GB |
| **Storage** | 25 GB SSD | 50 GB SSD / NVMe | 75+ GB SSD / NVMe |
| **OS** | Ubuntu 22.04 / 24.04 LTS | Ubuntu 22.04 / 24.04 LTS | Ubuntu 24.04 LTS |
| **Web Server** | Nginx / Apache | Nginx + PHP-FPM | Nginx + PHP-FPM |
| **PHP** | PHP 8.2+ | PHP 8.3 + OPcache | PHP 8.3/8.4 + OPcache + JIT |
| **Database** | MySQL 8.0 / MariaDB 10.6+ | MySQL 8.0 / MariaDB 10.11+ | MySQL 8.0 / MariaDB 11+ |
| **Cache/Session** | Database / File | **Redis** | **Redis** |
| **SSL** | **Wajib HTTPS** (Let's Encrypt gratis — syarat Kamera & GPS) | Wajib HTTPS | Wajib HTTPS |

### Ekstensi PHP Wajib
`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`, serta `redis` dan `opcache` (sangat disarankan di VPS).

### Software Pendukung Saat Build
- **Composer 2.x**
- **Node.js 20 LTS** & **NPM 10+** (untuk `npm run build` aset Tailwind v4 + Vite 7)

---

## Panduan Instalasi Lengkap (Untuk Sekolah Baru)

### 1. Clone Repository
```bash
git clone https://github.com/wensputra2026/sekolahlaravel12.git /www/wwwroot/domain-sekolah.sch.id
cd /www/wwwroot/domain-sekolah.sch.id
```

### 2. Install Dependensi & Build Aset Frontend
```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

### 3. Konfigurasi `.env`
```bash
cp .env.example .env
php artisan key:generate
```
Edit file `.env` dan sesuaikan:
- `APP_NAME`, `APP_URL=https://domain-sekolah.sch.id`, `APP_TIMEZONE=Asia/Makassar` (atau `Asia/Jakarta` / `Asia/Jayapura`).
- `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
- Jika Redis aktif di VPS, ubah:
  ```env
  SESSION_DRIVER=redis
  CACHE_STORE=redis
  ```

### 4. Database & Direktori Uploads
- Buat database MySQL kosong lalu jalankan migrasi (atau impor database sekolah yang sudah ada):
  ```bash
  php artisan migrate --force
  ```
- Pastikan folder `public/uploads` dan `storage` dapat ditulis oleh web server (`www` di aaPanel atau `www-data` di Ubuntu):
  ```bash
  mkdir -p public/uploads/apk public/uploads/downloads public/uploads/images
  chown -R www:www storage bootstrap/cache public/uploads
  chmod -R 775 storage bootstrap/cache public/uploads
  ```

### 5. Konfigurasi Nginx (Penting: Root ke `/public`!)
Pada aaPanel (**Website → Site Directory**), arahkan **Running Directory** ke `/public` dan pastikan URL Rewrite memakai aturan Laravel:
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```
Aktifkan **SSL (Let's Encrypt)** + centang **Force HTTPS** agar fitur **Kamera Wajah** dan **GPS Absensi** berjalan lancar di HP.

### 6. Optimasi Produksi Laravel & Cron Scheduler
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
Tambahkan 1 baris cron agar **Scheduler Pengingat WA Fonnte** berjalan otomatis (di aaPanel → **Cron** atau `crontab -e`):
```cron
* * * * * cd /www/wwwroot/domain-sekolah.sch.id && php artisan schedule:run >> /dev/null 2>&1
```

---

## Optimasi Performa VPS (PHP OPcache + JIT & Redis)

Untuk VPS 4–6 Core / 8–16 GB RAM, aktifkan **OPcache + JIT** di konfigurasi `php.ini` (aaPanel → **App Store → PHP 8.x → Configuration**):

```ini
opcache.enable=1
opcache.enable_cli=0
opcache.memory_consumption=256
opcache.interned_strings_buffer=32
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
opcache.revalidate_freq=0
opcache.jit=tracing
opcache.jit_buffer_size=128M
```
> Setelah update kode di VPS saat `validate_timestamps=0`, selalu reload PHP-FPM (`systemctl reload php-fpm-83` atau klik **Reload** di aaPanel).

---

## Panduan Migrasi Aman dari Aplikasi Lama (CI4) di aaPanel

Jika sekolah Anda sebelumnya memakai versi CI4 di folder `/www/wwwroot/smanben.sch.id` dan **tidak ingin mengganggu database di phpMyAdmin maupun folder `uploads/`**:

1. **Jangan hapus database lama** — Laravel 12 ini 100% kompatibel dengan skema tabel existing.
2. Clone repository ini ke folder terpisah sementara, misal `/www/wwwroot/smanben-laravel12`:
   ```bash
   git clone https://github.com/wensputra2026/sekolahlaravel12.git /www/wwwroot/smanben-laravel12
   cd /www/wwwroot/smanben-laravel12
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   ```
3. Hubungkan folder `uploads/` lama dengan **symlink** (atau salin tanpa menghapus aslinya) sehingga foto, dokumen, galeri, dan avatar sekolah tetap utuh 100%:
   ```bash
   rm -rf /www/wwwroot/smanben-laravel12/public/uploads
   ln -s /www/wwwroot/smanben.sch.id/public/uploads /www/wwwroot/smanben-laravel12/public/uploads
   ```
   *(Jika di CI4 folder uploads berada di `/www/wwwroot/smanben.sch.id/uploads`, arahkan symlink ke path tersebut.)*
4. Salin konfigurasi DB ke `/www/wwwroot/smanben-laravel12/.env` (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` sama persis dengan phpMyAdmin), lalu jalankan `php artisan key:generate` dan `php artisan optimize`.
5. Di **aaPanel → Website → `smanben.sch.id` → Site Directory**, cukup ubah Site Path ke `/www/wwwroot/smanben-laravel12` dengan Running Directory `/public` dan aktifkan URL Rewrite `laravel5`. Folder CI4 lama tetap aman tersimpan sebagai cadangan (*zero downtime* & bisa *rollback* dalam 5 detik!).

---

## Build Aplikasi Android (APK) & iOS Untuk Sekolah Anda

- **Android APK Otomatis via GitHub Actions (Tanpa Android Studio):**
  1. Fork/push repo ini ke GitHub sekolah Anda.
  2. Buka **Actions → Build Android APK → Run workflow**.
  3. Isi `base_url` dengan domain HTTPS sekolah Anda (misal `https://sman-anda.sch.id`), `version_code`, dan `version_name`.
  4. Unduh file `.apk` dari **Artifacts**, lalu unggah di **Admin → Utility & Settings → Aplikasi Mobile (APK)**.
  5. Detail lengkap lihat di [mobile-android/README.md](mobile-android/README.md).
- **iOS Native (SwiftUI):**
  - Kode sumber siap buka di Xcode tersedia di folder [mobile-ios/](mobile-ios/README.md).

---

## Lisensi

Dirilis untuk kebutuhan transformasi digital sekolah di Indonesia.
