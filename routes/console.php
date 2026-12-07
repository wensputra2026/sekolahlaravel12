<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('smanben:sync-denah-post', function () {
    $embedHtml = <<<'HTML'
<div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-100 bg-blue-50/70 px-4 py-3 text-sm text-slate-700">
    <div>
        <strong class="text-slate-900">Denah Digital Interaktif SMA Negeri Benlutu</strong> — Klik bangunan pada peta untuk melihat detail ruangan &amp; pratinjau 3D, gunakan fitur pencarian, atau cubit/gulir untuk memperbesar.
    </div>
    <a href="/assets/denah/index.html" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:10px;background:#1d4ed8;color:#ffffff;font-weight:600;text-decoration:none;white-space:nowrap;">
        &#x26F6; Buka Layar Penuh
    </a>
</div>
<div style="border-radius:16px;overflow:hidden;border:1px solid #e2e8f0;box-shadow:0 8px 28px rgba(15,23,42,0.08);background:#0f172a;">
    <iframe class="iframe-tall" src="/assets/denah/index.html" title="Denah Digital Interaktif SMA Negeri Benlutu" loading="lazy" allowfullscreen style="width:100%;height:760px;border:0;display:block;"></iframe>
</div>
HTML;

    $updated = DB::table('posts')
        ->where('slug', 'denah-sekolah')
        ->update([
            'thumbnail' => 'assets/denah/denah-sman-benlutu.webp',
            'content' => $embedHtml,
            'updated_at' => now(),
        ]);

    if ($updated > 0) {
        \App\Services\ImageOptimizationService::generateOgMeta('assets/denah/denah-sman-benlutu.webp');
        $this->info('Halaman /halaman/denah-sekolah berhasil diperbarui dengan Denah Interaktif & thumbnail OG.');
    } else {
        $this->warn('Post dengan slug denah-sekolah tidak ditemukan.');
    }
})->purpose('Update halaman Denah Sekolah dengan Denah Digital Interaktif & thumbnail OG WebP/JPEG');

Schedule::command('school:send-wa-reminders')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('school:send-gtk-birthdays')
    ->dailyAt('07:00')
    ->withoutOverlapping();

Schedule::command('school:backup-cloud')
    ->dailyAt('02:00')
    ->withoutOverlapping();
