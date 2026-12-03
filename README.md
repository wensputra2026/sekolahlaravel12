# Sistem Informasi Manajemen & Portal Sekolah Terpadu (Laravel 12)

Aplikasi manajemen sekolah modern berbasis **Laravel 12**, **PHP 8.4+**, **Tailwind CSS v4**, **Alpine.js v3**, **Vite 7**, serta paket **Aplikasi Mobile Native Android (Kotlin)** dan **iOS (SwiftUI)**. Dirancang ringan, aman, modular, dan **siap diinstal di sekolah lain** (SMA/SMK/MA/SMP) di seluruh Indonesia.

> **Panduan Instalasi Langkah-demi-Langkah Lengkap (aaPanel, Ubuntu, Laragon, Rebranding Sekolah Baru, Build APK & Migrasi Aman):** lihat [PANDUAN_INSTALASI.md](PANDUAN_INSTALASI.md).

---

## Ringkasan Fitur Utama

### 1. Website Publik Sekolah (Desain Navy Blue · White · Gold)
- Beranda responsif (HP, Tablet, Desktop): Hero Slider, Sambutan Kepala Sekolah, Statistik Sekolah, Carousel GTK, Berita/Artikel/Pengumuman (6 kartu seimbang), Agenda, Ekstrakurikuler, Fasilitas, Prestasi, Galeri Foto & Video, Direktori GTK/Siswa/Alumni, Polling AJAX, Buku Tamu, dan Statistik Pengunjung.
- **Pusat Unduhan (`/unduhan`)** lengkap dengan ukuran file, tanggal unggah, jumlah unduhan real-time, dan pencarian cepat.
- **PPDB Online (`/ppdb`)** (pendaftaran, cek status seleksi, cetak bukti, gelombang & kuota).
- **Smart Mobile APK Gate (`/buka-aplikasi` & `/download-apk`)**: khusus GTK & Siswa yang mengakses lewat browser HP/Tablet (Android/iOS) diarahkan otomatis membuka APK jika sudah terpasang, atau mengunduh APK jika belum; pengguna Laptop/PC tetap bekerja di web desktop tanpa terganggu.

### 2. Portal Administrator (`/admin`)
- **Master Data:** Mata Pelajaran, Jurusan, Tahun Ajaran, Kelas, Guru Wali, Data GTK, Data Siswa, Alumni, dan Leger Rapor Semester 1–6.
- **Jadwal Pelajaran Cerdas:** Mode Tabel & Grid Mingguan, Auto-Plotting Guru-Mapel-Kelas, Preset Jam Pelajaran, *Live Cek Bentrok*, Salin Jadwal antar Tahun Ajaran, dan Import Excel.
- **Sistem Kunci Arsip Tahun Ajaran (*Archive Lock*):** Tahun ajaran non-aktif otomatis terkunci *read-only* agar data historis aman.
- **Sinkronisasi Dapodik Aman:** Import Excel Dapodik untuk Siswa, GTK, Formulir PTK, dan Alumni dengan **Auto-Arsip Riwayat Pangkat & KGB**.
- **Absensi GPS + Pengenalan Wajah (*Face Recognition*):** Validasi radius koordinat sekolah, *liveness check*, Pendaftaran Wajah Mandiri 1× terkunci, izin luar lokasi, Dinas Luar, dan **Scheduler Pengingat WA Fonnte** otomatis.
- **Manajemen Aplikasi Mobile (APK):** Unggah file `.apk` baru langsung dari *Utility & Settings → Aplikasi Mobile (APK)* lengkap dengan **SHA-256 verification** dan **In-App Auto-Update**.

