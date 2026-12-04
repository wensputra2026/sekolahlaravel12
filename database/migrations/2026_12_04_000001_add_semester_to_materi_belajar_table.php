<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('materi_belajar')) {
            return;
        }

        Schema::table('materi_belajar', function (Blueprint $table) {
            if (!Schema::hasColumn('materi_belajar', 'semester')) {
                $afterCol = Schema::hasColumn('materi_belajar', 'kelas_id') ? 'kelas_id' : 'id';
                $table->string('semester', 20)->nullable()->after($afterCol);
            }
            if (!Schema::hasColumn('materi_belajar', 'tahun_ajaran_id')) {
                $afterCol = Schema::hasColumn('materi_belajar', 'semester') ? 'semester' : 'id';
                $table->integer('tahun_ajaran_id')->nullable()->after($afterCol);
            }
        });

        // On MySQL/MariaDB, allow nullable relation fields & wider tipe values (file, link, youtube, video, teks)
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach ([
                'ALTER TABLE `materi_belajar` MODIFY `gtk_id` INT NULL',
                'ALTER TABLE `materi_belajar` MODIFY `mata_pelajaran_id` INT NULL',
                'ALTER TABLE `materi_belajar` MODIFY `kelas_id` INT NULL',
                "ALTER TABLE `materi_belajar` MODIFY `tipe` VARCHAR(30) NOT NULL DEFAULT 'file'",
            ] as $sql) {
                try {
                    DB::statement($sql);
                } catch (\Throwable) {
                }
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('materi_belajar')) {
            return;
        }

        Schema::table('materi_belajar', function (Blueprint $table) {
            foreach (['tahun_ajaran_id', 'semester'] as $col) {
                if (Schema::hasColumn('materi_belajar', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
