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
                  class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-800 space-y-3"
                  x-data="{
                      quickQ: '',
                      gmAll: @js($gmOpts),
                      selectedGmId: '{{ $gmId ?: '' }}',
                      get quickMatches() {
                          const s = this.quickQ.trim().toLowerCase();
                          if (!s) return [];
                          return this.gmAll.filter(o => o.label.toLowerCase().includes(s)).slice(0, 12);
                      },
                      submitWith(field, val) {
                          const f = this.$el;
                          const inp = f.querySelector('input[name=\'' + field + '\']');
                          if (inp) inp.value = val;
                          if (field !== 'guru_mapel_id') {
                              const gmInp = f.querySelector('input[name=\'guru_mapel_id\']');
                              if (gmInp) gmInp.value = '';
                          }
                          f.requestSubmit ? f.requestSubmit() : f.submit();
                      },
                      onQuickType() {
                          if (this.quickQ.trim().length >= 3 && this.quickMatches.length === 1 && String(this.quickMatches[0].id) !== String(this.selectedGmId)) {
                              this.submitWith('guru_mapel_id', this.quickMatches[0].id);
                          }
                      }
                  }">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <input type="hidden" name="filter_gtk_id" value="{{ $selectedFilterGtk ?: '' }}">
                <input type="hidden" name="filter_kelas_id" value="{{ $selectedFilterKelas ?: '' }}">
                <input type="hidden" name="filter_mapel_id" value="{{ $selectedFilterMapel ?: '' }}">
                <input type="hidden" name="guru_mapel_id" value="{{ $gmId ?: '' }}">

                {{-- Filter Otomatis Langsung: Ketik langsung tanpa harus klik dropdown --}}
                <div class="relative">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 start-0 flex items-center ps-3 text-gray-400">
                            <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 11 11Z"/></svg>
                        </span>
                        <input type="text" x-model="quickQ" @input.debounce.550ms="onQuickType()"
                            @keydown.enter.prevent="if (quickMatches.length > 0) submitWith('guru_mapel_id', quickMatches[0].id)"
                            placeholder="Filter otomatis cepat: ketik nama guru, kelas, atau mata pelajaran..."
                            class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/70 ps-9 pe-24 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        <button type="button" x-cloak x-show="quickQ.trim() !== ''" @click="quickQ = ''"
                            class="absolute inset-y-0 end-2 my-auto h-7 rounded-lg px-2 text-[11px] font-semibold text-gray-500 hover:bg-gray-200/70 dark:hover:bg-gray-800 cursor-pointer">
                            Bersihkan
                        </button>
                    </div>
                    <div x-cloak x-show="quickQ.trim() !== ''" class="mt-2 flex flex-wrap gap-1.5">
                        <template x-for="opt in quickMatches" :key="'qm-' + opt.id">
                            <button type="button" @click="submitWith('guru_mapel_id', opt.id)"
                                class="inline-flex items-center rounded-lg border px-2.5 py-1.5 text-[11px] font-semibold transition cursor-pointer"
                                :class="String(selectedGmId) === String(opt.id) ? 'border-brand-500 bg-brand-500 text-white' : 'border-gray-200 bg-white text-gray-700 hover:border-brand-400 hover:bg-brand-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200'"
                                x-text="opt.label"></button>
                        </template>
                        <span x-show="quickMatches.length === 0" class="text-[11px] text-gray-400 px-1 py-1">Tidak ada kelas / mapel / guru yang cocok.</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-12 items-end">
                    {{-- 1. Select Otomatis: Guru --}}
                    <div class="lg:col-span-3">
                        <label for="erapor-filter-gtk" class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Filter Per Guru (Otomatis)</label>
                        <select id="erapor-filter-gtk" @change="submitWith('filter_gtk_id', $event.target.value)"
                            class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs font-semibold text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                            <option value="">Semua Guru ({{ count($gtkOpts) }})</option>
                            @foreach($gtkOpts as $opt)
                                <option value="{{ $opt['id'] }}" {{ (string) ($selectedFilterGtk ?? '') === (string) $opt['id'] ? 'selected' : '' }}>{{ $opt['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 2. Select Otomatis: Kelas --}}
                    <div class="lg:col-span-2">
                        <label for="erapor-filter-kelas" class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Filter Per Kelas (Otomatis)</label>
                        <select id="erapor-filter-kelas" @change="submitWith('filter_kelas_id', $event.target.value)"
                            class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs font-semibold text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                            <option value="">Semua Kelas ({{ count($kelasOpts) }})</option>
                            @foreach($kelasOpts as $opt)
                                <option value="{{ $opt['id'] }}" {{ (string) ($selectedFilterKelas ?? '') === (string) $opt['id'] ? 'selected' : '' }}>{{ $opt['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 3. Select Otomatis: Mata Pelajaran --}}
                    <div class="lg:col-span-3">
                        <label for="erapor-filter-mapel" class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Filter Per Mata Pelajaran (Otomatis)</label>
                        <select id="erapor-filter-mapel" @change="submitWith('filter_mapel_id', $event.target.value)"
                            class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs font-semibold text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                            <option value="">Semua Mapel ({{ count($mapelOpts) }})</option>
                            @foreach($mapelOpts as $opt)
                                <option value="{{ $opt['id'] }}" {{ (string) ($selectedFilterMapel ?? '') === (string) $opt['id'] ? 'selected' : '' }}>{{ $opt['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- 4. Select Otomatis: Active Rombel + Mapel Assignment --}}
                    <div class="{{ $hasAdminFilter ? 'lg:col-span-3' : 'lg:col-span-4' }}">
                        <label for="erapor-filter-gm" class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">
                            Pilih Kelas &amp; Mapel ({{ count($gmOpts) }})
                        </label>
                        <select id="erapor-filter-gm" @change="submitWith('guru_mapel_id', $event.target.value)"
                            class="h-10 w-full rounded-xl border border-brand-400 bg-brand-50/40 px-3 text-xs font-bold text-brand-900 focus:border-brand-500 focus:outline-hidden dark:border-brand-500/50 dark:bg-brand-500/10 dark:text-white cursor-pointer">
                            @forelse($gmOpts as $opt)
                                <option value="{{ $opt['id'] }}" {{ (string) ($gmId ?? '') === (string) $opt['id'] ? 'selected' : '' }}>{{ $opt['label'] }}</option>
                            @empty
                                <option value="">Tidak ada penugasan cocok</option>
                            @endforelse
                        </select>
                    </div>

                    @if($hasAdminFilter)
                        <div class="lg:col-span-1">
                            <a href="{{ route($routePrefix . '.index', ['tab' => $activeTab]) }}"
                               class="inline-flex h-10 w-full items-center justify-center rounded-xl border border-gray-300 bg-gray-50 px-3 text-xs font-bold text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 transition">
                                Reset
                            </a>
                        </div>
                    @endif
                </div>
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
