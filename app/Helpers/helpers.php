<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

if (!function_exists("get_global_school_data")) {
    function get_global_school_data() {
        $school = Schema::hasTable("school_identity") 
            ? (array) DB::table("school_identity")->first() 
            : [];

        $settings = [];
        if (Schema::hasTable("settings")) {
            try {
                $valCol = Schema::hasColumn('settings', 'setting_value') ? 'setting_value' : (Schema::hasColumn('settings', 'value') ? 'value' : 'val');
                $keyCol = Schema::hasColumn('settings', 'setting_key') ? 'setting_key' : 'key';
                $settings = DB::table("settings")->pluck($valCol, $keyCol)->toArray();
            } catch (\Throwable $e) {
                $settings = [];
            }
        }

        $frontend_menus = Schema::hasTable("frontend_menus") 
            ? DB::table("frontend_menus")->where("status", "Active")->orderBy("order_index", "ASC")->get()->map(fn($r) => (array) $r)->toArray() 
            : [];

        return [
            "school" => $school,
            "settings" => $settings,
            "frontend_menus" => $frontend_menus,
        ];
    }
}

// ==============================================================
// WHATSAPP GATEWAY (FONNTE) HELPERS
// ==============================================================

if (!function_exists('send_whatsapp')) {
    /**
     * Kirim pesan WhatsApp melalui Fonnte Gateway
     *
     * @param string $to Nomor tujuan (08... atau 628...)
     * @param string $message Isi pesan
     * @param string|null $tokenOverride Token override opsional
     * @return array
     */
    function send_whatsapp($to, $message, $tokenOverride = null) {
        $fonnte = app(\App\Services\FonnteService::class);
        return $fonnte->sendMessage($to, $message, $tokenOverride);
    }
}

if (!function_exists('send_wa')) {
    /**
     * Alias kirim WhatsApp
     */
    function send_wa($to, $message, $tokenOverride = null) {
        return send_whatsapp($to, $message, $tokenOverride);
    }
}

// ==============================================================
// ACTIVITY LOG HELPER
// ==============================================================

