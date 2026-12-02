@extends('layouts.app')

@section('content')
@php $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']; @endphp
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Jadwal pelajaran mingguan {{ $activeYear ? 'Tahun Ajaran ' . ($activeYear->year ?? $activeYear->tahun ?? '-') . ' (' . ($activeYear->semester ?? '-') . ')' : '' }}.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($days as $day)
            @php $items = ($jadwalByDay ?? collect())->get($day, collect()); @endphp
            <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
                <div class="px-5 py-3.5 border-b border-gray-100 bg-gray-50/50 dark:border-gray-800 dark:bg-gray-800/20 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-gray-800 dark:text-white">{{ $day }}</h3>
                    <span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">{{ $items->count() }} Mapel</span>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($items as $j)
                        <div class="px-5 py-3 flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-gray-800 dark:text-white truncate">{{ $j->nama_mapel ?: '-' }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ $j->nama_guru ?: '-' }}</p>
                            </div>
                            <span class="font-mono text-[11px] font-semibold text-brand-600 dark:text-brand-400 whitespace-nowrap">{{ substr($j->jam_mulai ?? '', 0, 5) }} - {{ substr($j->jam_selesai ?? '', 0, 5) }}</span>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-gray-400">Tidak ada jadwal.</div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
