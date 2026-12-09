@props([
    'columns' => null,
    'rows' => null,
    'idKey' => 'id',
    'titleKey' => 'nama',
    'subtitleKey' => 'kode',
    'statusKey' => 'status',
    'highlightKey' => 'ringkasan',
    'avatarKey' => null,
    'avatarTextKey' => null,
    'filterOptions' => null,
    'secondaryFilterKey' => null,
    'secondaryFilterLabel' => 'Kategori',
    'secondaryFilterOptions' => null,
    'actions' => [],
    'searchPlaceholder' => 'Cari data, kode, atau keterangan...',
    'perPage' => 15,
    'selectable' => false,
    'secondaryLayout' => 'stack',
    'stickyTopClass' => 'top-[58px] sm:top-[66px]',
    'emptyText' => 'Tidak ada data yang cocok dengan pencarian atau filter.',
])

@php
    $uid = 'rdt-' . \Illuminate\Support\Str::random(8);

    // Default modular columns (Prinsip 2: Prioritas Kolom — primary vs secondary)
    $defaultColumns = [
        ['key' => 'nama', 'label' => 'Identitas / Item', 'priority' => 'primary'],
        ['key' => 'status', 'label' => 'Status', 'priority' => 'primary', 'align' => 'center'],
        ['key' => 'ringkasan', 'label' => 'Ringkasan', 'priority' => 'primary', 'align' => 'end'],
        ['key' => 'tanggal', 'label' => 'Tanggal', 'priority' => 'secondary'],
        ['key' => 'kategori', 'label' => 'Kategori', 'priority' => 'secondary'],
        ['key' => 'penanggung_jawab', 'label' => 'Penanggung Jawab', 'priority' => 'secondary'],
        ['key' => 'keterangan', 'label' => 'Keterangan', 'priority' => 'secondary'],
    ];

    // Default dummy rows umum yang mudah diganti dengan data dari controller/API mana pun
    $defaultRows = [
        [
            'id' => 'DATA-001',
            'kode' => 'PK-01',
            'nama' => 'Pembagian Tugas Mengajar Guru',
            'status' => 'Aktif',
            'ringkasan' => '24 JP / Mgg',
            'tanggal' => '02 Des 2026',
            'kategori' => 'Standar Isi',
            'penanggung_jawab' => 'Wakasek Kurikulum',
            'keterangan' => 'Tersusunnya beban mengajar guru sesuai ketentuan kurikulum merdeka.',
        ],
        [
            'id' => 'DATA-002',
            'kode' => 'PK-02',
            'nama' => 'Verifikasi Perangkat Pembelajaran',
            'status' => 'Pending',
            'ringkasan' => '18 Berkas',
            'tanggal' => '01 Des 2026',
            'kategori' => 'Standar Proses',
            'penanggung_jawab' => 'Tim Kurikulum',
            'keterangan' => 'Pemeriksaan modul ajar, ATP, dan prota/promes seluruh mata pelajaran.',
        ],
        [
            'id' => 'DATA-003',
            'kode' => 'PK-03',
            'nama' => 'Penyusunan Jadwal Asesmen Sumatif',
            'status' => 'Selesai',
            'ringkasan' => '12 Rombel',
            'tanggal' => '29 Nov 2026',
            'kategori' => 'Standar Penilaian',
            'penanggung_jawab' => 'Panitia Ujian',
            'keterangan' => 'Jadwal pelaksanaan ujian akhir semester ganjil kelas X, XI, dan XII.',
        ],
        [
            'id' => 'DATA-004',
            'kode' => 'PK-04',
            'nama' => 'Sinkronisasi Data Rombel & Dapodik',
            'status' => 'Aktif',
            'ringkasan' => '100% Sinkron',
            'tanggal' => '28 Nov 2026',
            'kategori' => 'Standar Pengelolaan',
            'penanggung_jawab' => 'Operator & Tata Usaha',
            'keterangan' => 'Pemutakhiran data peserta didik dan GTK secara berkala.',
        ],
        [
            'id' => 'DATA-005',
            'kode' => 'PK-05',
            'nama' => 'Evaluasi Program Remedial & Pengayaan',
            'status' => 'Ditolak',
            'ringkasan' => 'Perlu Revisi',
            'tanggal' => '25 Nov 2026',
            'kategori' => 'Standar Penilaian',
            'penanggung_jawab' => 'Koordinator Mapel',
            'keterangan' => 'Perlu penyesuaian format laporan hasil belajar peserta didik.',
        ],
    ];

    $colList = is_array($columns) && count($columns) > 0 ? array_values($columns) : $defaultColumns;
    $rowList = is_iterable($rows) && $rows !== null
        ? collect($rows)->map(fn ($r) => is_array($r) ? $r : (array) $r)->values()->all()
        : $defaultRows;

    $primaryCols = array_values(array_filter($colList, fn ($c) => ($c['priority'] ?? 'secondary') === 'primary'));
    $secondaryCols = array_values(array_filter($colList, fn ($c) => ($c['priority'] ?? 'secondary') !== 'primary'));

    // Secondary detail fallback: if all columns are primary, show non-title/status/highlight cols in accordion
    if (count($secondaryCols) === 0) {
        $secondaryCols = array_values(array_filter($colList, fn ($c) => !in_array($c['key'] ?? '', [$titleKey, $statusKey, $highlightKey], true)));
    }

    $computedFilters = is_array($filterOptions) && count($filterOptions) > 0
        ? array_values($filterOptions)
        : array_values(array_unique(array_filter(array_map(fn ($r) => (string) ($r[$statusKey] ?? ''), $rowList))));

    $computedSecondaryFilters = [];
    if ($secondaryFilterKey) {
        $computedSecondaryFilters = is_array($secondaryFilterOptions) && count($secondaryFilterOptions) > 0
            ? array_values($secondaryFilterOptions)
            : array_values(array_unique(array_filter(array_map(fn ($r) => (string) ($r[$secondaryFilterKey] ?? ''), $rowList))));
    }

    $actionList = is_array($actions) ? array_values($actions) : [];
    $hasActions = count($actionList) > 0;
    $desktopColSpan = count($colList) + ($hasActions ? 1 : 0);

    $rdtPayload = [
        'rows' => $rowList,
        'columns' => $colList,
        'secondaryCols' => $secondaryCols,
        'filterOptions' => $computedFilters,
        'secondaryFilterKey' => $secondaryFilterKey,
        'secondaryFilterOptions' => $computedSecondaryFilters,
        'idKey' => $idKey,
        'titleKey' => $titleKey,
        'subtitleKey' => $subtitleKey,
        'statusKey' => $statusKey,
        'highlightKey' => $highlightKey,
        'avatarKey' => $avatarKey,
        'avatarTextKey' => $avatarTextKey,
        'perPage' => max(1, (int) $perPage),
    ];