if (!function_exists('log_activity')) {
    /**
     * Catat aktivitas pengguna ke database activity_logs
     *
     * @param string $action Nama aksi
     * @param string|array|null $description Keterangan detail aksi
     */
    function log_activity($action, $description = null) {
        try {
            if (Schema::hasTable('activity_logs')) {
                $userId = null;
                $role = null;

                if (auth()->check()) {
                    $user = auth()->user();
                    $userId = $user->id;
                    $role = $user->role ?? 'user';
                } elseif (session()->has('user')) {
                    $sessUser = session('user');
                    $userId = is_array($sessUser) ? ($sessUser['id'] ?? null) : ($sessUser->id ?? null);
                    $role = is_array($sessUser) ? ($sessUser['role'] ?? null) : ($sessUser->role ?? null);
                } elseif (session()->has('id')) {
                    $userId = session('id');
                    $role = session('role') ?? 'guest';
                }

                DB::table('activity_logs')->insert([
                    'user_id' => $userId,
                    'role' => $role ?? 'guest',
                    'action' => $action,
                    'description' => is_array($description) ? json_encode($description, JSON_UNESCAPED_UNICODE) : (string) $description,
                    'ip_address' => request()->ip() ?? '127.0.0.1',
                    'created_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('log_activity failed: ' . $e->getMessage());
        }
    }
}

// ==============================================================
// TAHUN AJARAN FORMATTED & CHECKERS
// ==============================================================

if (!function_exists('getTahunAjaranAktifFormatted')) {
    /**
     * Mendapatkan tahun ajaran aktif dengan format label
     * Format: "2024/2025 - Semester 1 (Aktif)"
     */
    function getTahunAjaranAktifFormatted() {
        $tahun = function_exists('getTahunAjaranAktif') ? getTahunAjaranAktif() : null;
        if ($tahun) {
            return ($tahun['year'] ?? '') . ' - Semester ' . ($tahun['semester'] ?? '1');
        }
        return 'Belum ada tahun ajaran aktif';
    }
}

if (!function_exists('isTahunAjaranAktif')) {
    /**
     * Memeriksa apakah ada tahun ajaran yang sedang aktif
     */
    function isTahunAjaranAktif(): bool {
        return function_exists('getTahunAjaranAktif') && getTahunAjaranAktif() !== null;
    }
}

// ==============================================================
// FORMAT WAKTU & BULAN INDONESIA
// ==============================================================

if (!function_exists('formatJamIndonesia')) {
    /**
     * Format jam ke standar "HH:MM:SS"
     */
    function formatJamIndonesia($time = null): string {
        if ($time === null) {
            return date('H:i:s');
        }
        return date('H:i:s', strtotime($time));
    }
}

if (!function_exists('get_bulan_indo_short')) {
    /**
     * Nama bulan singkat dalam Bahasa Indonesia (Jan, Feb, Mar, dll)
     */
    function get_bulan_indo_short($date): string {
        $bulanShort = [
            '01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr',
            '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu',
            '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'
        ];
        $timestamp = is_numeric($date) ? (int)$date : strtotime((string)$date);
        if (!$timestamp) return '';
        $m = date('m', $timestamp);
        return $bulanShort[$m] ?? '';
    }
}

if (!function_exists('format_rupiah')) {
    /**
     * Format angka ke rupiah "Rp 100.000"
     */
    function format_rupiah($nominal, $withPrefix = true): string {
        $formatted = number_format((float) ($nominal ?? 0), 0, ',', '.');
        return $withPrefix ? 'Rp ' . $formatted : $formatted;
    }
}

if (!function_exists('hasSection')) {
    /**
     * Helper hasSection untuk template compatibility
     */
    function hasSection($name): bool {
        return \Illuminate\Support\Facades\View::hasSection($name);
    }
}

if (!function_exists('official_school_year')) {
    function official_school_year(): ?object {
        static $cached = false;
        static $official = null;
        if ($cached) {
            return $official;
        }
        $cached = true;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('school_years')) {
                $official = \Illuminate\Support\Facades\DB::table('school_years')
                    ->where('status', 'Active')
                    ->first()
                    ?? \Illuminate\Support\Facades\DB::table('school_years')
                        ->orderByDesc('id')
                        ->first();
            }
        } catch (\Throwable) {
            $official = null;
        }
        return $official;
    }
}

if (!function_exists('active_school_year')) {
    function active_school_year(): ?object {
        $official = official_school_year();
        try {
            $user = auth()->user();
            $currentRole = strtolower((string) session('current_role', $user?->role ?? ''));
            $isSiswa = ($user && strtolower((string) $user->role) === 'siswa') || $currentRole === 'siswa';

            $sessionId = !$isSiswa ? session('active_tahun_ajaran_id') : null;
            if ($sessionId && \Illuminate\Support\Facades\Schema::hasTable('school_years')) {
                $selected = \Illuminate\Support\Facades\DB::table('school_years')
                    ->where('id', (int) $sessionId)
                    ->first();
                if ($selected) {
                    return $selected;
                }
            }
        } catch (\Throwable) {
        }
        return $official;
    }
}

if (!function_exists('is_archive_school_year')) {
    function is_archive_school_year(): bool {
        $official = official_school_year();
        $viewed = active_school_year();
        return $official && $viewed && ((int) $official->id !== (int) $viewed->id);
    }
}

if (!function_exists('unlocked_archive_year_ids')) {
    function unlocked_archive_year_ids(): array {
        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                return [];
            }
            $raw = \Illuminate\Support\Facades\DB::table('settings')
                ->where('setting_key', 'unlocked_archive_year_ids')
                ->value('value');
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            return is_array($decoded) ? array_values(array_unique(array_map('intval', $decoded))) : [];
        } catch (\Throwable) {
            return [];
        }
    }
}

if (!function_exists('is_school_year_unlocked')) {
    function is_school_year_unlocked(int $yearId): bool {
        return in_array($yearId, unlocked_archive_year_ids(), true);
    }
}

