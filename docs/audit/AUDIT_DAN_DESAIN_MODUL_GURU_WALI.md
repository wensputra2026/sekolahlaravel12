# AUDIT MENDALAM & DESAIN FINAL MODUL GURU WALI
**Kepatuhan Regulasi: Permendikdasmen No. 11 Tahun 2025 (Pasal 9) & Kepmendikdasmen No. 221/P/2025 Lampiran C (8 Tugas Utama Guru Wali)**

Tanggal Audit: 8 Desember 2026  
Cakupan Audit: Source code Laravel (`app/`, `routes/`, `resources/views/`) + Database MySQL aktual `tailwind` (`492` user, `48` GTK, `1.471` record `siswa`, `9` record `school_years`).

---

## BAGIAN A — TEMUAN AUDIT KODE & DATABASE EXISTING

### 1. Daftar File Terkait Modul Guru Wali Saat Ini
- **Controllers & Traits**:
  - `app/Http/Controllers/Admin/GuruWaliController.php` (`417` baris): `index`, `studentsJson`, `input`, `save`, `syncFromBdc`, `importAbsensiDapodik` (beserta helper parsing XLS/XLSX/HTML Excel).
  - `app/Http/Controllers/Gtk/Concerns/HandlesGtkGuruWali.php` (`207` baris): `guruWali`, `guruWaliCatatan`, `guruWaliCatatanJson`, `storeCatatanPendampingan`, `deleteCatatanPendampingan`.
  - `app/Http/Controllers/Siswa/SiswaPortalController.php`: menampilkan profil Guru Wali & riwayat `catatan_pendampingan` pada tab `guru_wali` (`/siswa/bimbingan`).
  - `app/Http/Controllers/Admin/AkademikController.php` (`process_kenaikan_kelas`) & `app/Http/Controllers/Admin/SiswaController.php` (`copyData`).
- **Models & Services**:
  - `app/Models/Gtk.php` (`siswaBimbingan()`, `anakWali()` -> `hasMany(Siswa::class, 'guru_wali_id')`)
  - `app/Models/Siswa.php` (`guruWali()` -> `belongsTo(Gtk::class, 'guru_wali_id')`)
  - `app/Models/TahunAjaran.php` (`school_years`)
  - `app/Services/BenlutuDataCenterSyncService.php` (`syncGuruWali()`, baris `2657–2818`)
  - `app/Services/ChatService.php` (grup chat otomatis `group_guru_wali` berbasis `siswa.guru_wali_id`)
  - `app/Services/PortalNotificationService.php` (notifikasi 30 hari terakhir dari `catatan_pendampingan` ke siswa)
  - `app/Services/ActivityLogService.php` & `app/Helpers/MenuHelper.php`
  - `app/Http/Middleware/EnforceArchiveYearLock.php` & `EnforcePortalAccess.php`
- **Routes**:
  - `routes/admin.php:105-112` (`admin.master.guru_wali.*`)
  - `routes/gtk.php:69-78` (`gtk.guru_wali*`), `routes/gtk.php:324` (`gtk/tata-usaha/guru-wali` -> `GuruWaliController@index`)
  - `routes/siswa.php:66-68` (`siswa/bimbingan`, `siswa/guru-wali`)
- **Views**:
  - `resources/views/pages/admin/master/guru_wali/{index,form}.blade.php` + `partials/{_modal-view,_modal-assign}.blade.php`
  - `resources/views/pages/gtk/{guru_wali,guru_wali_catatan}.blade.php` + `partials/_modal-guru-wali-catatan.blade.php`
  - `resources/views/pages/siswa/bimbingan.blade.php`

### 2. Temuan Aktual Database MySQL `tailwind`

