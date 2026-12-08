<!-- Modal Catatan Pendampingan Cepat (Guru Wali) -->
<div x-cloak x-show="modalOpen" @keydown.escape.window="modalOpen = false" class="fixed inset-0 z-99999 flex items-center justify-center p-3 sm:p-5">
    <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="modalOpen = false"></div>
    <div class="relative z-10 flex max-h-[92vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xl dark:border-gray-800 dark:bg-gray-900">
        <!-- Header -->
        <div class="flex items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div class="min-w-0">
                <h3 class="text-base font-bold text-gray-800 dark:text-white">Catatan Pendampingan Guru Wali</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate" x-show="siswaNama">
                    Siswa: <strong class="text-gray-800 dark:text-white" x-text="siswaNama"></strong>
                    <span class="ms-1 text-gray-400" x-text="siswaKelas ? '(' + siswaKelas + ')' : ''"></span>
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <a x-show="siswaId" :href="fullPageUrl"
                   class="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800">
                    <span>Halaman Penuh</span>
                    <span class="rtl:rotate-180">&rarr;</span>
                </a>
                <button type="button" @click="modalOpen = false" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer" aria-label="Tutup">
                    <x-svg.x class="size-5" />
                </button>
            </div>
        </div>

        <!-- Body -->
        <div class="flex-1 overflow-y-auto p-5 space-y-5 custom-scrollbar">
            <div x-show="flashMsg" x-transition
                 :class="flashType === 'error' ? 'border-error-200 bg-error-50 text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300' : 'border-success-200 bg-success-50 text-success-700 dark:border-success-500/30 dark:bg-success-500/10 dark:text-success-300'"
                 class="rounded-xl border px-3.5 py-2.5 text-xs font-medium" x-text="flashMsg"></div>

            <form @submit.prevent="submitCatatan()" class="space-y-3.5 rounded-2xl border border-gray-100 bg-gray-50/60 p-4 dark:border-gray-800 dark:bg-white/[0.02]">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Siswa Bimbingan *</label>
                        <select x-model="siswaId" @change="onSelectStudentChange()" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach($students as $st)
                                <option value="{{ $st->id }}">{{ $st->nama }} ({{ $st->nama_kelas ?: '-' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tanggal *</label>
                        <input type="date" x-ref="dateInput" x-model="tanggal" required class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Topik Pembahasan *</label>
                        <input type="text" x-model="topik" required placeholder="Misal: Pemilihan Jurusan, Belajar..." class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Tugas Utama (Kepmendikdasmen 221)</label>
                        <select x-model="tugasKe" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            @foreach($tugasList ?? [] as $num => $meta)
                                <option value="{{ $num }}">Tugas #{{ $num }}: {{ $meta['judul'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Program Prioritas Nasional (Opsional)</label>
                        <select x-model="programPrioritasId" class="h-9 w-full rounded-xl border border-gray-300 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                            <option value="">-- Umum / Non-Spesifik --</option>
                            @foreach($programs ?? [] as $prog)
                                <option value="{{ $prog->id }}">{{ $prog->nama_program }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Metode &amp; Status Tindak Lanjut</label>
                        <div class="grid grid-cols-2 gap-1.5">
                            <select x-model="metode" class="h-9 rounded-xl border border-gray-300 bg-white px-2 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="tatap_muka">Tatap Muka</option>
                                <option value="kelompok">Kelompok</option>
                                <option value="konsultasi_online">Online/Chat</option>
                                <option value="observasi">Observasi</option>
                                <option value="komunikasi_ortu">Kom. Ortu</option>
                            </select>
                            <select x-model="statusTindakLanjut" class="h-9 rounded-xl border border-gray-300 bg-white px-2 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                <option value="selesai">Selesai</option>
                                <option value="dipantau">Dipantau</option>
                                <option value="terbuka">Terbuka</option>
                            </select>
                        </div>
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                    <input type="checkbox" x-model="visibilitasSiswa" class="rounded border-gray-300 text-brand-600">
                    <span>Tampilkan catatan &amp; kirim notifikasi ke Portal Siswa/Orang Tua</span>
                </label>

                <!-- Template Cepat -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="text-[11px] font-semibold text-gray-400 me-1">Template:</span>
                    <template x-for="tpl in templates" :key="tpl.label">
                        <button type="button" @click="applyTemplate(tpl)"
                                class="rounded-lg border border-brand-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-brand-700 hover:bg-brand-50 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-300 transition cursor-pointer"
                                x-text="'+ ' + tpl.label"></button>
                    </template>
                </div>

                <!-- Identifikasi Masalah -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Identifikasi Masalah (Opsional)</label>
                    <div class="overflow-hidden rounded-xl border border-gray-300 bg-white dark:border-gray-700 dark:bg-gray-900">
                        <div class="flex items-center gap-1 border-b border-gray-200 bg-gray-50 px-2 py-1 dark:border-gray-700 dark:bg-gray-800/80">
                            <button type="button" @mousedown.prevent="fmt('edMasalah','bold')" class="h-6 min-w-6 rounded px-1.5 text-xs font-bold text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">B</button>
                            <button type="button" @mousedown.prevent="fmt('edMasalah','italic')" class="h-6 min-w-6 rounded px-1.5 text-xs italic font-serif text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">I</button>
                            <button type="button" @mousedown.prevent="fmt('edMasalah','insertUnorderedList')" class="h-6 rounded px-1.5 text-xs text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">&bull; Poin</button>
                        </div>
                        <div x-ref="edMasalah" contenteditable="true" data-placeholder="Uraikan kondisi atau hambatan yang dihadapi siswa..."
                             class="mini-rich-editor min-h-[68px] max-h-36 overflow-y-auto px-3 py-2 text-xs text-gray-800 focus:outline-hidden dark:text-gray-100 [&_ul]:list-disc [&_ul]:ps-5"></div>
                    </div>
                </div>

                <!-- Solusi / Tindak Lanjut -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Solusi / Tindak Lanjut</label>
                    <div class="overflow-hidden rounded-xl border border-gray-300 bg-white dark:border-gray-700 dark:bg-gray-900">
                        <div class="flex items-center gap-1 border-b border-gray-200 bg-gray-50 px-2 py-1 dark:border-gray-700 dark:bg-gray-800/80">
                            <button type="button" @mousedown.prevent="fmt('edSolusi','bold')" class="h-6 min-w-6 rounded px-1.5 text-xs font-bold text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">B</button>
                            <button type="button" @mousedown.prevent="fmt('edSolusi','italic')" class="h-6 min-w-6 rounded px-1.5 text-xs italic font-serif text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">I</button>
                            <button type="button" @mousedown.prevent="fmt('edSolusi','insertUnorderedList')" class="h-6 rounded px-1.5 text-xs text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">&bull; Poin</button>
                            <button type="button" @mousedown.prevent="fmt('edSolusi','insertOrderedList')" class="h-6 rounded px-1.5 text-xs text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">1. Nomor</button>
                        </div>
                        <div x-ref="edSolusi" contenteditable="true" data-placeholder="Apa langkah yang disepakati bersama?"
                             class="mini-rich-editor min-h-[68px] max-h-36 overflow-y-auto px-3 py-2 text-xs text-gray-800 focus:outline-hidden dark:text-gray-100 [&_ul]:list-disc [&_ul]:ps-5 [&_ol]:list-decimal [&_ol]:ps-5"></div>
                    </div>
                </div>

                <!-- Catatan Tambahan -->
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">Catatan Tambahan</label>
                    <div class="overflow-hidden rounded-xl border border-gray-300 bg-white dark:border-gray-700 dark:bg-gray-900">
                        <div class="flex items-center gap-1 border-b border-gray-200 bg-gray-50 px-2 py-1 dark:border-gray-700 dark:bg-gray-800/80">
                            <button type="button" @mousedown.prevent="fmt('edCatatan','bold')" class="h-6 min-w-6 rounded px-1.5 text-xs font-bold text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">B</button>
                            <button type="button" @mousedown.prevent="fmt('edCatatan','italic')" class="h-6 min-w-6 rounded px-1.5 text-xs italic font-serif text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">I</button>
                            <button type="button" @mousedown.prevent="fmt('edCatatan','underline')" class="h-6 min-w-6 rounded px-1.5 text-xs underline text-gray-700 hover:bg-white dark:text-gray-200 dark:hover:bg-gray-700 cursor-pointer">U</button>
                        </div>
                        <div x-ref="edCatatan" contenteditable="true" data-placeholder="Catatan khusus perkembangan siswa..."
                             class="mini-rich-editor min-h-[58px] max-h-32 overflow-y-auto px-3 py-2 text-xs text-gray-800 focus:outline-hidden dark:text-gray-100"></div>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" @click="modalOpen = false" class="min-h-10 rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 cursor-pointer">Tutup</button>
                    <button type="submit" :disabled="saving" class="min-h-10 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 disabled:opacity-60 transition cursor-pointer">
                        <span x-text="saving ? 'Menyimpan...' : 'Simpan Catatan'"></span>
                    </button>
                </div>
            </form>

            <!-- Riwayat Siswa Terpilih -->
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2.5">
                    Riwayat Pendampingan Siswa (<span x-text="items.length"></span>)
                </h4>
                <div x-show="loading" class="rounded-xl border border-gray-100 p-5 text-center text-xs text-gray-400 dark:border-gray-800">Memuat riwayat...</div>
                <div x-show="!loading && items.length === 0" class="rounded-xl border border-dashed border-gray-200 p-5 text-center text-xs text-gray-400 dark:border-gray-800">Belum ada catatan bimbingan untuk siswa ini.</div>
                <div x-show="!loading && items.length > 0" class="space-y-2.5">
                    <template x-for="row in items" :key="row.id">
                        <div class="rounded-xl border border-gray-100 bg-white p-3.5 flex items-start justify-between gap-3 dark:border-gray-800 dark:bg-white/[0.02]">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-semibold text-brand-600 dark:text-brand-400" x-text="row.tanggal_indo"></span>
                                    <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300" x-text="'Tugas #' + (row.tugas_ke || 1)"></span>
                                    <span class="text-xs font-bold text-gray-800 dark:text-white" x-text="row.topik"></span>
                                </div>
                                <div x-show="row.permasalahan_html" class="text-xs text-gray-600 dark:text-gray-300"><strong class="text-gray-700 dark:text-gray-200">Masalah:</strong> <span class="[&_ul]:list-disc [&_ul]:ps-5" x-html="row.permasalahan_html"></span></div>
                                <div x-show="row.solusi_html" class="text-xs text-gray-600 dark:text-gray-300"><strong class="text-gray-700 dark:text-gray-200">Solusi:</strong> <span class="[&_ul]:list-disc [&_ul]:ps-5 [&_ol]:list-decimal [&_ol]:ps-5" x-html="row.solusi_html"></span></div>
                                <div x-show="row.catatan_html" class="text-xs text-gray-500 dark:text-gray-400 italic" x-html="row.catatan_html"></div>
                            </div>
                            <button type="button" @click="deleteItem(row)" class="shrink-0 rounded-lg p-1.5 text-error-600 hover:bg-error-50 dark:hover:bg-error-500/10 cursor-pointer" title="Hapus">
                                <x-svg.trash class="size-4" />
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
@once
<style>.mini-rich-editor:empty::before { content: attr(data-placeholder); color: #9ca3af; pointer-events: none; }</style>
@endonce
