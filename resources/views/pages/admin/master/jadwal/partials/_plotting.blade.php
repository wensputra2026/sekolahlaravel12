{{-- Plotting Guru Mapel Otomatis dari Data GTK / Dapodik: Desktop Sticky Table + Mobile Card Accordion + Auto-Lanjut JP --}}
@php
    $normTingkatFn = static function (?string $raw, ?string $nama): string {
        $t = strtoupper(trim((string) $raw));
        if ($t === '10' || $t === 'X') return 'X';
        if ($t === '11' || $t === 'XI') return 'XI';
        if ($t === '12' || $t === 'XII') return 'XII';
        $n = strtoupper(trim((string) $nama));
        if (str_starts_with($n, 'XII') || str_starts_with($n, '12')) return 'XII';
        if (str_starts_with($n, 'XI') || str_starts_with($n, '11')) return 'XI';
        if (str_starts_with($n, 'X') || str_starts_with($n, '10')) return 'X';
        return 'LAIN';
    };
    $plottingRowsJson = $allPlottings->map(fn ($gm) => [
        'id'            => (int) $gm->id,
        'kelas_id'      => (string) ($gm->kelas_id ?? ''),
        'kelas_nama'    => (string) ($gm->kelas?->nama ?? '-'),
        'tingkat'       => $normTingkatFn($gm->kelas?->tingkat ?? null, $gm->kelas?->nama ?? null),
        'mapel_id'      => (string) ($gm->mata_pelajaran_id ?? ''),
        'mapel_nama'    => (string) ($gm->mataPelajaran?->nama ?? '-'),
        'gtk_id'        => (string) ($gm->gtk_id ?? ''),
        'gtk_nama'      => (string) ($gm->gtk?->nama ?? '-'),
        'scheduled_cnt' => (int) ($gm->jadwal_pelajaran_count ?? 0),
        'hari'          => (string) ($selected_hari ?: 'Senin'),
        'jam_mulai'     => '07:15',
        'jam_selesai'   => '08:45',
        'ruangan'       => (string) ($gm->kelas?->nama ?? ''),
        'saving'        => false,
        'error'         => '',
        'saved_msg'     => '',
    ])->values()->all();
@endphp

