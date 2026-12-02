@props([
    'result' => null,
])

@if(is_array($result))
<div class="rounded-2xl border {{ !empty($result['dry_run']) ? 'border-amber-200 bg-amber-50/70 dark:border-amber-500/30 dark:bg-amber-500/10' : 'border-emerald-200 bg-emerald-50/60 dark:border-emerald-500/30 dark:bg-emerald-500/10' }} p-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ !empty($result['dry_run']) ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300' : 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300' }}">
                {{ !empty($result['dry_run']) ? 'MODE PREVIEW (TIDAK DISIMPAN KE DB)' : 'BERHASIL DISINKRONKAN KE DATABASE' }}
            </span>
            <h4 class="mt-2 text-base font-bold text-gray-900 dark:text-white">{{ $result['label'] ?? 'Hasil Sinkronisasi' }}</h4>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            <div class="rounded-xl bg-white px-3.5 py-2 text-center shadow-2xs dark:bg-gray-900">
                <div class="text-lg font-bold text-emerald-600">{{ $result['created'] ?? 0 }}</div>
                <div class="text-[11px] text-gray-500">Data Baru</div>
            </div>
            <div class="rounded-xl bg-white px-3.5 py-2 text-center shadow-2xs dark:bg-gray-900">
                <div class="text-lg font-bold text-brand-500">{{ $result['updated'] ?? 0 }}</div>
                <div class="text-[11px] text-gray-500">Diperbarui</div>
            </div>
            <div class="rounded-xl bg-white px-3.5 py-2 text-center shadow-2xs dark:bg-gray-900">
                <div class="text-lg font-bold text-gray-600 dark:text-gray-300">{{ $result['unchanged'] ?? 0 }}</div>
                <div class="text-[11px] text-gray-500">Sama</div>
            </div>
            <div class="rounded-xl bg-white px-3.5 py-2 text-center shadow-2xs dark:bg-gray-900">
                <div class="text-lg font-bold text-amber-600">{{ $result['skipped'] ?? 0 }}</div>
                <div class="text-[11px] text-gray-500">Dilewati</div>
            </div>
            <div class="rounded-xl bg-white px-3.5 py-2 text-center shadow-2xs dark:bg-gray-900">
                <div class="text-lg font-bold text-purple-600">{{ ($result['classes_created'] ?? 0) + ($result['classes_updated'] ?? 0) }}</div>
                <div class="text-[11px] text-gray-500">Rombel Sync</div>
            </div>
        </div>
    </div>

    @if(!empty($result['created_samples']) || !empty($result['updated_samples']))
        <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2">
            @if(!empty($result['created_samples']))
                <div class="rounded-xl bg-white p-4 dark:bg-gray-900/80">
                    <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-emerald-600">Contoh Data Baru (Maks 25)</div>
                    <ul class="max-h-52 space-y-1 overflow-y-auto text-xs text-gray-700 dark:text-gray-300">
                        @foreach($result['created_samples'] as $item)
                            <li class="truncate">• {{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if(!empty($result['updated_samples']))
                <div class="rounded-xl bg-white p-4 dark:bg-gray-900/80">
                    <div class="mb-2 text-xs font-semibold uppercase tracking-wider text-brand-500">Contoh Data Diperbarui (Maks 25)</div>
                    <ul class="max-h-52 space-y-1 overflow-y-auto text-xs text-gray-700 dark:text-gray-300">
                        @foreach($result['updated_samples'] as $item)
                            <li class="truncate">• {{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif
</div>
@endif
