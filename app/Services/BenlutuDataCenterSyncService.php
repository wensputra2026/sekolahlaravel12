<?php

namespace App\Services;

use App\Models\Gtk;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Production-safe Pull Client for BENLUTU DATA CENTER REST API v1 (?mode=full).
 *
 * Guarantees:
 * - Zero schema changes required (stores encrypted credentials in existing `settings` table with .env fallback).
 * - Strictly non-destructive upserts: never deletes existing records, never overwrites uploaded photos/PDFs,
 *   user accounts/passwords, face descriptors, QR tokens, visi/misi, or non-empty local overrides with null/empty values.
 * - Supports full `dry_run` preview inside a rolled-back DB transaction before committing on production.
 */
class BenlutuDataCenterSyncService
{
    public const VALID_ENTITIES = ['school', 'subjects', 'gtk', 'sso_gtk', 'rombels', 'siswa', 'guru_wali', 'ekstrakurikuler', 'alumni', 'sarpras'];

    /** @var array<int, array<int, array<string, mixed>>> Buffered teaching_assignments keyed by local gtk_id */
    private array $pendingTeachingAssignments = [];

    /**
     * Resolve effective BDC API configuration (DB `settings` overrides `.env` / `config/services.php`).
     */
    public function getConfig(): array
    {
        $dbSettings = Schema::hasTable('settings')
            ? DB::table('settings')
                ->whereIn('setting_key', [
                    'bdc_api_url',
                    'bdc_api_token_enc',
                    'bdc_api_timeout',
                    'bdc_api_verify_ssl',
                    'bdc_last_sync_at',
                    'bdc_last_sync_summary',
                ])
                ->pluck('value', 'setting_key')
                ->toArray()
            : [];

        $envUrl = rtrim((string) config('services.benlutu_data_center.url', ''), '/');
        $envToken = (string) config('services.benlutu_data_center.token', '');

        $dbUrl = rtrim(trim((string) ($dbSettings['bdc_api_url'] ?? '')), '/');
        $dbToken = '';
        if (!empty($dbSettings['bdc_api_token_enc'])) {
            try {
                $dbToken = (string) Crypt::decryptString((string) $dbSettings['bdc_api_token_enc']);
            } catch (\Throwable) {
                $dbToken = '';
            }
        }

        $url = $dbUrl !== '' ? $dbUrl : $envUrl;
        $token = $dbToken !== '' ? $dbToken : $envToken;
        $source = ($dbUrl !== '' || $dbToken !== '') ? 'database' : (($envUrl !== '' || $envToken !== '') ? 'env' : 'unconfigured');

        $timeout = (int) ($dbSettings['bdc_api_timeout'] ?? config('services.benlutu_data_center.timeout', 30));
        $timeout = max(5, min(180, $timeout));

        $verifySsl = array_key_exists('bdc_api_verify_ssl', $dbSettings)
            ? filter_var($dbSettings['bdc_api_verify_ssl'], FILTER_VALIDATE_BOOL)
            : (bool) config('services.benlutu_data_center.verify_ssl', true);

        $lastSummary = null;
        if (!empty($dbSettings['bdc_last_sync_summary'])) {
            $decoded = json_decode((string) $dbSettings['bdc_last_sync_summary'], true);
            if (is_array($decoded)) {
                $lastSummary = $decoded;
            }
        }

        return [
            'url'               => $url,
            'token'             => $token,
            'has_token'         => $token !== '',
            'token_masked'      => $token !== '' ? (substr($token, 0, 12) . '••••••••' . substr($token, -4)) : '',
            'timeout'           => $timeout,
            'verify_ssl'        => $verifySsl,
            'source'            => $source,
            'last_sync_at'      => $dbSettings['bdc_last_sync_at'] ?? null,
            'last_sync_summary' => $lastSummary,
        ];
    }

    /**
     * Persist BDC API settings into existing `settings` table (token stored encrypted via Laravel Crypt).
     */
    public function saveConfig(string $url, ?string $plainToken = null, int $timeout = 30, bool $verifySsl = true): void
    {
        if (!Schema::hasTable('settings')) {
            throw new \RuntimeException('Tabel settings tidak ditemukan pada database.');
        }

        $cleanUrl = $this->normalizeApiUrl($url);
        if ($cleanUrl !== '' && !preg_match('#^https?://#i', $cleanUrl)) {
            throw new \InvalidArgumentException('URL API BENLUTU DATA CENTER harus diawali http:// atau https://');
        }

        $tok = trim((string) ($plainToken ?? ''));
        if ($tok !== '' && preg_match('#^https?://#i', $tok)) {
            throw new \InvalidArgumentException('Bearer Token tidak boleh berupa URL. Salin token bdc_... dari menu Manajemen API di BENLUTU DATA CENTER.');
        }

        $this->upsertSetting('bdc_api_url', $cleanUrl);
        $this->upsertSetting('bdc_api_timeout', (string) max(5, min(180, $timeout)));
        $this->upsertSetting('bdc_api_verify_ssl', $verifySsl ? '1' : '0');

        if ($tok !== '') {
            $this->upsertSetting('bdc_api_token_enc', Crypt::encryptString($tok));
        }
    }

    private function normalizeApiUrl(string $url): string
    {
        $cleanUrl = rtrim(trim($url), '/');
        if ($cleanUrl === '') {
            return '';
        }
        $cleanUrl = (string) preg_replace('#/(?:api-management|dashboard|login|imports|dapodik)(?:/api/v1)?$#i', '', $cleanUrl);
        $cleanUrl = rtrim($cleanUrl, '/');
        if (!str_ends_with(strtolower($cleanUrl), '/api/v1')) {
            $cleanUrl .= '/api/v1';
        }
        return $cleanUrl;
    }