| Aspek Pemeriksaan | Hasil Pengamatan Aktual | Risiko / Dampak Teknis |
|---|---|---|
| **Struktur `school_years`** (`9` baris) | Setiap baris merepresentasikan **1 pasangan Tahun + Semester**. TA Aktif: `id=12` (`2026/2027`, `semester=Ganjil`). Historis: `id=10` (`2025/2026 Genap`), `id=3` (`2025/2026 Ganjil`), dst. | **Penting untuk Mode Hibrida**: Mode `tahunan` harus mengaitkan seluruh `school_years` dengan `year` yang sama (misal Ganjil + Genap `2026/2027`), sedangkan mode `semester` terikat ke satu `school_years.id`. |
| **Multi-row `siswa` per `school_year_id`** (`1.471` baris total) | **1 siswa yang sama memiliki beberapa baris `siswa.id` berbeda di tiap TA/semester!** (`dup_nisn_aktif = 441`).<br>• `sy=12` (`2026/2027 Ganjil`): `408` Aktif (`395` ber-Guru Wali, `13` belum), `138` Lulus (`42` ada `guru_wali_id`), `43` Nonaktif (`12` ada `guru_wali_id`).<br>• `sy=10` (`2025/2026 Genap`): `441` Aktif (`129` ber-Guru Wali).<br>• `sy=3` (`2025/2026 Ganjil`): `439` Aktif (`0` ber-Guru Wali).<br>• `sy=NULL`: `2` Aktif (`2` ada `guru_wali_id`). | Karena `siswa.id` berubah setiap naik TA/copy TA, mengandalkan `siswa.guru_wali_id` dan `catatan_pendampingan.siswa_id` **tanpa identitas persisten siswa** (`nisn`/`nipd`/`student_key`) akan memutus riwayat pendampingan berkelanjutan antar-kelas dan antar-tahun! |
| **Index & Foreign Key `siswa`** | Hanya ada `PRIMARY(id)` dan `idx_siswa_user_id(user_id)`. **TIDAK ADA** index pada `guru_wali_id`, `school_year_id`, atau `nisn`! Tidak ada FK. | Query lookup bimbingan lambat seiring pertumbuhan data & rawan inkonsistensi referensi. |
| **Tabel `catatan_pendampingan`** (`0` baris aktual) | Kolom: `id, guru_wali_id, siswa_id, tahun_ajaran_id, tanggal, topik, permasalahan, solusi_tindakan, catatan, created_at, updated_at`. Index hanya `PRIMARY(id)` & `(guru_wali_id, siswa_id)`. | Belum memetakan **8 Tugas Utama Guru Wali**, jenis/kategori pendampingan, tindak lanjut, visibilitas (private GTK vs siswa), lampiran, status selesai, maupun soft-delete/arsip. |
| **Orphan Data Saat Ini** | `orphan_guru_wali_id_count = 0` di `siswa`, `0` orphan di `catatan_pendampingan`. | Bersih saat ini, sehingga aman melakukan migrasi snapshot data lama (`legacy_snapshot`). |
| **`gtk.jenis_ptk`** (`48` baris) | `Guru: 41`, `Kepala Sekolah: 1`, `Tenaga Kependidikan: 6`. Belum ada baris terpisah berlabel `Guru BK` di `jenis_ptk` (perlu cek `tugas_tambahan` untuk BK). | `GuruWaliController::index` memfilter exact `where('jenis_ptk', 'Guru')` -> aman dari Kepsek & Tendik, **tetapi jika nanti ada Guru BK dengan `jenis_ptk = 'Guru BK'`, dia akan tersembunyi** padahal menurut regulasi Guru BK juga berhak/wajib menjadi Guru Wali. |

### 3. Bug & Kelemahan Kritis pada Implementasi Kode Saat Ini

1. **`GuruWaliController::save()` Tidak Transaksional & Merusak Riwayat**:
   - Baris `127-130`: `Siswa::where('guru_wali_id', $id_gtk)->whereNotIn('id', $selectedStudentIds)->update(['guru_wali_id' => null]);` lalu menimpa siswa lain menjadi `$id_gtk` — **tanpa `DB::transaction()`**, tanpa validasi apakah `$id_gtk` eksis / status `Aktif`, tanpa mencatat alasan perubahan, dan **langsung menghapus keterikatan historis tanpa arsip**.
2. **Properti `$gtk->jabatan` Fiktif**:
   - `GuruWaliController.php:79`, `index.blade.php:112`, dan `form.blade.php:17` mengakses `$gtk->jabatan`, padahal kolom `jabatan` **tidak ada di tabel `gtk`** (`gtk` hanya punya `jenis_ptk`, `tugas_tambahan`, `pangkat_golongan`).
