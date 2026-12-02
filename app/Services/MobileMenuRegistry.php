<?php

namespace App\Services;

use App\Models\User;

class MobileMenuRegistry
{
    /**
     * Return 3x3 home grid tailored to the user's active level/role (GTK roles & Siswa).
     */
    public function homeGrid(User $user, string $activeRole): array
    {
        if ($user->isSiswa()) {
            return [
                ['label' => 'Absensi Saya', 'href' => route('siswa.absensi'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Jadwal Pelajaran', 'href' => route('siswa.jadwal'), 'icon' => 'calendar', 'tone' => 'blue'],
                ['label' => 'Mata Pelajaran', 'href' => route('siswa.mata_pelajaran'), 'icon' => 'grade', 'tone' => 'purple'],
                ['label' => 'Materi Belajar', 'href' => route('siswa.materi'), 'icon' => 'layers', 'tone' => 'teal'],
                ['label' => 'Wali Kelas', 'href' => route('siswa.wali_kelas'), 'icon' => 'users', 'tone' => 'indigo'],
                ['label' => 'Kelulusan', 'href' => route('siswa.kelulusan'), 'icon' => 'trophy', 'tone' => 'amber'],
                ['label' => 'SKL / e-Ijazah', 'href' => route('siswa.skl'), 'icon' => 'document', 'tone' => 'sky'],
                ['label' => 'Pengumuman', 'href' => route('mobile.informasi', ['tab' => 'pengumuman']), 'icon' => 'megaphone', 'tone' => 'rose'],
                ['label' => 'Menu Siswa', 'href' => route('mobile.menu'), 'icon' => 'grid', 'tone' => 'brand'],
            ];
        }

        $roleMenus = $this->roleSpecificItems($activeRole);
        if (!empty($roleMenus)) {
            $top = array_slice($roleMenus, 0, 8);
            $top[] = ['label' => 'Semua Menu', 'href' => route('mobile.menu'), 'icon' => 'grid', 'tone' => 'brand'];
            return $top;
        }

        return [
            ['label' => 'Absensi', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'blue'],
            ['label' => 'Jurnal Guru', 'href' => route('gtk.jurnal'), 'icon' => 'book', 'tone' => 'brand'],
            ['label' => 'Asesmen & Nilai', 'href' => route('gtk.asesmen'), 'icon' => 'grade', 'tone' => 'rose'],
            ['label' => 'Perangkat Ajar', 'href' => route('gtk.perangkat'), 'icon' => 'document', 'tone' => 'sky'],
            ['label' => 'Jadwal', 'href' => route('gtk.jadwal'), 'icon' => 'calendar', 'tone' => 'amber'],
            ['label' => 'Materi LMS', 'href' => route('gtk.materi'), 'icon' => 'layers', 'tone' => 'teal'],
            ['label' => 'Remedial', 'href' => route('gtk.remedial'), 'icon' => 'clipboard', 'tone' => 'orange'],
            ['label' => 'Guru Wali', 'href' => route('gtk.guru_wali'), 'icon' => 'users', 'tone' => 'indigo'],
            ['label' => 'Semua Menu', 'href' => route('mobile.menu'), 'icon' => 'grid', 'tone' => 'emerald'],
        ];
    }

    /**
     * Full categorized menu sections for `/app/menu`.
     */
    public function fullMenuSections(User $user, string $activeRole): array
    {
        if ($user->isSiswa()) {
            return [
                [
                    'heading' => 'Menu Lengkap Siswa',
                    'items' => [
                        ['label' => 'Absensi Saya', 'href' => route('siswa.absensi'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                        ['label' => 'Jadwal Pelajaran', 'href' => route('siswa.jadwal'), 'icon' => 'calendar', 'tone' => 'blue'],
                        ['label' => 'Mata Pelajaran', 'href' => route('siswa.mata_pelajaran'), 'icon' => 'grade', 'tone' => 'purple'],
                        ['label' => 'Materi Belajar', 'href' => route('siswa.materi'), 'icon' => 'layers', 'tone' => 'teal'],
                        ['label' => 'Wali Kelas', 'href' => route('siswa.wali_kelas'), 'icon' => 'users', 'tone' => 'indigo'],
                        ['label' => 'SKL', 'href' => route('siswa.skl'), 'icon' => 'document', 'tone' => 'sky'],
                        ['label' => 'e-Ijazah', 'href' => route('siswa.e_ijazah'), 'icon' => 'clipboard', 'tone' => 'blue'],
                        ['label' => 'Cek Kelulusan', 'href' => route('siswa.kelulusan'), 'icon' => 'trophy', 'tone' => 'amber'],
                        ['label' => 'Pusat Unduhan', 'href' => route('public.downloads'), 'icon' => 'book', 'tone' => 'emerald'],
                        ['label' => 'Ekstrakurikuler', 'href' => route('public.extracurricular'), 'icon' => 'trophy', 'tone' => 'orange'],
                        ['label' => 'Pengumuman', 'href' => route('mobile.informasi', ['tab' => 'pengumuman']), 'icon' => 'megaphone', 'tone' => 'rose'],
                        ['label' => 'Profil Saya', 'href' => route('mobile.profil'), 'icon' => 'user', 'tone' => 'brand'],
                    ],
                ],
            ];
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
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'blue'],
                ['label' => 'Rekap Absensi', 'href' => route('gtk.absensi.rekap'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Daftar Wajah', 'href' => route('gtk.wajah_mandiri'), 'icon' => 'user', 'tone' => 'sky'],
                ['label' => 'Jadwal Mengajar', 'href' => route('gtk.jadwal'), 'icon' => 'calendar', 'tone' => 'amber'],
                ['label' => 'Jurnal Mengajar', 'href' => route('gtk.jurnal'), 'icon' => 'book', 'tone' => 'brand'],
                ['label' => 'Asesmen & Nilai', 'href' => route('gtk.asesmen'), 'icon' => 'grade', 'tone' => 'rose'],
                ['label' => 'Perangkat Ajar', 'href' => route('gtk.perangkat'), 'icon' => 'document', 'tone' => 'indigo'],
                ['label' => 'Materi LMS', 'href' => route('gtk.materi'), 'icon' => 'layers', 'tone' => 'teal'],
                ['label' => 'Remedial', 'href' => route('gtk.remedial'), 'icon' => 'clipboard', 'tone' => 'orange'],
                ['label' => 'Guru Wali', 'href' => route('gtk.guru_wali'), 'icon' => 'users', 'tone' => 'purple'],
                ['label' => 'Publikasi Blog', 'href' => route('gtk.blog'), 'icon' => 'megaphone', 'tone' => 'sky'],
                ['label' => 'Pusat Unduhan', 'href' => route('public.downloads'), 'icon' => 'document', 'tone' => 'emerald'],
            ],
        ];

        $extraRoles = collect($user->getAvailableRoles())->values();
        if ($extraRoles->count() > 1) {
            $roleSwitchItems = [];
            foreach ($extraRoles as $r) {
                $slug = (string) ($r['slug'] ?? 'gtk');
                $roleSwitchItems[] = [
                    'label' => (string) ($r['name'] ?? $this->roleLabel($slug)),
                    'href' => route('switch.role', $slug),
                    'icon' => 'grid',
                    'tone' => $slug === $activeRole ? 'brand' : 'indigo',
                ];
            }
            $sections[] = [
                'heading' => 'Ganti Peran / Tugas Tambahan',
                'items' => $roleSwitchItems,
            ];
        }

        return $sections;
    }

    public function roleLabel(string $slug): string
    {
        return match ($slug) {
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

    private function roleSpecificItems(string $role): array
    {
        return match ($role) {
            'wali-kelas' => [
                ['label' => 'Siswa Kelas', 'href' => url('/gtk/wali-kelas'), 'icon' => 'users', 'tone' => 'brand'],
                ['label' => 'Absen Kolektif', 'href' => url('/gtk/wali-kelas/absensi'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Rekap Harian', 'href' => url('/gtk/wali-kelas/rekap-harian'), 'icon' => 'calendar', 'tone' => 'amber'],
                ['label' => 'Daftar Wajah', 'href' => url('/gtk/wali-kelas/wajah'), 'icon' => 'user', 'tone' => 'sky'],
                ['label' => 'Leger Nilai', 'href' => url('/gtk/wali-kelas/leger'), 'icon' => 'grade', 'tone' => 'rose'],
                ['label' => 'Leger Rapor', 'href' => url('/gtk/wali-kelas/leger-rapor'), 'icon' => 'document', 'tone' => 'indigo'],
                ['label' => 'Guru Pengajar', 'href' => url('/gtk/wali-kelas/guru'), 'icon' => 'book', 'tone' => 'teal'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'blue'],
                ['label' => 'Riwayat Data', 'href' => url('/gtk/wali-kelas/riwayat-perubahan'), 'icon' => 'clipboard', 'tone' => 'orange'],
            ],
            'perpustakaan' => [
                ['label' => 'Dashboard Perpus', 'href' => url('/gtk/perpustakaan'), 'icon' => 'grid', 'tone' => 'brand'],
                ['label' => 'Scan Barcode', 'href' => url('/gtk/perpustakaan/scan'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Katalog Buku', 'href' => url('/gtk/perpustakaan/buku'), 'icon' => 'book', 'tone' => 'blue'],
                ['label' => 'Anggota', 'href' => url('/gtk/perpustakaan/anggota'), 'icon' => 'users', 'tone' => 'indigo'],
                ['label' => 'Peminjaman', 'href' => url('/gtk/perpustakaan/pinjam'), 'icon' => 'clipboard', 'tone' => 'amber'],
                ['label' => 'Pengembalian', 'href' => url('/gtk/perpustakaan/kembali'), 'icon' => 'layers', 'tone' => 'teal'],
                ['label' => 'Stock Opname', 'href' => url('/gtk/perpustakaan/stock-opname'), 'icon' => 'document', 'tone' => 'purple'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'sky'],
                ['label' => 'Laporan Perpus', 'href' => url('/gtk/perpustakaan/laporan'), 'icon' => 'grade', 'tone' => 'rose'],
            ],
            'tata-usaha' => [
                ['label' => 'Dashboard TU', 'href' => url('/gtk/tata-usaha'), 'icon' => 'grid', 'tone' => 'brand'],
                ['label' => 'Surat Masuk', 'href' => url('/gtk/tata-usaha/surat-masuk'), 'icon' => 'document', 'tone' => 'blue'],
                ['label' => 'Surat Keluar', 'href' => url('/gtk/tata-usaha/surat-keluar'), 'icon' => 'clipboard', 'tone' => 'sky'],
                ['label' => 'Notulen Rapat', 'href' => url('/gtk/tata-usaha/notulen-rapat'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => 'Kartu Pelajar', 'href' => url('/gtk/tata-usaha/kartu-pelajar'), 'icon' => 'user', 'tone' => 'teal'],
                ['label' => 'Masa Kerja', 'href' => url('/gtk/tata-usaha/masa-kerja'), 'icon' => 'calendar', 'tone' => 'amber'],
                ['label' => 'Absen Siswa', 'href' => url('/gtk/tata-usaha/rekap-absen-siswa'), 'icon' => 'users', 'tone' => 'emerald'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'rose'],
                ['label' => 'Absen GTK', 'href' => url('/gtk/tata-usaha/rekap-absen-gtk'), 'icon' => 'check-circle', 'tone' => 'purple'],
            ],
            'kepala-sekolah' => [
                ['label' => 'Dashboard', 'href' => url('/gtk/kepala-sekolah'), 'icon' => 'grid', 'tone' => 'brand'],
                ['label' => 'Supervisi', 'href' => url('/gtk/kepala-sekolah/supervisi-akademik'), 'icon' => 'clipboard', 'tone' => 'blue'],
                ['label' => 'Validasi Dok.', 'href' => url('/gtk/kepala-sekolah/validasi-dokumen'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Lap. Kinerja', 'href' => url('/gtk/kepala-sekolah/laporan-kinerja'), 'icon' => 'grade', 'tone' => 'amber'],
                ['label' => 'Mon. Absensi', 'href' => url('/gtk/kepala-sekolah/monitoring-absensi'), 'icon' => 'calendar-check', 'tone' => 'teal'],
                ['label' => 'Mon. Jurnal', 'href' => url('/gtk/kepala-sekolah/monitoring-jurnal'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'user', 'tone' => 'sky'],
                ['label' => 'Jurnal Saya', 'href' => route('gtk.jurnal'), 'icon' => 'document', 'tone' => 'rose'],
            ],
            'kurikulum' => [
                ['label' => 'Dashboard', 'href' => url('/gtk/kurikulum'), 'icon' => 'grid', 'tone' => 'brand'],
                ['label' => 'Perencanaan PK', 'href' => url('/gtk/kurikulum/pk'), 'icon' => 'clipboard', 'tone' => 'blue'],
                ['label' => 'Dok. Kurikulum', 'href' => url('/gtk/kurikulum/dokumen'), 'icon' => 'document', 'tone' => 'sky'],
                ['label' => 'Verif. Perangkat', 'href' => url('/gtk/kurikulum/verifikasi_perangkat'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Jurnal KBM', 'href' => url('/gtk/kurikulum/jurnal'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => 'Monitoring', 'href' => url('/gtk/kurikulum/monitoring'), 'icon' => 'layers', 'tone' => 'amber'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'teal'],
                ['label' => 'Jadwal Saya', 'href' => route('gtk.jadwal'), 'icon' => 'calendar', 'tone' => 'rose'],
            ],
            'sarpras' => [
                ['label' => 'Dashboard', 'href' => url('/gtk/sarpras'), 'icon' => 'grid', 'tone' => 'brand'],
                ['label' => 'Inventaris', 'href' => url('/gtk/sarpras/inventaris'), 'icon' => 'layers', 'tone' => 'blue'],
                ['label' => 'Ruangan', 'href' => url('/gtk/sarpras/ruang'), 'icon' => 'document', 'tone' => 'teal'],
                ['label' => 'Alat & Mesin', 'href' => url('/gtk/sarpras/alat'), 'icon' => 'clipboard', 'tone' => 'amber'],
                ['label' => 'Komputer', 'href' => url('/gtk/sarpras/komputer'), 'icon' => 'phone', 'tone' => 'indigo'],
                ['label' => 'Peminjaman', 'href' => url('/gtk/sarpras/peminjaman'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Lap. Pinjam', 'href' => url('/gtk/sarpras/laporan_peminjaman'), 'icon' => 'book', 'tone' => 'rose'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'sky'],
            ],
            'bk' => [
                ['label' => 'Dashboard BK', 'href' => url('/gtk/bk'), 'icon' => 'grid', 'tone' => 'brand'],
                ['label' => 'Konseling', 'href' => url('/gtk/bk/konseling'), 'icon' => 'users', 'tone' => 'blue'],
                ['label' => 'Pelanggaran', 'href' => url('/gtk/bk/pelanggaran'), 'icon' => 'clipboard', 'tone' => 'rose'],
                ['label' => 'Home Visit', 'href' => url('/gtk/bk/home_visit'), 'icon' => 'calendar', 'tone' => 'amber'],
                ['label' => 'Referensi BK', 'href' => url('/gtk/bk/referensi'), 'icon' => 'book', 'tone' => 'teal'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'emerald'],
                ['label' => 'Guru Wali', 'href' => route('gtk.guru_wali'), 'icon' => 'user', 'tone' => 'indigo'],
                ['label' => 'Jadwal Saya', 'href' => route('gtk.jadwal'), 'icon' => 'document', 'tone' => 'sky'],
            ],
            'humas' => [
                ['label' => 'Dashboard', 'href' => url('/gtk/humas'), 'icon' => 'grid', 'tone' => 'brand'],
                ['label' => 'Program Humas', 'href' => url('/gtk/humas/program'), 'icon' => 'clipboard', 'tone' => 'blue'],
                ['label' => 'Prestasi', 'href' => url('/gtk/humas/prestasi'), 'icon' => 'trophy', 'tone' => 'amber'],
                ['label' => 'Agenda', 'href' => url('/gtk/humas/agenda'), 'icon' => 'calendar', 'tone' => 'teal'],
                ['label' => 'Galeri Foto', 'href' => url('/gtk/humas/galeri/foto'), 'icon' => 'layers', 'tone' => 'indigo'],
                ['label' => 'Galeri Video', 'href' => url('/gtk/humas/galeri/video'), 'icon' => 'megaphone', 'tone' => 'rose'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'emerald'],
                ['label' => 'Jadwal Saya', 'href' => route('gtk.jadwal'), 'icon' => 'book', 'tone' => 'sky'],
            ],
            'kesiswaan' => [
                ['label' => 'Dashboard', 'href' => url('/gtk/kesiswaan'), 'icon' => 'grid', 'tone' => 'brand'],
                ['label' => 'Program', 'href' => url('/gtk/kesiswaan/program'), 'icon' => 'calendar', 'tone' => 'blue'],
                ['label' => 'Ekskul', 'href' => url('/gtk/kesiswaan/ekskul'), 'icon' => 'users', 'tone' => 'teal'],
                ['label' => 'Prestasi', 'href' => url('/gtk/kesiswaan/prestasi'), 'icon' => 'trophy', 'tone' => 'amber'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'emerald'],
                ['label' => 'Jadwal Saya', 'href' => route('gtk.jadwal'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => 'Jurnal Guru', 'href' => route('gtk.jurnal'), 'icon' => 'document', 'tone' => 'sky'],
                ['label' => 'Materi LMS', 'href' => route('gtk.materi'), 'icon' => 'layers', 'tone' => 'rose'],
            ],
            'bendahara-bos' => [
                ['label' => 'Dashboard BOS', 'href' => url('/gtk/bendahara-bos'), 'icon' => 'grid', 'tone' => 'brand'],
                ['label' => 'Pemasukan', 'href' => url('/gtk/bendahara-bos/pemasukan'), 'icon' => 'check-circle', 'tone' => 'emerald'],
                ['label' => 'Pengeluaran', 'href' => url('/gtk/bendahara-bos/pengeluaran'), 'icon' => 'clipboard', 'tone' => 'rose'],
                ['label' => 'Laporan BOS', 'href' => url('/gtk/bendahara-bos/laporan'), 'icon' => 'document', 'tone' => 'blue'],
                ['label' => 'Absensi Saya', 'href' => route('gtk.absensi'), 'icon' => 'calendar-check', 'tone' => 'teal'],
                ['label' => 'Rekap Absen', 'href' => route('gtk.absensi.rekap'), 'icon' => 'calendar', 'tone' => 'amber'],
                ['label' => 'Jadwal Saya', 'href' => route('gtk.jadwal'), 'icon' => 'book', 'tone' => 'indigo'],
                ['label' => 'Profil Saya', 'href' => route('mobile.profil'), 'icon' => 'user', 'tone' => 'sky'],
            ],
            default => [],
        };
    }
}
