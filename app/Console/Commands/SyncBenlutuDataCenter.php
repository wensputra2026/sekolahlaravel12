<?php

namespace App\Console\Commands;

use App\Services\BenlutuDataCenterSyncService;
use Illuminate\Console\Command;

class SyncBenlutuDataCenter extends Command
{
    protected $signature = 'bdc:sync
                            {--only= : Daftar entitas dipisah koma (school,subjects,gtk,rombels,siswa,alumni,sarpras)}
                            {--school-year= : ID Tahun Ajaran target (kosongkan untuk TA aktif)}
                            {--dry-run : Simulasi tanpa menyimpan perubahan ke database}
                            {--skip-gtk-details : Lewati sinkronisasi riwayat detail F-PTK per guru}
                            {--test : Hanya uji koneksi ke server BENLUTU DATA CENTER}';

    protected $description = 'Tarik data lengkap (?mode=full + Sarpras) dari BENLUTU DATA CENTER secara aman (non-destructive upsert).';

    public function handle(BenlutuDataCenterSyncService $svc): int
    {
        if ($this->option('test')) {
            $res = $svc->testConnection();
            $this->line($res['message']);
            return $res['ok'] ? self::SUCCESS : self::FAILURE;
        }

        $onlyRaw = trim((string) ($this->option('only') ?? ''));
        $entities = $onlyRaw !== ''
            ? array_values(array_filter(array_map('trim', explode(',', $onlyRaw))))
            : BenlutuDataCenterSyncService::VALID_ENTITIES;

        $dryRun = (bool) $this->option('dry-run');
        $this->info($dryRun
            ? 'Menjalankan SIMULASI PREVIEW (--dry-run) tarik data BENLUTU DATA CENTER...'
            : 'Menarik data dari BENLUTU DATA CENTER (?mode=full)...'
        );

        try {
            $report = $svc->syncAll($entities, [
                'dry_run'          => $dryRun,
                'school_year_id'   => $this->option('school-year') ? (int) $this->option('school-year') : null,
                'sync_gtk_details' => !(bool) $this->option('skip-gtk-details'),
            ]);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $rows = [];
        foreach ($report['entities'] as $key => $st) {
            $rows[] = [
                $st['label'] ?? strtoupper($key),
                (int) ($st['fetched'] ?? 0),
                (int) ($st['created'] ?? 0),
                (int) ($st['updated'] ?? 0),
                (int) ($st['unchanged'] ?? 0),
                (int) ($st['skipped'] ?? 0),
                $st['error'] ?? ($st['note'] ?? 'OK'),
            ];
        }

        $this->table(['Entitas', 'Diambil', 'Baru', 'Diperbarui', 'Tetap', 'Dilewati', 'Status'], $rows);

        $t = $report['totals'];
        $this->info("Total: {$t['fetched']} diambil, {$t['created']} baru, {$t['updated']} diperbarui, {$t['unchanged']} tetap, {$t['skipped']} dilewati.");

        if (!empty($report['errors'])) {
            foreach ($report['errors'] as $err) {
                $this->warn('Warning: ' . $err);
            }
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
