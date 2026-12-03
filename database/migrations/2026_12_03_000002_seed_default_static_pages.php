<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('posts')) {
            return;
        }

        $school = Schema::hasTable('school_identity') ? DB::table('school_identity')->first() : null;
        $schoolName = trim((string) ($school->nama_sekolah ?? 'SMA Negeri Benlutu'));
        $npsn = trim((string) ($school->npsn ?? '-'));
        $alamat = trim((string) ($school->alamat ?? '-'));
        $kec = trim((string) ($school->kecamatan ?? '-'));
        $kab = trim((string) ($school->kabupaten_kota ?? '-'));
        $prov = trim((string) ($school->provinsi ?? '-'));
        $email = trim((string) ($school->email ?? '-'));
        $visi = trim((string) ($school->visi ?? 'Terwujudnya peserta didik yang beriman, berkarakter, unggul dalam prestasi, dan berwawasan global.'));
        $misiRaw = trim((string) ($school->misi ?? "Menyelenggarakan pembelajaran aktif dan bermutu.\nMembentuk karakter disiplin, religius, dan berbudaya."));

        $misiItems = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $misiRaw))));
        $misiHtml = '<ol>' . implode('', array_map(fn ($line) => '<li>' . e(preg_replace('/^\d+[\.\)]\s*/', '', $line)) . '</li>', $misiItems)) . '</ol>';

        $visiMisiContent = "<h2>Visi {$schoolName}</h2>"
            . "<blockquote><p>{$visi}</p></blockquote>"
            . "<h2>Misi {$schoolName}</h2>"
            . $misiHtml;

        $tentangKamiContent = "<h2>Profil Singkat {$schoolName}</h2>"
            . "<p><strong>{$schoolName}</strong> (NPSN: {$npsn}) merupakan satuan pendidikan menengah atas yang berkomitmen menyelenggarakan pendidikan berkualitas, berkarakter, dan adaptif terhadap perkembangan teknologi digital.</p>"
            . "<h3>Identitas &amp; Lokasi</h3>"
            . "<ul>"
            . "<li><strong>Nama Sekolah:</strong> {$schoolName}</li>"
            . "<li><strong>NPSN:</strong> {$npsn}</li>"
            . "<li><strong>Alamat:</strong> {$alamat}, Kecamatan {$kec}, Kabupaten/Kota {$kab}, Provinsi {$prov}</li>"
            . "<li><strong>Email Resmi:</strong> {$email}</li>"
            . "</ul>"
            . "<p>Halaman ini dapat Anda sunting kapan saja melalui menu <strong>Admin &rarr; Publikasi &rarr; Halaman Statis</strong>.</p>";

        $adminId = Schema::hasTable('users')
            ? DB::table('users')->whereRaw("LOWER(role) IN ('admin','superadmin','operator')")->orderBy('id')->value('id')
            : null;

        $pages = [
            [
                'title' => 'Visi dan Misi Sekolah',
                'slug' => 'visi-dan-misi-sekolah',
                'excerpt' => "Visi dan Misi resmi {$schoolName}.",
                'content' => $visiMisiContent,
            ],
            [
                'title' => 'Tentang Kami',
                'slug' => 'tentang-kami',
                'excerpt' => "Profil dan informasi umum mengenai {$schoolName}.",
                'content' => $tentangKamiContent,
            ],
        ];

        $cols = Schema::getColumnListing('posts');
        $now = now();

        foreach ($pages as $p) {
            if (DB::table('posts')->where('slug', $p['slug'])->exists()) {
                continue;
            }
            $row = [
                'title' => $p['title'],
                'slug' => $p['slug'],
                'type' => 'halaman',
                'excerpt' => $p['excerpt'],
                'content' => $p['content'],
                'status' => 'Publish',
                'is_featured' => 0,
                'views' => 0,
                'author_id' => $adminId,
                'author_name' => 'Administrator',
                'published_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            DB::table('posts')->insert(array_intersect_key($row, array_flip($cols)));
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive so edited school pages are never lost on rollback
    }
};