### 3. Portal GTK & 11 Tugas Tambahan (`/gtk`)
- **Guru / GTK:** Absensi GPS + Wajah, Daftar Wajah Mandiri, Rekap Absensi, Jadwal Mengajar, Jurnal Mengajar KBM, Asesmen & Nilai, Remedial & Pengayaan, Materi LMS, Perangkat Ajar, dan Guru Wali.
- **Multi-Peran Tugas Tambahan:** Kepala Sekolah, Wali Kelas, Kurikulum, Perpustakaan (Scan Barcode + Kartu Anggota + Sirkulasi + Stock Opname), Tata Usaha (Surat Masuk/Keluar, Notulen Rapat, Kartu Pelajar CR80, Masa Kerja, Kelulusan), Sarpras, BK, Humas, Kesiswaan, dan Bendahara BOS.

### 4. Portal Siswa (`/siswa`)
- Absensi GPS & Pengenalan Wajah, Jadwal Pelajaran, Mata Pelajaran, Materi LMS, Informasi Wali Kelas, Cek Kelulusan, SKL, e-Ijazah, dan Profil Siswa.

### 5. Aplikasi Mobile Native Android (`mobile-android/`) & iOS (`mobile-ios/`)
- Antarmuka mobile khusus (`/app`) dengan 4 tab utama (**Beranda**, **Informasi**, **Pesan**, **Profil**) untuk seluruh peran (Admin, GTK + 11 sub-peran, Siswa).
- **Login Permanen & Aman:** Cookie terenkripsi AndroidKeyStore (`AES-256-GCM`), Deep Links (`https://domain-sekolah.sch.id/app` & `smanben://open/...`), Adaptive Icon, dan Auto-Update APK terverifikasi SHA-256.
- **Notifikasi Real-Time:** Foreground polling & background WorkManager + channel prioritas tinggi (`IMPORTANCE_HIGH`).

---

## Spesifikasi Server & VPS

