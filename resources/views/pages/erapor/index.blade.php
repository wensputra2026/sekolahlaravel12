@extends('layouts.app')

@section('content')
@php
    $taLabel = $activeYear ? (($activeYear->year ?? $activeYear->tahun ?? '-') . ' — Semester ' . ($activeYear->semester ?? ($semesterNum === 2 ? 'Genap' : 'Ganjil'))) : '-';
    $baseUrl = route($routePrefix . '.index');
    $gmId = $selectedGm?->id;
    $adminFilterQuery = $isAdmin ? array_filter([
        'filter_gtk_id' => $selectedFilterGtk ?: null,
        'filter_kelas_id' => $selectedFilterKelas ?: null,
        'filter_mapel_id' => $selectedFilterMapel ?: null,
    ]) : [];
    $tabs = [
        'tp' => ['num' => '1', 'label' => 'Tujuan Pembelajaran (TP)', 'badge' => $tps->count()],
        'nilai' => ['num' => '2', 'label' => 'Penilaian Harian', 'badge' => $assessmentSessions->count()],
        'olah' => ['num' => '3', 'label' => 'Olah Nilai & Validasi', 'badge' => $raporValidCount . '/' . $students->count()],
        'ekspor' => ['num' => '4', 'label' => 'Template & Ekspor e-Rapor', 'badge' => $nilaiTemplate ? 'Siap' : 'Belum'],
    ];
@endphp

