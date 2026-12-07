<div class="space-y-6"
     x-data="{
        showSkema: false,
        modeHitung: '{{ $skema->mode_hitung ?? 'rata_rata' }}',
        includeSts: {{ !empty($skema->include_sts) ? 'true' : 'false' }},
        kategori: 'sumatif_lm',
        teknik: 'tes_tertulis',
        tpId: '{{ $initialTpId ?: ($tps->first()?->id ?? '') }}',
        jurnalId: '{{ $initialJurnalId ?: '' }}',
        judul: @js($initialJudul ?? ''),
        tanggal: '{{ $initialTanggal ?? now()->toDateString() }}',
        scores: {},
        remedials: {},
        statuses: {},
        susulanDates: {},
        attCtx: @js($initialAttendanceContext ?? ['is_weekend' => false, 'guru_status' => '-', 'jurnal' => null, 'warnings' => [], 'students' => []]),
        attLoading: false,
        attEndpoint: '{{ route($routePrefix . '.nilai.attendance_status', ['guru_mapel_id' => $selectedGm->id]) }}',
        async fetchAttendance(autoSyncJurnal = true) {
            if (!this.tanggal) return;
            this.attLoading = true;
            try {
                const res = await fetch(this.attEndpoint + '&tanggal=' + encodeURIComponent(this.tanggal), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (res.ok) {
                    this.attCtx = await res.json();
                    if (autoSyncJurnal && this.attCtx.jurnal && !this.jurnalId) {
                        this.jurnalId = String(this.attCtx.jurnal.id);
                    }
                }
            } catch (e) {} finally {
                this.attLoading = false;
            }
        },
        markAbsentAsBelumIkut() {
            const map = this.attCtx?.students || {};
            let marked = 0;
            Object.keys(map).forEach(sid => {
                if (map[sid]?.is_absent && (this.scores[sid] === undefined || this.scores[sid] === null || this.scores[sid] === '')) {
                    this.statuses[sid] = 'belum_ikut';
                    marked++;
                }
            });
            if (marked === 0) {
                alert('Tidak ada siswa berstatus S/I/A yang belum memiliki nilai pada tanggal ini.');
            }
        },
        studentAtt(sid) {
            return (this.attCtx?.students && this.attCtx.students[sid]) ? this.attCtx.students[sid] : { code: '', label: 'Belum Absen', is_absent: false };
        },
        studentStatus(sid) {
            return this.statuses[sid] || 'hadir';
        },
        loadSession(sess) {
            this.kategori = sess.kategori || 'sumatif_lm';
            this.teknik = sess.teknik || 'tes_tertulis';
            this.tpId = sess.tp_id ? String(sess.tp_id) : '';
            this.jurnalId = sess.jurnal_id ? String(sess.jurnal_id) : '';
            this.judul = sess.judul || '';
            this.tanggal = sess.tanggal || '{{ now()->toDateString() }}';
            this.scores = Object.assign({}, sess.scores || {});
            this.remedials = Object.assign({}, sess.remedials || {});
            this.statuses = Object.assign({}, sess.statuses || {});
            this.susulanDates = Object.assign({}, sess.susulan_dates || {});
            this.fetchAttendance(false);
            const el = document.getElementById('bulk-assessment-card');
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
        resetSession() {
            this.judul = '';
            this.jurnalId = '';
            this.scores = {};
            this.remedials = {};
            this.statuses = {};
            this.susulanDates = {};
        }
     }">

    {{-- Quick Excel Download Template & Bulk Import Card --}}
    <div class="rounded-2xl border border-brand-200 bg-brand-50/50 p-5 shadow-theme-xs dark:border-brand-500/30 dark:bg-brand-500/10">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-brand-500 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                        Input Cepat via Excel
                    </span>
                    <span class="text-[11px] font-semibold text-brand-700 dark:text-brand-300">
                        Formatif, Sumatif per TP, Praktik/Proyek, STS, SAS &amp; Remedial sekaligus
                    </span>
                </div>
                <h2 class="mt-1.5 text-sm sm:text-base font-bold text-gray-900 dark:text-white">
                    Import Nilai Harian &amp; Sumatif Kelas {{ $selectedGm->nama_kelas }}
                </h2>
                <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">
                    Unduh template Excel khusus kelas ini (sudah terisi nama, NISN, <strong>Baris 5 Tanggal Asesmen per kolom</strong>, kolom per TP aktif &amp; nilai yang ada). Ketik <code class="text-[11px] font-bold">S / I / A / Belum</code> jika siswa belum ikut (susulan), lalu unggah kembali di sini.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 shrink-0">
                <a href="{{ route($routePrefix . '.nilai.download_template', ['guru_mapel_id' => $selectedGm->id]) }}"
                   data-no-spa
                   class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-brand-500 bg-white px-4 text-xs font-bold text-brand-700 hover:bg-brand-50 dark:bg-gray-900 dark:text-brand-300 dark:hover:bg-gray-800 shadow-theme-xs transition">
                    <x-svg.download class="size-4 shrink-0" />
                    <span>Unduh Template Excel</span>
                </a>

                <form method="POST" action="{{ route($routePrefix . '.nilai.import_excel') }}" enctype="multipart/form-data" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                    @csrf
                    <input type="hidden" name="guru_mapel_id" value="{{ $selectedGm->id }}">
                    <input type="file" name="daily_excel_file" accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required
                        class="h-10 max-w-[230px] rounded-xl border border-gray-300 bg-white px-2.5 py-1.5 text-xs text-gray-700 file:me-2 file:rounded-lg file:border-0 file:bg-brand-50 file:px-2.5 file:py-1 file:text-[11px] file:font-bold file:text-brand-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                    <button type="submit"
                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-success-600 px-4 text-xs font-bold text-white hover:bg-success-700 shadow-theme-xs transition cursor-pointer shrink-0">
                        <span>Import Excel</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Collapsible Kurikulum Merdeka KKTP & Formula Settings --}}
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <button type="button" @click="showSkema = !showSkema"
            class="flex w-full items-center justify-between gap-3 px-5 py-3.5 text-start hover:bg-gray-50/70 dark:hover:bg-white/[0.02] cursor-pointer">
            <div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Pengaturan KKTP, Rumus Nilai Akhir (PPA 2024/2025) &amp; Remedial</h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Saat ini: <strong>KKTP {{ $skema->kktp }}</strong> &bull;
                    Mode: <strong>{{ $skema->mode_hitung === 'pembobotan' ? "Pembobotan (S-LM {$skema->bobot_sumatif}% + STS {$skema->bobot_sts}% + SAS {$skema->bobot_sas}%)" : 'Rata-rata Langsung Sumatif (Rekomendasi PPA)' }}</strong> &bull;
                    Remedial: <strong>{{ ($skema->remedial_policy ?? 'terbaik') === 'maks_kktp' ? 'Maksimal KKTP' : 'Nilai Terbaik' }}</strong>
                </p>
            </div>
            <span class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 shrink-0" x-text="showSkema ? 'Tutup' : 'Atur Skema'"></span>
        </button>

        <div x-cloak x-show="showSkema" class="border-t border-gray-100 p-5 dark:border-gray-800">
            <form method="POST" action="{{ route($routePrefix . '.skema.save') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6 items-end">
                @csrf
                <input type="hidden" name="guru_mapel_id" value="{{ $selectedGm->id }}">

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">KKTP (Ambang Tuntas)</label>
                    <input type="number" name="kktp" min="50" max="95" value="{{ $skema->kktp ?? 75 }}" required
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-sm font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>

                <div class="lg:col-span-2">
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Rumus Nilai Akhir Rapor</label>
                    <select name="mode_hitung" x-model="modeHitung"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs sm:text-sm font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="rata_rata">Rata-rata Langsung Sumatif (PPA 2024/2025)</option>
                        <option value="pembobotan">Pembobotan Persentase (Total 100%)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kebijakan Remedial</label>
                    <select name="remedial_policy"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        <option value="terbaik" {{ ($skema->remedial_policy ?? 'terbaik') === 'terbaik' ? 'selected' : '' }}>Ambil Nilai Terbaik</option>
                        <option value="maks_kktp" {{ ($skema->remedial_policy ?? 'terbaik') === 'maks_kktp' ? 'selected' : '' }}>Maksimal Batas KKTP</option>
                    </select>
                </div>

                <div class="flex items-center h-10">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-gray-700 dark:text-gray-300 cursor-pointer">
                        <input type="checkbox" name="include_sts" value="1" x-model="includeSts" class="size-4 rounded border-gray-300 text-brand-500">
                        <span>Sertakan STS</span>
                    </label>
                </div>

                <div>
                    <button type="submit" class="h-10 w-full rounded-xl bg-brand-500 hover:bg-brand-600 text-xs font-bold text-white transition cursor-pointer">
                        Simpan Skema
                    </button>
                </div>

                <div x-show="modeHitung === 'pembobotan'" x-cloak class="sm:col-span-2 lg:col-span-6 grid grid-cols-3 gap-3 pt-2 border-t border-gray-100 dark:border-gray-800">
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Bobot Sumatif LM (%)</label>
                        <input type="number" name="bobot_sumatif" min="0" max="100" value="{{ $skema->bobot_sumatif ?? 60 }}"
                            class="h-9 w-full rounded-lg border border-gray-200 bg-white px-3 text-xs font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Bobot STS (%)</label>
                        <input type="number" name="bobot_sts" min="0" max="100" value="{{ $skema->bobot_sts ?? 20 }}" :readonly="!includeSts"
                            class="h-9 w-full rounded-lg border border-gray-200 bg-white px-3 text-xs font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Bobot SAS (%)</label>
                        <input type="number" name="bobot_sas" min="0" max="100" value="{{ $skema->bobot_sas ?? 20 }}"
                            class="h-9 w-full rounded-lg border border-gray-200 bg-white px-3 text-xs font-bold text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-start">
        {{-- Left/Main: Bulk Class Assessment Entry --}}
        <div id="bulk-assessment-card" class="lg:col-span-8 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white">Input Nilai Harian Per Kelas (Formatif &amp; Sumatif)</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Sesuai PPA Kurikulum Merdeka: <strong>Formatif</strong> dicatat untuk memantau proses belajar (tidak mengubah angka rapor), sedangkan <strong>Sumatif LM, STS, &amp; SAS</strong> membentuk Nilai Akhir Rapor.
                    </p>
                </div>
                <button type="button" @click="resetSession()" class="text-xs font-semibold text-gray-500 hover:text-brand-600 cursor-pointer">
                    Bersihkan Form
                </button>
            </div>

            <form method="POST" action="{{ route($routePrefix . '.nilai.bulk') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="guru_mapel_id" value="{{ $selectedGm->id }}">

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Kategori Penilaian <span class="text-error-500">*</span></label>
                        <select name="kategori" x-model="kategori" required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs font-semibold text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            @foreach($kategoriLabels as $kVal => $kLabel)
                                <option value="{{ $kVal }}">{{ $kLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Teknik Penilaian</label>
                        <select name="teknik" x-model="teknik" required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2.5 text-xs font-semibold text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            @foreach($teknikLabels as $tVal => $tLabel)
                                <option value="{{ $tVal }}">{{ $tLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Tanggal Asesmen <span class="text-error-500">*</span></label>
                        <input type="date" name="tanggal_asesmen" x-model="tanggal" @change="fetchAttendance(true)" required
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Judul / Nama Penilaian <span class="text-error-500">*</span></label>
                        <input type="text" name="judul_asesmen" x-model="judul" required maxlength="160"
                            placeholder="Contoh: Sumatif Bab 1 (Citra Allah), Proyek Poster, STS Ganjil, SAS"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautkan Tujuan Pembelajaran (TP)</label>
                        <select name="tujuan_pembelajaran_id" x-model="tpId"
                            class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            <option value="">— Tidak tertaut TP spesifik (mis. STS / SAS) —</option>
                            @foreach($tps as $tp)
                                <option value="{{ $tp->id }}">{{ $tp->kode_tp ?: 'TP#' . $tp->id }} — {{ \Illuminate\Support\Str::limit($tp->deskripsi, 68) }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if($jurnalsForGm->isNotEmpty())
                        <div class="sm:col-span-2 lg:col-span-4">
                            <label class="block text-[11px] font-semibold text-gray-600 dark:text-gray-300 mb-1">Tautkan Jurnal Mengajar KBM (Otomatis Terhubung Jika Tanggal Cocok)</label>
                            <select name="jurnal_mengajar_id" x-model="jurnalId"
                                class="h-10 w-full rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                <option value="">— Tanpa tautan jurnal khusus / pilih otomatis dari tanggal —</option>
                                @foreach($jurnalsForGm as $jm)
                                    <option value="{{ $jm->id }}">{{ $jm->tanggal }} &bull; {{ \Illuminate\Support\Str::limit((string) $jm->materi, 85) }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>

                {{-- Attendance & Teaching Process Context Banner for Selected Date --}}
                <div class="rounded-xl border border-gray-200 bg-gray-50/80 p-3.5 text-xs dark:border-gray-800 dark:bg-gray-900/50 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-bold text-gray-800 dark:text-white">Jejak Kehadiran (<span x-text="tanggal"></span>):</span>
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                  :class="['Hadir', 'Terlambat'].includes(attCtx.guru_status)
                                      ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300'
                                      : 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300'">
                                Guru: <span class="ms-1" x-text="attCtx.guru_status || 'Belum Absen'"></span>
                            </span>
                            <template x-if="attCtx.jurnal">
                                <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                    Jurnal KBM Tercatat
                                </span>
                            </template>
                            <template x-if="attLoading">
                                <span class="text-[11px] text-gray-400">Memuat kehadiran...</span>
                            </template>
                        </div>
                        <button type="button" @click="markAbsentAsBelumIkut()"
                            class="rounded-lg border border-warning-300 bg-warning-50 px-2.5 py-1 text-[11px] font-bold text-warning-800 hover:bg-warning-100 dark:border-warning-500/30 dark:bg-warning-500/15 dark:text-warning-300 cursor-pointer transition">
                            Tandai Siswa S/I/A = Belum Ikut (Susulan)
                        </button>
                    </div>
                    <template x-if="attCtx.warnings && attCtx.warnings.length > 0">
                        <div class="space-y-1">
                            <template x-for="(w, wi) in attCtx.warnings" :key="wi">
                                <div class="rounded-lg border px-3 py-1.5 text-[11px]"
                                     :class="attCtx.is_weekend
                                         ? 'border-error-200 bg-error-50 text-error-700 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300'
                                         : 'border-warning-200 bg-warning-50/80 text-warning-800 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-300'"
                                     x-text="w"></div>
                            </template>
                        </div>
                    </template>
                </div>

                {{-- Student Score Matrix --}}
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
                    <table class="w-full text-start text-xs">
                        <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-500 dark:bg-gray-800/70 dark:text-gray-400">
                            <tr>
                                <th class="px-2.5 py-2.5 text-center w-9">No</th>
                                <th class="px-2.5 py-2.5 text-start">Nama Siswa</th>
                                <th class="px-2 py-2.5 text-center w-24">Absen Tgl Ini</th>
                                <th class="px-2 py-2.5 text-center w-32">Status Asesmen</th>
                                <th class="px-2 py-2.5 text-center w-24">Nilai (0–100)</th>
                                <th class="px-2 py-2.5 text-center w-24">Remedial</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse($students as $idx => $st)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]"
                                    :class="studentStatus({{ $st->id }}) === 'belum_ikut' ? 'bg-warning-50/40 dark:bg-warning-500/5' : ''">
                                    <td class="px-2.5 py-2 text-center text-gray-400">{{ $idx + 1 }}</td>
                                    <td class="px-2.5 py-2">
                                        <div class="font-semibold text-gray-800 dark:text-white">{{ $st->nama }}</div>
                                        <div class="text-[10px] font-mono text-gray-400">{{ $st->nisn ?: '-' }}</div>
                                    </td>
                                    <td class="px-2 py-2 text-center">
                                        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-bold"
                                              :class="studentAtt({{ $st->id }}).code === 'H'
                                                  ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300'
                                                  : (studentAtt({{ $st->id }}).is_absent
                                                      ? 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-300'
                                                      : 'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400')"
                                              x-text="studentAtt({{ $st->id }}).label"></span>
                                    </td>
                                    <td class="px-2 py-1.5 text-center space-y-1">
                                        <select name="status_peserta[{{ $st->id }}]" x-model="statuses[{{ $st->id }}]"
                                            class="h-8 w-full rounded-lg border border-gray-200 bg-white px-1.5 text-[11px] font-semibold text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                            <option value="hadir">Hadir / Normal</option>
                                            <option value="belum_ikut">Belum Ikut (Susulan)</option>
                                            <option value="susulan">Sudah Susulan</option>
                                        </select>
                                        <template x-if="studentStatus({{ $st->id }}) === 'susulan'">
                                            <input type="date" name="tanggal_susulan[{{ $st->id }}]" x-model="susulanDates[{{ $st->id }}]"
                                                title="Tanggal Pelaksanaan Susulan"
                                                class="h-7 w-full rounded-md border border-brand-200 bg-brand-50/40 px-1.5 text-[10px] text-gray-700 dark:border-brand-500/30 dark:bg-gray-900 dark:text-gray-200">
                                        </template>
                                    </td>
                                    <td class="px-2 py-1.5 text-center">
                                        <input type="number" step="0.5" min="0" max="100"
                                            name="scores[{{ $st->id }}]"
                                            x-model="scores[{{ $st->id }}]"
                                            :placeholder="studentStatus({{ $st->id }}) === 'belum_ikut' ? 'Susulan' : '0-100'"
                                            class="h-8 w-20 rounded-lg border border-gray-200 bg-white px-2 text-center text-xs font-bold text-gray-900 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    </td>
                                    <td class="px-2 py-1.5 text-center">
                                        <input type="number" step="0.5" min="0" max="100"
                                            name="remedials[{{ $st->id }}]"
                                            x-model="remedials[{{ $st->id }}]"
                                            placeholder="Opsional"
                                            class="h-8 w-20 rounded-lg border border-gray-200 bg-white px-2 text-center text-xs text-gray-700 focus:border-warning-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-gray-400">Belum ada siswa aktif di kelas ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Menyimpan nilai akan otomatis menghitung ulang Nilai Akhir &amp; saran ketercapaian TP di <strong>Tab 3</strong>.
                    </p>
                    <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-xl bg-brand-500 px-5 text-xs font-bold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                        <span>Simpan Nilai Kelas</span>
                    </button>
                </div>
            </form>
        </div>

        {{-- Right: Recorded Assessment Sessions --}}
        <div class="lg:col-span-4 rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Daftar Sesi Penilaian ({{ $assessmentSessions->count() }})</h3>
                <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">Klik <strong>Muat / Edit</strong> untuk mengubah nilai sesi.</p>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-800 max-h-[620px] overflow-y-auto">
                @forelse($assessmentSessions as $sess)
                    @php
                        $catBadge = match ($sess['kategori']) {
                            'formatif' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                            'sts' => 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
                            'sas' => 'bg-theme-purple-500/10 text-theme-purple-500',
                            default => 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300',
                        };
                        $catShort = match ($sess['kategori']) {
                            'formatif' => 'Formatif (Proses)',
                            'sts' => 'STS',
                            'sas' => 'SAS',
                            default => 'Sumatif LM',
                        };
                    @endphp
                    <div class="p-4 space-y-2 hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $catBadge }}">{{ $catShort }}</span>
                            <span class="text-[11px] font-mono text-gray-500 dark:text-gray-400">Rata: <strong>{{ $sess['avg'] }}</strong> ({{ $sess['count'] }} siswa)</span>
                        </div>
                        <p class="text-xs font-bold text-gray-900 dark:text-white">{{ $sess['judul'] }}</p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">
                            {{ $teknikLabels[$sess['teknik']] ?? $sess['teknik'] }}
                            @if(!empty($sess['tp_kode'])) &bull; <strong class="text-brand-600 dark:text-brand-400">{{ $sess['tp_kode'] }}</strong>@endif
                            @if(!empty($sess['tanggal'])) &bull; {{ $sess['tanggal'] }}@endif
                            @if(!empty($sess['jurnal_id'])) &bull; <span class="text-success-700 dark:text-success-400 font-semibold">Tertaut Jurnal</span>@endif
                        </p>
                        @if(($sess['belum_ikut_count'] ?? 0) > 0 || ($sess['susulan_count'] ?? 0) > 0)
                            <div class="flex flex-wrap gap-1.5">
                                @if(($sess['belum_ikut_count'] ?? 0) > 0)
                                    <span class="rounded-full bg-warning-50 px-2 py-0.5 text-[10px] font-bold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">
                                        {{ $sess['belum_ikut_count'] }} Belum Ikut (Susulan)
                                    </span>
                                @endif
                                @if(($sess['susulan_count'] ?? 0) > 0)
                                    <span class="rounded-full bg-blue-light-50 px-2 py-0.5 text-[10px] font-bold text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300">
                                        {{ $sess['susulan_count'] }} Sudah Susulan
                                    </span>
                                @endif
                            </div>
                        @endif
                        <div class="flex items-center gap-2 pt-1">
                            <button type="button" @click="loadSession(@js($sess))"
                                class="rounded-lg border border-brand-200 bg-brand-50 px-2.5 py-1 text-[11px] font-semibold text-brand-700 hover:bg-brand-100 dark:border-brand-500/30 dark:bg-brand-500/15 dark:text-brand-300 cursor-pointer">
                                Muat / Edit
                            </button>
                            <form method="POST" action="{{ route($routePrefix . '.nilai.delete_session') }}" onsubmit="return confirm('Hapus seluruh nilai pada sesi ini?')">
                                @csrf
                                <input type="hidden" name="guru_mapel_id" value="{{ $selectedGm->id }}">
                                <input type="hidden" name="judul_asesmen" value="{{ $sess['judul'] }}">
                                <input type="hidden" name="kategori" value="{{ $sess['kategori'] }}">
                                <button type="submit" class="rounded-lg border border-error-200 bg-error-50 px-2.5 py-1 text-[11px] font-semibold text-error-700 hover:bg-error-100 dark:border-error-500/30 dark:bg-error-500/10 dark:text-error-300 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-gray-400">Belum ada sesi penilaian tersimpan.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
