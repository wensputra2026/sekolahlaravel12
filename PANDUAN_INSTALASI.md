# Panduan Lengkap Instalasi, Migrasi Aman & Kustomisasi Multi-Sekolah

Dokumen ini adalah panduan teknis lengkap untuk memasang **Sistem Informasi Manajemen & Portal Sekolah Terpadu (Laravel 12 + Mobile Android/iOS)** di sekolah baru, di server lokal (Laragon), maupun melakukan migrasi aman di VPS **aaPanel** tanpa mengganggu database phpMyAdmin, folder `uploads`, ataupun folder aplikasi lainnya.

---

## Daftar Isi
1. [Spesifikasi Hardware & Software](#1-spesifikasi-hardware--software)
2. [Instalasi Sekolah Baru di VPS aaPanel (Dari Nol)](#2-instalasi-sekolah-baru-di-vps-aapanel-dari-nol)
3. [Instalasi Lokal di Windows (Laragon)](#3-instalasi-lokal-di-windows-laragon)
4. [Migrasi / Update Aman di VPS Tanpa Mengganggu DB, Uploads & App Lain](#4-migrasi--update-aman-di-vps-tanpa-mengganggu-db-uploads--app-lain)
5. [Checklist Rebranding & Pengaturan Awal Sekolah Baru](#5-checklist-rebranding--pengaturan-awal-sekolah-baru)
6. [Build Aplikasi Mobile Android (APK) & iOS Untuk Sekolah Anda](#6-build-aplikasi-mobile-android-apk--ios-untuk-sekolah-anda)
7. [Optimasi Performa VPS (OPcache, JIT, Redis & Cron)](#7-optimasi-performa-vps-opcache-jit-redis--cron)
8. [Troubleshooting Masalah Umum](#8-troubleshooting-masalah-umum)

---

## 1. Spesifikasi Hardware & Software

### A. Spesifikasi VPS / Server
| Skala Pengguna | CPU | RAM | Disk SSD/NVMe | Bandwidth |
|---|---|---|---|---|
| Sekolah Kecil (≤ 300 user) | 2 vCPU | 2 GB | 25 GB | 1 TB/bulan |
| Sekolah Menengah (500–1.500 user) | 4 vCPU | 4–8 GB | 50 GB | 2+ TB/bulan |
| Sekolah Besar (> 1.500 user / Ujian serentak) | 6–8 vCPU | 16 GB | 100+ GB | Unlimited / 4+ TB |

### B. Software & Versi Wajib
- **OS Server**: Ubuntu 22.04 LTS / Ubuntu 24.04 LTS / Debian 12
- **Web Server**: Nginx 1.24+ (direkomendasikan) atau Apache 2.4+
- **PHP**: **PHP 8.4+** *(wajib karena `composer.json` mensyaratkan `"php": "^8.4"`)*
  - Ekstensi wajib: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`
  - Ekstensi performa (sangat disarankan): `opcache`, `redis`
  - Fungsi PHP yang **tidak boleh diblokir** di aaPanel (`disable_functions`): `proc_open`, `putenv`, `symlink` *(hapus dari daftar blokir di aaPanel → App Store → PHP 8.4 → Disabled functions jika ingin menjalankan Composer/Artisan)*
- **Database**: MySQL 8.0+ atau MariaDB 10.6+ (UTF8MB4)
- **Composer**: 2.6+
- **Node.js**: 20 LTS + NPM 10+ *(diperlukan bila mengubah tampilan CSS/JS)*
- **SSL / HTTPS**: **Wajib aktif** (Let's Encrypt gratis di aaPanel) karena browser HP & Android mewajibkan HTTPS untuk akses **Kamera Pengenalan Wajah** dan **GPS Absensi**.

### C. Rekomendasi Konfigurasi `php.ini`
```ini
memory_limit = 512M
upload_max_filesize = 64M
post_max_size = 64M
max_execution_time = 120
max_input_vars = 5000
```

---

## 2. Instalasi Sekolah Baru di VPS aaPanel (Dari Nol)

### Langkah 1 — Siapkan Lingkungan aaPanel
1. Instal **Nginx**, **PHP 8.4**, **MySQL 8.0 / MariaDB 10.11**, **phpMyAdmin**, dan **Redis** melalui **aaPanel → App Store**.
2. Buka **App Store → PHP 8.4 → Install extensions** → instal `fileinfo`, `opcache`, dan `redis`.
3. Buka **App Store → PHP 8.4 → Disabled functions** → hapus `proc_open`, `putenv`, dan `symlink`.

### Langkah 2 — Buat Website & Database Kosong
1. Buka **Website → Add Site**:
   - Domain: `domain-sekolah.sch.id`
   - Database: pilih **MySQL**, catat **Nama Database**, **Username**, dan **Password**.
   - PHP Version: pilih **PHP-84**.
2. Hapus file bawaan aaPanel (`index.html`, `404.html`, `.htaccess`, `.user.ini`) di folder `/www/wwwroot/domain-sekolah.sch.id` (gunakan `chattr -i .user.ini && rm -f .user.ini` bila terkunci).

### Langkah 3 — Clone Repository & Install Dependensi
Buka **aaPanel → Terminal**:
```bash
cd /www/wwwroot
rm -rf domain-sekolah.sch.id/*
git clone https://github.com/wensputra2026/sekolahlaravel12.git /www/wwwroot/domain-sekolah.sch.id
cd /www/wwwroot/domain-sekolah.sch.id

/www/server/php/84/bin/php $(which composer) install --no-dev --optimize-autoloader
```
*(Aset CSS/JS hasil build sudah termasuk di `public/build` & `public/public-build`. Jika Node.js 20 terpasang, Anda juga dapat menjalankan `npm ci && npm run build`.)*

### Langkah 4 — Atur File `.env`
```bash
cp .env.example .env
/www/server/php/84/bin/php artisan key:generate
nano .env
```
Sesuaikan nilai berikut di `.env`:
```env
APP_NAME="SMA Negeri Contoh"
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Asia/Makassar
APP_URL=https://domain-sekolah.sch.id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_db_anda
DB_USERNAME=user_db_anda
DB_PASSWORD=password_db_anda

# Jika Redis terpasang di aaPanel:
SESSION_DRIVER=redis
CACHE_STORE=redis
```

### Langkah 5 — Impor Skema Database Kosong (143 Tabel) & Data Awal
File `database/install/schema_sekolah_kosong.sql` berisi struktur **143 tabel bersih tanpa data pribadi sekolah lain**:
```bash
mysql -u user_db_anda -p nama_db_anda < database/install/schema_sekolah_kosong.sql
/www/server/php/84/bin/php artisan migrate --force
/www/server/php/84/bin/php artisan db:seed --class=SchoolInstallSeeder
```
*(Bisa juga mengimpor `database/install/schema_sekolah_kosong.sql` melalui menu **Import** di phpMyAdmin.)*

> **Akun Admin Awal (`SchoolInstallSeeder`)**:
> - URL Login: `https://domain-sekolah.sch.id/signin`
> - Email: `admin@sekolah.sch.id`
> - Password: `AdminSekolah#2026`
> - **WAJIB segera ganti email & password Admin setelah login pertama!**

### Langkah 6 — Permission Folder, Running Directory & SSL
```bash
mkdir -p public/uploads/apk public/uploads/albums public/uploads/downloads public/uploads/gallery public/uploads/images public/uploads/sliders
chown -R www:www storage bootstrap/cache public/uploads
chmod -R 775 storage bootstrap/cache public/uploads

/www/server/php/84/bin/php artisan optimize:clear
/www/server/php/84/bin/php artisan config:cache
/www/server/php/84/bin/php artisan route:cache
/www/server/php/84/bin/php artisan view:cache
```
Lalu di **aaPanel → Website → `domain-sekolah.sch.id` → Settings**:
1. **Site directory → Running directory**: pilih **`/public`**, matikan centang **Anti-XSS attack (open_basedir)** jika memakai symlink `uploads`.
2. **URL rewrite**: pilih template **`laravel5`** → Save:
   ```nginx
   location / {
       try_files $uri $uri/ /index.php?$query_string;
   }
   ```
3. **SSL → Let's Encrypt**: centang domain → **Apply** → aktifkan **Force HTTPS**.

---

## 3. Instalasi Lokal di Windows (Laragon)

1. Pasang **Laragon** dengan **PHP 8.4.x**, **MySQL 8.0**, **Node.js 20 LTS**, dan **Composer 2**.
2. Clone ke `C:\laragon\www\sekolah-laravel12`:
   ```powershell
   git clone https://github.com/wensputra2026/sekolahlaravel12.git C:\laragon\www\sekolah-laravel12
   cd C:\laragon\www\sekolah-laravel12
   composer install
   npm install
   npm run build
   copy .env.example .env
   php artisan key:generate
   ```
3. Buat database MySQL kosong lewat phpMyAdmin/HeidiSQL, impor `database/install/schema_sekolah_kosong.sql`, atur `.env`, lalu jalankan:
   ```powershell
   php artisan migrate --force
   php artisan db:seed --class=SchoolInstallSeeder
   php artisan serve
   ```
4. Buka `http://127.0.0.1:8000` (atau `http://sekolah-laravel12.test` di Laragon).

---

## 4. Migrasi / Update Aman di VPS Tanpa Mengganggu DB, Uploads & App Lain

Prosedur ini dirancang khusus untuk server yang **sudah memiliki database aktif di phpMyAdmin**, **folder `uploads` berisi foto/dokumen**, dan **folder aplikasi lain** di `/www/wwwroot/`:

### A. Prinsip Keamanan Wajib
1. **JANGAN PERNAH** menjalankan `php artisan migrate:fresh`, `migrate:reset`, atau `db:wipe`.
2. **JANGAN PERNAH** menghapus folder `uploads` lama (selalu gunakan symlink atau pertahankan folder asli).
3. **JANGAN PERNAH** menimpa atau menghapus folder sub-aplikasi lain (misal `/ppdb`, `/cbt`, `/erapor`, `/elearning`, dll.).

### B. Pola Deployment Zero-Risk (Folder Paralel + Symlink `uploads`)
Jika folder aktif saat ini adalah `/www/wwwroot/smanben.sch.id` (yang berisi `uploads/` dan mungkin folder aplikasi lain):

1. **Inspeksi dulu (Read-Only)**:
   ```bash
   ls -la /www/wwwroot/smanben.sch.id
   ```
2. **Jika ingin menaruh Laravel 12 di folder terpisah yang 100% aman** (direkomendasikan — zero downtime, folder lama & app lain tidak tersentuh):
   ```bash
   git clone https://github.com/wensputra2026/sekolahlaravel12.git /www/wwwroot/smanben-laravel12
   cd /www/wwwroot/smanben-laravel12
   /www/server/php/84/bin/php $(which composer) install --no-dev --optimize-autoloader
   cp .env.example .env
   /www/server/php/84/bin/php artisan key:generate
   # Isi DB_DATABASE, DB_USERNAME, DB_PASSWORD sesuai phpMyAdmin yang sudah ada!

   # Hubungkan folder uploads ASLI via symlink tanpa menghapus/memindahkan aslinya:
   rm -rf public/uploads
   ln -s /www/wwwroot/smanben.sch.id/uploads public/uploads

   # Jalankan HANYA migrasi tambahan yang aman (tidak menghapus tabel/data):
   /www/server/php/84/bin/php artisan migrate --path=database/migrations/2026_12_02_000001_create_kelulusan_siswa_table.php --force
   /www/server/php/84/bin/php artisan migrate --path=database/migrations/2026_12_02_000002_add_face_recognition_columns.php --force

   chown -R www:www storage bootstrap/cache
   /www/server/php/84/bin/php artisan optimize:clear
   /www/server/php/84/bin/php artisan config:cache
   /www/server/php/84/bin/php artisan route:cache
   /www/server/php/84/bin/php artisan view:cache
   ```
   Lalu di **aaPanel → Website → `smanben.sch.id` → Site Directory**, arahkan Site Path ke `/www/wwwroot/smanben-laravel12` dengan Running Directory `/public`.

3. **Atau jika Laravel 12 sudah berjalan langsung di dalam `/www/wwwroot/smanben.sch.id`** (update rutin via Git):
   - Folder `/public/uploads` sudah dikecualikan di `.gitignore`, sehingga `git pull` tidak menghapus `uploads`.
   - Untuk keamanan ekstra terhadap folder aplikasi lain yang tidak terlacak Git, gunakan `git fetch` + `git reset --hard origin/main` (**JANGAN** jalankan `git clean -fd`, karena `git clean` akan menghapus file/folder untracked seperti sub-aplikasi lain!).
   - Selalu cek ulang symlink/folder `uploads` setelah pull:
     ```bash
     ls -la public/uploads
     ```

---

## 5. Checklist Rebranding & Pengaturan Awal Sekolah Baru

Setelah login sebagai Administrator (`/signin`), selesaikan checklist berikut:
1. **Profil & Identitas Sekolah** (`Admin → Profil Sekolah`):
   - Nama Sekolah, NPSN, Alamat, Email, Telepon, Website, Visi & Misi.
   - Unggah **Logo Sekolah**, **Favicon**, **Nama & NIP Kepala Sekolah**, serta **Tanda Tangan Kepala Sekolah**.
2. **Tahun Ajaran Aktif** (`Admin → Master Data → Tahun Ajaran`):
   - Pastikan hanya **1 Tahun Ajaran** berstatus **Aktif**.
3. **Pengaturan Absensi GPS & Wajah** (`Admin → Absensi → Pengaturan`):
   - Masukkan **Latitude & Longitude** lokasi sekolah dari Google Maps dan radius meter (mis. `100` m).
   - Opsional: isi **Token Fonnte** & **Target Grup WA** untuk pengingat jadwal & absensi otomatis.
4. **Import Data Master**:
   - Masukkan Jurusan, Kelas, Mata Pelajaran, lalu import **Data GTK** & **Data Siswa** dari Excel Dapodik.
5. **Menu & Konten Publik**:
   - Tambahkan Slider Beranda, Sambutan Kepala Sekolah, Berita/Pengumuman perdana, dan atur PPDB jika sedang dibuka.

---

## 6. Build Aplikasi Mobile Android (APK) & iOS Untuk Sekolah Anda

### Android (Kotlin — `mobile-android/`)
1. **Ganti Identitas Aplikasi untuk Sekolah Anda** *(jika ingin terpisah di Play Store / HP siswa)*:
   - `mobile-android/app/build.gradle.kts`: ubah `applicationId` (mis. `com.smancontoh.portal`), `appBaseUrl` (domain HTTPS sekolah), `appVersionCode`, dan `appVersionName`.
   - `mobile-android/app/src/main/res/values/strings.xml`: ubah `app_name` & subtitle sekolah.
   - `mobile-android/app/src/main/AndroidManifest.xml`: sesuaikan `android:host` deep link ke domain sekolah Anda.
   - Ganti logo pada `mobile-android/app/src/main/res/drawable/` dengan logo sekolah Anda.
2. **Build Cloud Otomatis (GitHub Actions — tanpa Android Studio)**:
   - Buka tab **Actions → Build Android APK → Run workflow**, isi `base_url`, `version_code`, dan `version_name`.
   - Unduh file `.apk` dari **Artifacts** dan unggah di **Admin → Utility & Settings → tab Aplikasi Mobile (APK)**.
   - Pastikan nilai **Version Name** & **Version Code** di Admin sama persis dengan yang di-build agar **Auto-Update** berjalan akurat.

### iOS (SwiftUI — `mobile-ios/`)
- Buka panduan [mobile-ios/README.md](mobile-ios/README.md) untuk kompilasi menggunakan Xcode di macOS.

---

## 7. Optimasi Performa VPS (OPcache, JIT, Redis & Cron)

### OPcache + JIT (`php.ini` PHP 8.4)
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
> Setelah update kode saat `validate_timestamps=0`, selalu reload PHP-FPM (`systemctl reload php-fpm-84` atau klik **Reload** di aaPanel).

### Cron Job Scheduler Laravel (Wajib untuk Pengingat WA & Jadwal)
Tambahkan di **aaPanel → Cron → Add Task (Shell Script, setiap 1 menit)**:
```bash
cd /www/wwwroot/domain-sekolah.sch.id && /www/server/php/84/bin/php artisan schedule:run >> /dev/null 2>&1
```

---

## 8. Troubleshooting Masalah Umum

| Masalah | Penyebab | Solusi |
|---|---|---|
| `Your Composer dependencies require PHP >= 8.4.0` | CLI `php` masih mengarah ke PHP 8.2/8.3 | Jalankan dengan path penuh PHP 8.4: `/www/server/php/84/bin/php` |
| Foto / Logo tidak muncul setelah update Git | Symlink `public/uploads` belum dibuat atau terblokir `open_basedir` | Cek `ls -la public/uploads`, matikan `open_basedir` di aaPanel, hapus `.user.ini` di `public/` |
| Kamera Wajah / GPS tidak bisa diakses | Website masih HTTP atau sertifikat SSL belum valid | Aktifkan SSL Let's Encrypt + Force HTTPS di aaPanel |
| Error `500` saat upload/simpan | Izin folder `storage/` atau `bootstrap/cache/` milik `root` | Jalankan `chown -R www:www storage bootstrap/cache public/uploads` |
| `git fetch` meminta Username/Password di VPS | Repository GitHub berstatus **Private** | Ubah repo ke **Public** (untuk sekolah lain) atau gunakan GitHub Personal Access Token (PAT) |

---

## 9. Matriks Penanggung Jawab Multi-Peran (Anti Tumpang Tindih)

Agar sekolah baru tidak bingung ketika beberapa modul bisa diakses lintas peran (misalnya Rekap Absensi dan Kelulusan), gunakan pembagian tanggung jawab (*RACI*) berikut sebagai standar operasional:

| Modul / Proses | Penanggung Jawab Utama (Owner) | Akses Pendukung / Monitoring | Catatan Alur Kerja |
|---|---|---|---|
| **Master Dapodik, Tahun Ajaran, Pengguna, Utility & Backup Cloud** | **Administrator / Operator** | Kepala Sekolah (Read-only) | Hanya Admin yang mengganti Tahun Ajaran Aktif dan mengelola Backup/APK. |
| **Jadwal Pelajaran, Guru-Mapel & Verifikasi Perangkat Ajar** | **Wakasek Kurikulum** | Admin (Cadangan), Kepala Sekolah (Supervisi) | Kurikulum menyusun jadwal & memvalidasi perangkat ajar guru. |
| **Absensi Mandiri, Jurnal KBM, Materi LMS & Asesmen** | **Guru Mata Pelajaran (GTK)** | Wali Kelas, Kepala Sekolah | Guru wajib absen via APK/Web dan mengisi jurnal setelah KBM. |
| **Absensi Kolektif Kelas, Daftar Wajah Siswa & Leger Rapor** | **Wali Kelas** | Admin, TU (Cetak/Rekap) | Wali Kelas mengonfirmasi izin/sakit siswa di kelas binaannya. |
| **Surat Masuk/Keluar, Kartu Pelajar CR80, Masa Kerja & Kelulusan** | **Tata Usaha (TU)** | Admin (Finalisasi), Wali Kelas XII | TU mengelola administrasi surat, SKL, e-Ijazah, dan rekap kehadiran sekolah. |
| **Katalog Buku, Sirkulasi Barcode & Stock Opname** | **Perpustakaan** | Admin | Mandiri di portal Perpustakaan (scan barcode kamera HP/scanner). |
| **Konseling, Pelanggaran & Pembinaan Siswa** | **Guru BK & Kesiswaan** | Wali Kelas, Kepala Sekolah | BK fokus pada layanan konseling; Kesiswaan pada ekstrakurikuler & prestasi. |
| **Inventaris Tanah, Ruang & Alat** | **Wakasek Sarpras** | Kepala Sekolah, Admin | Pemutakhiran aset ruangan & fasilitas sekolah. |
| **Anggaran & Realisasi Dana BOS** | **Bendahara BOS** | Kepala Sekolah (Approval) | Pencatatan penerimaan & belanja BOS terpisah per tahun ajaran. |
| **Analitik Kehadiran, Kepatuhan Jurnal & Supervisi** | **Kepala Sekolah** | Admin | Memantau dashboard eksekutif (`/gtk/kepala-sekolah`) & menyetujui program kerja. |

