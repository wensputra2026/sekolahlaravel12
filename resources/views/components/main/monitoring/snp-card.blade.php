@props([
    'key' => 'isi',
    'item' => [],
    'index' => 1,
])

@php
    $persentase = (int) ($item['persentase'] ?? 0);
    $status = $item['status'] ?? 'Kurang';
    $nama = $item['nama'] ?? ($item['title'] ?? 'Standar');
    $detail = $item['detail'] ?? [];

    if ($persentase >= 85) {
        $barClass = 'bg-success-500';
        $badgeClass = 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400';
        $numClass = 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-400';
    } elseif ($persentase >= 75) {
        $barClass = 'bg-brand-500';
        $badgeClass = 'bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400';
        $numClass = 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400';
    } elseif ($persentase >= 60) {
        $barClass = 'bg-warning-500';
        $badgeClass = 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-400';
        $numClass = 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400';
    } else {
        $barClass = 'bg-error-500';
        $badgeClass = 'bg-error-50 text-error-700 dark:bg-error-500/15 dark:text-error-400';
        $numClass = 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-400';
    }
@endphp

<div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between hover:border-brand-500/60 hover:-translate-y-0.5 transition duration-200">
    <div>
        <div class="flex items-center justify-between gap-2 mb-3">
            <span class="flex size-8 items-center justify-center rounded-xl font-bold text-xs {{ $numClass }}">
                0{{ $index }}
            </span>
            <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeClass }}">
                <span class="size-1.5 rounded-full {{ $barClass }}"></span>
                {{ $status }}
            </span>
        </div>

        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
            {{ $nama }}
        </h4>

        <div class="my-3 flex items-baseline justify-between">
            <span class="text-3xl font-extrabold text-gray-900 dark:text-white">{{ $persentase }}%</span>
            <span class="text-[11px] text-gray-400">Capaian Mutu</span>
        </div>

        <!-- Progress Bar -->
        <div class="w-full h-2 rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden mb-4">
            <div class="h-full rounded-full transition-all duration-500 {{ $barClass }}" style="width: {{ min(100, max(0, $persentase)) }}%"></div>
        </div>

        <!-- Detail Breakdown Box -->
        <div class="rounded-xl bg-gray-50/80 dark:bg-gray-800/50 p-3 text-xs space-y-1.5 border border-gray-100 dark:border-gray-800">
            @if(!empty($detail))
                @foreach($detail as $k => $v)
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500 dark:text-gray-400">{{ ucwords(str_replace('_', ' ', $k)) }}</span>
                        <span class="font-bold text-gray-800 dark:text-white font-mono">
                            @if(in_array($k, ['total_anggaran', 'realisasi']))
                                Rp {{ number_format((float) $v, 0, ',', '.') }}
                            @else
                                {{ is_numeric($v) ? number_format((float) $v, 0, ',', '.') : $v }}
                            @endif
                        </span>
                    </div>
                @endforeach
            @else
                <p class="text-center italic text-gray-400 py-1">Data real-time terintegrasi</p>
            @endif
        </div>
    </div>

    <div class="pt-4 mt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between">
        <span class="text-[11px] text-gray-400">Indikator Rinci</span>
        <a href="{{ route('admin.monitoring.standar', $key) }}" class="inline-flex items-center gap-1 rounded-lg bg-brand-50 px-3 py-1.5 text-xs font-semibold text-brand-600 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-400 transition">
            <span>Lihat Detail</span>
            <x-svg.chevron-right class="size-3.5 rtl:rotate-180" />
        </a>
    </div>
</div>
