@extends('layouts.public')

@section('content')
@php
    $school = data_get($publicSite ?? [], 'school', []);
    $schoolName = strtoupper((string) data_get($school, 'nama_sekolah', 'SMA Negeri Benlutu'));
    $schoolNameNormal = (string) data_get($school, 'nama_sekolah', 'SMA Negeri Benlutu');
    $schoolLogo = function_exists('school_logo') ? school_logo() : asset('uploads/images/logo.png');

    $c = $chart ?? app(\App\Services\OrganizationChartService::class)->getOfficialChartData();
    $yearLabel = strtoupper((string) ($c['year_label'] ?? date('Y')));
    $kepsek = $c['kepala_sekolah'] ?? null;
    $komite = $c['komite_sekolah'] ?? null;
    $kepalaTu = $c['kepala_tu'] ?? null;
    $pimpinan = collect($c['pimpinan_row'] ?? [])->values();
    $waliKelas = collect($c['wali_kelas_row'] ?? [])->values();
    $pd = $c['peserta_didik'] ?? ['total_siswa' => 0, 'total_rombel' => 0, 'avatar_l' => person_avatar(null, 'L', 'siswa'), 'avatar_p' => person_avatar(null, 'P', 'siswa')];

    // Split Wakasek/Pimpinan evenly left & right of central spine
    $pimpHalf = (int) ceil($pimpinan->count() / 2);
    $pimpinanLeft = $pimpinan->slice(0, $pimpHalf)->values();
    $pimpinanRight = $pimpinan->slice($pimpHalf)->values();

    // Split Wali Kelas evenly left & right of central spine
    $wkHalf = (int) ceil($waliKelas->count() / 2);
    $wkLeft = $waliKelas->slice(0, $wkHalf)->values();
    $wkRight = $waliKelas->slice($wkHalf)->values();

    // Build flat detail map for click modal
    $allDetailItems = [];
    $registerDetail = function (?array $item, string $groupLabel) use (&$allDetailItems) {
        if (!$item || empty($item['id'])) return;
        $allDetailItems[(string) $item['id']] = [
            'id' => (string) $item['id'],
            'display_name' => $item['display_name'] ?? '-',
            'position' => $item['position'] ?? '-',
            'nip' => $item['nip'] ?? null,
            'avatar_url' => $item['avatar_url'] ?? person_avatar(null, null, 'gtk'),
            'group' => $groupLabel,
        ];
    };
    $registerDetail($kepsek, 'Pimpinan Sekolah');
    $registerDetail($komite, 'Mitra & Koordinasi');
    $registerDetail($kepalaTu, 'Tata Usaha');
    foreach ($pimpinan as $p) $registerDetail($p, 'Wakasek & Kepala Instalasi');
    foreach ($waliKelas as $w) $registerDetail($w, 'Wali Kelas');

    $totalPositions = ($kepsek ? 1 : 0) + ($komite ? 1 : 0) + ($kepalaTu ? 1 : 0) + $pimpinan->count() + $waliKelas->count();
@endphp

