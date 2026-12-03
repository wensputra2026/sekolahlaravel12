<!DOCTYPE html>
<html lang="id" dir="ltr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#071b4d">
    <title>Membuka SMAN BENLUTU MOBILE</title>
    <link rel="icon" href="{{ function_exists('school_favicon') ? school_favicon() : asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="font-outfit antialiased min-h-screen flex items-center justify-center p-5 mobile-school-header text-white">
    @php
        $logoUrl = function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png');
    @endphp
    <div class="w-full max-w-md rounded-3xl bg-white text-slate-900 p-6 sm:p-8 shadow-2xl border border-warning-400/40 text-center">
        <div class="mx-auto flex size-20 items-center justify-center rounded-2xl bg-[#071b4d] p-3 ring-2 ring-warning-400/80 shadow-md">
            <img src="{{ $logoUrl }}" alt="Logo SMA Negeri Benlutu" class="size-full object-contain">
        </div>

        <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-warning-100 px-3 py-1 text-[11px] font-extrabold text-[#071b4d]">
            SMAN BENLUTU MOBILE &bull; v{{ $apk['version_name'] }}
        </span>

        <h1 class="mt-3 text-xl sm:text-2xl font-extrabold text-[#071b4d] tracking-tight">
            Membuka Aplikasi Sekolah
        </h1>
        <p id="launch-status" class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">
            @if($isAndroid)
                Sedang mengecek aplikasi <strong>SMAN BENLUTU MOBILE</strong> di perangkat Anda. Jika sudah terpasang, aplikasi akan terbuka otomatis; jika belum, Anda akan diarahkan ke halaman instalasi APK.
            @elseif($isIos)
                Mencoba membuka aplikasi <strong>SMAN BENLUTU MOBILE</strong> di perangkat iPhone/iPad Anda...
            @else
                Akses GTK &amp; Siswa pada perangkat HP/Tablet menggunakan aplikasi resmi <strong>SMAN BENLUTU MOBILE</strong>.
            @endif
        </p>

        <div class="mt-6 space-y-3">
            <a id="btn-open-app"
               href="{{ $isAndroid ? $androidIntentUrl : $customSchemeUrl }}"
               class="flex w-full items-center justify-center gap-2 rounded-2xl bg-warning-400 hover:bg-warning-300 px-5 py-3.5 text-sm font-extrabold text-[#071b4d] shadow-md transition active:scale-95">
                <svg class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                </svg>
                <span>Buka Aplikasi Sekarang</span>
            </a>

            @if($apk['has_apk'])
                <a href="{{ route('public.download_apk.file') }}"
                   class="flex w-full items-center justify-center gap-2 rounded-2xl bg-[#0b3d91] hover:bg-[#071b4d] px-5 py-3.5 text-sm font-bold text-white shadow-sm transition active:scale-95">
                    <svg class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/>
                    </svg>
                    <span>Unduh &amp; Instal APK v{{ $apk['version_name'] }} ({{ $apk['file_size_human'] }})</span>
                </a>
            @else
                <a href="{{ $fallbackUrl }}"
                   class="flex w-full items-center justify-center gap-2 rounded-2xl bg-[#0b3d91] hover:bg-[#071b4d] px-5 py-3.5 text-sm font-bold text-white shadow-sm transition active:scale-95">
                    <span>Panduan Instalasi Aplikasi</span>
                </a>
            @endif
            @if(!$isAndroid && !$isIos)
                <a href="{{ $targetPath }}"
                   class="flex w-full items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-slate-50 hover:bg-slate-100 px-5 py-3 text-xs sm:text-sm font-bold text-slate-700 transition">
                    <span>Lanjut di Browser Laptop/PC &rarr;</span>
                </a>
            @endif
        </div>

        <p class="mt-5 text-[11px] text-slate-400">
            SMA Negeri Benlutu &bull; <em>Ilmu Untuk Masa Depanku</em>
        </p>
    </div>

    <script>
        (function () {
            var isAndroid = @json($isAndroid);
            var isIos = @json($isIos);
            var intentUrl = @json($androidIntentUrl);
            var customUrl = @json($customSchemeUrl);
            var fallbackUrl = @json($fallbackUrl);
            var launched = false;

            document.addEventListener('visibilitychange', function () {
                if (document.hidden) launched = true;
            });
            window.addEventListener('pagehide', function () {
                launched = true;
            });

            if (isAndroid) {
                // Android Chrome automatically opens installed APK or redirects to S.browser_fallback_url (/download-apk)
                setTimeout(function () {
                    window.location.href = intentUrl;
                }, 150);

                // Safety fallback for non-Chrome Android browsers that ignore intent://
                setTimeout(function () {
                    if (!launched && !document.hidden) {
                        window.location.replace(fallbackUrl);
                    }
                }, 2400);
            } else if (isIos) {
                setTimeout(function () {
                    window.location.href = customUrl;
                }, 150);
                setTimeout(function () {
                    if (!launched && !document.hidden) {
                        window.location.replace(fallbackUrl);
                    }
                }, 1800);
            }
        })();
    </script>
</body>
</html>
