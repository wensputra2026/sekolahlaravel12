@php
    $publicSite = $publicSite ?? app(\App\Services\PublicSiteData::class)->globalData();
    $school = data_get($publicSite, 'school', []);
    $settings = data_get($publicSite, 'settings', []);
    $schoolName = data_get($school, 'nama_sekolah', data_get($settings, 'site_name', 'SMA Negeri Benlutu'));
    $rawTitle = !empty($seo_title) ? (string) $seo_title : (string) ($title ?? 'Beranda');
    $isHomePage = request()->path() === '/';
    $pageTitle = $isHomePage
        ? ($schoolName . ' — Website Resmi Sekolah')
        : ($rawTitle . ' | ' . $schoolName);
    $metaDescription = !empty($meta_description)
        ? (string) $meta_description
        : data_get($settings, 'site_description', 'Website resmi ' . $schoolName . ' — profil sekolah, berita, pengumuman, agenda, galeri, dan PPDB Online.');
    $ogType = !empty($og_type) ? (string) $og_type : 'website';
    $metaKeywords = data_get($settings, 'site_keywords', 'sma negeri benlutu, sman benlutu, sekolah menengah atas, batuputih, soe, timor tengah selatan, ntt, ppdb sman benlutu');
    $metaAuthor = data_get($settings, 'meta_author', $schoolName);
    $canonicalUrl = !empty($canonical_url) ? (string) $canonical_url : url()->current();
    $isSearchQuery = request()->filled('keyword') || request()->filled('q') || request()->filled('search');
    $robotsDirective = $isSearchQuery
        ? 'noindex, follow'
        : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';

    $schoolLogoUrl = function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png');
    if (!str_starts_with((string) $schoolLogoUrl, 'http')) {
        $schoolLogoUrl = url(ltrim((string) $schoolLogoUrl, '/'));
    }

    $ogImg = $schoolLogoUrl;
    if (isset($og_image) && !empty($og_image)) {
        $ogImg = $og_image;
    }
    if (str_starts_with((string) $ogImg, '//')) {
        $ogImg = 'https:' . $ogImg;
    } elseif (!str_starts_with((string) $ogImg, 'http')) {
        $ogImg = url(ltrim((string) $ogImg, '/'));
    }

    // Auto-generate lightweight 1200x630 JPEG (< 180 KB) for WhatsApp / Facebook / Telegram sharing
    $ogImgWidth = null;
    $ogImgHeight = null;
    $ogGenerated = \App\Services\ImageOptimizationService::generateOgMeta((string) $ogImg);
    if ($ogGenerated && !empty($ogGenerated['url'])) {
        $ogImg = $ogGenerated['url'];
        $ogImgWidth = $ogGenerated['width'] ?? 1200;
        $ogImgHeight = $ogGenerated['height'] ?? 630;
        $mime = $ogGenerated['mime'] ?? 'image/jpeg';
    } else {
        $ext = strtolower(pathinfo(parse_url((string) $ogImg, PHP_URL_PATH), PATHINFO_EXTENSION));
        $mime = match($ext) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            default => 'image/jpeg',
        };
    }
    $ogImgSecure = str_replace('http://', 'https://', $ogImg);

    // Build Google Rich Snippets JSON-LD (@graph) strictly for public frontend
    $orgSchema = [
        '@type' => 'HighSchool',
        '@id' => url('/') . '#school',
        'name' => $schoolName,
        'alternateName' => 'SMAN Benlutu',
        'url' => url('/'),
        'logo' => [
            '@type' => 'ImageObject',
            'url' => $schoolLogoUrl,
        ],
        'image' => $schoolLogoUrl,
        'description' => data_get($settings, 'site_description', 'Website resmi ' . $schoolName),
        'email' => data_get($school, 'email') ?: null,
        'telephone' => data_get($school, 'telepon') ?: null,
        'address' => array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => data_get($school, 'alamat'),
            'addressLocality' => trim(implode(', ', array_filter([data_get($school, 'kecamatan'), data_get($school, 'kabupaten_kota')]))),
            'addressRegion' => data_get($school, 'provinsi'),
            'postalCode' => data_get($school, 'kode_pos'),
            'addressCountry' => 'ID',
        ]),
    ];
    $orgSchema = array_filter($orgSchema, fn ($v) => $v !== null && $v !== '' && $v !== []);

    $graphNodes = [
        $orgSchema,
        [
            '@type' => 'WebSite',
            '@id' => url('/') . '#website',
            'url' => url('/'),
            'name' => $schoolName,
            'inLanguage' => 'id-ID',
            'publisher' => ['@id' => url('/') . '#school'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => url('/berita') . '?keyword={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ],
    ];

    if (!empty($seo_breadcrumbs) && is_array($seo_breadcrumbs)) {
        $bcItems = [];
        foreach (array_values($seo_breadcrumbs) as $idx => $bc) {
            $bcItems[] = [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'name' => (string) ($bc['name'] ?? ''),
                'item' => (string) ($bc['url'] ?? url('/')),
            ];
        }
        $graphNodes[] = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $bcItems,
        ];
    }

    $pubIso = null;
    $modIso = null;
    if ($ogType === 'article') {
        try {
            if (!empty($seo_published_at)) {
                $pubIso = \Illuminate\Support\Carbon::parse($seo_published_at)->toAtomString();
            }
            if (!empty($seo_modified_at)) {
                $modIso = \Illuminate\Support\Carbon::parse($seo_modified_at)->toAtomString();
            }
        } catch (\Throwable) {
        }
        $articleNode = [
            '@type' => (isset($page) && $page === 'news') ? 'NewsArticle' : 'Article',
            'headline' => $rawTitle,
            'description' => $metaDescription,
            'image' => [$ogImg],
            'inLanguage' => 'id-ID',
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $canonicalUrl,
            ],
            'author' => [
                '@type' => 'Organization',
                'name' => data_get($author ?? null, 'name', $schoolName),
            ],
            'publisher' => ['@id' => url('/') . '#school'],
        ];
        if ($pubIso) {
            $articleNode['datePublished'] = $pubIso;
        }
        if ($modIso) {
            $articleNode['dateModified'] = $modIso;
        }
        $graphNodes[] = $articleNode;
    }

    $jsonLdPayload = [
        '@context' => 'https://schema.org',
        '@graph' => $graphNodes,
    ];
