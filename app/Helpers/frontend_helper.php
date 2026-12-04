<?php

require_once __DIR__ . '/helpers.php';

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Cache;

if (! function_exists('ppdb_setting')) {
    function ppdb_setting()
    {
        try {
            return Cache::remember('global_ppdb_setting', 3600, function () {
                if (Schema::hasTable('ppdb_settings')) {
                    $setting = DB::table('ppdb_settings')->first();

                    return $setting ? (array) $setting : [];
                }

                return [];
            });
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (! function_exists('ppdb_is_active')) {
    function ppdb_is_active(): bool
    {
        $setting = ppdb_setting();
        if (! empty($setting) && (! empty($setting['is_active']) && $setting['is_active'] != '0')) {
            return true;
        }

        return false;
    }
}

if (! function_exists('get_global_school_data')) {
    function get_global_school_data()
    {
        try {
            return Cache::remember('global_school_data', 3600, function () {
                $school = [];
                $settings = [];
                $frontend_menus = [];

                if (Schema::hasTable('school_identity')) {
                    $schoolRow = DB::table('school_identity')->first();
                    if ($schoolRow) {
                        $school = (array) $schoolRow;
                    }
                }

                if (Schema::hasTable('settings')) {
                    $settingRows = DB::table('settings')->get();
                    foreach ($settingRows as $s) {
                        if (isset($s->setting_key)) {
                            $settings[$s->setting_key] = $s->value;
                        }
                    }
                }

                if (Schema::hasTable('menus')) {
                    $ppdbActive = ppdb_is_active();
                    $all_menus = DB::table('menus')
                        ->where('status', 'Active')
                        ->orderBy('order_index', 'ASC')
                        ->get()
                        ->map(fn ($m) => (array) $m)
                        ->toArray();

                    foreach ($all_menus as $m) {
                        $isPpdb = (stripos($m['name'] ?? '', 'ppdb') !== false) || (stripos($m['url'] ?? '', 'ppdb') !== false);
                        if ($isPpdb && ! $ppdbActive) {
                            continue;
                        }

                        if ($m['parent_id'] == 0) {
                            $m['submenus'] = [];
                            foreach ($all_menus as $sm) {
                                if ($sm['parent_id'] == $m['id']) {
                                    $isSubPpdb = (stripos($sm['name'] ?? '', 'ppdb') !== false) || (stripos($sm['url'] ?? '', 'ppdb') !== false);
                                    if ($isSubPpdb && ! $ppdbActive) {
                                        continue;
                                    }
                                    $m['submenus'][] = $sm;
                                }
                            }

                            // If it is a parent dropdown (#) and has no submenus after filtering, don't show an empty dropdown
                            if ($m['url'] === '#' && empty($m['submenus'])) {
                                continue;
                            }

                            $frontend_menus[] = $m;
                        }
                    }
                }

                return [
                    'school' => $school,
                    'settings' => $settings,
                    'frontend_menus' => $frontend_menus,
                ];
            });
        } catch (Throwable $e) {
            return [
                'school' => [],
                'settings' => [],
                'frontend_menus' => [],
            ];
        }
    }
}

if (! function_exists('school_setting')) {
    function school_setting()
    {
        $data = get_global_school_data();

        return $data['school'] ?? [];
    }
}

if (! function_exists('school_identitas')) {
    function school_identitas()
    {
        return school_setting();
    }
}

if (! function_exists('school_name')) {
    function school_name($default = null)
    {
        $school = school_setting();

        return ! empty($school['nama_sekolah']) ? $school['nama_sekolah'] : ($default ?? config('app.name', 'Sekolah'));
    }
}

if (! function_exists('upload_url')) {
    function upload_url($path = '', $default = '')
    {
        if (empty($path)) {
            return $default ? upload_url($default) : '';
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $cleanPath = ltrim($path, '/');

        // Direct check in public/
        if (file_exists(public_path($cleanPath))) {
            return asset($cleanPath);
        }

        // If path already starts with uploads/
        if (str_starts_with($cleanPath, 'uploads/') && file_exists(public_path($cleanPath))) {
            return asset($cleanPath);
        }

        // Search inside public/uploads subfolders
        $filename = basename($cleanPath);
        $subfolders = [
            '',
            'sambutan/',
            'image_sliders/',
            'sliders/',
            'posts/',
            'posts/thumbnail/',
            'posts/medium/',
            'posts/large/',
            'berita/',
            'gtk/',
            'school/',
            'images/',
            'facility/',
            'facility/gallery/',
            'fasilitas/',
            'ekstrakurikuler/',
            'extracurricular/',
            'extracurricular/gallery/',
            'achievement/',
            'prestasi/',
            'albums/',
            'albums/medium/',
            'albums/large/',
            'albums/thumbnail/',
            'gallery/',
            'banners/',
            'content/',
            'links/',
            'perpustakaan/',
            'background/',
            'backgrounds/',
            'backrgound/',
            'artikel/',
            'pengumuman/',
            'users/',
            'siswa/',
            'jurnal/',
            'absensi/',
            'ppdb/',
            'images/lightbox/',
            'images/placeholders/',
        ];

        foreach ($subfolders as $sub) {
            $rel = 'uploads/' . $sub . $filename;
            if (file_exists(public_path($rel))) {
                return asset($rel);
            }
        }

        // Contextual fallbacks
        if (str_contains($filename, 'logo') || $filename === '1789480049_92e19bc5d04b734d2482.png') {
            if (file_exists(public_path('uploads/images/logo.png'))) {
                return asset('uploads/images/logo.png');
            }
            return asset('assets/images/logo/logo-icon.svg');
        }

        if (str_contains($filename, 'background') || $filename === '1779238890_6a5f9f5de8f9016aab49.png') {
            if (file_exists(public_path('uploads/background/1779238890_6a5f9f5de8f9016aab49.png'))) {
                return asset('uploads/background/1779238890_6a5f9f5de8f9016aab49.png');
            }
        }

        // Fallback to default if provided
        if (! empty($default)) {
            return upload_url($default);
        }

        // If file starts with a subfolder without 'uploads/' prefix (e.g. 'sambutan/xxx.png')
        if (file_exists(public_path('uploads/' . $cleanPath))) {
            return asset('uploads/' . $cleanPath);
        }

        return asset($cleanPath);
    }
}

if (! function_exists('gallery_image_url')) {
    function gallery_image_url($file, $size = 'large', $default = 'uploads/images/no-cover.jpg')
    {
        $cleanFile = trim((string) $file, "/ \t\n\r\0\x0B");

        if ($cleanFile === '' || $cleanFile === 'uploads/albums' || $cleanFile === 'uploads/albums/') {
            return asset($default);
        }

        if (str_starts_with($cleanFile, 'http://') || str_starts_with($cleanFile, 'https://')) {
            return $cleanFile;
        }

        // Clean out path prefixes if present
        $cleanFile = preg_replace('#^uploads/(albums/(large|medium|thumbnail)/|gallery/|albums/)?#i', '', $cleanFile);
        $cleanFile = trim($cleanFile, "/ \t\n\r\0\x0B");

        if ($cleanFile === '') {
            return asset($default);
        }

        $candidates = [
            'uploads/albums/' . $size . '/' . $cleanFile,
            'uploads/albums/large/' . $cleanFile,
            'uploads/albums/' . $cleanFile,
            'uploads/gallery/' . $cleanFile,
            'uploads/albums/medium/' . $cleanFile,
            'uploads/albums/thumbnail/' . $cleanFile,
        ];

        foreach ($candidates as $cand) {
            $fullPath = public_path($cand);
            if (file_exists($fullPath) && !is_dir($fullPath)) {
                return asset($cand);
            }
        }

        $defaultPath = public_path($default);
        if (file_exists($defaultPath) && !is_dir($defaultPath)) {
            return asset($default);
        }

        return asset('uploads/images/no-cover.jpg');
    }
}

if (! function_exists('album_cover_url')) {
    function album_cover_url($album, $size = 'medium', $default = 'uploads/images/no-cover.jpg')
    {
        $album = (array) $album;
        $cover = trim((string) ($album['cover'] ?? ''));

        if ($cover !== '' && $cover !== 'uploads/albums' && $cover !== 'uploads/albums/') {
            $url = gallery_image_url($cover, $size, $default);
            if (!str_ends_with($url, '/uploads/albums') && !str_ends_with($url, '/uploads/albums/')) {
                return $url;
            }
        }

        // Fallback: Query first active item in gallery_items
        if (!empty($album['id']) && Schema::hasTable('gallery_items')) {
            try {
                $firstItem = DB::table('gallery_items')
                    ->where('album_id', $album['id'])
                    ->where('status', 'Active')
                    ->first();

                if ($firstItem) {
                    if (!empty($firstItem->thumbnail)) {
                        return $firstItem->thumbnail;
                    }
                    if (!empty($firstItem->file_url)) {
                        $videoUrl = $firstItem->file_url;
                        if (function_exists('getYouTubeId')) {
                            $ytId = getYouTubeId($videoUrl);
                            if ($ytId) {
                                return 'https://img.youtube.com/vi/' . $ytId . '/hqdefault.jpg';
                            }
                        }
                        return gallery_image_url($videoUrl, $size, $default);
                    }
                }
            } catch (\Throwable $e) {}
        }

        return asset($default);
    }
}

if (! function_exists('asset_url')) {
    function asset_url(string $path = ''): string
    {
        $cleanPath = ltrim($path, '/');

        return asset($cleanPath);
    }
}

if (! function_exists('assets_url')) {
    function assets_url(string $path = ''): string
    {
        return asset_url($path);
    }
}

if (! function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        return url(ltrim($path, '/'));
    }
}

if (! function_exists('current_url')) {
    function current_url(): string
    {
        return url()->current();
    }
}

if (! function_exists('uri_string')) {
    function uri_string(): string
    {
        return trim(request()->path(), '/');
    }
}

if (! function_exists('school_background')) {
    function school_background($default = 'uploads/background/background.png')
    {
        $school = school_setting();
        if (! empty($school['background'])) {
            return upload_url('uploads/background/'.$school['background'], $default);
        }

        return upload_url($default);
    }
}

if (! function_exists('school_favicon')) {
    function school_favicon($default = 'uploads/images/favicon.png')
    {
        $school = school_setting();
        if (! empty($school['favicon']) && file_exists(public_path('uploads/school/'.$school['favicon']))) {
            return upload_url('uploads/school/'.$school['favicon'], $default);
        }
        if (file_exists(public_path('uploads/images/favicon.png'))) {
            return asset('uploads/images/favicon.png');
        }
        if (file_exists(public_path('favicon.ico'))) {
            return asset('favicon.ico');
        }

        return upload_url($default);
    }
}

if (! function_exists('school_logo')) {
    function school_logo($default = 'uploads/images/logo.png')
    {
        $school = school_setting();
        if (! empty($school['logo']) && file_exists(public_path('uploads/school/'.$school['logo']))) {
            return upload_url('uploads/school/'.$school['logo'], $default);
        }
        if (file_exists(public_path('uploads/images/logo.png'))) {
            return asset('uploads/images/logo.png');
        }
        if (file_exists(public_path('assets/frontend/images/logo.png'))) {
            return asset('assets/frontend/images/logo.png');
        }

        return upload_url($default);
    }
}

if (! function_exists('get_upload_path')) {
    function get_upload_path($path = '')
    {
        return public_path(ltrim($path, '/'));
    }
}

if (! function_exists('is_siswa_kelas_xii')) {
    function is_siswa_kelas_xii($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (! $user || ! \Illuminate\Support\Facades\Schema::hasTable('siswa')) {
            return false;
        }

        $activeYearId = \Illuminate\Support\Facades\Schema::hasTable('school_years')
            ? \Illuminate\Support\Facades\DB::table('school_years')->where('status', 'Active')->value('id')
            : null;
        $hasSyCol = \Illuminate\Support\Facades\Schema::hasColumn('siswa', 'school_year_id');

        $selectCols = ['siswa.id', 'siswa.nisn', 'siswa.nipd', 'siswa.rombel_saat_ini', 'kelas.tingkat', 'kelas.nama as nama_kelas'];
        if ($hasSyCol) {
            $selectCols[] = 'siswa.school_year_id';
        }

        $record = null;

        // 1. Primary link: users.id_siswa (with active-year NISN/NIPD bridge for promoted students)
        if (! empty($user->id_siswa)) {
            $linked = \Illuminate\Support\Facades\DB::table('siswa')
                ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                ->where('siswa.id', $user->id_siswa)
                ->select($selectCols)
                ->first();

            if ($linked) {
                if ($activeYearId && $hasSyCol && (int) ($linked->school_year_id ?? 0) !== (int) $activeYearId) {
                    $nisn = trim((string) ($linked->nisn ?? ''));
                    $nipd = trim((string) ($linked->nipd ?? ''));
                    if ($nisn !== '' || $nipd !== '') {
                        $activeMatch = \Illuminate\Support\Facades\DB::table('siswa')
                            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                            ->where('siswa.school_year_id', $activeYearId)
                            ->where(function ($q) use ($nisn, $nipd) {
                                if ($nisn !== '') {
                                    $q->where('siswa.nisn', $nisn);
                                }
                                if ($nipd !== '') {
                                    if ($nisn !== '') {
                                        $q->orWhere('siswa.nipd', $nipd);
                                    } else {
                                        $q->where('siswa.nipd', $nipd);
                                    }
                                }
                            })
                            ->orderByDesc('siswa.id')
                            ->select($selectCols)
                            ->first();
                        if ($activeMatch) {
                            $linked = $activeMatch;
                        }
                    }
                }
                $record = $linked;
            }
        }

        // 2. Fallback: siswa.user_id / username / email
        if (! $record) {
            $hasUserIdCol = \Illuminate\Support\Facades\Schema::hasColumn('siswa', 'user_id');
            $uname = ! empty($user->username) ? trim((string) $user->username) : '';
            $uemail = ! empty($user->email) ? trim((string) $user->email) : '';

            if ($hasUserIdCol || $uname !== '' || $uemail !== '') {
                $baseQuery = \Illuminate\Support\Facades\DB::table('siswa')
                    ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                    ->select($selectCols)
                    ->where(function ($q) use ($user, $hasUserIdCol, $uname, $uemail) {
                        $started = false;
                        if ($hasUserIdCol) {
                            $q->where('siswa.user_id', $user->id);
                            $started = true;
                        }
                        if ($uname !== '') {
                            if ($started) {
                                $q->orWhere('siswa.nisn', $uname)->orWhere('siswa.nipd', $uname);
                            } else {
                                $q->where('siswa.nisn', $uname)->orWhere('siswa.nipd', $uname);
                                $started = true;
                            }
                        }
                        if ($uemail !== '') {
                            if ($started) {
                                $q->orWhere('siswa.email', $uemail);
                            } else {
                                $q->where('siswa.email', $uemail);
                            }
                        }
                    });

                if ($activeYearId && $hasSyCol) {
                    $record = (clone $baseQuery)->where('siswa.school_year_id', $activeYearId)->orderByDesc('siswa.id')->first();
                }
                if (! $record) {
                    $record = $baseQuery->orderByDesc('siswa.id')->first();
                }
            }
        }

        if (! $record) {
            return false;
        }

        $tingkat = strtoupper(trim((string) ($record->tingkat ?? '')));
        $namaKelas = strtoupper(trim((string) ($record->nama_kelas ?? $record->rombel_saat_ini ?? '')));

        if (in_array($tingkat, ['XII', '12'], true)) {
            return true;
        }

        return (bool) preg_match('/^(XII|12)(\b|\s|-|_|$)/i', $namaKelas);
    }
}

if (! function_exists('person_avatar')) {
    function person_avatar(?string $photo = null, ?string $gender = null, string $folder = 'siswa'): string
    {
        $clean = trim((string) $photo);
        if ($clean !== '' && !in_array(strtolower(basename($clean)), ['default.png', 'default.jpg', 'default-profile.png', 'no-image.jpg'], true)) {
            if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
                return $clean;
            }
            $rel = ltrim($clean, '/');
            $candidates = [
                $rel,
                'uploads/' . trim($folder, '/') . '/' . basename($rel),
                'uploads/gtk/' . basename($rel),
                'uploads/siswa/' . basename($rel),
                'uploads/users/' . basename($rel),
                'uploads/' . basename($rel),
            ];
            foreach ($candidates as $cand) {
                $fullPath = public_path($cand);
                if (file_exists($fullPath)) {
                    $ver = @filemtime($fullPath) ?: '';
                    return asset($cand) . ($ver ? '?v=' . $ver : '');
                }
            }
        }

        $g = strtoupper(trim((string) $gender));
        $isFemale = in_array($g, ['P', 'PEREMPUAN', 'F', 'FEMALE', 'WANITA', 'W'], true);
        $folderLower = strtolower(trim($folder, "/ \t\n\r\0\x0B"));
        $isGuru = in_array($folderLower, ['gtk', 'guru', 'staff', 'ptk', 'admin', 'users', 'user', 'sambutan'], true);

        if ($isGuru) {
            $fallback = $isFemale
                ? 'assets/images/avatars/avatar-guru-perempuan-fixed.webp'
                : 'assets/images/avatars/avatar-guru-laki-laki-fixed.webp';
        } else {
            $fallback = $isFemale
                ? 'assets/images/avatars/avatar-siswi-sma-perempuan-fixed.webp'
                : 'assets/images/avatars/avatar-siswa-sma-laki-laki-fixed.webp';
        }

        if (file_exists(public_path($fallback))) {
            return asset($fallback);
        }

        return asset($isFemale ? 'assets/images/avatars/female.svg' : 'assets/images/avatars/male.svg');
    }
}

if (! function_exists('getInitials')) {
    function getInitials($name)
    {
        if (! $name) {
            return '-';
        }
        $words = explode(' ', trim($name));
        $initials = '';
        foreach ($words as $w) {
            $initials .= mb_substr($w, 0, 1);
        }

        return strtoupper(substr($initials, 0, 3));
    }
}

if (! function_exists('getYouTubeId')) {
    function getYouTubeId($url)
    {
        $url = trim((string) ($url ?? ''));
        if ($url === '') {
            return '';
        }

        $video_id = '';
        if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $match)) {
            $video_id = $match[1];
        } elseif (preg_match('/\/(?:shorts|live)\/([a-zA-Z0-9_-]{11})/', $url, $match)) {
            $video_id = $match[1];
        }

        return $video_id;
    }
}

