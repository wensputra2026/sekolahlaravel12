<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('links')) {
            return;
        }

        $cols = Schema::getColumnListing('links');
        $normalizeUrl = static function (?string $url): string {
            $clean = trim((string) $url);
            $clean = preg_replace('#^https?://#i', '', $clean) ?? $clean;
            return rtrim(strtolower($clean), '/');
        };
        $normalizeTitle = static fn (?string $title): string => preg_replace('/\s+/', ' ', strtolower(trim((string) $title))) ?? '';

        // Load ALL existing rows (including soft-deleted) so unique (link_url, link_type) is never violated
        $existingRows = DB::table('links')->get(['link_title', 'link_url', 'link_type']);
        $seenUrls = [];
        $seenTitles = [];

        foreach ($existingRows as $row) {
            $normU = $normalizeUrl($row->link_url ?? '');
            $type = strtolower(trim((string) ($row->link_type ?? 'link')));
            if ($normU !== '') {
                $seenUrls["{$type}|{$normU}"] = true;
            }
            $normT = $normalizeTitle($row->link_title ?? '');
            if ($normT !== '') {
                $seenTitles[$normT] = true;
            }
        }

        // Detect proper value for `is_deleted` (MySQL enum('true','false') vs SQLite/tinyint)
        $isDeletedValue = 'false';
        try {
            if (DB::getDriverName() === 'mysql') {
                $colInfo = DB::select("SHOW COLUMNS FROM `links` LIKE 'is_deleted'");
                $colType = strtolower((string) ($colInfo[0]->Type ?? ''));
                if (!str_contains($colType, "'false'")) {
                    $isDeletedValue = 0;
                }
            }
        } catch (\Throwable) {
        }

        $entries = [
            // PORTAL UTAMA SSO DATA KEMENDIKDASMEN
            ['title' => 'Portal SSO Kemendikdasmen', 'url' => 'https://sso.data.kemendikdasmen.go.id/', 'aliases' => ['portal sso']],
            ['title' => 'Portal Layanan SSO', 'url' => 'https://sso.data.kemendikdasmen.go.id/sys/portal', 'aliases' => ['portal layanan']],
            ['title' => 'Riwayat SSO Kemendikdasmen', 'url' => 'https://sso.data.kemendikdasmen.go.id/sys/riwayat', 'aliases' => ['riwayat']],
            ['title' => 'ULT Kemendikdasmen', 'url' => 'https://ult.kemendikdasmen.go.id/', 'aliases' => []],

            // DAFTAR LAYANAN (URL identik digabungkan agar lolos UNIQUE KEY (link_url, link_type) & tetap mudah dicari; localhost:1235 tidak dimasukkan karena lokal-only)
            ['title' => 'ATS (Production) / Verifikasi Validasi ATS', 'url' => 'https://ats.data.kemendikdasmen.go.id/', 'aliases' => ['ats (production)', 'verifikasi validasi ats']],
            ['title' => 'Bansos Dikmen', 'url' => 'https://bansos.dikdasmen.kemendikdasmen.go.id/', 'aliases' => []],
            ['title' => 'BPTI – Puspresnas', 'url' => 'https://daftar-bpti.kemendikdasmen.go.id/', 'aliases' => ['bpti - puspresnas', 'bpti puspresnas']],
            ['title' => 'Dashboard SLB', 'url' => 'https://dashboardslb.kemendikdasmen.go.id/', 'aliases' => []],
            ['title' => 'E-Ijazah / Verval Ijazah', 'url' => 'https://ijazah.data.kemendikdasmen.go.id/', 'aliases' => ['e-ijazah', 'verval ijazah']],
            ['title' => 'Evaluasi Akhir Tahun / MPLS Puspeka', 'url' => 'https://karakter.data.kemendikdasmen.go.id/', 'aliases' => ['evaluasi akhir tahun', 'mpls puspeka']],
            ['title' => 'KPK Jardik', 'url' => 'https://aclc.kpk.go.id/', 'aliases' => []],
            ['title' => 'Layanan SPK – Yayasan', 'url' => 'https://layananspk.pauddikdasmen.kemendikdasmen.go.id/', 'aliases' => ['layanan spk - yayasan']],
            ['title' => 'Manajemen PAUD-Dikmas', 'url' => 'https://manajemen.paud-dikmas.kemendikdasmen.go.id/', 'aliases' => []],
            ['title' => 'Merdeka Belajar Kampus Merdeka', 'url' => 'https://kampusmerdeka.kemendikdasmen.go.id/', 'aliases' => ['mbkm']],
            ['title' => 'Puspresnas – Bina Talenta', 'url' => 'https://app-binatalenta.kemendikdasmen.go.id/', 'aliases' => ['puspresnas - bina talenta', 'bina talenta']],
            ['title' => 'Puspresnas – Kurasi', 'url' => 'https://kurasi-prestasi.kemendikdasmen.go.id/', 'aliases' => ['puspresnas - kurasi']],
            ['title' => 'Referensi / TPPK Ref', 'url' => 'https://referensi.data.kemendikdasmen.go.id/', 'aliases' => ['referensi', 'tppk ref']],
            ['title' => 'SDM Kemendikdasmen', 'url' => 'https://sdm.data.kemendikdasmen.go.id/', 'aliases' => ['sdm']],
            ['title' => 'Verval PTK v2', 'url' => 'https://vervalptk.data.kemendikdasmen.go.id/', 'aliases' => ['verval ptk', 'vervalptk']],
            ['title' => 'Verval Satuan Pendidikan', 'url' => 'https://vervalsp.data.kemendikdasmen.go.id/', 'aliases' => ['vervalsp']],
            ['title' => 'VervalPD', 'url' => 'https://vervalpd.data.kemendikdasmen.go.id/', 'aliases' => ['verval pd']],
        ];

        $order = (int) (DB::table('links')->max('order_index') ?? 0);
        $now = now();

        foreach ($entries as $item) {
            $normU = $normalizeUrl($item['url']);
            $urlKey = "link|{$normU}";
            if (isset($seenUrls[$urlKey])) {
                continue;
            }

            $titleMatched = isset($seenTitles[$normalizeTitle($item['title'])]);
            if (!$titleMatched) {
                foreach ($item['aliases'] as $alias) {
                    if (isset($seenTitles[$normalizeTitle($alias)])) {
                        $titleMatched = true;
                        break;
                    }
                }
            }
            if ($titleMatched) {
                continue;
            }

            $order++;
            $payload = [
                'link_title' => $item['title'],
                'link_url' => $item['url'],
                'link_target' => '_blank',
                'link_type' => 'link',
                'link_image' => null,
                'order_index' => $order,
                'status' => 'Active',
                'is_deleted' => $isDeletedValue,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            DB::table('links')->insert(array_intersect_key($payload, array_flip($cols)));
            $seenUrls[$urlKey] = true;
            $seenTitles[$normalizeTitle($item['title'])] = true;
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive so existing and manually curated links remain intact
    }
};