3. **`importAbsensiDapodik()` Langsung Memutasi Data Tanpa Preview/Konfirmasi**:
   - Baris `189-300`: mengunggah file langsung memodifikasi `siswa.guru_wali_id` tanpa layar **Preview & Konfirmasi** (tampak siapa yang baru ditugaskan, siapa berpindah dari guru lain, dan siswa mana yang tidak cocok/tidak ada di file) dan tidak membuat catatan riwayat/mode penugasan.
4. **Kenaikan Kelas & Sync BDC Memutus Kontrol Kebijakan Penugasan**:
   - `AkademikController::process_kenaikan_kelas()` saat `$exists = true` (baris `198-203`) hanya update `id_kelas`, tidak menyinkronkan/mewariskan penugasan Guru Wali berkelanjutan.
   - `BenlutuDataCenterSyncService::syncGuruWali()` langsung menimpa `siswa.guru_wali_id` berdasarkan semester aktif BDC tanpa memeriksa apakah sekolah sedang menerapkan penugasan internal / mode `tahunan` atau mencatat log perubahan penugasan.
5. **Celah Hak Akses & Hard Delete pada `HandlesGtkGuruWali`**:
   - Baris `60` & `89`: pengecekan akses catatan hanya mengecek `siswa.guru_wali_id = $gtk->id`. Jika terjadi pergantian Guru Wali yang sah, **guru sebelumnya kehilangan akses ke halaman catatan historis siswa yang pernah dibimbingnya**.
   - Baris `201`: `deleteCatatanPendampingan()` melakukan **hard delete** permanen (`->delete()`). Catatan pembinaan regulasi tidak boleh terhapus permanen begitu saja oleh sembarang klik tanpa proteksi status/arsip & audit log.
   - Baris `40`: daftar catatan dibatasi `->limit(30)` tanpa pagination/filter.
6. **Belum Ada Fitur Inti Permendikdasmen 11/2025 & Kepmendikdasmen 221/P/2025**:
   - Belum ada 8 kategori Tugas Utama Guru Wali, Rencana Pendampingan, Program Prioritas Nasional, Kolaborasi terstruktur (Wali Kelas / Guru Mapel / Guru BK / Kepsek / Orang Tua), SK & Ekuivalensi 2 JTM, serta 4 kategori Laporan cetak (Bulanan, Semester, Tahunan, Riwayat per Siswa).
   - **Privasi BK**: Saat ini belum ada mekanisme rujukan Guru Wali -> BK yang menjaga catatan konseling privat (`bk_konseling`) tetap rahasia sementara status rujukan bisa dipantau oleh Guru Wali.

---

## BAGIAN B — DESAIN FINAL REVISI & PENYEMPURNAAN MODUL GURU WALI

### 1. Prinsip Arsitektur Data: Penugasan Hibrida + Pendampingan Berkelanjutan

#### A. Identitas Persisten Siswa (`student_identity_key`)
Karena tabel `siswa` menyimpan 1 baris per `(siswa, school_year_id)`:
- Setiap penugasan dan catatan pendampingan menyimpan `siswa_id` (FK baris siswa saat itu) **DAN** `student_key` (prioritas: `NISN:<nisn>`, fallback `NIPD:<nipd>`, fallback `ROW:<id>`) agar riwayat dari Kelas X -> XI -> XII tetap tersambung utuh sebagai **1 perjalanan pendampingan berkelanjutan** hingga lulus (`status = Lulus`).

#### B. Mode Penugasan Hibrida (`tahunan` [Default] vs `semester`)
Disimpan pada `settings` (`guru_wali_assignment_mode` = `'tahunan' | 'semester'`, `guru_wali_default_jtm_ekuivalen` = `'2'`, dll.) dan tercatat eksplisit per baris di `guru_wali_penugasan`:
1. **Mode `tahunan` (Default)**:
   - Kolom `periode_type = 'tahunan'`, `tahun_pelajaran = '2026/2027'`, `school_year_id = <semester Ganjil>` (atau berlaku untuk seluruh `school_years` dengan `year = '2026/2027'`).
   - Saat sekolah berganti semester ke **Genap 2026/2027**, sistem otomatis mewarisi/menerapkan penugasan Guru A dari Ganjil tanpa menimpa atau mengosongkan, selama belum ada pergantian SK sah (`alasan_perubahan`).
