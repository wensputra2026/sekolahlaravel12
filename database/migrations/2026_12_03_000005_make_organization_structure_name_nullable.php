<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('organization_structure')) {
            return;
        }

        try {
            $driver = DB::getDriverName();
            if ($driver === 'mysql' || $driver === 'mariadb') {
                DB::statement('ALTER TABLE `organization_structure` MODIFY COLUMN `name` VARCHAR(255) NULL DEFAULT NULL');
            }
        } catch (\Throwable) {
            // Safe fallback: controller also ensures non-null string if column remains NOT NULL
        }
    }

    public function down(): void
    {
        // Keep column nullable cleanly
    }
};
