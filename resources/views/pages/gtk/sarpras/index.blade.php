@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Page Header + 1-Click Centralized BDC Pull -->
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Terintegrasi terpusat dari <strong>BENLUTU DATA CENTER</strong> (Tab Prasarana, Sarana/Inventaris, Data Pelengkap &amp; Sanitasi Dapodik, serta Blockgrant).
                @if(!empty($lastSyncedAt))
                    <span class="ms-1 text-brand-600 dark:text-brand-400 font-medium">&bull; Sinkron terakhir: {{ \Carbon\Carbon::parse($lastSyncedAt)->format('d M Y H:i') }}</span>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('gtk.sarpras.sync_bdc') }}" method="POST" x-data="{ syncing: false }" @submit="if (syncing) { $event.preventDefault(); return; } syncing = true;">
                @csrf
                <button type="submit" :disabled="syncing" :class="syncing ? 'opacity-60 cursor-wait' : ''"
                    class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand-600 px-4 text-xs font-bold text-white hover:bg-brand-700 shadow-theme-xs transition cursor-pointer">
                    <svg class="size-4" :class="syncing ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span x-text="syncing ? 'Menarik Sarpras dari Data Center...' : 'Tarik Sarpras dari Data Center'"></span>
                </button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="flex items-center justify-between rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300" role="alert">
            <span class="font-medium">{{ session('success') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-success-600 hover:text-success-800 dark:text-success-400 cursor-pointer"><x-svg.x class="size-5" /></button>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center justify-between rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300" role="alert">
            <span class="font-medium">{{ session('error') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-error-600 hover:text-error-800 dark:text-error-400 cursor-pointer"><x-svg.x class="size-5" /></button>
        </div>
    @endif

    <!-- 5 KPI Summary Cards (Matching BDC Sarpras) -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <a href="{{ route('gtk.sarpras.index', ['tab' => 'prasarana']) }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs hover:border-brand-400 dark:border-gray-800 dark:bg-white/[0.03] transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Prasarana / Ruang</p>
            <p class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['total_ruang']) }}</p>
            <p class="mt-0.5 text-[11px] text-brand-600 dark:text-brand-400 font-medium">Luas: {{ number_format($summary['total_luas'], 1, ',', '.') }} m&sup2;</p>
        </a>
        <a href="{{ route('gtk.sarpras.index', ['tab' => 'sarana']) }}" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs hover:border-brand-400 dark:border-gray-800 dark:bg-white/[0.03] transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Sarana / Inventaris</p>
            <p class="mt-1.5 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($summary['total_alat_rows']) }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">{{ number_format($summary['total_alat_units']) }} total unit</p>
        </a>
        <a href="{{ route('gtk.sarpras.index', ['tab' => 'sarana', 'condition' => 'good']) }}" class="rounded-2xl border border-success-200 bg-success-50/40 p-4 shadow-theme-xs hover:border-success-400 dark:border-success-500/20 dark:bg-success-500/10 transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-success-700 dark:text-success-400">Unit Kondisi Laik</p>
            <p class="mt-1.5 text-2xl font-bold text-success-700 dark:text-success-300">{{ number_format($summary['good_units']) }}</p>
            <p class="mt-0.5 text-[11px] text-success-600/80 dark:text-success-400/80">Kondisi baik / layak</p>
        </a>
        <a href="{{ route('gtk.sarpras.index', ['tab' => 'sarana', 'condition' => 'damaged']) }}" class="rounded-2xl border border-warning-200 bg-warning-50/40 p-4 shadow-theme-xs hover:border-warning-400 dark:border-warning-500/20 dark:bg-warning-500/10 transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-warning-700 dark:text-warning-400">Unit Tidak Laik</p>
            <p class="mt-1.5 text-2xl font-bold text-warning-700 dark:text-warning-300">{{ number_format($summary['damaged_units']) }}</p>
            <p class="mt-0.5 text-[11px] text-warning-600/80 dark:text-warning-400/80">Perlu perbaikan / rusak</p>
        </a>
        <a href="{{ route('gtk.sarpras.index', ['tab' => 'profil']) }}" class="col-span-2 md:col-span-1 rounded-2xl border border-brand-200 bg-brand-50/40 p-4 shadow-theme-xs hover:border-brand-400 dark:border-brand-500/20 dark:bg-brand-500/10 transition">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-700 dark:text-brand-300">Data Pelengkap &amp; Sanitasi</p>
            <p class="mt-1.5 text-2xl font-bold text-brand-700 dark:text-brand-300">{{ number_format($summary['profile_fields']) }}</p>
            <p class="mt-0.5 text-[11px] text-brand-600/80 dark:text-brand-400/80">Blockgrant: {{ number_format($summary['grants_count']) }}</p>
        </a>
    </div>

    <!-- 3 Synchronized Tabs (Mirroring BDC /sarpras) -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-3.5 dark:border-gray-800">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('gtk.sarpras.index', ['tab' => 'prasarana']) }}"
                   class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'prasarana' ? 'bg-brand-600 text-white shadow-theme-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700' }}">
                    Prasarana ({{ number_format($summary['total_ruang']) }})
                </a>
                <a href="{{ route('gtk.sarpras.index', ['tab' => 'sarana']) }}"
                   class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'sarana' ? 'bg-brand-600 text-white shadow-theme-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700' }}">
                    Sarana / Inventaris ({{ number_format($summary['total_alat_rows']) }})
                </a>
                <a href="{{ route('gtk.sarpras.index', ['tab' => 'profil']) }}"
                   class="px-4 py-2 rounded-xl text-xs font-semibold transition {{ $tab === 'profil' ? 'bg-brand-600 text-white shadow-theme-xs' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700' }}">
                    Data Pelengkap, Sanitasi &amp; Blockgrant ({{ number_format($totalProfileCount) }})
                </a>
            </div>
            @if($tab === 'prasarana')
                <a href="{{ url('gtk/sarpras/ruang') }}" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400">Kelola CRUD Ruang &rarr;</a>
            @elseif($tab === 'sarana')
                <a href="{{ url('gtk/sarpras/alat') }}" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-400">Kelola CRUD Alat &rarr;</a>
            @endif
        </div>

        <!-- TAB 1: PRASARANA -->
        @if($tab === 'prasarana')
            <div class="border-b border-gray-100 bg-gray-50/50 px-5 py-3 dark:border-gray-800 dark:bg-white/[0.02]">
                <form method="GET" action="{{ route('gtk.sarpras.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="prasarana">
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama ruangan, kode ruang, atau jenis..."
                        class="h-9 flex-1 min-w-[220px] rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <button type="submit" class="h-9 rounded-xl bg-gray-900 px-4 text-xs font-semibold text-white hover:bg-gray-800 dark:bg-brand-600 dark:hover:bg-brand-700 cursor-pointer">Cari</button>
                    @if($q !== '')
                        <a href="{{ route('gtk.sarpras.index', ['tab' => 'prasarana']) }}" class="h-9 inline-flex items-center rounded-xl border border-gray-200 px-3 text-xs text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300">Reset</a>
                    @endif
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                            <th class="px-4 py-3 text-start w-12">No</th>
                            <th class="px-4 py-3 text-start">Nama Prasarana / Ruang</th>
                            <th class="px-3 py-3 text-start">Kode</th>
                            <th class="px-3 py-3 text-start">Jenis Ruang</th>
                            <th class="px-3 py-3 text-end">Luas (m&sup2;)</th>
                            <th class="px-3 py-3 text-center">Sarana di Ruang</th>
                            <th class="px-4 py-3 text-center">Kondisi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($prasaranaList as $idx => $r)
                            @php $rs = $ruangStats->get($r->id); @endphp
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                                <td class="px-4 py-2.5 text-gray-400">{{ $prasaranaList->firstItem() + $idx }}</td>
                                <td class="px-4 py-2.5 font-semibold text-gray-800 dark:text-white/90">
                                    <a href="{{ route('gtk.sarpras.index', ['tab' => 'sarana', 'location' => $r->nama]) }}" class="text-brand-600 hover:underline dark:text-brand-400">
                                        {{ $r->nama }}
                                    </a>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-gray-500 dark:text-gray-400">{{ $r->kode_ruang ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">{{ $r->jenis_ruang ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-end font-semibold text-gray-800 dark:text-gray-200">{{ $r->luas !== null ? number_format((float) $r->luas, 2, ',', '.') : '-' }}</td>
                                <td class="px-3 py-2.5 text-center">
                                    @if($rs && $rs->jenis_cnt > 0)
                                        <a href="{{ route('gtk.sarpras.index', ['tab' => 'sarana', 'location' => $r->nama]) }}"
                                           class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300">
                                            {{ (int) $rs->jenis_cnt }} jenis ({{ (int) $rs->unit_cnt }} unit)
                                        </a>
                                    @else
                                        <span class="text-gray-400">0</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ ($r->kondisi ?? 'Baik') === 'Baik' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300' }}">
                                        {{ $r->kondisi ?: 'Baik' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-gray-400">Belum ada data Prasarana. Klik <strong>Tarik Sarpras dari Data Center</strong> di kanan atas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($prasaranaList->hasPages())
                <div class="border-t border-gray-100 px-5 py-3 dark:border-gray-800">{{ $prasaranaList->links() }}</div>
            @endif

        <!-- TAB 2: SARANA / INVENTARIS -->
        @elseif($tab === 'sarana')
            <div class="border-b border-gray-100 bg-gray-50/50 px-5 py-3 dark:border-gray-800 dark:bg-white/[0.02]">
                <form method="GET" action="{{ route('gtk.sarpras.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                    <input type="hidden" name="tab" value="sarana">
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari jenis sarana, spesifikasi, atau ruang..."
                        class="lg:col-span-2 h-9 rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <select name="location" class="h-9 rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="">Semua Letak / Ruang</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc }}" @selected($locationFilter === $loc)>{{ $loc }}</option>
                        @endforeach
                    </select>
                    <select name="condition" class="h-9 rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="">Semua Kondisi</option>
                        <option value="good" @selected($conditionFilter === 'good')>Kondisi Baik / Laik</option>
                        <option value="damaged" @selected($conditionFilter === 'damaged')>Ada Rusak / Tidak Laik</option>
                    </select>
                    <div class="flex gap-2">
                        <button type="submit" class="flex-1 h-9 rounded-xl bg-gray-900 px-4 text-xs font-semibold text-white hover:bg-gray-800 dark:bg-brand-600 dark:hover:bg-brand-700 cursor-pointer">Filter</button>
                        @if($q !== '' || $locationFilter !== '' || $conditionFilter !== '')
                            <a href="{{ route('gtk.sarpras.index', ['tab' => 'sarana']) }}" class="h-9 inline-flex items-center rounded-xl border border-gray-200 px-3 text-xs text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300">Reset</a>
                        @endif
                    </div>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-xs">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/70 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                            <th class="px-4 py-3 text-start w-12">No</th>
                            <th class="px-4 py-3 text-start">Jenis Sarana</th>
                            <th class="px-3 py-3 text-start">Letak / Ruang</th>
                            <th class="px-3 py-3 text-start">Spesifikasi</th>
                            <th class="px-3 py-3 text-start">Kepemilikan</th>
                            <th class="px-3 py-3 text-center">Jumlah</th>
                            <th class="px-4 py-3 text-center">Kondisi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($saranaList as $idx => $eq)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                                <td class="px-4 py-2.5 text-gray-400">{{ $saranaList->firstItem() + $idx }}</td>
                                <td class="px-4 py-2.5 font-semibold text-gray-800 dark:text-white/90">{{ $eq->nama_alat }}</td>
                                <td class="px-3 py-2.5 text-gray-700 dark:text-gray-300">{{ $eq->nama_ruang ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-gray-500 dark:text-gray-400">{{ $eq->spesifikasi ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-gray-500 dark:text-gray-400">{{ $eq->kategori ?: '-' }}</td>
                                <td class="px-3 py-2.5 text-center font-bold text-gray-800 dark:text-white">{{ number_format((int) $eq->jumlah) }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $eq->kondisi === 'Baik' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300' }}">
                                        {{ $eq->kondisi ?: 'Baik' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-gray-400">Tidak ada data Sarana ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($saranaList && $saranaList->hasPages())
                <div class="border-t border-gray-100 px-5 py-3 dark:border-gray-800">{{ $saranaList->links() }}</div>
            @endif

        <!-- TAB 3: DATA PELENGKAP, PERIODIK, SANITASI & BLOCKGRANT -->
        @else
            <div class="border-b border-gray-100 bg-gray-50/50 px-5 py-3 dark:border-gray-800 dark:bg-white/[0.02]">
                <form method="GET" action="{{ route('gtk.sarpras.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="profil">
                    <input type="text" name="q" value="{{ $q }}" placeholder="Cari data pelengkap, listrik, internet, sanitasi, jamban, BOS..."
                        class="h-9 flex-1 min-w-[220px] rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <button type="submit" class="h-9 rounded-xl bg-gray-900 px-4 text-xs font-semibold text-white hover:bg-gray-800 dark:bg-brand-600 dark:hover:bg-brand-700 cursor-pointer">Cari</button>
                    @if($q !== '')
                        <a href="{{ route('gtk.sarpras.index', ['tab' => 'profil']) }}" class="h-9 inline-flex items-center rounded-xl border border-gray-200 px-3 text-xs text-gray-600 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300">Reset</a>
                    @endif
                </form>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 p-5">
                <div class="lg:col-span-2 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.02]">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-3">
                        Data Pelengkap, Periodik &amp; Sanitasi (Profil Dapodik)
                    </h3>
                    @if(empty($extendedProfile))
                        <p class="py-6 text-center text-xs text-gray-400">
                            Belum ada data pelengkap profil &amp; sanitasi tersinkron. Klik tombol <strong>Tarik Sarpras dari Data Center</strong> di kanan atas.
                        </p>
                    @else
                        <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                            @foreach($extendedProfile as $k => $v)
                                <div class="py-2.5 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1 sm:gap-4">
                                    <dt class="text-gray-500 dark:text-gray-400 sm:max-w-[55%]">{{ $k }}</dt>
                                    <dd class="font-semibold text-gray-800 dark:text-white/90 sm:text-end">{{ is_scalar($v) ? (string) $v : json_encode($v) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.02] h-fit">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-3">
                        Riwayat Blockgrant ({{ count($blockgrants) }})
                    </h3>
                    @if(empty($blockgrants))
                        <p class="py-6 text-center text-xs text-gray-400">Belum ada data Blockgrant tercatat pada Profil Dapodik.</p>
                    @else
                        <div class="space-y-3">
                            @foreach($blockgrants as $bg)
                                <div class="rounded-xl border border-gray-100 p-3 text-xs dark:border-gray-800">
                                    <div class="font-semibold text-gray-800 dark:text-white">{{ $bg['grant_name'] ?? $bg['name'] ?? 'Bantuan' }}</div>
                                    <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                                        Tahun: {{ $bg['year'] ?? '-' }} &bull; Sumber: {{ $bg['source'] ?? '-' }}
                                    </div>
                                    @if(!empty($bg['amount']))
                                        <div class="mt-1 font-mono font-bold text-brand-600 dark:text-brand-400">Rp {{ number_format((float) $bg['amount'], 0, ',', '.') }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <!-- Akses Cepat Modul Sarpras Lainnya -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-3.5">Akses Cepat Modul Inventaris &amp; Peminjaman</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach([
                ['label' => 'Tanah & Bangunan', 'url' => url('gtk/sarpras/tanah_bangunan'), 'sub' => $summary['tanah_bangunan'] . ' aset'],
                ['label' => 'Ruang Belajar & Lab', 'url' => url('gtk/sarpras/ruang'), 'sub' => $summary['total_ruang'] . ' ruang'],
                ['label' => 'Alat & Sarana', 'url' => url('gtk/sarpras/alat'), 'sub' => $summary['total_alat_rows'] . ' jenis'],
                ['label' => 'Komputer & TIK', 'url' => url('gtk/sarpras/komputer'), 'sub' => $summary['komputer'] . ' perangkat'],
                ['label' => 'Angkutan', 'url' => url('gtk/sarpras/angkutan'), 'sub' => 'Kendaraan dinas'],
                ['label' => 'Inventaris Buku', 'url' => url('gtk/sarpras/buku'), 'sub' => 'Koleksi buku'],
                ['label' => 'Inventaris Barang', 'url' => url('gtk/sarpras/inventaris'), 'sub' => 'Buku inventaris'],
                ['label' => 'Peminjaman Sarpras', 'url' => url('gtk/sarpras/peminjaman'), 'sub' => $summary['peminjaman_aktif'] . ' aktif'],
            ] as $ql)
                <a href="{{ $ql['url'] }}" class="flex items-center justify-between rounded-xl border border-gray-100 dark:border-gray-800 px-3.5 py-2.5 hover:border-brand-400 hover:bg-brand-50/30 dark:hover:bg-brand-500/10 transition">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-gray-800 dark:text-white truncate">{{ $ql['label'] }}</div>
                        <div class="text-[11px] text-gray-400">{{ $ql['sub'] }}</div>
                    </div>
                    <span class="text-brand-500 font-bold ms-2">&rarr;</span>
                </a>
            @endforeach
        </div>
    </div>

    <x-common.video-guide-card audience="tugas-tambahan" />
</div>
@endsection
