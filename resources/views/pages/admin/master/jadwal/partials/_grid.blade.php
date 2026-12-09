@php
    $byDay = collect($hariList)->mapWithKeys(fn ($h) => [
        $h => $gridItems->where('hari', $h)->sortBy('jam_mulai')->values(),
    ]);
    $initialDay = $selected_hari ?: ($hariList[0] ?? 'Senin');
@endphp

<div x-data="{ activeDay: @js($initialDay) }" class="p-3.5 sm:p-5 space-y-4">
    {{-- Mobile Day Switcher Strip (Thumb-Friendly >= 44px, mencegah scroll vertikal berlebihan di HP) --}}
    <div class="sticky top-[58px] z-20 -mx-1 flex items-center gap-1.5 overflow-x-auto rounded-2xl border border-gray-200 bg-white/95 p-1.5 shadow-theme-xs backdrop-blur-sm md:hidden no-scrollbar dark:border-gray-800 dark:bg-gray-900/95">
        @foreach($hariList as $hari)
            @php $cnt = ($byDay[$hari] ?? collect())->count(); @endphp
            <button type="button"
                    @click="activeDay = @js($hari)"
                    :class="activeDay === @js($hari)
                        ? 'bg-brand-500 text-white shadow-theme-xs'
                        : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'"
                    class="inline-flex min-h-11 shrink-0 flex-1 items-center justify-center gap-1 rounded-xl px-2.5 text-xs font-semibold transition cursor-pointer">
                <span>{{ substr($hari, 0, 3) }}</span>
                <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold"
                      :class="activeDay === @js($hari) ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'">{{ $cnt }}</span>
            </button>
        @endforeach
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($hariList as $hari)
            @php $dayItems = $byDay[$hari] ?? collect(); @endphp
            <div x-bind:class="activeDay === @js($hari) ? 'flex' : 'hidden md:flex'"
                 class="rounded-2xl border border-gray-200 bg-gray-50/40 dark:border-gray-800 dark:bg-white/[0.02] flex-col overflow-hidden">
                <div class="flex items-center justify-between gap-2 border-b border-gray-100 bg-white px-4 py-3 dark:border-gray-800 dark:bg-gray-900/60">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $hari }}</span>
                        <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ $dayItems->count() }}</span>
                    </div>
                    <button type="button"
                            data-hari="{{ $hari }}"
                            @click="openCreate($el.dataset.hari)"
                            class="inline-flex min-h-11 md:min-h-9 items-center gap-1 rounded-xl bg-brand-50 px-3 text-xs font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
                        <x-svg.plus class="size-3.5" />
                        <span>Tambah</span>
                    </button>
                </div>

                <div class="p-3 space-y-2.5 flex-1">
                    @forelse($dayItems as $row)
                        @php
                            $gm = $row->guruMapel;
                            $hasConflict = !empty($row->conflicts);
                        @endphp
                        <div class="rounded-xl border p-3 transition {{ $hasConflict ? 'border-error-300 bg-error-50/60 dark:border-error-500/40 dark:bg-error-500/10' : 'border-gray-200 bg-white hover:border-brand-300 dark:border-gray-800 dark:bg-gray-900/80' }}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-1 font-mono text-[11px] font-bold text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                        {{ substr($row->jam_mulai, 0, 5) }}–{{ substr($row->jam_selesai, 0, 5) }}
                                    </span>
                                    <span class="rounded-md bg-brand-50 px-2 py-1 text-[11px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ $gm?->kelas?->nama ?? '-' }}</span>
                                </div>
                                <div class="flex items-center gap-1 shrink-0">
                                    <button type="button"
                                            data-id="{{ $row->id }}"
                                            data-kelas="{{ $gm?->kelas_id ?? '' }}"
                                            data-mapel="{{ $gm?->mata_pelajaran_id ?? '' }}"
                                            data-gtk="{{ $gm?->gtk_id ?? '' }}"
                                            data-hari="{{ $row->hari }}"
                                            data-mulai="{{ substr($row->jam_mulai, 0, 5) }}"
                                            data-selesai="{{ substr($row->jam_selesai, 0, 5) }}"
                                            data-ruangan="{{ $row->ruangan ?? '' }}"
                                            @click="openEdit($el.dataset)"
                                            title="Edit Jadwal"
                                            aria-label="Edit Jadwal"
                                            class="inline-flex size-11 md:size-9 items-center justify-center rounded-xl text-gray-500 hover:bg-gray-100 hover:text-brand-600 dark:text-gray-400 dark:hover:bg-gray-800 cursor-pointer">
                                        <x-svg.edit class="size-4" />
                                    </button>
                                    <button type="button"
                                            data-kelas="{{ $gm?->kelas_id ?? '' }}"
                                            data-mapel="{{ $gm?->mata_pelajaran_id ?? '' }}"
                                            data-gtk="{{ $gm?->gtk_id ?? '' }}"
                                            data-hari="{{ $row->hari }}"
                                            data-mulai="{{ substr($row->jam_mulai, 0, 5) }}"
                                            data-selesai="{{ substr($row->jam_selesai, 0, 5) }}"
                                            data-ruangan="{{ $row->ruangan ?? '' }}"
                                            @click="openDuplicate($el.dataset)"
                                            title="Duplikat ke Hari Berikutnya"
                                            aria-label="Duplikat Jadwal"
                                            class="inline-flex size-11 md:size-9 items-center justify-center rounded-xl text-gray-500 hover:bg-gray-100 hover:text-brand-600 dark:text-gray-400 dark:hover:bg-gray-800 cursor-pointer">
                                        <x-svg.copy class="size-4" />
                                    </button>
                                    <form action="{{ ($jadwalBaseUrl ?? url('admin/master/jadwal')) . '/delete/' . $row->id }}" method="POST" onsubmit="return confirm('Hapus jadwal ini?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus" aria-label="Hapus Jadwal"
                                                class="inline-flex size-11 md:size-9 items-center justify-center rounded-xl text-error-500 hover:bg-error-50 dark:hover:bg-error-500/10 cursor-pointer">
                                            <x-svg.trash class="size-4" />
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <div class="mt-2 text-xs sm:text-sm font-bold text-gray-900 dark:text-white">{{ $gm?->mataPelajaran?->nama ?? '-' }}</div>
                            <div class="mt-0.5 text-xs text-gray-600 dark:text-gray-400">{{ $gm?->gtk?->nama ?? '-' }} &bull; {{ $row->ruangan ?: ($gm?->kelas?->nama ?? '-') }}</div>
                            @if(!empty($row->is_parallel_agama))
                                <div class="mt-1.5 inline-flex items-center gap-1 rounded-lg bg-brand-50 px-2 py-0.5 text-[10px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                                    <span>Paralel Agama</span>
                                    <span>&bull; {{ count($row->parallel_agama_peers ?? []) + 1 }} agama bersamaan</span>
                                </div>
                            @endif
                            @if($hasConflict)
                                <div class="mt-2 rounded-lg bg-error-100/70 px-2.5 py-1.5 text-[11px] font-medium text-error-700 dark:bg-error-500/20 dark:text-error-300">
                                    {{ $row->conflicts[0] }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-gray-200 py-8 text-center text-xs text-gray-400 dark:border-gray-800">
                            Kosong — klik <strong>+ Tambah</strong> untuk isi slot
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>