<div x-data="window.__plottingPanel()">
    {{-- Prinsip 5: Sticky Thumb-Friendly Search & Quick Batch Bar --}}
    <div class="sticky top-[58px] sm:top-[66px] z-20 rounded-t-2xl border-b border-gray-100 bg-white/95 px-4 py-3 shadow-theme-xs backdrop-blur-sm sm:px-5 dark:border-gray-800 dark:bg-gray-900/95 space-y-2.5">
        <div class="flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
            <div class="relative flex-1 min-w-0">
                <span class="pointer-events-none absolute inset-y-0 start-3.5 flex items-center text-gray-400">
                    <x-svg.search class="size-4" />
                </span>
                <input type="search" x-model="quickSearch" placeholder="Cari cepat guru, mapel, atau kelas..."
                    class="h-10.5 w-full rounded-xl border border-gray-200 bg-gray-50/70 ps-10 pe-10 text-xs sm:text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                <button type="button" x-show="quickSearch.length > 0" x-cloak @click="quickSearch = ''" aria-label="Hapus pencarian"
                    class="absolute inset-y-0 end-0 flex h-10.5 min-w-10.5 items-center justify-center text-gray-400 hover:text-gray-600 cursor-pointer">
                    <x-svg.x class="size-4" />
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <label class="inline-flex h-10.5 items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                    <input type="checkbox" x-model="onlyUnscheduled" class="size-4 rounded border-gray-300 text-brand-600">
                    <span>Belum diatur saja</span>
                </label>
                <label class="inline-flex h-10.5 items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer" title="Setelah simpan 1 baris, otomatis lanjutkan preset JP pada baris berikutnya di kelas yang sama">
                    <input type="checkbox" x-model="autoAdvanceJp" class="size-4 rounded border-gray-300 text-brand-600">
                    <span>Auto-lanjut JP</span>
                </label>
            </div>
        </div>

        {{-- Baris Filter Tingkat + Kelas + Set Hari Cepat --}}
        <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="shrink-0 text-[11px] font-semibold text-gray-500 dark:text-gray-400 pe-0.5">Tingkat:</span>
                @foreach(['' => 'Semua', 'X' => 'Kelas X', 'XI' => 'Kelas XI', 'XII' => 'Kelas XII'] as $tCode => $tLabel)
                    <button type="button"
                            @click="filterTingkat = @js($tCode); filterKelasId = ''"
                            :class="filterTingkat === @js($tCode)
                                ? 'border-brand-500 bg-brand-500 text-white shadow-theme-xs'
                                : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                            class="inline-flex h-9 shrink-0 items-center justify-center rounded-xl border px-2.5 text-xs font-semibold transition cursor-pointer">
                        {{ $tLabel }}
                    </button>
                @endforeach

                <select x-model="filterKelasId"
                        class="h-9 rounded-xl border border-gray-200 bg-white px-2.5 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 cursor-pointer">
                    <option value="">-- Semua Kelas (X, XI, XII) --</option>
                    @foreach($kelasList as $kl)
                        <option value="{{ $kl->id }}">{{ $kl->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                <span class="shrink-0 text-[11px] font-semibold text-gray-500 dark:text-gray-400 pe-0.5">Set Hari Cepat:</span>
                @foreach($hariList as $h)
                    <button type="button"
                            @click="applyBatchHari(@js($h))"
                            :class="batchHari === @js($h)
                                ? 'border-brand-500 bg-brand-500 text-white shadow-theme-xs'
                                : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                            class="inline-flex h-9 shrink-0 items-center justify-center rounded-xl border px-2.5 text-xs font-semibold transition cursor-pointer">
                        {{ $h }}
                    </button>
                @endforeach
                <span class="ms-1 hidden sm:inline shrink-0 rounded-lg bg-gray-100 px-2.5 py-1 text-[11px] text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                    <strong class="text-gray-900 dark:text-white" x-text="filteredRows().length"></strong> plotting
                </span>
            </div>
        </div>
    </div>

    {{-- Desktop Table Mode (Compact 1-Line Controls + Sticky Identity Column) --}}
    <div class="hidden md:block max-w-full overflow-x-auto custom-scrollbar">
        <table data-no-responsive class="w-full min-w-[1040px] text-start border-collapse">
            <thead>
                <tr class="border-b border-gray-200 bg-gray-50/90 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-900/90 dark:text-gray-400">
                    <th class="sticky start-0 z-10 min-w-[270px] max-w-[310px] border-e border-gray-200 bg-gray-50 px-4 py-3 text-start shadow-[2px_0_8px_-2px_rgba(0,0,0,0.06)] dark:border-gray-800 dark:bg-gray-900">
                        Kelas, Mapel &amp; Guru (Otomatis)
                    </th>
                    <th class="px-3 py-3 text-start w-32">Hari</th>
                    <th class="px-3 py-3 text-start w-[390px]">Jam Pelajaran (Preset / Mulai–Selesai)</th>
                    <th class="px-3 py-3 text-start w-36">Ruangan</th>
                    <th class="px-4 py-3 text-end w-28">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-xs dark:divide-gray-800">
                <template x-for="(r, idx) in filteredRows()" :key="r.id">
                    <tr class="group transition align-middle" :class="r.error ? 'bg-error-50/40 dark:bg-error-500/[0.06]' : 'hover:bg-gray-50/60 dark:hover:bg-white/[0.02]'">
                        <td class="sticky start-0 z-10 border-e border-gray-100 px-4 py-2.5 shadow-[2px_0_8px_-2px_rgba(0,0,0,0.05)] transition dark:border-gray-800"
                            :class="r.error ? 'bg-error-50 dark:bg-gray-900' : 'bg-white group-hover:bg-gray-50 dark:bg-gray-900 dark:group-hover:bg-gray-800/95'">
                            <div class="min-w-0">
                                <div class="font-bold text-gray-900 dark:text-white truncate" x-text="r.mapel_nama"></div>
                                <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400 truncate" x-text="r.gtk_nama"></div>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-md bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700 whitespace-nowrap dark:bg-brand-500/15 dark:text-brand-300" x-text="r.kelas_nama"></span>
                                    <span x-show="r.scheduled_cnt > 0" class="inline-flex items-center rounded-full bg-success-50 px-2 py-0.5 text-[10px] font-semibold text-success-700 whitespace-nowrap dark:bg-success-500/15 dark:text-success-300" x-text="r.scheduled_cnt + ' sesi terjadwal'"></span>
                                    <span x-show="r.scheduled_cnt === 0" class="inline-flex items-center rounded-full bg-warning-50 px-2 py-0.5 text-[10px] font-semibold text-warning-700 whitespace-nowrap dark:bg-warning-500/15 dark:text-warning-300">Belum diatur</span>
                                </div>
                                <div x-show="r.error" x-cloak class="mt-1 text-[11px] font-medium text-error-600 dark:text-error-400" x-text="r.error"></div>
                                <div x-show="r.saved_msg" x-cloak class="mt-1 text-[11px] font-medium text-success-600 dark:text-success-400" x-text="r.saved_msg"></div>
                            </div>
                        </td>
                        <td class="px-3 py-2.5">
                            <select x-model="r.hari" @change="r.error = ''"
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2.5 text-xs font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                @foreach($hariList as $h)
                                    <option value="{{ $h }}">{{ $h }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-3 py-2.5">
                            <div class="flex items-center gap-1.5 flex-nowrap">
                                <select @change="applyRowPreset(r, $event.target.value)"
                                    class="h-10 w-36 shrink-0 rounded-xl border border-gray-200 bg-gray-50 px-2.5 text-xs font-medium text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                    <option value="">Preset JP...</option>
                                    @foreach($slotPresets as $p)
                                        <option value="{{ $p['mulai'] }}|{{ $p['selesai'] }}">{{ $p['label'] }}</option>
                                    @endforeach
                                </select>
                                <div class="w-[104px] shrink-0">
                                    <input type="time" x-model="r.jam_mulai" @change="r.error = ''"
                                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2.5 text-xs font-mono text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                </div>
                                <span class="shrink-0 text-gray-400">–</span>
                                <div class="w-[104px] shrink-0">
                                    <input type="time" x-model="r.jam_selesai" @change="r.error = ''"
                                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2.5 text-xs font-mono text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-2.5">
                            <input type="text" x-model="r.ruangan" :placeholder="r.kelas_nama"
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                        </td>
                        <td class="px-4 py-2.5 text-end whitespace-nowrap">
                            <button type="button" @click="saveRow(r)" :disabled="r.saving"
                                class="inline-flex h-10 min-w-[88px] items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-3.5 text-xs font-semibold text-white hover:bg-brand-600 disabled:opacity-50 transition cursor-pointer">
                                <span x-text="r.saving ? 'Menyimpan...' : (r.scheduled_cnt > 0 ? '+ Sesi' : 'Simpan')"></span>
                            </button>
                        </td>
                    </tr>
                </template>
                <tr x-show="filteredRows().length === 0">
                    <td colspan="5" class="px-5 py-10 text-center text-xs text-gray-400">
                        <span x-show="rows.length === 0">Belum ada data plotting Guru Mapel di TA aktif. Jalankan sinkronisasi Dapodik terlebih dahulu.</span>
                        <span x-show="rows.length > 0">Semua plotting Guru Mapel sesuai filter sudah terjadwal! Klik tab <strong>Tabel</strong> atau <strong>Grid</strong> untuk melihat hasil jadwal.</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Mobile Card Accordion Mode (Prinsip 3, 4, 5: 0px horizontal scroll, tap untuk atur jadwal) --}}
    <div class="space-y-3 p-3.5 md:hidden">
        <template x-for="r in filteredRows()" :key="'m-' + r.id">
            <article class="overflow-hidden rounded-2xl border transition"
                     :class="r.error
                        ? 'border-error-300 bg-error-50/30 dark:border-error-500/40 dark:bg-error-500/[0.06]'
                        : (isExpanded(r.id) ? 'border-brand-300 bg-white dark:border-brand-500/40 dark:bg-gray-900' : 'border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900/60')">
                <button type="button" @click="toggleExpand(r.id)" :aria-expanded="isExpanded(r.id)"
                        class="flex min-h-[76px] w-full items-center justify-between gap-2.5 px-3.5 py-3 text-start cursor-pointer">
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-xs font-extrabold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300" x-text="r.tingkat || 'Kls'"></div>
                        <div class="min-w-0 flex-1">
                            <div class="text-sm font-bold leading-snug text-gray-900 dark:text-white line-clamp-2" x-text="r.mapel_nama"></div>
                            <div class="mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400" x-text="r.kelas_nama + ' • ' + r.gtk_nama"></div>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-1.5">
                        <div class="text-end">
                            <span x-show="r.scheduled_cnt > 0" class="inline-flex rounded-full bg-success-50 px-2.5 py-0.5 text-[11px] font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-300" x-text="r.scheduled_cnt + ' sesi'"></span>
                            <span x-show="r.scheduled_cnt === 0" class="inline-flex rounded-full bg-warning-50 px-2.5 py-0.5 text-[11px] font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">Belum diatur</span>
                            <div class="mt-1 font-mono text-[11px] font-bold text-brand-600 dark:text-brand-400" x-text="r.hari + ' ' + r.jam_mulai"></div>
                        </div>
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl text-gray-400 transition-transform duration-200"
                              :class="isExpanded(r.id) ? 'rotate-180 bg-brand-50 text-brand-500 dark:bg-brand-500/15' : ''">
                            <x-svg.chevron-down class="size-4" />
                        </span>
                    </div>
                </button>

                <div x-show="isExpanded(r.id)" x-cloak x-transition
                     class="border-t border-gray-100 bg-gray-50/75 p-3.5 space-y-3 dark:border-gray-800 dark:bg-gray-900/50">
                    <div x-show="r.error" x-cloak class="rounded-xl border border-error-200 bg-error-50 px-3 py-2 text-xs font-medium text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300" x-text="r.error"></div>
                    <div x-show="r.saved_msg" x-cloak class="rounded-xl border border-success-200 bg-success-50 px-3 py-2 text-xs font-medium text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300" x-text="r.saved_msg"></div>

                    <!-- Pilih Hari 1-Tap -->
                    <div>
                        <span class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1.5">Pilih Hari</span>
                        <div class="grid grid-cols-5 gap-1">
                            @foreach($hariList as $h)
                                <button type="button" @click="r.hari = @js($h); r.error = ''"
                                        :class="r.hari === @js($h) ? 'border-brand-500 bg-brand-500 text-white' : 'border-gray-200 bg-white text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                                        class="inline-flex min-h-11 items-center justify-center rounded-xl border text-[11px] font-semibold cursor-pointer">
                                    {{ substr($h, 0, 3) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Preset JP 1-Tap -->
                    <div>
                        <span class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1.5">Preset Jam Pelajaran</span>
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach($slotPresets as $p)
                                <button type="button"
                                        @click="r.jam_mulai = @js($p['mulai']); r.jam_selesai = @js($p['selesai']); r.error = ''"
                                        :class="r.jam_mulai === @js($p['mulai']) && r.jam_selesai === @js($p['selesai'])
                                            ? 'border-brand-500 bg-brand-500 text-white'
                                            : 'border-brand-200 bg-white text-brand-700 dark:border-brand-500/30 dark:bg-gray-800 dark:text-brand-300'"
                                        class="inline-flex min-h-11 items-center justify-center rounded-xl border px-2 text-[11px] font-semibold cursor-pointer">
                                    {{ $p['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- Custom Jam & Ruangan -->
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Jam Mulai</label>
                            <input type="time" x-model="r.jam_mulai" @change="r.error = ''"
                                   class="h-11 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-mono text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Jam Selesai</label>
                            <input type="time" x-model="r.jam_selesai" @change="r.error = ''"
                                   class="h-11 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-mono text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                    </div>

                    <div class="flex items-end gap-2">
                        <div class="flex-1">
                            <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1">Ruangan</label>
                            <input type="text" x-model="r.ruangan" :placeholder="r.kelas_nama"
                                   class="h-11 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <button type="button" @click="saveRow(r)" :disabled="r.saving"
                                class="inline-flex h-11 min-w-[112px] shrink-0 items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-4 text-xs font-semibold text-white hover:bg-brand-600 disabled:opacity-50 transition cursor-pointer">
                            <x-svg.check class="size-4 shrink-0" />
                            <span x-text="r.saving ? 'Menyimpan...' : (r.scheduled_cnt > 0 ? '+ Sesi' : 'Simpan')"></span>
                        </button>
                    </div>
                </div>
            </article>
        </template>

        <div x-show="filteredRows().length === 0" class="rounded-2xl border border-dashed border-gray-200 px-4 py-10 text-center text-xs text-gray-400 dark:border-gray-800">
            <span x-show="rows.length === 0">Belum ada data plotting Guru Mapel di TA aktif.</span>
            <span x-show="rows.length > 0">Semua plotting Guru Mapel sesuai filter sudah terjadwal!</span>
        </div>
    </div>
</div>

<script>
window.__plottingPanel = function () {
    const storeUrl = @js($jadwalBaseUrl . '/store');
    return {
        onlyUnscheduled: {{ $unscheduledCount > 0 ? 'true' : 'false' }},
        autoAdvanceJp: true,
        quickSearch: '',
        filterTingkat: @js((string) ($selected_tingkat ?? '')),
        filterKelasId: @js((string) ($selected_kelas ?? '')),
        batchHari: @js((string) ($selected_hari ?: 'Senin')),
        expandedIds: [],
        presets: @js($slotPresets),
        rows: @js($plottingRowsJson),

        filteredRows() {
            const q = (this.quickSearch || '').trim().toLowerCase();
            return this.rows.filter((r) => {
                if (this.onlyUnscheduled && r.scheduled_cnt > 0) return false;
                if (this.filterTingkat && r.tingkat !== this.filterTingkat) return false;
                if (this.filterKelasId && String(r.kelas_id) !== String(this.filterKelasId)) return false;
                if (!q) return true;
                return r.kelas_nama.toLowerCase().includes(q)
                    || r.mapel_nama.toLowerCase().includes(q)
                    || r.gtk_nama.toLowerCase().includes(q);
            });
        },

        isExpanded(id) {
            return this.expandedIds.includes(id);
        },

        toggleExpand(id) {
            this.expandedIds = this.expandedIds.includes(id)
                ? this.expandedIds.filter((x) => x !== id)
                : [...this.expandedIds, id];
        },

        applyBatchHari(hari) {
            this.batchHari = hari;
            this.filteredRows().forEach((r) => {
                if (!r.saved_msg) {
                    r.hari = hari;
                    r.error = '';
                }
            });
        },

        applyRowPreset(r, val) {
            if (!val || !val.includes('|')) return;
            const [m, s] = val.split('|');
            r.jam_mulai = m;
            r.jam_selesai = s;
            r.error = '';
        },

        isAgamaName(name) {
            return /(agama|budi\s*pekerti|katolik|protestan|kristen|islam|hindu|buddha|budha|konghucu|\bpai\b|\bpak\b|\bpah\b|\bpab\b)/i.test(String(name || ''));
        },

        advanceNextRowForClass(savedRow) {
            if (!this.autoAdvanceJp) return;
            let syncedAgamaCount = 0;

            if (this.isAgamaName(savedRow.mapel_nama)) {
                this.rows.forEach((other) => {
                    if (
                        other.id !== savedRow.id
                        && other.kelas_id === savedRow.kelas_id
                        && other.scheduled_cnt === 0
                        && other.gtk_id !== savedRow.gtk_id
                        && this.isAgamaName(other.mapel_nama)
                    ) {
                        other.hari = savedRow.hari;
                        other.jam_mulai = savedRow.jam_mulai;
                        other.jam_selesai = savedRow.jam_selesai;
                        other.error = '';
                        syncedAgamaCount++;
                    }
                });
                if (syncedAgamaCount > 0) {
                    savedRow.saved_msg += ' • ' + syncedAgamaCount + ' mapel agama paralel kelas ini disamakan jamnya';
                    return;
                }
            }

            const idx = this.presets.findIndex((p) => p.mulai === savedRow.jam_mulai && p.selesai === savedRow.jam_selesai);
            if (idx < 0 || idx + 1 >= this.presets.length) return;
            const nextPreset = this.presets[idx + 1];
            const nextRow = this.rows.find((other) =>
                other.id !== savedRow.id
                && other.kelas_id === savedRow.kelas_id
                && other.scheduled_cnt === 0
                && other.hari === savedRow.hari
                && !this.isAgamaName(other.mapel_nama)
            );
            if (nextRow) {
                nextRow.jam_mulai = nextPreset.mulai;
                nextRow.jam_selesai = nextPreset.selesai;
            }
        },

        async saveRow(r) {
            if (!r.hari || !r.jam_mulai || !r.jam_selesai) {
                r.error = 'Hari, Jam Mulai, dan Jam Selesai wajib diisi.';
                return;
            }
            r.saving = true;
            r.error = '';
            r.saved_msg = '';
            try {
                const csrf = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                const body = new FormData();
                body.append('_token', csrf);
                body.append('guru_mapel_id', String(r.id));
                body.append('kelas_id', r.kelas_id);
                body.append('mata_pelajaran_id', r.mapel_id);
                body.append('gtk_id', r.gtk_id);
                body.append('hari', r.hari);
                body.append('jam_mulai', r.jam_mulai);
                body.append('jam_selesai', r.jam_selesai);
                body.append('ruangan', r.ruangan || r.kelas_nama);

                const res = await fetch(storeUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
                    body
                });
                const d = await res.json();
                if (!res.ok || d.status !== 'ok') {
                    r.error = d.message || 'Bentrok atau gagal menyimpan jadwal.';
                } else {
                    r.scheduled_cnt++;
                    r.saved_msg = 'Tersimpan (' + r.hari + ' ' + r.jam_mulai + '–' + r.jam_selesai + ')';
                    this.advanceNextRowForClass(r);
                }
            } catch (_) {
                r.error = 'Kesalahan jaringan saat menyimpan jadwal.';
            }
            r.saving = false;
        }
    };
};
</script>
