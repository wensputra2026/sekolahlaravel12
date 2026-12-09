<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileMenuRegistry
{
    /**
     * Return top 9 home quick-menu items tailored to the user's active role (all 13 canonical roles).
     */
    public function homeGrid(User $user, string $activeRole): array
    {
        if ($user->isAdmin()) {
            return [
                ['label' => 'Log Absensi', 'href' => url('/admin/absensi/logs'), 'icon' => 'calendar-check', 'tone' => 'emerald'],
                ['label' => 'Daftar Wajah', 'href' => url('/admin/absensi/wajah'), 'icon' => 'camera', 'tone' => 'sky'],
                ['label' => 'Data GTK', 'href' => url('/admin/master/gtk'), 'icon' => 'users', 'tone' => 'navy'],
                ['label' => 'Data Siswa', 'href' => url('/admin/master/siswa'), 'icon' => 'user', 'tone' => 'blue'],
                ['label' => 'Permintaan Data', 'href' => url('/admin/perubahan_data'), 'icon' => 'clipboard', 'tone' => 'amber'],
                ['label' => 'Publikasi Blog', 'href' => url('/admin/post'), 'icon' => 'megaphone', 'tone' => 'rose'],
                ['label' => 'PPDB Online', 'href' => url('/admin/ppdb'), 'icon' => 'user-plus', 'tone' => 'teal'],
                ['label' => 'Utility & APK', 'href' => url('/admin/utility?tab=mobile'), 'icon' => 'settings', 'tone' => 'gold'],
                ['label' => 'Semua Menu', 'href' => route('mobile.menu'), 'icon' => 'grid', 'tone' => 'brand'],
            ];
        }

        if ($user->isSiswa()) {
            $flags = $this->siswaSeniorFlags($user);
            $items = [
                ['label' => 'Absensi Saya', 'href' => route('siswa.absensi'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Jadwal Pelajaran', 'href' => route('siswa.jadwal'), 'icon' => 'calendar', 'tone' => 'blue'],
                ['label' => 'Nilai & Asesmen', 'href' => route('siswa.nilai'), 'icon' => 'grade', 'tone' => 'purple'],
                ['label' => 'Materi Belajar', 'href' => route('siswa.materi'), 'icon' => 'layers', 'tone' => 'teal'],
                ['label' => 'Bimbingan & BK', 'href' => route('siswa.bimbingan'), 'icon' => 'shield', 'tone' => 'rose'],
                ['label' => 'Ekstrakurikuler', 'href' => route('siswa.ekstrakurikuler'), 'icon' => 'trophy', 'tone' => 'orange'],
            ];

            if ($flags['kelulusan']) {
                $items[] = ['label' => 'Info Kelulusan', 'href' => route('siswa.kelulusan'), 'icon' => 'trophy', 'tone' => 'gold'];
            } else {
                $items[] = ['label' => 'Wali Kelas', 'href' => route('siswa.wali_kelas'), 'icon' => 'users', 'tone' => 'indigo'];
            }

            if ($flags['skl']) {
                $items[] = ['label' => 'SKL', 'href' => route('siswa.skl'), 'icon' => 'document', 'tone' => 'navy'];
            } elseif ($flags['e_ijazah']) {
                $items[] = ['label' => 'e-Ijazah', 'href' => route('siswa.e_ijazah'), 'icon' => 'document', 'tone' => 'navy'];
            } else {
                $items[] = ['label' => 'Pengumuman', 'href' => route('mobile.informasi', ['tab' => 'pengumuman']), 'icon' => 'megaphone', 'tone' => 'amber'];
            }

            $items[] = ['label' => 'Menu Siswa', 'href' => route('mobile.menu'), 'icon' => 'grid', 'tone' => 'brand'];

            return array_slice($items, 0, 9);
        }

        $roleMenus = $this->roleSpecificItems($activeRole);
        if (!empty($roleMenus)) {
            $top = array_slice($roleMenus, 0, 8);
            $top[] = ['label' => 'Semua Menu', 'href' => route('mobile.menu'), 'icon' => 'grid', 'tone' => 'brand'];
            return $top;
        }

        return [
            ['label' => 'Absensi', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'emerald'],
            ['label' => 'Jurnal / Harian', 'href' => route('gtk.jurnal'), 'icon' => 'book', 'tone' => 'navy'],
            ['label' => 'Asesmen & Nilai', 'href' => route('gtk.asesmen'), 'icon' => 'grade', 'tone' => 'rose'],
            ['label' => 'Perangkat Ajar', 'href' => route('gtk.perangkat'), 'icon' => 'document', 'tone' => 'sky'],
            ['label' => 'Jadwal', 'href' => route('gtk.jadwal'), 'icon' => 'calendar', 'tone' => 'gold'],
            ['label' => 'Materi LMS', 'href' => route('gtk.materi'), 'icon' => 'layers', 'tone' => 'teal'],
            ['label' => 'Remedial', 'href' => route('gtk.remedial'), 'icon' => 'clipboard', 'tone' => 'orange'],
            ['label' => 'Guru Wali', 'href' => route('gtk.guru_wali'), 'icon' => 'users', 'tone' => 'indigo'],
            ['label' => 'Semua Menu', 'href' => route('mobile.menu'), 'icon' => 'grid', 'tone' => 'brand'],
        ];
    }

    /**
     * Full categorized menu sections for `/app/menu` (complete parity with web sidebar).
     */
    public function fullMenuSections(User $user, string $activeRole): array
    {
        if ($user->isAdmin()) {
            return [
                [
                    'heading' => 'Absensi & Operasional Harian',
                    'items' => [
                        ['label' => 'Panel Web Admin', 'href' => url('/admin/dashboard'), 'icon' => 'chart', 'tone' => 'navy'],
                        ['label' => 'Log Absensi', 'href' => url('/admin/absensi/logs'), 'icon' => 'calendar-check', 'tone' => 'emerald'],
                        ['label' => 'Pendaftaran Wajah', 'href' => url('/admin/absensi/wajah'), 'icon' => 'camera', 'tone' => 'sky'],
                        ['label' => 'Lokasi Absensi', 'href' => url('/admin/absensi/settings'), 'icon' => 'settings', 'tone' => 'amber'],
                        ['label' => 'Permintaan Data', 'href' => url('/admin/perubahan_data'), 'icon' => 'clipboard', 'tone' => 'orange'],
                        ['label' => 'Pesan Kontak', 'href' => url('/admin/kontak'), 'icon' => 'mail', 'tone' => 'rose'],
                    ],
                ],
                [
                    'heading' => 'Master Data & Akademik',
                    'items' => [
                        ['label' => 'Tahun Ajaran', 'href' => url('/admin/master/tahun_ajaran'), 'icon' => 'calendar', 'tone' => 'gold'],
                        ['label' => 'Data GTK', 'href' => url('/admin/master/gtk'), 'icon' => 'users', 'tone' => 'navy'],
                        ['label' => 'Data Siswa', 'href' => url('/admin/master/siswa'), 'icon' => 'user', 'tone' => 'blue'],
                        ['label' => 'Data Kelas', 'href' => url('/admin/master/kelas'), 'icon' => 'building', 'tone' => 'teal'],
                        ['label' => 'Mata Pelajaran', 'href' => url('/admin/master/mata_pelajaran'), 'icon' => 'book', 'tone' => 'indigo'],
                        ['label' => 'Jadwal Pelajaran', 'href' => url('/admin/master/jadwal'), 'icon' => 'calendar', 'tone' => 'sky'],
                        ['label' => 'Jurnal / Harian', 'href' => url('/admin/jurnal'), 'icon' => 'document', 'tone' => 'brand'],
                        ['label' => 'Kurikulum', 'href' => url('/admin/kurikulum'), 'icon' => 'layers', 'tone' => 'purple'],
                        ['label' => 'Kelulusan XII', 'href' => url('/admin/kelulusan'), 'icon' => 'trophy', 'tone' => 'gold'],
                        ['label' => '8 Standar', 'href' => url('/admin/monitoring'), 'icon' => 'chart', 'tone' => 'emerald'],
                        ['label' => 'PPDB Online', 'href' => url('/admin/ppdb'), 'icon' => 'user-plus', 'tone' => 'teal'],
                    ],
                ],
                [
                    'heading' => 'Publikasi, Pengguna & Sistem',
                    'items' => [
                        ['label' => 'Blog & Berita', 'href' => url('/admin/post'), 'icon' => 'megaphone', 'tone' => 'blue'],
                        ['label' => 'Agenda Sekolah', 'href' => url('/admin/agenda'), 'icon' => 'calendar', 'tone' => 'amber'],
                        ['label' => 'Galeri Foto', 'href' => url('/admin/galeri/foto'), 'icon' => 'camera', 'tone' => 'sky'],
                        ['label' => 'Profil Sekolah', 'href' => url('/admin/profil_sekolah'), 'icon' => 'building', 'tone' => 'navy'],
                        ['label' => 'Manajemen User', 'href' => url('/admin/users/gtk'), 'icon' => 'shield', 'tone' => 'indigo'],
                        ['label' => 'Riwayat Aktivitas', 'href' => url('/admin/activity'), 'icon' => 'clipboard', 'tone' => 'purple'],
                        ['label' => 'Sync Dapodik', 'href' => url('/admin/utility/dapodik'), 'icon' => 'layers', 'tone' => 'teal'],
                        ['label' => 'Utility & APK', 'href' => url('/admin/utility?tab=mobile'), 'icon' => 'settings', 'tone' => 'gold'],
                        ['label' => 'Backup & Restore', 'href' => url('/admin/backup'), 'icon' => 'shield', 'tone' => 'rose'],
                    ],
                ],
            ];
        }

        if ($user->isSiswa()) {
            $flags = $this->siswaSeniorFlags($user);
            $akademik = [
                ['label' => 'Absensi Saya', 'href' => route('siswa.absensi'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Jadwal Pelajaran', 'href' => route('siswa.jadwal'), 'icon' => 'calendar', 'tone' => 'blue'],
                ['label' => 'Nilai & Asesmen', 'href' => route('siswa.nilai'), 'icon' => 'grade', 'tone' => 'purple'],
                ['label' => 'Mata Pelajaran', 'href' => route('siswa.mata_pelajaran'), 'icon' => 'book', 'tone' => 'sky'],
                ['label' => 'Materi Belajar', 'href' => route('siswa.materi'), 'icon' => 'layers', 'tone' => 'teal'],
            ];

            $bimbinganItems = [
                ['label' => 'Guru Wali', 'href' => route('siswa.bimbingan', ['tab' => 'guru_wali']), 'icon' => 'users', 'tone' => 'indigo'],
                ['label' => 'Pelanggaran & BK', 'href' => route('siswa.bimbingan', ['tab' => 'bk']), 'icon' => 'shield', 'tone' => 'rose'],
                ['label' => 'Ekstrakurikuler', 'href' => route('siswa.ekstrakurikuler'), 'icon' => 'trophy', 'tone' => 'orange'],
                ['label' => 'Wali Kelas', 'href' => route('siswa.wali_kelas'), 'icon' => 'user', 'tone' => 'blue'],
            ];

            $kelulusanItems = [];
            if ($flags['kelulusan']) {
                $kelulusanItems[] = ['label' => 'Info Kelulusan', 'href' => route('siswa.kelulusan'), 'icon' => 'trophy', 'tone' => 'gold'];
            }
            if ($flags['skl']) {
                $kelulusanItems[] = ['label' => 'SKL', 'href' => route('siswa.skl'), 'icon' => 'document', 'tone' => 'navy'];
            }
            if ($flags['e_ijazah']) {
                $kelulusanItems[] = ['label' => 'e-Ijazah', 'href' => route('siswa.e_ijazah'), 'icon' => 'clipboard', 'tone' => 'blue'];
            }

            $sections = [
                ['heading' => 'Akademik & Kehadiran', 'items' => $akademik],
                ['heading' => 'Bimbingan, BK & Ekstrakurikuler', 'items' => $bimbinganItems],
            ];

            if (!empty($kelulusanItems)) {
                $sections[] = ['heading' => 'Kelulusan Kelas XII', 'items' => $kelulusanItems];
            }

            $sections[] = [
                'heading' => 'Publikasi & Layanan Sekolah',
                'items' => [
                    ['label' => 'Blog Siswa', 'href' => url('/siswa/blog'), 'icon' => 'book', 'tone' => 'sky'],
                    ['label' => 'Agenda Saya', 'href' => url('/siswa/agenda'), 'icon' => 'calendar', 'tone' => 'amber'],
                    ['label' => 'Komentar', 'href' => url('/siswa/komentar'), 'icon' => 'mail', 'tone' => 'indigo'],
                    ['label' => 'Pusat Unduhan', 'href' => route('public.downloads'), 'icon' => 'document', 'tone' => 'emerald'],
                    ['label' => 'Pengumuman', 'href' => route('mobile.informasi', ['tab' => 'pengumuman']), 'icon' => 'megaphone', 'tone' => 'rose'],
                    ['label' => 'Riwayat Aktivitas', 'href' => route('siswa.activity_log'), 'icon' => 'history', 'tone' => 'purple'],
                    ['label' => 'Profil Saya', 'href' => route('mobile.profil'), 'icon' => 'user', 'tone' => 'navy'],
                ],
            ];

            return $sections;
        }

        $sections = [];

        $roleMenus = $this->roleSpecificItems($activeRole);
        if (!empty($roleMenus)) {
            $sections[] = [
                'heading' => 'Menu Peran Aktif: ' . $this->roleLabel($activeRole),
                'items' => $roleMenus,
            ];
        }

        $sections[] = [
            'heading' => 'Layanan Utama Guru / GTK',
            'items' => [
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'emerald'],
                ['label' => 'Rekap Absensi', 'href' => route('gtk.absensi.rekap'), 'icon' => 'check-circle', 'tone' => 'teal'],
                ['label' => 'Daftar Wajah', 'href' => route('gtk.wajah_mandiri'), 'icon' => 'camera', 'tone' => 'sky'],
                ['label' => 'Jadwal Mengajar', 'href' => route('gtk.jadwal'), 'icon' => 'calendar', 'tone' => 'gold'],
                ['label' => 'Jurnal Mengajar / Harian', 'href' => route('gtk.jurnal'), 'icon' => 'book', 'tone' => 'navy'],
                ['label' => 'Asesmen & Nilai', 'href' => route('gtk.asesmen'), 'icon' => 'grade', 'tone' => 'rose'],
                ['label' => 'Perangkat Ajar', 'href' => route('gtk.perangkat'), 'icon' => 'document', 'tone' => 'indigo'],
                ['label' => 'Materi LMS', 'href' => route('gtk.materi'), 'icon' => 'layers', 'tone' => 'blue'],
                ['label' => 'Remedial', 'href' => route('gtk.remedial'), 'icon' => 'clipboard', 'tone' => 'orange'],
                ['label' => 'Guru Wali', 'href' => route('gtk.guru_wali'), 'icon' => 'users', 'tone' => 'purple'],
                ['label' => 'Publikasi Blog', 'href' => route('gtk.blog'), 'icon' => 'megaphone', 'tone' => 'sky'],
                ['label' => 'Riwayat Aktivitas', 'href' => route('gtk.activity_log'), 'icon' => 'history', 'tone' => 'purple'],
                ['label' => 'Pusat Unduhan', 'href' => route('public.downloads'), 'icon' => 'document', 'tone' => 'emerald'],
            ],
        ];

        return $sections;
    }

    public function roleLabel(string $slug): string
    {
        return match ($slug) {
            'admin' => 'Administrator',
            'superadmin' => 'Super Admin',
            'operator' => 'Operator Sekolah',
            'siswa' => 'Siswa',
            'wali-kelas' => 'Wali Kelas',
            'perpustakaan' => 'Perpustakaan',
            'tata-usaha' => 'Tata Usaha',
            'kepala-sekolah' => 'Kepala Sekolah',
            'kurikulum' => 'Kurikulum',
            'sarpras' => 'Sarana & Prasarana',
            'bk' => 'Bimbingan Konseling',
            'humas' => 'Humas',
            'kesiswaan' => 'Kesiswaan',
            'bendahara-bos' => 'Bendahara BOS',
            default => 'Guru / GTK',
        };
    }

    /**
     * Mirror exact web sidebar Kelas XII conditional visibility rules.
     */
    public function siswaSeniorFlags(User $user): array
    {
        $isXII = function_exists('is_siswa_kelas_xii') && is_siswa_kelas_xii($user);
        if (!$isXII || !Schema::hasTable('settings')) {
            return ['is_xii' => false, 'kelulusan' => false, 'skl' => false, 'e_ijazah' => false];
        }

        $settings = DB::table('settings')
            ->whereIn('setting_key', ['siswa_kelulusan_enabled', 'siswa_skl_enabled', 'siswa_e_ijazah_enabled'])
            ->pluck('value', 'setting_key');

        return [
            'is_xii' => true,
            'kelulusan' => (string) ($settings['siswa_kelulusan_enabled'] ?? '0') === '1',
            'skl' => (string) ($settings['siswa_skl_enabled'] ?? '0') === '1',
            'e_ijazah' => (string) ($settings['siswa_e_ijazah_enabled'] ?? '0') === '1',
        ];
    }

    private function roleSpecificItems(string $role): array
    {
        return match ($role) {
            'wali-kelas' => [
                ['label' => 'Siswa Kelas', 'href' => url('/gtk/wali-kelas'), 'icon' => 'users', 'tone' => 'navy'],
                ['label' => 'Absen Kolektif', 'href' => url('/gtk/wali-kelas/absensi'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Rekap Harian', 'href' => url('/gtk/wali-kelas/rekap-harian'), 'icon' => 'calendar', 'tone' => 'gold'],
                ['label' => 'Daftar Wajah', 'href' => url('/gtk/wali-kelas/wajah'), 'icon' => 'camera', 'tone' => 'sky'],
                ['label' => 'Leger Nilai', 'href' => url('/gtk/wali-kelas/leger'), 'icon' => 'grade', 'tone' => 'rose'],
                ['label' => 'Leger Rapor', 'href' => url('/gtk/wali-kelas/leger-rapor'), 'icon' => 'document', 'tone' => 'indigo'],
                ['label' => 'Guru Pengajar', 'href' => url('/gtk/wali-kelas/guru'), 'icon' => 'book', 'tone' => 'teal'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'blue'],
                ['label' => 'Riwayat Data', 'href' => url('/gtk/wali-kelas/riwayat-perubahan'), 'icon' => 'clipboard', 'tone' => 'orange'],
            ],
            'perpustakaan' => [
                ['label' => 'Scan Barcode', 'href' => url('/gtk/perpustakaan/scan'), 'icon' => 'scan', 'tone' => 'emerald'],
                ['label' => 'Dashboard Perpus', 'href' => url('/gtk/perpustakaan'), 'icon' => 'chart', 'tone' => 'navy'],
                ['label' => 'Katalog Buku', 'href' => url('/gtk/perpustakaan/buku'), 'icon' => 'book', 'tone' => 'blue'],
                ['label' => 'Anggota', 'href' => url('/gtk/perpustakaan/anggota'), 'icon' => 'users', 'tone' => 'indigo'],
                ['label' => 'Peminjaman', 'href' => url('/gtk/perpustakaan/pinjam'), 'icon' => 'clipboard', 'tone' => 'gold'],
                ['label' => 'Pengembalian', 'href' => url('/gtk/perpustakaan/kembali'), 'icon' => 'layers', 'tone' => 'teal'],
                ['label' => 'Stock Opname', 'href' => url('/gtk/perpustakaan/stock-opname'), 'icon' => 'document', 'tone' => 'purple'],
                ['label' => 'Laporan Perpus', 'href' => url('/gtk/perpustakaan/laporan'), 'icon' => 'grade', 'tone' => 'rose'],
                ['label' => 'Kategori Buku', 'href' => url('/gtk/perpustakaan/kategori'), 'icon' => 'grid', 'tone' => 'sky'],
                ['label' => 'Serial Control', 'href' => url('/gtk/perpustakaan/serial-control'), 'icon' => 'document', 'tone' => 'amber'],
                ['label' => 'Pengaturan', 'href' => url('/gtk/perpustakaan/pengaturan'), 'icon' => 'settings', 'tone' => 'orange'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'blue'],
            ],
            'tata-usaha' => [
                ['label' => 'Dashboard TU', 'href' => url('/gtk/tata-usaha'), 'icon' => 'chart', 'tone' => 'navy'],
                ['label' => 'Surat Masuk', 'href' => url('/gtk/tata-usaha/surat-masuk'), 'icon' => 'mail', 'tone' => 'blue'],
                ['label' => 'Surat Keluar', 'href' => url('/gtk/tata-usaha/surat-keluar'), 'icon' => 'clipboard', 'tone' => 'sky'],
                ['label' => 'Perubahan Data', 'href' => url('/gtk/tata-usaha/perubahan-data'), 'icon' => 'document', 'tone' => 'gold'],
                ['label' => 'Absen Siswa', 'href' => url('/gtk/tata-usaha/rekap-absen-siswa'), 'icon' => 'users', 'tone' => 'emerald'],
                ['label' => 'Absen GTK', 'href' => url('/gtk/tata-usaha/rekap-absen-gtk'), 'icon' => 'check-circle', 'tone' => 'teal'],
                ['label' => 'Log Absensi', 'href' => url('/admin/absensi/logs'), 'icon' => 'calendar-check', 'tone' => 'rose'],
                ['label' => 'Notulen Rapat', 'href' => url('/gtk/tata-usaha/notulen-rapat'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => 'Kartu Pelajar', 'href' => url('/gtk/tata-usaha/kartu-pelajar'), 'icon' => 'user', 'tone' => 'purple'],
                ['label' => 'Masa Kerja GTK', 'href' => url('/gtk/tata-usaha/masa-kerja'), 'icon' => 'calendar', 'tone' => 'amber'],
                ['label' => 'Mata Pelajaran', 'href' => url('/admin/master/mata_pelajaran'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => 'Jurusan', 'href' => url('/admin/master/jurusan'), 'icon' => 'building', 'tone' => 'teal'],
                ['label' => 'Tahun Ajaran', 'href' => url('/admin/master/tahun_ajaran'), 'icon' => 'calendar', 'tone' => 'gold'],
                ['label' => 'Kelas', 'href' => url('/admin/master/kelas'), 'icon' => 'building', 'tone' => 'sky'],
                ['label' => 'Jadwal Pelajaran', 'href' => url('/admin/master/jadwal'), 'icon' => 'calendar', 'tone' => 'blue'],
                ['label' => 'Data GTK', 'href' => url('/admin/master/gtk'), 'icon' => 'users', 'tone' => 'navy'],
                ['label' => 'Guru Wali', 'href' => url('/admin/master/guru_wali'), 'icon' => 'users', 'tone' => 'teal'],
                ['label' => 'Data Siswa', 'href' => url('/admin/master/siswa'), 'icon' => 'user', 'tone' => 'blue'],
                ['label' => 'Leger Rapor', 'href' => url('/admin/master/siswa/leger_rapor'), 'icon' => 'grade', 'tone' => 'purple'],
                ['label' => 'Data Alumni', 'href' => url('/admin/alumni'), 'icon' => 'trophy', 'tone' => 'amber'],
                ['label' => 'Kalender Akad.', 'href' => url('/calendar'), 'icon' => 'calendar', 'tone' => 'emerald'],
                ['label' => 'Pindah Kelas', 'href' => url('/admin/akademik/pindah_kelas'), 'icon' => 'layers', 'tone' => 'sky'],
                ['label' => 'Kenaikan Kelas', 'href' => url('/admin/akademik/kenaikan_kelas'), 'icon' => 'chart', 'tone' => 'emerald'],
                ['label' => 'Materi (LMS)', 'href' => url('/admin/materi'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => 'Kelulusan XII', 'href' => url('/gtk/tata-usaha/kelulusan'), 'icon' => 'trophy', 'tone' => 'gold'],
                ['label' => 'Jurnal Harian', 'href' => route('gtk.jurnal'), 'icon' => 'book', 'tone' => 'navy'],
                ['label' => 'Monitor Jurnal', 'href' => url('/gtk/tata-usaha/jurnal'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => 'Asesmen & Nilai', 'href' => url('/gtk/tata-usaha/asesmen'), 'icon' => 'grade', 'tone' => 'orange'],
                ['label' => 'Remedial', 'href' => url('/gtk/tata-usaha/remedial'), 'icon' => 'clipboard', 'tone' => 'rose'],
                ['label' => 'Setting Absen', 'href' => url('/admin/absensi/settings'), 'icon' => 'settings', 'tone' => 'purple'],
            ],
            'kepala-sekolah' => [
                ['label' => 'Dashboard KS', 'href' => url('/gtk/kepala-sekolah'), 'icon' => 'chart', 'tone' => 'navy'],
                ['label' => 'Supervisi', 'href' => url('/gtk/kepala-sekolah/supervisi-akademik'), 'icon' => 'clipboard', 'tone' => 'blue'],
                ['label' => 'Validasi Dok.', 'href' => url('/gtk/kepala-sekolah/validasi-dokumen'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Lap. Kinerja', 'href' => url('/gtk/kepala-sekolah/laporan-kinerja'), 'icon' => 'grade', 'tone' => 'gold'],
                ['label' => 'Mon. Absensi', 'href' => url('/gtk/kepala-sekolah/monitoring-absensi'), 'icon' => 'calendar-check', 'tone' => 'teal'],
                ['label' => 'Mon. Jurnal', 'href' => url('/gtk/kepala-sekolah/monitoring-jurnal'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => '8 Standar', 'href' => url('/admin/monitoring'), 'icon' => 'shield', 'tone' => 'purple'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'user', 'tone' => 'sky'],
                ['label' => 'Jurnal Saya', 'href' => route('gtk.jurnal'), 'icon' => 'document', 'tone' => 'rose'],
            ],
            'kurikulum' => [
                ['label' => 'Dashboard', 'href' => url('/gtk/kurikulum'), 'icon' => 'chart', 'tone' => 'navy'],
                ['label' => 'Verif. Perangkat', 'href' => url('/gtk/kurikulum/verifikasi_perangkat'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'PK Kurikulum', 'href' => url('/gtk/kurikulum/perencanaan/pk'), 'icon' => 'clipboard', 'tone' => 'blue'],
                ['label' => 'Dok. KTSP', 'href' => url('/gtk/kurikulum/perencanaan/dokumen'), 'icon' => 'document', 'tone' => 'sky'],
                ['label' => 'Jurnal KBM', 'href' => url('/gtk/kurikulum/jurnal'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => '8 Standar', 'href' => url('/admin/monitoring'), 'icon' => 'layers', 'tone' => 'gold'],
                ['label' => 'Mata Pelajaran', 'href' => url('/admin/master/mata_pelajaran'), 'icon' => 'grade', 'tone' => 'purple'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'teal'],
                ['label' => 'Jadwal Saya', 'href' => route('gtk.jadwal'), 'icon' => 'calendar', 'tone' => 'rose'],
            ],
            'sarpras' => [
                ['label' => 'Dashboard', 'href' => url('/gtk/sarpras'), 'icon' => 'chart', 'tone' => 'navy'],
                ['label' => 'Inventaris', 'href' => url('/gtk/sarpras/inventaris'), 'icon' => 'layers', 'tone' => 'blue'],
                ['label' => 'Ruangan', 'href' => url('/gtk/sarpras/ruang'), 'icon' => 'building', 'tone' => 'teal'],
                ['label' => 'Alat & Mesin', 'href' => url('/gtk/sarpras/alat'), 'icon' => 'settings', 'tone' => 'gold'],
                ['label' => 'Komputer', 'href' => url('/gtk/sarpras/komputer'), 'icon' => 'phone', 'tone' => 'indigo'],
                ['label' => 'Peminjaman', 'href' => url('/gtk/sarpras/peminjaman'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Lap. Pinjam', 'href' => url('/gtk/sarpras/laporan_peminjaman'), 'icon' => 'book', 'tone' => 'rose'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'sky'],
                ['label' => 'Tanah & Bang.', 'href' => url('/gtk/sarpras/tanah_bangunan'), 'icon' => 'building', 'tone' => 'amber'],
                ['label' => 'Angkutan', 'href' => url('/gtk/sarpras/angkutan'), 'icon' => 'clipboard', 'tone' => 'orange'],
                ['label' => 'Inv. Buku', 'href' => url('/gtk/sarpras/buku'), 'icon' => 'document', 'tone' => 'purple'],
            ],
            'bk' => [
                ['label' => 'Dashboard BK', 'href' => url('/gtk/bk'), 'icon' => 'chart', 'tone' => 'navy'],
                ['label' => 'Konseling', 'href' => url('/gtk/bk/konseling'), 'icon' => 'users', 'tone' => 'blue'],
                ['label' => 'Pelanggaran', 'href' => url('/gtk/bk/pelanggaran'), 'icon' => 'clipboard', 'tone' => 'rose'],
                ['label' => 'Home Visit', 'href' => url('/gtk/bk/home_visit'), 'icon' => 'calendar', 'tone' => 'gold'],
                ['label' => 'Referensi BK', 'href' => url('/gtk/bk/referensi'), 'icon' => 'book', 'tone' => 'teal'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'emerald'],
                ['label' => 'Guru Wali', 'href' => route('gtk.guru_wali'), 'icon' => 'user', 'tone' => 'indigo'],
                ['label' => 'Jadwal Saya', 'href' => route('gtk.jadwal'), 'icon' => 'document', 'tone' => 'sky'],
            ],
            'humas' => [
                ['label' => 'Dashboard', 'href' => url('/gtk/humas'), 'icon' => 'chart', 'tone' => 'navy'],
                ['label' => 'Program Humas', 'href' => url('/gtk/humas/program'), 'icon' => 'clipboard', 'tone' => 'blue'],
                ['label' => 'Prestasi', 'href' => url('/gtk/humas/prestasi'), 'icon' => 'trophy', 'tone' => 'gold'],
                ['label' => 'Agenda', 'href' => url('/gtk/humas/agenda'), 'icon' => 'calendar', 'tone' => 'teal'],
                ['label' => 'Galeri Foto', 'href' => url('/gtk/humas/galeri/foto'), 'icon' => 'camera', 'tone' => 'indigo'],
                ['label' => 'Galeri Video', 'href' => url('/gtk/humas/galeri/video'), 'icon' => 'megaphone', 'tone' => 'rose'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'emerald'],
                ['label' => 'Jadwal Saya', 'href' => route('gtk.jadwal'), 'icon' => 'book', 'tone' => 'sky'],
            ],
            'kesiswaan' => [
                ['label' => 'Dashboard', 'href' => url('/gtk/kesiswaan'), 'icon' => 'chart', 'tone' => 'navy'],
                ['label' => 'Program', 'href' => url('/gtk/kesiswaan/program'), 'icon' => 'calendar', 'tone' => 'blue'],
                ['label' => 'Ekskul', 'href' => url('/gtk/kesiswaan/ekskul'), 'icon' => 'users', 'tone' => 'teal'],
                ['label' => 'Prestasi', 'href' => url('/gtk/kesiswaan/prestasi'), 'icon' => 'trophy', 'tone' => 'gold'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'emerald'],
                ['label' => 'Jadwal Saya', 'href' => route('gtk.jadwal'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => 'Jurnal Guru', 'href' => route('gtk.jurnal'), 'icon' => 'document', 'tone' => 'sky'],
                ['label' => 'Materi LMS', 'href' => route('gtk.materi'), 'icon' => 'layers', 'tone' => 'rose'],
            ],
            'bendahara-bos' => [
                ['label' => 'Dashboard BOS', 'href' => url('/gtk/bendahara-bos'), 'icon' => 'wallet', 'tone' => 'navy'],
                ['label' => 'Pemasukan', 'href' => url('/gtk/bendahara-bos/pemasukan'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Pengeluaran', 'href' => url('/gtk/bendahara-bos/pengeluaran'), 'icon' => 'clipboard', 'tone' => 'rose'],
                ['label' => 'Laporan BOS', 'href' => url('/gtk/bendahara-bos/laporan'), 'icon' => 'document', 'tone' => 'gold'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'teal'],
                ['label' => 'Rekap Absen', 'href' => route('gtk.absensi.rekap'), 'icon' => 'calendar', 'tone' => 'amber'],
                ['label' => 'Jadwal Saya', 'href' => route('gtk.jadwal'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => 'Profil Saya', 'href' => route('mobile.profil'), 'icon' => 'user', 'tone' => 'sky'],
            ],
            default => [],
        };
    }
}
