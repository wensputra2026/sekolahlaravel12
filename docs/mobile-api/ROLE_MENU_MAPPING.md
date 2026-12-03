# ROLE & MENU MAPPING — SMAN BENLUTU MOBILE

> **Sumber Kebenaran (Source of Truth):** `app/Models/User.php`, `resources/views/layouts/partials/sidebar/{admin,gtk,roles,siswa}.blade.php`, `app/Services/MobileMenuRegistry.php`, `routes/{admin,gtk,siswa,web}.php`.  
> **Aturan Mutlak:** Hanya memetakan role yang **benar-benar ada di source code Laravel**. Tidak ada role fiktif yang ditambahkan.

---

## 1. Daftar Resmi Role di Sistem Laravel (13 Role Kanonis)

Berdasarkan `app/Models/User.php` (`normalizeRoleSlug()`, `isAdmin()`, `isSuperAdmin()`, `isOperator()`, `isGtk()`, `isSiswa()`, `getAvailableRoles()`):

| No | Role Kanonis (Slug) | Alias / Sub-Tipe di DB | Sumber Penentuan Role | Status Akses `/app` Saat Ini |
|---|---|---|---|---|
| 1 | `admin` | `superadmin`, `operator` (`users.role`) | Kolom `users.role` | **Ditolak / Redirect ke `/admin/dashboard`** (`MobilePortalController` L20, 39, 57, 108, 123) |
| 2 | `kepala-sekolah` | `kepala_sekolah`, `kepsek` | `gtk_tugas` + `tugas_tambahan` | Aktif di `/app` |
| 3 | `gtk` | `guru`, `pegawai` | Kolom `users.role` + `users.id_gtk` | Aktif di `/app` |
| 4 | `wali-kelas` | `wali_kelas`, `walikelas` | `kelas.wali_kelas_id` atau `gtk_tugas` | Aktif di `/app` |
| 5 | `kurikulum` | `waka_kurikulum` | `gtk_tugas` + `tugas_tambahan` | Aktif di `/app` |
| 6 | `perpustakaan` | `pustakawan` | `gtk_tugas` + `tugas_tambahan` | Aktif di `/app` |
| 7 | `tata-usaha` | `tata_usaha`, `tu` | `gtk_tugas` + `tugas_tambahan` | Aktif di `/app` |
| 8 | `kesiswaan` | `waka_kesiswaan` | `gtk_tugas` + `tugas_tambahan` | Aktif di `/app` |
| 9 | `humas` | `waka_humas` | `gtk_tugas` + `tugas_tambahan` | Aktif di `/app` |
| 10 | `sarpras` | `waka_sarpras` | `gtk_tugas` + `tugas_tambahan` | Aktif di `/app` |
| 11 | `bk` | `bimbingan_konseling` | `gtk_tugas` + `tugas_tambahan` | Aktif di `/app` |
| 12 | `bendahara-bos` | `bendahara_bos`, `bos` | `gtk_tugas` + `tugas_tambahan` | Aktif di `/app` |
| 13 | `siswa` | `peserta_didik` | Kolom `users.role` + `users.id_siswa` | Aktif di `/app` |

> **Catatan Multi-Role GTK:** Satu akun GTK dapat memiliki beberapa peran sekaligus (misalnya `gtk` + `wali-kelas` + `kurikulum`). Pergantian peran dilakukan lewat `/switch-role/{role}` dan disimpan di `session('current_role')` + cookie `smanben_last_role`.  
> **Temuan Bug Deteksi Multi-Role (`User.php` L361):** `getAvailableRoles()` memeriksa `Schema::hasTable('school_years')` (bukan `tahun_ajaran`), sehingga perlu diselaraskan pada Fase 5 agar filter tugas tambahan per tahun ajaran aktif akurat 100%.

---

## 2. Pemetaan Menu Detail: Web Sidebar vs Mobile `/app` per Role

### 2.1 Super Admin / Admin / Operator (`admin`)