@endphp
<!doctype html>
<html lang="id" prefix="og: https://ogp.me/ns#">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5.0, viewport-fit=cover">
    <title>{{ $pageTitle }}</title>

    <!-- Google SEO Meta Tags (Public Frontend Only) -->
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="keywords" content="{{ $metaKeywords }}">
    <meta name="author" content="{{ $metaAuthor }}">
    <meta name="robots" content="{{ $robotsDirective }}">
    <meta name="googlebot" content="{{ $robotsDirective }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="sitemap" type="application/xml" title="Sitemap" href="{{ url('/sitemap.xml') }}">

    <!-- Open Graph / Facebook / WhatsApp -->
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="{{ $schoolName }}">
    <meta property="og:image" content="{{ $ogImg }}">
    <meta property="og:image:secure_url" content="{{ $ogImgSecure }}">
    <meta property="og:image:type" content="{{ $mime }}">
    @if($ogImgWidth && $ogImgHeight)
    <meta property="og:image:width" content="{{ $ogImgWidth }}">
    <meta property="og:image:height" content="{{ $ogImgHeight }}">
    @endif
    <meta property="og:image:alt" content="{{ $pageTitle }}">
    @if($pubIso)<meta property="article:published_time" content="{{ $pubIso }}">@endif
    @if($modIso)<meta property="article:modified_time" content="{{ $modIso }}">@endif
    <meta itemprop="image" content="{{ $ogImg }}">
    <link rel="image_src" href="{{ $ogImg }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImg }}">

    <!-- Google Rich Snippets (JSON-LD Structured Data) -->
    <script type="application/ld+json">{!! json_encode($jsonLdPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

    <!-- Mobile & PWA -->
    <meta name="theme-color" content="#0b3d91">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $schoolName }}">
    <link rel="icon" href="{{ function_exists('school_favicon') ? school_favicon() : asset('favicon.ico') }}">
    <link rel="shortcut icon" href="{{ function_exists('school_favicon') ? school_favicon() : asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ $schoolLogoUrl }}">

    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link rel="dns-prefetch" href="//fonts.gstatic.com">
    <link rel="dns-prefetch" href="//cdn.jsdelivr.net">
    <link rel="dns-prefetch" href="//unpkg.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <link href="https://unpkg.com/aos@2.3.4/dist/aos.css" rel="stylesheet">
    <style>html:not(.aos-ready) [data-aos]{opacity:1!important;transform:none!important}</style>

    @if(file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json')))
        @vite(['resources/css/public.css', 'resources/js/public.js'])
    @else
        <link href="{{ asset('public-build/public.css') }}" rel="stylesheet">
        <script type="module" src="{{ asset('public-build/public-app.js') }}"></script>
    @endif
    <style>
        *, html, body, button, input, select, textarea, h1, h2, h3, h4, h5, h6, p, a, span, label, strong, small {
            font-family: 'Outfit', sans-serif !important;
        }

        /* Ensure navbar links and dropdown triggers have identical typography and size */
        .public-navigation {
            font-size: 14px !important;
        }
        .public-nav-link,
        button.public-nav-link,
        a.public-nav-link,
        .public-nav-trigger {
            font-size: 14px !important;
            font-weight: 500 !important;
            line-height: 20px !important;
            font-family: 'Outfit', sans-serif !important;
            text-transform: none !important;
        }
        .public-nav-link > span:not(.public-chevron),
        button.public-nav-link > span:not(.public-chevron),
        a.public-nav-link > span:not(.public-chevron) {
            font-size: 14px !important;
            font-weight: 500 !important;
            line-height: 20px !important;
            font-family: 'Outfit', sans-serif !important;
            text-transform: none !important;
        }

        .public-header {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            width: 100% !important;
            z-index: 1000 !important;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05), 0 1px 2px -1px rgba(0, 0, 0, 0.05) !important;
            background: #ffffff !important;
        }
        body.public-site {
            padding-top: 74px !important;
        }
        @media (max-width: 991px) {
            body.public-site {
                padding-top: 72px !important;
            }
        }
        .public-brand-logo {
            width: 44px !important;
            height: 44px !important;
            max-width: 44px !important;
            max-height: 44px !important;
            min-width: 44px !important;
            min-height: 44px !important;
            object-fit: contain !important;
            flex-shrink: 0 !important;
        }
        .public-brand {
            max-height: 52px !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 12px !important;
            flex-shrink: 0 !important;
            text-decoration: none !important;
            overflow: hidden !important;
        }
        .public-brand-copy {
            display: flex !important;
            flex-direction: column !important;
            justify-content: center !important;
            min-width: 0 !important;
            line-height: 1.2 !important;
        }

        /* Swiper SMAN Benlutu Navy & Gold Customization */
        .swiper-button-prev, .swiper-button-next {
            color: #0b3d91 !important;
            background: rgba(255, 255, 255, 0.95);
            width: 42px !important;
            height: 42px !important;
            border-radius: 999px;
            box-shadow: 0 4px 14px rgba(7, 27, 77, 0.18);
            transition: all 0.2s ease;
        }
        .swiper-button-prev:after, .swiper-button-next:after {
            font-size: 16px !important;
            font-weight: bold;
        }
        .swiper-button-prev:hover, .swiper-button-next:hover {
            background: #facc15;
            color: #071b4d !important;
            transform: scale(1.08);
        }
        .swiper-pagination-bullet {
            background: rgba(255, 255, 255, 0.75);
            opacity: 0.6;
            transition: all 0.2s ease;
        }
        .swiper-pagination-bullet-active {
            background: #facc15 !important;
            opacity: 1 !important;
            width: 24px !important;
            border-radius: 999px !important;
        }
    </style>
    @stack('styles')
