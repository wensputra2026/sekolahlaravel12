@php
    $byDay = collect($hariList)->mapWithKeys(fn ($h) => [
        $h => $gridItems->where('hari', $h)->sortBy('jam_mulai')->values(),
    ]);
@endphp

<div class="p-4 sm:p-5">
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($hariList as $hari)
            @php $dayItems = $byDay[$hari] ?? collect(); @endphp
            <div class="rounded-2xl border border-gray-200 bg-gray-50/40 dark:border-gray-800 dark:bg-white/[0.02] flex flex-col overflow-hidden">
                <div class="flex items-center justify-between gap-2 border-b border-gray-100 bg-white px-4 py-3 dark:border-gray-800 dark:bg-gray-900/60">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $hari }}</span>
                        <span class="rounded-full bg-brand-50 px-2 py-0.5 text-[11px] font-semibold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ $dayItems->count() }}</span>
                    </div>
                    <button type="button"
                            data-hari="{{ $hari }}"
                            @click="openCreate($el.dataset.hari)"
                            class="inline-flex h-8 items-center gap-1 rounded-lg bg-brand-50 px-2.5 text-[11px] font-semibold text-brand-700 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300 transition cursor-pointer">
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
                                <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 font-mono text-[11px] font-bold text-gray-800 dark:bg-gray-800 dark:text-gray-200">
                                    {{ substr($row->jam_mulai, 0, 5) }}–{{ substr($row->jam_selesai, 0, 5) }}
                                </span>
                                <div class="flex items-center gap-1">
                                    <span class="rounded-md bg-brand-50 px-2 py-0.5 text-[10px] font-bold text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ $gm?->kelas?->nama ?? '-' }}</span>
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
                                            class="rounded-md p-1 text-gray-500 hover:bg-gray-100 hover:text-brand-600 dark:text-gray-400 dark:hover:bg-gray-800 cursor-pointer">
                                        <x-svg.edit class="size-3.5" />
                                    </button>
                                    <form action="{{ route('admin.master.jadwal.destroy', $row->id) }}" method="POST" onsubmit="return confirm('Hapus jadwal ini?')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus" class="rounded-md p-1 text-error-500 hover:bg-error-50 dark:hover:bg-error-500/10 cursor-pointer">
                                            <x-svg.trash class="size-3.5" />
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <div class="mt-2 text-xs font-bold text-gray-900 dark:text-white">{{ $gm?->mataPelajaran?->nama ?? '-' }}</div>
                            <div class="mt-0.5 text-[11px] text-gray-600 dark:text-gray-400">{{ $gm?->gtk?->nama ?? '-' }} &bull; {{ $row->ruangan ?: ($gm?->kelas?->nama ?? '-') }}</div>
                            @if($hasConflict)
                                <div class="mt-1.5 rounded-lg bg-error-100/70 px-2 py-1 text-[10px] font-medium text-error-700 dark:bg-error-500/20 dark:text-error-300">
                                    {{ $row->conflicts[0] }}
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-gray-200 py-6 text-center text-xs text-gray-400 dark:border-gray-800">
                            Kosong — klik <strong>+ Tambah</strong> untuk isi slot
                        </div>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>