2. **Mode `semester`**:
   - Kolom `periode_type = 'semester'`, terikat ke `school_year_id` spesifik (misal `id=12` Ganjil vs Genap).
   - Perubahan Guru Wali di Semester Genap membuat baris penugasan baru untuk `school_year_id` Genap dan menutup (`tanggal_selesai`, `status='berakhir'`) penugasan Genap jika ada, **tanpa mengubah riwayat Ganjil sedikit pun**.
3. **Prinsip Pendampingan Berkelanjutan (Lintas Tahun Pelajaran)**:
   - Saat tahun ajaran baru dibuka atau saat **Kenaikan Kelas / Copy Siswa TA / Sync BDC**, tersedia fitur **"Salin & Pertahankan Guru Wali Sebelumnya (Pendampingan Berkelanjutan)"**: siswa naik kelas (misal X -> XI -> XII) otomatis melanjutkan Guru Wali yang sama kecuali ada penetapan SK perubahan oleh Admin/Kepsek.
   - Kompatibilitas mundur tetap 100% terjaga: setiap perubahan penugasan di `guru_wali_penugasan` untuk periode aktif otomatis melakukan **sync transaksi ke `siswa.guru_wali_id`** sehingga `ChatService`, `PortalNotificationService`, `SiswaPortalController`, dan `HandlesGtkProfileDashboard` terus berjalan normal.

---

### 2. Rancangan Skema Tabel Baru & Penyempurnaan (Non-Destruktif)

Seluruh perubahan skema hanya **ADD COLUMN / CREATE TABLE IF NOT EXISTS** — tidak ada `DROP TABLE` atau reset data.

1. **`guru_wali_penugasan`** (Sumber Kebenaran Tunggal Penugasan):
   - `id`, `gtk_id` (FK `gtk.id`), `siswa_id` (FK `siswa.id`), `student_key` (varchar 64, indexed), `school_year_id` (nullable FK `school_years.id`), `tahun_pelajaran` (varchar 20, mis. `'2026/2027'`), `semester` (nullable enum `'Ganjil','Genap'`), `periode_type` (enum `'tahunan','semester'` default `'tahunan'`), `sk_id` (nullable FK `guru_wali_sk.id`), `status` (enum `'aktif','selesai','diganti','lulus'` default `'aktif'`), `tanggal_mulai`, `tanggal_selesai` (nullable), `sumber` (`'manual','dapodik_excel','bdc_sync','warisan_berkelanjutan','legacy_snapshot'`), `alasan_perubahan` (nullable text), `assigned_by` (nullable FK `users.id`), `timestamps`.
   - **Indexes**: `(gtk_id, status)`, `(siswa_id, status)`, `(student_key, tahun_pelajaran)`, `(school_year_id, status)`.
   - **Constraint bisnis**: 1 siswa hanya boleh memiliki **1 penugasan berstatus `aktif`** pada periode efektif yang sama (divalidasi dalam transaksi + `lockForUpdate()`).

2. **`guru_wali_sk`** (Dasar Penugasan Resmi & Beban Kerja 2 JTM):
   - `id`, `nomor_sk`, `tanggal_sk`, `school_year_id`, `tahun_pelajaran`, `periode_type` (`'tahunan'|'semester'`), `judul`, `file_sk_path` (nullable PDF), `ekuivalensi_jtm` (tinyint default `2`), `catatan`, `created_by`, `timestamps`.