| Modul Web (`sidebar/admin.blade.php`) | Route Web | Status di Mobile `/app` Saat Ini | Rekomendasi Mobile Fase 2 |
|---|---|---|---|
| Dashboard Admin | `/admin/dashboard` | Redirect penuh ke web | **Executive Mobile Dashboard Admin** (ringkasan statistik harian, izin pending, permintaan perubahan data, status server/APK) + tombol cepat ke Panel Web Lengkap |
| Master Data (Tahun Ajaran, Jurusan, Mapel, Kelas, Guru Wali, GTK, Siswa, Jadwal, Alumni, Referensi, Tugas Tambahan) | `/admin/master/*` | Belum di `MobileMenuRegistry` | Shortcut utama (Data GTK, Data Siswa, Tahun Ajaran, Jadwal) di `/app/menu` |
| Akademik & KBM (Dashboard Akademik, Jurnal, Asesmen, Remedial, Materi LMS, Kurikulum, Kelulusan XII, 8 Standar Pendidikan) | `/admin/akademik/*`, `/admin/jurnal`, `/admin/kurikulum`, `/admin/kelulusan`, `/admin/monitoring` | Belum di `MobileMenuRegistry` | Shortcut monitoring & kelulusan di `/app/menu` |
| PPDB Online (Pendaftar, Pengaturan PPDB) | `/admin/ppdb`, `/admin/ppdb/settings` | Belum di `MobileMenuRegistry` | Shortcut PPDB di `/app/menu` |
| Absensi & Kehadiran (Pengaturan Lokasi, Pendaftaran Wajah, Log Absensi) | `/admin/absensi/settings`, `/admin/absensi/wajah`, `/admin/absensi/logs` | Belum di `MobileMenuRegistry` | **Prioritas Tinggi di Home Grid Admin** (Log & Konfirmasi Absen, Daftar Wajah) |
| Website & Interaksi (Publikasi 13 submenu, Media & Galeri 4 submenu, Profil Sekolah, Buku Tamu, Pesan Kontak, Permintaan Perubahan Data) | `/admin/post`, `/admin/agenda`, `/admin/perubahan_data`, `/admin/kontak`, dll. | Belum di `MobileMenuRegistry` | Shortcut Permintaan Data, Pengumuman/Post, Pesan Kontak |
| Sistem & Akun (Manajemen Pengguna 4 submenu, Riwayat Aktivitas 2 submenu, Sinkronisasi Dapodik, Utility & Settings + Mobile APK, Backup & Restore, Profil Akun) | `/admin/users/*`, `/admin/activity*`, `/admin/utility`, `/admin/backup` | Belum di `MobileMenuRegistry` | Shortcut Manajemen Pengguna, Utility & Rilis APK, Log Aktivitas |

> **Keputusan yang Perlu Konfirmasi User sebelum Fase 2:** Saat ini Admin di-redirect dari `/app` ke `/admin/dashboard`. Karena Master Task mencantumkan **Super Admin / Admin** sebagai target pengguna mobile, rencana Fase 2 akan memberikan **Dashboard Mobile Admin** di `/app` dengan tombol 1-klik "Buka Panel Web Admin Lengkap" (tanpa mengubah atau merusak `/admin/dashboard` sedikit pun).

---

### 2.2 Kepala Sekolah (`kepala-sekolah`)

| Menu Web (`sidebar/roles.blade.php` L1–16) | Route Web | Status di Mobile `/app` (`MobileMenuRegistry` L178–187) | Celah / Gap |
|---|---|---|---|
| Dashboard KS | `/gtk/kepala-sekolah` | Ada (`Dashboard`) | Perlu KPI ringkas (kehadiran GTK/Siswa hari ini, dokumen menunggu validasi) langsung di Beranda `/app` |
| Supervisi Akademik | `/gtk/kepala-sekolah/supervisi-akademik` | Ada (`Supervisi`) | Sesuai |
| Validasi Dokumen | `/gtk/kepala-sekolah/validasi-dokumen` | Ada (`Validasi Dok.`) | Perlu badge jumlah dokumen pending |
| Laporan Kinerja | `/gtk/kepala-sekolah/laporan-kinerja` | Ada (`Lap. Kinerja`) | Sesuai |
| Monitoring Absensi | `/gtk/kepala-sekolah/monitoring-absensi` | Ada (`Mon. Absensi`) | Sesuai |
| Monitoring Jurnal | `/gtk/kepala-sekolah/monitoring-jurnal` | Ada (`Mon. Jurnal`) | Sesuai |
| **8 Standar Pendidikan** | `/admin/monitoring` | **TIDAK ADA di Mobile** | **Wajib ditambahkan** ke `MobileMenuRegistry` |
| Layanan Pribadi GTK (Absensi, Jurnal) | `/gtk/absensi`, `/gtk/jurnal` | Ada | Sesuai |

---

### 2.3 Guru / GTK (`gtk`)

