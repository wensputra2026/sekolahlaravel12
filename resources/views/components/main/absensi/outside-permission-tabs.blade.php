@props(['gtkList' => collect(), 'settings', 'waReminders' => []])

@php
    $strictSchoolOnly = ($waReminders['strict_school_location'] ?? '1') === '1';
    $preselectedIds = collect($gtkList)
        ->filter(fn ($g) => !empty($g->allow_outside_attendance))
        ->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->values()
        ->all();
@endphp

<div x-data="{
    strictSchool: {{ $strictSchoolOnly ? 'true' : 'false' }},
    activeTab: 'gtk',
    searchGtk: '',
    selectedGtk: {{ json_encode($preselectedIds) }},
    toggleGtk(id) {
        if (this.strictSchool) return;
        if (this.selectedGtk.includes(id)) {
            this.selectedGtk = this.selectedGtk.filter(i => i !== id);
        } else {
            this.selectedGtk.push(id);
        }
    }
}" class="rounded-2xl border border-gray-200 bg-gray-50/60 p-4 sm:p-5 dark:border-gray-800 dark:bg-gray-800/30 space-y-4">
    <label for="strict_school_location"
        class="flex items-start justify-between gap-3 rounded-xl border p-3.5 cursor-pointer transition"
        :class="strictSchool
            ? 'border-success-300 bg-success-50/80 dark:border-success-500/30 dark:bg-success-500/10'
            : 'border-warning-200 bg-warning-50/60 dark:border-warning-500/30 dark:bg-warning-500/10'">
        <div>
            <span class="block text-xs sm:text-sm font-bold text-gray-900 dark:text-white">
                Wajib Absen di Lokasi Sekolah (Blokir Semua Absensi dari Luar Sekolah)
            </span>
            <span class="mt-0.5 block text-[11px] text-gray-600 dark:text-gray-300">
                Jika dicentang, seluruh GTK dan Siswa <strong>wajib</strong> mengaktifkan GPS dan berada di dalam lingkaran radius lokasi sekolah saat absen Masuk/Pulang (pengecualian luar radius dinonaktifkan).
            </span>
        </div>
        <input type="checkbox" id="strict_school_location" name="strict_school_location" value="1"
            x-model="strictSchool"
            {{ $strictSchoolOnly ? 'checked' : '' }}
            class="mt-0.5 size-5 shrink-0 rounded border-gray-300 text-success-600 focus:ring-success-500" />
    </label>

    <div x-show="strictSchool" class="rounded-xl border border-success-200 bg-white/90 px-3.5 py-2.5 text-xs font-medium text-success-700 dark:border-success-500/20 dark:bg-gray-900/60 dark:text-success-300">
        Mode Lokasi Sekolah Ketat aktif: Tidak ada GTK maupun Siswa yang dapat melakukan absensi dari luar radius sekolah.
    </div>

    <div x-show="!strictSchool" x-cloak class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h4 class="text-xs sm:text-sm font-bold uppercase tracking-wider text-gray-800 dark:text-white flex items-center gap-2">
                <x-svg.check-circle class="size-4 text-brand-500" />
                <span>Izin Absensi Luar Lokasi (Bebas Radius)</span>
            </h4>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                Atur pengecualian batas radius GPS untuk Guru/Tendik tertentu atau seluruh Siswa.
            </p>
        </div>

        <!-- Tabs Header -->
        <div class="inline-flex rounded-xl bg-gray-200/70 p-1 dark:bg-gray-900">
            <button type="button" @click="activeTab = 'gtk'"
                :class="activeTab === 'gtk' ? 'bg-white text-brand-600 shadow-theme-xs dark:bg-gray-800 dark:text-brand-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400'"
                class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition cursor-pointer">
                GTK (Guru & Tendik)
                <span class="ms-1 rounded-full bg-brand-50 px-1.5 py-0.5 text-[10px] font-bold text-brand-600 dark:bg-brand-500/20 dark:text-brand-300" x-text="selectedGtk.length"></span>
            </button>
            <button type="button" @click="activeTab = 'siswa'"
                :class="activeTab === 'siswa' ? 'bg-white text-brand-600 shadow-theme-xs dark:bg-gray-800 dark:text-brand-400' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400'"
                class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition cursor-pointer">
                Siswa
            </button>
        </div>
    </div>

    <!-- Tab 1: GTK -->
    <div x-show="activeTab === 'gtk'" class="space-y-3">
        <div class="rounded-xl border border-brand-200 bg-brand-50/70 px-3.5 py-2.5 text-xs text-brand-800 dark:border-brand-500/20 dark:bg-brand-500/10 dark:text-brand-300 flex flex-wrap items-center justify-between gap-2">
            <span>Pilih GTK yang diizinkan melakukan absensi dari mana saja (mengabaikan batas radius sekolah).</span>
            <div class="flex items-center gap-2">
                <button type="button" @click="selectedGtk = {{ json_encode(collect($gtkList)->pluck('id')->map(fn($i)=>(int)$i)->values()->all()) }}"
                    class="text-[11px] font-bold text-brand-600 hover:underline dark:text-brand-400 cursor-pointer">Pilih Semua</button>
                <span class="text-gray-300">|</span>
                <button type="button" @click="selectedGtk = []"
                    class="text-[11px] font-bold text-error-600 hover:underline dark:text-error-400 cursor-pointer">Reset Pilihan</button>
            </div>
        </div>

        <div class="relative">
            <input type="text" x-model="searchGtk" placeholder="Cari nama GTK atau NIP..."
                class="h-9 w-full rounded-xl border border-gray-200 bg-white ps-3.5 pe-8 text-xs text-gray-800 focus:border-brand-500 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
        </div>

        <div class="max-h-52 overflow-y-auto custom-scrollbar rounded-xl border border-gray-200 bg-white p-2 dark:border-gray-700 dark:bg-gray-900 grid grid-cols-1 sm:grid-cols-2 gap-1.5">
            @foreach($gtkList as $teacher)
                @php
                    $tId = (int) $teacher->id;
                    $searchKey = strtolower($teacher->nama . ' ' . ($teacher->nip ?? ''));
                @endphp
                <label x-show="!searchGtk || '{{ addslashes($searchKey) }}'.includes(searchGtk.toLowerCase())"
                    class="flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-xs cursor-pointer hover:bg-gray-50 dark:hover:bg-white/5 transition"
                    :class="selectedGtk.includes({{ $tId }}) ? 'bg-brand-50/70 dark:bg-brand-500/10 font-semibold text-brand-700 dark:text-brand-300' : 'text-gray-700 dark:text-gray-300'">
                    <input type="checkbox" name="allowed_gtk[]" value="{{ $tId }}"
                        :checked="selectedGtk.includes({{ $tId }})"
                        @change="toggleGtk({{ $tId }})"
                        class="size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500" />
                    <span class="truncate">{{ $teacher->nama }} <span class="text-[11px] text-gray-400 font-mono">({{ $teacher->nip ?: '-' }})</span></span>
                </label>
            @endforeach
        </div>
    </div>

    <!-- Tab 2: Siswa -->
    <div x-show="activeTab === 'siswa'" x-cloak class="space-y-3">
        <div class="rounded-xl border border-warning-200 bg-warning-50/70 px-3.5 py-2.5 text-xs text-warning-800 dark:border-warning-500/20 dark:bg-warning-500/10 dark:text-warning-300">
            Perhatian: Pengaturan di bawah ini berlaku untuk <strong>SELURUH SISWA</strong> aktif.
        </div>

        <label for="allow_outside_siswa" class="flex items-start gap-3 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900 cursor-pointer">
            <input type="checkbox" id="allow_outside_siswa" name="allow_outside_siswa" value="1"
                {{ !empty($settings->allow_outside_siswa) ? 'checked' : '' }}
                class="mt-0.5 size-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500" />
            <div>
                <span class="block text-xs sm:text-sm font-bold text-gray-800 dark:text-white">
                    Izinkan Siswa Absensi Di Luar Sekolah (Bebas Radius)
                </span>
                <span class="block text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Jika diaktifkan, seluruh siswa dapat melakukan absensi mandiri dari rumah atau lokasi manapun.
                    <strong class="text-error-500">* Titik koordinat lokasi siswa tetap dicatat di log.</strong>
                </span>
            </div>
        </label>
    </div>
    </div>
</div>