    /**
     * Test connectivity & verify Bearer token permissions (full mode + sarpras scope).
     */
    public function testConnection(?string $overrideUrl = null, ?string $overrideToken = null): array
    {
        $cfg = $this->getConfig();
        $url = $this->normalizeApiUrl((string) ($overrideUrl ?: $cfg['url']));
        $token = trim((string) ($overrideToken ?: $cfg['token']));

        if ($url === '' || $token === '') {
            return [
                'ok'      => false,
                'message' => 'URL API dan Bearer Token belum dikonfigurasi.',
            ];
        }
        if (preg_match('#^https?://#i', $token)) {
            return [
                'ok'      => false,
                'message' => 'Bearer Token yang tersimpan berisi URL (bukan token bdc_...). Klik "Ganti Token", lalu tempel token bdc_... dari menu Manajemen API BENLUTU DATA CENTER.',
            ];
        }

        $started = microtime(true);
        try {
            $res = $this->httpClient($url, $token, $cfg['timeout'], $cfg['verify_ssl'])
                ->get('/school', ['mode' => 'full']);

            $ms = (int) round((microtime(true) - $started) * 1000);

            if (!$res->successful()) {
                $body = $res->json();
                $errMsg = is_array($body) && !empty($body['message']) ? (string) $body['message'] : ('HTTP ' . $res->status());
                if ($res->status() === 403 && is_array($body) && ($body['error'] ?? '') === 'FORBIDDEN_FULL_MODE') {
                    $errMsg = 'Token ini hanya memiliki akses Mode Ringkas (CBT). Terbitkan token baru dengan "Preset: Lengkap (Website Sekolah)" di BENLUTU DATA CENTER.';
                }
                return [
                    'ok'          => false,
                    'http_status' => $res->status(),
                    'duration_ms' => $ms,
                    'message'     => $errMsg,
                ];
            }

            $json = $res->json();
            $school = $json['data'] ?? [];
            $dataMode = (string) ($json['data_mode'] ?? 'basic');

            // Also verify Sarpras access
            $sarprasOk = false;
            $sarprasCounts = null;
            try {
                $spRes = $this->httpClient($url, $token, $cfg['timeout'], $cfg['verify_ssl'])->get('/sarpras', ['per_page' => 1]);
                if ($spRes->successful()) {
                    $sarprasOk = true;
                    $sarprasCounts = $spRes->json('summary');
                }
            } catch (\Throwable) {
            }

            // Also verify SSO / User Login GTK access (scope: sso:gtk)
            $ssoGtkOk = false;
            $ssoGtkTotal = 0;
            try {
                $ssoRes = $this->httpClient($url, $token, $cfg['timeout'], $cfg['verify_ssl'])->get('/sso/gtk', ['per_page' => 1]);
                if ($ssoRes->successful()) {
                    $ssoGtkOk = true;
                    $ssoGtkTotal = (int) ($ssoRes->json('meta.total') ?? 0);
                }
            } catch (\Throwable) {
            }

            return [
                'ok'            => true,
                'http_status'   => $res->status(),
                'duration_ms'   => $ms,
                'data_mode'     => $dataMode,
                'school_name'   => (string) ($school['name'] ?? '-'),
                'npsn'          => (string) ($school['npsn'] ?? '-'),
                'sarpras_ok'    => $sarprasOk,
                'sarpras_info'  => $sarprasCounts,
                'sso_gtk_ok'    => $ssoGtkOk,
                'sso_gtk_total' => $ssoGtkTotal,
                'message'       => sprintf(
                    'Koneksi BERHASIL (%d ms) — %s (NPSN %s), Mode: %s%s%s.',
                    $ms,
                    (string) ($school['name'] ?? '-'),
                    (string) ($school['npsn'] ?? '-'),
                    strtoupper($dataMode),
                    $sarprasOk ? ', Sarpras: Aktif' : ', Sarpras: Belum Diizinkan',
                    $ssoGtkOk ? ", SSO GTK: Aktif ({$ssoGtkTotal} akun)" : ', SSO GTK: Belum Diizinkan'
                ),
            ];
        } catch (\Throwable $e) {
            return [
                'ok'          => false,
                'http_status' => 0,
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
                'message'     => 'Gagal menghubungi server Data Center: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Pull selected entities from BENLUTU DATA CENTER (?mode=full) with non-destructive upserts.
     */
    public function syncAll(array $entities = self::VALID_ENTITIES, array $options = []): array
    {
        @set_time_limit(300);

        $cfg = $this->getConfig();
        $cfg['url'] = $this->normalizeApiUrl($cfg['url']);
        if ($cfg['url'] === '' || $cfg['token'] === '') {
            throw new \RuntimeException('URL API atau Bearer Token BENLUTU DATA CENTER belum dikonfigurasi.');
        }
        if (preg_match('#^https?://#i', $cfg['token'])) {
            throw new \RuntimeException('Bearer Token yang tersimpan berisi URL (bukan token bdc_...). Klik "Ganti Token", lalu tempel token bdc_... dari menu Manajemen API BENLUTU DATA CENTER.');
        }

        $selected = array_values(array_intersect(self::VALID_ENTITIES, $entities));
        if ($selected === []) {
            $selected = self::VALID_ENTITIES;
        }

        $dryRun = !empty($options['dry_run']);
        $schoolYearId = !empty($options['school_year_id']) ? (int) $options['school_year_id'] : null;
        $syncGtkDetails = !array_key_exists('sync_gtk_details', $options) || !empty($options['sync_gtk_details']);

        $activeYear = $schoolYearId ? TahunAjaran::find($schoolYearId) : TahunAjaran::current();
        $targetYearId = $activeYear?->id;

        $startedTs = microtime(true);
        $report = [
            'started_at'       => now()->toDateTimeString(),
            'finished_at'      => null,
            'duration_seconds' => 0.0,
            'dry_run'          => $dryRun,
            'school_year'      => $activeYear ? ($activeYear->year . ' ' . $activeYear->semester) : '-',
            'entities'         => [],
            'totals'           => ['fetched' => 0, 'created' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0],
            'errors'           => [],
        ];

        $client = $this->httpClient($cfg['url'], $cfg['token'], $cfg['timeout'], $cfg['verify_ssl']);

        // Strict academic year & semester guard: never pull active rombel/siswa/plotting into a mismatched semester
        $needsPeriodMatch = array_intersect($selected, ['rombels', 'siswa', 'gtk', 'guru_wali']) !== [];
        if ($needsPeriodMatch && $activeYear) {
            try {
                $semRes = $this->getJsonOrFail($client, '/semesters', ['active_only' => 1]);
                $serverSem = $semRes['data'][0] ?? null;
                if (is_array($serverSem) && !empty($serverSem['academic_year_code'])) {
                    $srvCode = trim((string) $serverSem['academic_year_code']);
                    $srvSemNum = (int) ($serverSem['semester_number'] ?? 0);
                    $srvSemLabel = $srvSemNum === 1 ? 'ganjil' : ($srvSemNum === 2 ? 'genap' : strtolower(trim((string) ($serverSem['name'] ?? ''))));
                    $webCode = trim((string) ($activeYear->year ?? ''));
                    $webSemLabel = strtolower(trim((string) ($activeYear->semester ?? '')));
                    $yearMatches = ($srvCode !== '' && $webCode !== '' && $srvCode === $webCode);
                    $semMatches = ($srvSemLabel === '' || $webSemLabel === '' || str_contains($srvSemLabel, $webSemLabel) || str_contains($webSemLabel, $srvSemLabel));
                    if (!$yearMatches || !$semMatches) {
                        $srvName = trim((string) ($serverSem['name'] ?? ($srvCode . ' ' . ucfirst($srvSemLabel))));
                        $webName = trim($webCode . ' ' . (string) ($activeYear->semester ?? ''));
                        throw new \RuntimeException(
                            "Tahun Ajaran / Semester tidak cocok! Periode aktif di BENLUTU DATA CENTER adalah {$srvName}, sedangkan target di Web Sekolah adalah {$webName}. Samakan Tahun Ajaran & Semester terlebih dahulu agar data antar semester tidak bercampur."
                        );
                    }
                }
            } catch (\RuntimeException $e) {
                if (str_contains($e->getMessage(), 'Tahun Ajaran / Semester tidak cocok')) {
                    throw $e;
                }
            } catch (\Throwable) {
                // Non-fatal if older server doesn't expose /semesters
            }
        }

        $this->pendingTeachingAssignments = [];

        $runner = function () use ($selected, $client, $targetYearId, $syncGtkDetails, &$report): void {
            // Execute in strict dependency order: school -> subjects -> gtk -> rombels -> siswa -> alumni -> sarpras
            foreach (self::VALID_ENTITIES as $entity) {
                if (!in_array($entity, $selected, true)) {
                    continue;
                }

                try {
                    $stats = match ($entity) {
                        'school'          => $this->syncSchoolProfile($client),
                        'subjects'        => $this->syncSubjects($client),
                        'gtk'             => $this->syncTeachers($client, $targetYearId, $syncGtkDetails, !in_array('sso_gtk', $selected, true)),
                        'sso_gtk'         => $this->syncGtkSsoAccounts($client),
                        'rombels'         => $this->syncRombels($client, $targetYearId),
                        'siswa'           => $this->syncActiveStudents($client, $targetYearId),
                        'guru_wali'       => $this->syncGuruWali($client, $targetYearId),
                        'ekstrakurikuler' => $this->syncEkstrakurikuler($client),
                        'alumni'          => $this->syncAlumniStudents($client, $targetYearId),
                        'sarpras'         => $this->syncSarpras($client),
                    };

                    $report['entities'][$entity] = $stats;
                    foreach (['fetched', 'created', 'updated', 'unchanged', 'skipped'] as $k) {
                        $report['totals'][$k] += (int) ($stats[$k] ?? 0);
                    }
                } catch (\Throwable $e) {
                    $report['entities'][$entity] = [
                        'label'     => strtoupper($entity),
                        'fetched'   => 0,
                        'created'   => 0,
                        'updated'   => 0,
                        'unchanged' => 0,
                        'skipped'   => 0,
                        'error'     => $e->getMessage(),
                    ];
                    $report['errors'][] = strtoupper($entity) . ': ' . $e->getMessage();
                }
            }

            // Sync buffered Tugas Mengajar (Plotting Guru Mapel) after rombels & subjects are ready
            if ($this->pendingTeachingAssignments !== [] && $targetYearId) {
                $gmSynced = $this->flushTeachingAssignments($targetYearId);
                if ($gmSynced > 0 && isset($report['entities']['gtk'])) {
                    $prevNote = (string) ($report['entities']['gtk']['note'] ?? '');
                    $gmNote = "{$gmSynced} tugas mengajar (plotting guru mapel) disinkronkan.";
                    $report['entities']['gtk']['note'] = trim(($prevNote !== '' ? $prevNote . ' ' : '') . $gmNote);
                }
            }
        };

        if ($dryRun) {
            DB::beginTransaction();
            try {
                $runner();
            } finally {
                DB::rollBack();
            }
            $report['finished_at'] = now()->toDateTimeString();
            $report['duration_seconds'] = round(microtime(true) - $startedTs, 2);
        } else {
            $runner();
            $report['finished_at'] = now()->toDateTimeString();
            $report['duration_seconds'] = round(microtime(true) - $startedTs, 2);
            $this->upsertSetting('bdc_last_sync_at', $report['finished_at']);
            $this->upsertSetting('bdc_last_sync_summary', json_encode([
                'started_at'       => $report['started_at'],
                'finished_at'      => $report['finished_at'],
                'duration_seconds' => $report['duration_seconds'],
                'dry_run'          => false,
                'school_year'      => $report['school_year'],
                'totals'           => $report['totals'],
                'entities'         => $report['entities'],
                'errors'           => $report['errors'],
            ], JSON_UNESCAPED_UNICODE));

            try {
                Cache::forget('global_school_data');
            } catch (\Throwable) {
            }
        }

        if (!isset($report['finished_at'])) {
            $report['finished_at'] = now()->toDateTimeString();
        }

        return $report;
    }

    private function syncSchoolProfile(PendingRequest $client): array
    {
        $stats = $this->initEntityStats('Profil Sekolah');
        $json = $this->getJsonOrFail($client, '/school', ['mode' => 'full']);
        $data = $json['data'] ?? null;

        if (!is_array($data) || empty($data['name'])) {
            $stats['skipped']++;
            return $stats;
        }
        $stats['fetched'] = 1;

        if (!Schema::hasTable('school_identity')) {
            $stats['skipped']++;
            return $stats;
        }

        $cols = array_flip(Schema::getColumnListing('school_identity'));
        $existing = DB::table('school_identity')->first();

        $raw = [
            'nama_sekolah'   => $this->cleanStr($data['name'] ?? null),
            'npsn'           => $this->cleanStr($data['npsn'] ?? null),
            'alamat'         => $this->cleanStr($data['address'] ?? null),
            'kecamatan'      => $this->cleanStr($data['district'] ?? null),
            'kabupaten_kota' => $this->cleanStr($data['regency'] ?? null),
            'provinsi'       => $this->cleanStr($data['province'] ?? null),
            'kode_pos'       => $this->cleanStr($data['postal_code'] ?? null),
            'email'          => $this->cleanStr($data['email'] ?? null),
            'telepon'        => $this->cleanStr($data['phone'] ?? null),
            'nama_kepsek'    => $this->cleanStr($data['principal_name'] ?? null),
            'nip_kepsek'     => $this->cleanStr($data['principal_nip'] ?? null),
        ];

        // Only fill website if currently empty or localhost placeholder (never overwrite live domain)
        $currentWebsite = trim((string) ($existing->website ?? ''));
        if ($currentWebsite === '' || str_contains($currentWebsite, '127.0.0.1') || str_contains($currentWebsite, 'localhost') || str_contains($currentWebsite, 'domain-sekolah')) {
            $raw['website'] = $this->cleanStr($data['website'] ?? null);
        }

        $payload = [];
        foreach ($raw as $col => $val) {
            if (isset($cols[$col]) && $val !== null && $val !== '') {
                $payload[$col] = $val;
            }
        }

        if ($existing) {
            $changes = [];
            foreach ($payload as $k => $v) {
                if ((string) ($existing->{$k} ?? '') !== (string) $v) {
                    $changes[$k] = $v;
                }
            }
            if ($changes !== []) {
                if (isset($cols['updated_at'])) {
                    $changes['updated_at'] = now();
                }
                DB::table('school_identity')->where('id', $existing->id)->update($changes);
                $stats['updated'] = 1;
            } else {
                $stats['unchanged'] = 1;
            }
        } else {
            if (isset($cols['updated_at'])) {
                $payload['updated_at'] = now();
            }
            DB::table('school_identity')->insert($payload);
            $stats['created'] = 1;
        }

        return $stats;
    }

    private function syncSubjects(PendingRequest $client): array
    {
        $stats = $this->initEntityStats('Mata Pelajaran');
        if (!Schema::hasTable('mata_pelajaran')) {
            $stats['skipped']++;
            return $stats;
        }

        $cols = array_flip(Schema::getColumnListing('mata_pelajaran'));
        $json = $this->getJsonOrFail($client, '/subjects');
        $items = is_array($json['data'] ?? null) ? $json['data'] : [];
        $stats['fetched'] = count($items);

        $existingByKode = [];
        $existingByNama = [];
        $rowsQuery = DB::table('mata_pelajaran');
        if (isset($cols['deleted_at'])) {
            $rowsQuery->whereNull('deleted_at');
        }
        foreach ($rowsQuery->get() as $m) {
            if (!empty($m->kode)) $existingByKode[strtoupper(trim((string) $m->kode))] = $m;
            if (!empty($m->nama)) $existingByNama[mb_strtolower(trim((string) $m->nama))] = $m;
        }

        $orderCounter = 1;
        foreach ($items as $s) {
            $rawName = $this->cleanStr($s['name'] ?? null);
            if (!$rawName) {
                $stats['skipped']++;
                continue;
            }

            // Clean class suffixes on Tingkat Lanjut subjects (e.g. "Matematika TL XI-M-1" -> "Matematika Tingkat Lanjut")
            $cleanName = trim((string) preg_replace('/\s+TL\s+(X|XI|XII)[-\sA-Z0-9]*$/i', ' Tingkat Lanjut', $rawName));
            $kode = $this->cleanStr($s['code'] ?? null) ?: ('MP-' . str_pad((string) $orderCounter, 3, '0', STR_PAD_LEFT));
            $rawGroup = mb_strtolower((string) ($s['subject_group'] ?? ''));
            $kelompok = str_contains($rawGroup, 'pilihan') ? 'Pilihan'
                : (str_contains($rawGroup, 'lokal') || str_contains(mb_strtolower($cleanName), 'muatan lokal') ? 'Muatan Lokal'
                : (str_contains($rawGroup, 'lainnya') || str_contains($rawGroup, 'tambahan') ? 'Tambahan' : 'Umum'));
            $fase = str_contains(mb_strtolower($cleanName), 'tingkat lanjut') ? 'F' : 'E/F';
            $ket = $this->cleanStr($s['subject_group'] ?? null);
            if (!empty($s['curriculum_name'])) {
                $ket = trim(($ket ? $ket . ' · ' : '') . (string) $s['curriculum_name']);
            }

            $existing = $existingByKode[strtoupper($kode)]
                ?? $existingByNama[mb_strtolower($cleanName)]
                ?? null;

            $payload = array_intersect_key([
                'kode'       => $kode,
                'nama'       => $cleanName,
                'fase'       => $fase,
                'kelompok'   => $kelompok,
                'keterangan' => $ket,
                'status'     => 'aktif',
            ], $cols);

            if ($existing) {
                $changes = [];
                foreach ($payload as $k => $v) {
                    if ($v !== null && $v !== '' && (string) ($existing->{$k} ?? '') !== (string) $v) {
                        $changes[$k] = $v;
                    }
                }
                if ($changes !== []) {
                    if (isset($cols['updated_at'])) $changes['updated_at'] = now();
                    DB::table('mata_pelajaran')->where('id', $existing->id)->update($changes);
                    $stats['updated']++;
                } else {
                    $stats['unchanged']++;
                }
            } else {
                if (isset($cols['urutan'])) $payload['urutan'] = $orderCounter;
                if (isset($cols['created_at'])) $payload['created_at'] = now();
                if (isset($cols['updated_at'])) $payload['updated_at'] = now();
                $newId = DB::table('mata_pelajaran')->insertGetId($payload);
                $obj = (object) array_merge($payload, ['id' => $newId]);
                $existingByKode[strtoupper($kode)] = $obj;
                $existingByNama[mb_strtolower($cleanName)] = $obj;
                $stats['created']++;
            }
            $orderCounter++;
        }

        return $stats;
    }

    private function syncTeachers(PendingRequest $client, ?int $targetYearId, bool $syncDetails, bool $inlineSyncSso = true): array
    {
        $stats = $this->initEntityStats('Data GTK & Riwayat F-PTK');
        $gtkCols = array_flip(Schema::getColumnListing('gtk'));

        $query = ['mode' => 'full', 'per_page' => 200];
        if ($syncDetails) {
            $query['include_details'] = 1;
        }
        $items = $this->fetchAllPages($client, '/teachers', $query);
        $stats['fetched'] = count($items);

        $historySynced = 0;
        $ssoInlineSynced = 0;

        foreach ($items as $t) {
            $nama = $this->cleanStr($t['full_name'] ?? null);
            if (!$nama) {
                $stats['skipped']++;
                continue;
            }

            $nip = $this->cleanId($t['nip'] ?? null);
            $nuptk = $this->cleanId($t['nuptk'] ?? null);
            $nik = $this->cleanId($t['nik'] ?? null);
            $gelar = trim(implode(' ', array_filter([
                $this->cleanStr($t['front_title'] ?? null),
                $this->cleanStr($t['back_title'] ?? null),
            ])));

            $raw = [
                'nama'                           => $nama,
                'nuptk'                          => $nuptk,
                'nip'                            => $nip,
                'nik'                            => $nik,
                'no_kk'                          => $this->cleanId($t['no_kk'] ?? null),
                'jk'                             => $this->normalizeJk($t['gender'] ?? null),
                'tempat_lahir'                   => $this->cleanStr($t['birth_place'] ?? null),
                'tanggal_lahir'                  => $this->normalizeDate($t['birth_date'] ?? null),
                'agama'                          => \App\Support\ReferenceMatcher::matchAgama($this->cleanStr($t['religion'] ?? null)) ?: null,
                'nama_ibu_kandung'               => $this->cleanStr($t['mother_name'] ?? null),
                'status_perkawinan'              => $this->cleanStr($t['marital_status'] ?? null),
                'nama_suami_istri'               => $this->cleanStr($t['spouse_name'] ?? null),
                'nip_suami_istri'                => $this->cleanId($t['spouse_nip'] ?? null),
                'pekerjaan_suami_istri'          => $this->cleanStr($t['spouse_occupation'] ?? null),
                'status_kepegawaian'             => $this->cleanStr($t['employment_status'] ?? null),
                'jenis_ptk'                      => $this->cleanStr($t['ptk_type'] ?? ($t['position'] ?? null)),
                'tugas_tambahan'                 => $this->cleanStr($t['additional_duty'] ?? null),
                'jenjang_pendidikan'             => $this->cleanStr($t['last_education'] ?? null),
                'bidang_studi_pendidikan'        => $this->cleanStr($t['education_major'] ?? null),
                'bidang_studi_sertifikasi'       => $this->cleanStr($t['certification_subject'] ?? null),
                'gelar_akademik'                 => $gelar !== '' ? $gelar : null,
                'pangkat_golongan'               => $this->cleanStr($t['rank_grade'] ?? null),
                'sk_cpns'                        => $this->cleanStr($t['sk_cpns'] ?? null),
                'tanggal_cpns'                   => $this->normalizeDate($t['cpns_date'] ?? null),
                'sk_pengangkatan'                => $this->cleanStr($t['appointment_sk'] ?? null),
                'tmt_pengangkatan'               => $this->normalizeDate($t['appointment_tmt'] ?? null),
                'lembaga_pengangkatan'           => $this->cleanStr($t['appointing_agency'] ?? null),
                'tmt_pns'                        => $this->normalizeDate($t['pns_tmt'] ?? null),
                'sumber_gaji'                    => $this->cleanStr($t['salary_source'] ?? null),
                'karpeg'                         => $this->cleanStr($t['karpeg'] ?? null),
                'karis_karsu'                    => $this->cleanStr($t['karis_karsu'] ?? null),
                'nuks'                           => $this->cleanStr($t['nuks'] ?? null),
                'npwp'                           => $this->cleanStr($t['npwp'] ?? null),
                'nama_wajib_pajak'               => $this->cleanStr($t['taxpayer_name'] ?? null),
                'kewarganegaraan'                => \App\Support\ReferenceMatcher::matchKewarganegaraan($this->cleanStr($t['citizenship'] ?? null)),
                'bank'                           => $this->cleanStr($t['bank_name'] ?? null),
                'nomor_rekening_bank'            => $this->cleanStr($t['bank_account_no'] ?? null),
                'rekening_atas_nama'             => $this->cleanStr($t['bank_account_holder'] ?? null),
                'sudah_lisensi_kepala_sekolah'   => $this->cleanStr($t['has_principal_license'] ?? null),
                'pernah_diklat_kepengawasan'     => $this->cleanStr($t['has_supervision_training'] ?? null),
                'keahlian_braille'               => $this->cleanStr($t['braille_skill'] ?? null),
                'keahlian_bahasa_isyarat'        => $this->cleanStr($t['sign_language_skill'] ?? null),
                'no_surat_tugas'                 => $this->cleanStr($t['assignment_letter_no'] ?? null),
                'tanggal_surat_tugas'            => $this->normalizeDate($t['assignment_letter_date'] ?? null),
                'tmt_tugas'                      => $this->normalizeDate($t['assignment_tmt'] ?? null),
                'status_sekolah_induk'           => array_key_exists('is_primary_school', $t) && $t['is_primary_school'] !== null
                    ? ($t['is_primary_school'] ? 'Ya' : 'Tidak')
                    : null,
                'email'                          => $this->cleanStr($t['email'] ?? null),
                'hp'                             => $this->cleanStr($t['phone'] ?? null),
                'telepon'                        => $this->cleanStr($t['home_phone'] ?? null),
                'alamat_jalan'                   => $this->cleanStr($t['address'] ?? null),
                'rt'                             => $this->cleanStr($t['rt'] ?? null),
                'rw'                             => $this->cleanStr($t['rw'] ?? null),
                'nama_dusun'                     => $this->cleanStr($t['dusun'] ?? null),
                'desa_kelurahan'                 => $this->cleanStr($t['village'] ?? null),
                'kecamatan'                      => $this->cleanStr($t['district'] ?? null),
                'kode_pos'                       => $this->cleanStr($t['postal_code'] ?? null),
                'lintang'                        => $this->cleanStr($t['latitude'] ?? null),
                'bujur'                          => $this->cleanStr($t['longitude'] ?? null),
                'username'                       => $this->cleanStr($t['sso_username'] ?? null) ? strtolower((string) $this->cleanStr($t['sso_username'] ?? null)) : null,
            ];

            $payload = [];
            foreach ($raw as $col => $val) {
                if (isset($gtkCols[$col]) && $val !== null && $val !== '') {
                    $payload[$col] = $val;
                }
            }

            $existing = $this->findExistingGtk($nip, $nuptk, $nik, $nama);
            if ($existing) {
                $changed = [];
                foreach ($payload as $k => $v) {
                    if ((string) ($existing->{$k} ?? '') !== (string) $v) {
                        $changed[$k] = $v;
                    }
                }
                if ($changed !== []) {
                    $existing->fill($changed);
                    $existing->save();
                    $stats['updated']++;
                } else {
                    $stats['unchanged']++;
                }
                $gtk = $existing;
            } else {
                if ($targetYearId && isset($gtkCols['tahun_ajaran_id'])) {
                    $payload['tahun_ajaran_id'] = $targetYearId;
                }
                if (isset($gtkCols['qr_token']) && empty($payload['qr_token'])) {
                    $payload['qr_token'] = Str::random(24);
                }
                $gtk = Gtk::create($payload);
                $stats['created']++;
            }

            // Auto-sync GTK SSO username & password into local `users` when `/teachers` includes sso:gtk payload
            if ($inlineSyncSso && !empty($t['sso_username']) && (!empty($t['sso_password_hash']) || !empty($t['sso_password']))) {
                $ssoOutcome = $this->upsertGtkSsoUser($gtk, [
                    'full_name'         => $nama,
                    'sso_username'      => (string) $t['sso_username'],
                    'sso_password'      => $t['sso_password'] ?? null,
                    'sso_password_hash' => $t['sso_password_hash'] ?? null,
                    'sso_is_active'     => (bool) ($t['sso_is_active'] ?? true),
                ]);
                if (in_array($ssoOutcome, ['created', 'updated'], true)) {
                    $ssoInlineSynced++;
                }
            }

            // Optionally pull F-PTK detail history + education/rank histories + teaching assignments for this teacher
            // Uses inline batch payload from ?include_details=1 (1 HTTP call total, prevents VPS 502 timeouts),
            // falling back to per-teacher GET /teachers/{id} only if server is on an older version.
            if ($syncDetails && !empty($t['id'])) {
                if (array_key_exists('detail_records', $t)) {
                    $historySynced += $this->syncGtkFullDetailPayload($gtk, $gtkCols, $t);
                    if (!empty($t['teaching_assignments']) && is_array($t['teaching_assignments'])) {
                        $this->pendingTeachingAssignments[(int) $gtk->id] = $t['teaching_assignments'];
                    }
                } else {
                    try {
                        $detailRes = $client->get('/teachers/' . (int) $t['id'], ['mode' => 'full']);
                        if ($detailRes->successful()) {
                            $detailData = $detailRes->json('data') ?? [];
                            if (is_array($detailData)) {
                                $historySynced += $this->syncGtkFullDetailPayload($gtk, $gtkCols, $detailData);
                                if (!empty($detailData['teaching_assignments']) && is_array($detailData['teaching_assignments'])) {
                                    $this->pendingTeachingAssignments[(int) $gtk->id] = $detailData['teaching_assignments'];
                                }
                            }
                        }
                    } catch (\Throwable) {
                    }
                }
            }
        }

        $notes = [];
        if ($historySynced > 0) {
            $notes[] = "{$historySynced} baris riwayat F-PTK disinkronkan aman.";
        }
        if ($ssoInlineSynced > 0) {
            $notes[] = "{$ssoInlineSynced} akun SSO/Login GTK otomatis disinkronkan.";
        }
        if ($notes !== []) {
            $stats['note'] = implode(' ', $notes);
        }

        return $stats;
    }

    /**
     * Pull SSO / User Login GTK accounts from BENLUTU DATA CENTER (`GET /api/v1/sso/gtk`)
     * and upsert into local `users` (role GTK) & `gtk.username/password` so GTK can log in immediately.
     * STRICTLY GTK only: NEVER modifies Admin, Superadmin, Operator, or Siswa accounts.
     */
    private function syncGtkSsoAccounts(PendingRequest $client): array
    {
        $stats = $this->initEntityStats('SSO / User Login GTK');

        if (!Schema::hasTable('users') || !Schema::hasTable('gtk')) {
            $stats['note'] = 'Tabel users atau gtk tidak ditemukan.';
            return $stats;
        }

        $items = $this->fetchAllPages($client, '/sso/gtk', [
            'active_only' => 0,
            'per_page'    => 200,
        ]);
        $stats['fetched'] = count($items);

        $unmatched = 0;
        foreach ($items as $item) {
            $ssoUsername = strtolower(trim((string) ($item['sso_username'] ?? '')));
            if ($ssoUsername === '') {
                $stats['skipped']++;
                continue;
            }

            $nip = $this->cleanId($item['nip'] ?? null);
            $nuptk = $this->cleanId($item['nuptk'] ?? null);
            $nik = $this->cleanId($item['nik'] ?? null);
            $fullName = $this->cleanStr($item['full_name'] ?? null) ?: $ssoUsername;

            $gtk = $this->findExistingGtkForSso($nip, $nuptk, $nik, $fullName, $ssoUsername, $this->cleanStr($item['email'] ?? null));
            if (!$gtk) {
                $unmatched++;
                $stats['skipped']++;
                continue;
            }

            $outcome = $this->upsertGtkSsoUser($gtk, [
                'full_name'         => $fullName,
                'sso_username'      => $ssoUsername,
                'sso_password'      => $item['sso_password'] ?? null,
                'sso_password_hash' => $item['sso_password_hash'] ?? null,
                'sso_is_active'     => (bool) ($item['sso_is_active'] ?? true),
            ]);

            if (isset($stats[$outcome])) {
                $stats[$outcome]++;
            }
        }

        $stats['note'] = sprintf(
            'Akun login GTK tersinkron ke tabel users & gtk (khusus GTK, bukan siswa/admin)%s.',
            $unmatched > 0 ? "; {$unmatched} akun SSO belum ada di tabel gtk lokal" : ''
        );

        return $stats;
    }

    /**
     * Real-time SSO / User Login GTK verification against BENLUTU DATA CENTER (`POST /api/v1/sso/gtk/verify`).
     * Used as seamless fallback during sign-in when a GTK's password was updated on the Data Center
     * or their local user account has not been pulled yet. Strictly GTK-only (never Admin/Siswa).
     */
    public function verifyGtkSsoAndSync(string $loginInput, string $password): ?User
    {
        $cleanInput = strtolower(trim($loginInput));
        if ($cleanInput === '' || $password === '') {
            return null;
        }

        $cfg = $this->getConfig();
        $url = $this->normalizeApiUrl((string) ($cfg['url'] ?? ''));
        $token = trim((string) ($cfg['token'] ?? ''));
        if ($url === '' || $token === '' || preg_match('#^https?://#i', $token)) {
            return null;
        }

        try {
            $req = Http::baseUrl(rtrim($url, '/'))
                ->withToken($token)
                ->acceptJson()
                ->timeout(4);
            if (empty($cfg['verify_ssl'])) {
                $req = $req->withoutVerifying();
            }

            $res = $req->post('/sso/gtk/verify', [
                'username' => $cleanInput,
                'password' => $password,
            ]);

            if (!$res->successful() || $res->json('authenticated') !== true) {
                return null;
            }

            $data = $res->json('data');
            if (!is_array($data) || empty($data['username'])) {
                return null;
            }

            $ssoUsername = strtolower(trim((string) $data['username']));
            $fullName = $this->cleanStr($data['full_name'] ?? null) ?: $ssoUsername;
            $gtk = $this->findExistingGtkForSso(
                $this->cleanId($data['nip'] ?? null),
                $this->cleanId($data['nuptk'] ?? null),
                null,
                $fullName,
                $ssoUsername,
                $this->cleanStr($data['email'] ?? null)
            );

            if (!$gtk) {
                return null;
            }

            $this->upsertGtkSsoUser($gtk, [
                'full_name'         => $fullName,
                'sso_username'      => $ssoUsername,
                'sso_password'      => $password,
                'sso_password_hash' => Hash::make($password),
                'sso_is_active'     => true,
            ]);

            $user = User::where('id_gtk', $gtk->id)->first()
                ?? User::whereRaw('LOWER(email) = ?', [$ssoUsername])->first();

            if ($user && !$user->isAdmin() && !$user->isSiswa()) {
                return $user;
            }
        } catch (\Throwable) {
            // Fail closed & silently if Data Center is offline or unreachable
        }

        return null;
    }

    /**
     * Find local GTK row matching an SSO record (by NIP, NUPTK, NIK, username, email, or normalized name).
     */
    private function findExistingGtkForSso(?string $nip, ?string $nuptk, ?string $nik, string $nama, string $ssoUsername, ?string $email): ?Gtk
    {
        $gtk = $this->findExistingGtk($nip, $nuptk, $nik, $nama);
        if ($gtk) {
            return $gtk;
        }

        if ($ssoUsername !== '') {
            if (Schema::hasColumn('gtk', 'username')) {
                $g = Gtk::whereRaw('LOWER(TRIM(username)) = ?', [$ssoUsername])->first();
                if ($g) return $g;
            }
            if (Schema::hasColumn('gtk', 'email')) {
                $g = Gtk::whereRaw('LOWER(TRIM(email)) = ?', [$ssoUsername])->first();
                if ($g) return $g;
            }
            // Also check via existing users.email -> id_gtk link
            $linkedGtkId = DB::table('users')
                ->whereRaw('LOWER(TRIM(email)) = ?', [$ssoUsername])
                ->whereNotNull('id_gtk')
                ->value('id_gtk');
            if ($linkedGtkId) {
                $g = Gtk::find((int) $linkedGtkId);
                if ($g) return $g;
            }
        }

        if ($email) {
            $cleanEmail = strtolower(trim($email));
            if ($cleanEmail !== '' && Schema::hasColumn('gtk', 'email')) {
                $g = Gtk::whereRaw('LOWER(TRIM(email)) = ?', [$cleanEmail])->first();
                if ($g) return $g;
            }
        }

        $targetNorm = $this->normalizeLooseName($nama);
        if ($targetNorm !== '') {
            foreach (Gtk::all(['id', 'nama']) as $cand) {
                if ($this->normalizeLooseName((string) $cand->nama) === $targetNorm) {
                    return Gtk::find($cand->id);
                }
            }
        }

        return null;
    }

    /**
     * Upsert a GTK's SSO credentials into local `users` (role GTK) and `gtk.username`/`gtk.password`.
     * Uses DB::table('users') directly so bcrypt hashes ($2y$...) from Data Center are NEVER double-hashed.
     *
     * @return 'created'|'updated'|'unchanged'|'skipped'
     */
    private function upsertGtkSsoUser(Gtk $gtk, array $sso): string
    {
        $username = strtolower(trim((string) ($sso['sso_username'] ?? '')));
        if ($username === '') {
            return 'skipped';
        }

        $isActive = (bool) ($sso['sso_is_active'] ?? true);
        $plainPwd = isset($sso['sso_password']) && is_string($sso['sso_password']) && $sso['sso_password'] !== ''
            ? $sso['sso_password']
            : null;
        $bcryptHash = isset($sso['sso_password_hash']) && is_string($sso['sso_password_hash']) && str_starts_with($sso['sso_password_hash'], '$2')
            ? $sso['sso_password_hash']
            : ($plainPwd !== null ? Hash::make($plainPwd) : null);

        // Keep gtk.username & gtk.password synced cleanly
        $gtkUpdates = [];
        if (Schema::hasColumn('gtk', 'username') && strtolower(trim((string) ($gtk->username ?? ''))) !== $username) {
            $gtkUpdates['username'] = $username;
        }
        if ($isActive && $bcryptHash !== null && Schema::hasColumn('gtk', 'password')) {
            $curGtkPass = (string) ($gtk->password ?? '');
            $gtkPassMatches = $plainPwd !== null
                ? ($curGtkPass !== '' && Hash::check($plainPwd, $curGtkPass))
                : ($curGtkPass === $bcryptHash);
            if (!$gtkPassMatches) {
                $gtkUpdates['password'] = $bcryptHash;
            }
        }
        if ($gtkUpdates !== []) {
            DB::table('gtk')->where('id', $gtk->id)->update($gtkUpdates);
        }

        $protectedRoles = ['admin', 'superadmin', 'administrator', 'operator', 'siswa'];

        // Find existing user linked to this GTK first, then by email
        $existingUser = DB::table('users')->where('id_gtk', $gtk->id)->first();
        if (!$existingUser) {
            $existingUser = DB::table('users')->whereRaw('LOWER(TRIM(email)) = ?', [$username])->first();
        }

        if ($existingUser) {
            $roleLower = strtolower(trim((string) ($existingUser->role ?? '')));
            if (in_array($roleLower, $protectedRoles, true) || !empty($existingUser->id_siswa)) {
                return 'skipped';
            }

            $changes = [];
            if (empty($existingUser->id_gtk)) {
                $changes['id_gtk'] = (int) $gtk->id;
            }

            if (strtolower(trim((string) ($existingUser->email ?? ''))) !== $username) {
                $emailTaken = DB::table('users')
                    ->whereRaw('LOWER(TRIM(email)) = ?', [$username])
                    ->where('id', '<>', $existingUser->id)
                    ->exists();
                if (!$emailTaken) {
                    $changes['email'] = $username;
                }
            }

            $targetStatus = $isActive ? 'active' : 'inactive';
            if (strtolower((string) ($existingUser->status ?? '')) !== $targetStatus) {
                $changes['status'] = $targetStatus;
            }

            if ($isActive && $bcryptHash !== null) {
                $curHash = (string) ($existingUser->password ?? '');
                $passwordMatches = $plainPwd !== null
                    ? ($curHash !== '' && Hash::check($plainPwd, $curHash))
                    : ($curHash === $bcryptHash);
                if (!$passwordMatches) {
                    $changes['password'] = $bcryptHash;
                }
                if (Schema::hasColumn('users', 'password_plain') && !empty($existingUser->password_plain)) {
                    $changes['password_plain'] = null;
                }
            }

            if ($changes !== []) {
                if (Schema::hasColumn('users', 'updated_at')) {
                    $changes['updated_at'] = now();
                }
                DB::table('users')->where('id', $existingUser->id)->update($changes);
                return 'updated';
            }

            return $gtkUpdates !== [] ? 'updated' : 'unchanged';
        }

        // Create new GTK user account only if SSO account is active and password hash is available
        if (!$isActive || $bcryptHash === null) {
            return 'skipped';
        }

        $emailTaken = DB::table('users')->whereRaw('LOWER(TRIM(email)) = ?', [$username])->exists();
        if ($emailTaken) {
            return 'skipped';
        }

        $userCols = array_flip(Schema::getColumnListing('users'));
        $payload = array_intersect_key([
            'id_gtk'               => (int) $gtk->id,
            'name'                 => mb_substr((string) ($gtk->nama ?: ($sso['full_name'] ?? $username)), 0, 100),
            'email'                => mb_substr($username, 0, 100),
            'password'             => $bcryptHash,
            'password_plain'       => null,
            'must_change_password' => 0,
            'role'                 => 'GTK',
            'status'               => 'active',
            'photo'                => 'default.png',
            'created_at'           => now(),
            'updated_at'           => now(),
        ], $userCols);

        DB::table('users')->insert($payload);
        return 'created';
    }

    private function syncGtkFullDetailPayload(Gtk $gtk, array $gtkCols, array $detailData): int
    {
        $gtkId = (int) $gtk->id;
        $affected = 0;
        $gtkSummaryUpdates = [];

        // 1. Sync education_histories_json -> gtk_pendidikan (+ latest summary on gtk)
        $eduRaw = $detailData['education_histories_json'] ?? null;
        $eduRows = is_array($eduRaw) ? $eduRaw : (is_string($eduRaw) && $eduRaw !== '' ? (json_decode($eduRaw, true) ?: []) : []);
        if (is_array($eduRows) && $eduRows !== []) {
            if (Schema::hasTable('gtk_pendidikan')) {
                $affected += $this->syncGtkEducationHistories($gtkId, $eduRows);
            }
            $latestEdu = $this->pickLatestEducationRow($eduRows);
            if ($latestEdu !== null) {
                $summaryEdu = [
                    'jenjang_pendidikan'      => $this->cleanStr($latestEdu['jenjang_pendidikan_id_str'] ?? null),
                    'satuan_pendidikan'       => $this->cleanStr($latestEdu['satuan_pendidikan_formal'] ?? null),
                    'fakultas'                => $this->cleanStr($latestEdu['fakultas'] ?? null),
                    'bidang_studi_pendidikan' => $this->cleanStr($latestEdu['bidang_studi_id_str'] ?? null),
                    'gelar_akademik'          => $this->cleanStr($latestEdu['gelar_akademik_id_str'] ?? null),
                    'tahun_masuk'             => $this->extractYear($latestEdu['tahun_masuk'] ?? null),
                    'tahun_lulus'             => $this->extractYear($latestEdu['tahun_lulus'] ?? null),
                    'nim_nisn'                => $this->cleanStr($latestEdu['nim'] ?? null),
                    'ipk_nilai_akhir'         => $this->cleanStr($latestEdu['ipk'] ?? null),
                    'kependidikan_lptk'       => $this->cleanStr($latestEdu['kependidikan'] ?? null),
                ];
                foreach ($summaryEdu as $k => $v) {
                    if (isset($gtkCols[$k]) && $v !== null && $v !== '') {
                        $gtkSummaryUpdates[$k] = $v;
                    }
                }
            }
        }

        // 2. Sync rank_histories_json -> gtk_kepangkatan
        $rankRaw = $detailData['rank_histories_json'] ?? null;
        $rankRows = is_array($rankRaw) ? $rankRaw : (is_string($rankRaw) && $rankRaw !== '' ? (json_decode($rankRaw, true) ?: []) : []);
        if (is_array($rankRows) && $rankRows !== [] && Schema::hasTable('gtk_kepangkatan')) {
            $this->purgeCorruptedShiftedRows('gtk_kepangkatan', $gtkId);
            $affected += $this->syncGtkRankHistories($gtkId, $rankRows);
        }

        // 3. Flatten & sync detail_records (supports both grouped map {section: [rows]} and flat list)
        $detailRecords = $detailData['detail_records'] ?? [];
        if (is_array($detailRecords) && $detailRecords !== []) {
            $flatRecords = $this->flattenDetailRecords($detailRecords);
            if ($flatRecords !== []) {
                $presentSections = array_unique(array_map(
                    static fn ($r) => strtolower(trim((string) ($r['section_type'] ?? ''))),
                    $flatRecords
                ));
                if (in_array('gaji_berkala', $presentSections, true)) {
                    $this->purgeCorruptedShiftedRows('gtk_gaji_berkala', $gtkId);
                }
                if (in_array('sertifikasi', $presentSections, true)) {
                    $this->purgeCorruptedShiftedRows('gtk_sertifikasi', $gtkId);
                }
                $affected += $this->syncGtkDetailRecords($gtkId, $flatRecords, $gtkSummaryUpdates, $gtkCols);
            }
        }

        // 4. Apply non-destructive summary updates to gtk main record (certification & education summary)
        if ($gtkSummaryUpdates !== []) {
            $changed = [];
            foreach ($gtkSummaryUpdates as $k => $v) {
                if ((string) ($gtk->{$k} ?? '') !== (string) $v) {
                    $changed[$k] = $v;
                }
            }
            if ($changed !== []) {
                $gtk->fill($changed);
                $gtk->save();
            }
        }

        return $affected;
    }

    private function flattenDetailRecords(array $detailRecords): array
    {
        $flat = [];
        foreach ($detailRecords as $key => $val) {
            if (!is_array($val)) {
                continue;
            }
            if (array_key_exists('section_type', $val)) {
                $flat[] = $val;
                continue;
            }
            // Grouped by section_type: ['anak' => [row1, row2], ...]
            foreach ($val as $subRow) {
                if (is_array($subRow)) {
                    if (empty($subRow['section_type']) && is_string($key)) {
                        $subRow['section_type'] = $key;
                    }
                    $flat[] = $subRow;
                }
            }
        }
        return $flat;
    }

    private function pickLatestEducationRow(array $eduRows): ?array
    {
        $rankWeight = static function (string $jenjang): int {
            $j = strtoupper(trim($jenjang));
            return match (true) {
                str_contains($j, 'S3') => 7,
                str_contains($j, 'S2') => 6,
                str_contains($j, 'S1'), str_contains($j, 'D4') => 5,
                str_contains($j, 'D3') => 4,
                str_contains($j, 'D2') => 3,
                str_contains($j, 'D1') => 2,
                str_contains($j, 'SMA'), str_contains($j, 'SMK'), str_contains($j, 'MA') => 1,
                default => 0,
            };
        };

        $best = null;
        $bestScore = -1;
        foreach ($eduRows as $row) {
            if (!is_array($row)) continue;
            $w = $rankWeight((string) ($row['jenjang_pendidikan_id_str'] ?? ''));
            $yr = (int) ($this->extractYear($row['tahun_lulus'] ?? null) ?? 0);
            $score = ($w * 10000) + $yr;
            if ($score >= $bestScore) {
                $bestScore = $score;
                $best = $row;
            }
        }
        return $best;
    }

    private function syncGtkEducationHistories(int $gtkId, array $eduRows): int
    {
        $tableCols = array_flip(Schema::getColumnListing('gtk_pendidikan'));
        $affected = 0;

        foreach ($eduRows as $row) {
            if (!is_array($row)) continue;
            $raw = [
                'jenjang_pendidikan' => $this->cleanStr($row['jenjang_pendidikan_id_str'] ?? ($row['jenjang'] ?? null)),
                'satuan_pendidikan'  => $this->cleanStr($row['satuan_pendidikan_formal'] ?? ($row['satuan'] ?? null)),
                'fakultas'           => $this->cleanStr($row['fakultas'] ?? null),
                'tahun_masuk'        => $this->extractYear($row['tahun_masuk'] ?? null),
                'tahun_lulus'        => $this->extractYear($row['tahun_lulus'] ?? null),
                'nim_nisn'           => $this->cleanStr($row['nim'] ?? null),
                'bidang_studi'       => $this->cleanStr($row['bidang_studi_id_str'] ?? ($row['bidang_studi'] ?? null)),
                'gelar_akademik'     => $this->cleanStr($row['gelar_akademik_id_str'] ?? ($row['gelar'] ?? null)),
                'ipk_nilai_akhir'    => $this->cleanStr($row['ipk'] ?? null),
                'kependidikan_lptk'  => $this->cleanStr($row['kependidikan'] ?? null),
            ];
            $entry = ['gtk_id' => $gtkId];
            foreach ($raw as $c => $v) {
                if (isset($tableCols[$c]) && $v !== null && $v !== '') {
                    $entry[$c] = $v;
                }
            }
            if ($this->insertGtkHistoryIfMissing('gtk_pendidikan', $tableCols, $gtkId, $entry)) {
                $affected++;
            }
        }

        return $affected;
    }

    private function syncGtkRankHistories(int $gtkId, array $rankRows): int
    {
        $tableCols = array_flip(Schema::getColumnListing('gtk_kepangkatan'));
        $affected = 0;

        foreach ($rankRows as $row) {
            if (!is_array($row)) continue;
            $raw = [
                'pangkat_golongan' => $this->cleanStr($row['pangkat_golongan_id_str'] ?? ($row['pangkat_golongan'] ?? null)),
                'nomor_sk'         => $this->cleanStr($row['nomor_sk'] ?? ($row['no_sk'] ?? null)),
                'tanggal_sk'       => $this->normalizeDate($row['tanggal_sk'] ?? null),
                'tmt_pangkat'      => $this->normalizeDate($row['tmt_pangkat'] ?? null),
                'masa_kerja_tahun' => $this->cleanInt($row['masa_kerja_gol_tahun'] ?? ($row['masa_kerja_tahun'] ?? null)),
                'masa_kerja_bulan' => $this->cleanInt($row['masa_kerja_gol_bulan'] ?? ($row['masa_kerja_bulan'] ?? null)),
            ];
            $entry = ['gtk_id' => $gtkId];
            foreach ($raw as $c => $v) {
                if (isset($tableCols[$c]) && $v !== null && $v !== '') {
                    $entry[$c] = $v;
                }
            }
            if ($this->insertGtkHistoryIfMissing('gtk_kepangkatan', $tableCols, $gtkId, $entry)) {
                $affected++;
            }
        }

        return $affected;
    }

    private function syncGtkDetailRecords(int $gtkId, array $detailRecords, array &$gtkSummaryUpdates = [], array $gtkCols = []): int
    {
        $sectionTableMap = [
            'anak'               => 'gtk_anak',
            'beasiswa'           => 'gtk_beasiswa',
            'buku'               => 'gtk_buku',
            'diklat'             => 'gtk_diklat',
            'karya_tulis'        => 'gtk_karya_tulis',
            'tunjangan'          => 'gtk_tunjangan',
            'penghargaan'        => 'gtk_penghargaan',
            'gaji_berkala'       => 'gtk_gaji_berkala',
            'jabatan_struktural' => 'gtk_jabatan_struktural',
            'kepangkatan'        => 'gtk_kepangkatan',
            'pendidikan'         => 'gtk_pendidikan',
            'sertifikasi'        => 'gtk_sertifikasi',
            'jabatan_fungsional' => 'gtk_jabatan_fungsional',
            'karir_guru'         => 'gtk_riwayat_karir',
        ];

        // Map normalized Indonesian F-PTK detail keys -> smanben/tailwind gtk_* columns
        $sectionAliasMap = [
            'anak' => [
                'status'        => 'status_anak',
                'jenjang'       => 'jenjang_pendidikan',
                'nama_anak'     => 'nama',
                'l_p'           => 'jk',
                'jenis_kelamin' => 'jk',
            ],
            'beasiswa' => [
                'jenis'         => 'jenis_beasiswa',
                'penyelenggara' => 'keterangan',
                'dari_tahun'    => 'tahun_mulai',
                'sampai_tahun'  => 'tahun_selesai',
            ],
            'diklat' => [
                'nama'       => 'nama_diklat',
                'berapa_jam' => 'jumlah_jam',
            ],
            'gaji_berkala' => [
                'no_sk' => 'nomor_sk',
            ],
            'jabatan_struktural' => [
                'jabatan_ptk' => 'jabatan',
            ],
            'karya_tulis' => [
                'publikasi' => 'kategori',
            ],
            'karir_guru' => [
                'jenjang'          => 'jenjang_pendidikan',
                'sts_kepegawaian'  => 'status_kepegawaian',
            ],
            'penghargaan' => [
                'nama' => 'nama_penghargaan',
            ],
            'sertifikasi' => [
                'no_sertifikasi' => 'nomor_sertifikat',
                'no_registrasi'  => 'nrg',
                'no_peserta'     => 'nomor_peserta',
            ],
            'tunjangan' => [
                'jenis' => 'jenis_tunjangan',
                'nama'  => 'nama_tunjangan',
            ],
        ];

        $dateCols = ['tanggal_lahir', 'tanggal_sk', 'tmt_kgb', 'tmt_pangkat', 'tmt_jabatan', 'tgl_sk_kerja', 'tmt_kerja', 'tst_kerja'];
        $yearCols = ['tahun', 'tahun_masuk', 'tahun_lulus', 'tahun_mulai', 'tahun_selesai', 'tahun_sertifikasi'];
        $intCols = ['masa_kerja_tahun', 'masa_kerja_bulan', 'jumlah_jam'];
        $decimalCols = ['gaji_pokok', 'nominal'];

        $tableColsCache = [];
        $affected = 0;

        foreach ($detailRecords as $rec) {
            $sec = strtolower(trim((string) ($rec['section_type'] ?? '')));
            if (!isset($sectionTableMap[$sec])) {
                continue;
            }
            $table = $sectionTableMap[$sec];
            if (!isset($tableColsCache[$table])) {
                $tableColsCache[$table] = Schema::hasTable($table)
                    ? array_flip(Schema::getColumnListing($table))
                    : false;
            }
            if ($tableColsCache[$table] === false) {
                continue;
            }
            $tableCols = $tableColsCache[$table];

            $details = is_array($rec['details'] ?? null)
                ? $rec['details']
                : (is_array($rec['details_json'] ?? null)
                    ? $rec['details_json']
                    : (json_decode((string) ($rec['details_json'] ?? '{}'), true) ?: []));

            $normalizedDetails = [];
            foreach ($details as $dk => $dv) {
                $nk = trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower((string) $dk)), '_');
                $cleaned = $this->cleanStr($dv);
                if ($nk !== '' && $cleaned !== null) {
                    $normalizedDetails[$nk] = $cleaned;
                }
            }

            // Apply section-specific column aliases
            foreach (($sectionAliasMap[$sec] ?? []) as $srcKey => $dstCol) {
                if (isset($normalizedDetails[$srcKey]) && !isset($normalizedDetails[$dstCol])) {
                    $normalizedDetails[$dstCol] = $normalizedDetails[$srcKey];
                }
            }

            $entry = ['gtk_id' => $gtkId];
            foreach ($tableCols as $col => $_) {
                if (in_array($col, ['id', 'gtk_id', 'created_at', 'updated_at'], true)) {
                    continue;
                }
                if (!isset($normalizedDetails[$col]) || $normalizedDetails[$col] === null) {
                    continue;
                }
                $val = $normalizedDetails[$col];
                if ($col === 'jk') {
                    $val = $this->normalizeJk($val);
                } elseif ($col === 'masih_menerima') {
                    $yn = $this->boolToYaTidak($val);
                    $val = $yn === 'Ya' ? 1 : ($yn === 'Tidak' ? 0 : null);
                } elseif (in_array($col, $dateCols, true)) {
                    $val = $this->normalizeDate($val);
                } elseif (in_array($col, $yearCols, true)) {
                    $val = $this->extractYear($val);
                    if ($col === 'tahun_masuk' && $table === 'gtk_anak' && $val !== null && ($val < 1901 || $val > 2155)) {
                        $val = null;
                    }
                } elseif (in_array($col, $intCols, true)) {
                    $val = $this->cleanInt($val);
                } elseif (in_array($col, $decimalCols, true)) {
                    $val = $this->cleanDecimal($val);
                }
                if ($val !== null && $val !== '') {
                    $entry[$col] = $val;
                }
            }

            // Fill primary title/year/ref fallback if still empty
            $titleVal = $this->cleanStr($rec['title'] ?? null);
            $refVal = $this->cleanStr($rec['reference_no'] ?? null);
            $yearVal = $this->cleanStr($rec['year_info'] ?? null);
            foreach (['nama_diklat', 'judul', 'nama_tunjangan', 'nama_penghargaan', 'jabatan', 'jabatan_fungsional', 'pangkat_golongan', 'bidang_studi', 'jenis_sertifikasi', 'tempat_kerja', 'nama'] as $titleCol) {
                if (isset($tableCols[$titleCol]) && empty($entry[$titleCol]) && $titleVal !== null) {
                    $entry[$titleCol] = $titleVal;
                    break;
                }
            }
            foreach (['nomor_sk', 'nomor_sertifikat', 'sk_struktural', 'sk_jabatan_fungsional', 'no_sk_kerja'] as $refCol) {
                if (isset($tableCols[$refCol]) && empty($entry[$refCol]) && $refVal !== null) {
                    $entry[$refCol] = $refVal;
                    break;
                }
            }
            foreach (['tahun', 'tahun_sertifikasi', 'tahun_lulus'] as $yCol) {
                if (isset($tableCols[$yCol]) && empty($entry[$yCol]) && $yearVal !== null) {
                    $yr = $this->extractYear($yearVal);
                    if ($yr !== null) {
                        $entry[$yCol] = $yr;
                    }
                    break;
                }
            }

            if ($this->insertGtkHistoryIfMissing($table, $tableCols, $gtkId, $entry)) {
                $affected++;
            }

            // Propagate certification summary fields back onto main `gtk` record
            if ($sec === 'sertifikasi' && $gtkCols !== []) {
                $certSummary = [
                    'jenis_sertifikasi'        => $entry['jenis_sertifikasi'] ?? null,
                    'nomor_sertifikat'         => $entry['nomor_sertifikat'] ?? null,
                    'tahun_sertifikasi'        => $entry['tahun_sertifikasi'] ?? null,
                    'bidang_studi_sertifikasi' => $entry['bidang_studi'] ?? null,
                    'nrg'                      => $entry['nrg'] ?? null,
                    'nomor_peserta'            => $entry['nomor_peserta'] ?? null,
                ];
                foreach ($certSummary as $k => $v) {
                    if (isset($gtkCols[$k]) && $v !== null && $v !== '') {
                        $gtkSummaryUpdates[$k] = $v;
                    }
                }
            }
        }

        return $affected;
    }

    private function insertGtkHistoryIfMissing(string $table, array $tableCols, int $gtkId, array $entry): bool
    {
        if (count($entry) <= 1) {
            return false;
        }

        // Table-specific identity keys so siblings/records sharing generic first columns (e.g. status_anak + jenjang) are never skipped
        $identityKeyMap = [
            'gtk_anak'               => ['nama', 'tanggal_lahir'],
            'gtk_beasiswa'           => ['jenis_beasiswa', 'tahun_mulai', 'tahun_selesai'],
            'gtk_buku'               => ['judul', 'tahun', 'isbn'],
            'gtk_diklat'             => ['jenis_diklat', 'nama_diklat', 'tahun', 'penyelenggara'],
            'gtk_gaji_berkala'       => ['pangkat_golongan', 'nomor_sk', 'tmt_kgb'],
            'gtk_jabatan_fungsional' => ['jabatan_fungsional', 'sk_jabatan_fungsional', 'tmt_jabatan'],
            'gtk_jabatan_struktural' => ['jabatan', 'sk_struktural', 'tmt_jabatan'],
            'gtk_karya_tulis'        => ['judul', 'tahun'],
            'gtk_kepangkatan'        => ['pangkat_golongan', 'nomor_sk', 'tanggal_sk', 'tmt_pangkat'],
            'gtk_pendidikan'         => ['jenjang_pendidikan', 'satuan_pendidikan', 'bidang_studi', 'tahun_lulus'],
            'gtk_penghargaan'        => ['nama_penghargaan', 'tahun', 'instansi'],
            'gtk_riwayat_karir'      => ['no_sk_kerja', 'tmt_kerja', 'tempat_kerja', 'status_kepegawaian'],
            'gtk_sertifikasi'        => ['nomor_sertifikat', 'nrg', 'bidang_studi'],
            'gtk_tunjangan'          => ['jenis_tunjangan', 'nama_tunjangan', 'instansi'],
        ];

        $q = DB::table($table)->where('gtk_id', $gtkId);
        $checked = 0;

        $preferredKeys = $identityKeyMap[$table] ?? [];
        foreach ($preferredKeys as $k) {
            if (array_key_exists($k, $entry) && $entry[$k] !== null && $entry[$k] !== '') {
                $q->where($k, $entry[$k]);
                $checked++;
            }
        }

        // Fallback: match across ALL populated non-system fields
        if ($checked === 0) {
            foreach ($entry as $k => $v) {
                if ($k === 'gtk_id' || $v === null || $v === '') {
                    continue;
                }
                $q->where($k, $v);
                $checked++;
            }
        }

        if ($checked > 0 && !$q->exists()) {
            if (isset($tableCols['created_at'])) {
                $entry['created_at'] = now();
            }
            if (isset($tableCols['updated_at'])) {
                $entry['updated_at'] = now();
            }
            DB::table($table)->insert($entry);
            return true;
        }

        return false;
    }

    /**
     * Sync buffered active-semester teaching assignments into `guru_mapel` (non-destructive insert-if-missing).
     */
    private function flushTeachingAssignments(int $targetYearId): int
    {
        if (!Schema::hasTable('guru_mapel') || !Schema::hasTable('mata_pelajaran') || !Schema::hasTable('kelas')) {
            return 0;
        }

        $gmCols = array_flip(Schema::getColumnListing('guru_mapel'));

        // Map subjects by lowercase cleaned name and uppercase code
        $mapelByNama = [];
        $mapelByKode = [];
        foreach (DB::table('mata_pelajaran')->get(['id', 'kode', 'nama']) as $m) {
            if (!empty($m->nama)) $mapelByNama[mb_strtolower(trim((string) $m->nama))] = (int) $m->id;
            if (!empty($m->kode)) $mapelByKode[strtoupper(trim((string) $m->kode))] = (int) $m->id;
        }

        // Map active classes in target year by normalized name + compact shorthand (e.g. "xi-m-1" -> kelas_id)
        $kelasByNama = [];
        $kelasByShort = [];
        $kelasQuery = DB::table('kelas')->where('tahun_ajaran_id', $targetYearId);
        if (Schema::hasColumn('kelas', 'status')) {
            $kelasQuery->where('status', 'aktif');
        }
        foreach ($kelasQuery->get(['id', 'nama']) as $k) {
            $kn = mb_strtolower(trim((string) $k->nama));
            $kelasByNama[$kn] = (int) $k->id;
            if (preg_match('/^(x|xi|xii)\s+(?:merdeka|m)\s+(\d+)$/i', $kn, $km)) {
                $kelasByShort[strtolower($km[1]) . '-m-' . $km[2]] = (int) $k->id;
            }
        }

        // Preload existing guru_mapel keys for target year
        $existingSet = [];
        foreach (DB::table('guru_mapel')->where('tahun_ajaran_id', $targetYearId)->get(['gtk_id', 'mata_pelajaran_id', 'kelas_id']) as $gm) {
            $existingSet["{$gm->gtk_id}|{$gm->mata_pelajaran_id}|{$gm->kelas_id}"] = true;
        }

        $inserted = 0;
        foreach ($this->pendingTeachingAssignments as $gtkId => $rows) {
            foreach ($rows as $row) {
                $rawSubject = $this->cleanStr($row['subject_name'] ?? null);
                $rawCode = $this->cleanStr($row['subject_code'] ?? null);
                $rawRombel = $this->cleanStr($row['rombel_name'] ?? null);
                if (!$rawSubject || !$rawRombel) {
                    continue;
                }

                // Resolve Kelas ID (direct match or extract "X/XI/XII-M-N" from Tingkat Lanjut / Koding rombel name)
                $rkLower = mb_strtolower($rawRombel);
                $kelasId = $kelasByNama[$rkLower] ?? null;
                if (!$kelasId && preg_match('/\b(x|xi|xii)[-\s]+(?:merdeka|m)[-\s]+(\d+)\b/i', $rawRombel, $rm)) {
                    $shortKey = strtolower($rm[1]) . '-m-' . $rm[2];
                    $kelasId = $kelasByShort[$shortKey] ?? null;
                }
                if (!$kelasId) {
                    continue;
                }

                // Resolve Mata Pelajaran ID (matches syncSubjects cleaning rules)
                $cleanSubject = trim((string) preg_replace('/\s+TL\s+(X|XI|XII)[-\sA-Z0-9]*$/i', ' Tingkat Lanjut', $rawSubject));
                $isTlRombel = (bool) preg_match('/\bTL\b/i', $rawRombel);
                $mapelId = null;
                if ($isTlRombel) {
                    $mapelId = $mapelByNama[mb_strtolower($cleanSubject . ' Tingkat Lanjut')]
                        ?? $mapelByNama[mb_strtolower($cleanSubject)]
                        ?? null;
                }
                if (!$mapelId) {
                    $mapelId = $mapelByNama[mb_strtolower($cleanSubject)]
                        ?? ($rawCode ? ($mapelByKode[strtoupper($rawCode)] ?? null) : null)
                        ?? $mapelByNama[mb_strtolower($rawSubject)]
                        ?? null;
                }
                if (!$mapelId) {
                    continue;
                }

                $pairKey = "{$gtkId}|{$mapelId}|{$kelasId}";
                if (isset($existingSet[$pairKey])) {
                    continue;
                }

                $ins = [
                    'gtk_id'            => $gtkId,
                    'mata_pelajaran_id' => $mapelId,
                    'kelas_id'          => $kelasId,
                    'tahun_ajaran_id'   => $targetYearId,
                ];
                if (isset($gmCols['kkm'])) {
                    $ins['kkm'] = 75;
                }
                if (isset($gmCols['created_at'])) {
                    $ins['created_at'] = now();
                }
                if (isset($gmCols['updated_at'])) {
                    $ins['updated_at'] = now();
                }

                DB::table('guru_mapel')->insert($ins);
                $existingSet[$pairKey] = true;
                $inserted++;
            }
        }

        return $inserted;
    }

    /**
     * Safely remove unmistakably corrupted shifted-column rows from legacy Excel imports
     * (empty primary key + '0000-00-00' dates + no uploaded documents) once valid BDC data arrives.
     */
    private function purgeCorruptedShiftedRows(string $table, int $gtkId): void
    {
        try {
            if (!Schema::hasTable($table)) {
                return;
            }
            if ($table === 'gtk_gaji_berkala') {
                DB::table('gtk_gaji_berkala')
                    ->where('gtk_id', $gtkId)
                    ->whereRaw("(pangkat_golongan IS NULL OR pangkat_golongan = '')")
                    ->whereRaw("(tanggal_sk IS NULL OR CAST(tanggal_sk AS CHAR) = '0000-00-00')")
                    ->whereRaw("(tmt_kgb IS NULL OR CAST(tmt_kgb AS CHAR) = '0000-00-00')")
                    ->delete();
            } elseif ($table === 'gtk_kepangkatan') {
                DB::table('gtk_kepangkatan')
                    ->where('gtk_id', $gtkId)
                    ->whereRaw("(pangkat_golongan IS NULL OR pangkat_golongan = '')")
                    ->whereRaw("(tanggal_sk IS NULL OR CAST(tanggal_sk AS CHAR) = '0000-00-00')")
                    ->whereRaw("(tmt_pangkat IS NULL OR CAST(tmt_pangkat AS CHAR) = '0000-00-00')")
                    ->whereRaw("(file_sk IS NULL OR file_sk = '')")
                    ->delete();
            } elseif ($table === 'gtk_sertifikasi') {
                DB::table('gtk_sertifikasi')
                    ->where('gtk_id', $gtkId)
                    ->whereRaw("(jenis_sertifikasi IS NULL OR jenis_sertifikasi = '')")
                    ->whereRaw('(tahun_sertifikasi IS NULL OR tahun_sertifikasi = 0)')
                    ->whereRaw("(nrg IS NULL OR nrg = '')")
                    ->whereRaw("(file_sertifikat IS NULL OR file_sertifikat = '')")
                    ->delete();
            }
        } catch (\Throwable) {
        }
    }

    private function syncRombels(PendingRequest $client, ?int $targetYearId): array
    {
        $stats = $this->initEntityStats('Rombongan Belajar / Kelas');
        if (!$targetYearId) {
            throw new \RuntimeException('Tahun Ajaran aktif belum ditentukan di aplikasi sekolah.');
        }

        // Pull active semester ID from BDC so we only sync current active rombels into active school_year_id
        $semQuery = ['per_page' => 100];
        try {
            $semRes = $client->get('/semesters', ['active_only' => 1]);
            if ($semRes->successful()) {
                $activeSems = $semRes->json('data') ?? [];
                if (!empty($activeSems[0]['id'])) {
                    $semQuery['semester_id'] = (int) $activeSems[0]['id'];
                }
            }
        } catch (\Throwable) {
        }

        $items = $this->fetchAllPages($client, '/rombel', $semQuery);
        $stats['fetched'] = count($items);

        $gtkByName = Gtk::select('id', 'nama')->get()
            ->mapWithKeys(fn ($g) => [mb_strtolower(trim((string) $g->nama)) => (int) $g->id])
            ->all();

        $syncedKelasIds = [];
        foreach ($items as $r) {
            $rombelName = $this->cleanStr($r['name'] ?? null);
            if (!$rombelName) {
                $stats['skipped']++;
                continue;
            }
            // Only sync regular homeroom classes (skip Ekstrakurikuler & Matapelajaran Pilihan)
            $rombelType = mb_strtolower(trim((string) ($r['rombel_type'] ?? '')));
            if ($rombelType !== '' && !in_array($rombelType, ['kelas', 'reguler'], true)) {
                $stats['skipped']++;
                continue;
            }

            $tingkat = $this->normalizeTingkat($r['grade_code'] ?? ($r['grade_name'] ?? $rombelName));
            $waliName = $this->cleanStr($r['homeroom_teacher_name'] ?? null);
            $waliId = $waliName ? ($gtkByName[mb_strtolower($waliName)] ?? null) : null;
            $roomName = $this->cleanStr($r['room_name'] ?? null);
            $keterangan = $roomName ? ('Ruang: ' . $roomName) : null;

            $existing = Kelas::where('tahun_ajaran_id', $targetYearId)
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($rombelName)])
                ->first();

            $payload = [
                'tahun_ajaran_id' => $targetYearId,
                'kode'            => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rombelName)),
                'nama'            => $rombelName,
                'tingkat'         => $tingkat,
                'status'          => 'aktif',
            ];
            if ($waliId) {
                $payload['wali_kelas_id'] = $waliId;
            }
            if ($keterangan) {
                $payload['keterangan'] = $keterangan;
            }

            if ($existing) {
                $changed = [];
                foreach ($payload as $k => $v) {
                    if ((string) ($existing->{$k} ?? '') !== (string) $v) {
                        $changed[$k] = $v;
                    }
                }
                if ($changed !== []) {
                    $existing->update($changed);
                    $stats['updated']++;
                } else {
                    $stats['unchanged']++;
                }
                $syncedKelasIds[] = (int) $existing->id;
            } else {
                $createdKelas = Kelas::create($payload);
                $syncedKelasIds[] = (int) $createdKelas->id;
                $stats['created']++;
            }
        }

        // Non-destructively mark stale classes in target year that no longer exist in BDC active semester as 'nonaktif'
        if ($syncedKelasIds !== [] && Schema::hasColumn('kelas', 'status')) {
            $deactivated = DB::table('kelas')
                ->where('tahun_ajaran_id', $targetYearId)
                ->where('status', 'aktif')
                ->whereNotIn('id', $syncedKelasIds)
                ->update(['status' => 'nonaktif', 'updated_at' => now()]);
            if ($deactivated > 0) {
                $stats['note'] = "{$deactivated} kelas lama yang tidak lagi aktif di Data Center ditandai nonaktif.";
            }
        }

        return $stats;
    }

    private function syncActiveStudents(PendingRequest $client, ?int $targetYearId): array
    {
        $stats = $this->initEntityStats('Peserta Didik Aktif');
        $siswaCols = array_flip(Schema::getColumnListing('siswa'));

        $items = $this->fetchAllPages($client, '/students', ['mode' => 'full', 'status' => 'aktif', 'per_page' => 200]);
        $stats['fetched'] = count($items);

        $kelasCache = Kelas::query()
            ->when($targetYearId, fn ($q) => $q->where('tahun_ajaran_id', $targetYearId))
            ->get()
            ->mapWithKeys(fn ($k) => [mb_strtolower(trim((string) $k->nama)) => $k])
            ->all();

        // Preload existing siswa lookup maps for fast matching
        $byNisn = [];
        $byNipd = [];
        $byNik = [];
        $byNama = [];
        $existingRows = Siswa::query()
            ->when($targetYearId, fn ($q) => $q->where(fn ($sub) => $sub->where('school_year_id', $targetYearId)->orWhereNull('school_year_id')))
            ->get();
        foreach ($existingRows as $s) {
            if (!empty($s->nisn)) $byNisn[trim((string) $s->nisn)] = $s;
            if (!empty($s->nipd)) $byNipd[trim((string) $s->nipd)] = $s;
            if (!empty($s->nik)) $byNik[trim((string) $s->nik)] = $s;
            if (!empty($s->nama)) $byNama[mb_strtolower(trim((string) $s->nama))] = $s;
        }

        $syncedSiswaIds = [];
        foreach ($items as $st) {
            $nama = $this->cleanStr($st['full_name'] ?? null);
            if (!$nama) {
                $stats['skipped']++;
                continue;
            }

            $nisn = $this->cleanId($st['nisn'] ?? null);
            $nipd = $this->cleanId($st['nis'] ?? null);
            $nik = $this->cleanId($st['nik'] ?? null);
            $rombel = $this->cleanStr($st['active_rombel'] ?? null);

            $kelasObj = null;
            if ($rombel) {
                $rk = mb_strtolower($rombel);
                if (isset($kelasCache[$rk])) {
                    $kelasObj = $kelasCache[$rk];
                } elseif ($targetYearId) {
                    $kelasObj = Kelas::create([
                        'tahun_ajaran_id' => $targetYearId,
                        'kode'            => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rombel)),
                        'nama'            => $rombel,
                        'tingkat'         => $this->normalizeTingkat($rombel),
                        'status'          => 'aktif',
                    ]);
                    $kelasCache[$rk] = $kelasObj;
                }
            }

            $raw = [
                'nama'                       => $nama,
                'nipd'                       => $nipd,
                'nisn'                       => $nisn,
                'nik'                        => $nik,
                'no_kk'                      => $this->cleanId($st['no_kk'] ?? null),
                'jk'                         => $this->normalizeJk($st['gender'] ?? null),
                'tempat_lahir'               => $this->cleanStr($st['birth_place'] ?? null),
                'tanggal_lahir'              => $this->normalizeDate($st['birth_date'] ?? null),
                'agama'                      => \App\Support\ReferenceMatcher::matchAgama($this->cleanStr($st['religion'] ?? null)) ?: null,
                'kebutuhan_khusus'           => $this->cleanStr($st['special_needs'] ?? null),
                'sekolah_asal'               => $this->cleanStr($st['previous_school'] ?? null),
                'tanggal_masuk'              => $this->normalizeDate($st['entry_date'] ?? null),
                'alamat'                     => $this->cleanStr($st['address'] ?? null),
                'alamat_jalan'               => $this->cleanStr($st['address'] ?? null),
                'rt'                         => $this->cleanStr($st['rt'] ?? null),
                'rw'                         => $this->cleanStr($st['rw'] ?? null),
                'dusun'                      => $this->cleanStr($st['dusun'] ?? null),
                'kelurahan'                  => $this->cleanStr($st['village'] ?? null),
                'kecamatan'                  => $this->cleanStr($st['district'] ?? null),
                'kabupaten'                  => $this->cleanStr($st['regency'] ?? null),
                'provinsi'                   => $this->cleanStr($st['province'] ?? null),
                'kode_pos'                   => $this->cleanStr($st['postal_code'] ?? null),
                'jenis_tinggal'              => $this->cleanStr($st['residence_type'] ?? null),
                'alat_transportasi'          => $this->cleanStr($st['transportation'] ?? null),
                'lintang'                    => $this->cleanStr($st['latitude'] ?? null),
                'bujur'                      => $this->cleanStr($st['longitude'] ?? null),
                'jarak_rumah_ke_sekolah_km'  => $st['distance_km'] ?? null,
                'telepon'                    => $this->cleanStr($st['home_phone'] ?? null),
                'hp'                         => $this->cleanStr($st['phone'] ?? null),
                'email'                      => $this->cleanStr($st['email'] ?? null),
                'skhun'                      => $this->cleanStr($st['skhun'] ?? null),
                'no_peserta_ujian_nasional'  => $this->cleanStr($st['un_participant_no'] ?? null),
                'no_seri_ijazah'             => $this->cleanStr($st['diploma_serial_no'] ?? null),
                'no_registrasi_akta_lahir'   => $this->cleanStr($st['birth_cert_reg_no'] ?? null),
                'penerima_kps'               => $this->boolToYaTidak($st['is_kps_recipient'] ?? null),
                'no_kps'                     => $this->cleanStr($st['kps_number'] ?? null),
                'penerima_kip'               => $this->boolToYaTidak($st['is_kip_recipient'] ?? null),
                'nomor_kip'                  => $this->cleanStr($st['kip_number'] ?? null),
                'nama_di_kip'                => $this->cleanStr($st['kip_name'] ?? null),
                'nomor_kks'                  => $this->cleanStr($st['kks_number'] ?? null),
                'layak_pip'                  => $this->boolToYaTidak($st['is_pip_eligible'] ?? null),
                'alasan_layak_pip'           => $this->cleanStr($st['pip_eligible_reason'] ?? null),
                'bank'                       => $this->cleanStr($st['bank_name'] ?? null),
                'nomor_rekening_bank'        => $this->cleanStr($st['bank_account_no'] ?? null),
                'rekening_atas_nama'         => $this->cleanStr($st['bank_account_holder'] ?? null),
                'ayah_nama'                  => $this->cleanStr($st['father_name'] ?? null),
                'ayah_tahun_lahir'           => $this->cleanStr($st['father_birth_year'] ?? null),
                'ayah_jenjang_pendidikan'    => $this->cleanStr($st['father_education'] ?? null),
                'ayah_pekerjaan'             => $this->cleanStr($st['father_occupation'] ?? null),
                'ayah_penghasilan'           => $this->cleanStr($st['father_income'] ?? null),
                'ayah_nik'                   => $this->cleanId($st['father_nik'] ?? null),
                'ibu_nama'                   => $this->cleanStr($st['mother_name'] ?? null),
                'ibu_tahun_lahir'            => $this->cleanStr($st['mother_birth_year'] ?? null),
                'ibu_jenjang_pendidikan'     => $this->cleanStr($st['mother_education'] ?? null),
                'ibu_pekerjaan'              => $this->cleanStr($st['mother_occupation'] ?? null),
                'ibu_penghasilan'            => $this->cleanStr($st['mother_income'] ?? null),
                'ibu_nik'                    => $this->cleanId($st['mother_nik'] ?? null),
                'wali_nama'                  => $this->cleanStr($st['guardian_name'] ?? null),
                'wali_tahun_lahir'           => $this->cleanStr($st['guardian_birth_year'] ?? null),
                'wali_jenjang_pendidikan'    => $this->cleanStr($st['guardian_education'] ?? null),
                'wali_pekerjaan'             => $this->cleanStr($st['guardian_occupation'] ?? null),
                'wali_penghasilan'           => $this->cleanStr($st['guardian_income'] ?? null),
                'wali_nik'                   => $this->cleanId($st['guardian_nik'] ?? null),
                'tinggi_badan'               => $st['height_cm'] ?? null,
                'berat_badan'                => $st['weight_kg'] ?? null,
                'lingkar_kepala'             => $st['head_circumference_cm'] ?? null,
                'anak_ke'                    => $st['child_order'] ?? null,
                'jml_saudara_kandung'        => $st['siblings_count'] ?? null,
                'rombel_saat_ini'            => $rombel,
                'class_id'                   => $kelasObj?->id,
                'id_kelas'                   => $kelasObj?->id,
                'tingkat'                    => $kelasObj?->tingkat ?: ($rombel ? $this->normalizeTingkat($rombel) : null),
            ];

            $payload = [];
            foreach ($raw as $col => $val) {
                if (isset($siswaCols[$col]) && $val !== null && $val !== '') {
                    $payload[$col] = $val;
                }
            }

            $existing = ($nisn ? ($byNisn[$nisn] ?? null) : null)
                ?? ($nipd ? ($byNipd[$nipd] ?? null) : null)
                ?? ($nik ? ($byNik[$nik] ?? null) : null)
                ?? ($byNama[mb_strtolower($nama)] ?? null);

            if ($existing) {
                if ($targetYearId && isset($siswaCols['school_year_id'])) {
                    $payload['school_year_id'] = $targetYearId;
                }
                $payload['status'] = 'Aktif';
                $changed = [];
                foreach ($payload as $k => $v) {
                    if ((string) ($existing->{$k} ?? '') !== (string) $v) {
                        $changed[$k] = $v;
                    }
                }
                if ($changed !== []) {
                    $existing->fill($changed);
                    $existing->save();
                    $stats['updated']++;
                } else {
                    $stats['unchanged']++;
                }
                $syncedSiswaIds[] = (int) $existing->id;
            } else {
                $payload['status'] = 'Aktif';
                if ($targetYearId && isset($siswaCols['school_year_id'])) {
                    $payload['school_year_id'] = $targetYearId;
                }
                if (isset($siswaCols['qr_token']) && empty($payload['qr_token'])) {
                    $payload['qr_token'] = Str::random(24);
                }
                $created = Siswa::create($payload);
                if ($nisn) $byNisn[$nisn] = $created;
                if ($nipd) $byNipd[$nipd] = $created;
                if ($nik) $byNik[$nik] = $created;
                $byNama[mb_strtolower($nama)] = $created;
                $syncedSiswaIds[] = (int) $created->id;
                $stats['created']++;
            }
        }

        // Non-destructively reconcile active students in target year: students not in BDC active list are marked Nonaktif
        // (never deleted; if they are alumni/exited, syncAlumniStudents() refines their status to Lulus/Pindah/Keluar).
        if ($targetYearId && $syncedSiswaIds !== [] && isset($siswaCols['status'], $siswaCols['school_year_id'])) {
            $deactivated = DB::table('siswa')
                ->where('school_year_id', $targetYearId)
                ->where('status', 'Aktif')
                ->whereNotIn('id', $syncedSiswaIds)
                ->update(['status' => 'Nonaktif', 'updated_at' => now()]);
            if ($deactivated > 0) {
                $stats['note'] = "{$deactivated} siswa lama yang tidak lagi berstatus aktif di Data Center ditandai Nonaktif (tanpa dihapus).";
            }
        }

        return $stats;
    }

    private function syncAlumniStudents(PendingRequest $client, ?int $targetYearId = null): array
    {
        $stats = $this->initEntityStats('Arsip Alumni / PD Keluar');
        if (!Schema::hasTable('alumni')) {
            $stats['skipped']++;
            return $stats;
        }

        $alumniCols = array_flip(Schema::getColumnListing('alumni'));
        $items = $this->fetchAllPages($client, '/students', ['mode' => 'full', 'status' => 'alumni', 'per_page' => 200]);
        $stats['fetched'] = count($items);

        // Preload active/nonaktif siswa in target year so graduated/exited students are also marked Lulus/Pindah/Keluar (non-destructive)
        $activeSiswaByNisn = [];
        $activeSiswaByNipd = [];
        $activeSiswaByNik = [];
        $activeSiswaByNama = [];
        if (Schema::hasTable('siswa')) {
            $activeRows = DB::table('siswa')
                ->select('id', 'nisn', 'nipd', 'nik', 'nama')
                ->whereIn('status', ['Aktif', 'Nonaktif'])
                ->when($targetYearId, fn ($q) => $q->where('school_year_id', $targetYearId))
                ->get();
            foreach ($activeRows as $sr) {
                if (!empty($sr->nisn)) $activeSiswaByNisn[trim((string) $sr->nisn)] = (int) $sr->id;
                if (!empty($sr->nipd)) $activeSiswaByNipd[trim((string) $sr->nipd)] = (int) $sr->id;
                if (!empty($sr->nik)) $activeSiswaByNik[trim((string) $sr->nik)] = (int) $sr->id;
                if (!empty($sr->nama)) $activeSiswaByNama[mb_strtolower(trim((string) $sr->nama))] = (int) $sr->id;
            }
        }
        $siswaStatusUpdated = 0;

        $byNisn = [];
        $byNipd = [];
        $byNik = [];
        $byNama = [];
        foreach (DB::table('alumni')->get() as $a) {
            if (!empty($a->nisn)) $byNisn[trim((string) $a->nisn)] = $a;
            if (!empty($a->nipd)) $byNipd[trim((string) $a->nipd)] = $a;
            if (!empty($a->nik)) $byNik[trim((string) $a->nik)] = $a;
            if (!empty($a->nama)) $byNama[mb_strtolower(trim((string) $a->nama))] = $a;
        }

        foreach ($items as $st) {
            $nama = $this->cleanStr($st['full_name'] ?? null);
            if (!$nama) {
                $stats['skipped']++;
                continue;
            }

            $nisn = $this->cleanId($st['nisn'] ?? null);
            $nipd = $this->cleanId($st['nis'] ?? null);
            $nik = $this->cleanId($st['nik'] ?? null);
            $exitDate = $this->normalizeDate($st['exit_date'] ?? null);
            $tahunLulus = !empty($st['graduation_year'])
                ? (string) $st['graduation_year']
                : ($exitDate ? substr($exitDate, 0, 4) : null);

            $exitType = strtolower(trim((string) ($st['exit_type'] ?? '')));
            $keluarKarena = match ($exitType) {
                'lulus' => 'Lulus',
                'mutasi_keluar' => 'Mutasi / Pindah',
                'mengundurkan_diri' => 'Mengundurkan Diri',
                'putus_sekolah' => 'Putus Sekolah',
                'wafat' => 'Wafat',
                default => ($this->cleanStr($st['exit_notes'] ?? null) ?: 'Lulus'),
            };

            $raw = [
                'nipd'                    => $nipd,
                'nama'                    => $nama,
                'jk'                      => $this->normalizeJk($st['gender'] ?? null),
                'nisn'                    => $nisn,
                'tempat_lahir'            => $this->cleanStr($st['birth_place'] ?? null),
                'tanggal_lahir'           => $this->normalizeDate($st['birth_date'] ?? null),
                'nik'                     => $nik,
                'agama'                   => \App\Support\ReferenceMatcher::matchAgama($this->cleanStr($st['religion'] ?? null)) ?: null,
                'kebutuhan_khusus'        => $this->cleanStr($st['special_needs'] ?? null),
                'alamat'                  => $this->cleanStr($st['address'] ?? null),
                'rt'                      => $this->cleanStr($st['rt'] ?? null),
                'rw'                      => $this->cleanStr($st['rw'] ?? null),
                'dusun'                   => $this->cleanStr($st['dusun'] ?? null),
                'kelurahan'               => $this->cleanStr($st['village'] ?? null),
                'kecamatan'               => $this->cleanStr($st['district'] ?? null),
                'kode_pos'                => $this->cleanStr($st['postal_code'] ?? null),
                'jenis_tinggal'           => $this->cleanStr($st['residence_type'] ?? null),
                'alat_transportasi'       => $this->cleanStr($st['transportation'] ?? null),
                'telepon'                 => $this->cleanStr($st['home_phone'] ?? null),
                'hp'                      => $this->cleanStr($st['phone'] ?? null),
                'email'                   => $this->cleanStr($st['email'] ?? null),
                'skhun'                   => $this->cleanStr($st['skhun'] ?? null),
                'penerima_kps'            => $this->boolToYaTidak($st['is_kps_recipient'] ?? null),
                'no_kps'                  => $this->cleanStr($st['kps_number'] ?? null),
                'ayah_nama'               => $this->cleanStr($st['father_name'] ?? null),
                'ayah_tahun_lahir'        => $this->cleanStr($st['father_birth_year'] ?? null),
                'ayah_jenjang_pendidikan' => $this->cleanStr($st['father_education'] ?? null),
                'ayah_pekerjaan'          => $this->cleanStr($st['father_occupation'] ?? null),
                'ayah_penghasilan'        => $this->cleanStr($st['father_income'] ?? null),
                'ibu_nama'                => $this->cleanStr($st['mother_name'] ?? null),
                'ibu_tahun_lahir'         => $this->cleanStr($st['mother_birth_year'] ?? null),
                'ibu_jenjang_pendidikan'  => $this->cleanStr($st['mother_education'] ?? null),
                'ibu_pekerjaan'           => $this->cleanStr($st['mother_occupation'] ?? null),
                'ibu_penghasilan'         => $this->cleanStr($st['mother_income'] ?? null),
                'wali_nama'               => $this->cleanStr($st['guardian_name'] ?? null),
                'wali_tahun_lahir'        => $this->cleanStr($st['guardian_birth_year'] ?? null),
                'wali_jenjang_pendidikan' => $this->cleanStr($st['guardian_education'] ?? null),
                'wali_pekerjaan'          => $this->cleanStr($st['guardian_occupation'] ?? null),
                'wali_penghasilan'        => $this->cleanStr($st['guardian_income'] ?? null),
                'keluar_karena'           => $keluarKarena,
                'tanggal_keluar'          => $exitDate,
                'tahun_lulus'             => $tahunLulus,
                'no_ijazah'               => $this->cleanStr($st['diploma_serial_no'] ?? null),
            ];

            $payload = [];
            foreach ($raw as $col => $val) {
                if (isset($alumniCols[$col]) && $val !== null && $val !== '') {
                    $payload[$col] = $val;
                }
            }

            $existing = ($nisn ? ($byNisn[$nisn] ?? null) : null)
                ?? ($nipd ? ($byNipd[$nipd] ?? null) : null)
                ?? ($nik ? ($byNik[$nik] ?? null) : null)
                ?? ($byNama[mb_strtolower($nama)] ?? null);

            if ($existing) {
                $changes = [];
                foreach ($payload as $k => $v) {
                    if ((string) ($existing->{$k} ?? '') !== (string) $v) {
                        $changes[$k] = $v;
                    }
                }
                if ($changes !== []) {
                    if (isset($alumniCols['updated_at'])) {
                        $changes['updated_at'] = now();
                    }
                    DB::table('alumni')->where('id', (int) $existing->id)->update($changes);
                    foreach ($changes as $ck => $cv) {
                        $existing->{$ck} = $cv;
                    }
                    $stats['updated']++;
                } else {
                    $stats['unchanged']++;
                }
            } else {
                if (isset($alumniCols['created_at'])) {
                    $payload['created_at'] = now();
                }
                if (isset($alumniCols['updated_at'])) {
                    $payload['updated_at'] = now();
                }
                $newId = DB::table('alumni')->insertGetId($payload);
                $newObj = (object) array_merge($payload, ['id' => $newId]);
                if ($nisn) $byNisn[$nisn] = $newObj;
                if ($nipd) $byNipd[$nipd] = $newObj;
                if ($nik) $byNik[$nik] = $newObj;
                $byNama[mb_strtolower($nama)] = $newObj;
                $stats['created']++;
            }

            // Non-destructively mark matching active siswa in target year as Lulus / Pindah / Keluar
            $activeSiswaId = ($nisn ? ($activeSiswaByNisn[$nisn] ?? null) : null)
                ?? ($nipd ? ($activeSiswaByNipd[$nipd] ?? null) : null)
                ?? ($nik ? ($activeSiswaByNik[$nik] ?? null) : null)
                ?? ($activeSiswaByNama[mb_strtolower($nama)] ?? null);
            if ($activeSiswaId) {
                $targetStatus = match ($exitType) {
                    'mutasi_keluar' => 'Pindah',
                    'mengundurkan_diri', 'putus_sekolah', 'wafat' => 'Keluar',
                    default => 'Lulus',
                };
                DB::table('siswa')->where('id', $activeSiswaId)->update([
                    'status'     => $targetStatus,
                    'updated_at' => now(),
                ]);
                $siswaStatusUpdated++;
            }
        }

        if ($siswaStatusUpdated > 0) {
            $stats['note'] = "{$siswaStatusUpdated} siswa aktif lama diperbarui statusnya menjadi Lulus/Keluar.";
        }

        return $stats;
    }

    private function syncSarpras(PendingRequest $client): array
    {
        $stats = $this->initEntityStats('Sarana, Prasarana & Profil Pelengkap');
        $ruangMap = [];
        $facCount = 0;
        $eqUnits = 0;
        $facilities = [];
        $equipment = [];
        $extProfile = [];

        // 1. Prasarana -> sarpras_ruang
        if (Schema::hasTable('sarpras_ruang')) {
            $ruangCols = array_flip(Schema::getColumnListing('sarpras_ruang'));
            $facilities = $this->fetchAllPages($client, '/sarpras/facilities', ['per_page' => 500]);
            $facCount = count($facilities);
            $stats['fetched'] += $facCount;

            $existingRuang = DB::table('sarpras_ruang')->get();
            $existingByKey = [];
            foreach ($existingRuang as $er) {
                $k = mb_strtolower(trim((string) $er->nama)) . '|' . mb_strtolower(trim((string) ($er->kode_ruang ?? '')));
                $existingByKey[$k] = $er;
                $ruangMap[mb_strtolower(trim((string) $er->nama))] = (int) $er->id;
            }

            // Track duplicate (name, code) occurrences in Dapodik so all rooms (e.g. 65/65) are preserved
            $seenBaseKey = [];

            foreach ($facilities as $f) {
                $nama = $this->cleanStr($f['name'] ?? null);
                if (!$nama) {
                    $stats['skipped']++;
                    continue;
                }
                $baseKode = $this->cleanStr($f['code_or_note'] ?? null) ?: Str::slug($nama);
                $lower = mb_strtolower($nama);
                $baseKey = $lower . '|' . mb_strtolower($baseKode);
                $seenBaseKey[$baseKey] = ($seenBaseKey[$baseKey] ?? 0) + 1;
                $kode = $seenBaseKey[$baseKey] > 1 ? ($baseKode . '-' . $seenBaseKey[$baseKey]) : $baseKode;
                $luas = isset($f['area_m2']) && is_numeric($f['area_m2']) ? round((float) $f['area_m2'], 2) : null;
                $jenis = str_contains($lower, 'lab') ? 'Laboratorium'
                    : (str_contains($lower, 'perpus') ? 'Perpustakaan'
                    : (str_contains($lower, 'km') || str_contains($lower, 'wc') || str_contains($lower, 'toilet') || str_contains($lower, 'bilik') ? 'Toilet / Sanitasi'
                    : (str_contains($lower, 'guru') || str_contains($lower, 'tu') || str_contains($lower, 'kepsek') || str_contains($lower, 'kepala') ? 'Ruang Pimpinan & GTK'
                    : (str_contains($lower, 'kelas') || preg_match('/\b(x|xi|xii)\b/i', $nama) ? 'Ruang Kelas' : 'Ruang Penunjang'))));

                $key = $lower . '|' . mb_strtolower($kode);
                $exists = $existingByKey[$key] ?? null;

                if ($exists) {
                    $upd = [];
                    if ($luas !== null && isset($ruangCols['luas']) && (float) ($exists->luas ?? 0) !== $luas) {
                        $upd['luas'] = $luas;
                    }
                    if ($upd !== []) {
                        if (isset($ruangCols['updated_at'])) $upd['updated_at'] = now();
                        DB::table('sarpras_ruang')->where('id', $exists->id)->update($upd);
                        $stats['updated']++;
                    } else {
                        $stats['unchanged']++;
                    }
                    $ruangMap[$lower] = (int) $exists->id;
                } else {
                    $ins = [
                        'nama'        => $nama,
                        'kode_ruang'  => $kode,
                        'jenis_ruang' => $jenis,
                        'luas'        => $luas,
                        'kondisi'     => 'Baik',
                    ];
                    $ins = array_intersect_key($ins, $ruangCols);
                    if (isset($ruangCols['created_at'])) $ins['created_at'] = now();
                    if (isset($ruangCols['updated_at'])) $ins['updated_at'] = now();
                    $newId = DB::table('sarpras_ruang')->insertGetId($ins);
                    $existingByKey[$key] = (object) array_merge($ins, ['id' => $newId]);
                    $ruangMap[$lower] = (int) $newId;
                    $stats['created']++;
                }
            }
        }

        // 2. Sarana -> sarpras_alat (aggregated cleanly by room + item + spec to avoid duplicates)
        if (Schema::hasTable('sarpras_alat')) {
            $alatCols = array_flip(Schema::getColumnListing('sarpras_alat'));
            $equipment = $this->fetchAllPages($client, '/sarpras/equipment', ['per_page' => 500]);
            $stats['fetched'] += count($equipment);

            // Group identical equipment lines in the same room so `sarpras_alat` stays clean & idempotent
            $grouped = [];
            foreach ($equipment as $eq) {
                $itemName = $this->cleanStr($eq['item_type'] ?? null);
                if (!$itemName) {
                    $stats['skipped']++;
                    continue;
                }
                $locName = $this->cleanStr($eq['location_name'] ?? ($eq['facility_name'] ?? null));
                $ruangId = $locName ? ($ruangMap[mb_strtolower($locName)] ?? null) : null;
                $spec = $this->cleanStr($eq['specification'] ?? null);
                $ownership = $this->cleanStr($eq['ownership_status'] ?? null) ?: 'Milik Sekolah';
                $specFull = trim(implode(' | ', array_filter([$spec, $locName && !$ruangId ? ('Lokasi: ' . $locName) : null])));

                $gKey = ($ruangId ?: 0) . '|' . mb_strtolower($itemName) . '|' . mb_strtolower($specFull);
                if (!isset($grouped[$gKey])) {
                    $grouped[$gKey] = [
                        'nama_alat'   => $itemName,
                        'kategori'    => $ownership,
                        'spesifikasi' => $specFull !== '' ? $specFull : null,
                        'jumlah'      => 0,
                        'good'        => 0,
                        'damaged'     => 0,
                        'ruang_id'    => $ruangId,
                    ];
                }
                $qty = (int) ($eq['quantity'] ?? 0);
                $eqUnits += $qty;
                $grouped[$gKey]['jumlah'] += $qty;
                $grouped[$gKey]['good'] += (int) ($eq['good_condition_qty'] ?? 0);
                $grouped[$gKey]['damaged'] += (int) ($eq['damaged_qty'] ?? 0);
            }

            $existingAlat = [];
            foreach (DB::table('sarpras_alat')->get() as $ea) {
                $k = ((int) ($ea->ruang_id ?? 0)) . '|' . mb_strtolower(trim((string) $ea->nama_alat)) . '|' . mb_strtolower(trim((string) ($ea->spesifikasi ?? '')));
                $existingAlat[$k] = $ea;
            }

            foreach ($grouped as $gKey => $g) {
                $kondisi = $g['damaged'] > 0
                    ? ($g['good'] === 0 ? 'Rusak Berat' : 'Rusak Ringan')
                    : 'Baik';

                $exists = $existingAlat[$gKey] ?? null;
                if ($exists) {
                    $upd = [];
                    if ((int) ($exists->jumlah ?? 0) !== (int) $g['jumlah']) $upd['jumlah'] = $g['jumlah'];
                    if ((string) ($exists->kondisi ?? '') !== $kondisi) $upd['kondisi'] = $kondisi;
                    if ($upd !== []) {
                        if (isset($alatCols['updated_at'])) $upd['updated_at'] = now();
                        DB::table('sarpras_alat')->where('id', $exists->id)->update($upd);
                        $stats['updated']++;
                    } else {
                        $stats['unchanged']++;
                    }
                } else {
                    $ins = [
                        'nama_alat'   => $g['nama_alat'],
                        'kategori'    => $g['kategori'],
                        'spesifikasi' => $g['spesifikasi'],
                        'jumlah'      => $g['jumlah'],
                        'kondisi'     => $kondisi,
                        'ruang_id'    => $g['ruang_id'],
                    ];
                    $ins = array_intersect_key($ins, $alatCols);
                    if (isset($alatCols['created_at'])) $ins['created_at'] = now();
                    if (isset($alatCols['updated_at'])) $ins['updated_at'] = now();
                    DB::table('sarpras_alat')->insert($ins);
                    $stats['created']++;
                }
            }
        }

        // 3. Data Pelengkap, Periodik, Sanitasi & Blockgrant -> settings JSON (zero schema change)
        $profileCount = 0;
        $grantsCount = 0;
        if (Schema::hasTable('settings')) {
            try {
                $ov = $this->getJsonOrFail($client, '/sarpras', ['per_page' => 1]);
                $summary = is_array($ov['summary'] ?? null) ? $ov['summary'] : [];
                $extProfile = is_array($ov['data']['extended_profile'] ?? null) ? $ov['data']['extended_profile'] : [];
                $grants = is_array($ov['data']['grants'] ?? null) ? $ov['data']['grants'] : [];

                // Fallback: if older BDC doesn't include extended_profile on /sarpras, read from /school?mode=full
                if ($extProfile === []) {
                    try {
                        $sc = $this->getJsonOrFail($client, '/school', ['mode' => 'full']);
                        $scExt = $sc['data']['sarpras_summary']['extended_profile'] ?? ($sc['data']['extended_profile'] ?? []);
                        if (is_array($scExt)) {
                            $extProfile = $scExt;
                        }
                    } catch (\Throwable) {
                    }
                }

                $profileCount = count($extProfile);
                $grantsCount = count($grants);

                $this->upsertSetting('sarpras_bdc_summary', json_encode($summary, JSON_UNESCAPED_UNICODE));
                $this->upsertSetting('sarpras_extended_profile', json_encode($extProfile, JSON_UNESCAPED_UNICODE));
                $this->upsertSetting('sarpras_blockgrants', json_encode($grants, JSON_UNESCAPED_UNICODE));
                $this->upsertSetting('sarpras_last_synced_at', now()->format('Y-m-d H:i:s'));
                $stats['fetched'] += $profileCount + $grantsCount;
            } catch (\Throwable) {
            }
        }

        // 4. Auto-populate Komputer & TIK -> sarpras_komputer (from BDC Sarana items matching komputer/server/laptop)
        $kompCount = 0;
        if (Schema::hasTable('sarpras_komputer') && $equipment !== []) {
            $kompCols = array_flip(Schema::getColumnListing('sarpras_komputer'));
            $kompGrouped = [];
            foreach ($equipment as $eq) {
                $itemName = $this->cleanStr($eq['item_type'] ?? null);
                if (!$itemName || !preg_match('/komputer|server|laptop|notebook|chromebook|\bpc\b|tablet/i', $itemName)) {
                    continue;
                }
                $locName = $this->cleanStr($eq['location_name'] ?? ($eq['facility_name'] ?? null)) ?: 'Umum';
                $ruangId = $ruangMap[mb_strtolower($locName)] ?? null;
                $spec = $this->cleanStr($eq['specification'] ?? null) ?: '-';
                $gk = mb_strtolower($itemName) . '|' . mb_strtolower($locName) . '|' . mb_strtolower($spec);
                if (!isset($kompGrouped[$gk])) {
                    $kompGrouped[$gk] = [
                        'item' => $itemName,
                        'loc' => $locName,
                        'ruang_id' => $ruangId,
                        'spec' => $spec,
                        'qty' => 0,
                        'good' => 0,
                        'damaged' => 0,
                    ];
                }
                $kompGrouped[$gk]['qty'] += (int) ($eq['quantity'] ?? 0);
                $kompGrouped[$gk]['good'] += (int) ($eq['good_condition_qty'] ?? 0);
                $kompGrouped[$gk]['damaged'] += (int) ($eq['damaged_qty'] ?? 0);
            }

            $existingKomp = [];
            foreach (DB::table('sarpras_komputer')->get() as $ek) {
                $existingKomp[mb_strtolower(trim((string) $ek->nama_komputer))] = $ek;
            }

            foreach ($kompGrouped as $kg) {
                $namaKomp = "{$kg['item']} ({$kg['loc']})";
                $specText = trim("{$kg['spec']} • {$kg['qty']} unit ({$kg['good']} Laik" . ($kg['damaged'] > 0 ? ", {$kg['damaged']} Tidak Laik" : '') . ')');
                $kondisi = $kg['damaged'] > 0 ? ($kg['good'] === 0 ? 'Rusak Berat' : 'Rusak Ringan') : 'Baik';
                $key = mb_strtolower($namaKomp);
                $exists = $existingKomp[$key] ?? null;

                if ($exists) {
                    $upd = [];
                    if ((string) ($exists->spesifikasi ?? '') !== $specText) $upd['spesifikasi'] = $specText;
                    if ((string) ($exists->kondisi ?? '') !== $kondisi) $upd['kondisi'] = $kondisi;
                    if ($kg['ruang_id'] && (int) ($exists->ruang_id ?? 0) !== (int) $kg['ruang_id']) $upd['ruang_id'] = $kg['ruang_id'];
                    if ($upd !== []) {
                        if (isset($kompCols['updated_at'])) $upd['updated_at'] = now();
                        DB::table('sarpras_komputer')->where('id', $exists->id)->update($upd);
                    }
                } else {
                    $ins = [
                        'nama_komputer' => $namaKomp,
                        'spesifikasi' => $specText,
                        'os' => '-',
                        'ip_address' => '-',
                        'ruang_id' => $kg['ruang_id'],
                        'kondisi' => $kondisi,
                    ];
                    $ins = array_intersect_key($ins, $kompCols);
                    if (isset($kompCols['created_at'])) $ins['created_at'] = now();
                    if (isset($kompCols['updated_at'])) $ins['updated_at'] = now();
                    DB::table('sarpras_komputer')->insert($ins);
                }
                $kompCount++;
            }
        }

        // 5. Auto-populate Bangunan / Gedung -> sarpras_tanah_bangunan (grouped by Dapodik building code R.1, R.2, ...)
        $bangunanCount = 0;
        if (Schema::hasTable('sarpras_tanah_bangunan') && $facilities !== []) {
            $tbCols = array_flip(Schema::getColumnListing('sarpras_tanah_bangunan'));
            $ownershipDefault = $this->cleanStr($extProfile['Status Kepemilikan'] ?? null) ?: 'Milik Negara';
            $bldgGroups = [];
            foreach ($facilities as $f) {
                $code = $this->cleanStr($f['code_or_note'] ?? null);
                if (!$code || !preg_match('/^(R\.\d+)/i', $code, $bm)) {
                    continue;
                }
                $bCode = strtoupper($bm[1]);
                if (!isset($bldgGroups[$bCode])) {
                    $bldgGroups[$bCode] = ['code' => $bCode, 'luas' => 0.0, 'rooms' => []];
                }
                $bldgGroups[$bCode]['luas'] += is_numeric($f['area_m2'] ?? null) ? (float) $f['area_m2'] : 0.0;
                $rName = $this->cleanStr($f['name'] ?? null);
                if ($rName) {
                    $bldgGroups[$bCode]['rooms'][] = $rName;
                }
            }
            uksort($bldgGroups, static fn ($a, $b) => (int) substr($a, 2) <=> (int) substr($b, 2));

            $existingTb = [];
            foreach (DB::table('sarpras_tanah_bangunan')->get() as $etb) {
                $existingTb[mb_strtolower(trim((string) $etb->nama))] = $etb;
            }

            foreach ($bldgGroups as $bg) {
                $bNama = "Bangunan {$bg['code']}";
                $bLuas = round($bg['luas'], 2);
                $roomList = array_values(array_unique($bg['rooms']));
                $lokasi = Str::limit(count($roomList) . ' ruang: ' . implode(', ', array_slice($roomList, 0, 4)) . (count($roomList) > 4 ? ', dll.' : ''), 180, '...');
                $key = mb_strtolower($bNama);
                $exists = $existingTb[$key] ?? null;

                if ($exists) {
                    $upd = [];
                    if (isset($tbCols['luas']) && (float) ($exists->luas ?? 0) !== $bLuas) $upd['luas'] = $bLuas;
                    if (isset($tbCols['lokasi']) && (string) ($exists->lokasi ?? '') !== $lokasi) $upd['lokasi'] = $lokasi;
                    if ($upd !== []) {
                        if (isset($tbCols['updated_at'])) $upd['updated_at'] = now();
                        DB::table('sarpras_tanah_bangunan')->where('id', $exists->id)->update($upd);
                    }
                } else {
                    $ins = [
                        'jenis' => 'Bangunan',
                        'nama' => $bNama,
                        'luas' => $bLuas,
                        'lokasi' => $lokasi,
                        'status_kepemilikan' => $ownershipDefault,
                        'kondisi' => 'Baik',
                        'deskripsi' => 'Otomatis direkap dari kode gedung Dapodik ' . $bg['code'] . ' (' . count($roomList) . ' ruangan).',
                    ];
                    $ins = array_intersect_key($ins, $tbCols);
                    if (isset($tbCols['created_at'])) $ins['created_at'] = now();
                    if (isset($tbCols['updated_at'])) $ins['updated_at'] = now();
                    DB::table('sarpras_tanah_bangunan')->insert($ins);
                }
                $bangunanCount++;
            }
        }

        $stats['note'] = sprintf(
            '%d Prasarana (%d Bangunan), %d unit Sarana (%d TIK/Komputer), %d Data Pelengkap/Sanitasi, %d Blockgrant.',
            $facCount,
            $bangunanCount,
            $eqUnits,
            $kompCount,
            $profileCount,
            $grantsCount
        );

        return $stats;
    }

    private function httpClient(string $baseUrl, string $token, int $timeout, bool $verifySsl): PendingRequest
    {
        $req = Http::baseUrl(rtrim($baseUrl, '/'))
            ->withToken($token)
            ->acceptJson()
            ->timeout($timeout)
            ->retry(2, 300, throw: false);

        if (!$verifySsl) {
            $req = $req->withoutVerifying();
        }

        return $req;
    }

    private function getJsonOrFail(PendingRequest $client, string $endpoint, array $query = []): array
    {
        $res = $client->get($endpoint, $query);
        if (!$res->successful()) {
            $body = $res->json();
            $msg = is_array($body) && !empty($body['message']) ? (string) $body['message'] : ('HTTP ' . $res->status());
            throw new \RuntimeException("Endpoint {$endpoint} gagal ({$res->status()}): {$msg}");
        }
        $json = $res->json();
        return is_array($json) ? $json : [];
    }

    private function fetchAllPages(PendingRequest $client, string $endpoint, array $query = []): array
    {
        $all = [];
        $page = 1;
        do {
            $json = $this->getJsonOrFail($client, $endpoint, array_merge($query, ['page' => $page]));
            $chunk = $json['data'] ?? [];
            if (is_array($chunk)) {
                foreach ($chunk as $row) {
                    $all[] = $row;
                }
            }
            $lastPage = (int) ($json['meta']['last_page'] ?? 1);
            $page++;
        } while ($page <= $lastPage && $page <= 100);

        return $all;
    }

    private function findExistingGtk(?string $nip, ?string $nuptk, ?string $nik, string $nama): ?Gtk
    {
        if ($nip) {
            $g = Gtk::where('nip', $nip)->first();
            if ($g) return $g;
        }
        if ($nuptk) {
            $g = Gtk::where('nuptk', $nuptk)->first();
            if ($g) return $g;
        }
        if ($nik) {
            $g = Gtk::where('nik', $nik)->first();
            if ($g) return $g;
        }
        return Gtk::whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower(trim($nama))])->first();
    }

    private function upsertSetting(string $key, string $value): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }
        $exists = DB::table('settings')->where('setting_key', $key)->exists();
        if ($exists) {
            DB::table('settings')->where('setting_key', $key)->update(['value' => $value]);
        } else {
            DB::table('settings')->insert(['setting_key' => $key, 'value' => $value]);
        }
    }

    private function initEntityStats(string $label): array
    {
        return [
            'label'     => $label,
            'fetched'   => 0,
            'created'   => 0,
            'updated'   => 0,
            'unchanged' => 0,
            'skipped'   => 0,
        ];
    }

    private function cleanStr(mixed $val): ?string
    {
        if ($val === null || is_array($val) || is_object($val)) {
            return null;
        }
        $s = trim((string) $val);
        return ($s === '' || $s === '-' || $s === 'null') ? null : $s;
    }

    private function cleanId(mixed $val): ?string
    {
        $s = $this->cleanStr($val);
        if ($s === null) {
            return null;
        }
        $s = preg_replace('/\s+/', '', $s);
        return $s !== '' ? $s : null;
    }

    private function normalizeJk(mixed $val): ?string
    {
        $s = strtoupper(trim((string) ($val ?? '')));
        if ($s === 'L' || str_starts_with($s, 'LAKI')) return 'L';
        if ($s === 'P' || str_starts_with($s, 'PEREMPUAN')) return 'P';
        return null;
    }

    private function normalizeDate(mixed $val): ?string
    {
        $s = $this->cleanStr($val);
        if ($s === null) return null;
        if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $s, $m)) {
            return $m[1];
        }
        $ts = strtotime($s);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function boolToYaTidak(mixed $val): ?string
    {
        if ($val === null) return null;
        if (is_bool($val)) return $val ? 'Ya' : 'Tidak';
        $s = strtolower(trim((string) $val));
        if (in_array($s, ['1', 'true', 'ya', 'yes'], true)) return 'Ya';
        if (in_array($s, ['0', 'false', 'tidak', 'no'], true)) return 'Tidak';
        return null;
    }

    private function normalizeTingkat(?string $raw): string
    {
        $s = strtoupper(trim((string) $raw));
        if (preg_match('/\b(12|XII)\b/', $s) || str_starts_with($s, 'XII')) return '12';
        if (preg_match('/\b(11|XI)\b/', $s) || str_starts_with($s, 'XI')) return '11';
        if (preg_match('/\b(10|X)\b/', $s) || str_starts_with($s, 'X')) return '10';
        return '10';
    }

    private function extractYear(mixed $val): ?int
    {
        $s = $this->cleanStr($val);
        if ($s === null) return null;
        if (preg_match('/\b((?:19|20)\d{2})\b/', $s, $m)) {
            return (int) $m[1];
        }
        return null;
    }

    private function cleanInt(mixed $val): ?int
    {
        $s = $this->cleanStr($val);
        if ($s === null) return null;
        $digits = preg_replace('/[^0-9-]/', '', $s);
        return ($digits !== '' && is_numeric($digits)) ? (int) $digits : null;
    }

    /**
     * Pull Guru Wali groups (Jenis Rombel 18) and their assigned student members from BDC `/api/v1/guru-wali`
     * and populate `siswa.guru_wali_id` for the active academic year.
     */
    private function syncGuruWali(PendingRequest $client, ?int $targetYearId): array
    {
        $stats = [
            'label'     => 'Anggota Guru Wali',
            'fetched'   => 0,
            'created'   => 0,
            'updated'   => 0,
            'unchanged' => 0,
            'skipped'   => 0,
            'note'      => '',
        ];

        if (!Schema::hasColumn('siswa', 'guru_wali_id')) {
            $stats['note'] = 'Kolom siswa.guru_wali_id belum tersedia.';
            return $stats;
        }

        $semQuery = [];
        try {
            $semRes = $client->get('/semesters', ['active_only' => 1]);
            if ($semRes->successful()) {
                $activeSems = $semRes->json('data') ?? [];
                if (!empty($activeSems[0]['id'])) {
                    $semQuery['semester_id'] = (int) $activeSems[0]['id'];
                }
            }
        } catch (\Throwable) {
        }

        $res = $client->get('/guru-wali', $semQuery);
        if ($res->status() === 404) {
            $stats['note'] = 'Endpoint /api/v1/guru-wali belum tersedia di server BENLUTU DATA CENTER.';
            return $stats;
        }
        if (!$res->successful()) {
            throw new \RuntimeException('Gagal mengambil data /guru-wali dari BDC (HTTP ' . $res->status() . ').');
        }

        $groups = $res->json('data') ?? [];
        if (!is_array($groups) || $groups === []) {
            $stats['note'] = 'Belum ada kelompok Guru Wali (Jenis Rombel 18) pada semester aktif di BDC. Impor file Absensi Dapodik (.xls) di BDC terlebih dahulu.';
            return $stats;
        }

        // Index GTK by NUPTK, NIP, NIK, and normalized nama
        $gtkByNuptk = [];
        $gtkByNip = [];
        $gtkByNik = [];
        $gtkByName = [];
        foreach (Gtk::select('id', 'nama', 'nip', 'nuptk', 'nik')->get() as $g) {
            $gid = (int) $g->id;
            $nuptk = preg_replace('/[^0-9]/', '', (string) ($g->nuptk ?? '')) ?? '';
            if ($nuptk !== '') $gtkByNuptk[$nuptk] = $gid;
            $nip = preg_replace('/[^0-9]/', '', (string) ($g->nip ?? '')) ?? '';
            if ($nip !== '') $gtkByNip[$nip] = $gid;
            $nik = preg_replace('/[^0-9]/', '', (string) ($g->nik ?? '')) ?? '';
            if ($nik !== '') $gtkByNik[$nik] = $gid;
            $norm = $this->normalizeLooseName((string) ($g->nama ?? ''));
            if ($norm !== '') $gtkByName[$norm] = $gid;
        }

        // Index active students in target school year by NISN (exact & trimmed), NIPD, and normalized nama
        $students = Siswa::where('status', 'Aktif')
            ->when($targetYearId, fn ($q) => $q->where('school_year_id', $targetYearId))
            ->get(['id', 'nisn', 'nipd', 'nama', 'guru_wali_id']);

        $stByNisn = [];
        $stByNisnTrim = [];
        $stByNipd = [];
        $stByName = [];
        foreach ($students as $st) {
            $nisn = preg_replace('/[^0-9]/', '', (string) ($st->nisn ?? '')) ?? '';
            if ($nisn !== '') {
                $stByNisn[$nisn] = $st;
                $trim = ltrim($nisn, '0');
                if ($trim !== '') $stByNisnTrim[$trim] = $st;
            }
            $nipd = preg_replace('/[^0-9]/', '', (string) ($st->nipd ?? '')) ?? '';
            if ($nipd !== '') $stByNipd[$nipd] = $st;
            $norm = $this->normalizeLooseName((string) ($st->nama ?? ''));
            if ($norm !== '') $stByName[$norm] = $st;
        }

        $matchedGroups = 0;
        $unmatchedTeachers = [];

        foreach ($groups as $grp) {
            $members = is_array($grp['members'] ?? null) ? $grp['members'] : [];
            $stats['fetched'] += count($members);

            $nuptk = preg_replace('/[^0-9]/', '', (string) ($grp['guru_wali_nuptk'] ?? '')) ?? '';
            $nip = preg_replace('/[^0-9]/', '', (string) ($grp['guru_wali_nip'] ?? '')) ?? '';
            $nik = preg_replace('/[^0-9]/', '', (string) ($grp['guru_wali_nik'] ?? '')) ?? '';
            $gwName = trim((string) ($grp['guru_wali_name'] ?? ''));
            $gwNorm = $this->normalizeLooseName($gwName);

            $gtkId = null;
            if ($nuptk !== '' && isset($gtkByNuptk[$nuptk])) {
                $gtkId = $gtkByNuptk[$nuptk];
            } elseif ($nip !== '' && isset($gtkByNip[$nip])) {
                $gtkId = $gtkByNip[$nip];
            } elseif ($nik !== '' && isset($gtkByNik[$nik])) {
                $gtkId = $gtkByNik[$nik];
            } elseif ($gwNorm !== '' && isset($gtkByName[$gwNorm])) {
                $gtkId = $gtkByName[$gwNorm];
            }

            if ($gtkId === null) {
                if ($gwName !== '') {
                    $unmatchedTeachers[] = $gwName;
                }
                $stats['skipped'] += count($members);
                continue;
            }

            $matchedGroups++;

            foreach ($members as $m) {
                $mNisn = preg_replace('/[^0-9]/', '', (string) ($m['nisn'] ?? '')) ?? '';
                $mNisnTrim = ltrim($mNisn, '0');
                $mNis = preg_replace('/[^0-9]/', '', (string) ($m['nis'] ?? '')) ?? '';
                $mNorm = $this->normalizeLooseName((string) ($m['full_name'] ?? ''));

                $student = null;
                if ($mNisn !== '' && isset($stByNisn[$mNisn])) {
                    $student = $stByNisn[$mNisn];
                } elseif ($mNisnTrim !== '' && isset($stByNisnTrim[$mNisnTrim])) {
                    $student = $stByNisnTrim[$mNisnTrim];
                } elseif ($mNis !== '' && isset($stByNipd[$mNis])) {
                    $student = $stByNipd[$mNis];
                } elseif ($mNorm !== '' && isset($stByName[$mNorm])) {
                    $student = $stByName[$mNorm];
                }

                if ($student === null) {
                    $stats['skipped']++;
                    continue;
                }

                $gwSvc = app(\App\Services\GuruWaliService::class);
                $targetYearObj = $targetYearId ? \App\Models\TahunAjaran::find($targetYearId) : \App\Models\TahunAjaran::current();
                $res = $gwSvc->upsertSingleAssignment(
                    $gtkId,
                    $student,
                    $targetYearObj,
                    'bdc_sync',
                    null,
                    null,
                    'Sinkronisasi anggota Guru Wali dari BENLUTU DATA CENTER'
                );

                if ($res === 'unchanged') {
                    $stats['unchanged']++;
                    continue;
                }

                $student->guru_wali_id = $gtkId;
                $stats['updated']++;
            }
        }

        $stats['note'] = sprintf(
            '%d/%d kelompok Guru Wali cocok%s.',
            $matchedGroups,
            count($groups),
            $unmatchedTeachers !== [] ? (' (belum cocok: ' . implode(', ', array_slice(array_unique($unmatchedTeachers), 0, 5)) . ')') : ''
        );

        return $stats;
    }

    /**
     * Pull Ekstrakurikuler groups (Jenis Rombel 51) + Pembina + Student member lists
     * from BENLUTU DATA CENTER (`GET /api/v1/ekstrakurikuler`) and populate `extracurriculars`
     * + `settings.ekskul_bdc_members_map` without requiring schema changes.
     */
    private function syncEkstrakurikuler(PendingRequest $client): array
    {
        $stats = $this->initEntityStats('Ekstrakurikuler (Pembina & Anggota)');

        if (!Schema::hasTable('extracurriculars')) {
            $stats['note'] = 'Tabel extracurriculars belum tersedia.';
            return $stats;
        }

        $res = $this->getJsonOrFail($client, '/ekstrakurikuler');
        $groups = is_array($res['data'] ?? null) ? $res['data'] : [];
        if ($groups === []) {
            $stats['note'] = 'Belum ada data Ekstrakurikuler di BENLUTU DATA CENTER (unggah Absensi*.xls terlebih dahulu).';
            return $stats;
        }

        $existingByLower = [];
        foreach (DB::table('extracurriculars')->get(['id', 'name', 'slug', 'description']) as $ex) {
            $existingByLower[mb_strtolower(trim((string) $ex->name))] = $ex;
        }

        $membersMap = [];
        $totalMembers = 0;

        foreach ($groups as $g) {
            $name = $this->cleanStr($g['name'] ?? null);
            if (!$name) {
                $stats['skipped']++;
                continue;
            }
            $stats['fetched']++;

            $pembina = $this->cleanStr($g['pembina_name'] ?? null) ?: '-';
            $semester = $this->cleanStr($g['semester_name'] ?? null) ?: '';
            $members = is_array($g['members'] ?? null) ? $g['members'] : [];
            $memberCount = count($members);
            $totalMembers += $memberCount;

            $autoDesc = "Pembina: {$pembina} • Anggota aktif: {$memberCount} siswa" . ($semester !== '' ? " ({$semester})" : '') . '.';

            $lowerKey = mb_strtolower($name);
            $existing = $existingByLower[$lowerKey] ?? null;

            $membersMap[$lowerKey] = [
                'name' => $name,
                'pembina_name' => $pembina,
                'pembina_nip' => $g['pembina_nip'] ?? null,
                'semester_name' => $semester,
                'member_count' => $memberCount,
                'members' => array_map(static fn (array $m): array => [
                    'nama' => (string) ($m['full_name'] ?? '-'),
                    'nisn' => (string) ($m['nisn'] ?? '-'),
                    'nis' => (string) ($m['nis'] ?? '-'),
                    'jk' => (string) ($m['gender'] ?? '-'),
                    'kelas' => (string) ($m['active_rombel'] ?? '-'),
                ], $members),
            ];

            if ($existing) {
                $curDesc = trim((string) ($existing->description ?? ''));
                // Only update description if blank or previously auto-generated by BDC sync (never overwrite manual prose)
                if ($curDesc === '' || str_starts_with($curDesc, 'Pembina:')) {
                    if ($curDesc !== $autoDesc) {
                        DB::table('extracurriculars')->where('id', $existing->id)->update([
                            'description' => $autoDesc,
                            'updated_at' => now(),
                        ]);
                        $stats['updated']++;
                    } else {
                        $stats['unchanged']++;
                    }
                } else {
                    $stats['unchanged']++;
                }
            } else {
                $baseSlug = Str::slug($name) ?: ('ekskul-' . time());
                $slug = $baseSlug;
                $suffix = 2;
                while (DB::table('extracurriculars')->where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $suffix;
                    $suffix++;
                }

                $newId = DB::table('extracurriculars')->insertGetId([
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $autoDesc,
                    'cover_image' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $existingByLower[$lowerKey] = (object) ['id' => $newId, 'name' => $name, 'slug' => $slug, 'description' => $autoDesc];
                $stats['created']++;
            }
        }

        if (Schema::hasTable('settings')) {
            $this->upsertSetting('ekskul_bdc_members_map', json_encode($membersMap, JSON_UNESCAPED_UNICODE));
            $this->upsertSetting('ekskul_bdc_last_synced_at', now()->format('Y-m-d H:i:s'));
        }

        $stats['note'] = sprintf('%d Ekstrakurikuler, %d total anggota siswa tersinkron.', count($membersMap), $totalMembers);

        return $stats;
    }

    private function normalizeLooseName(string $name): string
    {
        $clean = mb_strtolower(trim($name));
        $clean = preg_replace('/[^a-z0-9\s]/u', ' ', $clean) ?? $clean;
        return trim(preg_replace('/\s+/u', ' ', $clean) ?? $clean);
    }

    private function cleanDecimal(mixed $val): ?float
    {
        $s = $this->cleanStr($val);
        if ($s === null) return null;
        $clean = preg_replace('/[^0-9.,-]/', '', $s);
        if ($clean === '') return null;
        if (str_contains($clean, ',') && str_contains($clean, '.')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        } elseif (str_contains($clean, ',')) {
            $clean = str_replace(',', '.', $clean);
        }
        return is_numeric($clean) ? round((float) $clean, 2) : null;
    }
}
