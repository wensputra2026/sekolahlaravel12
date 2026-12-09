@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
        @if(!empty($subtitle))
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        @foreach($cards as $c)
            <a href="{{ $c['url'] ?? '#' }}" class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] hover:border-brand-500/50 transition block">
                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $c['label'] }}</p>
                <p class="mt-2 text-2xl font-bold {{ $c['color'] ?? 'text-gray-900 dark:text-white' }}">{{ $c['value'] }}</p>
                @if(!empty($c['hint']))
                    <span class="mt-2 inline-block text-[11px] font-semibold text-brand-600 dark:text-brand-400">{{ $c['hint'] }} &rarr;</span>
                @endif
            </a>
        @endforeach
    </div>

    @php
        $sharedRole = strtolower((string) session('current_role', ''));
        $videoAudience = $sharedRole === 'admin'
            ? 'admin'
            : (in_array($sharedRole, ['kepala-sekolah', 'kurikulum'], true) ? 'pimpinan' : 'tugas-tambahan');
    @endphp
    <x-common.video-guide-card :audience="$videoAudience" />

    @if(!empty($quickLinks))
        <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <h3 class="text-sm font-bold text-gray-800 dark:text-white mb-4">Akses Cepat Modul</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                @foreach($quickLinks as $ql)
                    <a href="{{ $ql['url'] }}" class="flex items-center justify-between rounded-xl border border-gray-100 dark:border-gray-800 px-4 py-3 hover:border-brand-500/50 hover:bg-brand-50/30 dark:hover:bg-brand-500/5 transition">
                        <div>
                            <div class="text-sm font-semibold text-gray-800 dark:text-white">{{ $ql['label'] }}</div>
                            @if(!empty($ql['desc']))
                                <div class="text-xs text-gray-400">{{ $ql['desc'] }}</div>
                            @endif
                        </div>
                        <span class="text-brand-500 font-bold">&rarr;</span>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    @if(!empty($recentTable) || !empty($secondaryTable))
        <div class="grid grid-cols-1 gap-6 {{ (!empty($recentTable) && !empty($secondaryTable)) ? 'lg:grid-cols-2' : '' }}">
            @foreach(array_filter([$recentTable ?? null, $secondaryTable ?? null]) as $tbl)
                <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
                    <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-gray-800">
                        <h3 class="text-sm font-bold text-gray-800 dark:text-white">{{ $tbl['title'] ?? 'Aktivitas Terbaru' }}</h3>
                        @if(!empty($tbl['viewAllUrl']))
                            <a href="{{ $tbl['viewAllUrl'] }}" class="text-xs font-semibold text-brand-600 dark:text-brand-400 hover:underline">Lihat Semua &rarr;</a>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-start text-xs sm:text-sm">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/50 text-[11px] font-bold uppercase text-gray-500 dark:border-gray-800 dark:bg-gray-800/20">
                                    <th class="py-3 px-4 text-center w-12">No</th>
                                    @foreach($tbl['columns'] ?? [] as $col)
                                        <th class="py-3 px-4 {{ $col['align'] ?? 'text-start' }}">{{ $col['label'] }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                @forelse($tbl['rows'] ?? [] as $idx => $r)
                                    <tr>
                                        <td class="py-3 px-4 text-center text-gray-400">{{ $idx + 1 }}</td>
                                        @foreach($tbl['columns'] ?? [] as $col)
                                            @php
                                                $k = $col['key'];
                                                $v = is_array($r) ? ($r[$k] ?? null) : ($r->{$k} ?? null);
                                            @endphp
                                            <td class="py-3 px-4 {{ $col['align'] ?? 'text-start' }} {{ $col['class'] ?? 'text-gray-700 dark:text-gray-300' }}">
                                                @if(($col['type'] ?? '') === 'badge')
                                                    <span class="px-2 py-0.5 rounded text-xs font-semibold bg-brand-50 text-brand-700 dark:bg-brand-500/10 dark:text-brand-400">{{ $v ?: '-' }}</span>
                                                @elseif(($col['type'] ?? '') === 'money')
                                                    <span class="font-mono font-semibold">Rp {{ number_format((float) $v, 0, ',', '.') }}</span>
                                                @elseif(($col['type'] ?? '') === 'date' || (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}/', trim($v))))
                                                    {{ format_tanggal_indo($v) }}
                                                @else
                                                    {{ $v !== null && $v !== '' ? $v : '-' }}
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ count($tbl['columns'] ?? []) + 1 }}" class="py-8 text-center text-xs text-gray-400">Belum ada data terbaru.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