if (!function_exists('is_archive_year_locked')) {
    function is_archive_year_locked(): bool {
        if (!is_archive_school_year()) {
            return false;
        }
        $viewed = active_school_year();
        if (!$viewed) {
            return false;
        }
        return !is_school_year_unlocked((int) $viewed->id);
    }
}

if (!function_exists('sanitize_rich_note')) {
    function sanitize_rich_note(?string $html): string {
        if ($html === null || trim($html) === '') {
            return '';
        }
        $clean = strip_tags($html, '<p><br><b><strong><i><em><u><ul><ol><li>');
        $clean = (string) preg_replace('/<(p|br|b|strong|i|em|u|ul|ol|li)\b[^>]*>/i', '<$1>', $clean);
        return trim($clean);
    }
}

if (!function_exists('render_rich_note')) {
    function render_rich_note(?string $raw): string {
        $clean = sanitize_rich_note($raw);
        if ($clean === '') {
            return '';
        }
        if (!preg_match('/<(p|br|ul|ol|li|b|strong|i|em|u)>/i', $clean)) {
            return nl2br(e($clean));
        }
        return $clean;
    }
}

if (!function_exists('is_native_mobile_app')) {
    /**
     * Detects whether the current HTTP request originates from the native Android/iOS APK
     * (including older WebView builds that send `X-Requested-With: com.smanbenlutu.*`)
     * or an installed standalone mobile app session.
     */
    function is_native_mobile_app(?\Illuminate\Http\Request $request = null): bool {
        $req = $request ?? request();
        if (!$req) {
            return false;
        }
        $ua = (string) $req->userAgent();
        if (str_contains($ua, 'SMANBenlutuApp') || str_contains($ua, 'SMANBenlutuIOS')) {
            return true;
        }
        $xrw = strtolower(trim((string) $req->header('X-Requested-With', '')));
        if ($xrw !== '' && (str_starts_with($xrw, 'com.smanbenlutu') || str_contains($xrw, 'smanbenlutu'))) {
            return true;
        }
        if ((string) $req->cookie('smanben_native_app', '') === '1') {
            return true;
        }
        return false;
    }
}

if (!function_exists('is_strict_native_apk')) {
    /**
     * Strict native Android/iOS APK check (ignores cookie spoofing) for APK-only enforcement.
     */
    function is_strict_native_apk(?\Illuminate\Http\Request $request = null): bool {
        $req = $request ?? request();
        if (!$req) {
            return false;
        }
        $ua = (string) $req->userAgent();
        if (str_contains($ua, 'SMANBenlutuApp') || str_contains($ua, 'SMANBenlutuIOS')) {
            return true;
        }
        $xrw = strtolower(trim((string) $req->header('X-Requested-With', '')));
        if ($xrw !== '' && (str_starts_with($xrw, 'com.smanbenlutu') || str_contains($xrw, 'smanbenlutu'))) {
            return true;
        }
        return false;
    }
}

if (!function_exists('is_chat_enabled')) {
    /**
     * Checks whether the internal school Chat feature is enabled by Admin in settings (`chat_enabled`).
     * Defaults to true when not yet configured.
     */
    function is_chat_enabled(): bool {
        try {
            return \Illuminate\Support\Facades\Cache::remember('app_chat_enabled', 300, function () {
                if (!\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                    return true;
                }
                $valCol = \Illuminate\Support\Facades\Schema::hasColumn('settings', 'value') ? 'value' : 'setting_value';
                $keyCol = \Illuminate\Support\Facades\Schema::hasColumn('settings', 'setting_key') ? 'setting_key' : 'key';
                $raw = \Illuminate\Support\Facades\DB::table('settings')->where($keyCol, 'chat_enabled')->value($valCol);
                if ($raw === null) {
                    return true;
                }
                return in_array(strtolower(trim((string) $raw)), ['1', 'true', 'yes', 'aktif', 'active', 'on'], true);
            });
        } catch (\Throwable) {
            return true;
        }
    }
}