<div class="space-y-5">
    {{-- Header & Class/Subject Switcher --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                        Kurikulum Merdeka (PPA Revisi 2024/2025)
                    </span>
                    <span class="inline-flex items-center rounded-full bg-success-50 px-2.5 py-0.5 text-[11px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-300">
                        Kompatibel e-Rapor SMA v2025.1
                    </span>
                </div>
                <h1 class="mt-2 text-lg sm:text-xl font-bold text-gray-900 dark:text-white">
                    Pengolahan Nilai &amp; Ekspor Resmi e-Rapor
                </h1>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Tahun Ajaran {{ $taLabel }} &bull; Guru bekerja penuh di web sekolah, lalu ekspor file Excel resmi untuk diimpor manual ke e-Rapor.
                </p>
            </div>

            @if(!$isAdmin && $guruMapelList->isNotEmpty())
                <form method="GET" action="{{ $baseUrl }}" class="flex flex-wrap items-center gap-2 shrink-0">
                    <input type="hidden" name="tab" value="{{ $activeTab }}">
                    <div class="min-w-[260px] sm:min-w-[320px]">
                        <label for="gm-switcher" class="sr-only">Pilih Kelas &amp; Mata Pelajaran</label>
                        <select id="gm-switcher" name="guru_mapel_id" onchange="this.form.submit()"
                            class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm font-semibold text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            @foreach($guruMapelList as $gmOpt)
                                <option value="{{ $gmOpt->id }}" {{ (int) $gmId === (int) $gmOpt->id ? 'selected' : '' }}>
                                    {{ $gmOpt->nama_kelas ?: '-' }} — {{ $gmOpt->nama_mapel ?: '-' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            @endif
        </div>

        {{-- Admin / Operator Searchable Cascade Filters: Per Guru, Per Kelas, Per Mapel & Pilih Penugasan --}}
        @if($isAdmin)
            @php
                $gtkOpts = ($filterGtkList ?? collect())->map(fn ($g) => ['id' => (string) $g->gtk_id, 'label' => (string) ($g->nama_guru ?: 'GTK #' . $g->gtk_id)])->values()->all();
                $kelasOpts = ($filterKelasList ?? collect())->map(fn ($k) => ['id' => (string) $k->kelas_id, 'label' => (string) ($k->nama_kelas ?: 'Kelas #' . $k->kelas_id)])->values()->all();
                $mapelOpts = ($filterMapelList ?? collect())->map(fn ($m) => ['id' => (string) $m->mata_pelajaran_id, 'label' => (string) ($m->nama_mapel ?: 'Mapel #' . $m->mata_pelajaran_id)])->values()->all();
                $gmOpts = $guruMapelList->map(fn ($gmOpt) => [
                    'id' => (string) $gmOpt->id,
                    'label' => ($gmOpt->nama_kelas ?: '-') . ' — ' . ($gmOpt->nama_mapel ?: '-') . (!empty($gmOpt->nama_guru) ? ' (' . $gmOpt->nama_guru . ')' : ''),
                ])->values()->all();
                $hasAdminFilter = !empty($selectedFilterGtk) || !empty($selectedFilterKelas) || !empty($selectedFilterMapel);
            @endphp
            <form id="admin-erapor-filter-form" method="GET" action="{{ $baseUrl }}"
                  class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-800 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 items-end"
                  x-data="{
                      submitWith(field, val) {
                          const f = this.$el;
                          const inp = f.querySelector('input[name=\'' + field + '\']');
                          if (inp) inp.value = val;
                          if (field !== 'guru_mapel_id') {
                              const gmInp = f.querySelector('input[name=\'guru_mapel_id\']');
                              if (gmInp) gmInp.value = '';
                          }
                          f.requestSubmit ? f.requestSubmit() : f.submit();
                      }
                  }">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <input type="hidden" name="filter_gtk_id" value="{{ $selectedFilterGtk ?: '' }}">
                <input type="hidden" name="filter_kelas_id" value="{{ $selectedFilterKelas ?: '' }}">
                <input type="hidden" name="filter_mapel_id" value="{{ $selectedFilterMapel ?: '' }}">
                <input type="hidden" name="guru_mapel_id" value="{{ $gmId ?: '' }}">

                {{-- 1. Searchable Select: Guru --}}
                <div class="lg:col-span-3 relative"
                     x-data="{ open: false, q: '', opts: @js($gtkOpts), selected: '{{ $selectedFilterGtk ?: '' }}', get currentLabel() { const f = this.opts.find(o => o.id === this.selected); return f ? f.label : 'Semua Guru'; }, get filtered() { const s = this.q.trim().toLowerCase(); return s ? this.opts.filter(o => o.label.toLowerCase().includes(s)) : this.opts; } }"
                     @click.outside="open = false">
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Filter Per Guru</label>
                    <button type="button" @click="open = !open; if (open) $nextTick(() => $refs.searchInput.focus())"
                        class="flex h-10 w-full items-center justify-between gap-2 rounded-xl border border-gray-300 bg-white px-3 text-xs font-semibold text-gray-800 hover:border-brand-400 dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <span class="truncate" x-text="currentLabel"></span>
                        <svg class="size-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-cloak x-show="open" class="absolute z-40 mt-1 w-full rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <input x-ref="searchInput" type="text" x-model="q" placeholder="Ketik nama guru..."
                            class="mb-1.5 h-8 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <div class="max-h-56 overflow-y-auto space-y-0.5 text-xs">
                            <button type="button" @click="open = false; submitWith('filter_gtk_id', '')"
                                class="flex w-full items-center rounded-lg px-2.5 py-1.5 text-start font-semibold hover:bg-brand-50 dark:hover:bg-brand-500/15 cursor-pointer"
                                :class="selected === '' ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 dark:text-gray-200'">
                                Semua Guru
                            </button>
                            <template x-for="opt in filtered" :key="opt.id">
                                <button type="button" @click="open = false; submitWith('filter_gtk_id', opt.id)"
                                    class="flex w-full items-center rounded-lg px-2.5 py-1.5 text-start hover:bg-brand-50 dark:hover:bg-brand-500/15 cursor-pointer"
                                    :class="selected === opt.id ? 'bg-brand-50 font-bold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 dark:text-gray-200'"
                                    x-text="opt.label"></button>
                            </template>
                            <p x-show="filtered.length === 0" class="px-2.5 py-2 text-center text-[11px] text-gray-400">Guru tidak ditemukan</p>
                        </div>
                    </div>
                </div>

                {{-- 2. Searchable Select: Kelas --}}
                <div class="lg:col-span-2 relative"
                     x-data="{ open: false, q: '', opts: @js($kelasOpts), selected: '{{ $selectedFilterKelas ?: '' }}', get currentLabel() { const f = this.opts.find(o => o.id === this.selected); return f ? f.label : 'Semua Kelas'; }, get filtered() { const s = this.q.trim().toLowerCase(); return s ? this.opts.filter(o => o.label.toLowerCase().includes(s)) : this.opts; } }"
                     @click.outside="open = false">
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Filter Per Kelas</label>
                    <button type="button" @click="open = !open; if (open) $nextTick(() => $refs.searchInput.focus())"
                        class="flex h-10 w-full items-center justify-between gap-2 rounded-xl border border-gray-300 bg-white px-3 text-xs font-semibold text-gray-800 hover:border-brand-400 dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <span class="truncate" x-text="currentLabel"></span>
                        <svg class="size-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-cloak x-show="open" class="absolute z-40 mt-1 w-full rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <input x-ref="searchInput" type="text" x-model="q" placeholder="Ketik kelas..."
                            class="mb-1.5 h-8 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <div class="max-h-56 overflow-y-auto space-y-0.5 text-xs">
                            <button type="button" @click="open = false; submitWith('filter_kelas_id', '')"
                                class="flex w-full items-center rounded-lg px-2.5 py-1.5 text-start font-semibold hover:bg-brand-50 dark:hover:bg-brand-500/15 cursor-pointer"
                                :class="selected === '' ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 dark:text-gray-200'">
                                Semua Kelas
                            </button>
                            <template x-for="opt in filtered" :key="opt.id">
                                <button type="button" @click="open = false; submitWith('filter_kelas_id', opt.id)"
                                    class="flex w-full items-center rounded-lg px-2.5 py-1.5 text-start hover:bg-brand-50 dark:hover:bg-brand-500/15 cursor-pointer"
                                    :class="selected === opt.id ? 'bg-brand-50 font-bold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 dark:text-gray-200'"
                                    x-text="opt.label"></button>
                            </template>
                            <p x-show="filtered.length === 0" class="px-2.5 py-2 text-center text-[11px] text-gray-400">Kelas tidak ditemukan</p>
                        </div>
                    </div>
                </div>

                {{-- 3. Searchable Select: Mata Pelajaran --}}
                <div class="lg:col-span-3 relative"
                     x-data="{ open: false, q: '', opts: @js($mapelOpts), selected: '{{ $selectedFilterMapel ?: '' }}', get currentLabel() { const f = this.opts.find(o => o.id === this.selected); return f ? f.label : 'Semua Mapel'; }, get filtered() { const s = this.q.trim().toLowerCase(); return s ? this.opts.filter(o => o.label.toLowerCase().includes(s)) : this.opts; } }"
                     @click.outside="open = false">
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Filter Per Mata Pelajaran</label>
                    <button type="button" @click="open = !open; if (open) $nextTick(() => $refs.searchInput.focus())"
                        class="flex h-10 w-full items-center justify-between gap-2 rounded-xl border border-gray-300 bg-white px-3 text-xs font-semibold text-gray-800 hover:border-brand-400 dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                        <span class="truncate" x-text="currentLabel"></span>
                        <svg class="size-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-cloak x-show="open" class="absolute z-40 mt-1 w-full rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <input x-ref="searchInput" type="text" x-model="q" placeholder="Ketik mata pelajaran..."
                            class="mb-1.5 h-8 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <div class="max-h-56 overflow-y-auto space-y-0.5 text-xs">
                            <button type="button" @click="open = false; submitWith('filter_mapel_id', '')"
                                class="flex w-full items-center rounded-lg px-2.5 py-1.5 text-start font-semibold hover:bg-brand-50 dark:hover:bg-brand-500/15 cursor-pointer"
                                :class="selected === '' ? 'bg-brand-50 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 dark:text-gray-200'">
                                Semua Mapel
                            </button>
                            <template x-for="opt in filtered" :key="opt.id">
                                <button type="button" @click="open = false; submitWith('filter_mapel_id', opt.id)"
                                    class="flex w-full items-center rounded-lg px-2.5 py-1.5 text-start hover:bg-brand-50 dark:hover:bg-brand-500/15 cursor-pointer"
                                    :class="selected === opt.id ? 'bg-brand-50 font-bold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 dark:text-gray-200'"
                                    x-text="opt.label"></button>
                            </template>
                            <p x-show="filtered.length === 0" class="px-2.5 py-2 text-center text-[11px] text-gray-400">Mapel tidak ditemukan</p>
                        </div>
                    </div>
                </div>

                {{-- 4. Searchable Select: Active Rombel + Mapel Assignment --}}
                <div class="{{ $hasAdminFilter ? 'lg:col-span-3' : 'lg:col-span-4' }} relative"
                     x-data="{ open: false, q: '', opts: @js($gmOpts), selected: '{{ $gmId ?: '' }}', get currentLabel() { const f = this.opts.find(o => o.id === this.selected); return f ? f.label : (this.opts.length ? 'Pilih Kelas & Mapel' : 'Tidak ada data cocok'); }, get filtered() { const s = this.q.trim().toLowerCase(); return s ? this.opts.filter(o => o.label.toLowerCase().includes(s)) : this.opts; } }"
                     @click.outside="open = false">
                    <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">
                        Pilih Kelas &amp; Mapel ({{ count($gmOpts) }})
                    </label>
                    <button type="button" @click="open = !open; if (open) $nextTick(() => $refs.searchInput.focus())"
                        class="flex h-10 w-full items-center justify-between gap-2 rounded-xl border border-brand-400 bg-brand-50/40 px-3 text-xs font-bold text-brand-900 hover:border-brand-500 dark:border-brand-500/50 dark:bg-brand-500/10 dark:text-white cursor-pointer">
                        <span class="truncate" x-text="currentLabel"></span>
                        <svg class="size-4 shrink-0 text-brand-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-cloak x-show="open" class="absolute z-40 mt-1 w-full rounded-xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <input x-ref="searchInput" type="text" x-model="q" placeholder="Cari kelas / mapel / guru..."
                            class="mb-1.5 h-8 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <div class="max-h-60 overflow-y-auto space-y-0.5 text-xs">
                            <template x-for="opt in filtered" :key="opt.id">
                                <button type="button" @click="open = false; submitWith('guru_mapel_id', opt.id)"
                                    class="flex w-full items-center rounded-lg px-2.5 py-1.5 text-start hover:bg-brand-50 dark:hover:bg-brand-500/15 cursor-pointer"
                                    :class="selected === opt.id ? 'bg-brand-50 font-bold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 dark:text-gray-200'"
                                    x-text="opt.label"></button>
                            </template>
                            <p x-show="filtered.length === 0" class="px-2.5 py-2 text-center text-[11px] text-gray-400">Tidak ada penugasan cocok</p>
                        </div>
                    </div>
                </div>

                @if($hasAdminFilter)
                    <div class="lg:col-span-1">
                        <a href="{{ route($routePrefix . '.index', ['tab' => $activeTab]) }}"
                           class="inline-flex h-10 w-full items-center justify-center rounded-xl border border-gray-300 bg-gray-50 px-3 text-xs font-bold text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 transition">
                            Reset
                        </a>
                    </div>
                @endif
            </form>
        @endif

        @if($selectedGm)
            {{-- Quick Context Strip --}}
            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-800 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                <div class="rounded-xl bg-gray-50 px-3.5 py-2.5 dark:bg-gray-800/60">
                    <span class="block text-[11px] text-gray-500 dark:text-gray-400">Kelas / Fase</span>
                    <strong class="mt-0.5 block text-gray-900 dark:text-white">{{ $selectedGm->nama_kelas }} (Tingkat {{ $tingkat }} / Fase {{ $fase }})</strong>
                </div>
                <div class="rounded-xl bg-gray-50 px-3.5 py-2.5 dark:bg-gray-800/60">
                    <span class="block text-[11px] text-gray-500 dark:text-gray-400">KKTP &amp; Mode Hitung</span>
                    <strong class="mt-0.5 block text-gray-900 dark:text-white">
                        KKTP {{ $skema->kktp }} &bull; {{ $skema->mode_hitung === 'pembobotan' ? 'Pembobotan %' : 'Rata-rata PPA' }}
                    </strong>
                </div>
                <div class="rounded-xl bg-gray-50 px-3.5 py-2.5 dark:bg-gray-800/60">
                    <span class="block text-[11px] text-gray-500 dark:text-gray-400">Siswa Aktif / Valid e-Rapor</span>
                    <strong class="mt-0.5 block text-brand-700 dark:text-brand-300">{{ $raporValidCount }} / {{ $students->count() }} Valid</strong>
                </div>
                <div class="rounded-xl bg-gray-50 px-3.5 py-2.5 dark:bg-gray-800/60">
                    <span class="block text-[11px] text-gray-500 dark:text-gray-400">Validasi Guru &amp; Template</span>
                    <strong class="mt-0.5 block {{ $raporValidatedCount > 0 && $nilaiTemplate ? 'text-success-700 dark:text-success-400' : 'text-warning-700 dark:text-warning-400' }}">
                        {{ $raporValidatedCount }} Tervalidasi &bull; {{ $nilaiTemplate ? 'Template Ada' : 'Template Belum' }}
                    </strong>
                </div>
            </div>
        @endif
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="rounded-xl border border-success-200 bg-success-50 px-4 py-3 text-xs sm:text-sm font-medium text-success-800 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300">
            {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-xs sm:text-sm font-medium text-error-800 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300">
            {{ session('error') }}
        </div>
    @endif
    @if(isset($errors) && $errors->any())
        <div class="rounded-xl border border-error-200 bg-error-50 px-4 py-3 text-xs sm:text-sm text-error-800 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300">
            <ul class="list-disc ps-5 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!$selectedGm)
        <div class="rounded-2xl border border-gray-200 bg-white p-8 text-center dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-sm font-semibold text-gray-800 dark:text-white">Belum ada penugasan Guru Mata Pelajaran (Guru-Mapel) pada Tahun Ajaran aktif.</p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Silakan pastikan jadwal / pengampu mata pelajaran sudah diatur pada menu Master Data → Jadwal Pelajaran.</p>
        </div>
    @else
        {{-- 4-Step Workflow Tabs --}}
        <div class="flex flex-wrap gap-2">
            @foreach($tabs as $tKey => $tMeta)
                <a href="{{ route($routePrefix . '.index', $adminFilterQuery + ['guru_mapel_id' => $gmId, 'tab' => $tKey]) }}"
                   class="inline-flex items-center gap-2 rounded-xl border px-3.5 py-2.5 text-xs sm:text-sm font-semibold transition
                       {{ $activeTab === $tKey
                           ? 'border-brand-500 bg-brand-500 text-white shadow-theme-xs'
                           : 'border-gray-200 bg-white text-gray-700 hover:border-brand-300 hover:bg-brand-50/60 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200 dark:hover:border-brand-500/40' }}">
                    <span class="inline-flex size-5 items-center justify-center rounded-full text-[11px] font-bold
                        {{ $activeTab === $tKey ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                        {{ $tMeta['num'] }}
                    </span>
                    <span>{{ $tMeta['label'] }}</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold
                        {{ $activeTab === $tKey ? 'bg-white/20 text-white' : 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300' }}">
                        {{ $tMeta['badge'] }}
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Active Tab Panel --}}
        @if($activeTab === 'tp')
            @include('pages.erapor.partials.tab-tp')
        @elseif($activeTab === 'nilai')
            @include('pages.erapor.partials.tab-nilai')
        @elseif($activeTab === 'olah')
            @include('pages.erapor.partials.tab-olah')
        @elseif($activeTab === 'ekspor')
            @include('pages.erapor.partials.tab-ekspor')
        @endif
    @endif
</div>
@endsection
