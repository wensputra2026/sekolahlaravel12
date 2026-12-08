# DAFTAR API ENDPOINT LAMA & ANALISIS KEBUTUHAN REST API v2.0

Catatan Penting Hasil Audit Backend:
Project Laravel 12 saat ini **BELUM memiliki file `routes/api.php`**. Seluruh endpoint JSON/mobile yang ada saat ini didaftarkan di `routes/public.php`, `routes/web.php`, `routes/admin.php`, dan `routes/gtk.php` dengan proteksi **session cookie web (`auth`)** dan pengecekan `User-Agent` `SMANBenlutuApp`.

---

## 1. Endpoint API Mobile & JSON Eksisting (Digunakan oleh APK v1.4.2-b8 & Portal `/app`)

| Method | URI | Controller & Method | Auth | Dipakai Oleh | Response / Fungsi Saat Ini |
|---|---|---|---|---|---|
| `GET` | `/api/mobile/version` | `MobileAppController@version` | Publik | `AppUpdateManager.kt` | JSON metadata rilis (`version_code`, `version_name`, `has_apk`, `apk_url`, `sha256`, `force_update`, `changelog`) |
| `GET` | `/download-apk/file` | `MobileAppController@downloadFile` | Publik | `AppUpdateManager.kt` & web `/download-apk` | Stream file biner `.apk` (`application/vnd.android.package-archive`) |
| `GET` | `/api/mobile/notifications/poll` | `MobileAppController@pollNotifications` | Session Cookie (`auth`) | `NotificationHelper.kt` (`10s/20s/2m/15m`) | JSON notifikasi real-time: jadwal 15 menit lagi, pengingat belum absen, pengumuman 24 jam, pending izin admin, unread chat + sync ke tabel `user_notifications` |
| `GET` | `/api/v1/notifications` | `MobileAppController@pollNotifications` | `auth` | `/app` Web Shell | Alias endpoint polling notifikasi di atas |
| `POST` | `/api/v1/notifications/read` | `NotificationController@markRead` | `auth` + CSRF | `/app` Web Shell | Menandai satu `notif_key` sebagai terbaca di `user_notifications` |
| `POST` | `/api/v1/notifications/read-all` | `NotificationController@markAllRead` | `auth` + CSRF | `/app` Web Shell | Menandai semua notifikasi user terbaca |
| `GET` | `/api/v1/bootstrap` | `MobilePortalController@apiBootstrap` | `auth` | `/app` Web Shell | Metadata identitas user, role aktif, daftar role tersedia, sekolah, TA aktif, ringkasan unread |
| `GET` | `/api/v1/dashboard/summary` | `MobilePortalController@apiDashboardSummary` | `auth` | `/app` Web Shell | KPI ringkas sesuai `activeRole`, jadwal hari ini, shortcut `MobileMenuRegistry` |
| `GET` | `/api/captcha/guestbook` | `PublicController@guestbookCaptcha` | Publik | Publik web | JSON SVG/challenge captcha buku tamu |
| `GET` | `/signin/captcha` | `LoginController@captcha` | Publik | Login web/WebView | Refresh captcha login |

---

## 2. Endpoint AJAX/JSON Non-`/api/` yang Dipanggil di Dalam WebView APK

