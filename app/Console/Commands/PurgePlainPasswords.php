<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class PurgePlainPasswords extends Command
{
    protected $signature = 'security:purge-plain-passwords {--dry-run : Hanya hitung akun tanpa mengubah database}';

    protected $description = 'Konversi aman seluruh password_plain ke hash bcrypt lalu kosongkan kolom password_plain.';

    public function handle(): int
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'password_plain')) {
            $this->info('Kolom password_plain tidak ditemukan pada tabel users.');
            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $rows = DB::table('users')
            ->whereNotNull('password_plain')
            ->where('password_plain', '!=', '')
            ->get(['id', 'password', 'password_plain']);

        $total = $rows->count();
        if ($total === 0) {
            $this->info('Bersih! Tidak ada akun dengan password_plain tersisa.');
            return self::SUCCESS;
        }

        if ($dryRun) {
            $this->info("[DRY-RUN] Ditemukan {$total} akun yang masih memiliki password_plain.");
            return self::SUCCESS;
        }

        $rehashed = 0;
        $cleared = 0;
        $hasUpdatedAt = Schema::hasColumn('users', 'updated_at');

        foreach ($rows as $row) {
            $hash = (string) ($row->password ?? '');
            $isHashed = str_starts_with($hash, '$2y$') || str_starts_with($hash, '$2a$') || str_starts_with($hash, '$2b$') || str_starts_with($hash, '$argon2');
            $update = ['password_plain' => null];
            if (!$isHashed) {
                $update['password'] = Hash::make((string) $row->password_plain);
                $rehashed++;
            }
            if ($hasUpdatedAt) {
                $update['updated_at'] = now();
            }
            DB::table('users')->where('id', $row->id)->update($update);
            $cleared++;
        }

        $this->info("Selesai! {$cleared} kolom password_plain dikosongkan ({$rehashed} akun di-upgrade otomatis ke bcrypt tanpa mengunci akun).");
        return self::SUCCESS;
    }
}
