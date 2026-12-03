<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Seeder instalasi awal untuk sekolah baru (100% idempoten & aman).
 * Hanya mengisi data awal jika tabel masih kosong sehingga TIDAK PERNAH
 * menimpa atau menghapus data sekolah yang sudah ada.
 *
 * Jalankan setelah impor database/install/schema_sekolah_kosong.sql:
 *   php artisan db:seed --class=SchoolInstallSeeder
 */
class SchoolInstallSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Identitas Sekolah Default
        if (Schema::hasTable('school_identity') && DB::table('school_identity')->count() === 0) {
            $payload = [
                'nama_sekolah' => 'SMA Negeri Contoh',
                'npsn' => '00000000',
                'alamat' => 'Jl. Pendidikan No. 1',
                'kecamatan' => 'Kecamatan Contoh',
                'kabupaten_kota' => 'Kabupaten Contoh',
                'provinsi' => 'Provinsi Contoh',
                'kode_pos' => '00000',
                'email' => 'info@domain-sekolah.sch.id',
                'telepon' => '(000) 000000',
                'website' => config('app.url', 'https://domain-sekolah.sch.id'),
                'visi' => 'Terwujudnya peserta didik yang beriman, berkarakter, unggul dalam prestasi, dan berwawasan global.',
                'misi' => "1. Menyelenggarakan pembelajaran aktif, kreatif, dan berpusat pada peserta didik.\n2. Mengembangkan karakter profil pelajar Pancasila.\n3. Mengoptimalkan pemanfaatan teknologi informasi dalam layanan pendidikan.",
                'nama_kepsek' => 'Nama Kepala Sekolah, S.Pd., M.Pd.',
                'nip_kepsek' => '-',
                'updated_at' => now(),
            ];
            $cols = Schema::getColumnListing('school_identity');
            DB::table('school_identity')->insert(array_intersect_key($payload, array_flip($cols)));
            $this->command?->info('✔ Identitas sekolah awal berhasil dibuat.');
        }

        // 2. Tahun Ajaran Aktif Default
        if (Schema::hasTable('school_years') && DB::table('school_years')->count() === 0) {
            DB::table('school_years')->insert([
                'year' => date('Y') . '/' . (date('Y') + 1),
                'semester' => 'Ganjil',
                'status' => 'Active',
            ]);
            $this->command?->info('✔ Tahun Ajaran aktif awal berhasil dibuat.');
        }

        // 3. Pengaturan Website Default
        if (Schema::hasTable('settings') && DB::table('settings')->count() === 0) {
            $defaults = [
                ['setting_key' => 'site_title', 'value' => 'SMA Negeri Contoh'],
                ['setting_key' => 'site_tagline', 'value' => 'Cerdas, Berkarakter, dan Berprestasi'],
                ['setting_key' => 'site_description', 'value' => 'Portal Resmi dan Sistem Informasi Manajemen Sekolah Terpadu'],
                ['setting_key' => 'maintenance_mode', 'value' => '0'],
                ['setting_key' => 'mobile_app_version_code', 'value' => '1'],
                ['setting_key' => 'mobile_app_version_name', 'value' => '1.0.0'],
                ['setting_key' => 'mobile_app_changelog', 'value' => 'Rilis perdana aplikasi mobile portal sekolah.'],
            ];
            DB::table('settings')->insert($defaults);
            $this->command?->info('✔ Pengaturan website default berhasil dibuat.');
        }

        // 4. Menu Navigasi Publik Default
        if (Schema::hasTable('menus') && DB::table('menus')->count() === 0) {
            $berandaId = DB::table('menus')->insertGetId([
                'parent_id' => 0, 'name' => 'Beranda', 'url' => '/', 'order_index' => 1, 'target' => '_self', 'status' => 'Active',
            ]);
            $blogId = DB::table('menus')->insertGetId([
                'parent_id' => 0, 'name' => 'Blog', 'url' => '#', 'order_index' => 2, 'target' => '_self', 'status' => 'Active',
            ]);
            $direktoriId = DB::table('menus')->insertGetId([
                'parent_id' => 0, 'name' => 'Direktori', 'url' => '#', 'order_index' => 3, 'target' => '_self', 'status' => 'Active',
            ]);
            $galleryId = DB::table('menus')->insertGetId([
                'parent_id' => 0, 'name' => 'Gallery', 'url' => '#', 'order_index' => 4, 'target' => '_self', 'status' => 'Active',
            ]);
            DB::table('menus')->insert([
                ['parent_id' => $blogId, 'name' => 'Berita', 'url' => 'berita', 'order_index' => 1, 'target' => '_self', 'status' => 'Active'],
                ['parent_id' => $blogId, 'name' => 'Pengumuman', 'url' => 'pengumuman', 'order_index' => 2, 'target' => '_self', 'status' => 'Active'],
                ['parent_id' => $blogId, 'name' => 'Artikel', 'url' => 'artikel', 'order_index' => 3, 'target' => '_self', 'status' => 'Active'],
                ['parent_id' => $direktoriId, 'name' => 'Guru & Tendik (GTK)', 'url' => 'gtk', 'order_index' => 1, 'target' => '_self', 'status' => 'Active'],
                ['parent_id' => $direktoriId, 'name' => 'Peserta Didik', 'url' => 'siswa', 'order_index' => 2, 'target' => '_self', 'status' => 'Active'],
                ['parent_id' => $direktoriId, 'name' => 'Alumni', 'url' => 'alumni', 'order_index' => 3, 'target' => '_self', 'status' => 'Active'],
                ['parent_id' => $galleryId, 'name' => 'Galeri Foto', 'url' => 'galeri/foto', 'order_index' => 1, 'target' => '_self', 'status' => 'Active'],
                ['parent_id' => $galleryId, 'name' => 'Galeri Video', 'url' => 'galeri/video', 'order_index' => 2, 'target' => '_self', 'status' => 'Active'],
                ['parent_id' => 0, 'name' => 'Unduhan', 'url' => 'unduhan', 'order_index' => 5, 'target' => '_self', 'status' => 'Active'],
                ['parent_id' => 0, 'name' => 'Agenda', 'url' => 'agenda', 'order_index' => 6, 'target' => '_self', 'status' => 'Active'],
                ['parent_id' => 0, 'name' => 'Hubungi Kami', 'url' => 'hubungi-kami', 'order_index' => 7, 'target' => '_self', 'status' => 'Active'],
            ]);
            unset($berandaId);
            $this->command?->info('✔ Menu publik default berhasil dibuat.');
        }

        // 5. Pengaturan Absensi GPS & Wajah Default
        if (Schema::hasTable('absensi_settings') && DB::table('absensi_settings')->count() === 0) {
            $payload = [
                'latitude' => '-6.200000',
                'longitude' => '106.816666',
                'radius' => 100,
                'allow_outside_siswa' => 0,
                'jam_masuk_mulai' => '06:30:00',
                'jam_masuk_selesai' => '08:00:00',
                'jam_pulang_mulai' => '13:00:00',
                'jam_pulang_selesai' => '16:30:00',
                'jam_pulang_jumat_mulai' => '11:00:00',
                'jam_pulang_jumat_selesai' => '14:00:00',
                'face_recognition_enabled' => 1,
                'face_liveness_enabled' => 1,
                'face_threshold' => 0.55,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $cols = Schema::getColumnListing('absensi_settings');
            DB::table('absensi_settings')->insert(array_intersect_key($payload, array_flip($cols)));
            $this->command?->info('✔ Pengaturan absensi GPS & wajah default berhasil dibuat.');
        }

        // 6. Pengaturan PPDB Default
        if (Schema::hasTable('ppdb_settings') && DB::table('ppdb_settings')->count() === 0) {
            $payload = [
                'is_active' => 0,
                'show_announcement' => 0,
                'year' => date('Y') . '/' . (date('Y') + 1),
                'info_text' => 'Informasi pendaftaran peserta didik baru akan diumumkan melalui portal resmi sekolah.',
                'updated_at' => now(),
            ];
            $cols = Schema::getColumnListing('ppdb_settings');
            DB::table('ppdb_settings')->insert(array_intersect_key($payload, array_flip($cols)));
            $this->command?->info('✔ Pengaturan PPDB default berhasil dibuat.');
        }

        // 7. Akun Administrator Awal (HANYA jika tabel users masih kosong!)
        if (Schema::hasTable('users') && DB::table('users')->count() === 0) {
            $payload = [
                'name' => 'Administrator Sekolah',
                'email' => 'admin@sekolah.sch.id',
                'password' => Hash::make('AdminSekolah#2026'),
                'role' => 'admin',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $cols = Schema::getColumnListing('users');
            DB::table('users')->insert(array_intersect_key($payload, array_flip($cols)));
            $this->command?->warn('✔ Akun Admin awal dibuat -> Email: admin@sekolah.sch.id | Password: AdminSekolah#2026 (WAJIB SEGERA DIGANTI setelah login!)');
        }

        // 8. Halaman Statis Awal (Visi & Misi Sekolah + Tentang Kami) agar langsung bisa dikelola di /admin/halaman
        if (Schema::hasTable('posts')) {
            $adminId = Schema::hasTable('users') ? DB::table('users')->orderBy('id')->value('id') : null;
            $postCols = Schema::getColumnListing('posts');
            $starterPages = [
                [
                    'title' => 'Visi dan Misi Sekolah',
                    'slug' => 'visi-dan-misi-sekolah',
                    'excerpt' => 'Visi dan Misi resmi sekolah.',
                    'content' => '<h2>Visi</h2><p>Terwujudnya peserta didik yang beriman, berkarakter, unggul dalam prestasi, dan berwawasan global.</p><h2>Misi</h2><ol><li>Menyelenggarakan pembelajaran aktif, kreatif, dan berpusat pada peserta didik.</li><li>Mengembangkan karakter profil pelajar Pancasila.</li></ol>',
                ],
                [
                    'title' => 'Tentang Kami',
                    'slug' => 'tentang-kami',
                    'excerpt' => 'Profil singkat dan sejarah sekolah.',
                    'content' => '<h2>Tentang Sekolah Kami</h2><p>Silakan edit profil dan sejarah lengkap sekolah Anda melalui menu Admin &rarr; Publikasi &rarr; Halaman Statis.</p>',
                ],
            ];
            foreach ($starterPages as $sp) {
                if (!DB::table('posts')->where('slug', $sp['slug'])->exists()) {
                    $row = [
                        'title' => $sp['title'],
                        'slug' => $sp['slug'],
                        'type' => 'halaman',
                        'excerpt' => $sp['excerpt'],
                        'content' => $sp['content'],
                        'status' => 'Publish',
                        'is_featured' => 0,
                        'views' => 0,
                        'author_id' => $adminId,
                        'author_name' => 'Administrator',
                        'published_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                    DB::table('posts')->insert(array_intersect_key($row, array_flip($postCols)));
                }
            }
            $this->command?->info('✔ Halaman statis awal (Visi & Misi + Tentang Kami) tersedia di /admin/halaman.');
        }
    }
}