| Menu Web (`sidebar/gtk.blade.php`) | Route Web | Status di Mobile `/app` (`MobileMenuRegistry` L35–45, 85–101) | Celah / Gap |
|---|---|---|---|
| Dashboard GTK | `/gtk/dashboard` | Tergantikan oleh Beranda `/app` + link web di Profil | Perlu widget **Jadwal Mengajar Hari Ini** & status **Absen Masuk + Pulang** langsung di Beranda `/app` |
| Absensi Mandiri (GPS + Wajah) | `/gtk/absensi` | Ada (`Absensi`) | Sesuai (perlu perbaikan Rekam Wajah di Fase 5) |
| Rekap Absensi | `/gtk/absensi/rekap` | Ada di `/app/menu` | Sesuai |
| Daftar Wajah Mandiri | `/gtk/wajah-mandiri` | Ada di `/app/menu`, banner Beranda & Profil | Perlu perbaikan lifecycle video kamera & migrasi DB |
| Jadwal Mengajar | `/gtk/jadwal` | Ada (`Jadwal`) | Sesuai |
| Jurnal Mengajar | `/gtk/jurnal` | Ada (`Jurnal Guru`) | Sesuai |
| Asesmen & Nilai | `/gtk/asesmen` | Ada (`Asesmen & Nilai`) | Sesuai |
| Perangkat Ajar | `/gtk/perangkat` | Ada (`Perangkat Ajar`) | Sesuai |
| Materi LMS | `/gtk/materi` | Ada (`Materi LMS`) | Sesuai |
| Remedial & Pengayaan | `/gtk/remedial` | Ada (`Remedial`) | Sesuai |
| Guru Wali (Perwalian) | `/gtk/guru-wali` | Ada (`Guru Wali`) | Sesuai |
| Publikasi (Blog, Agenda, Kategori, Tag, Komentar) | `/gtk/blog`, `/gtk/agenda`, dll. | Hanya `Publikasi Blog` di `/app/menu` | Submenu `Agenda`, `Komentar` dapat ditambahkan di grup Publikasi `/app/menu` |
| Profil GTK | `/gtk/profile` | Ada via tab Profil → Ubah Profil | Sesuai |

---

### 2.4 Wali Kelas (`wali-kelas`)

| Menu Web (`sidebar/roles.blade.php` L18–35) | Route Web | Status di Mobile `/app` (`MobileMenuRegistry` L145–155) | Celah / Gap |
|---|---|---|---|
| Data Siswa Kelas | `/gtk/wali-kelas` | Ada (`Siswa Kelas`) | Sesuai |
| Guru Pengajar | `/gtk/wali-kelas/guru` | Ada (`Guru Pengajar`) | Sesuai |
| Absensi Kolektif | `/gtk/wali-kelas/absensi` | Ada (`Absen Kolektif`) | Sesuai |
| Monitoring Harian | `/gtk/wali-kelas/rekap-harian` | Ada (`Rekap Harian`) | Sesuai |
| Pendaftaran Wajah Siswa | `/gtk/wali-kelas/wajah` | Ada (`Daftar Wajah`) | Perlu perbaikan modul face enrollment |
| Leger Nilai | `/gtk/wali-kelas/leger` | Ada (`Leger Nilai`) | Sesuai |
| Leger Rapor (Sm 1–6) | `/gtk/wali-kelas/leger-rapor` | Ada (`Leger Rapor`) | Sesuai |
| Riwayat Pengajuan Perubahan Data | `/gtk/wali-kelas/riwayat-perubahan` | Ada di `/app/menu` (`Riwayat Data`) | **Bug terdeteksi di log:** `req_perubahan.blade.php` error `Undefined property: stdClass::$nama_ayah` |

---

### 2.5 Kurikulum (`kurikulum`)

