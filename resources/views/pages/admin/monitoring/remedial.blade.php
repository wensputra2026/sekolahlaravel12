@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Monitoring Remedial & Pengayaan
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pemantauan tindak lanjut ketuntasan belajar siswa (program remedial atau pengayaan materi).
            </p>
        </div>
    </div>

    <!-- Data Table Container -->
    <div class="w-full max-w-full overflow-visible rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        <!-- Top Filter Bar -->
        <div class="px-4 py-4 sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <form action="{{ url('admin/remedial') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="w-full sm:w-56">
                    <x-ui.searchable-select name="gtk_id" :options="collect($gtkList ?? [])->pluck('nama', 'id')->toArray()" :value="$gtk_id ?? ''" placeholder="Semua Guru" :autoSubmit="true" />
                </div>

                <div class="w-full sm:w-48">
                    <select name="jenis" onchange="this.form.submit()"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3 text-xs sm:text-sm text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">-- Semua Jenis --</option>
                        <option value="Remedial" {{ ($jenis ?? '') === 'Remedial' ? 'selected' : '' }}>Remedial</option>
                        <option value="Pengayaan" {{ ($jenis ?? '') === 'Pengayaan' ? 'selected' : '' }}>Pengayaan</option>
                    </select>
                </div>

                <div class="relative w-full sm:w-64">
                    <input type="text" name="keyword" value="{{ $keyword ?? '' }}" placeholder="Cari nama siswa / mapel..."
                        class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 ps-9 pe-3 text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    <span class="absolute inset-y-0 start-0 flex items-center ps-3 text-gray-400">
                        <x-svg.search class="size-4" />
                    </span>
                </div>

                <button type="submit" class="h-10 px-4 rounded-xl bg-brand-500 text-xs sm:text-sm font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                    Filter
                </button>

                @if(($gtk_id ?? null) || ($jenis ?? null) || ($keyword ?? null))
                    <a href="{{ url('admin/remedial') }}" class="h-10 inline-flex items-center px-3 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Table View -->
        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:border-gray-800 dark:bg-gray-800/20 dark:text-gray-400">
                        <th class="py-3.5 px-4 text-center w-12">No</th>
                        <th class="py-3.5 px-4 text-start">Tanggal</th>
                        <th class="py-3.5 px-4 text-start">Nama Siswa</th>
                        <th class="py-3.5 px-4 text-start">Kelas & Mapel</th>
                        <th class="py-3.5 px-4 text-start">Guru Pengampu</th>
                        <th class="py-3.5 px-4 text-center">Program</th>
                        <th class="py-3.5 px-4 text-start">Bentuk Kegiatan</th>
                        <th class="py-3.5 px-4 text-center w-32">Nilai Awal / Akhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($remedial as $idx => $r)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                            <td class="py-3 px-4 text-center text-gray-400 font-medium">
                                {{ $remedial->firstItem() + $idx }}
                            </td>
                            <td class="py-3 px-4 text-xs text-gray-500 whitespace-nowrap">
                                {{ format_tanggal_indo($r->tanggal ?? $r->created_at ?? null) }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-gray-800 dark:text-white block">{{ $r->nama_siswa ?: '-' }}</span>
                                @if(!empty($r->nisn))
                                    <span class="text-xs text-gray-400 font-mono">NISN: {{ $r->nisn }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-medium text-gray-800 dark:text-white block">{{ $r->nama_mapel ?: '-' }}</span>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-medium bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">
                                    {{ $r->nama_kelas ?: '-' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                {{ $r->nama_guru ?: '-' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if(strtolower($r->jenis ?? '') === 'pengayaan')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400">
                                        Pengayaan
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-warning-50 text-warning-700 dark:bg-warning-500/10 dark:text-warning-400">
                                        Remedial
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                {{ $r->bentuk_kegiatan ?? ($r->metode ?? ($r->keterangan ?? '-')) }}
                            </td>
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                <span class="text-xs font-medium text-gray-400">{{ $r->nilai_awal ?: '-' }}</span>
                                <span class="text-gray-400 mx-1">&rarr;</span>
                                <span class="text-xs font-bold text-success-600 dark:text-success-400">{{ $r->nilai_hasil ?? ($r->nilai_akhir ?? '-') }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12">
                                <x-common.empty-state
                                    title="Belum Ada Data Remedial & Pengayaan"
                                    description="Belum ada catatan tindak lanjut remedial atau pengayaan siswa yang tercatat."
                                    icon="check-circle"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($remedial->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">
                {{ $remedial->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
