<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ScheduledCloudBackup extends Command
{
    protected $signature = 'school:backup-cloud {--force : Jalankan backup cloud sekarang meskipun toggle jadwal otomatis nonaktif}';

    protected $description = 'Buat backup database terkompresi (.sql.gz), terapkan retensi lokal, dan kirim otomatis ke Telegram Bot / Google Drive Webhook.';

    public function handle(): int
    {
        $cfg = $this->getConfig();
        $force = (bool) $this->option('force');

        if (!$force && $cfg['backup_auto_enabled'] !== '1') {
            $this->info('Auto-backup cloud terjadwal sedang nonaktif.');
            return self::SUCCESS;
        }

        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $dbName = (string) config('database.connections.mysql.database', 'school');
        $useGz = function_exists('gzopen');
        $filename = 'auto_backup_' . $dbName . '_' . date('Ymd_His') . ($useGz ? '.sql.gz' : '.sql');
        $path = $dir . DIRECTORY_SEPARATOR . $filename;

        try {
            $this->dumpDatabase($path, $dbName, $useGz);
        } catch (\Throwable $e) {
            $this->saveStatus('Gagal membuat dump SQL: ' . $e->getMessage());
            $this->error('Backup gagal: ' . $e->getMessage());
            return self::FAILURE;
        }

        $sizeKb = round(filesize($path) / 1024, 1);
        $statuses = ["Backup lokal {$filename} ({$sizeKb} KB) OK"];

        // 1. Retention cleanup for old auto_backup_* files
        $keepDays = max(3, min(90, (int) $cfg['backup_retention_days']));
        $cutoff = time() - ($keepDays * 86400);
        foreach (glob($dir . '/auto_backup_*') ?: [] as $oldFile) {
            if ($oldFile !== $path && filemtime($oldFile) < $cutoff) {
                @unlink($oldFile);
            }
        }

        // 2. Upload to Telegram Bot (if configured)
        $tgToken = trim($cfg['backup_telegram_bot_token']);
        $tgChat = trim($cfg['backup_telegram_chat_id']);
        if ($tgToken !== '' && $tgChat !== '') {
            $tgOk = $this->uploadToTelegram($tgToken, $tgChat, $path, $filename, $dbName, $sizeKb);
            $statuses[] = $tgOk ? 'Telegram Cloud OK' : 'Telegram gagal (cek Bot Token/Chat ID)';
        }

        // 3. Upload to Google Drive / Custom Webhook URL (if configured)
        $webhookUrl = trim($cfg['backup_webhook_url']);
        if ($webhookUrl !== '' && preg_match('#^https://#i', $webhookUrl)) {
            $whOk = $this->uploadToWebhook($webhookUrl, $path, $filename, $dbName);
            $statuses[] = $whOk ? 'Cloud Webhook OK' : 'Cloud Webhook gagal';
        }

        $summary = implode(' • ', $statuses);
        $this->saveStatus($summary);
        $this->info($summary);

        return self::SUCCESS;
    }

    private function dumpDatabase(string $path, string $dbName, bool $useGz): void
    {
        $pdo = DB::connection()->getPdo();
        $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

        $write = $useGz ? 'gzwrite' : 'fwrite';
        $close = $useGz ? 'gzclose' : 'fclose';
        $fp = $useGz ? gzopen($path, 'wb6') : fopen($path, 'wb');
        if (!$fp) {
            throw new \RuntimeException("Tidak dapat membuka file {$path}");
        }

        $write($fp, "-- Scheduled Cloud Backup: {$dbName}\n-- Generated: " . now()->toDateTimeString() . "\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach ($tables as $table) {
            $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
            $createSql = $createRow['Create Table'] ?? '';
            if ($createSql === '') {
                continue;
            }
            $write($fp, "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");

            $stmt = $pdo->query("SELECT * FROM `{$table}`");
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $cols = array_map(fn ($c) => "`{$c}`", array_keys($row));
                $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
                $write($fp, "INSERT INTO `{$table}` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n");
            }
            $write($fp, "\n");
        }

        $write($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
        $close($fp);
    }

    private function uploadToTelegram(string $token, string $chatId, string $path, string $filename, string $dbName, float $sizeKb): bool
    {
        try {
            $schoolName = Schema::hasTable('school_identity')
                ? (string) (DB::table('school_identity')->value('nama_sekolah') ?: config('app.name'))
                : (string) config('app.name');

            $ch = curl_init("https://api.telegram.org/bot{$token}/sendDocument");
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_TIMEOUT => 45,
                CURLOPT_POSTFIELDS => [
                    'chat_id' => $chatId,
                    'caption' => "Auto-Backup Database {$schoolName}\nDB: {$dbName}\nUkuran: {$sizeKb} KB\nWaktu: " . now()->format('d/m/Y H:i'),
                    'document' => new \CURLFile($path, 'application/gzip', $filename),
                ],
            ]);
            $res = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $decoded = json_decode((string) $res, true);
            return $httpCode === 200 && !empty($decoded['ok']);
        } catch (\Throwable) {
            return false;
        }
    }

    private function uploadToWebhook(string $url, string $path, string $filename, string $dbName): bool
    {
        try {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 45,
                CURLOPT_POSTFIELDS => [
                    'filename' => $filename,
                    'database' => $dbName,
                    'generated_at' => now()->toIso8601String(),
                    'file' => new \CURLFile($path, 'application/gzip', $filename),
                ],
            ]);
            curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return $httpCode >= 200 && $httpCode < 300;
        } catch (\Throwable) {
            return false;
        }
    }

    private function getConfig(): array
    {
        $defaults = [
            'backup_auto_enabled' => '0',
            'backup_retention_days' => '14',
            'backup_telegram_bot_token' => '',
            'backup_telegram_chat_id' => '',
            'backup_webhook_url' => '',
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

    private function saveStatus(string $message): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }
        DB::table('settings')->updateOrInsert(['setting_key' => 'backup_last_run_at'], ['value' => now()->format('Y-m-d H:i:s')]);
        DB::table('settings')->updateOrInsert(['setting_key' => 'backup_last_status'], ['value' => mb_substr($message, 0, 500)]);
    }
}
