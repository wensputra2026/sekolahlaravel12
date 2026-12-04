<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sliders')) {
            return;
        }

        Schema::table('sliders', function (Blueprint $table) {
            if (! Schema::hasColumn('sliders', 'media_type')) {
                $table->string('media_type', 20)->default('image')->after('image');
            }
            if (! Schema::hasColumn('sliders', 'video_url')) {
                $table->string('video_url', 500)->nullable()->after('media_type');
            }
            if (! Schema::hasColumn('sliders', 'video_file')) {
                $table->string('video_file', 255)->nullable()->after('video_url');
            }
        });

        try {
            Schema::table('sliders', function (Blueprint $table) {
                if (Schema::hasColumn('sliders', 'image')) {
                    $table->string('image', 255)->nullable()->default('')->change();
                }
            });
        } catch (\Throwable) {
            // Fallback safe for drivers that disallow column alteration without DBAL
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('sliders')) {
            return;
        }

        Schema::table('sliders', function (Blueprint $table) {
            $drop = [];
            foreach (['video_file', 'video_url', 'media_type'] as $col) {
                if (Schema::hasColumn('sliders', $col)) {
                    $drop[] = $col;
                }
            }
            if (! empty($drop)) {
                $table->dropColumn($drop);
            }
        });
    }
};
