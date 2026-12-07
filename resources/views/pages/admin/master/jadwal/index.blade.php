@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="window.__jadwalPage()">

    <!-- Page Header & View Toggle -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Manajemen Jadwal Pelajaran</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pengaturan jadwal KBM, deteksi bentrok kelas/guru otomatis &amp; ruang belajar
                @if($active_year) &bull; TA {{ $active_year->year }} ({{ $active_year->semester }}) @endif
            </p>
        </div>

        <!-- Mode Toggle: Plotting GTK vs Tabel vs Grid Mingguan -->
        <div class="inline-flex flex-wrap rounded-xl border border-gray-200 bg-white p-1 dark:border-gray-800 dark:bg-gray-900">
            <a href="{{ request()->fullUrlWithQuery(['view' => 'plotting']) }}"
               class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $view_mode === 'plotting' ? 'bg-brand-500 text-white shadow-theme-xs' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400' }}">
                <x-svg.users class="size-3.5" />
                <span>Atur dari GTK</span>
                @if(($unscheduledCount ?? 0) > 0)
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $view_mode === 'plotting' ? 'bg-white/20 text-white' : 'bg-warning-100 text-warning-700 dark:bg-warning-500/20 dark:text-warning-300' }}">{{ $unscheduledCount }}</span>
                @endif
            </a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'table']) }}"
               class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $view_mode === 'table' ? 'bg-brand-500 text-white shadow-theme-xs' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400' }}">
                <x-svg.list class="size-3.5" />
                <span>Tabel</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['view' => 'grid']) }}"
               class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $view_mode === 'grid' ? 'bg-brand-500 text-white shadow-theme-xs' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400' }}">
                <x-svg.calendar class="size-3.5" />
                <span>Grid Mingguan</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50/80 p-4 text-sm text-success-800 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50/80 p-4 text-sm text-error-800 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300">{{ session('error') }}</div>
    @endif

    <!-- 4 Summary Cards -->
    @php
        $summaryCards = [
            ['label' => 'Total Jadwal Tampil', 'value' => $summary['total'] ?? 0, 'hint' => 'Lihat semua jadwal', 'href' => request()->fullUrlWithQuery(['status' => null]), 'icon' => 'calendar', 'bg' => 'bg-blue-light-50 text-blue-light-600 dark:bg-blue-light-500/15 dark:text-blue-light-400'],
            ['label' => 'Jadwal Bermasalah', 'value' => $summary['conflict_total'] ?? 0, 'hint' => 'Fokus konflik', 'href' => request()->fullUrlWithQuery(['status' => 'conflict']), 'icon' => 'alert', 'bg' => 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-400'],
            ['label' => 'Guru Perlu Digeser', 'value' => $summary['teacher_conflicts'] ?? 0, 'hint' => 'Lihat bentrok guru', 'href' => request()->fullUrlWithQuery(['status' => 'teacher']), 'icon' => 'users', 'bg' => 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'],
            ['label' => 'Belum Ada Ruangan', 'value' => $summary['without_room'] ?? 0, 'hint' => 'Cek ruangan kosong', 'href' => request()->fullUrlWithQuery(['status' => 'without-room']), 'icon' => 'building', 'bg' => 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400'],
        ];
    @endphp
    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
        @foreach($summaryCards as $card)
            <a href="{{ $card['href'] }}" class="group rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs transition hover:border-brand-300 dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                        <h3 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($card['value']) }}</h3>
                        <span class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-brand-600 dark:text-brand-400 group-hover:underline">{{ $card['hint'] }}</span>
                    </div>
                    <div class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $card['bg'] }}">
                        <x-dynamic-component :component="'svg.' . $card['icon']" class="size-5" />
                    </div>
                </div>
            </a>
        @endforeach
    </div>

    <!-- Main Container -->
    <div class="w-full max-w-full rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <!-- Top Action Bar -->
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                    {{ $view_mode === 'plotting' ? 'Plotting Otomatis dari Data GTK (Atur Hari & Jam)' : ($view_mode === 'grid' ? 'Grid Jadwal Mingguan' : 'Daftar Jadwal Pelajaran') }}
                </h3>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                    @if($view_mode === 'plotting')
                        {{ $allPlottings->count() }} plotting GTK &bull; {{ $unscheduledCount }} belum ditetapkan Hari &amp; Jam
                    @else
                        Total {{ $jadwal->total() }} jadwal ditemukan
                        @if(($unscheduledCount ?? 0) > 0)
                            &bull; <a href="{{ request()->fullUrlWithQuery(['view' => 'plotting']) }}" class="font-semibold text-brand-600 hover:underline">{{ $unscheduledCount }} plotting GTK belum dijadwalkan &rarr;</a>
                        @endif
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($otherYears->isNotEmpty())
                    <button type="button" @click="copyModal = true" class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-brand-200 bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                        <span>Salin TA Lain</span>
                    </button>
                @endif
                <a href="{{ route('admin.master.jadwal.exportExcel', request()->query()) }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-success-200 bg-success-50 px-3 py-1.5 text-xs font-semibold text-success-700 hover:bg-success-100 dark:border-success-500/20 dark:bg-success-500/10 dark:text-success-300 transition">Excel</a>
                <a href="{{ route('admin.master.jadwal.exportPdf', request()->query()) }}" target="_blank" class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-error-200 bg-error-50 px-3 py-1.5 text-xs font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/20 dark:bg-error-500/10 dark:text-error-300 transition">PDF</a>
                <a href="{{ route('admin.master.jadwal.import_view') }}" class="inline-flex min-h-9 items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 transition">Import</a>
                <button type="button" @click="openCreate()" class="inline-flex min-h-9 items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-1.5 text-xs font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
                    <x-svg.plus class="size-4" />
                    <span>Tambah Jadwal</span>
                </button>
            </div>
        </div>

        <!-- Multi-Filter Form -->
        <div class="px-4 py-4 sm:px-6 border-b border-gray-100 bg-gray-50/50 dark:border-gray-800 dark:bg-gray-900/30">
            <form method="GET" class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
                <input type="hidden" name="view" value="{{ $view_mode }}">
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Kelas</label>
                    <x-ui.searchable-select name="kelas_id" size="sm" :options="$kelasList" :selected="$selected_kelas" placeholder="-- Semua Kelas --" searchPlaceholder="Cari kelas..." />
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Guru (GTK)</label>
                    <x-ui.searchable-select name="gtk_id" size="sm" :options="$gtkList" :selected="$selected_gtk" placeholder="-- Semua Guru --" searchPlaceholder="Ketik nama guru..." />
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Mata Pelajaran</label>
                    <x-ui.searchable-select name="mapel_id" size="sm" :options="$mapelList" :selected="$selected_mapel" placeholder="-- Semua Mapel --" searchPlaceholder="Ketik nama mapel..." />
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Hari</label>
                    <select name="hari" class="h-9 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                        <option value="">-- Semua Hari --</option>
                        @foreach($hariList as $h)<option value="{{ $h }}" @selected($selected_hari === $h)>{{ $h }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Status Konflik</label>
                    <select name="status" class="h-9 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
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
                    <button type="submit" class="inline-flex h-9 flex-1 items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-3 text-xs font-semibold text-white hover:bg-brand-600 cursor-pointer">Filter</button>
                    @if($selected_kelas || $selected_gtk || $selected_mapel || $selected_hari || $selected_status)
                        <a href="{{ url()->current() . '?view=' . $view_mode }}" class="inline-flex h-9 items-center justify-center rounded-xl border border-gray-200 bg-white px-3 text-xs font-medium text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        @if($view_mode === 'plotting')
            @include('pages.admin.master.jadwal.partials._plotting')
        @elseif($view_mode === 'grid')
            @include('pages.admin.master.jadwal.partials._grid')
        @else
            <!-- Table View -->
            <div class="max-w-full overflow-x-auto">
                <table class="w-full text-start border-collapse">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/75 text-start text-xs font-semibold text-gray-500 uppercase tracking-wider dark:border-gray-800 dark:bg-gray-900/50 dark:text-gray-400">
                            <th class="px-4 py-3.5 w-12">#</th>
                            <th class="px-4 py-3.5">Hari</th>
                            <th class="px-4 py-3.5">Waktu</th>
                            <th class="px-4 py-3.5">Kelas</th>
                            <th class="px-4 py-3.5">Mata Pelajaran</th>
                            <th class="px-4 py-3.5">Guru Pengampu</th>
                            <th class="px-4 py-3.5">Ruangan &amp; Status</th>
                            <th class="px-4 py-3.5 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs sm:text-sm dark:divide-gray-800">
                        @forelse($jadwal as $index => $row)
                            @php $gm = $row->guruMapel; $hasConflict = !empty($row->conflicts); @endphp
                            <tr class="{{ $hasConflict ? 'bg-error-50/40 dark:bg-error-500/[0.06]' : 'hover:bg-gray-50/50 dark:hover:bg-white/[0.02]' }}">
                                <td class="px-4 py-3.5 text-gray-500">{{ ($jadwal->firstItem() ?? 1) + $index }}</td>
                                <td class="px-4 py-3.5"><span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ $row->hari }}</span></td>
                                <td class="px-4 py-3.5 whitespace-nowrap font-mono font-semibold text-gray-900 dark:text-white">{{ substr($row->jam_mulai, 0, 5) }}–{{ substr($row->jam_selesai, 0, 5) }}</td>
                                <td class="px-4 py-3.5 whitespace-nowrap"><span class="rounded-lg border border-gray-200 bg-gray-50 px-2 py-0.5 text-xs font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">{{ $gm?->kelas?->nama ?? '-' }}</span></td>
                                <td class="px-4 py-3.5 font-semibold text-gray-900 dark:text-white">{{ $gm?->mataPelajaran?->nama ?? '-' }}</td>
                                <td class="px-4 py-3.5 text-gray-700 dark:text-gray-300">{{ $gm?->gtk?->nama ?? '-' }}</td>
                                <td class="px-4 py-3.5">
                                    <div class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $row->ruangan ?: ($gm?->kelas?->nama ? $gm->kelas->nama . ' (Auto)' : '-') }}</div>
                                    @if(!empty($row->status_badges))
                                        <div class="mt-1 flex flex-wrap gap-1">@foreach($row->status_badges as $b)<x-ui.badge variant="light" :color="$b['color']" size="sm">{{ $b['label'] }}</x-ui.badge>@endforeach</div>
                                        <ul class="mt-1 text-[11px] text-error-600 dark:text-error-400">@foreach($row->conflicts as $msg)<li>&bull; {{ $msg }}</li>@endforeach</ul>
                                    @else
                                        <span class="mt-1 inline-flex items-center gap-1 text-[11px] font-medium text-success-600 dark:text-success-400"><x-svg.check class="size-3" /> Bersih</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-end whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                data-id="{{ $row->id }}"
                                                data-kelas="{{ $gm?->kelas_id ?? '' }}"
                                                data-mapel="{{ $gm?->mata_pelajaran_id ?? '' }}"
                                                data-gtk="{{ $gm?->gtk_id ?? '' }}"
                                                data-hari="{{ $row->hari }}"
                                                data-mulai="{{ substr($row->jam_mulai, 0, 5) }}"
                                                data-selesai="{{ substr($row->jam_selesai, 0, 5) }}"
                                                data-ruangan="{{ $row->ruangan ?? '' }}"
                                                @click="openEdit($el.dataset)"
                                                title="Edit Jadwal"
                                                class="rounded-lg border border-gray-200 bg-white p-2 text-gray-600 hover:border-brand-500 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400 cursor-pointer">
                                            <x-svg.edit class="size-4" />
                                        </button>
                                        <form action="{{ ($jadwalBaseUrl ?? url('admin/master/jadwal')) . '/delete/' . $row->id }}" method="POST" onsubmit="return confirm('Hapus jadwal pelajaran ini?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" title="Hapus" class="rounded-lg border border-gray-200 bg-white p-2 text-error-500 hover:border-error-500 hover:bg-error-50 dark:border-gray-700 dark:bg-gray-900 dark:text-error-400 cursor-pointer">
                                                <x-svg.trash class="size-4" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-5 py-12 text-center text-xs text-gray-400">Belum ada jadwal pelajaran sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($jadwal->hasPages())
                <div class="border-t border-gray-100 px-5 py-3.5 dark:border-gray-800">{{ $jadwal->links() }}</div>
            @endif
        @endif
    </div>

    @include('pages.admin.master.jadwal.partials._modal-form')
    @include('pages.admin.master.jadwal.partials._modal-copy')