</head>
<body class="public-site">
    @php
        $pubUa = (string) request()->userAgent();
        $isPubNativeApp = is_native_mobile_app(request());
        $isPubMobileOrTablet = !$isPubNativeApp && (bool) preg_match('/android|iphone|ipad|ipod|mobile|tablet|silk|playbook|harmonyos|miui|samsungbrowser/i', $pubUa);
        $isPubAndroid = $isPubMobileOrTablet && (bool) preg_match('/android/i', $pubUa);
        $isPubGateExempt = request()->is('download-apk', 'download-apk/*', 'buka-aplikasi');
    @endphp
    @if($isPubMobileOrTablet && !$isPubGateExempt && auth()->check() && !auth()->user()->isAdmin())
        <script>
            if (typeof window.SMANBenApp !== 'undefined' || (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true) {
                document.cookie = 'smanben_native_app=1; path=/; max-age=31536000; SameSite=Lax';
                window.location.replace(@json(route('mobile.home')));
            } else {
                window.location.replace(@json(route('public.launch_mobile', ['next' => 'app'])));
            }
        </script>
    @elseif($isPubAndroid && !$isPubGateExempt)
        @php
            $pubSmartIntent = 'intent://open/app#Intent;scheme=smanben;package=com.smanbenlutu.portal;S.browser_fallback_url=' . rawurlencode(route('public.download_apk', ['from' => 'mobile'])) . ';end';
        @endphp
        <div x-data="{ open: true }" x-show="open" class="bg-[#071b4d] text-white border-b border-warning-400/35 px-3 py-2 text-xs lg:hidden">
            <div class="public-container !px-1 flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <button type="button" @click="open = false" aria-label="Tutup banner" class="text-white/60 hover:text-white px-1 cursor-pointer">&times;</button>
                    <img src="{{ function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png') }}" alt="Logo" class="size-7 rounded-lg bg-white/10 p-0.5 object-contain shrink-0">
                    <div class="min-w-0 leading-tight">
                        <strong class="block text-[11.5px] font-extrabold text-white truncate">SMAN BENLUTU MOBILE</strong>
                        <span class="block text-[10px] text-warning-200 truncate">Aplikasi Resmi GTK &amp; Siswa</span>
                    </div>
                </div>
                <a href="{{ $pubSmartIntent }}" class="shrink-0 rounded-lg bg-warning-400 px-3 py-1.5 text-[11px] font-extrabold text-[#071b4d] shadow-xs">
                    Buka / Instal
                </a>
            </div>
        </div>
    @endif

    <a class="public-skip-link" href="#main-content">Lewati ke konten</a>
    <x-public.navbar :public-site="$publicSite" />
    <main id="main-content">
        @yield('content')
        @stack('scripts')
    </main>
    <x-public.footer :public-site="$publicSite" />

    @php
        $rawWaPhone = data_get($school, 'telepon', data_get($settings, 'contact_phone', data_get($settings, 'school_phone', '')));
        $waDigits = preg_replace('/[^0-9]/', '', (string) $rawWaPhone);
        if (str_starts_with($waDigits, '0')) {
            $waDigits = '62' . substr($waDigits, 1);
        }
    @endphp
    @if(strlen($waDigits) >= 9)
        <a href="https://wa.me/{{ $waDigits }}?text={{ urlencode('Halo ' . $schoolName . ', saya ingin menanyakan informasi sekolah.') }}"
           target="_blank" rel="noopener noreferrer"
           aria-label="Hubungi {{ $schoolName }} via WhatsApp"
           title="Hubungi {{ $schoolName }} via WhatsApp"
           class="fixed bottom-4 start-4 z-50 inline-flex size-11 items-center justify-center rounded-full bg-emerald-500 hover:bg-emerald-600 text-white shadow-md hover:shadow-lg hover:scale-105 transition-all no-underline">
            <svg class="size-5 fill-current shrink-0" viewBox="0 0 24 24"><path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.49 0 .14 5.35.14 11.92c0 2.1.55 4.15 1.59 5.95L0 24l6.3-1.65a11.87 11.87 0 0 0 5.76 1.47h.01c6.57 0 11.92-5.35 11.92-11.92 0-3.18-1.24-6.17-3.47-8.42zm-8.46 18.33h-.01a9.89 9.89 0 0 1-5.04-1.38l-.36-.21-3.74.98 1-3.64-.24-.37a9.87 9.87 0 0 1-1.52-5.27c0-5.46 4.44-9.9 9.91-9.9 2.65 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.47-4.45 9.89-9.9 9.89zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.07-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.05 1.02-1.05 2.5s1.07 2.9 1.22 3.1c.15.2 2.11 3.22 5.11 4.52.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.08 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35z"/></svg>
        </a>
    @endif

    <button id="public-back-to-top" class="public-back-to-top" type="button" aria-label="Kembali ke atas" title="Kembali ke atas" hidden>
        <x-svg.arrow-up class="size-5" />
    </button>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script defer src="https://unpkg.com/aos@2.3.4/dist/aos.js" onload="window.__initPublicAos && window.__initPublicAos()"></script>
    @if(!file_exists(public_path('hot')) && !file_exists(public_path('build/manifest.json')))
        <script type="module" src="{{ asset('public-build/public-app.js') }}"></script>
    @endif
    <x-common.soft-nav />
</body>
</html>
