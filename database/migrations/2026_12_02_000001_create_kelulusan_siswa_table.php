<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kelulusan_siswa')) {
            Schema::create('kelulusan_siswa', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('siswa_id');
                $table->unsignedBigInteger('school_year_id')->nullable();
                $table->string('status_kelulusan', 30)->default('LULUS');
                $table->text('catatan')->nullable();
                $table->timestamp('checked_at')->nullable();
                $table->timestamp('last_checked_at')->nullable();
                $table->unsignedInteger('check_count')->default(0);
                $table->string('last_ip', 64)->nullable();
                $table->string('updated_by', 120)->nullable();
                $table->timestamps();

                $table->unique(['siswa_id', 'school_year_id'], 'kelulusan_siswa_unique');
                $table->index(['school_year_id', 'status_kelulusan'], 'kelulusan_year_status_idx');
                $table->index('checked_at', 'kelulusan_checked_at_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kelulusan_siswa');
    }
};
