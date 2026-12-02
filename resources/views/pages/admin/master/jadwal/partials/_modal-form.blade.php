<!-- Modal Tambah / Edit Jadwal Pintar (Auto-Plotting + Searchable Select + Live Cek Bentrok) -->
<div x-cloak x-show="formModal" @keydown.escape.window="formModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-3 sm:p-5">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="formModal = false"></div>
    <div class="relative z-10 w-full max-w-2xl overflow-visible rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white" x-text="editId ? 'Edit Jadwal Pelajaran' : 'Tambah Jadwal Pelajaran'"></h3>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Relasi Guru–Mapel–Kelas dibuat otomatis &amp; bentrok dicek secara real-time.</p>
            </div>
            <button type="button" @click="formModal = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer">
                <x-svg.x class="size-5" />
            </button>
        </div>

        <form @submit.prevent="submitForm()" class="p-5 space-y-4">
            <!-- Live Conflict Status Banner -->
            <div x-show="conflictStatus === 'conflict'" class="rounded-xl border border-error-200 bg-error-50 px-3.5 py-2.5 text-xs font-medium text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300" x-text="conflictMessage"></div>
            <div x-show="conflictStatus === 'ok'" class="rounded-xl border border-success-200 bg-success-50 px-3.5 py-2.5 text-xs font-medium text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300" x-text="conflictMessage"></div>
            <div x-show="formError" class="rounded-xl border border-error-200 bg-error-50 px-3.5 py-2.5 text-xs font-semibold text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300" x-text="formError"></div>

            <!-- Searchable Kelas, Mata Pelajaran, Guru Pengampu -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <!-- Kelas (Searchable) -->
                <div class="relative" @click.outside="ddOpen === 'kelas' && (ddOpen = '')">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kelas <span class="text-error-500">*</span></label>
                    <button type="button" @click="toggleDd('kelas')"
                            class="flex h-10 w-full items-center justify-between gap-2 rounded-xl border border-gray-300 bg-white px-3 text-start text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white cursor-pointer">
                        <span class="truncate" :class="form.kelas_id ? 'font-medium' : 'text-gray-400'" x-text="selectedLabel('kelas', '-- Pilih Kelas --')"></span>
                        <svg class="size-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="none"><path d="M5 7.5L10 12.5L15 7.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <div x-show="ddOpen === 'kelas'" x-transition class="absolute start-0 top-full z-50 mt-1 w-full rounded-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div class="p-2 border-b border-gray-100 dark:border-gray-800">
                            <input type="text" x-ref="searchKelas" x-model="ddQuery.kelas" placeholder="Cari kelas..." class="h-8 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div class="max-h-52 overflow-y-auto p-1 custom-scrollbar">
                            <template x-for="opt in filteredOpts('kelas')" :key="opt.id">
                                <button type="button" @click="pickOpt('kelas', opt.id)"
                                        :class="String(form.kelas_id) === String(opt.id) ? 'bg-brand-50 text-brand-700 font-semibold dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800'"
                                        class="flex w-full items-center rounded-lg px-2.5 py-2 text-start text-xs transition cursor-pointer" x-text="opt.label"></button>
                            </template>
                            <div x-show="filteredOpts('kelas').length === 0" class="px-3 py-3 text-center text-[11px] text-gray-400">Tidak ditemukan</div>
                        </div>
                    </div>
                </div>

                <!-- Mata Pelajaran (Searchable) -->
                <div class="relative" @click.outside="ddOpen === 'mapel' && (ddOpen = '')">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Mata Pelajaran <span class="text-error-500">*</span></label>
                    <button type="button" @click="toggleDd('mapel')"
                            class="flex h-10 w-full items-center justify-between gap-2 rounded-xl border border-gray-300 bg-white px-3 text-start text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white cursor-pointer">
                        <span class="truncate" :class="form.mata_pelajaran_id ? 'font-medium' : 'text-gray-400'" x-text="selectedLabel('mapel', '-- Pilih Mapel --')"></span>
                        <svg class="size-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="none"><path d="M5 7.5L10 12.5L15 7.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <div x-show="ddOpen === 'mapel'" x-transition class="absolute start-0 top-full z-50 mt-1 w-full sm:min-w-[240px] rounded-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div class="p-2 border-b border-gray-100 dark:border-gray-800">
                            <input type="text" x-ref="searchMapel" x-model="ddQuery.mapel" placeholder="Ketik nama mapel..." class="h-8 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div class="max-h-56 overflow-y-auto p-1 custom-scrollbar">
                            <template x-for="opt in filteredOpts('mapel')" :key="opt.id">
                                <button type="button" @click="pickOpt('mapel', opt.id)"
                                        :class="String(form.mata_pelajaran_id) === String(opt.id) ? 'bg-brand-50 text-brand-700 font-semibold dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800'"
                                        class="flex w-full items-center rounded-lg px-2.5 py-2 text-start text-xs transition cursor-pointer" x-text="opt.label"></button>
                            </template>
                            <div x-show="filteredOpts('mapel').length === 0" class="px-3 py-3 text-center text-[11px] text-gray-400">Mapel tidak ditemukan</div>
                        </div>
                    </div>
                </div>

                <!-- Guru Pengampu (Searchable) -->
                <div class="relative" @click.outside="ddOpen === 'gtk' && (ddOpen = '')">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Guru Pengampu <span class="text-error-500">*</span></label>
                    <button type="button" @click="toggleDd('gtk')"
                            class="flex h-10 w-full items-center justify-between gap-2 rounded-xl border border-gray-300 bg-white px-3 text-start text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white cursor-pointer">
                        <span class="truncate" :class="form.gtk_id ? 'font-medium' : 'text-gray-400'" x-text="selectedLabel('gtk', '-- Pilih Guru --')"></span>
                        <svg class="size-4 shrink-0 text-gray-400" viewBox="0 0 20 20" fill="none"><path d="M5 7.5L10 12.5L15 7.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <div x-show="ddOpen === 'gtk'" x-transition class="absolute end-0 top-full z-50 mt-1 w-full sm:min-w-[250px] rounded-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-700 dark:bg-gray-900">
                        <div class="p-2 border-b border-gray-100 dark:border-gray-800">
                            <input type="text" x-ref="searchGtk" x-model="ddQuery.gtk" placeholder="Ketik nama guru..." class="h-8 w-full rounded-lg border border-gray-200 bg-gray-50 px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        </div>
                        <div class="max-h-56 overflow-y-auto p-1 custom-scrollbar">
                            <template x-for="opt in filteredOpts('gtk')" :key="opt.id">
                                <button type="button" @click="pickOpt('gtk', opt.id)"
                                        :class="String(form.gtk_id) === String(opt.id) ? 'bg-brand-50 text-brand-700 font-semibold dark:bg-brand-500/20 dark:text-brand-300' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800'"
                                        class="flex w-full items-center rounded-lg px-2.5 py-2 text-start text-xs transition cursor-pointer" x-text="opt.label"></button>
                            </template>
                            <div x-show="filteredOpts('gtk').length === 0" class="px-3 py-3 text-center text-[11px] text-gray-400">Guru tidak ditemukan</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Preset Jam Pelajaran (1 Klik) -->
            <div>
                <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1.5">Preset Jam Pelajaran (Klik Cepat)</label>
                <div class="flex flex-wrap gap-1.5">
                    @foreach($slotPresets as $p)
                        <button type="button"
                                data-mulai="{{ $p['mulai'] }}"
                                data-selesai="{{ $p['selesai'] }}"
                                @click="applyPreset($el.dataset.mulai, $el.dataset.selesai)"
                                class="rounded-lg border border-brand-200 bg-brand-50/70 px-2.5 py-1 text-[11px] font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                            {{ $p['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Hari, Jam Mulai, Jam Selesai, Ruangan -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Hari <span class="text-error-500">*</span></label>
                    <select x-model="form.hari" @change="checkLiveConflict()" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        @foreach($hariList as $h)
                            <option value="{{ $h }}">{{ $h }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Jam Mulai <span class="text-error-500">*</span></label>
                    <input type="time" x-ref="jamMulai" x-model="form.jam_mulai" @change="checkLiveConflict()" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs font-mono text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Jam Selesai <span class="text-error-500">*</span></label>
                    <input type="time" x-ref="jamSelesai" x-model="form.jam_selesai" @change="checkLiveConflict()" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs font-mono text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Ruangan</label>
                    <input type="text" x-model="form.ruangan" placeholder="Auto nama kelas" class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                <button type="button" @click="formModal = false" class="min-h-10 rounded-xl border border-gray-200 px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 cursor-pointer">Batal</button>
                <button type="submit" :disabled="saving || conflictStatus === 'conflict'" class="min-h-10 rounded-xl bg-brand-500 px-5 py-2 text-xs font-semibold text-white hover:bg-brand-600 disabled:opacity-50 transition cursor-pointer">
                    <span x-text="saving ? 'Menyimpan...' : (editId ? 'Perbarui Jadwal' : 'Simpan Jadwal')"></span>
                </button>
            </div>
        </form>
    </div>
</div>
