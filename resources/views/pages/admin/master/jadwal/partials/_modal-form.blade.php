<!-- Modal Tambah / Edit Jadwal Pintar (1-Klik Plotting GTK + Pill Hari + Preset JP + Simpan & Lanjut) -->
<div x-cloak x-show="formModal" @keydown.escape.window="closeFormModal()" class="fixed inset-0 z-99999 flex items-end sm:items-center justify-center p-0 sm:p-5">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="closeFormModal()"></div>
    <div class="relative z-10 flex max-h-[94vh] w-full max-w-2xl flex-col rounded-t-3xl sm:rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <!-- Sticky Modal Header -->
        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3.5 sm:px-5 sm:py-4 dark:border-gray-800">
            <div class="min-w-0">
                <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="editId ? 'Edit Jadwal Pelajaran' : 'Tambah Jadwal Cepat'"></h3>
                <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                    Pilih plotting GTK dalam 1 klik atau atur manual — bentrok dicek otomatis secara real-time.
                </p>
            </div>
            <button type="button" @click="closeFormModal()" aria-label="Tutup modal"
                class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 dark:hover:text-gray-200 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>

        <!-- Scrollable Form Body -->
        <form @submit.prevent="submitForm('close')" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4 custom-scrollbar">
            <!-- Instant Feedback Banners -->
            <div x-show="formSuccess" x-cloak class="flex items-center gap-2 rounded-xl border border-success-200 bg-success-50 px-3.5 py-2.5 text-xs font-semibold text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300">
                <x-svg.check-circle class="size-4 shrink-0" />
                <span x-text="formSuccess"></span>
            </div>
            <div x-show="isCurrentMapelAgama" x-cloak class="flex items-start gap-2 rounded-xl border border-brand-200 bg-brand-50/70 px-3.5 py-2.5 text-xs text-brand-800 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200">
                <x-svg.info class="size-4 shrink-0 mt-0.5 text-brand-600 dark:text-brand-400" />
                <span><strong>Jam Agama Paralel:</strong> Katolik, Protestan, dan Islam dapat dijadwalkan bersamaan di jam &amp; kelas yang sama dengan guru berbeda (bukan bentrok kelas).</span>
            </div>
            <div x-show="conflictStatus === 'conflict'" x-cloak class="flex items-start gap-2 rounded-xl border border-error-200 bg-error-50 px-3.5 py-2.5 text-xs font-medium text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300">
                <x-svg.alert class="size-4 shrink-0 mt-0.5" />
                <span x-text="conflictMessage"></span>
            </div>
            <div x-show="conflictStatus === 'ok'" x-cloak class="flex items-center gap-2 rounded-xl border border-success-200 bg-success-50 px-3.5 py-2.5 text-xs font-medium text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300">
                <x-svg.check class="size-4 shrink-0" />
                <span x-text="conflictMessage"></span>
            </div>
            <div x-show="formError" x-cloak class="rounded-xl border border-error-200 bg-error-50 px-3.5 py-2.5 text-xs font-semibold text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300" x-text="formError"></div>

            <!-- 1-Klik Shortcut: Pilih Cepat dari Plotting GTK (Auto-isi Kelas + Mapel + Guru) -->
            <div x-show="!editId" class="relative rounded-2xl border border-brand-200/80 bg-brand-50/40 p-3 dark:border-brand-500/25 dark:bg-brand-500/[0.06]" @click.outside="quickPlotOpen = false">
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-700 dark:text-brand-300">
                        <x-svg.sparkles class="size-4 shrink-0" />
                        <span>Isi Instan dari Plotting GTK (1 Klik)</span>
                    </label>
                    <span class="text-[10px] font-medium text-brand-600/80 dark:text-brand-400">Opsional</span>
                </div>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-gray-400">
                        <x-svg.search class="size-4" />
                    </span>
                    <input type="text"
                           x-model="quickPlotQuery"
                           @focus="quickPlotOpen = true; ddOpen = ''"
                           @input="quickPlotOpen = true"
                           placeholder="Ketik kelas, mapel, atau nama guru (contoh: X-A Matematika)..."
                           class="h-11 w-full rounded-xl border border-brand-200 bg-white ps-9 pe-3 text-xs text-gray-800 placeholder:text-gray-400 focus:border-brand-500 focus:outline-hidden dark:border-brand-500/30 dark:bg-gray-900 dark:text-white" />
                </div>
                <div x-show="quickPlotOpen" x-cloak x-transition
                     class="mt-1.5 max-h-48 overflow-y-auto rounded-xl border border-gray-200 bg-white p-1 shadow-theme-lg dark:border-gray-700 dark:bg-gray-900 custom-scrollbar">
                    <template x-for="p in filteredQuickPlottings" :key="p.id">
                        <button type="button" @click="applyQuickPlotting(p)"
                                class="flex min-h-11 w-full items-center justify-between gap-2 rounded-lg px-3 py-2 text-start text-xs hover:bg-brand-50 dark:hover:bg-brand-500/15 transition cursor-pointer">
                            <div class="min-w-0">
                                <span class="font-bold text-gray-900 dark:text-white" x-text="p.mapel_nama"></span>
                                <span class="text-gray-500 dark:text-gray-400" x-text="' — ' + p.gtk_nama"></span>
                            </div>
                            <span class="shrink-0 rounded-md bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700 dark:bg-brand-500/20 dark:text-brand-300" x-text="p.kelas_nama"></span>
                        </button>
                    </template>
                    <div x-show="filteredQuickPlottings.length === 0" class="px-3 py-3 text-center text-[11px] text-gray-400">
                        Tidak ada plotting cocok — Anda tetap bisa pilih Kelas, Mapel, dan Guru secara manual di bawah.
                    </div>
                </div>
                <div x-show="autoFillHint" x-cloak class="mt-1.5 text-[11px] font-medium text-brand-700 dark:text-brand-300" x-text="autoFillHint"></div>
            </div>

            <!-- Searchable Kelas, Mata Pelajaran, Guru Pengampu (Touch Target >= 44px) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <!-- Kelas (Searchable) -->
                <div class="relative" @click.outside="ddOpen === 'kelas' && (ddOpen = '')">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kelas <span class="text-error-500">*</span></label>
                    <button type="button" @click="toggleDd('kelas')"
                            class="flex h-11 w-full items-center justify-between gap-2 rounded-xl border border-gray-300 bg-white px-3 text-start text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white cursor-pointer">
                        <span class="truncate" :class="form.kelas_id ? 'font-semibold' : 'text-gray-400'" x-text="selectedLabel('kelas', '-- Pilih Kelas --')"></span>
                        <x-svg.chevron-down class="size-4 shrink-0 text-gray-400" />
                    </button>
                    <div x-show="ddOpen === 'kelas'" x-cloak x-transition class="mt-1 sm:absolute sm:start-0 sm:top-full z-50 w-full rounded-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div class="p-2 border-b border-gray-100 dark:border-gray-800">
                            <input type="text" x-ref="searchKelas" x-model="ddQuery.kelas" placeholder="Cari kelas..." class="h-10 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div class="max-h-52 overflow-y-auto p-1 custom-scrollbar">
                            <template x-for="opt in filteredOpts('kelas')" :key="opt.id">
                                <button type="button" @click="pickOpt('kelas', opt.id)"
                                        :class="String(form.kelas_id) === String(opt.id) ? 'bg-brand-50 text-brand-700 font-semibold dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800'"
                                        class="flex min-h-10 w-full items-center rounded-lg px-2.5 py-2 text-start text-xs transition cursor-pointer" x-text="opt.label"></button>
                            </template>
                            <div x-show="filteredOpts('kelas').length === 0" class="px-3 py-3 text-center text-[11px] text-gray-400">Tidak ditemukan</div>
                        </div>
                    </div>
                </div>

                <!-- Mata Pelajaran (Searchable + Plotted Priority) -->
                <div class="relative" @click.outside="ddOpen === 'mapel' && (ddOpen = '')">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Mata Pelajaran <span class="text-error-500">*</span></label>
                    <button type="button" @click="toggleDd('mapel')"
                            class="flex h-11 w-full items-center justify-between gap-2 rounded-xl border border-gray-300 bg-white px-3 text-start text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white cursor-pointer">
                        <span class="truncate" :class="form.mata_pelajaran_id ? 'font-semibold' : 'text-gray-400'" x-text="selectedLabel('mapel', '-- Pilih Mapel --')"></span>
                        <x-svg.chevron-down class="size-4 shrink-0 text-gray-400" />
                    </button>
                    <div x-show="ddOpen === 'mapel'" x-cloak x-transition class="mt-1 sm:absolute sm:start-0 sm:top-full z-50 w-full sm:min-w-[250px] rounded-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div class="p-2 border-b border-gray-100 dark:border-gray-800">
                            <input type="text" x-ref="searchMapel" x-model="ddQuery.mapel" placeholder="Ketik nama mapel..." class="h-10 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div class="max-h-56 overflow-y-auto p-1 custom-scrollbar">
                            <template x-for="opt in filteredOpts('mapel')" :key="opt.id">
                                <button type="button" @click="pickOpt('mapel', opt.id)"
                                        :class="String(form.mata_pelajaran_id) === String(opt.id) ? 'bg-brand-50 text-brand-700 font-semibold dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800'"
                                        class="flex min-h-10 w-full items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-start text-xs transition cursor-pointer">
                                    <span class="truncate" x-text="opt.label"></span>
                                    <span x-show="isPlottedOption('mapel', opt.id)" class="shrink-0 rounded bg-success-50 px-1.5 py-0.5 text-[10px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-300">Plot</span>
                                </button>
                            </template>
                            <div x-show="filteredOpts('mapel').length === 0" class="px-3 py-3 text-center text-[11px] text-gray-400">Mapel tidak ditemukan</div>
                        </div>
                    </div>
                </div>

                <!-- Guru Pengampu (Searchable + Auto-fill from Plotting) -->
                <div class="relative" @click.outside="ddOpen === 'gtk' && (ddOpen = '')">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Guru Pengampu <span class="text-error-500">*</span></label>
                    <button type="button" @click="toggleDd('gtk')"
                            class="flex h-11 w-full items-center justify-between gap-2 rounded-xl border border-gray-300 bg-white px-3 text-start text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white cursor-pointer">
                        <span class="truncate" :class="form.gtk_id ? 'font-semibold' : 'text-gray-400'" x-text="selectedLabel('gtk', '-- Pilih Guru --')"></span>
                        <x-svg.chevron-down class="size-4 shrink-0 text-gray-400" />
                    </button>
                    <div x-show="ddOpen === 'gtk'" x-cloak x-transition class="mt-1 sm:absolute sm:end-0 sm:top-full z-50 w-full sm:min-w-[260px] rounded-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div class="p-2 border-b border-gray-100 dark:border-gray-800">
                            <input type="text" x-ref="searchGtk" x-model="ddQuery.gtk" placeholder="Ketik nama guru..." class="h-10 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div class="max-h-56 overflow-y-auto p-1 custom-scrollbar">
                            <template x-for="opt in filteredOpts('gtk')" :key="opt.id">
                                <button type="button" @click="pickOpt('gtk', opt.id)"
                                        :class="String(form.gtk_id) === String(opt.id) ? 'bg-brand-50 text-brand-700 font-semibold dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800'"
                                        class="flex min-h-10 w-full items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-start text-xs transition cursor-pointer">
                                    <span class="truncate" x-text="opt.label"></span>
                                    <span x-show="isPlottedOption('gtk', opt.id)" class="shrink-0 rounded bg-success-50 px-1.5 py-0.5 text-[10px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-300">Plot</span>
                                </button>
                            </template>
                            <div x-show="filteredOpts('gtk').length === 0" class="px-3 py-3 text-center text-[11px] text-gray-400">Guru tidak ditemukan</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pilih Hari 1-Tap (Pill Segmented Buttons >= 44px) -->
            <div>
                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">Hari <span class="text-error-500">*</span></label>
                <div class="grid grid-cols-5 gap-1.5">
                    @foreach($hariList as $h)
                        <button type="button"
                                @click="form.hari = @js($h); checkLiveConflict()"
                                :class="form.hari === @js($h)
                                    ? 'border-brand-500 bg-brand-500 text-white shadow-theme-xs'
                                    : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                                class="inline-flex min-h-11 items-center justify-center rounded-xl border px-2 text-xs font-semibold transition cursor-pointer">
                            {{ $h }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Preset Jam Pelajaran (1 Klik, Active Highlight, Thumb-Friendly >= 44px) -->
            <div>
                <div class="flex items-center justify-between gap-2 mb-1.5">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Preset Jam Pelajaran (1 Klik)</label>
                    <span x-show="slotDurationLabel" class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300" x-text="slotDurationLabel"></span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    @foreach($slotPresets as $p)
                        <button type="button"
                                data-mulai="{{ $p['mulai'] }}"
                                data-selesai="{{ $p['selesai'] }}"
                                @click="applyPreset($el.dataset.mulai, $el.dataset.selesai)"
                                :class="isActivePreset(@js($p['mulai']), @js($p['selesai']))
                                    ? 'border-brand-500 bg-brand-500 text-white shadow-theme-xs'
                                    : 'border-brand-200 bg-brand-50/60 text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300'"
                                class="inline-flex min-h-11 items-center justify-center rounded-xl border px-2.5 py-1.5 text-[11px] font-semibold transition cursor-pointer">
                            {{ $p['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Jam Mulai, Jam Selesai, Ruangan (Custom Time Adjustment) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Jam Mulai <span class="text-error-500">*</span></label>
                    <input type="time" x-ref="jamMulai" x-model="form.jam_mulai" @change="checkLiveConflict()" required
                           class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs font-mono text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Jam Selesai <span class="text-error-500">*</span></label>
                    <input type="time" x-ref="jamSelesai" x-model="form.jam_selesai" @change="checkLiveConflict()" required
                           class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs font-mono text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Ruangan (Opsional)</label>
                    <input type="text" x-model="form.ruangan" placeholder="Kosong = auto nama kelas"
                           class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
            </div>

            <!-- Sticky-Feel Action Footer (Thumb-Friendly >= 44px) -->
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                <button type="button" @click="closeFormModal()"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-gray-200 px-4 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">
                    <span x-text="hasMutated ? 'Selesai & Muat Ulang' : 'Batal'"></span>
                </button>
                <button type="button"
                        x-show="!editId && isCurrentMapelAgama"
                        x-cloak
                        @click="submitForm('same_slot_agama')"
                        :disabled="saving || conflictStatus === 'conflict'"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl border border-success-500 bg-success-50 px-4 text-xs font-semibold text-success-700 hover:bg-success-100 disabled:opacity-50 dark:border-success-400 dark:bg-success-500/15 dark:text-success-300 transition cursor-pointer">
                    <x-svg.users class="size-4 shrink-0" />
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan & Agama Lain (Jam Sama)'"></span>
                </button>
                <button type="button"
                        x-show="!editId"
                        @click="submitForm('next_slot')"
                        :disabled="saving || conflictStatus === 'conflict'"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl border border-brand-500 bg-brand-50 px-4 text-xs font-semibold text-brand-700 hover:bg-brand-100 disabled:opacity-50 dark:border-brand-400 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                    <x-svg.plus class="size-4 shrink-0" />
                    <span x-text="saving ? 'Menyimpan...' : 'Simpan & Lanjut Slot'"></span>
                </button>
                <button type="submit"
                        :disabled="saving || conflictStatus === 'conflict'"
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-xl bg-brand-500 px-5 text-xs font-semibold text-white hover:bg-brand-600 disabled:opacity-50 transition cursor-pointer">
                    <x-svg.check class="size-4 shrink-0" />
                    <span x-text="saving ? 'Menyimpan...' : (editId ? 'Perbarui Jadwal' : 'Simpan Jadwal')"></span>
                </button>
            </div>
        </form>
    </div>
</div>