3. **`master_program_prioritas`** (Referensi Program Prioritas Nasional — Tugas #3):
   - `id`, `kode`, `nama_program`, `kategori` (mis. *7 Kebiasaan Anak Indonesia Hebat*, *Pencegahan 3 Dosa Besar Pendidikan / Anti-Perundungan/Kekerasan*, *Literasi & Numerasi*, *Sekolah Sehat & UKS*, *Adiwiyata/Lingkungan*, *Moderasi Beragama & Kebinekaan*, *Anti-Narkoba/NAPZA*, *Kesiapan Karier/Studi Lanjut*), `deskripsi`, `indikator_capaian`, `is_active`, `urutan`, `timestamps`.

4. **Perluasan `catatan_pendampingan`** (Non-destruktif via `Schema::table` tambah kolom):
   - Pertahankan seluruh kolom lama (`id, guru_wali_id, siswa_id, tahun_ajaran_id, tanggal, topik, permasalahan, solusi_tindakan, catatan, timestamps`).
   - Tambahkan:
     - `penugasan_id` (nullable FK `guru_wali_penugasan.id`)
     - `student_key` (varchar 64, indexed — agar histori lintas kelas selalu muncul!)
     - `tugas_ke` (tinyint 1–8 sesuai 8 Tugas Utama Kepmendikdasmen 221/P/2025)
     - `kategori_bidang` (enum `'akademik','karakter','sosial_emosional','minat_bakat','prioritas_nasional','kehadiran','kehidupan_bermasyarakat','kolaborasi','lainnya'`)
     - `program_prioritas_id` (nullable FK `master_program_prioritas.id`)
     - `metode` (enum `'tatap_muka','kelompok','konsultasi_online','observasi','kunjungan','komunikasi_ortu'`)
     - `rencana_tindak_lanjut` (nullable text), `target_tanggal_tindak_lanjut` (nullable date), `status_tindak_lanjut` (enum `'terbuka','dipantau','selesai'` default `'selesai'`)
     - `visibilitas_siswa` (boolean default `1` — admin/guru bisa menyembunyikan catatan internal sensitif dari portal siswa)
     - `lampiran_path` (nullable varchar), `archived_at` (nullable timestamp — **menggantikan hard delete**!), `archived_by` (nullable FK `users.id`), `alasan_arsip` (nullable text).

5. **`guru_wali_rencana`** (Perencanaan Tahunan/Semester Guru Wali):
   - `id`, `gtk_id`, `school_year_id`, `tahun_pelajaran`, `periode_type`, `judul`, `target_akademik`, `target_karakter`, `target_prioritas_nasional`, `jadwal_pertemuan_berkala` (JSON/text), `status` (`'draft','disetujui','berjalan'`), `approved_by`, `approved_at`, `timestamps`.

6. **`guru_wali_kolaborasi`** (Koordinasi & Rujukan Lintas Pihak — Tugas #4 & #7):
   - `id`, `penugasan_id`, `catatan_id` (nullable), `guru_wali_id`, `siswa_id`, `student_key`, `school_year_id`, `pihak_tujuan` (enum `'wali_kelas','guru_mapel','guru_bk','kepala_sekolah','kesiswaan'`), `target_gtk_id` (nullable), `topik`, `ringkasan_koordinasi`, `status_rujukan` (enum `'terkirim','diproses','selesai'`), `catatan_balasan` (text **non-konfidensial**; jika tujuan=`guru_bk`, hanya status/rekomendasi umum yang terlihat, **bukan** isi `bk_konseling` rahasia!), `ditindaklanjuti_oleh`, `ditindaklanjuti_at`, `timestamps`.

7. **`guru_wali_komunikasi_ortu`** (Log Komunikasi Orang Tua/Wali — Tugas #8):
   - `id`, `penugasan_id`, `guru_wali_id`, `siswa_id`, `student_key`, `school_year_id`, `tanggal`, `kanal` (enum `'whatsapp','telepon','tatap_muka_sekolah','home_visit','surat'`), `nama_orang_tua_wali`, `hubungan`, `ringkasan_pembicaraan`, `kesepakatan_bersama`, `lampiran_path`, `timestamps`.

8. **`guru_wali_laporan`** (Rekap & Pengesahan Laporan Bulanan / Semester / Tahunan):
   - `id`, `gtk_id`, `school_year_id`, `tahun_pelajaran`, `jenis_laporan` (enum `'bulanan','semester','tahunan'`), `bulan` (nullable tinyint), `ringkasan_capaian`, `kendala_umum`, `rekomendasi`, `status` (enum `'draft','dikirim','divalidasi_kepsek'`), `submitted_at`, `validated_by`, `validated_at`, `catatan_kepsek`, `timestamps`.

---

### 3. Pemetaan Lengkap 8 Tugas Utama Guru Wali (Kepmendikdasmen No. 221/P/2025 Lampiran C)

| No | Tugas Utama Regulasi | Implementasi Nyata di Aplikasi Web & Mobile v2.0 |
|---|---|---|
| **1** | **Pendampingan akademik secara menyeluruh dan berkelanjutan** | Tab Ringkasan Akademik Siswa per bimbingan (tarik baca-saja dari `absensi`, `penilaian_siswa`, `remedial_pengayaan`, `rapor_nilai_akhir`) + input Catatan Pendampingan `tugas_ke = 1`. |
| **2** | **Pendampingan pengembangan kompetensi, minat, bakat, dan keterampilan** | Catatan `tugas_ke = 2` + tampilan baca-saja keikutsertaan `extracurriculars` & prestasi siswa. |
| **3** | **Pendampingan pengamalan program prioritas nasional** | Pemilihan `program_prioritas_id` dari master (`7 Kebiasaan Anak Indonesia Hebat`, Anti-Perundungan, Kesehatan, Literasi-Numerasi, Adiwiyata, dll.) pada `tugas_ke = 3`. |
| **4** | **Pendampingan perkembangan sosial, psikologis, spiritual, dan karakter** | Catatan `tugas_ke = 4` + tombol **Rujuk ke Guru BK** yang masuk ke `guru_wali_kolaborasi` (bukan mengakses `bk_konseling` secara ilegal!). |
| **5** | **Identifikasi dini potensi masalah belajar, kehadiran, atau perilaku** | Sistem otomatis memberi **Early Warning Badge** pada kartu siswa bimbingan jika absensi Alfa/Terlambat melewati ambang batas, nilai remedial menumpuk, atau ada poin `bk_pelanggaran` publik internal sekolah -> bisa langsung ditindaklanjuti menjadi catatan `tugas_ke = 5`. |
| **6** | **Membangun kedekatan, kepercayaan, dan ruang aman bagi murid** | Catatan pembinaan reguler `tugas_ke = 6` + integrasi Grup Chat & Chat 1-on-1 Guru Wali yang sudah tersedia di `ChatService`. |
| **7** | **Bekerja sama dengan guru mata pelajaran, wali kelas, dan guru BK** | Modul **Kolaborasi (`guru_wali_kolaborasi`)**: mengirim permintaan informasi/koordinasi ke Wali Kelas, Guru Mapel, Guru BK, atau Kepala Sekolah dengan status `terkirim -> diproses -> selesai`. |
| **8** | **Menjaga komunikasi berkala dengan orang tua/wali murid** | Modul **Log Komunikasi Ortu (`guru_wali_komunikasi_ortu`)** + shortcut kontak nomor HP orang tua siswa dari profil `siswa`. |

---

### 4. Kebijakan Keamanan, Privasi BK, & Migrasi `legacy_snapshot`

1. **Strict BK Confidentiality Isolation**:
   - Guru Wali **DILARANG** melihat isi tabel `bk_konseling` (catatan konseling psikologis/pribadi milik Guru BK).
   - Kolaborasi BK bersifat *one-way referral + non-confidential status summary*: Guru Wali mengirim rujukan ke `bk` -> Guru BK membalas ringkasan umum tindak lanjut yang aman untuk pembinaan (mis. `"Sudah ditindaklanjuti konseling tahap 1; mohon pantau kedisiplinan masuk kelas"`).
2. **Akses Historis Guru Sebelumnya**:
   - Guru Wali baru hanya bisa **menambah catatan baru** untuk periode penugasan aktifnya.
   - Guru Wali lama tetap berhak **membaca** (read-only) catatan yang **ia tulis sendiri** (`catatan_pendampingan.guru_wali_id = $gtk->id`) beserta arsip `guru_wali_penugasan` miliknya, meskipun siswa sudah berpindah ke guru baru atau naik kelas.
   - `deleteCatatanPendampingan` diubah menjadi **Soft Archive (`archived_at`)** (khusus catatan di periode aktif milik penulis/admin), bukan `DELETE` fisik permanen; seluruh aktivitas dicatat ke `activity_logs`.
3. **Inklusivitas Guru GTK & BK Sesuai Regulasi**:
   - Daftar calon Guru Wali di `GuruWaliController` mengikutsertakan GTK dengan `jenis_ptk` mengandung `Guru` (termasuk `Guru BK` jika ada) serta **mengecualikan** `Kepala Sekolah` (tetap bisa mengawasi via dashboard Kepsek) dan `Tenaga Kependidikan` non-guru.
4. **Dapodik Excel Import 2-Tahap (Preview + Confirm)**:
   - Tahap 1 (`POST .../import-dapodik/preview`): mem-parsing Jenis Rombel `18`, mencocokkan GTK & Siswa, lalu menampilkan ringkasan JSON/Modal: *(a) siswa cocok & baru, (b) siswa berpindah dari guru lain, (c) siswa/guru tidak ditemukan, (d) siswa eksisting yang tidak ada di Excel — **tidak langsung dihapus!***.
   - Tahap 2 (`POST .../import-dapodik/confirm`): dieksekusi dalam `DB::transaction()` setelah Admin menekan konfirmasi, lengkap dengan opsi apakah siswa tak tercantum dibiarkan tetap atau dilepas.
5. **Strategi Migrasi Data Lama (`legacy_snapshot`) — Idempotent & Anti-Rusak**:
   - Migration/Seeder satu kali memindai semua baris `siswa` yang memiliki `guru_wali_id IS NOT NULL`, lalu menyisipkan record ke `guru_wali_penugasan` dengan `sumber = 'legacy_snapshot'`, `periode_type = 'tahunan'`, `tahun_pelajaran` dari relasi `school_years`, dan `status = 'aktif'` (untuk TA aktif) atau `'selesai'` (untuk Lulus/TA lama), dengan pengecekan `unique/exists` sehingga aman dijalankan ulang berkali-kali (*idempotent*).
6. **4 Kategori Pelaporan & Ekspor (PDF Kop Sekolah + Excel)**:
   - **Laporan Bulanan** per Guru Wali
   - **Laporan Akhir Semester** (Ganjil / Genap)
   - **Laporan Tahunan** (Akumulasi 1 Tahun Pelajaran + Ekuivalensi 2 JTM + SK)
   - **Laporan Riwayat Pendampingan per Siswa** (Lintas Kelas X–XII & Lintas Periode)

---

## BAGIAN C — RENCANA VERIFIKASI & PENGUJIAN MODUL GURU WALI

Sebelum implementasi dinyatakan selesai di Tahap 2/3 nanti, wajib lolos seluruh skenario uji Pest / Feature Test berikut:
1. **Test Mode Tahunan**: Assign Guru A pada Ganjil `2026/2027` dengan mode `tahunan` -> saat switch/buka Genap `2026/2027`, Guru A tetap tercatat otomatis sebagai Guru Wali dan `siswa.guru_wali_id` sinkron.
2. **Test Mode Semester**: Assign Guru A pada Ganjil, lalu ubah policy ke `semester` dan assign Guru B pada Genap -> riwayat Ganjil tetap menunjuk Guru A, Genap menunjuk Guru B.
3. **Test Kenaikan Kelas Berkelanjutan**: Siswa naik dari X ke XI -> `student_key` mempertahankan keterikatan riwayat `catatan_pendampingan` dari kelas X tetap terbaca di profil berkelanjutan.
4. **Test Privasi & Hak Akses**: Guru B (atau Guru mapel non-wali) tidak dapat melihat/mengedit catatan Guru lain, tidak dapat mengakses tabel rahasia `bk_konseling`, dan Guru A tetap bisa membaca arsip catatan yang pernah ia tulis untuk siswa yang kini diasuh Guru B.
5. **Test Dapodik Import 2-Tahap & Rollback Transaksi**: Preview tidak memutasi DB; Confirm gagal di tengah -> transaksi rollback sempurna, `siswa.guru_wali_id` & `guru_wali_penugasan` tidak korup.
6. **Test Soft Archive**: Menghapus catatan mengisi `archived_at` (data masih ada di DB audit, hilang dari list aktif).
7. **Test Idempotent `legacy_snapshot`**: Menjalankan backfill 2x menghasilkan jumlah baris `guru_wali_penugasan` yang identik tanpa duplikasi.
8. **Test Archive Year Lock**: Mengakses endpoint mutasi saat `school_years` berstatus arsip ditolak oleh `EnforceArchiveYearLock`.