| Menu Web (`sidebar/roles.blade.php` L37–52) | Route Web | Status di Mobile `/app` (`MobileMenuRegistry` L188–197) | Celah / Gap |
|---|---|---|---|
| Dashboard Overview | `/gtk/kurikulum` | Ada (`Dashboard`) | Sesuai |
| PK Kurikulum | `/gtk/kurikulum/perencanaan/pk` (alias `/gtk/kurikulum/pk`) | Ada (`Perencanaan PK`) | Route keduanya aktif |
| Dokumen KTSP | `/gtk/kurikulum/perencanaan/dokumen` (alias `/gtk/kurikulum/dokumen`) | Ada (`Dok. Kurikulum`) | Route keduanya aktif |
| **Mata Pelajaran** | `/admin/master/mata_pelajaran` | **TIDAK ADA di Mobile** | **Perlu ditambahkan** di `/app/menu` |
| Verifikasi Perangkat | `/gtk/kurikulum/verifikasi_perangkat` | Ada (`Verif. Perangkat`) | Perlu badge jumlah perangkat pending di dashboard |
| Monitoring Jurnal | `/gtk/kurikulum/jurnal` | Ada (`Jurnal KBM`) | Sesuai |
| 8 Standar Pendidikan | `/admin/monitoring` (alias `/gtk/kurikulum/monitoring`) | Ada (`Monitoring`) | Sesuai |

---

### 2.6 Perpustakaan (`perpustakaan`)

| Menu Web (`sidebar/roles.blade.php` L54–89) | Route Web | Status di Mobile `/app` (`MobileMenuRegistry` L156–166) | Celah / Gap |
|---|---|---|---|
| Dashboard | `/gtk/perpustakaan` | Ada (`Dashboard Perpus`) | Sesuai |
| Scan Cepat (Barcode) | `/gtk/perpustakaan/scan` | Ada (`Scan Barcode`) | Sangat strategis untuk kamera mobile |
| Data Buku | `/gtk/perpustakaan/buku` | Ada (`Katalog Buku`) | Sesuai |
| **Kategori Buku** | `/gtk/perpustakaan/kategori` | **TIDAK ADA di Mobile** | Tambahkan di `/app/menu` |
| Anggota | `/gtk/perpustakaan/anggota` | Ada (`Anggota`) | Sesuai |
| Peminjaman | `/gtk/perpustakaan/pinjam` | Ada (`Peminjaman`) | Sesuai |
| Pengembalian | `/gtk/perpustakaan/kembali` | Ada (`Pengembalian`) | Sesuai |
| Stock Opname | `/gtk/perpustakaan/stock-opname` | Ada (`Stock Opname`) | Sesuai |
| **Serial Control** | `/gtk/perpustakaan/serial-control` | **TIDAK ADA di Mobile** | Tambahkan di `/app/menu` |
| Laporan | `/gtk/perpustakaan/laporan` | Ada di `/app/menu` (`Laporan Perpus`) | Sesuai |
| **Pengaturan Perpus** | `/gtk/perpustakaan/pengaturan` | **TIDAK ADA di Mobile** | Tambahkan di `/app/menu` |

---

### 2.7 Tata Usaha (`tata-usaha`)

| Menu Web (`sidebar/roles.blade.php` L91–142) | Route Web | Status di Mobile `/app` (`MobileMenuRegistry` L167–177) | Celah / Gap |
|---|---|---|---|
| Dashboard TU | `/gtk/tata-usaha` | Ada (`Dashboard TU`) | Sesuai |
| Surat Masuk / Surat Keluar / Notulen Rapat / Kartu Pelajar / Masa Kerja GTK | `/gtk/tata-usaha/{surat-masuk,surat-keluar,notulen-rapat,kartu-pelajar,masa-kerja}` | Ada di Home Grid | Sesuai |
| **Perubahan Data Siswa** | `/gtk/tata-usaha/perubahan-data` | **TIDAK ADA di Mobile** | **Perlu ditambahkan** |
| **Data GTK / Data Siswa / Jadwal / Guru Wali / Kelulusan XII** | `/gtk/tata-usaha/{gtk,siswa,jadwal,guru-wali,kelulusan}` | **TIDAK ADA di Mobile** | **Perlu ditambahkan** di grup Data & Akademik `/app/menu` |
| Rekapan Absen Siswa & GTK | `/gtk/tata-usaha/rekap-absen-{siswa,gtk}` | Ada | Sesuai |
| **Log & Konfirmasi Absen / Pengaturan Absensi / Monitoring Jurnal / Asesmen / Remedial** | `/admin/absensi/{logs,settings}`, `/gtk/tata-usaha/{jurnal,asesmen,remedial}` | **TIDAK ADA di Mobile** | **Perlu ditambahkan** di grup Monitoring `/app/menu` |

---

### 2.8 Sarana & Prasarana (`sarpras`)

