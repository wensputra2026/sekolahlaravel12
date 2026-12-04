<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('absensi_settings')) {
            $settings = DB::table('absensi_settings')->first();
            if ($settings) {
                $updates = ['allow_outside_siswa' => 0, 'updated_at' => now()];
                if (trim((string) ($settings->fonnte_group_target ?? '')) === '') {
                    $updates['fonnte_group_target'] = '120363426375358896@g.us';
                }
                DB::table('absensi_settings')->where('id', $settings->id)->update($updates);
            }
        }

        if (Schema::hasTable('gtk') && Schema::hasColumn('gtk', 'allow_outside_attendance')) {
            DB::table('gtk')->update(['allow_outside_attendance' => 0]);
        }

        if (Schema::hasTable('settings')) {
            $hasUpdatedAt = Schema::hasColumn('settings', 'updated_at');
            foreach ([
                'strict_school_location' => '1',
                'wa_group_gtk_absen_enabled' => '1',
            ] as $key => $value) {
                $payload = ['value' => $value];
                if ($hasUpdatedAt) {
                    $payload['updated_at'] = now();
                }
                DB::table('settings')->updateOrInsert(['setting_key' => $key], $payload);
            }
        }
    }

    public function down(): void
    {
        // Keep data safe on rollback
    }
};