@endphp

@once
<script>
window.__responsiveDataTable = function (scriptId) {
    let cfg = {};
    try {
        const el = document.getElementById(scriptId);
        cfg = el ? JSON.parse(el.textContent || '{}') : {};
    } catch (_) {
        cfg = {};
    }

    return {
        rows: cfg.rows || [],
        columns: cfg.columns || [],
        secondaryCols: cfg.secondaryCols || [],
        filterOptions: cfg.filterOptions || [],
        secondaryFilterKey: cfg.secondaryFilterKey || null,
        secondaryFilterOptions: cfg.secondaryFilterOptions || [],
        idKey: cfg.idKey || 'id',
        titleKey: cfg.titleKey || 'nama',
        subtitleKey: cfg.subtitleKey || 'kode',
        statusKey: cfg.statusKey || 'status',
        highlightKey: cfg.highlightKey || 'ringkasan',
        avatarKey: cfg.avatarKey || null,
        avatarTextKey: cfg.avatarTextKey || null,
        search: '',
        activeFilter: 'Semua',
        activeSecondaryFilter: 'Semua',
        filterOpen: false,
        expandedIds: [],
        selectedIds: [],
        page: 1,
        perPage: cfg.perPage || 15,

        rowId(row, idx) {
            return String(row[this.idKey] ?? idx);
        },

        get hasActiveFilters() {
            return this.activeFilter !== 'Semua'
                || this.activeSecondaryFilter !== 'Semua'
                || this.search.trim().length > 0;
        },

        get activeFilterCount() {
            let n = 0;
            if (this.activeFilter !== 'Semua') n++;
            if (this.activeSecondaryFilter !== 'Semua') n++;
            return n;
        },

        get filteredRows() {
            const q = this.search.trim().toLowerCase();
            return this.rows.filter((row) => {
                const stVal = String(row[this.statusKey] ?? '');
                const matchFilter = this.activeFilter === 'Semua'
                    || stVal === this.activeFilter
                    || (this.activeFilter === 'Perlu Perhatian (< KKM)' && Boolean(row._has_below_kkm))
                    || (this.activeFilter === 'Ada Konflik' && Boolean(row._has_conflict));
                if (!matchFilter) return false;

                if (this.secondaryFilterKey && this.activeSecondaryFilter !== 'Semua') {
                    const secVal = String(row[this.secondaryFilterKey] ?? '');
                    if (secVal !== this.activeSecondaryFilter) return false;
                }

                if (!q) return true;
                return Object.entries(row).some(([k, val]) => !k.startsWith('_') && String(val ?? '').toLowerCase().includes(q));
            });
        },

        get totalPages() {
            return Math.max(1, Math.ceil(this.filteredRows.length / this.perPage));
        },

        get paginatedRows() {
            if (this.page > this.totalPages) this.page = this.totalPages;
            const start = (this.page - 1) * this.perPage;
            return this.filteredRows.slice(start, start + this.perPage);
        },

        countFilter(opt) {
            const base = (this.secondaryFilterKey && this.activeSecondaryFilter !== 'Semua')
                ? this.rows.filter((r) => String(r[this.secondaryFilterKey] ?? '') === this.activeSecondaryFilter)
                : this.rows;
            if (opt === 'Semua') return base.length;
            if (opt === 'Perlu Perhatian (< KKM)') return base.filter((r) => Boolean(r._has_below_kkm)).length;
            if (opt === 'Ada Konflik') return base.filter((r) => Boolean(r._has_conflict)).length;
            return base.filter((r) => String(r[this.statusKey] ?? '') === opt).length;
        },

        countSecondaryFilter(opt) {
            if (!this.secondaryFilterKey) return 0;
            if (opt === 'Semua') return this.rows.length;
            return this.rows.filter((r) => String(r[this.secondaryFilterKey] ?? '') === opt).length;
        },

        visibleSecondaryCols(row) {
            return this.secondaryCols.filter((col) => {
                if (!col.hideEmpty) return true;
                const val = String(row[col.key] ?? '').trim();
                return val !== '' && val !== '-';
            });
        },

        toggleExpand(id) {
            this.expandedIds = this.expandedIds.includes(id)
                ? this.expandedIds.filter((i) => i !== id)
                : [...this.expandedIds, id];
        },

        isExpanded(id) {
            return this.expandedIds.includes(id);
        },

        get allPageExpanded() {
            const pageIds = this.paginatedRows.map((r, i) => this.rowId(r, i));
            return pageIds.length > 0 && pageIds.every((id) => this.expandedIds.includes(id));
        },

        toggleExpandAllPage() {
            const pageIds = this.paginatedRows.map((r, i) => this.rowId(r, i));
            if (this.allPageExpanded) {
                this.expandedIds = this.expandedIds.filter((id) => !pageIds.includes(id));
            } else {
                this.expandedIds = Array.from(new Set([...this.expandedIds, ...pageIds]));
            }
        },

        toggleSelect(id) {
            this.selectedIds = this.selectedIds.includes(id)
                ? this.selectedIds.filter((i) => i !== id)
                : [...this.selectedIds, id];
        },

        toggleSelectAll() {
            const pageIds = this.paginatedRows.map((r, i) => this.rowId(r, i));
            const allSelected = pageIds.length > 0 && pageIds.every((id) => this.selectedIds.includes(id));
            this.selectedIds = allSelected
                ? this.selectedIds.filter((id) => !pageIds.includes(id))
                : Array.from(new Set([...this.selectedIds, ...pageIds]));
        },

        get allPageSelected() {
            const pageIds = this.paginatedRows.map((r, i) => this.rowId(r, i));
            return pageIds.length > 0 && pageIds.every((id) => this.selectedIds.includes(id));
        },

        avatarText(row) {
            if (this.avatarTextKey && row[this.avatarTextKey]) {
                return String(row[this.avatarTextKey]).slice(0, 5);
            }
            return this.initials(row[this.titleKey]);
        },

        initials(text) {
            return String(text || '?').trim().split(/\s+/).slice(0, 2).map((w) => w[0] || '').join('').toUpperCase();
        },

        isBelowThreshold(col, val) {
            if (!col || col.dangerBelow === undefined || col.dangerBelow === null) return false;
            const num = parseFloat(String(val ?? '').replace(',', '.'));
            return !Number.isNaN(num) && num > 0 && num < Number(col.dangerBelow);
        },

        rowSurfaceClass(row) {
            if (row._row_tone === 'error' || row._has_conflict) {
                return 'bg-error-50/50 hover:bg-error-50/80 dark:bg-error-500/[0.08] dark:hover:bg-error-500/[0.12]';
            }
            if (row._row_tone === 'warning') {
                return 'bg-warning-50/40 hover:bg-warning-50/70 dark:bg-warning-500/[0.06] dark:hover:bg-warning-500/[0.1]';
            }
            return 'hover:bg-gray-50/70 dark:hover:bg-white/[0.02]';
        },

        stickyCellBgClass(row) {
            if (row._row_tone === 'error' || row._has_conflict) {
                return 'bg-error-50 group-hover:bg-error-50 dark:bg-gray-900 dark:group-hover:bg-gray-800';
            }
            return 'bg-white group-hover:bg-gray-50 dark:bg-gray-900 dark:group-hover:bg-gray-800/95';
        },

        mobileCardClass(row, id) {
            const expanded = this.isExpanded(id);
            if (row._row_tone === 'error' || row._has_conflict) {
                return expanded
                    ? 'border-error-400 bg-error-50/40 dark:border-error-500/60 dark:bg-error-500/[0.09]'
                    : 'border-error-200 bg-error-50/25 dark:border-error-500/35 dark:bg-error-500/[0.06]';
            }
            return expanded
                ? 'border-brand-300 bg-white dark:border-brand-500/45 dark:bg-white/[0.04]'
                : 'border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]';
        },

        cellToneClass(col, val) {
            if (this.isBelowThreshold(col, val)) {
                return 'text-error-600 dark:text-error-400 font-bold bg-error-50/50 dark:bg-error-500/10';
            }
            const s = String(val ?? '').trim().toUpperCase();
            if (col && col.attendanceTone) {
                if (s === 'H' || s === 'HADIR') return 'text-success-600 dark:text-success-400 font-bold';
                if (s === 'A' || s === 'ALPA' || s === 'ALPHA') return 'text-error-600 dark:text-error-400 font-bold';
                if (s === 'S' || s === 'SAKIT' || s === 'I' || s === 'IZIN') return 'text-warning-600 dark:text-warning-400 font-bold';
            }
            if (col && col.mono) {
                return 'font-mono';
            }
            return '';
        },

        badgeClass(val) {
            const v = String(val || '').toLowerCase();
            if (v === '-' || v === '') {
                return 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400';
            }
            if (['paralel agama'].some((k) => v.includes(k))) {
                return 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300';
            }
            if (['aktif', 'bersih', 'aman', 'selesai', 'lulus', 'disetujui', 'approved', 'dikirim', 'hadir penuh', 'sudah cek', 'a (sangat baik)', 'b (baik)'].some((k) => v.includes(k))) {
                return 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400';
            }
            if (['bentrok', 'duplikat', 'konflik', 'bolos', 'alpa', 'alpha', 'batal', 'ditolak', 'tidak lulus', 'gagal', 'nonaktif', 'd (perlu bimbingan)'].some((k) => v.includes(k))) {
                return 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400';
            }
            if (['perlu geser', 'tanpa ruang', 'pending', 'menunggu', 'draft', 'ditunda', 'izin', 'sakit', 'proses', 'parsial', 'lupa', 'belum', 'c (cukup)'].some((k) => v.includes(k))) {
                return 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300';
            }
            if (v.includes('hadir')) {
                return 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300';
            }
            return 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300';
        },

        setFilter(opt) {
            this.activeFilter = opt;
            this.page = 1;
        },

        setSecondaryFilter(opt) {
            this.activeSecondaryFilter = opt;
            this.page = 1;
        },

        resetAllFilters() {
            this.activeFilter = 'Semua';
            this.activeSecondaryFilter = 'Semua';
            this.search = '';
            this.page = 1;
        }
    };
};
</script>
@endonce

