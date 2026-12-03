@extends('layouts.public')

@section('content')
@php
    $school = data_get($publicSite ?? [], 'school', []);
    $schoolName = data_get($school, 'nama_sekolah', 'SMA Negeri Benlutu');
    $orgNodes = collect($nodes ?? []);
    $activeYear = function_exists('official_school_year') ? official_school_year() : null;
    $yearLabel = $activeYear ? trim(($activeYear->year ?? '') . ' ' . ($activeYear->semester ?? '')) : date('Y');

    // Index nodes by id and parent_id for recursive hierarchical tree rendering
    $byId = $orgNodes->keyBy('id');
    $childrenByParent = $orgNodes->groupBy(fn ($n) => $n['parent_id'] ?? 0);

    // Roots: nodes without parent_id or whose parent_id isn't in the active list
    $roots = $orgNodes->filter(fn ($n) => empty($n['parent_id']) || !$byId->has($n['parent_id']))->values();

    // Helper to split children into side-left (branch_side=right), vertical (center), side-right (branch_side=left)
    $splitChildren = function (int $parentId) use ($childrenByParent): array {
        $all = $childrenByParent->get($parentId, collect())->sortBy([['order_index', 'asc'], ['id', 'asc']])->values();
        return [
            'left' => $all->filter(fn ($c) => ($c['branch_side'] ?? 'center') === 'right')->values(),
            'vertical' => $all->filter(fn ($c) => !in_array(($c['branch_side'] ?? 'center'), ['left', 'right'], true))->values(),
            'right' => $all->filter(fn ($c) => ($c['branch_side'] ?? 'center') === 'left')->values(),
        ];
    };

    // Enrich node map for quick detail modal
    $nodePayloadMap = [];
    foreach ($orgNodes as $nd) {
        $p = !empty($nd['parent_id']) && $byId->has($nd['parent_id']) ? $byId->get($nd['parent_id']) : null;
        $childCount = $childrenByParent->get($nd['id'], collect())->count();
        $nodePayloadMap[$nd['id']] = [
            'id' => $nd['id'],
            'display_name' => $nd['display_name'],
            'position' => $nd['position'],
            'nip' => $nd['nip'] ?? null,
            'avatar_url' => $nd['avatar_url'],
            'is_root' => empty($nd['parent_id']) || !$byId->has($nd['parent_id']),
            'parent_position' => $p ? $p['position'] : null,
            'parent_name' => $p ? $p['display_name'] : null,
            'child_count' => $childCount,
        ];
    }
@endphp

