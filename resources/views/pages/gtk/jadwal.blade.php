@extends('layouts.app')

@section('content')
@php
    $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
    $grouped = collect($jadwal)->groupBy('hari');
    $taLabel = $activeYear ? (($activeYear->tahun ?? $activeYear->year ?? '-') . ' (' . ($activeYear->semester ?? '-') . ')') : '-';
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Jadwal mengajar mingguan Tahun Ajaran {{ $taLabel }}.</p>
        </div>
        <a href="{{ url('gtk/jurnal/create') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-500 px-4 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition">
            <span>Isi Jurnal Mengajar</span>
        </a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($days as $day)
            @php $items = $grouped->get($day, collect()); @endphp
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-100 bg-gray-50/50 dark:border-gray-800 dark:bg-gray-800/20 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white">{{ $day }}</h3>
                    <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ $items->count() }} Sesi</span>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($items as $j)
                        <div class="px-5 py-3 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-brand-600 dark:text-brand-400 truncate">{{ $j->nama_mapel ?: '-' }}</p>
                                <p class="text-xs font-medium text-gray-800 dark:text-white mt-0.5">{{ $j->nama_kelas ?: '-' }} &bull; <span class="text-gray-500 font-normal">{{ $j->ruangan ?: 'Ruang Kelas' }}</span></p>
                            </div>
                            <span class="font-mono text-[11px] font-semibold text-gray-600 dark:text-gray-300 whitespace-nowrap">{{ substr($j->jam_mulai ?? '', 0, 5) }} - {{ substr($j->jam_selesai ?? '', 0, 5) }}</span>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-gray-400">Tidak ada jadwal mengajar.</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    {{-- Status Penugasan Mengajar (Plotting GTK) di TA Aktif --}}
    @if(!empty($plottings) && $plottings->isNotEmpty() && empty($isPrintMode))
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="px-5 py-3.5 border-b border-gray-100 dark:border-gray-800 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white">Daftar Kelas &amp; Mapel yang Anda Ampu ({{ $taLabel }})</h3>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Jika masih berstatus <em>Belum dijadwalkan</em>, berarti Admin/TU belum menetapkan Hari &amp; Jam kelas tersebut di menu Master Jadwal Pelajaran.
                    </p>
                </div>
                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                    {{ $plottings->count() }} kelas diampu
                </span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 p-4">
                @foreach($plottings as $p)
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-gray-100 bg-gray-50/70 px-3.5 py-2.5 dark:border-gray-800 dark:bg-white/[0.02]">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-gray-900 dark:text-white truncate">{{ $p->nama_kelas ?: '-' }}</p>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ $p->nama_mapel ?: '-' }}</p>
                        </div>
                        @if($p->jadwal_count > 0)
                            <span class="shrink-0 rounded-full bg-success-50 px-2.5 py-0.5 text-[10px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-300">
                                {{ $p->jadwal_count }} sesi
                            </span>
                        @else
                            <span class="shrink-0 rounded-full bg-warning-50 px-2.5 py-0.5 text-[10px] font-bold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">
                                Belum dijadwalkan
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
