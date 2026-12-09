<?php

namespace App\Helpers;

class MenuHelper
{
    public static function getMenuGroups()
    {
        return [
            [
                'title' => 'Utama',
                'items' => [
                    [
                        'icon' => 'dashboard',
                        'name' => 'Beranda',
                        'path' => '/admin',
                    ],
                ],
            ],
            [
                'title' => 'Data Master & Akademik',
                'items' => [
                    [
                        'icon' => 'database',
                        'name' => 'Master Data',
                        'subItems' => [
                            ['name' => 'Mata Pelajaran', 'path' => '/admin/master/mata_pelajaran'],
                            ['name' => 'Jurusan', 'path' => '/admin/master/jurusan'],
                            ['name' => 'Tahun Ajaran', 'path' => '/admin/master/tahun_ajaran'],
                            ['name' => 'Kelas', 'path' => '/admin/master/kelas'],
                            ['name' => 'Jadwal Pelajaran', 'path' => '/admin/master/jadwal'],
                            ['name' => 'Data GTK', 'path' => '/admin/master/gtk'],
                            ['name' => 'Guru Wali', 'path' => '/admin/master/guru_wali'],
                            ['name' => 'Data Siswa', 'path' => '/admin/master/siswa'],
                            ['name' => 'Leger Rapor Siswa', 'path' => '/admin/master/siswa/leger_rapor'],
                            ['name' => 'Data Alumni', 'path' => '/admin/alumni'],
                        ],
                    ],
                    [
                        'icon' => 'list',
                        'name' => 'Referensi',
                        'subItems' => [
                            ['name' => 'Data Agama', 'path' => '/admin/master/agama'],
                            ['name' => 'Status Pegawai', 'path' => '/admin/master/ref/status_pegawai'],
                            ['name' => 'Jenis PTK', 'path' => '/admin/master/ref/jenis_ptk'],
                            ['name' => 'Tugas Tambahan', 'path' => '/admin/master/ref/tugas_tambahan'],
                            ['name' => 'Pangkat/Gol', 'path' => '/admin/master/ref/pangkat_golongan'],
                            ['name' => 'Sumber Gaji', 'path' => '/admin/master/ref/sumber_gaji'],
                            ['name' => 'Status Kawin', 'path' => '/admin/master/ref/status_kawin'],
                            ['name' => 'Pekerjaan', 'path' => '/admin/master/ref/pekerjaan'],
                            ['name' => 'Lembaga Angkat', 'path' => '/admin/master/ref/lembaga_angkat'],
                            ['name' => 'Bank', 'path' => '/admin/master/ref/bank'],
                            ['name' => 'Jenis Tinggal', 'path' => '/admin/master/ref/jenis_tinggal'],
                            ['name' => 'Jenjang Pendidikan', 'path' => '/admin/master/ref/jenjang_pendidikan'],
                            ['name' => 'Penghasilan', 'path' => '/admin/master/ref/penghasilan'],
                        ],
                    ],
                    [
                        'icon' => 'calendar',
                        'name' => 'Akademik',
                        'subItems' => [
                            ['name' => 'Pindah Kelas', 'path' => '/admin/akademik/pindah_kelas'],
                            ['name' => 'Kenaikan Kelas', 'path' => '/admin/akademik/kenaikan_kelas'],
                        ],
                    ],
                    [
                        'icon' => 'book',
                        'name' => 'Materi Belajar (LMS)',
                        'path' => '/admin/materi',
                    ],
                    [
                        'icon' => 'users',
                        'name' => 'PPDB Online',
                        'subItems' => [
                            ['name' => 'Pengaturan', 'path' => '/admin/ppdb/settings'],
                            ['name' => 'Calon PD Baru', 'path' => '/admin/ppdb/registrations'],
                            ['name' => 'Gel. Pendaftaran', 'path' => '/admin/ppdb/waves'],
                            ['name' => 'Kuota Penerimaan', 'path' => '/admin/ppdb/quotas'],
                            ['name' => 'Jalur Pendaftaran', 'path' => '/admin/ppdb/paths'],
                            ['name' => 'Proses Seleksi', 'path' => '/admin/ppdb/selection'],
                            ['name' => 'Pendaftar Diterima', 'path' => '/admin/ppdb/accepted'],
                            ['name' => 'Pendaftar Tidak Diterima', 'path' => '/admin/ppdb/rejected'],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Monitoring & Evaluasi',
                'items' => [
                    [
                        'icon' => 'book',
                        'name' => 'Jurnal Mengajar / Harian',
                        'path' => '/admin/jurnal',
                    ],
                    [
                        'icon' => 'bar-chart',
                        'name' => 'Asesmen & Nilai',
                        'path' => '/admin/asesmen',
                    ],
                    [
                        'icon' => 'check-circle',
                        'name' => 'Remedial & Pengayaan',
                        'path' => '/admin/remedial',
                    ],
                    [
                        'icon' => 'target',
                        'name' => '8 Standar Pendidikan',
                        'path' => '/admin/monitoring',
                    ],
                ],
            ],
            [
                'title' => 'Manajemen Konten',
                'items' => [
                    [
                        'icon' => 'pencil',
                        'name' => 'Publikasi',
                        'subItems' => [
                            ['name' => 'Halaman Statis', 'path' => '/admin/halaman'],
                            ['name' => 'Blog', 'path' => '/admin/post'],
                            ['name' => 'Agenda', 'path' => '/admin/agenda'],
                            ['name' => 'Polling / Jajak Pendapat', 'path' => '/admin/polling'],
                            ['name' => 'Kategori', 'path' => '/admin/kategori'],
                            ['name' => 'Tag', 'path' => '/admin/tag'],
                            ['name' => 'Quote', 'path' => '/admin/quote'],
                            ['name' => 'Sambutan Kepsek', 'path' => '/admin/sambutan'],
                            ['name' => 'Struktur Organisasi', 'path' => '/admin/struktur-organisasi'],
                            ['name' => 'Komentar', 'path' => '/admin/komentar'],
                            ['name' => 'Link Terkait', 'path' => '/admin/link'],
                            ['name' => 'Ekstrakurikuler', 'path' => '/admin/ekstrakurikuler'],
                            ['name' => 'Prestasi', 'path' => '/admin/prestasi'],
                            ['name' => 'Fasilitas Sekolah', 'path' => '/admin/fasilitas'],
                        ],
                    ],
                    [
                        'icon' => 'camera',
                        'name' => 'Manajemen Absensi',
                        'subItems' => [
                            ['name' => 'Pengaturan Lokasi', 'path' => '/admin/absensi/settings'],
                            ['name' => 'Log Absensi', 'path' => '/admin/absensi/logs'],
                        ],
                    ],
                    [
                        'icon' => 'camera',
                        'name' => 'Media & Galeri',
                        'subItems' => [
                            ['name' => 'Galeri Foto', 'path' => '/admin/galeri/foto'],
                            ['name' => 'Galeri Video', 'path' => '/admin/galeri/video'],
                            ['name' => 'Slider', 'path' => '/admin/slider'],
                            ['name' => 'Download', 'path' => '/admin/download'],
                        ],
                    ],
                    [
                        'icon' => 'page',
                        'name' => 'Profil Sekolah',
                        'path' => '/admin/profil_sekolah',
                    ],
                ],
            ],
            [
                'title' => 'Interaksi & Pengguna',
                'items' => array_values(array_filter([
                    (function_exists('is_chat_enabled') && is_chat_enabled()) ? [
                        'icon' => 'chat',
                        'name' => 'Chat Sekolah',
                        'path' => '/chat',
                    ] : null,
                    [
                        'icon' => 'chat',
                        'name' => 'Interaksi',
                        'subItems' => [
                            ['name' => 'Buku Tamu', 'path' => '/admin/bukutamu'],
                            ['name' => 'Pesan Hubungi Kami', 'path' => '/admin/kontak'],
                        ],
                    ],
                    [
                        'icon' => 'file',
                        'name' => 'Permintaan Data',
                        'path' => '/admin/perubahan_data',
                    ],
                ])),
            ],
            [
                'title' => 'Sistem',
                'items' => [
                    [
                        'icon' => 'time',
                        'name' => 'Riwayat Aktivitas',
                        'subItems' => [
                            ['name' => 'Semua Aktivitas', 'path' => '/admin/activity'],
                            ['name' => 'Aktivitas GTK', 'path' => '/admin/activity/gtk'],
                        ],
                    ],
                    [
                        'icon' => 'users',
                        'name' => 'Manajemen Pengguna',
                        'subItems' => [
                            ['name' => 'Admin', 'path' => '/admin/users/admin'],
                            ['name' => 'GTK', 'path' => '/admin/users/gtk'],
                            ['name' => 'Siswa', 'path' => '/admin/users/siswa'],
                            ['name' => 'Role & Hak Akses', 'path' => '/admin/users/role'],
                        ],
                    ],
                    [
                        'icon' => 'gear',
                        'name' => 'Utilitas & Pengaturan',
                        'path' => '/admin/utility',
                    ],
                    [
                        'icon' => 'gear',
                        'name' => 'Maintenance Mode',
                        'path' => '/admin/utility?tab=maintenance',
                    ],
                    [
                        'icon' => 'database',
                        'name' => 'Backup & Restore',
                        'path' => '/admin/backup',
                    ],
                ],
            ],
            [
                'title' => 'Akun Saya',
                'items' => [
                    [
                        'icon' => 'user-circle',
                        'name' => 'Profil Akun',
                        'path' => '/admin/profile',
                    ],
                    [
                        'icon' => 'log-out',
                        'name' => 'Keluar',
                        'path' => '/auth/logout',
                    ],
                ],
            ],
        ];
    }

    public static function isActive($path)
    {
        return request()->is(ltrim($path, '/')) || request()->is(ltrim($path, '/') . '/*');
    }

    public static function getIconSvg($iconName)
    {
        $icons = [
            'dashboard' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="3" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.5"/></svg>',
            'globe' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.5"/><path d="M3.6 9h16.8M3.6 15h16.8" stroke="currentColor" stroke-width="1.5"/><path d="M12 3a15.3 15.3 0 0 1 4 9 15.3 15.3 0 0 1-4 9 15.3 15.3 0 0 1-4-9 15.3 15.3 0 0 1 4-9z" stroke="currentColor" stroke-width="1.5"/></svg>',
            'book' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" stroke="currentColor" stroke-width="1.5"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" stroke="currentColor" stroke-width="1.5"/></svg>',
            'database' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><ellipse cx="12" cy="5" rx="9" ry="3" stroke="currentColor" stroke-width="1.5"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3" stroke="currentColor" stroke-width="1.5"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5" stroke="currentColor" stroke-width="1.5"/></svg>',
            'check-circle' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="1.5"/><path d="M7.75 12L10.58 14.83L16.25 9.17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'task' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 11l3 3L22 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'chat' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'box' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" stroke="currentColor" stroke-width="1.5"/><polyline points="3.27 6.96 12 12.01 20.73 6.96" stroke="currentColor" stroke-width="1.5"/><line x1="12" y1="22.08" x2="12" y2="12" stroke="currentColor" stroke-width="1.5"/></svg>',
            'users' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="1.5"/><circle cx="9" cy="7" r="4" stroke="currentColor" stroke-width="1.5"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" stroke="currentColor" stroke-width="1.5"/></svg>',
            'user' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="7" r="4" stroke="currentColor" stroke-width="1.5"/></svg>',
            'user-circle' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="10" r="3" stroke="currentColor" stroke-width="1.5"/><path d="M6.168 18.849A4 4 0 0 1 10 16h4a4 4 0 0 1 3.832 2.849" stroke="currentColor" stroke-width="1.5"/></svg>',
            'calendar' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="4" width="18" height="18" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M16 2v4M8 2v4M3 10h18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
            'list' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><line x1="8" y1="6" x2="21" y2="6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><line x1="8" y1="12" x2="21" y2="12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><line x1="8" y1="18" x2="21" y2="18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><line x1="3" y1="6" x2="3.01" y2="6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><line x1="3" y1="12" x2="3.01" y2="12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><line x1="3" y1="18" x2="3.01" y2="18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
            'bar-chart' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><line x1="12" y1="20" x2="12" y2="10" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><line x1="18" y1="20" x2="18" y2="4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><line x1="6" y1="20" x2="6" y2="16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>',
            'target' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="12" r="6" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="12" r="2" stroke="currentColor" stroke-width="1.5"/></svg>',
            'pencil' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'camera' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z" stroke="currentColor" stroke-width="1.5"/><circle cx="12" cy="13" r="4" stroke="currentColor" stroke-width="1.5"/></svg>',
            'page' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 2v6h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'file' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 2v6h6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'time' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.5"/><polyline points="12 6 12 12 16 14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'gear' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.5"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z" stroke="currentColor" stroke-width="1.5"/></svg>',
            'log-out' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><polyline points="16 17 21 12 16 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/><line x1="21" y1="12" x2="9" y2="12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        ];

        return $icons[$iconName] ?? '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.5"/></svg>';
    }
}
