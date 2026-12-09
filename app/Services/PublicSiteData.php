<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PublicSiteData
{
    public function globalData(): array
    {
        $settings = [];
        if (Schema::hasTable('settings')) {
            $settings = DB::table('settings')->pluck('value', 'setting_key')->all();
        }

        $school = Schema::hasTable('school_identity') ? DB::table('school_identity')->first() : null;
        if ($school && trim((string) ($school->nama_kepsek ?? '')) === '') {
            try {
                $kepsek = null;
                if (Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan') && Schema::hasTable('gtk')) {
                    $kepsek = DB::table('gtk_tugas as gt')
                        ->join('tugas_tambahan as tt', 'tt.id', '=', 'gt.tugas_tambahan_id')
                        ->join('gtk', 'gtk.id', '=', 'gt.gtk_id')
                        ->whereRaw("LOWER(tt.nama_tugas) LIKE '%kepala sekolah%' AND LOWER(tt.nama_tugas) NOT LIKE '%wakil%'")
                        ->first(['gtk.nama', 'gtk.nip']);
                }
                if (!$kepsek && Schema::hasTable('gtk')) {
                    $gtkCols = Schema::getColumnListing('gtk');
                    $kepsek = DB::table('gtk')
                        ->where(function ($q) use ($gtkCols) {
                            if (in_array('jenis_ptk', $gtkCols, true)) {
                                $q->orWhereRaw("LOWER(COALESCE(jenis_ptk,'')) LIKE '%kepala sekolah%' AND LOWER(COALESCE(jenis_ptk,'')) NOT LIKE '%wakil%'");
                            }
                            if (in_array('tugas_tambahan', $gtkCols, true)) {
                                $q->orWhereRaw("LOWER(COALESCE(tugas_tambahan,'')) LIKE '%kepala sekolah%' AND LOWER(COALESCE(tugas_tambahan,'')) NOT LIKE '%wakil%'");
                            }
                        })
                        ->first(['nama', 'nip']);
                }
                if ($kepsek && !empty($kepsek->nama)) {
                    $school->nama_kepsek = $kepsek->nama;
                    if (empty($school->nip_kepsek) && !empty($kepsek->nip)) {
                        $school->nip_kepsek = $kepsek->nip;
                    }
                } elseif (Schema::hasTable('welcome_speech')) {
                    $wsName = DB::table('welcome_speech')
                        ->whereIn('status', ['Aktif', 'Active'])
                        ->value('name') ?: DB::table('welcome_speech')->value('name');
                    if (!empty($wsName)) {
                        $school->nama_kepsek = $wsName;
                    }
                }
            } catch (\Throwable) {
            }
        }
        $menus = [];
        if (Schema::hasTable('menus')) {
            $rows = DB::table('menus')->where('status', 'Active')->orderBy('order_index')->get();
            foreach ($rows->where('parent_id', 0) as $menu) {
                $menu->submenus = $rows->where('parent_id', $menu->id)->values();
                $menus[] = $menu;
            }
        }

        $ppdb = Schema::hasTable('ppdb_settings') ? DB::table('ppdb_settings')->first() : null;
        if ($ppdb && (string) $ppdb->is_active !== '1') {
            $menus = array_values(array_filter($menus, function ($menu) {
                return !collect($menu->submenus)->contains(fn ($submenu) => str_contains((string) $submenu->url, 'ppdb'));
            }));
        } elseif ($ppdb) {
            foreach ($menus as $menu) {
                if (collect($menu->submenus)->contains(fn ($submenu) => str_contains((string) $submenu->url, 'ppdb'))) {
                    $menu->name = 'PPDB ' . (explode('/', (string) ($ppdb->year ?: date('Y')))[0]);
                    if ((string) ($ppdb->show_announcement ?? '0') !== '1') {
                        $menu->submenus = collect($menu->submenus)->reject(fn ($submenu) => str_contains((string) $submenu->url, 'hasil-seleksi'))->values();
                    }
                }
            }
        }

        $pages = $this->publishedPosts('halaman')->sortBy('title')->values();
        foreach ($menus as $menu) {
            if (strcasecmp((string) $menu->name, 'Halaman') === 0 || (string) $menu->url === 'halaman') {
                $existing = collect($menu->submenus)->map(fn ($item) => preg_replace('~^halaman/~', '', (string) $item->url))->all();
                foreach ($pages as $page) {
                    if (!in_array($page->slug, $existing, true)) {
                        $menu->submenus->push((object) ['name' => $page->title, 'url' => 'halaman/' . $page->slug, 'target' => '_self']);
                    }
                }
                $menu->submenus = $menu->submenus->sortBy('name')->values();
            }
        }

        $visitor_stats = ['total' => 0, 'today' => 0, 'week' => 0, 'month' => 0];
        if (Schema::hasTable('visitors')) {
            try {
                $todayDate = date('Y-m-d');
                $ip = request()->ip();

                if ($ip && !request()->ajax()) {
                    $exists = DB::table('visitors')
                        ->where('ip_address', $ip)
                        ->where('created_at', '>=', $todayDate . ' 00:00:00')
                        ->exists();

                    if (!$exists) {
                        DB::table('visitors')->insert([
                            'ip_address' => $ip,
                            'user_agent' => substr((string) request()->userAgent(), 0, 255),
                            'url' => substr((string) request()->fullUrl(), 0, 255),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                $today = $todayDate . ' 00:00:00';
                $week = date('Y-m-d 00:00:00', strtotime('-7 days'));
                $month = date('Y-m-01 00:00:00');

                $visitor_stats = [
                    'total' => DB::table('visitors')->count(),
                    'today' => DB::table('visitors')->where('created_at', '>=', $today)->count(),
                    'week' => DB::table('visitors')->where('created_at', '>=', $week)->count(),
                    'month' => DB::table('visitors')->where('created_at', '>=', $month)->count(),
                ];
            } catch (\Throwable $e) {
                // Silently fallback to zeros if database is unreachable or table error
            }
        }

        return compact('settings', 'school', 'menus', 'ppdb', 'visitor_stats');
    }

    public function homeData(): array
    {
        $site = $this->globalData();
        $sliders = $this->rows('sliders', fn ($q) => $q->where('status', 'Active')->orderBy('order_index')->limit(6));
        $posts = $this->publishedPosts(['berita', 'artikel', 'pengumuman'])->filter(fn ($post) => !empty($post->published_at))->sortByDesc('published_at')->take(6)->values();
        $albums = $this->rows('albums', fn ($q) => $q->where('status', 'Active')->whereRaw("LOWER(COALESCE(type, 'foto')) = 'foto'")->orderByDesc('created_at')->limit(4));
        $this->hydrateAlbumCovers($albums);
        $photos = $this->galleryItems('Foto', 4);
        $videos = $this->galleryItems('Video', 4);
        $facilities = $this->rows('facilities', fn ($q) => $q->where('status', 'Active')->orderBy('name')->limit(4));
        $extracurriculars = $this->rows('extracurriculars', fn ($q) => $q->orderBy('name')->limit(4));
        $achievements = $this->rows('achievements', fn ($q) => $q->orderByDesc('year')->limit(4));
        $welcome = $this->firstWhere('welcome_speech', 'status', 'Aktif');
        $quotes = $this->rows('quotes', fn ($q) => $q->where('status', 'Active')->orderByDesc('created_at'));
        $agendas = $this->rows('events', fn ($q) => $q->whereIn('status', ['Aktif', 'Active'])->orderByDesc('start_date')->limit(4));
        $guestbook = $this->rows('guestbooks', fn ($q) => $q->where('status', 'Show')->orderByDesc('created_at')->limit(5));
        $relatedLinks = $this->rows('links', fn ($q) => $q->where('status', 'Active')->where(fn ($sub) => $sub->where('is_deleted', 'false')->orWhere('is_deleted', '0')->orWhereNull('is_deleted'))->orderBy('order_index')->orderBy('id'));
        $gtkColumns = Schema::hasTable('gtk') ? Schema::getColumnListing('gtk') : [];
        $gtkList = collect();
        if (in_array('nama', $gtkColumns, true)) {
            $select = array_values(array_intersect(['id', 'nama', 'foto', 'jk', 'jabatan', 'jenis_ptk', 'tugas_tambahan'], $gtkColumns));
            $gtkList = DB::table('gtk')
                ->when(in_array('keluar_karena', $gtkColumns, true), fn ($q) => $q->where(fn ($sub) => $sub->whereNull('keluar_karena')->orWhere('keluar_karena', '')))
                ->select($select)
                ->orderByRaw($this->gtkPriorityOrderSql($gtkColumns))
                ->orderBy('nama')
                ->limit(8)
                ->get();
            $this->normalizeGtkDisplay($gtkList);
        }
        $polling = $this->getPollingData();
        $officialYearId = official_school_year()?->id;
        $hasSiswaSy = Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'school_year_id');
        $hasKelasTa = Schema::hasTable('kelas') && Schema::hasColumn('kelas', 'tahun_ajaran_id');
        $students = $this->countWhere('siswa', fn ($q) => $q->where('status', 'Aktif')->when($officialYearId && $hasSiswaSy, fn ($sub) => $sub->where('school_year_id', $officialYearId)));
        $staffCount = $this->countTable('gtk');
        $hasKelasStatus = Schema::hasTable('kelas') && Schema::hasColumn('kelas', 'status');
        $classes = $this->countWhere('kelas', fn ($q) => $q->when($hasKelasStatus, fn ($sub) => $sub->where('status', 'aktif'))->when($officialYearId && $hasKelasTa, fn ($sub) => $sub->where('tahun_ajaran_id', $officialYearId)));
        $publishedPages = $this->publishedPosts('halaman')->count();

        return $site + compact('sliders', 'posts', 'albums', 'photos', 'videos', 'facilities', 'extracurriculars', 'achievements', 'welcome', 'quotes', 'agendas', 'guestbook', 'relatedLinks', 'gtkList', 'polling') + [
            'publicSite' => $site,
            'stats' => ['students' => $students, 'staff' => $staffCount, 'classes' => $classes, 'pages' => $publishedPages],
        ];
    }

    public function pageData(string $page, ?string $parameter = null): array
    {
        $site = $this->globalData();
        $sambutan = $this->firstWhere('welcome_speech', 'status', 'Aktif');
        $agendaList = $this->rows('events', fn ($q) => $q->where('status', 'Aktif')->orderBy('start_date')->limit(5));
        $links = $this->rows('links', fn ($q) => $q->where('status', 'Active')->where(fn ($sub) => $sub->where('is_deleted', 'false')->orWhere('is_deleted', '0')->orWhereNull('is_deleted'))->orderBy('order_index'));
        $polling = $this->getPollingData();
        $categories = Schema::hasTable('categories') ? DB::table('categories')->orderBy('name')->get() : collect();

        $data = [
            'site' => $site,
            'publicSite' => $site,
            'page' => $page,
            'items' => collect(),
            'record' => null,
            'comments' => collect(),
            'sambutan' => $sambutan,
            'welcome' => $sambutan,
            'agenda_list' => $agendaList,
            'agendaList' => $agendaList,
            'links' => $links,
            'relatedLinks' => $links,
            'polling' => $polling,
            'categories' => $categories,
            'tags' => collect(),
            'author' => null,
            'previous_post' => null,
            'next_post' => null,
            'previousPost' => null,
            'nextPost' => null,
            'recent_posts' => collect(),
            'recentPosts' => collect(),
            'relatedPosts' => collect(),
        ];

        switch ($page) {
            case 'profile':
                $data['title'] = 'Profil Sekolah';
                $data['record'] = $site['school'];
                $data['leaders'] = $this->rows('organization_structure', fn ($q) => $q->where('status', 'Active')->orderBy('order_index'));
                break;
            case 'mission':
                $data['title'] = 'Visi dan Misi';
                $data['record'] = $site['school'];
                break;
            case 'staff':
                $data['title'] = 'Guru dan Tenaga Kependidikan';
                $keyword = trim((string) request('keyword'));
                $selectedJenisPtk = trim((string) request('jenis_ptk', ''));
                $selectedStatusKepeg = trim((string) request('status_kepegawaian', ''));
                $selectedJk = strtoupper(trim((string) request('jk', '')));

                $allGtkCols = Schema::hasTable('gtk') ? Schema::getColumnListing('gtk') : [];
                $baseGtkQuery = DB::table('gtk')
                    ->where(fn ($sub) => $sub->whereNull('keluar_karena')->orWhere('keluar_karena', ''));

                // Options for filter dropdowns (from all active GTK)
                $gtkJenisList = (clone $baseGtkQuery)
                    ->whereNotNull('jenis_ptk')->where('jenis_ptk', '!=', '')
                    ->distinct()->orderBy('jenis_ptk')->pluck('jenis_ptk')->values();
                $gtkStatusList = (clone $baseGtkQuery)
                    ->whereNotNull('status_kepegawaian')->where('status_kepegawaian', '!=', '')
                    ->distinct()->orderBy('status_kepegawaian')->pluck('status_kepegawaian')->values();

                $gtkQuery = (clone $baseGtkQuery);

                if ($selectedJenisPtk !== '') {
                    $gtkQuery->where('jenis_ptk', $selectedJenisPtk);
                }
                if ($selectedStatusKepeg !== '') {
                    $gtkQuery->where('status_kepegawaian', $selectedStatusKepeg);
                }
                if (in_array($selectedJk, ['L', 'P'], true)) {
                    $gtkQuery->where('jk', $selectedJk);
                }

                if ($keyword !== '') {
                    $gtkQuery->where(function ($sub) use ($keyword) {
                        $sub->where('nama', 'like', "%{$keyword}%")
                            ->orWhere('nip', 'like', "%{$keyword}%")
                            ->orWhere('nuptk', 'like', "%{$keyword}%")
                            ->orWhere('jenis_ptk', 'like', "%{$keyword}%")
                            ->orWhere('tugas_tambahan', 'like', "%{$keyword}%")
                            ->orWhere('status_kepegawaian', 'like', "%{$keyword}%");

                        if (Schema::hasTable('guru_mapel') && Schema::hasTable('mata_pelajaran')) {
                            $sub->orWhereExists(function ($q) use ($keyword) {
                                $q->select(DB::raw(1))
                                    ->from('guru_mapel')
                                    ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                                    ->whereColumn('guru_mapel.gtk_id', 'gtk.id')
                                    ->where('mata_pelajaran.nama', 'like', "%{$keyword}%");
                            });
                        }

                        if (Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan')) {
                            $sub->orWhereExists(function ($q) use ($keyword) {
                                $q->select(DB::raw(1))
                                    ->from('gtk_tugas')
                                    ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                                    ->whereColumn('gtk_tugas.gtk_id', 'gtk.id')
                                    ->where('tugas_tambahan.nama_tugas', 'like', "%{$keyword}%");
                            });
                        }
                    });
                }

                $allFilteredGtk = (clone $gtkQuery)->get(['id', 'jk', 'status_kepegawaian', 'jenis_ptk']);
                $gtkStats = [
                    'total' => $allFilteredGtk->count(),
                    'gender' => [
                        'Laki-laki' => $allFilteredGtk->filter(fn ($g) => strtoupper((string) ($g->jk ?? '')) === 'L')->count(),
                        'Perempuan' => $allFilteredGtk->filter(fn ($g) => strtoupper((string) ($g->jk ?? '')) === 'P')->count(),
                    ],
                    'status' => $allFilteredGtk
                        ->groupBy(fn ($g) => trim((string) ($g->status_kepegawaian ?? '')) ?: 'Lainnya')
                        ->map(fn ($grp) => $grp->count())
                        ->sortDesc()
                        ->all(),
                    'jenis_ptk' => $allFilteredGtk
                        ->groupBy(fn ($g) => trim((string) ($g->jenis_ptk ?? '')) ?: 'Lainnya')
                        ->map(fn ($grp) => $grp->count())
                        ->sortDesc()
                        ->all(),
                    'asn' => $allFilteredGtk->filter(function ($g) {
                        $st = strtoupper(trim((string) ($g->status_kepegawaian ?? '')));
                        return str_contains($st, 'PNS') || str_contains($st, 'PPPK') || str_contains($st, 'ASN');
                    })->count(),
                ];

                $gtkColumns = [
                    'id', 'nama', 'foto', 'nip', 'nuptk', 'jk', 'tempat_lahir',
                    'tanggal_lahir', 'status_kepegawaian', 'jenis_ptk', 'agama',
                    'jenjang_pendidikan', 'bidang_studi_pendidikan', 'tugas_tambahan',
                    'email', 'hp'
                ];
                $data['items'] = $gtkQuery
                    ->orderByRaw($this->gtkPriorityOrderSql($allGtkCols))
                    ->orderBy('nama')
                    ->select($gtkColumns)
                    ->paginate(12)
                    ->withQueryString();

                $this->normalizeGtkDisplay($data['items']->getCollection());
                $data['keyword'] = $keyword;
                $data['gtkStats'] = $gtkStats;
                $data['gtkJenisList'] = $gtkJenisList;
                $data['gtkStatusList'] = $gtkStatusList;
                $data['selectedJenisPtk'] = $selectedJenisPtk;
                $data['selectedStatusKepeg'] = $selectedStatusKepeg;
                $data['selectedJk'] = $selectedJk;
                break;
            case 'students':
                $data['title'] = 'Direktori Siswa';
                $keyword = trim((string) request('keyword'));
                $selectedKelasId = trim((string) request('kelas', ''));
                $schoolYears = Schema::hasTable('school_years')
                    ? DB::table('school_years')->orderByDesc('id')->get()
                    : collect();

                $activeYear = $schoolYears->firstWhere('status', 'Active') ?: $schoolYears->first();
                $selectedYearId = request('tahun_ajaran');
                if ($selectedYearId === null && $activeYear) {
                    $selectedYearId = (string) $activeYear->id;
                }

                // Build available class list for selected academic year (with student counts)
                $kelasList = collect();
                if (Schema::hasTable('kelas')) {
                    $kelasList = DB::table('siswa')
                        ->join('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                        ->where('siswa.status', 'Aktif')
                        ->when(!empty($selectedYearId), fn ($q) => $q->where('siswa.school_year_id', $selectedYearId))
                        ->select('kelas.id', 'kelas.nama', DB::raw('COUNT(siswa.id) as total_siswa'))
                        ->groupBy('kelas.id', 'kelas.nama')
                        ->orderBy('kelas.nama')
                        ->get();
                }

                $studentQuery = DB::table('siswa')->where('siswa.status', 'Aktif');

                if (!empty($selectedYearId)) {
                    $studentQuery->where('siswa.school_year_id', $selectedYearId);
                }

                if ($selectedKelasId !== '' && ctype_digit($selectedKelasId)) {
                    $studentQuery->where('siswa.id_kelas', (int) $selectedKelasId);
                }

                if ($keyword !== '') {
                    $studentQuery->where(function ($sub) use ($keyword) {
                        $sub->where('siswa.nama', 'like', "%{$keyword}%")
                            ->orWhere('siswa.nipd', 'like', "%{$keyword}%")
                            ->orWhere('siswa.nisn', 'like', "%{$keyword}%")
                            ->orWhere('siswa.rombel_saat_ini', 'like', "%{$keyword}%")
                            ->orWhere('siswa.alamat', 'like', "%{$keyword}%");
                    });
                }

                $studentSelect = [
                    'siswa.id', 'siswa.nama', 'siswa.nipd', 'siswa.nisn', 'siswa.jk',
                    'siswa.tempat_lahir', 'siswa.tanggal_lahir', 'siswa.agama',
                    'siswa.alamat', 'siswa.foto', 'siswa.sekolah_asal',
                    'siswa.ayah_nama', 'siswa.ibu_nama', 'siswa.rombel_saat_ini'
                ];

                if (Schema::hasTable('kelas')) {
                    $studentQuery->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                        ->select(array_merge($studentSelect, [DB::raw('COALESCE(NULLIF(kelas.nama, ""), siswa.rombel_saat_ini) as nama_kelas')]));
                } else {
                    $studentQuery->select(array_merge($studentSelect, [DB::raw('siswa.rombel_saat_ini as nama_kelas')]));
                }

                $allFilteredStudents = (clone $studentQuery)->get();
                $genderStats = [
                    'Laki-laki' => $allFilteredStudents->filter(fn ($s) => strtoupper((string) ($s->jk ?? '')) === 'L')->count(),
                    'Perempuan' => $allFilteredStudents->filter(fn ($s) => strtoupper((string) ($s->jk ?? '')) === 'P')->count(),
                ];
                $religionStats = $allFilteredStudents
                    ->groupBy(fn ($s) => trim((string) ($s->agama ?? '')) ?: 'Lainnya')
                    ->map(fn ($g) => $g->count())
                    ->sortDesc()
                    ->all();
                $classStats = $allFilteredStudents
                    ->groupBy(fn ($s) => trim((string) ($s->nama_kelas ?? '')) ?: 'Tanpa Kelas')
                    ->map(fn ($g) => $g->count())
                    ->sortKeys()
                    ->all();

                $data['items'] = $studentQuery->orderBy('siswa.nama')->paginate(12)->withQueryString();
                $data['schoolYears'] = $schoolYears;
                $data['selectedYearId'] = $selectedYearId;
                $data['kelasList'] = $kelasList;
                $data['selectedKelasId'] = $selectedKelasId;
                $data['keyword'] = $keyword;
                $data['studentStats'] = [
                    'total' => $allFilteredStudents->count(),
                    'gender' => $genderStats,
                    'religion' => $religionStats,
                    'class' => $classStats,
                ];
                break;
            case 'news': case 'articles': case 'announcements': case 'posts':
                $type = ['news' => 'berita', 'articles' => 'artikel', 'announcements' => 'pengumuman', 'posts' => null][$page];
                $data['title'] = ['news' => 'Berita', 'articles' => 'Artikel', 'announcements' => 'Pengumuman', 'posts' => 'Tulisan Sekolah'][$page];
                $data['items'] = $this->publishedPosts($type ?: ['berita', 'artikel', 'pengumuman'])->filter(fn ($post) => !empty($post->published_at))->sortByDesc('published_at')->values();

                $keyword = request('keyword');
                if ($keyword) {
                    $data['items'] = $data['items']->filter(function ($item) use ($keyword) {
                        return stripos($item->title, $keyword) !== false || stripos($item->content ?? '', $keyword) !== false || (isset($item->type) && stripos($item->type, $keyword) !== false);
                    })->values();
                }

                if ($parameter) {
                    $data['record'] = $this->publishedPost($parameter);
                    abort_unless($data['record'], 404);

                    // Increment views
                    if (Schema::hasColumn('posts', 'views')) {
                        DB::table('posts')->where('id', $data['record']->id)->increment('views');
                        $data['record']->views = ($data['record']->views ?? 0) + 1;
                    }

                    $data['title'] = $data['record']->title;
                    $data['og_type'] = 'article';

                    // Populate Open Graph featured image & clean meta description for WhatsApp/FB/X sharing
                    $rawOgImg = trim((string) (
                        $data['record']->featured_image
                        ?? $data['record']->cover_image
                        ?? $data['record']->thumbnail
                        ?? $data['record']->image
                        ?? ''
                    ));
                    if ($rawOgImg !== '') {
                        $data['og_image'] = (str_starts_with($rawOgImg, 'http://') || str_starts_with($rawOgImg, 'https://'))
                            ? $rawOgImg
                            : (function_exists('upload_url') ? upload_url($rawOgImg) : asset(ltrim($rawOgImg, '/')));
                    }
                    $rawExcerpt = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($data['record']->excerpt ?? $data['record']->content ?? ''))));
                    if ($rawExcerpt !== '') {
                        $data['meta_description'] = \Illuminate\Support\Str::limit($rawExcerpt, 160);
                    }

                    // Author
                    $data['author'] = $this->resolvePostAuthor($data['record']);

                    // Tags
                    $tags = collect();
                    if (Schema::hasTable('post_tags') && Schema::hasTable('tags')) {
                        $tags = DB::table('post_tags')
                            ->join('tags', 'tags.id', '=', 'post_tags.tag_id')
                            ->where('post_tags.post_id', $data['record']->id)
                            ->select('tags.*')
                            ->get();
                    }
                    $data['tags'] = $tags;

                    // Previous and Next Post
                    $data['previous_post'] = DB::table('posts')
                        ->where('status', 'Publish')
                        ->whereIn('type', ['berita', 'artikel', 'pengumuman'])
                        ->where('published_at', '<', $data['record']->published_at)
                        ->orderByDesc('published_at')
                        ->first();
                    $data['next_post'] = DB::table('posts')
                        ->where('status', 'Publish')
                        ->whereIn('type', ['berita', 'artikel', 'pengumuman'])
                        ->where('published_at', '>', $data['record']->published_at)
                        ->orderBy('published_at')
                        ->first();
                    $data['previousPost'] = $data['previous_post'];
                    $data['nextPost'] = $data['next_post'];

                    // Recent posts (5 latest posts, excluding current)
                    $data['recent_posts'] = DB::table('posts')
                        ->where('status', 'Publish')
                        ->whereIn('type', ['berita', 'artikel', 'pengumuman'])
                        ->where('id', '!=', $data['record']->id)
                        ->orderByDesc('published_at')
                        ->limit(5)
                        ->get();
                    $data['recentPosts'] = $data['recent_posts'];
                    $data['relatedPosts'] = $data['recent_posts']->take(3);

                    if (Schema::hasTable('comments')) {
                        $commentCols = ['id', 'name', 'content', 'created_at'];
                        if (Schema::hasColumn('comments', 'parent_id')) {
                            $commentCols[] = 'parent_id';
                        }
                        if (Schema::hasColumn('comments', 'is_admin_reply')) {
                            $commentCols[] = 'is_admin_reply';
                        }
                        $data['comments'] = DB::table('comments')
                            ->where('post_id', $data['record']->id)
                            ->where('status', 'Approved')
                            ->orderBy('created_at')
                            ->orderBy('id')
                            ->get($commentCols);
                    }
                }
                break;
            case 'static-pages':
                $data['title'] = 'Halaman Informasi';
                $data['items'] = $this->publishedPosts('halaman')->sortBy('title')->values();
                if ($parameter) {
                    $foundPage = $this->publishedPosts('halaman')->firstWhere('slug', $parameter);
                    if (!$foundPage) {
                        // Graceful fallback for school profile & vision/mission links in menus table
                        if (in_array($parameter, ['tentang-kami', 'profil-sekolah', 'profil'], true)) {
                            $data['page'] = 'profile';
                            $data['title'] = 'Tentang Kami';
                            $data['record'] = $site['school'];
                            $data['leaders'] = $this->rows('organization_structure', fn ($q) => $q->where('status', 'Active')->orderBy('order_index'));
                            break;
                        }
                        if (in_array($parameter, ['visi-dan-misi-sekolah', 'visi-misi', 'visi-dan-misi'], true)) {
                            $data['page'] = 'mission';
                            $data['title'] = 'Visi dan Misi Sekolah';
                            $data['record'] = $site['school'];
                            break;
                        }
                    }
                    $data['record'] = $foundPage;
                    abort_unless($data['record'], 404);
                    $data['title'] = $data['record']->title;
                    $data['og_type'] = 'article';
                    $data['author'] = $this->resolvePostAuthor($data['record']);

                    // Populate Open Graph featured image & clean meta description for WhatsApp/FB/X sharing
                    $rawOgImg = trim((string) (
                        $data['record']->featured_image
                        ?? $data['record']->cover_image
                        ?? $data['record']->thumbnail
                        ?? $data['record']->image
                        ?? ''
                    ));
                    if ($rawOgImg !== '') {
                        $data['og_image'] = (str_starts_with($rawOgImg, 'http://') || str_starts_with($rawOgImg, 'https://'))
                            ? $rawOgImg
                            : (function_exists('upload_url') ? upload_url($rawOgImg) : asset(ltrim($rawOgImg, '/')));
                    }
                    $rawExcerpt = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($data['record']->excerpt ?? $data['record']->content ?? ''))));
                    if ($rawExcerpt !== '') {
                        $data['meta_description'] = \Illuminate\Support\Str::limit($rawExcerpt, 160);
                    }

                    // Increment views
                    if (Schema::hasColumn('posts', 'views')) {
                        DB::table('posts')->where('id', $data['record']->id)->increment('views');
                        $data['record']->views = ($data['record']->views ?? 0) + 1;
                    }
                    $data['recent_posts'] = DB::table('posts')
                        ->where('status', 'Publish')
                        ->whereIn('type', ['berita', 'artikel', 'pengumuman'])
                        ->orderByDesc('published_at')
                        ->limit(5)
                        ->get();
                    $data['recentPosts'] = $data['recent_posts'];
                }
                break;
            case 'agenda':
                $data['title'] = 'Agenda Sekolah';
                $data['items'] = $this->rows('events', fn ($q) => $q->whereRaw("LOWER(COALESCE(status, 'publish')) IN ('aktif','active','publish','published')")->orderByDesc('start_date'));
                break;
            case 'gallery':
                $data['title'] = 'Galeri Sekolah';
                $data['items'] = $this->rows('albums', fn ($q) => $q->where('status', 'Active')->orderByDesc('created_at'));
                $this->hydrateAlbumCovers($data['items']);
                if ($parameter) {
                    $data['record'] = DB::table('albums')->where('slug', $parameter)->where('status', 'Active')->first();
                    abort_unless($data['record'], 404);
                    $data['title'] = $data['record']->name;
                    $data['items'] = DB::table('gallery_items')->where('album_id', $data['record']->id)->where('status', 'Active')->orderByDesc('created_at')->get();
                }
                break;
            case 'photos': case 'videos':
                $type = $page === 'photos' ? 'Foto' : 'Video';
                $data['title'] = $page === 'photos' ? 'Galeri Foto' : 'Galeri Video';
                $data['items'] = $this->galleryItems($type, $page === 'photos' ? null : 100);
                break;
            case 'facilities': case 'extracurriculars': case 'achievements':
                $table = ['facilities' => 'facilities', 'extracurriculars' => 'extracurriculars', 'achievements' => 'achievements'][$page];
                $data['title'] = ['facilities' => 'Fasilitas Sekolah', 'extracurriculars' => 'Ekstrakurikuler', 'achievements' => 'Prestasi Sekolah'][$page];
                $data['items'] = $this->rows($table, fn ($q) => $q->orderByDesc('created_at'));

                $ekskulBdcMap = [];
                $stripSchoolYearSuffix = static fn (?string $text): string => trim((string) preg_replace('/\s*\(?\s*20\d{2}\s*\/\s*20\d{2}(?:\s+(?:Ganjil|Genap|Semester\s+\d+))?\s*\)?/i', '', (string) $text));
                if ($page === 'extracurriculars') {
                    if (Schema::hasTable('settings')) {
                        $rawMap = DB::table('settings')->where('setting_key', 'ekskul_bdc_members_map')->value('value');
                        $decodedMap = json_decode((string) $rawMap, true);
                        if (is_array($decodedMap)) {
                            $ekskulBdcMap = $decodedMap;
                        }
                    }
                    $data['items'] = $data['items']->map(function ($it) use ($ekskulBdcMap, $stripSchoolYearSuffix) {
                        $clean = clone $it;
                        if (isset($clean->description)) {
                            $clean->description = $stripSchoolYearSuffix((string) $clean->description);
                        }
                        if (isset($clean->year)) {
                            $clean->year = null;
                        }
                        $k = mb_strtolower(trim((string) ($clean->name ?? '')));
                        if (isset($ekskulBdcMap[$k])) {
                            $clean->pembina_name = $ekskulBdcMap[$k]['pembina_name'] ?? null;
                            $clean->member_count = (int) ($ekskulBdcMap[$k]['member_count'] ?? 0);
                        }
                        return $clean;
                    });
                }

                if ($parameter) {
                    $data['record'] = DB::table($table)->where('slug', $parameter)->first();
                    abort_unless($data['record'], 404);
                    $data['title'] = $data['record']->name;
                    if ($page === 'extracurriculars') {
                        if (isset($data['record']->description)) {
                            $data['record']->description = $stripSchoolYearSuffix((string) $data['record']->description);
                        }
                        if (isset($data['record']->year)) {
                            $data['record']->year = null;
                        }
                        $k = mb_strtolower(trim((string) ($data['record']->name ?? '')));
                        $data['ekskulBdc'] = $ekskulBdcMap[$k] ?? null;
                    }
                    $imageTable = ['facilities' => 'facility_images', 'extracurriculars' => 'extracurricular_images', 'achievements' => 'achievement_images'][$page];
                    $foreignKey = ['facilities' => 'facility_id', 'extracurriculars' => 'extracurricular_id', 'achievements' => 'achievement_id'][$page];
                    $data['items'] = $this->rows($imageTable, fn ($q) => $q->where($foreignKey, $data['record']->id));
                }
                break;
            case 'alumni':
                $data['title'] = 'Penelusuran Alumni (Tracer Study)';
                $keyword = trim((string) request('keyword'));
                $selectedTahun = request('tahun_lulus');

                // Retrieve available graduation years
                $yearsList = DB::table('alumni')
                    ->select(DB::raw('DISTINCT COALESCE(NULLIF(tahun_lulus, ""), YEAR(tanggal_keluar)) as yr'))
                    ->where(function ($sub) {
                        $sub->whereNotNull('tanggal_keluar')->orWhereNotNull('tahun_lulus');
                    })
                    ->orderByDesc('yr')
                    ->pluck('yr')
                    ->filter(fn ($y) => !empty($y) && (int)$y > 1990)
                    ->values();

                $alumniQuery = DB::table('alumni');

                if (!empty($selectedTahun)) {
                    $alumniQuery->where(function ($sub) use ($selectedTahun) {
                        $sub->where('tahun_lulus', $selectedTahun)
                            ->orWhereYear('tanggal_keluar', $selectedTahun);
                    });
                }

                if ($keyword !== '') {
                    $alumniQuery->where(function ($sub) use ($keyword) {
                        $sub->where('nama', 'like', "%{$keyword}%")
                            ->orWhere('nipd', 'like', "%{$keyword}%")
                            ->orWhere('nisn', 'like', "%{$keyword}%")
                            ->orWhere('bekerja_nama_perusahaan', 'like', "%{$keyword}%")
                            ->orWhere('kuliah_nama_perguruan_tinggi', 'like', "%{$keyword}%")
                            ->orWhere('alamat', 'like', "%{$keyword}%");
                    });
                }

                $selectCols = [
                    'id', 'nama', 'nipd', 'nisn', 'jk', 'tempat_lahir', 'tanggal_lahir', 'agama',
                    'alamat', 'tahun_lulus', 'tanggal_keluar', 'keluar_karena',
                    'bekerja_nama_perusahaan', 'bekerja_bidang_usaha', 'bekerja_pekerjaan',
                    'kuliah_nama_perguruan_tinggi', 'kuliah_program_studi',
                    DB::raw('COALESCE(NULLIF(tahun_lulus, ""), YEAR(tanggal_keluar)) as tahun_lulus_final')
                ];

                $allFilteredAlumni = (clone $alumniQuery)->select($selectCols)->get();
                $bekerjaCount = $allFilteredAlumni->filter(fn ($a) => !empty($a->bekerja_nama_perusahaan))->count();
                $kuliahCount = $allFilteredAlumni->filter(fn ($a) => !empty($a->kuliah_nama_perguruan_tinggi))->count();
                $lainnyaCount = $allFilteredAlumni->filter(fn ($a) => empty($a->bekerja_nama_perusahaan) && empty($a->kuliah_nama_perguruan_tinggi))->count();

                $alumniGenderStats = [
                    'Laki-laki' => $allFilteredAlumni->filter(fn ($a) => strtoupper((string) ($a->jk ?? '')) === 'L')->count(),
                    'Perempuan' => $allFilteredAlumni->filter(fn ($a) => strtoupper((string) ($a->jk ?? '')) === 'P')->count(),
                ];
                $alumniReligionStats = $allFilteredAlumni
                    ->groupBy(fn ($a) => trim((string) ($a->agama ?? '')) ?: 'Lainnya')
                    ->map(fn ($g) => $g->count())
                    ->sortDesc()
                    ->all();

                $data['items'] = $alumniQuery->orderByDesc('tahun_lulus_final')->orderBy('nama')->select($selectCols)->paginate(12)->withQueryString();
                $data['graduationYears'] = $yearsList;
                $data['selectedYear'] = $selectedTahun;
                $data['keyword'] = $keyword;
                $data['alumniStats'] = [
                    'total' => $allFilteredAlumni->count(),
                    'bekerja' => $bekerjaCount,
                    'kuliah' => $kuliahCount,
                    'lainnya' => $lainnyaCount,
                    'gender' => $alumniGenderStats,
                    'religion' => $alumniReligionStats,
                ];
                break;
            case 'welcome':
                $data['title'] = 'Sambutan Kepala Sekolah';
                $data['record'] = Schema::hasTable('welcome_speech')
                    ? (DB::table('welcome_speech')->whereRaw("LOWER(COALESCE(status, 'active')) IN ('aktif','active')")->first() ?: DB::table('welcome_speech')->first())
                    : null;
                break;
            case 'downloads':
                $data['title'] = 'Pusat Unduhan';
                $data['items'] = $this->rows('downloads', function ($q) {
                    $q->whereRaw("LOWER(COALESCE(status, 'active')) IN ('aktif','active')")
                      ->where(function ($sub) {
                          $sub->whereNull('access')
                              ->orWhere('access', '')
                              ->orWhereRaw("LOWER(access) = 'public'");
                      })
                      ->orderByDesc('created_at')
                      ->orderByDesc('id');
                });
                break;
            case 'statistics':
                $data['title'] = 'Statistik Sekolah';
                $statYearId = official_school_year()?->id;
                $statHasSiswaSy = Schema::hasTable('siswa') && Schema::hasColumn('siswa', 'school_year_id');
                $statHasKelasTa = Schema::hasTable('kelas') && Schema::hasColumn('kelas', 'tahun_ajaran_id');
                $siswaAktif = $this->countWhere('siswa', fn ($q) => $q->where('status', 'Aktif')->when($statYearId && $statHasSiswaSy, fn ($sub) => $sub->where('school_year_id', $statYearId)));
                $siswaL = $this->countWhere('siswa', fn ($q) => $q->where('status', 'Aktif')->where('jk', 'L')->when($statYearId && $statHasSiswaSy, fn ($sub) => $sub->where('school_year_id', $statYearId)));
                $siswaP = $this->countWhere('siswa', fn ($q) => $q->where('status', 'Aktif')->where('jk', 'P')->when($statYearId && $statHasSiswaSy, fn ($sub) => $sub->where('school_year_id', $statYearId)));
                $gtkTotal = $this->countTable('gtk');
                $gtkL = $this->countWhere('gtk', fn ($q) => $q->where('jk', 'L'));
                $gtkP = $this->countWhere('gtk', fn ($q) => $q->where('jk', 'P'));
                $alumniTotal = $this->countTable('alumni');
                $statHasKelasStatus = Schema::hasTable('kelas') && Schema::hasColumn('kelas', 'status');
                $kelasTotal = $this->countWhere('kelas', fn ($q) => $q->when($statHasKelasStatus, fn ($sub) => $sub->where('status', 'aktif'))->when($statYearId && $statHasKelasTa, fn ($sub) => $sub->where('tahun_ajaran_id', $statYearId)));

                $data['stats'] = [
                    'Peserta Didik Aktif' => $siswaAktif,
                    'Guru & Tenaga Kependidikan' => $gtkTotal,
                    'Rombongan Belajar' => $kelasTotal,
                    'Total Alumni' => $alumniTotal,
                ];
                $data['statBreakdowns'] = [
                    'siswa_gender' => ['Laki-laki' => $siswaL, 'Perempuan' => $siswaP],
                    'gtk_gender' => ['Laki-laki' => $gtkL, 'Perempuan' => $gtkP],
                    'siswa_agama' => Schema::hasTable('siswa')
                        ? DB::table('siswa')->where('status', 'Aktif')->when($statYearId && $statHasSiswaSy, fn ($sub) => $sub->where('school_year_id', $statYearId))->select(DB::raw("COALESCE(NULLIF(agama,''), 'Lainnya') as label"), DB::raw('COUNT(*) as total'))->groupBy('label')->orderByDesc('total')->get()
                        : collect(),
                    'gtk_status' => Schema::hasTable('gtk')
                        ? DB::table('gtk')->select(DB::raw("COALESCE(NULLIF(status_kepegawaian,''), 'Lainnya') as label"), DB::raw('COUNT(*) as total'))->groupBy('label')->orderByDesc('total')->get()
                        : collect(),
                    'alumni_tahun' => Schema::hasTable('alumni')
                        ? DB::table('alumni')
                            ->select(
                                DB::raw("COALESCE(NULLIF(TRIM(tahun_lulus), ''), NULLIF(YEAR(tanggal_keluar), 0)) as label"),
                                DB::raw('COUNT(*) as total')
                            )
                            ->where(function ($sub) {
                                $sub->where(fn ($q) => $q->whereNotNull('tahun_lulus')->where('tahun_lulus', '!=', ''))
                                    ->orWhere(fn ($q) => $q->whereNotNull('tanggal_keluar')->whereRaw('YEAR(tanggal_keluar) > 1990'));
                            })
                            ->groupBy('label')
                            ->havingRaw("label IS NOT NULL AND label != '' AND CAST(label AS UNSIGNED) > 1990")
                            ->orderByRaw('CAST(label AS UNSIGNED) DESC')
                            ->limit(10)
                            ->get()
                        : collect(),
                ];
                break;
            case 'ppdb': case 'ppdb-results': case 'ppdb-search': case 'ppdb-download': case 'ppdb-print':
                $data['title'] = 'Penerimaan Peserta Didik Baru (PPDB)';
                $data['record'] = $site['ppdb'];
                $data['items'] = $this->rows('ppdb_waves', fn ($q) => $q->orderBy('start_date'));
                $data['paths'] = $this->rows('ppdb_paths', fn ($q) => $q->where('is_active', 1)->orderBy('name'));
                $data['majors'] = $this->rows('majors', fn ($q) => $q->orderBy('name'));
                $data['quotas'] = Schema::hasTable('ppdb_quotas')
                    ? DB::table('ppdb_quotas')
                        ->leftJoin('ppdb_paths', 'ppdb_paths.id', '=', 'ppdb_quotas.path_id')
                        ->leftJoin('majors', 'majors.id', '=', 'ppdb_quotas.major_id')
                        ->select('ppdb_quotas.*', 'ppdb_paths.name as path_name', 'majors.name as major_name')
                        ->orderBy('ppdb_quotas.year')
                        ->get()
                    : collect();
                if ($page !== 'ppdb') $data['title'] = ['ppdb-results' => 'Hasil Seleksi PPDB', 'ppdb-search' => 'Cari Pendaftaran PPDB', 'ppdb-download' => 'Unduh Formulir PPDB', 'ppdb-print' => 'Bukti Pendaftaran PPDB'][$page];
                if ($page === 'ppdb-results' && (string) data_get($data['record'], 'show_announcement') === '1') {
                    $data['items'] = $this->rows('ppdb_registrations', fn ($q) => $q->whereIn('status', ['Diterima', 'Accepted'])->select(['registration_number', 'full_name', 'school_origin', 'major_choice_1', 'major_choice', 'status'])->orderBy('full_name'));
                }
                break;
            case 'about':
                $data['title'] = 'Tentang Kami';
                $data['record'] = $site['school'];
                $data['leaders'] = $this->rows('organization_structure', fn ($q) => $q->where('status', 'Active')->orderBy('order_index'));
                break;
            case 'contact':
                $data['title'] = 'Hubungi Kami';
                $data['record'] = $site['school'];
                break;
            default:
                abort(404);
        }

        // Enrich per-page SEO metadata (strictly for public frontend pages)
        $schoolNameSeo = (string) data_get($site, 'school.nama_sekolah', 'SMA Negeri Benlutu');
        $defaultDescriptions = [
            'profile' => "Profil resmi {$schoolNameSeo}, identitas satuan pendidikan, NPSN, pimpinan, serta alamat sekolah.",
            'mission' => "Visi dan Misi resmi {$schoolNameSeo} dalam membentuk peserta didik berprestasi, berkarakter, berbudaya, dan berwawasan global.",
            'staff' => "Direktori Guru dan Tenaga Kependidikan (GTK) resmi {$schoolNameSeo}.",
            'students' => "Informasi peserta didik dan rombongan belajar aktif {$schoolNameSeo}.",
            'news' => "Kumpulan berita terbaru, kegiatan siswa, dan dokumentasi resmi {$schoolNameSeo}.",
            'articles' => "Artikel pendidikan, karya tulis, dan informasi akademik dari {$schoolNameSeo}.",
            'announcements' => "Pengumuman resmi terbaru untuk peserta didik, orang tua/wali, dan GTK {$schoolNameSeo}.",
            'posts' => "Informasi publikasi berita, artikel, dan pengumuman resmi {$schoolNameSeo}.",
            'static-pages' => "Halaman informasi resmi dan profil kelembagaan {$schoolNameSeo}.",
            'agenda' => "Jadwal kegiatan dan kalender agenda akademik terbaru {$schoolNameSeo}.",
            'gallery' => "Galeri album dokumentasi kegiatan resmi {$schoolNameSeo}.",
            'photos' => "Koleksi galeri foto kegiatan dan dokumentasi {$schoolNameSeo}.",
            'videos' => "Koleksi galeri video kegiatan dan dokumentasi {$schoolNameSeo}.",
            'facilities' => "Sarana, prasarana, dan fasilitas penunjang pembelajaran {$schoolNameSeo}.",
            'extracurriculars' => "Daftar kegiatan ekstrakurikuler pengembangan minat dan bakat siswa {$schoolNameSeo}.",
            'achievements' => "Daftar prestasi akademik dan non-akademik membanggakan dari {$schoolNameSeo}.",
            'alumni' => "Penelusuran alumni (Tracer Study) lulusan {$schoolNameSeo}.",
            'welcome' => "Sambutan resmi Kepala Sekolah {$schoolNameSeo}.",
            'downloads' => "Pusat unduhan dokumen, formulir, dan berkas resmi {$schoolNameSeo}.",
            'statistics' => "Data statistik peserta didik, GTK, rombongan belajar, dan alumni {$schoolNameSeo}.",
            'ppdb' => "Informasi pendaftaran dan jadwal Penerimaan Peserta Didik Baru (PPDB) {$schoolNameSeo}.",
            'about' => "Tentang {$schoolNameSeo} — profil singkat, identitas resmi, dan komitmen pendidikan.",
            'contact' => "Alamat, kontak resmi, email, dan formulir pesan {$schoolNameSeo}.",
        ];

        if (empty($data['meta_description'])) {
            $recordMetaDesc = trim((string) data_get($data, 'record.meta_description', ''));
            if ($recordMetaDesc !== '') {
                $data['meta_description'] = \Illuminate\Support\Str::limit($recordMetaDesc, 160);
            } else {
                $data['meta_description'] = $defaultDescriptions[$page] ?? "Informasi resmi {$schoolNameSeo}.";
            }
        }

        if (!empty(data_get($data, 'record.meta_title'))) {
            $data['seo_title'] = (string) data_get($data, 'record.meta_title');
        }

        // Canonical URL deduplication for alias routes
        $path = trim(request()->path(), '/');
        $canonicalAliases = [
            'visi-misi' => '/profil/visi-misi',
            'profil-sekolah' => '/profil',
            'tentang-kami' => '/halaman/tentang-kami',
            'galeri/foto' => '/foto',
            'galeri/video' => '/video',
            'kontak' => '/hubungi-kami',
            'gtk' => '/profil/guru',
            'pengumumantampilan' => '/pengumuman',
        ];
        $data['canonical_url'] = isset($canonicalAliases[$path])
            ? url($canonicalAliases[$path])
            : url('/' . $path);

        // Structured Breadcrumbs for JSON-LD BreadcrumbList
        $sectionMeta = [
            'news' => ['Berita', '/berita'],
            'articles' => ['Artikel', '/artikel'],
            'announcements' => ['Pengumuman', '/pengumuman'],
            'static-pages' => ['Halaman', '/halaman'],
            'gallery' => ['Galeri', '/galeri'],
            'facilities' => ['Fasilitas', '/fasilitas'],
            'extracurriculars' => ['Ekstrakurikuler', '/ekstrakurikuler'],
            'achievements' => ['Prestasi', '/prestasi'],
        ];
        $breadcrumbs = [
            ['name' => 'Beranda', 'url' => url('/')],
        ];
        if ($parameter && isset($sectionMeta[$page])) {
            $breadcrumbs[] = ['name' => $sectionMeta[$page][0], 'url' => url($sectionMeta[$page][1])];
        }
        $breadcrumbs[] = ['name' => (string) ($data['title'] ?? 'Informasi'), 'url' => $data['canonical_url']];
        $data['seo_breadcrumbs'] = $breadcrumbs;

        if (!empty($data['record']) && is_object($data['record'])) {
            $data['seo_published_at'] = $data['record']->published_at ?? $data['record']->created_at ?? null;
            $data['seo_modified_at'] = $data['record']->updated_at ?? $data['record']->published_at ?? $data['record']->created_at ?? null;
        }

        return $data;
    }

    public function publishedPosts(string|array|null $types = null)
    {
        if (!Schema::hasTable('posts')) return collect();
        $query = DB::table('posts')->where('status', 'Publish');
        if ($types) $query->whereIn('type', (array) $types);
        return $query->orderByDesc('published_at')->get();
    }

    private function publishedPost(string $slug): ?object
    {
        return Schema::hasTable('posts') ? DB::table('posts')->where('slug', $slug)->where('status', 'Publish')->whereIn('type', ['berita', 'artikel', 'pengumuman', 'halaman', 'page'])->first() : null;
    }

    private function rows(string $table, ?callable $filter = null)
    {
        if (!Schema::hasTable($table)) return collect();
        $query = DB::table($table);
        if ($filter) $filter($query);
        return $query->get();
    }

    private function firstWhere(string $table, string $column, mixed $value): ?object
    {
        return Schema::hasTable($table) && Schema::hasColumn($table, $column) ? DB::table($table)->where($column, $value)->first() : null;
    }

    private function countTable(string $table): int
    {
        return Schema::hasTable($table) ? DB::table($table)->count() : 0;
    }

    private function countWhere(string $table, callable $filter): int
    {
        if (!Schema::hasTable($table)) return 0;
        $query = DB::table($table);
        $filter($query);
        return $query->count();
    }

    private function hydrateAlbumCovers($albums): void
    {
        if (!Schema::hasTable('gallery_items') || $albums->isEmpty()) {
            return;
        }
        $missingIds = $albums->filter(fn ($a) => empty($a->cover))->pluck('id')->all();
        if (empty($missingIds)) {
            return;
        }
        $rows = DB::table('gallery_items')
            ->whereIn('album_id', $missingIds)
            ->orderByDesc('id')
            ->get(['album_id', 'thumbnail', 'file_url']);
        $fallbackByAlbum = [];
        foreach ($rows as $row) {
            if (isset($fallbackByAlbum[$row->album_id])) {
                continue;
            }
            $raw = trim((string) ($row->file_url ?: $row->thumbnail ?: ''));
            if (preg_match('/(?:youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $raw, $m)) {
                $fallbackByAlbum[$row->album_id] = 'https://img.youtube.com/vi/' . $m[1] . '/hqdefault.jpg';
            } elseif (!empty($row->thumbnail)) {
                $fallbackByAlbum[$row->album_id] = $row->thumbnail;
            } elseif (!empty($row->file_url)) {
                $fallbackByAlbum[$row->album_id] = $row->file_url;
            }
        }
        foreach ($albums as $album) {
            if (empty($album->cover) && !empty($fallbackByAlbum[$album->id])) {
                $album->cover = $fallbackByAlbum[$album->id];
            }
        }
    }

    private function galleryItems(string $type, ?int $limit = null)
    {
        if (!Schema::hasTable('gallery_items') || !Schema::hasTable('albums')) return collect();
        return DB::table('gallery_items')->join('albums', 'albums.id', '=', 'gallery_items.album_id')
            ->where('albums.type', $type)->where('albums.status', 'Active')->where('gallery_items.status', 'Active')
            ->select('gallery_items.*', 'albums.name as album_name', 'albums.slug as album_slug', 'albums.cover as album_cover')
            ->orderByDesc('albums.id')
            ->orderByDesc('gallery_items.created_at')
            ->when($limit !== null, fn ($q) => $q->limit($limit))
            ->get();
    }

    public function getPollingData(): ?object
    {
        $polling = $this->firstWhere('pollings', 'status', 'Active');
        if ($polling && Schema::hasTable('polling_options')) {
            $polling->options = DB::table('polling_options')->where('polling_id', $polling->id)->get();
            $totalVotes = $polling->options->sum('votes');
            foreach ($polling->options as $option) {
                $option->percentage = $totalVotes ? (int) round($option->votes / $totalVotes * 100) : 0;
            }
            $polling->total_votes = $totalVotes;
        }

        return $polling;
    }

    /**
     * SQL ORDER BY expression ensuring Kepala Sekolah is always displayed first,
     * followed by Wakil Kepala Sekolah / Pimpinan, Guru, and Tenaga Kependidikan.
     */
    private function gtkPriorityOrderSql(array $gtkColumns = []): string
    {
        $hasJenis = in_array('jenis_ptk', $gtkColumns, true);
        $hasTugasCol = in_array('tugas_tambahan', $gtkColumns, true);
        $hasPivot = Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan');

        $kepsekConds = [];
        $wakasekConds = [];

        if ($hasJenis) {
            $kepsekConds[] = "(LOWER(COALESCE(gtk.jenis_ptk, '')) LIKE '%kepala sekolah%' AND LOWER(COALESCE(gtk.jenis_ptk, '')) NOT LIKE '%wakil%' AND LOWER(COALESCE(gtk.jenis_ptk, '')) NOT LIKE '%wakasek%')";
            $wakasekConds[] = "LOWER(COALESCE(gtk.jenis_ptk, '')) LIKE '%wakil kepala%'";
            $wakasekConds[] = "LOWER(COALESCE(gtk.jenis_ptk, '')) LIKE '%wakasek%'";
        }
        if ($hasTugasCol) {
            $kepsekConds[] = "(LOWER(COALESCE(gtk.tugas_tambahan, '')) LIKE '%kepala sekolah%' AND LOWER(COALESCE(gtk.tugas_tambahan, '')) NOT LIKE '%wakil%' AND LOWER(COALESCE(gtk.tugas_tambahan, '')) NOT LIKE '%wakasek%')";
            $wakasekConds[] = "LOWER(COALESCE(gtk.tugas_tambahan, '')) LIKE '%wakil kepala%'";
            $wakasekConds[] = "LOWER(COALESCE(gtk.tugas_tambahan, '')) LIKE '%wakasek%'";
        }
        if ($hasPivot) {
            $kepsekConds[] = "EXISTS (SELECT 1 FROM gtk_tugas gt INNER JOIN tugas_tambahan tt ON tt.id = gt.tugas_tambahan_id WHERE gt.gtk_id = gtk.id AND LOWER(tt.nama_tugas) LIKE '%kepala sekolah%' AND LOWER(tt.nama_tugas) NOT LIKE '%wakil%' AND LOWER(tt.nama_tugas) NOT LIKE '%wakasek%')";
            $wakasekConds[] = "EXISTS (SELECT 1 FROM gtk_tugas gt INNER JOIN tugas_tambahan tt ON tt.id = gt.tugas_tambahan_id WHERE gt.gtk_id = gtk.id AND LOWER(tt.nama_tugas) IN ('wakil kepala sekolah', 'wakasek', 'kurikulum', 'kesiswaan', 'sarpras', 'humas'))";
        }

        $cases = [];
        if (!empty($kepsekConds)) {
            $cases[] = 'WHEN (' . implode(' OR ', $kepsekConds) . ') THEN 0';
        }
        if (!empty($wakasekConds)) {
            $cases[] = 'WHEN (' . implode(' OR ', $wakasekConds) . ') THEN 1';
        }
        if ($hasJenis) {
            $cases[] = "WHEN LOWER(COALESCE(gtk.jenis_ptk, '')) LIKE '%guru%' THEN 2";
        }

        if (empty($cases)) {
            return '0 ASC';
        }

        return 'CASE ' . implode(' ', $cases) . ' ELSE 3 END ASC';
    }

    /**
     * Resolve numeric tugas_tambahan IDs (e.g. "3" -> "Kurikulum") and attach
     * is_kepala_sekolah flag so public GTK cards show clean, readable titles.
     */
    private function normalizeGtkDisplay($items): void
    {
        if (empty($items)) {
            return;
        }

        $tugasMap = Schema::hasTable('tugas_tambahan')
            ? DB::table('tugas_tambahan')->pluck('nama_tugas', 'id')->all()
            : [];

        $gtkIds = collect($items)->pluck('id')->filter()->all();
        $pivotTugas = [];
        if (!empty($gtkIds) && Schema::hasTable('gtk_tugas') && Schema::hasTable('tugas_tambahan')) {
            $rows = DB::table('gtk_tugas')
                ->join('tugas_tambahan', 'tugas_tambahan.id', '=', 'gtk_tugas.tugas_tambahan_id')
                ->whereIn('gtk_tugas.gtk_id', $gtkIds)
                ->select('gtk_tugas.gtk_id', 'tugas_tambahan.nama_tugas')
                ->distinct()
                ->get();
            foreach ($rows as $r) {
                $pivotTugas[$r->gtk_id][] = $r->nama_tugas;
            }
        }

        // Load real taught subjects (Mata Pelajaran) from guru_mapel + mata_pelajaran
        $mapelByGtk = [];
        if (!empty($gtkIds) && Schema::hasTable('guru_mapel') && Schema::hasTable('mata_pelajaran')) {
            $activeYearId = Schema::hasTable('school_years')
                ? DB::table('school_years')->where('status', 'Active')->value('id')
                : null;

            $mRows = DB::table('guru_mapel')
                ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                ->whereIn('guru_mapel.gtk_id', $gtkIds)
                ->when($activeYearId && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), function ($q) use ($activeYearId) {
                    $q->where(fn ($w) => $w->where('guru_mapel.tahun_ajaran_id', $activeYearId)->orWhereNull('guru_mapel.tahun_ajaran_id'));
                })
                ->select('guru_mapel.gtk_id', 'mata_pelajaran.nama as nama_mapel')
                ->distinct()
                ->orderBy('mata_pelajaran.nama')
                ->get();

            // Fallback to all years if active year had no rows for a specific teacher
            $missingIds = array_values(array_diff($gtkIds, $mRows->pluck('gtk_id')->unique()->all()));
            if (!empty($missingIds)) {
                $fallbackRows = DB::table('guru_mapel')
                    ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'guru_mapel.mata_pelajaran_id')
                    ->whereIn('guru_mapel.gtk_id', $missingIds)
                    ->select('guru_mapel.gtk_id', 'mata_pelajaran.nama as nama_mapel')
                    ->distinct()
                    ->orderBy('mata_pelajaran.nama')
                    ->get();
                $mRows = $mRows->concat($fallbackRows);
            }

            foreach ($mRows as $mr) {
                $mapelByGtk[$mr->gtk_id][] = $mr->nama_mapel;
            }
        }

        foreach ($items as $item) {
            $rawTugas = trim((string) ($item->tugas_tambahan ?? ''));
            if ($rawTugas !== '' && ctype_digit($rawTugas) && isset($tugasMap[(int) $rawTugas])) {
                $item->tugas_tambahan = $tugasMap[(int) $rawTugas];
            } elseif ($rawTugas === '' && !empty($pivotTugas[$item->id])) {
                $item->tugas_tambahan = implode(', ', array_unique($pivotTugas[$item->id]));
            }

            $item->mapel_list = array_values(array_unique($mapelByGtk[$item->id] ?? []));

            $isExactKepsek = static function (?string $val): bool {
                $v = strtolower(trim((string) $val));

                return $v !== ''
                    && str_contains($v, 'kepala sekolah')
                    && ! str_contains($v, 'wakil')
                    && ! str_contains($v, 'wakasek');
            };

            $item->is_kepala_sekolah = $isExactKepsek($item->jenis_ptk ?? '')
                || $isExactKepsek($item->tugas_tambahan ?? '')
                || collect($pivotTugas[$item->id] ?? [])->contains(fn ($t) => $isExactKepsek((string) $t));

            // Determine clean public card label from DB:
            // 1. Kepala Sekolah -> Kepala Sekolah
            // 2. Structural role (Wakil Kepala Sekolah, Kepala Perpustakaan, Kepala Lab, TU, Bendahara, dll.) -> keep structural role
            // 3. Teacher (never show "Guru wali") -> show taught subject(s) from guru_mapel, else bidang_studi_pendidikan, else jenis_ptk
            $tugasClean = trim((string) ($item->tugas_tambahan ?? ''));
            $isStructural = $tugasClean !== ''
                && (bool) preg_match('/\b(wakil kepala|wakasek|kepala perpustakaan|kepala lab|kepala tata usaha|tata usaha|bendahara|operator|pustakawan|laboran|penjaga|satpam|staf)\b/i', $tugasClean);

            if ($item->is_kepala_sekolah) {
                $item->display_role = trim((string) ($item->jenis_ptk ?? '')) ?: 'Kepala Sekolah';
            } elseif ($isStructural) {
                $item->display_role = $tugasClean;
            } elseif (!empty($item->mapel_list)) {
                $mapelText = implode(', ', array_slice($item->mapel_list, 0, 2));
                $item->display_role = str_starts_with(strtolower($mapelText), 'guru ') ? $mapelText : 'Guru ' . $mapelText;
            } elseif (!empty($item->bidang_studi_pendidikan)) {
                $bidang = trim((string) $item->bidang_studi_pendidikan);
                $item->display_role = str_starts_with(strtolower($bidang), 'guru ') ? $bidang : 'Guru ' . $bidang;
            } else {
                $item->display_role = trim((string) ($item->jenis_ptk ?? '')) ?: 'Tenaga Pendidik';
            }
        }
    }

    private function resolvePostAuthor(?object $record): ?object
    {
        if (!$record || !Schema::hasTable('users')) {
            return null;
        }

        $author = null;
        if (!empty($record->author_id)) {
            $author = \App\Models\User::find((int) $record->author_id);
        }

        $rawAuthorName = trim((string) ($record->author_name ?? ''));
        if (!$author && $rawAuthorName !== '') {
            $lowerName = mb_strtolower($rawAuthorName, 'UTF-8');
            $author = \App\Models\User::whereRaw('LOWER(TRIM(name)) = ?', [$lowerName])->first();
            if (!$author && in_array($lowerName, ['admin', 'administrator', 'super admin', 'superadmin'], true)) {
                $author = \App\Models\User::whereIn('role', ['superadmin', 'admin'])
                    ->orderByRaw("CASE WHEN role = 'superadmin' THEN 0 ELSE 1 END, id ASC")
                    ->first();
            }
        }

        if ($author) {
            $resolvedRel = \App\Services\PhotoSyncService::resolveExistingRelativePath($author->photo ?? null, 'users');
            if (!$resolvedRel && !empty($author->id_gtk) && Schema::hasTable('gtk')) {
                $gtk = DB::table('gtk')->where('id', $author->id_gtk)->first(['foto']);
                if ($gtk && !empty($gtk->foto)) {
                    $resolvedRel = \App\Services\PhotoSyncService::resolveExistingRelativePath($gtk->foto, 'gtk');
                }
            }
            $author->resolved_photo = $resolvedRel;
            return $author;
        }

        // Fallback to GTK author match by name if no User row matched
        if ($rawAuthorName !== '' && Schema::hasTable('gtk')) {
            $gtk = DB::table('gtk')->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower($rawAuthorName, 'UTF-8')])->first(['nama', 'foto', 'jk']);
            if ($gtk) {
                return (object) [
                    'name' => $gtk->nama,
                    'role' => 'gtk',
                    'photo' => $gtk->foto ?? null,
                    'resolved_photo' => \App\Services\PhotoSyncService::resolveExistingRelativePath($gtk->foto ?? null, 'gtk'),
                ];
            }
        }

        return null;
    }
}
