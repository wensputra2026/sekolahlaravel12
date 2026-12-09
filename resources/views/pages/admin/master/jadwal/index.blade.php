@extends('layouts.app')

@section('content')
@php
    $selectedTingkat = $selected_tingkat ?? '';
    $hasServerFilter = (bool) ($selected_kelas || $selectedTingkat || $selected_gtk || $selected_mapel || $selected_hari || $selected_status);

    // Konfigurasi kolom berbasis prioritas (Prinsip 2: PENTING vs SEKUNDER) untuk <x-ui.responsive-data-table>
    $jadwalTableColumns = [
        ['key' => 'mapel', 'label' => 'Mata Pelajaran & Identitas', 'priority' => 'primary'],
        ['key' => 'status', 'label' => 'Status', 'priority' => 'primary', 'align' => 'center'],
        ['key' => 'waktu', 'label' => 'Waktu', 'priority' => 'primary', 'align' => 'end', 'mono' => true],
        ['key' => 'hari', 'label' => 'Hari', 'priority' => 'secondary', 'align' => 'center', 'badge' => true],
        ['key' => 'kelas', 'label' => 'Kelas', 'priority' => 'secondary', 'align' => 'center'],
        ['key' => 'guru', 'label' => 'Guru Pengampu', 'priority' => 'secondary'],
        ['key' => 'ruangan', 'label' => 'Ruangan', 'priority' => 'secondary'],
        ['key' => 'catatan', 'label' => 'Deteksi Konflik & Catatan', 'priority' => 'secondary', 'fullWidth' => true],
    ];

    $jadwalTableRows = ($gridItems ?? collect())->map(function ($row) {
        $gm = $row->guruMapel;
        $kelasNama = (string) ($gm?->kelas?->nama ?? '-');
        $mapelNama = (string) ($gm?->mataPelajaran?->nama ?? '-');
        $guruNama = (string) ($gm?->gtk?->nama ?? '-');
        $jamMulai = substr((string) $row->jam_mulai, 0, 5);
        $jamSelesai = substr((string) $row->jam_selesai, 0, 5);
        $ruanganText = $row->ruangan ?: ($gm?->kelas?->nama ? $gm->kelas->nama . ' (Auto)' : 'Belum diisi');

        $parallelPeers = is_array($row->parallel_agama_peers ?? null) ? $row->parallel_agama_peers : [];
        if (!empty($row->has_duplicate)) {
            $statusLabel = 'Duplikat';
        } elseif (!empty($row->has_class_conflict)) {
            $statusLabel = 'Bentrok Kelas';
        } elseif (!empty($row->has_teacher_conflict)) {
            $statusLabel = 'Perlu Geser';
        } elseif (!empty($row->is_without_room)) {
            $statusLabel = 'Tanpa Ruang';
        } elseif (!empty($row->is_parallel_agama)) {
            $statusLabel = 'Paralel Agama';
        } else {
            $statusLabel = 'Bersih';
        }

        $conflicts = is_array($row->conflicts) ? $row->conflicts : [];
        if (count($conflicts) > 0) {
            $catatanText = implode(' • ', $conflicts);
        } elseif (count($parallelPeers) > 0) {
            $catatanText = 'Jam Agama Paralel bersamaan dengan: ' . implode(', ', $parallelPeers) . ' (guru berbeda — valid).';
        } else {
            $catatanText = 'Aman — tidak ada bentrok kelas maupun guru.';
        }

        return [
            'id' => (int) $row->id,
            'mapel' => $mapelNama,
            'subjudul' => $kelasNama . ' • ' . $row->hari . ' • ' . $guruNama,
            'kelas_badge' => $kelasNama,
            'status' => $statusLabel,
            'waktu' => $jamMulai . '–' . $jamSelesai,
            'hari' => (string) $row->hari,
            'kelas' => $kelasNama,
            'guru' => $guruNama,
            'ruangan' => $ruanganText,
            'catatan' => $catatanText,
            '_has_conflict' => (bool) ($row->has_conflict ?? false),
            '_row_tone' => !empty($row->has_conflict) ? 'error' : (!empty($row->is_without_room) ? 'warning' : ''),
            '_kelas_id' => (string) ($gm?->kelas_id ?? ''),
            '_mapel_id' => (string) ($gm?->mata_pelajaran_id ?? ''),
            '_gtk_id' => (string) ($gm?->gtk_id ?? ''),
            '_hari' => (string) $row->hari,
            '_jam_mulai' => $jamMulai,
            '_jam_selesai' => $jamSelesai,
            '_ruangan' => (string) ($row->ruangan ?? ''),
        ];
    })->values()->all();

    $jadwalFilterOptions = ['Bersih', 'Paralel Agama', 'Ada Konflik', 'Bentrok Kelas', 'Perlu Geser', 'Duplikat', 'Tanpa Ruang'];

    $jadwalActions = [
        ['name' => 'edit', 'label' => 'Edit', 'icon' => 'edit', 'color' => 'brand'],
        ['name' => 'duplicate', 'label' => 'Duplikat', 'icon' => 'copy', 'color' => 'neutral'],
        ['name' => 'delete', 'label' => 'Hapus', 'icon' => 'trash', 'color' => 'error'],
    ];
