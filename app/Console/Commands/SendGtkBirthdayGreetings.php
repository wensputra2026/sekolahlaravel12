<?php

namespace App\Console\Commands;

use App\Services\AbsensiService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SendGtkBirthdayGreetings extends Command
{
    protected $signature = 'school:send-gtk-birthdays
        {--dry-run : Simulasikan cek ulang tahun GTK hari ini tanpa mengirim WA ke Fonnte}
        {--force : Abaikan last_birthday_check hari ini}';

    protected $description = 'Kirim ucapan ulang tahun otomatis GTK ke Grup WA sekolah (fonnte_group_target) dan WA pribadi GTK via Fonnte.';

    public function handle(AbsensiService $absensiService): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $today = Carbon::now();
        $todayStr = $today->toDateString();
        $todayMd = $today->format('m-d');

        $waCfg = $absensiService->getWaReminderSettings();
        if (($waCfg['wa_birthday_gtk_enabled'] ?? '1') !== '1' && !$force) {
            $this->info('Fitur ucapan ulang tahun GTK otomatis sedang nonaktif.');
            return self::SUCCESS;
        }

        $settings = $absensiService->getSettings();
        $token = trim((string) ($settings->fonnte_token ?? ''));
        $groupTarget = trim((string) ($settings->fonnte_group_target ?? ''));

        if (!$dryRun && !$force && !empty($settings->last_birthday_check) && substr((string) $settings->last_birthday_check, 0, 10) === $todayStr) {
            $this->info("Ucapan ulang tahun GTK hari ini ({$todayStr}) sudah pernah dicek/dikirim.");
            return self::SUCCESS;
        }

        if ($token === '' && !$dryRun) {
            $this->warn('API Token Fonnte belum diisi. Pengiriman ucapan ulang tahun dibatalkan.');
            return self::SUCCESS;
        }

        if (!Schema::hasTable('gtk') || !Schema::hasColumn('gtk', 'tanggal_lahir')) {
            $this->warn('Tabel gtk atau kolom tanggal_lahir tidak ditemukan.');
            return self::SUCCESS;
        }

        $hasKeluar = Schema::hasColumn('gtk', 'keluar_karena');
        $gtks = DB::table('gtk')
            ->whereNotNull('tanggal_lahir')
            ->where('tanggal_lahir', '!=', '')
            ->when($hasKeluar, fn ($q) => $q->where(fn ($sub) => $sub->whereNull('keluar_karena')->orWhere('keluar_karena', '')))
            ->where(fn ($q) => $q->whereNull('status_kepegawaian')->orWhere('status_kepegawaian', '!=', 'Pensiun'))
            ->get(['id', 'nama', 'tanggal_lahir', 'hp']);

        $celebrants = [];
        foreach ($gtks as $gtk) {
            $dob = $this->parseBirthDate((string) $gtk->tanggal_lahir);
            if ($dob && $dob->format('m-d') === $todayMd) {
                $celebrants[] = [
                    'id' => $gtk->id,
                    'nama' => trim((string) $gtk->nama),
                    'hp' => trim((string) ($gtk->hp ?? '')),
                    'umur' => max(18, $today->year - $dob->year),
                ];
            }
        }

        if (empty($celebrants)) {
            $this->info(($dryRun ? '[DRY-RUN] ' : '') . "Tidak ada GTK yang berulang tahun hari ini ({$todayStr}).");
            if (!$dryRun && Schema::hasColumn('absensi_settings', 'last_birthday_check')) {
                DB::table('absensi_settings')->where('id', $settings->id)->update(['last_birthday_check' => $todayStr]);
            }
            return self::SUCCESS;
        }

        $schoolName = Schema::hasTable('school_identity')
            ? (string) (DB::table('school_identity')->value('nama_sekolah') ?: config('app.name'))
            : (string) config('app.name');

        $tglLabel = function_exists('format_tanggal_indo') ? format_tanggal_indo($todayStr) : $todayStr;
        $sent = 0;

        foreach ($celebrants as $c) {
            $groupMsg = "*SELAMAT ULANG TAHUN — {$schoolName}*\n\n"
                . "Shalom, Salve, Selamat Pagi Keluarga Besar {$schoolName}!\n\n"
                . "Hari ini ({$tglLabel}), kita bersama bersyukur dan mengucapkan *Selamat Ulang Tahun ke-{$c['umur']}* kepada:\n"
                . "*Bapak/Ibu {$c['nama']}*\n\n"
                . "Semoga selalu diberkati kesehatan, sukacita, panjang umur, dan semangat pengabdian dalam mendidik generasi penerus bangsa. Tuhan memberkati.";

            if ($groupTarget !== '') {
                if ($dryRun) {
                    $this->line("[DRY-RUN][GRUP] {$groupTarget} -> {$c['nama']} (ke-{$c['umur']})");
                    $sent++;
                } else {
                    $res = $absensiService->sendFonnte($groupTarget, $groupMsg);
                    if (!empty($res['status'])) {
                        $this->line("[TERKIRIM][GRUP] {$c['nama']} -> {$groupTarget}");
                        $sent++;
                    } else {
                        $this->warn("[GAGAL][GRUP] {$c['nama']}: " . ($res['detail'] ?? $res['message'] ?? 'Unknown'));
                    }
                }
            }

            if ($c['hp'] !== '') {
                $personalMsg = "*Selamat Ulang Tahun, Bapak/Ibu {$c['nama']}!*\n\n"
                    . "Keluarga Besar *{$schoolName}* mengucapkan Selamat Ulang Tahun ke-{$c['umur']} ({$tglLabel}).\n"
                    . "Semoga sehat selalu, penuh sukacita, dan senantiasa diberkati dalam setiap tugas pelayanan. Terima kasih atas dedikasi Bapak/Ibu.";
                if ($dryRun) {
                    $this->line("[DRY-RUN][PRIBADI] {$absensiService->normalizePhone($c['hp'])} -> {$c['nama']}");
                } else {
                    $absensiService->sendFonnte($c['hp'], $personalMsg);
                }
            }
        }

        if (!$dryRun && $sent > 0 && Schema::hasColumn('absensi_settings', 'last_birthday_check')) {
            DB::table('absensi_settings')->where('id', $settings->id)->update(['last_birthday_check' => $todayStr]);
        }

        $this->info(($dryRun ? '[DRY-RUN] ' : '') . "Selesai. Total ucapan ulang tahun GTK diproses: " . count($celebrants));
        return self::SUCCESS;
    }

    private function parseBirthDate(string $raw): ?Carbon
    {
        $clean = trim($raw);
        if ($clean === '' || $clean === '0000-00-00') {
            return null;
        }
        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $fmt) {
            try {
                return Carbon::createFromFormat($fmt, substr($clean, 0, 10));
            } catch (\Throwable) {
            }
        }
        try {
            return Carbon::parse($clean);
        } catch (\Throwable) {
            return null;
        }
    }
}
