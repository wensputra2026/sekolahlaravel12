<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jurnal_mengajar')) {
            Schema::table('jurnal_mengajar', function (Blueprint $table) {
                if (!Schema::hasColumn('jurnal_mengajar', 'tujuan_pembelajaran_id')) {
                    $table->unsignedBigInteger('tujuan_pembelajaran_id')->nullable()->after('guru_mapel_id')->index();
                }
            });
        }

        if (Schema::hasTable('penilaian_siswa')) {
            Schema::table('penilaian_siswa', function (Blueprint $table) {
                if (!Schema::hasColumn('penilaian_siswa', 'jurnal_mengajar_id')) {
                    $table->unsignedBigInteger('jurnal_mengajar_id')->nullable()->after('tujuan_pembelajaran_id')->index();
                }
                if (!Schema::hasColumn('penilaian_siswa', 'status_peserta')) {
                    $table->string('status_peserta', 20)->default('hadir')->after('tanggal_asesmen')->index();
                }
                if (!Schema::hasColumn('penilaian_siswa', 'tanggal_susulan')) {
                    $table->date('tanggal_susulan')->nullable()->after('status_peserta');
                }
            });

            // Allow NULL on nilai so students marked `belum_ikut` (S/I/A) are never coerced to 0
            try {
                if (DB::getDriverName() === 'mysql') {
                    DB::statement('ALTER TABLE penilaian_siswa MODIFY nilai DECIMAL(5,2) NULL');
                }
            } catch (\Throwable $e) {
                // Ignore on non-MySQL drivers or if already nullable
            }
        }

        if (Schema::hasTable('remedial_pengayaan')) {
            Schema::table('remedial_pengayaan', function (Blueprint $table) {
                if (!Schema::hasColumn('remedial_pengayaan', 'tanggal_pelaksanaan')) {
                    $table->date('tanggal_pelaksanaan')->nullable()->after('penilaian_siswa_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('remedial_pengayaan') && Schema::hasColumn('remedial_pengayaan', 'tanggal_pelaksanaan')) {
            Schema::table('remedial_pengayaan', function (Blueprint $table) {
                $table->dropColumn('tanggal_pelaksanaan');
            });
        }

        if (Schema::hasTable('penilaian_siswa')) {
            Schema::table('penilaian_siswa', function (Blueprint $table) {
                foreach (['tanggal_susulan', 'status_peserta', 'jurnal_mengajar_id'] as $col) {
                    if (Schema::hasColumn('penilaian_siswa', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('jurnal_mengajar') && Schema::hasColumn('jurnal_mengajar', 'tujuan_pembelajaran_id')) {
            Schema::table('jurnal_mengajar', function (Blueprint $table) {
                $table->dropColumn('tujuan_pembelajaran_id');
            });
        }
    }
};
