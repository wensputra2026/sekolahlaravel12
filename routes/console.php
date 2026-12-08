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

Artisan::command('smanben:seed-tmt-sekolah {--force : Timpa tmt_mulai_sekolah yang sudah terisi}', function () {
    if (! \Illuminate\Support\Facades\Schema::hasColumn('gtk', 'tmt_mulai_sekolah')) {
        $this->error('Kolom gtk.tmt_mulai_sekolah belum ada. Jalankan php artisan migrate --force terlebih dahulu.');
        return;
    }

    // Pemetaan resmi Tanggal Awal Pengabdian di SMA Negeri Benlutu (terkunci dari overwrite Dapodik/BDC)
    $officialDates = [
        'Getreda Yosmi Oematan' => '2021-12-10',
        'Adrian J. Nenoliu' => '2010-12-13',
        'Andolita S Neonufa' => '2010-09-01',
        'Sepriyandri E. F. Teftae' => '2011-08-16',
        'Henny Marleny Timuneno' => '2011-09-16',
        'Christy Lewondry Kotte' => '2010-05-01',
        'Mira Dorce Ireni Banu' => '2010-09-01',
        'Neneng J. W. Kabu' => '2011-05-02',
        'Yonatan Baitanu' => '2012-09-24',
        'Selfince Sendejultu Beliu' => '2013-05-01',
        'Sri Sulasmi' => '2013-11-01',
        'Febby M A Benu' => '2013-11-01',
        'Juliana Wilhelmina Tuati' => '2021-07-19',
        'Ferderika Adriana Lenamah' => '2011-05-20',
        'Wasti A. Neno' => '2018-07-16',
        'Krisanto Mario Abi' => '2019-07-15',
        'Alfret Edison Liem' => '2022-12-01',
        'Yosri Delfia Boi' => '2022-12-01',
        'Elsy Nino Kaesmetan' => '2022-12-01',
        'Yustiato A. Saekoko' => '2022-12-01',
        'Ibrahim Tahun' => '2022-12-01',
        'Wensislaus Putra Wua' => '2010-07-23',
        'Charles Imanuel Lopo' => '2012-07-16',
        'Ernawati Abi' => '2010-07-23',
        'Melki Adrianus Selan' => '2024-05-21',
        'Asrince Ema' => '2008-07-15',
        'Penina Kaat' => '2009-07-01',
        'Modesta Abi' => '2013-07-23',
        'Dorti Marsali Adonis' => '2014-07-22',
        'Sumirna Yumina K. Olla' => '2015-07-21',
        'Jusrian Akriana Tse' => '2015-07-21',
        'Filomena Dida' => '2016-08-31',
        'Philipus Riwu Mbawo' => '2018-07-16',
        'Olivoniati Talelu' => '2019-07-15',
        'Oktaf Yumiandri Hauteas' => '2019-07-15',
        'Domatri Listra Naitboho' => '2021-11-01',
        'Defrid Sapay' => '2021-11-01',
        'Anita S. Lenamah' => '2022-01-03',
        'Sarlin Wadu' => '2022-08-30',
        'Ezradina Nenometa' => '2023-04-17',
        'Simon Metboki' => '2012-07-16',
        'Susana Lenama' => '2010-07-23',
        'Yurlinda Yovita Irna Uas' => '2021-10-04',
        'Sardy Telnoni' => '2021-10-04',
        'Nifron Metboki' => '2012-07-16',
        'Siprianus Soleman Abi' => '2021-10-04',
    ];

    $norm = fn (string $s): string => trim(preg_replace('/[^a-z]/', '', strtolower($s)));
    $lookup = [];
    foreach ($officialDates as $name => $date) {
        $lookup[$norm($name)] = $date;
    }

    $force = (bool) $this->option('force');
    $updated = 0;
    $skipped = 0;
    $gtks = DB::table('gtk')->select('id', 'nama', 'tmt_mulai_sekolah')->get();

    foreach ($gtks as $g) {
        $key = $norm((string) $g->nama);
        if (! isset($lookup[$key])) {
            continue;
        }
        if (! $force && ! empty($g->tmt_mulai_sekolah)) {
            $skipped++;
            continue;
        }
        DB::table('gtk')->where('id', $g->id)->update([
            'tmt_mulai_sekolah' => $lookup[$key],
        ]);
        $updated++;
    }

    $this->info("Selesai: {$updated} GTK diisi tmt_mulai_sekolah (terkunci dari Dapodik), {$skipped} sudah terisi sebelumnya.");
})->purpose('Isi tmt_mulai_sekolah GTK dari data resmi SMA Negeri Benlutu (terkunci dari sinkron Dapodik)');

Schedule::command('school:send-wa-reminders')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('school:send-gtk-birthdays')
    ->dailyAt('07:00')
    ->withoutOverlapping();

Schedule::command('school:backup-cloud')
    ->dailyAt('02:00')
    ->withoutOverlapping();
