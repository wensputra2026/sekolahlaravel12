<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kelulusan_siswa')) {
            return;
        }

        Schema::table('kelulusan_siswa', function (Blueprint $table) {
            if (! Schema::hasColumn('kelulusan_siswa', 'skl_file')) {
                $table->string('skl_file', 255)->nullable()->after('catatan');
            }
            if (! Schema::hasColumn('kelulusan_siswa', 'skl_original_name')) {
                $table->string('skl_original_name', 255)->nullable()->after('skl_file');
            }
            if (! Schema::hasColumn('kelulusan_siswa', 'skl_uploaded_at')) {
                $table->timestamp('skl_uploaded_at')->nullable()->after('skl_original_name');
            }
            if (! Schema::hasColumn('kelulusan_siswa', 'skl_uploaded_by')) {
                $table->string('skl_uploaded_by', 120)->nullable()->after('skl_uploaded_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('kelulusan_siswa')) {
            return;
        }

        Schema::table('kelulusan_siswa', function (Blueprint $table) {
            $drop = [];
            foreach (['skl_uploaded_by', 'skl_uploaded_at', 'skl_original_name', 'skl_file'] as $col) {
                if (Schema::hasColumn('kelulusan_siswa', $col)) {
                    $drop[] = $col;
                }
            }
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