<style>
    /* Executive Navy & Gold Org Chart System (100% self-contained & theme-matched) */
    .org-hero {
        background:
            radial-gradient(110% 90% at 92% 0%, rgba(250, 204, 21, 0.22) 0%, rgba(250, 204, 21, 0) 55%),
            radial-gradient(80% 80% at 8% 100%, rgba(59, 130, 246, 0.24) 0%, rgba(59, 130, 246, 0) 60%),
            linear-gradient(135deg, #051336 0%, #071b4d 48%, #0b3d91 100%);
        padding-top: 132px;
        padding-bottom: 64px;
        position: relative;
        overflow: hidden;
    }
    .org-hero::after {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 4px;
        background: linear-gradient(90deg, #b8860b 0%, #facc15 50%, #f59e0b 100%);
    }

    /* Executive Cards */
    .org-card {
        position: relative;
        width: 248px;
        border-radius: 18px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-top: 4px solid #0b3d91;
        padding: 18px 16px 16px;
        box-shadow: 0 10px 26px -8px rgba(7, 27, 77, 0.12), 0 2px 6px rgba(15, 23, 42, 0.04);
        transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
        text-align: center;
        cursor: pointer;
    }
    .org-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 18px 36px -10px rgba(7, 27, 77, 0.20);
        border-color: #93c5fd;
    }
    .org-card-root {
        width: 286px;
        background: linear-gradient(145deg, #071b4d 0%, #0b3d91 65%, #124bb0 100%);
        border: 1px solid rgba(250, 204, 21, 0.45);
        border-top: 4px solid #f59e0b;
        color: #ffffff;
        padding: 22px 20px 20px;
        box-shadow: 0 20px 40px -12px rgba(7, 27, 77, 0.38);
    }
    .org-card-root:hover {
        border-color: #facc15;
        box-shadow: 0 24px 48px -12px rgba(7, 27, 77, 0.46);
    }
    .org-card-coord {
        border-top: 4px solid #f59e0b;
        background: linear-gradient(180deg, #fffbeb 0%, #ffffff 42%);
    }

    /* Fixed Circular Portraits (NEVER blow up or distort!) */
    .org-avatar-wrap {
        width: 68px;
        height: 68px;
        margin: 0 auto 12px;
        border-radius: 9999px;
        overflow: hidden;
        border: 3px solid #dbeafe;
        background: #f1f5f9;
        box-shadow: 0 4px 12px rgba(7, 27, 77, 0.12);
    }
    .org-card-root .org-avatar-wrap {
        width: 82px;
        height: 82px;
        border: 3px solid #facc15;
        box-shadow: 0 0 0 4px rgba(250, 204, 21, 0.2), 0 8px 20px rgba(0, 0, 0, 0.25);
    }
    .org-card-coord .org-avatar-wrap {
        border-color: #fde68a;
    }
    .org-avatar-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: top center;
        display: block;
    }

    .org-role-pill {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 9999px;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        background: #eff4ff;
        color: #0b3d91;
        margin-bottom: 6px;
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .org-card-root .org-role-pill {
        background: rgba(250, 204, 21, 0.18);
        color: #fde047;
        border: 1px solid rgba(250, 204, 21, 0.35);
    }
    .org-card-coord .org-role-pill {
        background: #fef3c7;
        color: #b45309;
    }
    .org-name {
        font-size: 14.5px;
        font-weight: 700;
        line-height: 1.35;
        color: #0f172a;
        margin: 0;
    }
    .org-card-root .org-name {
        font-size: 16px;
        color: #ffffff;
    }
    .org-nip {
        font-size: 11px;
        color: #64748b;
        margin-top: 4px;
        font-weight: 500;
    }
    .org-card-root .org-nip {
        color: rgba(219, 234, 254, 0.88);
    }

    /* Clean Hierarchical Tree Connectors */
    .org-tree-children {
        display: flex;
        justify-content: center;
        align-items: flex-start;
        position: relative;
        padding-top: 28px;
        gap: 24px;
    }
    .org-tree-children::before {
        content: "";
        position: absolute;
        top: 0;
        left: 50%;
        width: 2px;
        height: 28px;
        background: #94a3b8;
        transform: translateX(-50%);
    }
    .org-tree-branch {
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
        padding-top: 24px;
    }
    /* Vertical stem down into each child card */
    .org-tree-branch::before {
        content: "";
        position: absolute;
        top: 0;
        left: 50%;
        width: 2px;
        height: 24px;
        background: #94a3b8;
        transform: translateX(-50%);
    }
    /* Horizontal bar connecting siblings */
    .org-tree-branch::after {
        content: "";
        position: absolute;
        top: 0;
        left: -12px;
        right: -12px;
        height: 2px;
        background: #94a3b8;
    }
    .org-tree-branch:first-child::after {
        left: 50%;
    }
    .org-tree-branch:last-child::after {
        right: 50%;
    }
    .org-tree-branch:only-child::after {
        display: none;
    }

    /* Side coordination / staff connectors (Desktop) */
    .org-side-line-dashed {
        width: 44px;
        height: 0;
        border-top: 2.5px dashed #f59e0b;
        flex-shrink: 0;
    }
    .org-side-line-solid {
        width: 44px;
        height: 0;
        border-top: 2.5px solid #0b3d91;
        flex-shrink: 0;
    }

    @media (max-width: 1023px) {
        .org-hero {
            padding-top: 112px;
            padding-bottom: 44px;
        }
        .org-card, .org-card-root {
            width: 100%;
            max-width: 320px;
        }
        .org-side-line-dashed, .org-side-line-solid {
            width: 0;
            height: 24px;
            border-top: 0;
            border-left: 2.5px dashed #f59e0b;
        }
        .org-side-line-solid {
            border-left: 2.5px solid #0b3d91;
        }
        .org-tree-children {
            flex-direction: column;
            align-items: center;
            gap: 16px;
            padding-top: 20px;
        }
        .org-tree-branch {
            width: 100%;
            padding-top: 16px;
        }
        .org-tree-branch::after {
            display: none;
        }
    }

    @media print {
        .no-print { display: none !important; }
        .org-hero { padding-top: 24px !important; padding-bottom: 24px !important; }
    }
</style>

<!-- 1. Royal Navy & Gold Hero Banner -->
<section class="org-hero">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-blue-200/80 mb-5 no-print" aria-label="Breadcrumb">
            <a href="{{ url('/') }}" class="hover:text-white transition">Beranda</a>
            <span>/</span>
            <span class="text-amber-300 font-semibold">Struktur Organisasi</span>
        </nav>

        <div class="flex flex-col lg:flex-row lg:items-end lg:justify-between gap-6">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-amber-400/35 bg-amber-400/15 px-3.5 py-1 text-[11px] font-bold uppercase tracking-widest text-amber-300">
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-amber-300"></span>
                    Tata Kelola &amp; Kepemimpinan
                </span>
                <h1 class="mt-3 text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-tight">
                    Struktur <span class="text-amber-300">Organisasi</span>
                </h1>
                <p class="mt-3 text-sm sm:text-base text-blue-100/90 leading-relaxed">
                    Susunan kepemimpinan, komite, dan tata kelola resmi <strong>{{ $schoolName }}</strong> untuk mendukung penyelenggaraan pendidikan yang unggul, transparan, dan kolaboratif.
                </p>
            </div>

            <!-- Compact Stats Pills -->
            <div class="flex flex-wrap items-center gap-3">
                <div class="rounded-2xl border border-white/15 bg-white/10 backdrop-blur-sm px-4 py-3 text-white min-w-[130px]">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-blue-200">Jabatan Aktif</div>
                    <div class="text-xl font-extrabold text-white mt-0.5">{{ $orgNodes->count() }} <span class="text-xs font-medium text-amber-300">Posisi</span></div>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 backdrop-blur-sm px-4 py-3 text-white min-w-[150px]">
                    <div class="text-[10px] font-semibold uppercase tracking-wider text-blue-200">Tahun Pelajaran</div>
                    <div class="text-sm font-bold text-amber-300 mt-1">{{ $yearLabel }}</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 2. Main Interactive Org Chart & Directory Section -->
<section
    x-data="{
        viewMode: 'chart',
        zoom: 1,
        selected: null,
        nodesMap: @js($nodePayloadMap),
        openDetail(id) {
            if (this.nodesMap[id]) this.selected = this.nodesMap[id];
        }
    }"
    @keydown.escape.window="selected = null"
    class="py-12 sm:py-16 bg-slate-50 min-h-[60vh]"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        @if($orgNodes->isNotEmpty())
            <!-- Clean Mode & Zoom Toolbar -->
            <div class="flex flex-wrap items-center justify-between gap-3 mb-8 no-print">
                <div class="inline-flex rounded-xl border border-gray-200 bg-white p-1 shadow-2xs">
                    <button type="button" @click="viewMode = 'chart'"
                        :class="viewMode === 'chart' ? 'bg-[#0b3d91] text-white shadow-xs' : 'text-gray-600 hover:text-gray-900'"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-bold transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v4m0 0H6a2 2 0 00-2 2v2m8-4h6a2 2 0 012 2v2M4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                        <span>Bagan Hierarki</span>
                    </button>
                    <button type="button" @click="viewMode = 'grid'"
                        :class="viewMode === 'grid' ? 'bg-[#0b3d91] text-white shadow-xs' : 'text-gray-600 hover:text-gray-900'"
                        class="inline-flex items-center gap-2 rounded-lg px-4 py-2 text-xs font-bold transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                        <span>Daftar Kartu</span>
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <div x-show="viewMode === 'chart'" class="hidden lg:inline-flex items-center rounded-xl border border-gray-200 bg-white overflow-hidden shadow-2xs">
                        <button type="button" @click="zoom = Math.max(0.7, Number((zoom - 0.1).toFixed(2)))" class="px-3 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 cursor-pointer" title="Perkecil">&minus;</button>
                        <span class="px-2.5 text-[11px] font-bold text-gray-700" x-text="Math.round(zoom * 100) + '%'"></span>
                        <button type="button" @click="zoom = Math.min(1.2, Number((zoom + 0.1).toFixed(2)))" class="px-3 py-2 text-xs font-bold text-gray-600 hover:bg-gray-100 cursor-pointer" title="Perbesar">+</button>
                        <button type="button" @click="zoom = 1" class="border-s border-gray-200 px-3 py-2 text-[11px] font-semibold text-[#0b3d91] hover:bg-blue-50 cursor-pointer">100%</button>
                    </div>
                    <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-bold text-gray-700 hover:bg-gray-50 shadow-2xs transition cursor-pointer">
                        <svg class="w-4 h-4 text-[#0b3d91]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Bagan</span>
                    </button>
                </div>
            </div>

            <!-- VIEW 1: HIERARCHICAL EXECUTIVE ORG CHART -->
            <div x-show="viewMode === 'chart'" class="rounded-3xl border border-gray-200/80 bg-white shadow-sm overflow-hidden">
                <!-- Legend Bar -->
                <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-3.5 border-b border-gray-100 bg-slate-50/70 text-[11px] text-gray-500">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="inline-flex items-center gap-1.5 font-semibold text-gray-700">
                            <span class="inline-block w-3 h-3 rounded-full bg-[#0b3d91]"></span>
                            Garis Komando
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-semibold text-gray-700">
                            <span class="inline-block w-5 border-t-2 border-dashed border-amber-500"></span>
                            Garis Koordinasi (Komite)
                        </span>
                    </div>
                    <span class="text-gray-400">Klik kartu jabatan untuk melihat detail pejabat</span>
                </div>

                <!-- Centered Scrollable Tree Container -->
                <div class="overflow-x-auto px-4 sm:px-8 py-10 sm:py-14 bg-[radial-gradient(#e2e8f0_1px,transparent_1px)] [background-size:24px_24px]">
                    <div class="min-w-fit mx-auto flex flex-col items-center gap-12 transition-transform duration-150 origin-top"
                         :style="window.innerWidth >= 1024 ? `transform: scale(${zoom});` : ''">

                        @foreach($roots as $root)
                            @php
                                $rootSplit = $splitChildren($root['id']);
                            @endphp
                            <div class="flex flex-col items-center w-full">
                                <!-- Top Executive Row: Optional Left Staff <-> Root (Kepala Sekolah) <-> Optional Right Coordination (Komite) -->
                                <div class="flex flex-col lg:flex-row items-center justify-center gap-4 lg:gap-0 w-full">
                                    @if($rootSplit['left']->isNotEmpty())
                                        <div class="flex flex-col items-center gap-3 w-full lg:w-auto">
                                            @foreach($rootSplit['left'] as $leftNode)
                                                <div @click="openDetail({{ $leftNode['id'] }})" class="org-card">
                                                    <div class="org-avatar-wrap">
                                                        <img src="{{ $leftNode['avatar_url'] }}" alt="{{ $leftNode['display_name'] }}" class="org-avatar-img" loading="lazy">
                                                    </div>
                                                    <span class="org-role-pill">{{ $leftNode['position'] }}</span>
                                                    <h3 class="org-name">{{ $leftNode['display_name'] }}</h3>
                                                    @if(!empty($leftNode['nip']))
                                                        <p class="org-nip">NIP {{ $leftNode['nip'] }}</p>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="org-side-line-solid"></div>
                                    @endif

                                    <!-- Root Card: Kepala Sekolah -->
                                    <div @click="openDetail({{ $root['id'] }})" class="org-card org-card-root">
                                        <div class="org-avatar-wrap">
                                            <img src="{{ $root['avatar_url'] }}" alt="{{ $root['display_name'] }}" class="org-avatar-img">
                                        </div>
                                        <span class="org-role-pill">{{ $root['position'] }}</span>
                                        <h2 class="org-name">{{ $root['display_name'] }}</h2>
                                        @if(!empty($root['nip']))
                                            <p class="org-nip">NIP {{ $root['nip'] }}</p>
                                        @endif
                                    </div>

                                    @if($rootSplit['right']->isNotEmpty())
                                        <div class="org-side-line-dashed"></div>
                                        <div class="flex flex-col items-center gap-3 w-full lg:w-auto">
                                            @foreach($rootSplit['right'] as $rightNode)
                                                <div @click="openDetail({{ $rightNode['id'] }})" class="org-card org-card-coord">
                                                    <div class="org-avatar-wrap">
                                                        <img src="{{ $rightNode['avatar_url'] }}" alt="{{ $rightNode['display_name'] }}" class="org-avatar-img" loading="lazy">
                                                    </div>
                                                    <span class="org-role-pill">{{ $rightNode['position'] }}</span>
                                                    <h3 class="org-name">{{ $rightNode['display_name'] }}</h3>
                                                    @if(!empty($rightNode['nip']))
                                                        <p class="org-nip">NIP {{ $rightNode['nip'] }}</p>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <!-- Level 2 Vertical Subordinates -->
                                @if($rootSplit['vertical']->isNotEmpty())
                                    <div class="org-tree-children w-full lg:w-auto">
                                        @foreach($rootSplit['vertical'] as $lvl2)
                                            @php $lvl2Split = $splitChildren($lvl2['id']); $lvl2Subs = $lvl2Split['vertical']->merge($lvl2Split['left'])->merge($lvl2Split['right']); @endphp
                                            <div class="org-tree-branch">
                                                <div @click="openDetail({{ $lvl2['id'] }})" class="org-card">
                                                    <div class="org-avatar-wrap">
                                                        <img src="{{ $lvl2['avatar_url'] }}" alt="{{ $lvl2['display_name'] }}" class="org-avatar-img" loading="lazy">
                                                    </div>
                                                    <span class="org-role-pill">{{ $lvl2['position'] }}</span>
                                                    <h3 class="org-name">{{ $lvl2['display_name'] }}</h3>
                                                    @if(!empty($lvl2['nip']))
                                                        <p class="org-nip">NIP {{ $lvl2['nip'] }}</p>
                                                    @endif
                                                </div>

                                                <!-- Level 3 Subordinates -->
                                                @if($lvl2Subs->isNotEmpty())
                                                    <div class="org-tree-children w-full lg:w-auto">
                                                        @foreach($lvl2Subs as $lvl3)
                                                            @php $lvl3Split = $splitChildren($lvl3['id']); $lvl3Subs = $lvl3Split['vertical']->merge($lvl3Split['left'])->merge($lvl3Split['right']); @endphp
                                                            <div class="org-tree-branch">
                                                                <div @click="openDetail({{ $lvl3['id'] }})" class="org-card">
                                                                    <div class="org-avatar-wrap">
                                                                        <img src="{{ $lvl3['avatar_url'] }}" alt="{{ $lvl3['display_name'] }}" class="org-avatar-img" loading="lazy">
                                                                    </div>
                                                                    <span class="org-role-pill">{{ $lvl3['position'] }}</span>
                                                                    <h4 class="org-name">{{ $lvl3['display_name'] }}</h4>
                                                                    @if(!empty($lvl3['nip']))
                                                                        <p class="org-nip">NIP {{ $lvl3['nip'] }}</p>
                                                                    @endif
                                                                </div>

                                                                <!-- Level 4 Subordinates (if any) -->
                                                                @if($lvl3Subs->isNotEmpty())
                                                                    <div class="org-tree-children w-full lg:w-auto">
                                                                        @foreach($lvl3Subs as $lvl4)
                                                                            <div class="org-tree-branch">
                                                                                <div @click="openDetail({{ $lvl4['id'] }})" class="org-card">
                                                                                    <div class="org-avatar-wrap">
                                                                                        <img src="{{ $lvl4['avatar_url'] }}" alt="{{ $lvl4['display_name'] }}" class="org-avatar-img" loading="lazy">
                                                                                    </div>
                                                                                    <span class="org-role-pill">{{ $lvl4['position'] }}</span>
                                                                                    <h4 class="org-name">{{ $lvl4['display_name'] }}</h4>
                                                                                    @if(!empty($lvl4['nip']))
                                                                                        <p class="org-nip">NIP {{ $lvl4['nip'] }}</p>
                                                                                    @endif
                                                                                </div>
                                                                            </div>
                                                                        @endforeach
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach

                    </div>
                </div>
            </div>

            <!-- VIEW 2: EXECUTIVE CARD GRID DIRECTORY -->
            <div x-show="viewMode === 'grid'" x-cloak class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($orgNodes as $nd)
                    @php $isRootNode = empty($nd['parent_id']) || !$byId->has($nd['parent_id']); @endphp
                    <div @click="openDetail({{ $nd['id'] }})"
                         class="group rounded-2xl border {{ $isRootNode ? 'border-amber-300 bg-gradient-to-br from-[#071b4d] to-[#0b3d91] text-white' : 'border-gray-200 bg-white text-gray-900 hover:border-blue-300' }} p-5 shadow-sm hover:shadow-md transition cursor-pointer flex items-center gap-4">
                        <div class="w-16 h-16 rounded-full overflow-hidden shrink-0 border-2 {{ $isRootNode ? 'border-amber-400' : 'border-blue-100' }} bg-slate-100">
                            <img src="{{ $nd['avatar_url'] }}" alt="{{ $nd['display_name'] }}" class="w-full h-full object-cover object-top" loading="lazy">
                        </div>
                        <div class="min-w-0 flex-1">
                            <span class="inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider {{ $isRootNode ? 'bg-amber-400/20 text-amber-300' : 'bg-blue-50 text-[#0b3d91]' }}">
                                {{ $nd['position'] }}
                            </span>
                            <h3 class="mt-1 text-sm sm:text-base font-bold leading-snug truncate {{ $isRootNode ? 'text-white' : 'text-gray-900 group-hover:text-[#0b3d91]' }}">
                                {{ $nd['display_name'] }}
                            </h3>
                            @if(!empty($nd['nip']))
                                <p class="text-xs mt-0.5 {{ $isRootNode ? 'text-blue-200' : 'text-gray-500' }}">NIP {{ $nd['nip'] }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

        @else
            <div class="rounded-3xl border border-gray-200 bg-white p-12 text-center shadow-sm max-w-xl mx-auto">
                <div class="w-16 h-16 rounded-2xl bg-blue-50 text-[#0b3d91] mx-auto flex items-center justify-center mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <h2 class="text-lg font-bold text-gray-900">Struktur Organisasi Belum Tersedia</h2>
                <p class="text-sm text-gray-500 mt-1.5">Bagan struktur organisasi sekolah sedang dalam proses pembaruan oleh administrator.</p>
            </div>
        @endif
    </div>

    <!-- Detail Pejabat Modal -->
    <div x-cloak x-show="selected" class="fixed inset-0 z-50 flex items-center justify-center p-4 no-print">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" @click="selected = null"></div>
        <div x-show="selected" x-transition class="relative z-10 w-full max-w-md rounded-3xl bg-white shadow-2xl overflow-hidden border border-gray-200">
            <template x-if="selected">
                <div>
                    <div class="relative bg-gradient-to-br from-[#071b4d] to-[#0b3d91] px-6 pt-8 pb-12 text-center">
                        <button type="button" @click="selected = null"
                            class="absolute top-4 right-4 w-8 h-8 rounded-full bg-white/15 text-white hover:bg-white/25 flex items-center justify-center text-lg cursor-pointer">&times;</button>
                        <span class="inline-block rounded-full bg-amber-400/20 border border-amber-400/35 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-300" x-text="selected.position"></span>
                    </div>
                    <div class="px-6 pb-6 -mt-10 text-center">
                        <div class="w-24 h-24 rounded-full overflow-hidden border-4 border-white shadow-lg mx-auto bg-slate-100">
                            <img :src="selected.avatar_url" :alt="selected.display_name" class="w-full h-full object-cover object-top">
                        </div>
                        <h3 class="mt-3 text-lg font-extrabold text-gray-900" x-text="selected.display_name"></h3>
                        <p class="text-xs font-semibold text-[#0b3d91] mt-0.5" x-text="selected.position"></p>

                        <div class="mt-5 rounded-2xl bg-slate-50 border border-gray-100 divide-y divide-gray-100 text-xs text-start">
                            <div class="flex items-center justify-between px-4 py-2.5">
                                <span class="text-gray-500">NIP</span>
                                <strong class="text-gray-900 font-semibold" x-text="selected.nip || '-'"></strong>
                            </div>
                            <div class="flex items-center justify-between px-4 py-2.5">
                                <span class="text-gray-500">Satuan Pendidikan</span>
                                <strong class="text-gray-900 font-semibold">{{ $schoolName }}</strong>
                            </div>
                            <template x-if="selected.parent_position">
                                <div class="flex items-center justify-between px-4 py-2.5">
                                    <span class="text-gray-500">Atasan / Koordinasi</span>
                                    <strong class="text-gray-900 font-semibold text-end" x-text="selected.parent_position"></strong>
                                </div>
                            </template>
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
@endsection