| Menu Web (`sidebar/roles.blade.php` L144–171) | Route Web | Status di Mobile `/app` (`MobileMenuRegistry` L198–207) | Celah / Gap |
|---|---|---|---|
| Dashboard Sarpras | `/gtk/sarpras` | Ada | Sesuai |
| Ruang / Alat / Komputer / Inventaris / Peminjaman / Lap. Peminjaman | `/gtk/sarpras/{ruang,alat,komputer,inventaris,peminjaman,laporan_peminjaman}` | Ada | Sesuai |
| **Tanah & Bangunan / Angkutan / Inventaris Buku** | `/gtk/sarpras/{tanah_bangunan,angkutan,buku}` | **TIDAK ADA di Mobile** | Tambahkan di `/app/menu` |

---

### 2.9 Kesiswaan (`kesiswaan`), Humas (`humas`), BK (`bk`), Bendahara BOS (`bendahara-bos`)

| Role | Menu Web (`sidebar/roles.blade.php` L173–221) | Status di Mobile `/app` | Celah / Gap |
|---|---|---|---|
| **Kesiswaan** | Dashboard, Program Kesiswaan, Ekstrakurikuler, Prestasi Siswa | 100% terpetakan (`L228–237`) | Perlu KPI ringkas (jumlah ekskul & prestasi aktif) di dashboard mobile |
| **Humas** | Dashboard, Program Kerja, Prestasi, Agenda, Galeri (Foto & Video) | 100% terpetakan (`L218–227`) | Sudah lengkap |
| **BK** | Dashboard BK, Pelanggaran, Konseling, Home Visit, Referensi BK | 100% terpetakan (`L208–217`) | Perlu ringkasan kasus konseling/pelanggaran terbaru di dashboard mobile |
| **Bendahara BOS** | Dashboard BOS, Pemasukan, Pengeluaran, Laporan BOS | 100% terpetakan (`L238–247`) | Perlu kartu ringkasan saldo/pemasukan/pengeluaran di dashboard mobile |

---

### 2.10 Siswa (`siswa`)

| Menu Web (`sidebar/siswa.blade.php` L1–52) | Route Web | Status di Mobile `/app` (`MobileMenuRegistry` L14–25, 53–72) | Celah / Gap |
|---|---|---|---|
| Dashboard Siswa | `/siswa/dashboard` | Digantikan Beranda `/app` + link web | Perlu widget **Jadwal Hari Ini** + **Status Absen Masuk/Pulang** di Beranda `/app` |
| Absensi Mandiri | `/siswa/absensi` | Ada | Sesuai |
| Jadwal Pelajaran | `/siswa/jadwal` | Ada | Sesuai |
| Mata Pelajaran | `/siswa/mata_pelajaran` | Ada | Sesuai |
| Materi Belajar (LMS) | `/siswa/materi` | Ada | Sesuai |
| Wali Kelas | `/siswa/wali_kelas` | Ada | Sesuai |
| **Publikasi Siswa (Blog, Agenda, Kategori, Tag, Komentar)** | `/siswa/{blog,agenda,kategori,tag,komentar}` | **TIDAK ADA di Mobile** | Tambahkan di `/app/menu` |
| Profil Saya | `/siswa/profil` | Ada via tab Profil | Sesuai |
| **Info Kelulusan / SKL / E-Ijazah** | `/siswa/{kelulusan,skl,e_ijazah}` | **Ditampilkan tanpa cek Kelas XII & toggle setting!** | **Bug Otorisasi UI:** Di web hanya muncul jika `is_siswa_kelas_xii($user)` DAN setting `siswa_*_enabled === '1'`. Di mobile saat ini siswa kelas X/XI tetap melihat tombol Kelulusan & SKL! |

---

## 3. Ringkasan Kesenjangan Pemetaan Menu

1. **Admin (`admin`/`superadmin`/`operator`)** belum terdaftar di `MobileMenuRegistry` dan selalu di-redirect keluar dari `/app`.
2. **Siswa kelas X & XI** melihat menu khusus kelas XII (`Kelulusan`, `SKL`, `e-Ijazah`) di mobile padahal di sidebar web disembunyikan secara kondisional.
3. **5 peran** (`kepala-sekolah`, `kurikulum`, `perpustakaan`, `tata-usaha`, `sarpras`) + `siswa` masih memiliki beberapa submenu web yang belum masuk `/app/menu`.
4. **Semua 13 peran** saat ini masih berbagi 1 layout Beranda yang identik (hanya berbeda grid ikon) — belum memiliki **kartu KPI / widget operasional spesifik per role** sebagaimana disyaratkan pada Fase 2.
