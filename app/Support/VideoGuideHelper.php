<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class VideoGuideHelper
{
    private const SETTING_KEYS = [
        'guide_videos_enabled',
        'guide_video_pimpinan_url',
        'guide_video_gtk_url',
        'guide_video_tugas_tambahan_url',
        'guide_video_siswa_url',
        'guide_video_apk_url',
    ];

    public static function extractYoutubeId(?string $rawUrl): ?string
    {
        $url = trim((string) $rawUrl);
        if ($url === '') {
            return null;
        }
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $url)) {
            return $url;
        }
        if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:watch\?v=|embed\/|shorts\/|live\/))([A-Za-z0-9_-]{11})/i', $url, $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * @return array{enabled: bool, videos: array<int, array<string, string>>}
     */
    public static function resolveForAudience(string $audience = 'gtk'): array
    {
        $stored = Schema::hasTable('settings')
            ? DB::table('settings')
                ->whereIn('setting_key', self::SETTING_KEYS)
                ->pluck('value', 'setting_key')
                ->toArray()
            : [];

        $enabled = ($stored['guide_videos_enabled'] ?? '1') !== '0';
        if (!$enabled) {
            return ['enabled' => false, 'videos' => []];
        }

        $catalog = [
            'pimpinan' => [
                'key' => 'pimpinan',
                'badge' => 'Seri 1 • Pimpinan',
                'title' => 'Panduan Kepala Sekolah, Kurikulum & Admin',
                'desc' => 'Supervisi akademik, monitoring kehadiran & jurnal, 8 standar, serta pengawasan nilai e-Rapor.',
                'url' => trim((string) ($stored['guide_video_pimpinan_url'] ?? '')) ?: 'https://youtu.be/RbMs1fm_xgo',
            ],
            'gtk' => [
                'key' => 'gtk',
                'badge' => 'Seri 2 • Guru / GTK',
                'title' => 'Panduan Lengkap Guru & Pengolahan Nilai e-Rapor',
                'desc' => 'Absensi GPS/Wajah, Jurnal KBM + TP, Nilai Harian, Susulan, Import Excel, Remedial & Ekspor e-Rapor.',
                'url' => trim((string) ($stored['guide_video_gtk_url'] ?? '')) ?: 'https://youtu.be/shB2zfR2gsw',
            ],
            'tugas' => [
                'key' => 'tugas',
                'badge' => 'Seri 3 • Tugas Tambahan',
                'title' => 'Panduan Wali Kelas & 8 Tugas Tambahan',
                'desc' => 'Ganti peran 1 klik: Wali Kelas (Leger Sm 1–6), TU, Perpustakaan Barcode, BK, Sarpras & BOS.',
                'url' => trim((string) ($stored['guide_video_tugas_tambahan_url'] ?? '')) ?: 'https://youtu.be/WC46H6PavAM',
            ],
            'siswa' => [
                'key' => 'siswa',
                'badge' => 'Seri 4 • Siswa',
                'title' => 'Panduan Lengkap Siswa (Web & APK Android)',
                'desc' => 'Absensi Mandiri GPS/Wajah, Materi LMS, Jadwal, Blog Siswa, Hak Susulan/Remedial & Kelulusan.',
                'url' => trim((string) ($stored['guide_video_siswa_url'] ?? '')) ?: 'https://youtu.be/eDLdLbWlUhY',
            ],
            'apk' => [
                'key' => 'apk',
                'badge' => 'Seri 5 • APK Android',
                'title' => 'Panduan Khusus Aplikasi Android (APK) GTK & Siswa',
                'desc' => 'Cara pasang APK, izin GPS/Kamera, cek versi & update otomatis, serta navigasi langsung dari HP.',
                'url' => trim((string) ($stored['guide_video_apk_url'] ?? '')) ?: 'https://youtu.be/265Wy3KhXGI',
            ],
        ];

        $orderMap = match ($audience) {
            'siswa' => ['apk', 'siswa'],
            'pimpinan' => ['pimpinan', 'gtk', 'tugas', 'siswa', 'apk'],
            'tugas-tambahan' => ['tugas', 'apk', 'gtk', 'pimpinan'],
            default => ['gtk', 'apk', 'tugas', 'pimpinan'],
        };

        $videos = [];
        foreach ($orderMap as $k) {
            if (!isset($catalog[$k])) {
                continue;
            }
            $item = $catalog[$k];
            $ytId = self::extractYoutubeId($item['url']);
            if (!$ytId) {
                continue;
            }
            $videos[] = [
                'key' => $item['key'],
                'badge' => $item['badge'],
                'title' => $item['title'],
                'desc' => $item['desc'],
                'ytId' => $ytId,
                'watchUrl' => 'https://youtu.be/' . $ytId,
                'thumbUrl' => 'https://i.ytimg.com/vi/' . $ytId . '/hqdefault.jpg',
                'embedUrl' => 'https://www.youtube-nocookie.com/embed/' . $ytId . '?autoplay=1&rel=0&modestbranding=1',
            ];
        }

        return ['enabled' => true, 'videos' => $videos];
    }
}
