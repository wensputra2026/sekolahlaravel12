@php
    $authUser = auth()->user();
    $currentRole = strtolower((string) session('current_role', $authUser?->role ?? ''));
    $isSiswaRole = ($authUser && strtolower((string) $authUser->role) === 'siswa') || $currentRole === 'siswa';
    $canSwitchYear = !$isSiswaRole;

    $years = collect();
    $officialYear = official_school_year();
    $viewedYear = active_school_year() ?? $officialYear;
    $isArchiveMode = is_archive_school_year();

    try {
        if (\Illuminate\Support\Facades\Schema::hasTable('school_years')) {
            $years = \Illuminate\Support\Facades\DB::table('school_years')
                ->orderByDesc('year')
                ->orderByDesc('id')
                ->get();
        }
    } catch (\Throwable) {
    }

    $formatSem = static fn ($sem) => in_array(strtolower((string) ($sem ?? '')), ['ganjil', '1'], true) ? 'Ganjil' : 'Genap';
    $viewedLabel = $viewedYear ? ($viewedYear->year . ' ' . $formatSem($viewedYear->semester ?? '')) : 'Belum Set TA';
@endphp

@if($viewedYear)
    @if($canSwitchYear && $years->count() > 1)
        <div class="relative hidden md:block" x-data="{ openTa: false }">
            <button type="button" @click="openTa = !openTa"
                class="inline-flex h-9 sm:h-10 items-center gap-1.5 rounded-xl border px-2 xl:px-2.5 text-xs font-semibold shadow-theme-xs transition-all cursor-pointer {{ $isArchiveMode ? 'border-warning-300 bg-warning-50 text-warning-800 hover:bg-warning-100 dark:border-warning-500/40 dark:bg-warning-500/15 dark:text-warning-300' : 'border-gray-200 bg-white text-gray-700 hover:border-brand-500 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-white/5' }}"
                title="{{ $isArchiveMode ? 'Mode Arsip Tahun Ajaran — Klik untuk ganti' : 'Ganti Tampilan Tahun Ajaran (Per Sesi)' }}">
                <x-svg.calendar class="size-3.5 shrink-0 {{ $isArchiveMode ? 'text-warning-600 dark:text-warning-400' : 'text-brand-500' }}" />
                <span class="max-w-[84px] lg:max-w-[110px] xl:max-w-[130px] truncate">{{ $viewedLabel }}</span>
                @if($isArchiveMode)
                    <span class="rounded-md bg-warning-500/20 px-1.5 py-0.5 text-[10px] font-bold uppercase text-warning-800 dark:text-warning-200">Arsip</span>
                @endif
                <x-svg.chevron-down class="size-3.5 text-gray-400 transition-transform" ::class="openTa ? 'rotate-180 text-brand-500' : ''" />
            </button>

            <div x-show="openTa" x-cloak @click.outside="openTa = false"
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                class="absolute end-0 mt-2 w-64 rounded-2xl border border-gray-200 bg-white p-2 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900 z-99999">
                <div class="px-2.5 py-1.5 border-b border-gray-100 dark:border-gray-800 mb-1 flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Pilih Tahun Ajaran</span>
                    <span class="text-[10px] text-gray-400">Hanya sesi Anda</span>
                </div>
                <div class="max-h-60 overflow-y-auto custom-scrollbar space-y-1">
                    @foreach($years as $y)
                        @php
                            $isCurr = ($y->id == $viewedYear->id);
                            $isOfficial = ($officialYear && $y->id == $officialYear->id);
                            $ySem = $formatSem($y->semester ?? '');
                        @endphp
                        <form action="{{ route('admin.master.tahun_ajaran.switch') }}" method="POST">
                            @csrf
                            <input type="hidden" name="tahun_ajaran_id" value="{{ $y->id }}">
                            <button type="submit"
                                class="w-full flex items-center justify-between gap-2 rounded-xl px-2.5 py-2 text-xs font-medium transition cursor-pointer {{ $isCurr ? 'bg-brand-50 text-brand-600 font-bold dark:bg-brand-500/15 dark:text-brand-400' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5' }}">
                                <span class="truncate">{{ $y->year }} ({{ $ySem }})</span>
                                <span class="flex items-center gap-1.5 shrink-0">
                                    @if($isOfficial)
                                        <span class="rounded-full bg-success-50 px-1.5 py-0.5 text-[10px] font-bold text-success-700 dark:bg-success-500/15 dark:text-success-400">Aktif</span>
                                    @endif
                                    @if($isCurr)
                                        <span class="size-4 rounded-full bg-brand-500 text-white flex items-center justify-center"><x-svg.check class="size-2.5" /></span>
                                    @endif
                                </span>
                            </button>
                        </form>
                    @endforeach
                </div>
                @if($isArchiveMode)
                    <div class="mt-1.5 pt-1.5 border-t border-gray-100 dark:border-gray-800">
                        <form action="{{ route('admin.master.tahun_ajaran.switch') }}" method="POST">
                            @csrf
                            <input type="hidden" name="reset" value="1">
                            <button type="submit" class="w-full rounded-xl bg-brand-500 px-3 py-2 text-xs font-semibold text-white hover:bg-brand-600 transition cursor-pointer">
                                Kembali ke TA Aktif
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    @else
        <span class="hidden md:inline-flex h-9 sm:h-10 items-center gap-1.5 rounded-xl border border-gray-200 bg-gray-50/70 px-2 xl:px-2.5 text-xs font-semibold text-gray-600 dark:border-gray-800 dark:bg-white/5 dark:text-gray-300" title="Tahun Ajaran Aktif">
            <x-svg.calendar class="size-3.5 text-brand-500 shrink-0" />
            <span class="max-w-[84px] lg:max-w-[110px] xl:max-w-[130px] truncate">{{ $viewedLabel }}</span>
        </span>
    @endif
@endif
