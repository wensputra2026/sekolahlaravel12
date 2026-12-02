<!-- Modal Catatan Wali Kelas Cepat -->
<div x-cloak x-show="catatanModal" @keydown.escape.window="catatanModal = false" class="fixed inset-0 z-99999 flex items-center justify-center p-3 sm:p-5">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="catatanModal = false"></div>
    <div class="relative z-10 flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <!-- Modal Header -->
        <div class="flex items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="min-w-0">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Catatan Wali Kelas</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                    Siswa: <strong class="text-gray-800 dark:text-white" x-text="catatanSiswaNama"></strong>
                    <span class="ms-1 text-gray-400">(NISN: <span x-text="catatanSiswaNisn"></span>)</span>
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a :href="catatanFullUrl"
                   class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                    <span>Halaman Penuh</span>
                    <span class="rtl:rotate-180">&rarr;</span>
                </a>
                <button type="button" @click="catatanModal = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer" aria-label="Tutup">
                    <x-svg.x class="size-5" />
                </button>
            </div>
        </div>

        <!-- Modal Body -->
        <div class="flex-1 overflow-y-auto p-5 space-y-5 custom-scrollbar">
            <div x-show="catatanFlash" x-transition
                 :class="catatanFlashType === 'error' ? 'border-error-200 bg-error-50 text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300' : 'border-success-200 bg-success-50 text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300'"
                 class="rounded-xl border px-3.5 py-2.5 text-xs font-medium" x-text="catatanFlash"></div>

            <form @submit.prevent="submitCatatan()" class="space-y-3.5 rounded-2xl border border-gray-100 bg-gray-50/60 p-4 dark:border-gray-800 dark:bg-white/[0.02]">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tanggal</label>
                        <input type="date" x-ref="catatanDateInput" x-model="catatanTanggal" required
                               class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Kategori Perkembangan</label>
                        <select x-model="catatanPerkembangan"
                                class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="Sangat Baik">Sangat Baik</option>
                            <option value="Baik">Baik</option>
                            <option value="Perlu Bimbingan">Perlu Bimbingan</option>
                            <option value="Perlu Perhatian Khusus">Perlu Perhatian Khusus</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-semibold text-gray-500 dark:text-gray-400 mb-1.5">Template Cepat</label>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="tpl in catatanTemplates" :key="tpl.label">
                            <button type="button" @click="applyTemplate(tpl)"
                                    class="rounded-lg border border-brand-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-brand-700 hover:bg-brand-50 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300 transition cursor-pointer"
                                    x-text="'+ ' + tpl.label"></button>
                        </template>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Isi Catatan <span class="text-error-500">*</span></label>
                    <div class="overflow-hidden rounded-xl border border-gray-300 bg-white dark:border-gray-700 dark:bg-gray-900">
                        <div class="flex flex-wrap items-center gap-1 border-b border-gray-200 bg-gray-50 px-2.5 py-1.5 dark:border-gray-700 dark:bg-gray-800/80">
                            <button type="button" @mousedown.prevent="execFmt('bold')" title="Tebal (Bold)" class="inline-flex h-7 min-w-7 items-center justify-center rounded-md border border-transparent px-2 text-xs font-bold text-gray-700 hover:border-gray-300 hover:bg-white dark:text-gray-200 dark:hover:border-gray-600 dark:hover:bg-gray-700 cursor-pointer">B</button>
                            <button type="button" @mousedown.prevent="execFmt('italic')" title="Miring (Italic)" class="inline-flex h-7 min-w-7 items-center justify-center rounded-md border border-transparent px-2 text-xs italic font-serif text-gray-700 hover:border-gray-300 hover:bg-white dark:text-gray-200 dark:hover:border-gray-600 dark:hover:bg-gray-700 cursor-pointer">I</button>
                            <button type="button" @mousedown.prevent="execFmt('underline')" title="Garis Bawah" class="inline-flex h-7 min-w-7 items-center justify-center rounded-md border border-transparent px-2 text-xs underline text-gray-700 hover:border-gray-300 hover:bg-white dark:text-gray-200 dark:hover:border-gray-600 dark:hover:bg-gray-700 cursor-pointer">U</button>
                            <span class="mx-1 h-4 w-px bg-gray-200 dark:bg-gray-700"></span>
                            <button type="button" @mousedown.prevent="execFmt('insertUnorderedList')" title="Daftar Poin" class="inline-flex h-7 items-center justify-center rounded-md border border-transparent px-2 text-xs text-gray-700 hover:border-gray-300 hover:bg-white dark:text-gray-200 dark:hover:border-gray-600 dark:hover:bg-gray-700 cursor-pointer">&bull; Poin</button>
                            <button type="button" @mousedown.prevent="execFmt('insertOrderedList')" title="Daftar Nomor" class="inline-flex h-7 items-center justify-center rounded-md border border-transparent px-2 text-xs text-gray-700 hover:border-gray-300 hover:bg-white dark:text-gray-200 dark:hover:border-gray-600 dark:hover:bg-gray-700 cursor-pointer">1. Nomor</button>
                            <button type="button" @mousedown.prevent="clearEditor()" title="Bersihkan Teks" class="ms-auto inline-flex h-7 items-center justify-center rounded-md px-2 text-[11px] font-medium text-gray-500 hover:bg-gray-200/70 dark:text-gray-400 dark:hover:bg-gray-700 cursor-pointer">Bersihkan</button>
                        </div>
                        <div x-ref="catatanEditor"
                             contenteditable="true"
                             data-placeholder="Tuliskan catatan akademik, sikap, atau kehadiran siswa..."
                             class="wk-modal-editor min-h-[110px] max-h-[220px] overflow-y-auto px-3.5 py-2.5 text-xs sm:text-sm text-gray-800 focus:outline-hidden dark:text-gray-100 leading-relaxed"></div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" @click="catatanModal = false" class="min-h-10 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 cursor-pointer">Tutup</button>
                    <button type="submit" :disabled="catatanSaving" class="min-h-10 inline-flex items-center gap-1.5 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 disabled:opacity-60 transition cursor-pointer">
                        <span x-text="catatanSaving ? 'Menyimpan...' : 'Simpan Catatan'"></span>
                    </button>
                </div>
            </form>

            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2.5">
                    Riwayat Catatan (<span x-text="catatanItems.length"></span>)
                </h4>
                <div x-show="catatanLoading" class="rounded-xl border border-gray-100 p-6 text-center text-xs text-gray-400 dark:border-gray-800">Memuat riwayat catatan...</div>
                <div x-show="!catatanLoading && catatanItems.length === 0" class="rounded-xl border border-dashed border-gray-200 p-6 text-center text-xs text-gray-400 dark:border-gray-800">Belum ada catatan wali kelas untuk siswa ini.</div>
                <div x-show="!catatanLoading && catatanItems.length > 0" class="space-y-2.5">
                    <template x-for="item in catatanItems" :key="item.id">
                        <div class="rounded-xl border border-gray-100 bg-white p-3.5 flex items-start justify-between gap-3 dark:border-gray-800 dark:bg-white/[0.02]">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="text-xs font-semibold text-brand-600 dark:text-brand-400" x-text="item.tanggal_indo"></span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold" :class="badgeClass(item.perkembangan)" x-text="item.perkembangan"></span>
                                </div>
                                <div class="wk-rich-note text-xs sm:text-sm text-gray-700 dark:text-gray-300 leading-relaxed" x-html="item.catatan_html"></div>
                            </div>
                            <button type="button" @click="deleteCatatan(item)" title="Hapus catatan"
                                    class="shrink-0 rounded-lg p-1.5 text-error-600 hover:bg-error-50 dark:hover:bg-error-500/10 cursor-pointer">
                                <x-svg.trash class="size-4" />
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
