@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Leger Rapor Siswa
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Rekapitulasi pencapaian nilai rapor siswa per rombongan belajar across semester.
            </p>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                    Pilih Rombongan Belajar:
                </label>
                <select onchange="window.location.href='{{ url('admin/master/siswa/leger_rapor') }}/' + this.value"
                    class="h-10 rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm font-semibold text-gray-800 shadow-theme-xs focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white cursor-pointer">
                    <option value="">-- Pilih Kelas --</option>
                    @foreach($kelasList as $k)
                        <option value="{{ $k->id }}" {{ $selected_kelas == $k->id ? 'selected' : '' }}>
                            {{ $k->nama }} (Tingkat {{ $k->tingkat }})
                        </option>
                    @endforeach
                </select>
            </div>

            @if($selectedClass)
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.master.siswa.download_template_leger', $selectedClass->id) }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 shadow-theme-xs transition">
                        <x-svg.download class="size-3.5" />
                        <span>Template Excel</span>
                    </a>
                    <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold border border-gray-200 bg-white text-gray-700 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300 shadow-theme-xs transition cursor-pointer">
                        <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>
                        <span>Cetak Leger</span>
                    </button>
                </div>
            @endif
        </div>
    </div>

    <!-- Ledger Table Container -->
    @if($selectedClass)
        <div class="w-full max-w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

            <!-- Table Header Banner -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between px-6 py-4 bg-brand-50/50 dark:bg-brand-500/5 border-b border-gray-100 dark:border-gray-800 gap-2">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                        Leger Nilai: Kelas {{ $selectedClass->nama }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Wali Kelas: <strong>{{ $selectedClass->waliKelas?->nama ?? '-' }}</strong> &bull; Total: <strong>{{ count($students) }} Siswa</strong>
                    </p>
                </div>
                <div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-100 text-brand-700 dark:bg-brand-500/20 dark:text-brand-300">
                        Tahun Ajaran: {{ $active_year ? $active_year->year . ' (' . $active_year->semester . ')' : '-' }}
                    </span>
                </div>
            </div>

            <!-- Scrollable Ledger Table View -->
            <div class="max-w-full overflow-x-auto custom-scrollbar">
                <table class="w-full text-start border-collapse text-xs">
                    <thead>
                        <!-- Header Row 1: Group Titles -->
                        <tr class="border-b border-gray-200 bg-gray-50/80 text-gray-700 font-bold dark:border-gray-800 dark:bg-gray-900/60 dark:text-gray-300">
                            <th rowspan="2" class="px-3 py-3 text-center border-e border-gray-200 dark:border-gray-800 w-12 sticky start-0 bg-gray-50/90 dark:bg-gray-900/90 z-10">No</th>
                            <th rowspan="2" class="px-4 py-3 text-start border-e border-gray-200 dark:border-gray-800 min-w-[200px] sticky start-12 bg-gray-50/90 dark:bg-gray-900/90 z-10">Nama Siswa</th>
                            <th rowspan="2" class="px-3 py-3 text-start border-e border-gray-200 dark:border-gray-800 min-w-[110px]">NISN</th>
                            <th rowspan="2" class="px-2 py-3 text-center border-e border-gray-200 dark:border-gray-800 w-10">JK</th>
                            @foreach($subjects as $subj)
                                <th colspan="{{ $maxSemester }}" class="px-2 py-2 text-center border-e border-gray-200 dark:border-gray-800 truncate max-w-[180px]" title="{{ $subj->nama }}">
                                    {{ $subj->kode ?: \Illuminate\Support\Str::limit($subj->nama, 15) }}
                                </th>
                            @endforeach
                            <th rowspan="2" class="px-3 py-3 text-center bg-brand-50/60 dark:bg-brand-500/10 font-bold text-brand-700 dark:text-brand-400 min-w-[70px]">Rata-rata</th>
                        </tr>
                        <!-- Header Row 2: Semester Columns -->
                        <tr class="border-b border-gray-200 bg-gray-100/70 text-gray-600 font-semibold dark:border-gray-800 dark:bg-gray-900/40 dark:text-gray-400 text-[11px]">
                            @foreach($subjects as $subj)
                                @for($sm = 1; $sm <= $maxSemester; $sm++)
                                    <th class="px-1.5 py-1.5 text-center border-e border-gray-200 dark:border-gray-800 w-10">
                                        S{{ $sm }}
                                    </th>
                                @endfor
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse($students as $idx => $st)
                            @php
                                $totalNilai = 0;
                                $countNilai = 0;
                            @endphp
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition-colors">
                                <td class="px-3 py-2.5 text-center text-gray-400 border-e border-gray-100 dark:border-gray-800 sticky start-0 bg-white dark:bg-gray-900 z-10">
                                    {{ $idx + 1 }}
                                </td>
                                <td class="px-4 py-2.5 font-bold text-gray-800 dark:text-white border-e border-gray-100 dark:border-gray-800 sticky start-12 bg-white dark:bg-gray-900 z-10 truncate max-w-[220px]">
                                    <a href="{{ route('admin.master.siswa.nilai_rapor', $st->id) }}" class="hover:text-brand-600 dark:hover:text-brand-400" title="Klik untuk input/edit nilai rapor">
                                        {{ $st->nama }}
                                    </a>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-gray-500 dark:text-gray-400 border-e border-gray-100 dark:border-gray-800">
                                    {{ $st->nisn ?: '-' }}
                                </td>
                                <td class="px-2 py-2.5 text-center font-semibold text-gray-600 dark:text-gray-300 border-e border-gray-100 dark:border-gray-800">
                                    {{ $st->jk }}
                                </td>
                                @foreach($subjects as $subj)
                                    @for($sm = 1; $sm <= $maxSemester; $sm++)
                                        @php
                                            $val = $grades[$st->id][$subj->id][$sm] ?? null;
                                            if ($val !== null && is_numeric($val)) {
                                                $totalNilai += $val;
                                                $countNilai++;
                                            }
                                        @endphp
                                        <td class="px-1.5 py-2 text-center border-e border-gray-100 dark:border-gray-800 font-mono {{ $val !== null ? 'font-semibold text-gray-800 dark:text-white' : 'text-gray-300 dark:text-gray-700' }}">
                                            {{ $val !== null ? number_format($val, 0) : '-' }}
                                        </td>
                                    @endfor
                                @endforeach
                                <td class="px-3 py-2.5 text-center font-bold text-brand-600 dark:text-brand-400 bg-brand-50/30 dark:bg-brand-500/5 font-mono">
                                    {{ $countNilai > 0 ? number_format($totalNilai / $countNilai, 1) : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 4 + (count($subjects) * $maxSemester) + 1 }}" class="py-12 text-center text-gray-400">
                                    Belum ada siswa aktif terdaftar di kelas {{ $selectedClass->nama }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>
    @else
        <div class="rounded-2xl border border-gray-200 bg-white p-12 text-center shadow-theme-xs dark:border-gray-800 dark:bg-gray-900">
            <x-common.empty-state
                title="Pilih Kelas Terlebih Dahulu"
                description="Silakan pilih rombongan belajar di atas untuk menampilkan leger nilai rapor siswa."
            />
        </div>
    @endif

</div>
@endsection
