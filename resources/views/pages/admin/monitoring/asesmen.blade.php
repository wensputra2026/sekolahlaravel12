@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Page Header & Breadcrumb -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">
                Monitoring Asesmen & Penilaian
            </h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pemantauan data evaluasi hasil belajar siswa, formatif, sumatif, dan ulangan harian.
            </p>
        </div>
    </div>

    <!-- Data Table Container -->
    <div class="w-full max-w-full overflow-visible rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">

        <!-- Top Structured Filter Bar -->
        <div class="px-4 py-4 sm:px-6 border-b border-gray-100 dark:border-gray-800">
            <form action="{{ url('admin/asesmen') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-center">
                <div>
                    <x-ui.searchable-select name="gtk_id" :options="collect($gtkList ?? [])->pluck('nama', 'id')->toArray()" :value="$gtk_id ?? ''" placeholder="Semua Guru" :autoSubmit="true" />
                </div>

                <div>
                    <x-ui.searchable-select name="kelas_id" :options="collect($kelasList ?? [])->pluck('nama', 'id')->toArray()" :value="$kelas_id ?? ''" placeholder="Semua Kelas" :autoSubmit="true" />
                </div>

                <div>
                    <x-ui.searchable-select name="mapel_id" :options="collect($mapelList ?? [])->pluck('nama', 'id')->toArray()" :value="$mapel_id ?? ''" placeholder="Semua Mapel" :autoSubmit="true" />
                </div>

                <div>
                    <select name="jenis_nilai" onchange="this.form.submit()"
                        class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                        <option value="">-- Semua Jenis Nilai --</option>
                        @foreach($jenisList ?? [] as $jn)
                            <option value="{{ $jn }}" {{ (string) ($jenis_nilai ?? '') === (string) $jn ? 'selected' : '' }}>{{ $jn }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="relative">
                    <input type="text" name="keyword" value="{{ $keyword }}" placeholder="Cari nama / NISN / NIPD..."
                        class="h-10 w-full rounded-xl border border-gray-200 bg-gray-50/50 ps-9 pe-3 text-xs text-gray-800 placeholder-gray-400 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                    <span class="absolute inset-y-0 start-0 flex items-center ps-3 text-gray-400">
                        <x-svg.search class="size-4" />
                    </span>
                </div>

                <div class="flex items-center gap-2">
                    <button type="submit" class="h-10 px-4 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                        Filter
                    </button>
                    @if($keyword || ($gtk_id ?? null) || ($kelas_id ?? null) || ($mapel_id ?? null) || ($jenis_nilai ?? null))
                        <a href="{{ url('admin/asesmen') }}" class="h-10 inline-flex items-center px-3 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">
                            Reset
                        </a>
                    @endif
                </div>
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
                        <th class="py-3.5 px-4 text-start">Jenis & Keterangan</th>
                        <th class="py-3.5 px-4 text-center w-24">Nilai</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($asesmen as $idx => $a)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02] transition">
                            <td class="py-3 px-4 text-center text-gray-400 font-medium">
                                {{ $asesmen->firstItem() + $idx }}
                            </td>
                            <td class="py-3 px-4 text-xs text-gray-500 whitespace-nowrap">
                                {{ format_tanggal_indo($a->tanggal ?? $a->created_at ?? null) }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-gray-800 dark:text-white block">{{ $a->nama_siswa ?: '-' }}</span>
                                <span class="text-xs text-gray-400 font-mono">
                                    NISN: {{ $a->nisn ?: '-' }} {{ !empty($a->nipd) ? 'â€¢ NIPD: ' . $a->nipd : '' }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-medium text-gray-800 dark:text-white block">{{ $a->nama_mapel ?: '-' }}</span>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-medium bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                    {{ $a->nama_kelas ?: '-' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                {{ $a->nama_guru ?: '-' }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">
                                    {{ $a->jenis_nilai ?: 'Ulangan' }}
                                </span>
                                @if(!empty($a->keterangan))
                                    <span class="block text-xs text-gray-400 mt-0.5">{{ $a->keterangan }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center justify-center rounded-lg px-2.5 py-1 text-sm font-bold {{ $a->nilai >= 75 ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400' }}">
                                    {{ $a->nilai }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12">
                                <x-common.empty-state
                                    title="Belum Ada Rekap Asesmen"
                                    description="Belum ada data nilai atau asesmen siswa yang sesuai filter."
                                    icon="bar-chart"
                                />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($asesmen->hasPages())
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-800">
                {{ $asesmen->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
