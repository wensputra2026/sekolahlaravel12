<?php

namespace App\Console\Commands;

use App\Services\AbsensiService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SendAttendanceReminders extends Command
{
    protected $signature = 'school:send-wa-reminders {--dry-run : Simulasikan pengiriman tanpa mengirim pesan WA ke Fonnte}';

    protected $description = 'Kirim pengingat otomatis via WhatsApp Fonnte untuk jadwal mengajar dan GTK/Siswa yang belum absen.';

    private const HARI_MAP = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        0 => 'Minggu',
    ];

    public function handle(AbsensiService $absensiService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $now = Carbon::now();
        $hariIni = self::HARI_MAP[$now->dayOfWeek] ?? 'Minggu';

        if (in_array($hariIni, ['Sabtu', 'Minggu'], true)) {
            $this->info("Hari {$hariIni} (libur akhir pekan, 5 hari sekolah) — scheduler pengingat WA dilewati.");
            return self::SUCCESS;
        }

        $cfg = $absensiService->getWaReminderSettings();
        $absensiSettings = $absensiService->getSettings();
        $token = trim((string) ($absensiSettings->fonnte_token ?? ''));

        $anyEnabled = ($cfg['wa_reminder_schedule_enabled'] === '1')
            || ($cfg['wa_reminder_gtk_unattended_enabled'] === '1')
            || ($cfg['wa_reminder_siswa_unattended_enabled'] === '1');

        if (!$anyEnabled) {
            $this->info('Semua toggle pengingat WA otomatis sedang nonaktif.');
            return self::SUCCESS;
        }

        if ($token === '' && !$dryRun) {
            $this->warn('API Token Fonnte belum diisi di Pengaturan Absensi. Pengiriman dibatalkan.');
            return self::SUCCESS;
        }

        $schoolName = 'SMA Negeri Benlutu';
        if (Schema::hasTable('school_identity')) {
            $ident = DB::table('school_identity')->first(['nama_sekolah']);
            if (!empty($ident?->nama_sekolah)) {
                $schoolName = (string) $ident->nama_sekolah;
            }
        }

        $today = $now->format('Y-m-d');
        $sentCount = 0;

        if ($cfg['wa_reminder_schedule_enabled'] === '1') {
            $sentCount += $this->sendScheduleReminders($absensiService, $now, $today, $hariIni, $schoolName, (int) $cfg['wa_reminder_schedule_minutes'], $dryRun);
        }

        if ($cfg['wa_reminder_gtk_unattended_enabled'] === '1') {
            $sentCount += $this->sendGtkUnattendedReminders($absensiService, $now, $today, $schoolName, (string) $cfg['wa_reminder_gtk_time'], $dryRun);
        }

        if ($cfg['wa_reminder_siswa_unattended_enabled'] === '1') {
            $sentCount += $this->sendSiswaUnattendedReminders(
                $absensiService,
                $now,
                $today,
                $schoolName,
                (string) $cfg['wa_reminder_siswa_time'],
                (string) $cfg['wa_reminder_siswa_mode'],
                $dryRun
            );
        }

        $this->info(($dryRun ? '[DRY-RUN] ' : '') . "Selesai. Total notifikasi diproses: {$sentCount}");
        return self::SUCCESS;
    }

    private function sendScheduleReminders(
        AbsensiService $absensiService,
        Carbon $now,
        string $today,
        string $hariIni,
        string $schoolName,
        int $leadMinutes,
        bool $dryRun
    ): int {
        if (!Schema::hasTable('jadwal_pelajaran') || !Schema::hasTable('guru_mapel')) {
            return 0;
        }

        $leadMinutes = max(5, min(60, $leadMinutes ?: 15));
        $windowStart = $now->format('H:i:s');
        $windowEnd = $now->copy()->addMinutes($leadMinutes)->format('H:i:s');

        $activeTa = official_school_year();
        $rows = DB::table('jadwal_pelajaran as jp')
            ->join('guru_mapel as gm', 'gm.id', '=', 'jp.guru_mapel_id')
            ->join('gtk', 'gtk.id', '=', 'gm.gtk_id')
            ->join('mata_pelajaran as mp', 'mp.id', '=', 'gm.mata_pelajaran_id')
            ->join('kelas', 'kelas.id', '=', 'gm.kelas_id')
            ->when($activeTa && Schema::hasColumn('guru_mapel', 'tahun_ajaran_id'), fn ($q) => $q->where('gm.tahun_ajaran_id', $activeTa->id))
            ->where('jp.hari', $hariIni)
            ->where('jp.jam_mulai', '>=', $windowStart)
            ->where('jp.jam_mulai', '<=', $windowEnd)
            ->whereNotNull('gtk.hp')
            ->where('gtk.hp', '!=', '')
            ->select(
                'jp.id',
                'jp.jam_mulai',
                'jp.jam_selesai',
                'jp.ruangan',
                'gtk.nama as nama_guru',
                'gtk.hp',
                'mp.nama as nama_mapel',
                'kelas.nama as nama_kelas'
            )
            ->get();

        $count = 0;
        foreach ($rows as $row) {
            $cacheKey = "wa_rem_sched_{$today}_{$row->id}";
            if (Cache::has($cacheKey)) {
                continue;
            }

            $mulai = substr((string) $row->jam_mulai, 0, 5);
            $selesai = substr((string) $row->jam_selesai, 0, 5);
            $ruang = trim((string) ($row->ruangan ?: $row->nama_kelas));

            $msg = "*Pengingat Jadwal Mengajar — {$schoolName}*\n\n"
                . "Yth. Bapak/Ibu *{$row->nama_guru}*,\n"
                . "Sebentar lagi jadwal mengajar Anda akan dimulai:\n"
                . "• Mapel: *{$row->nama_mapel}*\n"
                . "• Kelas/Ruang: *{$row->nama_kelas}* ({$ruang})\n"
                . "• Waktu: *{$mulai} – {$selesai} WITA*\n\n"
                . "Mohon bersiap masuk kelas & mengisi Jurnal Mengajar setelah KBM. Terima kasih.";

            if ($this->dispatchMessage($absensiService, (string) $row->hp, $msg, $cacheKey, $dryRun, "Jadwal #{$row->id} -> {$row->nama_guru}")) {
                $count++;
            }
        }

        return $count;
    }

    private function sendGtkUnattendedReminders(
        AbsensiService $absensiService,
        Carbon $now,
        string $today,
        string $schoolName,
        string $triggerTime,
        bool $dryRun
    ): int {
        if (!$this->isWithinReminderWindow($now, $triggerTime)) {
            return 0;
        }

        $attendedIds = DB::table('absensi')
            ->where('tanggal', $today)
            ->whereNotNull('id_gtk')
            ->pluck('id_gtk')
            ->map(fn ($v) => (int) $v)
            ->all();

        $dinasLuarIds = Schema::hasTable('dinas_luar')
            ? DB::table('dinas_luar')
                ->where('tanggal_mulai', '<=', $today)
                ->where('tanggal_selesai', '>=', $today)
                ->pluck('id_gtk')
                ->map(fn ($v) => (int) $v)
                ->all()
            : [];

        $excludeIds = array_values(array_unique(array_merge($attendedIds, $dinasLuarIds)));

        $gtks = DB::table('gtk')
            ->where(fn ($q) => $q->whereNull('status_kepegawaian')->orWhere('status_kepegawaian', '!=', 'Pensiun'))
            ->whereNotNull('hp')
            ->where('hp', '!=', '')
            ->when(!empty($excludeIds), fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->get(['id', 'nama', 'hp']);

        $count = 0;
        $tglLabel = $now->locale('id')->translatedFormat('l, d F Y');

        foreach ($gtks as $gtk) {
            $cacheKey = "wa_rem_gtk_{$today}_{$gtk->id}";
            if (Cache::has($cacheKey)) {
                continue;
            }

            $msg = "*Pengingat Absensi GTK — {$schoolName}*\n\n"
                . "Yth. Bapak/Ibu *{$gtk->nama}*,\n"
                . "Sistem mencatat Anda belum melakukan absensi masuk hari ini ({$tglLabel}).\n\n"
                . "Silakan segera melakukan absensi melalui Portal GTK atau mengajukan izin/sakit jika berhalangan hadir. Terima kasih.";

            if ($this->dispatchMessage($absensiService, (string) $gtk->hp, $msg, $cacheKey, $dryRun, "GTK Belum Absen -> {$gtk->nama}")) {
                $count++;
            }
        }

        return $count;
    }

    private function sendSiswaUnattendedReminders(
        AbsensiService $absensiService,
        Carbon $now,
        string $today,
        string $schoolName,
        string $triggerTime,
        string $mode,
        bool $dryRun
    ): int {
        if (!$this->isWithinReminderWindow($now, $triggerTime)) {
            return 0;
        }

        $attendedSiswaIds = DB::table('absensi')
            ->where('tanggal', $today)
            ->whereNotNull('id_siswa')
            ->pluck('id_siswa')
            ->map(fn ($v) => (int) $v)
            ->all();

        $activeTa = official_school_year();
        $unattended = DB::table('siswa')
            ->leftJoin('kelas', 'kelas.id', '=', 'siswa.id_kelas')
            ->leftJoin('gtk as wk', 'wk.id', '=', 'kelas.wali_kelas_id')
            ->where('siswa.status', 'Aktif')
            ->when($activeTa && Schema::hasColumn('siswa', 'school_year_id'), fn ($q) => $q->where('siswa.school_year_id', $activeTa->id))
            ->when(!empty($attendedSiswaIds), fn ($q) => $q->whereNotIn('siswa.id', $attendedSiswaIds))
            ->select(
                'siswa.id',
                'siswa.nama',
                'siswa.no_wa_ortu',
                'siswa.id_kelas',
                'kelas.nama as nama_kelas',
                'wk.id as wali_id',
                'wk.nama as nama_wali',
                'wk.hp as hp_wali'
            )
            ->orderBy('kelas.nama')
            ->orderBy('siswa.nama')
            ->get();

        if ($unattended->isEmpty()) {
            return 0;
        }

        $count = 0;
        $tglLabel = $now->locale('id')->translatedFormat('l, d F Y');

        // 1. Ringkasan ke Wali Kelas (1 pesan per kelas — hemat kuota Fonnte)
        if ($mode === 'wali_kelas' || $mode === 'both') {
            $grouped = $unattended->groupBy('id_kelas');
            foreach ($grouped as $kelasId => $students) {
                $first = $students->first();
                if (empty($kelasId) || empty($first->hp_wali)) {
                    continue;
                }
                $cacheKey = "wa_rem_wk_kelas_{$today}_{$kelasId}";
                if (Cache::has($cacheKey)) {
                    continue;
                }

                $total = $students->count();
                $listNames = $students->take(20)->values()->map(fn ($s, $i) => ($i + 1) . '. ' . $s->nama)->implode("\n");
                $extra = $total > 20 ? "\n...dan " . ($total - 20) . ' siswa lainnya.' : '';

                $msg = "*Rekap Siswa Belum Absen — {$schoolName}*\n\n"
                    . "Yth. Wali Kelas *{$first->nama_kelas}* (Bapak/Ibu {$first->nama_wali}),\n"
                    . "Hingga pukul {$now->format('H:i')} ({$tglLabel}), terdapat *{$total} siswa* yang belum tercatat absen:\n\n"
                    . "{$listNames}{$extra}\n\n"
                    . "Mohon bantuan verifikasi melalui menu Absensi Kolektif Wali Kelas. Terima kasih.";

                if ($this->dispatchMessage($absensiService, (string) $first->hp_wali, $msg, $cacheKey, $dryRun, "Rekap Kelas {$first->nama_kelas} ({$total} siswa) -> {$first->nama_wali}")) {
                    $count++;
                }
            }
        }

        // 2. Pesan Langsung ke Orang Tua / Wali Siswa
        if ($mode === 'ortu' || $mode === 'both') {
            foreach ($unattended as $siswa) {
                if (empty($siswa->no_wa_ortu)) {
                    continue;
                }
                $cacheKey = "wa_rem_ortu_{$today}_{$siswa->id}";
                if (Cache::has($cacheKey)) {
                    continue;
                }

                $msg = "*Informasi Kehadiran Siswa — {$schoolName}*\n\n"
                    . "Yth. Orang Tua/Wali dari *{$siswa->nama}* (Kelas {$siswa->nama_kelas}),\n"
                    . "Hingga pukul {$now->format('H:i')} WITA ({$tglLabel}), putra/putri Bapak/Ibu belum tercatat melakukan absensi masuk di sekolah.\n\n"
                    . "Mohon konfirmasi kepada Wali Kelas apabila berhalangan hadir. Terima kasih.";

                if ($this->dispatchMessage($absensiService, (string) $siswa->no_wa_ortu, $msg, $cacheKey, $dryRun, "Ortu Siswa -> {$siswa->nama}")) {
                    $count++;
                }
            }
        }

        return $count;
    }

    private function isWithinReminderWindow(Carbon $now, string $triggerTime): bool
    {
        $parts = explode(':', trim($triggerTime));
        $h = (int) ($parts[0] ?? 7);
        $m = (int) ($parts[1] ?? 35);
        $target = $now->copy()->setTime($h, $m, 0);
        $cutoff = $now->copy()->setTime(12, 0, 0);

        return $now->greaterThanOrEqualTo($target) && $now->lessThan($cutoff);
    }

    private int $dispatchedInRun = 0;

    private bool $dailyCapHit = false;

    private function dispatchMessage(
        AbsensiService $absensiService,
        string $phone,
        string $message,
        string $cacheKey,
        bool $dryRun,
        string $label
    ): bool {
        if ($this->dailyCapHit) {
            return false;
        }

        $normalized = $absensiService->normalizePhone($phone);
        if (!$absensiService->isValidWaTarget($normalized)) {
            $this->warn("[LEWATI] {$label}: nomor WA tidak valid ({$phone}).");
            return false;
        }

        if ($dryRun) {
            $this->line("[DRY-RUN] {$label} ({$normalized})");
            return true;
        }

        // Anti-banned natural human pacing: random 4-9 second delay between consecutive messages
        if ($this->dispatchedInRun > 0) {
            sleep(random_int(4, 9));
        }

        // Subtle greeting variation so bulk messages are never 100% identical
        $greetings = ['Shalom, Salve,', 'Salam sejahtera,', 'Selamat pagi,'];
        $prefix = $greetings[$this->dispatchedInRun % count($greetings)];
        $variedMessage = "{$prefix}\n{$message}";

        $res = $absensiService->sendFonnte($phone, $variedMessage);
        if (!empty($res['cap_reached'])) {
            $this->dailyCapHit = true;
            $this->warn('[BATAS HARIAN] ' . ($res['message'] ?? 'Batas harian WA tercapai.'));
            return false;
        }

        if (!empty($res['status'])) {
            $this->dispatchedInRun++;
            Cache::put($cacheKey, 1, Carbon::now()->endOfDay());
            $this->line("[TERKIRIM] {$label}");
            return true;
        }

        $this->warn("[GAGAL] {$label}: " . ($res['detail'] ?? $res['message'] ?? 'Unknown error'));
        return false;
    }
}
