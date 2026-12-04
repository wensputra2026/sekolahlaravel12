<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AbsensiService
{
    /**
     * Retrieve or initialize the active absensi_settings row.
     */
    public function getSettings(): object
    {
        $settings = DB::table('absensi_settings')->first();
        if (!$settings) {
            DB::table('absensi_settings')->insert([
                'latitude' => '-9.892500',
                'longitude' => '124.217100',
                'radius' => 100,
                'fonnte_token' => '',
                'fonnte_group_target' => '',
                'allow_outside_siswa' => 0,
                'jam_masuk_mulai' => '06:00:00',
                'jam_masuk_selesai' => '07:30:00',
                'jam_pulang_mulai' => '14:00:00',
                'jam_pulang_selesai' => '17:00:00',
                'jam_pulang_jumat_mulai' => '11:00:00',
                'jam_pulang_jumat_selesai' => '14:00:00',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $settings = DB::table('absensi_settings')->first();
        }

        return $settings;
    }

    /**
     * Normalize HH:MM to HH:MM:00.
     */
    public function normalizeTime(?string $val, string $default): string
    {
        $v = trim((string) $val);
        if ($v === '') {
            return $default;
        }
        if (strlen($v) === 5) {
            return $v . ':00';
        }
        return $v;
    }

    /**
     * Calculate Haversine distance in meters between two GPS coordinates.
     */
    public function calculateDistanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) * sin($dLng / 2);
        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return $earthRadius * $c;
    }

    /**
     * Normalize Indonesian phone number to 62xxx (or extract clean @g.us group ID).
     */
    public function normalizePhone(string $target): string
    {
        $target = trim($target);
        if (str_contains(strtolower($target), '@g.us')) {
            if (preg_match('/([0-9\-]+@g\.us)/i', $target, $m)) {
                return strtolower($m[1]);
            }
            return strtolower($target);
        }
        $clean = preg_replace('/[^0-9]/', '', $target);
        if (str_starts_with($clean, '0')) {
            return '62' . substr($clean, 1);
        }
        return $clean;
    }

    /**
     * Validate Indonesian mobile number format (or WA group @g.us) to avoid bounce-rate bans.
     */
    public function isValidWaTarget(string $normalizedTarget): bool
    {
        if ($normalizedTarget === '') {
            return false;
        }
        if (str_contains($normalizedTarget, '@g.us')) {
            return (bool) preg_match('/^[0-9\-]+@g\.us$/', $normalizedTarget);
        }
        return (bool) preg_match('/^628[0-9]{7,12}$/', $normalizedTarget);
    }

    /**
     * Get today's total outbound WA message count tracked for anti-ban daily cap.
     */
    public function getTodayWaSentCount(): int
    {
        try {
            return (int) Cache::get('fonnte_daily_sent_' . date('Y-m-d'), 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Send WhatsApp message via Fonnte API with built-in Anti-Banned safeguards:
     * - Phone format validation (prevents invalid-number bounces)
     * - Daily safety cap (for automated personal messages)
     * - Natural typing indicator (`typing=true`) & Fonnte delay (`5-12`)
     */
    public function sendFonnte(string $target, string $message, ?string $tokenOverride = null, bool $bypassCap = false): array
    {
        $settings = $this->getSettings();
        $token = trim((string) ($tokenOverride ?: ($settings->fonnte_token ?? '')));
        $normalizedTarget = $this->normalizePhone($target);

        if (!$this->isValidWaTarget($normalizedTarget)) {
            return ['status' => false, 'message' => 'Nomor WA tujuan tidak valid (harus format HP Indonesia 08xx/628xx atau ID Grup @g.us).'];
        }

        if ($token === '') {
            return [
                'status' => false,
                'message' => 'Token Fonnte belum dikonfigurasi. Silakan isi & simpan API Token Fonnte terlebih dahulu.',
            ];
        }

        $isGroup = str_contains($normalizedTarget, '@g.us');
        $waCfg = $this->getWaReminderSettings();
        $dailyLimit = max(20, min(1000, (int) ($waCfg['wa_daily_limit'] ?? 150)));
        $sentToday = $this->getTodayWaSentCount();

        if (!$bypassCap && !$isGroup && $sentToday >= $dailyLimit) {
            return [
                'status' => false,
                'cap_reached' => true,
                'message' => "Batas pengaman anti-banned harian tercapai ({$sentToday}/{$dailyLimit} pesan hari ini). Pengiriman pribadi dijeda otomatis sampai besok.",
            ];
        }

        try {
            $postFields = [
                'target' => $normalizedTarget,
                'message' => $message,
            ];
            if ($isGroup || $bypassCap) {
                $postFields['delay'] = '0';
            } else {
                $postFields['countryCode'] = '62';
                $postFields['typing'] = 'true';
                $postFields['delay'] = '5-12';
            }

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => 'https://api.fonnte.com/send',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => $postFields,
                CURLOPT_HTTPHEADER => [
                    'Authorization: ' . $token,
                ],
            ]);
            $raw = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);

            if ($err) {
                Log::warning('Fonnte curl error', ['target' => $normalizedTarget, 'error' => $err]);
                return ['status' => false, 'target' => $normalizedTarget, 'message' => 'Koneksi gagal: ' . $err];
            }

            $decoded = json_decode((string) $raw, true) ?: [];
            $ok = !empty($decoded['status']) && $httpCode < 400;
            if ($ok) {
                try {
                    $cacheKey = 'fonnte_daily_sent_' . date('Y-m-d');
                    Cache::put($cacheKey, $sentToday + 1, now()->endOfDay()->addHour());
                } catch (\Throwable) {
                }
            } else {
                Log::warning('Fonnte send rejected', ['target' => $normalizedTarget, 'http' => $httpCode, 'response' => $decoded ?: $raw]);
            }

            return [
                'status' => $ok,
                'target' => $normalizedTarget,
                'detail' => $decoded['detail'] ?? ($decoded['reason'] ?? ($decoded['message'] ?? ($ok ? 'Terkirim' : 'Gagal mengirim pesan'))),
                'fonnte' => $decoded,
            ];
        } catch (\Throwable $e) {
            Log::warning('Fonnte exception', ['target' => $normalizedTarget, 'error' => $e->getMessage()]);
            return ['status' => false, 'target' => $normalizedTarget, 'message' => $e->getMessage()];
        }
    }

    /**
     * Build monthly or daily logs merged with Dinas Luar entries.
     */
    public function getMergedLogsForPeriod(string $startDate, string $endDate, ?string $peran = null, ?string $status = null): array
    {
        $rows = DB::table('absensi')
            ->leftJoin('gtk', 'gtk.id', '=', 'absensi.id_gtk')
            ->leftJoin('siswa', 'siswa.id', '=', 'absensi.id_siswa')
            ->select(
                'absensi.*',
                'gtk.nama as nama_gtk',
                'gtk.nip as nip_gtk',
                'siswa.nama as nama_siswa',
                'siswa.nisn as nisn_siswa',
                DB::raw('COALESCE(gtk.nama, siswa.nama) as nama_lengkap'),
                DB::raw('COALESCE(gtk.nip, siswa.nisn) as nomor_induk'),
                DB::raw('CASE WHEN absensi.id_gtk IS NOT NULL THEN "GTK" ELSE "Siswa" END as peran')
            )
            ->whereBetween('absensi.tanggal', [$startDate, $endDate])
            ->when($peran === 'GTK', fn ($q) => $q->whereNotNull('absensi.id_gtk'))
            ->when($peran === 'Siswa', fn ($q) => $q->whereNotNull('absensi.id_siswa'))
            ->when($status, fn ($q) => $q->where('absensi.status', $status))
            ->orderBy('absensi.tanggal', 'desc')
            ->orderBy('absensi.jam', 'desc')
            ->get()
            ->map(fn ($r) => (array) $r)
            ->all();

        // Merge Dinas Luar spans when GTK is included
        if ($peran !== 'Siswa' && (!$status || $status === 'Dinas Luar') && Schema::hasTable('dinas_luar')) {
            $dinasLuar = DB::table('dinas_luar')
                ->join('gtk', 'gtk.id', '=', 'dinas_luar.id_gtk')
                ->select('dinas_luar.*', 'gtk.nama as nama_gtk', 'gtk.nip as nip_gtk')
                ->where('dinas_luar.tanggal_mulai', '<=', $endDate)
                ->where('dinas_luar.tanggal_selesai', '>=', $startDate)
                ->get();

            foreach ($dinasLuar as $dl) {
                $curr = max(strtotime($startDate), strtotime($dl->tanggal_mulai));
                $end = min(strtotime($endDate), strtotime($dl->tanggal_selesai));
                while ($curr <= $end) {
                    $rows[] = [
                        'id' => null,
                        'tanggal' => date('Y-m-d', $curr),
                        'jam' => '00:00:00',
                        'id_gtk' => $dl->id_gtk,
                        'id_siswa' => null,
                        'nama_gtk' => $dl->nama_gtk,
                        'nip_gtk' => $dl->nip_gtk,
                        'nama_siswa' => null,
                        'nisn_siswa' => null,
                        'nama_lengkap' => $dl->nama_gtk,
                        'nomor_induk' => $dl->nip_gtk,
                        'peran' => 'GTK',
                        'jenis' => 'Dinas Luar',
                        'status' => 'Dinas Luar',
                        'status_konfirmasi' => 'Disetujui',
                        'jarak' => 0,
                        'device_info' => 'Surat: ' . ($dl->nomor_surat ?: '-') . ($dl->keterangan ? ' (' . $dl->keterangan . ')' : ''),
                        'keterangan' => 'Surat: ' . ($dl->nomor_surat ?: '-') . ($dl->keterangan ? ' - ' . $dl->keterangan : ''),
                        'foto' => null,
                        'lampiran' => null,
                    ];
                    $curr = strtotime('+1 day', $curr);
                }
            }
        }

        return $rows;
    }

    /**
     * Retrieve automated Fonnte WA reminder scheduler preferences from `settings`.
     */
    public function getWaReminderSettings(): array
    {
        $defaults = [
            'wa_reminder_schedule_enabled' => '0',
            'wa_reminder_schedule_minutes' => '15',
            'wa_reminder_gtk_unattended_enabled' => '0',
            'wa_reminder_gtk_time' => '07:35',
            'wa_reminder_siswa_unattended_enabled' => '0',
            'wa_reminder_siswa_time' => '07:45',
            'wa_reminder_siswa_mode' => 'wali_kelas',
            'wa_parent_notify_enabled' => '0',
            'wa_parent_notify_events' => 'alert_only',
            'wa_birthday_gtk_enabled' => '1',
            'wa_group_gtk_absen_enabled' => '1',
            'wa_daily_limit' => '150',
            'strict_school_location' => '1',
        ];

        if (!Schema::hasTable('settings')) {
            return $defaults;
        }

        $stored = DB::table('settings')
            ->whereIn('setting_key', array_keys($defaults))
            ->pluck('value', 'setting_key')
            ->toArray();

        return array_merge($defaults, array_map(fn ($v) => (string) $v, $stored));
    }

    /**
     * Persist automated Fonnte WA reminder scheduler preferences into `settings`.
     */
    public function saveWaReminderSettings(array $values): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $allowed = [
            'wa_reminder_schedule_enabled',
            'wa_reminder_schedule_minutes',
            'wa_reminder_gtk_unattended_enabled',
            'wa_reminder_gtk_time',
            'wa_reminder_siswa_unattended_enabled',
            'wa_reminder_siswa_time',
            'wa_reminder_siswa_mode',
            'wa_parent_notify_enabled',
            'wa_parent_notify_events',
            'wa_birthday_gtk_enabled',
            'wa_group_gtk_absen_enabled',
            'wa_daily_limit',
            'strict_school_location',
        ];

        $hasUpdatedAt = Schema::hasColumn('settings', 'updated_at');

        foreach ($allowed as $key) {
            if (!array_key_exists($key, $values)) {
                continue;
            }
            $payload = ['value' => (string) $values[$key]];
            if ($hasUpdatedAt) {
                $payload['updated_at'] = now();
            }
            DB::table('settings')->updateOrInsert(['setting_key' => $key], $payload);
        }
    }

    /**
     * Send automatic real-time WhatsApp attendance notification to student's parent/guardian via Fonnte.
     * Safe & non-blocking: skips silently if disabled, missing token, or missing parent WA number.
     */
    public function notifyParentAttendance(
        int $siswaId,
        string $jenis,
        string $status,
        string $tanggal,
        string $jam,
        ?string $keterangan = null
    ): void {
        try {
            $waCfg = $this->getWaReminderSettings();
            if (($waCfg['wa_parent_notify_enabled'] ?? '0') !== '1') {
                return;
            }

            $settings = $this->getSettings();
            if (trim((string) ($settings->fonnte_token ?? '')) === '') {
                return;
            }

            $mode = $waCfg['wa_parent_notify_events'] ?? 'all';
            $statusLower = strtolower(trim($status));
            if ($mode === 'alert_only' && $statusLower === 'hadir') {
                return;
            }

            if (!Schema::hasTable('siswa')) {
                return;
            }

            $student = DB::table('siswa')
                ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
                ->where('siswa.id', $siswaId)
                ->select('siswa.nama', 'siswa.nisn', 'siswa.no_wa_ortu', 'kelas.nama as nama_kelas')
                ->first();

            $parentPhone = trim((string) ($student->no_wa_ortu ?? ''));
            if (!$student || $parentPhone === '') {
                return;
            }

            $schoolName = 'Sekolah';
            if (Schema::hasTable('school_identity')) {
                $schoolName = (string) (DB::table('school_identity')->value('nama_sekolah') ?: $schoolName);
            }

            $jamShort = substr($jam, 0, 5);
            $kelasLabel = $student->nama_kelas ?: '-';
            $tglLabel = function_exists('format_tanggal_indo') ? format_tanggal_indo($tanggal) : $tanggal;
            $ketLine = ($keterangan && trim($keterangan) !== '') ? "\n• Keterangan: " . trim($keterangan) : '';

            $msg = "*Notifikasi Presensi Siswa — {$schoolName}*\n\n"
                . "Yth. Bapak/Ibu Orang Tua/Wali dari *{$student->nama}* (Kelas {$kelasLabel}),\n"
                . "Kami menginformasikan status presensi putra/putri Anda:\n"
                . "• Jenis: *Absen {$jenis}*\n"
                . "• Status: *{$status}*\n"
                . "• Tanggal: {$tglLabel}\n"
                . "• Pukul: {$jamShort}{$ketLine}\n\n"
                . "Terima kasih atas kerja sama Bapak/Ibu dalam memantau kedisiplinan peserta didik.";

            $this->sendFonnte($parentPhone, $msg);
        } catch (\Throwable) {
            // Never disrupt attendance submission if WA gateway is slow/unreachable
        }
    }

    /**
     * Send real-time GTK attendance report to school WhatsApp group (`fonnte_group_target`) via Fonnte.
     */
    public function notifyGroupGtkAttendance(
        object $gtk,
        string $jenis,
        string $status,
        string $tanggal,
        string $jam,
        ?string $keterangan = null,
        ?float $jarak = null
    ): void {
        try {
            $waCfg = $this->getWaReminderSettings();
            if (($waCfg['wa_group_gtk_absen_enabled'] ?? '1') !== '1') {
                return;
            }

            $settings = $this->getSettings();
            $token = trim((string) ($settings->fonnte_token ?? ''));
            $groupTarget = $this->normalizePhone((string) ($settings->fonnte_group_target ?? ''));
            if ($token === '' || $groupTarget === '') {
                $this->recordLastGroupWaStatus(false, $groupTarget ?: '-', 'Token Fonnte atau ID Grup WA belum diisi.', $gtk->nama ?? 'GTK', $jenis, $status);
                return;
            }

            $schoolName = Schema::hasTable('school_identity')
                ? (string) (DB::table('school_identity')->value('nama_sekolah') ?: 'Sekolah')
                : 'Sekolah';

            $tglLabel = function_exists('format_tanggal_indo') ? format_tanggal_indo($tanggal) : $tanggal;
            $jamShort = substr($jam, 0, 5);
            $ketLine = ($keterangan && trim($keterangan) !== '') ? "\n• Keterangan: " . trim($keterangan) : '';
            $jarakLine = ($jarak !== null && $jarak > 0) ? "\n• Jarak: " . round($jarak) . ' meter' : '';

            $msg = "*Laporan Presensi GTK — {$schoolName}*\n\n"
                . "• Nama: *{$gtk->nama}*\n"
                . "• Jenis: *Absen {$jenis}*\n"
                . "• Status: *{$status}*\n"
                . "• Tanggal: {$tglLabel}\n"
                . "• Pukul: {$jamShort}{$jarakLine}{$ketLine}";

            $res = $this->sendFonnte($groupTarget, $msg, null, true);
            $this->recordLastGroupWaStatus(
                !empty($res['status']),
                $groupTarget,
                (string) ($res['detail'] ?? $res['message'] ?? ''),
                $gtk->nama ?? 'GTK',
                $jenis,
                $status
            );
        } catch (\Throwable $e) {
            $this->recordLastGroupWaStatus(false, '-', $e->getMessage(), $gtk->nama ?? 'GTK', $jenis, $status);
        }
    }

    public function getLastGroupWaStatus(): ?array
    {
        try {
            $val = Cache::get('fonnte_last_group_status');
            return is_array($val) ? $val : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function recordLastGroupWaStatus(bool $ok, string $target, string $detail, string $gtkName, string $jenis, string $status): void
    {
        try {
            Cache::put('fonnte_last_group_status', [
                'ok' => $ok,
                'target' => $target,
                'detail' => $detail,
                'gtk_name' => $gtkName,
                'jenis' => $jenis,
                'status' => $status,
                'sent_at' => now()->format('d/m/Y H:i:s'),
            ], now()->addDays(7));
        } catch (\Throwable) {
        }
    }
}
