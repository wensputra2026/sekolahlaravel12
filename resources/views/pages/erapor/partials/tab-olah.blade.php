<div class="space-y-5">
    {{-- Learning Process & Supervision Audit Strip --}}
    @if(!empty($processSummary))
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Proses KBM &amp; Kehadiran</span>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-extrabold text-gray-900 dark:text-white">{{ $processSummary['jurnal_count'] }}</span>
                    <span class="text-xs text-gray-500 dark:text-gray-400">Pertemuan Jurnal</span>
                </div>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                    @if($processSummary['hadir_pct'] !== null)
                        Hadir: <strong class="text-success-700 dark:text-success-400">{{ $processSummary['hadir_pct'] }}%</strong>
                        (S:{{ $processSummary['att_totals']['S'] }} &bull; I:{{ $processSummary['att_totals']['I'] }} &bull; A:{{ $processSummary['att_totals']['A'] }})
                    @else
                        Belum ada rekap kehadiran di Jurnal KBM.
                    @endif
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Sesi Asesmen Bertanggal</span>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-extrabold text-brand-600 dark:text-brand-400">{{ $processSummary['total_sessions'] }}</span>
                    <span class="text-xs text-gray-500 dark:text-gray-400">Sesi Tersimpan</span>
                </div>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                    Form: <strong>{{ $processSummary['session_counts']['formatif'] }}</strong> &bull;
                    S-LM: <strong>{{ $processSummary['session_counts']['sumatif_lm'] }}</strong> &bull;
                    STS: <strong>{{ $processSummary['session_counts']['sts'] }}</strong> &bull;
                    SAS: <strong>{{ $processSummary['session_counts']['sas'] }}</strong>
                </p>
            </div>

            <div class="rounded-2xl border {{ $processSummary['belum_ikut_count'] > 0 ? 'border-warning-200 bg-warning-50/40 dark:border-warning-500/30 dark:bg-warning-500/5' : 'border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]' }} p-4 shadow-theme-xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Status Susulan Siswa</span>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-extrabold {{ $processSummary['belum_ikut_count'] > 0 ? 'text-warning-700 dark:text-warning-300' : 'text-success-700 dark:text-success-400' }}">
                        {{ $processSummary['belum_ikut_count'] }}
                    </span>
                    <span class="text-xs text-gray-500 dark:text-gray-400">Menunggu Susulan</span>
                </div>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                    Sudah selesai susulan: <strong>{{ $processSummary['susulan_done_count'] }}</strong> entri
                </p>
            </div>

            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400">Program Remedial</span>
                    @if(!$isAdmin)
                        <a href="{{ route('gtk.remedial', ['guru_mapel_id' => $selectedGm->id]) }}"
                           class="text-[11px] font-bold text-brand-600 hover:underline dark:text-brand-400">
                            Catat Remedial &rarr;
                        </a>
                    @endif
                </div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="text-xl font-extrabold {{ $processSummary['below_kktp_unremediated'] > 0 ? 'text-error-600 dark:text-error-400' : 'text-gray-900 dark:text-white' }}">
                        {{ $processSummary['below_kktp_unremediated'] }}
                    </span>
                    <span class="text-xs text-gray-500 dark:text-gray-400">Di Bawah KKTP</span>
                </div>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                    Program remedial/pengayaan tercatat: <strong>{{ $processSummary['remedial_program_count'] }}</strong>
                </p>
            </div>
        </div>
    @endif

    {{-- Action & Validation Rules Header --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] space-y-4">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="text-sm font-bold text-gray-900 dark:text-white">Olah Nilai Akhir, Ketercapaian TP (T / R), Deskripsi &amp; Validasi Guru</h2>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                    Aturan resmi e-Rapor SMA v2025.1: Nilai <strong>100</strong> wajib minimal 1 <strong>T</strong> &amp; <strong>0 R</strong>. Nilai <strong>1–99</strong> wajib minimal 1 <strong>R</strong> (Perlu Peningkatan) &amp; disarankan minimal 1 <strong>T</strong> (Optimal).
                </p>
            </div>
            <form method="POST" action="{{ route($routePrefix . '.olah.recalculate') }}" class="flex flex-wrap items-center gap-3 shrink-0">
                @csrf
                <input type="hidden" name="guru_mapel_id" value="{{ $selectedGm->id }}">
                <label class="inline-flex items-center gap-1.5 text-xs text-gray-600 dark:text-gray-300 cursor-pointer">
                    <input type="checkbox" name="reset_manual_tp" value="1" class="size-4 rounded border-gray-300 text-brand-500">
                    <span>Reset T/R manual</span>
                </label>
                <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-xl bg-brand-500 px-4 text-xs font-bold text-white hover:bg-brand-600 shadow-theme-xs transition cursor-pointer">
                    <span>Hitung Ulang Otomatis</span>
                </button>
            </form>
        </div>

        @if($tps->isNotEmpty())
            <div class="rounded-xl bg-gray-50 p-3 dark:bg-gray-800/60 space-y-1 text-[11px] text-gray-600 dark:text-gray-300">
                <strong class="block text-gray-800 dark:text-white mb-1">Legenda Kolom TP:</strong>
                @foreach($tps as $tp)
                    <p><strong class="text-brand-700 dark:text-brand-300">{{ $tp->kode_tp ?: 'TP#' . $tp->id }}</strong>: {{ $tp->deskripsi }}</p>
                @endforeach
            </div>
        @else
            <div class="rounded-xl border border-warning-200 bg-warning-50 px-4 py-3 text-xs text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300">
                Belum ada Tujuan Pembelajaran (TP). Tambahkan TP di <strong>Tab 1</strong> atau unggah template <code class="text-[11px]">f_nilai_*.xlsx</code> di <strong>Tab 4</strong> agar kolom T/R otomatis muncul.
            </div>
        @endif
    </div>

    {{-- Interactive Grades + T/R Matrix + Description Preview Form --}}
    <form method="POST" action="{{ route($routePrefix . '.olah.save') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="guru_mapel_id" value="{{ $selectedGm->id }}">

        <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <table class="w-full text-start text-xs">
                <thead class="bg-gray-50 text-[11px] uppercase tracking-wider text-gray-500 dark:bg-gray-800/70 dark:text-gray-400">
                    <tr>
                        <th class="px-3 py-3 text-center w-10">No</th>
                        <th class="px-3 py-3 text-start min-w-[180px]">Siswa &amp; Pratinjau Deskripsi</th>
                        <th class="px-2 py-3 text-center" title="Rata-rata Formatif (Informasi Proses — Tidak Masuk Angka Rapor)">Form.</th>
                        <th class="px-2 py-3 text-center">S-LM</th>
                        <th class="px-2 py-3 text-center">STS</th>
                        <th class="px-2 py-3 text-center">SAS</th>
                        <th class="px-2 py-3 text-center w-24">Nilai Rapor</th>
                        @foreach($tps as $tp)
                            <th class="px-2 py-3 text-center min-w-[76px]" title="{{ $tp->deskripsi }}">
                                {{ $tp->kode_tp ?: 'TP#' . $tp->id }}
                            </th>
                        @endforeach
                        <th class="px-3 py-3 text-center min-w-[110px]">Status e-Rapor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($students as $idx => $st)
                        @php
                            $rec = $raporMap->get($st->id);
                            $chk = $raporCheckBySiswa[$st->id] ?? ['valid' => false, 'status' => '', 'reason' => '', 'marks' => [], 'is_validated' => false];
                            $marks = $chk['marks'] ?? [];
                        @endphp
                        <tr class="align-top hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-3 py-3 text-center text-gray-400">{{ $idx + 1 }}</td>
                            <td class="px-3 py-3">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $st->nama }}</div>
                                <div class="text-[11px] font-mono text-gray-400">NISN: {{ $st->nisn ?: '-' }}</div>
                                @php $stAtt = $processSummary['student_att'][$st->id] ?? null; @endphp
                                @if($stAtt && array_sum($stAtt) > 0)
                                    <div class="mt-1 inline-flex items-center gap-1.5 rounded-md bg-gray-100 px-2 py-0.5 text-[10px] font-mono text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                        <span>KBM H:{{ $stAtt['H'] }}</span>
                                        @if($stAtt['S'] > 0)<span class="text-warning-700 dark:text-warning-300">S:{{ $stAtt['S'] }}</span>@endif
                                        @if($stAtt['I'] > 0)<span class="text-blue-light-700 dark:text-blue-light-300">I:{{ $stAtt['I'] }}</span>@endif
                                        @if($stAtt['A'] > 0)<span class="text-error-700 dark:text-error-300 font-bold">A:{{ $stAtt['A'] }}</span>@endif
                                    </div>
                                @endif
                                @if(!empty($rec?->deskripsi_tertinggi) || !empty($rec?->deskripsi_terendah))
                                    <div class="mt-2 space-y-1 rounded-lg bg-gray-50 p-2 text-[11px] leading-snug text-gray-600 dark:bg-gray-800/60 dark:text-gray-300">
                                        @if(!empty($rec->deskripsi_tertinggi))
                                            <p><span class="font-bold text-success-700 dark:text-success-400">[T]</span> {{ $rec->deskripsi_tertinggi }}</p>
                                        @endif
                                        @if(!empty($rec->deskripsi_terendah))
                                            <p><span class="font-bold text-warning-700 dark:text-warning-400">[R]</span> {{ $rec->deskripsi_terendah }}</p>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-2 py-3 text-center font-mono text-gray-400">
                                {{ $rec?->rata_formatif !== null ? number_format((float) $rec->rata_formatif, 1) : '—' }}
                            </td>
                            <td class="px-2 py-3 text-center font-mono text-gray-700 dark:text-gray-300">
                                {{ $rec?->rata_sumatif_lm !== null ? number_format((float) $rec->rata_sumatif_lm, 1) : '—' }}
                            </td>
                            <td class="px-2 py-3 text-center font-mono text-gray-700 dark:text-gray-300">
                                {{ $rec?->nilai_sts !== null ? number_format((float) $rec->nilai_sts, 1) : '—' }}
                            </td>
                            <td class="px-2 py-3 text-center font-mono text-gray-700 dark:text-gray-300">
                                {{ $rec?->nilai_sas !== null ? number_format((float) $rec->nilai_sas, 1) : '—' }}
                            </td>
                            <td class="px-2 py-2.5 text-center">
                                <input type="number" min="1" max="100" step="1"
                                    name="nilai_akhir[{{ $st->id }}]"
                                    value="{{ $rec?->nilai_akhir }}"
                                    placeholder="—"
                                    class="h-8 w-16 rounded-lg border border-gray-300 bg-white px-2 text-center text-xs font-extrabold text-brand-700 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-brand-300">
                            </td>
                            @foreach($tps as $tp)
                                @php $curM = strtoupper((string) ($marks[(string) $tp->id] ?? $marks[$tp->id] ?? '')); @endphp
                                <td class="px-1.5 py-2.5 text-center">
                                    <select name="tp_capaian[{{ $st->id }}][{{ $tp->id }}]"
                                        class="h-8 w-16 rounded-lg border px-1.5 text-center text-xs font-bold focus:outline-hidden
                                            {{ $curM === 'T' ? 'border-success-300 bg-success-50 text-success-800 dark:border-success-500/40 dark:bg-success-500/15 dark:text-success-300' : ($curM === 'R' ? 'border-warning-300 bg-warning-50 text-warning-800 dark:border-warning-500/40 dark:bg-warning-500/15 dark:text-warning-300' : 'border-gray-200 bg-white text-gray-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-400') }}">
                                        <option value="" {{ $curM === '' ? 'selected' : '' }}>—</option>
                                        <option value="T" {{ $curM === 'T' ? 'selected' : '' }}>T</option>
                                        <option value="R" {{ $curM === 'R' ? 'selected' : '' }}>R</option>
                                    </select>
                                </td>
                            @endforeach
                            <td class="px-3 py-3 text-center">
                                @if($chk['valid'])
                                    <span class="inline-flex items-center rounded-full bg-success-50 px-2.5 py-0.5 text-[11px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-300">
                                        Valid
                                    </span>
                                    @if($chk['is_validated'])
                                        <span class="mt-1 block text-[10px] font-bold text-brand-600 dark:text-brand-400">Tervalidasi Guru</span>
                                    @endif
                                @elseif($rec?->nilai_akhir === null)
                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                        Belum Ada Nilai
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-error-50 px-2.5 py-0.5 text-[11px] font-bold text-error-700 dark:bg-error-500/15 dark:text-error-300" title="{{ $chk['reason'] }}">
                                        Tidak Valid
                                    </span>
                                    <span class="mt-1 block text-[10px] text-error-600 dark:text-error-400 leading-tight">{{ $chk['reason'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 8 + $tps->count() }}" class="px-4 py-8 text-center text-gray-400">Belum ada siswa aktif di kelas ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($students->isNotEmpty())
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Keterangan: <strong>T</strong> = Tercapai Optimal (OP) &bull; <strong>R</strong> = Perlu Peningkatan (TR) &bull; <strong>—</strong> = Netral (tidak masuk deskripsi).
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" name="action" value="save"
                        class="inline-flex h-10 items-center justify-center rounded-xl border border-gray-300 bg-white px-4 text-xs font-bold text-gray-800 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-white transition cursor-pointer">
                        Simpan Draft
                    </button>
                    @if($raporValidatedCount > 0)
                        <button type="submit" name="action" value="unlock"
                            class="inline-flex h-10 items-center justify-center rounded-xl border border-warning-300 bg-warning-50 px-4 text-xs font-bold text-warning-800 hover:bg-warning-100 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300 transition cursor-pointer">
                            Buka Validasi
                        </button>
                    @endif
                    <button type="submit" name="action" value="validate"
                        class="inline-flex h-10 items-center justify-center rounded-xl bg-success-600 px-5 text-xs font-bold text-white hover:bg-success-700 shadow-theme-xs transition cursor-pointer">
                        Validasi &amp; Siap Ekspor e-Rapor
                    </button>
                </div>
            </div>
        @endif
    </form>
</div>
