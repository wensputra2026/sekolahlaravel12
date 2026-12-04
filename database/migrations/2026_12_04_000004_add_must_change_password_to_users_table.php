<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'must_change_password')) {
                $afterCol = Schema::hasColumn('users', 'password_plain') ? 'password_plain' : 'password';
                $table->boolean('must_change_password')->default(false)->index()->after($afterCol);
            }
        });

        // Mark existing Siswa accounts still storing plain default password so they change password on next login
        if (Schema::hasColumn('users', 'must_change_password') && Schema::hasColumn('users', 'password_plain')) {
            DB::table('users')
                ->whereRaw("LOWER(role) = 'siswa'")
                ->whereNotNull('password_plain')
                ->where('password_plain', '!=', '')
                ->update(['must_change_password' => 1]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'must_change_password')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
