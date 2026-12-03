@php
    $schoolName = 'SMA Negeri Benlutu';
    try {
        $ident = \Illuminate\Support\Facades\DB::table('school_identity')->first(['nama_sekolah']);
        if (!empty($ident?->nama_sekolah)) {
            $schoolName = $ident->nama_sekolah;
        }
    } catch (\Throwable $e) {
    }
    $pageTitle = $title ?? 'Dashboard';
    $metaTitle = $pageTitle . ' | ' . $schoolName;
    $metaDescription = $pageTitle . ' — Sistem Informasi Akademik & Manajemen ' . $schoolName;
@endphp
<title>{{ $metaTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">
<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
<meta name="googlebot" content="noindex, nofollow">