| Komponen | Minimum (≤ 300 User) | Rekomendasi (500–1.500 User) | Optimal (> 1.500 User) |
|---|---|---|---|
| **CPU** | 2 vCPU | 4 vCPU | 6–8 vCPU |
| **RAM** | 2 GB | 4–8 GB | 16 GB |
| **Storage** | 25 GB SSD | 50 GB SSD / NVMe | 100+ GB SSD / NVMe |
| **OS** | Ubuntu 22.04 / 24.04 LTS | Ubuntu 22.04 / 24.04 LTS | Ubuntu 24.04 LTS |
| **Control Panel** | aaPanel / Nginx manual | **aaPanel** (Nginx + PHP-FPM) | aaPanel (Nginx + PHP-FPM) |
| **PHP** | **PHP 8.4+** *(wajib sesuai `composer.json`)* | **PHP 8.4 + OPcache** | **PHP 8.4 + OPcache + JIT** |
| **Database** | MySQL 8.0 / MariaDB 10.6+ | MySQL 8.0 / MariaDB 10.11+ | MySQL 8.0 / MariaDB 11+ |
| **Cache & Session** | Database / File | **Redis** | **Redis** |
| **SSL / HTTPS** | **WAJIB HTTPS** *(syarat Kamera Wajah & GPS)* | Wajib HTTPS (Let's Encrypt) | Wajib HTTPS |

### Ekstensi PHP Wajib
`bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`, serta sangat disarankan `opcache` dan `redis`.

### Pengaturan `php.ini` yang Direkomendasikan
```ini
memory_limit = 512M
upload_max_filesize = 64M
post_max_size = 64M
max_execution_time = 120
max_input_vars = 5000
```

### Kebutuhan Build (Lokal / VPS)
- **Composer 2.x**
- **Node.js 20 LTS** & **NPM 10+** (untuk kompilasi aset Tailwind v4 + Vite 7; hasil build juga sudah tersedia di `public/build` & `public/public-build`)
- **JDK 17 + Android SDK 34** *(hanya jika build APK lokal; jika via GitHub Actions tidak perlu instal apa pun)*

---

## Instalasi Cepat Untuk Sekolah Baru (5 Langkah)

> Untuk panduan detail aaPanel, Laragon Windows, migrasi dari CI4, dan kustomisasi sekolah, baca [PANDUAN_INSTALASI.md](PANDUAN_INSTALASI.md).

### 1. Clone Repository
```bash
git clone https://github.com/wensputra2026/sekolahlaravel12.git /www/wwwroot/domain-sekolah.sch.id
cd /www/wwwroot/domain-sekolah.sch.id
```

### 2. Install Dependensi & Build Aset
```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
```

### 3. Konfigurasi Environment (`.env`)
```bash
cp .env.example .env
php artisan key:generate
```
Edit `.env` dan isi:
- `APP_NAME="Nama Sekolah Anda"`
- `APP_URL=https://domain-sekolah.sch.id`
- `APP_TIMEZONE=Asia/Jakarta` *(atau `Asia/Makassar` / `Asia/Jayapura`)*
- `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`

### 4. Siapkan Database Kosong (143 Tabel) & Data Awal Sekolah
Buat database kosong di phpMyAdmin/MySQL, lalu impor skema kosong (tanpa data pribadi sekolah lain) dan jalankan seeder awal:
```bash
mysql -u user_db -p nama_database_sekolah < database/install/schema_sekolah_kosong.sql
php artisan migrate --force
php artisan db:seed --class=SchoolInstallSeeder
```
> **Login Administrator Perdana (dari `SchoolInstallSeeder`):**
> - URL Login: `https://domain-sekolah.sch.id/signin`
> - Email: `admin@sekolah.sch.id`
> - Password: `AdminSekolah#2026` *(**WAJIB segera ubah password** di menu Profil setelah login pertama!)*
>
> Setelah login, buka **Admin → Profil Sekolah / Utility & Settings** untuk mengisi Nama Sekolah, NPSN, Logo, Alamat, Visi-Misi, dan Koordinat GPS Absensi.

### 5. Permission Folder, Nginx (`/public`), SSL & Cron
```bash
mkdir -p public/uploads/apk public/uploads/albums public/uploads/downloads public/uploads/gallery public/uploads/images public/uploads/sliders
chown -R www:www storage bootstrap/cache public/uploads
chmod -R 775 storage bootstrap/cache public/uploads

php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
- Arahkan **Document Root / Running Directory** Nginx ke `/public` dengan URL Rewrite Laravel (`try_files $uri $uri/ /index.php?$query_string;`).
- Aktifkan **SSL (Let's Encrypt)** + **Force HTTPS**.
- Tambahkan Cron Scheduler (setiap menit):
  ```cron
  * * * * * cd /www/wwwroot/domain-sekolah.sch.id && /www/server/php/84/bin/php artisan schedule:run >> /dev/null 2>&1
  ```

---

## Build Aplikasi Android (APK) & iOS Untuk Sekolah Anda

### Android APK Otomatis via GitHub Actions (Tanpa Android Studio)
1. Fork / push repository ini ke akun GitHub sekolah Anda.
2. Buka **Actions → Build Android APK → Run workflow**.
3. Isi parameter:
   - `base_url`: `https://domain-sekolah.sch.id`
   - `version_code`: `1` *(naikkan jadi `2`, `3`, dst. setiap merilis pembaruan APK)*
   - `version_name`: `1.0.0`
4. Unduh file `.apk` dari **Artifacts**, lalu unggah di **Admin → Utility & Settings → Aplikasi Mobile (APK)** dan samakan angka **Version Code** & **Version Name**.
5. Panduan lengkap signing keystore & kustomisasi nama/ikon APK tersedia di [mobile-android/README.md](mobile-android/README.md) dan [PANDUAN_INSTALASI.md](PANDUAN_INSTALASI.md).

### iOS Native (SwiftUI)
- Kode sumber siap buka di Xcode tersedia di [mobile-ios/README.md](mobile-ios/README.md).

---

## Lisensi

Dirilis untuk kebutuhan transformasi digital sekolah di Indonesia.
