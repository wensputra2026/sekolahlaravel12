<?php

use App\Http\Controllers\MobileAppController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\MinifyPublicHtml;
use Illuminate\Support\Facades\Route;

// SEO XML Sitemap (Public Frontend Only — bypass HTML minifier)
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('public.sitemap');

// Mobile APK Auto-Update JSON API, Real-Time Notification Poll, Smart Launcher & Binary Download (bypass HTML minifier)
Route::get('/api/mobile/version', [MobileAppController::class, 'version'])->name('api.mobile.version');
Route::get('/api/mobile/notifications/poll', [MobileAppController::class, 'pollNotifications'])->name('api.mobile.notifications.poll');
Route::get('/download-apk/file', [MobileAppController::class, 'downloadFile'])->name('public.download_apk.file');
Route::get('/buka-aplikasi', [MobileAppController::class, 'launchMobile'])->name('public.launch_mobile');
Route::post('/polling/submit', [PublicController::class, 'pollingSubmit'])->name('public.polling.submit');
Route::post('/polling/vote', [PublicController::class, 'pollingSubmit'])->name('public.polling.vote');
Route::get('/api/captcha/guestbook', [PublicController::class, 'guestbookCaptcha'])->name('public.guestbook.captcha');

Route::middleware(MinifyPublicHtml::class)->group(function () {
    Route::get('/download-apk', [MobileAppController::class, 'downloadPage'])->name('public.download_apk');
    Route::get('/', [PublicController::class, 'home'])->name('dashboard');

    Route::get('/profil', fn (PublicController $site) => $site->page('profile'))->name('public.profile');
    Route::get('/profil/visi-misi', fn (PublicController $site) => $site->page('mission'))->name('public.mission');
    Route::get('/visi-misi', fn (PublicController $site) => $site->page('mission'));
    Route::get('/struktur-organisasi', [PublicController::class, 'organization'])->name('public.organization');
    Route::get('/profil/struktur-organisasi', [PublicController::class, 'organization']);
    Route::get('/profil/guru', fn (PublicController $site) => $site->page('staff'))->name('public.staff');
    Route::get('/profil/siswa', fn (PublicController $site) => $site->page('students'))->name('public.students');
    Route::get('/siswa', fn (PublicController $site) => $site->page('students'))->name('public.students.index');
    Route::get('/siswa/detail/{id}', fn (PublicController $site, string $id) => $site->page('students', $id))->name('public.students.detail');
    Route::get('/gtk', fn (PublicController $site) => $site->page('staff'));

    Route::get('/berita', fn (PublicController $site) => $site->page('news'))->name('public.news');
    Route::get('/berita/{slug}', fn (PublicController $site, string $slug) => $site->page('news', $slug))->name('public.news.detail');
    Route::get('/artikel', fn (PublicController $site) => $site->page('articles'))->name('public.articles');
    Route::get('/artikel/{slug}', fn (PublicController $site, string $slug) => $site->page('articles', $slug))->name('public.articles.detail');
    Route::get('/pengumuman', fn (PublicController $site) => $site->page('announcements'))->name('public.announcements');
    Route::get('/pengumuman/{slug}', fn (PublicController $site, string $slug) => $site->page('announcements', $slug))->name('public.announcements.detail');
    Route::get('/pengumumantampilan', fn (PublicController $site) => $site->page('announcements'));
    Route::get('/post', fn (PublicController $site) => $site->page('posts'))->name('public.posts');
    Route::get('/post/{slug}', fn (PublicController $site, string $slug) => $site->page('posts', $slug))->name('public.posts.detail');

    Route::get('/agenda', fn (PublicController $site) => $site->page('agenda'))->name('public.agenda');
    Route::get('/galeri', fn (PublicController $site) => $site->page('gallery'))->name('public.gallery');
    Route::get('/galeri/detail/{slug}', fn (PublicController $site, string $slug) => $site->page('gallery', $slug))->name('public.gallery.detail');
    Route::get('/foto', fn (PublicController $site) => $site->page('photos'))->name('public.photos');
    Route::get('/galeri/foto', fn (PublicController $site) => $site->page('photos'));
    Route::get('/video', fn (PublicController $site) => $site->page('videos'))->name('public.videos');
    Route::get('/galeri/video', fn (PublicController $site) => $site->page('videos'));
    Route::get('/prestasi', fn (PublicController $site) => $site->page('achievements'))->name('public.achievements');
    Route::get('/prestasi/{slug}', fn (PublicController $site, string $slug) => $site->page('achievements', $slug));
    Route::get('/fasilitas', fn (PublicController $site) => $site->page('facilities'))->name('public.facilities');
    Route::get('/fasilitas/{slug}', fn (PublicController $site, string $slug) => $site->page('facilities', $slug));
    Route::get('/ekstrakurikuler', fn (PublicController $site) => $site->page('extracurriculars'))->name('public.extracurricular');
    Route::get('/ekstrakurikuler/{slug}', fn (PublicController $site, string $slug) => $site->page('extracurriculars', $slug))->name('public.extracurricular.detail');
    Route::get('/statistik', fn (PublicController $site) => $site->page('statistics'))->name('public.statistics');
    Route::get('/alumni', fn (PublicController $site) => $site->page('alumni'))->name('public.alumni');
    Route::get('/alumni/detail/{id}', fn (PublicController $site, string $id) => $site->page('alumni', $id))->name('public.alumni.detail');
    Route::get('/sambutan', fn (PublicController $site) => $site->page('welcome'))->name('public.welcome');
    Route::get('/halaman', fn (PublicController $site) => $site->page('static-pages'))->name('public.pages');
    Route::get('/halaman/{slug}', fn (PublicController $site, string $slug) => $site->page('static-pages', $slug))->name('public.pages.detail');
    Route::get('/unduhan', fn (PublicController $site) => $site->page('downloads'))->name('public.downloads');
    Route::get('/unduhan/file/{id}', [PublicController::class, 'downloadFile'])->name('public.download.file');
    Route::post('/post/comment', [PublicController::class, 'commentSubmit'])->name('public.comments.submit');
    Route::post('/komentar/kirim', [PublicController::class, 'commentSubmit']);

    Route::get('/tentang-kami', fn (PublicController $site) => $site->page('about'));
    Route::get('/profil-sekolah', fn (PublicController $site) => $site->page('profile'));
    Route::get('/hubungi-kami', fn (PublicController $site) => $site->page('contact'));
    Route::get('/kontak', fn (PublicController $site) => $site->page('contact'))->name('public.contact');
    Route::post('/hubungi-kami/kirim', [PublicController::class, 'contactSubmit'])->name('public.contact.submit');
    Route::post('/kontak', [PublicController::class, 'contactSubmit']);
    Route::post('/bukutamu/kirim', [PublicController::class, 'guestbookSubmit'])->middleware('throttle:10,1')->name('public.guestbook.submit');

    Route::get('/ppdb', fn (PublicController $site) => $site->page('ppdb'))->name('public.ppdb');
    Route::post('/ppdb/submit', [PublicController::class, 'ppdbSubmit'])->name('public.ppdb.submit');
    Route::get('/ppdb/hasil-seleksi', fn (PublicController $site) => $site->page('ppdb-results'))->name('public.ppdb.results');
    Route::get('/ppdb/cari', fn (PublicController $site) => $site->page('ppdb-search'))->name('public.ppdb.search');
    Route::post('/ppdb/search', [PublicController::class, 'ppdbSearchSubmit'])->name('public.ppdb.search.submit');
    Route::get('/ppdb/download', fn (PublicController $site) => $site->page('ppdb-download'))->name('public.ppdb.download');
    Route::get('/ppdb/cetak/{token}', [PublicController::class, 'ppdbPrint'])->name('public.ppdb.print');
});
