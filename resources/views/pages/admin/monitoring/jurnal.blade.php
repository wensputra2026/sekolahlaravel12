@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Monitoring Jurnal Mengajar / Harian
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pemantauan realisasi pembelajaran kelas harian oleh guru serta jurnal kerja harian Tata Usaha / Tenaga Kependidikan.
            </p>
        </div>
    </div>

    <!-- Data Table Container -->
    <div class="w-full max-w-full overflow-visible rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        <!-- Top Table Controls -->
        <div class="flex flex-col gap-4 px-4 py-4 lg:flex-row lg:items-center lg:justify-between sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <form action="{{ url('admin/jurnal') }}" method="GET" class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                <div>
                    <input type="date" name="tanggal" value="{{ $tanggal }}"
                        class="h-10 rounded-xl border border-gray-200 bg-gray-50/50 px-3 text-xs sm:text-sm text-gray-800 transition focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                </div>

                <div class="w-full sm:w-56">
                    <x-ui.searchable-select name="gtk_id" :options="collect($gtkList)->pluck('nama', 'id')->toArray()" :value="$gtk_id" placeholder="Semua Guru / GTK" :autoSubmit="true" />
                </div>

                <div class="w-full sm:w-44">
                    <x-ui.searchable-select name="kelas_id" :options="collect($kelasList ?? [])->pluck('nama', 'id')->toArray()" :value="$kelas_id ?? ''" placeholder="Semua Kelas" :autoSubmit="true" />
                </div>

                <button type="submit" class="h-10 px-4 rounded-xl bg-brand-500 text-xs sm:text-sm font-semibold text-white shadow-theme-xs hover:bg-brand-600 transition cursor-pointer">
                    Filter
                </button>

                @if($tanggal || $gtk_id || ($kelas_id ?? null))
                    <a href="{{ url('admin/jurnal') }}" class="px-3 py-2 text-xs font-semibold text-gray-500 hover:text-gray-700 dark:text-gray-400">
                        Reset
                    </a>
                @endif
            </form>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('admin.jurnal.export_excel', request()->query()) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    <x-svg.download class="size-3.5" />
                    <span>Export Excel</span>
                </a>
                <a href="{{ route('admin.jurnal.export_pdf', request()->query()) }}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                    <x-svg.printer class="size-3.5" />
                    <span>Cetak PDF</span>
                </a>
            </div>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 text-start">Tanggal & Jam</th>
                        <th class="py-3.5 px-4 text-start">Guru Pengampu</th>
                        <th class="py-3.5 px-4 text-start">Mata Pelajaran & Kelas</th>
                        <th class="py-3.5 px-4 text-start">Materi & Metode</th>
                        <th class="py-3.5 px-4 text-center">Kehadiran (H/S/I/A)</th>
                        <th class="py-3.5 px-4 text-center w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($jurnal as $idx => $j)
                        @php
                            $kehadiran = json_decode($j->kehadiran_json ?? '[]', true);
                            $h = 0; $s = 0; $i = 0; $a = 0;
                            if (is_array($kehadiran)) {
                                foreach ($kehadiran as $st) {
                                    $c = strtoupper((string) $st);
                                    if ($c === 'H') $h++;
                                    elseif ($c === 'S') $s++;
                                    elseif ($c === 'I') $i++;
                                    elseif ($c === 'A') $a++;
                                }
                            }
                        @endphp
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                            <td class="py-3 px-4 text-center text-gray-400 font-medium">
                                {{ $jurnal->firstItem() + $idx }}
                            </td>
                            <td class="py-3 px-4 text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                <span class="font-medium block">{{ format_tanggal_indo($j->tanggal) }}</span>
                                <span class="text-xs text-gray-400">{{ $j->jam_mulai ? substr($j->jam_mulai,0,5) : '' }} - {{ $j->jam_selesai ? substr($j->jam_selesai,0,5) : '' }}</span>
                            </td>
                            <td class="py-3 px-4 font-semibold text-gray-800 dark:text-white">
                                {{ $j->nama_guru ?: '-' }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-medium text-gray-800 dark:text-white block">{{ $j->nama_mapel ?: '-' }}</span>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-medium bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">
                                    {{ $j->nama_kelas ?: '-' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                <span class="line-clamp-2 font-medium text-gray-800 dark:text-white">{{ $j->materi ?: '-' }}</span>
                                @if(!empty($j->metode))
                                    <span class="mt-1 inline-flex items-center rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-400">
                                        Metode: {{ $j->metode }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($h + $s + $i + $a > 0)
                                    <div class="inline-flex flex-wrap items-center justify-center gap-1">
                                        <span class="rounded bg-success-50 px-1.5 py-0.5 text-[11px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-400" title="Hadir">H:{{ $h }}</span>
                                        <span class="rounded bg-brand-50 px-1.5 py-0.5 text-[11px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400" title="Sakit">S:{{ $s }}</span>
                                        <span class="rounded bg-warning-50 px-1.5 py-0.5 text-[11px] font-bold text-warning-700 dark:bg-warning-500/15 dark:text-warning-400" title="Izin">I:{{ $i }}</span>
                                        <span class="rounded bg-error-50 px-1.5 py-0.5 text-[11px] font-bold text-error-700 dark:bg-error-500/15 dark:text-error-400" title="Alpa">A:{{ $a }}</span>
                                    </div>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <a href="{{ url('admin/jurnal/detail/' . $j->id) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-50 text-brand-600 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-400 transition">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12">
                                <x-common.empty-state
                                    title="Belum Ada Jurnal Mengajar"
                                    description="Belum ada riwayat aktivitas jurnal mengajar yang tercatat."
                                    icon="book"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($jurnal->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">
                {{ $jurnal->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