<style>
    /* Official SMA Negeri Benlutu Org Chart Styles (100% self-contained, sharp, responsive) */
    .sman-org-hero {
        background:
            radial-gradient(100% 90% at 92% 0%, rgba(250, 204, 21, 0.22) 0%, rgba(250, 204, 21, 0) 55%),
            linear-gradient(135deg, #051336 0%, #071b4d 50%, #0b3d91 100%);
        padding-top: 124px;
        padding-bottom: 48px;
        position: relative;
    }
    .sman-org-hero::after {
        content: "";
        position: absolute;
        left: 0; right: 0; bottom: 0;
        height: 4px;
        background: linear-gradient(90deg, #b8860b 0%, #facc15 50%, #f59e0b 100%);
    }

    /* Official Chart Board — clean pure white background */
    .sman-chart-board {
        background: #ffffff;
        border: 1px solid #dbe2ee;
        border-radius: 24px;
        box-shadow: 0 20px 50px -18px rgba(7, 27, 77, 0.14);
        overflow: hidden;
    }

    /* Official Pill Card (Kepala Sekolah, Komite, TU, Wakasek) */
    .sman-pill {
        position: relative;
        display: flex;
        align-items: center;
        background: linear-gradient(135deg, #1b437a 0%, #2d63a8 55%, #3a75bf 100%);
        color: #ffffff;
        border-radius: 16px;
        border: 1.5px solid rgba(255, 255, 255, 0.35);
        box-shadow: 0 10px 24px -8px rgba(7, 27, 77, 0.35);
        cursor: pointer;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .sman-pill:hover {
        transform: translateY(-3px);
        box-shadow: 0 16px 32px -8px rgba(7, 27, 77, 0.45);
    }
    .sman-pill-root {
        background: linear-gradient(135deg, #071b4d 0%, #0b3d91 58%, #1d57b8 100%);
        border: 2px solid #f59e0b;
        min-height: 82px;
        padding: 10px 22px 10px 10px;
    }
    .sman-pill-sub {
        min-height: 70px;
        padding: 8px 18px 8px 8px;
    }
    .sman-pill-wakasek {
        min-height: 64px;
        padding: 7px 12px 7px 7px;
        border-radius: 14px;
    }

    /* Crisp Circular Portraits (strict fixed sizes so photos NEVER blow up) */
    .sman-photo-lg {
        width: 64px;
        height: 64px;
        border-radius: 9999px;
        overflow: hidden;
        border: 3px solid #facc15;
        background: #ffffff;
        flex-shrink: 0;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.22);
    }
    .sman-photo-md {
        width: 56px;
        height: 56px;
        border-radius: 9999px;
        overflow: hidden;
        border: 2.5px solid #e0ecff;
        background: #ffffff;
        flex-shrink: 0;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.18);
    }
    .sman-photo-sm {
        width: 46px;
        height: 46px;
        border-radius: 9999px;
        overflow: hidden;
        border: 2px solid #e0ecff;
        background: #ffffff;
        flex-shrink: 0;
    }
    .sman-photo-wk {
        width: 56px;
        height: 56px;
        border-radius: 9999px;
        overflow: hidden;
        border: 2.5px solid #1d4ed8;
        background: #ffffff;
        box-shadow: 0 4px 10px rgba(7, 27, 77, 0.16);
        margin: 8px auto 0;
        flex-shrink: 0;
        transition: transform 0.2s ease;
    }
    .sman-wk-item:hover .sman-photo-wk {
        transform: scale(1.07);
        border-color: #f59e0b;
    }
    .sman-photo-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: top center;
        display: block;
    }

    /* Wali Kelas Capsule Card — uniform height across left & right branches so photos align on one straight line */
    .sman-wk-pill {
        background: linear-gradient(135deg, #0b3d91 0%, #1d57b8 100%);
        color: #ffffff;
        border-radius: 14px;
        padding: 7px 6px;
        text-align: center;
        box-shadow: 0 4px 10px -2px rgba(11, 61, 145, 0.35);
        border: 1px solid rgba(255, 255, 255, 0.25);
        min-height: 68px;
        width: 100%;
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        gap: 2px;
    }

    /* Tree Connector Lines (Desktop & Print — mathematically exact, zero hardcoded percentages) */
    .org-spine-v {
        width: 3px;
        background: #0f172a;
        margin: 0 auto;
    }
    .org-bar-h {
        height: 3px;
        background: #0f172a;
    }
    .org-tier {
        position: relative;
    }
    .org-tier-spine {
        display: none;
    }
    .org-tier-split {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 1rem;
    }
    .org-tier-split-wk {
        gap: 1.5rem;
    }
    .org-pimp-branch {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 12px;
        box-sizing: border-box;
    }
    @media (min-width: 640px) {
        .org-pimp-branch {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    .org-wk-branch {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: stretch;
        gap: 10px;
        box-sizing: border-box;
    }
    @media (min-width: 640px) {
        .org-wk-branch {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }
    .org-node {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        box-sizing: border-box;
    }

    @media (min-width: 1024px), print {
        .org-tier-spine {
            display: block;
            position: absolute;
            left: calc(50% - 1.5px);
            top: -0.5px;
            bottom: -0.5px;
            width: 3px;
            background: #0f172a;
            pointer-events: none;
        }
        .org-tier-split {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0;
            direction: ltr;
        }

        /* Tier 3: Wakasek & Kepala Instalasi (symmetrical around central spine) */
        .org-branch-left.org-pimp-branch {
            display: flex;
            justify-content: flex-end;
            align-items: stretch;
            gap: 0;
            padding-right: 10px;
            --spine-bridge: 10px;
        }
        .org-branch-right.org-pimp-branch {
            display: flex;
            justify-content: flex-start;
            align-items: stretch;
            gap: 0;
            padding-left: 10px;
            --spine-bridge: 10px;
        }
        .org-pimp-node {
            flex: 0 0 calc(100% / var(--pimp-cols, 3));
            max-width: calc(100% / var(--pimp-cols, 3));
            padding: 24px 6px 0;
            align-items: stretch;
            --stem-w: 3px;
        }

        /* Tier 4: Wali Kelas (uniform column widths & stretched height so all portraits align horizontally) */
        .org-tier-split-wk {
            align-items: stretch;
        }
        .org-branch-left.org-wk-branch {
            display: flex;
            justify-content: flex-end;
            align-items: stretch;
            gap: 0;
            padding-right: 15px;
            --spine-bridge: 15px;
        }
        .org-branch-right.org-wk-branch {
            display: flex;
            justify-content: flex-start;
            align-items: stretch;
            gap: 0;
            padding-left: 15px;
            --spine-bridge: 15px;
        }
        .org-wk-node {
            flex: 0 0 calc(100% / var(--wk-cols, 7));
            max-width: calc(100% / var(--wk-cols, 7));
            padding: 24px 5px 0;
            --stem-w: 3px;
        }

        /* Vertical drop stem centered directly above each card */
        .org-node::before {
            content: "";
            position: absolute;
            top: 0;
            left: calc(50% - var(--stem-w, 3px) / 2);
            width: var(--stem-w, 3px);
            height: 24px;
            background: #0f172a;
            pointer-events: none;
        }

        /* Horizontal crossbar segment spanning seamlessly between sibling nodes */
        .org-node::after {
            content: "";
            position: absolute;
            top: 0;
            left: -0.5px;
            right: -0.5px;
            height: 3px;
            background: #0f172a;
            pointer-events: none;
        }

        /* Left branch outer start: start flush with left edge of first card's vertical stem */
        .org-branch-left > .org-node.is-first::after {
            left: calc(50% - var(--stem-w, 3px) / 2);
        }
        /* Left branch inner end: bridge cleanly into the central vertical spine */
        .org-branch-left > .org-node.is-last::after {
            right: calc(-1 * var(--spine-bridge, 10px) - 1.5px);
        }

        /* Right branch inner start: bridge cleanly from the central vertical spine */
        .org-branch-right > .org-node.is-first::after {
            left: calc(-1 * var(--spine-bridge, 10px) - 1.5px);
        }
        /* Right branch outer end: stop flush with right edge of last card's vertical stem */
        .org-branch-right > .org-node.is-last::after {
            right: calc(50% - var(--stem-w, 3px) / 2);
        }
    }

    /* Peserta Didik Base Banner */
    .sman-pd-banner {
        background: linear-gradient(135deg, #071b4d 0%, #0b3d91 60%, #1e4b8f 100%);
        color: #ffffff;
        border-radius: 18px;
        border: 2px solid #f59e0b;
        box-shadow: 0 14px 30px -10px rgba(7, 27, 77, 0.38);
    }

    @media (max-width: 1023px) {
        .sman-org-hero { padding-top: 106px; padding-bottom: 36px; }
    }

    @media print {
        @page { size: landscape; margin: 8mm; }
        .no-print { display: none !important; }
        .sman-org-hero { display: none !important; }
        .sman-chart-board { box-shadow: none !important; border: 1px solid #cbd5e1 !important; }
    }
</style>

<!-- 1. Official Navy & Gold Hero -->
<section class="sman-org-hero no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav class="flex items-center gap-2 text-xs text-blue-200/80 mb-4" aria-label="Breadcrumb">
            <a href="{{ url('/') }}" class="hover:text-white transition">Beranda</a>
            <span>/</span>
            <span class="text-amber-300 font-semibold">Struktur Organisasi</span>
        </nav>
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-400/35 bg-amber-400/15 px-3 py-1 text-[11px] font-bold uppercase tracking-widest text-amber-300">
                    Bagan Resmi Sekolah
                </span>
                <h1 class="mt-2.5 text-2xl sm:text-4xl font-extrabold text-white tracking-tight">
                    Struktur <span class="text-amber-300">Organisasi</span>
                </h1>
                <p class="mt-2 text-xs sm:text-sm text-blue-100/90 max-w-2xl">
                    Susunan resmi Pimpinan, Komite, Tata Usaha, Wakasek, Kepala Instalasi, dan Wali Kelas {{ $schoolNameNormal }} tersinkronisasi langsung dengan database sekolah.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="rounded-xl border border-white/15 bg-white/10 backdrop-blur-xs px-3.5 py-2 text-white">
                    <div class="text-[10px] uppercase tracking-wider text-blue-200">Total Unsur</div>
                    <div class="text-base font-extrabold">{{ $totalPositions }} <span class="text-[11px] text-amber-300 font-semibold">Jabatan</span></div>
                </div>
                <div class="rounded-xl border border-white/15 bg-white/10 backdrop-blur-xs px-3.5 py-2 text-white">
                    <div class="text-[10px] uppercase tracking-wider text-blue-200">Peserta Didik</div>
                    <div class="text-base font-extrabold">{{ number_format($pd['total_siswa']) }} <span class="text-[11px] text-amber-300 font-semibold">Siswa</span></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. Official Chart Workspace -->
<section
    x-data="{
        viewMode: 'chart',
        selected: null,
        details: @js($allDetailItems),
        openDetail(id) {
            const key = String(id);
            if (this.details[key]) this.selected = this.details[key];
        }
    }"
    @keydown.escape.window="selected = null"
    class="py-8 sm:py-12 bg-slate-100/70 min-h-[70vh]"
>
    <div class="max-w-[1400px] mx-auto px-3 sm:px-6 lg:px-8">

        <!-- Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-3 mb-6 no-print">
            <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 shadow-2xs">
                <button type="button" @click="viewMode = 'chart'"
                    :class="viewMode === 'chart' ? 'bg-[#0b3d91] text-white shadow-xs' : 'text-gray-600 hover:text-gray-900'"
                    class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-bold transition cursor-pointer">
                    <span>Bagan Struktur Resmi</span>
                </button>
                <button type="button" @click="viewMode = 'grid'"
                    :class="viewMode === 'grid' ? 'bg-[#0b3d91] text-white shadow-xs' : 'text-gray-600 hover:text-gray-900'"
                    class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-xs font-bold transition cursor-pointer">
                    <span>Daftar Pejabat</span>
                </button>
            </div>
            <div class="flex items-center gap-2">
                <span class="hidden md:inline text-xs text-gray-500">Klik foto atau nama untuk melihat profil singkat</span>
                @if(!empty($isAdminPrint))
                    <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#0b3d91] px-4 py-2 text-xs font-bold text-white hover:bg-[#071b4d] shadow-2xs transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Bagan</span>
                    </button>
                @endif
            </div>
        </div>

        <!-- ================================================================ -->
        <!-- VIEW 1: OFFICIAL BAGAN STRUKTUR ORGANISASI (GAMBAR STRUKTUR.jpg) -->
        <!-- ================================================================ -->
        <div x-show="viewMode === 'chart'" class="sman-chart-board">
            <!-- Chart Official Top Title Banner -->
            <div class="bg-white/95 border-b-2 border-[#0b3d91] px-4 sm:px-8 py-5">
                <div class="flex items-center justify-between gap-4 max-w-4xl mx-auto">
                    <img src="{{ $schoolLogo }}" alt="Logo {{ $schoolNameNormal }}" class="w-12 h-12 sm:w-16 sm:h-16 object-contain shrink-0">
                    <div class="text-center flex-1 min-w-0">
                        <h2 class="text-base sm:text-2xl lg:text-[26px] font-extrabold tracking-tight text-[#071b4d] leading-tight">
                            STRUKTUR ORGANISASI {{ $schoolName }}
                        </h2>
                        <p class="mt-1 text-xs sm:text-base font-bold tracking-wider text-[#0b3d91]">
                            TAHUN PELAJARAN : {{ $yearLabel }}
                        </p>
                    </div>
                    <img src="{{ $schoolLogo }}" alt="Logo {{ $schoolNameNormal }}" class="w-12 h-12 sm:w-16 sm:h-16 object-contain shrink-0 hidden sm:block opacity-90">
                </div>
            </div>

            <!-- Chart Body -->
            <div class="px-4 sm:px-6 lg:px-8 py-8 sm:py-10">

                <!-- TIER 1: KEPALA SEKOLAH (Tengah) <====> KOMITE SEKOLAH (Kanan, garis nyambung penuh) -->
                <div class="flex flex-col lg:flex-row items-center justify-center gap-4 lg:gap-0">
                    <!-- Left spacer mirrors Right side so Kepala Sekolah stays dead-center over central spine -->
                    <div class="hidden lg:block lg:flex-1"></div>

                    <!-- Center: Kepala Sekolah -->
                    <div class="w-full max-w-[360px] lg:w-[350px] shrink-0">
                        @if($kepsek)
                            <div @click="openDetail('{{ $kepsek['id'] }}')" class="sman-pill sman-pill-root w-full">
                                <div class="sman-photo-lg">
                                    <img src="{{ $kepsek['avatar_url'] }}" alt="{{ $kepsek['display_name'] }}" class="sman-photo-img">
                                </div>
                                <div class="ms-3.5 text-center flex-1 min-w-0">
                                    <div class="text-[11px] font-extrabold uppercase tracking-widest text-amber-300">{{ $kepsek['position'] }}</div>
                                    <div class="text-sm sm:text-base font-bold text-white leading-snug mt-0.5">{{ $kepsek['display_name'] }}</div>
                                    @if(!empty($kepsek['nip']))
                                        <div class="text-[10px] text-blue-200 mt-0.5">NIP {{ $kepsek['nip'] }}</div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>

                    <!-- Right: Full flush horizontal connector + Komite Sekolah -->
                    <div class="w-full lg:flex-1 flex flex-col lg:flex-row items-center">
                        @if($komite)
                            <div class="hidden lg:block w-16 xl:w-28 h-[3px] bg-slate-900 shrink-0"></div>
                            <div class="lg:hidden w-[3px] h-5 bg-slate-900"></div>
                            <div @click="openDetail('{{ $komite['id'] }}')" class="sman-pill sman-pill-sub w-full max-w-[300px] lg:max-w-[270px] shrink-0">
                                <div class="sman-photo-md">
                                    <img src="{{ $komite['avatar_url'] }}" alt="{{ $komite['display_name'] }}" class="sman-photo-img">
                                </div>
                                <div class="ms-3 text-center flex-1 min-w-0">
                                    <div class="text-[10.5px] font-extrabold uppercase tracking-wider text-amber-200">{{ $komite['position'] }}</div>
                                    <div class="text-xs sm:text-sm font-bold text-white leading-snug mt-0.5">{{ $komite['display_name'] }}</div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Vertical Spine from Kepala Sekolah -->
                <div class="org-spine-v h-7 sm:h-9"></div>

                <!-- TIER 2: KEPALA TATA USAHA (Cabang Kiri dari Batang Tengah) -->
                @if($kepalaTu)
                    <div class="relative grid grid-cols-1 lg:grid-cols-2 items-center">
                        <!-- Continuous Central Spine behind Tier 2 on Desktop -->
                        <div class="org-tier-spine"></div>

                        <div class="flex flex-col lg:flex-row items-center lg:justify-end">
                            <div @click="openDetail('{{ $kepalaTu['id'] }}')" class="sman-pill sman-pill-sub w-full max-w-[300px]">
                                <div class="sman-photo-md">
                                    <img src="{{ $kepalaTu['avatar_url'] }}" alt="{{ $kepalaTu['display_name'] }}" class="sman-photo-img">
                                </div>
                                <div class="ms-3 text-center flex-1 min-w-0">
                                    <div class="text-[10.5px] font-extrabold uppercase tracking-wider text-amber-200">{{ $kepalaTu['position'] }}</div>
                                    <div class="text-xs sm:text-sm font-bold text-white leading-snug mt-0.5">{{ $kepalaTu['display_name'] }}</div>
                                </div>
                            </div>
                            <div class="hidden lg:block w-16 xl:w-24 h-[3px] bg-slate-900 shrink-0"></div>
                        </div>
                        <div class="hidden lg:block"></div>
                    </div>

                    <div class="org-spine-v h-7 sm:h-9"></div>
                @endif

                <!-- TIER 3: JAJARAN WAKASEK & KEPALA INSTALASI (Kiri & Kanan Batang Tengah) -->
                @if($pimpinan->isNotEmpty())
                    @php
                        $pimpCols = max(3, $pimpinanLeft->count(), $pimpinanRight->count());
                    @endphp
                    <div class="org-tier">
                        <!-- Desktop Continuous Central Vertical Spine passing through Tier 3 down to Tier 4 -->
                        <div class="org-tier-spine"></div>

                        <div class="org-tier-split">
                            <!-- Left Half (e.g. Kurikulum, Kesiswaan, Sarpras) -->
                            <div class="org-branch-left org-pimp-branch" style="--pimp-cols: {{ $pimpCols }};">
                                @foreach($pimpinanLeft as $item)
                                    <div class="org-node org-pimp-node {{ $loop->first ? 'is-first' : '' }} {{ $loop->last ? 'is-last' : '' }}">
                                        <div @click="openDetail('{{ $item['id'] }}')" class="sman-pill sman-pill-wakasek w-full h-full">
                                            <div class="sman-photo-sm">
                                                <img src="{{ $item['avatar_url'] }}" alt="{{ $item['display_name'] }}" class="sman-photo-img" loading="lazy">
                                            </div>
                                            <div class="ms-2.5 text-start flex-1 min-w-0">
                                                <div class="text-[9.5px] font-extrabold uppercase tracking-wide text-amber-200 leading-tight break-words">{{ $item['position'] }}</div>
                                                <div class="text-[11.5px] font-bold text-white leading-snug mt-0.5 break-words">{{ $item['display_name'] }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Right Half (e.g. Humas, Kepala Lab, Kepala Perpus) -->
                            <div class="org-branch-right org-pimp-branch" style="--pimp-cols: {{ $pimpCols }};">
                                @foreach($pimpinanRight as $item)
                                    <div class="org-node org-pimp-node {{ $loop->first ? 'is-first' : '' }} {{ $loop->last ? 'is-last' : '' }}">
                                        <div @click="openDetail('{{ $item['id'] }}')" class="sman-pill sman-pill-wakasek w-full h-full">
                                            <div class="sman-photo-sm">
                                                <img src="{{ $item['avatar_url'] }}" alt="{{ $item['display_name'] }}" class="sman-photo-img" loading="lazy">
                                            </div>
                                            <div class="ms-2.5 text-start flex-1 min-w-0">
                                                <div class="text-[9.5px] font-extrabold uppercase tracking-wide text-amber-200 leading-tight break-words">{{ $item['position'] }}</div>
                                                <div class="text-[11.5px] font-bold text-white leading-snug mt-0.5 break-words">{{ $item['display_name'] }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="org-spine-v h-8 sm:h-10"></div>
                @endif

                <!-- TIER 4: JAJARAN WALI KELAS (Otomatis dari Database `kelas` + `gtk`) -->
                @if($waliKelas->isNotEmpty())
                    @php
                        $wkCols = max(1, $wkLeft->count(), $wkRight->count());
                    @endphp
                    <div class="org-tier">
                        <div class="lg:hidden text-center mb-3">
                            <span class="inline-block rounded-full bg-blue-100 text-[#0b3d91] px-3.5 py-1 text-[11px] font-extrabold uppercase tracking-wider">
                                Jajaran Wali Kelas ({{ $waliKelas->count() }} Rombel)
                            </span>
                        </div>

                        <!-- Desktop Central Vertical Spine down to Peserta Didik -->
                        <div class="org-tier-spine"></div>

                        <div class="org-tier-split org-tier-split-wk">
                            <!-- Wali Kelas Left Group -->
                            <div class="org-branch-left org-wk-branch" style="--wk-cols: {{ $wkCols }};">
                                @foreach($wkLeft as $wk)
                                    <div @click="openDetail('{{ $wk['id'] }}')" class="sman-wk-item org-node org-wk-node cursor-pointer {{ $loop->first ? 'is-first' : '' }} {{ $loop->last ? 'is-last' : '' }}">
                                        <div class="sman-wk-pill w-full">
                                            <div class="text-[9px] font-extrabold uppercase tracking-wide text-amber-300 leading-tight break-words">{{ $wk['kelas_nama'] }}</div>
                                            <div class="text-[10px] font-semibold text-white leading-tight break-words">{{ $wk['display_name'] }}</div>
                                        </div>
                                        <div class="sman-photo-wk">
                                            <img src="{{ $wk['avatar_url'] }}" alt="{{ $wk['display_name'] }}" class="sman-photo-img" loading="lazy">
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Wali Kelas Right Group -->
                            <div class="org-branch-right org-wk-branch" style="--wk-cols: {{ $wkCols }};">
                                @foreach($wkRight as $wk)
                                    <div @click="openDetail('{{ $wk['id'] }}')" class="sman-wk-item org-node org-wk-node cursor-pointer {{ $loop->first ? 'is-first' : '' }} {{ $loop->last ? 'is-last' : '' }}">
                                        <div class="sman-wk-pill w-full">
                                            <div class="text-[9px] font-extrabold uppercase tracking-wide text-amber-300 leading-tight break-words">{{ $wk['kelas_nama'] }}</div>
                                            <div class="text-[10px] font-semibold text-white leading-tight break-words">{{ $wk['display_name'] }}</div>
                                        </div>
                                        <div class="sman-photo-wk">
                                            <img src="{{ $wk['avatar_url'] }}" alt="{{ $wk['display_name'] }}" class="sman-photo-img" loading="lazy">
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="org-spine-v h-8 sm:h-10"></div>
                @endif

                <!-- TIER 5: PESERTA DIDIK (Base Banner flanked by Siswa & Siswi Avatars) -->
                <div class="flex justify-center">
                    <a href="{{ route('public.students') }}" class="sman-pd-banner flex items-center justify-center gap-4 sm:gap-6 px-5 sm:px-8 py-3.5 sm:py-4 hover:brightness-110 transition no-underline max-w-lg w-full">
                        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full overflow-hidden border-2 border-amber-300 bg-white shrink-0 shadow-md">
                            <img src="{{ $pd['avatar_l'] }}" alt="Siswa Laki-laki" class="sman-photo-img">
                        </div>
                        <div class="text-center flex-1 min-w-0">
                            <div class="text-base sm:text-xl font-extrabold tracking-widest uppercase text-white">PESERTA DIDIK</div>
                            <div class="text-[11px] sm:text-xs font-semibold text-amber-300 mt-0.5">
                                {{ number_format($pd['total_siswa']) }} Siswa Aktif &bull; {{ $pd['total_rombel'] }} Rombongan Belajar
                            </div>
                        </div>
                        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full overflow-hidden border-2 border-amber-300 bg-white shrink-0 shadow-md">
                            <img src="{{ $pd['avatar_p'] }}" alt="Siswi Perempuan" class="sman-photo-img">
                        </div>
                    </a>
                </div>

            </div>
        </div>

        <!-- ================================================================ -->
        <!-- VIEW 2: DAFTAR PEJABAT & WALI KELAS (GRID KARTU RAPI)            -->
        <!-- ================================================================ -->
        <div x-show="viewMode === 'grid'" x-cloak class="space-y-8">
            <!-- Pimpinan, Komite & Tata Usaha -->
            <div>
                <h3 class="text-base font-extrabold text-[#071b4d] mb-4 flex items-center gap-2">
                    <span class="inline-block w-1.5 h-5 rounded-full bg-[#0b3d91]"></span>
                    Pimpinan, Komite, Tata Usaha &amp; Kepala Instalasi
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach(array_filter([$kepsek, $komite, $kepalaTu]) as $top)
                        <div @click="openDetail('{{ $top['id'] }}')" class="flex items-center gap-3.5 rounded-2xl border border-blue-200 bg-gradient-to-br from-[#071b4d] to-[#0b3d91] p-4 text-white shadow-sm hover:shadow-md transition cursor-pointer">
                            <div class="sman-photo-md"><img src="{{ $top['avatar_url'] }}" alt="{{ $top['display_name'] }}" class="sman-photo-img"></div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-amber-300 break-words">{{ $top['position'] }}</div>
                                <div class="text-sm font-bold text-white leading-snug break-words mt-0.5">{{ $top['display_name'] }}</div>
                                @if(!empty($top['nip']))<div class="text-[11px] text-blue-200 mt-0.5">NIP {{ $top['nip'] }}</div>@endif
                            </div>
                        </div>
                    @endforeach
                    @foreach($pimpinan as $p)
                        <div @click="openDetail('{{ $p['id'] }}')" class="flex items-center gap-3.5 rounded-2xl border border-gray-200 bg-white p-4 shadow-2xs hover:border-blue-300 hover:shadow-sm transition cursor-pointer">
                            <div class="sman-photo-md"><img src="{{ $p['avatar_url'] }}" alt="{{ $p['display_name'] }}" class="sman-photo-img" loading="lazy"></div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-[#0b3d91] break-words">{{ $p['position'] }}</div>
                                <div class="text-sm font-bold text-gray-900 leading-snug break-words mt-0.5">{{ $p['display_name'] }}</div>
                                @if(!empty($p['nip']))<div class="text-[11px] text-gray-500 mt-0.5">NIP {{ $p['nip'] }}</div>@endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Jajaran Wali Kelas -->
            @if($waliKelas->isNotEmpty())
            <div>
                <h3 class="text-base font-extrabold text-[#071b4d] mb-4 flex items-center gap-2">
                    <span class="inline-block w-1.5 h-5 rounded-full bg-amber-500"></span>
                    Jajaran Wali Kelas ({{ $waliKelas->count() }} Rombongan Belajar)
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                    @foreach($waliKelas as $wk)
                        <div @click="openDetail('{{ $wk['id'] }}')" class="flex items-center gap-3 rounded-2xl border border-gray-200 bg-white p-3.5 shadow-2xs hover:border-blue-300 hover:shadow-sm transition cursor-pointer">
                            <div class="sman-photo-sm"><img src="{{ $wk['avatar_url'] }}" alt="{{ $wk['display_name'] }}" class="sman-photo-img" loading="lazy"></div>
                            <div class="min-w-0 flex-1">
                                <span class="inline-block rounded-full bg-blue-50 text-[#0b3d91] px-2 py-0.5 text-[10px] font-bold">{{ $wk['kelas_nama'] }}</span>
                                <div class="text-xs sm:text-sm font-bold text-gray-900 leading-snug break-words mt-1">{{ $wk['display_name'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Modal Detail Pejabat / Wali Kelas -->
    <div x-cloak x-show="selected" class="fixed inset-0 z-50 flex items-center justify-center p-4 no-print">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="selected = null"></div>
        <div x-show="selected" x-transition class="relative z-10 w-full max-w-md rounded-3xl bg-white shadow-2xl overflow-hidden border border-gray-200">
            <template x-if="selected">
                <div>
                    <div class="relative bg-gradient-to-br from-[#071b4d] to-[#0b3d91] px-6 pt-7 pb-12 text-center">
                        <button type="button" @click="selected = null"
                            class="absolute top-3.5 right-3.5 w-8 h-8 rounded-full bg-white/15 text-white hover:bg-white/25 flex items-center justify-center text-lg cursor-pointer">&times;</button>
                        <span class="inline-block rounded-full bg-amber-400/20 border border-amber-400/35 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-300" x-text="selected.group"></span>
                    </div>
                    <div class="px-6 pb-6 -mt-10 text-center">
                        <div class="w-24 h-24 rounded-full overflow-hidden border-4 border-white shadow-lg mx-auto bg-slate-100">
                            <img :src="selected.avatar_url" :alt="selected.display_name" class="sman-photo-img">
                        </div>
                        <h3 class="mt-3 text-lg font-extrabold text-gray-900" x-text="selected.display_name"></h3>
                        <p class="text-xs font-bold text-[#0b3d91] mt-0.5 uppercase tracking-wide" x-text="selected.position"></p>

                        <div class="mt-5 rounded-2xl bg-slate-50 border border-gray-100 divide-y divide-gray-100 text-xs text-start">
                            <div class="flex items-center justify-between px-4 py-2.5">
                                <span class="text-gray-500">NIP</span>
                                <strong class="text-gray-900 font-semibold" x-text="selected.nip || '-'"></strong>
                            </div>
                            <div class="flex items-center justify-between px-4 py-2.5">
                                <span class="text-gray-500">Satuan Pendidikan</span>
                                <strong class="text-gray-900 font-semibold">{{ $schoolNameNormal }}</strong>
                            </div>
                        </div>

                        <button type="button" @click="selected = null"
                            class="mt-5 w-full rounded-xl bg-[#0b3d91] py-2.5 text-xs font-bold text-white hover:bg-[#071b4d] transition cursor-pointer">
                            Tutup
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>
</section>
@if(!empty($isAdminPrint))
<script>
    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 450);
    });
</script>
@endif
@endsection