<script id="{{ $uid }}" type="application/json">@json($rdtPayload)</script>

<div x-data="window.__responsiveDataTable('{{ $uid }}')" class="space-y-4">
    {{-- Prinsip 5: Sticky Thumb-Friendly Search & Filter Bar (seluruh touch target >= 44px / h-11) --}}
    <div class="sticky {{ $stickyTopClass }} z-20 rounded-2xl border border-gray-200 bg-white/95 p-3 shadow-theme-sm backdrop-blur-sm dark:border-gray-800 dark:bg-gray-900/95 sm:p-4">
        <div class="flex items-center gap-2.5">
            <div class="relative flex-1 min-w-0">
                <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3.5 text-gray-400">
                    <x-svg.search class="size-4" />
                </span>
                <input
                    type="search"
                    x-model="search"
                    @input="page = 1"
                    placeholder="{{ $searchPlaceholder }}"
                    aria-label="{{ $searchPlaceholder }}"
                    class="h-11 w-full rounded-xl border border-gray-200 bg-gray-50/70 ps-10 pe-11 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white/90 dark:placeholder:text-gray-500"
                />
                <button
                    type="button"
                    x-show="search.length > 0"
                    x-cloak
                    @click="search = ''; page = 1"
                    aria-label="Hapus pencarian"
                    class="absolute inset-y-0 end-0 flex h-11 min-w-11 items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer"
                >
                    <x-svg.x class="size-4" />
                </button>
            </div>

            <button
                type="button"
                @click="filterOpen = !filterOpen"
                :aria-expanded="filterOpen"
                class="inline-flex h-11 min-w-11 shrink-0 items-center justify-center gap-2 rounded-xl border px-3.5 text-xs font-semibold transition cursor-pointer"
                :class="activeFilterCount > 0 || filterOpen
                    ? 'border-brand-500 bg-brand-50 text-brand-700 dark:border-brand-400 dark:bg-brand-500/15 dark:text-brand-300'
                    : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
            >
                <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 0 1 1-1h16a1 1 0 0 1 1 1v2.586a1 1 0 0 1-.293.707l-6.414 6.414a1 1 0 0 0-.293.707V17l-4 4v-6.586a1 1 0 0 0-.293-.707L3.293 7.293A1 1 0 0 1 3 6.586V4Z" />
                </svg>
                <span class="hidden sm:inline">Filter</span>
                <span x-show="activeFilterCount > 0" x-cloak class="inline-flex size-5 items-center justify-center rounded-full bg-brand-500 text-[10px] font-bold text-white" x-text="activeFilterCount"></span>
            </button>
        </div>

        {{-- Optional Secondary Quick Filter Pills (e.g. Hari: Senin–Jumat) --}}
        <template x-if="secondaryFilterKey && secondaryFilterOptions.length > 0">
            <div class="mt-2.5 flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
                <span class="shrink-0 text-[11px] font-semibold text-gray-500 dark:text-gray-400 pe-1">{{ $secondaryFilterLabel }}:</span>
                <template x-for="opt in ['Semua', ...secondaryFilterOptions]" :key="'sec-' + opt">
                    <button
                        type="button"
                        @click="setSecondaryFilter(opt)"
                        class="inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition cursor-pointer"
                        :class="activeSecondaryFilter === opt
                            ? 'border-brand-500 bg-brand-500 text-white shadow-theme-xs'
                            : 'border-gray-200 bg-gray-50/70 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                    >
                        <span x-text="opt"></span>
                        <span
                            class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                            :class="activeSecondaryFilter === opt ? 'bg-white/20 text-white' : 'bg-gray-200/70 text-gray-600 dark:bg-gray-700 dark:text-gray-300'"
                            x-text="countSecondaryFilter(opt)"
                        ></span>
                    </button>
                </template>
            </div>
        </template>

        {{-- Expandable Status Filter Drawer --}}
        <div
            x-show="filterOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3 dark:border-gray-800"
        >
            <template x-for="opt in ['Semua', ...filterOptions]" :key="opt">
                <button
                    type="button"
                    @click="setFilter(opt)"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border px-3.5 text-xs font-semibold transition cursor-pointer"
                    :class="activeFilter === opt
                        ? 'border-brand-500 bg-brand-500 text-white shadow-theme-xs'
                        : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'"
                >
                    <span x-text="opt"></span>
                    <span
                        class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                        :class="activeFilter === opt ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300'"
                        x-text="countFilter(opt)"
                    ></span>
                </button>
            </template>

            <button
                type="button"
                x-show="hasActiveFilters"
                x-cloak
                @click="resetAllFilters()"
                class="ms-auto inline-flex min-h-11 items-center px-3 text-xs font-semibold text-error-600 hover:text-error-700 dark:text-error-400 cursor-pointer"
            >
                Reset Filter
            </button>
        </div>

        {{-- Result Summary + Mobile Accordion Toggle All --}}
        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-500 dark:text-gray-400">
            <div class="flex flex-wrap items-center gap-2">
                <span>
                    Menampilkan <strong class="text-gray-800 dark:text-white" x-text="paginatedRows.length"></strong>
                    dari <strong class="text-gray-800 dark:text-white" x-text="filteredRows.length"></strong> data
                </span>
                @if($selectable)
                    <span x-show="selectedIds.length > 0" x-cloak class="font-semibold text-brand-600 dark:text-brand-400">
                        &bull; <span x-text="selectedIds.length"></span> dipilih
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    x-show="paginatedRows.length > 0"
                    @click="toggleExpandAllPage()"
                    class="md:hidden inline-flex min-h-11 items-center gap-1 rounded-lg px-2.5 text-xs font-semibold text-brand-600 hover:bg-brand-50 dark:text-brand-400 dark:hover:bg-brand-500/10 cursor-pointer"
                >
                    <span x-text="allPageExpanded ? 'Tutup Semua Detail' : 'Buka Semua Detail'"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Prinsip 1 & 2: Desktop Table (Scroll Horizontal + Kolom Utama Sticky + Prioritas Kolom) --}}
    <div class="hidden md:block overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="overflow-x-auto custom-scrollbar">
            <table data-no-responsive class="w-full min-w-[780px] border-collapse text-start text-sm">
                <thead>
                    <tr class="border-b border-gray-200 bg-gray-50/90 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-900/90 dark:text-gray-400">
                        <th class="sticky start-0 z-10 min-w-[240px] max-w-[300px] border-e border-gray-200 bg-gray-50 px-4 py-3.5 text-start shadow-[2px_0_8px_-2px_rgba(0,0,0,0.06)] dark:border-gray-800 dark:bg-gray-900">
                            <div class="flex items-center gap-3">
                                @if($selectable)
                                    <label class="inline-flex size-11 -ms-2 items-center justify-center cursor-pointer">
                                        <input type="checkbox" :checked="allPageSelected" @change="toggleSelectAll()"
                                            aria-label="Pilih semua data pada halaman ini"
                                            class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-800" />
                                    </label>
                                @endif
                                <span>{{ $primaryCols[0]['label'] ?? 'Identitas' }}</span>
                            </div>
                        </th>
                        @foreach($colList as $col)
                            @if(($col['key'] ?? '') !== $titleKey)
                                <th class="px-3.5 py-3.5 whitespace-nowrap {{ ($col['align'] ?? 'start') === 'end' ? 'text-end' : (($col['align'] ?? 'start') === 'center' ? 'text-center' : 'text-start') }}"
                                    @if(!empty($col['title']) || !empty($col['shortLabel'])) title="{{ $col['title'] ?? $col['label'] }}" @endif>
                                    {{ $col['shortLabel'] ?? $col['label'] }}
                                </th>
                            @endif
                        @endforeach
                        @if($hasActions)
                            <th class="px-4 py-3.5 text-end whitespace-nowrap">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    <template x-for="(row, idx) in paginatedRows" :key="rowId(row, idx)">
                        <tr class="group transition" :class="rowSurfaceClass(row)">
                            {{-- Prinsip 1: Kolom Identitas Utama Sticky saat gulir horizontal --}}
                            <td class="sticky start-0 z-10 border-e border-gray-100 px-4 py-3 shadow-[2px_0_8px_-2px_rgba(0,0,0,0.05)] transition dark:border-gray-800"
                                :class="stickyCellBgClass(row)">
                                <div class="flex items-center gap-3">
                                    @if($selectable)
                                        <label class="inline-flex size-11 -ms-2 shrink-0 items-center justify-center cursor-pointer">
                                            <input type="checkbox" :checked="selectedIds.includes(rowId(row, idx))" @change="toggleSelect(rowId(row, idx))"
                                                :aria-label="'Pilih ' + (row[titleKey] || rowId(row, idx))"
                                                class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-800" />
                                        </label>
                                    @endif
                                    <div class="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-brand-50 text-[11px] font-bold text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                                        <template x-if="avatarKey && row[avatarKey]">
                                            <img :src="row[avatarKey]" :alt="row[titleKey] || ''" class="size-full object-cover" />
                                        </template>
                                        <template x-if="!avatarKey || !row[avatarKey]">
                                            <span x-text="avatarText(row)"></span>
                                        </template>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="truncate font-semibold text-gray-900 dark:text-white/90" x-text="row[titleKey] ?? '-'"></div>
                                        <div x-show="subtitleKey && row[subtitleKey]" class="truncate font-mono text-xs text-gray-500 dark:text-gray-400" x-text="row[subtitleKey]"></div>
                                    </div>
                                </div>
                            </td>

                            @foreach($colList as $cIdx => $col)
                                @if(($col['key'] ?? '') !== $titleKey)
                                    @php
                                        $ck = $col['key'];
                                        $align = $col['align'] ?? 'start';
                                        $isBadgeCol = !empty($col['badge']);
                                    @endphp
                                    <td class="px-3.5 py-3 text-xs {{ $align === 'end' ? 'text-end font-semibold text-gray-900 dark:text-white/90 whitespace-nowrap' : ($align === 'center' ? 'text-center whitespace-nowrap' : 'text-start text-gray-600 dark:text-gray-300') }}"
                                        :class="cellToneClass(columns[{{ $cIdx }}], row['{{ $ck }}'])">
                                        @if($ck === $statusKey || $isBadgeCol)
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold"
                                                  :class="badgeClass(row['{{ $ck }}'])"
                                                  x-text="row['{{ $ck }}'] ?? '-'"></span>
                                        @elseif($ck === $highlightKey)
                                            <span class="font-bold text-brand-600 dark:text-brand-400" x-text="row['{{ $ck }}'] ?? '-'"></span>
                                        @else
                                            <span x-text="row['{{ $ck }}'] ?? '-'"></span>
                                        @endif
                                    </td>
                                @endif
                            @endforeach

                            @if($hasActions)
                                <td class="px-4 py-2.5 text-end whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @foreach($actionList as $act)
                                            @php
                                                $actColor = $act['color'] ?? 'neutral';
                                                $actCls = match ($actColor) {
                                                    'brand' => 'border-brand-200 bg-brand-50/70 text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300',
                                                    'error' => 'border-error-200 bg-white text-error-600 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-900 dark:text-error-400 dark:hover:bg-error-500/10',
                                                    'success' => 'border-success-200 bg-success-50/70 text-success-700 hover:bg-success-100 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-300',
                                                    'warning' => 'border-warning-200 bg-warning-50/70 text-warning-700 hover:bg-warning-100 dark:border-warning-500/30 dark:bg-warning-500/15 dark:text-warning-300',
                                                    default => 'border-gray-200 bg-white text-gray-600 hover:border-brand-400 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300',
                                                };
                                                $actIcon = $act['icon'] ?? '';
                                            @endphp
                                            <button
                                                type="button"
                                                @click="$dispatch('rdt-action', { action: @js($act['name']), row })"
                                                title="{{ $act['label'] }}"
                                                aria-label="{{ $act['label'] }}"
                                                class="inline-flex min-h-11 min-w-11 items-center justify-center gap-1.5 rounded-xl border px-2.5 text-xs font-semibold transition cursor-pointer {{ $actCls }}"
                                            >
                                                @if($actIcon === 'edit')
                                                    <x-svg.edit class="size-4 shrink-0" />
                                                @elseif($actIcon === 'copy')
                                                    <x-svg.copy class="size-4 shrink-0" />
                                                @elseif($actIcon === 'trash')
                                                    <x-svg.trash class="size-4 shrink-0" />
                                                @elseif($actIcon === 'eye')
                                                    <x-svg.eye class="size-4 shrink-0" />
                                                @elseif($actIcon === 'plus')
                                                    <x-svg.plus class="size-4 shrink-0" />
                                                @else
                                                    <span>{{ $act['label'] }}</span>
                                                @endif
                                                @if(!empty($act['showLabel']))
                                                    <span>{{ $act['label'] }}</span>
                                                @endif
                                            </button>
                                        @endforeach
                                    </div>
                                </td>
                            @endif
                        </tr>
                    </template>

                    <tr x-show="paginatedRows.length === 0" x-cloak>
                        <td colspan="{{ $desktopColSpan }}" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                            {{ $emptyText }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    {{-- Prinsip 3 & 4: Mobile Card Stack (0px geser samping, tanpa header tabel) + Accordion Expand Detail --}}
    <div class="space-y-3 md:hidden">
        <template x-for="(row, idx) in paginatedRows" :key="rowId(row, idx)">
            <article class="overflow-hidden rounded-2xl border shadow-theme-xs transition"
                     :class="mobileCardClass(row, rowId(row, idx))">
                <div class="flex items-stretch">
                    @if($selectable)
                        <label class="flex w-11 shrink-0 items-center justify-center border-e border-gray-100 dark:border-gray-800 cursor-pointer">
                            <input type="checkbox" :checked="selectedIds.includes(rowId(row, idx))" @change="toggleSelect(rowId(row, idx))"
                                :aria-label="'Pilih ' + (row[titleKey] || rowId(row, idx))"
                                class="size-4 rounded border-gray-300 text-brand-500 focus:ring-brand-500 dark:border-gray-600 dark:bg-gray-800" />
                        </label>
                    @endif

                    <button
                        type="button"
                        @click="toggleExpand(rowId(row, idx))"
                        :aria-expanded="isExpanded(rowId(row, idx))"
                        class="flex min-h-[76px] min-w-0 flex-1 items-center justify-between gap-2.5 px-3.5 py-3 text-start transition hover:bg-gray-50/70 dark:hover:bg-white/[0.02] cursor-pointer"
                    >
                        {{-- Kiri Atas: Avatar/Inisial/Kode + Judul Utama + Subjudul Singkat --}}
                        <div class="flex min-w-0 flex-1 items-center gap-3">
                            <div class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-brand-50 text-xs font-bold text-brand-600 dark:bg-brand-500/15 dark:text-brand-300">
                                <template x-if="avatarKey && row[avatarKey]">
                                    <img :src="row[avatarKey]" :alt="row[titleKey] || ''" class="size-full object-cover" />
                                </template>
                                <template x-if="!avatarKey || !row[avatarKey]">
                                    <span x-text="avatarText(row)"></span>
                                </template>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold leading-snug text-gray-900 dark:text-white/90 line-clamp-2 break-words" x-text="row[titleKey] ?? '-'"></div>
                                <div x-show="subtitleKey && row[subtitleKey]" class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400" x-text="row[subtitleKey]"></div>
                            </div>
                        </div>

                        {{-- Kanan Atas: Badge Status + Sorotan Utama + Panah Accordion --}}
                        <div class="flex shrink-0 items-center gap-1.5">
                            <div class="max-w-[120px] text-end">
                                <span x-show="row[statusKey]"
                                      class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                      :class="badgeClass(row[statusKey])"
                                      x-text="row[statusKey]"></span>
                                <div x-show="highlightKey && row[highlightKey]" class="mt-1 truncate text-xs font-bold text-brand-600 dark:text-brand-400" x-text="row[highlightKey]"></div>
                            </div>
                            <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl text-gray-400 transition-transform duration-200"
                                  :class="isExpanded(rowId(row, idx)) ? 'rotate-180 bg-brand-50 text-brand-500 dark:bg-brand-500/15' : ''">
                                <x-svg.chevron-down class="size-4" />
                            </span>
                        </div>
                    </button>
                </div>

                {{-- Prinsip 4: Detail Kolom Sekunder (Tersembunyi default, terbuka saat kartu di-tap) --}}
                <div
                    x-show="isExpanded(rowId(row, idx))"
                    x-cloak
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    class="border-t border-gray-100 bg-gray-50/75 px-3.5 py-3.5 text-xs dark:border-gray-800 dark:bg-gray-900/55"
                >
                    <dl class="{{ $secondaryLayout === 'grid' ? 'grid grid-cols-2 gap-2.5' : 'grid grid-cols-1 gap-2.5' }}">
                        <template x-for="col in visibleSecondaryCols(row)" :key="col.key">
                            <div class="{{ $secondaryLayout === 'grid' ? 'rounded-xl border border-gray-200/80 bg-white px-3 py-2.5 dark:border-gray-800 dark:bg-gray-900/70' : 'flex flex-col gap-0.5 rounded-xl bg-white/80 px-3 py-2 dark:bg-gray-900/60' }}"
                                 :class="[
                                     isBelowThreshold(col, row[col.key]) ? 'border-error-200 bg-error-50/60 dark:border-error-500/30 dark:bg-error-500/10' : '',
                                     col.fullWidth && '{{ $secondaryLayout }}' === 'grid' ? 'col-span-2' : ''
                                 ]">
                                <dt class="text-[11px] font-semibold text-gray-500 dark:text-gray-400 leading-tight" x-text="col.label"></dt>
                                <dd class="mt-0.5 font-semibold text-gray-900 dark:text-gray-100 leading-relaxed break-words"
                                    :class="cellToneClass(col, row[col.key])"
                                    x-text="row[col.key] ?? '-'"></dd>
                            </div>
                        </template>
                    </dl>

                    @if($hasActions)
                        <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-gray-200/70 pt-3 dark:border-gray-800">
                            @foreach($actionList as $act)
                                @php
                                    $actColor = $act['color'] ?? 'neutral';
                                    $actCls = match ($actColor) {
                                        'brand' => 'border-brand-200 bg-brand-50 text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300',
                                        'error' => 'border-error-200 bg-error-50/70 text-error-700 hover:bg-error-100 dark:border-error-500/30 dark:bg-error-500/15 dark:text-error-300',
                                        'success' => 'border-success-200 bg-success-50 text-success-700 hover:bg-success-100 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-300',
                                        'warning' => 'border-warning-200 bg-warning-50 text-warning-700 hover:bg-warning-100 dark:border-warning-500/30 dark:bg-warning-500/15 dark:text-warning-300',
                                        default => 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200',
                                    };
                                    $actIcon = $act['icon'] ?? '';
                                @endphp
                                <button
                                    type="button"
                                    @click="$dispatch('rdt-action', { action: @js($act['name']), row })"
                                    class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition cursor-pointer {{ $actCls }}"
                                >
                                    @if($actIcon === 'edit')
                                        <x-svg.edit class="size-4 shrink-0" />
                                    @elseif($actIcon === 'copy')
                                        <x-svg.copy class="size-4 shrink-0" />
                                    @elseif($actIcon === 'trash')
                                        <x-svg.trash class="size-4 shrink-0" />
                                    @elseif($actIcon === 'eye')
                                        <x-svg.eye class="size-4 shrink-0" />
                                    @elseif($actIcon === 'plus')
                                        <x-svg.plus class="size-4 shrink-0" />
                                    @endif
                                    <span>{{ $act['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            </article>
        </template>

        <div x-show="paginatedRows.length === 0" x-cloak class="rounded-2xl border border-gray-200 bg-white px-5 py-10 text-center text-sm text-gray-500 dark:border-gray-800 dark:bg-white/[0.03] dark:text-gray-400">
            {{ $emptyText }}
        </div>
    </div>

    {{-- Pagination (Thumb-Friendly >= 44px) --}}
    <div x-show="totalPages > 1" x-cloak class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <span class="text-xs text-gray-500 dark:text-gray-400">
            Halaman <strong class="text-gray-800 dark:text-white" x-text="page"></strong> dari <strong class="text-gray-800 dark:text-white" x-text="totalPages"></strong>
        </span>
        <div class="flex items-center gap-2">
            <button type="button" @click="if (page > 1) page--" :disabled="page <= 1"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                Sebelumnya
            </button>
            <button type="button" @click="if (page < totalPages) page++" :disabled="page >= totalPages"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-xl border border-gray-200 bg-white px-3.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                Berikutnya
            </button>
        </div>
    </div>
</div>
