<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('seeds Kemendikdasmen SSO links idempotently without duplicating existing records', function () {
    Schema::dropIfExists('links');
    Schema::create('links', function (Blueprint $table) {
        $table->id();
        $table->string('link_title', 255);
        $table->string('link_url', 255)->nullable();
        $table->string('link_target', 20)->default('_blank');
        $table->string('link_image', 100)->nullable();
        $table->string('link_type', 20)->default('link');
        $table->dateTime('created_at')->nullable();
        $table->timestamp('updated_at')->nullable();
        $table->string('is_deleted', 10)->default('false');
        $table->string('status', 20)->default('Active');
        $table->integer('order_index')->default(0);
        $table->unique(['link_url', 'link_type'], 'unique_field');
    });

    // Simulate pre-existing rows (one without trailing slash, one matching exact URL)
    DB::table('links')->insert([
        [
            'link_title' => 'VervalPD Lama',
            'link_url' => 'https://vervalpd.data.kemendikdasmen.go.id',
            'link_target' => '_blank',
            'link_type' => 'link',
            'order_index' => 1,
            'is_deleted' => 'false',
            'status' => 'Active',
        ],
        [
            'link_title' => 'Portal SSO',
            'link_url' => 'https://sso.data.kemendikdasmen.go.id/',
            'link_target' => '_blank',
            'link_type' => 'link',
            'order_index' => 2,
            'is_deleted' => 'false',
            'status' => 'Active',
        ],
    ]);

    $migration = require database_path('migrations/2026_12_11_185000_seed_kemendikdasmen_sso_links.php');
    $migration->up();
    // Run a second time to verify strict idempotency
    $migration->up();

    $rows = DB::table('links')->orderBy('order_index')->get();

    // 2 pre-existing + 19 remaining distinct URLs = 21 total rows, zero duplicates
    expect($rows)->toHaveCount(21);
    expect($rows->where('link_url', 'https://vervalpd.data.kemendikdasmen.go.id')->first()->link_title)
        ->toBe('VervalPD Lama');
    expect($rows->pluck('link_url')->contains('localhost:1235'))->toBeFalse();
    expect($rows->pluck('link_url')->contains('https://ult.kemendikdasmen.go.id/'))->toBeTrue();
    expect($rows->pluck('link_url')->contains('https://vervalsp.data.kemendikdasmen.go.id/'))->toBeTrue();
    expect($rows->pluck('link_url')->contains('https://sdm.data.kemendikdasmen.go.id/'))->toBeTrue();
});