</div>

<script>
window.__jadwalPage = function () {
    const baseUrl = @js($jadwalBaseUrl ?? url('admin/master/jadwal'));
    const storeUrl = baseUrl + '/store';
    const updateBase = baseUrl + '/update';
    const checkUrl = baseUrl + '/check-conflict';
    const defaultKelas = @js((string) ($selected_kelas ?? ''));
    const defaultGtk = @js((string) ($selected_gtk ?? ''));
    const defaultMapel = @js((string) ($selected_mapel ?? ''));
    const defaultHari = @js((string) ($selected_hari ?: 'Senin'));
    const optLists = {
        kelas: @js($kelasList->map(fn ($k) => ['id' => (string) $k->id, 'label' => $k->nama])->values()->all()),
        mapel: @js($mapelList->map(fn ($m) => ['id' => (string) $m->id, 'label' => $m->nama])->values()->all()),
        gtk: @js($gtkList->map(fn ($g) => ['id' => (string) $g->id, 'label' => $g->nama])->values()->all()),
    };
    const fieldMap = { kelas: 'kelas_id', mapel: 'mata_pelajaran_id', gtk: 'gtk_id' };
    const refMap = { kelas: 'searchKelas', mapel: 'searchMapel', gtk: 'searchGtk' };

    return {
        formModal: false,
        copyModal: false,
        editId: null,
        saving: false,
        formError: '',
        conflictStatus: '',
        conflictMessage: '',
        ddOpen: '',
        ddQuery: { kelas: '', mapel: '', gtk: '' },
        form: { kelas_id: '', mata_pelajaran_id: '', gtk_id: '', hari: 'Senin', jam_mulai: '07:15', jam_selesai: '08:45', ruangan: '' },
        csrf() { return document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''; },
        toggleDd(key) {
            this.ddOpen = this.ddOpen === key ? '' : key;
            if (this.ddOpen === key) {
                this.ddQuery[key] = '';
                this.$nextTick(() => { this.$refs[refMap[key]]?.focus(); });
            }
        },
        filteredOpts(key) {
            const q = (this.ddQuery[key] || '').trim().toLowerCase();
            if (!q) return optLists[key];
            return optLists[key].filter((o) => o.label.toLowerCase().includes(q));
        },
        selectedLabel(key, placeholder) {
            const val = String(this.form[fieldMap[key]] || '');
            const found = optLists[key].find((o) => o.id === val);
            return found ? found.label : placeholder;
        },
        pickOpt(key, id) {
            this.form[fieldMap[key]] = String(id);
            this.ddOpen = '';
            this.checkLiveConflict();
        },
        initClocks() {
            this.$nextTick(() => {
                if (typeof window.__initClockPickers === 'function') window.__initClockPickers(this.$el);
            });
        },
        openCreate(hariOverride) {
            this.editId = null;
            this.ddOpen = '';
            this.formError = '';
            this.conflictStatus = '';
            this.conflictMessage = '';
            this.form = { kelas_id: defaultKelas, mata_pelajaran_id: defaultMapel, gtk_id: defaultGtk, hari: hariOverride || defaultHari, jam_mulai: '07:15', jam_selesai: '08:45', ruangan: '' };
            this.formModal = true;
            this.initClocks();
            this.checkLiveConflict();
        },
        openEdit(ds) {
            this.editId = ds.id;
            this.ddOpen = '';
            this.formError = '';
            this.conflictStatus = '';
            this.conflictMessage = '';
            this.form = {
                kelas_id: ds.kelas || '',
                mata_pelajaran_id: ds.mapel || '',
                gtk_id: ds.gtk || '',
                hari: ds.hari || 'Senin',
                jam_mulai: ds.mulai || '07:15',
                jam_selesai: ds.selesai || '08:45',
                ruangan: ds.ruangan || ''
            };
            this.formModal = true;
            this.initClocks();
            this.checkLiveConflict();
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
        async submitForm() {
            if (!this.form.kelas_id || !this.form.mata_pelajaran_id || !this.form.gtk_id) {
                this.formError = 'Kelas, Mata Pelajaran, dan Guru Pengampu wajib dipilih.';
                return;
            }
            this.saving = true;
            this.formError = '';
            try {
                const body = new FormData();
                body.append('_token', this.csrf());
                Object.entries(this.form).forEach(([k, v]) => body.append(k, v || ''));
                const url = this.editId ? (updateBase + '/' + this.editId) : storeUrl;
                const res = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': this.csrf() }, body });
                const d = await res.json();
                if (!res.ok || d.status !== 'ok') {
                    this.formError = d.message || 'Gagal menyimpan jadwal.';
                } else {
                    this.formModal = false;
                    window.location.reload();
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
