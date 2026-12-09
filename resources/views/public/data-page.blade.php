@extends('layouts.public')

@php
    $schoolName = data_get($site, 'school.nama_sekolah', data_get($site, 'settings.site_name', 'SMA Negeri Benlutu'));
    $imageFor = function ($item) {
        $path = data_get($item, 'cover_image') ?: data_get($item, 'photo') ?: data_get($item, 'foto') ?: data_get($item, 'thumbnail') ?: data_get($item, 'cover') ?: data_get($item, 'file_url') ?: data_get($item, 'image_path') ?: data_get($item, 'image') ?: data_get($item, 'logo');
        return $path ? upload_url($path) : null;
    };
    $heading = data_get($record, 'title') ?: data_get($record, 'name') ?: data_get($record, 'nama');
    $copy = data_get($record, 'content') ?: data_get($record, 'description') ?: data_get($record, 'info_text');
    $isPostDetail = $record && data_get($record, 'title') && in_array($page, ['news', 'articles', 'announcements', 'posts', 'static-pages']);
@endphp

@section('content')
    @if(!$isPostDetail)
        <section class="public-navy-bg relative text-white py-8 sm:py-11 overflow-hidden">
            <div class="public-container relative z-10">
                <nav class="flex items-center gap-2 text-xs text-white/75 mb-2.5" aria-label="Breadcrumb">
                    <a href="{{ url('/') }}" class="hover:text-warning-300 transition">Beranda</a>
                    <span class="text-white/40">/</span>
                    <span class="font-bold text-warning-300">{{ $title }}</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-white tracking-tight">{{ $title }}</h1>
                <p class="mt-1.5 text-xs sm:text-sm text-white/80 max-w-2xl">Informasi dan direktori resmi {{ strtolower($title) }} {{ $schoolName }}.</p>
            </div>
            <div class="public-gold-bar absolute bottom-0 inset-x-0 h-1"></div>
        </section>
    @else
        <div class="bg-gray-50/70 border-b border-gray-200/80 py-3">
            <div class="public-container">
                <nav class="flex items-center gap-2 text-xs text-gray-500" aria-label="Breadcrumb">
                    <a href="{{ url('/') }}" class="hover:text-brand-500 transition">Beranda</a>
                    <span class="text-gray-300">/</span>
                    <a href="{{ url($page === 'announcements' ? 'pengumuman' : 'berita') }}" class="hover:text-brand-500 transition capitalize">{{ $page === 'announcements' ? 'Pengumuman' : 'Berita' }}</a>
                    <span class="text-gray-300">/</span>
                    <span class="font-medium text-gray-700 truncate max-w-xs sm:max-w-md md:max-w-xl">{{ $heading }}</span>
                </nav>
            </div>
        </div>
    @endif

    <section class="{{ $isPostDetail ? 'pt-6 pb-14 sm:pt-7 sm:pb-16' : 'pt-8 pb-14 sm:pt-10 sm:pb-16' }}">
        <div class="public-container">
            @if($record && in_array($page, ['profile', 'about']))
                <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs" data-aos="fade-up">
                    <div class="flex flex-col md:flex-row items-start gap-6">
                        @if($imageFor($record))
                            <img class="w-24 h-24 sm:w-28 sm:h-28 rounded-2xl object-contain bg-gray-50 border border-gray-200 p-2 shrink-0" src="{{ $imageFor($record) }}" alt="{{ $schoolName }}">
                        @endif
                        <div class="flex-1 min-w-0">
                            <span class="public-eyebrow">Identitas Resmi Sekolah</span>
                            <h2 class="text-2xl font-extrabold text-gray-900 mt-1">{{ data_get($record, 'nama_sekolah', $schoolName) }}</h2>
                            @if(data_get($record, 'alamat'))
                                <p class="text-sm text-gray-600 mt-1">{{ data_get($record, 'alamat') }}</p>
                            @endif
                            <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 pt-5 border-t border-gray-100 text-xs sm:text-sm">
                                <div class="rounded-xl bg-gray-50/80 p-3.5 border border-gray-100"><dt class="text-gray-400 text-xs">NPSN</dt><dd class="font-bold text-gray-900 mt-0.5 font-mono">{{ data_get($record, 'npsn') ?: '—' }}</dd></div>
                                <div class="rounded-xl bg-gray-50/80 p-3.5 border border-gray-100"><dt class="text-gray-400 text-xs">Kepala Sekolah</dt><dd class="font-bold text-gray-900 mt-0.5">{{ data_get($record, 'nama_kepsek') ?: '—' }}</dd></div>
                                <div class="rounded-xl bg-gray-50/80 p-3.5 border border-gray-100"><dt class="text-gray-400 text-xs">Kecamatan</dt><dd class="font-semibold text-gray-800 mt-0.5">{{ data_get($record, 'kecamatan') ?: '—' }}</dd></div>
                                <div class="rounded-xl bg-gray-50/80 p-3.5 border border-gray-100"><dt class="text-gray-400 text-xs">Kabupaten / Kota</dt><dd class="font-semibold text-gray-800 mt-0.5">{{ data_get($record, 'kabupaten_kota') ?: '—' }}</dd></div>
                                <div class="rounded-xl bg-gray-50/80 p-3.5 border border-gray-100"><dt class="text-gray-400 text-xs">Provinsi</dt><dd class="font-semibold text-gray-800 mt-0.5">{{ data_get($record, 'provinsi') ?: '—' }}</dd></div>
                                <div class="rounded-xl bg-gray-50/80 p-3.5 border border-gray-100"><dt class="text-gray-400 text-xs">Kontak</dt><dd class="font-semibold text-gray-800 mt-0.5">{{ data_get($record, 'email') ?: (data_get($record, 'telepon') ?: '—') }}</dd></div>
                            </dl>
                        </div>
                    </div>
                </div>
                @if($leaders->isNotEmpty())
                    <div class="mt-12">
                        <div class="mb-6">
                            <span class="public-eyebrow">Kepemimpinan</span>
                            <h2 class="text-2xl font-bold text-slate-900">Struktur <span class="text-brand-500">Organisasi</span></h2>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                            @foreach($leaders as $leader)
                                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:shadow-theme-md transition-all">
                                    <h3 class="text-base font-bold text-gray-900">{{ $leader->name }}</h3>
                                    <p class="text-xs text-brand-500 mt-1 font-medium">{{ $leader->position }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            @elseif($record && $page === 'mission')
                <div class="public-record-panel" data-aos="fade-up">
                    <div>
                        <span class="public-eyebrow">{{ $schoolName }}</span>
                        <h2>Visi</h2>
                        <p>{{ data_get($record, 'visi', 'Belum ada visi yang dimasukkan.') }}</p>
                        <h2>Misi</h2>
                        <div class="public-record-copy">{!! nl2br(e(data_get($record, 'misi', 'Belum ada misi yang dimasukkan.'))) !!}</div>
                    </div>
                </div>
            @elseif($record && data_get($record, 'title'))
                @php
                    $authorName = data_get($author, 'name') ?: data_get($record, 'author_name', 'Admin');
                    $isAdminAuthor = in_array(strtolower(trim((string) $authorName)), ['admin', 'administrator', 'operator', 'superadmin', 'super admin'], true)
                        || in_array(strtolower((string) data_get($author, 'role', '')), ['admin', 'superadmin', 'operator'], true);
                    $defaultAuthorPhoto = $isAdminAuthor ? school_logo() : person_avatar(null, null, 'gtk');
                    $authorPhoto = $defaultAuthorPhoto;

                    $rawAuthorPic = data_get($author, 'resolved_photo') ?: data_get($author, 'photo');
                    if (!empty($rawAuthorPic)) {
                        $resolvedPhoto = person_avatar($rawAuthorPic, null, $isAdminAuthor ? 'users' : 'gtk');
                        if (!str_contains($resolvedPhoto, 'assets/images/avatars/')) {
                            $authorPhoto = $resolvedPhoto;
                        }
                    } elseif ($author instanceof \App\Models\User) {
                        $uAvatar = $author->avatar_url;
                        if (!str_contains($uAvatar, 'assets/images/avatars/')) {
                            $authorPhoto = $uAvatar;
                        }
                    }

                    $detailThumb = null;
                    if (!empty($record->thumbnail)) {
                        $detailThumb = upload_url($record->thumbnail);
                    }
                    $postType = strtoupper($record->type ?? 'BERITA');
                    $postDateIndo = format_tanggal_indo($record->published_at ?? $record->created_at);
                    $contentHtml = str_replace('media_library/', 'uploads/', (string) ($record->content ?? $record->description ?? ''));
                @endphp

                <div class="grid grid-cols-12 gap-8 items-start">
                    <!-- Left: Main Article Column (TailAdmin Card & Prose) -->
                    <div class="col-span-12 lg:col-span-8 min-w-0 space-y-8" data-aos="fade-up">
                        <article class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-7 md:p-8 shadow-theme-xs overflow-hidden">
                            <!-- Category Badge & Breadcrumb Info -->
                            <div class="flex flex-wrap items-center gap-2 mb-4">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-brand-50 text-brand-500">
                                    {{ $postType }}
                                </span>
                                <span class="text-xs text-gray-400">/</span>
                                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Detail Informasi</span>
                            </div>

                            <!-- Post Title -->
                            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-gray-900 leading-tight tracking-tight">
                                {{ $heading }}
                            </h1>

                            <!-- Post Meta Row -->
                            <div class="mt-5 pb-6 border-b border-gray-100 flex flex-wrap items-center gap-y-3 gap-x-5 text-xs sm:text-sm text-gray-500">
                                <div class="inline-flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-full overflow-hidden {{ $authorPhoto === school_logo() ? 'bg-white p-0.5' : 'bg-gray-100' }} ring-2 ring-brand-100 shrink-0">
                                        <img src="{{ $authorPhoto }}" alt="{{ $authorName }}" class="w-full h-full {{ $authorPhoto === school_logo() ? 'object-contain' : 'object-cover' }}" onerror="this.onerror=null; this.src='{{ $defaultAuthorPhoto }}'">
                                    </div>
                                    <span class="font-semibold text-gray-800">{{ $authorName }}</span>
                                </div>
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="size-4 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span>{{ $postDateIndo }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="size-4 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>{{ $record->views ?? 0 }} Views</span>
                                </span>
                                <a href="#comments"
                                    onclick="event.preventDefault(); const el = document.getElementById('comments'); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });"
                                    class="inline-flex items-center gap-1.5 text-gray-500 hover:text-brand-600 transition cursor-pointer">
                                    <svg class="size-4 text-brand-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                                    <span class="font-medium">{{ $comments->count() }} Komentar</span>
                                </a>
                            </div>

                            <!-- Featured Thumbnail -->
                            @if($detailThumb)
                                <div class="mt-6 rounded-2xl overflow-hidden border border-gray-200 bg-gray-50 shadow-2xs">
                                    <img src="{{ $detailThumb }}" alt="{{ $heading }}" class="w-full h-auto max-h-[500px] object-cover">
                                </div>
                            @endif

                            <!-- Excerpt (if available) -->
                            @if(data_get($record, 'excerpt'))
                                <div class="mt-6 p-4 rounded-xl bg-brand-50/50 border-l-4 border-brand-500 text-sm sm:text-base font-medium text-gray-700 italic leading-relaxed">
                                    {{ $record->excerpt }}
                                </div>
                            @endif

                            <!-- Mobile Article Readability CSS (16px font, generous 1.75 line-height, left-aligned on small screens to prevent justify gaps) -->
                            <style>
                                @media (max-width: 639px) {
                                    .public-article-prose {
                                        font-size: 16px !important;
                                        line-height: 1.75 !important;
                                    }
                                    .public-article-prose p,
                                    .public-article-prose div,
                                    .public-article-prose li,
                                    .public-article-prose span {
                                        line-height: 1.75 !important;
                                    }
                                    .public-article-prose p,
                                    .public-article-prose div,
                                    .public-article-prose li {
                                        text-align: left !important;
                                    }
                                }
                                .public-article-prose iframe.iframe-tall {
                                    aspect-ratio: auto !important;
                                    height: 760px;
                                    min-height: 620px;
                                }
                                @media (max-width: 767px) {
                                    .public-article-prose iframe.iframe-tall {
                                        height: 680px;
                                        min-height: 540px;
                                    }
                                }
                            </style>
                            <!-- Rich Content Body (comfortable 16px mobile readability, left-aligned on small screens to avoid justify gaps) -->
                            <div class="public-article-prose mt-6 text-gray-800 font-normal leading-relaxed space-y-4 text-base break-words overflow-x-auto [&_p]:leading-relaxed [&_p]:mb-4 [&_p]:font-normal [&_b]:font-bold [&_strong]:font-bold [&_h2]:text-xl sm:[&_h2]:text-2xl [&_h2]:font-bold [&_h2]:text-gray-900 [&_h2]:mt-6 [&_h2]:mb-3 [&_h2_div]:text-base [&_h2_div]:font-normal [&_h2_p]:text-base [&_h2_p]:font-normal [&_h2_ol]:text-base [&_h2_ol]:font-normal [&_h2_ul]:text-base [&_h2_ul]:font-normal [&_h2_li]:font-normal [&_h3]:text-lg sm:[&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-gray-900 [&_h3]:mt-5 [&_h3]:mb-2 [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5 [&_ol]:list-decimal [&_ol]:pl-5 [&_ol]:space-y-1.5 [&_img]:max-w-full [&_img]:h-auto [&_img]:rounded-xl [&_img]:my-4 [&_iframe]:w-full [&_iframe]:aspect-video [&_iframe]:rounded-xl [&_blockquote]:border-l-4 [&_blockquote]:border-brand-500 [&_blockquote]:pl-4 [&_blockquote]:italic [&_blockquote]:text-gray-600 [&_table]:w-full [&_table]:border-collapse [&_th]:border [&_th]:border-gray-200 [&_th]:p-2.5 [&_th]:bg-gray-50 [&_td]:border [&_td]:border-gray-200 [&_td]:p-2.5">
                                {!! $contentHtml !!}
                            </div>

                            <!-- Author Box -->
                            <div class="mt-10 p-5 sm:p-6 rounded-2xl bg-gray-50/80 border border-gray-200 flex flex-col sm:flex-row items-center gap-4 text-center sm:text-start">
                                <div class="relative w-16 h-16 sm:w-20 sm:h-20 rounded-full overflow-hidden {{ $authorPhoto === school_logo() ? 'bg-white p-1.5' : 'bg-gray-100' }} ring-4 ring-white shadow-sm shrink-0">
                                    <img src="{{ $authorPhoto }}" alt="{{ $authorName }}" class="w-full h-full {{ $authorPhoto === school_logo() ? 'object-contain' : 'object-cover' }}" onerror="this.onerror=null; this.src='{{ $defaultAuthorPhoto }}'">
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-brand-500 mb-0.5">Penulis Artikel</div>
                                    <h4 class="text-base sm:text-lg font-bold text-gray-900">{{ $authorName }}</h4>
                                </div>
                            </div>

                            <!-- Tags (if available) -->
                            @if(isset($tags) && $tags->isNotEmpty())
                                <div class="mt-8 pt-6 border-t border-gray-100">
                                    <div class="flex items-center gap-2 mb-3">
                                        <svg class="size-4 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                                        <span class="text-xs font-bold uppercase tracking-wider text-gray-700">Tags:</span>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($tags as $t)
                                            <a href="{{ url('berita?keyword=' . urlencode($t->name)) }}" class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-medium bg-gray-100 text-gray-700 hover:bg-brand-50 hover:text-brand-500 transition">
                                                #{{ $t->name }}
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <!-- Social Share Buttons -->
                            <div class="mt-8 pt-6 border-t border-gray-100" x-data="{ copied: false }">
                                <span class="text-xs font-bold uppercase tracking-wider text-gray-700 block mb-3">Bagikan Postingan Ini:</span>
                                <div class="flex flex-wrap gap-2.5">
                                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(request()->url()) }}" target="_blank" rel="noopener noreferrer"
                                        style="background-color: #1877F2; color: #ffffff !important;"
                                        class="public-share-btn public-share-btn-solid public-share-fb text-white! shadow-2xs">
                                        <svg class="size-3.5 shrink-0" fill="#ffffff" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                                        <span style="color: #ffffff !important;">Facebook</span>
                                    </a>
                                    <a href="https://twitter.com/intent/tweet?url={{ urlencode(request()->url()) }}&text={{ urlencode($heading) }}" target="_blank" rel="noopener noreferrer"
                                        style="background-color: #1e293b; color: #ffffff !important;"
                                        class="public-share-btn public-share-btn-solid public-share-x text-white! shadow-2xs">
                                        <svg class="size-3.5 shrink-0" fill="#ffffff" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 23.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                                        <span style="color: #ffffff !important;">X / Twitter</span>
                                    </a>
                                    <a href="https://api.whatsapp.com/send?text={{ urlencode($heading . ' - ' . request()->url()) }}" target="_blank" rel="noopener noreferrer"
                                        style="background-color: #16a34a; color: #ffffff !important;"
                                        class="public-share-btn public-share-btn-solid public-share-wa text-white! shadow-2xs">
                                        <svg class="size-3.5 shrink-0" fill="#ffffff" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372s-1.04 1.016-1.04 2.479 1.065 2.876 1.213 3.074c.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                        <span style="color: #ffffff !important;">WhatsApp</span>
                                    </a>
                                    <a href="https://t.me/share/url?url={{ urlencode(request()->url()) }}&text={{ urlencode($heading) }}" target="_blank" rel="noopener noreferrer"
                                        style="background-color: #0284c7; color: #ffffff !important;"
                                        class="public-share-btn public-share-btn-solid public-share-tg text-white! shadow-2xs">
                                        <svg class="size-3.5 shrink-0" fill="#ffffff" viewBox="0 0 24 24"><path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.446 1.394c-.16.16-.295.295-.605.295l.213-3.053 5.56-5.023c.242-.213-.054-.333-.373-.121l-6.871 4.326-2.962-.924c-.643-.204-.657-.643.136-.953l11.57-4.461c.536-.194 1.006.128.832.942z"/></svg>
                                        <span style="color: #ffffff !important;">Telegram</span>
                                    </a>
                                    <button type="button" @click="navigator.clipboard.writeText('{{ request()->url() }}'); copied = true; setTimeout(() => copied = false, 2500)"
                                        class="public-share-btn public-share-copy cursor-pointer">
                                        <svg class="size-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                        <span x-text="copied ? 'Link Disalin!' : 'Salin Link'">Salin Link</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Comments Section (positioned directly above Prev/Next navigation, with nested replies & official Admin Sekolah badge) -->
                            @php
                                $topComments = $comments->filter(fn ($cm) => empty($cm->parent_id))->values();
                                $repliesByParent = $comments->filter(fn ($cm) => !empty($cm->parent_id))->groupBy('parent_id');
                            @endphp
                            <div class="mt-10 pt-8 border-t border-gray-100 scroll-mt-28" style="scroll-margin-top: 110px;" id="comments" x-data="{
                                replyToId: {{ old('parent_id') ? (int) old('parent_id') : 'null' }},
                                replyToName: '',
                                startReply(id, name) {
                                    this.replyToId = id;
                                    this.replyToName = name;
                                    this.$nextTick(() => {
                                        const form = document.getElementById('comment-form-box');
                                        if (form) form.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                        const ta = document.getElementById('comment-content');
                                        if (ta) ta.focus();
                                    });
                                },
                                cancelReply() {
                                    this.replyToId = null;
                                    this.replyToName = '';
                                }
                            }">
                                <h3 class="text-base sm:text-lg font-bold text-gray-900 mb-6">
                                    Komentar ({{ $comments->count() }})
                                </h3>

                                @if(session('comment_status'))
                                    <div class="mb-6 p-4 rounded-xl bg-success-50 border border-success-200 text-xs sm:text-sm text-success-800 flex items-center gap-2">
                                        <svg class="size-4 text-success-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        <span>{{ session('comment_status') }}</span>
                                    </div>
                                @endif

                                @if($topComments->isNotEmpty())
                                    <div class="space-y-4 mb-8">
                                        @foreach($topComments as $comment)
                                            @php
                                                $childReplies = $repliesByParent->get($comment->id ?? 0, collect());
                                                $isAdminComment = !empty($comment->is_admin_reply);
                                            @endphp
                                            <div class="space-y-2.5">
                                                <div class="p-4 rounded-xl {{ $isAdminComment ? 'bg-brand-50/60 border border-brand-200' : 'bg-gray-50/70 border border-gray-100' }} flex items-start gap-3.5">
                                                    <div class="w-10 h-10 rounded-full {{ $isAdminComment ? 'bg-brand-600 text-white' : 'bg-brand-100 text-brand-500' }} flex items-center justify-center font-bold text-sm shrink-0">
                                                        {{ strtoupper(substr($comment->name, 0, 1)) }}
                                                    </div>
                                                    <div class="flex-1 min-w-0">
                                                        <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                                                            <div class="flex flex-wrap items-center gap-2">
                                                                <h5 class="text-xs sm:text-sm font-bold text-gray-900">{{ $comment->name }}</h5>
                                                                @if($isAdminComment)
                                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-600 text-white">Admin Sekolah</span>
                                                                @endif
                                                            </div>
                                                            <span class="text-[11px] text-gray-400">{{ format_tanggal_indo($comment->created_at, true) }}</span>
                                                        </div>
                                                        <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-line">{{ $comment->content }}</p>
                                                        @if(!empty($comment->id))
                                                            <div class="mt-2">
                                                                <button type="button"
                                                                    @click="startReply({{ (int) $comment->id }}, @js($comment->name))"
                                                                    class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 hover:text-brand-700 hover:underline cursor-pointer">
                                                                    <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                                                    <span>Balas</span>
                                                                </button>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>

                                                @if($childReplies->isNotEmpty())
                                                    <div class="ms-6 sm:ms-12 ps-3 sm:ps-4 border-s-2 border-brand-200 space-y-2.5">
                                                        @foreach($childReplies as $reply)
                                                            @php $isAdminRep = !empty($reply->is_admin_reply); @endphp
                                                            <div class="p-3.5 rounded-xl {{ $isAdminRep ? 'bg-brand-50/70 border border-brand-200' : 'bg-white border border-gray-200/80' }} flex items-start gap-3">
                                                                <div class="w-8 h-8 rounded-full {{ $isAdminRep ? 'bg-brand-600 text-white' : 'bg-gray-200 text-gray-700' }} flex items-center justify-center font-bold text-xs shrink-0">
                                                                    {{ strtoupper(substr($reply->name, 0, 1)) }}
                                                                </div>
                                                                <div class="flex-1 min-w-0">
                                                                    <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                                                                        <div class="flex flex-wrap items-center gap-2">
                                                                            <h6 class="text-xs sm:text-sm font-bold text-gray-900">{{ $reply->name }}</h6>
                                                                            @if($isAdminRep)
                                                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-brand-600 text-white">Admin Sekolah</span>
                                                                            @endif
                                                                        </div>
                                                                        <span class="text-[11px] text-gray-400">{{ format_tanggal_indo($reply->created_at, true) }}</span>
                                                                    </div>
                                                                    <p class="text-sm text-gray-700 leading-relaxed whitespace-pre-line">{{ $reply->content }}</p>
                                                                    @if(!empty($comment->id))
                                                                        <div class="mt-1.5">
                                                                            <button type="button"
                                                                                @click="startReply({{ (int) $comment->id }}, @js($reply->name))"
                                                                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-600 hover:text-brand-700 hover:underline cursor-pointer">
                                                                                <svg class="size-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6"/></svg>
                                                                                <span>Balas</span>
                                                                            </button>
                                                                        </div>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="text-xs sm:text-sm text-gray-400 italic mb-8">Belum ada komentar pada artikel ini. Jadilah yang pertama berkomentar!</p>
                                @endif

                                <!-- Comment Form (TailAdmin Inputs) -->
                                <div id="comment-form-box" class="rounded-xl bg-gray-50/50 border border-gray-200 p-5 sm:p-6">
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                        <h4 class="text-sm sm:text-base font-bold text-gray-900" x-text="replyToId ? 'Balas Komentar' : 'Tinggalkan Komentar'">Tinggalkan Komentar</h4>
                                    </div>
                                    <div x-show="replyToId" x-cloak class="mb-4 flex items-center justify-between gap-2 rounded-xl border border-brand-200 bg-brand-50 px-3.5 py-2.5 text-xs text-brand-800">
                                        <span>Membalas komentar <strong x-text="replyToName"></strong></span>
                                        <button type="button" @click="cancelReply()" class="font-bold text-brand-700 hover:underline cursor-pointer">&times; Batal</button>
                                    </div>
                                    <form method="post" action="{{ route('public.comments.submit') }}" class="space-y-4">
                                        @csrf
                                        <input type="hidden" name="post_id" value="{{ $record->id }}">
                                        <input type="hidden" name="parent_id" :value="replyToId || ''">
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                            <div>
                                                <label for="comment-name" class="block text-xs font-semibold text-gray-700 mb-1.5">Nama Lengkap <span class="text-error-500">*</span></label>
                                                <input id="comment-name" name="name" value="{{ old('name') }}" placeholder="Masukkan nama Anda..." required
                                                    class="w-full h-11 px-4 rounded-xl border border-gray-200 bg-white text-sm text-gray-800 placeholder:text-gray-400 shadow-theme-xs focus:border-brand-500 focus:outline-hidden transition">
                                            </div>
                                            <div>
                                                <label for="comment-email" class="block text-xs font-semibold text-gray-700 mb-1.5">Alamat Email <span class="text-error-500">*</span></label>
                                                <input id="comment-email" name="email" type="email" value="{{ old('email') }}" placeholder="contoh@email.com" required
                                                    class="w-full h-11 px-4 rounded-xl border border-gray-200 bg-white text-sm text-gray-800 placeholder:text-gray-400 shadow-theme-xs focus:border-brand-500 focus:outline-hidden transition">
                                            </div>
                                        </div>
                                        <div>
                                            <label for="comment-content" class="block text-xs font-semibold text-gray-700 mb-1.5" x-text="replyToId ? 'Isi Balasan *' : 'Isi Komentar *'">Isi Komentar <span class="text-error-500">*</span></label>
                                            <textarea id="comment-content" name="content" rows="4" placeholder="Tulis komentar atau balasan Anda di sini..." required
                                                class="w-full p-4 rounded-xl border border-gray-200 bg-white text-sm text-gray-800 placeholder:text-gray-400 shadow-theme-xs focus:border-brand-500 focus:outline-hidden transition">{{ old('content') }}</textarea>
                                        </div>
                                        <button type="submit" class="inline-flex items-center justify-center px-6 py-2.5 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs sm:text-sm font-semibold shadow-theme-xs hover:shadow-theme-sm transition cursor-pointer"
                                            x-text="replyToId ? 'Kirim Balasan' : 'Kirim Komentar'">
                                            Kirim Komentar
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Previous / Next Navigation -->
                            @if($previous_post || $next_post)
                                <div class="mt-8 pt-6 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    @if($previous_post)
                                        <a href="{{ url(($previous_post->type ?? 'berita') . '/' . $previous_post->slug) }}" class="p-4 rounded-xl border border-gray-200 hover:border-brand-300 hover:bg-gray-50/50 transition group flex flex-col justify-between">
                                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-gray-400 group-hover:text-brand-500 uppercase tracking-wider mb-1">
                                                <svg class="size-3.5 transition-transform group-hover:-translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                                <span>Sebelumnya</span>
                                            </span>
                                            <h5 class="text-xs sm:text-sm font-bold text-gray-900 group-hover:text-brand-500 line-clamp-2 leading-snug">
                                                {{ $previous_post->title }}
                                            </h5>
                                        </a>
                                    @else
                                        <div></div>
                                    @endif

                                    @if($next_post)
                                        <a href="{{ url(($next_post->type ?? 'berita') . '/' . $next_post->slug) }}" class="p-4 rounded-xl border border-gray-200 hover:border-brand-300 hover:bg-gray-50/50 transition group flex flex-col justify-between text-end items-end">
                                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-gray-400 group-hover:text-brand-500 uppercase tracking-wider mb-1">
                                                <span>Selanjutnya</span>
                                                <svg class="size-3.5 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            </span>
                                            <h5 class="text-xs sm:text-sm font-bold text-gray-900 group-hover:text-brand-500 line-clamp-2 leading-snug">
                                                {{ $next_post->title }}
                                            </h5>
                                        </a>
                                    @endif
                                </div>
                            @endif

                            <!-- Related Posts (TailAdmin Cards) -->
                            @if(isset($recent_posts) && $recent_posts->isNotEmpty())
                                <div class="mt-10 pt-8 border-t border-gray-100">
                                    <div class="flex items-center justify-between mb-4">
                                        <h3 class="text-base sm:text-lg font-bold text-gray-900">Postingan Terkait</h3>
                                        <a href="{{ route('public.news') }}" class="text-xs font-semibold text-brand-500 hover:underline">Lihat Semua</a>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        @foreach($recent_posts->take(4) as $relPost)
                                            @php
                                                $relThumb = $relPost->thumbnail ? upload_url($relPost->thumbnail) : null;
                                                $relDate = format_tanggal_indo($relPost->published_at);
                                                $relUrl = url(($relPost->type ?? 'berita') . '/' . $relPost->slug);
                                            @endphp
                                            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-theme-xs hover:shadow-theme-md transition-all group flex flex-col justify-between">
                                                <div>
                                                    @if($relThumb)
                                                        <a href="{{ $relUrl }}" class="aspect-video rounded-lg overflow-hidden bg-gray-100 block mb-3 border border-gray-100">
                                                            <img src="{{ $relThumb }}" alt="{{ $relPost->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                                                        </a>
                                                    @endif
                                                    <span class="text-[10px] font-bold text-brand-500 uppercase tracking-wider block mb-1">
                                                        {{ $relDate }}
                                                    </span>
                                                    <h4 class="text-xs sm:text-sm font-bold text-gray-900 group-hover:text-brand-500 transition line-clamp-2 leading-snug">
                                                        <a href="{{ $relUrl }}">{{ $relPost->title }}</a>
                                                    </h4>
                                                </div>
                                                <div class="mt-3 pt-2.5 border-t border-gray-100 flex items-center justify-between text-[11px] text-gray-500">
                                                    <span>{{ ucfirst($relPost->type ?? 'Berita') }}</span>
                                                    <a href="{{ $relUrl }}" class="font-semibold text-brand-500 hover:underline">Baca &rarr;</a>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </article>
                    </div>

                    <!-- Right: Sidebar Column with all 5 smanben1 widgets -->
                    <div class="col-span-12 lg:col-span-4" data-aos="fade-up">
                        <x-public.sidebar :sambutan="$sambutan" :agenda-list="$agenda_list" :polling="$polling" :links="$links" :categories="$categories" :recent-posts="$recent_posts" />
                    </div>
                </div>
            @elseif($page === 'staff')
                <!-- Guru & Tenaga Kependidikan (GTK) -->
                <div x-data="{
                    showModal: false,
                    selected: null,
                    openModal(person) {
                        this.selected = person;
                        this.showModal = true;
                    }
                }">
                    @php
                        $gStats = $gtkStats ?? ['total' => $items->total(), 'gender' => ['Laki-laki' => 0, 'Perempuan' => 0], 'status' => [], 'jenis_ptk' => [], 'asn' => 0];
                        $hasGtkFilter = request()->filled('keyword') || request()->filled('jenis_ptk') || request()->filled('status_kepegawaian') || request()->filled('jk');
                    @endphp

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                        <!-- Kolom Kiri: Komposisi Status, Filter & Daftar GTK (Langsung Tampil di Atas) -->
                        <div class="lg:col-span-8 space-y-5">
                            <!-- Komposisi Status + Filter & Search Toolbar -->
                            <div class="rounded-2xl border border-gray-200 bg-white p-4 sm:p-5 shadow-theme-xs space-y-4">
                                @if(!empty($gStats['status']))
                                    <div class="flex flex-wrap items-center gap-2 pb-3.5 border-b border-gray-100">
                                        <span class="text-xs font-bold text-gray-700 me-1">Komposisi Status:</span>
                                        @foreach($gStats['status'] as $stName => $stCount)
                                            <a href="{{ url()->current() . '?' . http_build_query(array_filter(['status_kepegawaian' => $stName, 'jenis_ptk' => $selectedJenisPtk ?? '', 'jk' => $selectedJk ?? '', 'keyword' => $keyword ?? ''])) }}"
                                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition {{ ($selectedStatusKepeg ?? '') === $stName ? 'border-brand-500 bg-brand-500 text-white' : 'border-gray-200 bg-gray-50 text-gray-700 hover:border-brand-300 hover:bg-brand-50' }}">
                                                <span>{{ $stName }}</span>
                                                <span class="rounded-full px-1.5 py-0.2 text-[10px] {{ ($selectedStatusKepeg ?? '') === $stName ? 'bg-white/20 text-white' : 'bg-white text-brand-700' }}">{{ $stCount }}</span>
                                            </a>
                                        @endforeach
                                    </div>
                                @endif

                                <form method="GET" action="{{ url()->current() }}" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-2.5">
                                    <div class="relative sm:col-span-2 xl:col-span-4">
                                        <span class="absolute inset-y-0 start-0 flex items-center ps-3 pointer-events-none text-gray-400">
                                            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                        </span>
                                        <input type="text" name="keyword" value="{{ request('keyword') }}" placeholder="Cari nama, NIP, mapel..."
                                            class="w-full h-10 ps-9 pe-3 rounded-xl border border-gray-200 bg-white text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-hidden transition">
                                    </div>
                                    <div class="xl:col-span-3">
                                        <select name="jenis_ptk" onchange="this.form.submit()"
                                            class="w-full h-10 px-2.5 rounded-xl border border-gray-200 bg-white text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden">
                                            <option value="">Semua Jenis PTK</option>
                                            @foreach(($gtkJenisList ?? collect()) as $jp)
                                                <option value="{{ $jp }}" {{ ($selectedJenisPtk ?? '') === $jp ? 'selected' : '' }}>{{ $jp }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="xl:col-span-2">
                                        <select name="status_kepegawaian" onchange="this.form.submit()"
                                            class="w-full h-10 px-2.5 rounded-xl border border-gray-200 bg-white text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden">
                                            <option value="">Semua Status</option>
                                            @foreach(($gtkStatusList ?? collect()) as $sk)
                                                <option value="{{ $sk }}" {{ ($selectedStatusKepeg ?? '') === $sk ? 'selected' : '' }}>{{ $sk }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="xl:col-span-1">
                                        <select name="jk" onchange="this.form.submit()"
                                            class="w-full h-10 px-2 rounded-xl border border-gray-200 bg-white text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden">
                                            <option value="">L/P</option>
                                            <option value="L" {{ ($selectedJk ?? '') === 'L' ? 'selected' : '' }}>Laki-laki</option>
                                            <option value="P" {{ ($selectedJk ?? '') === 'P' ? 'selected' : '' }}>Perempuan</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2 xl:col-span-2 flex items-center gap-1.5">
                                        <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1 h-10 px-3 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-semibold shadow-theme-xs transition cursor-pointer">
                                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                            <span>Cari</span>
                                        </button>
                                        @if($hasGtkFilter)
                                            <a href="{{ url()->current() }}" class="inline-flex items-center justify-center h-10 px-2.5 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 text-gray-700 text-xs font-semibold transition" title="Reset Filter">
                                                Reset
                                            </a>
                                        @endif
                                    </div>
                                </form>

                                <div class="pt-3 border-t border-gray-100 flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500">
                                    <span>Menampilkan <strong class="text-gray-800">{{ $items->total() }}</strong> Guru &amp; Tenaga Kependidikan</span>
                                    @if($hasGtkFilter)
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if(!empty($selectedJenisPtk))<span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-semibold text-brand-700">PTK: {{ $selectedJenisPtk }}</span>@endif
                                            @if(!empty($selectedStatusKepeg))<span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-semibold text-brand-700">Status: {{ $selectedStatusKepeg }}</span>@endif
                                            @if(!empty($selectedJk))<span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-semibold text-brand-700">{{ $selectedJk === 'L' ? 'Laki-laki' : 'Perempuan' }}</span>@endif
                                            @if(request()->filled('keyword'))<span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-semibold text-brand-700">"{{ request('keyword') }}"</span>@endif
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- GTK Grid Cards -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-5">
                                @forelse($items as $person)
                                    @php
                                        $photoSrc = person_avatar($person->foto ?? null, $person->jk ?? null, 'gtk');
                                        $isKepsek = !empty($person->is_kepala_sekolah);
                                        $jabatan = !empty($person->display_role)
                                            ? $person->display_role
                                            : ($isKepsek ? ($person->jenis_ptk ?: 'Kepala Sekolah') : (!empty($person->mapel_list) ? 'Guru ' . implode(', ', array_slice($person->mapel_list, 0, 2)) : ($person->jenis_ptk ?: 'Tenaga Pendidik')));
                                        $ptkData = [
                                            'id' => $person->id,
                                            'nama' => $person->nama,
                                            'foto' => $photoSrc,
                                            'status_kepegawaian' => $person->status_kepegawaian ?: '-',
                                            'jenis_ptk' => $person->jenis_ptk ?: '-',
                                            'display_role' => $jabatan,
                                            'mapel' => $person->mapel_list ?? []
                                        ];
                                    @endphp
                                    <div class="rounded-2xl border {{ $isKepsek ? 'border-brand-300 bg-gradient-to-b from-brand-50/50 via-white to-white ring-1 ring-brand-200/70' : 'border-gray-200 bg-white' }} p-5 shadow-theme-xs hover:shadow-theme-md transition-all h-full flex flex-col items-center text-center group">
                                        <div class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-full overflow-hidden bg-gray-50 ring-4 {{ $isKepsek ? 'ring-brand-200 group-hover:ring-brand-300' : 'ring-gray-100 group-hover:ring-brand-100' }} transition-all shrink-0 mb-3.5 shadow-theme-xs">
                                            <img src="{{ $photoSrc }}" alt="{{ $person->nama }}" class="w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-300" loading="lazy">
                                        </div>
                                        <h3 class="text-sm font-bold text-gray-900 group-hover:text-brand-500 transition-colors line-clamp-2 leading-snug">
                                            {{ $person->nama }}
                                        </h3>
                                        <span class="inline-block mt-2 px-3 py-1 rounded-full text-[11px] font-semibold line-clamp-2 {{ $isKepsek ? 'bg-brand-600 text-white shadow-theme-xs' : 'bg-brand-50 text-brand-600' }}">
                                            {{ $jabatan }}
                                        </span>
                                        @if(!empty($person->status_kepegawaian) && $person->status_kepegawaian !== '-')
                                            <span class="text-[11px] text-gray-400 mt-1">Status: {{ $person->status_kepegawaian }}</span>
                                        @endif
                                        <div class="mt-auto pt-3.5 w-full border-t border-gray-100">
                                            <button type="button" @click="openModal({{ json_encode($ptkData) }})"
                                                class="inline-flex items-center justify-center gap-1.5 w-full py-2 px-3 rounded-xl border border-gray-200 bg-white hover:bg-brand-50 hover:border-brand-300 text-xs font-semibold text-gray-700 hover:text-brand-600 shadow-theme-xs transition-all cursor-pointer">
                                                <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span>Lihat Profil</span>
                                            </button>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-span-full public-empty-state">
                                        <h2>Belum ada data guru &amp; tenaga kependidikan yang sesuai.</h2>
                                    </div>
                                @endforelse
                            </div>

                            <!-- Pagination -->
                            @if($items->hasPages())
                                <div class="pt-3 flex justify-center sm:justify-end">
                                    {{ $items->links('vendor.pagination.tailwind') }}
                                </div>
                            @endif
                        </div>

                        <!-- Kolom Kanan (Sticky): Grafik Statistik GTK -->
                        <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-24">
                            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <h3 class="text-sm font-bold text-gray-900">Statistik Jenis Kelamin</h3>
                                    <span class="text-[11px] font-semibold text-gray-400">{{ $gStats['total'] }} GTK</span>
                                </div>
                                @if(($gStats['total'] ?? 0) > 0)
                                    <div id="public-gtk-gender-chart" class="min-h-[220px]"></div>
                                @else
                                    <div class="min-h-[220px] flex items-center justify-center text-xs text-gray-400">Belum ada data</div>
                                @endif
                            </div>

                            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <h3 class="text-sm font-bold text-gray-900">Status Kepegawaian</h3>
                                    <span class="text-[11px] font-semibold text-gray-400">{{ count($gStats['status'] ?? []) }} kategori</span>
                                </div>
                                @if(!empty($gStats['status']))
                                    <div id="public-gtk-status-chart" class="min-h-[220px]"></div>
                                @else
                                    <div class="min-h-[220px] flex items-center justify-center text-xs text-gray-400">Belum ada data</div>
                                @endif
                            </div>

                            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs">
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <h3 class="text-sm font-bold text-gray-900">Sebaran Jenis PTK</h3>
                                    <span class="text-[11px] font-semibold text-gray-400">{{ count($gStats['jenis_ptk'] ?? []) }} jenis</span>
                                </div>
                                @if(!empty($gStats['jenis_ptk']))
                                    <div id="public-gtk-jenis-chart" class="min-h-[220px]"></div>
                                @else
                                    <div class="min-h-[220px] flex items-center justify-center text-xs text-gray-400">Belum ada data</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Detail Modal GTK (TailAdmin Component Card Modal) -->
                    <div x-show="showModal" x-cloak
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        @keydown.escape.window="showModal = false"
                        class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
                        @click.self="showModal = false">
                        <div class="relative w-full max-w-lg bg-white rounded-2xl overflow-hidden shadow-2xl border border-gray-200" @click.stop>
                            <!-- Header -->
                            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded-lg bg-brand-50 text-brand-500 flex items-center justify-center">
                                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    </div>
                                    <h4 class="text-sm font-bold text-gray-900">Detail Profil Pendidik &amp; GTK</h4>
                                </div>
                                <button type="button" @click="showModal = false" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition">
                                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                            <!-- Body -->
                            <div class="p-6 max-h-[80vh] overflow-y-auto">
                                <template x-if="selected">
                                    <div>
                                        <div class="text-center mb-6">
                                            <div class="w-24 h-24 mx-auto rounded-full overflow-hidden bg-gray-100 border-4 border-white shadow-md mb-3">
                                                <img :src="selected.foto || '{{ person_avatar(null, null, 'gtk') }}'" :alt="selected.nama" class="w-full h-full object-cover object-top" onerror="this.onerror=null; this.src='{{ person_avatar(null, null, 'gtk') }}'">
                                            </div>
                                            <h3 class="text-lg font-bold text-gray-900" x-text="selected.nama"></h3>
                                            <span class="inline-block mt-1 px-3 py-0.5 rounded-full text-xs font-semibold bg-brand-50 text-brand-600" x-text="selected.display_role || selected.jenis_ptk"></span>
                                        </div>
                                        <div class="bg-gray-50/80 rounded-xl p-4 border border-gray-100 divide-y divide-gray-100 text-xs sm:text-sm">
                                            <div class="py-2.5 flex items-center justify-between gap-4">
                                                <span class="text-gray-500">Jabatan / Jenis PTK</span>
                                                <strong class="text-gray-900 font-semibold text-end" x-text="selected.jenis_ptk"></strong>
                                            </div>
                                            <div class="py-2.5 flex items-center justify-between gap-4">
                                                <span class="text-gray-500">Status Kepegawaian</span>
                                                <strong class="text-gray-900 font-semibold text-end" x-text="selected.status_kepegawaian"></strong>
                                            </div>
                                            <template x-if="selected.mapel && selected.mapel.length > 0">
                                                <div class="py-2.5 flex flex-col gap-1.5">
                                                    <span class="text-gray-500">Mata Pelajaran yang Diampu:</span>
                                                    <div class="flex flex-wrap gap-1 mt-1">
                                                        <template x-for="m in selected.mapel" :key="m">
                                                            <span class="px-2.5 py-0.5 rounded-md bg-white border border-gray-200 text-gray-700 text-xs font-medium" x-text="m"></span>
                                                        </template>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="px-6 py-3.5 bg-gray-50/70 border-t border-gray-100 flex justify-end">
                                <button type="button" @click="showModal = false" class="px-4 py-2 rounded-xl border border-gray-200 bg-white hover:bg-gray-50 text-xs font-semibold text-gray-700 shadow-theme-xs transition">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>

                    <script>
                    (function () {
                        const stats = @js($gStats);
                        function donutOpts(labels, series, colors) {
                            return {
                                chart: { type: 'donut', height: 225, fontFamily: 'Outfit, sans-serif' },
                                series: series,
                                labels: labels,
                                colors: colors,
                                stroke: { width: 2, colors: ['#ffffff'] },
                                plotOptions: {
                                    pie: {
                                        donut: {
                                            size: '56%',
                                            labels: {
                                                show: true,
                                                total: {
                                                    show: true,
                                                    label: 'Total',
                                                    fontSize: '11px',
                                                    fontWeight: 600,
                                                    color: '#6b7280',
                                                    formatter: function (w) {
                                                        return w.globals.seriesTotals.reduce(function (a, b) { return a + b; }, 0);
                                                    }
                                                }
                                            }
                                        }
                                    }
                                },
                                dataLabels: {
                                    enabled: true,
                                    dropShadow: { enabled: false },
                                    style: { fontSize: '11px', fontWeight: 700, colors: ['#ffffff'] }
                                },
                                tooltip: { theme: 'light', fillSeriesColor: false },
                                legend: {
                                    position: 'bottom',
                                    fontSize: '11.5px',
                                    labels: { colors: '#374151' },
                                    formatter: function (seriesName, opts) {
                                        return seriesName + ' (' + opts.w.globals.series[opts.seriesIndex] + ')';
                                    }
                                }
                            };
                        }
                        function renderGtkCharts() {
                            if (typeof ApexCharts === 'undefined') return;
                            const genderEl = document.getElementById('public-gtk-gender-chart');
                            const statusEl = document.getElementById('public-gtk-status-chart');
                            const jenisEl = document.getElementById('public-gtk-jenis-chart');

                            if (genderEl && !genderEl.dataset.rendered) {
                                const gEntries = Object.entries(stats.gender || {}).filter(function (e) { return Number(e[1]) > 0; });
                                if (gEntries.length > 0) {
                                    genderEl.dataset.rendered = '1';
                                    new ApexCharts(genderEl, donutOpts(
                                        gEntries.map(function (e) { return e[0]; }),
                                        gEntries.map(function (e) { return Number(e[1]); }),
                                        gEntries.map(function (e) { return e[0] === 'Perempuan' ? '#ec4899' : '#465fff'; })
                                    )).render();
                                }
                            }

                            if (statusEl && !statusEl.dataset.rendered) {
                                const sEntries = Object.entries(stats.status || {}).filter(function (e) { return Number(e[1]) > 0; });
                                if (sEntries.length > 0) {
                                    statusEl.dataset.rendered = '1';
                                    new ApexCharts(statusEl, donutOpts(
                                        sEntries.map(function (e) { return e[0]; }),
                                        sEntries.map(function (e) { return Number(e[1]); }),
                                        ['#10b981', '#465fff', '#f59e0b', '#8b5cf6', '#06b6d4', '#ef4444']
                                    )).render();
                                }
                            }

                            if (jenisEl && !jenisEl.dataset.rendered) {
                                const jEntries = Object.entries(stats.jenis_ptk || {}).filter(function (e) { return Number(e[1]) > 0; });
                                if (jEntries.length > 0) {
                                    jenisEl.dataset.rendered = '1';
                                    new ApexCharts(jenisEl, {
                                        chart: { type: 'bar', height: Math.max(220, jEntries.length * 36), toolbar: { show: false }, fontFamily: 'Outfit, sans-serif' },
                                        plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '60%', distributed: true } },
                                        series: [{ name: 'Jumlah GTK', data: jEntries.map(function (e) { return Number(e[1]); }) }],
                                        xaxis: { categories: jEntries.map(function (e) { return e[0]; }), labels: { style: { fontSize: '11px', colors: '#6b7280' } } },
                                        yaxis: { labels: { style: { fontSize: '11px', colors: '#374151' }, maxWidth: 140 } },
                                        colors: ['#0b3d91', '#465fff', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4'],
                                        legend: { show: false },
                                        tooltip: { theme: 'light' },
                                        dataLabels: { enabled: true, dropShadow: { enabled: false }, style: { fontSize: '11px', fontWeight: 700, colors: ['#ffffff'] } }
                                    }).render();
                                }
                            }
                        }
                        if (typeof ApexCharts !== 'undefined') {
                            renderGtkCharts();
                        } else {
                            let existing = document.querySelector('script[src*="apexcharts"]');
                            if (existing) {
                                existing.addEventListener('load', renderGtkCharts);
                            } else {
                                const s = document.createElement('script');
                                s.src = 'https://cdn.jsdelivr.net/npm/apexcharts';
                                s.onload = renderGtkCharts;
                                document.head.appendChild(s);
                            }
                        }
                    })();
                    </script>
                </div>
            @elseif($page === 'students')
                @include('public.partials.students-directory')
            @elseif($page === 'alumni')
                @include('public.partials.alumni-directory')
            @elseif(in_array($page, ['news', 'articles', 'announcements', 'posts']) && $items->isNotEmpty())
                <!-- Berita & Pengumuman (TailAdmin Cards with Sidebar) -->
                <div class="grid grid-cols-12 gap-8 items-start">
                    <div class="col-span-12 lg:col-span-8">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @foreach($items as $post)
                                <div class="rounded-xl border border-gray-200 bg-white shadow-theme-xs hover:shadow-theme-md transition-all duration-300 overflow-hidden flex flex-col group" data-aos="fade-up">
                                    <a href="{{ url($post->type . '/' . $post->slug) }}" class="block relative aspect-video overflow-hidden bg-slate-100">
                                        @if($imageFor($post))
                                            <img src="{{ $imageFor($post) }}" alt="{{ $post->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center bg-slate-100 text-slate-400">
                                                <svg class="w-12 h-12 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                            </div>
                                        @endif
                                        <span class="absolute top-3 left-3 inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold bg-white/95 backdrop-blur-sm text-brand-500 shadow-sm">
                                            {{ ucfirst($post->type) }}
                                        </span>
                                    </a>
                                    <div class="p-5 sm:p-6 flex flex-col flex-1">
                                        <div class="flex items-center gap-2 text-xs text-slate-500 mb-2.5">
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                            <span>{{ format_tanggal_indo($post->published_at) }}</span>
                                        </div>
                                        <h3 class="text-base sm:text-lg font-bold text-gray-900 group-hover:text-brand-500 transition-colors line-clamp-2 leading-snug">
                                            <a href="{{ url($post->type . '/' . $post->slug) }}">{{ $post->title }}</a>
                                        </h3>
                                        <p class="mt-2 text-sm text-gray-600 line-clamp-3 leading-relaxed">
                                            {{ \Illuminate\Support\Str::limit(strip_tags($post->excerpt ?: $post->content), 140) }}
                                        </p>
                                        <div class="mt-auto pt-4 flex items-center justify-between border-t border-gray-100">
                                            <a href="{{ url($post->type . '/' . $post->slug) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-500 hover:text-brand-600 group-hover:translate-x-0.5 transition-transform">
                                                <span>Baca Selengkapnya</span>
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-span-12 lg:col-span-4">
                        <x-public.sidebar :sambutan="$sambutan" :agenda-list="$agenda_list" :polling="$polling" :links="$links" :categories="$categories" :recent-posts="$recent_posts" />
                    </div>
                </div>
            @elseif($page === 'gallery')
                <!-- Galeri Sekolah (TailAdmin Images: demo.tailadmin.com/images) -->
                @if($record)
                    {{-- Detail Album --}}
                    <div class="mb-6 flex flex-wrap items-center justify-between gap-4" data-aos="fade-up">
                        <a href="{{ route('public.gallery') }}" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold text-gray-700 bg-white border border-gray-200 shadow-theme-xs hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 transition">
                            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                            <span>Kembali ke Semua Album</span>
                        </a>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ ($record->type ?? '') === 'Video' ? 'bg-red-50 text-red-600 dark:bg-red-500/10 dark:text-red-400' : 'bg-brand-50 text-brand-500 dark:bg-brand-500/10 dark:text-brand-400' }}">
                            {{ ($record->type ?? '') === 'Video' ? 'Album Video' : 'Album Foto' }}
                        </span>
                    </div>

                    <!-- Album Header Card -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] mb-8" data-aos="fade-up">
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white tracking-tight">{{ $record->name }}</h2>
                        @if($record->description)
                            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400 max-w-3xl leading-relaxed">{{ $record->description }}</p>
                        @endif
                        <div class="mt-4 flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400 pt-4 border-t border-gray-100 dark:border-gray-800">
                            <span>Total: <strong class="text-gray-900 dark:text-white font-semibold">{{ $items->count() }} media</strong></span>
                            @if($record->created_at)
                                <span>&bull;</span>
                                <span>Dibuat: {{ format_tanggal_indo($record->created_at) }}</span>
                            @endif
                        </div>
                    </div>

                    @if(($record->type ?? '') === 'Video')
                        <!-- Video Grid (TailAdmin Ratio 16:9) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                            @forelse($items as $media)
                                @php
                                    $vUrl = $media->file_url ?? '';
                                    $yt = function_exists('getYouTubeId') ? getYouTubeId($vUrl) : null;
                                @endphp
                                <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-col group" data-aos="fade-up">
                                    <div class="relative aspect-video rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 bg-black mb-4">
                                        @if($yt)
                                            <iframe src="https://www.youtube.com/embed/{{ $yt }}" title="{{ $media->title }}" class="w-full h-full" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                                        @elseif($vUrl)
                                            <video controls src="{{ upload_url($vUrl) }}" class="w-full h-full object-cover"></video>
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-slate-400 text-xs">Video tidak tersedia</div>
                                        @endif
                                    </div>
                                    <h3 class="text-base font-bold text-gray-900 dark:text-white group-hover:text-brand-500 transition-colors line-clamp-2">{{ $media->title }}</h3>
                                    @if($media->description)
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 line-clamp-2 leading-relaxed">{{ $media->description }}</p>
                                    @endif
                                </div>
                            @empty
                                <div class="col-span-full public-empty-state">
                                    <h2>Belum ada video dalam album ini.</h2>
                                </div>
                            @endforelse
                        </div>
                    @else
                        @php
                            $cleanPhotoTitle = function (?string $title): string {
                                $t = trim((string) $title);
                                if ($t === '') return '';
                                if (preg_match('/\.(jpe?g|png|webp|gif|bmp|avif)$/i', $t)) return '';
                                if (preg_match('/^[a-f0-9_-]{16,}$/i', $t)) return '';
                                return $t;
                            };
                            $detailPhotos = collect($items)->map(function ($media) use ($imageFor, $cleanPhotoTitle, $record) {
                                $src = $imageFor($media) ?: upload_url($media->file_url ?? $media->thumbnail ?? '');
                                return [
                                    'src' => $src,
                                    'title' => $cleanPhotoTitle($media->title ?? ''),
                                    'description' => trim((string) ($media->description ?? '')),
                                    'album' => (string) ($record->name ?? ''),
                                ];
                            })->values()->all();
                        @endphp
                        <!-- Image in 3 Grid with Lightbox (Tanpa Nama File Mentah & Tanpa Tombol Unduh) -->
                        <div x-data="{
                                photos: @js($detailPhotos),
                                showLightbox: false,
                                lightboxIndex: 0,
                                get currentPhoto() { return this.photos[this.lightboxIndex] || { src: '', title: '', description: '', album: '' }; },
                                openLightbox(idx) { this.lightboxIndex = idx; this.showLightbox = true; },
                                nextPhoto() { if (this.photos.length > 1) this.lightboxIndex = (this.lightboxIndex + 1) % this.photos.length; },
                                prevPhoto() { if (this.photos.length > 1) this.lightboxIndex = (this.lightboxIndex - 1 + this.photos.length) % this.photos.length; }
                             }"
                             @keydown.escape.window="showLightbox = false"
                             @keydown.right.window="if (showLightbox) nextPhoto()"
                             @keydown.left.window="if (showLightbox) prevPhoto()">
                            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 sm:gap-6">
                                @forelse($detailPhotos as $idx => $photo)
                                    <div class="rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-xs hover:shadow-theme-md transition-all dark:border-gray-800 dark:bg-white/[0.03] flex flex-col group cursor-pointer"
                                         @click="openLightbox({{ $idx }})"
                                         data-aos="fade-up">
                                        <div class="relative aspect-video rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 bg-slate-100 {{ ($photo['title'] !== '' || $photo['description'] !== '') ? 'mb-3' : '' }}">
                                            <img src="{{ $photo['src'] }}" alt="{{ $photo['title'] ?: $photo['album'] }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy" @contextmenu.prevent>
                                            <div class="absolute inset-0 bg-black/35 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white">
                                                <span class="inline-flex items-center gap-1.5 rounded-full bg-black/60 px-3 py-1.5 text-xs font-semibold backdrop-blur-xs">
                                                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"></path></svg>
                                                    <span>Lihat Foto</span>
                                                </span>
                                            </div>
                                        </div>
                                        @if($photo['title'] !== '')
                                            <h3 class="text-sm font-bold text-gray-900 dark:text-white group-hover:text-brand-500 transition-colors line-clamp-1">{{ $photo['title'] }}</h3>
                                        @endif
                                        @if($photo['description'] !== '')
                                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 line-clamp-1">{{ $photo['description'] }}</p>
                                        @endif
                                    </div>
                                @empty
                                    <div class="col-span-full public-empty-state">
                                        <h2>Belum ada foto dalam album ini.</h2>
                                    </div>
                                @endforelse
                            </div>

                            <!-- Lightbox Modal (Tanpa Tombol Unduh) -->
                            <div x-show="showLightbox" x-cloak
                                 x-transition:enter="transition ease-out duration-200"
                                 x-transition:enter-start="opacity-0"
                                 x-transition:enter-end="opacity-100"
                                 x-transition:leave="transition ease-in duration-150"
                                 x-transition:leave-start="opacity-100"
                                 x-transition:leave-end="opacity-0"
                                 class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-black/90 backdrop-blur-sm"
                                 @click.self="showLightbox = false">
                                <div class="relative max-w-5xl w-full bg-gray-950 rounded-2xl overflow-hidden shadow-2xl border border-white/10" @click.stop>
                                    <button type="button" @click="showLightbox = false" aria-label="Tutup" class="absolute top-3 end-3 z-20 p-2 rounded-full bg-black/60 text-white hover:bg-black/85 transition cursor-pointer">
                                        <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                                    </button>
                                    <div class="relative bg-black flex items-center justify-center min-h-[300px] max-h-[78vh] select-none">
                                        <button type="button" x-show="photos.length > 1" @click="prevPhoto()" aria-label="Foto Sebelumnya"
                                            class="absolute start-3 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-black/60 text-white hover:bg-brand-500 transition cursor-pointer">
                                            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                                        </button>
                                        <img :src="currentPhoto.src" :alt="currentPhoto.title || currentPhoto.album" @contextmenu.prevent draggable="false" class="max-h-[78vh] w-auto max-w-full object-contain">
                                        <button type="button" x-show="photos.length > 1" @click="nextPhoto()" aria-label="Foto Berikutnya"
                                            class="absolute end-3 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-black/60 text-white hover:bg-brand-500 transition cursor-pointer">
                                            <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                        </button>
                                    </div>
                                    <div class="p-4 sm:p-5 flex items-center justify-between gap-4 bg-white dark:bg-gray-900">
                                        <div class="min-w-0">
                                            <span x-show="currentPhoto.album" x-text="currentPhoto.album" class="text-sm font-bold text-brand-600 dark:text-brand-400 block"></span>
                                            <h4 x-show="currentPhoto.title" x-text="currentPhoto.title" class="text-sm sm:text-base font-semibold text-gray-900 dark:text-white truncate mt-0.5"></h4>
                                            <p x-show="currentPhoto.description" x-text="currentPhoto.description" class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-2"></p>
                                        </div>
                                        <span x-show="photos.length > 0" class="shrink-0 rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300"
                                            x-text="(lightboxIndex + 1) + ' / ' + photos.length"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                @else
                    {{-- Daftar Album (Index) --}}
                    <div class="mb-8 flex flex-wrap items-center justify-between gap-4" data-aos="fade-up">
                        <div class="inline-flex items-center gap-1.5 p-1 rounded-xl bg-gray-100 dark:bg-gray-800 text-xs font-semibold">
                            <span class="px-3.5 py-1.5 rounded-lg bg-white dark:bg-gray-900 text-brand-500 dark:text-brand-400 shadow-theme-xs">Semua Album</span>
                            <a href="{{ route('public.photos') }}" class="px-3.5 py-1.5 rounded-lg text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white transition">Galeri Foto</a>
                            <a href="{{ route('public.videos') }}" class="px-3.5 py-1.5 rounded-lg text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white transition">Galeri Video</a>
                        </div>
                        <span class="text-xs text-gray-500 dark:text-gray-400">Menampilkan {{ $items->count() }} album</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                        @forelse($items as $album)
                            @php
                                $albumCover = $imageFor($album->cover) ?: upload_url($album->cover ?? '');
                            @endphp
                            <a href="{{ route('public.gallery.detail', $album->slug) }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:shadow-theme-md transition-all dark:border-gray-800 dark:bg-white/[0.03] flex flex-col group overflow-hidden" data-aos="fade-up">
                                <div class="relative aspect-video rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 bg-slate-100 mb-4">
                                    @if($albumCover)
                                        <img src="{{ $albumCover }}" alt="{{ $album->name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center bg-slate-100 text-slate-400">
                                            <svg class="size-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                        </div>
                                    @endif
                                    <span class="absolute top-3 left-3 inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-semibold {{ ($album->type ?? '') === 'Video' ? 'bg-red-500 text-white' : 'bg-white/95 text-brand-500' }} shadow-sm backdrop-blur-sm">
                                        @if(($album->type ?? '') === 'Video')
                                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"></path></svg>
                                            <span>Video</span>
                                        @else
                                            <svg class="size-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                            <span>Foto</span>
                                        @endif
                                    </span>
                                </div>
                                <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white group-hover:text-brand-500 transition-colors line-clamp-1 mb-1">{{ $album->name }}</h3>
                                @if($album->description)
                                    <p class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2 leading-relaxed mb-4">{{ $album->description }}</p>
                                @endif
                                <div class="mt-auto pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-xs font-semibold text-brand-500 dark:text-brand-400 group-hover:translate-x-0.5 transition-transform">
                                    <span>Buka Album</span>
                                    <span>&rarr;</span>
                                </div>
                            </a>
                        @empty
                            <div class="col-span-full public-empty-state">
                                <h2>Belum ada album galeri.</h2>
                            </div>
                        @endforelse
                    </div>
                @endif

            @elseif($page === 'photos')
                @php
                    $isRawFilename = fn (?string $t) => !$t || (bool) preg_match('/\.(jpe?g|png|webp|gif|bmp)$/i', trim($t));
                    $groupedPhotos = $items->groupBy(fn ($p) => $p->album_name ?: 'Galeri Umum');
                    $albumsPayload = [];
                    $albumCovers = [];
                    foreach ($groupedPhotos as $albName => $albItems) {
                        $list = $albItems->map(function ($p) use ($imageFor, $albName, $isRawFilename) {
                            $src = $imageFor($p) ?: upload_url($p->thumbnail ?: ($p->file_url ?? ''));
                            $cleanTitle = $isRawFilename($p->title ?? null) ? '' : trim((string) $p->title);
                            return [
                                'src' => $src,
                                'title' => $cleanTitle,
                                'description' => $p->description ?? '',
                                'album' => $albName,
                            ];
                        })->values()->all();
                        $albumsPayload[$albName] = $list;
                        $firstRaw = $albItems->first();
                        $explicitCover = !empty($firstRaw->album_cover) ? upload_url($firstRaw->album_cover) : '';
                        $albumCovers[] = [
                            'name' => $albName,
                            'cover' => $explicitCover ?: ($list[0]['src'] ?? ''),
                            'count' => count($list),
                        ];
                    }
                @endphp
                <div x-data="{
                    albums: @js($albumsPayload),
                    albumCovers: @js($albumCovers),
                    activeAlbumName: null,
                    showLightbox: false,
                    lightboxIndex: 0,
                    openAlbum(name) {
                        this.activeAlbumName = name;
                        this.$nextTick(() => window.scrollTo({ top: Math.max(0, this.$el.offsetTop - 90), behavior: 'smooth' }));
                    },
                    closeAlbum() {
                        this.activeAlbumName = null;
                        this.showLightbox = false;
                    },
                    get activeAlbumPhotos() {
                        return this.activeAlbumName ? (this.albums[this.activeAlbumName] || []) : [];
                    },
                    openLightbox(idx) {
                        this.lightboxIndex = idx;
                        this.showLightbox = true;
                    },
                    get currentPhoto() {
                        return this.activeAlbumPhotos[this.lightboxIndex] || { src: '', title: '', description: '', album: '' };
                    },
                    prevPhoto() {
                        const len = this.activeAlbumPhotos.length;
                        if (!len) return;
                        this.lightboxIndex = (this.lightboxIndex - 1 + len) % len;
                    },
                    nextPhoto() {
                        const len = this.activeAlbumPhotos.length;
                        if (!len) return;
                        this.lightboxIndex = (this.lightboxIndex + 1) % len;
                    }
                }"
                @keydown.escape.window="showLightbox ? (showLightbox = false) : null"
                @keydown.arrow-left.window="if (showLightbox) prevPhoto()"
                @keydown.arrow-right.window="if (showLightbox) nextPhoto()">

                    <div class="mb-6 flex flex-wrap items-center justify-between gap-4" data-aos="fade-up">
                        <div class="inline-flex items-center gap-1.5 p-1 rounded-xl bg-gray-100 dark:bg-gray-800 text-xs font-semibold">
                            <a href="{{ route('public.gallery') }}" class="px-3.5 py-1.5 rounded-lg text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white transition">Semua Album</a>
                            <span class="px-3.5 py-1.5 rounded-lg bg-white dark:bg-gray-900 text-brand-500 dark:text-brand-400 shadow-theme-xs">Galeri Foto</span>
                            <a href="{{ route('public.videos') }}" class="px-3.5 py-1.5 rounded-lg text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white transition">Galeri Video</a>
                        </div>
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ count($albumCovers) }} Album &bull; {{ $items->count() }} Foto</span>
                    </div>

                    <!-- Mode 1: Daftar Cover Album -->
                    <div x-show="!activeAlbumName">
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                            @forelse($albumCovers as $alb)
                                <div @click="openAlbum(@js($alb['name']))"
                                     class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs hover:shadow-theme-md hover:border-brand-300 transition-all dark:border-gray-800 dark:bg-white/[0.03] group cursor-pointer flex flex-col"
                                     data-aos="fade-up">
                                    <div class="relative aspect-video bg-slate-100 overflow-hidden">
                                        @if(!empty($alb['cover']))
                                            <img src="{{ $alb['cover'] }}" alt="{{ $alb['name'] }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy" @contextmenu.prevent>
                                        @endif
                                        <span class="absolute top-3 end-3 inline-flex items-center gap-1 rounded-full bg-black/70 px-3 py-1 text-[11px] font-semibold text-white backdrop-blur-xs">
                                            {{ $alb['count'] }} Foto
                                        </span>
                                        <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-4">
                                            <span class="text-xs font-semibold text-white">Klik untuk buka album &rarr;</span>
                                        </div>
                                    </div>
                                    <div class="p-4 flex items-center justify-between gap-3">
                                        <h3 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white group-hover:text-brand-500 transition-colors line-clamp-2">{{ $alb['name'] }}</h3>
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-full public-empty-state">
                                    <h2>Belum ada album foto.</h2>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Mode 2: Detail Foto di Dalam Album Terpilih -->
                    <div x-show="activeAlbumName" x-cloak class="space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                            <div class="flex items-center gap-3 min-w-0">
                                <button type="button" @click="closeAlbum()"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-brand-50 hover:border-brand-300 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 transition cursor-pointer shrink-0">
                                    <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                                    <span>Kembali</span>
                                </button>
                                <h3 class="text-base sm:text-lg font-bold text-gray-900 dark:text-white truncate" x-text="activeAlbumName"></h3>
                            </div>
                            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-600 dark:bg-brand-500/15 dark:text-brand-400 shrink-0"
                                x-text="activeAlbumPhotos.length + ' Foto'"></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 sm:gap-6">
                            <template x-for="(photo, idx) in activeAlbumPhotos" :key="idx">
                                <div @click="openLightbox(idx)"
                                     class="rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-xs hover:shadow-theme-md transition-all dark:border-gray-800 dark:bg-white/[0.03] flex flex-col group cursor-pointer">
                                    <div class="relative aspect-video rounded-xl overflow-hidden border border-gray-200 dark:border-gray-800 bg-slate-100"
                                         :class="(photo.title || photo.description) ? 'mb-3' : ''">
                                        <img :src="photo.src" :alt="photo.title || photo.album" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy" @contextmenu.prevent>
                                        <div class="absolute inset-0 bg-black/35 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-black/60 px-3 py-1.5 text-xs font-semibold backdrop-blur-xs">
                                                <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v6m3-3H7"></path></svg>
                                                <span>Lihat Foto</span>
                                            </span>
                                        </div>
                                    </div>
                                    <h4 x-show="photo.title" x-text="photo.title" class="text-sm font-bold text-gray-900 dark:text-white group-hover:text-brand-500 transition-colors line-clamp-1"></h4>
                                    <p x-show="photo.description" x-text="photo.description" class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 line-clamp-1"></p>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Lightbox Modal (Tanpa Tombol Unduh) -->
                    <div x-show="showLightbox" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-black/90 backdrop-blur-sm"
                         @click.self="showLightbox = false">
                        <div class="relative max-w-5xl w-full bg-gray-950 rounded-2xl overflow-hidden shadow-2xl border border-white/10" @click.stop>
                            <button type="button" @click="showLightbox = false" aria-label="Tutup" class="absolute top-3 end-3 z-20 p-2 rounded-full bg-black/60 text-white hover:bg-black/85 transition cursor-pointer">
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>

                            <div class="relative bg-black flex items-center justify-center min-h-[320px] max-h-[78vh] select-none">
                                <button type="button" x-show="activeAlbumPhotos.length > 1" @click="prevPhoto()" aria-label="Foto Sebelumnya"
                                    class="absolute start-3 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-black/60 text-white hover:bg-brand-500 transition cursor-pointer">
                                    <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                                </button>

                                <img :src="currentPhoto.src" :alt="currentPhoto.title || currentPhoto.album" @contextmenu.prevent draggable="false" class="max-h-[78vh] w-auto max-w-full object-contain">

                                <button type="button" x-show="activeAlbumPhotos.length > 1" @click="nextPhoto()" aria-label="Foto Berikutnya"
                                    class="absolute end-3 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-black/60 text-white hover:bg-brand-500 transition cursor-pointer">
                                    <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                </button>
                            </div>

                            <div class="p-4 sm:p-5 flex items-center justify-between gap-4 bg-white dark:bg-gray-900">
                                <div class="min-w-0">
                                    <span x-show="currentPhoto.album" x-text="currentPhoto.album" class="text-sm font-bold text-brand-600 dark:text-brand-400 block"></span>
                                    <h4 x-show="currentPhoto.title" x-text="currentPhoto.title" class="text-sm sm:text-base font-semibold text-gray-900 dark:text-white truncate mt-0.5"></h4>
                                    <p x-show="currentPhoto.description" x-text="currentPhoto.description" class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 line-clamp-2"></p>
                                </div>
                                <span x-show="activeAlbumPhotos.length > 0" class="shrink-0 rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300"
                                    x-text="(lightboxIndex + 1) + ' / ' + activeAlbumPhotos.length"></span>
                            </div>
                        </div>
                    </div>
                </div>

            @elseif($page === 'videos')
                @php
                    $extractYtId = function (?string $url): ?string {
                        if (!$url) return null;
                        $clean = preg_replace('/\s+/', '', $url);
                        if (function_exists('getYouTubeId')) {
                            $id = getYouTubeId($clean);
                            if ($id) return $id;
                        }
                        if (preg_match('/(?:youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $clean, $m)) {
                            return $m[1];
                        }
                        return null;
                    };
                @endphp
                <!-- Galeri Video (Thumbnail Card + Lightbox Player) -->
                <div x-data="{
                    showVideoModal: false,
                    activeYtId: '',
                    activeFileUrl: '',
                    activeTitle: '',
                    activeAlbum: '',
                    openVideo(ytId, fileUrl, title, album) {
                        this.activeYtId = ytId;
                        this.activeFileUrl = fileUrl;
                        this.activeTitle = title;
                        this.activeAlbum = album;
                        this.showVideoModal = true;
                    },
                    closeVideo() {
                        this.showVideoModal = false;
                        this.activeYtId = '';
                        this.activeFileUrl = '';
                    }
                }" @keydown.escape.window="closeVideo()">
                    <div class="mb-8 flex flex-wrap items-center justify-between gap-4" data-aos="fade-up">
                        <div class="inline-flex items-center gap-1.5 p-1 rounded-xl bg-gray-100 dark:bg-gray-800 text-xs font-semibold">
                            <a href="{{ route('public.gallery') }}" class="px-3.5 py-1.5 rounded-lg text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white transition">Semua Album</a>
                            <a href="{{ route('public.photos') }}" class="px-3.5 py-1.5 rounded-lg text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white transition">Galeri Foto</a>
                            <span class="px-3.5 py-1.5 rounded-lg bg-white dark:bg-gray-900 text-brand-500 dark:text-brand-400 shadow-theme-xs">Galeri Video</span>
                        </div>
                        <span class="text-xs text-gray-500 dark:text-gray-400">Menampilkan {{ $items->count() }} video</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
                        @forelse($items as $video)
                            @php
                                $vUrl = trim((string) ($video->file_url ?? ''));
                                $yt = $extractYtId($vUrl);
                                $thumbSrc = $yt
                                    ? "https://img.youtube.com/vi/{$yt}/hqdefault.jpg"
                                    : (!empty($video->thumbnail) ? upload_url($video->thumbnail) : null);
                                $watchUrl = $yt ? "https://www.youtube.com/watch?v={$yt}" : ($vUrl ? upload_url($vUrl) : '');
                            @endphp
                            <div @click="openVideo(@js($yt ?? ''), @js($watchUrl), @js($video->title ?? 'Video'), @js($video->album_name ?? ''))"
                                 class="rounded-2xl border border-gray-200 bg-white overflow-hidden shadow-theme-xs hover:shadow-theme-md hover:border-brand-300 transition-all dark:border-gray-800 dark:bg-white/[0.03] flex flex-col group cursor-pointer"
                                 data-aos="fade-up">
                                <div class="relative aspect-video bg-gray-900 overflow-hidden">
                                    @if($thumbSrc)
                                        <img src="{{ $thumbSrc }}" alt="{{ $video->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-slate-400 text-xs">Video Dokumentasi</div>
                                    @endif
                                    <div class="absolute inset-0 bg-black/25 group-hover:bg-black/40 transition flex items-center justify-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-error-600 text-white shadow-lg group-hover:scale-110 transition-transform">
                                            <svg class="size-6 ms-0.5 fill-current" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                        </span>
                                    </div>
                                    @if($yt)
                                        <span class="absolute top-3 end-3 rounded-md bg-black/75 px-2 py-0.5 text-[10px] font-bold text-white">YouTube</span>
                                    @endif
                                </div>
                                <div class="p-4 sm:p-5 flex-1 flex flex-col">
                                    @if(!empty($video->album_name))
                                        <span class="inline-flex self-start px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-brand-50 text-brand-500 dark:bg-brand-500/10 dark:text-brand-400 mb-2">
                                            {{ $video->album_name }}
                                        </span>
                                    @endif
                                    <h3 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white group-hover:text-brand-500 transition-colors line-clamp-2 leading-snug">{{ $video->title }}</h3>
                                    @if(!empty($video->description))
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 line-clamp-2 leading-relaxed">{{ $video->description }}</p>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full public-empty-state">
                                <h2>Belum ada koleksi video.</h2>
                            </div>
                        @endforelse
                    </div>

                    <!-- Video Lightbox Modal -->
                    <div x-show="showVideoModal" x-cloak
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-black/90 backdrop-blur-sm"
                         @click.self="closeVideo()">
                        <div class="relative max-w-4xl w-full bg-gray-950 rounded-2xl overflow-hidden shadow-2xl border border-white/10" @click.stop>
                            <button type="button" @click="closeVideo()" aria-label="Tutup" class="absolute top-3 end-3 z-20 p-2 rounded-full bg-black/60 text-white hover:bg-black/85 transition cursor-pointer">
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                            </button>
                            <div class="aspect-video bg-black">
                                <template x-if="showVideoModal && activeYtId">
                                    <iframe :src="'https://www.youtube.com/embed/' + activeYtId + '?autoplay=1&rel=0'" :title="activeTitle" class="w-full h-full" frameborder="0" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                                </template>
                                <template x-if="showVideoModal && !activeYtId && activeFileUrl">
                                    <video controls autoplay :src="activeFileUrl" class="w-full h-full object-contain"></video>
                                </template>
                            </div>
                            <div class="p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-gray-900">
                                <div class="min-w-0">
                                    <span x-show="activeAlbum" x-text="activeAlbum" class="text-xs font-semibold text-brand-500 block"></span>
                                    <h4 x-text="activeTitle" class="text-sm sm:text-base font-bold text-gray-900 dark:text-white truncate"></h4>
                                </div>
                                <a x-show="activeFileUrl" :href="activeFileUrl" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 rounded-lg bg-error-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-error-700 transition shrink-0">
                                    <span>Tonton di YouTube</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            @elseif($page === 'welcome' && $record)
                <!-- Sambutan Kepala Sekolah -->
                <div class="grid grid-cols-12 gap-8 items-start">
                    <div class="col-span-12 lg:col-span-8">
                        <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-10 shadow-theme-xs" data-aos="fade-up">
                            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6 pb-6 mb-6 border-b border-gray-100">
                                <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-2xl overflow-hidden bg-brand-50 border-4 border-white shadow-md shrink-0">
                                    @if($imageFor($record))
                                        <img src="{{ $imageFor($record) }}" alt="{{ $record->name }}" class="w-full h-full object-cover object-top">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-brand-500 font-extrabold text-3xl">{{ mb_substr($record->name ?? 'K', 0, 1) }}</div>
                                    @endif
                                </div>
                                <div class="text-center sm:text-start">
                                    <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold bg-brand-50 text-brand-600 mb-2">Sambutan Pimpinan</span>
                                    <h2 class="text-xl sm:text-2xl font-extrabold text-gray-900">{{ $record->name }}</h2>
                                    <p class="text-sm text-gray-500 mt-0.5">{{ $record->position ?: 'Kepala Sekolah' }}</p>
                                </div>
                            </div>
                            <div class="text-gray-700 leading-relaxed space-y-4 text-sm sm:text-base">
                                {!! nl2br(e(strip_tags((string) ($record->content ?? '')))) !!}
                            </div>
                        </div>
                    </div>
                    <div class="col-span-12 lg:col-span-4">
                        <x-public.sidebar :sambutan="$sambutan" :agenda-list="$agenda_list" :polling="$polling" :links="$links" :categories="$categories" :recent-posts="$recent_posts" />
                    </div>
                </div>

            @elseif($page === 'statistics')
                <!-- Statistik Sekolah (TailAdmin Metric & Breakdown Cards) -->
                <div class="space-y-8" data-aos="fade-up">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                        @foreach($stats ?? [] as $label => $val)
                            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs">
                                <p class="text-xs font-semibold uppercase tracking-wider text-gray-400">{{ $label }}</p>
                                <p class="mt-2 text-3xl font-extrabold text-brand-600">{{ number_format((int) $val) }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if(!empty($statBreakdowns))
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <!-- Gender Breakdown -->
                            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs space-y-5">
                                <h3 class="text-base font-bold text-gray-900">Komposisi Jenis Kelamin</h3>
                                @foreach(['Peserta Didik Aktif' => $statBreakdowns['siswa_gender'], 'Guru & Tenaga Kependidikan' => $statBreakdowns['gtk_gender']] as $gTitle => $gData)
                                    @php $sum = max(1, ($gData['Laki-laki'] ?? 0) + ($gData['Perempuan'] ?? 0)); @endphp
                                    <div>
                                        <div class="flex items-center justify-between text-xs font-semibold text-gray-700 mb-1.5">
                                            <span>{{ $gTitle }}</span>
                                            <span>L: {{ $gData['Laki-laki'] ?? 0 }} &bull; P: {{ $gData['Perempuan'] ?? 0 }}</span>
                                        </div>
                                        <div class="h-3 w-full rounded-full bg-gray-100 overflow-hidden flex">
                                            <div class="bg-brand-500 h-full" style="width: {{ round((($gData['Laki-laki'] ?? 0) / $sum) * 100) }}%"></div>
                                            <div class="bg-pink-400 h-full" style="width: {{ round((($gData['Perempuan'] ?? 0) / $sum) * 100) }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Agama Siswa -->
                            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs space-y-3">
                                <h3 class="text-base font-bold text-gray-900 mb-3">Peserta Didik Berdasarkan Agama</h3>
                                @foreach($statBreakdowns['siswa_agama'] ?? [] as $row)
                                    <div class="flex items-center justify-between text-xs sm:text-sm py-1.5 border-b border-gray-100 last:border-0">
                                        <span class="text-gray-700 font-medium">{{ $row->label }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-brand-50 text-brand-600 font-bold">{{ number_format($row->total) }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Status Kepegawaian GTK -->
                            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs space-y-3">
                                <h3 class="text-base font-bold text-gray-900 mb-3">GTK Berdasarkan Status Kepegawaian</h3>
                                @foreach($statBreakdowns['gtk_status'] ?? [] as $row)
                                    <div class="flex items-center justify-between text-xs sm:text-sm py-1.5 border-b border-gray-100 last:border-0">
                                        <span class="text-gray-700 font-medium">{{ $row->label }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-gray-100 text-gray-800 font-bold">{{ number_format($row->total) }}</span>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Alumni per Tahun -->
                            <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs space-y-3">
                                <h3 class="text-base font-bold text-gray-900 mb-3">Lulusan / Alumni Terbaru per Tahun</h3>
                                @foreach($statBreakdowns['alumni_tahun'] ?? [] as $row)
                                    <div class="flex items-center justify-between text-xs sm:text-sm py-1.5 border-b border-gray-100 last:border-0">
                                        <span class="text-gray-700 font-medium">Angkatan {{ $row->label }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full bg-success-50 text-success-700 font-bold">{{ number_format($row->total) }} Alumni</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

            @elseif($page === 'ppdb')
                <!-- Portal Pendaftaran PPDB Online -->
                <div class="space-y-8" data-aos="fade-up">
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-brand-200 bg-brand-50/60 p-5">
                        <div>
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-brand-600">
                                PPDB Tahun Ajaran {{ data_get($record, 'year', date('Y') . '/' . (date('Y') + 1)) }}
                            </span>
                            <p class="text-sm text-gray-700 mt-1">{{ data_get($record, 'info_text') ?: 'Penerimaan Peserta Didik Baru SMA Negeri Benlutu secara daring.' }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('public.ppdb.results') }}" class="px-4 py-2 rounded-xl bg-white border border-gray-200 text-xs font-semibold text-gray-700 hover:border-brand-500 hover:text-brand-600 transition">Hasil Seleksi</a>
                            <a href="{{ route('public.ppdb.search') }}" class="px-4 py-2 rounded-xl bg-white border border-gray-200 text-xs font-semibold text-gray-700 hover:border-brand-500 hover:text-brand-600 transition">Cari / Cetak Bukti</a>
                            <a href="{{ route('public.ppdb.download') }}" class="px-4 py-2 rounded-xl bg-white border border-gray-200 text-xs font-semibold text-gray-700 hover:border-brand-500 hover:text-brand-600 transition">Unduh Brosur</a>
                        </div>
                    </div>

                    @if($items->isNotEmpty() || ($paths ?? collect())->isNotEmpty())
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            @if($items->isNotEmpty())
                                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs">
                                    <h3 class="text-base font-bold text-gray-900 mb-4">Jadwal Gelombang Pendaftaran</h3>
                                    <div class="space-y-3">
                                        @foreach($items as $w)
                                            <div class="flex items-center justify-between rounded-xl bg-gray-50 p-3.5 border border-gray-100 text-xs sm:text-sm">
                                                <strong class="text-gray-900">{{ $w->phase_name }}</strong>
                                                <span class="text-brand-600 font-semibold">{{ format_tanggal_indo($w->start_date) }} &ndash; {{ format_tanggal_indo($w->end_date) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if(($paths ?? collect())->isNotEmpty())
                                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs">
                                    <h3 class="text-base font-bold text-gray-900 mb-4">Jalur Penerimaan</h3>
                                    <div class="space-y-3">
                                        @foreach($paths as $pt)
                                            <div class="rounded-xl bg-gray-50 p-3.5 border border-gray-100">
                                                <strong class="text-sm text-gray-900">{{ $pt->name }}</strong>
                                                @if($pt->description)<p class="text-xs text-gray-500 mt-0.5">{{ $pt->description }}</p>@endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    @if((string) data_get($record, 'is_active', '1') === '1')
                        <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs">
                            <h3 class="text-xl font-bold text-gray-900 mb-1">Formulir Pendaftaran Calon Peserta Didik Baru</h3>
                            <p class="text-xs text-gray-500 mb-6">Lengkapi data diri calon siswa dengan benar sesuai ijazah/akta kelahiran.</p>

                            @if($errors->any())
                                <div class="mb-5 p-4 rounded-xl bg-error-50 border border-error-200 text-xs text-error-700">
                                    <ul class="list-disc ps-5 space-y-1">
                                        @foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('public.ppdb.submit') }}" class="space-y-4">
                                @csrf
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Lengkap *</label>
                                        <input type="text" name="full_name" value="{{ old('full_name') }}" required class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">NISN</label>
                                        <input type="text" name="nisn" value="{{ old('nisn') }}" class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Jenis Kelamin *</label>
                                        <select name="gender" required class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden bg-white">
                                            <option value="L">Laki-laki</option>
                                            <option value="P">Perempuan</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Agama</label>
                                        <input type="text" name="religion" value="{{ old('religion', 'Kristen') }}" class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tempat Lahir *</label>
                                        <input type="text" name="birth_place" value="{{ old('birth_place') }}" required class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Lahir *</label>
                                        <input type="date" name="birth_date" value="{{ old('birth_date') }}" required class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Asal Sekolah (SMP/MTs) *</label>
                                        <input type="text" name="school_origin" value="{{ old('school_origin') }}" required class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">No. HP / WhatsApp *</label>
                                        <input type="text" name="phone_number" value="{{ old('phone_number') }}" required class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Jalur Pendaftaran</label>
                                        <select name="registration_path" class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm bg-white focus:border-brand-500 focus:outline-hidden">
                                            @forelse($paths ?? [] as $pt)
                                                <option value="{{ $pt->name }}">{{ $pt->name }}</option>
                                            @empty
                                                <option value="Zonasi">Zonasi</option>
                                                <option value="Afirmasi">Afirmasi</option>
                                                <option value="Prestasi">Prestasi</option>
                                                <option value="Perpindahan Orang Tua">Perpindahan Orang Tua</option>
                                            @endforelse
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Pilihan Peminatan / Jurusan</label>
                                        <select name="major_choice_1" class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm bg-white focus:border-brand-500 focus:outline-hidden">
                                            @forelse($majors ?? [] as $mj)
                                                <option value="{{ $mj->name }}">{{ $mj->name }}</option>
                                            @empty
                                                <option value="Umum / Kurikulum Merdeka">Umum / Kurikulum Merdeka</option>
                                            @endforelse
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Ayah</label>
                                        <input type="text" name="father_name" value="{{ old('father_name') }}" class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Ibu</label>
                                        <input type="text" name="mother_name" value="{{ old('mother_name') }}" class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Alamat Lengkap *</label>
                                    <textarea name="address" rows="3" required class="w-full p-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">{{ old('address') }}</textarea>
                                </div>
                                <div class="pt-2">
                                    <button type="submit" class="px-6 py-3 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-sm font-semibold shadow-theme-xs transition cursor-pointer">
                                        Kirim Pendaftaran PPDB
                                    </button>
                                </div>
                            </form>
                        </div>
                    @else
                        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center">
                            <h3 class="text-lg font-bold text-amber-900">Pendaftaran PPDB Saat Ini Ditutup</h3>
                            <p class="text-sm text-amber-800 mt-1">Silakan pantau pengumuman sekolah atau hubungi panitia PPDB untuk jadwal pembukaan pendaftaran berikutnya.</p>
                        </div>
                    @endif
                </div>

            @elseif($page === 'ppdb-results')
                <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs" data-aos="fade-up">
                    @if((string) data_get($record, 'show_announcement') === '1')
                        <h2 class="text-xl font-bold text-gray-900 mb-4">Daftar Calon Peserta Didik Diterima</h2>
                        <div class="overflow-x-auto">
                            <table class="w-full text-start text-xs sm:text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 bg-gray-50 text-xs font-bold uppercase text-gray-500">
                                        <th class="py-3 px-4 text-center w-12">No</th>
                                        <th class="py-3 px-4 text-start">No. Registrasi</th>
                                        <th class="py-3 px-4 text-start">Nama Lengkap</th>
                                        <th class="py-3 px-4 text-start">Asal Sekolah</th>
                                        <th class="py-3 px-4 text-start">Peminatan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($items as $idx => $st)
                                        <tr>
                                            <td class="py-3 px-4 text-center text-gray-400">{{ $idx + 1 }}</td>
                                            <td class="py-3 px-4 font-mono font-semibold text-brand-600">{{ $st->registration_number }}</td>
                                            <td class="py-3 px-4 font-bold text-gray-900">{{ $st->full_name }}</td>
                                            <td class="py-3 px-4 text-gray-600">{{ $st->school_origin ?: '-' }}</td>
                                            <td class="py-3 px-4 text-gray-700">{{ $st->major_choice_1 ?: ($st->major_choice ?: '-') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="py-10 text-center text-gray-400">Belum ada data kelulusan PPDB yang dipublikasikan.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-8">
                            <h3 class="text-lg font-bold text-gray-900">Pengumuman Hasil Seleksi Belum Dibuka</h3>
                            <p class="text-sm text-gray-500 mt-1">Hasil seleksi PPDB akan ditampilkan di halaman ini setelah proses verifikasi panitia selesai.</p>
                            <a href="{{ route('public.ppdb') }}" class="mt-4 inline-flex px-5 py-2.5 rounded-xl bg-brand-500 text-white text-xs font-semibold hover:bg-brand-600">Kembali ke Info PPDB</a>
                        </div>
                    @endif
                </div>

            @elseif($page === 'ppdb-search')
                <div class="max-w-xl mx-auto rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs" data-aos="fade-up">
                    <h2 class="text-xl font-bold text-gray-900 mb-1">Cari &amp; Cetak Bukti Pendaftaran</h2>
                    <p class="text-xs text-gray-500 mb-6">Masukkan Nomor Registrasi dan Tanggal Lahir yang Anda daftarkan.</p>
                    @if($errors->any())
                        <div class="mb-4 p-3.5 rounded-xl bg-error-50 border border-error-200 text-xs text-error-700">{{ $errors->first() }}</div>
                    @endif
                    <form method="POST" action="{{ route('public.ppdb.search.submit') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Nomor Registrasi *</label>
                            <input type="text" name="registration_number" value="{{ old('registration_number') }}" required placeholder="Contoh: PPDB-2026-XXXXX" class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Lahir *</label>
                            <input type="date" name="birth_date" value="{{ old('birth_date') }}" required class="w-full h-11 px-3.5 rounded-xl border border-gray-200 text-sm focus:border-brand-500 focus:outline-hidden">
                        </div>
                        <button type="submit" class="w-full py-3 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-sm font-semibold transition cursor-pointer">Cari Data Pendaftaran</button>
                    </form>
                </div>

            @elseif($page === 'ppdb-download')
                <div class="max-w-2xl mx-auto rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs space-y-4" data-aos="fade-up">
                    <h2 class="text-xl font-bold text-gray-900">Berkas &amp; Panduan PPDB</h2>
                    <p class="text-sm text-gray-600">Unduh brosur informasi dan panduan pendaftaran PPDB {{ $schoolName }} atau lakukan pendaftaran langsung secara online.</p>
                    <div class="flex flex-wrap gap-3 pt-2">
                        @if(data_get($record, 'brochure_file'))
                            <a href="{{ upload_url($record->brochure_file) }}" target="_blank" class="px-5 py-2.5 rounded-xl bg-brand-500 text-white text-xs font-semibold hover:bg-brand-600">Unduh Brosur PPDB</a>
                        @endif
                        @if(data_get($record, 'guide_file'))
                            <a href="{{ upload_url($record->guide_file) }}" target="_blank" class="px-5 py-2.5 rounded-xl border border-gray-200 text-gray-700 text-xs font-semibold hover:border-brand-500 hover:text-brand-600">Unduh Panduan PPDB</a>
                        @endif
                        <a href="{{ route('public.ppdb') }}" class="px-5 py-2.5 rounded-xl bg-brand-50 text-brand-600 text-xs font-semibold hover:bg-brand-100">Formulir Online PPDB</a>
                    </div>
                </div>

            @elseif($page === 'ppdb-print' && isset($student))
                <div class="max-w-2xl mx-auto rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs space-y-5">
                    @if(session('status'))
                        <div class="p-4 rounded-xl bg-success-50 border border-success-200 text-xs sm:text-sm text-success-800 font-semibold">{{ session('status') }}</div>
                    @endif
                    <div class="flex items-center justify-between border-b border-gray-100 pb-4">
                        <div>
                            <span class="text-xs font-bold uppercase text-brand-600">Bukti Pendaftaran PPDB</span>
                            <h2 class="text-xl font-extrabold text-gray-900 font-mono">{{ $student->registration_number }}</h2>
                        </div>
                        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-brand-500 text-white text-xs font-semibold hover:bg-brand-600 cursor-pointer">Cetak Bukti</button>
                    </div>
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs sm:text-sm">
                        <div><dt class="text-gray-400">Nama Lengkap</dt><dd class="font-bold text-gray-900">{{ $student->full_name }}</dd></div>
                        <div><dt class="text-gray-400">NISN</dt><dd class="font-mono text-gray-800">{{ $student->nisn ?: '-' }}</dd></div>
                        <div><dt class="text-gray-400">Asal Sekolah</dt><dd class="font-semibold text-gray-800">{{ $student->school_origin ?: '-' }}</dd></div>
                        <div><dt class="text-gray-400">Jalur / Peminatan</dt><dd class="font-semibold text-gray-800">{{ $student->registration_path ?: '-' }} / {{ $student->major_choice_1 ?: '-' }}</dd></div>
                        <div><dt class="text-gray-400">Status Verifikasi</dt><dd class="font-bold text-brand-600">{{ $student->status ?: 'Menunggu' }}</dd></div>
                    </dl>
                </div>

            @elseif($page === 'downloads')
                @include('public.partials._downloads-list')

            @elseif($record && in_array($page, ['facilities', 'extracurriculars', 'achievements']))
                @php
                    $recName = data_get($record, 'name') ?: $title;
                    $recDesc = (string) (data_get($record, 'description') ?? '');
                    if ($page === 'extracurriculars') {
                        $recDesc = trim((string) preg_replace('/\s*\(?\s*20\d{2}\s*\/\s*20\d{2}(?:\s+(?:Ganjil|Genap|Semester\s+\d+))?\s*\)?/i', '', $recDesc));
                    }
                    $ekskulInfo = $ekskulBdc ?? null;
                    $pembinaName = trim((string) (data_get($ekskulInfo, 'pembina_name') ?: data_get($record, 'coach_name') ?: data_get($record, 'pembina_name') ?: ''));
                    if ($pembinaName === '' && preg_match('/Pembina:\s*([^•.\n]+)/i', $recDesc, $pm)) {
                        $pembinaName = trim($pm[1]);
                    }
                    $ekskulMembers = collect(data_get($ekskulInfo, 'members', []));
                    $memberCount = (int) (data_get($ekskulInfo, 'member_count') ?: $ekskulMembers->count());
                    $recCover = $imageFor($record);
                    $backUrl = url($page === 'facilities' ? 'fasilitas' : ($page === 'achievements' ? 'prestasi' : 'ekstrakurikuler'));
                    $backLabel = $page === 'facilities' ? 'Semua Fasilitas' : ($page === 'achievements' ? 'Semua Prestasi' : 'Semua Ekstrakurikuler');
                @endphp
                <div class="space-y-8" data-aos="fade-up">
                    <div class="rounded-2xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs">
                        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
                            <div>
                                <span class="public-eyebrow">{{ $page === 'facilities' ? 'Fasilitas Sekolah' : ($page === 'achievements' ? 'Prestasi Sekolah' : 'Pengembangan Diri & Ekstrakurikuler') }}</span>
                                <h2 class="mt-1 text-2xl sm:text-3xl font-extrabold text-gray-900">{{ $recName }}</h2>
                            </div>
                            <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-gray-50 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-gray-100 transition">
                                <span>&larr; {{ $backLabel }}</span>
                            </a>
                        </div>

                        <div class="grid grid-cols-1 {{ $recCover ? 'lg:grid-cols-12' : '' }} gap-6 items-start">
                            @if($recCover)
                                <div class="lg:col-span-5">
                                    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-slate-100 aspect-video">
                                        <img src="{{ $recCover }}" alt="{{ $recName }}" class="w-full h-full object-cover">
                                    </div>
                                </div>
                            @endif
                            <div class="{{ $recCover ? 'lg:col-span-7' : '' }} space-y-5">
                                @if($page === 'extracurriculars')
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div class="rounded-xl border border-brand-100 bg-brand-50/50 p-4">
                                            <span class="block text-[11px] font-bold uppercase tracking-wider text-brand-600">Koordinator / Pembina</span>
                                            <p class="mt-1 text-sm sm:text-base font-bold text-gray-900">{{ $pembinaName !== '' && $pembinaName !== '-' ? $pembinaName : 'Belum ditentukan di Data Pokok' }}</p>
                                        </div>
                                        <div class="rounded-xl border border-gray-200 bg-gray-50/80 p-4">
                                            <span class="block text-[11px] font-bold uppercase tracking-wider text-gray-500">Anggota Aktif</span>
                                            <p class="mt-1 text-sm sm:text-base font-bold text-gray-900">{{ $memberCount > 0 ? number_format($memberCount) . ' Siswa' : 'Belum terdata' }}</p>
                                        </div>
                                    </div>
                                @elseif($page === 'achievements')
                                    <div class="flex flex-wrap gap-2 text-xs">
                                        @if(data_get($record, 'year'))<span class="rounded-full bg-brand-50 px-3 py-1 font-bold text-brand-600">Tahun {{ data_get($record, 'year') }}</span>@endif
                                        @if(data_get($record, 'level'))<span class="rounded-full bg-amber-50 px-3 py-1 font-bold text-amber-700">{{ data_get($record, 'level') }}</span>@endif
                                    </div>
                                @endif

                                <div class="public-article-prose text-sm sm:text-base text-gray-700 leading-relaxed space-y-3">
                                    @if(trim(strip_tags($recDesc)) !== '')
                                        {!! $recDesc !!}
                                    @else
                                        <p>Informasi kegiatan {{ $recName }} di {{ $schoolName }}.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    @if($page === 'extracurriculars' && $ekskulMembers->isNotEmpty())
                        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                <div>
                                    <h3 class="text-base sm:text-lg font-bold text-gray-900">Daftar Siswa Anggota ({{ $ekskulMembers->count() }})</h3>
                                    <p class="text-xs text-gray-500">Peserta didik aktif yang tergabung dalam kegiatan {{ $recName }}.</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                @foreach($ekskulMembers as $idx => $mem)
                                    <div class="flex items-center justify-between gap-2 rounded-xl border border-gray-100 bg-gray-50/70 px-3.5 py-2.5 text-xs">
                                        <div class="min-w-0">
                                            <span class="font-semibold text-gray-900 block truncate">{{ $idx + 1 }}. {{ data_get($mem, 'nama', '-') }}</span>
                                        </div>
                                        @if(data_get($mem, 'kelas') && data_get($mem, 'kelas') !== '-')
                                            <span class="shrink-0 rounded-lg bg-white border border-gray-200 px-2 py-0.5 text-[11px] font-semibold text-gray-600">{{ data_get($mem, 'kelas') }}</span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($items->isNotEmpty())
                        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs">
                            <h3 class="text-base sm:text-lg font-bold text-gray-900 mb-4">Galeri Foto Kegiatan</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                @foreach($items as $img)
                                    @php $imgSrc = upload_url(data_get($img, 'image_path'), $page === 'extracurriculars' ? 'extracurricular/gallery' : ($page === 'facilities' ? 'facility/gallery' : 'achievement/gallery')); @endphp
                                    @if($imgSrc)
                                        <div class="overflow-hidden rounded-xl border border-gray-200 bg-slate-100 aspect-video">
                                            <img src="{{ $imgSrc }}" alt="{{ $recName }}" class="w-full h-full object-cover" loading="lazy">
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

            @elseif($items->isNotEmpty())
                <!-- Other Items List (TailAdmin Cards: demo.tailadmin.com/cards) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($items as $item)
                        @php
                            $itemTitle = data_get($item, 'title') ?: data_get($item, 'name') ?: data_get($item, 'nama');
                            $itemDescription = data_get($item, 'excerpt') ?: data_get($item, 'description') ?: data_get($item, 'content');
                            $href = data_get($item, 'slug') ? url(trim(request()->path(), '/') . '/' . $item->slug) : null;
                            if($page === 'students' && data_get($item, 'id')) $href = route('public.students.detail', $item->id);
                            if($page === 'alumni' && data_get($item, 'id')) $href = route('public.alumni.detail', $item->id);
                        @endphp
                        <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-theme-xs hover:shadow-theme-md transition-all flex flex-col group" data-aos="fade-up">
                            @if($imageFor($item))
                                <div class="relative aspect-video rounded-lg overflow-hidden bg-slate-100 mb-4">
                                    <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" src="{{ $imageFor($item) }}" alt="{{ $itemTitle }}" loading="lazy">
                                </div>
                            @endif
                            @if(data_get($item, 'start_date'))
                                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold text-brand-600 mb-1.5">
                                    <span>{{ format_tanggal_indo(data_get($item, 'start_date')) }}</span>
                                    @if(data_get($item, 'location'))
                                        <span class="text-gray-400">&bull; {{ data_get($item, 'location') }}</span>
                                    @endif
                                </div>
                            @elseif(data_get($item, 'type') || data_get($item, 'year'))
                                <span class="text-xs font-semibold text-brand-500 mb-1">
                                    {{ data_get($item, 'type') ?: data_get($item, 'year') }}
                                </span>
                            @endif
                            <h3 class="text-base sm:text-lg font-bold text-gray-900 group-hover:text-brand-500 transition-colors">
                                @if($href)<a href="{{ $href }}">{{ $itemTitle }}</a>@else{{ $itemTitle }}@endif
                            </h3>
                            @php
                                $itemDescDisplay = (string) $itemDescription;
                                if ($page === 'extracurriculars') {
                                    $itemDescDisplay = trim((string) preg_replace('/\s*\(?\s*20\d{2}\s*\/\s*20\d{2}(?:\s+(?:Ganjil|Genap|Semester\s+\d+))?\s*\)?/i', '', $itemDescDisplay));
                                }
                            @endphp
                            @if($itemDescDisplay !== '')
                                <p class="mt-2 text-xs sm:text-sm text-gray-600 line-clamp-3 leading-relaxed">
                                    {{ \Illuminate\Support\Str::limit(strip_tags($itemDescDisplay), 160) }}
                                </p>
                            @endif
                            @if(data_get($item, 'file'))
                                <div class="mt-4 pt-3 border-t border-gray-100">
                                    <a class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-500 hover:text-brand-600" href="{{ route('public.download.file', $item->id) }}" target="_blank">
                                        <span>Unduh Dokumen</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                    </a>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @elseif($page === 'contact')
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs">
                        <span class="public-eyebrow">Informasi Kontak</span>
                        <h2 class="text-2xl font-bold text-slate-900 mb-6">Hubungi <span class="text-brand-500">{{ $schoolName }}</span></h2>
                        <div class="space-y-4">
                            @if(data_get($record, 'alamat') ?: data_get($site, 'settings.contact_address'))
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-lg bg-brand-50 text-brand-500 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                    </div>
                                    <div>
                                        <span class="block text-xs text-slate-400">Alamat</span>
                                        <p class="text-sm text-slate-700">{{ data_get($record, 'alamat') ?: data_get($site, 'settings.contact_address') }}</p>
                                    </div>
                                </div>
                            @endif
                            @if(data_get($record, 'email') ?: data_get($site, 'settings.contact_email'))
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-lg bg-brand-50 text-brand-500 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                    </div>
                                    <div>
                                        <span class="block text-xs text-slate-400">Email</span>
                                        <p class="text-sm text-slate-700">{{ data_get($record, 'email') ?: data_get($site, 'settings.contact_email') }}</p>
                                    </div>
                                </div>
                            @endif
                            @if(data_get($record, 'telepon') ?: data_get($site, 'settings.contact_phone'))
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-lg bg-brand-50 text-brand-500 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                    </div>
                                    <div>
                                        <span class="block text-xs text-slate-400">Telepon</span>
                                        <p class="text-sm text-slate-700">{{ data_get($record, 'telepon') ?: data_get($site, 'settings.contact_phone') }}</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="rounded-xl border border-gray-200 bg-white p-6 sm:p-8 shadow-theme-xs">
                        <h2 class="text-xl font-bold text-slate-900 mb-2">Kirim Pesan</h2>
                        <p class="text-xs text-slate-500 mb-6">Pesan Anda akan langsung diteruskan ke staf sekolah.</p>
                        @if(session('status'))
                            <div class="p-3 rounded-lg bg-brand-50 text-brand-500 text-xs font-medium mb-4">
                                {{ session('status') }}
                            </div>
                        @endif
                        <form method="post" action="{{ route('public.contact.submit') }}" class="space-y-4">
                            @csrf
                            <div>
                                <label for="contact-name" class="block text-xs font-semibold text-slate-700 mb-1">Nama</label>
                                <input id="contact-name" name="name" value="{{ old('name') }}" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500" required>
                            </div>
                            <div>
                                <label for="contact-email" class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                                <input id="contact-email" name="email" type="email" value="{{ old('email') }}" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500" required>
                            </div>
                            <div>
                                <label for="contact-subject" class="block text-xs font-semibold text-slate-700 mb-1">Subjek</label>
                                <input id="contact-subject" name="subject" value="{{ old('subject') }}" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500" required>
                            </div>
                            <div>
                                <label for="contact-message" class="block text-xs font-semibold text-slate-700 mb-1">Pesan</label>
                                <textarea id="contact-message" name="message" rows="4" class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:ring-2 focus:ring-brand-500 focus:border-brand-500" required>{{ old('message') }}</textarea>
                            </div>
                            <button type="submit" class="px-6 py-2.5 rounded-lg text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 transition shadow-sm">
                                Kirim Pesan
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="mx-auto max-w-2xl rounded-2xl border border-gray-200 bg-white px-6 py-12 sm:px-10 sm:py-14 text-center shadow-theme-xs" data-aos="fade-up">
                    <div class="mx-auto mb-5 flex size-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-700 ring-1 ring-brand-200/70">
                        <svg class="size-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <span class="public-eyebrow justify-center">{{ $schoolName }}</span>
                    <h2 class="mt-2 text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">{{ $title }}</h2>
                    <p class="mt-2.5 text-sm text-slate-500 max-w-md mx-auto">
                        Belum ada data {{ strtolower($title) }} yang dipublikasikan untuk saat ini. Silakan kembali lagi nanti atau hubungi pihak sekolah untuk informasi lebih lanjut.
                    </p>
                    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ url('/') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 px-5 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 transition">
                            <span>&larr; Kembali ke Beranda</span>
                        </a>
                        <a href="{{ route('public.contact') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#071b4d] hover:bg-[#0b3d91] px-5 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm transition">
                            <span>Hubungi Sekolah</span>
                            <span aria-hidden="true">&rarr;</span>
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
