@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">Nilai Asesmen &amp; Progres Belajar</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
            Rekap nilai asesmen harian, status susulan, dan remedial per mata pelajaran agar siswa &amp; orang tua dapat memantau perkembangan belajar secara transparan.
        </p>
    </div>

    <!-- 4 KPI -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-[11px] font-semibold uppercase text-gray-400">Total Asesmen</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total_asesmen'] }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500">Semester aktif</p>
        </div>
        <div class="rounded-2xl border border-brand-200 bg-brand-50/40 p-4 shadow-theme-xs dark:border-brand-500/20 dark:bg-brand-500/10">
            <p class="text-[11px] font-semibold uppercase text-brand-700 dark:text-brand-300">Rata-Rata Nilai</p>
            <p class="mt-1 text-2xl font-bold text-brand-700 dark:text-brand-300">{{ $stats['rata_rata'] !== null ? number_format($stats['rata_rata'], 1) : '-' }}</p>
            <p class="mt-0.5 text-[11px] text-brand-600/80 dark:text-brand-400/80">Dari asesmen yang sudah dinilai</p>
        </div>
        <div class="rounded-2xl border border-warning-200 bg-warning-50/40 p-4 shadow-theme-xs dark:border-warning-500/20 dark:bg-warning-500/10">
            <p class="text-[11px] font-semibold uppercase text-warning-700 dark:text-warning-300">Menunggu Susulan</p>
            <p class="mt-1 text-2xl font-bold text-warning-700 dark:text-warning-300">{{ $stats['belum_ikut'] }}</p>
            <p class="mt-0.5 text-[11px] text-warning-600/80 dark:text-warning-400/80">Belum ikut ulangan/tugas</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <p class="text-[11px] font-semibold uppercase text-gray-400">Sudah Remedial</p>
            <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['remedial'] }}</p>
            <p class="mt-0.5 text-[11px] text-gray-500">Perbaikan nilai tercatat</p>
        </div>
    </div>

    <!-- Ringkasan Per Mata Pelajaran -->
    @if(!empty($mapelSummary))
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-3">Ringkasan Per Mata Pelajaran</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($mapelSummary as $ms)
                    <a href="{{ route('siswa.nilai', ['mapel_id' => $ms['mapel_id']]) }}"
                       class="rounded-xl border p-3.5 transition {{ $selectedMapelId === (int) $ms['mapel_id'] ? 'border-brand-500 bg-brand-50/50 dark:bg-brand-500/15' : 'border-gray-100 hover:border-brand-300 dark:border-gray-800' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-gray-900 dark:text-white truncate">{{ $ms['nama_mapel'] }}</div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ $ms['nama_guru'] }}</div>
                            </div>
                            <span class="inline-flex rounded-lg bg-brand-50 px-2 py-0.5 text-xs font-extrabold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                {{ $ms['avg'] !== null ? number_format($ms['avg'], 1) : '-' }}
                            </span>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-2 text-[10px] text-gray-500 dark:text-gray-400">
                            <span>{{ $ms['count'] }} asesmen</span>
                            @if($ms['belum_ikut'] > 0)
                                <span class="text-warning-600 font-bold">&bull; {{ $ms['belum_ikut'] }} belum ikut</span>
                            @endif
                            @if($ms['remedial'] > 0)
                                <span class="text-blue-light-600 font-bold">&bull; {{ $ms['remedial'] }} remedial</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Rincian Nilai Asesmen -->
    <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-gray-800">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white">Rincian Nilai Asesmen</h3>
            <form method="GET" action="{{ route('siswa.nilai') }}" class="flex items-center gap-2">
                <select name="mapel_id" onchange="this.form.submit()" class="h-9 rounded-xl border border-gray-200 bg-white px-3 text-xs text-gray-700 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                    <option value="">Semua Mata Pelajaran</option>
                    @foreach($mapelList as $mid => $mName)
                        <option value="{{ $mid }}" @selected($selectedMapelId === (int) $mid)>{{ $mName }}</option>
                    @endforeach
                </select>
                @if($selectedMapelId > 0)
                    <a href="{{ route('siswa.nilai') }}" class="text-xs text-brand-600 hover:underline">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-start text-xs">
                <thead class="bg-gray-50 text-[11px] font-bold uppercase text-gray-500 dark:bg-gray-900/50 dark:text-gray-400 border-b border-gray-100 dark:border-gray-800">
                    <tr>
                        <th class="px-4 py-3 text-start">Tanggal</th>
                        <th class="px-4 py-3 text-start">Mata Pelajaran &amp; Asesmen</th>
                        <th class="px-3 py-3 text-center">Status</th>
                        <th class="px-3 py-3 text-center">Nilai Awal</th>
                        <th class="px-3 py-3 text-center">Remedial</th>
                        <th class="px-4 py-3 text-center">Nilai Akhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($rows as $r)
                        @php
                            $isBelum = ($r->status_peserta ?? '') === 'belum_ikut' || ($r->nilai === null && $r->nilai_remedial === null && $r->nilai_final === null);
                            $finalScore = $r->nilai_final ?? $r->nilai_remedial ?? $r->nilai;
                        @endphp
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-4 py-2.5 whitespace-nowrap text-gray-600 dark:text-gray-300">
                                {{ !empty($r->tanggal_asesmen) ? format_tanggal_indo($r->tanggal_asesmen) : '-' }}
                            </td>
                            <td class="px-4 py-2.5">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $r->nama_mapel ?: '-' }}</div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                    {{ $r->judul_asesmen ?: ($r->jenis_nilai ?: 'Asesmen') }}
                                    @if(!empty($r->kode_tp))
                                        &bull; <span class="font-mono text-brand-600 dark:text-brand-400">{{ $r->kode_tp }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if($isBelum)
                                    <span class="inline-flex rounded-full bg-warning-50 px-2.5 py-0.5 text-[10px] font-bold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">Belum Ikut</span>
                                @elseif(($r->status_peserta ?? '') === 'susulan')
                                    <span class="inline-flex rounded-full bg-blue-light-50 px-2.5 py-0.5 text-[10px] font-bold text-blue-light-700 dark:bg-blue-light-500/15 dark:text-blue-light-300">Susulan</span>
                                @else
                                    <span class="inline-flex rounded-full bg-success-50 px-2.5 py-0.5 text-[10px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-300">Hadir</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center text-gray-600 dark:text-gray-300">{{ $r->nilai !== null ? $r->nilai : '-' }}</td>
                            <td class="px-3 py-2.5 text-center text-blue-light-700 dark:text-blue-light-300 font-semibold">{{ $r->nilai_remedial !== null ? $r->nilai_remedial : '-' }}</td>
                            <td class="px-4 py-2.5 text-center font-extrabold text-gray-900 dark:text-white">{{ $finalScore !== null ? $finalScore : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-gray-400">Belum ada nilai asesmen yang dipublikasikan pada semester ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
