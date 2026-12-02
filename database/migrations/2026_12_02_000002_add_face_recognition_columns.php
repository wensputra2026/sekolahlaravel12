<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gtk')) {
            Schema::table('gtk', function (Blueprint $table) {
                if (! Schema::hasColumn('gtk', 'face_descriptor')) {
                    $table->longText('face_descriptor')->nullable();
                }
                if (! Schema::hasColumn('gtk', 'face_enrolled_at')) {
                    $table->timestamp('face_enrolled_at')->nullable();
                }
                if (! Schema::hasColumn('gtk', 'face_enrolled_by')) {
                    $table->string('face_enrolled_by', 120)->nullable();
                }
            });
        }

        if (Schema::hasTable('siswa')) {
            Schema::table('siswa', function (Blueprint $table) {
                if (! Schema::hasColumn('siswa', 'face_descriptor')) {
                    $table->longText('face_descriptor')->nullable();
                }
                if (! Schema::hasColumn('siswa', 'face_enrolled_at')) {
                    $table->timestamp('face_enrolled_at')->nullable();
                }
                if (! Schema::hasColumn('siswa', 'face_enrolled_by')) {
                    $table->string('face_enrolled_by', 120)->nullable();
                }
            });
        }

        if (Schema::hasTable('absensi_settings')) {
            Schema::table('absensi_settings', function (Blueprint $table) {
                if (! Schema::hasColumn('absensi_settings', 'face_recognition_enabled')) {
                    $table->boolean('face_recognition_enabled')->default(true);
                }
                if (! Schema::hasColumn('absensi_settings', 'face_liveness_enabled')) {
                    $table->boolean('face_liveness_enabled')->default(true);
                }
                if (! Schema::hasColumn('absensi_settings', 'face_threshold')) {
                    $table->decimal('face_threshold', 4, 2)->default(0.50);
                }
            });
        }

        if (Schema::hasTable('absensi')) {
            Schema::table('absensi', function (Blueprint $table) {
                if (! Schema::hasColumn('absensi', 'face_verified')) {
                    $table->boolean('face_verified')->default(false);
                }
                if (! Schema::hasColumn('absensi', 'face_score')) {
                    $table->decimal('face_score', 5, 2)->nullable();
                }
                if (! Schema::hasColumn('absensi', 'liveness_verified')) {
                    $table->boolean('liveness_verified')->default(false);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('gtk')) {
            Schema::table('gtk', function (Blueprint $table) {
                $cols = array_filter(['face_descriptor', 'face_enrolled_at', 'face_enrolled_by'], fn ($c) => Schema::hasColumn('gtk', $c));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
        if (Schema::hasTable('siswa')) {
            Schema::table('siswa', function (Blueprint $table) {
                $cols = array_filter(['face_descriptor', 'face_enrolled_at', 'face_enrolled_by'], fn ($c) => Schema::hasColumn('siswa', $c));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
        if (Schema::hasTable('absensi_settings')) {
            Schema::table('absensi_settings', function (Blueprint $table) {
                $cols = array_filter(['face_recognition_enabled', 'face_liveness_enabled', 'face_threshold'], fn ($c) => Schema::hasColumn('absensi_settings', $c));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
        if (Schema::hasTable('absensi')) {
            Schema::table('absensi', function (Blueprint $table) {
                $cols = array_filter(['face_verified', 'face_score', 'liveness_verified'], fn ($c) => Schema::hasColumn('absensi', $c));
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
