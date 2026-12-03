<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('notif_key', 140);
                $table->string('type', 24)->default('info');
                $table->string('tag', 50)->default('Sistem');
                $table->string('title', 255);
                $table->text('body')->nullable();
                $table->string('url', 500)->nullable();
                $table->boolean('is_read')->default(false)->index();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'notif_key'], 'uniq_user_notif_key');
                $table->index(['user_id', 'is_read'], 'idx_user_notif_unread');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notifications');
    }
};
