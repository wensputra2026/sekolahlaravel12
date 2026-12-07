<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('comments')) {
            return;
        }

        Schema::table('comments', function (Blueprint $table) {
            if (!Schema::hasColumn('comments', 'parent_id')) {
                $table->unsignedInteger('parent_id')->nullable()->after('post_id')->index();
            }
            if (!Schema::hasColumn('comments', 'is_admin_reply')) {
                $table->boolean('is_admin_reply')->default(false)->after('status');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('comments')) {
            return;
        }

        Schema::table('comments', function (Blueprint $table) {
            if (Schema::hasColumn('comments', 'is_admin_reply')) {
                $table->dropColumn('is_admin_reply');
            }
            if (Schema::hasColumn('comments', 'parent_id')) {
                $table->dropColumn('parent_id');
            }
        });
    }
};