if (! function_exists('clean_plain_text')) {
    function clean_plain_text($value): string
    {
        $text = (string) ($value ?? '');
        if ($text === '') {
            return '';
        }
        $text = preg_replace('/<\s*br\s*\/?>/i', ' ', $text);
        $text = preg_replace('/<\/\s*(p|div|li|h[1-6]|tr)\s*>/i', ' ', $text);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xC2\xA0", ' ', $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\s*\r?\n\s*/', "\n", $text);

        return trim($text);
    }
}

if (! function_exists('esc')) {
    function esc($data, $context = 'html')
    {
        if (is_array($data)) {
            return array_map('esc', $data);
        }

        return htmlspecialchars((string) ($data ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (! function_exists('format_tanggal_indo')) {
    function format_tanggal_indo($date = null, $with_time = false)
    {
        if (empty($date)) {
            return '-';
        }
        if ($date instanceof \DateTimeInterface) {
            $timestamp = $date->getTimestamp();
        } else {
            $timestamp = is_numeric($date) ? (int) $date : strtotime((string) $date);
        }

        if (! $timestamp) {
            return '-';
        }

        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        $d = date('j', $timestamp);
        $m = $bulan[(int) date('n', $timestamp)] ?? '';
        $y = date('Y', $timestamp);

        $result = "$d $m $y";
        if ($with_time) {
            $result .= ' '.date('H:i', $timestamp);
        }

        return $result;
    }
}

if (! function_exists('format_bulan_pendek_indo')) {
    function format_bulan_pendek_indo($date = null)
    {
        if (empty($date)) {
            return '-';
        }
        if ($date instanceof \DateTimeInterface) {
            $timestamp = $date->getTimestamp();
        } else {
            $timestamp = is_numeric($date) ? (int) $date : strtotime((string) $date);
        }

        if (! $timestamp) {
            return '-';
        }

        $bulanPendek = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        return $bulanPendek[(int) date('n', $timestamp)] ?? date('M', $timestamp);
    }
}

if (! function_exists('formatTanggalIndonesia')) {
    function formatTanggalIndonesia($date = null)
    {
        if (empty($date)) {
            $date = date('Y-m-d');
        }
        $timestamp = is_numeric($date) ? $date : strtotime($date);
        $hari = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
        ];
        $h = $hari[date('l', $timestamp)] ?? '';

        return $h ? "$h, ".format_tanggal_indo($timestamp) : format_tanggal_indo($timestamp);
    }
}

if (! function_exists('tanggal_indo')) {
    function tanggal_indo($date = null)
    {
        return format_tanggal_indo($date);
    }
}

if (! function_exists('format_tanggal_pendek_indo')) {
    function format_tanggal_pendek_indo($date = null, $with_time = false)
    {
        if (empty($date) || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') {
            return '-';
        }
        $timestamp = $date instanceof \DateTimeInterface
            ? $date->getTimestamp()
            : (is_numeric($date) ? (int) $date : strtotime((string) $date));
        if (! $timestamp) {
            return '-';
        }

        $result = date('j', $timestamp) . ' ' . format_bulan_pendek_indo($timestamp) . ' ' . date('Y', $timestamp);
        if ($with_time) {
            $result .= ' ' . date('H:i', $timestamp);
        }

        return $result;
    }
}

if (! function_exists('format_bulan_tahun_indo')) {
    function format_bulan_tahun_indo($ym = null)
    {
        if (empty($ym)) {
            return '-';
        }
        $str = trim((string) $ym);
        if (preg_match('/^\d{4}-\d{2}$/', $str)) {
            $str .= '-01';
        }
        $timestamp = is_numeric($ym) ? (int) $ym : strtotime($str);
        if (! $timestamp) {
            return $ym;
        }
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        return ($bulan[(int) date('n', $timestamp)] ?? '') . ' ' . date('Y', $timestamp);
    }
}

if (! function_exists('helper')) {
    function helper($helpers)
    {
        return true;
    }
}

if (! function_exists('get_cookie')) {
    function get_cookie($name)
    {
        return request()->cookie($name);
    }
}

if (! function_exists('set_cookie')) {
    function set_cookie($name, $value, $expire = 0)
    {
        cookie()->queue($name, $value, $expire > 0 ? (int) ($expire / 60) : 60);
    }
}

if (! function_exists('delete_cookie')) {
    function delete_cookie($name)
    {
        cookie()->queue(cookie()->forget($name));
    }
}

if (! function_exists('csrf_hash')) {
    function csrf_hash()
    {
        return csrf_token();
    }
}

if (! function_exists('csrf_header')) {
    function csrf_header()
    {
        return 'X-CSRF-TOKEN';
    }
}

if (! function_exists('normalize_role_slug')) {
    function normalize_role_slug(?string $slug): string
    {
        if (! $slug) {
            return '';
        }

        return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $slug), '-'));
    }
}

if (! function_exists('getTahunAjaranAktif')) {
    function getTahunAjaranAktif()
    {
        if (Schema::hasTable('school_years')) {
            $ta = DB::table('school_years')->where('status', 'Active')->first();
            if ($ta) {
                return [
                    'id' => $ta->id,
                    'year' => $ta->name ?? $ta->year ?? '',
                    'semester' => $ta->semester ?? '1',
                ];
            }
        }

        return null;
    }
}

if (! function_exists('getAllTahunAjaran')) {
    function getAllTahunAjaran()
    {
        if (Schema::hasTable('school_years')) {
            return DB::table('school_years')
                ->orderBy('id', 'DESC')
                ->get()
                ->map(fn ($r) => [
                    'id' => $r->id,
                    'year' => $r->name ?? $r->year ?? '',
                    'semester' => $r->semester ?? '1',
                ])
                ->toArray();
        }

        return [];
    }
}

if (! function_exists('formatTanggalJamIndonesia')) {
    function formatTanggalJamIndonesia($date = null)
    {
        return format_tanggal_indo($date, true);
    }
}
