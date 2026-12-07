<div class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-start"
     x-data="{
        editId: '',
        editKode: '',
        editTingkat: '{{ $tingkat }}',
        editSemester: '{{ $semesterNum }}',
        editDeskripsi: @js(old('deskripsi', '')),
        loadEdit(tp) {
            this.editId = tp.id;
            this.editKode = tp.kode_tp || '';
            this.editTingkat = String(tp.tingkat || '{{ $tingkat }}');
            this.editSemester = String(tp.semester || '{{ $semesterNum }}');
            this.editDeskripsi = tp.deskripsi || '';
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        resetForm() {
            this.editId = '';
            this.editKode = '';
            this.editTingkat = '{{ $tingkat }}';
            this.editSemester = '{{ $semesterNum }}';
            this.editDeskripsi = '';
        }
     }">

    {{-- Left: Add / Edit TP Form + Official f_tp_*.xlsx Template Export --}}
    <div class="lg:col-span-5 space-y-5">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h2 class="text-sm font-bold text-gray-900 dark:text-white" x-text="editId ? 'Edit Tujuan Pembelajaran (TP)' : 'Tambah Tujuan Pembelajaran (TP)'"></h2>
                <button type="button" x-cloak x-show="editId" @click="resetForm()" class="text-xs font-semibold text-gray-500 hover:text-brand-600 cursor-pointer">
                    Batal Edit
                </button>
            </div>

            <form method="POST" action="{{ route($routePrefix . '.tp.store') }}" class="space-y-3.5">
                @csrf
                <input type="hidden" name="guru_mapel_id" value="{{ $selectedGm->id }}">
                <input type="hidden" name="tp_id" :value="editId">

                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Tingkat</label>
                        <select name="tingkat" x-model="editTingkat" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2.5 text-xs font-semibold text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="10">10 (Fase E)</option>
                            <option value="11">11 (Fase F)</option>
                            <option value="12">12 (Fase F)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Semester</label>
                        <select name="semester" x-model="editSemester" class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2.5 text-xs font-semibold text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="1">1 (Ganjil)</option>
                            <option value="2">2 (Genap)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Kode TP</label>
                        <input type="text" name="kode_tp" x-model="editKode" placeholder="TP.1011" maxlength="30"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2.5 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-[11px] font-semibold text-gray-600 dark:text-gray-300">
                            Deskripsi Tujuan Pembelajaran <span class="text-error-500">*</span>
                        </label>
                        <span class="text-[11px] font-mono font-bold"
                              :class="editDeskripsi.length > 100 ? 'text-error-600' : (editDeskripsi.length >= 85 ? 'text-warning-600' : 'text-gray-400')"
                              x-text="editDeskripsi.length + '/100 karakter'"></span>
                    </div>
                    <textarea name="deskripsi" x-model="editDeskripsi" rows="3" maxlength="100" required
                        placeholder="Contoh: Memahami diri unik Citra Allah, setara gender. Kritis dan bertanggung jawab pada media/gaya hidup."
                        class="w-full rounded-xl border border-gray-200 bg-white p-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                        Batas resmi e-Rapor SMA v2025.1: <strong>maksimal 100 karakter</strong> (<code class="text-[10px]">LEN(E4)&lt;=100</code>). Mulai dengan kata kerja aktif (Memahami, Menganalisis, Menerapkan, dll.).
                    </p>
                </div>

                <button type="submit" :disabled="editDeskripsi.trim().length === 0 || editDeskripsi.length > 100"
                    class="w-full h-10 rounded-xl bg-brand-500 hover:bg-brand-600 disabled:opacity-50 text-xs font-bold text-white shadow-theme-xs transition cursor-pointer">
                    <span x-text="editId ? 'Simpan Perubahan TP' : '+ Tambah Tujuan Pembelajaran'"></span>
                </button>
            </form>
        </div>

        {{-- Optional Export to Official f_tp_*.xlsx --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-3.5">
            <div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Ekspor TP ke Format Resmi e-Rapor (<code class="text-xs">f_tp_*.xlsx</code>)</h3>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Jika TP belum ada di e-Rapor, unggah template kosong <strong>Format Import TP</strong> dari e-Rapor lalu unduh file yang sudah terisi untuk diimpor manual ke e-Rapor.
                </p>
            </div>

            <form method="POST" action="{{ route($routePrefix . '.tp.upload_template') }}" enctype="multipart/form-data" class="space-y-2.5">
                @csrf
                <input type="hidden" name="guru_mapel_id" value="{{ $selectedGm->id }}">
                <input type="file" name="tp_template_file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required
                    class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-brand-700 hover:file:bg-brand-100 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="inline-flex h-9 items-center justify-center rounded-xl border border-brand-500 bg-brand-50 px-3.5 text-xs font-bold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                        Unggah Template f_tp_*.xlsx
                    </button>
                    @if($tpTemplate && $tps->isNotEmpty())
                        <a href="{{ route($routePrefix . '.tp.export_excel', ['guru_mapel_id' => $selectedGm->id]) }}" data-no-spa
                           class="inline-flex h-9 items-center justify-center gap-1.5 rounded-xl bg-success-600 px-3.5 text-xs font-bold text-white hover:bg-success-700 transition">
                            <span>Unduh f_tp Siap Impor</span>
                        </a>
                    @endif
                </div>
                @if($tpTemplate)
                    <p class="text-[11px] text-success-700 dark:text-success-400">
                        Template tersimpan: <strong>{{ $tpTemplate->original_filename }}</strong> (Kode Mapel: {{ $tpTemplate->erapor_mapel_code ?: '-' }})
                    </p>
                @endif
            </form>
        </div>
    </div>

    {{-- Right: TP List Table --}}
    <div class="lg:col-span-7 rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">
                    Daftar TP — {{ $selectedGm->nama_mapel }} (Tingkat {{ $tingkat }} / Sem {{ $semesterNum }})
                </h2>
                <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                    Tips: Jika TP sudah diinput di e-Rapor, cukup unggah <code class="text-[10px]">f_nilai_*.xlsx</code> di Tab 4 agar TP &amp; UUID-nya otomatis tersinkron ke sini.
                </p>
            </div>
            <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                {{ $tps->count() }} TP Aktif
            </span>
        </div>

        <div class="divide-y divide-gray-100 dark:divide-gray-800">
            @forelse($tps as $idx => $tp)
                <div class="p-4 flex items-start justify-between gap-3 hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="inline-flex items-center rounded-md bg-brand-50 px-2 py-0.5 text-[11px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                {{ $tp->kode_tp ?: ('TP.' . $tp->tingkat . $tp->semester . ($idx + 1)) }}
                            </span>
                            <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                Tingkat {{ $tp->tingkat }} &bull; Fase {{ $tp->fase }} &bull; Sem {{ $tp->semester }}
                            </span>
                            @if(!empty($tp->erapor_tp_uuid))
                                <span class="inline-flex items-center rounded-md bg-success-50 px-2 py-0.5 text-[10px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-400" title="UUID e-Rapor: {{ $tp->erapor_tp_uuid }}">
                                    Sinkron UUID e-Rapor
                                </span>
                            @endif
                            <span class="text-[10px] font-mono text-gray-400">{{ mb_strlen((string) $tp->deskripsi) }}/100</span>
                        </div>
                        <p class="mt-1.5 text-xs sm:text-sm text-gray-800 dark:text-gray-200 leading-relaxed">{{ $tp->deskripsi }}</p>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button" @click="loadEdit(@js($tp))"
                            class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-gray-700 hover:border-brand-400 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 cursor-pointer">
                            Edit
                        </button>
                        <form method="POST" action="{{ route($routePrefix . '.tp.delete', $tp->id) }}" onsubmit="return confirm('Hapus Tujuan Pembelajaran ini?')">
                            @csrf
                            <input type="hidden" name="guru_mapel_id" value="{{ $selectedGm->id }}">
                            <button type="submit" class="rounded-lg border border-error-200 bg-error-50 px-2.5 py-1.5 text-[11px] font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300 cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center">
                    <p class="text-sm font-semibold text-gray-700 dark:text-gray-200">Belum ada Tujuan Pembelajaran (TP)</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Tambahkan TP melalui formulir di samping, atau unggah template <code class="text-[11px]">f_nilai_*.xlsx</code> di <strong>Tab 4</strong> agar TP dari e-Rapor tersinkron otomatis.
                    </p>
                </div>
            @endforelse
        </div>
    </div>
</div>