@endphp

<div class="space-y-5" x-data="window.__jadwalPage()" @rdt-action="handleTableAction($event.detail)">

    <!-- Page Header & Thumb-Friendly Mode Switcher -->
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h2 class="text-xl font-bold text-gray-900 dark:text-white/90">Manajemen Jadwal Pelajaran</h2>
            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                Pengisian cepat berbasis Plotting GTK, deteksi bentrok kelas/guru otomatis &amp; tampilan responsif mobile
                @if($active_year) &bull; TA {{ $active_year->year }} ({{ $active_year->semester }}) @endif
            </p>
        </div>

        <!-- Mode Toggle: Atur Cepat GTK vs Tabel Responsif vs Grid Mingguan (min-h-11 / 44px) -->
        <div class="grid grid-cols-3 sm:inline-flex rounded-2xl border border-gray-200 bg-white p-1 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
            <a href="{{ request()->fullUrlWithQuery(['view' => 'plotting']) }}"
               class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl px-3 text-xs font-semibold transition {{ $view_mode === 'plotting' ? 'bg-brand-500 text-white shadow-theme-xs' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}">
                <x-svg.users class="size-4 shrink-0" />
                <span class="truncate">Atur GTK</span>
                @if(($unscheduledCount ?? 0) > 0)
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $view_mode === 'plotting' ? 'bg-white/20 text-white' : 'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-300' }}">{{ $unscheduledCount }}</span>
                @endif
            </a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'table']) }}"
               class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl px-3 text-xs font-semibold transition {{ $view_mode === 'table' ? 'bg-brand-500 text-white shadow-theme-xs' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}">
                <x-svg.list class="size-4 shrink-0" />
                <span class="truncate">Tabel</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}"
               class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl px-3 text-xs font-semibold transition {{ $view_mode === 'grid' ? 'bg-brand-500 text-white shadow-theme-xs' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}">
                <x-svg.calendar class="size-4 shrink-0" />
                <span class="truncate">Grid</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <!-- 4 Summary KPI Cards -->
    @php
        $summaryCards = [
            ['label' => 'Total Jadwal', 'value' => $summary['total'] ?? 0, 'hint' => 'Semua jadwal', 'href' => request()->fullUrlWithQuery(['status' => null]), 'icon' => 'calendar', 'bg' => 'bg-blue-light-50 text-blue-light-600 dark:bg-blue-light-500/15 dark:text-blue-light-400'],
            ['label' => 'Bermasalah', 'value' => $summary['conflict_total'] ?? 0, 'hint' => 'Fokus konflik', 'href' => request()->fullUrlWithQuery(['status' => 'conflict']), 'icon' => 'alert', 'bg' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-400'],
            ['label' => 'Guru Bentrok', 'value' => $summary['teacher_conflicts'] ?? 0, 'hint' => 'Perlu digeser', 'href' => request()->fullUrlWithQuery(['status' => 'teacher']), 'icon' => 'users', 'bg' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
            ['label' => 'Tanpa Ruang', 'value' => $summary['without_room'] ?? 0, 'hint' => 'Cek ruangan', 'href' => request()->fullUrlWithQuery(['status' => 'without-room']), 'icon' => 'building', 'bg' => 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400'],
        ];
    @endphp
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        @foreach($summaryCards as $card)
            <a href="{{ $card['href'] }}" class="group rounded-2xl border border-gray-200 bg-white p-3.5 sm:p-4 shadow-theme-xs transition hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                        <h3 class="mt-0.5 text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($card['value']) }}</h3>
                        <span class="mt-0.5 inline-flex items-center gap-1 text-[11px] font-medium text-brand-600 dark:text-brand-400 group-hover:underline">{{ $card['hint'] }}</span>
                    </div>
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $card['bg'] }}">
                        <x-dynamic-component :component="'svg.' . $card['icon']" class="size-5" />
                    </div>
                </div>
            </a>
        @endforeach
    </div>

    <!-- Ringkasan & Navigasi Cepat per Kelas (X • XI • XII) -->
    @if(!empty($kelasSummary) && $kelasSummary->isNotEmpty())
        <div class="rounded-2xl border border-gray-200 bg-white p-3.5 sm:p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-xs font-bold text-gray-800 dark:text-white me-1">Kelas TA Aktif:</span>
                    @foreach(['' => 'Semua', 'X' => 'Kelas X', 'XI' => 'Kelas XI', 'XII' => 'Kelas XII'] as $tgVal => $tgLbl)
                        @php $isTgActive = $selectedTingkat === $tgVal && empty($selected_kelas); @endphp
                        <a href="{{ request()->fullUrlWithQuery(['tingkat' => $tgVal !== '' ? $tgVal : null, 'kelas_id' => null, 'page' => null]) }}"
                           class="inline-flex min-h-9 items-center rounded-xl px-3 text-xs font-semibold transition {{ $isTgActive ? 'bg-brand-500 text-white shadow-theme-xs' : 'border border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                            {{ $tgLbl }}
                        </a>
                    @endforeach
                </div>
                <span class="text-[11px] text-gray-500 dark:text-gray-400">
                    Klik kelas dengan status <strong class="text-warning-600 dark:text-warning-400">0 jadwal</strong> untuk langsung mengatur jadwal kelas tersebut.
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                @foreach($kelasSummary as $ks)
                    @if($selectedTingkat === '' || $ks['tingkat'] === $selectedTingkat)
                        @php
                            $isThisKelas = (string) ($selected_kelas ?? '') === (string) $ks['id'];
                            $targetUrl = ($ks['jadwal_count'] === 0 && $ks['plotting_count'] > 0)
                                ? request()->fullUrlWithQuery(['view' => 'plotting', 'kelas_id' => $ks['id'], 'tingkat' => $ks['tingkat'], 'page' => null])
                                : request()->fullUrlWithQuery(['kelas_id' => $isThisKelas ? null : $ks['id'], 'tingkat' => null, 'page' => null]);
                        @endphp
                        <a href="{{ $targetUrl }}"
                           title="{{ $ks['nama'] }}: {{ $ks['jadwal_count'] }} jadwal tersimpan, {{ $ks['plotting_count'] }} plotting GTK"
                           class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border px-2.5 py-1 text-xs font-semibold transition {{ $isThisKelas
                                ? 'border-brand-500 bg-brand-50 text-brand-700 dark:border-brand-400 dark:bg-brand-500/20 dark:text-brand-300'
                                : ($ks['jadwal_count'] > 0
                                    ? 'border-success-200 bg-success-50/70 text-success-800 hover:border-success-300 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300'
                                    : 'border-warning-200 bg-warning-50/70 text-warning-800 hover:border-warning-300 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300') }}">
                            <span>{{ $ks['nama'] }}</span>
                            <span class="rounded-md px-1.5 py-0.5 text-[10px] font-bold {{ $ks['jadwal_count'] > 0 ? 'bg-success-600 text-white' : 'bg-warning-200/80 text-warning-900 dark:bg-warning-500/30 dark:text-warning-200' }}">
                                {{ $ks['jadwal_count'] }} jadwal
                            </span>
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    <!-- Action Bar + Collapsible Server Filter Panel (Thumb-Friendly >= 44px) -->
    <div class="w-full max-w-full rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-5">
            <div class="min-w-0">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                    {{ $view_mode === 'plotting' ? 'Atur Cepat dari Plotting GTK (Tinggal Pilih Hari & Jam)' : ($view_mode === 'grid' ? 'Grid Jadwal Mingguan' : 'Daftar Jadwal Pelajaran') }}
                </h3>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                    @if($view_mode === 'plotting')
                        {{ $allPlottings->count() }} plotting GTK &bull; {{ $unscheduledCount }} belum dijadwalkan
                    @else
                        {{ ($gridItems ?? collect())->count() }} jadwal tampil
                        @if(($unscheduledCount ?? 0) > 0)
                            &bull; <a href="{{ request()->fullUrlWithQuery(['view' => 'plotting']) }}" class="font-semibold text-brand-600 hover:underline dark:text-brand-400">{{ $unscheduledCount }} plotting GTK belum diatur &rarr;</a>
                        @endif
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <button type="button" @click="openCreate()"
                    class="inline-flex min-h-11 flex-1 sm:flex-none items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-4 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
                    <x-svg.plus class="size-4 shrink-0" />
                    <span>Tambah Jadwal</span>
                </button>

                <button type="button" @click="showAdvFilter = !showAdvFilter" :aria-expanded="showAdvFilter"
                    class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl border px-3.5 text-xs font-semibold transition cursor-pointer"
                    :class="showAdvFilter || {{ $hasServerFilter ? 'true' : 'false' }}
                        ? 'border-brand-500 bg-brand-50 text-brand-700 dark:border-brand-400 dark:bg-brand-500/15 dark:text-brand-300'
                        : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300'">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v2.586a1 1 0 0 1-.293.707l-6.414 6.414a1 1 0 0 0-.293.707V17l-4 4v-6.586a1 1 0 0 0-.293-.707L3.293 7.293A1 1 0 0 1 3 6.586V4Z" />
                    </svg>
                    <span>Filter &amp; Ekspor</span>
                    @if($hasServerFilter)
                        <span class="inline-flex size-2 rounded-full bg-brand-500"></span>
                    @endif
                </button>
            </div>
        </div>

        <!-- Collapsible Server Filter + Export / Import / Copy Tools -->
        <div x-show="showAdvFilter" x-cloak
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 -translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="border-t border-gray-100 bg-gray-50/60 px-4 py-4 sm:px-5 dark:border-gray-800 dark:bg-gray-900/40 space-y-4">
            <form method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
                <input type="hidden" name="view" value="{{ $view_mode }}">
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Kelas</label>
                    <x-ui.searchable-select name="kelas_id" size="md" :options="$kelasList" :selected="$selected_kelas" placeholder="-- Semua Kelas --" searchPlaceholder="Cari kelas..." />
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Guru (GTK)</label>
                    <x-ui.searchable-select name="gtk_id" size="md" :options="$gtkList" :selected="$selected_gtk" placeholder="-- Semua Guru --" searchPlaceholder="Ketik nama guru..." />
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Mata Pelajaran</label>
                    <x-ui.searchable-select name="mapel_id" size="md" :options="$mapelList" :selected="$selected_mapel" placeholder="-- Semua Mapel --" searchPlaceholder="Ketik nama mapel..." />
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Hari</label>
                    <select name="hari" class="h-11 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">-- Semua Hari --</option>
                        @foreach($hariList as $h)<option value="{{ $h }}" @selected($selected_hari === $h)>{{ $h }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Status Konflik</label>
                    <select name="status" class="h-11 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">-- Semua Status --</option>
                        <option value="conflict" @selected($selected_status === 'conflict')>Ada Konflik</option>
                        <option value="teacher" @selected($selected_status === 'teacher')>Guru Perlu Geser</option>
                        <option value="class" @selected($selected_status === 'class')>Bentrok Kelas</option>
                        <option value="duplicate" @selected($selected_status === 'duplicate')>Duplikat</option>
                        <option value="without-room" @selected($selected_status === 'without-room')>Belum Ada Ruangan</option>
                        <option value="clean" @selected($selected_status === 'clean')>Sudah Bersih</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="inline-flex h-11 flex-1 items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-3 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Terapkan</button>
                    @if($hasServerFilter)
                        <a href="{{ url()->current() . '?view=' . $view_mode }}" class="inline-flex h-11 items-center justify-center rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">Reset</a>
                    @endif
                </div>
            </form>

            <!-- Secondary Utility Buttons (Excel, PDF, Import, Salin TA) -->
            <div class="flex flex-wrap items-center gap-2 border-t border-gray-200/70 pt-3 dark:border-gray-800">
                <span class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 me-1">Utilitas:</span>
                @if($otherYears->isNotEmpty())
                    <button type="button" @click="copyModal = true" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-3.5 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                        <x-svg.copy class="size-3.5" />
                        <span>Salin TA Lain</span>
                    </button>
                @endif
                <a href="{{ route('admin.master.jadwal.exportExcel', request()->query()) }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-success-200 bg-success-50 px-3.5 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300 transition">Export Excel</a>
                <a href="{{ route('admin.master.jadwal.exportPdf', request()->query()) }}" target="_blank" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-error-200 bg-error-50 px-3.5 text-xs font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300 transition">Cetak PDF</a>
                <a href="{{ route('admin.master.jadwal.import_view') }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 transition">Import Excel</a>
            </div>
        </div>
    </div>

    <!-- Main View Content -->
    @if($view_mode === 'plotting')
        <div class="w-full max-w-full rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            @include('pages.admin.master.jadwal.partials._plotting')
        </div>
    @elseif($view_mode === 'grid')
        <div class="w-full max-w-full rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            @include('pages.admin.master.jadwal.partials._grid')
        </div>
    @else
        <!-- Mode Tabel: Modular Responsive Data Table (5 Prinsip Mobile-First) -->
        <x-ui.responsive-data-table
            :columns="$jadwalTableColumns"
            :rows="$jadwalTableRows"
            id-key="id"
            title-key="mapel"
            subtitle-key="subjudul"
            avatar-text-key="kelas_badge"
            status-key="status"
            highlight-key="waktu"
            :filter-options="$jadwalFilterOptions"
            secondary-filter-key="hari"
            secondary-filter-label="Hari"
            :secondary-filter-options="$hariList"
            :actions="$jadwalActions"
            search-placeholder="Cari mapel, guru, kelas, ruangan, atau jam..."
            :per-page="20"
            :selectable="false"
            secondary-layout="grid"
            empty-text="Belum ada jadwal pelajaran yang cocok. Klik 'Tambah Jadwal' atau gunakan mode 'Atur GTK' untuk mengisi jadwal dengan cepat."
        />
    @endif

    @include('pages.admin.master.jadwal.partials._modal-form')
    @include('pages.admin.master.jadwal.partials._modal-copy')
</div>

<script>
window.__jadwalPage = function () {
    const baseUrl = @js($jadwalBaseUrl ?? url('admin/master/jadwal'));
    const storeUrl = baseUrl + '/store';
    const updateBase = baseUrl + '/update';
    const deleteBase = baseUrl + '/delete';
    const checkUrl = baseUrl + '/check-conflict';
    const defaultKelas = @js((string) ($selected_kelas ?? ''));
    const defaultGtk = @js((string) ($selected_gtk ?? ''));
    const defaultMapel = @js((string) ($selected_mapel ?? ''));
    const defaultHari = @js((string) ($selected_hari ?: 'Senin'));
    const hariList = @js($hariList);
    const slotPresets = @js($slotPresets);
    const plottingLookup = @js($plottingLookup ?? []);
    const optLists = {
        kelas: @js($kelasList->map(fn ($k) => ['id' => (string) $k->id, 'label' => $k->nama])->values()->all()),
        mapel: @js($mapelList->map(fn ($m) => ['id' => (string) $m->id, 'label' => $m->nama])->values()->all()),
        gtk: @js($gtkList->map(fn ($g) => ['id' => (string) $g->id, 'label' => $g->nama])->values()->all()),
    };
    const fieldMap = { kelas: 'kelas_id', mapel: 'mata_pelajaran_id', gtk: 'gtk_id' };
    const refMap = { kelas: 'searchKelas', mapel: 'searchMapel', gtk: 'searchGtk' };

    return {
        showAdvFilter: {{ $hasServerFilter ? 'true' : 'false' }},
        formModal: false,
        copyModal: false,
        editId: null,
        saving: false,
        hasMutated: false,
        savedCount: 0,
        formError: '',
        formSuccess: '',
        autoFillHint: '',
        conflictStatus: '',
        conflictMessage: '',
        ddOpen: '',
        ddQuery: { kelas: '', mapel: '', gtk: '' },
        quickPlotQuery: '',
        quickPlotOpen: false,
        form: { kelas_id: '', mata_pelajaran_id: '', gtk_id: '', hari: 'Senin', jam_mulai: '07:15', jam_selesai: '08:45', ruangan: '' },

        csrf() {
            return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
        },

        closeFormModal() {
            this.formModal = false;
            this.ddOpen = '';
            this.quickPlotOpen = false;
            if (this.hasMutated) {
                window.location.reload();
            }
        },

        get filteredQuickPlottings() {
            const q = (this.quickPlotQuery || '').trim().toLowerCase();
            let list = plottingLookup;
            if (this.form.kelas_id && !q) {
                const sameClass = list.filter((p) => p.kelas_id === String(this.form.kelas_id));
                if (sameClass.length > 0) list = sameClass;
                return list.slice(0, 20);
            }
            if (!q) {
                // Sample across X, XI, XII so all grades appear in the 1-click list immediately
                const perClass = {};
                const diverse = [];
                for (const p of list) {
                    const cid = String(p.kelas_id || '');
                    perClass[cid] = (perClass[cid] || 0) + 1;
                    if (perClass[cid] <= 2) diverse.push(p);
                    if (diverse.length >= 24) break;
                }
                return diverse;
            }
            return list.filter((p) =>
                (p.kelas_nama + ' ' + p.mapel_nama + ' ' + p.gtk_nama).toLowerCase().includes(q)
            ).slice(0, 20);
        },

        applyQuickPlotting(p) {
            this.form.kelas_id = String(p.kelas_id);
            this.form.mata_pelajaran_id = String(p.mapel_id);
            this.form.gtk_id = String(p.gtk_id);
            if (!this.form.ruangan) {
                this.form.ruangan = p.kelas_nama || '';
            }
            this.autoFillHint = 'Terisi cepat dari Plotting GTK: ' + p.kelas_nama + ' • ' + p.mapel_nama;
            this.quickPlotOpen = false;
            this.quickPlotQuery = '';
            this.checkLiveConflict();
        },

        tryAutoFillFromPlotting() {
            this.autoFillHint = '';
            if (!this.form.kelas_id || !this.form.mata_pelajaran_id) return;
            const match = plottingLookup.find((p) =>
                p.kelas_id === String(this.form.kelas_id) && p.mapel_id === String(this.form.mata_pelajaran_id)
            );
            if (match && match.gtk_id) {
                this.form.gtk_id = String(match.gtk_id);
                this.autoFillHint = 'Guru otomatis diisi dari Plotting GTK (' + match.gtk_nama + ').';
            }
        },

        isPlottedOption(key, id) {
            if (key === 'mapel' && this.form.kelas_id) {
                return plottingLookup.some((p) => p.kelas_id === String(this.form.kelas_id) && p.mapel_id === String(id));
            }
            if (key === 'gtk' && this.form.kelas_id && this.form.mata_pelajaran_id) {
                return plottingLookup.some((p) =>
                    p.kelas_id === String(this.form.kelas_id)
                    && p.mapel_id === String(this.form.mata_pelajaran_id)
                    && p.gtk_id === String(id)
                );
            }
            return false;
        },

        toggleDd(key) {
            this.quickPlotOpen = false;
            this.ddOpen = this.ddOpen === key ? '' : key;
            if (this.ddOpen === key) {
                this.ddQuery[key] = '';
                this.$nextTick(() => { this.$refs[refMap[key]]?.focus(); });
            }
        },

        filteredOpts(key) {
            const q = (this.ddQuery[key] || '').trim().toLowerCase();
            let list = !q ? [...optLists[key]] : optLists[key].filter((o) => o.label.toLowerCase().includes(q));
            if ((key === 'mapel' || key === 'gtk') && this.form.kelas_id) {
                list.sort((a, b) => Number(this.isPlottedOption(key, b.id)) - Number(this.isPlottedOption(key, a.id)));
            }
            return list;
        },

        selectedLabel(key, placeholder) {
            const val = String(this.form[fieldMap[key]] || '');
            const found = optLists[key].find((o) => o.id === val);
            return found ? found.label : placeholder;
        },

        pickOpt(key, id) {
            this.form[fieldMap[key]] = String(id);
            this.ddOpen = '';
            if (key === 'kelas' || key === 'mapel') {
                this.tryAutoFillFromPlotting();
            }
            this.checkLiveConflict();
        },

        get slotDurationLabel() {
            const [sh, sm] = String(this.form.jam_mulai || '').split(':').map(Number);
            const [eh, em] = String(this.form.jam_selesai || '').split(':').map(Number);
            if ([sh, sm, eh, em].some(Number.isNaN)) return '';
            const diff = (eh * 60 + em) - (sh * 60 + sm);
            if (diff <= 0) return 'Jam selesai harus > jam mulai';
            const jp = Math.round((diff / 45) * 10) / 10;
            return diff + ' menit (~' + jp + ' JP)';
        },

        isAgamaName(label) {
            return /(agama|budi\s*pekerti|katolik|protestan|kristen|islam|hindu|buddha|budha|konghucu|\bpai\b|\bpak\b|\bpah\b|\bpab\b)/i.test(String(label || ''));
        },

        get isCurrentMapelAgama() {
            const label = this.selectedLabel('mapel', '');
            return this.isAgamaName(label);
        },

        isActivePreset(m, s) {
            return this.form.jam_mulai === m && this.form.jam_selesai === s;
        },

        advanceToNextPreset() {
            const idx = slotPresets.findIndex((p) => p.mulai === this.form.jam_mulai && p.selesai === this.form.jam_selesai);
            if (idx >= 0 && idx + 1 < slotPresets.length) {
                this.form.jam_mulai = slotPresets[idx + 1].mulai;
                this.form.jam_selesai = slotPresets[idx + 1].selesai;
                return slotPresets[idx + 1].label;
            }
            // Fallback: advance day to next school day and reset to JP 1-2
            const dIdx = hariList.indexOf(this.form.hari);
            if (dIdx >= 0 && dIdx + 1 < hariList.length) {
                this.form.hari = hariList[dIdx + 1];
                if (slotPresets[1]) {
                    this.form.jam_mulai = slotPresets[1].mulai;
                    this.form.jam_selesai = slotPresets[1].selesai;
                }
                return this.form.hari + ' ' + this.form.jam_mulai + '–' + this.form.jam_selesai;
            }
            return '';
        },

        initClocks() {
            this.$nextTick(() => {
                if (typeof window.__initClockPickers === 'function') window.__initClockPickers(this.$el);
            });
        },

        openCreate(hariOverride) {
            this.editId = null;
            this.ddOpen = '';
            this.quickPlotOpen = false;
            this.formError = '';
            this.formSuccess = '';
            this.autoFillHint = '';
            this.conflictStatus = '';
            this.conflictMessage = '';
            this.savedCount = 0;
            this.form = {
                kelas_id: defaultKelas,
                mata_pelajaran_id: defaultMapel,
                gtk_id: defaultGtk,
                hari: hariOverride || defaultHari,
                jam_mulai: '07:15',
                jam_selesai: '08:45',
                ruangan: ''
            };
            this.formModal = true;
            this.initClocks();
            this.checkLiveConflict();
        },

        openEdit(ds) {
            this.editId = ds.id;
            this.ddOpen = '';
            this.quickPlotOpen = false;
            this.formError = '';
            this.formSuccess = '';
            this.autoFillHint = '';
            this.conflictStatus = '';
            this.conflictMessage = '';
            this.form = {
                kelas_id: ds.kelas || ds._kelas_id || '',
                mata_pelajaran_id: ds.mapel || ds._mapel_id || '',
                gtk_id: ds.gtk || ds._gtk_id || '',
                hari: ds.hari || ds._hari || 'Senin',
                jam_mulai: ds.mulai || ds._jam_mulai || '07:15',
                jam_selesai: ds.selesai || ds._jam_selesai || '08:45',
                ruangan: ds.ruangan ?? ds._ruangan ?? ''
            };
            this.formModal = true;
            this.initClocks();
            this.checkLiveConflict();
        },

        openDuplicate(ds) {
            const srcHari = ds.hari || ds._hari || 'Senin';
            const dIdx = hariList.indexOf(srcHari);
            const nextHari = (dIdx >= 0 && dIdx + 1 < hariList.length) ? hariList[dIdx + 1] : hariList[0];

            this.editId = null;
            this.ddOpen = '';
            this.quickPlotOpen = false;
            this.formError = '';
            this.formSuccess = '';
            this.autoFillHint = 'Mode Duplikat: Hari otomatis digeser ke ' + nextHari + ' agar siap disimpan.';
            this.conflictStatus = '';
            this.conflictMessage = '';
            this.form = {
                kelas_id: ds.kelas || ds._kelas_id || '',
                mata_pelajaran_id: ds.mapel || ds._mapel_id || '',
                gtk_id: ds.gtk || ds._gtk_id || '',
                hari: nextHari,
                jam_mulai: ds.mulai || ds._jam_mulai || '07:15',
                jam_selesai: ds.selesai || ds._jam_selesai || '08:45',
                ruangan: ds.ruangan ?? ds._ruangan ?? ''
            };
            this.formModal = true;
            this.initClocks();
            this.checkLiveConflict();
        },

        handleTableAction(detail) {
            if (!detail || !detail.row) return;
            const row = detail.row;
            if (detail.action === 'edit') {
                this.openEdit(row);
            } else if (detail.action === 'duplicate') {
                this.openDuplicate(row);
            } else if (detail.action === 'delete') {
                window.dispatchEvent(new CustomEvent('open-confirm-modal', {
                    detail: {
                        action: deleteBase + '/' + row.id,
                        method: 'DELETE',
                        title: 'Hapus Jadwal Pelajaran',
                        message: 'Yakin ingin menghapus jadwal ' + (row.mapel || '') + ' (' + (row.kelas || '') + ', ' + (row.hari || '') + ' ' + (row.waktu || '') + ')?',
                        variant: 'destructive',
                        confirmText: 'Ya, Hapus',
                        cancelText: 'Batal'
                    }
                }));
            }
        },

        applyPreset(m, s) {
            this.form.jam_mulai = m;
            this.form.jam_selesai = s;
            this.checkLiveConflict();
        },

        async checkLiveConflict() {
            if (!this.form.kelas_id || !this.form.mata_pelajaran_id || !this.form.gtk_id || !this.form.jam_mulai || !this.form.jam_selesai) {
                this.conflictStatus = '';
                this.conflictMessage = '';
                return;
            }
            try {
                const body = new FormData();
                body.append('_token', this.csrf());
                Object.entries(this.form).forEach(([k, v]) => body.append(k, v || ''));
                if (this.editId) body.append('ignore_id', this.editId);
                const res = await fetch(checkUrl, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() }, body });
                const d = await res.json();
                this.conflictStatus = d.status || '';
                this.conflictMessage = d.message || '';
            } catch (_) {}
        },

        async submitForm(mode = 'close') {
            if (!this.form.kelas_id || !this.form.mata_pelajaran_id || !this.form.gtk_id) {
                this.formError = 'Kelas, Mata Pelajaran, dan Guru Pengampu wajib dipilih.';
                return;
            }
            this.saving = true;
            this.formError = '';
            this.formSuccess = '';
            try {
                const body = new FormData();
                body.append('_token', this.csrf());
                Object.entries(this.form).forEach(([k, v]) => body.append(k, v || ''));
                const url = this.editId ? (updateBase + '/' + this.editId) : storeUrl;
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': this.csrf() },
                    body
                });
                const d = await res.json();
                if (!res.ok || d.status !== 'ok') {
                    this.formError = d.message || 'Gagal menyimpan jadwal.';
                } else {
                    this.hasMutated = true;
                    if (!this.editId && mode === 'same_slot_agama') {
                        this.savedCount++;
                        const slotInfo = this.form.hari + ' ' + this.form.jam_mulai + '–' + this.form.jam_selesai;
                        this.form.mata_pelajaran_id = '';
                        this.form.gtk_id = '';
                        this.autoFillHint = 'Pilih agama & guru berbeda untuk jam paralel yang sama (' + slotInfo + ').';
                        this.formSuccess = 'Tersimpan (' + this.savedCount + ' jadwal)! Jam tetap di ' + slotInfo + ' untuk input Agama paralel lainnya.';
                        this.checkLiveConflict();
                    } else if (!this.editId && (mode === 'next_slot' || mode === true)) {
                        this.savedCount++;
                        const nextLabel = this.advanceToNextPreset();
                        this.form.mata_pelajaran_id = '';
                        this.form.gtk_id = '';
                        this.autoFillHint = '';
                        this.formSuccess = 'Tersimpan (' + this.savedCount + ' jadwal)! ' + (nextLabel ? 'Slot otomatis lanjut ke ' + nextLabel + '.' : 'Silakan pilih slot berikutnya.');
                        this.checkLiveConflict();
                    } else {
                        this.formModal = false;
                        window.location.reload();
                    }
                }
            } catch (_) {
                this.formError = 'Kesalahan jaringan saat menyimpan jadwal.';
            }
            this.saving = false;
        }
    };
};
</script>
@endsection
