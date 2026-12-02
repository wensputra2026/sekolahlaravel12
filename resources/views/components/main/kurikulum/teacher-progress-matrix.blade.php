@props(['teacherProgress' => [], 'verifikasiUrl' => null])

<div x-data="{ searchTeacher: '', collapsed: false }" class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-gray-100 dark:border-gray-800">
        <div>
            <h3 class="text-sm sm:text-base font-bold text-gray-800 dark:text-white flex items-center gap-2">
                <x-svg.pie-chart class="size-4 text-brand-500" />
                <span>Progres Kelengkapan Perangkat & KBM Guru (8 Indikator)</span>
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Audit otomatis 5 perangkat wajib (Prota, Promes, ATP, Modul Ajar, KKTP) + 3 aktivitas (Jurnal, Penilaian, Remedial).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <input type="text" x-model="searchTeacher" placeholder="Cari guru atau mapel..."
                class="h-9 w-48 sm:w-56 rounded-xl border border-gray-200 bg-gray-50 px-3 text-xs text-gray-800 focus:border-brand-500 focus:bg-white focus:outline-hidden dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            @if($verifikasiUrl)
                <a href="{{ $verifikasiUrl }}" class="inline-flex items-center gap-1 rounded-xl bg-brand-50 px-3 py-2 text-xs font-semibold text-brand-600 hover:bg-brand-100 dark:bg-brand-500/15 dark:text-brand-300">
                    <span>Verifikasi</span>
                    <x-svg.arrow-right class="size-3.5 rtl:rotate-180" />
                </a>
            @endif
            <button type="button" @click="collapsed = !collapsed"
                class="rounded-xl border border-gray-200 p-2 text-gray-500 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800 cursor-pointer"
                title="Sembunyikan / Tampilkan">
                <x-svg.chevron-down class="size-4 transition-transform" ::class="collapsed ? '-rotate-90' : ''" />
            </button>
        </div>
    </div>

    <div x-show="!collapsed" class="p-5 bg-gray-50/50 dark:bg-gray-900/30 max-h-[480px] overflow-y-auto custom-scrollbar">
        @if(!empty($teacherProgress))
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($teacherProgress as $tp)
                    @php
                        $searchStr = strtolower($tp['nama'] . ' ' . ($tp['nuptk'] ?? '') . ' ' . implode(' ', $tp['subjects'] ?? []));
                        $pct = (int) ($tp['progress'] ?? 0);
                        $isComplete = $pct >= 100;
                        $photoSrc = !empty($tp['photo']) ? upload_url($tp['photo'], 'gtk') : null;
                    @endphp
                    <div x-data="{ openDetail: false }"
                        x-show="!searchTeacher || '{{ addslashes($searchStr) }}'.includes(searchTeacher.toLowerCase())"
                        class="relative rounded-xl border {{ $isComplete ? 'border-success-300 dark:border-success-500/40' : 'border-gray-200 dark:border-gray-800' }} bg-white p-4 shadow-theme-xs dark:bg-gray-900 flex flex-col justify-between">

                        @if($isComplete)
                            <span class="absolute top-3 end-3 text-success-500" title="100% Lengkap">
                                <x-svg.check-circle class="size-5" />
                            </span>
                        @endif

                        <div>
                            <div class="flex items-center gap-3 mb-3">
                                <div class="size-11 rounded-full overflow-hidden bg-brand-50 text-brand-600 flex items-center justify-center font-bold text-sm shrink-0 border border-gray-200 dark:border-gray-700">
                                    @if($photoSrc)
                                        <img src="{{ $photoSrc }}" alt="{{ $tp['nama'] }}" class="w-full h-full object-cover"
                                            onerror="this.onerror=null; this.src='{{ asset('assets/images/user/owner.jpg') }}'">
                                    @else
                                        {{ mb_substr($tp['nama'], 0, 1) }}
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h4 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white truncate">{{ $tp['nama'] }}</h4>
                                    <p class="text-[11px] text-gray-400 font-mono truncate">NUPTK/NIP: {{ $tp['nuptk'] ?: '-' }}</p>
                                    @if(!empty($tp['subjects']))
                                        <p class="text-[11px] font-medium text-brand-600 dark:text-brand-400 truncate mt-0.5" title="{{ implode(', ', $tp['subjects']) }}">
                                            Mapel: {{ implode(', ', $tp['subjects']) }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <!-- Progress Bar -->
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="text-gray-500 dark:text-gray-400">Kelengkapan ({{ $tp['uploaded_count'] }}/{{ $tp['total_required'] }})</span>
                                <span class="font-bold {{ $isComplete ? 'text-success-600' : 'text-brand-600 dark:text-brand-400' }}">{{ $pct }}%</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-gray-100 dark:bg-gray-800 overflow-hidden mb-2.5">
                                <div class="h-full rounded-full transition-all duration-300 {{ $isComplete ? 'bg-success-500' : ($pct >= 50 ? 'bg-brand-500' : 'bg-warning-500') }}"
                                    style="width: {{ $pct }}%"></div>
                            </div>
                        </div>

                        <div>
                            <button type="button" @click="openDetail = !openDetail"
                                class="inline-flex items-center gap-1 text-[11px] font-semibold text-gray-500 hover:text-brand-600 dark:text-gray-400 cursor-pointer">
                                <span x-text="openDetail ? 'Tutup Detail' : 'Lihat Detail Indikator'">Lihat Detail Indikator</span>
                                <x-svg.chevron-down class="size-3.5 transition-transform" ::class="openDetail ? 'rotate-180' : ''" />
                            </button>

                            <div x-show="openDetail" x-cloak class="mt-2.5 pt-2.5 border-t border-gray-100 dark:border-gray-800 space-y-1.5 text-[11px]">
                                @if(!empty($tp['uploaded_items']))
                                    <div class="text-success-700 dark:text-success-400">
                                        <span class="font-bold">Sudah:</span> {{ implode(', ', $tp['uploaded_items']) }}
                                    </div>
                                @endif
                                @if(!empty($tp['missing_items']))
                                    <div class="text-error-600 dark:text-error-400">
                                        <span class="font-bold">Belum:</span> {{ implode(', ', $tp['missing_items']) }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="py-10 text-center text-xs text-gray-400">
                Belum ada data guru atau perangkat pembelajaran pada tahun ajaran ini.
            </div>
        @endif
    </div>
</div>
