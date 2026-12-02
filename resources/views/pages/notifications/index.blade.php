@extends('layouts.app')

@section('content')
@php
    $col = collect($notifications ?? []);
    $counts = [
        'all' => $col->count(),
        'warning' => $col->where('type', 'warning')->count(),
        'error' => $col->where('type', 'error')->count(),
        'success' => $col->where('type', 'success')->count(),
        'info' => $col->where('type', 'info')->count(),
    ];
@endphp

<div class="space-y-6" x-data="{ activeFilter: 'all', dismissed: [] }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">{{ $title }}</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Pemberitahuan otomatis terkait verifikasi perangkat ajar Wakasek Kurikulum, pengingat absensi, jadwal mengajar, dan tugas Anda.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-1.5 rounded-xl border border-gray-200 bg-white p-1 dark:border-gray-800 dark:bg-white/[0.03]">
            @foreach(['all' => 'Semua', 'warning' => 'Pengingat', 'error' => 'Perlu Revisi', 'success' => 'Disetujui', 'info' => 'Info'] as $fk => $fl)
                <button type="button" @click="activeFilter = '{{ $fk }}'"
                    :class="activeFilter === '{{ $fk }}' ? 'bg-brand-500 text-white shadow-theme-xs' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5'"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition cursor-pointer">
                    {{ $fl }} <span class="ms-1 opacity-80">({{ $counts[$fk] }})</span>
                </button>
            @endforeach
        </div>
    </div>

    <div class="space-y-3">
        @forelse($notifications as $idx => $n)
            @php
                $type = $n['type'] ?? 'info';
                $borderClass = match ($type) {
                    'success' => 'border-success-200 bg-success-50/40 dark:border-success-500/30 dark:bg-success-500/10',
                    'warning' => 'border-warning-200 bg-warning-50/40 dark:border-warning-500/30 dark:bg-warning-500/10',
                    'error' => 'border-error-200 bg-error-50/40 dark:border-error-500/30 dark:bg-error-500/10',
                    default => 'border-brand-200 bg-brand-50/40 dark:border-brand-500/30 dark:bg-brand-500/10',
                };
                $iconClass = match ($type) {
                    'success' => 'bg-success-500 text-white',
                    'warning' => 'bg-warning-500 text-white',
                    'error' => 'bg-error-500 text-white',
                    default => 'bg-brand-500 text-white',
                };
            @endphp
            <div x-show="(activeFilter === 'all' || activeFilter === '{{ $type }}') && !dismissed.includes({{ $idx }})"
                 x-transition
                 class="rounded-2xl border p-4 sm:p-5 shadow-theme-xs transition {{ $borderClass }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start gap-3.5 min-w-0">
                        <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl shadow-theme-xs {{ $iconClass }}">
                            @if($type === 'success')
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            @elseif($type === 'warning')
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                            @elseif($type === 'error')
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @else
                                <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            @endif
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-bold text-gray-900 dark:text-white">{{ $n['title'] }}</h3>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $n['badge'] }}">{{ $n['tag'] }}</span>
                                @if(!empty($n['time']))
                                    <span class="text-[11px] text-gray-500 dark:text-gray-400">&bull; {{ $n['time'] }}</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs sm:text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ $n['desc'] }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0 sm:ms-4">
                        @if(!empty($n['url']))
                            <a href="{{ $n['url'] }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white px-3.5 py-2 text-xs font-semibold text-gray-800 border border-gray-200 hover:border-brand-400 hover:text-brand-600 dark:bg-gray-900 dark:border-gray-700 dark:text-gray-200 transition shadow-theme-xs">
                                <span>{{ $n['action_label'] ?? 'Buka' }}</span>
                                <span>&rarr;</span>
                            </a>
                        @endif
                        <button type="button" @click="dismissed.push({{ $idx }})" title="Sembunyikan sementara" class="rounded-xl p-2 text-gray-400 hover:bg-white/60 hover:text-gray-700 dark:hover:bg-white/10 transition cursor-pointer">
                            <svg class="size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-gray-200 bg-white p-12 text-center shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                <x-common.empty-state title="Tidak Ada Pemberitahuan Baru" description="Semua absensi, jadwal mengajar, dan perangkat pembelajaran Anda sudah up-to-date." />
            </div>
        @endforelse
    </div>
</div>
@endsection
