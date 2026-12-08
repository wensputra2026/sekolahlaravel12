<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gtk') && ! Schema::hasColumn('gtk', 'tmt_mulai_sekolah')) {
            Schema::table('gtk', function (Blueprint $table) {
                $afterCol = Schema::hasColumn('gtk', 'tmt_tugas') ? 'tmt_tugas' : null;
                if ($afterCol) {
                    $table->date('tmt_mulai_sekolah')->nullable()->after($afterCol);
                } else {
                    $table->date('tmt_mulai_sekolah')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('gtk') && Schema::hasColumn('gtk', 'tmt_mulai_sekolah')) {
            Schema::table('gtk', function (Blueprint $table) {
                $table->dropColumn('tmt_mulai_sekolah');
            });
        }
    }
};
