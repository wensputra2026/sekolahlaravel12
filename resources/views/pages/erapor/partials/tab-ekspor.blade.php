<div class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-start">
    {{-- Left: Upload Official f_nilai_*.xlsx + Download Filled File --}}
    <div class="lg:col-span-7 space-y-5">
        {{-- Step A: Upload Official Template --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-4">
            <div>
                <span class="inline-flex items-center rounded-full bg-brand-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                    Langkah A — Template Resmi e-Rapor
                </span>
                <h2 class="mt-1.5 text-base font-bold text-gray-900 dark:text-white">
                    Unggah Template Kosong <code class="text-xs">f_nilai_*.xlsx</code> dari e-Rapor SMA
                </h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                    Unduh file <strong>Format Import Nilai Rapor</strong> untuk kelas <strong>{{ $selectedGm->nama_kelas }}</strong> — <strong>{{ $selectedGm->nama_mapel }}</strong> dari aplikasi e-Rapor Kemendikdasmen, lalu unggah di sini.
                    Web sekolah akan menyimpan metadata resmi (UUID Rombel, UUID Siswa, Kode Mapel, proteksi sheet, &amp; rumus validasi) serta <strong>otomatis menyinkronkan daftar TP dari Baris 4–6</strong>.
                </p>
            </div>

            <form method="POST" action="{{ route($routePrefix . '.nilai.upload_template') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <input type="hidden" name="guru_mapel_id" value="{{ $selectedGm->id }}">
                <input type="file" name="template_file" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required
                    class="block w-full rounded-xl border border-gray-200 bg-gray-50 px-3.5 py-2.5 text-xs text-gray-700 file:me-3 file:rounded-lg file:border-0 file:bg-brand-500 file:px-3.5 file:py-1.5 file:text-xs file:font-bold file:text-white hover:file:bg-brand-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">
                <button type="submit" class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-brand-500 px-5 text-xs font-bold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                    <span>{{ $nilaiTemplate ? 'Perbarui Template Resmi f_nilai_*.xlsx' : 'Unggah & Sinkronkan Template Resmi' }}</span>
                </button>
            </form>
        </div>

        {{-- Step B & C: Match Report & Download --}}
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="inline-flex items-center rounded-full bg-success-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-success-700 dark:bg-success-500/15 dark:text-success-300">
                        Langkah B — Pratinjau Kecocokan &amp; Unduh Excel
                    </span>
                    <h3 class="mt-1.5 text-base font-bold text-gray-900 dark:text-white">
                        Status File Siap Impor e-Rapor
                    </h3>
                </div>
                @if($nilaiTemplate && $raporValidCount > 0)
                    <a href="{{ route($routePrefix . '.nilai.export_excel', ['guru_mapel_id' => $selectedGm->id]) }}"
                       data-no-spa
                       class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-success-600 px-5 text-xs sm:text-sm font-bold text-white hover:bg-success-700 shadow-theme-xs transition">
                        <x-svg.download class="size-4 shrink-0" />
                        <span>Unduh Excel Siap Impor e-Rapor</span>
                    </a>
                @endif
            </div>

            @if($nilaiTemplate && $templateMatchSummary)
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="rounded-xl border border-gray-100 bg-gray-50 p-3 dark:border-gray-800 dark:bg-gray-800/60">
                        <span class="block text-[11px] text-gray-500 dark:text-gray-400">Kecocokan Siswa (NISN)</span>
                        <strong class="mt-0.5 block text-base font-extrabold text-brand-700 dark:text-brand-300">
                            {{ $templateMatchSummary['matched_students'] }} / {{ $templateMatchSummary['total_tpl_students'] }} Siswa
                        </strong>
                    </div>
                    <div class="rounded-xl border border-gray-100 bg-gray-50 p-3 dark:border-gray-800 dark:bg-gray-800/60">
                        <span class="block text-[11px] text-gray-500 dark:text-gray-400">Nilai Lolos Rumus Valid e-Rapor</span>
                        <strong class="mt-0.5 block text-base font-extrabold {{ $raporValidCount > 0 ? 'text-success-700 dark:text-success-400' : 'text-warning-600' }}">
                            {{ $raporValidCount }} / {{ $students->count() }} Valid
                        </strong>
                    </div>
                    <div class="rounded-xl border border-gray-100 bg-gray-50 p-3 dark:border-gray-800 dark:bg-gray-800/60">
                        <span class="block text-[11px] text-gray-500 dark:text-gray-400">Kolom TP pada Template</span>
                        <strong class="mt-0.5 block text-base font-extrabold text-gray-900 dark:text-white">
                            {{ count($templateMatchSummary['tpl_tps'] ?? []) }} TP Tersinkron
                        </strong>
                    </div>
                </div>

                <div class="rounded-xl border border-gray-200 bg-gray-50/80 p-3.5 text-xs space-y-1.5 dark:border-gray-800 dark:bg-gray-800/40">
                    <p><span class="text-gray-500 dark:text-gray-400">File Template:</span> <strong class="text-gray-900 dark:text-white">{{ $nilaiTemplate->original_filename }}</strong></p>
                    <p><span class="text-gray-500 dark:text-gray-400">Judul Template:</span> <span class="text-gray-800 dark:text-gray-200">{{ $nilaiTemplate->erapor_title ?: '-' }}</span></p>
                    <p><span class="text-gray-500 dark:text-gray-400">UUID Rombel e-Rapor:</span> <code class="text-[11px] text-brand-700 dark:text-brand-300">{{ $nilaiTemplate->erapor_rombel_uuid ?: '-' }}</code> &bull; <span class="text-gray-500 dark:text-gray-400">Kode Mapel:</span> <code class="text-[11px] text-brand-700 dark:text-brand-300">{{ $nilaiTemplate->erapor_mapel_code ?: '-' }}</code></p>
                </div>

                @if(!empty($templateMatchSummary['missing_students']))
                    <div class="rounded-xl border border-warning-200 bg-warning-50 p-3.5 text-xs text-warning-900 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-200">
                        <strong class="block font-bold mb-1">Perhatian: {{ count($templateMatchSummary['missing_students']) }} siswa di template e-Rapor belum cocok dengan daftar siswa aktif kelas ini:</strong>
                        <p class="leading-relaxed">{{ implode(', ', array_slice($templateMatchSummary['missing_students'], 0, 10)) }}{{ count($templateMatchSummary['missing_students']) > 10 ? ' ...' : '' }}</p>
                    </div>
                @endif

                @if($raporValidCount === 0)
                    <div class="rounded-xl border border-warning-200 bg-warning-50 p-3.5 text-xs text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300">
                        Belum ada nilai valid untuk diekspor. Silakan input nilai sumatif di <strong>Tab 2</strong> lalu klik <strong>Hitung Ulang Otomatis</strong> &amp; <strong>Validasi</strong> di <strong>Tab 3</strong>.
                    </div>
                @endif
            @else
                <div class="rounded-xl border border-dashed border-gray-300 p-6 text-center text-xs text-gray-500 dark:border-gray-700 dark:text-gray-400">
                    Template kosong resmi <code class="text-[11px]">f_nilai_*.xlsx</code> dari e-Rapor belum diunggah untuk kelas &amp; mata pelajaran ini.
                </div>
            @endif
        </div>
    </div>

    {{-- Right: Official Manual Import Guide (Compliant with Final Terms) --}}
    <div class="lg:col-span-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-4">
        <h3 class="text-sm font-bold text-gray-900 dark:text-white">Panduan Impor Manual ke e-Rapor Kemendikdasmen</h3>
        <ol class="space-y-3 text-xs text-gray-600 dark:text-gray-300 list-decimal ps-5 leading-relaxed">
            <li>Buka aplikasi <strong>e-Rapor SMA</strong> dan login sebagai Guru Mata Pelajaran.</li>
            <li>Jika Tujuan Pembelajaran (TP) belum ada di e-Rapor, unduh <em>Format Import TP</em> dari e-Rapor, isi lewat <strong>Tab 1</strong>, lalu impor di menu <strong>Tujuan Pembelajaran → Import TP</strong>.</li>
            <li>Di e-Rapor, buka menu <strong>Nilai Rapor → Import Nilai Rapor</strong>, pilih Kelas &amp; Mapel, lalu klik <strong>Download Format Import</strong> (<code class="text-[11px]">f_nilai_*.xlsx</code>).</li>
            <li>Unggah file kosong tersebut di <strong>Langkah A</strong> (sebelah kiri). Web sekolah otomatis menjaga seluruh <strong>UUID tersembunyi</strong>, <strong>proteksi sheet</strong>, <strong>validasi dropdown T/R</strong>, dan <strong>rumus Valid</strong> asli e-Rapor.</li>
            <li>Selesaikan input penilaian harian di <strong>Tab 2</strong> dan klik <strong>Validasi</strong> di <strong>Tab 3</strong>.</li>
            <li>Klik <strong>Unduh Excel Siap Impor e-Rapor</strong>, lalu unggah file hasil unduhan tersebut secara manual pada menu <strong>Import Nilai Rapor</strong> di aplikasi e-Rapor SMA.</li>
        </ol>
        <div class="rounded-xl bg-brand-50/70 border border-brand-200/80 p-3.5 text-[11px] text-brand-900 dark:border-brand-500/30 dark:bg-brand-500/10 dark:text-brand-200 leading-relaxed">
            <strong>Jaminan Keamanan &amp; Kepatuhan:</strong> Web sekolah berdiri terpisah dari e-Rapor — tidak mengakses database e-Rapor, tidak memodifikasi source code e-Rapor, dan 100% menggunakan jalur impor Excel resmi Kemendikdasmen.
        </div>
    </div>
</div>
