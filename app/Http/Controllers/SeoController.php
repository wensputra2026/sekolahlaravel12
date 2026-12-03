<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeoController extends Controller
{
    /**
     * Dynamic XML Sitemap strictly for Public / Frontend pages (never includes backend routes).
     */
    public function sitemap(): Response
    {
        $xml = Cache::remember('public_sitemap_xml_v1', 900, function () {
            $urls = [];
            $today = now()->toAtomString();

            $add = function (string $loc, ?string $lastmod = null, string $changefreq = 'weekly', string $priority = '0.7') use (&$urls) {
                $cleanLoc = rtrim($loc, '/');
                if ($cleanLoc === rtrim(url('/'), '/')) {
                    $cleanLoc = url('/');
                }
                if (isset($urls[$cleanLoc])) {
                    return;
                }
                $iso = null;
                if (!empty($lastmod)) {
                    try {
                        $iso = Carbon::parse($lastmod)->toAtomString();
                    } catch (\Throwable) {
                        $iso = null;
                    }
                }
                $urls[$cleanLoc] = [
                    'loc' => $cleanLoc,
                    'lastmod' => $iso,
                    'changefreq' => $changefreq,
                    'priority' => $priority,
                ];
            };

            // 1. Core Public Frontend Pages
            $add(url('/'), $today, 'daily', '1.0');
            $corePages = [
                ['/profil', 'monthly', '0.9'],
                ['/profil/visi-misi', 'monthly', '0.9'],
                ['/struktur-organisasi', 'monthly', '0.9'],
                ['/profil/guru', 'monthly', '0.8'],
                ['/sambutan', 'monthly', '0.8'],
                ['/berita', 'daily', '0.9'],
                ['/artikel', 'daily', '0.8'],
                ['/pengumuman', 'daily', '0.9'],
                ['/agenda', 'weekly', '0.8'],
                ['/galeri', 'weekly', '0.7'],
                ['/foto', 'weekly', '0.7'],
                ['/video', 'weekly', '0.7'],
                ['/prestasi', 'monthly', '0.8'],
                ['/fasilitas', 'monthly', '0.7'],
                ['/ekstrakurikuler', 'monthly', '0.7'],
                ['/statistik', 'monthly', '0.6'],
                ['/alumni', 'monthly', '0.6'],
                ['/unduhan', 'weekly', '0.7'],
                ['/ppdb', 'weekly', '0.9'],
                ['/hubungi-kami', 'monthly', '0.7'],
            ];
            foreach ($corePages as [$path, $freq, $prio]) {
                $add(url($path), null, $freq, $prio);
            }

            // 2. Published Posts (Berita, Artikel, Pengumuman, Halaman Statis)
            if (Schema::hasTable('posts')) {
                $posts = DB::table('posts')
                    ->where('status', 'Publish')
                    ->whereIn('type', ['berita', 'artikel', 'pengumuman', 'halaman', 'page'])
                    ->whereNotNull('slug')
                    ->where('slug', '!=', '')
                    ->orderByDesc('published_at')
                    ->limit(500)
                    ->get(['slug', 'type', 'published_at', 'updated_at', 'created_at']);

                foreach ($posts as $p) {
                    $prefix = match (strtolower((string) $p->type)) {
                        'berita' => '/berita/',
                        'artikel' => '/artikel/',
                        'pengumuman' => '/pengumuman/',
                        default => '/halaman/',
                    };
                    $lastmod = $p->updated_at ?? $p->published_at ?? $p->created_at;
                    $prio = in_array(strtolower((string) $p->type), ['halaman', 'page'], true) ? '0.85' : '0.8';
                    $add(url($prefix . $p->slug), $lastmod, 'weekly', $prio);
                }
            }

            // 3. Public Albums
            if (Schema::hasTable('albums')) {
                $albums = DB::table('albums')
                    ->where('status', 'Active')
                    ->whereNotNull('slug')
                    ->where('slug', '!=', '')
                    ->orderByDesc('created_at')
                    ->limit(150)
                    ->get(['slug', 'updated_at', 'created_at']);

                foreach ($albums as $a) {
                    $add(url('/galeri/detail/' . $a->slug), $a->updated_at ?? $a->created_at, 'monthly', '0.6');
                }
            }

            // 4. Facilities, Extracurriculars, Achievements
            $collections = [
                ['facilities', '/fasilitas/'],
                ['extracurriculars', '/ekstrakurikuler/'],
                ['achievements', '/prestasi/'],
            ];
            foreach ($collections as [$table, $prefix]) {
                if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'slug')) {
                    continue;
                }
                $rows = DB::table($table)
                    ->whereNotNull('slug')
                    ->where('slug', '!=', '')
                    ->limit(150)
                    ->get(['slug', 'created_at']);
                foreach ($rows as $row) {
                    $add(url($prefix . $row->slug), $row->created_at ?? null, 'monthly', '0.65');
                }
            }

            $lines = [
                '<?xml version="1.0" encoding="UTF-8"?>',
                '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
            ];

            foreach ($urls as $u) {
                $lines[] = '  <url>';
                $lines[] = '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
                if (!empty($u['lastmod'])) {
                    $lines[] = '    <lastmod>' . htmlspecialchars($u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</lastmod>';
                }
                $lines[] = '    <changefreq>' . $u['changefreq'] . '</changefreq>';
                $lines[] = '    <priority>' . $u['priority'] . '</priority>';
                $lines[] = '  </url>';
            }

            $lines[] = '</urlset>';

            return implode("\n", $lines);
        });

        return response($xml, 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=900');
    }
}