| Domain / Modul | Endpoint Eksisting | Fungsi | Catatan Migrasi v2.0 |
|---|---|---|---|
| **Auth Web** | `POST /signin`, `POST /logout`, `POST\|GET /switch-role/{role}`, `GET /auth/google` + `/auth/google/callback` | Autentikasi session cookie & pergantian peran | Perlu diganti/didampingi endpoint **stateless `/api/v2/auth/*`** menggunakan **Laravel Sanctum** |
| **Chat Internal** | `GET /chat/conversations`, `GET /chat/contacts`, `POST /chat/direct`, `GET /chat/{conversation}/messages`, `POST /chat/{conversation}/send` | Mengembalikan HTML/JSON untuk chat web | Perlu API JSON murni `/api/v2/chat/*` + dukungan attachment/push FCM |
| **Absensi GTK** | `POST /gtk/absensi/submit` | Menyimpan presensi Masuk/Pulang, cek radius Haversine, cek vector wajah 128-D + liveness, atau ajukan Izin/Sakit/DL | Mendukung `wantsJson()` lewat `absensiResponse()`; perlu diekspos sebagai `/api/v2/gtk/absensi` |
| **Absensi Siswa** | `POST /siswa/absensi/submit` | Menyimpan presensi Siswa (GPS/wajah/izin/sakit) | Perlu dibungkus `/api/v2/siswa/absensi` + status hari ini & riwayat |
| **Wajah (Admin/WK/Mandiri)** | `POST /admin/absensi/wajah/enroll`, `POST /gtk/wajah-mandiri/save`, `POST /gtk/wali-kelas/wajah/enroll` | Menyimpan JSON 128-D face descriptor | Perlu endpoint `/api/v2/face/descriptor` & `/api/v2/face/enroll` |
| **Perpustakaan Scan** | `GET\|POST /gtk/perpustakaan/scan/lookup`, `POST /gtk/perpustakaan/scan/store` | Lookup kode anggota/buku & transaksi pinjam/kembali cepat | `scanLookup` sudah JSON, `scanStore` masih `redirect()->back()`; perlu JSON response di `/api/v2/perpustakaan/scan` |
| **Guru Wali** | `GET /admin/master/guru_wali/json/{id}`, `GET /gtk/guru-wali/catatan/{id}/json` | Lookup daftar siswa bimbingan & riwayat catatan per siswa | Perlu ekspansi `/api/v2/guru-wali/*` untuk seluruh **8 Tugas Guru Wali** |
| **Admin Monitoring** | `GET /admin/get_attendance_stats`, `GET /admin/dashboard` | Statistik presensi real-time dashboard | Perlu dibungkus dalam `/api/v2/dashboard` sesuai role |

---

## 3. Kesenjangan (Gap) Kritis untuk SMAN BENLUTU MOBILE v2.0

1. **Belum Ada Stateless Token Authentication**:
   - Laravel saat ini hanya memakai guard `web` (session cookie + CSRF token). Aplikasi native Kotlin + Retrofit membutuhkan **Laravel Sanctum (`PersonalAccessToken`)** atau Bearer token dengan kemampuan `revoke`, multi-device token tracking, dan registrasi `fcm_device_token`.
2. **Belum Ada Pemisahan `routes/api.php` Berversi (`/api/v2/...`)**:
   - Penambahan `routes/api.php` (didaftarkan di `bootstrap/app.php`) memungkinkan pembuatan REST API bersih berstandar envelope JSON (`success`, `message`, `data`, `meta`, `errors`) tanpa menyentuh atau merusak route web `routes/web.php`, `admin.php`, `gtk.php`, dan `siswa.php`.
3. **Belum Ada Endpoint Push Token FCM**:
   - Diperlukan tabel `mobile_device_tokens` (menyimpan `user_id`, `device_id`, `fcm_token`, `platform`, `app_version`, `last_active_at`) serta `POST /api/v2/devices/register` dan `DELETE /api/v2/devices/unregister`.
4. **Pagination, Filtering, & ETag/Delta Sync**:
   - Endpoint web umumnya mengembalikan pagination HTML Blade atau dump seluruh list. Untuk mobile hemat kuota & siap Room cache, API v2 harus menyediakan pagination standar (`per_page`, `page`), parameter `?updated_after=` untuk sinkronisasi inkremental jadwal/referensi, dan kompresi gambar thumbnail URL.
5. **Kompatibilitas Mundur (Backward Compatibility)**:
   - Endpoint lama `/api/mobile/version` dan `/api/mobile/notifications/poll` **TIDAK BOLEH dihapus** agar pengguna yang masih memakai APK `v1.4.2-b8` tetap bisa menerima notifikasi pengumuman dan pesan update otomatis ke `v2.0`.
